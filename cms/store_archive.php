<?php
/**
 * Storefront product data read from the archived-store tables
 * (sql/store_archive/01-03 SQL, from tools/storefront_grabber).
 *
 *   cms_store_app(int $appid): ?array   everything an app / DLC / demo / mod / video page shows
 *   cms_store_sub(int $subid): ?array   everything a package (sub) page shows
 *
 * Both return one normalized array shape for every era. A template shows the
 * parts its era's page had and simply ignores the rest. Apps and packages the
 * archive does not know (created by hand in the admin) fall back to the CMS
 * store_apps / subscriptions rows mapped into the same shape.
 */

if (!defined('CMS_ROOT')) {
    define('CMS_ROOT', dirname(__DIR__));
}
require_once __DIR__ . '/db.php';

/** Run a query, returning [] when the table is absent on an older install. */
function cms_sa_rows(string $sql, array $params = []): array
{
    try {
        $stmt = cms_get_db()->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        if (in_array($e->getCode(), ['42S02', '42S22'], true)) {
            return [];
        }
        throw $e;
    }
}

function cms_sa_row(string $sql, array $params = []): ?array
{
    $rows = cms_sa_rows($sql, $params);
    return $rows[0] ?? null;
}

/** "$19.99" / "19,99€" / "Free" -> float (null when no amount). */
function cms_sa_money(?string $text): ?float
{
    $text = trim((string)$text);
    if ($text === '') {
        return null;
    }
    if (preg_match('/^(free|gratis|gratuit|kostenlos|бесплатно|free to play|free!)/iu', $text)) {
        return 0.0;
    }
    if (!preg_match('/(\d[\d.,\s]*)/u', $text, $m)) {
        return null;
    }
    $n = preg_replace('/\s+/u', '', $m[1]);
    // "1.234,56" / "19,99" -> decimal comma
    if (preg_match('/,\d{2}$/', $n)) {
        $n = str_replace(['.', ','], ['', '.'], $n);
    } else {
        $n = str_replace(',', '', $n);
    }
    return is_numeric($n) ? (float)$n : null;
}

/** Plain number for templates that print "${{ price }}". */
function cms_sa_price_number(?float $v): string
{
    return $v === null ? '' : number_format($v, 2, '.', '');
}

/**
 * "Buy Half-Life 2" -> "Half-Life 2" (purchase-box headings in every page language,
 * plus "Pre-Purchase" and the free-to-play "Play").
 */
function cms_sa_strip_buy(string $name): string
{
    return trim(preg_replace(
        '/^(?:Buy|Pre-?purchase|Pre-?order|Play|Comprar|Kaufen|Kaufe|Acheter|Acquista|Kup|Köp|Koop|Køb|Kjøp|Osta|'
        . 'Купить|Закупуване|Cumpără|Αγορά|Satın Al|Koupit|Vásárlás|Megvásárlás|ซื้อ|เล่น|購買|购买|購入|구매|'
        . 'Vorbestellen|Précommander|Reservar)\s*[:\-]?\s+/iu', '', $name));
}

/** Store art lives in /images/gfx/<apps|subs>/<id>/<file>. */
function cms_sa_gfx_url(string $folder, int $id, ?string $file): ?string
{
    $file = trim((string)$file);
    if ($file === '' || strpos($file, '..') !== false) {
        return null;
    }
    if (!is_file(CMS_ROOT . "/images/gfx/$folder/$id/$file")) {
        return null;
    }
    return rtrim(cms_base_url(), '/') . "/images/gfx/$folder/$id/" . str_replace('%2F', '/', rawurlencode($file));
}

/** Feature (category) name -> icon basename used by the 2008+ spec boxes. */
function cms_sa_feature_icon(string $name): string
{
    static $map = [
        'single-player' => 'ico_singlePlayer', 'multi-player' => 'ico_multiPlayer',
        'online multi-player' => 'ico_multiPlayer', 'mmo' => 'ico_multiPlayer',
        'cross-platform multiplayer' => 'ico_multiPlayer', 'local multi-player' => 'ico_multiPlayer',
        'co-op' => 'ico_coop', 'local co-op' => 'ico_coop', 'online co-op' => 'ico_coop',
        'valve anti-cheat enabled' => 'ico_vac', 'hdr available' => 'ico_hdr',
        'captions available' => 'ico_cc', 'commentary available' => 'ico_commentary', 'stats' => 'ico_stats',
        'includes source sdk' => 'ico_sdk', 'includes level editor' => 'ico_editor',
        'full controller support' => 'ico_controller', 'controller enabled' => 'ico_controller',
        'partial controller support' => 'ico_partial_controller',
        'steam achievements' => 'ico_achievements', 'steam achievement' => 'ico_achievements',
        'steam cloud' => 'ico_cloud', 'steam leaderboards' => 'ico_leaderboards',
        'steam leaderboard' => 'ico_leaderboards', 'steam trading cards' => 'ico_cards',
        'steam workshop' => 'ico_workshop', 'downloadable content' => 'ico_dlc',
        'mods (require hl1)' => 'ico_mod_hl', 'mods (require hl2)' => 'ico_mod_hl2', 'half-life mod' => 'ico_mod_hl',
        'game demo' => 'ico_demo', 'in-app purchases' => 'ico_cart', 'vr support' => 'ico_vr',
    ];
    return $map[strtolower(trim($name))] ?? 'ico_singlePlayer';
}

