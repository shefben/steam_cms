<?php
/**
 * Package page (index.php?area=package&SubId=N).
 *
 * Package data comes from the archived-store tables through cms_store_sub()
 * (cms/store_archive.php); packages created by hand in the admin fall back to
 * their subscriptions row inside that loader.
 */
require_once __DIR__.'/../cms/template_engine.php';
require_once __DIR__.'/../cms/db.php';
require_once __DIR__.'/../cms/store_archive.php';

$subId      = (int)($_GET['SubId'] ?? $_GET['subid'] ?? 0);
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

$sub = cms_store_sub($subId);
if (!$sub) {
    http_response_code(404);
    echo '<p>Package not found.</p>';
    exit;
}

// The 2005-2007 package pages sort their contents table by column.
$apps = $sub['items'];
$sort_key = ['Name' => 'name', 'Developer' => 'developer', 'Price' => 'price_value', 'Metascore' => 'metascore'][$sort_by] ?? 'name';
usort($apps, static function ($a, $b) use ($sort_key, $sort_order) {
    $x = $a[$sort_key] ?? '';
    $y = $b[$sort_key] ?? '';
    $c = is_numeric($x) && is_numeric($y) ? $x <=> $y : strcasecmp((string)$x, (string)$y);
    return $sort_order === 'DESC' ? -$c : $c;
});
$owned_appids = cms_get_owned_appids();

$sort_links = [];
foreach (['Name', 'Developer', 'Metascore', 'Price'] as $column) {
    $params = $base_params;
    $params['sort_by'] = $column;
    $params['sort_last'] = $sort_by;
    $params['sort_order'] = ($sort_by === $column && $sort_order === 'ASC') ? 'DESC' : 'ASC';
    $sort_links[$column] = build_url($params);
}

// names the pre-archive templates were written against
$package = $sub + [
    'price' => $sub['price'],
];

$theme = cms_get_current_theme();
$links = cms_store_sidebar_links();
$tpl_name = 'package.twig';
foreach (['package.twig', 'packagepage.twig'] as $candidate) {   // 2005_v1 names it packagepage
    if (is_file(CMS_ROOT . "/themes/$theme/storefront/layout/$candidate")
        || is_file(CMS_ROOT . "/themes/$theme/storefront/layouts/$candidate")) {
        $tpl_name = $candidate;
        break;
    }
}
$tpl = cms_theme_layout($tpl_name, $theme, 'storefront');
cms_render_template($tpl, [
    'package'    => $package,
    'sub'        => $package,
    'package_header_url' => $sub['header_url'],
    'games'      => $apps,
    'apps'       => $apps,
    'base_params'=> $base_params,
    'sort_by'    => $sort_by,
    'sort_last'  => $sort_last,
    'sort_order' => $sort_order,
    'sort_links' => $sort_links,
    'owned_appids' => $owned_appids,
    'individual_total' => $sub['individual_total_value'] ?? 0,
    'package_savings' => $sub['savings_value'] ?? 0,
    'subId'      => $subId,
    'links'      => $links,
    'page_title' => $sub['title'],
    'theme_subdir'=> 'storefront'
]);
