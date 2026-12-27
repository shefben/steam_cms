<?php
/**
 * Graphs for the 2006_v2+ stats pages, drawn by cms/utilities/steam_graph.php
 * (the PHP port of Valve's graph.swf: same XML format, same output).
 *
 * Each stats data handler builds a graph as a steam_graph data array
 * (settings / range / legend / rows - the graph.swf XML structure) from the
 * database and hands it to the template; the template draws it with the
 * Twig function stats_graph(data, id, width, height[, background]), which
 * calls cms_stats_graph() below.
 *
 * Rendered SVG is cached in cms/cache/stats_graphs/ by content hash, so a
 * graph is only drawn again when its data, size or the renderer changes.
 *
 * When the renderer cannot run (its artwork/fonts are not installed, or PHP
 * lacks FFI/FreeType) the empty, correctly sized placeholder <div> is
 * returned instead and the reason is written to the PHP error log.
 *
 * Runtime pieces steam_graph.php needs (paths from the CMS root; nothing
 * outside the CMS folder is referenced, so the CMS can be packaged as is):
 *   images/graph_assets/        manifest.json, layout.json, symbols.svg,
 *                               native-raster/{metadata.json, *.zlib, loading-vector.json}
 *   includes/font/graph/        glyphs.json, LiberationSans-Bold.ttf (axis text),
 *                               horizontal-bitmap-fonts.json + Arial.TTF (horizontal bars),
 *                               [lib]freetype.<ext> and [lib]freetype-horizontal.<ext>
 *                               (<ext> = PHP_SHLIB_SUFFIX: dll on Windows, so on Linux)
 *   includes/css/steam-graph.css, includes/js/steam-graph.js  (hover/tooltips)
 *   PHP FFI: extension=ffi and ffi.enable=true (preload only works from the CLI).
 * Without a bundled libfreetype.<ext>, steam_graph.php falls back to the
 * system library (libfreetype.so.6); the FLASH_GRAPH_* environment variables
 * still override everything.
 */
require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/../utilities/steam_graph.php';

/** Runtime pieces of steam_graph.php that are missing, [] when it can run. */
function cms_stats_graph_missing(): array
{
    static $missing = null;
    if ($missing !== null) {
        return $missing;
    }
    $missing = [];
    foreach (['images/graph_assets/manifest.json', 'images/graph_assets/layout.json',
              'images/graph_assets/symbols.svg', 'images/graph_assets/native-raster/metadata.json',
              'includes/font/graph/glyphs.json'] as $rel) {
        if (!is_file(CMS_ROOT . '/' . $rel)) {
            $missing[] = $rel;
        }
    }
    $ffi = strtolower((string)ini_get('ffi.enable'));
    if (!class_exists('FFI') || !(in_array($ffi, ['1', 'true', 'on'], true) || ($ffi === 'preload' && PHP_SAPI === 'cli'))) {
        $missing[] = 'PHP FFI (extension=ffi, ffi.enable=true)';
    }
    return $missing;
}

/** steam_graph.php options: the FreeType builds bundled in includes/font/graph, if any. */
function cms_stats_graph_options(): array
{
    $opts = ['root_directory' => CMS_ROOT];
    $fontDir = CMS_ROOT . '/includes/font/graph';
    $ext = PHP_SHLIB_SUFFIX;
    $pick = static function (array $names) use ($fontDir): ?string {
        foreach ($names as $name) {
            if (is_file("$fontDir/$name")) {
                return "$fontDir/$name";
            }
        }
        return null;
    };
    if (getenv('FLASH_GRAPH_FREETYPE_LIBRARY') === false
        && ($lib = $pick(["libfreetype.$ext", "freetype.$ext"]))) {
        $opts['device_freetype_library'] = $lib;
    }
    // On Linux steam_graph.php already finds libfreetype-horizontal.so itself.
    if (getenv('FLASH_GRAPH_HORIZONTAL_FREETYPE_LIBRARY') === false && $ext !== 'so'
        && ($lib = $pick(["libfreetype-horizontal.$ext", "freetype-horizontal.$ext"]))) {
        $opts['horizontal_freetype_library'] = $lib;
    }
    // steam_graph.php looks for Arial.TTF; accept any case so the font also
    // resolves on case-sensitive filesystems.
    if (getenv('FLASH_GRAPH_HORIZONTAL_FONT_PATH') === false
        && ($font = $pick(['Arial.TTF', 'Arial.ttf', 'arial.ttf', 'ARIAL.TTF']))) {
        $opts['horizontal_font_path'] = $font;
    }
    return $opts;
}

/** The hover/tooltip CSS + JS tags, once per page; '' when not installed. */
function cms_stats_graph_assets(): string
{
    static $done = false;
    if ($done || !is_file(CMS_ROOT . '/includes/css/steam-graph.css') || !is_file(CMS_ROOT . '/includes/js/steam-graph.js')) {
        return '';
    }
    $done = true;
    return steam_graph_assets(['url_prefix' => cms_root_path()]);
}

