<?php
/**
 * Standalone Steam graph renderer. Include this file; call steam_graph_* functions.
 * Install: <root>/cms/utilities/steam_graph.php
 * Fonts:   <root>/includes/font/graph/
 * Artwork: <root>/images/graph_assets/
 * Including this file sends no headers, writes no output, starts no session,
 * reads no request parameters, and loads no other PHP source files.
 * See README.md for the callable API, environment requirements and provenance.
 */
namespace FlashGraph {

final class RuntimeConfig
{
    public static function value(array $options, $key, $environment, $default = null)
    {
        if (array_key_exists($key, $options) && $options[$key] !== null && $options[$key] !== '') {
            return $options[$key];
        }
        $value = getenv($environment);
        return $value !== false && $value !== '' ? $value : $default;
    }
}

// ===== GraphData.php =====
/** XML and number semantics recovered from graph.swf, frame 1 / DoAction. */

final class GraphData
{
    const MAX_XML_BYTES = 2097152;
    const MAX_ROWS = 10000;
    const MAX_SERIES = 64;
    const MAX_VALUES = 100000;
    const MAX_TEXT_BYTES = 16384;

    public $options = array();
    public $range = array();
    public $legend = array();
    public $rows = array();

    public function option($key, $default = null)
    {
        return array_key_exists($key, $this->options) ? $this->options[$key] : $default;
    }

    public static function fromXml(string $xml): self
    {
        if (strlen($xml) > self::MAX_XML_BYTES) {
            throw new \InvalidArgumentException('Graph XML exceeds the 2 MiB limit.');
        }
        if ($xml === '' || preg_match('/<!\s*(?:DOCTYPE|ENTITY)\b/i', $xml)) {
            throw new \InvalidArgumentException('Empty XML and DTD/entity declarations are not allowed.');
        }
        if (!class_exists('DOMDocument')) {
            throw new \RuntimeException('The PHP DOM/XML extension is required.');
        }
        $previous = libxml_use_internal_errors(true);
        try {
            $document = new \DOMDocument();
            $document->resolveExternals = false;
            $document->substituteEntities = false;
            $loaded = $document->loadXML($xml, LIBXML_NONET | LIBXML_NOBLANKS | LIBXML_COMPACT);
            if (!$loaded || !$document->documentElement || $document->doctype) {
                throw new \InvalidArgumentException('Malformed graph XML.');
            }
            // Node names are deliberately irrelevant: the SWF indexes these positions.
            $rootChildren = self::elements($document->documentElement);
            if (count($rootChildren) < 2) {
                throw new \InvalidArgumentException('Graph XML needs an options element followed by a data element.');
            }
            $result = new self();
            $result->options = self::attributes($rootChildren[0]);
            $result->range = self::attributes($rootChildren[1]);
            $legend = self::elements($rootChildren[0]);
            if (count($legend) > self::MAX_SERIES) {
                throw new \InvalidArgumentException('Graph XML has too many legend entries.');
            }
            foreach ($legend as $entry) {
                $result->legend[] = array('attributes' => self::attributes($entry), 'text' => self::firstText($entry));
            }
            $rows = self::elements($rootChildren[1]);
            if (!$rows || count($rows) > self::MAX_ROWS) {
                throw new \InvalidArgumentException('Graph XML needs between 1 and 10000 data rows.');
            }
            $totalValues = 0;
            foreach ($rows as $row) {
                $cells = self::elements($row);
                $totalValues += count($cells);
                if (!$cells || count($cells) > self::MAX_SERIES || $totalValues > self::MAX_VALUES) {
                    throw new \InvalidArgumentException('Graph XML exceeds the data-value limits or has an empty row.');
                }
                $values = array();
                foreach ($cells as $cell) {
                    $values[] = self::firstText($cell);
                }
                $result->rows[] = array('attributes' => self::attributes($row), 'values' => $values);
            }
            // These options can generate loops/huge output, so bound only their numeric magnitude.
            foreach (array('graphWidth' => 16384, 'graphHeight' => 4096, 'YlabCount' => 1000,
                'spacing' => 16384, 'barWidth' => 4096, 'labFreq' => 100000) as $key => $maximum) {
                if (array_key_exists($key, $result->options)) {
                    $number = FlashFormat::numeric($result->options[$key]);
                    if (!is_finite($number) || $number < 0 || $number > $maximum) {
                        throw new \InvalidArgumentException('Invalid or excessive graph option: ' . $key . '.');
                    }
                }
            }
            return $result;
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($previous);
        }
    }

    private static function elements(\DOMNode $node): array
    {
        $elements = array();
        foreach ($node->childNodes as $child) {
            if ($child instanceof \DOMElement) {
                $elements[] = $child;
            }
        }
        return $elements;
    }

    private static function attributes(\DOMElement $element): array
    {
        $attributes = array();
        if ($element->attributes->length > 128) {
            throw new \InvalidArgumentException('Too many graph XML attributes.');
        }
        foreach ($element->attributes as $attribute) {
            if (strlen($attribute->value) > self::MAX_TEXT_BYTES) {
                throw new \InvalidArgumentException('Graph XML attribute is too long.');
            }
            $attributes[$attribute->name] = $attribute->value;
        }
        return $attributes;
    }

    private static function firstText(\DOMElement $element): string
    {
        // Flash XML.ignoreWhite removes whitespace-only text nodes. firstChild.nodeValue
        // takes the first text/CDATA node, not the concatenated descendant textContent.
        foreach ($element->childNodes as $child) {
            if ($child->nodeType === XML_TEXT_NODE && trim($child->nodeValue) === '') {
                continue;
            }
            $text = ($child->nodeType === XML_TEXT_NODE || $child->nodeType === XML_CDATA_SECTION_NODE)
                ? (string) $child->nodeValue : '';
            if (strlen($text) > self::MAX_TEXT_BYTES) {
                throw new \InvalidArgumentException('Graph XML text is too long.');
            }
            return $text;
        }
        return '';
    }
}

final class FlashFormat
{
    /** Flash Math.round rounds midpoint values toward positive infinity. */
    public static function round($number)
    {
        return floor(self::numeric($number) + 0.5);
    }

    public static function number($value, $type)
    {
        if ($type === 'currency') {
            return self::dollars($value, null, true);
        }
        if ($type === 'thousand') {
            return self::text(self::numeric($value) / 1000) . 'k';
        }
        if ($type === 'million') {
            return self::text(self::numeric($value) / 1000000) . 'M';
        }
        if ($type === 'percent') {
            // Original means two decimals plus a suffix; it does NOT multiply a ratio by 100.
            return self::text(self::round(100 * self::numeric($value)) / 100) . ' %';
        }
        return null;
    }

    public static function dollars($amount, $isCents = null, $hideCents = false)
    {
        $amount = self::numeric($amount);
        if (is_nan($amount) || !is_finite($amount)) {
            return 'NaN';
        }
        if ($isCents !== 'isCents') {
            $amount = self::round($amount * 100);
        }
        $amount = self::text(floor($amount));
        if (strlen($amount) === 1) {
            return '$0.0' . $amount;
        }
        if (strlen($amount) === 2) {
            return '$0.' . $amount;
        }
        $cents = substr($amount, -2);
        $amount = substr($amount, 0, strlen($amount) - 2);
        $dollars = array();
        do {
            $dollars[] = substr($amount, -3);
            // AS substring clamps negative end positions to zero, unlike PHP substr.
            $amount = substr($amount, 0, max(0, strlen($amount) - 3));
        } while (strlen($amount) > 3);
        if (strlen($amount)) {
            $dollars[] = $amount;
        }
        $formatted = '$' . implode(',', array_reverse($dollars));
        return $hideCents ? $formatted : $formatted . '.' . $cents;
    }

    /** AVM1 Number coercion for scalar XML attributes and cell text. */
    public static function numeric($value): float
    {
        if ($value === null || $value === false) {
            return 0.0;
        }
        if ($value === true) {
            return 1.0;
        }
        if (is_int($value) || is_float($value)) {
            return (float) $value;
        }
        if (!is_string($value)) {
            return NAN;
        }
        $value = trim($value);
        if ($value === '') {
            return 0.0;
        }
        if (preg_match('/^0[xX][0-9a-fA-F]+$/D', $value)) {
            return (float) hexdec(substr($value, 2));
        }
        if ($value === 'Infinity' || $value === '+Infinity') {
            return INF;
        }
        if ($value === '-Infinity') {
            return -INF;
        }
        return is_numeric($value) ? (float) $value : NAN;
    }

    /**
     * Flash AVM1's original 15-digit conversion, including its floating-point quirks.
     * Adapted from Ruffle core/src/avm1/value.rs (f64_to_string and decimal_shift):
     * https://github.com/ruffle-rs/ruffle/blob/master/core/src/avm1/value.rs
     * Copyright (c) 2018 Ruffle LLC and contributors; MIT license, see licenses/Ruffle-MIT.txt.
     * This is native PHP code; the application does not load or depend on Ruffle.
     */
    public static function text($value): string
    {
        $value = (float) $value;
        if (is_nan($value)) { return 'NaN'; }
        if (is_infinite($value)) { return $value < 0 ? '-Infinity' : 'Infinity'; }
        if ($value == 0) { return '0'; }
        if ($value >= -2147483648 && $value <= 2147483647 && floor($value) === $value) {
            return (string) (int) $value;
        }
        $negative = $value < 0;
        $buffer = $negative ? '-' : '';
        $value = abs($value);
        $binaryExponent = self::binaryExponent($value);
        if ($binaryExponent === -1023) {
            $binaryExponent = self::binaryExponent($value * 1.801439850948198e16) - 54;
        }
        // Flash uses this deliberately shortened log10(2) constant.
        $estimate = $binaryExponent * 0.301029995663981;
        $exponent = (int) ($estimate < 0 ? ceil($estimate - 0.5) : floor($estimate + 0.5));
        $mantissa = self::decimalShift($value, -$exponent);
        if ((int) $mantissa === 0) {
            --$exponent;
            $mantissa = self::decimalShift($value, -$exponent);
        }
        if ((int) $mantissa >= 10) {
            ++$exponent;
            $mantissa = self::decimalShift($value, -$exponent);
        }
        $digit = function () use (&$mantissa) {
            $next = (int) $mantissa;
            $mantissa = ($mantissa - $next) * 10.0;
            return chr(48 + $next);
        };
        if ($exponent >= 15) {
            $buffer .= $digit() . '.';
            for ($i = 0; $i < 14; ++$i) { $buffer .= $digit(); }
        } elseif ($exponent >= 0) {
            $buffer .= '0';
            for ($i = 0; $i <= $exponent; ++$i) { $buffer .= $digit(); }
            $buffer .= '.';
            for ($i = 0; $i < 14 - $exponent; ++$i) { $buffer .= $digit(); }
            $exponent = 0;
        } elseif ($exponent >= -5) {
            $buffer .= '00.' . str_repeat('0', -$exponent - 1);
            for ($i = 0; $i < 15; ++$i) { $buffer .= $digit(); }
            $exponent = 0;
        } else {
            $buffer .= '0' . $digit() . '.';
            for ($i = 0; $i < 14; ++$i) { $buffer .= $digit(); }
        }
        // Repeated mantissa extraction is intentional. sprintf rounds differently
        // for inputs such as 0.82857142857142851, which Flash renders with a final 8.
        if (ord($digit()) >= 53) {
            for ($i = strlen($buffer) - 1; $i >= 0; --$i) {
                if ($buffer[$i] === '9') {
                    $buffer[$i] = '0';
                } elseif (ord($buffer[$i]) >= 48) {
                    $buffer[$i] = chr(ord($buffer[$i]) + 1);
                    break;
                }
            }
        }
        $buffer = rtrim($buffer, '0');
        if (substr($buffer, -1) === '.') { $buffer = substr($buffer, 0, -1); }
        if ($exponent !== 0) {
            $buffer = ltrim($buffer, '0');
            if ($buffer === '') {
                $buffer = '1';
                ++$exponent;
            } else {
                $lastNonzero = 0;
                for ($i = strlen($buffer) - 1; $i >= 0; --$i) {
                    if ($buffer[$i] !== '0') { $lastNonzero = $i; break; }
                }
                if ($lastNonzero === 0) {
                    $exponent += strlen($buffer) - 1;
                    $buffer = substr($buffer, 0, 1);
                }
            }
            $buffer .= 'e' . ($exponent >= 0 ? '+' : '') . $exponent;
        }
        $first = $negative ? 1 : 0;
        if (isset($buffer[$first]) && $buffer[$first] === '0'
            && (!isset($buffer[$first + 1]) || $buffer[$first + 1] !== '.')) {
            if ($first > 0) { $buffer[$first] = $buffer[$first - 1]; }
            $buffer = substr($buffer, 1);
        }
        return $buffer;
    }

    private static function binaryExponent(float $value): int
    {
        $bytes = unpack('C*', pack('E', $value));
        return ((($bytes[1] & 0x7f) << 4) | ($bytes[2] >> 4)) - 1023;
    }

    private static function decimalShift(float $value, int $exponent): float
    {
        $base = 10.0;
        $multiply = $exponent > 0;
        $exponent = abs($exponent);
        while ($exponent > 0) {
            if (($exponent & 1) !== 0) {
                $value = $multiply ? $value * $base : $value / $base;
            }
            $exponent >>= 1;
            $base *= $base;
        }
        return $value;
    }
}

// ===== NativeStaticRaster.php =====
/** Original static-art coverage and Adobe-compatible opaque pixel composition. */

final class NativeStaticRaster
{
    private $directory;
    private $metadata;
    private $background;
    private $samplers = array();
    private $coverage = array();
    private $sampleMasks = array();
    private $cache = array();

    public function __construct($assetDirectory)
    {
        $this->directory = $assetDirectory . '/native-raster';
    }

    private function load(): void
    {
        if ($this->metadata !== null) { return; }
        $this->metadata = json_decode(file_get_contents($this->directory . '/metadata.json'), true);
        $this->background = gzuncompress(file_get_contents($this->directory . '/' . $this->metadata['background']['file']));
        foreach (array('width', 'height') as $axis) {
            $definition = $this->metadata['background']['nativeSampler'][$axis];
            $this->samplers[$axis] = gzuncompress(file_get_contents($this->directory . '/' . $definition['file']));
        }
        foreach ($this->metadata['horizontalDivider']['phases'] as $phase) {
            $this->coverage[] = gzuncompress(base64_decode($phase['coverageZlibBase64']));
        }
        foreach ($this->metadata['horizontalDivider']['sampleMaskPhases'] as $phase) {
            $this->sampleMasks[] = gzuncompress(base64_decode($phase['sampleMasksZlibBase64']));
        }
    }

    /** Original nonsmoothed bitmap sampling, calibrated independently of data. */
    private function sourcePixel($pixel, $destinationSize, $sourceSize): int
    {
        $native = $this->metadata['background']['nativeSampler'];
        if ($destinationSize == floor($destinationSize)
            && $destinationSize >= $native['minimumDimension']
            && $destinationSize <= $native['maximumDimension']) {
            $axis = $sourceSize === 739 ? 'width' : 'height';
            $offset = (int) ($destinationSize * ($destinationSize - 1) + $pixel * 2);
            return ord($this->samplers[$axis][$offset]) | (ord($this->samplers[$axis][$offset + 1]) << 8);
        }
        // Continuous fallback outside the calibrated integer dimension range.
        $edge = min(10.0, $destinationSize / 2);
        $center = $pixel + 0.5;
        if ($center < $edge) {
            $source = $center * 10 / $edge;
        } elseif ($center >= $destinationSize - $edge) {
            $source = $sourceSize - 10 + ($center - ($destinationSize - $edge)) * 10 / $edge;
        } else {
            $source = 10 + ($center - $edge) * ($sourceSize - 20) / ($destinationSize - 2 * $edge);
        }
        return max(0, min($sourceSize - 1, (int) floor($source)));
    }

    private static function chunk($type, $data): string
    {
        return pack('N', strlen($data)) . $type . $data . pack('N', crc32($type . $data));
    }

    public static function png($width, $height, $rgba): string
    {
        $scanlines = '';
        for ($y = 0; $y < $height; ++$y) {
            $scanlines .= "\0" . substr($rgba, $y * $width * 4, $width * 4);
        }
        return "\x89PNG\r\n\x1a\n"
            . self::chunk('IHDR', pack('NNC5', $width, $height, 8, 6, 0, 0, 0))
            . self::chunk('IDAT', gzcompress($scanlines, 9))
            . self::chunk('IEND', '');
    }

    /** Native4x4coverage composition; full line scenes use premultiplied spans. */
    public static function composePixel(array $foreground, array $background, $coverage, $mode = 'opaque'): array
    {
        if ($coverage <= 0) { return $background; }
        if ($coverage >= 16) { return $foreground; }
        $result = array();
        foreach (array(0, 1, 2) as $channel) {
            if ($mode === 'premultiplied') {
                $alpha = $coverage * 16 - 1;
                $result[] = intdiv($foreground[$channel] * $coverage, 16)
                    + intdiv($background[$channel] * (256 - $alpha), 256);
            } else {
                $result[] = intdiv($foreground[$channel] * $coverage + $background[$channel] * (16 - $coverage), 16);
            }
        }
        return $result;
    }

    /** Original stage/background RGB before grid, paths, or details are drawn. */
    public function backgroundPixel($stageX, $stageY, $plotWidth, $plotHeight, $stageRGB = 0x424242): array
    {
        $relativeX = $stageX - 56; $relativeY = $stageY - 10;
        if ($plotWidth <= 0 || $plotHeight <= 0 || $relativeX < 0 || $relativeY < 0
            || $relativeX >= $plotWidth || $relativeY >= $plotHeight) {
            return array(($stageRGB >> 16) & 255, ($stageRGB >> 8) & 255, $stageRGB & 255);
        }
        $this->load();
        $sourceWidth = $this->metadata['background']['size'][0];
        $sourceHeight = $this->metadata['background']['size'][1];
        $x = $this->sourcePixel($relativeX, $plotWidth, $sourceWidth);
        $y = $this->sourcePixel($relativeY, $plotHeight, $sourceHeight);
        $offset = ($y * $sourceWidth + $x) * 3;
        return array(ord($this->background[$offset]), ord($this->background[$offset + 1]), ord($this->background[$offset + 2]));
    }

    /** Resample original bitmap pixels using native source-coordinate maps. */
    public function backgroundImage($plotWidth, $plotHeight): string
    {
        $this->load();
        $native = $this->metadata['background']['nativeSampler'];
        foreach (array($plotWidth, $plotHeight) as $dimension) {
            if (!is_finite((float) $dimension) || $dimension != floor($dimension)
                || $dimension < $native['minimumDimension'] || $dimension > $native['maximumDimension']) { return ''; }
        }
        $width = (int) $plotWidth; $height = (int) $plotHeight;
        $sourceWidth = $this->metadata['background']['size'][0];
        $sourceHeight = $this->metadata['background']['size'][1];
        $xs = array();
        for ($x = 0; $x < $width; ++$x) { $xs[] = $this->sourcePixel($x, $width, $sourceWidth); }
        $rows = array(); $rgba = '';
        for ($y = 0; $y < $height; ++$y) {
            $sourceY = $this->sourcePixel($y, $height, $sourceHeight);
            if (!isset($rows[$sourceY])) {
                $line = '';
                foreach ($xs as $sourceX) { $line .= substr($this->background, ($sourceY * $sourceWidth + $sourceX) * 3, 3) . "\xff"; }
                $rows[$sourceY] = $line;
            }
            $rgba .= $rows[$sourceY];
        }
        $uri = 'data:image/png;base64,' . base64_encode(self::png($width, $height, $rgba));
        return '<image class="fg-native-background" x="56" y="10" width="' . $width . '" height="' . $height
            . '" href="' . $uri . '" xlink:href="' . $uri . '" style="image-rendering:pixelated"/>';
    }

    /** Native opaque shape88 coverage, in sixteenths, before color composition. */
    public function dividerCoverageAt($localY, $stageX, $stageY): int
    {
        $this->load();
        $definition = $this->metadata['horizontalDivider'];
        $rootY = 5 + $definition['nativeYScale'] * $localY;
        $baseY = (int) floor($rootY); $fraction = $rootY - $baseY;
        $x = $stageX - 55; $y = $stageY - ($baseY + $definition['pixelOriginOffset'][1]);
        if ($x < 0 || $y < 0 || $x >= $definition['width'] || $y >= $definition['height']) { return 0; }
        foreach ($definition['phases'] as $index => $phase) {
            if ($fraction >= $phase['minimumFraction'] && $fraction < $phase['maximumFraction']) {
                return ord($this->coverage[$index][(int) $y * $definition['width'] + (int) $x]);
            }
        }
        return 0;
    }

    /** Bit(sy*4+sx) identifies each occupied native subpixel for vector overlap. */
    public function dividerSampleMaskAt($localY, $stageX, $stageY): int
    {
        $this->load();
        $definition = $this->metadata['horizontalDivider'];
        $rootY = 5 + $definition['nativeYScale'] * $localY;
        $baseY = (int) floor($rootY); $fraction = $rootY - $baseY;
        $x = (int) $stageX - 55; $y = (int) $stageY - ($baseY + $definition['pixelOriginOffset'][1]);
        if ($x < 0 || $y < 0 || $x >= $definition['width'] || $y >= $definition['height']) { return 0; }
        $phase = min(3, (int) floor($fraction * 4));
        $offset = ($y * $definition['width'] + $x) * 2;
        return ord($this->sampleMasks[$phase][$offset]) | (ord($this->sampleMasks[$phase][$offset + 1]) << 8);
    }

    /**
     * Original sprite89 at its source parent transform. The output only covers
     * the divider pixels; later chart paths and callouts keep their native order.
     * This is generated from dimensions and source coverage, never chart captures.
     */
    public function horizontalDivider($localY, $plotWidth, $plotHeight, $color = 0x7f7f7f, $mode = 'opaque'): string
    {
        if (!is_finite((float) $plotWidth) || !is_finite((float) $plotHeight)
            || $plotWidth <= 0 || $plotHeight <= 0) { return ''; }
        $this->load();
        $definition = $this->metadata['horizontalDivider'];
        $stageY = 5 + $definition['nativeYScale'] * $localY;
        $baseY = (int) floor($stageY);
        $fraction = $stageY - $baseY;
        $phaseIndex = 0;
        foreach ($definition['phases'] as $index => $phase) {
            if ($fraction >= $phase['minimumFraction'] && $fraction < $phase['maximumFraction']) {
                $phaseIndex = $index;
                break;
            }
        }
        $width = $definition['width']; $height = $definition['height'];
        $imageX = 55; $imageY = $baseY + $definition['pixelOriginOffset'][1];
        $key = implode(':', array($plotWidth, $plotHeight, $imageY, $phaseIndex, $color, $mode));
        if (!isset($this->cache[$key])) {
            $pixels = str_repeat("\0", $width * $height * 4);
            $coverages = $this->coverage[$phaseIndex];
            $sourceWidth = $this->metadata['background']['size'][0];
            $sourceHeight = $this->metadata['background']['size'][1];
            $sourceColor = array(($color >> 16) & 255, ($color >> 8) & 255, $color & 255);
            for ($y = 0; $y < $height; ++$y) {
                $relativeY = $imageY + $y - 10;
                if ($relativeY < 0 || $relativeY >= $plotHeight) { continue; }
                $sampleY = $this->sourcePixel($relativeY, $plotHeight, $sourceHeight);
                for ($x = 0; $x < $width; ++$x) {
                    $amount = ord($coverages[$y * $width + $x]);
                    $relativeX = $imageX + $x - 56;
                    if ($amount === 0 || $relativeX < 0 || $relativeX >= $plotWidth) { continue; }
                    $sampleX = $this->sourcePixel($relativeX, $plotWidth, $sourceWidth);
                    $sourceOffset = ($sampleY * $sourceWidth + $sampleX) * 3;
                    $outputOffset = ($y * $width + $x) * 4;
                    $destination = array(ord($this->background[$sourceOffset]), ord($this->background[$sourceOffset + 1]), ord($this->background[$sourceOffset + 2]));
                    $composite = self::composePixel($sourceColor, $destination, $amount, $mode);
                    for ($channel = 0; $channel < 3; ++$channel) { $pixels[$outputOffset + $channel] = chr($composite[$channel]); }
                    $pixels[$outputOffset + 3] = "\xff";
                }
            }
            $this->cache[$key] = base64_encode(self::png($width, $height, $pixels));
        }
        $uri = 'data:image/png;base64,' . $this->cache[$key];
        return '<image class="fg-native-divider" x="' . $imageX . '" y="' . $imageY
            . '" width="' . $width . '" height="' . $height . '" href="' . $uri . '" xlink:href="'
            . $uri . '" style="image-rendering:pixelated"/>';
    }
}

// ===== NativeTextRaster.php =====
/** Genuine AVM1 device-text coverage and integer pixel composition. */


final class NativeTextRaster
{
    private $runtime;
    private $fontDirectory;
    public function __construct(array $runtime = array(), $fontDirectory = null)
    {
        $this->runtime = $runtime;
        $this->fontDirectory = $fontDirectory ?: dirname(__DIR__, 2) . '/includes/font/graph';
    }

    private $ft;
    private $library;
    private $face;
    private $fontDescription;
    private $fontFingerprint;
    private $freetypeVersion;
    private $glyphs = array();
    private $baseline;

