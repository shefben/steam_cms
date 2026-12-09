<?php
/**
 * App / DLC / demo / mod / video page (index.php?area=game&AppId=N).
 *
 * Product data comes from the archived-store tables through cms_store_app()
 * (cms/store_archive.php); apps created by hand in the admin fall back to
 * their store_apps row inside that loader. Every era template receives the
 * same `game` array and shows only what its era's page showed.
 */
require_once __DIR__.'/../cms/template_engine.php';
require_once __DIR__.'/../cms/db.php';
require_once __DIR__.'/../cms/store_archive.php';

$db = cms_get_db();
$appid = (int)($_GET['AppId'] ?? $_GET['appid'] ?? $_GET['id'] ?? 0);
$product = cms_store_app($appid);
if (!$product) {
    http_response_code(404);
    echo '<p>App not found. AppId: ' . $appid . '</p>';
    exit;
}
$cms_row = cms_sa_row('SELECT * FROM store_apps WHERE appid=?', [$appid]) ?? [];

$now = date('Y-m-d');
$active = ' AND active = 1 AND (start_date IS NULL OR start_date <= NOW()) AND (end_date IS NULL OR end_date >= NOW()) LIMIT 1';
$content_overlay = cms_sa_row('SELECT title, content, active FROM product_content_overlays WHERE appid = ?' . $active, [$appid]) ?: false;
$discount = cms_sa_row('SELECT discount_type, discount_value, discount_label, active FROM product_discounts WHERE appid = ?' . $active, [$appid]) ?: false;

$screenshots = $product['screenshots'];
// Legacy variable kept for templates that still build their own thumbnail URLs.
$images = array_column(array_slice($screenshots, 0, 5), 'id');

$kind = $product['kind'];
$is_demo = $kind === 'demo';
$parent_game = null;
if ($product['parent']) {
    $p = cms_store_app((int)$product['parent']['appid']);
    $parent_game = [
        'appid' => (int)$product['parent']['appid'],
        'name'  => $p['title'] ?? $product['parent']['title'],
        'title' => $p['title'] ?? $product['parent']['title'],
        'price' => $p['price'] ?? '',
        'price_display' => $p['price_display'] ?? '',
        'header_url' => $p['header_url'] ?? null,
        'capsule_url' => cms_app_capsule_url((int)$product['parent']['appid']),
    ];
}

$theme = cms_get_current_theme();
$links = cms_store_sidebar_links();

// Template per product kind. The 2008/2009 storefronts render a different column
// layout per kind (video, demo, mod, game); earlier themes only have the game
// variants, so each candidate is probed and the first one the theme ships wins.
$is_preload_window = !empty($cms_row['is_preload'])
    && $now >= ($cms_row['preload_start'] ?: $now) && $now <= ($cms_row['preload_end'] ?: $now);
$candidates = [];
if ($kind === 'video') {
    $candidates[] = 'gamepage_video.twig';
} elseif ($kind === 'mod') {
    $candidates[] = 'gamepage_mod.twig';
} elseif ($kind === 'dlc') {
    $candidates[] = 'gamepage_dlc.twig';
}
if ($is_demo) {
    $candidates[] = 'gamepage_demo.twig';
}
if ($is_preload_window) {
    $candidates[] = 'gamepage_preload.twig';
}
if ($product['metascore'] || !empty($cms_row['show_metascore'])) {
    $candidates[] = 'gamepage_with_metascore.twig';
}
$candidates[] = 'gamepage.twig';

$tpl_name = 'gamepage.twig';
foreach ($candidates as $candidate) {
    foreach (['layout', 'layouts'] as $dir) {
        if (is_file(CMS_ROOT . "/themes/$theme/storefront/$dir/$candidate")) {
            $tpl_name = $candidate;
            break 2;
        }
    }
}
$tpl = cms_theme_layout($tpl_name, $theme, 'storefront');

$game = $product + [
    // names the pre-archive templates were written against
    'description'      => $product['description'],
    'minimumreqs'      => $product['sysreq']['minimum']['html'] ?? '',
    'recommendedreqs'  => $product['sysreq']['recommended']['html'] ?? '',
    'metascore_score'  => $product['metascore'],
    'metacritic'       => $product['metascore'],
    'productheader_path' => $cms_row['main_image'] ?? null,
    'trailer_url'      => $cms_row['trailer_url'] ?? ($product['movies'][0]['url'] ?? null),
    'show_trailer'     => empty($cms_row['hide_trailer']),
    'show_preload'     => $is_preload_window,
    'release_state'    => $cms_row['release_state'] ?? 'released',
    'preorder_available' => $cms_row['preorder_available'] ?? 0,
    'preload_available'  => $cms_row['preload_available'] ?? 0,
    'preorder_bonus_text'=> $cms_row['preorder_bonus_text'] ?? null,
    'content_overlay'  => $content_overlay,
    'discount'         => $discount,
    'primary_subid'    => $product['own_package']['subid'] ?? null,
    'mod_engine'       => $kind === 'mod' && ($product['parent']['appid'] ?? 0) === 220 ? 'hl2' : ($kind === 'mod' ? 'hl1' : null),
];
// The "Purchase as part of:" rows: every package except the app's own one.
$game['package'] = array_map(static fn($p) => $p + ['title' => $p['title']], $product['other_packages']);

cms_render_template($tpl, [
    'game'        => $game,
    'app'         => $game,
    'images'      => $images,
    'screenshots' => $screenshots,
    'is_demo'     => $is_demo,
    'parent_game' => $parent_game,
    'links'       => $links,
    'theme_subdir'=> 'storefront',
    'page_title'  => $product['title'],
]);
