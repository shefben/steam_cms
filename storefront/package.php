<?php
require_once __DIR__.'/../cms/template_engine.php';
require_once __DIR__.'/../cms/db.php';

$db = cms_get_db();
$subId      = (int)($_GET['SubId'] ?? 0);
$sort_by    = $_GET['sort_by'] ?? 'Name';
$sort_last  = $_GET['sort_last'] ?? $sort_by;
$sort_order = strtoupper($_GET['sort_order'] ?? 'ASC') === 'DESC' ? 'DESC' : 'ASC';

function build_url(array $params){
  $order = ['area','SubId','sort_by','sort_last','sort_order','l','s','i','a'];
    $out = [];
    foreach($order as $k){ $out[$k] = $params[$k] ?? ''; }
    return 'index.php?'.http_build_query($out, '', '&');
}

$base_params = [
    'area'       => 'package',
    'SubId'      => $subId,
  'sort_by'    => $sort_by,
  'sort_last'  => $sort_last,
  'sort_order' => $sort_order,
  'l'          => $_GET['l'] ?? '',
  's'          => $_GET['s'] ?? '',
  'i'          => $_GET['i'] ?? '',
  'a'          => $_GET['a'] ?? ''
];

$pkg = $db->prepare('SELECT * FROM subscriptions WHERE subid=?');
$pkg->execute([$subId]);
$package = $pkg->fetch(PDO::FETCH_ASSOC);
if(!$package){ echo '<p>Package not found.</p>'; exit; }

$sort_map = ['Name'=>'a.name','Developer'=>'a.developer','Price'=>'a.price','Metascore'=>'a.metacritic'];
$sort_col = $sort_map[$sort_by] ?? 'a.name';
$sql = 'SELECT a.* FROM subscription_apps sa JOIN store_apps a ON sa.appid=a.appid WHERE sa.subid=? ORDER BY '.$sort_col.' '.$sort_order;
$stmt = $db->prepare($sql);
$stmt->execute([$subId]);
$apps = $stmt->fetchAll(PDO::FETCH_ASSOC);
$owned_appids = cms_get_owned_appids();

$sort_links = [];
foreach (['Name', 'Developer', 'Metascore', 'Price'] as $column) {
  $params = $base_params;
  $params['sort_by'] = $column;
  $params['sort_last'] = $sort_by;
  $params['sort_order'] = ($sort_by === $column && $sort_order === 'ASC') ? 'DESC' : 'ASC';
  $sort_links[$column] = build_url($params);
}

$individual_total = array_sum(array_map(static fn(array $app): float => (float)$app['price'], $apps));
$package_price = (float)$package['price'];

$theme = cms_get_setting('theme','2005_v2');
$links = cms_store_sidebar_links();
$tpl = cms_theme_layout('package.twig', $theme, 'storefront');
cms_render_template($tpl, [
    'package'    => $package,
    'games'      => $apps,
    'apps'       => $apps,
    'base_params'=> $base_params,
    'sort_by'    => $sort_by,
    'sort_last'  => $sort_last,
  'sort_order' => $sort_order,
  'sort_links' => $sort_links,
  'owned_appids' => $owned_appids,
  'individual_total' => $individual_total,
  'package_savings' => max(0, $individual_total - $package_price),
    'subId'      => $subId,
    'links'      => $links,
    'page_title' => $package['name'],
    'theme_subdir'=> 'storefront'
]);
