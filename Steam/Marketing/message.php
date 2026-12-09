<?php
/**
 * /Steam/Marketing/message/<id>/  - in-client Steam news messages (2005-2008).
 *
 * The archived copies are message/<id>.html with their assets in
 * message/<id>/ (img/ and one stylesheet). The saved stylesheet was renamed
 * on download (message_1.css -> message.css, ...), so a stylesheet the page
 * names but its folder lacks is pointed at the one the folder does have.
 * The page is served from the historic address with a <base> on its folder,
 * so its relative img/ references resolve.
 */
$id = preg_replace('/[^0-9]/', '', (string)($_GET['id'] ?? ''));
$file = __DIR__ . '/message/' . $id . '.html';
if ($id === '' || !is_file($file)) {
    include __DIR__ . '/../../error.php';
    exit;
}
$dir  = __DIR__ . '/message/' . $id;
$base = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/Steam/Marketing/message.php')), '/')
      . '/message/' . $id . '/';

$html = file_get_contents($file);
$folderCss = is_dir($dir) ? (glob($dir . '/*.css') ?: []) : [];
$html = preg_replace_callback('~(<link\b[^>]*\bhref=["\'])([^"\'/]+\.css)(["\'])~i', function ($m) use ($dir, $folderCss) {
    if (is_file($dir . '/' . $m[2])) {
        return $m[0];
    }
    if ($folderCss) {
        return $m[1] . basename($folderCss[0]) . $m[3];
    }
    return $m[1] . '../' . $m[2] . $m[3];   // shared message/message_1.css
}, $html);
// Images the message's own folder lacks: most are shared with other messages
// and kept flat in Steam/Marketing/img/ (as the marketing pages use them), a
// few in the CMS images/ folder.
$html = preg_replace_callback('~(\b(?:src|background)=["\'])img/([^"\'/]+)(["\'])~i', function ($m) use ($dir) {
    if (is_file($dir . '/img/' . $m[2])) {
        return $m[0];
    }
    if (is_file(__DIR__ . '/img/' . $m[2])) {
        return $m[1] . '../../img/' . $m[2] . $m[3];
    }
    if (is_file(__DIR__ . '/../../images/' . $m[2])) {
        return $m[1] . '../../../../images/' . $m[2] . $m[3];
    }
    return $m[0];
}, $html);
// In-client links; a browser can't follow steam://openurl/.
$html = str_replace('steam://openurl/', '', $html);
$baseTag = '<base href="' . htmlspecialchars($base, ENT_QUOTES) . '">';
$count = 0;
$html = preg_replace('~<head\b[^>]*>~i', '$0' . $baseTag, $html, 1, $count);
if (!$count) {
    $html = $baseTag . $html;
}
$charset = preg_match('~charset=([A-Za-z0-9_-]+)~i', $html, $cm) ? $cm[1] : 'iso-8859-1';
header('Content-Type: text/html; charset=' . $charset);
echo $html;
