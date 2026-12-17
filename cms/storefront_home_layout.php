<?php
/**
 * Store front home layout of the 2008+ themes: which sections the home page
 * shows, in which column and order, and the tabs of the tabbed sections.
 *
 *   storefront_home_sections  one row per section: theme, area (top = above
 *                             the columns, main = the wide column, side = the
 *                             narrow right column), ord, type (CMS_SH_TYPES),
 *                             title, item_limit, per_page, slot, auto_source,
 *                             auto_param, content (HTML blocks), enabled
 *   storefront_home_tabs      the tabs of a capsule_tabs / product_tabs
 *                             section: label, icon, slot, auto_source,
 *                             auto_param, item_limit, ord
 *
 * A section or tab takes its products from storefront_home_items rows whose
 * `section` is its slot; without rows it is filled by its automatic source
 * (cms_sh_auto(), dated to the theme's era). The built-in slots (large,
 * small, tab_new, spotlight, ...) carry the selections seeded from the
 * archived home pages; sections and tabs added in the admin get their own
 * slot (s<id> / t<id>).
 *
 * A theme with no rows uses cms_sh_default_layout(): the sections of its
 * archived home page. The admin page (cms/admin/storefront_home.php) copies
 * that into the tables on the first layout change.
 *
 * The markup of each type is the theme's layouts/partials/store/<partial>.twig,
 * so a type is offered for a theme only when the theme has that partial.
 * index.twig places the three areas with {{ store_home('top'|'main'|'side') }}.
 */

require_once __DIR__ . '/storefront_home.php';

const CMS_SH_AREAS = [
    'top'  => 'Above the columns',
    'main' => 'Main column',
    'side' => 'Side column',
];

/**
 * Section types: label, admin description, partial, areas it fits, whether it
 * holds picked items (items) or tabs (tabs) or HTML (html), default limit /
 * per page / automatic source, the art size an automatic pick needs, and
 * whether a page can show it only once (single: its script uses fixed ids).
 */
const CMS_SH_TYPES = [
    'promo' => ['label' => 'Promo banner', 'desc' => 'Full-width banner above the columns: one image and link.',
        'partial' => 'promo', 'areas' => ['top'], 'items' => true, 'limit' => 1, 'source' => 'none', 'art' => 'header', 'single' => true, 'headline' => true],
    'large' => ['label' => 'Large capsules', 'desc' => 'The big rotating capsule (2008/2009) or main cluster (2010+) with headline and blurb.',
        'partial' => 'large_capsules', 'areas' => ['main'], 'items' => true, 'limit' => 12, 'source' => 'new', 'art' => 'large', 'single' => true, 'headline' => true],
    'capsule_tabs' => ['label' => 'Small capsules (tabbed)', 'desc' => 'Grid of small capsules; with several tabs (Featured PC Games / Featured Mac Games) a tab bar switches them.',
        'partial' => 'capsule_tabs', 'areas' => ['main'], 'tabs' => true, 'limit' => 36, 'source' => 'new', 'art' => 'small'],
    'product_tabs' => ['label' => 'Product list tabs', 'desc' => 'Tabbed product rows with prices and paging (New releases / Top Sellers / Coming soon / Specials ...).',
        'partial' => 'tabs', 'areas' => ['main'], 'tabs' => true, 'limit' => 30, 'per_page' => 10, 'source' => 'new', 'art' => 'tiny'],
    'spotlight' => ['label' => 'Spotlight', 'desc' => 'Featured product with art and blurb (2011+: several, paged).',
        'partial' => 'spotlight', 'areas' => ['side'], 'items' => true, 'limit' => 4, 'source' => 'top', 'art' => 'small', 'single' => true, 'headline' => true],
    'dailydeal' => ['label' => "Today's Deal", 'desc' => 'One discounted product with a countdown to the next 10am Pacific.',
        'partial' => 'dailydeal', 'areas' => ['side'], 'items' => true, 'limit' => 1, 'source' => 'specials', 'art' => 'header', 'single' => true],
    'specials' => ['label' => 'Product list', 'desc' => 'Short list of small capsules with prices (the Specials block); any source or picked items.',
        'partial' => 'specials', 'areas' => ['side', 'main'], 'items' => true, 'limit' => 3, 'source' => 'specials', 'art' => 'tiny'],
    'videos' => ['label' => 'Videos', 'desc' => 'Videos / trailers.',
        'partial' => 'videos', 'areas' => ['main', 'side'], 'items' => true, 'limit' => 9, 'source' => 'video', 'art' => null],
    'demos' => ['label' => 'Demos', 'desc' => 'Game demos.',
        'partial' => 'demos', 'areas' => ['main', 'side'], 'items' => true, 'limit' => 9, 'source' => 'demo', 'art' => null],
    'news' => ['label' => 'Steam news', 'desc' => 'Latest news posts up to the era date.',
        'partial' => 'news', 'areas' => ['main', 'side'], 'limit' => 5, 'single' => true],
    'community' => ['label' => 'Community activity', 'desc' => 'Players online chart (and the sign-in prompt on 2011+).',
        'partial' => 'community_activity', 'areas' => ['side'], 'single' => true],
    'price_buttons' => ['label' => 'Under $10 / $5 buttons', 'desc' => 'Browse buttons for cheap games.',
        'partial' => 'price_buttons', 'areas' => ['side', 'main'], 'single' => true],
    'partners' => ['label' => 'Featured partners', 'desc' => 'Publisher catalogs link and partner links (HTML).',
        'partial' => 'partners', 'areas' => ['side'], 'html' => true],
    'install' => ['label' => 'Install Steam', 'desc' => 'Install Steam Now button and More about Steam link.',
        'partial' => 'install', 'areas' => ['side'], 'single' => true],
    'html' => ['label' => 'Custom block', 'desc' => 'Titled block with your own HTML (Gifting, Merchandise, Follow us ...).',
        'partial' => 'html', 'areas' => ['main', 'side', 'top'], 'html' => true],
];

