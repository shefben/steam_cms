<?php
/**
 * Serves the files of a map contest entry to admins: map_contest_file.php?id=<entry>&f=map|source|ss1|ss2|ss3.
 * The files are kept in private storage (cms/map_contest.php) and are not reachable over HTTP otherwise.
 */
require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/admin_auth.php';
require_once __DIR__ . '/../map_contest.php';

if (!cms_has_permission('manage_pages')) {
    http_response_code(403);
    exit('Access denied.');
}
$cols = ['map' => 'map_file', 'source' => 'source_files', 'ss1' => 'screenshot1', 'ss2' => 'screenshot2', 'ss3' => 'screenshot3'];
$f = (string)($_GET['f'] ?? '');
if (!isset($cols[$f])) {
    http_response_code(400);
    exit('Unknown file.');
}
$st = cms_get_db()->prepare("SELECT map_name, {$cols[$f]} FROM map_contest_entries WHERE id = ?");
$st->execute([(int)($_GET['id'] ?? 0)]);
[$mapName, $rel] = $st->fetch(PDO::FETCH_NUM) ?: [null, null];
$path = cms_mc_path($rel);
if (!$path) {
    http_response_code(404);
    exit('File not found.');
}
// Download as <map name>.<ext> (or <map name>_source / _shotN) rather than the random stored name.
$stem = preg_replace('/[^A-Za-z0-9_-]+/', '_', (string)$mapName) ?: 'entry';
$suffix = ['map' => '', 'source' => '_source', 'ss1' => '_shot1', 'ss2' => '_shot2', 'ss3' => '_shot3'][$f];
cms_mc_send($path, $stem . $suffix . '.' . pathinfo($path, PATHINFO_EXTENSION));
