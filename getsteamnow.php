<?php
// PERFORMANCE: serve anonymous visitors from the full-page cache instead of
// re-rendering this page on every request (require_once, so entry points that
// include this file after index.php already started the cache are unaffected).
require_once __DIR__ . '/public_cache_bootstrap.php';
require_once __DIR__.'/cms/db.php';
require_once __DIR__.'/cms/template_engine.php';

// Heading text for the page. The archived 2006 page reads "Get Steam Now"
// without the exclamation mark, and the layouts uppercase it themselves.
$page_title = cms_get_setting('getsteamnow_title', 'Get Steam Now');

// Browser title. The archived page reads "Steam - Get Steam Now", not the
// site-wide "Welcome to Steam" that every layout falls back to.
$GLOBALS['cms_html_title'] = cms_get_setting('getsteamnow_html_title', 'Steam - Get Steam Now');

$theme = cms_get_current_theme();

// The v5 store (2010+) had no Get Steam Now page: "Install Steam" led to the
// About page with its Install Steam Now box (archived_steampowered/2010/about.html).
if ((cms_theme_era_rank($theme) ?? 0) >= 20100 && cms_get_custom_page('about', $theme)) {
    header('Location: ' . cms_root_path() . '/index.php?area=about', true, 302);
    exit;
}

// Which stored configuration this theme's download page runs on. The context
// helper is shared with cms/admin/download_files.php and download_settings.php
// so the panel always edits the rows this page reads; it also resolves the page
// version out of the stored key, which the old /v(\d+)/ match got wrong for any
// theme whose own name contains a version (2006_v2_v1 came out as "v2").
$ctx       = cms_download_page_context($theme);
$themeName = $ctx['config_theme'];
$version   = $ctx['page_version'];

// Get download files with new rendering system
$files = cms_get_all_download_files($themeName, $version);

// Separate files by location
$mainContentFiles = [];
$floatingBoxFiles = [];

foreach ($files as $file) {
    if (($file['location'] ?? 'main_content') === 'floating_box') {
        $floatingBoxFiles[] = $file;
    } else {
        $mainContentFiles[] = $file;
    }
}

// Render files into HTML
$renderedMainFiles = '';
foreach ($mainContentFiles as $file) {
    $renderedMainFiles .= cms_render_download_file($file, $themeName) . "\n";
}

$renderedFloatingFiles = '';
foreach ($floatingBoxFiles as $file) {
    $renderedFloatingFiles .= cms_render_download_file($file, $themeName) . "\n";
}

// Page copy, dedicated-server links and system requirements. Keyed on the
// active theme, not the config theme, so each theme keeps its own selection in
// settings even when it shares 2004's templates and per-file rows.
$page = cms_get_download_page($theme) ?? [
    'version' => $ctx['version_key'],
    'links' => [], 
    'categories' => [], 
    'system_requirements' => ''
];

$template = cms_theme_page_template('downloadpage', $themeName, substr($version, 1));
$tplDir = dirname($template);

$links = $page['links'] ?? [];
$categories = $page['categories'] ?? [];

$filteredCategories = array_filter($categories, function($category) use ($links) {
    return !empty(array_filter($links, function($link) use ($category) {
        return $link['category'] === $category['name'];
    }));
});

$content = cms_render_string(
    file_get_contents($template),
    [
        'links' => $links,
        'categories' => array_values($filteredCategories),
        'files' => $files,
        'main_content_files' => $mainContentFiles,
        'floating_box_files' => $floatingBoxFiles,
        'rendered_main_files' => $renderedMainFiles,
        'rendered_floating_files' => $renderedFloatingFiles,
        'system_requirements' => $page['system_requirements'] ?? '',
        'page_content' => $page['content'] ?? '',
    ],
    $tplDir
);

if ($theme === '2003_v1' && cms_get_setting('support2003_show', '1') === '1') {
    $notice = cms_get_setting('support2003_html', '<div class="notification"><b>:: REQUIRED UPDATE AVAILABLE</b></div>');
    $content = $notice . $content;
}

$layout = cms_theme_layout(is_file(__DIR__ . "/themes/$theme/layouts/getsteamnow.twig") ? 'getsteamnow.twig' : null, $theme);

// The sidebar lives in the layout, not in the page template, so the files the
// admin panel assigned to the second region have to be handed to it as well -
// otherwise a file marked "floating box" renders nowhere at all.
cms_render_template($layout, [
    'page_title' => $page_title,
    'content' => $content,
    'system_requirements' => $page['system_requirements'] ?? '',
    'download_links' => $links,
    'floating_box_files' => $floatingBoxFiles,
    'rendered_floating_files' => $renderedFloatingFiles,
    'install_url' => cms_get_setting('steam_install_url', 'download/SteamInstall.exe'),
    'install_title' => cms_get_setting('steam_install_title', 'Free Download'),
    'install_subtitle' => cms_get_setting('steam_install_subtitle', 'Click here to install now!'),
]);