/** Icons a capsule tab can show before its label (images/v5/platforms/platform_<icon>_16.png). */
const CMS_SH_TAB_ICONS = ['' => 'None', 'win' => 'Windows', 'mac' => 'Mac'];

/** Types the theme has markup for. */
function cms_sh_theme_types(string $theme): array
{
    $dir = CMS_ROOT . "/themes/$theme/layouts/partials/store";
    return array_filter(CMS_SH_TYPES, static fn($t) => is_file("$dir/{$t['partial']}.twig"));
}

/** 'v4' (2008/2009 three columns) or 'v5' (2010+ two columns). */
function cms_sh_theme_version(string $theme): string
{
    return (cms_get_theme_config($theme)['version'] ?? '') === 'v5' || (int)substr($theme, 0, 4) >= 2010 ? 'v5' : 'v4';
}

// ---------------------------------------------------------------- defaults

function cms_sh_def(string $type, string $area, array $o = []): array
{
    return $o + ['id' => 0, 'area' => $area, 'type' => $type, 'title' => '', 'item_limit' => CMS_SH_TYPES[$type]['limit'] ?? 0,
        'per_page' => CMS_SH_TYPES[$type]['per_page'] ?? 0, 'slot' => '', 'auto_source' => '', 'auto_param' => '',
        'content' => '', 'enabled' => 1, 'tabs' => []];
}

function cms_sh_def_tab(string $label, string $slot, int $limit, string $icon = ''): array
{
    return ['id' => 0, 'label' => $label, 'icon' => $icon, 'slot' => $slot,
        'auto_source' => CMS_SH_SLOT_SOURCES[$slot] ?? 'new', 'auto_param' => '', 'item_limit' => $limit];
}

