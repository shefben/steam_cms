<?php
/**
 * Store front home page blocks for the 2009 (v4) and 2010+ (v5) themes.
 *
 * Every block is a Twig tag (registered in cms_twig_env()) that gathers its
 * products here and renders the active theme's markup in
 *   themes/<theme>/layouts/partials/store/<block>.twig
 * so the archived HTML of each era lives in the theme and the data comes
 * from the database:
 *
 *   store_header(home)            the v5 store bar (storefront/layout/_v5_header.twig)
 *   store_promo()                 promo banner over the columns
 *   store_large_capsules(n)       v4 large capsule rotation / v5 main cluster
 *   store_small_capsules(n, sect) small capsules ('small', 'small_mac')
 *   store_tabs(n)                 New releases / Top Sellers / Coming soon / Specials
 *   store_spotlight()             spotlight box
 *   store_specials(n)             v5 right-column specials
 *   store_videos(n), store_demos(n)
 *   store_news(n, headlines)      Steam news up to the era date (headlines: no update posts)
 *   store_publisher_catalogs(n)   publishers that have products in the catalogue
 *   store_hardware()              v4 "Hardware" list
 *   store_community_activity()    v5 players-online box
 *
 * What fills a slot: the theme's storefront_home_items rows for that section
 * (seeded from the archived home pages, sql/install_storefront_home.php);
 * without rows, an automatic pick from the archived-store tables dated to
 * the theme's era (cms_sh_era_end()). Titles, prices, discounts, genres and
 * capsule art always come from the archived-store tables (games, game_details,
 * game_packages, subs, images/gfx/...).
 */

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/store_archive.php';

/**
 * STMServer's blob date as Y-m-d when the site follows it, else null.
 *
 * The emulator writes CDRDATE (m/d/Y) on start (utilities/database/cmsdb.py)
 * and, when auto_theme is '1', also switches the theme to match. With that
 * option on (Settings, or the Theme page), the storefront lists what was on
 * the store on the blob date instead of up to the end of the theme's era.
 */
function cms_store_blob_date(): ?string
{
    if (cms_get_setting('auto_theme', '0') !== '1') {
        return null;
    }
    $d = DateTime::createFromFormat('!m/d/Y', trim((string) cms_get_setting('CDRDATE', '')));
    return $d ? $d->format('Y-m-d') : null;
}

/** Last day of the period a theme reproduces (theme setting era_date overrides). */
function cms_sh_era_end(?string $theme = null): string
{
    // Following the emulator: the blob date is the "today" of the whole store.
    // Only for the active theme; an explicit other theme keeps its own era.
    if ($theme === null || $theme === cms_get_current_theme()) {
        $blob = cms_store_blob_date();
        if ($blob !== null) {
            return $blob;
        }
    }
    $theme = $theme ?: cms_get_current_theme();
    $cfg = cms_get_theme_config($theme);
    if (!empty($cfg['era_date']) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $cfg['era_date'])) {
        return $cfg['era_date'];
    }
    // Capture dates of the archived home pages each theme reproduces.
    $known = ['2008' => '2008-12-31', '2009' => '2009-11-30', '2010' => '2010-06-14'];
    if (isset($known[$theme])) {
        return $known[$theme];
    }
    return preg_match('/^(\d{4})/', $theme, $m) ? $m[1] . '-12-31' : date('Y-m-d');
}

/**
 * SQL condition limiting store_apps rows to those listed in the theme's era.
 *
 * store_apps.store_since (set by sql/install_store_cms.php) is the first day an
 * archived app was on the store; NULL marks curated rows, which are always
 * listed. Returns '1=1' on a database without the column, so list pages keep
 * working before the store catalog has been loaded.
 */
function cms_store_era_where(string $alias = 'a', ?string $theme = null): string
{
    static $hasColumn = null;
    if ($hasColumn === null) {
        try {
            $hasColumn = (bool) cms_get_db()->query("SHOW COLUMNS FROM store_apps LIKE 'store_since'")->fetch();
        } catch (PDOException $e) {
            $hasColumn = false;
        }
    }
    if (!$hasColumn) {
        return '1=1';
    }
    $col = ($alias !== '' ? $alias . '.' : '') . 'store_since';
    $end = cms_get_db()->quote(cms_sh_era_end($theme));
    return "($col IS NULL OR $col <= $end)";
}