    /**
     * Resolve the requested device font on the host. An explicit font path is
     * trusted deployment configuration, never an XML/request parameter. Font
     * files can be configured; the verified open-source device face is bundled.
     */
    private function fontFile(): array
    {
        $explicit = RuntimeConfig::value($this->runtime, 'device_font_path', 'FLASH_GRAPH_FONT_PATH');
        if ($explicit !== null && $explicit !== false && $explicit !== '') {
            if (!is_file($explicit) || !is_readable($explicit)) {
                throw new \RuntimeException('The configured graph device font cannot be read.');
            }
            return array($explicit, max(0, (int) RuntimeConfig::value($this->runtime, 'device_font_index', 'FLASH_GRAPH_FONT_INDEX')));
        }
        $bundledFont = $this->fontDirectory . '/LiberationSans-Bold.ttf';
        if (is_file($bundledFont) && is_readable($bundledFont)) {
            return array($bundledFont, 0);
        }
        try {
            $fc = \FFI::cdef('typedef struct _FcPattern FcPattern;
                typedef struct _FcConfig FcConfig;
                int FcInit(void);
                FcPattern *FcNameParse(const unsigned char *name);
                int FcConfigSubstitute(FcConfig *config, FcPattern *pattern, int kind);
                void FcDefaultSubstitute(FcPattern *pattern);
                FcPattern *FcFontMatch(FcConfig *config, FcPattern *pattern, int *result);
                int FcPatternGetString(const FcPattern *pattern, const char *object, int n, unsigned char **value);
                int FcPatternGetInteger(const FcPattern *pattern, const char *object, int n, int *value);
                void FcPatternDestroy(FcPattern *pattern);',
                RuntimeConfig::value($this->runtime, 'fontconfig_library', 'FLASH_GRAPH_FONTCONFIG_LIBRARY') ?: 'libfontconfig.so.1');
            if (!$fc->FcInit()) { throw new \RuntimeException('Fontconfig could not initialize.'); }
            $request = 'Arial:weight=bold:pixelsize=10';
            $name = $fc->new('unsigned char[' . (strlen($request) + 1) . ']');
            \FFI::memcpy($name, $request, strlen($request));
            $pattern = $fc->FcNameParse($name);
            if (\FFI::isNull($pattern)) { throw new \RuntimeException('The graph font request could not be parsed.'); }
            $fc->FcConfigSubstitute(null, $pattern, 0);
            $fc->FcDefaultSubstitute($pattern);
            $result = $fc->new('int');
            $matched = $fc->FcFontMatch(null, $pattern, \FFI::addr($result));
            $fc->FcPatternDestroy($pattern);
            if (\FFI::isNull($matched)) { throw new \RuntimeException('No graph device font was found.'); }
            try {
                $file = $fc->new('unsigned char *');
                $index = $fc->new('int');
                if ($fc->FcPatternGetString($matched, 'file', 0, \FFI::addr($file)) !== 0) {
                    throw new \RuntimeException('The graph device font has no readable file.');
                }
                $fc->FcPatternGetInteger($matched, 'index', 0, \FFI::addr($index));
                return array(\FFI::string($fc->cast('char *', $file)), $index->cdata);
            } finally { $fc->FcPatternDestroy($matched); }
        } catch (\Throwable $error) {
            throw new \RuntimeException('Exact graph text requires an installed device font. Set FLASH_GRAPH_FONT_PATH to the intended Arial Bold font file.', 0, $error);
        }
    }

    private function load(): void
    {
        if ($this->face !== null) { return; }
        if (!class_exists('FFI')) {
            throw new \RuntimeException('Exact graph text requires PHP FFI with ffi.enable=true and the FreeType library.');
        }
        // Public FreeType API structure prefixes; layouts use the platform's C
        // integer sizes. See https://freetype.org/freetype2/docs/reference/.
        $declarations = 'typedef signed long FT_Long;
            typedef unsigned long FT_ULong;
            typedef signed long FT_Pos;
            typedef signed long FT_Fixed;
            typedef signed int FT_Int32;
            typedef struct FT_LibraryRec_ *FT_Library;
            typedef struct FT_FaceRec_ *FT_Face;
            typedef struct FT_GlyphSlotRec_ *FT_GlyphSlot;
            typedef struct FT_SizeRec_ *FT_Size;
            typedef struct FT_CharMapRec_ *FT_CharMap;
            typedef struct {void *data; void (*finalizer)(void *);} FT_Generic;
            typedef struct {FT_Pos x; FT_Pos y;} FT_Vector;
            typedef struct {FT_Pos xMin; FT_Pos yMin; FT_Pos xMax; FT_Pos yMax;} FT_BBox;
            typedef struct {unsigned int rows; unsigned int width; int pitch; unsigned char *buffer; unsigned short num_grays; unsigned char pixel_mode; unsigned char palette_mode; void *palette;} FT_Bitmap;
            typedef struct {FT_Pos width; FT_Pos height; FT_Pos horiBearingX; FT_Pos horiBearingY; FT_Pos horiAdvance; FT_Pos vertBearingX; FT_Pos vertBearingY; FT_Pos vertAdvance;} FT_Glyph_Metrics;
            typedef struct {unsigned short x_ppem; unsigned short y_ppem; FT_Fixed x_scale; FT_Fixed y_scale; FT_Pos ascender; FT_Pos descender; FT_Pos height; FT_Pos max_advance;} FT_Size_Metrics;
            struct FT_SizeRec_ {FT_Face face; FT_Generic generic; FT_Size_Metrics metrics;};
            struct FT_GlyphSlotRec_ {FT_Library library; FT_Face face; FT_GlyphSlot next; unsigned int glyph_index; FT_Generic generic; FT_Glyph_Metrics metrics; FT_Fixed linearHoriAdvance; FT_Fixed linearVertAdvance; FT_Vector advance; unsigned int format; FT_Bitmap bitmap; int bitmap_left; int bitmap_top;};
            struct FT_FaceRec_ {FT_Long num_faces; FT_Long face_index; FT_Long face_flags; FT_Long style_flags; FT_Long num_glyphs; char *family_name; char *style_name; int num_fixed_sizes; void *available_sizes; int num_charmaps; FT_CharMap *charmaps; FT_Generic generic; FT_BBox bbox; unsigned short units_per_EM; short ascender; short descender; short height; short max_advance_width; short max_advance_height; short underline_position; short underline_thickness; FT_GlyphSlot glyph; FT_Size size; FT_CharMap charmap;};
            int FT_Init_FreeType(FT_Library *library);
            int FT_Done_FreeType(FT_Library library);
            void FT_Library_Version(FT_Library library, int *major, int *minor, int *patch);
            int FT_New_Face(FT_Library library, const char *filepath, FT_Long index, FT_Face *face);
            int FT_Done_Face(FT_Face face);
            int FT_Set_Pixel_Sizes(FT_Face face, unsigned int width, unsigned int height);
            int FT_Load_Char(FT_Face face, FT_ULong code, FT_Int32 flags);';
        try {
            $this->ft = \FFI::cdef($declarations, RuntimeConfig::value($this->runtime, 'device_freetype_library', 'FLASH_GRAPH_FREETYPE_LIBRARY') ?: 'libfreetype.so.6');
            $this->library = $this->ft->new('FT_Library');
            if ($this->ft->FT_Init_FreeType(\FFI::addr($this->library)) !== 0) {
                throw new \RuntimeException('FreeType initialization failed.');
            }
            $major = $this->ft->new('int'); $minor = $this->ft->new('int'); $patch = $this->ft->new('int');
            $this->ft->FT_Library_Version($this->library, \FFI::addr($major), \FFI::addr($minor), \FFI::addr($patch));
            $this->freetypeVersion = $major->cdata . '.' . $minor->cdata . '.' . $patch->cdata;
            list($path, $index) = $this->fontFile();
            $face = $this->ft->new('FT_Face');
            if ($this->ft->FT_New_Face($this->library, $path, $index, \FFI::addr($face)) !== 0
                || $this->ft->FT_Set_Pixel_Sizes($face, 0, 10) !== 0) {
                throw new \RuntimeException('The graph device font could not be loaded at its original size.');
            }
            $this->face = $face;
            $this->baseline = 2 + (int) ($face->size->metrics->ascender / 64);
            $this->fontDescription = trim(\FFI::string($face->family_name) . ' ' . \FFI::string($face->style_name));
            $this->fontFingerprint = hash_file('sha256', $path);
        } catch (\Throwable $error) {
            throw new \RuntimeException('Exact graph text requires PHP FFI enabled, FreeType, and a resolvable Arial Bold device font. ' . $error->getMessage(), 0, $error);
        }
    }

    /** Reproducible device-font identity without exposing its filesystem path. */
    public function profile(): array
    {
        $this->load();
        return array('requestedFont' => 'Arial Bold', 'resolvedFont' => $this->fontDescription,
            'fontSha256' => $this->fontFingerprint, 'freetypeVersion' => $this->freetypeVersion);
    }

    public function __destruct()
    {
        if ($this->ft !== null) {
            if ($this->face !== null) { $this->ft->FT_Done_Face($this->face); }
            if ($this->library !== null && !\FFI::isNull($this->library)) { $this->ft->FT_Done_FreeType($this->library); }
        }
    }

    private function glyph($code): array
    {
        if (!isset($this->glyphs[$code])) {
            // FT_LOAD_RENDER with default normal hinting supplies the native
            // eight-bit coverage and hinted integer advance. Device fonts do
            // not use the embedded-font advance rule.
            if ($this->ft->FT_Load_Char($this->face, $code, 4) !== 0) {
                throw new \RuntimeException('A graph device-font character could not be rasterized.');
            }
            $glyph = $this->face->glyph;
            $bitmap = $glyph->bitmap;
            $rows = (int) $bitmap->rows; $width = (int) $bitmap->width; $pitch = (int) $bitmap->pitch;
            if ($rows && $width && $bitmap->pixel_mode !== 2) {
                throw new \RuntimeException('The graph device font did not produce eight-bit grayscale coverage.');
            }
            $buffer = $rows && $width ? \FFI::string($this->ft->cast('char *', $bitmap->buffer), $rows * abs($pitch)) : '';
            $coverage = '';
            for ($row = 0; $row < $rows; ++$row) {
                $coverage .= substr($buffer, ($pitch >= 0 ? $row : $rows - 1 - $row) * abs($pitch), $width);
            }
            $this->glyphs[$code] = array('advance' => (int) ($glyph->advance->x / 64),
                'left' => (int) $glyph->bitmap_left, 'top' => (int) $glyph->bitmap_top,
                'width' => $width, 'height' => $rows, 'coverage' => $coverage);
        }
        return $this->glyphs[$code];
    }

    private static function codepoints($text): array
    {
        $characters = preg_split('//u', $text, -1, PREG_SPLIT_NO_EMPTY);
        if ($characters === false) { throw new \InvalidArgumentException('Invalid graph label text.'); }
        return array_map(function ($character) {
            $b = array_values(unpack('C*', $character));
            if ($b[0] < 128) { return $b[0]; }
            if ($b[0] < 224) { return (($b[0] & 31) << 6) | ($b[1] & 63); }
            if ($b[0] < 240) { return (($b[0] & 15) << 12) | (($b[1] & 63) << 6) | ($b[2] & 63); }
            return (($b[0] & 7) << 18) | (($b[1] & 63) << 12) | (($b[2] & 63) << 6) | ($b[3] & 63);
        }, $characters);
    }

    /** Render any text from the configured font, without storing label images. */
    public function field($text, $color, $align, callable $background, $width = 49, $height = 15): array
    {
        $this->load();
        $glyphs = array_map(array($this, 'glyph'), self::codepoints((string) $text));
        $textWidth = array_sum(array_column($glyphs, 'advance'));
        $cursor = $align === 'right' ? max(2, $width - 3 - $textWidth) : 2;
        $start = $cursor;
        $pixels = str_repeat("\0", $width * $height * 4);
        $foreground = array(($color >> 16) & 255, ($color >> 8) & 255, $color & 255);
        foreach ($glyphs as $glyph) {
            for ($row = 0; $row < $glyph['height']; ++$row) {
                $y = $this->baseline - $glyph['top'] + $row;
                if ($y < 2 || $y >= $height - 2) { continue; }
                for ($column = 0; $column < $glyph['width']; ++$column) {
                    $x = $cursor + $glyph['left'] + $column;
                    // Clip the complete field once; preserve interior glyph
                    // overhangs rather than trimming every character bitmap.
                    if ($x < 2 || $x >= $width - 2) { continue; }
                    $coverage = ord($glyph['coverage'][$row * $glyph['width'] + $column]);
                    if ($coverage === 0) { continue; }
                    $alpha = $coverage - 1;
                    $offset = ($y * $width + $x) * 4;
                    $destination = ord($pixels[$offset + 3]) !== 0
                        ? array(ord($pixels[$offset]), ord($pixels[$offset + 1]), ord($pixels[$offset + 2]))
                        : $background($x, $y);
                    for ($channel = 0; $channel < 3; ++$channel) {
                        $pixels[$offset + $channel] = chr(intdiv($foreground[$channel] * $alpha, 256)
                            + intdiv($destination[$channel] * (255 - $alpha), 256));
                    }
                    $pixels[$offset + 3] = "\xff";
                }
            }
            $cursor += $glyph['advance'];
        }
        return array('png' => NativeStaticRaster::png($width, $height, $pixels), 'rgba' => $pixels,
            'textWidth' => $textWidth, 'start' => $start, 'baseline' => $this->baseline,
            'resolvedFont' => $this->fontDescription);
    }
}

// ===== NativeEmbeddedTextRaster.php =====
/** Pixel coverage derived directly from the supplied SWF's embedded outlines. */


final class NativeEmbeddedTextRaster
{
    private $glyphPixels = array();

    private function pixels(array $font, $code, $size): array
    {
        $key = $font['id'] . ':' . $code . ':' . $size;
        if (isset($this->glyphPixels[$key])) { return $this->glyphPixels[$key]; }
        $path = $font['glyphs'][(string) $code]['path'];
        if ($path === '') { return $this->glyphPixels[$key] = array(); }
        if (preg_match('/[^MLZ\d.\s-]/', $path)) {
            throw new \RuntimeException('The original pixel font contains an unsupported outline command.');
        }
        preg_match_all('/[MLZ]|-?\d+(?:\.\d+)?/', $path, $matches);
        $tokens = $matches[0]; $contours = array(); $current = array();
        $scale = $size / $font['unitsPerEm'];
        $minX = INF; $minY = INF; $maxX = -INF; $maxY = -INF;
        for ($index = 0; $index < count($tokens);) {
            $command = $tokens[$index++];
            if ($command === 'Z') {
                if ($current) { $contours[] = $current; $current = array(); }
                continue;
            }
            if ($command === 'M' && $current) { $contours[] = $current; $current = array(); }
            $x = (float) $tokens[$index++] * $scale; $y = (float) $tokens[$index++] * $scale;
            $current[] = array($x, $y);
            $minX = min($minX, $x); $maxX = max($maxX, $x);
            $minY = min($minY, $y); $maxY = max($maxY, $y);
        }
        if ($current) { $contours[] = $current; }
        $pixels = array();
        for ($y = (int) floor($minY); $y < (int) ceil($maxY); ++$y) {
            for ($x = (int) floor($minX); $x < (int) ceil($maxX); ++$x) {
                $inside = false; $px = $x + 0.5; $py = $y + 0.5;
                foreach ($contours as $polygon) {
                    for ($i = 0, $j = count($polygon) - 1; $i < count($polygon); $j = $i++) {
                        list($x0, $y0) = $polygon[$j]; list($x1, $y1) = $polygon[$i];
                        if (($y0 > $py) !== ($y1 > $py)
                            && $px < ($x1 - $x0) * ($py - $y0) / ($y1 - $y0) + $x0) {
                            $inside = !$inside;
                        }
                    }
                }
                if ($inside) { $pixels[] = array($x, $y); }
            }
        }
        return $this->glyphPixels[$key] = $pixels;
    }

    /**
     * Native small-text glyphs are binary pixels. Flash activates the fixed
     * TextField's inner clip only when its text exceeds the available width;
     * that clipping rectangle has four-by-four coverage at fractional edges.
     * All glyphs are obtained from original outline data, never label captures.
     */
    public function field(array $font, array $codes, $size, $x, $top, $color, $background,
        $clipLeft, $clipTop, $clipWidth, $clipHeight): array
    {
        $scale = $size / $font['unitsPerEm'];
        $advances = array(); $textWidth = 0;
        foreach ($codes as $code) {
            if (!isset($font['glyphs'][(string) $code])) { continue; }
            $advances[$code] = (int) ceil(floor($font['glyphs'][(string) $code]['advance'] * $scale * 20) / 20);
            $textWidth += $advances[$code];
        }
        $clipped = $textWidth > $clipWidth;
        $clipRight = $clipLeft + $clipWidth; $clipBottom = $clipTop + $clipHeight;
        $gutter = $clipped ? 0 : 2;
        $imageX = (int) floor($clipLeft) - $gutter; $imageY = (int) floor($clipTop) - $gutter;
        $width = (int) ceil($clipRight) + $gutter - $imageX;
        $height = (int) ceil($clipBottom) + $gutter - $imageY;
        $cursor = (int) floor($x);
        $baseline = (int) floor($top + floor($font['ascent'] * $scale * 20) / 20 + 0.5);
        $coverage = array();
        foreach ($codes as $code) {
            if (!isset($font['glyphs'][(string) $code])) { continue; }
            foreach ($this->pixels($font, $code, $size) as $pixel) {
                $px = $cursor + $pixel[0]; $py = $baseline + $pixel[1];
                if ($px < $imageX || $px >= $imageX + $width || $py < $imageY || $py >= $imageY + $height) { continue; }
                $count = $clipped ? 0 : 16;
                if ($clipped) {
                    for ($subY = 0; $subY < 4; ++$subY) {
                        $sampleY = $py + $subY / 4;
                        if ($sampleY < $clipTop || $sampleY >= $clipBottom) { continue; }
                        for ($subX = 0; $subX < 4; ++$subX) {
                            $sampleX = $px + ($subX + 0.5) / 4;
                            if ($sampleX >= $clipLeft && $sampleX < $clipRight) { ++$count; }
                        }
                    }
                }
                if ($count) { $coverage[($py - $imageY) * $width + $px - $imageX] = $count; }
            }
            $cursor += $advances[$code];
        }
        $foreground = array(($color >> 16) & 255, ($color >> 8) & 255, $color & 255);
        $destination = array(($background >> 16) & 255, ($background >> 8) & 255, $background & 255);
        $rgba = str_repeat("\0", $width * $height * 4);
        foreach ($coverage as $index => $amount) {
            $offset = $index * 4;
            for ($channel = 0; $channel < 3; ++$channel) {
                $rgba[$offset + $channel] = chr(intdiv($foreground[$channel] * $amount + $destination[$channel] * (16 - $amount), 16));
            }
            $rgba[$offset + 3] = "\xff";
        }
        return array('x' => $imageX, 'y' => $imageY, 'width' => $width, 'height' => $height,
            'png' => NativeStaticRaster::png($width, $height, $rgba), 'rgba' => $rgba,
            'textWidth' => $textWidth, 'clipped' => $clipped);
    }
}

// ===== NativeLineRaster.php =====
/** Adobe classic vector coverage, reconstructed from independent native probes. */

final class NativeLineRaster
{
    private $width;
    private $height;
    private $hintAxes;
    private $bits = array();
    private $normal = array(0, 0);
    private $quad = array();

    public function __construct($width, $height, $hintAxes = true)
    {
        $this->width = (int) $width;
        $this->height = (int) $height;
        $this->hintAxes = (bool) $hintAxes;
    }

    /** The HIGH-quality rasterizer works on a nearest-quarter-pixel lattice. */
    private static function quarter($coordinate): int
    {
        return (int) floor($coordinate * 4 + 0.5);
    }

    private function sample($x, $y): void
    {
        if ($x < 0 || $y < 0 || $x >= $this->width * 4 || $y >= $this->height * 4) { return; }
        $index = intdiv($y, 4) * $this->width + intdiv($x, 4);
        $bit = 1 << (($y & 3) * 4 + ($x & 3));
        $this->bits[$index] = ($this->bits[$index] ?? 0) | $bit;
    }

    /** Vertices are in quarter pixels; sample X at i+1/2 and Y at j. */
    private function polygon(array $vertices): void
    {
        $minimum = INF; $maximum = -INF;
        foreach ($vertices as $vertex) {
            $minimum = min($minimum, $vertex[1]);
            $maximum = max($maximum, $vertex[1]);
        }
        $first = max(0, (int) ceil($minimum));
        $last = min($this->height * 4, (int) ceil($maximum));
        $count = count($vertices);
        for ($y = $first; $y < $last; ++$y) {
            $crossings = array();
            for ($i = 0; $i < $count; ++$i) {
                list($x0, $y0) = $vertices[$i];
                list($x1, $y1) = $vertices[($i + 1) % $count];
                if (($y0 <= $y && $y < $y1) || ($y1 <= $y && $y < $y0)) {
                    $direction = $y0 < $y1 ? 1 : -1;
                    if ($y1 < $y0) { $temp = $x0; $x0 = $x1; $x1 = $temp; $temp = $y0; $y0 = $y1; $y1 = $temp; }
                    $step = (int) (($x1 - $x0) * 65536 / ($y1 - $y0));
                    $crossings[] = array('x' => $x0 + $step * ($y - $y0) / 65536, 'direction' => $direction);
                }
            }
            usort($crossings, function ($a, $b) { return $a['x'] <=> $b['x']; });
            $winding = 0;
            for ($i = 0; $i + 1 < count($crossings); ++$i) {
                $winding += $crossings[$i]['direction'];
                if ($winding === 0) { continue; }
                // Flash excludes the left boundary and includes the right one.
                $left = max(0, (int) floor($crossings[$i]['x'] - 0.5 + 1e-9) + 1);
                $right = min($this->width * 4, (int) floor($crossings[$i + 1]['x'] - 0.5 + 1e-9) + 1);
                for ($x = $left; $x < $right; ++$x) { $this->sample($x, $y); }
            }
        }
    }

    private function circle($x, $y): void
    {
        for ($py = max(0, $y - 2); $py <= min($this->height * 4 - 1, $y + 2); ++$py) {
            for ($px = max(0, $x - 3); $px <= min($this->width * 4 - 1, $x + 2); ++$px) {
                $dx = $px + 0.5 - $x; $dy = $py - $y;
                if ($dx * $dx + $dy * $dy <= 4) { $this->sample($px, $py); }
            }
        }
    }

    private function segment(array $start, array $end): bool
    {
        list($x0, $y0) = $start; list($x1, $y1) = $end;
        $dx = $x1 - $x0; $dy = $y1 - $y0;
        $length = hypot($dx, $dy);
        if ($length === 0.0) { return false; }
        $nx = (int) floor(-2 * $dy / $length + 0.5);
        $ny = (int) floor(2 * $dx / $length + 0.5);
        $this->normal = array($nx, $ny);
        // Native one-pixel axis-aligned pens have an additional pixel snap.
        if ($this->hintAxes && $dy === 0) { $y0 = $y1 = (int) floor($y0 / 4) * 4 + 2; }
        if ($this->hintAxes && $dx === 0) { $x0 = $x1 = (int) floor($x0 / 4) * 4 + 2; }
        $this->quad = array(
            array($x0 + $nx, $y0 + $ny), array($x1 + $nx, $y1 + $ny),
            array($x1 - $nx, $y1 - $ny), array($x0 - $nx, $y0 - $ny)
        );
        return true;
    }

    /** Independent subpaths share coverage, as shapes within one Flash pen do. */
    public function commands(array $commands): array
    {
        $this->bits = array();
        $previous = null; $left = array(); $right = array();
        foreach ($commands as $command) {
            if ($command[0] === 'M') {
                if (count($left) > 0) { $this->polygon(array_merge($left, array_reverse($right))); }
                $left = array(); $right = array();
                $previous = array(self::quarter($command[1]), self::quarter($command[2]));
            } elseif ($command[0] === 'L' && $previous !== null) {
                $next = array(self::quarter($command[1]), self::quarter($command[2]));
                if ($this->segment($previous, $next)) {
                    $left[] = $this->quad[0]; $left[] = $this->quad[1];
                    $right[] = $this->quad[3]; $right[] = $this->quad[2];
                }
                $previous = $next;
            } else {
                throw new \InvalidArgumentException('Unsupported native raster command.');
            }
        }
        if (count($left) > 0) { $this->polygon(array_merge($left, array_reverse($right))); }
        $coverage = array();
        foreach ($this->bits as $index => $bits) {
            $coverage[$index] = self::coverageOfMask($bits);
        }
        return $coverage;
    }

    public function sampleMasks(): array
    {
        return $this->bits;
    }

    public static function coverageOfMask($bits): int
    {
        $bits = $bits - (($bits >> 1) & 0x5555);
        $bits = ($bits & 0x3333) + (($bits >> 2) & 0x3333);
        $bits = ($bits + ($bits >> 4)) & 0x0f0f;
        return ($bits + ($bits >> 8)) & 0x1f;
    }
}

// ===== NativeCurveRaster.php =====
/**
 * Classic Flash HIGH-quality filled-path coverage on its quarter-pixel grid.
 *
 * The fixed-point arithmetic and normalization rules were reconstructed from
 * independent Adobe Flash Player 32.0.0.465 probes and read-only binary analysis.
 * This class contains no Adobe executable code and has no Flash dependency.
 */

final class NativeCurveRaster
{
    private $width;
    private $height;
    private $rows = array();
    private $bits = array();

    public function __construct($width, $height)
    {
        $this->width = (int) $width;
        $this->height = (int) $height;
        if ($this->width <= 0 || $this->height <= 0) {
            throw new \InvalidArgumentException('Raster dimensions must be positive.');
        }
    }

    private static function signed32($value): int
    {
        $value &= 0xffffffff;
        return $value >= 0x80000000 ? $value - 0x100000000 : $value;
    }

    private static function point($x, $y, $quarterCoordinates): array
    {
        $scale = $quarterCoordinates ? 1 : 4;
        return array((int) floor($x * $scale + 0.5), (int) floor($y * $scale + 0.5));
    }

    private function crossing($y, $x, $direction): void
    {
        if ($y >= 0 && $y < $this->height * 4) {
            $this->rows[$y][] = array($x, $direction);
        }
    }

    /** A signed 16.16 straight-edge increment, evaluated from the lower end. */
    private function line(array $start, array $end): void
    {
        if ($start[1] === $end[1]) { return; }
        $direction = $end[1] > $start[1] ? 1 : -1;
        if ($direction < 0) { $temporary = $start; $start = $end; $end = $temporary; }
        $step = intdiv(($end[0] - $start[0]) * 65536, $end[1] - $start[1]);
        $first = max(0, $start[1]);
        $last = min($this->height * 4, $end[1]);
        $x = $start[0] * 65536 + $step * ($first - $start[1]);
        for ($y = $first; $y < $last; ++$y, $x += $step) {
            $this->crossing($y, ($x + 32768) >> 16, $direction);
        }
    }

    /** Integer de Casteljau interpolation with native nearest rounding. */
    private static function interpolate(array $start, array $end, $fraction): array
    {
        return array(
            $start[0] + ((($end[0] - $start[0]) * $fraction + 32768) >> 16),
            $start[1] + ((($end[1] - $start[1]) * $fraction + 32768) >> 16)
        );
    }

