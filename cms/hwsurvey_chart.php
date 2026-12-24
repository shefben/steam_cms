<?php
/**
 * Steam Hardware Survey overview charts, drawn with GD as 323x209 PNGs in the
 * style of the archived images (archived_steampowered/2008/hwsurvey/index_files/
 * hws_graph_*.gif, status_pages/2009_survey_stats/...):
 *
 *   ?chart=videocard     pie: NVIDIA / ATI / Intel / Other
 *   ?chart=processormfg  pie: Intel / AMD
 *   ?chart=directx       stacked trend: DX10 on Vista ... DX8 and below
 *   ?chart=cpus          stacked trend: 1 / 2 / 4 CPUs
 *   &theme=<theme>       era of the data (defaults to the site theme)
 *
 *   ?design=v5&chart=...    graphs of the 2010+ pages (gpu, dx, cpu, cpus, mac,
 *                           macram): cms/hwsurvey_v5.php, cms/utilities/steam_graph.php
 *
 * Data: cms_hws_chart_data() (cms/hwsurvey.php). Images are cached in
 * cms/cache/hwsurvey/ by a hash of their data, so an admin edit or a server
 * regeneration draws a new one.
 */

require_once __DIR__ . '/hwsurvey.php';

$chart = preg_replace('/[^a-z]/', '', (string)($_GET['chart'] ?? ''));
if (!empty($_GET['theme']) && preg_match('/^[A-Za-z0-9_]+$/', (string)$_GET['theme'])) {
    $GLOBALS['cms_current_theme'] = $_GET['theme'];
}
if (($_GET['design'] ?? '') === 'v5') {
    require_once __DIR__ . '/hwsurvey_v5.php';
    $dir = __DIR__ . '/cache/hwsurvey';
    $graph = array_values(array_filter(cms_hws5_graphs(), static fn($g) => $g['key'] === $chart))[0] ?? null;
    if ($graph === null) {
        http_response_code(404);
        exit;
    }
    $file = $dir . '/v5_' . $chart . '_' . ($graph['area'] ? 'a' : 'p') . $graph['version'] . '.png';
    $png = is_file($file) ? file_get_contents($file) : null;
    if (!$png) {
        $png = cms_hws5_draw($chart);
        if (is_dir($dir) || @mkdir($dir, 0775, true)) {
            @file_put_contents($file, $png);
        }
    }
    header('Content-Type: image/png');
    header('Cache-Control: public, max-age=3600');
    echo $png;
    return;
}
$data = in_array($chart, ['videocard', 'processormfg', 'directx', 'cpus'], true) ? cms_hws_chart_data($chart) : null;

$cacheDir = __DIR__ . '/cache/hwsurvey';
$file = $cacheDir . '/' . $chart . '_' . md5('v2|' . json_encode($data)) . '.png';
if (!is_file($file)) {
    if (!is_dir($cacheDir)) {
        @mkdir($cacheDir, 0775, true);
    }
    $png = cms_hws_draw($data);
    @file_put_contents($file, $png);
} else {
    $png = file_get_contents($file);
}
header('Content-Type: image/png');
header('Cache-Control: public, max-age=3600');
echo $png;

/** Font file for GD text (Verdana-like DejaVu Sans, bundled in includes/font). */
function cms_hws_font(bool $bold = false): string
{
    $dir = dirname(__DIR__) . '/includes/font/';
    return $dir . ($bold ? 'DejaVuSans-Bold.ttf' : 'dejavusans.ttf');
}

function cms_hws_rgb($img, array $c)
{
    return imagecolorallocate($img, $c[0], $c[1], $c[2]);
}

function cms_hws_text($img, float $size, int $x, int $y, array $color, string $text, bool $bold = false): int
{
    $box = imagettftext($img, $size, 0, $x, $y, cms_hws_rgb($img, $color), cms_hws_font($bold), $text);
    return $box[2];      // right edge
}

function cms_hws_text_width(float $size, string $text, bool $bold = false): int
{
    $b = imagettfbbox($size, 0, cms_hws_font($bold), $text);
    return $b[2] - $b[0];
}

