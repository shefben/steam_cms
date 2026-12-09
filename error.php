<?php
require_once __DIR__.'/cms/bootstrap.php';

// Historic static addresses (support/HTML/Cache.html, eula/Thankyou.htm, ...)
// that the CMS answers with one of its own pages; see cms/legacy_paths.php.
// Only when error.php is the request's entry point (the .htaccess fallback),
// not when index.php includes it for an unknown area.
if (!defined('CMS_LEGACY_DISPATCHED') && realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    define('CMS_LEGACY_DISPATCHED', true);
    require_once __DIR__ . '/cms/legacy_paths.php';
    $legacyRel = (string)(parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH) ?? '');
    $legacyRoot = cms_root_path();
    if ($legacyRoot !== '' && stripos($legacyRel, $legacyRoot . '/') === 0) {
        $legacyRel = substr($legacyRel, strlen($legacyRoot) + 1);
    }
    $legacy = cms_legacy_path_target($legacyRel);
    if ($legacy && is_file(__DIR__ . '/' . $legacy['script'])) {
        http_response_code(200);
        $_GET = $legacy['query'] + $_GET;
        $_REQUEST = $_GET + $_REQUEST;
        chdir(__DIR__);
        include __DIR__ . '/' . $legacy['script'];
        exit;
    }
}

$status_code = 404;
http_response_code($status_code);
$path = $_SERVER['REQUEST_URI'] ?? 'unknown';
cms_log_missing_file($path);
$ext = pathinfo(parse_url($path, PHP_URL_PATH) ?? '', PATHINFO_EXTENSION);
// Archived content references shared artwork from wherever the original page
// sat (valve_greenlogo.gif, News/SteamLogo.gif, support/Images/...). The CMS
// keeps those files flat in images/ (CLAUDE.md "Normalize img/images paths"),
// so serve the same file name from there before giving up.
if (preg_match('/^(gif|jpe?g|png|bmp|ico)$/i', $ext)) {
    $img = basename(rawurldecode((string)parse_url($path, PHP_URL_PATH)));
    $found = is_file(__DIR__ . '/images/' . $img) ? __DIR__ . '/images/' . $img : null;
    if ($found === null) {
        foreach (glob(__DIR__ . '/images/*', GLOB_NOSORT) ?: [] as $cand) {
            if (strcasecmp(basename($cand), $img) === 0) { $found = $cand; break; }
        }
    }
    if ($found !== null) {
        $types = ['gif' => 'image/gif', 'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png', 'bmp' => 'image/bmp', 'ico' => 'image/x-icon'];
        http_response_code(200);
        header('Content-Type: ' . ($types[strtolower($ext)] ?? 'application/octet-stream'));
        header('Content-Length: ' . filesize($found));
        readfile($found);
        exit;
    }
}
if ($ext !== '' && $ext !== 'php') {
    exit;
}

// Era-specific not-found pages, stored as custom pages scoped to their themes
// (themes outside both scopes get no match and fall through):
//   invalid_area   - 2003_v2 - 2005_v2 "Invalid Area" page
//   page_not_found - 2006_v1 - 2007_v2 "Error" page (orange title bar)
$theme = cms_get_current_theme();
foreach (['invalid_area', 'page_not_found'] as $slug) {
    $page = cms_get_custom_page($slug, $theme);
    if (!$page) {
        continue;
    }
    cms_require_template_engine();
    $file = $page['template'] ?: 'default.twig';
    $tpl = cms_theme_layout($file, $theme);
    $vars = ['page_title' => $page['title'], 'content' => $page['content']];
    if ($slug === 'page_not_found') {
        // One shared layout lives in 2006_v1; use it unless the theme has
        // its own. 2007_v1/2007_v2 keep their 2006-style CSS under
        // storefront/, so render with that asset scope when the root lacks it.
        if (basename($tpl) !== $file) {
            $tpl = __DIR__ . '/themes/2006_v1/layouts/' . $file;
        }
        if (!is_file(__DIR__ . "/themes/$theme/css/styles_content.css")
            && is_file(__DIR__ . "/themes/$theme/storefront/css/styles_content.css")) {
            $vars['theme_subdir'] = 'storefront';
        }
    }
    cms_render_template($tpl, $vars);
    exit;
}

$page_title = 'Error';
$error_html = cms_get_setting('error_html','<p>Page not found.</p>');
include 'cms/header.php';
echo $error_html;
include 'cms/footer.php';