    private function quadratic(array $start, array $control, array $end, $depth = 0): void
    {
        if ($depth > 16) { return; }
        $originalControl = $control;
        $minimum = min($start[1], $end[1]);
        $maximum = max($start[1], $end[1]);
        $outside = $control[1] < $minimum ? $minimum - $control[1]
            : ($control[1] > $maximum ? $control[1] - $maximum : 0);

        // A control point just outside the vertical range is clamped. Larger
        // excursions split at the vertical extremum using a 16.16 parameter.
        if ($outside > 2) {
            $numerator = $start[1] - $control[1];
            $denominator = $start[1] - 2 * $control[1] + $end[1];
            $twiceFraction = intdiv($numerator * 131072, $denominator);
            $fraction = ($twiceFraction >> 1) + ($twiceFraction & 1);
            $firstControl = self::interpolate($start, $control, $fraction);
            $lastControl = self::interpolate($control, $end, $fraction);
            $middle = self::interpolate($firstControl, $lastControl, $fraction);
            $this->quadratic($start, $firstControl, $middle, $depth + 1);
            $this->quadratic($middle, $lastControl, $end, $depth + 1);
            return;
        }
        if ($outside !== 0) { $control[1] = $control[1] < $minimum ? $minimum : $maximum; }

        // The SWF 8 path builder limits both coordinate spans to 256 quarter
        // units. Its half split floors each midpoint separately.
        if (abs($end[1] - $start[1]) > 256 || abs($end[0] - $start[0]) > 256) {
            $firstControl = array(($start[0] + $originalControl[0]) >> 1, ($start[1] + $originalControl[1]) >> 1);
            $lastControl = array(($originalControl[0] + $end[0]) >> 1, ($originalControl[1] + $end[1]) >> 1);
            $middle = array(($firstControl[0] + $lastControl[0]) >> 1, ($firstControl[1] + $lastControl[1]) >> 1);
            $this->quadratic($start, $firstControl, $middle, $depth + 1);
            $this->quadratic($middle, $lastControl, $end, $depth + 1);
            return;
        }
        if ($start[1] === $end[1]) { return; }

        $direction = $end[1] > $start[1] ? 1 : -1;
        if ($direction < 0) { $temporary = $start; $start = $end; $end = $temporary; }
        $flatX = abs((($start[0] + $end[0]) >> 1) - $control[0]);
        $flatY = abs((($start[1] + $end[1]) >> 1) - $control[1]);
        if ($flatX + $flatY - (min($flatX, $flatY) >> 1) <= 1) {
            if ($direction > 0) { $this->line($start, $end); }
            else { $this->line($end, $start); }
            return;
        }

        $steps = 2 * ($end[1] - $start[1]);
        $reciprocal = intdiv(16777216, $steps);
        $squaredReciprocal = ($reciprocal * $reciprocal + 8388608) >> 24;
        $dx = self::signed32(2 * ($control[0] - $start[0]) * $reciprocal);
        $dy = self::signed32(2 * ($control[1] - $start[1]) * $reciprocal);
        $ddx = self::signed32(2 * ($start[0] - 2 * $control[0] + $end[0]) * $squaredReciprocal);
        $ddy = self::signed32(2 * ($start[1] - 2 * $control[1] + $end[1]) * $squaredReciprocal);
        $x = self::signed32($start[0] * 65536);
        $y = self::signed32($start[1] * 65536);
        $remaining = $steps;
        $first = max(0, $start[1]);
        $last = min($this->height * 4, $end[1]);
        for ($row = $first; $row < $last; ++$row) {
            $target = $row * 65536;
            while ($y < $target && $remaining >= 0) {
                $x = self::signed32($x + ($dx >> 8));
                $y = self::signed32($y + ($dy >> 8));
                $dx = self::signed32($dx + $ddx);
                $dy = self::signed32($dy + $ddy);
                --$remaining;
            }
            $this->crossing($row, ($x + 32768) >> 16, $direction);
        }
    }

    private function span($y, $left, $right): void
    {
        $left = max(0, $left);
        $right = min($this->width * 4, $right);
        $rowOffset = intdiv($y, 4) * $this->width;
        $bitRow = ($y & 3) * 4;
        while ($left < $right) {
            $pixel = intdiv($left, 4);
            $end = min($right, ($pixel + 1) * 4);
            $mask = ((1 << ($end - $left)) - 1) << ($bitRow + ($left & 3));
            $index = $rowOffset + $pixel;
            $this->bits[$index] = ($this->bits[$index] ?? 0) | $mask;
            $left = $end;
        }
    }

    /**
     * Fill M/L/Q/Z commands with nonzero winding. Open subpaths close implicitly.
     * Coordinates are pixels by default; true accepts integer quarter pixels.
     * Drawing API twip truncation, if needed, precedes this coverage operation.
     * Returns pixelIndex => number of occupied subpixel samples (1 through 16).
     */
    public function commands(array $commands, $quarterCoordinates = false): array
    {
        $this->rows = array();
        $this->bits = array();
        $current = null;
        $first = null;
        foreach ($commands as $command) {
            $kind = $command[0];
            if ($kind === 'M') {
                if ($current !== null && $first !== null && $current !== $first) { $this->line($current, $first); }
                $current = self::point($command[1], $command[2], $quarterCoordinates);
                $first = $current;
            } elseif ($kind === 'L' && $current !== null) {
                $next = self::point($command[1], $command[2], $quarterCoordinates);
                $this->line($current, $next);
                $current = $next;
            } elseif ($kind === 'Q' && $current !== null) {
                $control = self::point($command[1], $command[2], $quarterCoordinates);
                $next = self::point($command[3], $command[4], $quarterCoordinates);
                $this->quadratic($current, $control, $next);
                $current = $next;
            } elseif ($kind === 'Z' && $current !== null) {
                $this->line($current, $first);
                $current = $first;
            } else {
                throw new \InvalidArgumentException('Unsupported native filled-path command.');
            }
        }
        if ($current !== null && $first !== null && $current !== $first) { $this->line($current, $first); }

        foreach ($this->rows as $y => $crossings) {
            usort($crossings, function ($a, $b) { return $a[0] <=> $b[0]; });
            $winding = 0;
            $count = count($crossings);
            for ($i = 0; $i + 1 < $count; ++$i) {
                $winding += $crossings[$i][1];
                if ($winding !== 0) { $this->span($y, $crossings[$i][0], $crossings[$i + 1][0]); }
            }
        }
        $this->rows = array();
        $coverage = array();
        foreach ($this->bits as $index => $bits) { $coverage[$index] = self::coverageOfMask($bits); }
        return $coverage;
    }

    public function sampleMasks(): array
    {
        return $this->bits;
    }

    public static function coverageOfMask($bits): int
    {
        $bits = $bits - (($bits >> 1) & 0x5555);
        $bits = ($bits & 0x3333) + (($bits >> 2) & 0x3333);
        $bits = ($bits + ($bits >> 4)) & 0x0f0f;
        return ($bits + ($bits >> 8)) & 0x1f;
    }
}

// ===== NativeStrokeRaster.php =====
/**
 * Original graph.swf's one-pixel, uncapped Flash pen, including quadratic paths.
 * Geometry is reconstructed from independent native probes and read-only
 * analysis. No Adobe code or reference graph image is used at runtime.
 */


final class NativeStrokeRaster
{
    private $width;
    private $height;
    private $raster;

    public function __construct($width, $height)
    {
        $this->width = (int) $width;
        $this->height = (int) $height;
    }

    private static function f32($value): float
    {
        return unpack('f', pack('f', (float) $value))[1];
    }

    private static function point($x, $y): array
    {
        return array((int) floor($x * 4 + 0.5), (int) floor($y * 4 + 0.5));
    }

    private static function subtract(array $a, array $b): array
    {
        return array($a[0] - $b[0], $a[1] - $b[1]);
    }

    private static function midpoint(array $a, array $b): array
    {
        return array(($a[0] + $b[0]) >> 1, ($a[1] + $b[1]) >> 1);
    }

    /** The native fast distance estimate used for subdivision and anchor choice. */
    private static function approximateLength(array $vector): int
    {
        $x = abs($vector[0]); $y = abs($vector[1]);
        return $x + $y - (min($x, $y) >> 1);
    }

    private static function floatLength(array $vector): float
    {
        $x = self::f32($vector[0]); $y = self::f32($vector[1]);
        return self::f32(sqrt(self::f32(self::f32($x * $x) + self::f32($y * $y))));
    }

    private static function integerLength(array $vector): int
    {
        return (int) round(self::floatLength($vector), 0, PHP_ROUND_HALF_EVEN);
    }

    /** Normals are rounded before the offset curve's control point is computed. */
    private static function normal(array $tangent): array
    {
        $length = self::floatLength($tangent);
        if ($length <= 0) { return array(0, 0); }
        $scale = self::f32(2 / $length);
        return array(
            (int) round(self::f32(self::f32(-$tangent[1]) * $scale), 0, PHP_ROUND_HALF_EVEN),
            (int) round(self::f32(self::f32($tangent[0]) * $scale), 0, PHP_ROUND_HALF_EVEN)
        );
    }

    private static function splitCurve(array $start, array $control, array $end, $depth = 0): array
    {
        $deviation = self::approximateLength(self::subtract($control, self::midpoint($start, $end)));
        if ($depth <= 4 && $deviation > 6
            && 2 * $deviation > self::approximateLength(self::subtract($start, $end))) {
            $first = self::midpoint($start, $control);
            $last = self::midpoint($control, $end);
            $middle = self::midpoint($first, $last);
            return array_merge(self::splitCurve($start, $first, $middle, $depth + 1),
                self::splitCurve($middle, $last, $end, $depth + 1));
        }
        return array(array($start, $control, $end));
    }

    /**
     * Flash scales the longer original tangent by the ratio of rounded chord
     * lengths. The ratio and multiplication use16.16 fixed-point arithmetic.
     * This deliberately reproduces the asymmetric inner/outer control points.
     */
    private static function offsetControl(array $start, array $control, array $end,
        array $offsetStart, array $offsetEnd): array
    {
        $before = self::integerLength(self::subtract($start, $end));
        $ratio = 65536;
        if ($before > 0) {
            $after = self::integerLength(self::subtract($offsetStart, $offsetEnd));
            $twice = intdiv($after * 131072, $before);
            $ratio = ($twice >> 1) + ($twice & 1);
        }
        $first = self::subtract($control, $start);
        $last = self::subtract($control, $end);
        if (self::approximateLength($first) > self::approximateLength($last)) {
            $anchor = $offsetStart; $tangent = $first;
        } else {
            $anchor = $offsetEnd; $tangent = $last;
        }
        return array($anchor[0] + (($tangent[0] * $ratio + 32768) >> 16),
            $anchor[1] + (($tangent[1] * $ratio + 32768) >> 16));
    }

    private static function closeOutline(array &$commands, array &$left, array &$right): void
    {
        if (!$left) { return; }
        $commands[] = array('M', $left[0][0][0], $left[0][0][1]);
        foreach ($left as $segment) {
            list($start, $control, $end) = $segment;
            $commands[] = array('L', $start[0], $start[1]);
            $commands[] = $control === null ? array('L', $end[0], $end[1])
                : array('Q', $control[0], $control[1], $end[0], $end[1]);
        }
        foreach (array_reverse($right) as $segment) {
            list($start, $control, $end) = $segment;
            $commands[] = array('L', $end[0], $end[1]);
            $commands[] = $control === null ? array('L', $start[0], $start[1])
                : array('Q', $control[0], $control[1], $start[0], $start[1]);
        }
        $commands[] = array('Z');
        $left = array(); $right = array();
    }

    /** Integer quarter-pixel boundary commands, useful for independent inspection. */
    public static function outline(array $commands): array
    {
        $result = array(); $left = array(); $right = array(); $previous = null;
        foreach ($commands as $command) {
            if ($command[0] === 'M') {
                self::closeOutline($result, $left, $right);
                $previous = self::point($command[1], $command[2]);
                continue;
            }
            if ($previous === null) { throw new \InvalidArgumentException('A pen path must begin with M.'); }
            $line = $command[0] === 'L';
            if ($line) {
                $next = self::point($command[1], $command[2]);
                if ($next === $previous) { $previous = $next; continue; }
                $parts = array(array($previous, self::midpoint($previous, $next), $next));
            } elseif ($command[0] === 'Q') {
                $control = self::point($command[1], $command[2]);
                $next = self::point($command[3], $command[4]);
                if ($previous === $control && $control === $next) { $previous = $next; continue; }
                $parts = self::splitCurve($previous, $control, $next);
            } else { throw new \InvalidArgumentException('Unsupported native pen command.'); }
            $previous = $next;
            foreach ($parts as $part) {
                list($start, $control, $end) = $part;
                $firstTangent = $line ? self::subtract($end, $start) : self::subtract($control, $start);
                $lastTangent = $line ? $firstTangent : self::subtract($end, $control);
                if ($firstTangent === array(0, 0)) { $firstTangent = self::subtract($end, $start); }
                if ($lastTangent === array(0, 0)) { $lastTangent = self::subtract($end, $start); }
                $firstNormal = self::normal($firstTangent); $lastNormal = self::normal($lastTangent);
                if ($line) {
                    if ($start[1] === $end[1]) { $start[1] = $end[1] = (int) floor($start[1] / 4) * 4 + 2; }
                    if ($start[0] === $end[0]) { $start[0] = $end[0] = (int) floor($start[0] / 4) * 4 + 2; }
                }
                foreach (array(1, -1) as $sign) {
                    $a = array($start[0] + $sign * $firstNormal[0], $start[1] + $sign * $firstNormal[1]);
                    $b = array($end[0] + $sign * $lastNormal[0], $end[1] + $sign * $lastNormal[1]);
                    $c = $line ? null : self::offsetControl($start, $control, $end, $a, $b);
                    if ($sign > 0) { $left[] = array($a, $c, $b); }
                    else { $right[] = array($a, $c, $b); }
                }
            }
        }
        self::closeOutline($result, $left, $right);
        return $result;
    }

    public function commands(array $commands): array
    {
        $curved = false;
        foreach ($commands as $command) { if ($command[0] === 'Q') { $curved = true; break; } }
        if ($curved) {
            $this->raster = new NativeCurveRaster($this->width, $this->height);
            return $this->raster->commands(self::outline($commands), true);
        }
        $this->raster = new NativeLineRaster($this->width, $this->height);
        return $this->raster->commands($commands);
    }

    public function sampleMasks(): array
    {
        return $this->raster === null ? array() : $this->raster->sampleMasks();
    }
}

// ===== NativeLoadingRaster.php =====
/** Pixel coverage of the original loading and failure artwork. */


final class NativeLoadingRaster
{
    private $geometry;

    public function __construct($assetDirectory = null)
    {
        $directory = $assetDirectory ?: dirname(__DIR__, 2) . '/images/graph_assets';
        $this->geometry = json_decode(file_get_contents($directory . '/native-raster/loading-vector.json'), true);
    }

    private static function image($x, $y, $width, $height, array $coverage, array $color, $attributes): string
    {
        $rgba = str_repeat("\0", $width * $height * 4);
        foreach ($coverage as $index => $amount) {
            $pixel = NativeStaticRaster::composePixel($color, array(66, 66, 66), $amount);
            $offset = $index * 4;
            $rgba[$offset] = chr($pixel[0]);
            $rgba[$offset + 1] = chr($pixel[1]);
            $rgba[$offset + 2] = chr($pixel[2]);
            $rgba[$offset + 3] = "\xff";
        }
        $uri = 'data:image/png;base64,' . base64_encode(NativeStaticRaster::png($width, $height, $rgba));
        return '<image x="' . $x . '" y="' . $y . '" width="' . $width . '" height="' . $height
            . '" href="' . $uri . '" xlink:href="' . $uri . '" style="image-rendering:pixelated" ' . $attributes . '/>';
    }

    public function spinnerFrame($frame, $attributes = ''): string
    {
        $spinner = $this->geometry['spinner'];
        $matrix = $spinner['frames'][$frame - 1];
        $parent = $spinner['parentScale16'];
        $linear = array();
        foreach ($matrix['linear16'] as $coefficient) {
            $linear[] = (($parent * $coefficient + 32768) >> 16) / 65536;
        }
        // Flash snaps the composed translation to its quarter-pixel lattice
        // independently of transforming the original shape's control points.
        $tx = floor(($spinner['parentTranslation'][0] + $parent / 65536 * $matrix['translation'][0]) * 4 + 0.5) / 4;
        $ty = floor(($spinner['parentTranslation'][1] + $parent / 65536 * $matrix['translation'][1]) * 4 + 0.5) / 4;
        $commands = array();
        foreach ($spinner['commands'] as $source) {
            $command = array($source[0]);
            for ($i = 1; $i < count($source); $i += 2) {
                $x = $source[$i]; $y = $source[$i + 1];
                $command[] = $linear[0] * $x + $linear[2] * $y + $tx - 44;
                $command[] = $linear[1] * $x + $linear[3] * $y + $ty - 80;
            }
            $commands[] = $command;
        }
        $raster = new NativeCurveRaster(16, 16);
        $coverage = $raster->commands($commands);
        $alpha = $spinner['fillAlpha'];
        $tone = intdiv(255 * $alpha + 66 * (256 - $alpha), 256);
        return self::image(44, 80, 16, 16, $coverage, array($tone, $tone, $tone), $attributes);
    }

    public function failureBorder(): string
    {
        $border = $this->geometry['errorBorder'];
        $commands = $border['commands'];
        foreach ($commands as &$command) {
            for ($i = 1; $i < count($command); $i += 2) { $command[$i] -= 42; $command[$i + 1] -= 76; }
        }
        unset($command);
        $raster = new NativeLineRaster(202, 46);
        $coverage = $raster->commands($commands);
        $rgb = $border['strokeRGB'];
        return self::image(42, 76, 202, 46, $coverage,
            array(($rgb >> 16) & 255, ($rgb >> 8) & 255, $rgb & 255), 'class="fg-failure-border" data-source-shape="110"');
    }
}

// ===== NativePieRaster.php =====
/** Original pie paths rendered with the Adobe classic4x4 vector rules. */


final class NativePieRaster
{
    private $width = 240;
    private $height = 220;
    private $samples = array();

    private static function single($value): float
    {
        return unpack('f', pack('f', (float) $value))[1];
    }

    /**
     * Adobe's AVM1 rotation setter interpolates quarter-degree table entries,
     * but uses the remaining angle in degrees as its interpolation weight.
     * It takes a single-precision angle and rounds the result to16.16.
     * Verified against 5,304 components from 1,326 independent native angles.
     */
    private static function sine($angle): float
    {
        $sign = $angle < 0 ? -1 : 1;
        $angle = fmod(abs($angle), 360.0);
        if ($angle >= 180) { $angle -= 180; $sign = -$sign; }
        $angle = self::single($angle);
        if ($angle > 90) { $angle = 180 - $angle; }
        $lower = floor($angle * 4) / 4;
        $weight = $angle - $lower;
        $a = sin(deg2rad($lower)); $b = sin(deg2rad($lower + 0.25));
        return floor($sign * ($a + ($b - $a) * $weight) * 65536 + 0.5) / 65536;
    }

    /** Native [a,b,c,d] matrix, including the float32(angle+90) cosine path. */
    public static function rotation($angle): array
    {
        $cosine = self::sine(abs($angle) + 90); $sine = self::sine($angle);
        return array($cosine, $sine, -$sine, $cosine);
    }

    private static function multiply(array $left, array $right): array
    {
        return array(
            self::single($left[0] * $right[0] + $left[2] * $right[1]),
            self::single($left[1] * $right[0] + $left[3] * $right[1]),
            self::single($left[0] * $right[2] + $left[2] * $right[3]),
            self::single($left[1] * $right[2] + $left[3] * $right[3])
        );
    }

    private static function channels($color): array
    {
        return array(($color >> 16) & 255, ($color >> 8) & 255, $color & 255);
    }

    public static function keyColor($paletteFrame, $frame): int
    {
        $palette = array(1 => 0xdd8e25, 2 => 0xa3db30, 3 => 0x6f9fc8);
        $base = $palette[$paletteFrame] ?? $palette[1];
        if ($frame <= 1) { return $base; }
        if ($frame >= 5) { return array(5 => 0xcccccc, 6 => 0x999999, 7 => 0x666666, 8 => 0)[$frame] ?? 0; }
        $alpha = ($frame - 1) * 64; $result = 0;
        foreach (array(16, 8, 0) as $shift) {
            $result |= ($alpha + intdiv((($base >> $shift) & 255) * (256 - $alpha), 256)) << $shift;
        }
        return $result;
    }

    /** Original static shape transform: snap its translation before vertices. */
    private function polygon(array $points, array $matrix, array $translation, array $color, $alpha = 255): void
    {
        if ($alpha === 0) { return; }
        $tx = floor($translation[0] * 4 + 0.5) / 4;
        $ty = floor($translation[1] * 4 + 0.5) / 4;
        $vertices = array(); $minimum = INF; $maximum = -INF;
        foreach ($points as $point) {
            $x = (int) floor(($matrix[0] * $point[0] + $matrix[2] * $point[1] + $tx) * 4 + 0.5);
            $y = (int) floor(($matrix[1] * $point[0] + $matrix[3] * $point[1] + $ty) * 4 + 0.5);
            $vertices[] = array($x, $y); $minimum = min($minimum, $y); $maximum = max($maximum, $y);
        }
        $count = count($vertices); $rgb = chr($color[0]) . chr($color[1]) . chr($color[2]);
        for ($y = max(0, $minimum); $y < min($this->height * 4, $maximum); ++$y) {
            $crossings = array();
            for ($i = 0; $i < $count; ++$i) {
                list($x0, $y0) = $vertices[$i]; list($x1, $y1) = $vertices[($i + 1) % $count];
                if (!(min($y0, $y1) <= $y && $y < max($y0, $y1))) { continue; }
                if ($y0 > $y1) { $swap = $x0; $x0 = $x1; $x1 = $swap; $swap = $y0; $y0 = $y1; $y1 = $swap; }
                $step = (int) (($x1 - $x0) * 65536 / ($y1 - $y0));
                $crossings[] = $x0 + $step * ($y - $y0) / 65536;
            }
            sort($crossings, SORT_NUMERIC);
            for ($i = 0; $i + 1 < count($crossings); $i += 2) {
                // Native HIGH samples x at(i+1/2)/4, y atj/4; left excluded.
                $left = max(0, (int) floor($crossings[$i] - 0.5 + 1e-9) + 1);
                $right = min($this->width * 4, (int) floor($crossings[$i + 1] - 0.5 + 1e-9) + 1);
                if ($right <= $left) { continue; }
                if ($alpha === 255) {
                    $this->samples[$y] = substr_replace($this->samples[$y], str_repeat($rgb, $right - $left), $left * 3, ($right - $left) * 3);
                } else {
                    for ($x = $left * 3; $x < $right * 3; $x += 3) {
                        for ($channel = 0; $channel < 3; ++$channel) {
                            $source = intdiv($color[$channel] * $alpha, 255);
                            $destination = ord($this->samples[$y][$x + $channel]);
                            $this->samples[$y][$x + $channel] = chr($source + intdiv($destination * (256 - $alpha), 256));
                        }
                    }
                }
            }
        }
    }

    /**
     * Regenerates all art from arbitrary source row values and palette; there
     * are no graph-specific images. Original vectors remain in symbols.svg.
     */
    public function render(array $values, $paletteFrame, $background = 0x424242, $hover = null): string
    {
        $backgroundChannels = self::channels($background);
        $rgb = chr($backgroundChannels[0]) . chr($backgroundChannels[1]) . chr($backgroundChannels[2]);
        $this->samples = array_fill(0, $this->height * 4, str_repeat($rgb, $this->width * 4));
        // Exact coordinates from original shapes43,46/47/48,50..56/44 and7.
        $rim = array(array(96.7,-6.45),array(97.7,-6.55),array(97.9,-0.05),array(96.9,-0.05),array(96.9,-0.1),array(96.95,-0.1));
        $palette = array(array(96.7,-6.4),array(96.95,0),array(0,0));
        $shade = array(array(96.7,-6.5),array(96.95,-0.1),array(0,-0.1));
        $divider = array(array(0,-1),array(96.9000244140625,-1),array(96.9000244140625,0),array(0,0));
        $angle = 0; $origin = array(120,110);
        foreach ($values as $row => $value) {
            $frame = min(8, $row + 1); $wedges = (int) ceil($value);
            $areaMatrix = self::rotation($angle);
            $active = $hover !== null && (int) $hover === (int) $row;
            $baseColor = self::channels($active ? 0xffffff : self::keyColor($paletteFrame, 1));
            $shadeColor = self::channels($active || $frame < 5 ? 0xffffff : self::keyColor($paletteFrame, $frame));
            $alpha = $frame === 1 ? 0 : ($frame < 5 ? ($frame - 1) * 64 : 255);
            for ($i = 0; $i < $wedges; ++$i) {
                $matrix = self::multiply($areaMatrix, self::rotation($i * 3.6));
                $this->polygon($rim, $matrix, $origin, array(255,255,255));
                // The authored palette child at y=-0.1 has a translated
                // world origin that rounds back to the pie center.
                $paletteOrigin = array($origin[0] - 0.1 * $matrix[2], $origin[1] - 0.1 * $matrix[3]);
                $this->polygon($palette, $matrix, $paletteOrigin, $baseColor);
                $this->polygon($shade, $matrix, $origin, $shadeColor, $alpha);
            }
            // Source depth100 is replaced by wedge100 when a value exceeds100.
            if ($wedges <= 100) {
                $matrix = self::multiply($areaMatrix, self::rotation(-3.6));
                $translation = array($origin[0] + $matrix[2], $origin[1] + $matrix[3]);
                $this->polygon($divider, $matrix, $translation, array(255,255,255));
            }
            $angle += $value * 3.6;
        }
        // Resolve visible subpixel colors together, preserving adjacent wedge
        // overlaps and native radial seams, before writing opaque source pixels.
        $rgba = '';
        for ($y = 0; $y < $this->height; ++$y) {
            for ($x = 0; $x < $this->width; ++$x) {
                $totals = array(0,0,0); $start = $x * 12;
                for ($sy = 0; $sy < 4; ++$sy) {
                    $line = $this->samples[$y * 4 + $sy];
                    for ($sx = 0; $sx < 4; ++$sx) {
                        $offset = $start + $sx * 3;
                        $totals[0] += ord($line[$offset]); $totals[1] += ord($line[$offset + 1]); $totals[2] += ord($line[$offset + 2]);
                    }
                }
                $rgba .= chr(intdiv($totals[0],16)) . chr(intdiv($totals[1],16)) . chr(intdiv($totals[2],16)) . "\xff";
            }
        }
        return NativeStaticRaster::png($this->width, $this->height, $rgba);
    }
}

// ===== HorizontalTextRaster.php =====
/**
 * Runtime font rendering for the separate historical horizontal PNG style.
 * Arial may be supplied in includes/font/graph/Arial.TTF or resolved on the host; no proprietary font is bundled.
 * Geometry/coverage use FreeType's auto-hinter and PHP GD's original127-level
 * composition. Set trusted environment variables to select the original face
 * and legacy renderer. No request/XML value is ever used as a filesystem path.
 */

final class HorizontalTextRaster
{
    const REFERENCE_FONT_SHA256 = '35c0f3559d8db569e36c31095b8a60d441643d95f59139de40e23fada819b833';
    private $runtime;
    private $fontDirectory;
    public function __construct(array $runtime = array(), $fontDirectory = null)
    {
        $this->runtime = $runtime;
        $this->fontDirectory = $fontDirectory ?: dirname(__DIR__, 2) . '/includes/font/graph';
    }