/** Archive colour of a chart label. */
function cms_hws_color(string $label, int $i): array
{
    static $named = [
        'nvidia' => [13, 168, 106], 'ati' => [211, 23, 72], 'intel' => [16, 98, 176], 'other' => [88, 108, 70],
        'amd' => [31, 170, 110],
        'dx10 gpu on vista' => [160, 180, 214], 'dx10 gpu on xp' => [62, 84, 140], 'dx9 sm 2b &3.0' => [92, 190, 138],
        'dx9 sm 2 gpu' => [200, 240, 218], 'dx8 gpu and below' => [152, 152, 152],
        '1 cpu' => [108, 110, 172], '2 cpus' => [204, 94, 96], '4 cpus' => [204, 204, 90],
    ];
    static $palette = [[16, 98, 176], [13, 168, 106], [211, 23, 72], [230, 150, 30], [120, 80, 170], [88, 108, 70]];
    return $named[strtolower($label)] ?? $palette[$i % count($palette)];
}

function cms_hws_draw(?array $data): string
{
    $w = 323;
    $h = 209;
    $img = imagecreatetruecolor($w, $h);
    imagefill($img, 0, 0, cms_hws_rgb($img, [255, 255, 255]));
    if ($data === null) {
        cms_hws_text($img, 9, 12, 105, [136, 136, 136], 'No survey data yet');
    } elseif ($data['type'] === 'pie') {
        cms_hws_draw_pie($img, $data['slices']);
    } else {
        cms_hws_draw_trend($img, $data);
    }
    ob_start();
    imagepng($img);
    imagedestroy($img);
    return (string)ob_get_clean();
}

/** Pie with the two largest shares as the title and leader-line labels on the right. */
function cms_hws_draw_pie($img, array $slices): void
{
    $dark = [51, 51, 51];
    $grey = [136, 136, 136];
    $sorted = $slices;
    usort($sorted, static fn($a, $b) => $b['value'] <=> $a['value']);
    $x = 6;
    foreach (array_slice($sorted, 0, 2) as $s) {
        $right = cms_hws_text($img, 10, $x, 22, $dark, $s['label'] . ': ' . number_format($s['value'], 2) . ' %');
        $x = max($right + 22, 160);
    }

    // Supersampled pie (GD arcs are not antialiased).
    $ss = 4;
    $cx = 96;
    $cy = 128;
    $r = 61;
    $big = imagecreatetruecolor(2 * $r * $ss + 8, 2 * $r * $ss + 8);
    $white = cms_hws_rgb($big, [255, 255, 255]);
    imagefill($big, 0, 0, $white);
    $total = array_sum(array_column($slices, 'value')) ?: 1;
    $bc = $r * $ss + 4;
    // Counter-clockwise from just under three o'clock, smallest share first,
    // as the archived charts were laid out.
    $angle = 340.0;
    $mids = [];
    foreach (array_reverse($slices, true) as $i => $s) {
        $sweep = 360 * $s['value'] / $total;
        $start = $angle - $sweep;
        if ($sweep > 0.05) {
            imagefilledarc($big, $bc, $bc, 2 * $r * $ss, 2 * $r * $ss, (int)round($start), (int)round($angle),
                cms_hws_rgb($big, cms_hws_color($s['label'], $i)), IMG_ARC_PIE);
        }
        $mids[$i] = deg2rad($start + $sweep / 2);
        $angle = $start;
    }
    // White separators between slices.
    imagesetthickness($big, $ss);
    $angle = 340.0;
    foreach (array_reverse($slices, true) as $s) {
        $a = deg2rad($angle);
        imageline($big, $bc, $bc, (int)($bc + cos($a) * $r * $ss), (int)($bc + sin($a) * $r * $ss), $white);
        $angle -= 360 * $s['value'] / $total;
    }
    imagecopyresampled($img, $big, $cx - $r - 1, $cy - $r - 1, 0, 0, 2 * $r + 2, 2 * $r + 2, imagesx($big), imagesy($big));
    imagedestroy($big);

    // Labels: right of the pie, at their slice's height, kept 13px apart.
    $labels = [];
    foreach ($slices as $i => $s) {
        $a = $mids[$i];
        $labels[] = ['i' => $i, 'ex' => $cx + cos($a) * ($r - 2), 'ey' => $cy + sin($a) * ($r - 2), 'y' => $cy + sin($a) * $r];
    }
    usort($labels, static fn($a, $b) => $a['y'] <=> $b['y']);
    $prev = 40;
    foreach ($labels as &$l) {
        $l['y'] = max($l['y'], $prev + 13);
        $prev = $l['y'];
    }
    unset($l);
    $line = cms_hws_rgb($img, [170, 170, 170]);
    foreach ($labels as $l) {
        $s = $slices[$l['i']];
        $y = (int)round($l['y']);
        imageline($img, (int)$l['ex'], (int)$l['ey'], 180, $y, $line);
        imageline($img, 180, $y, 198, $y, $line);
        $right = cms_hws_text($img, 7, 202, $y + 3, [68, 68, 68], strtoupper($s['label']));
        cms_hws_text($img, 7, $right + 4, $y + 3, $grey, number_format($s['value'], 2) . ' %');
    }
}