/** Store order of the feature list (single-player first, as every era printed it). */
function cms_sa_sort_features(array $names): array
{
    static $order = ['single-player', 'multi-player', 'online multi-player', 'local multi-player', 'mmo',
        'co-op', 'online co-op', 'local co-op', 'cross-platform multiplayer', 'game demo',
        'downloadable content', 'mods (require hl1)', 'mods (require hl2)', 'half-life mod',
        'steam achievements', 'steam achievement', 'full controller support', 'partial controller support',
        'controller enabled', 'steam trading cards', 'captions available', 'steam workshop', 'steam cloud',
        'stats', 'steam leaderboards', 'steam leaderboard', 'includes level editor', 'includes source sdk',
        'commentary available', 'hdr available', 'valve anti-cheat enabled'];
    $rank = array_flip($order);
    usort($names, static function ($a, $b) use ($rank) {
        $ra = $rank[strtolower($a)] ?? 999;
        $rb = $rank[strtolower($b)] ?? 999;
        return $ra === $rb ? strcasecmp($a, $b) : $ra <=> $rb;
    });
    return $names;
}

/**
 * Language rows -> list + the strings older pages printed.
 *  interface / full_audio / subtitles: 1, 0 or null (unknown, page gave no grid)
 */
function cms_sa_languages(array $rows): array
{
    $list = [];
    foreach ($rows as $r) {
        $support = (string)($r['audio_support'] ?? 'unknown');
        $full = $r['has_full_audio'] === null ? null : (int)$r['has_full_audio'];
        if ($full === null && $support === 'full') {
            $full = 1;
        }
        $list[] = [
            'name'       => $r['name'],
            'code'       => $r['code'],
            'support'    => $support,
            'interface'  => $r['has_interface'] === null ? null : (int)$r['has_interface'],
            'full_audio' => $full,
            'subtitles'  => $r['has_subtitles'] === null ? null : (int)$r['has_subtitles'],
        ];
    }
    // English first, then alphabetical - the order the store printed
    usort($list, static fn($a, $b) => [$a['name'] !== 'English', $a['name']] <=> [$b['name'] !== 'English', $b['name']]);
    $has_grid = false;
    foreach ($list as $l) {
        if ($l['full_audio'] !== null || $l['subtitles'] !== null) {
            $has_grid = true;
            break;
        }
    }
    $names = array_column($list, 'name');
    $audio = array_values(array_filter($list, static fn($l) => $l['full_audio'] === 1));
    return [
        'languages'      => $list,
        'language_names' => $names,
        'languages_text' => implode(', ', $names),
        // "English*, French*, German" with the footnote "*languages with full audio support"
        'languages_starred' => implode(', ', array_map(
            static fn($l) => $l['name'] . ($l['full_audio'] === 1 && count($audio) < count($list) ? '*' : ''), $list)),
        'languages_has_audio_note' => $audio && count($audio) < count($list),
        'languages_has_grid' => $has_grid,
    ];
}

/** One system-requirement row -> labelled lines and an HTML block. */
function cms_sa_sysreq_block(?array $r): ?array
{
    if (!$r) {
        return null;
    }
    static $labels = [
        'os' => 'OS', 'processor' => 'Processor', 'memory' => 'Memory', 'graphics' => 'Graphics',
        'directx' => 'DirectX®', 'hard_drive' => 'Hard Drive', 'sound' => 'Sound', 'network' => 'Network',
    ];
    $lines = [];
    foreach ($labels as $k => $label) {
        $v = trim((string)($r[$k] ?? ''));
        if ($v !== '') {
            $lines[] = ['key' => $k, 'label' => $label, 'value' => $v];
        }
    }
    $notes = trim((string)($r['other_notes'] ?? ''));
    if (!$lines && $notes === '') {
        return null;
    }
    $esc = static fn($s) => htmlspecialchars($s, ENT_QUOTES, 'UTF-8');
    $html = '';
    foreach ($lines as $l) {
        $html .= '<b>' . $esc($l['label']) . ':</b> ' . $esc($l['value']) . '<br>';
    }
    if ($notes !== '') {
        // notes that carry their own label ("Additional Notes: ...") keep it
        $html .= ($lines && !preg_match('/^[^:\n]{2,40}:/u', $notes) ? '<b>Additional:</b> ' : '') . nl2br($esc($notes));
    }
    $fields = [];
    foreach (array_keys($labels) as $k) {
        $fields[$k] = trim((string)($r[$k] ?? ''));
    }
    // one-line form used by the 2005-2007 pages ("500 mhz processor, 96mb ram, ...")
    $plain = implode(', ', array_merge(array_column($lines, 'value'), $notes !== '' ? [$notes] : []));
    return $fields + ['other_notes' => $notes, 'lines' => $lines, 'html' => $html, 'text' => $plain];
}

/** Screenshots for an app, in archived order, with thumbnail and full-size urls. */
function cms_sa_app_screenshots(int $appid): array
{
    $media = cms_app_screenshot_list($appid);
    $order = array_column(cms_sa_rows('SELECT filename FROM screenshots WHERE app_id=? ORDER BY sort_order, id', [$appid]), 'filename');
    if ($order && $media) {
        $rank = [];
        foreach ($order as $i => $fn) {
            $rank[preg_replace('/\..*$/', '', $fn)] = $i;
        }
        usort($media, static fn($a, $b) => ($rank[$a['id']] ?? 9999) <=> ($rank[$b['id']] ?? 9999));
    }
    foreach ($media as &$m) {
        $m['full_url'] = cms_app_gfx_full_url($m, '1024');
        $m['large_url'] = cms_app_gfx_full_url($m, '1920');
        $m['medium_url'] = cms_app_gfx_full_url($m, '600');
    }
    unset($m);
    return $media;
}

