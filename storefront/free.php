<?php
declare(strict_types=1);

require_once __DIR__ . '/../cms/template_engine.php';
require_once __DIR__ . '/../cms/db.php';

require_once __DIR__ . '/../cms/storefront_home.php'; // cms_store_era_where()
$db = cms_get_db();
$cms_era = cms_store_era_where();
$tabMap = ['demos' => 'demo', 'videos' => 'video', 'mods' => 'mod'];
$activeTab = isset($tabMap[$_GET['tab'] ?? '']) ? (string) $_GET['tab'] : 'demos';
$contentType = $tabMap[$activeTab];
$requestedSort = (string) ($_GET['sort_by'] ?? 'Name');
$sortBy = in_array($requestedSort, ['Name', 'Type'], true) ? $requestedSort : 'Name';
$sortOrder = strtoupper((string) ($_GET['sort_order'] ?? 'ASC')) === 'DESC' ? 'DESC' : 'ASC';
$sortColumn = $sortBy === 'Type' ? 'mod_engine' : 'name';

$stmt = $db->prepare(
    "SELECT a.appid as id,
            CASE
                WHEN c_mod2.category_id IS NOT NULL THEN 'mod'
                WHEN c_mod1.category_id IS NOT NULL THEN 'mod'
                WHEN c_demo.category_id IS NOT NULL THEN 'demo'
                WHEN a.trailer_url IS NOT NULL AND a.trailer_url <> '' THEN 'video'
                ELSE 'game'
            END as content_type,
            a.appid,
            a.name,
            a.developer,
            a.main_image as capsule_image,
            CASE 
                WHEN c_mod2.category_id IS NOT NULL THEN 'hl2'
                WHEN c_mod1.category_id IS NOT NULL THEN 'hl1'
                ELSE 'hl1'
            END as mod_engine,
            0 as ord
    FROM store_apps a
    LEFT JOIN app_categories c_demo ON a.appid = c_demo.appid AND c_demo.category_id = 10
    LEFT JOIN app_categories c_mod1 ON a.appid = c_mod1.appid AND c_mod1.category_id = 7
    LEFT JOIN app_categories c_mod2 ON a.appid = c_mod2.appid AND c_mod2.category_id = 6
    WHERE a.price <= 0.00 AND a.release_state = 'released' AND {$cms_era}
    HAVING content_type = :content_type
    ORDER BY {$sortColumn} {$sortOrder}, a.appid ASC"
);
// Each tab lists only its own kind. $contentType was derived from the tab but
// never applied, so all three tabs returned the same unfiltered list.
$stmt->bindValue(':content_type', $contentType);
$stmt->execute();
$items = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Pick the list artwork per row. The 120x45 capsule_sm_120.jpg is what this
// table is sized for; store_apps.main_image names a screenshot thumbnail and
// is only the fallback for the handful of apps with no capsule. Both live under
// the shared root images folder, so the template emits a bare gfx/apps path and
// lets the asset pipeline resolve it.
$cms_app_art_root = dirname(__DIR__) . '/images/gfx/apps/';
foreach ($items as &$cms_item) {
    $appid = (string) ($cms_item['appid'] ?? '');
    $main  = (string) ($cms_item['capsule_image'] ?? '');
    if ($appid !== '' && is_file($cms_app_art_root . $appid . '/capsule_sm_120.jpg')) {
        $cms_item['capsule_path'] = 'gfx/apps/' . $appid . '/capsule_sm_120.jpg';
    } elseif ($appid !== '' && $main !== '' && is_file($cms_app_art_root . $appid . '/' . $main)) {
        $cms_item['capsule_path'] = 'gfx/apps/' . $appid . '/' . $main;
    } else {
        $cms_item['capsule_path'] = 'blank.gif';
    }
}
unset($cms_item);

$continuity = [];
foreach (['l', 's', 'i', 'a'] as $key) {
    if (isset($_GET[$key]) && $_GET[$key] !== '') {
        $continuity[$key] = (string) $_GET[$key];
    }
}

$tabUrls = [];
foreach (array_keys($tabMap) as $tab) {
    $tabUrls[$tab] = 'index.php?' . http_build_query(
        array_merge(['area' => 'free', 'tab' => $tab], $continuity),
        '',
        '&'
    );
}

$sortUrls = [];
foreach (['Name', 'Type'] as $column) {
    $nextOrder = $sortBy === $column && $sortOrder === 'ASC' ? 'DESC' : 'ASC';
    $query = [
        'area' => 'free',
        'tab' => $activeTab,
        'sort_by' => $column,
        'sort_last' => $sortBy,
        'sort_order' => $nextOrder,
    ];
    $sortUrls[$column] = 'index.php?' . http_build_query(
        array_merge($query, $continuity),
        '',
        '&'
    );
}

