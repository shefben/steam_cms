<?php
/**
 * The tabs on the 2007_v2 front page (Top Sellers / Top Rated / New releases) as archived on
 * 9 October 2007 (archived_steampowered/2007/v2/index.html), and the block that shows them.
 * Replaces the placeholder tabs of install_storefront.sql; tabs somebody changed stay.
 *
 * Run after the store products are installed: games the store does not know are left out.
 *     php sql/install_storefront_tabs.php
 */
if (!isset($pdo) || !($pdo instanceof PDO)) {
    require_once __DIR__ . '/../cms/db.php';
    $pdo = cms_get_db();
}
$tabs = [
    'Top Sellers'  => [240, 10, 3480, 10000, 7670, 9340, 4500],
    'Top Rated'    => [7670, 220, 3900, 4760, 70, 2310, 4560, 2620],
    'New releases' => [7260, 6270, 3483, 2690, 9340, 7250, 4500, 3260],
];
$now = $pdo->query("SELECT GROUP_CONCAT(CONCAT(t.title, ':', g.appid) ORDER BY t.ord, g.ord) FROM storefront_tabs t JOIN storefront_tab_games g ON g.tab_id=t.id WHERE t.theme='2007_v2'")->fetchColumn();
if (in_array($now, [null, false, '', 'Top Sellers:1200,Top Sellers:6980,Top Rated:9340'], true)) {
    $pdo->exec("DELETE g FROM storefront_tab_games g JOIN storefront_tabs t ON t.id=g.tab_id WHERE t.theme='2007_v2'");
    $pdo->exec("DELETE FROM storefront_tabs WHERE theme='2007_v2'");
    $addTab  = $pdo->prepare("INSERT INTO storefront_tabs(theme,title,ord) VALUES('2007_v2',?,?)");
    $addGame = $pdo->prepare("INSERT INTO storefront_tab_games(tab_id,appid,image_path,ord) SELECT ?,appid,'',? FROM store_apps WHERE appid=?");
    $ord = 0;
    foreach ($tabs as $title => $games) {
        $addTab->execute([$title, ++$ord]);
        $id = (int)$pdo->lastInsertId();
        foreach ($games as $n => $appid) $addGame->execute([$id, $n + 1, $appid]);
    }
}
if (!$pdo->query("SELECT COUNT(*) FROM storefront_capsule_items WHERE theme='2007_v2' AND type='tabbed'")->fetchColumn()) {
    $pdo->exec("INSERT INTO storefront_capsule_items(theme,type,appid,image_path,price,title,content,ord) VALUES('2007_v2','tabbed',NULL,'',NULL,NULL,NULL,6)");
}
