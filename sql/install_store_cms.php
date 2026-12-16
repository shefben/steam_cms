<?php
/**
 * Load the archived store catalog into the CMS storefront tables and date it.
 *
 * tools/storefront_grabber/parsed_store_pages/04_store_cms.sql (written by
 * parse_wayback_store_pages.py) fills store_apps, app_categories, app_links,
 * store_free_items, subscriptions and subscription_apps from the archived
 * store pages. Every statement is INSERT IGNORE, so rows the site already has
 * (the hand-curated storefront from install_storefront.sql, or anything added
 * in the admin panel) are never changed.
 *
 * The storefront list pages (all, media, browse, search, free) then show an
 * app only from the era it was actually on the store: store_apps.store_since
 * is the first day it can appear, and cms_store_era_where() compares it with
 * the theme's era end (cms_sh_era_end()). For an imported app it is the later
 * of its release date and the first Wayback capture of its store page
 * (sql/store_app_first_seen.php, 2007-2009). Apps with no capture before 2010
 * appear from 2010 on; apps with no release date at all never appear in the
 * lists (their own pages still work). Rows that were already in store_apps
 * keep store_since NULL, which means "always listed", as before.
 *
 * Idempotent: re-running reloads nothing that exists and recomputes the dates
 * of imported rows only.
 *
 * Standalone:   php sql/install_store_cms.php
 * From install: require __DIR__ . '/sql/install_store_cms.php';  ($pdo set)
 */

if (!isset($pdo) || !($pdo instanceof PDO)) {
    require_once __DIR__ . '/../cms/db.php';
    $pdo = cms_get_db();
}
require_once __DIR__ . '/lib_sql_dump.php';

(static function (PDO $pdo): void {
    $say = static function (string $line): void {
        echo $line . "\n";
    };

    $dump = dirname(__DIR__) . '/tools/storefront_grabber/parsed_store_pages/04_store_cms.sql';
    if (!is_file($dump)) {
        $say("  [store] 04_store_cms.sql not found, archived storefront catalog skipped: $dump");
        error_log("install: store catalog dump missing, skipped: $dump");
        return;
    }

    // Installs older than the free-items seed in install.php lack this table,
    // and the dump inserts into it. Same definition as install.php.
    $pdo->exec("CREATE TABLE IF NOT EXISTS store_free_items(
        id INT AUTO_INCREMENT PRIMARY KEY,
        content_type ENUM('demo','video','mod') NOT NULL,
        appid INT NOT NULL,
        name VARCHAR(255) NOT NULL,
        developer VARCHAR(255) NOT NULL DEFAULT '',
        capsule_image VARCHAR(255) NOT NULL DEFAULT '',
        mod_engine ENUM('hl1','hl2') DEFAULT NULL,
        published_on DATE DEFAULT NULL,
        feature_slot ENUM('latest_video','latest_mod') DEFAULT NULL,
        ord INT UNSIGNED NOT NULL DEFAULT 0,
        visible TINYINT(1) NOT NULL DEFAULT 1,
        UNIQUE KEY uniq_store_free_type_app (content_type,appid),
        UNIQUE KEY uniq_store_free_feature (feature_slot),
        INDEX idx_store_free_listing (content_type,visible,ord)
    ) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");

    $pdo->exec("ALTER TABLE store_apps ADD COLUMN IF NOT EXISTS store_since DATE NULL DEFAULT NULL
                COMMENT 'First day the app is listed on the storefront; NULL = always (curated)'");
    $pdo->exec("ALTER TABLE store_apps ADD INDEX IF NOT EXISTS idx_store_since (store_since)");

    // Rows already present are curated (or imported by an earlier run, which
    // already have a store_since and are recomputed below).
    $before = array_flip(array_map('intval',
        $pdo->query("SELECT appid FROM store_apps WHERE store_since IS NULL")->fetchAll(PDO::FETCH_COLUMN)));

    $n = install_run_sql_dump($pdo, $dump);

    $firstSeen = require __DIR__ . '/store_app_first_seen.php';
    $rows = $pdo->query("SELECT a.appid, a.store_since,
                                DATE(COALESCE(a.release_date, d.release_date)) AS released
                         FROM store_apps a LEFT JOIN game_details d ON d.app_id = a.appid")
                ->fetchAll(PDO::FETCH_ASSOC);

    $upd = $pdo->prepare('UPDATE store_apps SET store_since = ? WHERE appid = ?');
    $pdo->beginTransaction();
    $dated = 0;
    foreach ($rows as $r) {
        $appid = (int)$r['appid'];
        if ($r['store_since'] === null && isset($before[$appid])) {
            continue;                       // curated: always listed
        }
        $released = $r['released'];
        if ($released === null) {
            $since = '9999-12-31';          // no date at all: never in the lists
        } elseif (isset($firstSeen[$appid])) {
            $since = max($released, $firstSeen[$appid]);
        } else {
            $since = max($released, '2010-01-01');
        }
        $upd->execute([$since, $appid]);
        $dated++;
    }
    $pdo->commit();

    // One product, several rows: the 2007-2008 storefront gave games, their
    // trailers and bundles their own AppIds (9xx, 99xxx, 900xxx) before the
    // Steam app id existed, so "Half-Life 2: Episode Two" is six rows. Of the
    // imported rows sharing a name, list one: one with a price, else the real
    // Steam app id, else the lowest id. It takes the group's earliest date;
    // the others never appear in the lists (their own pages still work).
    // A curated row of the same name also displaces an old-storefront id,
    // but not a real app id: curated "Garry's Mod" (90024) is the free mod,
    // the imported 4000 is the retail game.
    $groups = [];
    foreach ($pdo->query("SELECT appid, name, price, store_since FROM store_apps WHERE TRIM(COALESCE(name, '')) <> ''") as $r) {
        $groups[mb_strtolower(trim($r['name']))][] = $r;
    }
    $legacyId = static fn (int $id): bool => ($id >= 900 && $id <= 999) || $id >= 99000;
    $pdo->beginTransaction();
    $hidden = 0;
    foreach ($groups as $rows) {
        if (count($rows) < 2) {
            continue;
        }
        $curated = array_filter($rows, static fn ($r) => $r['store_since'] === null);
        $imported = array_values(array_filter($rows, static fn ($r) => $r['store_since'] !== null));
        if (!$imported) {
            continue;                           // curated rows are never hidden
        }
        usort($imported, static function (array $a, array $b) use ($legacyId): int {
            return [$a['price'] === null, $legacyId((int)$a['appid']), (int)$a['appid']]
               <=> [$b['price'] === null, $legacyId((int)$b['appid']), (int)$b['appid']];
        });
        $keep = array_shift($imported);
        $hide = $imported;
        if ($curated && $legacyId((int)$keep['appid'])) {
            $hide[] = $keep;
            $keep = null;
        }
        if ($keep !== null) {
            $dates = array_filter(array_column($rows, 'store_since'),
                static fn ($d) => $d !== null && $d !== '9999-12-31');
            if ($dates && ($earliest = min($dates)) < $keep['store_since']) {
                $upd->execute([$earliest, $keep['appid']]);
            }
        }
        foreach ($hide as $r) {
            if ($r['store_since'] !== '9999-12-31') {
                $upd->execute(['9999-12-31', $r['appid']]);
            }
            $hidden++;
        }
    }
    $pdo->commit();
    $say("  [store] $hidden duplicate catalog rows kept out of the storefront lists");

    $total = (int)$pdo->query('SELECT COUNT(*) FROM store_apps')->fetchColumn();
    $say("  [store] 04_store_cms.sql: $n statements; store_apps now $total rows, $dated dated by era");
})($pdo);
