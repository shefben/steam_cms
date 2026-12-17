<?php
/**
 * Single Large Capsule (2007+/2008 themes)
 * PHP adaptation of the 2007 capsule_lg.php that loads app data from database
 * Supports up to 12 entries per theme with appid, image_path, description, url
 * Title and price are looked up from store_apps table
 * PHP >= 7.4
 */

declare(strict_types=1);

// Include CMS functions
require_once __DIR__ . '/db.php';

// Helper function for currency formatting
function slc_fmt($v, $mode = 'currency') {
    return $mode === 'currency'
        ? '$' . number_format((float)$v, 2)
        : (string)$v;
}

// Get theme from URL parameter or use default
$theme = $_GET['theme'] ?? cms_get_setting('theme', '2007_v1');

// Get database connection
$db = cms_get_db();

// Load single large capsule data from database
$stmt = $db->prepare('
    SELECT
        slc.id,
        slc.appid,
        slc.image_path,
        slc.description,
        slc.url,
        a.name AS title,
        a.price
    FROM single_large_capsule slc
    LEFT JOIN store_apps a ON slc.appid = a.appid
    WHERE slc.theme = ?
    ORDER BY slc.`order` ASC
    LIMIT 12
');
$stmt->execute([$theme]);
$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

if (empty($rows)) {
    http_response_code(404);
    echo 'No capsule entries found for this theme';
    return;
}

// Build items array
$items = [];
foreach ($rows as $row) {
    // Use the URL from the database, or fallback to game page if appid is set
    $url = $row['url'];
    if (empty($url) && $row['appid']) {
        $url = "index.php?area=game&AppId={$row['appid']}";
    }

    // Build image path - check if it's absolute or relative
    $imgPath = $row['image_path'];
    if ($imgPath && strpos($imgPath, 'http') !== 0 && strpos($imgPath, '/') !== 0) {
        $imgPath = '../' . cms_resolve_capsule_image($imgPath);
    }

    $items[] = [
        'img'   => $imgPath,
        'title' => $row['title'] ?: 'Unknown Game',
        'price' => slc_fmt($row['price'] ?? 0, 'currency'),
        'desc'  => $row['description'] ?? '',
        'url'   => $url ?: '#'
    ];
}

$json = json_encode($items, JSON_THROW_ON_ERROR | JSON_HEX_TAG | JSON_HEX_AMP);
$capsule_title = 'Large Capsule';
require __DIR__ . '/large_capsule_view.php';
