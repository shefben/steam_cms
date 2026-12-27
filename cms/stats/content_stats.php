<?php
/**
 * Data handler for the Content Server Statistics page (?area=content_stats;
 * index.php?area=content_stats in 2006_v1 - 2007_v2, stats/content/ from 2008).
 * Required by stats_pages.php; returns the Twig variables for
 * themes/<theme>/layouts/stats/content_stats.twig.
 *
 * Data: steamcms.content_servers + server_stats through get_servers() /
 * get_total_capacity() / get_last_update() in cms/utilities/functions.php.
 * server_stats keeps one row per server (the latest probe), so there is no
 * history to take a peak from: the "peak" columns repeat the current values.
 */
require_once dirname(__DIR__) . '/utilities/functions.php';
require_once dirname(__DIR__) . '/db.php';
require_once __DIR__ . '/graph_lib.php';

$db = db_connect();

$servers = cms_server_loads(get_servers($db));
$regions = [];
$total_capacity = get_total_capacity($servers);
$total_available = 0;

foreach ($servers as $srv) {
    $capacity  = max(0, (int)($srv['total_capacity'] ?? 0));
    // No probe yet: treat the whole capacity as available (zero load).
    $available = $srv['available_bandwidth'] === null ? $capacity : (int)$srv['available_bandwidth'];
    $available = max(0, min($capacity, $available));
    $total_available += $available;

    $load = $capacity > 0 ? (int)floor((($capacity - $available) / $capacity) * 100) : 0;
    $load = max(0, min(100, $load));

    $region = trim((string)($srv['region'] ?? '')) !== '' ? (string)$srv['region'] : 'Unknown';
    $regions[$region][] = [
        'name'          => (string)$srv['name'],
        'website'       => (string)($srv['website'] ?? ''),
        'filtered'      => !empty($srv['filtered']),
        'load_percent'  => $load,
        'avail_percent' => 100 - $load,
        // The archived page draws an idle/down server as two grey cells.
        'idle'          => $load === 0 || strtoupper((string)($srv['status'] ?? '')) === 'DOWN',
    ];
}
ksort($regions, SORT_NATURAL | SORT_FLAG_CASE);
foreach ($regions as &$list) {
    usort($list, fn($a, $b) => strnatcasecmp($a['name'], $b['name']));
}
unset($list);

$used_bandwidth = max(0, $total_capacity - $total_available);

// "Updated:" = time of the latest server_stats probe.
$rank = cms_theme_era_rank(cms_get_current_theme()) ?? 20080;
$updated = '';
$last = get_last_update($db);
if ($last) {
    try {
        $dt = new DateTimeImmutable((string)$last, new DateTimeZone(date_default_timezone_get()));
        // Nov 2006: "Nov 12, 2006 - 07:31am"; 2009/2010: "Jul 03, 2009 - 01:19 AM".
        $updated = $rank < 20080 ? $dt->format('M j, Y - h:ia') : $dt->format('M d, Y - h:i A');
    } catch (Exception $e) {
        $updated = '';
    }
}

$bandwidth = $rank >= 20062 ? cms_stats_graph_bandwidth() : null;    // 48 hours, from bw_history

// The 2006 and 2007 themes draw the page with their own contentserver_block.php.
$server_block = null;
$theme = cms_get_current_theme();
$block = dirname(__DIR__, 2) . "/themes/$theme/contentserver_block.php";
if ($rank >= 20061 && $rank < 20080 && is_file($block)) {
    $stats_images = cms_root_path() . '/images/stats';
    ob_start();
    (static function (string $block, array $vars): void {
        extract($vars);
        include $block;
    })($block, compact('servers', 'theme', 'total_capacity', 'total_available', 'updated', 'bandwidth', 'stats_images'));
    $server_block = ob_get_clean();
}

return [
    'regions'             => $regions,
    'updated'             => $updated,
    'used_current'        => $used_bandwidth,
    'used_peak'           => $used_bandwidth,       // no history table: peak = current
    // "Available Bandwidth" on the archived page is the capacity on offer
    // (used 7,762 of 28,505 Mbit), not the unused remainder.
    'available_current'   => $total_capacity,
    'available_peak'      => $total_capacity,       // no history table: peak = current
    'free_bandwidth'      => $total_available,
    'filtered_url'        => cms_root_path() . '/filtered_servers.php',
    'graphs'              => ['bandwidth' => $bandwidth],
    'server_block'        => $server_block,
];