/** The sections of a theme's archived home page (used until the admin changes the layout). */
function cms_sh_default_layout(string $theme): array
{
    $year = (int)substr($theme, 0, 4);
    if ($year < 2008 || !is_dir(CMS_ROOT . "/themes/$theme/layouts/partials/store")) {
        return [];
    }
    $L = [];
    if (cms_sh_theme_version($theme) === 'v4') {
        // archived_steampowered/2008/index.html, 2009/index.html
        $gift = '<a href="index.php?area=faq"><img align="left" alt="Gifting on Steam" border="0" height="65" src="home_area_extras_gifts.jpg" width="113"/></a>'
            . "\n<a href=\"index.php?area=faq\">Give the gift of game</a><br/>\n"
            . "Gift purchasing is available on Steam. Simply indicate your purchase is a gift during checkout, write a little gift message for your friend, and we'll do the rest.";
        $merch = '<a href="http://store.valvesoftware.com" target="_blank"><img align="left" alt="Merchandise" border="0" height="65" src="home_area_extras_merch.jpg" width="113"/></a>'
            . "\n<a href=\"http://store.valvesoftware.com\" target=\"_blank\">Valve store </a><img align=\"bottom\" border=\"0\" src=\"iconExternalLink.gif\"/><br/>\n"
            . 'Open 24/7, The Valve Store is your source for swagalicious apparel, posters, books, and collectibles for all your favorite Valve games.';
        if ($year >= 2009) {
            $L[] = cms_sh_def('promo', 'top', ['slot' => 'promo']);
        }
        $L[] = cms_sh_def('large', 'main', ['slot' => 'large', 'item_limit' => $year >= 2009 ? 9 : 8]);
        $L[] = cms_sh_def('capsule_tabs', 'main', ['tabs' => [cms_sh_def_tab('', 'small', $year >= 2009 ? 4 : 2)]]);
        $L[] = cms_sh_def('product_tabs', 'main', ['item_limit' => 30, 'per_page' => 10, 'tabs' => $year >= 2009
            ? [cms_sh_def_tab('New releases', 'tab_new', 30), cms_sh_def_tab('Top Sellers', 'tab_top', 30),
               cms_sh_def_tab('Coming soon', 'tab_soon', 30), cms_sh_def_tab('Specials', 'tab_specials', 30)]
            : [cms_sh_def_tab('New releases', 'tab_new', 30), cms_sh_def_tab('Top Sellers', 'tab_top', 30),
               cms_sh_def_tab('Top Rated', 'tab_rated', 30), cms_sh_def_tab('Coming Soon', 'tab_soon', 30)]]);
        $L[] = cms_sh_def('html', 'main', ['title' => 'Gifting on Steam', 'content' => $gift]);
        $L[] = cms_sh_def('html', 'main', ['title' => 'Merchandise', 'content' => $merch]);
        if ($year >= 2009) {
            $L[] = cms_sh_def('spotlight', 'side', ['slot' => 'spotlight', 'item_limit' => 1]);
            $L[] = cms_sh_def('price_buttons', 'side');
        }
        $L[] = cms_sh_def('news', 'side', ['title' => 'Steam News', 'item_limit' => 8]);
        $L[] = cms_sh_def('videos', 'side', ['title' => 'Videos/Trailers', 'slot' => 'video', 'item_limit' => 5]);
        $L[] = cms_sh_def('demos', 'side', ['title' => 'Demos', 'slot' => 'demo', 'item_limit' => 5]);
    } else {
        // archived_steampowered/2010/index.html; 2011+: 2011/index.html
        $paged = $year >= 2011;
        $partners = '<a class="linkbar" href="http://www.alienware.com/" target="_blank">' . "\n"
            . '<div class="rightblock"><img src="./images/ico/ico_alienware.png"/></div>' . "\nAlienware - Gaming PCs</a>";
        if ($paged) {
            $partners .= "\n" . '<a class="linkbar" href="http://www.amd.com/" target="_blank">' . "\n"
                . '<div class="rightblock"><img src="./images/ico/ico_amd.png"/></div>' . "\nAMD</a>";
        }
        $gift = '<div class="inner_block_col_left">' . "\n"
            . '<img alt="Gifting on Steam" border="0" height="65" src="./images/home_area_extras_gifts.jpg" width="113"/>' . "\n</div>\n"
            . '<div class="inner_block_col_right" style="margin-bottom: 8px;">' . "\n"
            . "Gift purchasing is available on Steam. Simply indicate your purchase is a gift during checkout, write a little gift message for your friend, and we'll do the rest.\n</div>\n"
            . '<a class="linkbar" href="index.php?area=faq">' . "\n" . '<div class="rightblock"><img src="./images/ico/ico_faq.png"/></div>' . "\nFrequently Asked Questions</a>";
        $social = '<a class="linkbar" href="http://www.facebook.com/steam" target="_blank">' . "\n"
            . '<div class="rightblock"><img src="./images/v5/social/facebook.gif"/></div>' . "\nJoin us on Facebook</a>\n"
            . '<a class="linkbar" href="http://twitter.com/steam_games" target="_blank">' . "\n"
            . '<div class="rightblock"><img src="./images/v5/social/twitter.gif"/></div>' . "\nFollow us on Twitter</a>\n"
            . '<a class="linkbar" href="rss.xml" target="_blank">' . "\n"
            . '<div class="rightblock"><img src="./images/v5/social/rss.gif"/></div>' . "\nSubscribe to our news feed</a>";
        $merch = '<div class="inner_block_col_left">' . "\n"
            . '<a href="http://store.valvesoftware.com" target="_blank">' . "\n"
            . '<img alt="Merchandise" border="0" height="65" src="./images/home_area_extras_merch.jpg" width="113"/>' . "\n</a>\n"
            . '<a href="http://store.valvesoftware.com" target="_blank"> Valve store </a>' . "\n</div>\n"
            . '<div class="inner_block_col_right">' . "\n"
            . "Open 24/7, The Valve Store is your source for swagalicious apparel, posters, books, and collectibles for all your favorite Valve games.\n</div>";
        $L[] = cms_sh_def('promo', 'top', ['slot' => 'promo']);
        $L[] = cms_sh_def('large', 'main', ['slot' => 'large', 'item_limit' => 12]);
        $L[] = cms_sh_def('capsule_tabs', 'main', ['tabs' => [
            cms_sh_def_tab('Featured PC Games', 'small', 36, 'win'), cms_sh_def_tab('Featured Mac Games', 'small_mac', 36, 'mac')]]);
        $L[] = cms_sh_def('product_tabs', 'main', ['item_limit' => 30, 'per_page' => 10, 'tabs' => [
            cms_sh_def_tab('New releases', 'tab_new', 30), cms_sh_def_tab('Top Sellers', 'tab_top', 30),
            cms_sh_def_tab('Coming soon', 'tab_soon', 30), cms_sh_def_tab('Specials', 'tab_specials', 30)]]);
        $L[] = cms_sh_def('videos', 'main', ['title' => 'Videos', 'slot' => 'video', 'item_limit' => 9]);
        $L[] = cms_sh_def('demos', 'main', ['title' => 'Demos', 'slot' => 'demo', 'item_limit' => 9]);
        $L[] = cms_sh_def('news', 'main', ['title' => 'Steam Headlines', 'item_limit' => 5]);
        $L[] = cms_sh_def('spotlight', 'side', ['slot' => 'spotlight', 'item_limit' => $paged ? 4 : 1]);
        $L[] = cms_sh_def('community', 'side');
        $L[] = cms_sh_def('price_buttons', 'side');
        if ($paged) {
            $L[] = cms_sh_def('dailydeal', 'side', ['slot' => 'dailydeal']);
        }
        $L[] = cms_sh_def('specials', 'side', ['title' => 'Specials', 'slot' => 'special', 'item_limit' => 3]);
        $L[] = cms_sh_def('partners', 'side', ['title' => 'Featured partners', 'content' => $partners]);
        $L[] = cms_sh_def('html', 'side', ['title' => 'Gifting on Steam', 'content' => $gift]);
        $L[] = cms_sh_def('html', 'side', ['title' => 'Follow us everywhere', 'content' => $social]);
        $L[] = cms_sh_def('install', 'side');
        $L[] = cms_sh_def('html', 'side', ['title' => 'Merchandise', 'content' => $merch]);
    }
    $ord = [];
    foreach ($L as &$s) {
        $s['theme'] = $theme;
        $s['ord'] = $ord[$s['area']] = ($ord[$s['area']] ?? 0) + 1;
        foreach ($s['tabs'] as $i => &$t) {
            $t['ord'] = $i + 1;
        }
        unset($t);
    }
    unset($s);
    return $L;
}

