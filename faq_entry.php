<?php
// PERFORMANCE: serve anonymous visitors from the full-page cache instead of
// re-rendering this page on every request (require_once, so entry points that
// include this file after index.php already started the cache are unaffected).
require_once __DIR__ . '/public_cache_bootstrap.php';
require_once __DIR__.'/cms/template_engine.php';
require_once __DIR__.'/cms/db.php';
require_once __DIR__.'/cms/faq_pages.php';

// One answer: area=faq&id=<catid1>,<catid2>,<faqid1>,<faqid2>. The answer's own
// id is the last pair; anything else shows the question list instead.
$parts = array_map('intval', explode(',', preg_replace('/[^0-9,]/', '', (string)($_GET['id'] ?? ''))));
$row = false;
if (count($parts) === 4 || count($parts) === 2) {
    list($faq1, $faq2) = array_slice($parts, -2);
    $db = cms_get_db();
    $stmt = $db->prepare('SELECT f.*,c.name AS catname FROM faq_content f LEFT JOIN faq_categories c ON c.id1=f.catid1 AND c.id2=f.catid2 WHERE f.faqid1=? AND f.faqid2=?');
    $stmt->execute([$faq1, $faq2]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
}
if (!$row) {
    // Several 2005 cafe answers were never archived: show their category.
    $_GET['id'] = (string)$parts[0];
    include __DIR__ . '/faq.php';
    exit;
}
$db->prepare('UPDATE faq_content SET views=views+1 WHERE faqid1=? AND faqid2=?')->execute([$faq1, $faq2]);

$theme = cms_get_current_theme();
$support = cms_faq_from_support();
$modified = cms_faq_modified($row);

$content = '<div class="sitePage faqPage">' . "\n" . cms_faq_heading()
    . '<div class="narrower">' . "\n"
    . '<h3>' . htmlspecialchars(cms_faq_category_label((string)$row['catname'])) . "</h3>\n"
    . '<ul><li><em><strong>' . htmlspecialchars($row['title']) . "</strong></em></li></ul>\n"
    // Answers written in the admin editor already come in paragraphs.
    . (preg_match('/^\s*<(p|div|table)\b/i', $row['body']) ? $row['body'] : '<p>' . $row['body'] . '</p>') . "\n";
if ($modified !== '') {
    $content .= '<p style="font-size: 10px;"><i>modified on ' . $modified . "</i><br></p>\n";
}
$content .= "<ul>\n";
if ($support) {
    $content .= '<li><a href="index.php?area=support">Return to Support</a></li>' . "\n";
}
if (isset($_GET['return'])) {
    $sec = preg_replace('/[^a-zA-Z0-9_]/', '', $_GET['return']);
    $content .= '<li><a href="index.php?area=faq&amp;section=' . $sec . '">Return to ' . htmlspecialchars(ucfirst($sec)) . " FAQ</a></li>\n";
}
$content .= '<li><a href="index.php?area=faq' . ($support ? '&amp;support=yes' : '') . '">Return to  FAQ</a></li>' . "\n</ul>\n</div>\n</div>\n";
if (strpos($content, 'endverbatim') === false) {
    $content = '{% verbatim %}' . $content . '{% endverbatim %}';
}

cms_render_template_theme(cms_theme_layout('default.twig', $theme), $theme, [
    'page_title' => 'FAQ',
    'content'    => $content,
]);
