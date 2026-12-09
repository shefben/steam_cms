<?php
/**
 * In-client banner pages: /platform/banner/<name>.htm[l]
 *
 * The archived banners are kept per year (platform/banner/<year>/), each with
 * its own img/ folder, and the client asked for them without the year. Send
 * the request to the copy for the active theme's year, or the nearest year
 * that has it (the same banner was often served as .htm one year and .html
 * the next, so the extension is not part of the match). A redirect, so the
 * banner's relative img/ references resolve inside its year folder.
 */
require_once __DIR__ . '/../../cms/db.php';

$name = basename((string)($_GET['f'] ?? ''));
$stem = strtolower(preg_replace('/\.html?$/i', '', $name));
if ($stem === '' || !preg_match('/^[a-z0-9_.-]+$/', $stem)) {
    http_response_code(404);
    exit;
}

$theme = cms_get_current_theme();
$want  = preg_match('/^(\d{4})/', $theme, $m) ? (int)$m[1] : 2004;

$best = null;
foreach (glob(__DIR__ . '/[0-9][0-9][0-9][0-9]', GLOB_ONLYDIR) ?: [] as $dir) {
    $year = (int)basename($dir);
    foreach (['.htm', '.html'] as $ext) {
        foreach (glob($dir . '/*' . $ext) ?: [] as $file) {
            if (strtolower(basename($file, $ext)) !== $stem) {
                continue;
            }
            $score = abs($year - $want) * 2 + ($year > $want ? 1 : 0); // prefer earlier on ties
            if ($best === null || $score < $best[0]) {
                $best = [$score, $year . '/' . basename($file)];
            }
        }
    }
}

if ($best === null) {
    http_response_code(404);
    include __DIR__ . '/../../error.php';
    exit;
}
header('Location: ' . $best[1], true, 302);
