<?php
/**
 * Guest pass / gift pop-ups the Steam client opens (2006-2014):
 *   storefront.steampowered.com/v/?gpdata=<kind>,<action>,<subid>[,<appid>]
 *       &l=<language>&cc=<country>&client=1 ...
 * reached through index.php (v/ and v/index.php both land there).
 *
 *   gift,new,<subid>              "Share this game with your friends" - the
 *                                 buyer was given guest passes with a purchase
 *   gift,activate,<subid>         "A user has sent you a free Guest Pass!"
 *   gift,expire,<subid>,<appid>   the pass ran out - "Buy it now"
 *   gift,onquit,<subid>,<appid>   "Thanks for playing!" on quitting the game
 *
 * The art is per package: gfx/subs/<subid>/giftBanner.jpg (header),
 * giftExpire.jpg and giftOnQuit.jpg (body of expire / onquit). Packages that
 * have none use the package's or the game's header image instead.
 *
 * Sources: archived_steampowered/2006/guest pass/ (gift,new,37) and
 * archived_steampowered/wayback_giftpass/2012-2014 (gift,*,90), which share
 * one layout and stylesheet (styles_guest.css) across 2006-2014.
 */
require_once __DIR__ . '/cms/template_engine.php';
require_once __DIR__ . '/cms/store_archive.php';

$parts  = array_map('trim', explode(',', (string)($_GET['gpdata'] ?? '')));
$kind   = strtolower($parts[0] ?? '') ?: 'gift';
$action = strtolower($parts[1] ?? '');
$subid  = ctype_digit($parts[2] ?? '') ? (int)$parts[2] : 0;
$appid  = ctype_digit($parts[3] ?? '') ? (int)$parts[3] : (int)($_GET['appID'] ?? $_GET['appid'] ?? 0);
if (!in_array($action, ['new', 'activate', 'expire', 'onquit'], true)) {
    $action = 'new';
}

$sub = $subid > 0 ? cms_store_sub($subid) : null;
// Packages without an archived store page (The Ship's sub 90 among them) are
// still in the emulator's CDR. Its tables are system-versioned by blob date,
// and the newest rows end at 2037-02-07 rather than at MariaDB's "current"
// mark, so a plain SELECT sees none of them; read the newest version instead.
$cdrSub = null;
if (!$sub && $subid > 0) {
    try {
        $st = cms_get_db()->prepare('SELECT sub_name, sub_app_ids FROM contentdescriptiondb.subscriptions
            FOR SYSTEM_TIME ALL WHERE sub_id = ? ORDER BY ROW_START DESC LIMIT 1');
        $st->execute([$subid]);
        $cdrSub = $st->fetch(PDO::FETCH_ASSOC) ?: null;
    } catch (Throwable $e) {
        $cdrSub = null;   // no CDR database on this install
    }
}
$app = $appid > 0 ? cms_store_app($appid) : null;
if (!$app && $sub && !empty($sub['items'])) {
    $appid = (int)$sub['items'][0]['appid'];
    $app = cms_store_app($appid);
}
if (!$app && $appid <= 0 && $cdrSub) {
    $appid = (int)strtok((string)$cdrSub['sub_app_ids'], ',');
    $app = $appid > 0 ? cms_store_app($appid) : null;
}
$game = $app['title'] ?? ($sub['title'] ?? ($cdrSub['sub_name'] ?? ''));
if ($cdrSub && $cdrSub['sub_name'] !== '') {
    $game = $cdrSub['sub_name'];
}
if ($sub && count($sub['items'] ?? []) !== 1 && !empty($sub['title'])) {
    $game = $sub['title'];   // packs are named after the package
}

/** URL of images/gfx/subs/<subid>/<file> when the package has that art. */
$subArt = static function (string $file) use ($subid): ?string {
    if ($subid <= 0 || !is_file(CMS_ROOT . "/images/gfx/subs/$subid/$file")) {
        return null;
    }
    return rtrim(cms_base_url(), '/') . "/images/gfx/subs/$subid/$file";
};
$fallback = ($sub['header_url'] ?? null) ?: ($app['header_url'] ?? null) ?: ($app['capsule_url'] ?? null);
// The body slot is 550px wide: the game's full-size header suits it better
// than the 292px one the store pages use.
$bigHeader = $appid > 0 && is_file(CMS_ROOT . "/images/gfx/apps/$appid/header.jpg")
    ? rtrim(cms_base_url(), '/') . "/images/gfx/apps/$appid/header.jpg" : null;

$banner = $subArt('giftBanner.jpg');
$body   = $action === 'expire' ? $subArt('giftExpire.jpg')
        : ($action === 'onquit' ? $subArt('giftOnQuit.jpg') : null);

cms_render_template(cms_theme_layout('guestpass_popup.twig'), [
    'kind'            => $kind,
    'action'          => $action,
    'subid'           => $subid,
    'appid'           => $appid,
    'game'            => $game,
    'banner_url'      => $banner ?? $fallback,
    'banner_is_gift'  => $banner !== null,
    'body_url'        => $body ?? (in_array($action, ['expire', 'onquit'], true) ? ($bigHeader ?? $fallback) : null),
    'body_is_gift'    => $body !== null,
    'store_url'       => 'steam://store/' . (($appid ?: $subid) ?: ''),
    'page_title'      => 'Your Guest Pass',
]);
