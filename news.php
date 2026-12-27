<?php
// PERFORMANCE: serve anonymous visitors from the full-page cache instead of
// re-rendering this page on every request (require_once, so entry points that
// include this file after index.php already started the cache are unaffected).
require_once __DIR__ . '/public_cache_bootstrap.php';
require_once __DIR__ . '/cms/template_engine.php';
$page_title = cms_get_setting('steam_news_page_title', 'Steam News');
$db = cms_get_db();
$theme = cms_get_setting('theme', '2004');
$sidebar_themes = ['2006_v1', '2006_v2', '2007_v1', '2007_v2'];

// Store-era themes (2009 v4, 2010+ v5) draw the archived news page of their
// era from article data: layouts/store_news.twig, see cms/store_news.php.
$store_news_tpl = __DIR__ . "/themes/$theme/layouts/store_news.twig";
if (is_file($store_news_tpl)) {
    require_once __DIR__ . '/cms/store_news.php';
    cms_render_template($store_news_tpl, cms_store_news_page($_GET) + ['page_title' => $page_title]);
    return;
}

if (in_array($theme, $sidebar_themes, true)) {
    $content = '';
    if (isset($_GET['news']) || isset($_GET['id'])) {
        $id = isset($_GET['news']) ? (int)$_GET['news'] : (int)$_GET['id'];
        $is_archive = (isset($_GET['archive']) && $_GET['archive'] === 'yes');
        $stmt = $db->prepare('SELECT * FROM news WHERE id=? AND (status IN ("published","final") OR (status="scheduled" AND publish_at <= ?))');
        $stmt->execute([$id, time()]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($row) {
            $db->prepare('UPDATE news SET views=views+1 WHERE id=?')->execute([$id]);
            $title = htmlspecialchars($row['title']);
            $date = htmlspecialchars(is_numeric($row['publish_date']) ? date('F j, Y, g:i a', (int)$row['publish_date']) : (string)$row['publish_date']);
            $author = htmlspecialchars($row['author']);
            $self_link = cms_news_url($id, $is_archive);
            // The heading is inside the link, as archived: it keeps its own color once the link was visited.
            $content .= "<a href='$self_link' style='text-decoration: none;'><h1 style='line-height: 15px;'>$title</h1></a>";
            $content .= "<h2>$date - $author</h2><hr>";
            $content .= '<p>' . cms_replace_base_urls((string)$row['content']) . '</p>';
            $content .= '<p><a href="index.php?area=news" style="text-decoration: none;"><i>return to news page</i></a></p>';
        } else {
            $content .= '<p>That news item could not be found in the database.</p>';
        }
    }
    $tpl = cms_theme_layout('default_with_sidebar.twig', $theme);
    cms_render_template($tpl, [
        'content'    => $content,
        'page_title' => $page_title,
    ]);
    return;
}

$content = '<h1>STEAM NEWS</h1>';
if (isset($_GET['news']) || isset($_GET['id'])) {
    $id = isset($_GET['news']) ? (int)$_GET['news'] : (int)$_GET['id'];
    $is_archive = (isset($_GET['archive']) && $_GET['archive'] === 'yes');
    $stmt = $db->prepare('SELECT * FROM news WHERE id=? AND (status IN ("published","final") OR (status="scheduled" AND publish_at <= ?))');
    $stmt->execute([$id, time()]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    $content .= '<h2>VALVE <em>NEWS</em></h2><img src="./images/Graphic_box.jpg" height="6" width="24" alt=""><br><br><div class="narrower">';
    if ($row) {
        $db->prepare('UPDATE news SET views=views+1 WHERE id=?')->execute([$id]);
        $title = htmlspecialchars($row['title']);
        $date = htmlspecialchars(is_numeric($row['publish_date']) ? date('F j, Y, g:i a', (int)$row['publish_date']) : (string)$row['publish_date']);
        $author = htmlspecialchars($row['author']);
        $self_link = cms_news_url($id, $is_archive);
        $content .= "<p><h3><a href='$self_link' style='text-decoration: none; color: #BFBA50;'>$title</a></h3>";
        $content .= "<span style='font-size: 9px;'>$date &middot; $author<table width='100%' cellpadding='0' cellspacing='0'><tr><td height='1' width='100%' bgcolor='#808080'></td></tr><tr><td height='10' width='100%'></td></tr></table></span>";
        $content .= $row['content'];
        $content .= '<div><br>&nbsp;</div><br></p>';
    } else {
        $content .= '<p>That news item could not be found in the database.</p>';
    }
    $content .= '<ul><li> <a href="index.php?area=news" style="text-decoration: none;"><i>return to news page</i></a></ul>';
    $content .= '</div>';
} else {
    $content .= '<h2>LATEST <em>VALVE NEWS</em> &nbsp; <a href="/rss.xml" title="RSS format news feed"><img border="0" width="27" height="13" align="absmiddle" src="./images/RSS.gif"></a></h2><img src="./images/Graphic_box.jpg" height="6" width="24" alt=""><br><br><div class="narrower">';
    // Render the latest news articles directly rather than passing a Twig tag
    // string. This avoids the output being escaped and ensures HTML within
    // articles is rendered.
    $content .= cms_render_news('full_article', 10);
    $content .= '<p align="center"><a href="news_archive.php" style="text-decoration: none;"><i>view the news archives</i></a> &middot; <a href="rss.xml" style="text-decoration: none;"><i>rss news feed</i></a></p>';
    $content .= '</div>';
}
// The product banner layout (productpage.twig) belongs to productnews.php only.
$tpl = cms_theme_layout('default.twig', $theme);
cms_render_template($tpl, [
    'content'    => $content,
    'page_title' => $page_title,
]);