    private $ft;
    private $library;
    private $face;
    private $fontDescription;
    private $fontFingerprint;
    private $freetypeVersion;
    private $glyphs = array();
    private $points;

    private function fontFile(): array
    {
        $explicit = RuntimeConfig::value($this->runtime, 'horizontal_font_path', 'FLASH_GRAPH_HORIZONTAL_FONT_PATH');
        if ($explicit !== null && $explicit !== false && $explicit !== '') {
            if (!is_file($explicit) || !is_readable($explicit)) {
                throw new \RuntimeException('The configured horizontal graph font cannot be read.');
            }
            return array($explicit, max(0, (int) RuntimeConfig::value($this->runtime, 'horizontal_font_index', 'FLASH_GRAPH_HORIZONTAL_FONT_INDEX')));
        }
        // Any spelling: file names are case-sensitive on Linux.
        foreach (array('Arial.ttf', 'Arial.TTF', 'arial.ttf') as $fontName) {
            $bundledFont = $this->fontDirectory . '/' . $fontName;
            if (is_file($bundledFont) && is_readable($bundledFont)) {
                return array($bundledFont, 0);
            }
        }
        try {
            $fc = \FFI::cdef('typedef struct _FcPattern FcPattern;
                typedef struct _FcConfig FcConfig;
                int FcInit(void);
                FcPattern *FcNameParse(const unsigned char *name);
                int FcConfigSubstitute(FcConfig *config, FcPattern *pattern, int kind);
                void FcDefaultSubstitute(FcPattern *pattern);
                FcPattern *FcFontMatch(FcConfig *config, FcPattern *pattern, int *result);
                int FcPatternGetString(const FcPattern *pattern, const char *object, int n, unsigned char **value);
                int FcPatternGetInteger(const FcPattern *pattern, const char *object, int n, int *value);
                void FcPatternDestroy(FcPattern *pattern);',
                RuntimeConfig::value($this->runtime, 'fontconfig_library', 'FLASH_GRAPH_FONTCONFIG_LIBRARY') ?: 'libfontconfig.so.1');
            if (!$fc->FcInit()) { throw new \RuntimeException('Fontconfig could not initialize.'); }
            $request = 'Arial:weight=regular:pixelsize=10.666667';
            $name = $fc->new('unsigned char[' . (strlen($request) + 1) . ']');
            \FFI::memcpy($name, $request, strlen($request));
            $pattern = $fc->FcNameParse($name);
            if (\FFI::isNull($pattern)) { throw new \RuntimeException('The graph font request could not be parsed.'); }
            $fc->FcConfigSubstitute(null, $pattern, 0);
            $fc->FcDefaultSubstitute($pattern);
            $result = $fc->new('int');
            $matched = $fc->FcFontMatch(null, $pattern, \FFI::addr($result));
            $fc->FcPatternDestroy($pattern);
            if (\FFI::isNull($matched)) { throw new \RuntimeException('No horizontal graph font was found.'); }
            try {
                $file = $fc->new('unsigned char *');
                $index = $fc->new('int');
                if ($fc->FcPatternGetString($matched, 'file', 0, \FFI::addr($file)) !== 0) {
                    throw new \RuntimeException('The horizontal graph font has no readable file.');
                }
                $fc->FcPatternGetInteger($matched, 'index', 0, \FFI::addr($index));
                return array(\FFI::string($fc->cast('char *', $file)), $index->cdata);
            } finally { $fc->FcPatternDestroy($matched); }
        } catch (\Throwable $error) {
            throw new \RuntimeException('Exact graph text requires an installed device font. Set FLASH_GRAPH_HORIZONTAL_FONT_PATH to the intended Arial Regular font file.', 0, $error);
        }
    }

    private function load($points): void
    {
        if ($this->face !== null) {
            if ($points !== $this->points) {
                // The original2.1.x auto-hinter caches metrics from the face's
                // initial size. A fresh face is necessary when size changes.
                $this->ft->steam_graph_hft_Done_Face($this->face);
                $this->ft->steam_graph_hft_Done_FreeType($this->library);
                $this->face = null; $this->library = null; $this->ft = null;
                $this->glyphs = array();
            } else {
                return;
            }
        }
        if (!class_exists('FFI')) {
            throw new \RuntimeException('Horizontal graph text requires PHP FFI and FreeType.');
        }
        $declarations = 'typedef signed long FT_Long;
            typedef unsigned long FT_ULong;
            typedef signed long FT_Pos;
            typedef signed long FT_Fixed;
            typedef signed int FT_Int32;
            typedef struct FT_LibraryRec_ *FT_Library;
            typedef struct FT_FaceRec_ *FT_Face;
            typedef struct FT_GlyphSlotRec_ *FT_GlyphSlot;
            typedef struct FT_SizeRec_ *FT_Size;
            typedef struct FT_CharMapRec_ *FT_CharMap;
            typedef struct {void *data; void (*finalizer)(void *);} FT_Generic;
            typedef struct {FT_Pos x; FT_Pos y;} FT_Vector;
            typedef struct {FT_Pos xMin; FT_Pos yMin; FT_Pos xMax; FT_Pos yMax;} FT_BBox;
            typedef struct {unsigned int rows; unsigned int width; int pitch; unsigned char *buffer; unsigned short num_grays; unsigned char pixel_mode; unsigned char palette_mode; void *palette;} FT_Bitmap;
            typedef struct {FT_Pos width; FT_Pos height; FT_Pos horiBearingX; FT_Pos horiBearingY; FT_Pos horiAdvance; FT_Pos vertBearingX; FT_Pos vertBearingY; FT_Pos vertAdvance;} FT_Glyph_Metrics;
            typedef struct {unsigned short x_ppem; unsigned short y_ppem; FT_Fixed x_scale; FT_Fixed y_scale; FT_Pos ascender; FT_Pos descender; FT_Pos height; FT_Pos max_advance;} FT_Size_Metrics;
            struct FT_SizeRec_ {FT_Face face; FT_Generic generic; FT_Size_Metrics metrics;};
            struct FT_GlyphSlotRec_ {FT_Library library; FT_Face face; FT_GlyphSlot next; unsigned int glyph_index; FT_Generic generic; FT_Glyph_Metrics metrics; FT_Fixed linearHoriAdvance; FT_Fixed linearVertAdvance; FT_Vector advance; unsigned int format; FT_Bitmap bitmap; int bitmap_left; int bitmap_top;};
            struct FT_FaceRec_ {FT_Long num_faces; FT_Long face_index; FT_Long face_flags; FT_Long style_flags; FT_Long num_glyphs; char *family_name; char *style_name; int num_fixed_sizes; void *available_sizes; int num_charmaps; FT_CharMap *charmaps; FT_Generic generic; FT_BBox bbox; unsigned short units_per_EM; short ascender; short descender; short height; short max_advance_width; short max_advance_height; short underline_position; short underline_thickness; FT_GlyphSlot glyph; FT_Size size; FT_CharMap charmap;};
            int steam_graph_hft_Init_FreeType(FT_Library *library);
            int steam_graph_hft_Done_FreeType(FT_Library library);
            void steam_graph_hft_Library_Version(FT_Library library, int *major, int *minor, int *patch);
            int steam_graph_hft_New_Face(FT_Library library, const char *filepath, FT_Long index, FT_Face *face);
            int steam_graph_hft_Done_Face(FT_Face face);
            int steam_graph_hft_Set_Char_Size(FT_Face face, FT_Pos width, FT_Pos height, unsigned int horizontalDpi, unsigned int verticalDpi);
            unsigned int steam_graph_hft_Get_Char_Index(FT_Face face, FT_ULong code);
            int steam_graph_hft_Get_Kerning(FT_Face face, unsigned int left, unsigned int right, unsigned int mode, FT_Vector *vector);
            int steam_graph_hft_Load_Char(FT_Face face, FT_ULong code, FT_Int32 flags);';
        try {
            $bundled = $this->fontDirectory . '/libfreetype-horizontal.so';
            $library = RuntimeConfig::value($this->runtime, 'horizontal_freetype_library', 'FLASH_GRAPH_HORIZONTAL_FREETYPE_LIBRARY');
            if (!$library) {
                if (!is_file($bundled)) {
                    throw new \RuntimeException('Build the horizontal font backend with python3 includes/font/graph/build-horizontal-freetype.py.');
                }
                $library = $bundled;
            }
            $this->ft = \FFI::cdef($declarations, $library);
            $this->library = $this->ft->new('FT_Library');
            if ($this->ft->steam_graph_hft_Init_FreeType(\FFI::addr($this->library)) !== 0) {
                throw new \RuntimeException('FreeType initialization failed.');
            }
            $major = $this->ft->new('int'); $minor = $this->ft->new('int'); $patch = $this->ft->new('int');
            $this->ft->steam_graph_hft_Library_Version($this->library, \FFI::addr($major), \FFI::addr($minor), \FFI::addr($patch));
            $this->freetypeVersion = $major->cdata . '.' . $minor->cdata . '.' . $patch->cdata;
            list($path, $index) = $this->fontFile();
            $face = $this->ft->new('FT_Face');
            if ($this->ft->steam_graph_hft_New_Face($this->library, $path, $index, \FFI::addr($face)) !== 0
                || $this->ft->steam_graph_hft_Set_Char_Size($face, 0, (int) round($points * 64), 96, 96) !== 0) {
                throw new \RuntimeException('The horizontal graph font could not be loaded.');
            }
            $this->face = $face; $this->points = $points;
            $this->fontDescription = trim(\FFI::string($face->family_name) . ' ' . \FFI::string($face->style_name));
            $this->fontFingerprint = hash_file('sha256', $path);
            if (!RuntimeConfig::value($this->runtime, 'horizontal_font_path', 'FLASH_GRAPH_HORIZONTAL_FONT_PATH') && $this->fontFingerprint !== self::REFERENCE_FONT_SHA256) {
                throw new \RuntimeException('The original horizontal graph needs Arial Regular2.82. Install the intended font and set FLASH_GRAPH_HORIZONTAL_FONT_PATH; Fontconfig substitution is not accepted.');
            }
        } catch (\Throwable $error) {
            $this->release();
            throw new \RuntimeException('Horizontal graph text requires PHP FFI, FreeType and a readable Arial Regular font. ' . $error->getMessage(), 0, $error);
        }
    }

    public function __destruct()
    {
        $this->release();
    }

    private function release(): void
    {
        if ($this->ft !== null) {
            if ($this->face !== null) { $this->ft->steam_graph_hft_Done_Face($this->face); }
            if ($this->library !== null && !\FFI::isNull($this->library)) { $this->ft->steam_graph_hft_Done_FreeType($this->library); }
        }
        $this->face = null; $this->library = null; $this->ft = null; $this->glyphs = array();
    }

    public function profile(): array
    {
        $this->load($this->points === null ? 8.0 : $this->points);
        return array('requestedFont' => 'Arial Regular', 'resolvedFont' => $this->fontDescription,
            'fontSha256' => $this->fontFingerprint, 'freetypeVersion' => $this->freetypeVersion,
            'matchesReference' => $this->fontFingerprint === self::REFERENCE_FONT_SHA256 && $this->freetypeVersion === '2.1.9');
    }

    private function glyph($code): array
    {
        if (!isset($this->glyphs[$code])) {
            // FT_LOAD_RENDER | FT_LOAD_FORCE_AUTOHINT. Historical Linux GD used
            // this auto-hinter before native TrueType hinting became the default.
            if ($this->ft->steam_graph_hft_Load_Char($this->face, $code, 36) !== 0) {
                throw new \RuntimeException('A horizontal graph label could not be rendered.');
            }
            $glyph = $this->face->glyph; $bitmap = $glyph->bitmap;
            $rows = (int) $bitmap->rows; $width = (int) $bitmap->width; $pitch = (int) $bitmap->pitch;
            if ($rows && $width && $bitmap->pixel_mode !== 2) {
                throw new \RuntimeException('The horizontal graph font did not produce grayscale coverage.');
            }
            $buffer = $rows && $width ? \FFI::string($this->ft->cast('char *', $bitmap->buffer), $rows * abs($pitch)) : '';
            $coverage = '';
            for ($row = 0; $row < $rows; ++$row) {
                $coverage .= substr($buffer, ($pitch >= 0 ? $row : $rows - 1 - $row) * abs($pitch), $width);
            }
            $this->glyphs[$code] = array('advance' => (int) ($glyph->advance->x / 64),
                'index' => (int) $this->ft->steam_graph_hft_Get_Char_Index($this->face, $code),
                'left' => (int) $glyph->bitmap_left, 'top' => (int) $glyph->bitmap_top,
                'width' => $width, 'height' => $rows, 'coverage' => $coverage);
        }
        return $this->glyphs[$code];
    }

    private static function codepoints($text): array
    {
        $characters = preg_split('//u', $text, -1, PREG_SPLIT_NO_EMPTY);
        if ($characters === false) { throw new \InvalidArgumentException('Invalid horizontal graph label.'); }
        return array_map(function ($character) {
            $b = array_values(unpack('C*', $character));
            if ($b[0] < 128) { return $b[0]; }
            if ($b[0] < 224) { return (($b[0] & 31) << 6) | ($b[1] & 63); }
            if ($b[0] < 240) { return (($b[0] & 15) << 12) | (($b[1] & 63) << 6) | ($b[2] & 63); }
            return (($b[0] & 7) << 18) | (($b[1] & 63) << 12) | (($b[2] & 63) << 6) | ($b[3] & 63);
        }, $characters);
    }

    /** Glyphs and original grid-fitted bounding box, in pixels from the baseline. */
    public function layout($text, $points = 8.0): array
    {
        $points = (float) $points;
        if (!is_finite($points) || $points < 1 || $points > 72) {
            throw new \InvalidArgumentException('Invalid horizontal graph label font size.');
        }
        $this->load($points);
        $glyphs = array(); $pen = 0; $previous = 0;
        $left = INF; $right = -INF; $top = INF; $bottom = -INF;
        foreach (self::codepoints($text) as $code) {
            $glyph = $this->glyph($code);
            if ($previous && $glyph['index']) {
                $delta = $this->ft->new('FT_Vector');
                if ($this->ft->steam_graph_hft_Get_Kerning($this->face, $previous, $glyph['index'], 0, \FFI::addr($delta)) === 0) {
                    $pen += (int) ($delta->x / 64);
                }
            }
            $glyph['x'] = $pen + $glyph['left']; $glyph['y'] = -$glyph['top'];
            $left = min($left, $glyph['x']);
            $right = max($right, $glyph['x'] + ($code === 32 ? $glyph['advance'] : $glyph['width']));
            $top = min($top, $glyph['y']); $bottom = max($bottom, $glyph['y'] + $glyph['height']);
            $glyphs[] = $glyph; $pen += $glyph['advance']; $previous = $glyph['index'];
        }
        return array('glyphs' => $glyphs, 'advance' => $pen,
            'left' => is_finite($left) ? $left : 0, 'right' => is_finite($right) ? $right : 0,
            'top' => is_finite($top) ? $top : 0, 'bottom' => is_finite($bottom) ? $bottom : 0);
    }

    /** Compose one generic label into an opaque RGB canvas, with clipping. */
    public function paint(&$rgb, $canvasWidth, $canvasHeight, array $layout, $x, $baseline, array $color): void
    {
        $x = (int) $x; $baseline = (int) $baseline;
        foreach ($layout['glyphs'] as $glyph) {
            for ($row = 0; $row < $glyph['height']; ++$row) {
                $yy = $baseline + $glyph['y'] + $row;
                if ($yy < 0 || $yy >= $canvasHeight) { continue; }
                for ($column = 0; $column < $glyph['width']; ++$column) {
                    $xx = $x + $glyph['x'] + $column;
                    if ($xx < 0 || $xx >= $canvasWidth) { continue; }
                    $coverage = ord($glyph['coverage'][$row * $glyph['width'] + $column]);
                    $alpha = intdiv($coverage * 127, 255);
                    if (!$alpha) { continue; }
                    $offset = ($yy * $canvasWidth + $xx) * 3;
                    for ($channel = 0; $channel < 3; ++$channel) {
                        $background = ord($rgb[$offset + $channel]);
                        $rgb[$offset + $channel] = chr(intdiv($color[$channel] * $alpha + $background * (127 - $alpha), 127));
                    }
                }
            }
        }
    }
}

// ===== HorizontalWebpEncoder.php =====
/** Optional WebP export through libwebp's public encoder ABI. */

final class HorizontalWebpEncoder
{
    public static function encode($rgb, $width, $height, $quality = 90, $method = 3, array $runtime = array()): string
    {
        if (!class_exists('FFI')) { throw new \RuntimeException('WebP frame export requires PHP FFI and libwebp.'); }
        $width = (int) $width; $height = (int) $height;
        if ($width < 1 || $height < 1 || strlen($rgb) !== $width * $height * 3) {
            throw new \InvalidArgumentException('Invalid WebP frame pixels.');
        }
        // ABI0x020f, libwebp1.x. Public declarations are from
        // https://github.com/webmproject/libwebp/blob/v1.5.0/src/webp/encode.h.
        $declarations = 'typedef struct {
            int lossless; float quality; int method; int image_hint;
            int target_size; float target_PSNR; int segments; int sns_strength;
            int filter_strength; int filter_sharpness; int filter_type; int autofilter;
            int alpha_compression; int alpha_filtering; int alpha_quality; int pass;
            int show_compressed; int preprocessing; int partitions; int partition_limit;
            int emulate_jpeg_size; int thread_level; int low_memory; int near_lossless;
            int exact; int use_delta_palette; int use_sharp_yuv; int qmin; int qmax;
        } WebPConfig;
        typedef struct {
            int use_argb; int colorspace; int width; int height;
            unsigned char *y; unsigned char *u; unsigned char *v;
            int y_stride; int uv_stride; unsigned char *a; int a_stride;
            unsigned int pad1[2]; unsigned int *argb; int argb_stride;
            unsigned int pad2[3]; void *writer; void *custom_ptr;
            int extra_info_type; unsigned char *extra_info; void *stats;
            int error_code; void *progress_hook; void *user_data;
            unsigned int pad3[3]; unsigned char *pad4; unsigned char *pad5;
            unsigned int pad6[8]; void *memory_; void *memory_argb_; void *pad7[2];
        } WebPPicture;
        typedef struct {unsigned char *mem; size_t size; size_t max_size; unsigned int pad[1];} WebPMemoryWriter;
        int WebPGetEncoderVersion(void);
        int WebPConfigInitInternal(WebPConfig *config, int preset, float quality, int version);
        int WebPValidateConfig(const WebPConfig *config);
        int WebPPictureInitInternal(WebPPicture *picture, int version);
        int WebPPictureImportRGB(WebPPicture *picture, const unsigned char *rgb, int stride);
        void WebPPictureFree(WebPPicture *picture);
        void WebPMemoryWriterInit(WebPMemoryWriter *writer);
        void WebPMemoryWriterClear(WebPMemoryWriter *writer);
        int WebPEncode(const WebPConfig *config, WebPPicture *picture);';
        $library = RuntimeConfig::value($runtime, 'webp_library', 'FLASH_GRAPH_WEBP_LIBRARY') ?: 'libwebp.so.7';
        try {
            $ffi = \FFI::cdef($declarations, $library);
            $loader = \FFI::cdef('void *dlopen(const char *filename, int flags); void *dlsym(void *handle, const char *symbol); int dlclose(void *handle);',
                RuntimeConfig::value($runtime, 'dl_library', 'FLASH_GRAPH_DL_LIBRARY') ?: 'libdl.so.2');
            $handle = $loader->dlopen($library, 1);
            if (\FFI::isNull($handle)) { throw new \RuntimeException('libwebp could not be opened.'); }
            try {
                $writeFunction = $loader->dlsym($handle, 'WebPMemoryWrite');
                if (\FFI::isNull($writeFunction)) { throw new \RuntimeException('The WebP memory writer is unavailable.'); }
                $config = $ffi->new('WebPConfig'); $picture = $ffi->new('WebPPicture');
                $writer = $ffi->new('WebPMemoryWriter');
                if (!$ffi->WebPConfigInitInternal(\FFI::addr($config), 0, (float) $quality, 0x020f)
                    || !$ffi->WebPPictureInitInternal(\FFI::addr($picture), 0x020f)) {
                    throw new \RuntimeException('The installed libwebp encoder ABI is incompatible.');
                }
                $ffi->WebPMemoryWriterInit(\FFI::addr($writer));
                try {
                    $config->method = (int) $method;
                    if (!$ffi->WebPValidateConfig(\FFI::addr($config))) { throw new \InvalidArgumentException('Invalid WebP encoding settings.'); }
                    $picture->width = $width; $picture->height = $height;
                    $picture->writer = $writeFunction;
                    $picture->custom_ptr = \FFI::addr($writer);
                    $buffer = $ffi->new('unsigned char[' . strlen($rgb) . ']');
                    \FFI::memcpy($buffer, $rgb, strlen($rgb));
                    if (!$ffi->WebPPictureImportRGB(\FFI::addr($picture), $buffer, $width * 3)
                        || !$ffi->WebPEncode(\FFI::addr($config), \FFI::addr($picture))) {
                        throw new \RuntimeException('The horizontal frame could not be encoded as WebP.');
                    }
                    return \FFI::string($ffi->cast('char *', $writer->mem), $writer->size);
                } finally {
                    $ffi->WebPPictureFree(\FFI::addr($picture));
                    $ffi->WebPMemoryWriterClear(\FFI::addr($writer));
                }
            } finally { $loader->dlclose($handle); }
        } catch (\Throwable $error) {
            throw new \RuntimeException('WebP frame export requires a compatible libwebp1.x library. ' . $error->getMessage(), 0, $error);
        }
    }
}

// ===== HorizontalBarRenderer.php =====
/** Data-driven reproduction of Steam's separate historical horizontal PNG graph. */


final class HorizontalBarRenderer
{
    private $fonts;
    private $runtime;
    private $text;
    private $rgb;
    private $width;
    private $height;

    public function __construct($assetDirectory = null, $fontDirectory = null, array $runtime = array())
    {
        $directory = $assetDirectory ?: dirname(__DIR__, 2) . '/images/graph_assets';
        $fontDirectory = $fontDirectory ?: dirname(__DIR__, 2) . '/includes/font/graph';
        $this->runtime = $runtime;
        $file = $fontDirectory . '/horizontal-bitmap-fonts.json';
        $fonts = json_decode(file_get_contents($file), true);
        if (!is_array($fonts) || !isset($fonts['fonts'])) {
            throw new \RuntimeException('The horizontal graph bitmap fonts could not be loaded.');
        }
        $this->fonts = $fonts['fonts'];
        foreach ($this->fonts as &$font) { $font['data'] = base64_decode($font['data'], true); }
        unset($font);
        $this->text = new HorizontalTextRaster($runtime, $fontDirectory);
    }

    private static function escape($text): string
    {
        return htmlspecialchars((string) $text, ENT_QUOTES | ENT_SUBSTITUTE | ENT_XML1, 'UTF-8');
    }

    private static function color($value, $fallback): array
    {
        if ($value === null) { $value = $fallback; }
        if (!is_string($value) || !preg_match('/^#[0-9a-f]{6}$/iD', $value)) {
            throw new \InvalidArgumentException('Horizontal graph colors must use #RRGGBB.');
        }
        return array(hexdec(substr($value, 1, 2)), hexdec(substr($value, 3, 2)), hexdec(substr($value, 5, 2)));
    }

    private static function numericOption(GraphData $data, $key, $default, $minimum, $maximum): float
    {
        $number = FlashFormat::numeric($data->option($key, $default));
        if (!is_finite($number) || $number < $minimum || $number > $maximum) {
            throw new \InvalidArgumentException('Invalid horizontal graph option: ' . $key . '.');
        }
        return $number;
    }

    /** Inclusive integer rectangles, as used by GD's historical raster API. */
    private function rectangle($left, $top, $right, $bottom, array $color): void
    {
        $left = max(0, (int) $left); $right = min($this->width - 1, (int) $right);
        $top = max(0, (int) $top); $bottom = min($this->height - 1, (int) $bottom);
        if ($right < $left || $bottom < $top) { return; }
        $line = str_repeat(chr($color[0]) . chr($color[1]) . chr($color[2]), $right - $left + 1);
        $length = strlen($line);
        for ($y = $top; $y <= $bottom; ++$y) {
            $offset = ($y * $this->width + $left) * 3;
            // Assigning the few affected bytes avoids copying the complete image
            // for each row and needs no PHP GD extension.
            for ($i = 0; $i < $length; ++$i) { $this->rgb[$offset + $i] = $line[$i]; }
        }
    }

    private function bitmapText($text, $fontName, $x, $y, array $color): void
    {
        $font = $this->fonts[$fontName];
        $bytes = iconv('UTF-8', 'ISO-8859-2//TRANSLIT', $text);
        if ($bytes === false) { throw new \InvalidArgumentException('The horizontal graph title could not be encoded.'); }
        for ($index = 0; $index < strlen($bytes); ++$index) {
            $code = ord($bytes[$index]);
            for ($row = 0; $row < $font['height']; ++$row) {
                $mask = ord($font['data'][$code * $font['height'] + $row]);
                for ($column = 0; $column < $font['width']; ++$column) {
                    if ($mask & (128 >> $column)) {
                        $this->rectangle($x + $column, $y + $row, $x + $column, $y + $row, $color);
                    }
                }
            }
            $x += $font['width'];
        }
    }