$latestStmt = $db->query(
    "SELECT 
        CASE 
            WHEN c_mod2.category_id IS NOT NULL THEN 'mod'
            WHEN c_mod1.category_id IS NOT NULL THEN 'mod'
            WHEN c_demo.category_id IS NOT NULL THEN 'demo'
            ELSE 'game'
        END as content_type,
        a.appid, a.name, a.developer, a.main_image as capsule_image,
        NULL as mod_engine, a.release_date as published_on
    FROM store_apps a
    LEFT JOIN app_categories c_demo ON a.appid = c_demo.appid AND c_demo.category_id = 10
    LEFT JOIN app_categories c_mod1 ON a.appid = c_mod1.appid AND c_mod1.category_id = 7
    LEFT JOIN app_categories c_mod2 ON a.appid = c_mod2.appid AND c_mod2.category_id = 6
    WHERE a.price <= 0.00 AND a.release_state = 'released' AND a.release_date IS NOT NULL AND {$cms_era}
    ORDER BY a.release_date DESC
    LIMIT 10"
);
$latestItems = $latestStmt->fetchAll(PDO::FETCH_ASSOC);

// Right-hand column highlights. This was previously left as an empty array, so
// latest_video and latest_mod were always null and the template skipped both
// sections entirely. A kind with no rows yet still yields null, which the
// template handles.
$featuredStmt = $db->prepare(
    "SELECT a.appid, a.name, a.developer, a.main_image, a.release_date,
            CASE
                WHEN c_mod2.category_id IS NOT NULL THEN 'mod'
                WHEN c_mod1.category_id IS NOT NULL THEN 'mod'
                WHEN a.trailer_url IS NOT NULL AND a.trailer_url <> '' THEN 'video'
                ELSE 'game'
            END as content_type
     FROM store_apps a
     LEFT JOIN app_categories c_mod1 ON a.appid = c_mod1.appid AND c_mod1.category_id = 7
     LEFT JOIN app_categories c_mod2 ON a.appid = c_mod2.appid AND c_mod2.category_id = 6
     WHERE a.price <= 0.00 AND a.release_state = 'released' AND {$cms_era}
     HAVING content_type = :content_type
     ORDER BY a.release_date DESC, a.appid DESC
     LIMIT 1"
);

$featuredItems = [];
foreach (['latest_video' => 'video', 'latest_mod' => 'mod'] as $slot => $kind) {
    $featuredStmt->bindValue(':content_type', $kind);
    $featuredStmt->execute();
    $row = $featuredStmt->fetch(PDO::FETCH_ASSOC);
    if ($row === false) {
        continue;
    }
    $appid = (string) $row['appid'];
    $main  = (string) ($row['main_image'] ?? '');
    // Same art rules as the list: the shared root images folder, capsule first.
    if (is_file($cms_app_art_root . $appid . '/capsule_sm.jpg')) {
        $row['capsule_path'] = 'gfx/apps/' . $appid . '/capsule_sm.jpg';
    } elseif (is_file($cms_app_art_root . $appid . '/capsule_sm_120.jpg')) {
        $row['capsule_path'] = 'gfx/apps/' . $appid . '/capsule_sm_120.jpg';
    } elseif ($main !== '' && is_file($cms_app_art_root . $appid . '/' . $main)) {
        $row['capsule_path'] = 'gfx/apps/' . $appid . '/' . $main;
    } else {
        $row['capsule_path'] = 'blank.gif';
    }
    $featuredItems[$slot] = $row;
}

$theme = cms_get_setting('theme', '2005_v2');
if (in_array($theme, ['2006_v2', '2007_v1', '2007_v2'], true)) {
    $tpl = dirname(__DIR__) . '/themes/2006_v2/storefront/layout/free.twig';
} else {
    $tpl = cms_theme_layout('free.twig', $theme, 'storefront');
}

cms_render_template($tpl, [
    'active_tab' => $activeTab,
    'items' => $items,
    'latest_items' => $latestItems,
    'latest_video' => $featuredItems['latest_video'] ?? null,
    'latest_mod' => $featuredItems['latest_mod'] ?? null,
    'tab_urls' => $tabUrls,
    'sort_urls' => $sortUrls,
    'sort_by' => $sortBy,
    'sort_order' => $sortOrder,
    'links' => cms_store_sidebar_links(),
    'page_title' => 'Steam - Free ' . ucfirst($activeTab),
    'theme_subdir' => 'storefront',
]);
