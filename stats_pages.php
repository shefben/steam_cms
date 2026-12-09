<?php
/**
 * Stats-section pages: content server stats, hardware survey, CS:S weapons
 * market (+ pricing algorithm), and the Episode One / Episode Two / TF2
 * gameplay stats and achievements pages.
 *
 * index.php routes ?area=<page> here (the historic addresses in .htaccess -
 * status/survey.html, stats/csmarket/, status/ep1/, ... - are rewritten to
 * those areas). Which pages exist, and at which address, depends on the
 * active theme's era: see cms_stats_page_url().
 *
 * Each page has a data handler at cms/stats/<page>.php that returns the
 * template variables, and a template at themes/<theme>/layouts/stats/<page>.twig,
 * falling back to the shared one in themes/2006_v2/layouts/stats/.
 */
require_once __DIR__ . '/cms/utilities/functions.php';
require_once __DIR__ . '/cms/db.php';
require_once __DIR__ . '/cms/template_engine.php';

$stats_page = $stats_page ?? preg_replace('/[^a-z0-9_]/', '', (string)($_GET['area'] ?? ''));
$theme = cms_get_current_theme();
$rank  = cms_theme_era_rank($theme);

// cms_stats_page_url() key for each area.
$urlKeys = [
    'content_stats'      => 'content',
    'survey'             => 'survey',
    'csmarket'           => 'csmarket',
    'csmarket_algorithm' => 'csmarket_algorithm',
    'ep1_stats'          => 'ep1',
    'ep2_stats'          => 'ep2',
    'ep2_achievements'   => 'ep2_achievements',
    'tf2_stats'          => 'tf2',
    'tf2_achievements'   => 'tf2_achievements',
];
if (!isset($urlKeys[$stats_page])) {
    header('Location: ' . cms_root_path() . '/error.php');
    exit;
}

// Before 2006_v1 the content server and survey pages were the 2004/2005
// capsule-style pages, which already have their own scripts.
if ($rank === null || $rank < 20061) {
    if ($stats_page === 'content_stats') {
        require __DIR__ . '/content_servers.php';
        return;
    }
    if ($stats_page === 'survey') {
        require __DIR__ . '/survey.php';
        return;
    }
}

// Pages that did not exist in this era (the weapons market before 2006_v2 or
// after 2009, the Episode Two / TF2 pages before 2007_v2, ...).
if (cms_stats_page_url($urlKeys[$stats_page], $theme) === null) {
    header('Location: ' . cms_root_path() . '/error.php');
    exit;
}

/** Theme's own stats template, else the shared one from 2006_v2. */
function cms_stats_template(string $page, string $theme): ?string
{
    foreach ([$theme, '2006_v2'] as $t) {
        $path = __DIR__ . "/themes/$t/layouts/stats/$page.twig";
        if (is_file($path)) {
            return $path;
        }
    }
    return null;
}

$handler = __DIR__ . "/cms/stats/$stats_page.php";
$vars = is_file($handler) ? (require $handler) : [];
if (!is_array($vars)) {
    $vars = [];
}

$tpl = cms_stats_template($stats_page, $theme);
if ($tpl === null) {
    header('Location: ' . cms_root_path() . '/error.php');
    exit;
}

$vars += [
    'stats_page'      => $stats_page,
    'stats_era'       => $rank ?? 20080,
    // Shared stats assets for every theme, absolute so the theme asset
    // rewriter leaves them alone: the pages' archived CSS/JS stay with the
    // shared templates, their images live in the CMS root images folder.
    'stats_assets'    => cms_root_path() . '/themes/2006_v2/stats',
    'stats_images'    => cms_root_path() . '/images/stats',
];
cms_render_template($tpl, $vars);