/**
 * Developers with at least one released game on the store in the theme's era.
 *
 * The browse/search developer lists link to search&developer=<name>, which
 * matches store_apps.developer, so the names come from there: listed in the
 * era (cms_store_era_where) and released by its end. Archived rows carry a
 * release date; curated rows only a release state and availability label.
 *
 * @return array<int, array{id: int|null, name: string}>
 */
function cms_store_era_developers(?string $theme = null): array
{
    $db = cms_get_db();
    $end = $db->quote(cms_sh_era_end($theme));
    $sql = "SELECT DISTINCT TRIM(a.developer) AS name
            FROM store_apps a
            WHERE TRIM(COALESCE(a.developer, '')) NOT IN ('', 'Unknown')
              AND " . cms_store_era_where('a', $theme) . "
              AND (CASE WHEN a.release_date IS NOT NULL THEN DATE(a.release_date) <= $end
                        ELSE a.release_state = 'released'
                             AND COALESCE(a.availability, '') NOT LIKE 'Coming soon%'
                             AND COALESCE(a.availability, '') NOT LIKE 'Pre-order%' END)
            ORDER BY name";
    $ids = [];
    try {
        foreach ($db->query('SELECT id, name FROM store_developers') as $r) {
            $ids[mb_strtolower(trim($r['name']))] ??= (int) $r['id'];
        }
    } catch (PDOException $e) {
        // no developer table on this install: ids stay null
    }
    $out = [];
    foreach ($db->query($sql)->fetchAll(PDO::FETCH_COLUMN) as $name) {
        $out[] = ['id' => $ids[mb_strtolower($name)] ?? null, 'name' => $name];
    }
    return $out;
}

/**
 * Publisher names with at least one released game on the store in the era,
 * matched the way search.php filters (game_details.publisher_id).
 *
 * @return string[]
 */
