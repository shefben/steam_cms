<?php
/**
 * index.php?area=thumbnails&AppId=N  (2006-2008 storefront screenshot gallery)
 * -> the shared popup, storefront/images.php, in gallery mode.
 */
require_once __DIR__ . '/cms/bootstrap.php';

$appid = (int)($_GET['AppId'] ?? $_GET['appid'] ?? $_GET['id'] ?? 0);
$_GET = ['appid' => (string)$appid, 'size' => (($_GET['size'] ?? '') === '800') ? '800' : '1024'];
include __DIR__ . '/storefront/images.php';