    private function bitmapWidth($text, $fontName): int
    {
        $bytes = iconv('UTF-8', 'ISO-8859-2//TRANSLIT', $text);
        return strlen($bytes === false ? '' : $bytes) * $this->fonts[$fontName]['width'];
    }

    private static function axisNumber($number): string
    {
        if (abs($number - round($number)) < 0.000000001) { return sprintf('%.0F', $number); }
        return rtrim(rtrim(sprintf('%.6F', $number), '0'), '.');
    }

    /**
     * Return generic RGB pixels and metadata. This method never reads the
     * archived chart image; all artwork is computed from data and style options.
     */
    public function raster(GraphData $data, $width = 800, $height = 424): array
    {
        $width = (int) $width; $height = (int) $height;
        if ($width < 32 || $height < 32 || $width > 4096 || $height > 4096 || $width * $height > 8388608) {
            throw new \InvalidArgumentException('Horizontal graph dimensions are outside the supported limits.');
        }
        $count = count($data->rows);
        if ($count < 1 || $count > 1000) {
            throw new \InvalidArgumentException('A horizontal graph needs between 1 and 1000 bars.');
        }
        $title = (string) $data->option('graphTitle', '');
        if (strlen($title) > 512) { throw new \InvalidArgumentException('The horizontal graph title is too long.'); }
        $left = (int) self::numericOption($data, 'marginLeft', 111, 1, $width - 2);
        $top = (int) self::numericOption($data, 'marginTop', 50, 1, $height - 2);
        $plotWidth = (int) self::numericOption($data, 'graphWidth', max(2, $width - 160), 2, 4096);
        $plotHeight = (int) self::numericOption($data, 'graphHeight', max(2, $height - 74), 2, 4096);
        if ($left + $plotWidth >= $width || $top + $plotHeight >= $height) {
            throw new \InvalidArgumentException('The horizontal plot must fit inside the requested stage.');
        }
        $right = $left + $plotWidth - 1; $bottom = $top + $plotHeight - 1;
        $barHeight = (int) self::numericOption($data, 'barHeight', 8, 1, 256);
        $majorCount = (int) self::numericOption($data, 'majorTickCount', 3, 1, 100);
        $minorCount = (int) self::numericOption($data, 'minorTickCount', 5, 1, 20);
        $fontSize = self::numericOption($data, 'labelFontSize', 8, 1, 72);
        $minimum = FlashFormat::numeric($data->range['minXrange'] ?? 0);
        $maximum = FlashFormat::numeric($data->range['maxXrange'] ?? NAN);
        if (!is_finite($minimum) || !is_finite($maximum) || $maximum <= $minimum || !is_finite($maximum - $minimum)) {
            throw new \InvalidArgumentException('The horizontal graph needs a finite increasing X range.');
        }
        $marginColor = self::color($data->option('marginColor'), '#4f4f4f');
        $plotColor = self::color($data->option('plotColor'), '#242529');
        $barColor = self::color($data->option('barColor'), '#dd8e25');
        $axisColor = self::color($data->option('axisColor'), '#cccccc');
        $labelColor = self::color($data->option('labelColor'), '#cccccc');
        $gridColor = self::color($data->option('gridColor'), '#565658');
        $borderColor = self::color($data->option('borderColor'), '#000000');
        $this->width = $width; $this->height = $height;
        $this->rgb = str_repeat(chr($marginColor[0]) . chr($marginColor[1]) . chr($marginColor[2]), $width * $height);
        $this->rectangle(0, 0, $width - 1, 0, $borderColor);
        $this->rectangle(0, $height - 1, $width - 1, $height - 1, $borderColor);
        $this->rectangle(0, 0, 0, $height - 1, $borderColor);
        $this->rectangle($width - 1, 0, $width - 1, $height - 1, $borderColor);
        $this->rectangle($left, $top, $right, $bottom, $plotColor);
        for ($i = 1; $i <= $majorCount; ++$i) {
            $x = (int) floor($left + ($plotWidth - 1) * $i / $majorCount + 0.5);
            $this->rectangle($x, $top, $x, $bottom, $gridColor);
        }
        $origin = max($minimum, min($maximum, 0));
        $zeroX = (int) floor($left + ($origin - $minimum) * ($plotWidth - 1) / ($maximum - $minimum) + 0.5);
        $pitch = ($plotHeight - 1) / $count;
        $rows = array();
        foreach ($data->rows as $index => $row) {
            $label = (string) ($row['attributes']['dataLabel'] ?? '');
            $value = FlashFormat::numeric($row['values'][0]);
            if (!is_finite($value) || strlen($label) > 512) {
                throw new \InvalidArgumentException('Invalid horizontal bar value or excessive label.');
            }
            $center = $top + ($index + 0.5) * $pitch;
            $barTop = (int) floor($center - $barHeight / 2 + 0.75);
            $barBottom = $barTop + $barHeight;
            $valueX = (int) floor($left + (max($minimum, min($maximum, $value)) - $minimum) * ($plotWidth - 1) / ($maximum - $minimum) + 0.5);
            $barLeft = min($zeroX, $valueX); $barRight = max($zeroX, $valueX);
            $this->rectangle($barLeft, max($top, $barTop), $barRight, min($bottom, $barBottom), $borderColor);
            $this->rectangle($barLeft + 1, max($top, $barTop + 1), $barRight - 1, min($bottom, $barBottom - 1), $barColor);
            $layout = $this->text->layout($label, $fontSize);
            $labelX = $left - 7 - $layout['right'];
            $baseline = (int) floor($center + 0.5) + (int) ceil(-($layout['top'] + $layout['bottom']) / 2);
            $this->text->paint($this->rgb, $width, $height, $layout, $labelX, $baseline, $labelColor);
            $rows[] = array('label' => $label, 'value' => $row['values'][0], 'x' => $barLeft,
                'y' => $barTop, 'right' => $barRight, 'bottom' => $barBottom, 'labelX' => $labelX, 'baseline' => $baseline);
        }
        $this->rectangle($left, $top, $right, $top, $axisColor);
        $this->rectangle($left, $top, $left, $bottom, $axisColor);
        for ($i = 0; $i <= $majorCount * $minorCount; ++$i) {
            $x = (int) floor($left + ($plotWidth - 1) * $i / ($majorCount * $minorCount) + 0.5);
            $this->rectangle($x, $top, $x, $top + ($i % $minorCount === 0 ? 5 : 3), $axisColor);
        }
        // Repeated floating-point increments preserve the original midpoint
        // tick quantization; computing each position by multiplication differs.
        $tickY = (float) $top;
        for ($i = 0; $i <= $count; ++$i) {
            $y = (int) floor($tickY + 0.5);
            $this->rectangle($left, $y, $left + 5, $y, $axisColor);
            $tickY += $pitch;
        }
        $this->bitmapText($title, 'mediumBold', (int) floor(($width - $this->bitmapWidth($title, 'mediumBold')) / 2) + 1, 4, $axisColor);
        for ($i = 0; $i <= $majorCount; ++$i) {
            $text = self::axisNumber($minimum + ($maximum - $minimum) * $i / $majorCount);
            $center = $left + ($plotWidth - 1) * $i / $majorCount;
            $this->bitmapText($text, 'small', (int) floor($center - $this->bitmapWidth($text, 'small') / 2) + 1, $top - 19, $axisColor);
        }
        return array('width' => $width, 'height' => $height, 'rgb' => $this->rgb,
            'title' => $title, 'rows' => $rows, 'profile' => $this->text->profile());
    }

    public static function pngFromRaster(array $raster): string
    {
        $rgba = ''; $rgb = $raster['rgb']; $length = strlen($rgb);
        for ($offset = 0; $offset < $length; $offset += 3) { $rgba .= substr($rgb, $offset, 3) . "\xff"; }
        return NativeStaticRaster::png($raster['width'], $raster['height'], $rgba);
    }

    public function renderPng(GraphData $data, $width = 800, $height = 424): string
    {
        return self::pngFromRaster($this->raster($data, $width, $height));
    }

    /** Optional surrounding page fragment; dimensions remain data-independent. */
    public function framedRaster(GraphData $data, $chartWidth = 800, $chartHeight = 424): array
    {
        $chart = $this->raster($data, $chartWidth, $chartHeight);
        $width = $chart['width'] + 31; $height = $chart['height'] + 24;
        $pixels = str_repeat("\x42\x42\x42", $width * $height);
        // The original divider repeats a636px tile containing16px dashes
        // separated by4px gaps. Its last dash abuts the first of the next tile.
        for ($x = 0; $x < $chart['width'] + 3; ++$x) {
            if (($x % 636) % 20 >= 16) { continue; }
            for ($y = 0; $y < 4; ++$y) {
                $offset = ($y * $width + $x + 5) * 3;
                $pixels[$offset] = "\x2c"; $pixels[$offset + 1] = "\x2c"; $pixels[$offset + 2] = "\x2c";
            }
        }
        for ($y = 0; $y < $chart['height']; ++$y) {
            $destination = (($y + 15) * $width + 5) * 3;
            $source = $y * $chart['width'] * 3;
            for ($x = 0; $x < $chart['width'] * 3; ++$x) { $pixels[$destination + $x] = $chart['rgb'][$source + $x]; }
        }
        $chart['width'] = $width; $chart['height'] = $height; $chart['rgb'] = $pixels;
        return $chart;
    }

    public function renderFramedWebp(GraphData $data, $chartWidth = 800, $chartHeight = 424): string
    {
        $raster = $this->framedRaster($data, $chartWidth, $chartHeight);
        return HorizontalWebpEncoder::encode($raster['rgb'], $raster['width'], $raster['height'], 90, 3, $this->runtime);
    }

    public function render(GraphData $data, $width = 800, $height = 424): string
    {
        $framed = $data->option('frame') === 'reference';
        $raster = $framed ? $this->framedRaster($data, $width - 31, $height - 24) : $this->raster($data, $width, $height);
        $description = array();
        foreach ($raster['rows'] as $row) { $description[] = $row['label'] . ': ' . $row['value']; }
        $image = $framed ? HorizontalWebpEncoder::encode($raster['rgb'], $raster['width'], $raster['height'], 90, 3, $this->runtime) : self::pngFromRaster($raster);
        $uri = 'data:image/' . ($framed ? 'webp' : 'png') . ';base64,' . base64_encode($image);
        $profile = $raster['profile'];
        return '<svg xmlns="http://www.w3.org/2000/svg" xmlns:xlink="http://www.w3.org/1999/xlink" width="' . $raster['width'] . '" height="' . $raster['height'] . '" viewBox="0 0 ' . $raster['width'] . ' ' . $raster['height'] . '" role="img" aria-labelledby="fg-horizontal-title fg-horizontal-description" data-graph-style="horizontal-bars" data-font-request="Arial Regular" data-resolved-font="' . self::escape($profile['resolvedFont']) . '" data-font-sha256="' . self::escape($profile['fontSha256']) . '" data-freetype-version="' . self::escape($profile['freetypeVersion']) . '" data-reference-profile="' . ($profile['matchesReference'] ? 'true' : 'false') . '">'
            . '<title id="fg-horizontal-title">' . self::escape($raster['title']) . '</title><desc id="fg-horizontal-description">' . self::escape(implode('; ', $description)) . '</desc>'
            . '<image class="fg-horizontal-raster" x="0" y="0" width="' . $raster['width'] . '" height="' . $raster['height'] . '" href="' . $uri . '" xlink:href="' . $uri . '"/></svg>';
    }
}

// ===== SurveyRaster.php =====
/**
 * Graphs of the 2010 - 2012 Steam Hardware & Software Survey page, as PNG.
 *
 *   pie()    306x180, shares listed beside it   (August 2010 - mid 2011)
 *   trend()  306x180, 100% stacked area         (August 2010 - mid 2011)
 *   area()   240x90,  100% stacked area only    (from November 2011; the page prints its captions)
 *
 * Geometry and colors are measured on Valve's images. Their text was set in
 * Photoshop, whose hinting no font library reproduces, so the glyphs are the
 * originals' own coverage masks: images/graph_assets/survey-2010.json, keyed
 * by font, character and sub-pixel position. Characters Valve's six images do
 * not contain are included as the closest vertically hinted rendering.
 */
final class SurveyRaster
{
    const BACKGROUND = 0x262626;
    const FRAME = 0x4d4d4d;
    const TEXT = 0x616161;
    /** Arial kerning the texts need, in 1/1000 em. */
    const KERNING = array('11' => -74, 'AY' => -74, 'Y,' => -129, 'LY' => -74, 'RY' => -18);

    private static $tables = array();
    private $assets;
    private $image;

    public function __construct($assetDirectory = null)
    {
        if (!function_exists('imagecreatetruecolor')) {
            throw new \RuntimeException('The GD extension is required for survey graphs.');
        }
        $file = ($assetDirectory ?: dirname(__DIR__, 2) . '/images/graph_assets') . '/survey-2010.json';
        if (!isset(self::$tables[$file])) {
            $table = json_decode((string) @file_get_contents($file), true);
            if (!is_array($table)) { throw new \RuntimeException('Missing survey graph glyphs: ' . $file); }
            self::$tables[$file] = $table;
        }
        $this->assets = self::$tables[$file];
    }

    private static function color($value): int
    {
        return is_int($value) ? $value & 0xffffff : (int) hexdec(ltrim((string) $value, '#'));
    }

    private function begin($width, $height, $frame): void
    {
        $this->image = imagecreatetruecolor($width, $height);
        imagefilledrectangle($this->image, 0, 0, $width - 1, $height - 1, self::BACKGROUND);
        if ($frame) { imagerectangle($this->image, 0, 0, $width - 1, $height - 1, self::FRAME); }
    }

    private function finish(): string
    {
        ob_start();
        imagepng($this->image, null, 9);
        $png = ob_get_clean();
        $this->image = null;
        return $png;
    }

    private function blend($x, $y, $color, $coverage): void
    {
        if ($coverage <= 0 || $x < 0 || $y < 0 || $x >= imagesx($this->image) || $y >= imagesy($this->image)) { return; }
        $under = imagecolorat($this->image, $x, $y);
        $result = 0;
        foreach (array(16, 8, 0) as $shift) {
            $a = ($under >> $shift) & 255;
            $result |= (int) round($a + ((($color >> $shift) & 255) - $a) * min(1, $coverage)) << $shift;
        }
        imagesetpixel($this->image, $x, $y, $result);
    }

    private function mask($left, $top, $width, $height, $data, $color): void
    {
        $bytes = base64_decode($data);
        for ($i = 0, $n = $width * $height; $i < $n; ++$i) {
            $this->blend($left + $i % $width, $top + intdiv($i, $width), $color, ord($bytes[$i]) / 255);
        }
    }

    /** A whole original word or legend at its own place; false when Valve never drew it. */
    private function word($name, $color, $top = null): bool
    {
        if (!isset($this->assets['words'][$name])) { return false; }
        list($x, $y, $width, $height, $data) = $this->assets['words'][$name];
        $this->mask($x, $top === null ? $y : $top + $y, $width, $height, $data, $color);
        return true;
    }

    /** Fonts: L 24px, M 18px, T 14px, V and S 11px. */
    private function text($font, $text, $x, $baseline, $color): void
    {
        $size = $this->assets['size'][$font];
        $pen = $x;
        $length = strlen($text);
        for ($i = 0; $i < $length; ++$i) {
            $character = $text[$i];
            $samples = $this->assets['glyphs'][$font][$character] ?? array();
            $best = null; $distance = 9;
            foreach ($samples as $sample) {
                // The sample's own sub-pixel phase; the nearest one is drawn.
                $offset = $pen - $sample[0];
                $error = abs($offset - round($offset));
                if ($error < $distance - 0.001) { $distance = $error; $best = $sample; }
            }
            if ($best !== null) {
                $this->mask((int) round($pen - $best[0]) + $best[1], $baseline + $best[2], $best[3], $best[4], $best[5], $color);
            }
            $pen += ($this->assets['units'][$character] ?? 1139) / 2048 * $size;
            $pen += (self::KERNING[substr($text, $i, 2)] ?? 0) / 1000 * $size;
        }
    }

    public static function percent($value): string
    {
        $text = number_format((float) $value, 2, '.', '');
        return (strpos($text, '.') !== false ? rtrim(rtrim($text, '0'), '.') : $text) . '%';
    }

    /**
     * $slices: list of array('label' =>, 'value' =>, 'color' =>), in listed order;
     * 'text' gives the printed share another color.
     * Options: start (degrees, clockwise from 3 o'clock), order (drawing order of
     * the slices), link (print "CLICK FOR MORE INFO"), hidden (slices drawn but not listed).
     */
    public function pie(array $slices, array $options = array()): string
    {
        $this->begin(306, 180, true);
        $slices = array_values($slices);
        $total = array_sum(array_column($slices, 'value'));
        $order = array_values(array_intersect($options['order'] ?? array_keys($slices), array_keys($slices)));
        $order = array_merge($order, array_diff(array_keys($slices), $order));
        $start = (float) ($options['start'] ?? 0);
        $centerX = 90.535; $centerY = 82.07; $radius = 64.405;
        $edges = array(); $angle = 0;
        foreach ($order as $index) {
            if ($total <= 0 || $slices[$index]['value'] <= 0) { continue; }
            $angle += $slices[$index]['value'] * 360 / $total;
            $edges[] = array($angle, self::color($slices[$index]['color']));
        }
        if ($edges) {
            $edges[count($edges) - 1][0] = 361;
            $at = function ($x, $y) use ($centerX, $centerY, $radius, $start, $edges) {
                $dx = $x - $centerX; $dy = $y - $centerY;
                if ($dx * $dx + $dy * $dy > $radius * $radius) { return null; }
                $a = fmod(rad2deg(atan2($dy, $dx)) - $start + 720, 360);
                foreach ($edges as $edge) { if ($a < $edge[0]) { return $edge[1]; } }
                return $edges[count($edges) - 1][1];
            };
            for ($y = 16; $y < 149; ++$y) {
                for ($x = 25; $x < 157; ++$x) {
                    $first = $at($x, $y);
                    // One colour at all corners and away from the hub: no edge passes through.
                    if ($first === $at($x + 1, $y) && $first === $at($x, $y + 1) && $first === $at($x + 1, $y + 1)
                        && (abs($x - $centerX) > 3 || abs($y - $centerY) > 3)) {
                        if ($first !== null) { imagesetpixel($this->image, $x, $y, $first); }
                        continue;
                    }
                    $sum = array(0, 0, 0);
                    for ($sy = 0; $sy < 8; ++$sy) {
                        for ($sx = 0; $sx < 8; ++$sx) {
                            $color = $at($x + ($sx + 0.5) / 8, $y + ($sy + 0.5) / 8) ?? self::BACKGROUND;
                            $sum[0] += $color >> 16; $sum[1] += ($color >> 8) & 255; $sum[2] += $color & 255;
                        }
                    }
                    imagesetpixel($this->image, $x, $y, ((int) round($sum[0] / 64) << 16) | ((int) round($sum[1] / 64) << 8) | (int) round($sum[2] / 64));
                }
            }
        }
        $listed = array_values(array_filter($slices, function ($slice) { return empty($slice['hidden']); }));
        $small = count($listed) > 4;
        $listed = array_slice($listed, 0, 5);
        $row = count($listed) <= 2 ? 1 : 0;
        foreach ($listed as $slice) {
            $baseline = $small ? 19 + 35 * $row : 29 + 41 * $row;
            $this->text($small ? 'M' : 'L', self::percent($slice['value']), 177, $baseline, self::color($slice['text'] ?? $slice['color']));
            $label = strtoupper((string) $slice['label']);
            if (!$this->word($label, self::TEXT, $baseline + 5)) {
                $this->text('S', $label, 177, $baseline + 14, self::TEXT);
            }
            ++$row;
        }
        if (!empty($options['link'])) { $this->word('click', self::TEXT); }
        return $this->finish();
    }

    /**
     * Stack $series (top to bottom, each array('color' =>, 'values' => array)) in
     * the given rectangle; rows of $clip limit what is drawn.
     */
    private function stack(array $series, $left, $right, $top, $bottom, $clipTop, $clipBottom): array
    {
        $series = array_values($series);
        $points = count($series) ? max(array_map(function ($s) { return count($s['values']); }, $series)) : 0;
        if ($points < 1) { return array(); }
        $bounds = array(array_fill(0, $points, (float) $top));
        $totals = array();
        for ($p = 0; $p < $points; ++$p) {
            $totals[$p] = array_sum(array_map(function ($s) use ($p) { return max(0, (float) ($s['values'][$p] ?? 0)); }, $series));
        }
        foreach ($series as $i => $s) {
            for ($p = 0; $p < $points; ++$p) {
                $share = $totals[$p] > 0 ? max(0, (float) ($s['values'][$p] ?? 0)) / $totals[$p] : 0;
                $bounds[$i + 1][$p] = $bounds[$i][$p] + $share * ($bottom - $top);
            }
        }
        $height = function ($i, $x) use ($bounds, $points, $left, $right) {
            if ($points === 1) { return $bounds[$i][0]; }
            $position = max(0, min($points - 1, ($x - $left) / ($right - $left) * ($points - 1)));
            $p = min($points - 2, (int) $position);
            return $bounds[$i][$p] + ($bounds[$i][$p + 1] - $bounds[$i][$p]) * ($position - $p);
        };
        $count = count($series); $samples = 8;
        for ($x = (int) floor($left); $x < ceil($right); ++$x) {
            $column = array();
            for ($k = 0; $k < $samples; ++$k) {
                $at = $x + ($k + 0.5) / $samples;
                if ($at < $left || $at > $right) { continue; }
                for ($i = 0; $i < $count; ++$i) {
                    $from = $i === 0 ? $clipTop : max($clipTop, $height($i, $at));
                    $to = $i === $count - 1 ? $clipBottom : min($clipBottom, $height($i + 1, $at));
                    for ($y = (int) floor($from); $y < $to; ++$y) {
                        $part = min($to, $y + 1) - max($from, $y);
                        if ($part > 0) { $column[$y][$i] = ($column[$y][$i] ?? 0) + $part / $samples; }
                    }
                }
            }
            foreach ($column as $y => $parts) {
                $sum = array(0, 0, 0); $covered = 0;
                foreach ($parts as $i => $part) {
                    $color = self::color($series[$i]['color']); $covered += $part;
                    $sum[0] += ($color >> 16) * $part; $sum[1] += (($color >> 8) & 255) * $part; $sum[2] += ($color & 255) * $part;
                }
                $rest = max(0, 1 - $covered);
                $under = imagecolorat($this->image, $x, $y);
                $sum[0] += ($under >> 16) * $rest; $sum[1] += (($under >> 8) & 255) * $rest; $sum[2] += ($under & 255) * $rest;
                imagesetpixel($this->image, $x, $y, ((int) min(255, round($sum[0])) << 16) | ((int) min(255, round($sum[1])) << 8) | (int) min(255, round($sum[2])));
            }
        }
        return array_map(function ($b) { return $b[count($b) - 1]; }, $bounds);
    }

    /**
     * Options: title, range ("MAY, 2009 - MAY, 2010"), series (top to bottom:
     * color, values, and optionally last - the share printed for it), style 'dx'
     * (values on lead lines) or 'cpu' (values beside their band), link.
     */
    public function trend(array $options): string
    {
        $this->begin(306, 180, true);
        $series = array_values($options['series'] ?? array());
        $directx = ($options['style'] ?? '') === 'dx';
        $this->text('T', (string) ($options['title'] ?? ''), 10, 21, 0xffffff);
        $this->text('S', strtoupper((string) ($options['range'] ?? '')), 10, 34, self::TEXT);
        $edges = $this->stack($series, 10.22, 223.78, 45.65, 123.15, 45.25, 122.75);
        $last = function ($s) { return $s['last'] ?? (count($s['values']) ? end($s['values']) : 0); };
        if ($directx) {
            $bend = 230; $count = count($series);
            foreach ($series as $i => $s) {
                $color = self::color($s['color']);
                $row = array(44, 60, 76, 92, 107, 122)[$i] ?? 44 + 16 * $i;
                $this->text('V', self::percent($last($s)), 244, 47 + 16 * $i, $color);
                if (!$edges || $last($s) <= 0) { continue; }
                $middle = (int) floor(($edges[$i] + $edges[$i + 1]) / 2);
                if ($i === 0 || $i === $count - 1 || ($row >= $edges[$i] && $row <= $edges[$i + 1])) {
                    imageline($this->image, 227, $row, 239, $row, $color);
                } else {
                    imageline($this->image, 227, $middle, $bend, $middle, $color);
                    imageline($this->image, $bend, min($middle, $row), $bend, max($middle, $row), $color);
                    imageline($this->image, $bend, $row, 239, $row, $color);
                    $bend += 4;
                }
            }
            foreach (array(array(12, 136), array(105, 137), array(200, 137), array(12, 149), array(105, 149), array(200, 149)) as $i => $at) {
                if (isset($series[$i])) { imagefilledrectangle($this->image, $at[0], $at[1], $at[0] + 5, $at[1] + 5, self::color($series[$i]['color'])); }
            }
            $this->word('legend_dx', self::TEXT);
        } else {
            $previous = 0;
            foreach ($series as $i => $s) {
                if (!$edges) { break; }
                // Beside the middle of the band, never closer than a text line to the one above.
                $baseline = max($previous + 12, (int) round(($edges[$i] + $edges[$i + 1]) / 2 + (array(3, 1, 4.6)[$i] ?? 3)));
                $this->text('V', self::percent($last($s)), 243.5, $baseline, self::TEXT);
                $previous = $baseline;
            }
            foreach (array(11, 75, 148) as $i => $x) {
                $s = $series[count($series) - 1 - $i] ?? null;
                if ($s) { imagefilledrectangle($this->image, $x, 134, $x + 5, 139, self::color($s['color'])); }
            }
            $this->word('legend_cpu', self::TEXT);
        }
        if (!empty($options['link'])) { $this->word('click_area', self::TEXT); }
        return $this->finish();
    }

    /** The plain area of the late 2011 / 2012 page. */
    public function area(array $series, $width = 240, $height = 90): string
    {
        $this->begin($width, $height, false);
        $this->stack($series, 0, $width, 0, $height, 0, $height);
        return $this->finish();
    }
}

// ===== GraphRenderer.php =====
/** Native PHP/SVG port of the supplied Flash 8 graph.swf. */