// ---------------------------------------------------------------- storage

/** Whether the layout tables exist (they come with sql/install_storefront_home.php). */
function cms_sh_layout_tables(): bool
{
    static $ok = null;
    if ($ok === null) {
        try {
            cms_get_db()->query('SELECT 1 FROM storefront_home_sections LIMIT 0');
            cms_get_db()->query('SELECT 1 FROM storefront_home_tabs LIMIT 0');
            $ok = true;
        } catch (PDOException $e) {
            $ok = false;
        }
    }
    return $ok;
}

/** Sections (with their tabs) of a theme, stored rows or the archived default. */
function cms_sh_layout(string $theme, bool $stored = false): array
{
    if (cms_sh_layout_tables()) {
        $db = cms_get_db();
        $st = $db->prepare('SELECT * FROM storefront_home_sections WHERE theme = ? ORDER BY FIELD(area, \'top\', \'main\', \'side\'), ord, id');
        $st->execute([$theme]);
        $rows = $st->fetchAll(PDO::FETCH_ASSOC);
        if ($rows) {
            $ids = implode(',', array_map(static fn($r) => (int)$r['id'], $rows));
            $tabs = [];
            foreach ($db->query("SELECT * FROM storefront_home_tabs WHERE section_id IN ($ids) ORDER BY ord, id")->fetchAll(PDO::FETCH_ASSOC) as $t) {
                $tabs[(int)$t['section_id']][] = $t;
            }
            foreach ($rows as &$r) {
                $r['tabs'] = $tabs[(int)$r['id']] ?? [];
            }
            unset($r);
            return $rows;
        }
    }
    return $stored ? [] : cms_sh_default_layout($theme);
}

