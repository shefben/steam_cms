<?php
/**
 * Steam Hardware Survey (store.steampowered.com/hwsurvey, 2008+).
 *
 *   hwsurvey/               overview      index.php?area=hwsurvey
 *   hwsurvey/<page>/        detail page   index.php?area=hwsurvey&page=<page>
 *                           videocard | directx | processormfg | cpus
 *                           &sort=pct|chg|name orders the detail lists
 *
 * Data and charts: cms/hwsurvey.php, cms/hwsurvey_chart.php. Templates:
 * the theme's layouts/hwsurvey.twig / hwsurvey_detail.twig, else the 2008
 * theme's (the survey pages kept that design through 2009). Themes 2010 and
 * later have the v5 design: cms/hwsurvey_v5.php, themes/2010/layouts/hwsurvey.twig.
 */
// Served through index.php's full-page cache; cms_hws_clear_page_cache()
// drops these pages whenever the survey data changes.
require_once __DIR__ . '/cms/template_engine.php';
require_once __DIR__ . '/cms/hwsurvey.php';

$theme = cms_get_current_theme();
$page = preg_replace('/[^a-z]/', '', strtolower((string)($_GET['page'] ?? '')));
$detail = $page !== '' && isset(CMS_HWS_PAGES[$page]);
require_once __DIR__ . '/cms/hwsurvey_v5.php';
if (cms_hws5_active($theme)) {
    $sort = isset($_GET['sort']) ? (string)$_GET['sort'] : null;
    $vars = $detail ? cms_hws5_detail($page, $sort) : cms_hws5_overview(($_GET['platform'] ?? '') === 'pc' ? 'pc' : 'combined');
    $tpl = __DIR__ . "/themes/$theme/layouts/hwsurvey.twig";
    cms_render_template(is_file($tpl) ? $tpl : __DIR__ . '/themes/2010/layouts/hwsurvey.twig', ($vars ?? []) + [
        'has_data' => $vars !== null,
        'detail' => $detail,
        'hws_root' => cms_root_path(),
        'hws_assets' => cms_root_path() . '/themes/2010',
        'hws_theme' => $theme,
        'page_title' => 'Steam Hardware & Software Survey',
    ]);
    return;
}
$file = $detail ? 'hwsurvey_detail.twig' : 'hwsurvey.twig';
$tpl = is_file(__DIR__ . "/themes/$theme/layouts/$file") ? __DIR__ . "/themes/$theme/layouts/$file" : __DIR__ . "/themes/2008/layouts/$file";

$vars = $detail ? cms_hws_detail($page, (string)($_GET['sort'] ?? 'pct')) : cms_hws_overview();
cms_render_template($tpl, ($vars ?? []) + [
    'has_data' => $vars !== null,
    'hws_root' => cms_root_path(),
    'hws_assets' => cms_root_path() . '/themes/2008',
    'hws_theme' => $theme,
    'page_title' => 'Steam Hardware Survey',
]);