/**
 * HTML for one graph: the inline SVG in its sized wrapper, or the empty
 * placeholder <div id="$id"> when there is no data or no renderer.
 */
function cms_stats_graph(?array $data, string $id, int $width, int $height, string $background = '#424242'): string
{
    $placeholder = sprintf('<div id="%s" style="width:%dpx;height:%dpx;"></div>',
        htmlspecialchars($id, ENT_QUOTES), $width, $height);
    if (!$data) {
        return $placeholder;
    }
    $missing = cms_stats_graph_missing();
    if ($missing) {
        static $logged = false;
        if (!$logged) {
            $logged = true;
            error_log('stats graphs: renderer not installed, missing ' . implode(', ', $missing));
        }
        return $placeholder;
    }
    try {
        $xml  = steam_graph_xml($data);
        $opts = cms_stats_graph_options() + ['id' => $id, 'width' => $width, 'height' => $height, 'background' => $background];

        $key = sha1($xml . '|' . json_encode([$id, $width, $height, $background])
            . '|' . filemtime(CMS_ROOT . '/cms/utilities/steam_graph.php'));
        $dir = CMS_ROOT . '/cms/cache/stats_graphs';
        $file = "$dir/$key.html";
        if (is_file($file)) {
            $html = file_get_contents($file);
            if ($html !== false && $html !== '') {
                return cms_stats_graph_assets() . $html;
            }
        }
        $html = steam_graph_html($xml, $opts);
        if (!is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }
        @file_put_contents($file, $html, LOCK_EX);
        return cms_stats_graph_assets() . $html;
    } catch (Throwable $e) {
        error_log("stats graph $id: " . $e->getMessage());
        return $placeholder;
    }
}

// ------------------------------------------------------------ data builders

/** A tidy axis top: 1, 1.5, 2, 2.5, 3, 4, 5, 6, 8 x 10^n at or above $max (never 0). */
function cms_stats_graph_ceiling(float $max): float
{
    if ($max <= 0) {
        return 1;
    }
    $mag = 10 ** floor(log10($max));
    foreach ([1, 1.5, 2, 2.5, 3, 4, 5, 6, 8, 10] as $m) {
        if ($m * $mag >= $max) {
            return $m * $mag;
        }
    }
    return 10 * $mag;
}

/**
 * Vertical bars graph (graph.swf graphStyle="bars"): one value per row,
 * labelled with the row's dataInterval.
 *
 * @param array<string,float> $values label => value
 */
function cms_stats_graph_bars(array $values, int $plotWidth, int $plotHeight, string $suffix = '', ?float $max = null): array
{
    $n = max(1, count($values));
    // Same proportions as the archived graphs: bars a little under half the pitch.
    $pitch = ($plotWidth - 15) / $n;
    $barWidth = max(4, (int)floor($pitch * 0.55));
    $rows = [];
    foreach ($values as $label => $v) {
        $rows[] = ['dataInterval' => (string)$label, 'values' => [round((float)$v, 2)]];
    }
    $top = $max ?? cms_stats_graph_ceiling($values ? max(array_map('floatval', $values)) : 0);
    return [
        'settings' => [
            'graphStyle' => 'bars', 'graphWidth' => $plotWidth, 'graphHeight' => $plotHeight,
            'barWidth' => $barWidth, 'spacing' => 0, 'labFreq' => 1, 'YlabCount' => 4,
            'barColor' => 'orange',
        ] + ($suffix !== '' ? ['Ylab' => $suffix] : []),
        'range'  => ['minYrange' => 0, 'maxYrange' => $top],
        'legend' => [],
        'rows'   => $rows,
    ];
}

/**
 * Line graph (graphStyle="lines"), one series.
 *
 * @param array<int,array{0:string,1:float}> $points [label, value]
 * @param array $series legend attributes (clr, ttPre, ttSuf, showProjection, ...)
 */
function cms_stats_graph_lines(array $points, int $plotWidth, int $plotHeight, string $seriesName,
                               array $series = [], int $labFreq = 1, ?float $max = null, string $ylab = ''): array
{
    $rows = [];
    $peak = 0.0;
    foreach ($points as [$label, $v]) {
        $rows[] = ['dataInterval' => (string)$label, 'values' => [round((float)$v, 2)]];
        $peak = max($peak, (float)$v);
    }
    return [
        'settings' => [
            'graphStyle' => 'lines', 'graphWidth' => $plotWidth, 'graphHeight' => $plotHeight,
            'spacing' => 0, 'labFreq' => max(1, $labFreq), 'YlabCount' => 4,
            'showVertLine' => 'true', 'hitSpaceFull' => 'true',
        ] + ($ylab !== '' ? ['Ylab' => $ylab] : []),
        'range'  => ['minYrange' => 0, 'maxYrange' => $max ?? cms_stats_graph_ceiling($peak)],
        'legend' => [['text' => $seriesName] + $series + ['clr' => '#dd8e25']],
        'rows'   => $rows,
    ];
}

