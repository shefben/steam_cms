<?php
/**
 * "New On Steam" RSS feed, served at /new.xml (.htaccess rewrite, see
 * cms/update_htaccess.php). Format of the archived steampowered.com/new.xml
 * (June 2008, kept as new.xml): "Now Available | <game> (<genre>)", a link to
 * the game's page and its release date.
 *
 * Lists the newest games on STMServer's blob date (setting CDRDATE, written by
 * the emulator): released by that day and present in that day's content
 * description blob, so a 2005 game that only came to Steam in 2009 stays out.
 */
require_once __DIR__ . '/cms/db.php';
require_once __DIR__ . '/cms/storefront_home.php';

const NEW_ON_STEAM_ITEMS = 20;

$db = cms_get_db();
$blob = DateTime::createFromFormat('!m/d/Y', trim((string)cms_get_setting('CDRDATE', '')));
$day = $blob ? $blob->format('Y-m-d') : cms_sh_era_end(); // no blob date yet: the theme's era

// The emulator's applications table is system-versioned by blob date.
$blobApps = "SELECT app_id FROM contentdescriptiondb.applications FOR SYSTEM_TIME AS OF TIMESTAMP '$day 23:59:59'";
try {
    $inBlob = $db->query("$blobApps LIMIT 1")->fetchColumn() !== false ? "AND d.app_id IN ($blobApps)" : '';
} catch (PDOException $e) {
    $inBlob = ''; // the emulator's database is not on this server
}

$rows = $db->query(
    "SELECT d.app_id, g.title, d.release_date,
            (SELECT n.name FROM game_genres x JOIN genres n ON n.id = x.genre_id
             WHERE x.app_id = d.app_id ORDER BY n.id LIMIT 1) AS genre
     FROM game_details d JOIN games g ON g.app_id = d.app_id
     WHERE d.release_date <= '$day' $inBlob
       AND NOT EXISTS (SELECT 1 FROM game_related r WHERE r.app_id = d.app_id
                       AND r.relation_type IN ('dlc_of', 'demo_of', 'mod_requires'))
       AND NOT EXISTS (SELECT 1 FROM trailers t WHERE t.trailer_app_id = d.app_id)
       AND g.title NOT REGEXP '(Demo|Trailer|Strategy Guide|Soundtrack)\$'
     ORDER BY d.release_date DESC, d.app_id DESC
     LIMIT " . NEW_ON_STEAM_ITEMS * 3
)->fetchAll(PDO::FETCH_ASSOC);
// Some games are listed under two app ids; keep the first of each title.
$rows = array_slice(array_values(array_reduce($rows, static fn($seen, $r) => $seen + [$r['title'] => $r], [])), 0, NEW_ON_STEAM_ITEMS);

$scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
$base = $scheme . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost') . cms_root_path() . '/';
// Valve's feed used Seattle time.
$rssDate = static fn(string $d) => (new DateTime($d, new DateTimeZone('America/Los_Angeles')))->format('D, d M Y H:i:s O');
$esc = static fn(string $s) => htmlspecialchars($s, ENT_XML1 | ENT_QUOTES, 'UTF-8');
// As in the archived feed, titles are HTML inside CDATA ("Sam &amp; Max").
$title = static fn(string $s) => htmlspecialchars(html_entity_decode($s, ENT_QUOTES | ENT_HTML5, 'UTF-8'), ENT_NOQUOTES, 'UTF-8');

header('Content-Type: application/rss+xml; charset=utf-8');

echo "<?xml version=\"1.0\"?>\n<rss version=\"2.0\">\n<channel>\n";
echo "\t<title>New On Steam</title>\n";
echo "\t<link>" . $esc($base) . "</link>\n";
echo "\t<description>New game, demo, and trailer releases on Steam</description>\n";
echo "\t<lastBuildDate>" . $rssDate($day) . "</lastBuildDate>\n";
foreach ($rows as $r) {
    echo "\t<item>\n";
    echo "\t\t<title><![CDATA[Now Available | " . $title($r['title']) . ($r['genre'] ? ' (' . $title($r['genre']) . ')' : '') . "]]></title>\n";
    echo "\t\t<link>" . $esc($base . 'index.php?area=game&AppId=' . (int)$r['app_id']) . "</link>\n";
    echo "\t\t<pubDate>" . $rssDate($r['release_date']) . "</pubDate>\n";
    echo "\t</item>\n";
}
echo "</channel>\n</rss>\n";
