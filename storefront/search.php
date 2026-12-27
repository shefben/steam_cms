
<?php
require_once __DIR__.'/../cms/template_engine.php';
require_once __DIR__.'/../cms/db.php';

// ------------------ DB Connection ------------------
$db = cms_get_db();

// ------------------ Input Handling -----------------
$term       = trim($_GET['term'] ?? '');
if (in_array(strtolower($term), ['enter search term', 'search the store'], true)) {
    $term = $_GET['term'] = '';   // the hint text of an untouched search box
}
$type       = $_GET['type'] ?? '';
$category   = $_GET['category'] ?? '';
$developer  = trim($_GET['developer'] ?? '');
// store_apps carries a developer column but no publisher one; a publisher
// filter has to reach the publishers table through game_details, which is
// where the imported storefront keeps the attribution.
$publisher  = trim($_GET['publisher'] ?? '');
$price      = $_GET['price'] ?? '';
// The 2008/2009 advanced form names its category and price fields differently.
if ($category === '' && ctype_digit((string)($_GET['category2'] ?? ''))) {
    $category = $_GET['category2'];
}
$priceLow  = trim((string)($_GET['priceLow'] ?? ''));
$priceHigh = trim((string)($_GET['priceHigh'] ?? ''));
if ($price === '' && (is_numeric($priceLow) || is_numeric($priceHigh))) {
    $price = (is_numeric($priceLow) ? $priceLow : '0') . ',' . (is_numeric($priceHigh) ? $priceHigh : '99999');
}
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
   ['file' => __DIR__ . "/../images/gfx/apps/$appid/capsule_sm_120.jpg", 'url' => "images/gfx/apps/$appid/capsule_sm_120.jpg"],
   ['file' => __DIR__ . "/../images/gfx/apps/$appid/capsule_sm.jpg", 'url' => "images/gfx/apps/$appid/capsule_sm.jpg"],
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
// The browse page's price links are upper limits in cents (1001 = "$10 or less").
$browsePriceLabel = $prices[$browsePrice]
    ?? (['1' => 'Third-party', '999991' => 'All'][$browsePrice]
    ?? (ctype_digit((string)$browsePrice) ? '$' . intdiv((int)$browsePrice, 100) . ' or less' : ''));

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
// Once it is filled in, its criteria go to the results list below.
$advanced_filled = $term . $developer . $publisher . $category . $price
    . trim((string)($_GET['genre'] ?? '')) . trim((string)($_GET['category1'] ?? '')) !== '';
if (!empty($_GET['advanced']) && !$advanced_filled) {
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
    return 'index.php?area=search&' . http_build_query($params, '', '&');
}