function cms_store_era_publishers(?string $theme = null): array
{
    $db = cms_get_db();
    $end = $db->quote(cms_sh_era_end($theme));
    try {
        return $db->query(
            "SELECT DISTINCT p.name FROM publishers p
             JOIN game_details d ON d.publisher_id = p.id
             JOIN store_apps a ON a.appid = d.app_id
             WHERE " . cms_store_era_where('a', $theme) . "
               AND (d.release_date IS NULL OR d.release_date <= $end)
             ORDER BY p.name")->fetchAll(PDO::FETCH_COLUMN);
    } catch (PDOException $e) {
        return [];
    }
}

/**
 * Whether a package could be on the store at the era end: every app it holds
 * that the catalog dates (store_apps.store_since) is listed by then. A bundle
 * cannot be sold before its contents. Apps the catalog does not date (curated,
 * unknown, or kept out of the lists as duplicates) do not hold it back.
 */
function cms_store_sub_in_era(int $subid, ?string $theme = null): bool
{
    static $memo = [];
    $end = cms_sh_era_end($theme);
    if (isset($memo[$end][$subid])) {
        return $memo[$end][$subid];
    }
    try {
        $db = cms_get_db();
        $stmt = $db->prepare(
            "SELECT COUNT(*) FROM sub_apps sa JOIN store_apps a ON a.appid = sa.app_id
             WHERE sa.sub_id = ? AND a.store_since IS NOT NULL
               AND a.store_since <> '9999-12-31' AND a.store_since > ?");
        $stmt->execute([$subid, $end]);
        $ok = (int) $stmt->fetchColumn() === 0;
        if ($ok) {
            // The package's own archived release date (Half-Life Complete:
            // 2008-05-02). Some carry their oldest game's date instead (Valve
            // Complete Pack: 1998); those only pass here, the contents check
            // above still holds them back.
            $stmt = $db->prepare('SELECT release_date FROM sub_dates WHERE sub_id = ?');
            $stmt->execute([$subid]);
            $released = $stmt->fetchColumn();
            $ok = !$released || $released <= $end;
        }
    } catch (PDOException $e) {
        $ok = true;                      // no catalog dating on this install
    }
    return $memo[$end][$subid] = $ok;
}

/** URL prefix of the CMS root ('' or '/2004_cms'). */
function cms_sh_root(): string
{
    return rtrim(cms_base_url(), '/');
}

/** Path below the CMS root -> URL, or '' when the file is not there. */
function cms_sh_file_url(string $rel): string
{
    $rel = ltrim($rel, '/');
    if ($rel === '' || strpos($rel, '..') !== false || !is_file(CMS_ROOT . '/' . $rel)) {
        return '';
    }
    return cms_sh_root() . '/' . str_replace('%2F', '/', rawurlencode($rel));
}

/**
 * A store image of an app or package by kind, from images/gfx/<apps|subs>/<id>/.
 * Archived art keeps its hashed name (capsule_231x87_6fbfe40f.jpg), so each
 * kind matches "<kind>.<ext>", "<kind>_<hash>.<ext>" and "<kind>_english...".
 */
function cms_sh_gfx(int $id, array $kinds, string $folder = 'apps'): string
{
    static $listing = [];
    if ($id <= 0) {
        return '';
    }
    $key = "$folder/$id";
    if (!isset($listing[$key])) {
        $dir = CMS_ROOT . "/images/gfx/$folder/$id";
        $listing[$key] = is_dir($dir) ? array_values(array_filter(scandir($dir) ?: [], static fn($f) => $f[0] !== '.')) : [];
    }
    foreach ($kinds as $kind) {
        $re = '/^' . preg_quote($kind, '/') . '(?:_english)?(?:_[0-9a-f]{8})?\.(?:jpe?g|png|gif)$/i';
        foreach ($listing[$key] as $f) {
            if (preg_match($re, $f)) {
                return cms_sh_root() . "/images/gfx/$folder/$id/" . rawurlencode($f);
            }
        }
    }
    return '';
}

/** Art kinds tried per slot size, best first. */
function cms_sh_art_kinds(string $size): array
{
    return match ($size) {
        'tiny'    => ['capsule_sm_120', 'capsule_184x69', 'capsule_231x87', 'header_292x136', 'header'],
        'small'   => ['capsule_231x87', 'capsule_184x69', 'header_292x136', 'header', 'capsule_sm_120'],
        'large'   => ['capsule_467x181', 'capsule_lrg', 'capsule_616x353', 'header', 'header_292x136'],
        'cluster' => ['capsule_616x353', 'capsule_467x181', 'header', 'capsule_lrg', 'header_292x136'],
        'movie'   => ['movie', 'movie.184x123', 'header', 'capsule_231x87'],
        default   => ['header', 'capsule_231x87'],
    };
}

function cms_sh_money_text(?float $v): string
{
    if ($v === null) {
        return '';
    }
    return $v <= 0 ? 'Free' : '$' . number_format($v, 2);
}

/**
 * Product data for home slots. $refs: list of ['appid'=>?, 'subid'=>?, ...slot
 * fields]; returns the same list (order kept) with title, url, price, discount,
 * genres, platforms, release date and an `art` callable-free map of image URLs.
 * Products missing from the archive keep whatever title the slot carries.
 */
function cms_sh_products(array $refs): array
{
    $appIds = array_values(array_unique(array_filter(array_map(static fn($r) => (int)($r['appid'] ?? 0), $refs))));
    $subIds = array_values(array_unique(array_filter(array_map(static fn($r) => (int)($r['subid'] ?? 0), $refs))));
    $db = cms_get_db();
    $apps = $subs = $pkgs = $genres = $plats = $cms = [];

    if ($appIds) {
        $in = implode(',', $appIds);
        foreach ($db->query("SELECT g.app_id, g.title, g.metascore, d.release_date FROM games g
                             LEFT JOIN game_details d ON d.app_id = g.app_id WHERE g.app_id IN ($in)") as $r) {
            $apps[(int)$r['app_id']] = $r;
        }
        foreach ($db->query("SELECT trailer_app_id AS app_id, title, release_date FROM trailers WHERE trailer_app_id IN ($in)") as $r) {
            $apps[(int)$r['app_id']] ??= $r + ['metascore' => null, 'is_video' => true];
        }
        foreach ($db->query("SELECT app_id, package_name, price, discount_percent FROM game_packages WHERE app_id IN ($in) ORDER BY id") as $r) {
            $pkgs[(int)$r['app_id']][] = $r;
        }
        foreach ($db->query("SELECT x.app_id, g.name FROM game_genres x JOIN genres g ON g.id = x.genre_id
                             WHERE x.app_id IN ($in) ORDER BY g.name") as $r) {
            $genres[(int)$r['app_id']][] = $r['name'];
        }
        foreach ($db->query("SELECT app_id, platform FROM app_platforms WHERE app_id IN ($in)") as $r) {
            $plats[(int)$r['app_id']][] = $r['platform'];
        }
        foreach ($db->query("SELECT appid, name, price, release_date FROM store_apps WHERE appid IN ($in)") as $r) {
            $cms[(int)$r['appid']] = $r;
        }
    }
    if ($subIds) {
        $in = implode(',', $subIds);
        foreach ($db->query("SELECT sub_id, title, package_price, cost_to_you, bundle_price FROM subs WHERE sub_id IN ($in)") as $r) {
            $subs[(int)$r['sub_id']] = $r;
        }
    }

    $out = [];
    foreach ($refs as $ref) {
        $appid = (int)($ref['appid'] ?? 0);
        $subid = (int)($ref['subid'] ?? 0);
        $item = $ref + ['appid' => $appid ?: null, 'subid' => $subid ?: null];
        $title = '';
        $price = null;
        $pct = null;
        $priceText = '';
        $release = null;
        $folder = 'apps';
        $id = $appid;

        if ($appid) {
            $a = $apps[$appid] ?? null;
            $c = $cms[$appid] ?? null;
            $title = $title !== '' ? $title : (string)($a['title'] ?? $c['name'] ?? '');
            $release = $a['release_date'] ?? $c['release_date'] ?? null;
            // The app's own package: the one named after it, else the first.
            $own = null;
            $tkey = strtolower(preg_replace('/[^a-z0-9]/i', '', $title));
            foreach ($pkgs[$appid] ?? [] as $p) {
                $name = strtolower(preg_replace('/[^a-z0-9]/i', '', cms_sa_strip_buy((string)$p['package_name'])));
                if ($name === $tkey) {
                    $own = $p;
                    break;
                }
            }
            $own ??= ($pkgs[$appid][0] ?? null);
            if ($own) {
                $priceText = trim((string)$own['price']);
                $price = cms_sa_money($priceText);
                $pct = $own['discount_percent'] !== null ? (int)$own['discount_percent'] : null;
            } elseif ($c && $c['price'] !== null) {
                $price = (float)$c['price'];
            }
            $item['url'] = $ref['url'] ?: 'index.php?area=game&AppId=' . $appid;
            $item['genres'] = $genres[$appid] ?? [];
            $item['platforms'] = $plats[$appid] ?? ['win'];
            $item['is_video'] = !empty($a['is_video']);
        } elseif ($subid) {
            $s = $subs[$subid] ?? null;
            $title = $title !== '' ? $title : (string)($s['title'] ?? '');
            $priceText = trim((string)($s['cost_to_you'] ?: $s['package_price'] ?? ''));
            $price = cms_sa_money($priceText) ?? ($s['bundle_price'] !== null ? (float)$s['bundle_price'] : null);
            $item['url'] = $ref['url'] ?: 'index.php?area=package&SubId=' . $subid;
            $item['genres'] = [];
            $item['platforms'] = ['win'];
            $folder = 'subs';
            $id = $subid;
        } else {
            $item['url'] = cms_sh_slot_url((string)($ref['url'] ?? ''));
            $item['genres'] = [];
            $item['platforms'] = ['win'];
        }

        // List slots keep the name the archived page printed ("King Arthur
        // Trailer"); cluster and spotlight slots carry a headline instead.
        $slotTitle = trim((string)($ref['title'] ?? ''));
        if ($slotTitle !== '' && ($title === '' || !in_array($ref['section'] ?? '', ['large', 'spotlight', 'promo'], true))) {
            $title = $slotTitle;
        }
        $item['name'] = html_entity_decode($title, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $item['title'] = html_entity_decode((string)($ref['title'] ?? ''), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $item['has_mac'] = in_array('mac', $item['platforms'], true);
        $item['genre_text'] = implode(', ', array_slice($item['genres'], 0, 2));
        $item['release_date'] = $release;
        $item['release_text'] = $release ? date('M j, Y', strtotime($release)) : '';
        $item['is_released'] = !$release || $release <= cms_sh_era_end();

        // Price: game_packages keeps the price the archived page charged and,
        // when that page ran a sale, its discount; the full price is derived.
        $item['discount_pct'] = $pct && $price !== null && $price > 0 ? $pct : null;
        $item['final_price'] = $price !== null ? cms_sh_money_text($price)
            : ($priceText !== '' ? $priceText : '');
        if ($priceText !== '' && $price !== null && $price > 0 && !$item['discount_pct']) {
            $item['final_price'] = '$' . number_format($price, 2);
        } elseif ($priceText !== '' && $price === null) {
            $item['final_price'] = $priceText;          // "Free Demo", "Free to Play", ...
        }
        $item['original_price'] = $item['discount_pct']
            ? '$' . number_format(round($price / (1 - $item['discount_pct'] / 100), 2), 2) : '';
        // A slot seeded from an archived page shows the price that page printed.
        if (($ref['slot_price'] ?? '') !== '') {
            $item['final_price'] = $ref['slot_price'];
            $item['original_price'] = (string)($ref['slot_original_price'] ?? '');
            $f = cms_sa_money($item['final_price']);
            $o = cms_sa_money($item['original_price']);
            $item['discount_pct'] = ($f !== null && $o) ? (int)round(100 - $f * 100 / $o) : null;
        }

        // Art: the slot's own image first, else the product's capsule of each size.
        $slotImg = !empty($ref['image_path']) ? cms_sh_file_url((string)$ref['image_path']) : '';
        $item['image'] = $slotImg;
        foreach (['tiny', 'small', 'large', 'cluster', 'movie', 'header'] as $size) {
            $item['img_' . $size] = $id ? cms_sh_gfx($id, cms_sh_art_kinds($size), $folder) : '';
        }
        $out[] = $item;
    }
    return $out;
}

/** A slot's stored url: archived store paths (sale/x, genre/x, ...) -> CMS routes. */
function cms_sh_slot_url(string $url): string
{
    if ($url === '' || preg_match('~^(?:https?:|index\.php|/)~i', $url)) {
        return $url !== '' ? $url : 'index.php';
    }
    if (preg_match('~^genre/([^/?]+)~', $url, $m)) {
        return 'index.php?area=genre&type=' . rawurlencode(urldecode($m[1]));
    }
    if (preg_match('~^search/?\?(.*)$~', $url, $m)) {
        return 'index.php?area=search&' . $m[1];
    }
    // Sale and event pages the CMS has no copy of land on the store front.
    return 'index.php';
}

/** The theme's configured rows for a home section (storefront_home_items), in order. */
function cms_sh_slots(string $section, ?string $theme = null): array
{
    static $all = null;
    $theme = $theme ?: cms_get_current_theme();
    if ($all === null) {
        $all = [];
        try {
            foreach (cms_get_db()->query('SELECT * FROM storefront_home_items ORDER BY theme, section, ord, id') as $r) {
                $all[$r['theme']][$r['section']][] = $r;
            }
        } catch (PDOException $e) {
            if ($e->getCode() !== '42S02') {
                throw $e;
            }
        }
    }
    return $all[$theme][$section] ?? [];
}

/**
 * Automatic picks for a section when the theme has no rows: products dated
 * to the theme's era from the archived-store tables.
 */
function cms_sh_auto(string $section, int $limit): array
{
    $db = cms_get_db();
    $end = cms_sh_era_end();
    $q = $db->quote($end);
    $priced = "EXISTS (SELECT 1 FROM game_packages gp WHERE gp.app_id = d.app_id AND gp.price LIKE '$%')";
    $plain = "NOT EXISTS (SELECT 1 FROM game_related r WHERE r.app_id = d.app_id AND r.relation_type IN ('dlc_of','demo_of','mod_requires'))";
    $sql = match ($section) {
        'tab_new', 'small', 'large' => "SELECT d.app_id FROM game_details d WHERE d.release_date <= $q
                AND d.release_date > DATE_SUB($q, INTERVAL 1 YEAR) AND $priced AND $plain
                ORDER BY d.release_date DESC, d.app_id DESC",
        'tab_top', 'spotlight' => "SELECT d.app_id FROM game_details d JOIN games g ON g.app_id = d.app_id
                WHERE d.release_date <= $q AND d.release_date > DATE_SUB($q, INTERVAL 2 YEAR) AND $priced AND $plain
                ORDER BY g.metascore DESC, d.release_date DESC",
        'tab_soon' => "SELECT d.app_id FROM game_details d WHERE d.release_date > $q
                AND d.release_date <= DATE_ADD($q, INTERVAL 4 MONTH) AND $plain ORDER BY d.release_date, d.app_id",
        'tab_specials', 'special' => "SELECT d.app_id FROM game_details d WHERE d.release_date <= $q AND $plain
                AND EXISTS (SELECT 1 FROM game_packages gp WHERE gp.app_id = d.app_id AND gp.discount_percent > 0)
                ORDER BY d.release_date DESC",
        'small_mac' => "SELECT d.app_id FROM game_details d JOIN app_platforms p ON p.app_id = d.app_id AND p.platform = 'mac'
                WHERE d.release_date <= $q AND $priced AND $plain ORDER BY d.release_date DESC",
        'demo' => "SELECT r.app_id FROM game_related r JOIN game_details d ON d.app_id = r.related_app_id
                WHERE r.relation_type = 'demo_of' AND d.release_date <= $q ORDER BY d.release_date DESC",
        'video' => "SELECT trailer_app_id AS app_id FROM trailers WHERE release_date <= $q ORDER BY release_date DESC",
        default => null,
    };
    if ($sql === null) {
        return [];
    }
    // Over-fetch: a product only fills a slot when it has art of that size.
    $ids = $db->query($sql . ' LIMIT ' . ($limit * 3))->fetchAll(PDO::FETCH_COLUMN);
    return array_map(static fn($id) => ['appid' => (int)$id, 'subid' => null, 'image_path' => '', 'title' => '', 'content' => '', 'url' => ''], $ids);
}

/** Products for a section: configured rows, else automatic picks; at most $limit. */
function cms_sh_section(string $section, int $limit, ?string $needArt = null): array
{
    $rows = cms_sh_slots($section);
    $auto = !$rows;
    if ($auto) {
        $rows = cms_sh_auto($section, $limit);
    }
    $items = cms_sh_products(array_map(static fn($r) => [
        'section' => $section,
        'appid' => $r['appid'] ?? null, 'subid' => $r['subid'] ?? null, 'image_path' => $r['image_path'] ?? '',
        'title' => $r['title'] ?? '', 'content' => $r['content'] ?? '', 'url' => $r['url'] ?? '',
        'slot_price' => $r['price'] ?? '', 'slot_original_price' => $r['original_price'] ?? '',
    ], $rows));
    if ($auto && $needArt !== null) {
        $items = array_values(array_filter($items, static fn($i) => $i['image'] !== '' || $i['img_' . $needArt] !== ''));
    }
    return array_slice($items, 0, $limit);
}

/** Render themes/<theme>/layouts/partials/store/<name>.twig ('' when the theme has none). */
function cms_sh_render(string $name, array $vars = []): string
{
    $theme = cms_get_current_theme();
    $dir = CMS_ROOT . "/themes/$theme/layouts/partials/store";
    if (!is_file("$dir/$name.twig")) {
        return '';
    }
    return cms_twig_env($dir)->render("$name.twig", $vars + [
        'root' => cms_sh_root(),
        'theme' => $theme,
        'era_end' => cms_sh_era_end($theme),
    ]);
}

// ---------------------------------------------------------------------------- blocks

function cms_store_promo(): string
{
    $items = cms_sh_section('promo', 1);
    $items = array_values(array_filter($items, static fn($i) => $i['image'] !== '' || $i['img_header'] !== ''));
    return $items ? cms_sh_render('promo', ['item' => $items[0]]) : '';
}

function cms_store_large_capsules(int $limit = 12): string
{
    $items = cms_sh_section('large', $limit, (cms_get_theme_config(cms_get_current_theme())['version'] ?? '') === 'v5' ? 'cluster' : 'large');
    return $items ? cms_sh_render('large_capsules', ['items' => $items]) : '';
}

function cms_store_small_capsules(int $limit = 4, string $section = 'small'): string
{
    $items = cms_sh_section($section, $limit, 'small');
    return cms_sh_render('small_capsules', ['items' => $items, 'section' => $section, 'id' => $section === 'small_mac' ? 'mac' : 'win']);
}

function cms_store_tabs(int $perTab = 10, int $limit = 30): string
{
    $tabs = [];
    foreach ([['tab_new', 'NewReleases', 'New releases'], ['tab_top', 'TopSellers', 'Top Sellers'],
              ['tab_soon', 'ComingSoon', 'Coming soon'], ['tab_specials', 'Discounts', 'Specials']] as [$sect, $key, $label]) {
        $items = cms_sh_section($sect, $limit, 'tiny');
        $tabs[] = ['section' => $sect, 'key' => $key, 'label' => $label, 'items' => $items,
                   'pages' => array_chunk($items, max(1, $perTab)), 'total' => count($items)];
    }
    return cms_sh_render('tabs', ['tabs' => $tabs, 'per_tab' => $perTab]);
}

function cms_store_spotlight(): string
{
    $items = cms_sh_section('spotlight', 1, 'small');
    return $items ? cms_sh_render('spotlight', ['item' => $items[0]]) : '';
}

function cms_store_specials(int $limit = 3): string
{
    $items = cms_sh_section('special', $limit, 'tiny');
    $total = count(cms_sh_slots('tab_specials')) ?: count($items);
    return $items ? cms_sh_render('specials', ['items' => $items, 'total' => $total]) : '';
}

function cms_store_videos(int $limit = 5): string
{
    return cms_sh_render('videos', ['items' => cms_sh_section('video', $limit)]);
}

function cms_store_demos(int $limit = 5): string
{
    return cms_sh_render('demos', ['items' => cms_sh_section('demo', $limit)]);
}

/** $headlinesOnly: leave out "Product Update" posts (the v5 "Steam Headlines" block did). */
function cms_store_news(int $limit = 8, bool $headlinesOnly = false): string
{
    $end = strtotime(cms_sh_era_end() . ' 23:59:59');
    $stmt = cms_get_db()->prepare("SELECT id, title, publish_at FROM news
        WHERE status IN ('published','final') AND publish_at <= ?"
        . ($headlinesOnly ? " AND category <> 'Product Update'" : '') . "
        ORDER BY publish_at DESC, id DESC LIMIT " . max(1, $limit));
    $stmt->execute([$end]);
    $items = array_map(static fn($r) => $r + ['date_text' => date('M j, Y', (int)$r['publish_at'])], $stmt->fetchAll(PDO::FETCH_ASSOC));
    return cms_sh_render('news', ['items' => $items]);
}

function cms_store_publisher_catalogs(int $limit = 40): string
{
    $end = cms_get_db()->quote(cms_sh_era_end());
    $stmt = cms_get_db()->query("SELECT p.name, COUNT(*) AS n FROM game_publishers gp
        JOIN publishers p ON p.id = gp.publisher_id
        JOIN game_details d ON d.app_id = gp.app_id AND d.release_date <= $end
        WHERE p.name <> '' GROUP BY p.id, p.name HAVING n >= 3 ORDER BY n DESC LIMIT " . max(1, $limit));
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
    usort($rows, static fn($a, $b) => strcasecmp($a['name'], $b['name']));
    return cms_sh_render('catalogs', ['publishers' => $rows, 'total' => count($rows)]);
}

function cms_store_community_activity(): string
{
    $players = null;
    try {
        $players = cms_get_db()->query('SELECT players FROM player_history ORDER BY ts DESC LIMIT 1')->fetchColumn();
    } catch (PDOException $e) {
    }
    return cms_sh_render('community_activity', ['players' => $players !== false && $players !== null ? number_format((int)$players) : '']);
}

/** Counts behind the v5 "$10 / $5" browse buttons. */
function cms_store_price_counts(): array
{
    $end = cms_get_db()->quote(cms_sh_era_end());
    $counts = ['under10' => 0, 'under5' => 0];
    foreach (cms_get_db()->query("SELECT gp.price FROM game_packages gp JOIN game_details d ON d.app_id = gp.app_id
                                 WHERE d.release_date <= $end AND gp.price LIKE '$%' GROUP BY gp.app_id") as $r) {
        $v = cms_sa_money($r['price']);
        if ($v !== null && $v > 0 && $v < 10) {
            $counts['under10']++;
            if ($v < 5) {
                $counts['under5']++;
            }
        }
    }
    return $counts;
}

/** The v5 store bar (Featured Items / Genres / Demos / Videos / Mac + search); $home marks "Featured Items" active. */
function cms_store_header(bool $home = false): string
{
    $theme = cms_get_current_theme();
    $dir = CMS_ROOT . "/themes/$theme/storefront/layout";
    if (!is_file("$dir/_v5_header.twig")) {
        return '';
    }
    $era = (int)substr($theme, 0, 4);
    return cms_twig_env($dir)->render('_v5_header.twig', ['era' => $era, 'v5_home' => $home, 'root' => cms_sh_root(), 'theme' => $theme]);
}
