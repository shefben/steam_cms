<?php
/**
 * /Steam/Marketing/message/<id>/  - in-client Steam news messages (2005-2009).
 *
 * The pages are in the steam_marketing_messages table, installed by
 * sql/install_steam_marketing_messages.sql. ?l=<language> picks a translation;
 * one that doesn't exist falls back to english. Their stylesheets are in
 * message/ and all pictures in message/img/; a <base> on that folder makes the
 * relative references in the pages resolve from the historic address.
 */
require_once __DIR__ . '/../../cms/bootstrap.php';

$id = (string)($_GET['id'] ?? '');
$lang = $_GET['l'] ?? '';
$html = false;
if (preg_match('/^[0-9]{1,9}$/', $id)) {
    $stmt = cms_get_db()->prepare("SELECT html FROM steam_marketing_messages
        WHERE message_id = ? AND language IN (?, 'english') ORDER BY language = 'english' LIMIT 1");
    $stmt->execute([(int)$id, is_string($lang) ? strtolower($lang) : '']);
    $html = $stmt->fetchColumn();
}
if ($html === false) {
    include __DIR__ . '/../../error.php';
    exit;
}

// In-client links; a browser can't follow steam://openurl/.
$html = str_replace('steam://openurl/', '', $html);
$base = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/Steam/Marketing/message.php')), '/') . '/message/';
$baseTag = '<base href="' . htmlspecialchars($base, ENT_QUOTES) . '">';
$html = preg_replace('~<head\b[^>]*>~i', '$0' . $baseTag, $html, 1, $count);
if (!$count) {
    $html = $baseTag . $html;
}
header('Content-Type: text/html; charset=utf-8');
echo $html;
