<?php
/**
 * Historic forum addresses: /forums/, /forums/showthread.php?threadid=N, ...
 * (the root .htaccess sends every /forums/... request here).
 *
 * The CMS keeps each era's forum in its own folder, so send the visitor to the
 * one that matches the active theme:
 *   2002_v1 - 2002_v2  -> 2002_forum/   (the 2002 beta message board)
 *   2003_v1 and later  -> vb3612/       (vBulletin 3.6.12, `forum` database)
 * A script the target forum doesn't have (member2.php, ...) lands on its index.
 */
require_once __DIR__ . '/cms/bootstrap.php';

$rank = cms_theme_era_rank(cms_get_current_theme()) ?? 20040;
$dir  = $rank < 20031 ? '2002_forum' : 'vb3612';

$path = ltrim(str_replace('\\', '/', (string)($_GET['__path'] ?? '')), '/');
if ($path === '' || strpos($path, '..') !== false || !preg_match('~^[A-Za-z0-9_./-]+$~', $path)
    || !is_file(__DIR__ . '/' . $dir . '/' . $path)) {
    $path = '';
}
$qs = $_GET;
unset($qs['__path']);

$url = cms_root_path() . '/' . $dir . '/' . $path;
if ($qs) {
    $url .= '?' . http_build_query($qs);
}
header('Location: ' . $url, true, 302);
exit;