/** Copy the default layout into the tables when the theme has no rows yet. */
function cms_sh_layout_materialize(string $theme): void
{
    if (!cms_sh_layout_tables() || cms_sh_layout($theme, true)) {
        return;
    }
    $db = cms_get_db();
    $own = !$db->inTransaction();
    if ($own) {
        $db->beginTransaction();
    }
    try {
        cms_sh_layout_insert($theme, cms_sh_default_layout($theme));
        if ($own) {
            $db->commit();
        }
    } catch (Throwable $e) {
        if ($own && $db->inTransaction()) {
            $db->rollBack();
        }
        throw $e;
    }
}

function cms_sh_layout_insert(string $theme, array $sections): void
{
    $db = cms_get_db();
    $ins = $db->prepare('INSERT INTO storefront_home_sections (theme, area, ord, type, title, item_limit, per_page, slot, auto_source, auto_param, content, enabled)
                         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
    $tab = $db->prepare('INSERT INTO storefront_home_tabs (section_id, ord, label, icon, slot, auto_source, auto_param, item_limit)
                         VALUES (?, ?, ?, ?, ?, ?, ?, ?)');
    foreach ($sections as $s) {
        $ins->execute([$theme, $s['area'], $s['ord'], $s['type'], $s['title'], $s['item_limit'], $s['per_page'],
            $s['slot'], $s['auto_source'], $s['auto_param'], $s['content'], $s['enabled']]);
        $sid = (int)$db->lastInsertId();
        foreach ($s['tabs'] as $t) {
            $tab->execute([$sid, $t['ord'], $t['label'], $t['icon'], $t['slot'], $t['auto_source'], $t['auto_param'], $t['item_limit']]);
        }
    }
}

/** Drop a theme's layout rows (the page goes back to the archived default). */
function cms_sh_layout_reset(string $theme): void
{
    if (!cms_sh_layout_tables()) {
        return;
    }
    $db = cms_get_db();
    $db->prepare('DELETE t FROM storefront_home_tabs t JOIN storefront_home_sections s ON s.id = t.section_id WHERE s.theme = ?')->execute([$theme]);
    $db->prepare('DELETE FROM storefront_home_sections WHERE theme = ?')->execute([$theme]);
}

// ---------------------------------------------------------------- rendering

/** Slot of a section/tab: its own, else s<id> / t<id>. */
function cms_sh_slot_of(array $row, string $prefix): string
{
    return (string)($row['slot'] ?? '') !== '' ? (string)$row['slot'] : $prefix . (int)($row['id'] ?? 0);
}

/** Art size an automatic pick needs for a type in this theme. */
function cms_sh_type_art(string $type, string $theme): ?string
{
    if ($type === 'large') {
        return cms_sh_theme_version($theme) === 'v5' ? 'cluster' : 'large';
    }
    return CMS_SH_TYPES[$type]['art'] ?? null;
}

/** Products of a section or tab ($row: slot, auto_source, auto_param, item_limit). */
function cms_sh_row_items(array $row, string $type, string $prefix, string $theme): array
{
    $def = CMS_SH_TYPES[$type] ?? [];
    $slot = cms_sh_slot_of($row, $prefix);
    $limit = max(1, (int)($row['item_limit'] ?? 0) ?: (int)($def['limit'] ?? 10));
    $source = (string)($row['auto_source'] ?? '') !== '' ? (string)$row['auto_source'] : (CMS_SH_SLOT_SOURCES[$slot] ?? ($def['source'] ?? 'none'));
    $items = cms_sh_section($slot, $limit, cms_sh_type_art($type, $theme), $source, (string)($row['auto_param'] ?? ''), !empty($def['headline']));
    if ($type === 'promo') {
        $items = array_values(array_filter($items, static fn($i) => $i['image'] !== '' || $i['img_header'] !== ''));
    }
    return $items;
}

/** DOM id of a product tab: the archived ids for the built-in tabs. */
function cms_sh_tab_dom(string $slot, string $version): string
{
    $v4 = ['tab_new' => '1', 'tab_top' => '2', 'tab_rated' => '3', 'tab_soon' => '4', 'tab_specials' => '5'];
    $v5 = ['tab_new' => 'tab_1_content', 'tab_top' => 'tab_2_content', 'tab_soon' => 'tab_3_content', 'tab_specials' => 'tab_discounts_content'];
    if ($version === 'v4') {
        return $v4[$slot] ?? $slot;
    }
    return $v5[$slot] ?? 'tab_' . $slot . '_content';
}

/** Paging key of a product tab (archived NewReleases / TopSellers ... for the built-in ones). */
function cms_sh_tab_key(string $slot): string
{
    return ['tab_new' => 'NewReleases', 'tab_top' => 'TopSellers', 'tab_rated' => 'TopRated', 'tab_soon' => 'ComingSoon',
        'tab_specials' => 'Discounts'][$slot] ?? $slot;
}

/** HTML of one section. $uid: '' for the first section of its type on the page, else a suffix for element ids. */
function cms_sh_render_section(array $sec, string $uid = ''): string
{
    $theme = cms_get_current_theme();
    $type = (string)$sec['type'];
    $def = CMS_SH_TYPES[$type] ?? null;
    if ($def === null) {
        return '';
    }
    $version = cms_sh_theme_version($theme);
    $vars = [
        'title' => (string)($sec['title'] ?? ''),
        'content' => (string)($sec['content'] ?? ''),
        'area' => (string)($sec['area'] ?? 'main'),
        'uid' => $uid,
        'limit' => (int)($sec['item_limit'] ?? 0),
    ];
    switch ($type) {
        case 'promo':
            $items = cms_sh_row_items($sec, $type, 's', $theme);
            return $items ? cms_sh_render('promo', $vars + ['item' => $items[0]]) : '';

        case 'large':
            $items = cms_sh_row_items($sec, $type, 's', $theme);
            return $items ? cms_sh_render('large_capsules', $vars + ['items' => $items]) : '';

        case 'spotlight':
            $items = cms_sh_row_items($sec, $type, 's', $theme);
            return $items ? cms_sh_render('spotlight', $vars + ['item' => $items[0], 'items' => $items]) : '';

        case 'dailydeal':
            $slot = cms_sh_slot_of($sec, 's');
            $items = cms_sh_slots($slot) || ($sec['auto_source'] ?? '') !== '' ? cms_sh_row_items($sec, $type, 's', $theme)
                : cms_sh_section('special', 1, 'header');
            if (!$items) {
                return '';
            }
            // The archived box counted down to the next 10am Pacific deal change.
            $end = new DateTime('today 10:00', new DateTimeZone('America/Los_Angeles'));
            if ($end->getTimestamp() <= time()) {
                $end->modify('+1 day');
            }
            return cms_sh_render('dailydeal', $vars + ['item' => $items[0], 'ends_at' => $end->getTimestamp()]);

        case 'specials':
            $items = cms_sh_row_items($sec, $type, 's', $theme);
            $slot = cms_sh_slot_of($sec, 's');
            $source = ($sec['auto_source'] ?? '') ?: (CMS_SH_SLOT_SOURCES[$slot] ?? 'specials');
            $seeAll = match ($source) {
                'specials' => 'index.php?area=search&specials=1',
                'under10' => 'index.php?area=search&price=0,9.99',
                'under5' => 'index.php?area=search&price=0,4.99',
                'genre' => 'index.php?area=search&genre=' . rawurlencode((string)$sec['auto_param']),
                'publisher' => 'index.php?area=search&publisher=' . rawurlencode((string)$sec['auto_param']),
                'developer' => 'index.php?area=search&developer=' . rawurlencode((string)$sec['auto_param']),
                'demo' => 'index.php?area=free&tab=demos',
                'video' => 'index.php?area=media',
                default => '',
            };
            $total = $slot === 'special' ? (count(cms_sh_slots('tab_specials')) ?: count($items)) : count($items);
            return $items ? cms_sh_render('specials', $vars + ['items' => $items, 'total' => $total, 'see_all' => $seeAll]) : '';

        case 'videos':
        case 'demos':
            $items = cms_sh_row_items($sec, $type, 's', $theme);
            return cms_sh_render($def['partial'], $vars + ['items' => $items]);

        case 'capsule_tabs':
            $tabs = [];
            foreach ($sec['tabs'] ?? [] as $t) {
                $slot = cms_sh_slot_of($t, 't');
                $dom = ['small' => 'win', 'small_mac' => 'mac'][$slot] ?? $slot;
                $tabs[] = ['label' => (string)$t['label'], 'icon' => (string)$t['icon'], 'dom' => $dom,
                    'items' => cms_sh_row_items(array_merge($t, ['item_limit' => $t['item_limit'] ?: $sec['item_limit']]), $type, 't', $theme)];
            }
            return $tabs ? cms_sh_render('capsule_tabs', $vars + ['tabs' => $tabs]) : '';

        case 'product_tabs':
            $per = max(1, (int)($sec['per_page'] ?? 0) ?: 10);
            $tabs = [];
            foreach ($sec['tabs'] ?? [] as $t) {
                $slot = cms_sh_slot_of($t, 't');
                $items = cms_sh_row_items(array_merge($t, ['item_limit' => $t['item_limit'] ?: $sec['item_limit']]), $type, 't', $theme);
                $tabs[] = ['section' => $slot, 'key' => cms_sh_tab_key($slot), 'dom' => cms_sh_tab_dom($slot, $version),
                    'label' => (string)$t['label'], 'items' => $items, 'pages' => array_chunk($items, $per) ?: [[]], 'total' => count($items)];
            }
            return $tabs ? cms_sh_render('tabs', $vars + ['tabs' => $tabs, 'per_tab' => $per]) : '';

        case 'news':
            $end = strtotime(cms_sh_era_end() . ' 23:59:59');
            $st = cms_get_db()->prepare("SELECT id, title, publish_at FROM news
                WHERE status IN ('published','final') AND publish_at <= ?"
                . ($version === 'v5' ? " AND category <> 'Product Update'" : '') . "
                ORDER BY publish_at DESC, id DESC LIMIT " . max(1, (int)$sec['item_limit'] ?: 5));
            $st->execute([$end]);
            $items = array_map(static fn($r) => $r + ['date_text' => date('M j, Y', (int)$r['publish_at'])], $st->fetchAll(PDO::FETCH_ASSOC));
            return cms_sh_render('news', $vars + ['items' => $items]);

        case 'community':
            return cms_store_community_activity();

        case 'price_buttons':
            return cms_sh_render('price_buttons', $vars + ['counts' => cms_store_price_counts()]);

        case 'partners':
            $end = cms_get_db()->quote(cms_sh_era_end());
            $n = (int)cms_get_db()->query("SELECT COUNT(*) FROM (SELECT p.id FROM game_publishers gp
                JOIN publishers p ON p.id = gp.publisher_id
                JOIN game_details d ON d.app_id = gp.app_id AND d.release_date <= $end
                WHERE p.name <> '' GROUP BY p.id HAVING COUNT(*) >= 3 LIMIT 60) x")->fetchColumn();
            return cms_sh_render('partners', $vars + ['total' => $n]);

        case 'install':
            return cms_sh_render('install', $vars);

        case 'html':
            return cms_sh_render('html', $vars);
    }
    return '';
}

/** {{ store_home('top'|'main'|'side') }}: the enabled sections of an area, in order. */
function cms_store_home(string $area): string
{
    $theme = cms_get_current_theme();
    $types = cms_sh_theme_types($theme);
    $html = '';
    $seen = [];
    foreach (cms_sh_layout($theme) as $sec) {
        if ($sec['area'] !== $area || empty($sec['enabled']) || !isset($types[$sec['type']])) {
            continue;
        }
        $n = $seen[$sec['type']] = ($seen[$sec['type']] ?? 0) + 1;
        if ($n > 1 && !empty(CMS_SH_TYPES[$sec['type']]['single'])) {
            continue;
        }
        $html .= cms_sh_render_section($sec, $n > 1 ? '_' . $n : '') . "\n";
    }
    return $html;
}
