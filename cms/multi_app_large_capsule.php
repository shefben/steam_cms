<?php
/**
 * Multi-App Large Capsule (2006+ themes)
 * PHP adaptation of the 2007 capsule_lg.php that loads app data from store_apps table
 * and multi-app configurations from multicapsule table
 * PHP >= 7.4
 */

declare(strict_types=1);

// Include CMS functions
require_once __DIR__ . '/db.php';

// Helper function for currency formatting
function fmt($v, $mode = 'currency') {
    return $mode === 'currency'
        ? '$' . number_format((float)$v, 2)
        : (string)$v;
}

// Get capsule group ID from URL parameter
$group = $_GET['group'] ?? '';
if (empty($group)) {
    http_response_code(400);
    echo 'Missing group parameter';
    return;
}

// Get database connection
$db = cms_get_db();

// Load multi-app data from database
$stmt = $db->prepare('
    SELECT m.appid, m.image_path, m.price, a.name 
    FROM multicapsule m 
    LEFT JOIN store_apps a ON m.appid = a.appid 
    WHERE m.`group` = ? 
    ORDER BY m.`order` ASC
');
$stmt->execute([$group]);
$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

if (empty($rows)) {
    http_response_code(404);
    echo 'No apps found for this group';
    return;
}

// Build items array
$items = [];
foreach ($rows as $row) {
    $items[] = [
        'img'   => $row['image_path'] ? '../' . cms_resolve_capsule_image($row['image_path']) : '',
        'title' => $row['name'] ?: 'Unknown Game',
        'price' => fmt($row['price'], 'currency'),
        'url'   => $row['appid'] ? "index.php?area=game&AppId={$row['appid']}" : '#'
    ];
}

$json = json_encode($items, JSON_THROW_ON_ERROR | JSON_HEX_TAG | JSON_HEX_AMP);
$capsule_title = 'Multi-App Large Capsule';
require __DIR__ . '/large_capsule_view.php';
