<?php
/**
 * The four capsules on the front page of the 2005 themes: table store_capsules, one row
 * per position, pictures in storefront/images/capsules/. Shown by featured_capsules().
 * Used by cms/admin/storefront_main.php and cms/admin/upload_capsule.php.
 */
require_once __DIR__ . '/admin_files.php';

const CMS_CAPSULE_FOLDER = __DIR__ . '/../storefront/images/capsules';

/** Position => [label, left, top, width, height] in pixels, as featured_capsules() draws them. */
const CMS_CAPSULE_POSITIONS = [
    'top'          => ['Top', 1, 1, 588, 98],
    'middle'       => ['Middle', 0, 112, 589, 228],
    'bottom_left'  => ['Bottom Left', 0, 352, 288, 158],
    'bottom_right' => ['Bottom Right', 301, 352, 289, 158],
];

/** Puts a picture and a game into a position. An empty picture keeps the one that is there. */
function cms_store_capsule_save(mixed $position, mixed $appid, mixed $image = ''): void
{
    if (!is_string($position) || !isset(CMS_CAPSULE_POSITIONS[$position])) {
        throw new DomainException('This position does not exist.');
    }
    if (!is_string($image) || !preg_match('#^(?:[A-Za-z0-9_-]+/[A-Za-z0-9_-][A-Za-z0-9_.() -]*\.png)?$#D', $image)
        || ($image !== '' && !is_file(CMS_CAPSULE_FOLDER . '/' . $image))) {
        throw new DomainException('This picture does not exist.');
    }
    $db = cms_get_db();
    $app = $db->prepare('SELECT 1 FROM store_apps WHERE appid=?');
    $app->execute([(int)$appid]);
    if (!$app->fetchColumn()) {
        throw new DomainException('Please choose a game.');
    }
    $db->prepare('INSERT INTO store_capsules(position,image,appid) VALUES(?,?,?)
        ON DUPLICATE KEY UPDATE image=IF(VALUES(image)=\'\', image, VALUES(image)), appid=VALUES(appid)')
        ->execute([$position, $image, (int)$appid]);
}

/** Stores an uploaded picture in the size of its position. Returns its path below the capsule folder. */
function cms_store_capsule_upload(mixed $upload, mixed $position, mixed $appid): string
{
    if (!is_string($position) || !isset(CMS_CAPSULE_POSITIONS[$position])) {
        throw new DomainException('This position does not exist.');
    }
    if (cms_admin_picture_type($upload) !== 'png') {
        throw new DomainException('Please upload a PNG picture.');
    }
    [, , , $width, $height] = CMS_CAPSULE_POSITIONS[$position];
    [$w, $h] = getimagesize($upload['tmp_name']);
    if ($w * $h > 25_000_000) {
        throw new DomainException('This picture has too many pixels.');
    }
    $from = @imagecreatefrompng($upload['tmp_name']);
    if (!$from) {
        throw new DomainException('This picture cannot be read.');
    }
    $to = imagecreatetruecolor($width, $height);
    imagealphablending($to, false);
    imagesavealpha($to, true);
    imagecopyresampled($to, $from, 0, 0, 0, 0, $width, $height, $w, $h);
    $folder = CMS_CAPSULE_FOLDER . '/' . $position;
    if (!is_dir($folder) && !mkdir($folder, 0755, true) && !is_dir($folder)) {
        throw new RuntimeException("Could not create $folder");
    }
    $name = cms_admin_take_name($folder, (string)(int)$appid, 'png');
    try {
        if (!imagepng($to, "$folder/$name")) {
            throw new RuntimeException("Could not write $folder/$name");
        }
        cms_store_capsule_save($position, $appid, "$position/$name");
    } catch (Throwable $e) {
        @unlink("$folder/$name");
        throw $e;
    }
    return "$position/$name";
}
