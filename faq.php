<?php
// PERFORMANCE: serve anonymous visitors from the full-page cache instead of
// re-rendering this page on every request (require_once, so entry points that
// include this file after index.php already started the cache are unaffected).
require_once __DIR__ . '/public_cache_bootstrap.php';
require_once __DIR__.'/cms/template_engine.php';
require_once __DIR__.'/cms/db.php';

$theme = cms_get_setting('theme', '2004');
$page_title = 'faq';

ob_start();
?>
<div class="narrower">
<?php
$db = cms_get_db();
$cats = $db->query('SELECT * FROM faq_categories WHERE hidden=0 ORDER BY name')->fetchAll(PDO::FETCH_ASSOC);
$cat_order = cms_get_setting('faq_cat_order','');
$cat_order = $cat_order !== '' ? explode(',', $cat_order) : [];
usort($cats,function($a,$b) use($cat_order){
    $ia = array_search($a['id1'].','.$a['id2'],$cat_order);
    $ib = array_search($b['id1'].','.$b['id2'],$cat_order);
    if($ia===false) $ia = PHP_INT_MAX;
    if($ib===false) $ib = PHP_INT_MAX;
    return $ia <=> $ib;
});
// The 2003-2005 site linked one category at a time, either by keyword
// (area=faq&section=basics) or by the category's first id (area=faq&id=1050915492).
// Show just that category; an unknown one falls back to the full list.
$sectionAliases = ['basics' => 'STEAM BASICS', 'support' => 'TECHNICAL SUPPORT',
    'business' => 'BUSINESS QUESTIONS', 'cybercafe' => 'CAFE QUESTIONS', 'cafe' => 'CAFE QUESTIONS'];
$want = null;
if (isset($_GET['section']) && $_GET['section'] !== '') {
    $want = strtoupper(trim($sectionAliases[strtolower((string)$_GET['section'])] ?? (string)$_GET['section']));
} elseif (isset($_GET['id']) && ctype_digit((string)$_GET['id'])) {
    $want = (string)$_GET['id'];
}
if ($want !== null) {
    $only = array_values(array_filter($cats, function ($c) use ($want) {
        // Category names may carry a trailing digit (e.g. "BUSINESS QUESTIONS1").
        return (string)$c['id1'] === $want || rtrim(strtoupper($c['name']), '0123456789') === $want;
    }));
    if ($only) {
        $cats = $only;
    }
}
$faqs = $db->query('SELECT * FROM faq_content ORDER BY title')->fetchAll(PDO::FETCH_ASSOC);
$bycat = [];
foreach($faqs as $f){
    $bycat[$f['catid1'].','.$f['catid2']][] = $f;
}
$threshold = 50;
foreach($cats as $c){
    echo '<h3><a href="index.php?area=faq&id='.$c['id1'].'" style="color:#BFBA50;font-family:trebuchet ms,arial narrow,helvetica narrow,verdana,tahoma,helvetica;font-size:14px;font-weight:bold;line-height:18px;margin:0;padding:0;letter-spacing:0.1em;text-decoration: none;">'.htmlspecialchars(strtoupper($c['name'])).'</a></h3>';
    echo '<ul>';
    $key = $c['id1'].','.$c['id2'];
    if(isset($bycat[$key])){
        foreach($bycat[$key] as $f){
            $id = $c['id1'].','.$c['id2'].','.$f['faqid1'].','.$f['faqid2'];
            $icon = ($f['views'] >= $threshold) ? 'img/yellowSquare.gif' : 'img/square2.gif';
            echo '<li style="list-style-image:url('.$icon.');"> <a href="index.php?area=faq&id='.$id.'">'.htmlspecialchars($f['title'])."</a></li>";
        }
    }
    echo '</ul>';
}
?>
</div>
<?php
$content = ob_get_clean();
$tpl = cms_theme_layout('default.twig', $theme);
cms_render_template_theme($tpl, $theme, [
    'page_title' => $page_title,
    'content'    => $content,
]);
