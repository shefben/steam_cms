<?php
/**
 * In-client update news.
 *
 * Two ways in:
 *  - index.php?id=<appid>&skin=<n>  the Steam client's ClientUpdateNewsURL
 *    (2006+ clients add ?skin=..&id=..).
 *  - <Game Name>.html               2003-2005 clients open one page per game by
 *    name; .htaccess turns that into index.php?page=<Game Name>, looked up in
 *    platform_update_pages (sql/install_platform_update_pages.php). A bare
 *    platform/update_history/ or index.html gives the list of those pages.
 *
 * Two separate things decide the look:
 *  - The page version follows the site theme:
 *      themes/platform/version_1  2005_v2 and older  (green 2005 page; skin 2 = css/style_2.css, grey)
 *      themes/platform/version_2  2006_v1 - 2010     (styles_updateHistory_<0|2>.css)
 *      themes/platform/version_3  2011 and later     (skin 0 only)
 *  - skin is the client's UI skin, sent by SteamUI's web pages: 0 = the default
 *    Steam skin, 1-5 = its built-in alternates in the order SteamUI lists them
 *    (Dark Messiah, Flat - Grey, Flat - Ice, Flat - Obsidian, Flat - Sand).
 *    Only skin 2 (Flat - Grey) has its own look; any other skin gets skin 0.
 * Only posts dated on or before the blob date are shown.
 */
require_once __DIR__.'/../../cms/template_engine.php';

$skin = (int)preg_replace('/[^0-9]/', '', (string)($_GET['skin'] ?? '0'));

$blob = DateTime::createFromFormat('!m/d/Y', (string)cms_get_setting('CDRDATE', ''));
$blobDay = $blob ? $blob->format('Y-m-d') : date('Y-m-d');
// The page look follows the site theme: 2005_v2 and older get the green 2005
// page, 2006_v1 - 2010 the skinned page, 2011+ the 2011 page. A theme that is
// not year-named falls back to the blob date.
$rank = cms_theme_era_rank(cms_get_current_theme());
if ($rank === null) {
    $rank = (int)substr($blobDay, 0, 4) * 10 + ($blobDay < substr($blobDay, 0, 4) . '-07-01' ? 1 : 2);
}
$version = $rank <= 20052 ? 1 : ($rank < 20110 ? 2 : 3);
$theme = "platform/version_{$version}";
// Skins: version 1 and 2 have a grey skin 2 (Flat - Grey); everything else,
// and every skin on the 2011 page, uses the default look.
$cssSkin = ($version !== 3 && $skin === 2) ? 2 : 0;

$db = cms_get_db();

// URL of a platform_update_pages row: <name>.html, or <name>/ for the pages the
// old site kept in their own folder (Linux Dedicated Server/index.html).
function cms_update_page_url(array $row): string
{
    return rawurlencode($row['filename']) . (!empty($row['in_folder']) ? '/' : '.html');
}
$GLOBALS['platform_update_cutoff'] = $blobDay;

$page = null;
if (isset($_GET['page'])) {
    $stmt = $db->prepare('SELECT filename, appid, title, header_image, in_folder FROM platform_update_pages WHERE filename=?');
    $stmt->execute([trim((string)$_GET['page'])]);
    $page = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$page) {
        http_response_code(404);
        exit;
    }
    $appid = (int)$page['appid'];
} elseif (isset($_GET['id'])) {
    $appid = (int)$_GET['id'];
} else {
    // platform/update_history/ (or index.html): the page list the 2005 site had.
    $rows = $db->prepare('SELECT p.filename, p.title, p.in_folder, MAX(h.date) AS latest
        FROM platform_update_pages p JOIN platform_update_history h ON h.appid = p.appid AND h.date <= ?
        GROUP BY p.filename, p.title, p.in_folder, p.list_position
        ORDER BY p.list_position IS NULL, p.list_position, p.title');
    $rows->execute([$blobDay]);
    $pages = [];
    $lastExport = '';
    foreach ($rows as $r) {
        $pages[] = ['href' => cms_update_page_url($r), 'title' => $r['title'],
                    'date' => date('F d, Y', strtotime($r['latest']))];
        $lastExport = max($lastExport, $r['latest']);
    }
    $tpl = cms_theme_layout('list.twig', 'platform/version_1');
    cms_render_template_theme($tpl, 'platform/version_1', [
        'pages' => $pages,
        'last_export' => $lastExport ? date('M j, Y', strtotime($lastExport)) : '',
    ]);
    exit;
}

if ($page) {
    $name = $page['title'];
} else {
    $name = '';
    foreach (['SELECT name FROM store_apps WHERE appid=?',
              'SELECT title FROM platform_update_pages WHERE appid=? ORDER BY list_position IS NULL, list_position LIMIT 1',
              'SELECT title FROM games WHERE app_id=?'] as $sql) {
        $stmt = $db->prepare($sql);
        $stmt->execute([$appid]);
        if ($name = (string)$stmt->fetchColumn()) { break; }
    }
    $name = $name ?: "App {$appid}";
}

$latestStmt = $db->prepare('SELECT MAX(date) FROM platform_update_history WHERE appid=? AND date<=?');
$latestStmt->execute([$appid, $blobDay]);
$latest = $latestStmt->fetchColumn();

$GLOBALS['platform_update_appid'] = $appid;

$tpl = cms_theme_layout('default.twig', $theme);
cms_render_template_theme($tpl, $theme, [
    'id' => $appid,
    'skin' => $skin,          // kept in the "open in browser" link
    'css_skin' => $cssSkin,   // stylesheet actually used
    'app_name' => $name,
    'app_name_caps' => strtoupper($name),
    'header_image' => $page['header_image'] ?? null,
    // "Open this page in a new window" goes back to the URL the client used.
    'self_url' => $page ? cms_update_page_url($page)
                        : 'index.php?skin=' . $skin . '&id=' . $appid,
    'latest_update_date' => $latest ? date('F j, Y', strtotime($latest)) : '',
    'latest_update_date_v1' => $latest ? date('F d, Y', strtotime($latest)) : '',
]);