/** Stacked area trend with value labels at the right edge and a legend below. */
function cms_hws_draw_trend($img, array $data): void
{
    $dark = [51, 51, 51];
    $grey = [120, 120, 120];
    $points = $data['points'];
    $series = $data['series'];
    $first = reset($points);
    $last = end($points);
    $n = count($series);
    if ($data['chart'] === 'directx') {
        $title = number_format($last['values'][0], 2) . ' % are DirectX10 systems';
        $stackTopFirst = true;            // first series is the top band
    } else {
        $span = (int)round((strtotime($last['month']) - strtotime($first['month'])) / (30.44 * 86400));
        $d = $last['values'][2] - $first['values'][2];
        $title = '4 CPU adoption trend:   ' . ($d >= 0 ? '+' : '') . number_format($d, 2) . ' % (' . $span . ' mos)';
        $stackTopFirst = false;           // first series is the bottom band
    }
    cms_hws_text($img, 10, 6, 22, $dark, $title);
    cms_hws_text($img, 7, 6, 38, $dark, strtoupper(date('F Y', strtotime($first['month'])) . ' - ' . date('F Y', strtotime($last['month']))), true);

    $x0 = 8;
    $x1 = 232;
    $y0 = 50;
    $y1 = 142;
    $order = $stackTopFirst ? array_reverse(array_keys($series)) : array_keys($series);   // bottom band first
    // One month of data is drawn as flat bands across the plot.
    $cols = count($points) > 1 ? $points : [$first, $first];
    $count = count($cols);
    $xs = array_map(static fn($i) => $x0 + ($x1 - $x0) * $i / ($count - 1), array_keys($cols));
    $totals = array_map(static fn($p) => max(1.0, array_sum($p['values'])), $cols);
    $base = array_fill(0, $count, 0.0);
    $mid = [];
    foreach ($order as $k) {
        $top = [];
        foreach ($cols as $i => $p) {
            $top[$i] = $base[$i] + $p['values'][$k] / $totals[$i];
        }
        $poly = [];
        foreach ($cols as $i => $p) {
            array_push($poly, (int)$xs[$i], (int)round($y1 - ($y1 - $y0) * $top[$i]));
        }
        foreach (array_reverse(array_keys($cols)) as $i) {
            array_push($poly, (int)$xs[$i], (int)round($y1 - ($y1 - $y0) * $base[$i]));
        }
        imagefilledpolygon($img, $poly, cms_hws_rgb($img, cms_hws_color($series[$k], $k)));
        $mid[$k] = $y1 - ($y1 - $y0) * ($base[$count - 1] + $top[$count - 1]) / 2;
        $base = $top;
    }
    // Value of each band in the latest month, at the band's height.
    asort($mid);
    $prev = $y0 - 12;
    foreach ($mid as $k => $y) {
        $y = max($y, $prev + 11);
        $prev = $y;
        cms_hws_text($img, 7, 248, (int)$y + 3, $grey, number_format($last['values'][$k], 2) . ' %');
    }
    // Month initials.
    $px = static fn($i) => count($points) > 1 ? $x0 + ($x1 - $x0) * $i / (count($points) - 1) : $x0;
    foreach ($points as $i => $p) {
        cms_hws_text($img, 7, (int)$px($i) - 3, 156, $grey, substr(date('M', strtotime($p['month'])), 0, 1));
    }
    // Legend: two columns (directx) or one row (cpus).
    foreach ($series as $k => $label) {
        if ($n > 3) {
            $lx = $k % 2 === 0 ? 6 : 162;
            $ly = 172 + intdiv($k, 2) * 14;
            $ly = $k === 4 ? 200 : $ly;
            $lx = $k === 4 ? 162 : $lx;
        } else {
            $lx = 6 + $k * 100;
            $ly = 188;
        }
        imagefilledrectangle($img, $lx, $ly - 8, $lx + 8, $ly, cms_hws_rgb($img, cms_hws_color($label, $k)));
        cms_hws_text($img, 7.5, $lx + 13, $ly, $dark, $label);
    }
}
