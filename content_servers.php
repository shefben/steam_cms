<?php
// PERFORMANCE: serve anonymous visitors from the full-page cache instead of
// re-rendering this page on every request (require_once, so entry points that
// include this file after index.php already started the cache are unaffected).
require_once __DIR__ . '/public_cache_bootstrap.php';
require_once __DIR__.'/cms/utilities/functions.php';
require_once __DIR__.'/cms/template_engine.php';
require_once __DIR__.'/cms/db.php';
$page_title = 'Steam Network Status';
$theme = cms_get_setting('theme', '2004');
$rank  = cms_theme_era_rank($theme);

// From 2006 on this is the content server page of the stats section.
if ($rank !== null && $rank >= 20061) {
    $stats_page = 'content_stats';
    require __DIR__ . '/stats_pages.php';
    return;
}
// Themes without a block of their own: the sites before 2003_v2 had no such page,
// so they get the oldest one there was, in its own look.
if (!is_file(__DIR__ . "/themes/$theme/contentserver_block.php")) {
    $theme = $rank !== null && $rank < 20040 ? '2003_v2' : '2004';
}

$db = db_connect();
$main_ip = (string)get_setting($db,'main_network_ip');
$main_port = (int)get_setting($db,'main_network_port');
// Without an address there is nothing to ask, so nothing says it is offline.
$steam_online = $main_ip === '' || !$main_port || check_online($main_ip, $main_port);
$servers = cms_server_loads(get_servers($db));
$last_update     = date('Y-m-d H:i:s');
$total_capacity  = get_total_capacity($servers);
$total_available = get_total_available($servers);
$fastest         = $servers ? max(array_column($servers, 'total_capacity')) : 0;

ob_start();
include __DIR__ . "/themes/$theme/contentserver_block.php";
$content = ob_get_clean();

cms_render_template_theme(cms_theme_layout('default.twig', $theme), $theme, [
    'page_title' => $page_title,
    'content'    => $content,
]);
