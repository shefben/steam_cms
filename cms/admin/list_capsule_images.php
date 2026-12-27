<?php
/** Pictures to choose from for a capsule of the 2005 front page: ["folder/name.png", ...]. */
require_once __DIR__ . '/../admin_guard.php';
cms_admin_guard(['manage_store'], true);
require_once __DIR__ . '/../store_capsules.php';

$list = [];
foreach (array_merge(array_keys(CMS_CAPSULE_POSITIONS), ['app_capsules']) as $folder) {
    foreach (glob(CMS_CAPSULE_FOLDER . "/$folder/*.png") ?: [] as $file) {
        $list[] = $folder . '/' . basename($file);
    }
}
header('Content-Type: application/json');
echo json_encode($list);
