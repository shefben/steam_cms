<?php
/**
 * Per-product news pages: index.php?area=productnews_<CODE>[&id=<news id>]
 * (2004 / 2005_v1 / 2005_v2 themes), as archived_steampowered/2004/productnews_CSS.*.html.
 *
 * Works as the news page does, but lists only the news of the product (Counter-
 * Strike: Source page: CS:S and Half-Life 2 news), up to the STMServer blob date (the
 * CDRDATE setting written by the emulator), so the page never shows news
 * newer than the blob being served. &id= shows one article in full.
 */
// PERFORMANCE: serve anonymous visitors from the full-page cache instead of
// re-rendering this page on every request.
require_once __DIR__ . '/public_cache_bootstrap.php';
require_once __DIR__ . '/cms/template_engine.php';
require_once __DIR__ . '/cms/db.php';

/** Product code => title, banner (root /images), news tags in news.products, Steam appids. */
const CMS_PRODUCTNEWS = [
    'CSS' => [
        'title'  => 'Counter-Strike™: Source™ Latest News',
        'banner' => 'productpage/ProductBanner_CSS02.gif',
        'tags'   => ['CSS', 'HL2'],
        'appids' => [240, 220],
    ],
];
const CMS_PRODUCTNEWS_THEMES = ['2004', '2005_v1', '2005_v2'];
const CMS_PRODUCTNEWS_COUNT  = 10;

$theme = cms_get_current_theme();
$code  = strtoupper(substr((string)preg_replace('/[^A-Za-z0-9_]/', '', $_GET['area'] ?? ''), strlen('productnews_')));
$product = CMS_PRODUCTNEWS[$code] ?? null;
if (!$product || !in_array($theme, CMS_PRODUCTNEWS_THEMES, true)) {
    // Product pages only exist in the 2004 / 2005 site; elsewhere use the news page.
    header('Location: ' . cms_root_path() . '/index.php?area=news', true, 302);
    exit;
}

$db   = cms_get_db();
$self = 'index.php?area=productnews_' . $code;
$publish = 'COALESCE(publish_at, publish_date)';

// Published news of this product, not newer than the blob date (end of that day).
$where  = ["(status IS NULL OR status='published' OR status='final')", "$publish <= UNIX_TIMESTAMP()",
    '(' . implode(' OR ', array_merge(
        array_fill(0, count($product['tags']), "FIND_IN_SET(?, REPLACE(products, ' ', ''))"),
        array_fill(0, count($product['appids']), "FIND_IN_SET(?, REPLACE(associated_appids, ' ', ''))")
    )) . ')'];
$params = array_merge($product['tags'], array_map('strval', $product['appids']));
$blobDate = DateTime::createFromFormat('!m/d/Y', (string)cms_get_setting('CDRDATE', ''));
if ($blobDate) {
    $blobDate->setTime(23, 59, 59);
    $where[]  = "$publish <= ?";
    $params[] = $blobDate->getTimestamp();
}

$h = static fn($v) => htmlspecialchars((string)$v, ENT_QUOTES);
$item = static function (array $row) use ($h, $self): string {
    $link = $h($self . '&id=' . (int)$row['id']);
    $date = date('Y-m-d H:i:s', (int)$row['ts']);
    return '<h3><a href="' . $link . '" style="text-decoration: none; color: #BFBA50;">' . $h($row['title']) . "</a></h3>\n"
        . '<span style="font-size: 9px;">' . $date . ' &middot; <a href="mailto:contact@valvesoftware.com" style="text-decoration: none;">'
        . $h($row['author'] ?: 'Valve Software') . '</a><table cellpadding="0" cellspacing="0" width="100%"><tr><td bgcolor="#808080" height="1" width="100%"></td></tr>'
        . '<tr><td height="10" width="100%"></td></tr></table></span>' . "\n"
        . $row['content'] . "\n<div><br>&nbsp;</div><br>\n";
};

$articleId = (int)($_GET['id'] ?? $_GET['news'] ?? 0);
$sql = "SELECT id, title, author, content, $publish AS ts FROM news WHERE " . implode(' AND ', $where);
if ($articleId > 0) {
    $st = $db->prepare($sql . ' AND id = ?');
    $st->execute(array_merge($params, [$articleId]));
    $row = $st->fetch(PDO::FETCH_ASSOC);
    $newsHtml = $row ? $item($row) : '<p>That news item could not be found.</p>';
    $newsHtml .= '<ul><li><a href="' . $h($self) . '" style="text-decoration: none;"><i>return to news page</i></a></li></ul>';
} else {
    $st = $db->prepare($sql . " ORDER BY $publish DESC, id DESC LIMIT " . CMS_PRODUCTNEWS_COUNT);
    $st->execute($params);
    $rows = $st->fetchAll(PDO::FETCH_ASSOC);
    $newsHtml = $rows ? implode('', array_map($item, $rows)) : '<p>There is no news yet.</p>';
}

cms_render_template(cms_theme_layout('productpage.twig', $theme), [
    'page_title' => $product['title'],
    'content'    => '<span class="css_news_header">LATEST NEWS<br><br></span>' . $newsHtml,
    'banner'     => cms_root_path() . '/images/' . $product['banner'],
]);
