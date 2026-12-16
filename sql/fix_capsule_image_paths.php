<?php
/**
 * Repoint capsule rows whose image_path names art that is not in the repo.
 *
 * Every capsule table stores a theme-prefixed file name ("2006_v2/1510.png",
 * "2007_v1/hl2.png") from when each theme carried its own copy of the app art.
 * The art is shared now and lives in storefront/images/capsules/app_capsules/
 * under the app id, so cms_resolve_capsule_image() finds the numeric names by
 * basename. The hand-named seed rows (hl2/css/dods) match nothing, so the 2007,
 * 2008, 2009 and 2010 single-large capsules render a broken image.
 *
 * This rewrites only the rows that resolve to no file at all, and only when the
 * app id has art in the pool. Rows that already resolve are left alone, and a
 * row with no art is reported so the missing file is visible rather than silent.
 *
 * Idempotent: a second run reports nothing to do.
 *
 * Standalone:  php sql/fix_capsule_image_paths.php
 * From install: require __DIR__.'/sql/fix_capsule_image_paths.php';  ($pdo set)
 */

if (!isset($pdo) || !($pdo instanceof PDO)) {
    require_once __DIR__ . '/../cms/db.php';
    $pdo = cms_get_db();
} elseif (!function_exists('cms_resolve_capsule_image')) {
    // Run from install.php, which never loads cms/db.php: the resolver below
    // lives there. db.php installs the CMS error/exception handlers when it
    // loads; those log to the database through cms/config.php, which does not
    // exist yet mid-install, so put the installer's own handlers back.
    require_once __DIR__ . '/../cms/db.php';
    restore_error_handler();
    restore_exception_handler();
}
$say = static function (string $line): void {
    echo $line . "\n";
};

$poolDir = dirname(__DIR__) . '/storefront/images/capsules/app_capsules/';

// table => [image column, app id column]
$tables = [
    'storefront_capsule_items'     => ['image_path', 'appid'],
    'storefront_capsules_per_theme' => ['image_path', 'appid'],
    'storefront_capsules_all'      => ['image_path', 'appid'],
    'storefront_tab_games'         => ['image_path', 'appid'],
    'single_large_capsule'         => ['image_path', 'appid'],
    'multicapsule'                 => ['image_path', 'appid'],
    'store_capsules'               => ['image', 'appid'],
];

$fixed = 0;
$orphans = [];

foreach ($tables as $table => [$imgCol, $appCol]) {
    try {
        $rows = $pdo->query("SELECT id, `$imgCol` AS img, `$appCol` AS appid FROM `$table`"
            . " WHERE `$imgCol` IS NOT NULL AND `$imgCol` <> ''")->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        if ($e->getCode() === '42S02' || $e->getCode() === '42S22') {
            continue;   // table or column not in this schema version
        }
        throw $e;
    }

    $upd = $pdo->prepare("UPDATE `$table` SET `$imgCol` = ? WHERE id = ?");

    foreach ($rows as $row) {
        $img = (string)$row['img'];
        if ($img === '' || str_starts_with($img, 'gfx/') || preg_match('#^https?://#i', $img)) {
            continue;
        }
        // Already resolvable: the renderer will find it, leave the row as it is.
        $resolved = cms_resolve_capsule_image($img);
        if (is_file(dirname(__DIR__) . '/' . $resolved)) {
            continue;
        }

        $appid = (int)$row['appid'];
        $replacement = '';
        foreach (['png', 'jpg', 'jpeg', 'gif'] as $ext) {
            if ($appid > 0 && is_file($poolDir . $appid . '.' . $ext)) {
                $replacement = 'app_capsules/' . $appid . '.' . $ext;
                break;
            }
        }

        // No numbered art in the pool: fall back to the per-app gallery under
        // images/gfx/apps/<appid>/, which the renderers pass through untouched
        // because the path starts with gfx/. capsule_sm.jpg is the 280x105 the
        // small capsules are drawn at; the rest are near enough to scale.
        if ($replacement === '' && $appid > 0) {
            foreach (['capsule_sm.jpg', 'capsule_231x87.jpg', 'header.jpg'] as $art) {
                if (is_file(dirname(__DIR__) . "/images/gfx/apps/$appid/$art")) {
                    $replacement = "gfx/apps/$appid/$art";
                    break;
                }
            }
        }

        if ($replacement === '') {
            $orphans[] = "$table #{$row['id']} appid $appid: $img";
            continue;
        }

        $upd->execute([$replacement, $row['id']]);
        $say("  $table #{$row['id']}: $img -> $replacement");
        $fixed++;
    }
}

$say($fixed ? "Repointed $fixed capsule rows onto the shared app capsule pool."
            : 'All capsule image paths already resolve.');

foreach ($orphans as $line) {
    $say("  [no art] $line");
}
if ($orphans) {
    $say('The rows above name art that is not in the repo under any name; add the '
        . 'file to storefront/images/capsules/app_capsules/ or clear the row.');
}
