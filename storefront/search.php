
<?php
require_once __DIR__.'/../cms/template_engine.php';
require_once __DIR__.'/../cms/db.php';

// ------------------ DB Connection ------------------
$db = cms_get_db();

// ------------------ Input Handling -----------------
$term       = trim($_GET['term'] ?? '');
$type       = $_GET['type'] ?? '';
$category   = $_GET['category'] ?? '';
$developer  = trim($_GET['developer'] ?? '');
// store_apps carries a developer column but no publisher one; a publisher
// filter has to reach the publishers table through game_details, which is
// where the imported storefront keeps the attribution.
$publisher  = trim($_GET['publisher'] ?? '');
$price      = $_GET['price'] ?? '';
$order      = $_GET['order'] ?? '';
$sort_by    = $_GET['sort_by'] ?? 'Name';
$sort_last  = $_GET['sort_last'] ?? $sort_by;
$sort_order = strtoupper($_GET['sort_order'] ?? 'ASC') === 'DESC' ? 'DESC' : 'ASC';
$browse     = $_GET['browse'] ?? '0';
$lang       = $_GET['l'] ?? 'english';
$s          = $_GET['s'] ?? '';
$i          = $_GET['i'] ?? '';
$a          = $_GET['a'] ?? '';

// Loading `?area=search` should show only the search form.  Treat a request
// as a search/browse only when it includes one of the storefront's actual
// criteria; routing and legacy language/session parameters do not qualify.
$search_request_keys = ['term', 'type', 'category', 'developer', 'publisher', 'price', 'order', 'browse'];
$has_search_request = false;
foreach ($search_request_keys as $key) {
  if (array_key_exists($key, $_GET)) {
    $has_search_request = true;
    break;
  }
}

// Build canonical URL for links
function build_url(array $params){
    $order = [
        'area','term','type','category','developer','publisher','price','order',
        'sort_by','sort_last','sort_order','browse','l','s','i','a'
    ];
    $out = [];
    foreach ($order as $k) {
        $out[$k] = $params[$k] ?? '';
    }
    return 'index.php?' . http_build_query($out, '', '&');
}

$base_params = [
    'area'       => 'search',
    'term'       => $term,
    'type'       => $type,
    'category'   => $category,
    'developer'  => $developer,
    'publisher'  => $publisher,
    'price'      => $price,
    'order'      => $order,
    'sort_by'    => $sort_by,
    'sort_last'  => $sort_last,
    'sort_order' => $sort_order,
    'browse'     => $browse,
    'l'          => $lang,
    's'          => $s,
    'i'          => $i,
    'a'          => $a
];

// ------------------ Query Builder ------------------
require_once __DIR__ . '/../cms/storefront_home.php';
// Only apps on the store in the theme's era (store_apps.store_since).
$where = [cms_store_era_where()];
$params = [];
if($term !== ''){ $where[] = 'a.name LIKE ?'; $params[] = "%$term%"; }
if($developer !== ''){ $where[] = 'a.developer=?'; $params[] = $developer; }
if($publisher !== ''){
  $where[] = 'a.appid IN (SELECT d.app_id FROM game_details d JOIN publishers p ON p.id = d.publisher_id WHERE p.name = ?)';
  $params[] = $publisher;
}
if($category !== ''){ $where[] = 'a.appid IN (SELECT appid FROM app_categories WHERE category_id=?)'; $params[] = (int)$category; }
if($price !== ''){
  if(strpos($price, ',') !== false){
    [$min, $max] = array_map('floatval', explode(',', $price, 2));
    $where[] = 'a.price BETWEEN ? AND ?';
    $params[] = $min;
    $params[] = $max;
  } elseif(strpos($price,'-')!==false){
    list($min,$max)=array_map('intval',explode('-', $price,2));
    $where[]='a.price BETWEEN ? AND ?';
    $params[]=$min/100;
    $params[]=$max/100;
  } else {
    $where[]='a.price <= ?';
    $params[]=(int)$price/100;
  }
}

$sort_map = ['Name'=>'a.name','Developer'=>'a.developer','Price'=>'a.price','Metascore'=>'a.metacritic','Type'=>'is_mod'];
$sort_col = $sort_map[$sort_by] ?? 'a.name';

