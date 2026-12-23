<?php
/**
 * Historic forum addresses: /forums/, /forums/showthread.php?threadid=N, ...
 * (the root .htaccess sends every /forums/... request here).
 *
 * The forum is the vBulletin in forum/, which picks the style of the active
 * CMS theme by itself (forum/includes/steam2002, cms_styleid()). A script the
 * forum doesn't have (member2.php, ...) lands on its index.
 */
require_once __DIR__ . '/cms/bootstrap.php';

$dir = 'forum';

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