final class GraphRenderer
{
    private $fonts;
    private $assetDirectory;
    private $fontDirectory;
    private $runtime;
    private $manifest;
    private $staticTexts;
    private $fontIndexes = array();
    private $symbols;
    private $extra = array();
    private $sequence = 0;
    private $data;
    private $plotWidth;
    private $height;
    private $style;
    private $nativeRaster;
    private $nativeText;
    private $nativeEmbeddedText;
    private $nativeLineContext = null;
    private $stageBackground = 0x424242;

    public function __construct($assetDirectory = null, $fontDirectory = null, array $runtime = array())
    {
        $directory = $assetDirectory ?: dirname(__DIR__, 2) . '/images/graph_assets';
        $this->assetDirectory = $directory;
        $this->fontDirectory = $fontDirectory ?: dirname(__DIR__, 2) . '/includes/font/graph';
        $this->runtime = $runtime;
        $this->nativeRaster = new NativeStaticRaster($directory);
        $this->nativeText = new NativeTextRaster($runtime, $this->fontDirectory);
        $this->nativeEmbeddedText = new NativeEmbeddedTextRaster();
        $this->fonts = json_decode(file_get_contents($this->fontDirectory . '/glyphs.json'), true)['fonts'];
        $this->manifest = json_decode(file_get_contents($directory . '/manifest.json'), true);
        $this->staticTexts = json_decode(file_get_contents($directory . '/layout.json'), true)['staticTexts'];
        foreach ($this->fonts as $fontId => $font) {
            foreach ($font['glyphs'] as $code => $glyph) { $this->fontIndexes[$fontId][$glyph['index']] = $code; }
        }
        $symbols = file_get_contents($directory . '/symbols.svg');
        $start = strpos($symbols, '<defs>') + 6;
        $this->symbols = substr($symbols, $start, strrpos($symbols, '</defs>') - $start);
    }

    public static function escape($text): string
    {
        return htmlspecialchars((string) $text, ENT_QUOTES | ENT_SUBSTITUTE | ENT_XML1, 'UTF-8');
    }

    private static function f($number): string
    {
        return is_finite((float) $number) ? rtrim(rtrim(sprintf('%.12F', (float) $number), '0'), '.') : '0';
    }

    /** Adobe's drawing API truncates local coordinates toward zero to twips. */
    private static function twip($number): float
    {
        $scaled = $number * 20;
        return ($scaled < 0 ? ceil($scaled) : floor($scaled)) / 20;
    }

    private static function color($value, $fallback = '#000000'): string
    {
        if (is_string($value) && preg_match('/^#[0-9a-f]{6}$/iD', $value)) {
            return strtolower($value);
        }
        if ($value === null) {
            return $fallback;
        }
        $number = FlashFormat::numeric($value);
        return is_finite($number) ? sprintf('#%06x', ((int) $number) & 0xffffff) : $fallback;
    }

    private function n($key, $default = null): float
    {
        $value = $this->data->option($key, $default);
        return $value === null ? NAN : FlashFormat::numeric($value);
    }

    private function useAsset($id, $x = 0, $y = 0, $sx = 1, $sy = 1, $attributes = ''): string
    {
        return '<use href="#' . $id . '" xlink:href="#' . $id . '" transform="translate(' . self::f($x) . ' ' . self::f($y) . ') scale(' . self::f($sx) . ' ' . self::f($sy) . ')" ' . $attributes . '/>';
    }

    /** SVG equivalent of Flash's Color.setRGB: retain the original alpha and geometry. */
    private function tint($color): string
    {
        $key = 'fg-color-' . substr($color, 1);
        if (!isset($this->extra[$key])) {
            $rgb = array_map(function ($offset) use ($color) { return hexdec(substr($color, $offset, 2)) / 255; }, array(1, 3, 5));
            $this->extra[$key] = '<filter id="' . $key . '" x="-10%" y="-20%" width="120%" height="140%" color-interpolation-filters="sRGB"><feColorMatrix type="matrix" values="0 0 0 0 ' . self::f($rgb[0]) . ' 0 0 0 0 ' . self::f($rgb[1]) . ' 0 0 0 0 ' . self::f($rgb[2]) . ' 0 0 0 1 0"/></filter>';
        }
        return 'filter="url(#' . $key . ')"';
    }

    /** Nine-slice the extracted artwork without redrawing borders, corners, or textures. */
    private function nineSlice($id, $width, $height, array $grid): string
    {
        $bounds = $this->manifest['vectors'][$id]['bounds'];
        list($x, $y, $w, $h) = $bounds;
        list($gx, $gy, $gw, $gh) = $grid;
        $left = $gx - $x; $right = $x + $w - $gx - $gw;
        $top = $gy - $y; $bottom = $y + $h - $gy - $gh;
        if ($width <= 0 || $height <= 0) { return ''; }
        $sx = array($x, $gx, $gx + $gw, $x + $w);
        $sy = array($y, $gy, $gy + $gh, $y + $h);
        $kx = min(1, $width / max(0.01, $left + $right));
        $ky = min(1, $height / max(0.01, $top + $bottom));
        $dx = array($x, $x + $left * $kx, $x + $width - $right * $kx, $x + $width);
        $dy = array($y, $y + $top * $ky, $y + $height - $bottom * $ky, $y + $height);
        $svg = '';
        for ($row = 0; $row < 3; ++$row) {
            for ($column = 0; $column < 3; ++$column) {
                $dw = $dx[$column + 1] - $dx[$column]; $dh = $dy[$row + 1] - $dy[$row];
                if ($dw <= 0 || $dh <= 0) { continue; }
                $svg .= '<svg x="' . self::f($dx[$column]) . '" y="' . self::f($dy[$row]) . '" width="' . self::f($dw) . '" height="' . self::f($dh) . '" viewBox="' . self::f($sx[$column]) . ' ' . self::f($sy[$row]) . ' ' . self::f($sx[$column + 1] - $sx[$column]) . ' ' . self::f($sy[$row + 1] - $sy[$row]) . '" preserveAspectRatio="none" overflow="hidden">' . $this->useAsset($id) . '</svg>';
            }
        }
        return $svg;
    }

    private function codepoints($text): array
    {
        $characters = preg_split('//u', (string) $text, -1, PREG_SPLIT_NO_EMPTY);
        if ($characters === false) { return array(); }
        return array_map(function ($character) {
            $bytes = array_values(unpack('C*', $character));
            $a = $bytes[0];
            if ($a < 128) { return $a; }
            if ($a < 224) { return (($a & 31) << 6) | ($bytes[1] & 63); }
            if ($a < 240) { return (($a & 15) << 12) | (($bytes[1] & 63) << 6) | ($bytes[2] & 63); }
            return (($a & 7) << 18) | (($bytes[1] & 63) << 12) | (($bytes[2] & 63) << 6) | ($bytes[3] & 63);
        }, $characters);
    }

    /** Embedded text is drawn from the SWF outlines, not a modern font approximation. */
    private function text($fontId, $text, $size, $x, $top, $color, $tracking = 0): array
    {
        $font = $this->fonts[(string) $fontId];
        $scale = $size / $font['unitsPerEm'];
        // Font59 is used by the source's left-aligned legend/pie-key fields.
        // Adobe snaps their authored local X origin down before drawing the
        // original one-pixel glyph outlines, including key X25.3 and25.55.
        if ((int) $fontId === 59) { $x = floor($x); }
        $advance = 0; $svg = '';
        foreach ($this->codepoints($text) as $code) {
            if (!isset($font['glyphs'][(string) $code])) {
                // Flash's embedded font subsets cannot draw absent glyphs either.
                continue;
            }
            $glyph = $font['glyphs'][(string) $code];
            $baseline = floor($font['ascent'] * $scale * 20) / 20;
            $svg .= $this->useAsset('swf-font-' . $fontId . '-u' . $code, $x + $advance, $top + $baseline, $scale, $scale);
            // Adobe's classic TextFields (antiAliasType=normal, gridFitType=pixel)
            // first truncate advances to twips, then round each glyph UP to a
            // whole pixel. Ruffle's fractional advance differs from Adobe here.
            $advance += ceil(floor(($glyph['advance'] * $scale + $tracking) * 20) / 20);
        }
        // Both native pixel-font fields use binary edge coverage; browser
        // fractional antialiasing would introduce colors absent in Adobe.
        $raster = in_array((int) $fontId, array(39, 59), true) ? ' shape-rendering="crispEdges"' : '';
        return array('<g fill="' . self::escape($color) . '" aria-label="' . self::escape($text) . '"' . $raster . '>' . $svg . '</g>', $advance);
    }

    private function measure($fontId, $text, $size): float
    {
        return $this->text($fontId, $text, $size, 0, 0, '#000000')[1];
    }

    /** Static Flash text stores explicit glyph advances, distinct from TextField layout. */
    private function staticText($characterId, $x, $y): string
    {
        $definition = $this->staticTexts[(string) $characterId];
        $svg = ''; $cursor = 0; $baseline = 0; $fontId = 18; $size = 8; $color = '#000000';
        foreach ($definition['records'] as $record) {
            if (isset($record['fontId'])) { $fontId = $record['fontId']; }
            if (isset($record['textHeight'])) { $size = $record['textHeight'] / 20; }
            if (isset($record['xOffset'])) { $cursor = $record['xOffset'] / 20; }
            if (isset($record['yOffset'])) { $baseline = $record['yOffset'] / 20; }
            if (isset($record['color'])) { $c = $record['color']; $color = sprintf('#%02x%02x%02x', $c['red'], $c['green'], $c['blue']); }
            $scale = $size / $this->fonts[(string) $fontId]['unitsPerEm'];
            foreach ($record['glyphs'] as $glyph) {
                $code = $this->fontIndexes[$fontId][$glyph['glyphIndex']];
                $svg .= $this->useAsset('swf-font-' . $fontId . '-u' . $code, $cursor, $baseline, $scale, $scale, 'fill="' . $color . '"');
                $cursor += $glyph['glyphAdvance'] / 20;
            }
        }
        $matrix = implode(' ', array_map(array(self::class, 'f'), $definition['matrix']));
        return '<g transform="translate(' . self::f($x) . ' ' . self::f($y) . ')"><g transform="matrix(' . $matrix . ')">' . $svg . '</g></g>';
    }

    private function wrap($body, $width, $height, $background, $plotWidth = 739): string
    {
        $this->tint('#ffffff');
        return '<svg xmlns="http://www.w3.org/2000/svg" xmlns:xlink="http://www.w3.org/1999/xlink" xmlns:ffdec="https://www.free-decompiler.com/flash" class="fg-stage" width="100%" height="100%" data-width="' . $width . '" data-height="' . $height . '" data-plot-width="' . self::f($plotWidth) . '" role="img" aria-label="Statistics graph" style="display:block;overflow:hidden;background:' . self::escape($background) . '"><defs>' . $this->symbols . implode('', $this->extra) . '</defs><style>' . self::css() . '</style>' . $body . '</svg>';
    }

    public static function css(): string
    {
        return '.fg-stage{user-select:none}.fg-tip,.fg-hover-line,.fg-marker-hover{display:none}.fg-hit{fill:transparent;pointer-events:all;outline:none}.fg-detail{cursor:default}.fg-detail.is-active>.fg-tip,.fg-detail.is-active>.fg-hover-line,.fg-detail.is-active>.fg-marker-hover{display:inline}.fg-detail.is-active>.fg-marker-rest,.fg-detail.is-active>.fg-annotation-rest,.fg-detail.is-active>.fg-annotation-hit{display:none}.fg-tip{pointer-events:none}.fg-annotation-edit{pointer-events:all;cursor:pointer}.fg-pie-area>.fg-pie-art,.fg-pie-key>.fg-key-art{pointer-events:none}.fg-pie-hit{pointer-events:all}.fg-pie-area.is-active>.fg-pie-art,.fg-pie-key.is-active>.fg-key-art{filter:url(#fg-color-ffffff)}.fg-pie-area.is-active>.fg-tip,.fg-pie-key.is-active>.fg-tip{display:inline}.fg-pie-tip.is-active{display:inline}.fg-menu-button{cursor:pointer}.fg-menu-over{display:none}.fg-menu-button:hover>.fg-menu-over,.fg-menu-button:focus>.fg-menu-over{display:inline}.fg-menu-button:hover>.fg-menu-rest,.fg-menu-button:focus>.fg-menu-rest{display:none}';
    }

    public function loading($width = 670, $height = 310, $background = '#424242', $failed = false): string
    {
        $this->extra = array();
        $nativeLoading = new NativeLoadingRaster($this->assetDirectory);
        $body = $this->useAsset('swf-sprite-100-f1', 56, 10);
        $body .= $this->useAsset('swf-sprite-112-f' . ($failed ? '3' : '1'), 0, 10);
        // The exported EditText artwork approximates this embedded font. Draw
        // the original105 outlines with native classic-TextField advances and
        // its authored half-pixel letterSpacing instead.
        $body .= '<style>#swf-sprite-112-f1__text0,#swf-sprite-112-f3__text0{display:none}'
            . '#swf-sprite-112-f1__shape0{shape-rendering:crispEdges}'
            . '#swf-sprite-112-f3__shape0>path[fill="none"]{display:none}</style>';
        if ($failed) {
            $body .= $nativeLoading->failureBorder();
            $top = 84;
            foreach (array('Failed to load xml data.', 'Please try hitting refresh.') as $line) {
                $textWidth = $this->text(105, $line, 10, 0, 0, '#ffffff', 0.5)[1];
                $x = 48 + self::twip((188.95 - $textWidth) / 2);
                $body .= '<g class="fg-loading-text" shape-rendering="crispEdges" data-flash-text-width="' . self::f($textWidth) . '">'
                    . $this->text(105, $line, 10, $x, $top, '#ffffff', 0.5)[0] . '</g>';
                $top += 13.15;
            }
        } else {
            list($text, $textWidth) = $this->text(105, 'Loading data.', 10, 67, 82, '#ffffff', 0.5);
            $body .= '<g class="fg-loading-text" shape-rendering="crispEdges" data-flash-text-width="' . self::f($textWidth) . '">' . $text . '</g>';
        }
        if (!$failed) {
            // Sprite112 stops on its loading frame, but its nested sprite109 keeps
            // playing ten authored frames at the SWF's original twelve frames/sec.
            // Hide only the flattened spinner in the exported112 artwork and play
            // the extracted109 frames at the same registration point and scale.
            $body .= '<style>#swf-sprite-112-f1__sprite0{display:none}'
                . '.fg-loading-frame{visibility:hidden;animation-duration:0.833333333333s;animation-timing-function:steps(1,end);animation-iteration-count:infinite}';
            // Share identical cycle boundaries instead of delayed animations:
            // independently rounded delays can briefly show two adjacent frames.
            for ($frame = 1; $frame <= 10; ++$frame) {
                $body .= '.fg-loading-frame[data-frame="' . $frame . '"]{animation-name:fg-loading-step-' . $frame . '}';
                $body .= '@keyframes fg-loading-step-' . $frame . '{';
                for ($step = 0; $step <= 10; ++$step) {
                    $visible = ($step % 10) + 1 === $frame;
                    $body .= ($step * 10) . '%{visibility:' . ($visible ? 'visible' : 'hidden') . '}';
                }
                $body .= '}';
            }
            $body .= '</style>';
            $body .= '<g class="fg-loading-spinner" data-frame-rate="12">';
            for ($frame = 1; $frame <= 10; ++$frame) {
                $body .= $nativeLoading->spinnerFrame($frame,
                    'class="fg-loading-frame" data-frame="' . $frame . '" data-source-symbol="swf-sprite-109-f' . $frame . '"');
            }
            $body .= '</g>';
        }
        return $this->wrap($body, $width, $height, $background);
    }

    public function render(GraphData $data, $width = 670, $height = 310, $background = '#424242'): string
    {
        $this->nativeLineContext = null;
        if ($data->option('graphStyle') === 'horizontal-bars') {
            return (new HorizontalBarRenderer($this->assetDirectory, $this->fontDirectory, $this->runtime))->render($data, $width, $height);
        }
        $this->extra = array(); $this->sequence = 0; $this->data = $data;
        $this->stageBackground = hexdec(substr(self::color($background, '#424242'), 1));
        $this->style = $data->option('graphStyle');
        $this->height = $this->n('graphHeight', 140);
        $this->plotWidth = $this->n('graphWidth', 739);
        if (!in_array($this->style, array('lines', 'bars', 'pie'), true)) {
            return $this->loading($width, $height, $background);
        }
        if ($this->style === 'pie') {
            $body = $this->pie();
        } else {
            $autoWidth = $this->plotWidth === 0.0;
            if ($autoWidth) {
                // Flash sizes from the lines_mc label container when graphWidth='0'.
                $this->plotWidth = $this->automaticBackgroundWidth();
            }
            $axes = $this->axes($autoWidth);
            $chart = $this->style === 'lines' ? $this->lines($width, $height, $background) : $this->bars();
            $backgroundSvg = $this->nativeRaster->backgroundImage($this->plotWidth, $this->height);
            if ($backgroundSvg === '') {
                $backgroundSvg = '<g transform="translate(56 10)">' . $this->nineSlice('swf-sprite-100-f1', $this->plotWidth, $this->height, array(10, 10, 719, 113)) . '</g>';
            }
            // Timeline depths are offset by -16384 in AVM1. Native right labels and
            // masked dividers sit below dynamically created pens/details/left labels.
            // The curves themselves are not clipped by the graph's timeline mask.
            $body = $backgroundSvg . $axes['right'] . $axes['grid'] . $chart['labels'] . $chart['paths'] . $chart['details'] . $axes['left'] . $chart['legend'];
        }
        $body .= $this->annotationMenu();
        return $this->wrap($body, $width, $height, self::color($background, '#424242'), $this->plotWidth);
    }

    private function automaticBackgroundWidth(): float
    {
        // Bars never create lines_mc; assigning its undefined width leaves the
        // authored background unchanged. Lines measure all rotated TextFields,
        // including empty labels and the half-bar-width shift on visible labels.
        if ($this->style === 'bars') { return 739; }
        $min = INF; $max = -INF;
        $frequency = $this->data->option('labFreq');
        $shift = $this->n('barWidth', 0) / 2;
        foreach ($this->data->rows as $index => $row) {
            $x = $this->xPosition($index);
            if (!is_finite($x)) { $x = 0; }
            $visible = $frequency !== null && ((float) $frequency <= 1 || $index % (int) $frequency === 0);
            if ($visible) {
                $min = min($min, $x - 8 + $shift);
                $max = max($max, $x + 10.1 + $shift);
                if (array_key_exists('dataSection', $row['attributes'])) {
                    $min = min($min, $x - 20 + $shift);
                    $max = max($max, $x - 1.9 + $shift);
                } else {
                    $min = min($min, $x - 20);
                    $max = max($max, $x - 3.95);
                }
            } else {
                $min = min($min, $x - 20);
                $max = max($max, $x + 8.05);
            }
        }
        return is_finite($min) && is_finite($max) ? max(0, $max - $min) : 739;
    }

    private function axes($autoWidth): array
    {
        $result = array('left' => '', 'right' => '', 'grid' => '');
        if ($this->data->option('showYlab') === 'false') { return $result; }
        $countOption = $this->data->option('YlabCount');
        $count = $countOption === null ? (int) ($this->height / 30) : FlashFormat::numeric($countOption);
        if ($count <= 0) { return $result; }
        $pitch = $countOption === null ? 30 : ($this->height - 3) / $count;
        $this->extra['axis-label-clip'] = '<clipPath id="fg-axis-label-clip"><rect x="0" y="0" width="49" height="15"/></clipPath>';
        $widthMissing = $this->data->option('graphWidth') === null;
        $maskWidth = ($widthMissing || ($autoWidth && $this->style === 'bars')) ? 589.1 : max(0, $this->plotWidth - ($autoWidth ? 12 : 0));
        $this->extra['plot-mask'] = '<clipPath id="fg-plot-mask"><rect x="56" y="10" width="' . self::f($maskWidth) . '" height="' . self::f($this->height) . '"/></clipPath>';
        $grid = '';
        foreach (array('left', 'right') as $side) {
            if ($side === 'right' && ($this->style !== 'lines' || $this->data->option('showYlab_right') !== 'true')) { continue; }
            $suffix = $side === 'right' ? '_right' : '';
            $min = FlashFormat::numeric($this->data->range['minYrange' . $suffix] ?? NAN);
            $max = FlashFormat::numeric($this->data->range['maxYrange' . $suffix] ?? NAN);
            $color = self::color($this->data->option('YlabColor' . $suffix), $side === 'left' ? '#7f7f7f' : '#000000');
            for ($i = 0; $i <= $count; ++$i) {
                $value = ($max - $min) / $count * ($count - $i) + $min;
                $format = $this->data->option('YlabFormat' . $suffix);
                if ($format !== null) {
                    $label = FlashFormat::number($value, $format) ?? 'undefined';
                } else {
                    $value = FlashFormat::round(100 * $value) / 100;
                    $label = FlashFormat::text($this->style === 'bars' ? FlashFormat::round($value) : $value);
                }
                $x = $side === 'left' ? 2 : ($widthMissing ? 131 : $maskWidth + 60);
                $y = 5 + (int) ($pitch * $i);
                // Native device text uses the actual host-resolved Arial Bold
                // face, normal FreeType hinting and Flash's integer compositor.
                // Classic text snaps fractional field origins down to pixels.
                $pixelX = (int) floor($x); $pixelY = (int) floor($y);
                $alignment = $side === 'left' ? 'right' : 'left';
                $text = $this->nativeText->field($label, hexdec(substr($color, 1)), $alignment,
                    function ($relativeX, $relativeY) use ($pixelX, $pixelY) {
                        return $this->nativeRaster->backgroundPixel($pixelX + $relativeX, $pixelY + $relativeY,
                            $this->plotWidth, $this->height, $this->stageBackground);
                    });
                $uri = 'data:image/png;base64,' . base64_encode($text['png']);
                $result[$side] .= '<g class="fg-axis-field" transform="translate(' . $pixelX . ' ' . $pixelY . ')" clip-path="url(#fg-axis-label-clip)">'
                    . '<g class="fg-axis-text" data-align="' . $alignment . '" data-flash-text-width="' . $text['textWidth']
                    . '" data-text-start="' . $text['start'] . '" data-baseline="' . $text['baseline']
                    . '" data-font-request="Arial Bold" data-resolved-font="' . self::escape($text['resolvedFont'])
                    . '" role="text" aria-label="' . self::escape($label) . '"><title>' . self::escape($label) . '</title>'
                    . '<image width="49" height="15" href="' . $uri . '" xlink:href="' . $uri
                    . '" style="image-rendering:pixelated"/></g></g>';
                if ($side === 'left' && $i > 0) {
                    $gridMode = $this->style === 'lines' && $this->data->option('showYlab_right') === 'true' ? 'premultiplied' : 'opaque';
                    $grid .= $this->nativeRaster->horizontalDivider(8 + (int) ($pitch * $i), $this->plotWidth, $this->height, 0x7f7f7f, $gridMode);
                }
            }
        }
        $result['grid'] = '<g clip-path="url(#fg-plot-mask)" pointer-events="none">' . $grid . '</g>';
        return $result;
    }

    private function xPosition($row, $bar = false): float
    {
        $spacing = $this->n('spacing');
        if ($spacing === 0.0) {
            $width = $this->n('graphWidth') - ($bar ? $this->n('barWidth') + 15 : 10);
            $denominator = count($this->data->rows) - 1;
            return $denominator > 0 ? FlashFormat::round($row * $width / $denominator) : 0;
        }
        return $bar ? $row * $spacing : FlashFormat::round($row * $spacing);
    }

    private function lineHeight($row, $series): float
    {
        $right = $series === 1 && array_key_exists('maxYrange_right', $this->data->range);
        $suffix = $right ? '_right' : '';
        $min = FlashFormat::numeric($this->data->range['minYrange' . $suffix] ?? NAN);
        $max = FlashFormat::numeric($this->data->range['maxYrange' . $suffix] ?? NAN);
        $value = FlashFormat::numeric($this->data->rows[$row]['values'][$series] ?? NAN);
        return $max != $min ? ($value - $min) / ($max - $min) * $this->height : NAN;
    }

    private function xLabel($rowIndex, $x, $bars = false): string
    {
        $freq = $this->data->option('labFreq');
        if ($freq === null && !$bars) {
            // The timeline's authored placeholders remain untouched when labFreq is absent.
            return $this->useAsset('swf-sprite-42-f1', ($bars ? 65 : 60) + $x, $this->height + ($bars ? 13 : 10));
        }
        if ($freq !== null && (float) $freq > 1 && $rowIndex % (int) $freq !== 0) { return ''; }
        $attributes = $this->data->rows[$rowIndex]['attributes'];
        $shift = $this->n('barWidth', 0) / 2;
        $svg = '';
        foreach (array('dataInterval', 'dataSection') as $index => $key) {
            if ($index === 1 && !array_key_exists($key, $attributes)) { continue; }
            $text = $attributes[$key] ?? 'undefined';
            $textWidth = $this->measure(39, $text, 10);
            $font = $this->fonts['39'];
            $localHeight = floor($font['ascent'] * 10 / 20480 * 20) / 20 + floor($font['descent'] * 10 / 20480 * 20) / 20 + 6;
            $boxHeight = floor((($textWidth + 4) * 0.99961853 + $localHeight * 0.000091553) * 20) / 20;
            // Adobe normalizes the authored xMin=59.3 when autoSize is enabled.
            // The glyphs start at the new two-pixel gutter; _y is set to the
            // rotated field height (+10 for lines), placing labels below the plot.
            $ty = $boxHeight + ($bars ? 0 : 10);
            $tx = ($index === 0 ? -6 : -18) + $shift;
            $label = $this->text(39, $text, 10, 2, 0, $index === 0 ? '#787878' : '#ffffff')[0];
            $svg .= '<g transform="matrix(0.000091552734 -0.99961853 1 0.000091552734 ' . self::f($tx) . ' ' . self::f($ty) . ')">' . $label . '</g>';
        }
        return '<g transform="translate(' . self::f(($bars ? 65 : 60) + $x) . ' ' . self::f($this->height + ($bars ? 13 : 10)) . ')">' . $svg . '</g>';
    }

    private function legend(): string
    {
        $x = 56; $svg = '';
        foreach ($this->data->legend as $entry) {
            $color = self::color($entry['attributes']['clr'] ?? null);
            list($text, $textWidth) = $this->text(59, $entry['text'], 10, 32, -15, '#7f7f7f');
            $svg .= '<g transform="translate(' . self::f($x) . ' 12)">' . $this->legendSwatch($x, $color) . $text . '</g>';
            $x += max(26, 34 + $textWidth) + 0.5 + 15;
        }
        return $svg;
    }

