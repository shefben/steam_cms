<?php
require_once 'admin_header.php';
require_once __DIR__ . '/../admin_search.php';

$q = is_string($_GET['q'] ?? null) ? trim(mb_scrub($_GET['q'], 'UTF-8')) : '';
$results = $q !== '' ? cms_admin_search($q) : [];
?>
<h2>Search Results</h2>
<p class="page-description" style="color:#666;margin-bottom:15px;">Pages and content that you may open.</p>
<?php if ($q === ''): ?>
<p>Enter a search term above.</p>
<?php else: ?>
<p>Results for "<strong><?= htmlspecialchars($q) ?></strong>"</p>
<?php foreach ($results as $heading => $items): ?>
    <h3><?= htmlspecialchars($heading) ?></h3>
    <ul>
    <?php foreach ($items as [$title, $url, $text]): ?>
        <li><a href="<?= htmlspecialchars($url) ?>"><?= htmlspecialchars($title !== '' ? $title : 'Open') ?></a> <?= htmlspecialchars($text) ?></li>
    <?php endforeach; ?>
    </ul>
<?php endforeach; ?>
<?php if (!$results): ?><p>Nothing found.</p><?php endif; ?>
<?php endif; ?>
<?php include 'admin_footer.php'; ?>