/**
 * Full product record for an app page.
 */
function cms_store_app(int $appid): ?array
{
    static $cache = [];
    if (array_key_exists($appid, $cache)) {
        return $cache[$appid];
    }
    if ($appid <= 0) {
        return $cache[$appid] = null;
    }

    $g = cms_sa_row('SELECT * FROM games WHERE app_id=?', [$appid]);
    $t = cms_sa_row('SELECT * FROM trailers WHERE trailer_app_id=?', [$appid]);
    $cms = cms_sa_row('SELECT * FROM store_apps WHERE appid=?', [$appid]);
    if (!$g && !$t && !$cms) {
        return $cache[$appid] = null;
    }

    $d = cms_sa_row('SELECT * FROM game_details WHERE app_id=?', [$appid]) ?? [];
    $notes = [];
    foreach (cms_sa_rows('SELECT note_type, note_html FROM app_page_notes WHERE app_id=?', [$appid]) as $n) {
        $notes[$n['note_type']] = $n['note_html'];
    }
    $source = cms_sa_row('SELECT page_language, layout, capture_ts, source_url FROM app_page_sources WHERE app_id=?', [$appid]);

    // ---- companies ------------------------------------------------------------------
    $devs = cms_sa_rows('SELECT d.id, d.name, d.website, gd.role FROM game_developers gd JOIN developers d ON d.id=gd.developer_id
                         WHERE gd.app_id=? ORDER BY gd.sort_order, d.name', [$appid]);
    $pubs = cms_sa_rows('SELECT p.id, p.name, p.website FROM game_publishers gp JOIN publishers p ON p.id=gp.publisher_id
                         WHERE gp.app_id=? ORDER BY gp.sort_order, p.name', [$appid]);
    if ($t) {
        $devs = $devs ?: cms_sa_rows('SELECT d.id, d.name, d.website, td.role FROM trailer_developers td JOIN developers d ON d.id=td.developer_id
                                       WHERE td.trailer_app_id=? ORDER BY d.name', [$appid]);
        $pubs = $pubs ?: cms_sa_rows('SELECT p.id, p.name, p.website FROM trailer_publishers tp JOIN publishers p ON p.id=tp.publisher_id
                                       WHERE tp.trailer_app_id=? ORDER BY p.name', [$appid]);
    }
    if (!$devs && !empty($d['developer_id'])) {
        $devs = cms_sa_rows('SELECT id, name, website FROM developers WHERE id=?', [$d['developer_id']]);
    }
    if (!$pubs && !empty($d['publisher_id'])) {
        $pubs = cms_sa_rows('SELECT id, name, website FROM publishers WHERE id=?', [$d['publisher_id']]);
    }
    $developers = array_values(array_filter($devs, static fn($r) => ($r['role'] ?? 'developer') !== 'producer'));
    $producers  = array_values(array_filter($devs, static fn($r) => ($r['role'] ?? '') === 'producer'));
    if (!$developers && $t && trim((string)$t['producer']) !== '') {
        $developers = [['id' => null, 'name' => trim($t['producer']), 'website' => null]];
    }
    if (!$developers && $cms && trim((string)$cms['developer']) !== '') {
        $developers = [['id' => null, 'name' => trim($cms['developer']), 'website' => null]];
    }

    // ---- classification ------------------------------------------------------------
    $genres = array_column(cms_sa_rows(
        $t ? 'SELECT g.name FROM trailer_genres x JOIN genres g ON g.id=x.genre_id WHERE x.trailer_app_id=? ORDER BY g.name'
           : 'SELECT g.name FROM game_genres x JOIN genres g ON g.id=x.genre_id WHERE x.app_id=? ORDER BY g.name', [$appid]), 'name');
    if ($t && !$genres) {
        $genres = array_column(cms_sa_rows('SELECT g.name FROM game_genres x JOIN genres g ON g.id=x.genre_id WHERE x.app_id=? ORDER BY g.name', [$appid]), 'name');
    }
    $franchise = cms_sa_row('SELECT f.name FROM game_franchises gf JOIN franchises f ON f.id=gf.franchise_id WHERE gf.app_id=?', [$appid])['name']
        ?? (cms_sa_row("SELECT option_value FROM game_options WHERE app_id=? AND option_name='Franchise'", [$appid])['option_value'] ?? null);
    $feature_names = array_column(cms_sa_rows('SELECT c.name FROM game_categories gc JOIN categories c ON c.id=gc.category_id WHERE gc.app_id=?', [$appid]), 'name');
    $features = array_map(static fn($n) => ['name' => $n, 'icon' => cms_sa_feature_icon($n)], cms_sa_sort_features($feature_names));
    $platforms = array_column(cms_sa_rows('SELECT platform FROM app_platforms WHERE app_id=? ORDER BY FIELD(platform,"win","mac","linux")', [$appid]), 'platform');

    // ---- kind and relations ---------------------------------------------------------
    $rel = cms_sa_rows('SELECT r.related_app_id, r.relation_type, COALESCE(g.title, t.title) AS title
                        FROM game_related r LEFT JOIN games g ON g.app_id=r.related_app_id
                        LEFT JOIN trailers t ON t.trailer_app_id=r.related_app_id
                        WHERE r.app_id=?', [$appid]);
    $by = [];
    foreach ($rel as $r) {
        $by[$r['relation_type']][] = ['appid' => (int)$r['related_app_id'], 'title' => $r['title']];
    }
    $parent = null;
    if ($t) {
        $kind = 'video';
        $pg = cms_sa_row('SELECT gt.app_id, g.title FROM game_trailers gt LEFT JOIN games g ON g.app_id=gt.app_id WHERE gt.trailer_app_id=? LIMIT 1', [$appid]);
        if ($pg) {
            $parent = ['appid' => (int)$pg['app_id'], 'title' => $pg['title']];
        }
    } elseif (!empty($by['dlc_of'])) {
        $kind = 'dlc';
        $parent = $by['dlc_of'][0];
    } elseif (!empty($by['demo_of'])) {
        $kind = 'demo';
        $parent = $by['demo_of'][0];
    } elseif (!empty($by['mod_requires'])) {
        $kind = 'mod';
        $parent = $by['mod_requires'][0];
    } elseif (in_array('Game demo', $feature_names, true)) {
        $kind = 'demo';
    } else {
        $kind = 'game';
    }
    if ($parent && empty($parent['title'])) {
        $parent['title'] = cms_sa_row('SELECT name FROM store_apps WHERE appid=?', [$parent['appid']])['name'] ?? '';
    }

    // ---- purchase -------------------------------------------------------------------
    $packages = [];
    foreach (cms_sa_rows('SELECT gp.sub_id, gp.package_name, gp.price, gp.discount_percent, s.title AS sub_title
                          FROM game_packages gp LEFT JOIN subs s ON s.sub_id=gp.sub_id
                          WHERE gp.app_id=? ORDER BY gp.id', [$appid]) as $p) {
        $amount = cms_sa_money($p['price']);
        $name = (string)($p['package_name'] ?: $p['sub_title'] ?: '');
        $items = $p['sub_id'] !== null
            ? array_map(static fn($r) => ['appid' => (int)$r['app_id'], 'name' => $r['app_name']],
                cms_sa_rows('SELECT app_id, app_name FROM sub_apps WHERE sub_id=? ORDER BY app_name', [(int)$p['sub_id']]))
            : [];
        $packages[] = [
            'subid'            => $p['sub_id'] !== null ? (int)$p['sub_id'] : null,
            'name'             => $name,
            // "Buy Counter-Strike" -> "Counter-Strike" for the older "Purchase:" rows
            'title'            => cms_sa_strip_buy($name),
            'items'            => $items,          // what the package contains (name per app)
            'price'            => cms_sa_price_number($amount),
            'price_value'      => $amount,
            'price_display'    => (string)$p['price'],
            'discount_percent' => $p['discount_percent'] !== null ? (int)$p['discount_percent'] : null,
        ];
    }
    // Only packages that could be sold at the era end: a bundle such as The
    // Orange Box or Valve Complete Pack is not offered on a 2006 store page.
    require_once __DIR__ . '/storefront_home.php';
    $packages = array_values(array_filter($packages,
        static fn(array $p): bool => $p['subid'] === null || cms_store_sub_in_era($p['subid'])));
    if (!$packages && $cms) {
        foreach (cms_sa_rows('SELECT s.subid, s.name, s.price FROM subscriptions s JOIN subscription_apps sa ON s.subid=sa.subid
                              WHERE sa.appid=? ORDER BY s.price', [$appid]) as $p) {
            if (!cms_store_sub_in_era((int)$p['subid'])) {
                continue;                    // imported package not on the store yet
            }
            $packages[] = ['subid' => (int)$p['subid'], 'name' => $p['name'], 'title' => $p['name'], 'items' => [],
                'price' => cms_sa_price_number((float)$p['price']), 'price_value' => (float)$p['price'],
                'price_display' => '$' . cms_sa_price_number((float)$p['price']), 'discount_percent' => null];
        }
    }
    // The app's own purchase row is the package named after it, else the first one.
    $own = null;
    $title = (string)($g['title'] ?? $t['title'] ?? $cms['name'] ?? '');
    $tkey = strtolower(preg_replace('/[^a-z0-9]/i', '', $title));
    foreach ($packages as $i => $p) {
        if (strtolower(preg_replace('/[^a-z0-9]/i', '', $p['title'])) === $tkey) {
            $own = $i;
            break;
        }
    }
    if ($own === null) {
        foreach ($packages as $i => $p) {          // a package holding just this app
            if (count($p['items']) === 1 && $p['items'][0]['appid'] === $appid) {
                $own = $i;
                break;
            }
        }
    }
    if ($own === null && $packages) {
        $own = 0;
    }
    $own_pkg = $own !== null ? $packages[$own] : null;
    $price_value = $own_pkg['price_value'] ?? ($cms && $cms['price'] !== null ? (float)$cms['price'] : null);

    $dlc = [];
    foreach (cms_sa_rows('SELECT dlc_app_id, dlc_name, price, sub_id FROM game_dlc WHERE app_id=? ORDER BY sort_order, dlc_name', [$appid]) as $r) {
        $dlc[] = ['appid' => (int)$r['dlc_app_id'], 'title' => $r['dlc_name'], 'price_display' => (string)$r['price'],
            'price' => cms_sa_price_number(cms_sa_money($r['price'])), 'subid' => $r['sub_id'] !== null ? (int)$r['sub_id'] : null];
    }

    // ---- requirements ---------------------------------------------------------------
    $req = ['minimum' => null, 'recommended' => null];
    foreach (cms_sa_rows('SELECT * FROM system_requirements WHERE app_id=?', [$appid]) as $r) {
        $req[$r['requirement_type']] = cms_sa_sysreq_block($r);
    }
    $req_other = ['mac' => ['minimum' => null, 'recommended' => null], 'linux' => ['minimum' => null, 'recommended' => null]];
    foreach (cms_sa_rows('SELECT * FROM system_requirements_other_os WHERE app_id=?', [$appid]) as $r) {
        $req_other[$r['platform']][$r['requirement_type']] = cms_sa_sysreq_block($r);
    }
    if (!$req['minimum'] && !$req['recommended'] && $cms) {
        foreach (['minimum' => 'sysreq_min', 'recommended' => 'sysreq_rec'] as $k => $col) {
            $v = trim((string)($cms[$col] ?? ''));
            if ($v !== '') {
                $req[$k] = ['lines' => [], 'other_notes' => $v, 'html' => $v, 'text' => strip_tags($v)];
            }
        }
    }

    // ---- languages, rating, achievements --------------------------------------------
    $lang = cms_sa_languages(cms_sa_rows(
        ($t ? 'SELECT l.name, l.code, x.audio_support, x.has_interface, x.has_full_audio, x.has_subtitles
               FROM trailer_languages x JOIN languages l ON l.id=x.language_id WHERE x.trailer_app_id=?'
            : 'SELECT l.name, l.code, x.audio_support, x.has_interface, x.has_full_audio, x.has_subtitles
               FROM game_languages x JOIN languages l ON l.id=x.language_id WHERE x.app_id=?'), [$appid]));
    $rating = trim((string)($d['game_rating'] ?? ''));
    $descriptors = array_column(cms_sa_rows('SELECT descriptor FROM game_rating_descriptors WHERE app_id=?', [$appid]), 'descriptor');
    $ach = cms_sa_row('SELECT achievement_count FROM app_achievements WHERE app_id=?', [$appid]);
    $ach_icons = [];
    foreach (cms_sa_rows('SELECT filename, title, icon_url FROM app_achievement_icons WHERE app_id=? ORDER BY sort_order', [$appid]) as $r) {
        $ach_icons[] = ['filename' => $r['filename'], 'title' => $r['title'],
            'url' => cms_sa_gfx_url('apps', $appid, 'achievements/' . $r['filename']) ?? $r['icon_url']];
    }

    // ---- links / media --------------------------------------------------------------
    $links = [];
    $movies = [];
    foreach (cms_sa_rows('SELECT link_type, url, title FROM media_links WHERE app_id=? ORDER BY id', [$appid]) as $r) {
        if ($r['link_type'] === 'movie') {
            // ".../steam/apps/<movie_id>/movieLrg.flv" -> thumbnail apps/<movie_id>/movie.184x123.jpg
            $mid = preg_match('~/apps/(\d+)/movie~', (string)$r['url'], $mm) ? (int)$mm[1]
                : (preg_match('/^movie (\d+)/', (string)$r['title'], $mm) ? (int)$mm[1] : null);
            $thumb = null;
            if ($mid) {
                foreach (['movie.184x123.jpg', 'movie.293x165.jpg', 'movie.jpg'] as $f) {
                    if ($thumb = cms_sa_gfx_url('apps', $mid, $f)) {
                        break;
                    }
                }
            }
            $movies[] = ['url' => $r['url'], 'title' => $r['title'], 'movie_id' => $mid, 'thumb_url' => $thumb];
        } elseif ($r['link_type'] === 'website' && stripos((string)$r['url'], 'metacritic.com') !== false) {
            continue;                       // the metascore box link, not the game's site
        } elseif ($r['link_type'] !== 'other') {
            $links[$r['link_type']] ??= ['url' => $r['url'], 'title' => $r['title']];
        }
    }
    if ($t) {
        foreach (cms_sa_rows('SELECT link_type, url, title FROM trailer_links WHERE trailer_app_id=? ORDER BY id', [$appid]) as $r) {
            $links[$r['link_type']] ??= ['url' => $r['url'], 'title' => $r['title']];
        }
        if (!empty($t['video_asset_path'])) {
            array_unshift($movies, ['url' => $t['video_asset_path'], 'title' => $t['title']]);
        }
    }
    $trailers = [];
    foreach (cms_sa_rows('SELECT t.trailer_app_id, t.title, t.length, t.resolution, t.video_asset_path, t.release_date
                          FROM game_trailers gt JOIN trailers t ON t.trailer_app_id=gt.trailer_app_id
                          WHERE gt.app_id=? ORDER BY t.release_date, t.trailer_app_id', [$appid]) as $r) {
        $trailers[] = ['appid' => (int)$r['trailer_app_id'], 'title' => $r['title'], 'length' => $r['length'],
            'resolution' => $r['resolution'], 'video_url' => $r['video_asset_path'], 'release_date' => $r['release_date'],
            'capsule_url' => cms_app_capsule_url((int)$r['trailer_app_id'])];
    }
    $reviews = cms_sa_rows('SELECT quote, source, url FROM app_press_reviews WHERE app_id=? ORDER BY sort_order', [$appid]);
    $awards = [];
    foreach (cms_sa_rows('SELECT award_text, image_url, is_heading FROM app_awards WHERE app_id=? ORDER BY sort_order', [$appid]) as $r) {
        $awards[] = ['text' => $r['award_text'], 'image_url' => $r['image_url'], 'is_heading' => (bool)$r['is_heading']];
    }

    // ---- images ---------------------------------------------------------------------
    $images = [];
    foreach (cms_sa_rows('SELECT filename, image_role FROM app_images WHERE app_id=?', [$appid]) as $r) {
        $url = cms_sa_gfx_url('apps', $appid, $r['filename']);
        if ($url) {
            $images[$r['image_role']][] = $url;
        }
    }
    $header_url = cms_sa_gfx_url('apps', $appid, $g['header_image_filename'] ?? $t['header_image_filename'] ?? null)
        ?? ($images['header'][0] ?? null)
        ?? cms_app_header_image_url($appid, $cms['main_image'] ?? '');

    // ---- text -----------------------------------------------------------------------
    $description = (string)($g['about_game_description'] ?? '');
    if ($description === '' && $cms) {
        $description = (string)$cms['description'];
    }
    $release_date = $d['release_date'] ?? $t['release_date'] ?? ($cms['release_date'] ?? null);
    $release_date = $release_date ? substr((string)$release_date, 0, 10) : null;
    $metascore = $g['metascore'] ?? ($cms['metacritic'] ?? null);

    $app = [
        'appid'            => $appid,
        'title'            => $title,
        'name'             => $title,
        'kind'             => $kind,
        'is_dlc'           => $kind === 'dlc',
        'is_demo'          => $kind === 'demo',
        'is_mod'           => $kind === 'mod',
        'is_video'         => $kind === 'video',
        'parent'           => $parent,
        'demos'            => $by['demo'] ?? [],
        'source'           => $source,                 // layout / capture_ts / language of the archived page
        'in_archive'       => (bool)($g || $t),

        'description'      => $description,            // HTML
        'short_description'=> $notes['short_description'] ?? '',
        'legal'            => $notes['legal'] ?? '',   // trademark / copyright text under the requirements
        'drm_note'         => $notes['drm'] ?? '',
        'notice'           => $notes['notice'] ?? '',
        'promo'            => $notes['promo'] ?? '',
        'purchase_offer'   => $notes['purchase_offer'] ?? '',
        'purchase_note'    => cms_sa_row('SELECT note_html FROM game_purchase_notes WHERE app_id=?', [$appid])['note_html'] ?? '',
        'early_access_note'=> $notes['early_access_devnotes'] ?? '',
        'notes'            => $notes,

        'developers'       => $developers,
        'publishers'       => $pubs,
        'producers'        => $producers,
        'developer'        => implode(', ', array_column($developers, 'name')),
        'publisher'        => implode(', ', array_column($pubs, 'name')),
        'genres'           => $genres,
        'genre'            => implode(', ', $genres),
        'franchise'        => $franchise,
        'release_date'     => $release_date,
        'release_date_text'=> $release_date ? date('j M Y', strtotime($release_date)) : '',
        'features'         => $features,
        'feature_names'    => array_column($features, 'name'),
        'platforms'        => $platforms ?: ['win'],
        'has_mac'          => in_array('mac', $platforms, true),
        'has_linux'        => in_array('linux', $platforms, true),

        'metascore'        => $metascore !== null && $metascore !== '' ? (int)$metascore : null,
        'metascore_url'    => $g['metascore_url'] ?? ($cms['metacritic_url'] ?? null),
        'rating'           => $rating,                 // "M", "E10+", "PEGI 16", ...
        'rating_descriptors' => $descriptors,
        'rating_image'     => cms_app_rating_image($appid),
        'rating_notice'    => $notes['rating_notice'] ?? '',

        'achievement_count'=> $ach ? (int)$ach['achievement_count'] : 0,
        'achievement_icons'=> $ach_icons,

        'sysreq'           => $req,
        'sysreq_mac'       => $req_other['mac'],
        'sysreq_linux'     => $req_other['linux'],

        'packages'         => $packages,
        'own_package'      => $own_pkg,
        'other_packages'   => array_values(array_filter($packages, static fn($p, $i) => $i !== $own, ARRAY_FILTER_USE_BOTH)),
        'price_value'      => $price_value,
        'price'            => cms_sa_price_number($price_value),
        'price_display'    => $own_pkg['price_display'] ?? ($price_value !== null ? '$' . cms_sa_price_number($price_value) : ''),
        'discount_percent' => $own_pkg['discount_percent'] ?? null,
        'dlc'              => $dlc,

        'screenshots'      => cms_sa_app_screenshots($appid),
        'trailers'         => $trailers,
        'movies'           => $movies,
        'video'            => $t ? ['length' => $t['length'], 'resolution' => $t['resolution'], 'url' => $t['video_asset_path']] : null,
        'links'            => $links,                  // website / forum / community / manual / news / update_history
        'website_url'      => $links['website']['url'] ?? null,
        'press_reviews'    => $reviews,
        'awards'           => $awards,

        'header_url'       => $header_url,
        'capsule_url'      => cms_app_capsule_url($appid),
        'page_background_url' => $images['page_background'][0] ?? null,
        'images'           => $images,
    ];
    $app += $lang;
    return $cache[$appid] = $app;
}

/**
 * Full record for a package (sub) page.
 */
function cms_store_sub(int $subid): ?array
{
    static $cache = [];
    if (array_key_exists($subid, $cache)) {
        return $cache[$subid];
    }
    if ($subid <= 0) {
        return $cache[$subid] = null;
    }
    $s = cms_sa_row('SELECT * FROM subs WHERE sub_id=?', [$subid]);
    $cms = cms_sa_row('SELECT * FROM subscriptions WHERE subid=?', [$subid]);
    if (!$s && !$cms) {
        return $cache[$subid] = null;
    }
    $notes = [];
    foreach (cms_sa_rows('SELECT note_type, note_html FROM sub_page_notes WHERE sub_id=?', [$subid]) as $n) {
        $notes[$n['note_type']] = $n['note_html'];
    }

    // ---- contents -------------------------------------------------------------------
    $items = [];
    $rows = cms_sa_rows('SELECT sa.app_id, sa.app_name, sa.item_price, sa.item_rating FROM sub_apps sa WHERE sa.sub_id=?', [$subid]);
    if (!$rows && $cms) {
        $rows = array_map(static fn($r) => ['app_id' => $r['appid'], 'app_name' => $r['name'],
            'item_price' => $r['price'] !== null ? '$' . cms_sa_price_number((float)$r['price']) : null, 'item_rating' => null],
            cms_sa_rows('SELECT a.appid, a.name, a.price FROM subscription_apps sa JOIN store_apps a ON a.appid=sa.appid WHERE sa.subid=?', [$subid]));
    }
    foreach ($rows as $r) {
        $aid = (int)$r['app_id'];
        $app = cms_store_app($aid);
        $price = cms_sa_money($r['item_price']) ?? ($app['price_value'] ?? null);
        $items[] = [
            'appid'         => $aid,
            'name'          => $r['app_name'] ?: ($app['title'] ?? ''),
            'title'         => $r['app_name'] ?: ($app['title'] ?? ''),
            'price_display' => (string)($r['item_price'] ?? ($app['price_display'] ?? '')),
            'price'         => cms_sa_price_number($price),
            'price_value'   => $price,
            'rating'        => $r['item_rating'] ?: null,
            'developer'     => $app['developer'] ?? '',
            'publisher'     => $app['publisher'] ?? '',
            'genre'         => $app['genre'] ?? '',
            'release_date'  => $app['release_date'] ?? null,
            'metascore'     => $app['metascore'] ?? null,
            'metacritic'    => $app['metascore'] ?? null,
            'kind'          => $app['kind'] ?? 'game',
            'is_mod'        => ($app['kind'] ?? '') === 'mod',
            'platforms'     => $app['platforms'] ?? ['win'],
            'capsule_url'   => cms_app_capsule_url($aid),
            'header_url'    => $app['header_url'] ?? null,
        ];
    }

    // ---- prices ---------------------------------------------------------------------
    $bundle = $s['bundle_price'] ?? null;
    $bundle = $bundle !== null ? (float)$bundle : ($cms ? (float)$cms['price'] : cms_sa_money($s['package_price'] ?? $s['cost_to_you'] ?? null));
    $individual = $s['individual_total_price'] ?? null;
    $individual = $individual !== null ? (float)$individual : cms_sa_money($s['individual_total'] ?? null);
    if ($individual === null && $items) {
        $sum = array_sum(array_map(static fn($i) => (float)$i['price_value'], $items));
        $individual = $sum > 0 ? $sum : null;
    }
    $savings = $s['savings_amount'] ?? null;
    $savings = $savings !== null ? (float)$savings : cms_sa_money($s['you_save'] ?? null);
    if ($savings === null && $individual !== null && $bundle !== null && $individual > $bundle) {
        $savings = $individual - $bundle;
    }
    $adjustments = [];
    if (!empty($notes['price_adjustments'])) {
        foreach (preg_split('/\R/', strip_tags(str_replace(['<br>', '<br/>', '<br />'], "\n", $notes['price_adjustments']))) as $line) {
            $line = trim($line);
            if ($line !== '' && preg_match('/^(.*?)[:\s]+(-?\s*[^\s]*\d[\d.,]*[^\s]*)$/u', $line, $m)) {
                $adjustments[] = ['label' => trim($m[1], " :"), 'amount' => trim($m[2])];
            } elseif ($line !== '') {
                $adjustments[] = ['label' => $line, 'amount' => ''];
            }
        }
    }
    $cur = $s['price_currency'] ?? 'USD';
    $fmt = static fn(?float $v) => $v === null ? '' : ($cur === 'USD' || $cur === '' ? '$' . cms_sa_price_number($v) : cms_sa_price_number($v) . ' ' . $cur);

    // ---- details --------------------------------------------------------------------
    $devs = cms_sa_rows('SELECT d.id, d.name, d.website FROM sub_developers x JOIN developers d ON d.id=x.developer_id WHERE x.sub_id=? ORDER BY d.name', [$subid]);
    $pubs = cms_sa_rows('SELECT p.id, p.name, p.website FROM sub_publishers x JOIN publishers p ON p.id=x.publisher_id WHERE x.sub_id=? ORDER BY p.name', [$subid]);
    $genres = array_column(cms_sa_rows('SELECT g.name FROM sub_genres x JOIN genres g ON g.id=x.genre_id WHERE x.sub_id=? ORDER BY g.name', [$subid]), 'name');
    $feature_names = array_column(cms_sa_rows('SELECT spec_name FROM sub_specs WHERE sub_id=?', [$subid]), 'spec_name');
    $features = array_map(static fn($n) => ['name' => $n, 'icon' => cms_sa_feature_icon($n)], cms_sa_sort_features($feature_names));
    $platforms = array_column(cms_sa_rows('SELECT platform FROM sub_platforms WHERE sub_id=? ORDER BY FIELD(platform,"win","mac","linux")', [$subid]), 'platform');
    $lang = cms_sa_languages(cms_sa_rows('SELECT l.name, l.code, x.audio_support, x.has_interface, x.has_full_audio, x.has_subtitles
                                          FROM sub_languages x JOIN languages l ON l.id=x.language_id WHERE x.sub_id=?', [$subid]));
    $release = cms_sa_row('SELECT release_date FROM sub_dates WHERE sub_id=?', [$subid])['release_date'] ?? null;
    $rating = cms_sa_row('SELECT game_rating FROM sub_ratings WHERE sub_id=?', [$subid])['game_rating'] ?? '';
    $images = [];
    foreach (cms_sa_rows('SELECT filename, image_role FROM sub_images WHERE sub_id=?', [$subid]) as $r) {
        $url = cms_sa_gfx_url('subs', $subid, $r['filename']);
        if ($url) {
            $images[$r['image_role']][] = $url;
        }
    }
    $franchise = cms_sa_row('SELECT f.name FROM sub_franchises x JOIN franchises f ON f.id=x.franchise_id WHERE x.sub_id=?', [$subid])['name'] ?? null;
    $title = (string)($s['title'] ?? $cms['name'] ?? '');
    if (preg_match('/^(steam|steam games|welcome to steam)$/i', trim($title))) {
        // early captures stored the site title; name the package after what it holds
        $names = array_column($items, 'name');
        $title = (string)($cms['name'] ?? '') ?: (count($names) === 1 ? $names[0] : ($names ? implode(', ', $names) : $title));
    }

    $sub = [
        'subid'            => $subid,
        'title'            => $title,
        'name'             => $title,
        'source'           => cms_sa_row('SELECT page_language, layout, capture_ts, source_url FROM sub_page_sources WHERE sub_id=?', [$subid]),
        'in_archive'       => (bool)$s,
        'items'            => $items,
        'apps'             => $items,
        'item_count'       => count($items),

        'price_value'      => $bundle,
        'price'            => cms_sa_price_number($bundle),
        'bundle_price'     => $bundle,
        'price_display'    => (string)($s['package_price'] ?? $s['cost_to_you'] ?? '') ?: $fmt($bundle),
        'cost_to_you'      => (string)($s['cost_to_you'] ?? '') ?: $fmt($bundle),
        'individual_total_value' => $individual,
        'individual_total' => (string)($s['individual_total'] ?? '') ?: $fmt($individual),
        'savings_value'    => $savings,
        'you_save'         => (string)($s['you_save'] ?? '') ?: ($savings ? $fmt($savings) : ''),
        'currency'         => $cur,
        'price_adjustments'=> $adjustments,

        'description'      => $notes['description'] ?? '',
        'legal'            => $notes['legal'] ?? '',
        'drm_note'         => $notes['drm'] ?? '',
        'notice'           => $notes['notice'] ?? '',
        'promo'            => $notes['promo'] ?? '',
        'purchase_offer'   => $notes['purchase_offer'] ?? '',
        'purchase_note'    => $notes['purchase_note'] ?? '',
        'rating_notice'    => $notes['rating_notice'] ?? '',
        'notes'            => $notes,

        'developers'       => $devs,
        'publishers'       => $pubs,
        'developer'        => implode(', ', array_column($devs, 'name')),
        'publisher'        => implode(', ', array_column($pubs, 'name')),
        'genres'           => $genres,
        'genre'            => implode(', ', $genres),
        'franchise'        => $franchise,
        'release_date'     => $release,
        'release_date_text'=> $release ? date('j M Y', strtotime($release)) : '',
        'features'         => $features,
        'feature_names'    => array_column($features, 'name'),
        'platforms'        => $platforms ?: ['win'],
        'has_mac'          => in_array('mac', $platforms, true),
        'has_linux'        => in_array('linux', $platforms, true),
        'rating'           => $rating,
        'rating_descriptors' => array_column(cms_sa_rows('SELECT descriptor FROM sub_rating_descriptors WHERE sub_id=?', [$subid]), 'descriptor'),
        'language_note'    => cms_sa_row('SELECT note_html FROM sub_language_notes WHERE sub_id=?', [$subid])['note_html'] ?? '',

        'header_url'       => cms_sub_header_image_url($subid) ?? ($images['header'][0] ?? null),
        'capsule_url'      => $images['capsule'][0] ?? null,
        'images'           => $images,
    ];
    $sub += $lang;
    return $cache[$subid] = $sub;
}