$sql = 'SELECT a.*, GROUP_CONCAT(sc.name ORDER BY sc.ord SEPARATOR ", ") as cats, '
   .'MAX(CASE WHEN ac.category_id IN (6, 7) THEN 1 ELSE 0 END) as is_mod '
      .'FROM store_apps a '
      .'LEFT JOIN app_categories ac ON a.appid=ac.appid '
      .'LEFT JOIN store_categories sc ON ac.category_id=sc.id';
if($where) $sql .= ' WHERE '.implode(' AND ', $where);
$sql .= ' GROUP BY a.appid ORDER BY '.$sort_col.' '.$sort_order;

$apps = [];
if ($has_search_request) {
  $stmt = $db->prepare($sql);
  $stmt->execute($params);
 $apps = $stmt->fetchAll(PDO::FETCH_ASSOC);

 $baseUrl = rtrim(cms_base_url(), '/') . '/';
 foreach ($apps as &$app) {
  $appid = (int)$app['appid'];
  $candidates = [
   ['file' => __DIR__ . "/../Images/gfx/apps/$appid/capsule_sm_120.jpg", 'url' => "Images/gfx/apps/$appid/capsule_sm_120.jpg"],
   ['file' => __DIR__ . "/../Images/gfx/apps/$appid/capsule_sm.jpg", 'url' => "Images/gfx/apps/$appid/capsule_sm.jpg"],
   ['file' => __DIR__ . "/../themes/2006_v2/storefront/images/gfx/apps/$appid/capsule_sm_120.jpg", 'url' => "themes/2006_v2/storefront/images/gfx/apps/$appid/capsule_sm_120.jpg"],
   ['file' => __DIR__ . "/../themes/2006_v2/storefront/images/gfx/apps/$appid/capsule_sm.jpg", 'url' => "themes/2006_v2/storefront/images/gfx/apps/$appid/capsule_sm.jpg"],
   ['file' => __DIR__ . "/../archived_steampowered/2006/v2/gfx/apps/$appid/capsule_sm.jpg", 'url' => "archived_steampowered/2006/v2/gfx/apps/$appid/capsule_sm.jpg"],
  ];
  $app['capsule_url'] = $baseUrl . 'themes/2006_v1/images/apps/placeholder.gif';
  foreach ($candidates as $candidate) {
   if (is_file($candidate['file'])) {
    $app['capsule_url'] = $baseUrl . $candidate['url'];
    break;
   }
  }
 }
 unset($app);
}

// Get category name for browse mode
$category_name = '';
if ($browse == '1' && $category !== '') {
    $cat_stmt = $db->prepare('SELECT name FROM store_categories WHERE id = ?');
    $cat_stmt->execute([(int)$category]);
    $category_result = $cat_stmt->fetch(PDO::FETCH_ASSOC);
    if ($category_result) {
        $category_name = $category_result['name'];

    }
}
// Debug: uncomment next line to see values
// error_log("DEBUG: browse='$browse', category='$category', category_name='$category_name'");

// Dropdown values - use cached versions
// Only developers / publishers with a released game on the store in this era.
require_once __DIR__ . '/../cms/storefront_home.php';
$developers = cms_store_era_developers();
$categories = cms_get_cached_categories();
$prices = [
  ''       => '-',
  '0,0'    => 'Free',
  '1,10'   => '$1 - $10',
  '10,20'  => '$10 - $20',
  '20,30'  => '$20 - $30',
  '30,40'  => '$30 - $40'
];

$browsePrice = $_GET['price'] ?? '';

function sort_link($label,$col,$params,$current,$order){
    $params['sort_by'] = $col;
    $params['sort_last'] = $col;
    $params['sort_order'] = ($current==$col && $order==='ASC') ? 'DESC' : 'ASC';
    $arrow = '';
    if($current==$col){
        $arrow = $order==='ASC' ? ' <font face="Wingdings 3" style="font-family: Wingdings 3; font-size: 9px;">&#112;</font>'
                                : ' <font face="Wingdings 3" style="font-family: Wingdings 3; font-size: 9px;">&#113;</font>';
    }
    return '<a href="'.htmlspecialchars(build_url($params)).'" class="header_link_user_admin"><strong>'.$label.'</strong>'.$arrow.'</a>';
}