/**
 * Horizontal bars (graphStyle="horizontal-bars"): the 2008 TF2 PNG charts.
 *
 * @param array<string,float> $values label => value
 */
function cms_stats_graph_hbars(array $values, string $title, ?float $max = null): array
{
    $rows = [];
    foreach ($values as $label => $v) {
        $rows[] = ['dataLabel' => (string)$label, 'values' => [round((float)$v, 2)]];
    }
    return [
        'settings' => ['graphStyle' => 'horizontal-bars', 'graphTitle' => $title],
        'range'    => ['minXrange' => 0, 'maxXrange' => $max ?? cms_stats_graph_ceiling($values ? max(array_map('floatval', $values)) : 0)],
        'legend'   => [],
        'rows'     => $rows,
    ];
}

/** steamcms.bw_history over the most recent 48 hours, one point per 20 minutes. */
function cms_stats_graph_bandwidth(int $plotWidth = 600, int $plotHeight = 240): array
{
    $tz = new DateTimeZone(date_default_timezone_get());
    $end = (new DateTimeImmutable('now', $tz));
    $end = $end->setTime((int)$end->format('H'), intdiv((int)$end->format('i'), 20) * 20);
    $start = $end->modify('-48 hours');

    $buckets = [];
    try {
        $st = cms_get_db()->prepare('SELECT ts, mbps FROM bw_history WHERE ts > ? ORDER BY ts');
        $st->execute([$start->format('Y-m-d H:i:s')]);
        foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $r) {
            $t = (new DateTimeImmutable((string)$r['ts'], $tz))->getTimestamp();
            $slot = intdiv($t - $start->getTimestamp(), 1200);
            $buckets[$slot] = max($buckets[$slot] ?? 0, (int)$r['mbps']);
        }
    } catch (Throwable $e) {
        error_log('stats graph bandwidth: ' . $e->getMessage());
    }

    $points = [];
    // Point i is the busiest sample in the 20 minutes ending at its label time.
    for ($i = 0, $t = $start->modify('+20 minutes'); $i < 144; $i++, $t = $t->modify('+20 minutes')) {
        // Gbps, like the archived graph's axis.
        $points[] = [$t->format('D H:i'), ($buckets[$i] ?? 0) / 1000];
    }
    return cms_stats_graph_lines($points, $plotWidth, $plotHeight, 'Bandwidth',
        ['ttSuf' => 'Gbps', 'dataPoints' => 'false'], 9);
}

/**
 * "Steam Players and Game Servers", the most recent 48 hours in points of 20 minutes.
 * There is no history of either number, so the curves are made up: a day's rhythm that
 * reaches the given peak and ends at the given current number. Seeded by the current
 * 20 minutes, so that everybody sees the same graph until the next point.
 */
function cms_stats_graph_players(int $players, int $playersPeak, int $servers, int $serversPeak, int $plotWidth = 600, int $plotHeight = 240): array
{
    $end = intdiv(time(), 1200) * 1200;
    $count = 144;
    mt_srand(intdiv($end, 1200));
    $curve = static function (int $now, int $peak, float $low, float $noise) use ($end, $count): array {
        $peak = max($now, $peak, 1);
        $walk = 0.0;
        $raw = [];
        for ($i = 0; $i < $count; $i++) {
            $hour = fmod(($end - ($count - 1 - $i) * 1200) / 3600 - 8, 24);    // Pacific time, busiest at noon
            $walk = $walk * 0.85 + mt_rand(-1000, 1000) / 1000 * $noise;
            $raw[] = $low + (1 - $low) * (0.5 + 0.5 * cos(($hour - 12) / 24 * 2 * M_PI)) + $walk;
        }
        $top = max($raw);
        foreach ($raw as $i => $v) {
            $v = max(0, $v / $top * $peak);
            $near = max(0, $i - ($count - 13)) / 12;                             // the last four hours lead to $now
            $raw[$i] = (int)round($v + ($now - $v) * $near);
        }
        return $raw;
    };
    $a = $curve($players, $playersPeak, 0.55, 0.015);
    $b = $curve($servers, $serversPeak, 0.90, 0.004);
    mt_srand();

    $graph = cms_stats_graph_lines([], $plotWidth, $plotHeight, 'Players', ['dataPoints' => 'false'], 9);
    $graph['legend'][] = ['text' => 'Servers', 'dataPoints' => 'false', 'clr' => '#9c9c9c'];
    $graph['range']['maxYrange'] = cms_stats_graph_ceiling((float)max(max($a), max($b)));
    foreach ($a as $i => $v) {
        $graph['rows'][] = ['dataInterval' => date('D H:i', $end - ($count - 1 - $i) * 1200), 'values' => [$v, $b[$i]]];
    }
    return $graph;
}