    /** Original shapes71/72 retain shared subpixel coverage within their clip. */
    private function legendSwatch($stageX, $color): string
    {
        $origin = (int) floor($stageX); $phase = $stageX - $origin;
        $width = (int) ceil($phase + 25); $height = 9;
        $raster = new NativeLineRaster($width, $height);
        // Shape72 is (0,0)->(25,0), width1. Its source parent is y=-7.75
        // within the legend at y12; Adobe's horizontal stroke snaps to row4.
        $raster->commands(array(array('M', $phase, 4.25), array('L', $phase + 25, 4.25)));
        $stroke = $raster->sampleMasks();
        $foreground = hexdec(substr($color, 1));
        $foreground = array(($foreground >> 16) & 255, ($foreground >> 8) & 255, $foreground & 255);
        $backdrop = array(36, 37, 41); // Source shape71 fill0x242529.
        $stage = array(($this->stageBackground >> 16) & 255, ($this->stageBackground >> 8) & 255, $this->stageBackground & 255);
        $pixels = '';
        for ($y = 0; $y < $height; ++$y) {
            for ($x = 0; $x < $width; ++$x) {
                $rectangle = 0;
                for ($subX = 0; $subX < 4; ++$subX) {
                    $sample = $x + ($subX + 0.5) / 4;
                    if ($sample > $phase && $sample <= $phase + 25) {
                        $rectangle |= (1 << $subX) | (1 << ($subX + 4)) | (1 << ($subX + 8)) | (1 << ($subX + 12));
                    }
                }
                $line = $stroke[$y * $width + $x] ?? 0;
                $lineCoverage = NativeLineRaster::coverageOfMask($line);
                $backdropCoverage = NativeLineRaster::coverageOfMask($rectangle & (~$line & 65535));
                $stageCoverage = 16 - NativeLineRaster::coverageOfMask($rectangle | $line);
                for ($channel = 0; $channel < 3; ++$channel) {
                    $pixels .= chr(intdiv($foreground[$channel] * $lineCoverage
                        + $backdrop[$channel] * $backdropCoverage + $stage[$channel] * $stageCoverage, 16));
                }
                $pixels .= "\xff";
            }
        }
        $uri = 'data:image/png;base64,' . base64_encode(NativeStaticRaster::png($width, $height, $pixels));
        return '<image class="fg-native-legend-swatch" x="' . self::f($origin - $stageX)
            . '" y="-12" width="' . $width . '" height="' . $height . '" href="' . $uri . '" xlink:href="'
            . $uri . '" style="image-rendering:pixelated"/>';
    }

    private function lines($stageWidth = 670, $stageHeight = 310, $stageBackground = '#424242'): array
    {
        $labels = ''; $paths = ''; $details = array();
        $nativeChunks = array();
        $rows = count($this->data->rows); $seriesCount = count($this->data->rows[0]['values']);
        $cutoff = INF;
        foreach ($this->data->legend as $entry) {
            if (($entry['attributes']['showProjection'] ?? '') === 'true') {
                $cutoff = $rows - FlashFormat::numeric($entry['attributes']['projectionRange'] ?? NAN);
            }
        }
        for ($series = 0; $series < $seriesCount; ++$series) {
            // The detail container replaces pen4 at the same AVM1 depth (10).
            if ($series === 4) { continue; }
            $a = $this->data->legend[$series]['attributes'] ?? array();
            $smooth = ($a['smoothing'] ?? '') === 'true';
            $originY = self::twip($this->height + 10);
            $prevX = 0; $prevY = -$this->lineHeight(0, $series);
            $chunks = array(); $chunk = null;
            for ($row = 0; $row < $rows; ++$row) {
                $x = $this->xPosition($row); $y = -$this->lineHeight($row, $series);
                if (!is_finite($x) || !is_finite($y) || !is_finite($prevY)) { $prevX = $x; $prevY = $y; continue; }
                $color = self::color($row >= $cutoff && ($a['showProjection'] ?? '') === 'true' ? ($a['projectionColor'] ?? null) : ($a['clr'] ?? null));
                // Drawing coordinates are quantized BEFORE the pen clip's
                // translation, as measured in the genuine Adobe projector.
                $path = 'M' . self::f(60 + self::twip($prevX)) . ' ' . self::f($originY + self::twip($prevY));
                if ($row > 0 && $smooth) {
                    if ($this->n('spacing') !== 0.0) { $prevX = $x; $prevY = $y; continue; }
                    $delta = $x - $prevX;
                    $halfY = ($y - $prevY) / 2 + $prevY;
                    $path .= 'Q' . self::f(60 + self::twip($prevX + $delta / 4)) . ' ' . self::f($originY + self::twip($prevY)) . ' ' . self::f(60 + self::twip($prevX + $delta / 2)) . ' ' . self::f($originY + self::twip($halfY));
                    $path .= 'Q' . self::f(60 + self::twip($prevX + 3 * $delta / 4)) . ' ' . self::f($originY + self::twip($y)) . ' ' . self::f(60 + self::twip($x)) . ' ' . self::f($originY + self::twip($y));
                } else {
                    $path .= 'L' . self::f(60 + self::twip($x)) . ' ' . self::f($originY + self::twip($y));
                }
                if ($chunk !== null && $chunk['color'] === $color) {
                    $command = strcspn($path, 'LQ', 1);
                    $chunk['d'] .= substr($path, $command + 1);
                    $chunk['end'] = $row;
                } else {
                    if ($chunk !== null) { $chunks[] = $chunk; }
                    $chunk = array('color' => $color, 'd' => $path, 'start' => $row, 'end' => $row);
                }
                $prevX = $x; $prevY = $y;
            }
            if ($chunk !== null) { $chunks[] = $chunk; }
            foreach ($chunks as $chunk) {
                $paths .= '<path data-series="' . $series . '" data-segment-start="' . $chunk['start'] . '" data-segment-end="' . $chunk['end'] . '" d="' . $chunk['d'] . '" fill="none" stroke="' . $chunk['color'] . '" stroke-width="1" stroke-linecap="butt" stroke-linejoin="round" vector-effect="non-scaling-stroke"/>';
                $nativeChunks[] = $chunk;
            }
        }
        if (count($nativeChunks) > 0) {
            // Keep source geometry in the SVG for inspection and accessibility;
            // the visible pixels use Flash's measured HIGH-quality coverage.
            $paths = '<g class="fg-source-paths" display="none">' . $paths . '</g>'
                . $this->nativeLineImage($nativeChunks, $stageWidth, $stageHeight, $stageBackground);
        }
        foreach ($this->data->rows as $rowIndex => $row) {
            $x = $this->xPosition($rowIndex);
            if (!is_finite($x)) { continue; }
            $labels .= $this->xLabel($rowIndex, $x);
            foreach ($row['values'] as $series => $value) {
                $legend = $this->data->legend[$series]['attributes'] ?? array();
                if (($legend['dataPoints'] ?? '') === 'false') { continue; }
                $h = $this->lineHeight($rowIndex, $series);
                if (!is_finite($h)) { continue; }
                // Same row*3+series depth collisions as the original display list.
                $details[900 - $rowIndex * 3 - $series] = $this->detail($rowIndex, $series, $x - 2, -floor($h) + 1, $h, false);
            }
        }
        ksort($details, SORT_NUMERIC);
        return array('labels' => $labels, 'paths' => $paths, 'details' => '<g class="fg-details">' . implode('', $details) . '</g>', 'legend' => $this->legend());
    }

    private function nativeLineImage(array $chunks, $width, $height, $background): string
    {
        $width = (int) ceil($width); $height = (int) ceil($height);
        if ($width <= 0 || $height <= 0) { return ''; }
        $raster = new NativeStrokeRaster($width, $height);
        $pixels = array(); $layers = array();
        $stageRGB = hexdec(substr(self::color($background, '#424242'), 1));
        $gridRows = array(); $nativeRightAxis = false;
        if ($this->data->option('showYlab') !== 'false') {
            $countOption = $this->data->option('YlabCount');
            $count = $countOption === null ? (int) ($this->height / 30) : FlashFormat::numeric($countOption);
            // The source creates field0 even for a zero count. Its static
            // right-axis container precedes the grid and dynamic pens.
            $nativeRightAxis = $count >= 0 && $this->data->option('showYlab_right') === 'true';
            if ($count > 0) {
                $pitch = $countOption === null ? 30 : ($this->height - 3) / $count;
                for ($i = 1; $i <= $count; ++$i) { $gridRows[] = 8 + (int) ($pitch * $i); }
            }
        }
        foreach ($chunks as $chunk) {
            preg_match_all('/[MLQ]|[-+]?(?:\d*\.\d+|\d+)(?:[eE][-+]?\d+)?/', $chunk['d'], $tokens);
            $tokens = $tokens[0]; $commands = array(); $command = null;
            for ($i = 0; $i < count($tokens);) {
                if (in_array($tokens[$i], array('M', 'L', 'Q'), true)) { $command = $tokens[$i++]; }
                $values = $command === 'Q' ? 4 : 2;
                if ($i + $values > count($tokens)) { break; }
                $next = array($command);
                for ($value = 0; $value < $values; ++$value) { $next[] = (float) $tokens[$i++]; }
                $commands[] = $next;
                if ($command === 'M') { $command = 'L'; }
            }
            $coverage = $raster->commands($commands);
            $color = hexdec(substr($chunk['color'], 1));
            $source = array(($color >> 16) & 255, ($color >> 8) & 255, $color & 255);
            $layers[] = array('color' => $source, 'masks' => $raster->sampleMasks());
            foreach ($coverage as $index => $amount) { $pixels[$index] = true; }
        }
        $layers = array_reverse($layers);
        // Retain per-sample source coverage for foreground objects which share
        // Flash's vector batch, including tooltip pointers over a plotted line.
        $this->nativeLineContext = array('layers' => $layers, 'width' => $width,
            'height' => $height, 'background' => $stageRGB, 'gridRows' => $gridRows,
            'premultiplied' => $nativeRightAxis);
        foreach ($pixels as $index => $unused) {
            $x = $index % $width; $y = intdiv($index, $width);
            $destination = $this->nativeRaster->backgroundPixel($x, $y, $this->plotWidth, $this->height, $stageRGB);
            $covered = 0; $sums = array(0, 0, 0);
            foreach ($layers as $layer) {
                $visible = ($layer['masks'][$index] ?? 0) & (~$covered & 0xffff);
                $count = NativeLineRaster::coverageOfMask($visible);
                $covered |= $visible;
                for ($channel = 0; $channel < 3; ++$channel) { $sums[$channel] += $layer['color'][$channel] * $count; }
            }
            if ($x >= 56 && $x < 56 + $this->plotWidth && $y >= 10 && $y < 10 + $this->height) {
                foreach ($gridRows as $row) {
                    if (method_exists($this->nativeRaster, 'dividerSampleMaskAt')) {
                        $visible = $this->nativeRaster->dividerSampleMaskAt($row, $x, $y) & (~$covered & 0xffff);
                        $n = NativeLineRaster::coverageOfMask($visible);
                        $covered |= $visible;
                        for ($channel = 0; $channel < 3; ++$channel) { $sums[$channel] += 127 * $n; }
                    } else {
                        $n = $this->nativeRaster->dividerCoverageAt($row, $x, $y);
                        if ($n > 0) { $destination = NativeStaticRaster::composePixel(array(127, 127, 127), $destination, $n, 'premultiplied'); }
                    }
                }
            }
            $count = NativeLineRaster::coverageOfMask($covered);
            for ($channel = 0; $channel < 3; ++$channel) {
                if ($nativeRightAxis) {
                    $destination[$channel] = intdiv($sums[$channel], 16) + intdiv($destination[$channel] * (257 - 16 * $count), 256);
                } else {
                    $destination[$channel] = intdiv($sums[$channel] + $destination[$channel] * (16 - $count), 16);
                }
            }
            $pixels[$index] = $destination;
        }
        $rgba = str_repeat("\0", $width * $height * 4);
        foreach ($pixels as $index => $rgb) {
            $offset = $index * 4;
            $rgba[$offset] = chr($rgb[0]); $rgba[$offset + 1] = chr($rgb[1]);
            $rgba[$offset + 2] = chr($rgb[2]); $rgba[$offset + 3] = "\xff";
        }
        $uri = 'data:image/png;base64,' . base64_encode(NativeStaticRaster::png($width, $height, $rgba));
        return '<image class="fg-native-lines" x="0" y="0" width="' . $width . '" height="' . $height
            . '" href="' . $uri . '" xlink:href="' . $uri . '" style="image-rendering:pixelated"/>';
    }

    private function barFrame(): int
    {
        $value = $this->data->option('barColor');
        $frames = array('orange' => 1, 'green' => 2, 'blue' => 3, 'transparent' => 4, 'white' => 5);
        if (isset($frames[$value ?? ''])) { return $frames[$value]; }
        return is_numeric($value) ? max(1, min(5, (int) $value)) : 1;
    }

    private function tooltipValue($row, $series): string
    {
        $value = $this->data->rows[$row]['values'][$series];
        if ($this->style === 'bars') { return $value; }
        $attributes = $this->data->legend[$series]['attributes'] ?? array();
        $interval = $this->data->rows[$row]['attributes']['dataInterval'] ?? 'undefined';
        $prefix = $attributes['ttPre'] ?? ''; $suffix = $attributes['ttSuf'] ?? '';
        $prefix = $prefix === 'dataInterval' ? $interval : $prefix;
        $suffix = $suffix === 'dataInterval' ? $interval : $suffix;
        if (($attributes['ttFormat'] ?? '') === 'currency') { $value = FlashFormat::dollars($value); }
        return ($prefix === '' ? '' : $prefix . ' ') . $value . ($suffix === '' ? '' : ' ' . $suffix) . ($this->data->option('Ylab') === null ? '' : ' ' . $this->data->option('Ylab'));
    }

    private function simpleTip($text, $pointX, $pointY, $barHeight = null): string
    {
        list($glyphs, $textWidth) = $this->text(18, $text, 8, 3, 5, '#666666');
        $width = $textWidth + 4 + 7;
        $below = $pointY < 20 - $this->height;
        $y = $barHeight !== null ? -$barHeight : ($below ? 4 : -20);
        $x = (int) (-$width * $pointX / max(0.01, $this->plotWidth));
        $body = $this->nineSlice('swf-sprite-29-f1', $width, 15, array(1, 1, 8, 8));
        if ($barHeight === null) {
            $pointer = $this->nativeTipPointer($pointX, $pointY, $x, $y, $width, $below);
            $body .= '<g transform="translate(' . self::f(-$x) . ' ' . ($below ? 1 : 18) . ')">'
                . ($pointer !== '' ? $pointer : $this->useAsset('swf-sprite-32-f' . ($below ? 2 : 1)));
            if ($pointer === '') {
                // A graph with no finite pen path has no retained vector batch.
                // Preserve the source pointer's shared black/gray boundaries.
                for ($row = 0; $row < 3; ++$row) {
                    $inset = $below ? 2 - $row : $row;
                    $py = ($below ? -3 : -4) + $row;
                    foreach (array(-3 + $inset, 2 - $inset) as $px) {
                        $body .= '<rect x="' . $px . '" y="' . $py . '" width="1" height="1" fill="#333333"/>';
                    }
                }
            }
            $body .= '</g>';
        }
        return '<g class="fg-tip" transform="translate(' . self::f($x) . ' ' . self::f($y) . ')">' . $body . $glyphs . '</g>';
    }

    /**
     * Shapes30/31 share Flash's vector sample batch with the pens beneath them.
     * Resolve the original staircase fills and their backdrop together; blending
     * an already averaged SVG edge over an averaged pen pixel loses that overlap.
     */
    private function nativeTipPointer($pointX, $pointY, $tipX, $tipY, $tipWidth, $below): string
    {
        $context = $this->nativeLineContext;
        if ($context === null) { return ''; }
        $detailX = 60 + $pointX; $detailY = $this->height + 10 + $pointY;
        $originX = $detailX; $originY = $detailY + $tipY + ($below ? 1 : 18);
        $left = (int) floor($originX - 3.5); $top = (int) floor($originY - 4);
        $width = (int) ceil($originX + 3.5) - $left;
        $height = (int) ceil($originY) - $top;
        if ($width <= 0 || $height <= 0) { return ''; }
        $raster = new NativeCurveRaster($width, $height);
        $masksFor = function (array $points, $x, $y) use ($raster, $left, $top): array {
            $commands = array();
            foreach ($points as $index => $point) {
                $commands[] = array($index === 0 ? 'M' : 'L', $x + $point[0] - $left, $y + $point[1] - $top);
            }
            $raster->commands($commands);
            return $raster->sampleMasks();
        };
        // Original shape30's outline and black interior. Shape31 is its
        // vertical reflection about y=-2, with the same visible fill regions.
        $outer = array(array(-3.5,-4),array(3.5,-4),array(3.5,-3),array(2.5,-3),array(2.5,-2),array(1.5,-2),array(1.5,-1),array(.5,-1),array(.5,0),array(-.5,0),array(-.5,-1),array(-1.5,-1),array(-1.5,-2),array(-2.5,-2),array(-2.5,-3),array(-3.5,-3));
        $inner = array(array(-2.5,-4),array(2.5,-4),array(2.5,-3),array(1.5,-3),array(1.5,-2),array(.5,-2),array(.5,-1),array(-.5,-1),array(-.5,-2),array(-1.5,-2),array(-1.5,-3),array(-2.5,-3));
        if ($below) {
            foreach ($outer as &$point) { $point[1] = -4 - $point[1]; } unset($point);
            foreach ($inner as &$point) { $point[1] = -4 - $point[1]; } unset($point);
        }
        $pointer = $masksFor($outer, $originX, $originY);
        $layers = array(
            array('color' => array(0,0,0), 'masks' => $masksFor($inner, $originX, $originY)),
            array('color' => array(102,102,102), 'masks' => $pointer)
        );
        // The unscaled height of source shape28 remains15. Its one-pixel
        // corners and border survive the horizontal scale9 transformation.
        $bodyX = $detailX + $tipX; $bodyY = $detailY + $tipY;
        $layers[] = array('color' => array(0,0,0), 'masks' => $masksFor(array(array(1,1),array($tipWidth-1,1),array($tipWidth-1,14),array(1,14)), $bodyX, $bodyY));
        $layers[] = array('color' => array(102,102,102), 'masks' => $masksFor(array(array(1,0),array($tipWidth-1,0),array($tipWidth-1,1),array($tipWidth,1),array($tipWidth,14),array($tipWidth-1,14),array($tipWidth-1,15),array(1,15),array(1,14),array(0,14),array(0,1),array(1,1)), $bodyX, $bodyY));
        $full = $this->data->option('hitSpaceFull') === 'true';
        $lineTop = $full ? 10 : $detailY - 8;
        $lineBottom = $full ? $this->height + 10 : $detailY;
        $layers[] = array('color' => array(92,121,120), 'masks' => $masksFor(array(array(1,$lineTop),array(2,$lineTop),array(2,$lineBottom),array(1,$lineBottom)), $detailX, 0));
        $markerColors = array(1 => array(221,142,37), 2 => array(163,219,48), 3 => array(111,159,200), 5 => array(255,255,255));
        $frame = $this->barFrame();
        if (isset($markerColors[$frame])) {
            $layers[] = array('color' => $markerColors[$frame], 'masks' => $masksFor(array(array(0,-3),array(3,-3),array(3,0),array(0,0)), $detailX, $detailY));
        }
        $rgba = str_repeat("\0", $width * $height * 4);
        foreach ($pointer as $localIndex => $pointerMask) {
            $x = $left + $localIndex % $width; $y = $top + intdiv($localIndex, $width);
            if ($x < 0 || $x >= $context['width'] || $y < 0 || $y >= $context['height']) { continue; }
            $stageIndex = $y * $context['width'] + $x;
            $covered = 0; $sums = array(0,0,0);
            foreach ($layers as $layer) {
                $visible = ($layer['masks'][$localIndex] ?? 0) & (~$covered & 65535);
                $count = NativeLineRaster::coverageOfMask($visible); $covered |= $visible;
                for ($channel = 0; $channel < 3; ++$channel) { $sums[$channel] += $layer['color'][$channel] * $count; }
            }
            foreach ($context['layers'] as $layer) {
                $visible = ($layer['masks'][$stageIndex] ?? 0) & (~$covered & 65535);
                $count = NativeLineRaster::coverageOfMask($visible); $covered |= $visible;
                for ($channel = 0; $channel < 3; ++$channel) { $sums[$channel] += $layer['color'][$channel] * $count; }
            }
            if ($x >= 56 && $x < 56 + $this->plotWidth && $y >= 10 && $y < 10 + $this->height) {
                foreach ($context['gridRows'] as $row) {
                    $visible = $this->nativeRaster->dividerSampleMaskAt($row, $x, $y) & (~$covered & 65535);
                    $count = NativeLineRaster::coverageOfMask($visible); $covered |= $visible;
                    for ($channel = 0; $channel < 3; ++$channel) { $sums[$channel] += 127 * $count; }
                }
            }
            $destination = $this->nativeRaster->backgroundPixel($x, $y, $this->plotWidth, $this->height, $context['background']);
            $count = NativeLineRaster::coverageOfMask($covered); $offset = $localIndex * 4;
            for ($channel = 0; $channel < 3; ++$channel) {
                $value = $context['premultiplied']
                    ? intdiv($sums[$channel], 16) + intdiv($destination[$channel] * (257 - 16 * $count), 256)
                    : intdiv($sums[$channel] + $destination[$channel] * (16 - $count), 16);
                $rgba[$offset + $channel] = chr($value);
            }
            $rgba[$offset + 3] = "\xff";
        }
        $uri = 'data:image/png;base64,' . base64_encode(NativeStaticRaster::png($width, $height, $rgba));
        return '<image class="fg-native-tooltip-pointer" x="' . self::f($left - $originX)
            . '" y="' . self::f($top - $originY) . '" width="' . $width . '" height="' . $height
            . '" href="' . $uri . '" xlink:href="' . $uri . '" style="image-rendering:pixelated"/>';
    }

    private function annotationTip($value, $annotation, $pointX): string
    {
        list($valueSvg, $valueWidth) = $this->text(18, $value, 8, 0, -36.95, '#af1e24');
        list($annotationSvg, $annotationWidth) = $this->text(18, $annotation, 8, 0, -26.95, '#af1e24');
        $width = max($valueWidth, $annotationWidth) + 6;
        $x = (int) (-max(27, $width + 1) * $pointX / max(0.01, $this->plotWidth));
        $body = '<g transform="translate(-3 -41)">' . $this->nineSlice('swf-sprite-14-f1', $width, 36, array(1, 1, 10, 5)) . '</g>';
        $body .= $this->useAsset('swf-sprite-16-f1', -$x, 0);
        $body .= $this->useAsset('swf-button-24-f1', 0, -18);
        $body .= $this->staticText(25, 2, -16);
        $body .= $valueSvg . $annotationSvg;
        $body .= '<rect x="-4" y="-42" width="' . self::f($width) . '" height="44" fill="transparent" pointer-events="all"/>';
        $body .= '<rect class="fg-annotation-edit" x="0" y="-18" width="23" height="10" fill="transparent" tabindex="0" role="link" aria-label="Edit annotation"/>';
        return '<g class="fg-tip" transform="translate(' . self::f($x) . ' -5)">' . $body . '</g>';
    }

    private function detail($row, $series, $x, $y, $barHeight, $bar): string
    {
        $value = $this->tooltipValue($row, $series);
        $attributes = $this->data->rows[$row]['attributes'];
        $annotated = !$bar && $this->data->option('annotations') === 'true' && array_key_exists('annotation', $attributes);
        $full = !$bar && $this->data->option('hitSpaceFull') === 'true';
        $span = (count($this->data->rows) > 1) ? ($this->n('graphWidth') - 10) / (count($this->data->rows) - 1) : 4;
        $hitWidth = $bar ? $this->n('barWidth') : ($full ? $span : 4);
        $hitHeight = $bar ? abs($barHeight) : ($full ? $this->height : 8);
        $hitX = $full ? -$span / 2 : 0; $hitY = $full ? -$y - $hitHeight : -$hitHeight;
        if (!is_finite($hitWidth)) { $hitWidth = 4; }
        $showGuide = !$bar && $this->data->option('showVertLine') === 'true';
        $svg = '';
        if ($bar) {
            $svg .= '<g class="fg-marker-rest">' . $this->useAsset('swf-sprite-8-f' . $this->barFrame(), 0, 0, $hitWidth / 4, $barHeight / 4) . '</g>';
            $svg .= '<g class="fg-marker-hover">' . $this->useAsset('swf-sprite-8-f5', 0, 0, $hitWidth / 4, $barHeight / 4) . '</g>';
        } else {
            if ($showGuide) {
                $svg .= $this->useAsset('swf-sprite-2-f1', 1, -$y, 1, ($full ? $this->height : 3) / 4, 'opacity="0.30078125"');
            }
            $svg .= '<g class="fg-marker-hover">' . $this->useAsset('swf-sprite-8-f' . $this->barFrame(), 0, 0, .75, .75) . '</g>';
            $svg .= '<g class="fg-hover-line">' . $this->useAsset('swf-sprite-2-f1', 1, $full ? -$y : 0, 1, $hitHeight / 4) . '</g>';
        }
        $svg .= '<rect class="fg-hit" x="' . self::f($hitX) . '" y="' . self::f($hitY) . '" width="' . self::f(max(0, $hitWidth)) . '" height="' . self::f($hitHeight) . '" tabindex="0" role="graphics-symbol" aria-label="' . self::escape($value) . '"/>';
        if ($annotated) {
            $svg .= '<g class="fg-annotation-rest">' . $this->useAsset('swf-sprite-26-f2', 4, -5) . '</g>';
            $svg .= '<rect class="fg-hit fg-annotation-hit" x="0" y="-24" width="14" height="21"/>';
            $svg .= $this->annotationTip($value, $attributes['annotation'], $x);
        } else {
            $svg .= $this->simpleTip($value, $x, $y, $bar ? $barHeight : null);
        }
        return '<g class="fg-detail" data-detail="' . $row . '-' . $series . '" data-row="' . $row . '" data-series="' . $series . '" data-value="' . self::escape($value) . '" data-annotation="' . self::escape($annotated ? $attributes['annotation'] : '') . '" data-link="' . self::escape($attributes['annotationLink'] ?? '') . '" data-menu="' . (!$bar && !$annotated && $this->data->option('annotations') === 'true' ? '1' : '0') . '" transform="translate(' . self::f(($bar ? 65 : 60) + $x) . ' ' . self::f($this->height + 10 + $y) . ')">' . $svg . '</g>';
    }

