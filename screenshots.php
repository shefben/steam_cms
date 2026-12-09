<?php
/**
 * index.php?area=screenshots&id=N  (2006-2008 storefront screenshot popup)
 *
 * N is the screenshot's image number (0000000133.jpg). Find the app it
 * belongs to in the screenshots table and show it in the shared popup,
 * storefront/images.php (gallery + prev/next).
 */
require_once __DIR__ . '/cms/bootstrap.php';

$imgNo = (int)preg_replace('/[^0-9]/', '', (string)($_GET['id'] ?? ''));
$appid = 0;
$imageId = '';
if ($imgNo > 0) {
    $imageId = sprintf('%010d', $imgNo);
    $stmt = cms_get_db()->prepare('SELECT app_id FROM screenshots WHERE filename LIKE ? ORDER BY id LIMIT 1');
    $stmt->execute([$imageId . '%']);
    $appid = (int)$stmt->fetchColumn();
}
$_GET = ['appid' => (string)$appid, 'id' => $appid ? $imageId : '', 'size' => $_GET['size'] ?? '1024'];
include __DIR__ . '/storefront/images.php';
