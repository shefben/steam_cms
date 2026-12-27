<?php
// PERFORMANCE: serve anonymous visitors from the full-page cache instead of
// re-rendering this page on every request (require_once, so entry points that
// include this file after index.php already started the cache are unaffected).
require_once __DIR__ . '/public_cache_bootstrap.php';
$page_title = 'Cyber Café Representatives';
require_once __DIR__.'/cms/db.php';
require_once __DIR__.'/cms/cafe_utils.php';
include __DIR__.'/cms/header.php';
$db = cms_get_db();
$page = max(1, (int)($_GET['page'] ?? 1));
$limit = 50;
$offset = ($page - 1) * $limit;
$total = (int)$db->query('SELECT COUNT(*) FROM cafe_representatives')->fetchColumn();
$pages = max(1, (int)ceil($total / $limit));

$entries = $db->query("SELECT * FROM cafe_representatives ORDER BY ord,id LIMIT $limit OFFSET $offset")->fetchAll(PDO::FETCH_ASSOC);

$paginationHtml = cms_cafe_pager('index.php?area=cafe_representatives', $page, $pages);
?>
<div class="content" id="container">
<h1>CYBER CAF&Eacute; REPRESENTATIVES</h1>
<div class="narrower">
<p>Below are the official licensed Valve Cyber Cafe Program representatives listed by world region. Please contact them for assistance.</p><br>
<?php foreach($entries as $e): ?>
<p>
<strong><?php if($e['url']){ ?><a href="<?php echo htmlspecialchars($e['url']); ?>" target="_blank"><?php echo htmlspecialchars($e['website']); ?></a><?php }else{ echo htmlspecialchars($e['website']); } ?></strong><br>
Email: <a href="mailto:<?php echo htmlspecialchars($e['email']); ?>"><?php echo htmlspecialchars($e['rep_name']); ?></a><br>
<?php echo htmlspecialchars($e['address']); ?><br>
<?php echo htmlspecialchars($e['city_province']); ?><br>
<?php echo htmlspecialchars($e['country']); ?>&nbsp;&nbsp;<?php echo htmlspecialchars($e['zip']); ?><br>
Phone: <?php echo htmlspecialchars($e['phone']); ?><br><br>
</p>
<?php endforeach; ?>
<?php echo $paginationHtml; ?>
</div>
</div>
<?php include 'cms/footer.php'; ?>
