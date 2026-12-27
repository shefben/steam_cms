<?php
/**
 * giftimage.php?<subid>: the 460x215 picture of a package, used by the gift and
 * guest pass mails of 2007-2013 (emulator/files/email_tpl). Sends the visitor
 * to the header image of the package's first game, or to a blank picture.
 * The package is looked up the way guestpass.php does it.
 */
require_once __DIR__ . '/cms/template_engine.php';
require_once __DIR__ . '/cms/store_archive.php';

$subid = preg_match('/^\d{1,9}(?=&|$)/', (string)($_SERVER['QUERY_STRING'] ?? ''), $m) ? (int)$m[0] : 0;
$sub   = $subid > 0 ? cms_store_sub($subid) : null;
$appid = (int)($sub['items'][0]['appid'] ?? 0);
if ($appid <= 0 && $subid > 0) {
    try {
        $st = cms_get_db()->prepare('SELECT sub_app_ids FROM contentdescriptiondb.subscriptions
            FOR SYSTEM_TIME ALL WHERE sub_id = ? ORDER BY ROW_START DESC LIMIT 1');
        $st->execute([$subid]);
        $appid = (int)strtok((string)$st->fetchColumn(), ',');
    } catch (Throwable $e) {
        $appid = 0;   // no CDR database on this install
    }
}
$file = "/images/gfx/apps/$appid/header.jpg";
if ($appid <= 0 || !is_file(CMS_ROOT . $file)) {
    $file = '/images/trans.gif';
}
header('Location: ' . rtrim(cms_base_url(), '/') . $file, true, 302);
exit;
