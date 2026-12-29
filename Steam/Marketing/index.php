<?php
/**
 * /Steam/Marketing/ - archived Steam marketing pages (steam_marketing table).
 *
 *   /Steam/Marketing/<page>/            -> that page (via .htaccess)
 *   /Steam/Marketing/index.php?page=<page>
 *   /Steam/Marketing/ with no page      -> the CMS 404 page
 *
 * Any letter case (/steam/marketing/) lands here too: root .htaccess maps it.
 */
require_once __DIR__ . '/../../cms/bootstrap.php';

$page = preg_replace('/[^a-zA-Z0-9._-]/', '', $_GET['page'] ?? '');

$row = false;
if ($page !== '') {
    $stmt = cms_get_db()->prepare('SELECT content FROM steam_marketing WHERE filename = ?');
    $stmt->execute([$page]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
}
if (!$row && $page !== '') {
    // The preload and price-change messages (/marketing/<page>/) are asked for
    // under this folder too; Marketing.php shows them.
    $stmt = cms_get_db()->prepare('SELECT 1 FROM marketing WHERE msgtype = ? LIMIT 1');
    $stmt->execute([$page]);
    if ($stmt->fetchColumn()) {
        $_GET['t'] = $page;
        $marketingBase = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/Steam/Marketing/index.php', 3)), '/');
        require __DIR__ . '/../../Marketing.php';
        exit;
    }
}
if (!$row) {
    // No page named (bare /Steam/Marketing/) or an unknown one: the CMS's
    // era-specific not-found page, with a 404 status.
    include __DIR__ . '/../../error.php';
    exit;
}

// CMS mount point: /<mount>/Steam/Marketing/index.php -> /<mount>
$base = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/Steam/Marketing/index.php', 3)), '/');
$img = $base . '/Steam/Marketing/img/';

$content = $row['content'];
$content = str_replace('{{ BASE }}', $base, $content);
// Every image these pages use is kept flat in Steam/Marketing/img/. The stored
// content points at it as images/steam_marketing/<file> or, from the original
// site layout, <page>/img/[<subfolder>/]<file>. Make both absolute so they
// work from any URL this page is reached by.
$content = preg_replace('#(=\s*["\'])(?:\./)?images/steam_marketing/#i', '$1' . $img, $content);
$content = preg_replace('#(["\'])[A-Za-z0-9_.]+/img/(?:[^"\'/]+/)*([^"\'/]+["\'])#', '$1' . $img . '$2', $content);
// The same paths inside stylesheets: url(images/steam_marketing/x), url(img/x), url(<page>/img/x).
$content = preg_replace('#(url\(\s*["\']?)(?:\./)?(?:images/steam_marketing/|(?:[A-Za-z0-9_.]+/)?img/(?:[^"\')/]+/)*)#i', '$1' . $img, $content);
// Remaining ./images/<file> references are the CMS root images folder (square.gif bullets).
$content = preg_replace('#((?:=\s*["\']|url\(\s*["\']?))\./images/#i', '$1' . $base . '/images/', $content);
// In-client links; a browser can't follow steam://openurl/, so open the target directly.
$content = str_replace('steam://openurl/', '', $content);

header('Content-Type: text/html; charset=utf-8');
echo $content;
