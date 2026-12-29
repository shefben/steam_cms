<?php
/**
 * Steam client in-app marketing messages (preload / price-change popups).
 *
 * Reached through these addresses (see cms/update_htaccess.php), all served
 * in place so the client keeps the URL it asked for:
 *   /marketing/<type>/                 -> english (or ?l=<language>)
 *   /marketing/<type>/message.php?l=X  -> language X
 *   /marketing/<type>/<language>.html  -> that language
 *   /Marketing.php?t=<type>&l=<language>
 *   /Steam/Marketing/<type>/...        -> through Steam/Marketing/index.php
 *
 * A translation that doesn't exist falls back to english.
 */
require_once __DIR__ . '/cms/db.php';

$msgtype = preg_replace('/[^a-z0-9_.]/i', '', $_GET['t'] ?? '');
$lang = strtolower(preg_replace('/[^a-z0-9_]/i', '', $_GET['l'] ?? $_GET['language'] ?? ''));
if ($lang === '') {
    $lang = 'english';
}
if ($msgtype === '') {
    header('HTTP/1.0 404 Not Found');
    exit('Not found');
}

$db = cms_get_db();
$stmt = $db->prepare('SELECT content FROM marketing WHERE msgtype=? AND language=?');
$stmt->execute([$msgtype, $lang]);
$html = $stmt->fetchColumn();
if (!$html && $lang !== 'english') {
    $stmt->execute([$msgtype, 'english']);
    $html = $stmt->fetchColumn();
}
if (!$html) {
    header('HTTP/1.0 404 Not Found');
    exit('Not found');
}

// Stored content links shared images as ./images/... (CMS root images
// folder). The page can be shown from /marketing/<type>/..., so make those
// paths absolute from the CMS mount point or they'd resolve under that path.
// Steam/Marketing/index.php, which includes this file, passes its own.
$base = $marketingBase ?? rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/Marketing.php')), '/');
$html = preg_replace('/^\xEF\xBB\xBF/', '', $html);
// Valve's originals referenced a file on the author's desktop; drop that prefix.
$html = preg_replace('#file:///[^"\')]*?/(?=\./images/)#i', '', $html);
$html = str_replace('./images/', $base . '/images/', $html);

// The 2004-2005 messages were saved beside their stylesheet and a <page>/img/
// folder; both now live in Steam/Marketing/ (images flat in img/).
$sm = $base . '/Steam/Marketing/';
$html = preg_replace_callback('#(href=\s*["\'])([A-Za-z0-9_.]+\.css)(?=["\'])#i', function ($m) use ($sm) {
    return is_file(__DIR__ . '/Steam/Marketing/' . $m[2]) ? $m[1] . $sm . $m[2] : $m[0];
}, $html);
$html = preg_replace_callback('#(["\'(])[A-Za-z0-9_.]+/img/(?:[^"\'()/]+/)*([^"\'()/]+)(?=["\')])#', function ($m) use ($sm) {
    return is_file(__DIR__ . '/Steam/Marketing/img/' . $m[2]) ? $m[1] . $sm . 'img/' . $m[2] : $m[0];
}, $html);

header('Content-Type: text/html; charset=UTF-8');
echo $html;