$theme = cms_get_setting('theme','2005_v2');
$links = cms_store_sidebar_links();
$page  = cms_get_store_page('search');

// ?advanced=1 renders the 2009 advanced search form, for themes that ship it.
if (!empty($_GET['advanced'])) {
    $advanced_tpl = null;
    foreach (['layout', 'layouts'] as $dir) {
        $candidate = CMS_ROOT . "/themes/$theme/storefront/$dir/search_advanced.twig";
        if (is_file($candidate)) {
            $advanced_tpl = $candidate;
            break;
        }
    }
    if ($advanced_tpl) {
        $publishers = cms_store_era_publishers();
        if (!$publishers) {
            $publishers = array_column(cms_store_era_developers(), 'name');
        }
        // Steam's 2009 genre list was a fixed set, not a per-catalog lookup.
        $genres = ['Action','Adventure','Strategy','Massively Multiplayer','RPG','Casual','Indie','Racing','Sports','Simulation'];

        cms_render_template($advanced_tpl, [
            'developers'   => $developers,
            'publishers'   => $publishers,
            'categories'   => $categories,
            'genres'       => $genres,
            'search'       => [
                'term'       => $_GET['term'] ?? '',
                'category1'  => (string)($_GET['category1'] ?? ''),
                'category2'  => (string)($_GET['category2'] ?? ''),
                'developer'  => $developer,
                'publisher'  => $_GET['publisher'] ?? '',
                'genre'      => $_GET['genre'] ?? '',
                'priceLow'   => $_GET['priceLow'] ?? '',
                'priceHigh'  => $_GET['priceHigh'] ?? '',
            ],
            'links'        => $links,
            'page_title'   => 'Advanced search',
            'theme_subdir' => 'storefront',
        ]);
        exit;
    }
}

// Filtered search URLs historically include browse=1, but remain Search pages.
$page['title'] = 'Search';

// Create sort link function for Twig
function sort_link_func($label,$col,$base_params,$current,$order){
    $params = $base_params;
    $params['sort_by'] = $col;
    $params['sort_last'] = $col;
    $params['sort_order'] = ($current==$col && $order==='ASC') ? 'DESC' : 'ASC';
    return 'search.php?' . http_build_query($params, '', '&');
}

// Determine layout based on theme
$layout = 'default.twig';
if (in_array($theme, ['2005_v2', '2006_v1', '2006_v2'], true)) {
    $layout = 'search.twig';
}
$tpl = cms_theme_layout($layout, $theme, 'storefront');
// Create sort links
$sort_links = [];
foreach (['Name', 'Metascore', 'Type', 'Price'] as $col) {
    $params = $base_params;
    $params['sort_by'] = $col;
    $params['sort_last'] = $col;
    $params['sort_order'] = ($sort_by === $col && $sort_order === 'ASC') ? 'DESC' : 'ASC';
  $sort_links[strtolower($col)] = 'index.php?' . http_build_query($params, '', '&');
}

cms_render_template($tpl, [
    'base_params'   => $base_params,
    'developers'    => $developers,
    'categories'    => $categories,
    'prices'        => $prices,
    'browse_price'  => $prices[$browsePrice],
    'apps'          => $apps,
    'owned_appids'  => cms_get_owned_appids(),
    'term'          => $term,
    'developer'     => $developer,
    'category'      => $category,
    'price'         => $price,
    'sort_by'       => $sort_by,
    'sort_last'     => $sort_last,
    'sort_order'    => $sort_order,
    'sort_links'    => $sort_links,
    'links'         => $links,
    'lang'          => $lang,
    's'             => $s,
    'i'             => $i,
    'a'             => $a,
    'page'          => $page,
    'page_title'    => $page['title'],
    'theme_subdir'  => 'storefront',
  'browse'             => $browse,
  'category_name'      => $category_name,
 'has_search_request' => $has_search_request,
 'theme_css_scope' => 'root'
]);