    private function bars(): array
    {
        $labels = ''; $details = array();
        $max = FlashFormat::numeric($this->data->range['maxYrange'] ?? NAN);
        foreach ($this->data->rows as $row => $entry) {
            $x = $this->xPosition($row, true);
            $height = $max != 0 ? FlashFormat::round($this->height / $max * FlashFormat::numeric($entry['values'][0])) : NAN;
            if (!is_finite($x) || !is_finite($height)) { continue; }
            $labels .= $this->xLabel($row, $x, true);
            $details[900 - $row] = $this->detail($row, 0, $x, 0, $height, true);
        }
        ksort($details, SORT_NUMERIC);
        return array('labels' => $labels, 'paths' => '', 'details' => '<g class="fg-details">' . implode('', $details) . '</g>', 'legend' => '');
    }

    private function pie(): string
    {
        $this->tint('#ffffff');
        $areas = ''; $keys = ''; $tips = ''; $angle = 0; $totalWedges = 0; $pieValues = array();
        $palette = array('orange' => 1, 'green' => 2, 'blue' => 3);
        $paletteOption = $this->data->option('barColor');
        $paletteFrame = $palette[$paletteOption ?? ''] ?? 1;
        if (is_numeric($paletteOption) && (int) $paletteOption >= 1 && (int) $paletteOption <= 3) {
            $paletteFrame = (int) $paletteOption;
        }
        // Original palette shapes46/47/48 and white overlays51/52/53 use
        // alpha64/128/192. Adobe's premultiplied 8-bit blend is sourceAlpha +
        // floor(destination * (256-sourceAlpha) / 256) for a white source.
        // Precompose those known opaque fills so SVG GPU/CPU alpha rounding
        // cannot change their interior colors. The original paths remain used.
        // All24 palette/frame colors were measured in genuine Adobe Player32.
        $paletteColors = array(1 => 0xdd8e25, 2 => 0xa3db30, 3 => 0x6f9fc8);
        $baseColor = $paletteColors[$paletteFrame];
        $blendCss = '';
        foreach (array(2 => 64, 3 => 128, 4 => 192) as $shadeFrame => $alpha) {
            $composite = 0;
            foreach (array(16, 8, 0) as $shift) {
                $channel = ($baseColor >> $shift) & 255;
                $composite |= ($alpha + intdiv($channel * (256 - $alpha), 256)) << $shift;
            }
            $blendCss .= '#swf-shape-' . (49 + $shadeFrame) . '>path,#swf-shape-' . (60 + $shadeFrame)
                . '>path{fill:' . sprintf('#%06x', $composite) . ';fill-opacity:1}';
        }
        $this->extra['fg-native-pie-colors'] = '<style>' . $blendCss . '</style>';
        $this->extra['fg-native-key-text'] = '<style>.fg-key-label{pointer-events:none}.fg-key-text-hover{display:none}'
            . '.fg-pie-key.is-active>.fg-key-label>.fg-key-text-rest{display:none}'
            . '.fg-pie-key.is-active>.fg-key-label>.fg-key-text-hover{display:inline}</style>';
        foreach ($this->data->rows as $row => $entry) {
            $raw = $entry['values'][0]; $value = FlashFormat::numeric($raw);
            if (!is_finite($value) || $value < 0) { $value = 0; }
            $wedges = (int) ceil($value); $totalWedges += $wedges; $pieValues[] = $value;
            if ($totalWedges > 10000) { throw new \InvalidArgumentException('Pie data exceeds 10000 original one-percent wedges.'); }
            $frame = min(8, $row + 1);
            $hits = '';
            for ($i = 0; $i < $wedges; ++$i) {
                $matrix = array_map(array(self::class, 'f'), NativePieRaster::rotation($i * 3.6));
                // Original hit-only triangle; visible art is resolved together
                // below so shared subpixels retain the native wedge seams.
                $hits .= '<g transform="matrix(' . implode(' ', $matrix) . ' 0 0)">' . $this->useAsset('swf-shape-44') . '</g>';
            }
            $tooltip = ($wedges > 0 ? $raw : 'undefined') . ' ' . ($this->data->option('Ylab') ?? 'undefined');
            list($tipText, $tipWidth) = $this->text(18, $tooltip, 8, 3, 5, '#666666');
            $tip = '<g class="fg-tip fg-pie-tip" data-pie-tip="' . $row . '" aria-hidden="true" transform="translate(100 100)">' . $this->nineSlice('swf-sprite-29-f1', $tipWidth + 4, 15, array(1, 1, 8, 8)) . $tipText . '</g>';
            $tips .= $tip;
            $areaMatrix = array_map(array(self::class, 'f'), NativePieRaster::rotation($angle));
            $transform = 'matrix(' . implode(' ', $areaMatrix) . ' 120 110)';
            $areas .= '<g class="fg-pie-area" data-pie="' . $row . '"><g class="fg-pie-hit" transform="' . $transform . '" opacity="0" aria-label="' . self::escape($tooltip) . '">' . $hits . '</g></g>';
            // Original key paths quantize to an opaque14x14square on the
            // native quarter-pixel grid; original palette/shading is retained.
            $keyBase = '<rect width="14" height="14" fill="' . sprintf('#%06x', NativePieRaster::keyColor($paletteFrame, $frame)) . '" data-native-source="sprite69"/>';
            $textX = $frame === 1 ? 25.3 : 25.55;
            $textY = $frame === 1 ? 1 : 0.9;
            $label = $entry['attributes']['dataInterval'] ?? 'undefined';
            $states = '';
            foreach (array('rest' => 0x787878, 'hover' => 0xffffff) as $stateName => $textColor) {
                // Original fixed178.45x15.15 TextField: two-pixel content
                // gutters, binary source glyphs and fractional clipping edges.
                $field = $this->nativeEmbeddedText->field($this->fonts['59'], $this->codepoints($label), 10,
                    $textX, $textY, $textColor, $this->stageBackground, $textX, $textY, 174.45, 11.15);
                $uri = 'data:image/png;base64,' . base64_encode($field['png']);
                $states .= '<g class="fg-key-text-' . $stateName . '"><image x="' . $field['x'] . '" y="' . $field['y']
                    . '" width="' . $field['width'] . '" height="' . $field['height'] . '" href="' . $uri . '" xlink:href="'
                    . $uri . '" style="image-rendering:pixelated"/></g>';
            }
            $keyY = self::f(10 + $row * 20);
            $keys .= '<g class="fg-pie-key" data-pie-key="' . $row . '"><g class="fg-key-art" transform="translate(240 ' . $keyY . ')">' . $keyBase . '</g>'
                . '<g class="fg-key-label" transform="translate(240 ' . $keyY . ')" role="text" aria-label="' . self::escape($label)
                . '"><title>' . self::escape($label) . '</title>' . $states . '</g><g transform="translate(240 ' . $keyY
                . ')"><rect class="fg-hit" x="0" y="0.05" width="14" height="14" tabindex="0" role="graphics-symbol" aria-label="' . self::escape($tooltip) . '"/></g></g>';
            $angle += $value * 3.6;
        }
        $raster = new NativePieRaster(); $images = '';
        foreach (array_merge(array(null), array_keys($pieValues)) as $hover) {
            $uri = 'data:image/png;base64,' . base64_encode($raster->render($pieValues, $paletteFrame, $this->stageBackground, $hover));
            $images .= '<image data-pie-raster="' . ($hover === null ? 'rest' : $hover) . '" x="0" y="0" width="240" height="220" href="' . $uri . '" xlink:href="' . $uri . '" style="image-rendering:pixelated' . ($hover === null ? '' : ';display:none') . '"/>';
        }
        // Original pie hover attaches callOut to _root at depth10000. Keep every
        // tooltip after all slices/keys without changing their own display order.
        return '<g class="fg-native-pie" pointer-events="none">' . $images . '</g>' . $areas . $keys . '<g class="fg-pie-callouts" pointer-events="none">' . $tips . '</g>';
    }

    private function annotationMenu(): string
    {
        $menu = $this->useAsset('swf-shape-78');
        foreach (array(array('add', 81, 4, 'Add annotation'), array('cancel', 84, 17, 'Cancel')) as $button) {
            list($name, $id, $y, $label) = $button;
            $menu .= '<g class="fg-menu-button fg-menu-' . $name . '" transform="translate(4 ' . $y . ')" tabindex="0" role="button" aria-label="' . $label . '"><g class="fg-menu-rest">' . $this->useAsset('swf-button-' . $id . '-f1') . '</g><g class="fg-menu-over">' . $this->useAsset('swf-button-' . $id . '-f2') . '</g>' . $this->staticText($name === 'add' ? 85 : 86, 2, 2) . '</g>';
        }
        return '<g id="fg-add-menu" style="display:none" aria-label="Annotation menu">' . $menu . '</g>';
    }
}

/** CMS facade; all implementation classes above are in this same PHP file. */
final class Standalone
{
    private static $sequence = 0;
    private static $configuration = array();

    public static function configure(array $options = array()): array
    {
        $candidate = array_replace(self::$configuration, $options);
        $resolved = self::options($candidate);
        self::$configuration = $candidate;
        return $resolved;
    }

    private static function options(array $options): array
    {
        $options = array_replace(self::$configuration, $options);
        $root = $options['root_directory'] ?? dirname(__DIR__, 2);
        if (!is_string($root) || $root === '') {
            throw new \InvalidArgumentException('root_directory must be a filesystem directory.');
        }
        $root = rtrim($root, '/\\');
        $options['root_directory'] = $root;
        $options['asset_directory'] = $options['asset_directory'] ?? $root . '/images/graph_assets';
        $options['font_directory'] = $options['font_directory'] ?? $root . '/includes/font/graph';
        $options['background'] = $options['background'] ?? '#424242';
        $options['format'] = strtolower((string) ($options['format'] ?? 'svg'));
        if (!is_string($options['background']) || !preg_match('/^#[0-9a-f]{6}$/iD', $options['background'])) {
            throw new \InvalidArgumentException('background must use #RRGGBB.');
        }
        if (!in_array($options['format'], array('svg', 'png', 'webp'), true)) {
            throw new \InvalidArgumentException('format must be svg, png or webp.');
        }
        return $options;
    }

    private static function dimensions(array $options, $horizontal = false, $framed = false): array
    {
        $defaults = $horizontal ? ($framed ? array(831, 448) : array(800, 424)) : array(670, 310);
        foreach (array('width', 'height') as $index => $key) {
            $value = $options[$key] ?? $defaults[$index];
            if ((!is_int($value) && !is_string($value)) || !preg_match('/^[0-9]+$/D', (string) $value)
                || (int) $value < 1 || (int) $value > 8192) {
                throw new \InvalidArgumentException($key . ' must be an integer between 1 and 8192.');
            }
            $defaults[$index] = (int) $value;
        }
        return $defaults;
    }

    private static function identifier(array $options): string
    {
        $id = $options['id'] ?? ('steam-graph-' . (++self::$sequence));
        if (!is_string($id) || !preg_match('/^[A-Za-z][A-Za-z0-9_-]{0,95}$/D', $id)) {
            throw new \InvalidArgumentException('id must start with a letter and contain only letters, digits, underscores and hyphens (maximum 96 characters).');
        }
        return $id;
    }

    public static function data($input): GraphData
    {
        if ($input instanceof GraphData) { return $input; }
        if (is_array($input)) { return GraphData::fromXml(self::xml($input)); }
        if (!is_string($input)) {
            throw new \InvalidArgumentException('Graph input must be an XML string, a data array, or a FlashGraph\\GraphData object.');
        }
        return GraphData::fromXml($input);
    }

    private static function scalar($value): string
    {
        if ($value === true) { return 'true'; }
        if ($value === false) { return 'false'; }
        if ($value === null) { return ''; }
        if (!is_scalar($value) || (is_float($value) && !is_finite($value))) {
            throw new \InvalidArgumentException('Graph values and XML attributes must be finite scalar values.');
        }
        if (is_float($value)) {
            // Keep ordinary short decimals, but never let PHP's precision or
            // numeric locale change the value supplied to the array API.
            $decimal = localeconv()['decimal_point'];
            $text = (string) $value;
            if ($decimal !== '' && $decimal !== '.') { $text = str_replace($decimal, '.', $text); }
            if ((float) $text === $value) { return $text; }
            $text = sprintf('%.17g', $value);
            return $decimal !== '' && $decimal !== '.' ? str_replace($decimal, '.', $text) : $text;
        }
        return (string) $value;
    }

    private static function attributes(\DOMElement $element, array $values): void
    {
        foreach ($values as $name => $value) {
            if (!is_string($name) || !preg_match('/^[A-Za-z_][A-Za-z0-9_.-]*$/D', $name)) {
                throw new \InvalidArgumentException('Invalid graph XML attribute name.');
            }
            $element->setAttribute($name, self::scalar($value));
        }
    }

    /** Arrays use the same settings, range, legend and row attributes as XML. */
    public static function xml(array $data): string
    {
        if (!class_exists('DOMDocument')) { throw new \RuntimeException('The PHP DOM/XML extension is required.'); }
        if (!isset($data['settings'], $data['rows']) || !is_array($data['settings']) || !is_array($data['rows'])
            || (isset($data['range']) && !is_array($data['range'])) || (isset($data['legend']) && !is_array($data['legend']))) {
            throw new \InvalidArgumentException('A graph data array needs settings and rows arrays; range and legend are optional arrays.');
        }
        if (count($data['rows']) > GraphData::MAX_ROWS || count($data['legend'] ?? array()) > GraphData::MAX_SERIES) {
            throw new \InvalidArgumentException('Graph data exceeds the row or legend limits.');
        }
        $document = new \DOMDocument('1.0', 'UTF-8');
        $root = $document->appendChild($document->createElement('graph'));
        $settings = $root->appendChild($document->createElement('settings'));
        self::attributes($settings, $data['settings']);
        foreach ($data['legend'] ?? array() as $entry) {
            if (!is_array($entry)) { throw new \InvalidArgumentException('Every legend entry must be an array.'); }
            $attributes = $entry['attributes'] ?? $entry;
            if (!is_array($attributes)) { throw new \InvalidArgumentException('Legend attributes must be an array.'); }
            unset($attributes['text'], $attributes['label']);
            $series = $settings->appendChild($document->createElement('series'));
            self::attributes($series, $attributes);
            $series->appendChild($document->createTextNode(self::scalar($entry['text'] ?? $entry['label'] ?? '')));
        }
        $values = $root->appendChild($document->createElement('data'));
        self::attributes($values, $data['range'] ?? array());
        $totalValues = 0;
        foreach ($data['rows'] as $entry) {
            if (!is_array($entry) || !isset($entry['values']) || !is_array($entry['values'])) {
                throw new \InvalidArgumentException('Every graph row needs a values array.');
            }
            $totalValues += count($entry['values']);
            if (count($entry['values']) > GraphData::MAX_SERIES || $totalValues > GraphData::MAX_VALUES) {
                throw new \InvalidArgumentException('Graph data exceeds the value limits.');
            }
            $attributes = $entry['attributes'] ?? $entry;
            if (!is_array($attributes)) { throw new \InvalidArgumentException('Row attributes must be an array.'); }
            unset($attributes['values']);
            $row = $values->appendChild($document->createElement('row'));
            self::attributes($row, $attributes);
            foreach ($entry['values'] as $value) {
                $cell = $row->appendChild($document->createElement('value'));
                $cell->appendChild($document->createTextNode(self::scalar($value)));
            }
        }
        $xml = $document->saveXML();
        if (strlen($xml) > GraphData::MAX_XML_BYTES) { throw new \InvalidArgumentException('Graph XML exceeds the 2 MiB limit.'); }
        // Use the same parser and semantic bounds for array and XML callers.
        GraphData::fromXml($xml);
        return $xml;
    }

    public static function readFile($path): string
    {
        if (!is_string($path) || $path === '' || strpos($path, "\0") !== false || strpos($path, '://') !== false
            || !is_file($path) || !is_readable($path)) {
            throw new \InvalidArgumentException('The graph XML file must be a readable local file.');
        }
        $handle = fopen($path, 'rb');
        if ($handle === false) { throw new \RuntimeException('The graph XML file could not be opened.'); }
        try { $xml = stream_get_contents($handle, GraphData::MAX_XML_BYTES + 1); }
        finally { fclose($handle); }
        if ($xml === false) { throw new \RuntimeException('The graph XML file could not be read.'); }
        if (strlen($xml) > GraphData::MAX_XML_BYTES) { throw new \InvalidArgumentException('Graph XML exceeds the 2 MiB limit.'); }
        return $xml;
    }

    private static function renderer(array $options): GraphRenderer
    {
        return new GraphRenderer($options['asset_directory'], $options['font_directory'], $options);
    }

    /** Namespace all IDs, references, styles and animation names per SVG. */
    private static function scopeSvg($svg, $id, $width, $height): string
    {
        $document = new \DOMDocument();
        $document->preserveWhiteSpace = true;
        if (!$document->loadXML($svg, LIBXML_NONET | LIBXML_COMPACT)) {
            throw new \RuntimeException('The generated SVG could not be parsed.');
        }
        $root = $document->documentElement;
        $svgId = $id . '-svg';
        $map = array();
        $classMap = array();
        $nodes = $document->getElementsByTagName('*');
        foreach ($nodes as $node) {
            if ($node->hasAttribute('id')) {
                $old = $node->getAttribute('id');
                if ($old === 'fg-add-menu') { $node->setAttribute('data-steam-graph-menu', ''); }
                $map[$old] = $id . '-' . $old;
                $node->setAttribute('id', $map[$old]);
            }
            if ($node->hasAttribute('class')) {
                $classes = preg_split('/\s+/', trim($node->getAttribute('class')));
                foreach ($classes as &$class) {
                    if (substr($class, 0, 4) === 'swf-') {
                        $classMap[$class] = $id . '-' . $class;
                        $class = $classMap[$class];
                    }
                }
                unset($class);
                $node->setAttribute('class', implode(' ', $classes));
            }
        }
        foreach ($nodes as $node) {
            foreach ($node->attributes as $attribute) {
                $name = $attribute->nodeName;
                $value = $attribute->nodeValue;
                if (($name === 'href' || $name === 'xlink:href') && isset($map[substr($value, 1)]) && substr($value, 0, 1) === '#') {
                    $attribute->nodeValue = '#' . $map[substr($value, 1)];
                } elseif ($name === 'aria-labelledby' || $name === 'aria-describedby') {
                    $attribute->nodeValue = implode(' ', array_map(function ($token) use ($map) { return $map[$token] ?? $token; }, preg_split('/\s+/', trim($value))));
                } elseif (in_array($name, array('style', 'fill', 'stroke', 'filter', 'clip-path', 'mask', 'marker-start', 'marker-mid', 'marker-end'), true)) {
                    $attribute->nodeValue = preg_replace_callback('/url\(#[A-Za-z_][A-Za-z0-9_.:-]*\)/', function ($match) use ($map) {
                        $key = substr($match[0], 5, -1);
                        return 'url(#' . ($map[$key] ?? $key) . ')';
                    }, $value);
                }
            }
            if ($node->localName === 'style') {
                $css = preg_replace_callback('/#([A-Za-z_][A-Za-z0-9_.:-]*)/', function ($match) use ($map) {
                    return '#' . ($map[$match[1]] ?? $match[1]);
                }, $node->textContent);
                $css = preg_replace_callback('/\.([A-Za-z_][A-Za-z0-9_-]*)/', function ($match) use ($classMap) {
                    return '.' . ($classMap[$match[1]] ?? $match[1]);
                }, $css);
                $css = preg_replace('/\bfg-loading-step-(\d+)\b/', $id . '-loading-step-$1', $css);
                // Renderer CSS uses flat rules and keyframes. Frame selectors
                // remain inside their uniquely named animations; all ordinary
                // selectors are rooted in this SVG, including artwork in defs.
                $css = preg_replace_callback('/([^{}]+)\{/', function ($match) use ($svgId, $id) {
                    $selector = trim($match[1]);
                    if ($selector === '' || $selector[0] === '@' || preg_match('/^(?:[0-9.]+%|from\b|to\b)/', $selector)) {
                        return $match[0];
                    }
                    $selectors = array_map(function ($part) use ($svgId, $id) {
                        $part = trim($part);
                        // Exported artwork is cloned into <use> shadow trees.
                        // Its uniquely renamed IDs/classes must match there
                        // without requiring an ancestor outside the shadow tree.
                        if (strpos($part, '#' . $id . '-') !== false || strpos($part, '.' . $id . '-swf-') !== false) {
                            return $part;
                        }
                        return $part === '.fg-stage' ? '#' . $svgId : '#' . $svgId . ' ' . $part;
                    }, explode(',', $selector));
                    return implode(',', $selectors) . '{';
                }, $css);
                $node->nodeValue = $css;
            }
        }
        $root->setAttribute('id', $svgId);
        $root->setAttribute('width', (string) $width);
        $root->setAttribute('height', (string) $height);
        $root->setAttribute('data-width', (string) $width);
        $root->setAttribute('data-height', (string) $height);
        return $document->saveXML($root);
    }

    public static function render($input, array $options = array()): string
    {
        $options = self::options($options);
        $data = self::data($input);
        $horizontal = $data->option('graphStyle') === 'horizontal-bars';
        $framed = $horizontal && $data->option('frame') === 'reference';
        list($width, $height) = self::dimensions($options, $horizontal, $framed);
        if ($options['format'] !== 'svg') {
            if (!$horizontal) { throw new \InvalidArgumentException('PNG and WebP export are available for horizontal-bars. Use SVG for the original Flash graph types.'); }
            $renderer = new HorizontalBarRenderer($options['asset_directory'], $options['font_directory'], $options);
            if ($options['format'] === 'webp') {
                if (!$framed) { throw new \InvalidArgumentException('WebP export requires the horizontal graph setting frame="reference".'); }
                return $renderer->renderFramedWebp($data, $width - 31, $height - 24);
            }
            return $framed ? HorizontalBarRenderer::pngFromRaster($renderer->framedRaster($data, $width - 31, $height - 24))
                : $renderer->renderPng($data, $width, $height);
        }
        $svg = self::renderer($options)->render($data, $width, $height, $options['background']);
        return self::scopeSvg($svg, self::identifier($options), $width, $height);
    }

    public static function html($input, array $options = array()): string
    {
        $options = self::options($options);
        if ($options['format'] !== 'svg') { throw new \InvalidArgumentException('HTML embedding uses SVG; omit format or set format="svg".'); }
        $data = self::data($input);
        $horizontal = $data->option('graphStyle') === 'horizontal-bars';
        list($width, $height) = self::dimensions($options, $horizontal, $horizontal && $data->option('frame') === 'reference');
        $options['id'] = self::identifier($options);
        $base = isset($options['base_url']) ? ' data-base-url="' . GraphRenderer::escape($options['base_url']) . '"' : '';
        return '<div class="steam-graph" data-steam-graph id="' . $options['id'] . '"' . $base
            . ' style="width:' . $width . 'px;height:' . $height . 'px">' . self::render($data, $options) . '</div>';
    }

    public static function assets(array $options = array()): string
    {
        $options = self::options($options);
        $prefix = rtrim((string) ($options['url_prefix'] ?? ''), '/');
        $css = $options['css_url'] ?? $prefix . '/includes/css/steam-graph.css';
        $js = $options['js_url'] ?? $prefix . '/includes/js/steam-graph.js';
        return '<link rel="stylesheet" href="' . GraphRenderer::escape($css) . '">' . "\n"
            . '<script src="' . GraphRenderer::escape($js) . '" defer></script>';
    }

    public static function loading(array $options = array()): string
    {
        $options = self::options($options);
        if ($options['format'] !== 'svg') { throw new \InvalidArgumentException('Loading/error artwork uses SVG.'); }
        list($width, $height) = self::dimensions($options);
        $svg = self::renderer($options)->loading($width, $height, $options['background'], !empty($options['failed']));
        return self::scopeSvg($svg, self::identifier($options), $width, $height);
    }
}

} // namespace FlashGraph

namespace {

/** Return SVG (default), or horizontal PNG/WebP bytes, from XML or a PHP data array. */
function steam_graph_render($input, array $options = array()): string
{
    return \FlashGraph\Standalone::render($input, $options);
}

/** Read a local XML file and return the requested graph output. */
function steam_graph_render_file($xmlFile, array $options = array()): string
{
    return steam_graph_render(\FlashGraph\Standalone::readFile($xmlFile), $options);
}

/** Return an inline SVG with its correctly sized, independent interaction wrapper. */
function steam_graph_html($input, array $options = array()): string
{
    return \FlashGraph\Standalone::html($input, $options);
}

/** Return the CSS/JS tags; include once in your existing page's head. */
function steam_graph_assets(array $options = array()): string
{
    return \FlashGraph\Standalone::assets($options);
}

/** Return original loading artwork, or error artwork with ['failed' => true]. */
function steam_graph_loading(array $options = array()): string
{
    return \FlashGraph\Standalone::loading($options);
}

/** Convert a PHP settings/range/legend/rows array to the original XML format. */
function steam_graph_xml(array $data): string
{
    return \FlashGraph\Standalone::xml($data);
}

/** 2010 hardware survey pie (PNG); see FlashGraph\SurveyRaster::pie(). */
function steam_graph_survey_pie(array $slices, array $options = array()): string
{
    return (new \FlashGraph\SurveyRaster($options['asset_directory'] ?? null))->pie($slices, $options);
}

/** 2010 hardware survey trend graph (PNG); see FlashGraph\SurveyRaster::trend(). */
function steam_graph_survey_trend(array $options): string
{
    return (new \FlashGraph\SurveyRaster($options['asset_directory'] ?? null))->trend($options);
}

/** 2012 hardware survey stacked area (PNG); see FlashGraph\SurveyRaster::area(). */
function steam_graph_survey_area(array $series, $width = 240, $height = 90): string
{
    return (new \FlashGraph\SurveyRaster())->area($series, $width, $height);
}

/** Set trusted application defaults; per-call options take precedence. */
function steam_graph_configure(array $options = array()): array
{
    return \FlashGraph\Standalone::configure($options);
}

} // namespace
