<?php
/**
 * "New On Steam" RSS feed, served at /new.xml (.htaccess rewrite, see
 * cms/update_htaccess.php). Format of the archived steampowered.com/new.xml
 * (June 2008): a channel and its 30 latest items, each a CDATA title, a link
 * and a pubDate.
 *
 * Items are the 30 newest news articles visible on the active theme, with the
 * same era cut-off as the news pages (cms_news_visible_where()), so a 2004
 * site never lists articles from after 2004.
 */
require_once __DIR__ . '/cms/db.php';
require_once __DIR__ . '/cms/news.php';

$theme = cms_get_current_theme();
$publishCol = 'COALESCE(publish_at, publish_date)';
$where = cms_news_visible_where($theme);
$rows = cms_get_db()->query(
    "SELECT id, title, $publishCol AS published FROM news WHERE " . implode(' AND ', $where)
    . " ORDER BY $publishCol DESC, id DESC LIMIT 30"
)->fetchAll(PDO::FETCH_ASSOC);

$scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
$base = $scheme . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost') . cms_root_path() . '/';
$rssDate = static fn($ts) => date('D, d M Y H:i:s O', is_numeric($ts) ? (int)$ts : (int)strtotime((string)$ts));
$cdata = static fn(string $s) => '<![CDATA[' . str_replace(']]>', ']]]]><![CDATA[>', $s) . ']]>';
$esc = static fn(string $s) => htmlspecialchars($s, ENT_XML1 | ENT_QUOTES, 'UTF-8');

header('Content-Type: application/rss+xml; charset=utf-8');

echo "<?xml version=\"1.0\"?>\n<rss version=\"2.0\">\n<channel>\n";
echo "\t<title>New On Steam</title>\n";
echo "\t<link>" . $esc($base) . "</link>\n";
echo "\t<description>New game, demo, and trailer releases on Steam</description>\n";
if ($rows) {
    echo "\t<lastBuildDate>" . $rssDate($rows[0]['published']) . "</lastBuildDate>\n";
}
foreach ($rows as $r) {
    $title = html_entity_decode(strip_tags((string)$r['title']), ENT_QUOTES | ENT_HTML5, 'UTF-8');
    echo "\t<item>\n";
    echo "\t\t<title>" . $cdata($title) . "</title>\n";
    echo "\t\t<link>" . $esc($base . cms_news_url($r['id'])) . "</link>\n";
    echo "\t\t<pubDate>" . $rssDate($r['published']) . "</pubDate>\n";
    echo "\t</item>\n";
}
echo "</channel>\n</rss>\n";