// 2008+ (v4 and v5 stores): the theme's own storefront/layout/search.twig, the
// results list of archived_steampowered/2009/holiday_search.html and
// 2010/search.html. Those pages listed the whole catalogue ("All") before any
// criteria, 25 rows a page, every row a product with art, release date,
// Metascore, type icon and (sale) price.
$era_search_tpl = CMS_ROOT . "/themes/$theme/storefront/layout/search.twig";
if ((cms_theme_era_rank($theme) ?? 0) >= 20080 && is_file($era_search_tpl)) {
    $genre     = trim((string)($_GET['genre'] ?? ''));
    $os        = (string)($_GET['os'] ?? '');
    $metascore = (string)($_GET['metascore'] ?? '');
    $kind      = (string)($_GET['category1'] ?? '');
    $w = $where;
    $p = $params;
    if ($genre !== '') {
        $w[] = 'a.appid IN (SELECT x.app_id FROM game_genres x JOIN genres g ON g.id = x.genre_id WHERE g.name = ?)';
        $p[] = $genre;
    }
    if ($os === 'mac' || $os === 'steamplay') {
        $w[] = "a.appid IN (SELECT app_id FROM app_platforms WHERE platform = 'mac')";
    }
    if (preg_match('/^(\d{2})-$/', $metascore, $mm)) {
        $w[] = 'a.metacritic >= ?';
        $p[] = (int)$mm[1];
    }
    // Item type radio / dropdown (archived ids: 998 games, 999 videos, 10 demos, 997 mods).
    if ($kind === '999') {
        $w[] = 'a.appid IN (SELECT trailer_app_id FROM trailers)';
    } elseif ($kind === '10') {
        $w[] = "a.appid IN (SELECT app_id FROM game_related WHERE relation_type = 'demo_of')";
    } elseif ($kind === '997') {
        $w[] = 'a.appid IN (SELECT appid FROM app_categories WHERE category_id IN (6, 7))';
    } elseif ($kind === '998') {
        $w[] = 'a.appid NOT IN (SELECT trailer_app_id FROM trailers)';
        $w[] = "a.appid NOT IN (SELECT app_id FROM game_related WHERE relation_type = 'demo_of')";
    }
    $era_sort = ['Name' => 'name', 'Price' => 'price', 'Metascore' => 'metacritic',
                 'Released' => 'released', 'Type' => 'is_mod'];
    // No sort asked for: newest release first, as the archived "All" list
    // ran, with titles not yet out by the era's end after them.
    $order_sql = isset($_GET['sort_by'], $era_sort[$_GET['sort_by']])
        ? $era_sort[$_GET['sort_by']] . ' ' . $sort_order . ', name'
        : 'released IS NULL, released > ' . $db->quote(cms_sh_era_end()) . ', released DESC, name';
    // The archived catalogue (game_details) carries the release dates the
    // store printed; store_apps only has them for curated rows.
    $stmt = $db->prepare('SELECT * FROM (SELECT a.appid, a.name, a.price, a.metacritic, '
        . 'MAX(COALESCE(d.release_date, a.release_date)) AS released, '
        . 'MAX(CASE WHEN ac.category_id IN (6, 7) THEN 1 ELSE 0 END) AS is_mod '
        . 'FROM store_apps a LEFT JOIN game_details d ON d.app_id = a.appid '
        . 'LEFT JOIN app_categories ac ON a.appid = ac.appid '
        . 'WHERE ' . implode(' AND ', $w) . ' GROUP BY a.appid) t ORDER BY ' . $order_sql);
    $stmt->execute($p);
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $per   = 25;
    $total = count($rows);
    $pages = max(1, (int)ceil($total / $per));
    $pg    = min($pages, max(1, (int)($_GET['page'] ?? 1)));
    $slice = array_slice($rows, ($pg - 1) * $per, $per);
    $results = cms_sh_products(array_map(static fn($r) => ['appid' => (int)$r['appid'], 'url' => ''], $slice));
    foreach ($results as $n => &$r) {
        $r['metascore'] = $slice[$n]['metacritic'] !== null && (int)$slice[$n]['metacritic'] > 0 ? (int)$slice[$n]['metacritic'] : '';
        $r['type'] = $r['is_video'] ? 'vid' : ((int)$slice[$n]['is_mod'] ? 'mod' : 'app');
    }
    unset($r);

    // Query string of the current criteria, for page and sort links.
    $keep = array_filter([
        'area' => 'search', 'term' => $term, 'category1' => $kind, 'os' => $os, 'developer' => $developer,
        'genre' => $genre, 'category' => $category, 'publisher' => $publisher, 'price' => $price,
        'metascore' => $metascore,
    ], static fn($v) => $v !== '');
    $publishers = cms_store_era_publishers();
    $describe = $term !== '' ? $term : ($genre !== '' ? $genre : 'All');

    cms_render_template($era_search_tpl, [
        'results'     => $results,
        'total'       => $total,
        'page_no'     => $pg,
        'pages'       => $pages,
        'first'       => $total ? ($pg - 1) * $per + 1 : 0,
        'last'        => min($total, $pg * $per),
        'query'       => http_build_query($keep, '', '&'),
        'sort_by'     => $_GET['sort_by'] ?? '',
        'sort_order'  => $sort_order,
        'description' => $describe,
        'advanced'    => !empty($_GET['adv']) || $developer !== '' || $genre !== '' || $category !== ''
                         || $publisher !== '' || $price !== '' || $metascore !== '',
        'search'      => ['term' => $term, 'category1' => $kind, 'os' => $os, 'developer' => $developer,
                          'genre' => $genre, 'category' => $category, 'publisher' => $publisher,
                          'price' => $price, 'metascore' => $metascore],
        'developers'  => array_column($developers, 'name'),
        'publishers'  => $publishers,
        'categories'  => $categories,
        'genres'      => ['Action', 'Adventure', 'Strategy', 'RPG', 'Indie', 'Massively Multiplayer', 'Casual',
                          'Family', 'Simulation', 'Racing', 'Sports', 'Free to Play'],
        'links'       => $links,
        'page_title'  => 'Search',
        'theme_subdir' => 'storefront',
    ]);
    exit;
}

// Determine layout based on theme
$layout = 'default.twig';
if (in_array($theme, ['2005_v2', '2006_v1', '2006_v2', '2007_v1', '2007_v2'], true)) {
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
    'browse_price'  => $browsePriceLabel,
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
