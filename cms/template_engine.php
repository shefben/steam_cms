<?php
require_once __DIR__.'/news.php';
require_once __DIR__.'/../includes/twig.php';
require_once __DIR__.'/plugin_api.php';
require_once __DIR__.'/cache.php';
require_once __DIR__.'/cache_manager.php';
require_once __DIR__.'/filesystem_cache.php';
require_once __DIR__.'/asset_cache.php';

use Twig\Environment;
use Twig\Loader\FilesystemLoader;
use Twig\TwigFunction;

/**
 * Global save hooks for cache invalidation
 */
$cms_save_hooks = [];

/**
 * Register a hook to be called when admin saves occur
 */
function cms_register_save_hook(callable $callback): void
{
    global $cms_save_hooks;
    $cms_save_hooks[] = $callback;
}

/**
 * Execute all registered save hooks
 */
function cms_execute_save_hooks(): void
{
    global $cms_save_hooks;
    foreach ($cms_save_hooks as $hook) {
        try {
            $hook();
        } catch (Exception $e) {
            error_log("Save hook failed: " . $e->getMessage());
        }
    }
}

/**
 * Wrap a Twig callback with plugin hook support.
 */
/**
 * Wrap a Twig function so plugins can filter its arguments and its output.
 *
 * Call these functions POSITIONALLY from templates - header(false), not
 * header(withButtons=false). Twig resolves a named argument by reflecting the
 * callable it was given, and what it is given here is the variadic closure
 * below, so a named argument fails to compile with
 * 'Unknown argument "..." for function "<name>(args)"'. That is what used to
 * take out the 2005_v1 storefront layouts.
 */
function cms_hookable(callable $fn, string $name): callable
{
    return function (...$args) use ($fn, $name) {
        $args = cms_apply_tag_hooks($name, 'before', $args);
        $out  = $fn(...$args);
        return cms_apply_tag_hooks($name, 'after', $out);
    };
}

/**
 * PERFORMANCE: Cache split title results (Optimization #22)
 * Split title computation happens frequently, caching saves string operations
 */
function cms_split_title(string $title): string
{
    // Check cache first
    $cacheKey = 'split_title_' . md5($title);
    $cached = cms_cache_get($cacheKey);
    if ($cached !== null) {
        return $cached;
    }

    // Compute split title
    $words = preg_split('/\s+/', trim($title));
    $wordCount = count($words);

    if ($wordCount === 1) {
        $len = strlen($words[0]);
        $half = (int)ceil($len / 2);
        $first = substr($words[0], 0, $half);
        $second = substr($words[0], $half);
    } elseif ($wordCount === 2) {
        $first = $words[0];
        $second = $words[1];
    } else {
        $firstCount = (int)ceil($wordCount / 3);
        $first = implode(' ', array_slice($words, 0, $firstCount));
        $second = implode(' ', array_slice($words, $firstCount));
    }

    $firstEsc = htmlspecialchars($first, ENT_QUOTES);
    $secondEsc = htmlspecialchars($second, ENT_QUOTES);

    $result = '<h2 id="page1">' . $firstEsc . '<em>' . $secondEsc . '</em></h2><img src="./images/Graphic_box.jpg" height="6" width="24" alt="">';

    // Cache for 1 hour (titles rarely change)
    cms_cache_set($cacheKey, $result, 3600);

    return $result;
}

function cms_split_title_entry(string $name): string
{
    $db = cms_get_db();
    $stmt = $db->prepare('SELECT title_content FROM custom_titles WHERE title_name=? LIMIT 1');
    $stmt->execute([$name]);
    $title = $stmt->fetchColumn();
    if ($title === false) {
        return '';
    }
    return cms_split_title((string)$title);
}

function cms_random_content(string $tag): string
{
    $db = cms_get_db();
    $stmt = $db->prepare(
        'SELECT c.content FROM random_content c '
        . 'JOIN random_groups g ON c.group_id = g.id '
        . 'WHERE g.name=?'
    );
    $stmt->execute([$tag]);
    $rows = $stmt->fetchAll(PDO::FETCH_COLUMN);
    if (!$rows) {
        return '';
    }

    $index   = random_int(0, count($rows) - 1);
    $content = $rows[$index];

    $rewrite = function (array $m): string {
        return $m[1] . './images/' . $m[2];
    };

    $content = preg_replace_callback(
        "#((?:src|href)=[\"'])(?![./])images/([^\"']+)#i",
        $rewrite,
        $content
    );

    $content = preg_replace_callback(
        "#(url\\([\"']?)(?![./])images/([^)\"']+)#i",
        $rewrite,
        $content
    );

    return $content;
}

function cms_scheduled_content(string $tag): string
{
    $db  = cms_get_db();
    $stmt = $db->prepare('SELECT * FROM scheduled_content WHERE tag_name=? AND active=1');
    $stmt->execute([$tag]);
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
    $out  = '';
    $now  = new DateTime();
    foreach ($rows as $row) {
        $start = $row['start_date'] ? new DateTime($row['start_date']) : null;
        $end   = $row['end_date'] ? new DateTime($row['end_date']) : null;
        if ($start && $now < $start) {
            continue;
        }
        if ($end && $now > $end) {
            continue;
        }

        switch ($row['schedule_type']) {
            case 'every_n_days':
                $n = (int)($row['every_n_days'] ?? 0);
                if ($n <= 0) {
                    continue 2;
                }
                $base = $start ?: new DateTime($row['created_at']);
                $diff = $base->diff($now)->days;
                if ($diff % $n !== 0) {
                    continue 2;
                }
                break;
            case 'day_of_month':
                if ((int)$now->format('j') !== (int)$row['day_of_month']) {
                    continue 2;
                }
                break;
            case 'fixed_range':
                $s = $row['fixed_start_datetime'] ? new DateTime($row['fixed_start_datetime']) : null;
                $e = $row['fixed_end_datetime'] ? new DateTime($row['fixed_end_datetime']) : null;
                if (($s && $now < $s) || ($e && $now > $e)) {
                    continue 2;
                }
                break;
        }
        $out .= $row['content'];
    }
    return $out;
}

function cms_news_search_bar(): string
{
    return <<<HTML
<div class="rightCol_2_top_soon" style="height: 40px;">
    <form action="index.php" id="searchform" name="searchform">
    <input type="hidden" name="area" value="news">
    <input type="hidden" name="cc" value="--">
    <table width="190" border="0" cellspacing="0" cellpadding="0">
    <tbody><tr>
        <td width="20" nowrap="">&nbsp;</td>
        <td width="190"><input id="searchterm" name="term" value="" type="text" size="25" maxlength="64"></td>
        <td>&nbsp;<a href="#" onclick="document.searchform.submit();" class="btn_search" style="">Search</a></td>
    </tr>
    </tbody></table><br clear="all">
    </form>
</div>
HTML;
}


/**
 * Which news page is shown: 'list', 'article' (one article), 'archive' (every
 * month) or 'month' (index.php?area=archives&date=11&year=2006).
 */
function cms_news_view(): string
{
    if (in_array($_GET['area'] ?? '', ['archives', 'news_archive'], true) || basename($_SERVER['SCRIPT_NAME'] ?? '') === 'news_archive.php') {
        return cms_news_archive_month() ? 'month' : 'archive';
    }
    return isset($_GET['id']) || isset($_GET['news']) ? 'article' : 'list';
}

/** [year, month] asked for with date=<month> (and year=, else the year of the theme), or null. */
function cms_news_archive_month(): ?array
{
    $month = is_string($_GET['date'] ?? null) ? (int)$_GET['date'] : 0;
    if ($month < 1 || $month > 12) {
        return null;
    }
    $year = is_string($_GET['year'] ?? null) ? (int)$_GET['year'] : 0;
    return [$year >= 2002 && $year <= 2100 ? $year : (int)substr(cms_get_current_theme(), 0, 4), $month];
}

/**
 * Right column of the 2006 and 2007 news pages, as archived in December 2006
 * (archived_steampowered/2006/v2/news_with_product_filter.html, news_archive.html):
 * the list has search, RSS feeds, the news of one product and the archive by
 * month; an article has search, both feeds and the way back; the archive only
 * search and the links.
 */
function cms_news_sidebar(int $year): string
{
    $view = cms_news_view();
    $links = static function (array $links): string {
        $html = '';
        foreach ($links as $area => $label) {
            $html .= '<a href="index.php?area=' . $area . '" class="rightLink_moreUpdates"><img src="ico/ico_arrow_blue_wd.gif" width="22" height="7" border="0" alt="">&nbsp;&nbsp;' . $label . '</a>';
        }
        return '<div class="rightLink_update_area" id="secondary_link">' . $html . '</div>';
    };
    if ($view === 'archive' || $view === 'month') {
        return cms_news_search_bar() . $links(['news' => 'Back To Current News'] + ($view === 'month' ? ['archives' => 'Full Archive'] : []));
    }

    $section = static fn(string $id, string $title, string $body, string $state): string => <<<HTML
<div id="{$id}_display">
<div id="$id" class="usr_edit_right_header" onclick="toggle_section('$id');" style="cursor: pointer;"><div style="float:left;">$title</div><div class="usr_edit_right_control" style="cursor: pointer;"><img id="{$id}_header" src="ico/ico_arrow_dn.gif" width="14" height="14" border="0" alt=""></div></div>
<div id="{$id}_content">$body</div>
</div>
<script type="text/javascript">check_section('$id', '$state');</script>
HTML;
    $feed = static fn(string $file, string $label): string => '<li><a href="' . $file . '" target="_blank" class="rightLink_news" style="padding: 0;"><img src="./images/ico/ico_rss2.gif" border="0" align="absmiddle" alt=""> &nbsp;' . $label . '</a></li>';
    $feeds = $section('rss_feeds', 'RSS FEEDS', '<div class="rightLink_news_area" style="width: 240px; height: auto;"><ul>' . $feed('rss.xml', 'STEAM NEWS')
        . ($view === 'article' ? $feed('new.xml', 'NEW ON STEAM') : '') . '</ul></div><br clear="all">', 'open');
    if ($view === 'article') {
        return cms_news_search_bar() . $feeds . $links(['news' => 'Back To Current News']);
    }

    [$product] = cms_news_filter();
    $visible = array_filter(cms_news_visible_where(cms_get_current_theme()), static fn(string $w): bool => !str_starts_with($w, 'FIND_IN_SET') && !str_starts_with($w, '(title LIKE'));
    $options = '';
    foreach (cms_news_products($visible) as $id => $name) {
        $options .= '<option value="' . $id . '"' . ($id === $product ? ' selected' : '') . '>' . htmlspecialchars($name) . '</option>';
    }

    // The months of the year that have news, newest first.
    $months = '';
    $time = 'FROM_UNIXTIME(COALESCE(publish_at, publish_date))';
    foreach (cms_get_db()->query("SELECT DISTINCT MONTH($time) FROM news WHERE YEAR($time) = $year AND " . implode(' AND ', $visible) . ' ORDER BY 1 DESC')->fetchAll(PDO::FETCH_COLUMN) as $m) {
        $months .= '<li><a href="index.php?area=archives&amp;date=' . (int)$m . '&amp;year=' . $year . '" class="rightLink_news" style="padding: 0; text-transform: uppercase;">' . date('F', mktime(0, 0, 0, (int)$m, 1, $year)) . '</a></li>';
    }
    return cms_news_search_bar() . $feeds
        . $section('filter_news', 'PRODUCT NEWS', '<form action="index.php" id="product_filter_form" name="product_filter_form"><input type="hidden" name="area" value="news"><p>View news for:<br><select name="AppId" onchange="document.product_filter_form.submit();" style="width: 215px;"><option value="">--</option>' . $options . '</select></p></form>', $product ? 'open' : 'closed')
        . $section('news_archives', sprintf(cms_get_setting('news_archive_title', 'NEWS ARCHIVE (%d)'), $year), '<div class="rightLink_news_area" style="width: 240px; height: auto;"><ul>' . $months . '</ul><a href="index.php?area=archives" class="rightLink_moreUpdates"><img src="ico/ico_arrow_blue_wd.gif" width="22" height="7" border="0" alt=""> &nbsp;Full Archive </a></div>', 'open');
}

/** Products with news: appid => name, by name. $where: conditions for the news. */
function cms_news_products(array $where): array
{
    $ids = [];
    foreach (cms_get_db()->query("SELECT DISTINCT associated_appids FROM news WHERE associated_appids<>'' AND " . implode(' AND ', $where))->fetchAll(PDO::FETCH_COLUMN) as $list) {
        foreach (explode(',', $list) as $id) $ids[(int)$id] = true;
    }
    unset($ids[0]);
    return $ids ? array_map('strval', cms_get_db()->query('SELECT appid, name FROM store_apps WHERE appid IN (' . implode(',', array_keys($ids)) . ') ORDER BY name')->fetchAll(PDO::FETCH_KEY_PAIR)) : [];
}

/** "Find More..." of October 2007 (archived_steampowered/2007/v2/index.html). */
function cms_find_more_buttons(): string
{
    $cells = '';
    foreach ([['Games', 'game', 'area=all&amp;initial=1'], ['Demos', 'demo', 'area=free&amp;tab=demos'], ['Trailers', 'trailer', 'area=free&amp;tab=videos']] as [$label, $icon, $query]) {
        $cells .= '<td align="center" height="57"><table border="0" cellpadding="0" cellspacing="0"><tr><td class="findMore_btnLeft" width="5">&nbsp;</td>'
            . '<td align="center" class="findMore_btnBG" valign="top"><div class="btn_games" onclick="location.href=\'index.php?' . $query . '\';" onmouseout="this.className=\'btn_games\';" onmouseover="this.className=\'btn_games_ovr\';"><div class="ico_' . $icon . '">&nbsp;</div>' . $label . '</div></td>'
            . '<td class="findMore_btnRight" width="5">&nbsp;</td></tr></table></td>';
    }
    $genres = [];
    foreach ([1 => 'Action', 3 => 'RPG', 4 => 'Casual', 23 => 'Indie', 9 => 'Racing'] as $id => $label) {
        $genres[] = '<a href="index.php?area=all&amp;genre=' . $id . '">' . $label . '</a>';
    }
    return '<div class="rightFindMore"><table align="center" border="0" cellpadding="0" cellspacing="0" height="99"><tr><td align="center" rowspan="2" width="20">&nbsp;</td>' . $cells
        . '<td align="center" rowspan="2" width="20">&nbsp;</td></tr><tr><td align="left" colspan="3"><p>Games by genre: ' . implode(', ', $genres) . '</p></td></tr></table></div>';
}

function cms_find_more_list(int $rows = 1): string
{
    if (cms_get_current_theme() === '2007_v2') {
        return cms_find_more_buttons();
    }
    $row = <<<ROW
        <tr>
            <td align="center"></td>
            <td align="center" width="90"><a href="index.php?area=all"><img border="0" height="16" src="ico/ico_mouse_lg.gif" width="26"><br>Games</a></td>
            <td align="center" width="90"><a href="index.php?area=free&tab=demos"><img border="0" height="16" src="ico/ico_demo.gif" width="26"><br>Demos</a></td>
            <td align="center" width="90"><a href="index.php?area=free&tab=videos"><img border="0" height="16" src="ico/ico_film_lg.gif" width="26"><br>Trailers</a></td>
            <td align="center"></td>
        </tr>
ROW;
    $rowsHtml = str_repeat($row, max(1, $rows));
    return '<div class="rightFindMore"><table align="center" border="0" cellpadding="0" cellspacing="0" height="57" width="310">'
        . $rowsHtml . '</table></div>';
}


function cms_spotlight_content(): string
{
    // Until an administrator writes one (Index Sidebar): the archived one of October 2007.
    return cms_get_setting('spotlight_content', '<div class="spotlight"><h1 id="spotlightTitle">Orange Box TV Commercial</h1>'
        . '<div class="spotlight_game"><div class="listArea_gameImage"><img alt="Orange Box TV Commercial" border="0" src="./images/promo/spotlight_sm_orangeBoxCommercial.jpg"></div></div>'
        . '<div id="spotlightText"><p>The Orange Box will be available October 10. Check out the US TV ad now playing in the US.</p></div>'
        . '<div class="spotlight_footer"><div class="spotlight_btn" onclick="location.href=\'index.php?area=game&amp;AppId=995\';" onmouseout="this.className=\'spotlight_btn\';" onmouseover="this.className=\'spotlight_btn_ovr\';">Watch the Video</div></div></div>');
}

/**
 * PERFORMANCE: Batch load all sidebar entries for a theme in one query
 * Saves 10-20% by reducing multiple queries to a single query
 *
 * @return array<string, array<string>> Sidebar name => array of entry contents
 */
function cms_batch_load_sidebar_entries(string $theme): array
{
    static $cache = [];

    // Check request-level cache first
    if (isset($cache[$theme])) {
        return $cache[$theme];
    }

    // Load all sidebar entries in one query
    $stmt = cms_get_prepared_statement(
        'SELECT s.sidebar_name, e.entry_content, e.entry_order '
        . 'FROM sidebar_section_entries e '
        . 'JOIN sidebar_section_variants v ON e.parent_variant_id = v.variant_id '
        . 'JOIN sidebar_sections s ON v.section_id = s.section_id '
        . 'WHERE FIND_IN_SET(?, v.theme_list) '
        . 'AND (e.theme_list IS NULL OR e.theme_list="" OR FIND_IN_SET(?, e.theme_list)) '
        . 'ORDER BY s.sidebar_name, e.entry_order'
    );
    $stmt->execute([$theme, $theme]);
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Group by sidebar name
    $result = [];
    foreach ($rows as $row) {
        $sidebarName = $row['sidebar_name'];
        if (!isset($result[$sidebarName])) {
            $result[$sidebarName] = [];
        }
        $result[$sidebarName][] = $row['entry_content'];
    }

    // Store in caches
    $cache[$theme] = $result;

    return $result;
}

function cms_get_sidebar_entries(string $sidebarName, string $theme): array
{
    // PERFORMANCE: Use batch-loaded data instead of individual query
    $allEntries = cms_batch_load_sidebar_entries($theme);
    return $allEntries[$sidebarName] ?? [];
}

/**
 * Retrieve sidebar entry field data for plugin-defined sections.
 *
 * @param string $sidebarName Section slug.
 * @param string $theme       Active theme.
 * @return array<int,array<string,string>>
 */
function cms_get_sidebar_entry_data(string $sidebarName, string $theme): array
{
    $stmt = cms_get_prepared_statement(
        'SELECT e.entry_id, f.field_key, f.field_value FROM sidebar_section_entries e '
        . 'JOIN sidebar_section_variants v ON e.parent_variant_id = v.variant_id '
        . 'JOIN sidebar_sections s ON v.section_id = s.section_id '
        . 'LEFT JOIN sidebar_section_entry_fields f ON e.entry_id = f.entry_id '
        . 'WHERE s.sidebar_name=? AND FIND_IN_SET(?, v.theme_list) '
        . 'ORDER BY e.entry_order, f.field_key'
    );
    $stmt->execute([$sidebarName, $theme]);
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
    $entries = [];
    foreach ($rows as $row) {
        $entries[$row['entry_id']][$row['field_key']] = $row['field_value'];
    }
    return array_values($entries);
}

function cms_render_sidebar_section(Environment $env, string $section, array $params = []): string
{
    switch ($section) {
        case 'search':
            return $env->render('layouts/sidebar_sections/search.twig', $params);
        case 'get_steam_now':
            return $env->render('layouts/sidebar_sections/get_steam_now.twig', $params);
        case 'new_on_steam':
            $theme = cms_get_current_theme();
            $items = cms_get_sidebar_entries('new_on_steam', $theme);
            if (in_array($theme, ['2006_v1', '2006_v2', '2007_v1'])) {
                $items[] = '<a class="rightLink_moreNews" href="new.xml" target="_blank"><img border="0" height="11" src="ico/ico_arrow_green_wd.gif" width="22">&nbsp;&nbsp;<img align="absmiddle" border="0" src="ico/ico_rss2.gif"/>&nbsp;&nbsp;New on Steam RSS feed</a>';
            }
            return $env->render('layouts/sidebar_sections/new_on_steam.twig', ['items' => $items]);
        case 'find':
            $theme = cms_get_current_theme();
            $entries = cms_get_sidebar_entries('find', $theme);
            $html = implode('', $entries);
            return $env->render('layouts/sidebar_sections/find.twig', ['html' => $html]);
        case 'find_more':
            $rows = (int)($params['rows'] ?? 1);
            $html = cms_find_more_list($rows);
            return $env->render('layouts/sidebar_sections/find_more.twig', ['html' => $html]);
        case 'spotlight':
            $content = cms_spotlight_content();
            return $env->render('layouts/sidebar_sections/spotlight.twig', ['content' => $content]);
        case 'latest_news':
            $theme = cms_get_current_theme();
            $entries = cms_get_sidebar_entries('latest_news', $theme);
            if (in_array($theme, ['2007_v1', '2007_v2'])) {
                $html = '<div class="rightLink_news_area" style="height: auto;">' . implode('', $entries) . '</div>';
            } else {
                $html = '<div class="rightLink_news_area" style="height: auto;">' . implode('', $entries) . '</div>'
                    . '<a class="rightLink" href="index.php?area=news"><img align="absmiddle" border="0" height="7" src="img/ico/ico_arrow_blue_wd.gif" width="22"> Read more news</a>';
            }
            return $env->render('layouts/sidebar_sections/latest_news.twig', ['html' => $html]);
        case 'publisher_catalogs':
            $theme = cms_get_current_theme();
            $entries = cms_get_sidebar_entries('publisher_catalogs', $theme);
            $html = implode('', $entries);
            return $env->render('layouts/sidebar_sections/publisher_catalogs.twig', ['html' => $html]);
        case 'browse_catalog':
            $theme = cms_get_current_theme();
            $entries = cms_get_sidebar_entries('browse_catalog', $theme);
            $html = implode('', $entries);
            return $env->render('layouts/sidebar_sections/browse_catalog.twig', ['html' => $html]);
        case 'coming_soon':
            $theme = cms_get_current_theme();
            $entries = cms_get_sidebar_entries('coming_soon', $theme);
            $html = implode('', $entries);
            return $env->render('layouts/sidebar_sections/coming_soon.twig', ['html' => $html]);
    }
    global $cms_plugins;
    if (isset($cms_plugins['sidebar_renderers'][$section])) {
        $theme = cms_get_current_theme();
        $data = cms_get_sidebar_entry_data($section, $theme);
        $renderer = $cms_plugins['sidebar_renderers'][$section];
        return $renderer($env, $data);
    }
    return '';
}

function cms_news_archive_months(int $year, int $months = 12): string
{
    $names = ['JANUARY','FEBRUARY','MARCH','APRIL','MAY','JUNE','JULY','AUGUST','SEPTEMBER','OCTOBER','NOVEMBER','DECEMBER'];
    $current = (int)date('n');
    $html = '';
    for ($i = 0; $i < $months; $i++) {
        $m = $current - $i;
        if ($m <= 0) {
            $m += 12;
        }
        $label = $names[$m - 1];
        $html .= '<a href="index.php?area=news_archive&amp;date=' . $m . '" class="rightLink"><img src="ico/ico_arrow_blue_wd.gif" width="22" height="7" border="0">&nbsp; ' . $label . ' </a>';
    }
    return $html;
}

function cms_theme_layout(?string $file, ?string $theme = null, ?string $preferredSubdir = null)
{
    static $pathCache = [];
    $theme = $theme ?: cms_get_current_theme();
    $file  = $file ?: 'default.twig';
    $file  = preg_replace('/\.tpl$/', '.twig', $file);
    $cacheKey = $theme . '|' . $file . '|' . ($preferredSubdir ?? '');
    if (isset($pathCache[$cacheKey])) {
        return $pathCache[$cacheKey];
    }

    $dirs     = ['layouts', 'layout'];
    // When the caller knows it's rendering storefront content (e.g. passes
    // theme_subdir='storefront' to cms_render_template), the storefront-specific
    // layout must win over a same-named root layout, since its relative asset
    // paths are only valid resolved against the storefront theme subdirectory.
    $subdirs  = $preferredSubdir !== null
        ? array_values(array_unique([$preferredSubdir, '', 'storefront']))
        : ['', 'storefront'];

    // Resolving *default.twig* is a different matter from looking for a named
    // layout: a theme's storefront default.twig is the storefront shell, not a
    // site-wide page frame. 2007_v1 and 2007_v2 ship one and no root default,
    // so every ordinary page in those themes - Get Steam Now among them - was
    // drawn as an empty "All Games" browse table with the page content nowhere
    // in it. Unless the caller actually asked for storefront, keep the search
    // for a default out of the theme's storefront subdirectory and let 2004's
    // root default stand in, which is what the themes with no default at all
    // already do.
    $defaultSubdirs = $preferredSubdir !== null ? $subdirs : [''];
    $fileSubdirs    = $file === 'default.twig' ? $defaultSubdirs : $subdirs;

    foreach ($fileSubdirs as $sub) {
        foreach ($dirs as $dir) {
            $path = dirname(__DIR__)."/themes/$theme/".($sub ? "$sub/" : '')."$dir/$file";
            if (cms_file_exists($path)) {
                return $pathCache[$cacheKey] = $path;
            }
        }
    }
    // Layouts that belong to no era (the stand-alone mini-sites: Steam Tour,
    // Steamworks, TF2 update pages, ...) live in themes/_shared/layouts/ and
    // are found from every theme.
    $shared = dirname(__DIR__) . "/themes/_shared/layouts/$file";
    if ($file !== 'default.twig' && cms_file_exists($shared)) {
        return $pathCache[$cacheKey] = $shared;
    }
    foreach ($defaultSubdirs as $sub) {
        foreach ($dirs as $dir) {
            $path = dirname(__DIR__)."/themes/$theme/".($sub ? "$sub/" : '')."$dir/default.twig";
            if (cms_file_exists($path)) {
                return $pathCache[$cacheKey] = $path;
            }
        }
    }
    foreach ($subdirs as $sub) {
        foreach ($dirs as $dir) {
            $path = dirname(__DIR__)."/themes/2004/".($sub ? "$sub/" : '')."$dir/$file";
            if (cms_file_exists($path)) {
                return $pathCache[$cacheKey] = $path;
            }
        }
    }
    $fallback = dirname(__DIR__)."/themes/2004/layout/default.twig";
    $pathCache[$cacheKey] = $fallback;
    return $fallback;
}

function cms_theme_page_template(string $page, ?string $theme = null, ?string $version = null): string
{
    static $pathCache = [];
    $theme = $theme ?: cms_get_current_theme();
    $page  = preg_replace('/\.twig$/', '', $page);
    $cacheKey = $theme . '|' . $page . '|' . ($version ?? '');
    if (isset($pathCache[$cacheKey])) {
        return $pathCache[$cacheKey];
    }

    $dirs   = ['layouts', 'layout'];
    $themes = [$theme, '2004'];

    foreach ($themes as $t) {
        foreach ($dirs as $dir) {
            $baseDir = dirname(__DIR__) . "/themes/{$t}/{$dir}";
            if ($version !== null) {
                $verPath = $baseDir . "/{$page}_v{$version}.twig";
                if (cms_file_exists($verPath)) {
                    return $pathCache[$cacheKey] = $verPath;
                }
            }

            $pagePath = $baseDir . "/{$page}.twig";
            if (cms_file_exists($pagePath)) {
                return $pathCache[$cacheKey] = $pagePath;
            }
        }
    }

    foreach ($themes as $t) {
        foreach ($dirs as $dir) {
            $defaultPath = dirname(__DIR__) . "/themes/{$t}/{$dir}/default.twig";
            if (cms_file_exists($defaultPath)) {
                return $pathCache[$cacheKey] = $defaultPath;
            }
        }
    }

    $fallback = dirname(__DIR__) . '/themes/2004/layout/default.twig';
    $pathCache[$cacheKey] = $fallback;
    return $fallback;
}

function cms_admin_layout(string $file, ?string $theme = null): ?string
{
    static $cache = [];
    $theme = $theme ?: cms_get_setting('admin_theme', 'v2');
    $file  = $file ?: 'default.twig';
    $file  = preg_replace('/\.tpl$/', '.twig', $file);
    
    $cacheKey = $theme . '|' . $file;
    if (isset($cache[$cacheKey])) {
        return $cache[$cacheKey];
    }

    $dirs = ['layouts', 'layout'];

    foreach ($dirs as $dir) {
        $path = dirname(__DIR__) . "/themes/{$theme}_admin/$dir/$file";
        if (cms_file_exists($path)) {
            return $cache[$cacheKey] = $path;
        }
    }
    foreach ($dirs as $dir) {
        $path = dirname(__DIR__) . "/themes/{$theme}_admin/$dir/default.twig";
        if (cms_file_exists($path)) {
            return $cache[$cacheKey] = $path;
        }
    }
    foreach ($dirs as $dir) {
        $path = dirname(__DIR__) . "/themes/default_admin/$dir/$file";
        if (cms_file_exists($path)) {
            return $cache[$cacheKey] = $path;
        }
    }
    foreach ($dirs as $dir) {
        $path = dirname(__DIR__) . "/themes/default_admin/$dir/default.twig";
        if (cms_file_exists($path)) {
            return $path;
        }
    }
    return null;
}

function cms_admin_tag_path(string $tag, ?string $theme = null): ?string
{
    $theme = $theme ?: cms_get_setting('admin_theme', 'v2');
    $dirs  = ['tag_layout', 'tag_layouts', 'tags'];
    foreach ($dirs as $dir) {
        $path = dirname(__DIR__) . "/themes/{$theme}_admin/$dir/$tag.twig";
        if (cms_file_exists($path)) {
            return $path;
        }
    }
    foreach ($dirs as $dir) {
        $path = dirname(__DIR__) . "/themes/default_admin/$dir/$tag.twig";
        if (cms_file_exists($path)) {
            return $path;
        }
    }
    return null;
}

function cms_admin_tag(string $tag, array $vars = [], ?string $theme = null): string
{
    $path = cms_admin_tag_path($tag, $theme);
    if (!$path) {
        return '';
    }
    $tpl_dir = dirname($path);
    $vars['BASE'] = cms_base_url();
    $env = cms_twig_env($tpl_dir);
    return $env->render(basename($path), $vars);
}

function cms_render_tabbed_games_column(array $games): string
{
    $html = '';
    foreach ($games as $row) {
        $appid = (int)$row['appid'];
        $url   = 'index.php?area=game&amp;AppId=' . $appid . '&amp;';
        $imgPath = $row['image_path'] ?? '';
        if ($imgPath) {
            if (str_starts_with($imgPath, 'gfx/')) {
                $img = $imgPath;
            } else {
                $base = cms_base_url();
                $img = $base . cms_resolve_capsule_image($imgPath);
            }
        } else {
            $img = 'gfx/apps/' . $appid . '/capsule_sm_120.jpg';
        }
        $name  = htmlspecialchars($row['name'] ?? '', ENT_QUOTES);
        $price = (float)($row['price'] ?? 0) > 0 ? '$' . number_format((float)$row['price'], 2) : '';
        $html .= '<div class="listArea_game" onclick="location.href=\'' . $url . '\';" onmouseout="this.className=\'listArea_game\';" onmouseover="this.className=\'listArea_game_ovr\';">'
            . '<div class="listArea_gameImage"><img alt="' . $name . '" border="0" height="45" src="' . $img . '" width="120"></div>'
            . '<div class="listArea_gameTitle">' . $name . '</div><br>'
            . '<div class="listArea_gamePrice">' . $price . '</div>'
            . '</div>';
    }
    return $html;
}

function cms_render_tabs(string $theme): string
{
    $db  = cms_get_db();
    $sql = 'SELECT t.id AS tab_id,t.title,g.appid,g.image_path,g.ord AS g_ord,a.name,'
        // the price of the theme's time, where a capsule of the page has it
        . 'COALESCE((SELECT MAX(c.price) FROM storefront_capsule_items c WHERE c.theme=t.theme AND c.appid=g.appid),a.price) AS price '
        . 'FROM storefront_tabs t '
        . 'LEFT JOIN storefront_tab_games g ON t.id=g.tab_id '
        . 'LEFT JOIN store_apps a ON g.appid=a.appid '
        . 'WHERE t.theme=? ORDER BY t.ord,g.ord';
    $stmt = $db->prepare($sql);
    $stmt->execute([$theme]);
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
    if (!$rows) {
        return '';
    }
    $tabs = [];
    foreach ($rows as $row) {
        $id = (int) $row['tab_id'];
        if (!isset($tabs[$id])) {
            $tabs[$id] = ['id' => $id, 'title' => $row['title'], 'games' => []];
        }
        if ($row['appid'] !== null) {
            $tabs[$id]['games'][] = [
                'appid'      => $row['appid'],
                'image_path' => $row['image_path'],
                'name'       => $row['name'],
                'price'      => $row['price'],
            ];
        }
    }
    // The archived page opens with its last tab, "New releases".
    $open = count($tabs);
    $html = '<div class="listArea"><br clear="all"><div><ul id="main_tab_list">';
    $i = 0;
    foreach ($tabs as $tab) {
        $i++;
        $html .= '<li class="' . ($i === $open ? 'main_tab_on' : 'main_tab_off') . '" id="tab_' . $i . '_li"><span class="tab_link" id="tab_' . $i . '" onclick="showStoreTab(' . $i . ',' . $open . ');">' . htmlspecialchars((string)$tab['title']) . '</span></li>';
    }
    $html .= '</ul></div><br clear="left"><table border="0" cellpadding="0" cellspacing="0" width="100%"><tbody><tr><td height="6"><img height="6" src="./images/_spacer.gif" width="6" alt=""></td><td align="right" height="6"><img height="6" src="./images/home/listArea_tr.gif" width="6" alt=""></td></tr>';
    $i = 0;
    foreach ($tabs as $tab) {
        $i++;
        $half = (int)ceil(count($tab['games']) / 2);
        $html .= '<tr id="tab_' . $i . '_content"' . ($i === $open ? '' : ' style="display: none;"') . '><td valign="top">' . cms_render_tabbed_games_column(array_slice($tab['games'], 0, $half))
            . '</td><td valign="top">' . cms_render_tabbed_games_column(array_slice($tab['games'], $half)) . '</td></tr>';
    }
    $html .= '<tr><td height="6"><img height="6" src="./images/home/listArea_bl.gif" width="6" alt=""></td><td align="right" height="6"><img height="6" src="./images/home/listArea_br.gif" width="6" alt=""></td></tr></tbody></table></div>'
        . '<script type="text/javascript">function showStoreTab(n, count) { for (var i = 1; i <= count; i++) { document.getElementById("tab_" + i + "_li").className = i === n ? "main_tab_on" : "main_tab_off"; document.getElementById("tab_" + i + "_content").style.display = i === n ? "" : "none"; } }</script>';
    return $html;
}
function cms_twig_env(string $tpl_dir): Environment
{
    static $env_cache = [];
    $cache_key = 'cms_twig_env_' . md5($tpl_dir);
    
    if (!isset($env_cache[$cache_key]) || !$env_cache[$cache_key] instanceof Environment) {
        $loader = new FilesystemLoader($tpl_dir);
        require_once __DIR__ . '/utilities/text_styler.php';
        $cacheDir = __DIR__ . '/cache/twig';
        if (!is_dir($cacheDir)) {
            mkdir($cacheDir, 0777, true);
        }
        // PERFORMANCE: Only load template-type plugins (not admin plugins)
        cms_load_plugins(CMS_PLUGIN_TYPE_TEMPLATE);
        // PERFORMANCE: auto_reload disabled in production (matches twig.php config)
        $env = new Environment($loader, [
            'cache' => $cacheDir,
            // CMS_TWIG_AUTO_RELOAD=1 (CLI renders / template work) recompiles edited templates
            'auto_reload' => getenv('CMS_TWIG_AUTO_RELOAD') === '1'
        ]);
        $env->addFunction(new TwigFunction('header', cms_hookable(function(bool $withButtons = true) {
            $theme = cms_get_current_theme();
            return cms_render_header($theme, $withButtons);
        }, 'header'), ['is_safe' => ['html']]));
        $env->addFunction(new TwigFunction('header_logo', cms_hookable(function(string $path) {
            cms_set_header_logo_override($path);
            return '';
        }, 'header_logo'), ['is_safe' => ['html']]));
        $env->addFunction(new TwigFunction('content_header_image', cms_hookable(function() {
            $img = cms_get_content_header_image();
            if (!$img) {
                return '';
            }
            $root_path = cms_root_path();
            if (strncasecmp($img, 'http', 4) !== 0) {
                if ($img !== '' && $img[0] !== '/') {
                    $img = '/' . $img;
                }
                $img = $root_path . $img;
            }
            return '<img src="' . htmlspecialchars($img) . '" alt="">';
        }, 'content_header_image'), ['is_safe' => ['html']]));
        $env->addFunction(new TwigFunction('logo', cms_hookable(function() {
            $theme = cms_get_current_theme();
            $data  = cms_get_theme_header_data($theme);
            $logo  = $data['logo'] ?: '/images/steam_logo_onblack.gif';
            $root_path = cms_root_path();
            $logo  = str_ireplace('{BASE}', $root_path, $logo);
            
            // Make all paths absolute from CMS root
            if ($logo && $logo[0] == '/') {
                // Already absolute path, prepend root
                $logo = $root_path . $logo;
            } elseif ($logo && !preg_match('~^https?://~', $logo)) {
                // Relative path (like themes/xxx), make absolute from CMS root
                $logo = $root_path . '/' . ltrim($logo, '/');
            }
            
            return '<img src="'.htmlspecialchars($logo).'" alt="logo">';
        }, 'logo'), ['is_safe' => ['html']]));
        $env->addFunction(new TwigFunction('footer', cms_hookable(function(bool $plain = false) {
            return cms_render_footer('', $plain);
        }, 'footer'), ['is_safe' => ['html']]));
        // Era-correct address of a stats-section page ('home', 'content',
        // 'survey', 'csmarket', 'csmarket_algorithm', 'ep1', 'ep2',
        // 'ep2_achievements', 'tf2', 'tf2_achievements'); empty when the page
        // does not exist in the active theme's era.
        $env->addFunction(new TwigFunction('stats_url', function(string $page = 'home') {
            return cms_stats_page_url($page) ?? '';
        }));
        // A stats-page graph drawn by cms/utilities/steam_graph.php from a
        // steam_graph data array (see cms/stats/graph_lib.php); the empty
        // placeholder <div id> of the same size when there is no data.
        $env->addFunction(new TwigFunction('stats_graph', function($data, string $id, int $width, int $height, string $background = '#424242') {
            require_once __DIR__ . '/stats/graph_lib.php';
            return cms_stats_graph(is_array($data) ? $data : null, $id, $width, $height, $background);
        }, ['is_safe' => ['html']]));
        $env->addFunction(new TwigFunction('nav_buttons', cms_hookable(function(string $theme = '', string $style = '', ?string $spacer = null, ?string $color = null) {
            $theme = $theme !== '' ? $theme : cms_get_current_theme();
            return cms_nav_buttons_html($theme, $style, $spacer, $color);
        }, 'nav_buttons'), ['is_safe' => ['html']]));
        $env->addFunction(new TwigFunction('nav_button_list', function(string $theme = '') {
            $theme = $theme !== '' ? $theme : cms_get_current_theme();
            $page  = cms_get_current_page();
            $data  = cms_get_theme_header_data($theme, $page); // returns ['buttons'=>...]
            return $data['buttons'];
        }));
        $env->addFunction(new TwigFunction('news', cms_hookable(function(string $type, ?int $count = null) {
            $theme = cms_get_current_theme();
            $cfg   = cms_get_theme_config($theme);
            $count = $count ?? ($cfg['news_count'] ?? null);
            return cms_render_news($type, $count);
        }, 'news'), ['is_safe' => ['html']]));

        // allow plugins to register additional Twig tags
        cms_register_plugin_template_tags($env);

        $env->addFunction(new TwigFunction('news_index_brief', function(int $count = 3) {
            return cms_render_news('index_brief', $count);
        }, ['is_safe' => ['html']]));

        $env->addFunction(new TwigFunction('news_index_bodygreen', function(int $count = 5) {
            return cms_render_news('index_bodygreen', $count);
        }, ['is_safe' => ['html']]));


        $env->addFunction(new TwigFunction('news_archive_months', function(int $year, int $months = 12) {
            return cms_news_archive_months($year, $months);
        }, ['is_safe' => ['html']]));

        $env->addFunction(new TwigFunction('html_title', function() {
            // A page can name its own <title> before rendering; the archive gave
            // each one its own ("Steam - Get Steam Now"), while this setting is
            // the site-wide default every layout fell back to.
            return $GLOBALS['cms_html_title'] ?? cms_get_setting('html_title', 'Welcome to Steam');
        }, ['is_safe' => ['html']]));

        $env->addFunction(new TwigFunction('steam_news_title', function() {
            return cms_get_setting('steam_news_title', 'STEAM NEWS');
        }, ['is_safe' => ['html']]));

        $env->addFunction(new TwigFunction('rss_feed_title', function() {
            return cms_get_setting('rss_feed_title', 'RSS FEED');
        }, ['is_safe' => ['html']]));

        $env->addFunction(new TwigFunction('news_archive_title', function(int $year) {
            $tpl = cms_get_setting('news_archive_title', 'NEWS ARCHIVE (%d)');
            return sprintf($tpl, $year);
        }, ['is_safe' => ['html']]));

        $env->addFunction(new TwigFunction('full_archive_title', function() {
            return cms_get_setting('full_archive_title', 'FULL ARCHIVE');
        }, ['is_safe' => ['html']]));

        $env->addFunction(new TwigFunction('news_search_bar', function() {
            return cms_news_search_bar();
        }, ['is_safe' => ['html']]));

        $env->addFunction(new TwigFunction('getsteamnow_button', function(string $text) {
            return renderGetSteamNowButton($text);
        }, ['is_safe' => ['html']]));

        $env->addFunction(new TwigFunction('cms_render_download_file', function(array $file, string $theme = '2004') {
            return cms_render_download_file($file, $theme);
        }, ['is_safe' => ['html']]));

        $env->addFunction(new TwigFunction('sidebar_right', function(int $year, string $page = 'news') {
            if ($page === 'news') {
                return cms_news_sidebar($year);
            }
            return '';
        }, ['is_safe' => ['html']]));

        $env->addFunction(new TwigFunction('join_steam_text', function() {
            return cms_get_setting('join_steam_text', 'Join Steam for free and get games delivered straight to your desktop with automatic updates and a massive gaming community.');
        }, ['is_safe' => ['html']]));

        $env->addFunction(new TwigFunction('join_steam_block', function(string $style = '2006') {
            $text = cms_get_setting('join_steam_text', 'Join Steam for free and get games delivered straight to your desktop with automatic updates and a massive gaming community.');
            if ($style === '2007') {
                return '<table class="capsuleArea_header" height="73" width="574"><tr><td height="73" valign="middle" width="250"><div class="btn_getSteam_slvr" onclick="location.href=\'index.php?area=getsteamnow\'">Get Steam Now !</div></td><td height="73" valign="top"><p>'.$text.'</p></td></tr></table>';
            }
            return '<table class="capsuleArea_header" width="560"><tr><td width="172"><img src="logo_steam_main.jpg" width="172" height="63" alt=""></td><td valign="top"><p>'.$text.'</p></td></tr></table>';
        }, ['is_safe' => ['html']]));

        $env->addFunction(new TwigFunction('sidebar_section', function(string $name, array $params = []) use ($env) {
            return cms_render_sidebar_section($env, $name, $params);
        }, ['is_safe' => ['html']]));

        $env->addFunction(new TwigFunction('support_email', function() {
            return cms_get_setting('supportemail', '');
        }, ['is_safe' => ['html']]));

        $env->addFunction(new TwigFunction('split_title', function(string $title) {
            return cms_split_title($title);
        }, ['is_safe' => ['html']]));

        $env->addFunction(new TwigFunction('split_title_entry', function(string $name) {
            return cms_split_title_entry($name);
        }, ['is_safe' => ['html']]));

        $env->addFunction(new TwigFunction('sitetitle', function() {
            $slug  = cms_get_current_page();
            $theme = cms_get_current_theme();
            $page  = cms_get_custom_page($slug, $theme);
            if($page && !empty($page['page_name'])){
                require_once __DIR__.'/utilities/text_styler.php';
                return render0203PageTitle($page['page_name']);
            }
            return '';
        }, ['is_safe' => ['html']]));

        $env->addFunction(new TwigFunction('page_title_2002', function() {
            $slug  = cms_get_current_page();
            $theme = cms_get_current_theme();
            $page  = cms_get_custom_page($slug, $theme);
            if ($page && !empty($page['page_name'])) {
                require_once __DIR__.'/utilities/text_styler.php';
                return render2002Title([[18, $page['page_name']]]);
            }
            return '';
        }, ['is_safe' => ['html']]));

        $env->addFunction(new TwigFunction('current_theme', function() {
            return cms_get_current_theme();
        }));

        $env->addFunction(new TwigFunction('current_page', function() {
            return cms_get_current_page();
        }));

        $env->addFunction(new TwigFunction('theme_specific_content_start', function(string $themes) {
            $list = array_filter(array_map('trim', explode(',', $themes)));
            if (!isset($GLOBALS['_cms_theme_specific_stack'])) {
                $GLOBALS['_cms_theme_specific_stack'] = [];
            }
            $GLOBALS['_cms_theme_specific_stack'][] = $list;
            ob_start();
            return '';
        }, ['is_safe' => ['html']]));

        $env->addFunction(new TwigFunction('theme_specific_content_end', function() {
            $content = ob_get_clean();
            $list = $GLOBALS['_cms_theme_specific_stack'] ? array_pop($GLOBALS['_cms_theme_specific_stack']) : [];
            $current = cms_get_current_theme();
            if ($list && in_array($current, $list, true)) {
                return $content;
            }
            return '';
        }, ['is_safe' => ['html']]));

        // Page sections shown for a range of site dates (STMServer's blob date):
        // {{ date_specific_content_start('2004-07-06','2004-11-28') }} ... {{ date_specific_content_end() }}
        // Both days are included; '' leaves that side open.
        $env->addFunction(new TwigFunction('date_specific_content_start', function(string $from = '', string $to = '') {
            $GLOBALS['_cms_date_specific_stack'][] = [$from, $to];
            ob_start();
            return '';
        }, ['is_safe' => ['html']]));

        $env->addFunction(new TwigFunction('date_specific_content_end', function() {
            if (empty($GLOBALS['_cms_date_specific_stack'])) {
                return '';
            }
            $content = ob_get_clean();
            [$from, $to] = array_pop($GLOBALS['_cms_date_specific_stack']);
            require_once __DIR__ . '/theme_config.php';
            return cms_site_date_in($from, $to) ? trim($content, "\r\n") : '';
        }, ['is_safe' => ['html']]));

        $env->addFunction(new TwigFunction('categories_list', function() {
            static $out = null;
            if ($out !== null) {
                return $out;
            }
            $db   = cms_get_db();
            $rows = $db->query('SELECT id,name FROM store_categories WHERE visible=1 ORDER BY ord')->fetchAll(PDO::FETCH_ASSOC);
            $html = '<div class="categories_list">';
            foreach ($rows as $row) {
                $id   = (int) $row['id'];
                $name = htmlspecialchars($row['name']);
                $html .= '<a class="category_link" href="index.php?area=search&browse=1&category='.$id.'">'.$name.'</a><br/>';
            }
            $html .= '</div>';
            return $out = $html;
        }, ['is_safe' => ['html']]));

        $env->addFunction(new TwigFunction('capsule_block', function(string $key) {
            $theme  = cms_get_current_theme();
            $db     = cms_get_db();
            $useAll = cms_get_setting('capsules_same_all', '1') === '1';

            $ordMap = ['top1'=>1,'top2'=>2,'large'=>3,'under1'=>4,'under2'=>5,'bottom1'=>6,'bottom2'=>7,'gear'=>8,'free'=>9,'tabbed'=>10];
            $ord = $ordMap[$key] ?? 0;
            $stmt = $db->prepare('SELECT c.*, a.name AS app_name, a.price AS app_price FROM storefront_capsules_per_theme c LEFT JOIN store_apps a ON a.appid=c.appid WHERE c.theme=? AND c.ord=?');
            $stmt->execute([$theme, $ord]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$row && $useAll) {
                $stmt = $db->prepare('SELECT c.*, a.name AS app_name, a.price AS app_price FROM storefront_capsules_all c LEFT JOIN store_apps a ON a.appid=c.appid WHERE c.position=?');
                $stmt->execute([$key]);
                $row = $stmt->fetch(PDO::FETCH_ASSOC);
            }
            if (!$row) {
                return '';
            }

            $priceVal = $row['price'] !== null ? (float)$row['price'] : (float)$row['app_price'];
            $price = number_format($priceVal, 2);
            $name = htmlspecialchars($row['app_name'] ?? '', ENT_QUOTES);
            $imgPath = $row['image_path'];

            if (in_array($theme, ['2006_v1', '2006_v2', '2007_v1', '2007_v2'], true)) {
                if (!str_starts_with($imgPath, 'gfx/')) {
                    $imgPath = 'gfx/apps/' . ltrim($imgPath, '/');
                }
                $img = $imgPath;
                $url = 'index.php?area=game&amp;AppId=' . (int)$row['appid'] . '&amp;';
                if (in_array($theme, ['2007_v1', '2007_v2'], true)) {
                    return '<div class="capsule" onclick="location.href=\'' . $url . '\';" onmouseout="this.className=\'capsule\'; window.status=\'\';" onmouseover="this.className=\'capsule_ovr\'; window.status=\'' . $url . '\';"><div class="capsuleImage" style="position: relative;"><img alt="' . $name . '" border="0" height="105" src="' . $img . '" width="280"><div style="position: absolute; width: 280px; height: 105px; top: 0px; left: 0px;"><img src="corners/smallcap_corners.png" width="280" height="105" border="0"></div></div><div align="left" class="capsuleText"></div><div align="right" class="capsuleCost">$' . htmlspecialchars($price) . '</div></div>';
                }
                return '<div class="capsule" onclick="location.href=\'' . $url . '\';" onmouseout="this.style.background=\'#000000\'; window.status=\'\';" onmouseover="this.style.background=\'#666666\'; window.status=\'' . $url . '\';" style="background: rgb(0, 0, 0);"><div class="capsuleImage"><img alt="' . $name . '" border="0" height="105" src="' . $img . '" width="280"></div><div align="left" class="capsuleText"></div><div align="right" class="capsuleCost">$' . htmlspecialchars($price) . '&nbsp;</div></div>';
            }

            $base = cms_base_url();
            $base = rtrim($base, '/') . '/';
            $img  = $base . cms_resolve_capsule_image($imgPath);
            $url  = 'index.php?area=app&id=' . (int)$row['appid'];
            return '<div class="capsule"><a href="' . $url . '"><img src="' . $img . '" alt="' . $name . '"></a><span class="price">$' . htmlspecialchars($price) . '</span></div>';
        }, ['is_safe' => ['html']]));

        $env->addFunction(new TwigFunction('large_capsule_block', function(string $key = 'large') {
            $theme  = cms_get_current_theme();
            $db     = cms_get_db();
            $useAll = cms_get_setting('capsules_same_all', '1') === '1';

            $ordMap = ['top1'=>1,'top2'=>2,'large'=>3,'under1'=>4,'under2'=>5,'bottom1'=>6,'bottom2'=>7,'gear'=>8,'free'=>9,'tabbed'=>10];
            $ord = $ordMap[$key] ?? 0;
            $stmt = $db->prepare('SELECT c.*, a.name AS app_name, a.price AS app_price FROM storefront_capsules_per_theme c LEFT JOIN store_apps a ON a.appid=c.appid WHERE c.theme=? AND c.ord=?');
            $stmt->execute([$theme, $ord]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$row && $useAll) {
                $stmt = $db->prepare('SELECT c.*, a.name AS app_name, a.price AS app_price FROM storefront_capsules_all c LEFT JOIN store_apps a ON a.appid=c.appid WHERE c.position=?');
                $stmt->execute([$key]);
                $row = $stmt->fetch(PDO::FETCH_ASSOC);
            }
            if (!$row) {
                return '';
            }

            $priceVal = $row['price'] !== null ? (float)$row['price'] : (float)$row['app_price'];
            $price = number_format($priceVal, 2);
            $name = htmlspecialchars($row['app_name'] ?? '', ENT_QUOTES);
            $imgPath = $row['image_path'];

            if (in_array($theme, ['2006_v1', '2006_v2', '2007_v1', '2007_v2'], true)) {
                if (!str_starts_with($imgPath, 'gfx/')) {
                    $imgPath = 'gfx/apps/' . ltrim($imgPath, '/');
                }
                $img = $imgPath;
                $url = 'index.php?area=game&amp;AppId=' . (int)$row['appid'] . '&amp;';
                if (in_array($theme, ['2007_v1', '2007_v2'], true)) {
                    return '<div id="capsule_large_content"><div class="capsuleLarge" onclick="location.href=\'' . $url . '\';" onmouseout="this.className=\'capsuleLarge\'; window.status=\'\';" onmouseover="this.className=\'capsuleLarge_ovr\'; window.status=\'' . $url . '\';"><div class="capsuleLargeImage" style="position: relative;"><img alt="' . $name . '" border="0" galleryimg="no" height="221" src="' . $img . '" width="572"><div style="position: absolute; width: 572px; height: 221px; top: 0px; left: 0px;"><img src="corners/largecap_corners.png" width="572" height="221" border="0"></div></div><div class="capsuleLargeText"></div><div class="capsuleLargeCost">$' . htmlspecialchars($price) . '</div></div></div>';
                }
                return '<div class="capsuleLarge" onclick="location.href=\'' . $url . '\';" onmouseout="this.style.background=\'#000000\'; window.status=\'\';" onmouseover="this.style.background=\'#666666\'; window.status=\'' . $url . '\';" style="background: rgb(0, 0, 0);"><div class="capsuleLargeImage"><img alt="' . $name . '" border="0" galleryimg="no" height="221" src="' . $img . '" width="572"></div><div class="capsuleLargeText"></div><div class="capsuleLargeCost">$' . htmlspecialchars($price) . '&nbsp;</div></div>';
            }

            $base = cms_base_url();
            $base = rtrim($base, '/') . '/';
            $img  = $base . cms_resolve_capsule_image($imgPath);
            $url  = 'index.php?area=app&id=' . (int)$row['appid'];
            return '<div class="capsuleLarge"><div class="large-capsule"><a href="' . $url . '"><img src="' . $img . '" alt="' . $name . '"></a><span class="price">$' . htmlspecialchars($price) . '</span></div></div>';
        }, ['is_safe' => ['html']]));

        $env->addFunction(new TwigFunction('store_sidebar', function () {
            $links = cms_store_sidebar_links();
            $out   = '';
            $base = cms_base_url();

            // Add query string parameters for continuity
            $extra = [];
            foreach (['l','s','i','a'] as $p) {
                if (isset($_GET[$p]) && $_GET[$p] !== '') {
                    $extra[$p] = $_GET[$p];
                }
            }
            $qs = $extra ? ('?' . http_build_query($extra, '', '&')) : '';

            $currentArea = $_GET['area'] ?? '';
            // Pages routed via all.php (game/package detail pages) should
            // still highlight "All Games" in the sidebar.
            if (in_array($currentArea, ['game','package'], true)) {
                $currentArea = 'all';
            }

            foreach ($links as $ln) {
                if ($ln['type'] === 'spacer') {
                    $out .= '<hr class="menu_spacer"/>';
                    continue;
                }

                // Determine if this is the current page by comparing the
                // link's own ?area= value against the request's area.
                $url = $ln['url'];
                parse_str((string)parse_url($url, PHP_URL_QUERY), $q);
                $linkArea = $q['area'] ?? '';
                $current = ($linkArea === $currentArea);

                // Add query string
                $url .= $qs;

                $label = htmlspecialchars($ln['label']);
                if (str_starts_with($url, '/')) {
                    $url = ($base ? rtrim($base, '/') : '') . $url;
                }
                $url = htmlspecialchars($url);

                // The archived storefront wraps each entry in its own block-level
                // div and lets .menu_item_current supply the green arrow as a CSS
                // background. The old span + Wingdings pointer pushed the current
                // item sideways and, being inline, dropped the .menu_item margins
                // that space the links apart.
                $cls = $current ? 'menu_item_current' : 'menu_item';
                $out .= '<div class="'.$cls.'"><a href="'.$url.'">'.$label.'</a></div>';
            }
            return $out;
        }, ['is_safe' => ['html']]));

        $env->addFunction(new TwigFunction('custom_index_sidebar_configurations', function () {
            $theme = cms_get_current_theme();
            return cms_get_sidebar_sections_html($theme);
        }, ['is_safe' => ['html']]));

        $env->addFunction(new TwigFunction('featured_capsules', function () {
            $caps = cms_get_featured_capsules();
            if (!$caps) {
                return '';
            }
            $base    = cms_base_url();
            $baseUrl = rtrim($base, '/') . '/';
            $html    = '<div style="position: relative; width: 590px; height: 511px;">';
            // The three separator bars between the capsules are decoration the
            // archive served from a dated folder we have no art for, so an <img>
            // for them is a guaranteed 404 on every storefront index. Emit the
            // image only when the file is really there and fall back to an empty
            // box of the same geometry, which keeps the 590x511 layout exact.
            $spacer = static function (string $path, string $style) use ($baseUrl): string {
                $rel = cms_resolve_capsule_image($path);
                if (is_file(dirname(__DIR__) . '/' . $rel)) {
                    return '<img src="' . $baseUrl . $rel . '" style="' . $style . '" alt="">';
                }
                return '<div style="' . $style . '"></div>';
            };
            if (!empty($caps['top'])) {
                $html .= '<a href="'.$base.'/index.php?area=game&AppId='.(int)$caps['top']['appid'].'">'
                    .'<img src="'.$baseUrl.cms_resolve_capsule_image($caps['top']['image']).'" '
                    .'style="position: absolute; left: 1px; top: 1px; width: 588px; height: 98px; border: 0;" alt=""></a>';
            }
            $html .= $spacer('2006_08-August/horizontal_top_middle.png', 'position: absolute; left: 0; top: 99px; width: 590px; height: 13px; border: 0;');
            if (!empty($caps['middle'])) {
                $html .= '<a href="'.$base.'/index.php?area=game&AppId='.(int)$caps['middle']['appid'].'">'
                    .'<img src="'.$baseUrl.cms_resolve_capsule_image($caps['middle']['image']).'" '
                    .'style="position: absolute; left: 0; top: 112px; width: 589px; height: 228px; border: 0;" alt=""></a>';
            }
            $html .= $spacer('2006_08-August/horizontal_bar_lower.png', 'position: absolute; left: 0; top: 340px; width: 590px; height: 12px; border: 0;');
            if (!empty($caps['bottom_left'])) {
                $html .= '<a href="'.$base.'/index.php?area=game&AppId='.(int)$caps['bottom_left']['appid'].'">'
                    .'<img src="'.$baseUrl.cms_resolve_capsule_image($caps['bottom_left']['image']).'" '
                    .'style="position: absolute; left: 0; top: 352px; width: 288px; height: 158px; border: 0;" alt=""></a>';
            }
            $html .= $spacer('2006_08-August/btm_middle_bar.png', 'position: absolute; left: 288px; top: 352px; width: 13px; height: 158px; border: 0;');
            if (!empty($caps['bottom_right'])) {
                $html .= '<a href="'.$base.'/index.php?area=game&AppId='.(int)$caps['bottom_right']['appid'].'">'
                    .'<img src="'.$baseUrl.cms_resolve_capsule_image($caps['bottom_right']['image']).'" '
                    .'style="position: absolute; left: 301px; top: 352px; width: 289px; height: 158px; border: 0;" alt=""></a>';
            }
            $html .= '</div>';
            return $html;
        }, ['is_safe' => ['html']]));

        $env->addFunction(new TwigFunction('gear_block', function() {
            return cms_get_setting('gear_block', '');
        }, ['is_safe' => ['html']]));

        $env->addFunction(new TwigFunction('free_block', function() {
            return cms_get_setting('free_block', '');
        }, ['is_safe' => ['html']]));

        $env->addFunction(new TwigFunction('storefront_capsules', function () {
            $theme  = cms_get_current_theme();
            $useAll = cms_get_setting('capsules_same_all', '1') === '1';
            $db     = cms_get_db();

            // Try theme-specific capsule items first
            $stmt = $db->prepare('SELECT c.*, a.name AS app_name, a.price AS app_price FROM storefront_capsule_items c LEFT JOIN store_apps a ON a.appid=c.appid WHERE c.theme=? ORDER BY ord');
            $stmt->execute([$theme]);
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

            // If none and sharing enabled, fall back to global capsule items
            if (!$rows && $useAll) {
                $stmt = $db->prepare('SELECT c.*, a.name AS app_name, a.price AS app_price FROM storefront_capsule_items c LEFT JOIN store_apps a ON a.appid=c.appid WHERE c.theme IS NULL ORDER BY ord');
                $stmt->execute();
                $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
            }

            // Fall back to legacy capsule tables when no items found
            if (!$rows) {
                if ($useAll) {
                    $stmt = $db->prepare('SELECT c.*, a.name AS app_name, a.price AS app_price FROM storefront_capsules_all c LEFT JOIN store_apps a ON a.appid=c.appid WHERE c.hidden=0 ORDER BY ord');
                    $stmt->execute();
                } else {
                    $stmt = $db->prepare('SELECT c.*, a.name AS app_name, a.price AS app_price FROM storefront_capsules_per_theme c LEFT JOIN store_apps a ON a.appid=c.appid WHERE c.theme=? AND c.hidden=0 ORDER BY ord');
                    $stmt->execute([$theme]);
                }
                $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
                foreach ($rows as &$r) {
                    $r['type'] = ($r['size'] === 'large') ? 'large' : 'small';
                }
                unset($r);
            }

            if (!$rows) {
                return '';
            }
            $base = cms_base_url();
            $base = rtrim($base, '/') . '/';
            $html = '';
            $open = false;
            $count = 0;
            $is2006 = in_array($theme, ['2006_v1', '2006_v2'], true);
            $is2007 = in_array($theme, ['2007_v1', '2007_v2'], true);
            foreach ($rows as $row) {
                $priceVal = $row['price'] !== null ? (float)$row['price'] : (float)$row['app_price'];
                $price = number_format($priceVal, 2);
                $name = htmlspecialchars($row['app_name'] ?? '', ENT_QUOTES);
                switch ($row['type']) {
                    case 'small':
                        if (!$open) {
                            $html .= $is2007 ? '<div class="inline">' : '<div class="capsuleGroup">';
                            $open = true;
                            $count = 0;
                        }
                        if ($is2006) {
                            $imgPath = $row['image_path'];
                            if (str_starts_with($imgPath, 'gfx/')) {
                                $img = $imgPath;
                            } else {
                                $img = $base . cms_resolve_capsule_image($imgPath);
                            }
                            $url = 'index.php?area=game&amp;AppId=' . (int)$row['appid'] . '&amp;';
                            $html .= '<div class="capsule" onclick="location.href=\'' . $url . '\';" onmouseout="this.style.background=\'#000000\'; window.status=\'\';" onmouseover="this.style.background=\'#666666\'; window.status=\'' . $url . '\';" style="background: rgb(0, 0, 0);">'
                                . '<div class="capsuleImage"><img alt="' . $name . '" border="0" height="105" src="' . $img . '" width="280"></div>'
                                . '<div align="left" class="capsuleText"></div><div align="right" class="capsuleCost">$' . htmlspecialchars($price) . '&nbsp;</div></div>';
                        } elseif ($is2007) {
                            $imgPath = $row['image_path'];
                            if (str_starts_with($imgPath, 'gfx/')) {
                                $img = $imgPath;
                            } else {
                                $img = $base . cms_resolve_capsule_image($imgPath);
                            }
                            $url = 'index.php?area=game&amp;AppId=' . (int)$row['appid'] . '&amp;';
                            $html .= '<div class="capsule" onclick="location.href=\'' . $url . '\';" onmouseout="this.className=\'capsule\'; window.status=\'\';" onmouseover="this.className=\'capsule_ovr\'; window.status=\'' . $url . '\';">'
                                . '<div class="capsuleImage" style="position: relative;"><img alt="' . $name . '" border="0" height="105" src="' . $img . '" width="280"><div style="position: absolute; width: 280px; height: 105px; top: 0px; left: 0px;"><img src="corners/smallcap_corners.png" width="280" height="105" border="0"></div></div>'
                                . '<div align="left" class="capsuleText"></div><div align="right" class="capsuleCost">$' . htmlspecialchars($price) . '</div></div>';
                        } else {
                            $img = $base . cms_resolve_capsule_image($row['image_path']);
                            $url = 'index.php?area=app&id=' . (int)$row['appid'];
                            $html .= '<div class="capsule"><a href="' . $url . '"><img src="' . $img . '" alt="' . $name . '"></a><span class="price">$' . htmlspecialchars($price) . '</span></div>';
                        }
                        $count++;
                        if ($count === 2) {
                            $html .= $is2007 ? '</div>' : '<br clear="all"></div>';
                            $open = false;
                        }
                        break;
                    case 'large':
                        if ($open) {
                            $html .= $is2007 ? '</div>' : '<br clear="all"></div>';
                            $open = false;
                        }
                        if ($is2006) {
                            $imgPath = $row['image_path'];
                            if (str_starts_with($imgPath, 'gfx/')) {
                                $img = $imgPath;
                            } else {
                                $img = $base . cms_resolve_capsule_image($imgPath);
                            }
                            $url = 'index.php?area=game&amp;AppId=' . (int)$row['appid'] . '&amp;';
                            $html .= '<div class="capsuleLarge" onclick="location.href=\'' . $url . '\';" onmouseout="this.style.background=\'#000000\'; window.status=\'\';" onmouseover="this.style.background=\'#666666\'; window.status=\'' . $url . '\';" style="background: rgb(0, 0, 0);">'
                                . '<div class="capsuleLargeImage"><img alt="' . $name . '" border="0" galleryimg="no" height="221" src="' . $img . '" width="572"></div>'
                                . '<div class="capsuleLargeText"></div><div class="capsuleLargeCost">$' . htmlspecialchars($price) . '&nbsp;</div></div>'
                                . '<br clear="all">';
                        } elseif ($is2007) {
                            $imgPath = $row['image_path'];
                            if (str_starts_with($imgPath, 'gfx/')) {
                                $img = $imgPath;
                            } else {
                                $img = $base . cms_resolve_capsule_image($imgPath);
                            }
                            $url = 'index.php?area=game&amp;AppId=' . (int)$row['appid'] . '&amp;';
                            $html .= '</div><div class="inline" id="capsule_large"><br clear="all"><div class="capsule_large_area"><div id="capsule_large_content">'
                                . '<div class="capsuleLarge" onclick="location.href=\'' . $url . '\';" onmouseout="this.className=\'capsuleLarge\'; window.status=\'\';" onmouseover="this.className=\'capsuleLarge_ovr\'; window.status=\'' . $url . '\';">'
                                . '<div class="capsuleLargeImage" style="position: relative;"><img alt="' . $name . '" border="0" galleryimg="no" height="221" src="' . $img . '" width="572"><div style="position: absolute; width: 572px; height: 221px; top: 0px; left: 0px;"><img src="corners/largecap_corners.png" width="572" height="221" border="0"></div></div>'
                                . '<div class="capsuleLargeText"></div><div class="capsuleLargeCost">$' . htmlspecialchars($price) . '</div></div>'
                                . '</div></div></div><div class="leftCol_home_indent"><br clear="all">';
                        } else {
                            $img = $base . cms_resolve_capsule_image($row['image_path']);
                            $url = 'index.php?area=app&id=' . (int)$row['appid'];
                            $html .= '<div class="capsuleLarge"><div class="large-capsule"><a href="' . $url . '"><img src="' . $img . '" alt="' . $name . '"></a><span class="price">$' . htmlspecialchars($price) . '</span></div><br clear="all"></div>';
                        }
                        break;
                    case 'multi-large':
                        $group = $row['image_path'];
                        $base = cms_base_url();
                        $capsuleUrl = rtrim($base, '/') . '/';
                        $capsuleUrl .= 'cms/multi_app_large_capsule.php?group=' . urlencode($group);
                        $html .= '<iframe src="' . $capsuleUrl . '" width="589" height="267" frameborder="0" style="display: block;"></iframe>';
                        break;
                    case 'single-large':
                        // Single Large Capsule (2007 style) - uses theme-specific configuration from database
                        if ($open) {
                            $html .= $is2007 ? '</div>' : '<br clear="all"></div>';
                            $open = false;
                        }
                        $base = cms_base_url();
                        $capsuleUrl = rtrim($base, '/') . '/';
                        $capsuleUrl .= 'cms/single_large_capsule.php?theme=' . urlencode($theme);
                        $html .= '<iframe src="' . $capsuleUrl . '" width="589" height="267" frameborder="0" style="display: block;"></iframe>';
                        break;
                    case 'single-large-2008':
                        // Single Large Capsule (2008/2009/2010 style) - grey background, smaller dimensions
                        if ($open) {
                            $html .= $is2007 ? '</div>' : '<br clear="all"></div>';
                            $open = false;
                        }
                        $base = cms_base_url();
                        $capsuleUrl = rtrim($base, '/') . '/';
                        $capsuleUrl .= 'cms/single_large_capsule_2008.php?theme=' . urlencode($theme);
                        $html .= '<iframe src="' . $capsuleUrl . '" width="467" height="225" frameborder="0" style="display: block;"></iframe>';
                        break;
                    case 'gear':
                    case 'free':
                        if ($is2007) {
                            if ($open) {
                                $html .= '</div>';
                                $open = false;
                            }
                            if ($row['type'] === 'gear') {
                                $cTitle = htmlspecialchars($row['title'] ?? 'Get The Gear!', ENT_QUOTES);
                                $defaultContent = 'Get your hands on the brand-new Half-Life® 2: Episode Two poster at the <a href="http://store.valvesoftware.com/" target="_blank">Valve Store</a> now!!! Also featuring official shirts, posters, hats and more!';
                                $cContent = $row['content'] ?? $defaultContent;
                                $html .= '<br clear="all"><div align="center" class="Gear"><div class="GearTitle">' . $cTitle . '</div><div class="GearText">' . $cContent . '</div></div>';
                            } else {
                                $cTitle = htmlspecialchars($row['title'] ?? 'Free Stuff!', ENT_QUOTES);
                                $defaultContent = 'In addition to a catalog of great games, your free Steam account gives you access to game <a href="v/index.php?area=free&amp;tab=demos&amp;">demos</a>, <a href="v/index.php?area=free&amp;tab=mods&amp;">mods</a>, <a href="v/index.php?area=free&amp;tab=videos&amp;">trailers</a> and more. Browse our <a href="v/index.php?area=free&amp;">Free Stuff</a> page for more details.';
                                $cContent = $row['content'] ?? $defaultContent;
                                $html .= '<div align="center" class="Stuff"><div class="StuffTitle">' . $cTitle . '</div><div class="StuffText">' . $cContent . '</div></div>';
                            }
                        } else {
                            if (!$open) {
                                $html .= '<div class="capsuleGroup">';
                                $open = true;
                                $count = 0;
                            }
                            if ($row['type'] === 'gear') {
                                $cTitle = htmlspecialchars($row['title'] ?? 'Get The Gear!', ENT_QUOTES);
                                $defaultContent = $is2006
                                    ? 'Check out the new Logitech® MOMO® Racing wheel! Visit the <a href="http://store.valvesoftware.com/" target="_blank">Valve Store</a> for official shirts, posters, hats and more!'
                                    : '';
                                $cContent = $row['content'] ?? $defaultContent;
                                if ($is2006) {
                                    $html .= '<div align="center" class="capsuleGear"><div class="capsuleGearTitle">' . $cTitle . '</div><div class="capsuleGearText">' . $cContent . '</div></div>';
                                } else {
                                    $html .= '<div class="gear-block"><h3>' . $cTitle . '</h3><div>' . $cContent . '</div></div>';
                                }
                            } else {
                                $cTitle = htmlspecialchars($row['title'] ?? 'Free Stuff!', ENT_QUOTES);
                                $defaultContent = $is2006
                                    ? 'In addition to a catalog of great games, your free Steam account gives you access to <a href="http://storefront.steampowered.com/v/index.php?area=search&amp;browse=1&amp;category=&amp;price=1&amp;">games + demos</a>, <a href="http://storefront.steampowered.com/v/index.php?area=media&amp;">HD movies + trailers</a>, and more.'
                                    : '';
                                $cContent = $row['content'] ?? $defaultContent;
                                if ($is2006) {
                                    $html .= '<div align="center" class="capsuleStuff"><div class="capsuleStuffTitle">' . $cTitle . '</div><div class="capsuleStuffText">' . $cContent . '</div></div>';
                                } else {
                                    $html .= '<div class="free-block"><h3>' . $cTitle . '</h3><div>' . $cContent . '</div></div>';
                                }
                            }
                            $count++;
                            if ($count === 2) {
                                $html .= '<br clear="all"></div>';
                                $open = false;
                            }
                        }
                        break;
                    case 'tabbed':
                        if ($open) {
                            $html .= $is2007 ? '</div>' : '<br clear="all"></div>';
                            $open = false;
                        }
                        $tabContent = cms_render_tabs($theme);
                        if ($is2007) {
                            $html .= '<br clear="all">' . $tabContent;
                        } else {
                            $html .= $tabContent;
                        }
                        break;
                }
            }
            if ($open) {
                $html .= $is2007 ? '</div>' : '<br clear="all"></div>';
            }
            return $html;
        }, ['is_safe' => ['html']]));

        $env->addFunction(new TwigFunction('tabs_block', function() {
            $theme = cms_get_current_theme();
            if (str_starts_with($theme, '2007')) {
                return cms_render_tabs($theme);
            }
            return cms_get_setting('tabs_block', '');
        }, ['is_safe' => ['html']]));

        // $style 'branch' = the 2003-2005 pages ("[-] October 03, 2005" links, one per date);
        // anything else = the 2006+ post_header/post_content layout.
        $env->addFunction(new TwigFunction('platform_update_news', function (string $style = '') {
            $appid = $GLOBALS['platform_update_appid'] ?? 0;
            if (!$appid) { return ''; }
            $db = cms_get_db();
            // Only posts made on or before the blob date (set by platform/update_history/index.php).
            $cutoff = $GLOBALS['platform_update_cutoff'] ?? date('Y-m-d');
            $stmt = $db->prepare('SELECT date,title,content FROM platform_update_history WHERE appid=? AND date<=? ORDER BY date DESC, id');
            $stmt->execute([$appid, $cutoff]);
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
            // Archived posts keep the page's own wrapper div, often with
            // style="display: none;" - left in place it hides the post even
            // when its entry is opened, so render only what is inside it.
            $unwrap = static function (string $html): string {
                return preg_match('#^\s*<div class="(?:details|post_content)"[^>]*>(.*)</div>\s*$#s', $html, $m) ? trim($m[1]) : $html;
            };
            if ($style === 'branch') {
                $byDate = [];
                foreach ($rows as $row) {
                    $body = $unwrap((string)$row['content']);
                    if (($row['title'] ?? '') !== '') {
                        $body = '<b>' . htmlspecialchars($row['title']) . '</b><br>' . $body;
                    }
                    $byDate[$row['date']][] = $body;
                }
                $out = '';
                $first = true;
                foreach ($byDate as $day => $bodies) {
                    $label = date('F d, Y', strtotime($day));
                    $out .= '<span class="linky" onclick="showBranch(\'' . $label . '\')" id="' . $label . '-link">'
                        . ($first ? '[-] ' : '[+] ') . $label . '</span> ' . ($first ? '(current release)' : '') . "<br>\n"
                        . '<div id="' . $label . '" style="display: ' . ($first ? 'block' : 'none') . "; padding-left: 32px\">\n"
                        . implode("<br>\n", $bodies) . "\n</div>\n\n";
                    $first = false;
                }
                return $out;
            }
            $out = '';
            $i = 1;
            foreach ($rows as $row) {
                $date = date('F j, Y', strtotime($row['date']));
                $title = htmlspecialchars($row['title'] ?? '');
                $content = $unwrap((string)($row['content'] ?? ''));
                $open = $i === 1;
                $button = $open ? '[-]' : '[+]';
                $display = $open ? '' : 'none';
                $out .= '<div class="post_header" onclick="togglePost('.$i.')">'
                    .'<div id="button_'.$i.'" class="post_pmbutton">'.$button.'</div>'
                    .'<div class="post_date">'.$date.' - <strong class="post_title">'.$title.'</strong></div>'
                    .'<br clear="all" />'
                    .'</div>'
                    .'<div class="post_content" id="content_'.$i.'" style="display: '.$display.';">'
                    .$content
                    .'<br clear="left" />'
                    .'</div>';
                $i++;
            }
            return $out;
        }, ['is_safe' => ['html']]));

        // Side bar calendar of approved tournaments (cyber cafe page); without a
        // number: this month, plus the next one when the next 30 days reach it.
        $env->addFunction(new TwigFunction('tournament_calendar', function(?int $months = null) {
            require_once __DIR__ . '/tournament_pages.php';
            return cms_tourney_side_calendar_html(cms_tournaments_service(), $months);
        }, ['is_safe' => ['html']]));

        // 2008 Theme Functions

        $env->addFunction(new TwigFunction('money', static fn($cents) => ($cents < 0 ? '-' : '') . '$' . number_format(abs((int)$cents) / 100, 2)));

        $env->addFunction(new TwigFunction('cart_status', cms_hookable(function() {
            return '';
        }, 'cart_status'), ['is_safe' => ['html']]));

        $env->addFunction(new TwigFunction('sidebar_2008_search', cms_hookable(function() {
            return cms_render_2008_search_section();
        }, 'sidebar_2008_search'), ['is_safe' => ['html']]));

        $env->addFunction(new TwigFunction('sidebar_2008_browse', cms_hookable(function() {
            return cms_render_2008_browse_section();
        }, 'sidebar_2008_browse'), ['is_safe' => ['html']]));

        $env->addFunction(new TwigFunction('sidebar_2008_install_steam', cms_hookable(function() {
            return cms_render_2008_install_steam_section();
        }, 'sidebar_2008_install_steam'), ['is_safe' => ['html']]));

        $env->addFunction(new TwigFunction('sidebar_2008_freeloads', cms_hookable(function() {
            return cms_render_2008_freeloads_section();
        }, 'sidebar_2008_freeloads'), ['is_safe' => ['html']]));

        $env->addFunction(new TwigFunction('sidebar_2008_news', cms_hookable(function() {
            return cms_render_2008_news_section();
        }, 'sidebar_2008_news'), ['is_safe' => ['html']]));

        $env->addFunction(new TwigFunction('sidebar_2008_catalogs', cms_hookable(function() {
            return cms_render_2008_catalogs_section();
        }, 'sidebar_2008_catalogs'), ['is_safe' => ['html']]));

        $env->addFunction(new TwigFunction('sidebar_2008_steam_info', cms_hookable(function() {
            return cms_render_2008_steam_info_section();
        }, 'sidebar_2008_steam_info'), ['is_safe' => ['html']]));

        $env->addFunction(new TwigFunction('large_capsule_flash_2008', cms_hookable(function() {
            return cms_render_2008_large_capsule();
        }, 'large_capsule_flash_2008'), ['is_safe' => ['html']]));

        $env->addFunction(new TwigFunction('small_capsules_2008', cms_hookable(function() {
            return cms_render_2008_small_capsules();
        }, 'small_capsules_2008'), ['is_safe' => ['html']]));

        $env->addFunction(new TwigFunction('tabbed_single_column_capsule', cms_hookable(function() {
            return cms_render_tabbed_single_column_capsule();
        }, 'tabbed_single_column_capsule'), ['is_safe' => ['html']]));

        $env->addFunction(new TwigFunction('extras_section_2008', cms_hookable(function() {
            return cms_render_2008_extras_section();
        }, 'extras_section_2008'), ['is_safe' => ['html']]));

        $env->addFunction(new TwigFunction('sidebar_right_2008', cms_hookable(function() {
            return cms_render_2008_sidebar_right();
        }, 'sidebar_right_2008'), ['is_safe' => ['html']]));



        $env->addFunction(new TwigFunction('tab_switching_script', cms_hookable(function() {
            return cms_render_tab_switching_script();
        }, 'tab_switching_script'), ['is_safe' => ['html']]));

        // 2008+ store front home blocks (cms/storefront_home.php); each renders
        // the active theme's layouts/partials/store/<block>.twig. store_home(area)
        // renders an area's sections as laid out in the admin
        // (cms/storefront_home_layout.php).
        require_once __DIR__ . '/storefront_home.php';
        foreach ([
            'store_home'               => 'cms_store_home',
            'store_header'             => 'cms_store_header',
            'store_promo'              => 'cms_store_promo',
            'store_large_capsules'     => 'cms_store_large_capsules',
            'store_small_capsules'     => 'cms_store_small_capsules',
            'store_tabs'               => 'cms_store_tabs',
            'store_spotlight'          => 'cms_store_spotlight',
            'store_daily_deal'         => 'cms_store_daily_deal',
            'store_specials'           => 'cms_store_specials',
            'store_videos'             => 'cms_store_videos',
            'store_demos'              => 'cms_store_demos',
            'store_news'               => 'cms_store_news',
            'store_publisher_catalogs' => 'cms_store_publisher_catalogs',
            'store_community_activity' => 'cms_store_community_activity',
        ] as $tag => $fn) {
            $env->addFunction(new TwigFunction($tag, cms_hookable($fn, $tag), ['is_safe' => ['html']]));
        }
        $env->addFunction(new TwigFunction('store_price_counts', 'cms_store_price_counts'));
        $env->addFunction(new TwigFunction('store_era_end', 'cms_sh_era_end'));
        // Steam installer download (setting steam_install_url, as Get Steam Now uses it).
        $env->addFunction(new TwigFunction('steam_install_url', static function (): string {
            $u = (string)cms_get_setting('steam_install_url', 'download/SteamInstall.exe');
            return preg_match('~^(?:[a-z]+:)?//|^/~i', $u) ? $u : rtrim(cms_base_url(), '/') . '/' . ltrim($u, '/');
        }));

        $env->registerUndefinedFunctionCallback(function (string $name) {
            if (str_starts_with($name, 'random_')) {
                $tag = substr($name, 7);
                return new TwigFunction($name, function () use ($tag) {
                    return cms_random_content($tag);
                }, ['is_safe' => ['html']]);
            }
            if (str_starts_with($name, 'scheduled_')) {
                $tag = substr($name, 10);
                return new TwigFunction($name, function () use ($tag) {
                    return cms_scheduled_content($tag);
                }, ['is_safe' => ['html']]);
            }
            return false;
        });
        // Store the fully configured environment in cache
        $env_cache[$cache_key] = $env;
    }
    
    /** @var FilesystemLoader $loader */
    $loader = $env_cache[$cache_key]->getLoader();
    $loader->setPaths([$tpl_dir]);
    // Allow plugins to interact with the Twig environment before use
    $env_cache[$cache_key] = cms_apply_hooks('twig_environment', $env_cache[$cache_key]);
    return $env_cache[$cache_key];
}

// 2008 Theme Implementation Functions
function cms_render_2008_search_section(): string
{
    return '<div id="global_area_search">
<form action="index.php" id="searchform" method="get" name="searchform">
<input type="hidden" name="area" value="search">
<input id="searchterm" name="term" onblur="SetDefaultSearchText();" onclick="ClearDefaultSearchText();" size="22" type="text" value="enter search term"/>
<img align="top" alt="Steam Search" height="22" onclick="document.searchform.submit();" src="themes/2008/images/btn_search.gif" width="22"/>
</form>
</div>
<script language="JavaScript">
function ClearDefaultSearchText()
{
    var text = document.getElementById( \'searchterm\' ).value;
    if ( text == \'enter search term\' )
    {
        document.getElementById( \'searchterm\' ).value = \'\';
    }
}
function SetDefaultSearchText()
{
    var text = document.getElementById( \'searchterm\' ).value;
    if ( text == \'\' )
    {
        document.getElementById( \'searchterm\' ).value = \'enter search term\';
    }
}
</script>';
}

function cms_render_2008_browse_section(): string
{
    return '<div id="global_area_browse"><h2>Browse Games</h2></div>
<ul id="global_area_browse_list">
<li><a href="index.php?area=search&showall=1">All</a></li>
<li><a href="index.php?area=genre&type=Action">Action</a></li>
<li><a href="index.php?area=genre&type=Adventure">Adventure</a></li>
<li><a href="index.php?area=genre&type=Strategy">Strategy</a></li>
<li><a href="index.php?area=genre&type=RPG">RPG</a></li>
<li><a href="index.php?area=genre&type=Casual">Casual</a></li>
<li><a href="index.php?area=genre&type=Indie">Indie</a></li>
<li><a href="index.php?area=genre&type=Racing">Racing</a></li>
<li><a href="index.php?area=genre&type=Sports">Sports</a></li>
<li><a href="index.php?area=genre&type=Simulation">Simulation</a></li>
</ul>';
}

function cms_render_2008_install_steam_section(): string
{
    return '<div id="global_area_install_steam">
<a href="index.php?area=getsteamnow"><img alt="Get Steam Now" border="0" height="36" src="themes/2008/images/btn_getSteam_english.gif" width="163"/></a>
</div>';
}

function cms_render_2008_freeloads_section(): string
{
    return '<div id="global_area_freeloads"><h2>Free Stuff</h2></div>
<ul id="global_area_freeloads_list">
<li><a href="index.php?area=freestuff&type=demos">Game Demos</a></li>
<li><a href="index.php?area=freestuff&type=videos">Videos/Trailers</a></li>
<li><a href="index.php?area=freestuff&type=mods">Game Mods</a></li>
</ul>';
}

function cms_render_2008_news_section(): string
{
    return '<div id="home_area_news"><h2>Steam News</h2></div>
<ul id="global_area_news_list">
<li><a href="index.php?area=news">All Steam News</a></li>
<li><a href="index.php?area=news&filter=releases">Game Releases</a></li>
</ul>';
}

function cms_render_2008_catalogs_section(): string
{
    // store_apps has a developer column but never had a publisher one, so the
    // original "SELECT DISTINCT publisher FROM store_apps" raised
    // "Unknown column 'publisher' in 'field list'" and took the whole 2008
    // home page down with an uncaught PDOException. The publisher attribution
    // lives in game_details/publishers, reached through games; restrict it to
    // appids the storefront actually carries so the list only offers catalogs
    // that have something behind them.
    $db = cms_get_db();
    $stmt = $db->prepare(
        'SELECT DISTINCT p.name
           FROM store_apps s
           JOIN games g         ON g.app_id = s.appid
           JOIN game_details d  ON d.app_id = g.app_id
           JOIN publishers p    ON p.id     = d.publisher_id
          WHERE p.name <> \'\'
          ORDER BY p.name
          LIMIT 20'
    );
    $stmt->execute();
    $publishers = $stmt->fetchAll(PDO::FETCH_COLUMN);

    // Nothing to show when the catalogue has no publisher attribution yet; a
    // bare heading over an empty list reads as a broken section.
    if (!$publishers) {
        return '';
    }

    $html = '<div id="home_area_catalogs"><h2>Publisher Catalogs</h2></div>
<ul id="global_area_catalogs_list">';

    foreach ($publishers as $publisher) {
        // index.php?area=publisher was never routed anywhere - it fell through
        // to error.php. The storefront search is the catalog view that exists,
        // and it now takes a publisher filter.
        $encoded = urlencode($publisher);
        $html .= '<li><a href="index.php?area=search&amp;publisher=' . $encoded . '">' . htmlspecialchars($publisher) . '</a></li>';
    }

    $html .= '</ul>';
    return $html;
}

function cms_render_2008_steam_info_section(): string
{
    return '<div id="home_area_steam">
<img alt="Get Steam Now" src="themes/2008/images/col_left_logo_steam.jpg"/>
<p>Join Steam for free and get games delivered straight to your desktop with automatic updates and a massive gaming community.</p>
<br/>
<a class="btn_blue" href="index.php?area=about">More about Steam</a>
</div>';
}

function cms_render_2008_large_capsule(): string
{
    return '<div id="capsule_large_content">
<p>Large capsule content will be displayed here with Flash or HTML5 content</p>
</div>';
}

function cms_render_2008_small_capsules(): string
{
    $db = cms_get_db();
    $stmt = $db->prepare("SELECT * FROM store_apps ORDER BY release_date DESC LIMIT 2");
    $stmt->execute();
    $apps = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $html = '';
    foreach ($apps as $app) {
        $price = number_format((float)$app['price'], 2);
        $name = htmlspecialchars($app['name']);
        $appid = (int)$app['appid'];
        
        $html .= '<div class="home_area_capsule_sm">
<a href="index.php?area=app&id=' . $appid . '">
<img alt="' . $name . '" border="0" src="themes/2008/images/capsules/capsule_231x87_default.jpg">
<h5>$' . $price . '</h5>
<h4> </h4>
</img></a>
</div>';
    }
    
    return $html;
}

function cms_render_tabbed_single_column_capsule(): string
{
    $db = cms_get_db();
    
    // Get tabbed capsule data
    $stmt = $db->prepare("SELECT * FROM tabbed_capsules ORDER BY tab_order");
    $stmt->execute();
    $tabs = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if (empty($tabs)) {
        // Default tabs if none exist
        $tabs = [
            ['id' => 1, 'tab_name' => 'New releases', 'tab_order' => 1],
            ['id' => 2, 'tab_name' => 'Top Sellers', 'tab_order' => 2],
            ['id' => 3, 'tab_name' => 'Top Rated', 'tab_order' => 3],
            ['id' => 4, 'tab_name' => 'Coming soon', 'tab_order' => 4]
        ];
    }
    
    $html = '<div>
<ul id="main_tab_list">';
    
    foreach ($tabs as $i => $tab) {
        $active = $i === 0 ? 'main_tab_on' : 'main_tab_off';
        $tabId = $tab['id'] ?? ($i + 1);
        $tabName = htmlspecialchars($tab['tab_name'] ?? 'Tab ' . ($i + 1));
        
        $html .= '<li class="' . $active . '" id="tab_' . $tabId . '_li"><a class="tab_link" href="javascript:SelectTab(' . $tabId . ');" id="tab_' . $tabId . '">' . $tabName . '</a></li>';
    }
    
    $html .= '</ul>
</div>
<br clear="all"/>
<div class="global_area_tabs_ctn_norm" id="global_area_tabs_ctn">
<div></div>';
    
    // Add tab content
    foreach ($tabs as $i => $tab) {
        $tabId = $tab['id'] ?? ($i + 1);
        $display = $i === 0 ? '' : 'style="display: none;"';
        
        $html .= '<div id="tab_' . $tabId . '_content" ' . $display . '>';
        $html .= cms_render_tab_games($tabId);
        $html .= '</div>';
    }
    
    $html .= '</div>';
    return $html;
}

function cms_render_tab_games(int $tabId): string
{
    $db = cms_get_db();
    $stmt = $db->prepare("SELECT tg.*, a.name, a.price, a.release_date FROM tabbed_capsule_games tg 
                         LEFT JOIN store_apps a ON a.appid = tg.appid 
                         WHERE tg.tab_id = ? ORDER BY tg.game_order LIMIT 10");
    $stmt->execute([$tabId]);
    $games = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if (empty($games)) {
        // Default sample games
        $stmt = $db->prepare("SELECT * FROM store_apps ORDER BY RAND() LIMIT 10");
        $stmt->execute();
        $games = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    $html = '';
    foreach ($games as $game) {
        $name = htmlspecialchars($game['name']);
        $price = number_format((float)$game['price'], 2);
        $appid = (int)$game['appid'];
        $releaseDate = $game['release_date'] ? date('M j, Y', strtotime($game['release_date'])) : '';
        
        $html .= '<div class="global_area_tabs_item" onclick="location.href=\'index.php?area=app&id=' . $appid . '\';">
<div class="global_area_tabs_item_img"><img alt="Buy ' . $name . '" height="45" src="themes/2008/images/capsules/capsule_sm_120_default.jpg" width="120"/></div>
<div class="global_area_tabs_item_txt"><h3>' . $name . '</h3>' . ($releaseDate ? 'Released: ' . $releaseDate : '') . '</div>
<div class="global_area_tabs_item_rating"></div>
<div class="global_area_tabs_item_price">$' . $price . '</div>
<br clear="all"/>
</div>';
    }
    
    return $html;
}

function cms_render_2008_extras_section(): string
{
    return '<div class="home_area_extras_header"><h2>Gifting on Steam</h2></div>
<div class="home_area_extras_bg">
<a href="index.php?area=support&topic=gifts" target="_blank"><img align="left" alt="Gifting on Steam" border="0" height="65" src="themes/2008/images/home_area_extras_gifts.jpg" width="113"/></a>
<a href="index.php?area=support&topic=gifts" target="_blank">Give the gift of game</a><br/>
Gift purchasing is available on Steam. Simply indicate your purchase is a gift during checkout, write a little gift message for your friend, and we\'ll do the rest.
</div>
<div class="home_area_extras_header"><h2>Merchandise</h2></div>
<div class="home_area_extras_bg">
<a href="http://store.valvesoftware.com" target="_blank"><img align="left" alt="Merchandise" border="0" height="65" src="themes/2008/images/home_area_extras_merch.jpg" width="113"/></a>
<a href="http://store.valvesoftware.com" target="_blank">Valve store </a><img align="bottom" border="0" src="themes/2008/images/ico/iconExternalLink.gif"/><br/>
Open 24/7, The Valve Store is your source for swagalicious apparel, posters, books, and collectibles for all your favorite Valve games.
</div>';
}

function cms_render_2008_sidebar_right(): string
{
    $db = cms_get_db();
    
    // Get recent news
    $stmt = $db->prepare("SELECT id, title FROM news WHERE status IN ('published', 'final') ORDER BY publish_at DESC LIMIT 8");
    $stmt->execute();
    $news = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $html = '<div id="home_area_steam_news">
<h2>Steam News</h2>
<ul id="home_area_news_list">';
    
    foreach ($news as $article) {
        $title = htmlspecialchars($article['title']);
        $id = (int)$article['id'];
        $html .= '<li><a href="index.php?area=news&id=' . $id . '">' . $title . '</a></li>';
    }
    
    $html .= '</ul>
<br/>
<a class="btn_blue" href="index.php?area=news">View all news</a>
</div>
<div id="home_area_videos">
<div id="home_area_videos_banner"> </div>
<h2>Videos/Trailers</h2>
<ul id="home_area_videos_list">';
    
    // Add sample video links
    $html .= '<li><a href="index.php?area=video&id=1">Sample Video 1</a></li>
<li><a href="index.php?area=video&id=2">Sample Video 2</a></li>
<li><a href="index.php?area=video&id=3">Sample Video 3</a></li>';
    
    $html .= '</ul>
<br/>
<a class="btn_blue" href="index.php?area=freestuff&type=videos">Browse all videos</a>
</div>
<div id="home_area_demos">
<div id="home_area_demos_banner"> </div>
<h2>Demos</h2>
<ul id="home_area_demos_list">';
    
    // Add sample demo links
    $html .= '<li><a href="index.php?area=demo&id=1">Sample Demo 1</a></li>
<li><a href="index.php?area=demo&id=2">Sample Demo 2</a></li>
<li><a href="index.php?area=demo&id=3">Sample Demo 3</a></li>';
    
    $html .= '</ul>
<br/>
<a class="btn_blue" href="index.php?area=freestuff&type=demos">Browse all demos</a>
</div>';
    
    return $html;
}

function cms_render_tab_switching_script(): string
{
    return 'function SelectTab( selected )
{
    // set tab
    document.getElementById( \'tab_1_li\' ).className = \'main_tab_off\';
    document.getElementById( \'tab_2_li\' ).className = \'main_tab_off\';
    document.getElementById( \'tab_3_li\' ).className = \'main_tab_off\';
    document.getElementById( \'tab_4_li\' ).className = \'main_tab_off\';
    document.getElementById( \'tab_\'+selected+\'_li\' ).className = \'main_tab_on\';

    // set content area
    document.getElementById( \'tab_1_content\' ).style.display = \'none\';
    document.getElementById( \'tab_2_content\' ).style.display = \'none\';
    document.getElementById( \'tab_3_content\' ).style.display = \'none\';
    document.getElementById( \'tab_4_content\' ).style.display = \'none\';
    document.getElementById( \'tab_\'+selected+\'_content\' ).style.display = \'\';
}';
}

function cms_render_string(string $html, array $vars, string $tpl_dir): string
{
    $hook = ['type' => 'string', 'template' => $html, 'vars' => $vars, 'path' => null];
    $hook = cms_apply_hooks('template_pre_render', $hook);
    $html = str_ireplace('{BASE}', '{{ BASE }}', $hook['template']);
    $env  = cms_twig_env($tpl_dir);
    $out  = $env->createTemplate($html)->render($hook['vars']);
    return cms_apply_hooks('template_post_render', $out);
}

/** Whether a layout belongs to the admin panel (themes/{x}_admin/...). */
function cms_is_admin_layout(string $path): bool
{
    return (bool)preg_match('~/themes/[^/]+_admin/~', $path);
}

/**
 * A finished page body, for its layout to print as it is: all of the admin panel's,
 * and those that public pages hand over with 'content_is_html' => true.
 *
 * It is not a template: it holds what members and visitors wrote, which would run
 * as code, and every compiled string stays as a file in cache/twig. Plugins still
 * get it through the same hooks as cms_render_string().
 *
 * Any public page that puts such text (or a value of the request) into its body has
 * to set content_is_html, or hand the text over as a variable of the template.
 */
function cms_admin_page_content(string $html, array $vars): string
{
    cms_load_plugins(CMS_PLUGIN_TYPE_TEMPLATE);     // cms_twig_env() does it too, but only for the layout
    $hook = cms_apply_hooks('template_pre_render', ['type' => 'string', 'template' => $html, 'vars' => $vars, 'path' => null]);
    return cms_apply_hooks('template_post_render', $hook['template']);
}

function cms_cache_last_modified(string $path, string $theme): int
{
    $key = 'cms_last_mod|' . $theme . '|' . $path;
    static $manifest;
    static $localCache = [];
    if (isset($localCache[$key])) {
        return $localCache[$key];
    }
    if ($manifest === null) {
        $file = __DIR__ . '/cache/manifest.json';
        $manifest = cms_is_file($file) ? json_decode(file_get_contents($file), true) : [];
    }

    $times = [];
    if (isset($manifest[$theme]) && is_array($manifest[$theme])) {
        $times = array_map('intval', $manifest[$theme]);
    }

    if (cms_is_file($path)) {
        $times[] = cms_filemtime($path);
    }

    $cssFile = cms_get_theme_css($theme);
    $cssPath = dirname(__DIR__) . "/themes/$theme/" . ltrim($cssFile, '/');
    if (cms_is_file($cssPath)) {
        $times[] = cms_filemtime($cssPath);
    }

    $last = $times ? max($times) : 0;
    $localCache[$key] = $last;
    return $last;
}

function cms_process_all_assets(string $html, array $vars, string $theme, string $base_url): string
{
    static $assetCache = [];
    $cssFile = cms_get_theme_css($theme);
    $cssDir  = trim(dirname($cssFile), '/');
    if ($cssDir === '.') {
        $cssDir = '';
    }
    // Storefront pages ship their own css/ directory with storefront-specific
    // rules (menu_item, menu_spacer, browse_link, etc.) that don't exist in
    // the theme-root css/ directory. Prefer it when it actually has the file.
    if (($vars['theme_subdir'] ?? '') === 'storefront'
        && ($vars['theme_css_scope'] ?? 'storefront') !== 'root') {
        $storefrontCssDir = dirname(__DIR__)."/themes/$theme/storefront/css";
        if (cms_is_file($storefrontCssDir.'/storefront.css')) {
            $cssDir = 'storefront/css';
        }
    }

    $isStorefront = ($vars['theme_subdir'] ?? '') === 'storefront';

    $pattern = '/(?:(?<attr>(?<![.\w])(?:src|href|background)=)(["\'])(?<path>[^"\']+)\2|url\((["\']?)(?<urlpath>[^)"\']+)\4\)|newImage\((["\'])(?<imgpath>[^"\']+)\6\))/i';

    $html = preg_replace_callback($pattern, function ($m) use ($vars, $cssDir, $base_url, $theme, $isStorefront, &$assetCache) {
        if (!empty($m['attr'])) {
            $path     = $m['path'];
            // storefront and site pages resolve the same name differently
            $cacheKey = $theme . '|' . ($isStorefront ? 'sf|' : '') . $path;
            if (isset($assetCache[$cacheKey])) {
                return $m['attr'] . '"' . $assetCache[$cacheKey] . '"';
            }
            if (preg_match('~^(?:https?:)?//|^/~', $path)) {
                return $m['attr'] . '"' . ($assetCache[$cacheKey] = $path) . '"';
            }
            if (preg_match('~^/?themes/~i', $path)) {
                return $m['attr'] . '"' . ($assetCache[$cacheKey] = $path) . '"';
            }
            $p      = parse_url($path, PHP_URL_PATH) ?? '';
            $ext    = strtolower(pathinfo($p, PATHINFO_EXTENSION));
            $assets = ['css', 'js', 'png', 'jpg', 'jpeg', 'gif', 'svg', 'ico', 'webp'];
            if (!in_array($ext, $assets, true)) {

                return $m['attr'] . '"' . ($assetCache[$cacheKey] = $path) . '"';
            }
            $dir = '';
            if ($ext === 'css') {
                if (str_starts_with($path, './')) {
                    $path = ltrim(substr($path, 2), '/');
                    $base = rtrim($base_url, '/') . '/';
                    return $m['attr'] . '"' . ($assetCache[$cacheKey] = $base . $path) . '"';
                }
                $dir  = $cssDir;
                $path = basename($path);
                if ($isStorefront) {
                    // Probe the theme's storefront folder for this stylesheet
                    // (css/ or its root, as the 2004/2005 folders keep it)
                    // instead of assuming storefront/css/ holds every sheet:
                    // a miss there used to come back as
                    // storefront/storefront/css/<name> and 404.
                    $rel = cms_storefront_css_path($theme, $path, ($vars['theme_css_scope'] ?? 'storefront') === 'root');
                    if ($rel === null) {
                        $prefix = rtrim($base_url, '/') . '/';
                        return $m['attr'] . '"' . ($assetCache[$cacheKey] = $prefix . "themes/$theme/storefront/css/$path") . '"';
                    }
                    $path = cms_rewrite_css_file($theme, $rel, $vars['THEME_URL'], $base_url);
                    return $m['attr'] . '"' . ($assetCache[$cacheKey] = $path) . '"';
                }
                $rel = ($dir ? $dir . '/' : '') . $path;
                if (!cms_is_file(dirname(__DIR__) . "/themes/$theme/$rel")
                    && cms_is_file(dirname(__DIR__) . "/themes/$theme/storefront/css/$path")) {
                    // 2007 keeps styles_content.css only in storefront/css/
                    $rel = 'storefront/css/' . $path;
                }
                $path = cms_rewrite_css_file($theme, $rel, $vars['THEME_URL'], $base_url);
                return $m['attr'] . '"' . ($assetCache[$cacheKey] = $path) . '"';
            }
            if ($ext === 'js') {
                $dir = 'js';
            } else {
                $clean = ltrim($path, './');
                if (stripos($clean, 'storefront/') === 0) {
                    $clean = substr($clean, 11);
                }
                if (stripos($clean, 'images/') === 0) {
                    $clean = substr($clean, 7);
                }
                if (str_starts_with($clean, 'capsules/')) {
                    $base = rtrim($base_url, '/') . '/';
                    return $m['attr'] . '"' . ($assetCache[$cacheKey] = $base . 'storefront/images/' . $clean) . '"';
                }
                $path = preg_replace('~^(?:img|images)/~i', '', $clean);
                $path = preg_replace('~^storefront/~', '', $path);
                $path = ltrim($path, '/');
                $url  = cms_resolve_image($path, $theme, $vars['THEME_URL'], $base_url);
                return $m['attr'] . '"' . ($assetCache[$cacheKey] = $url) . '"';
            }
            if ($dir !== '' && !preg_match('~^(css|js|images)/~', $path)) {
                $path = $dir . '/' . $path;
            }
            if ($ext === 'js') {
                // THEME_URL is the storefront subdirectory on storefront pages,
                // but only some themes ship a storefront copy of a script, so
                // emitting that path unconditionally 404s for the rest. Fall back
                // to the theme root and then to the shared includes/js/ set.
                $root = dirname(__DIR__) . '/';
                $sub  = ($vars['theme_subdir'] ?? '') === 'storefront' ? 'storefront/' : '';
                foreach (array_filter([
                    $sub ? "themes/$theme/$sub$path" : '',
                    // archived markup also says site/javascript.js (or
                    // site\javascript.js); the storefront folder keeps these
                    // flat in js/, and pop.js at its root in 2004/2005
                    $sub ? "themes/$theme/{$sub}js/" . basename(str_replace('\\', '/', $path)) : '',
                    $sub ? "themes/$theme/$sub" . basename(str_replace('\\', '/', $path)) : '',
                    "themes/$theme/$path",
                    // some themes keep the only copy (pop.js) in storefront/
                    "themes/$theme/storefront/$path",
                    "themes/$theme/storefront/" . basename($path),
                    'includes/' . $path,
                    basename($path) === 'pop.js' ? 'pop.js' : '',
                ]) as $candidate) {
                    if (cms_is_file($root . $candidate)) {
                        $prefix = rtrim($base_url, '/') . '/';
                        return $m['attr'] . '"' . ($assetCache[$cacheKey] = $prefix . $candidate) . '"';
                    }
                }
            }
            return $m['attr'] . '"' . ($assetCache[$cacheKey] = $vars['THEME_URL'] . '/' . $path) . '"';
        }
        if (isset($m['urlpath']) && $m['urlpath'] !== '') {
            $path = $m['urlpath'];
            if (preg_match('~^(?:https?:)?//|^/~', $path)) {
                return $m[0];
            }
            if (preg_match('~^/?themes/~i', $path)) {
                return 'url(' . $m[4] . $path . $m[4] . ')';
            }
            $p      = parse_url($path, PHP_URL_PATH) ?? '';
            $ext    = strtolower(pathinfo($p, PATHINFO_EXTENSION));
            $assets = ['css', 'js', 'png', 'jpg', 'jpeg', 'gif', 'svg', 'ico', 'webp'];
            if (!in_array($ext, $assets, true)) {
                return 'url(' . $m[4] . $path . $m[4] . ')';
            }
            $dir = '';
            if ($ext === 'css') {
                if (str_starts_with($path, './')) {
                    $path = ltrim(substr($path, 2), '/');
                    $base = rtrim($base_url, '/') . '/';
                    return 'url(' . $m[4] . $base . $path . $m[4] . ')';
                }
                $dir  = $cssDir;
                $path = basename($path);
            } elseif ($ext === 'js') {
                $dir = 'js';
            } else {
                $clean = ltrim($path, './');
                if (stripos($clean, 'storefront/') === 0) {
                    $clean = substr($clean, 11);
                }
                if (stripos($clean, 'images/') === 0) {
                    $clean = substr($clean, 7);
                }
                if (str_starts_with($clean, 'capsules/')) {
                    $base = rtrim($base_url, '/') . '/';
                    return 'url(' . $m[4] . $base . 'storefront/images/' . $clean . $m[4] . ')';
                }
                $path = ltrim($clean, '/');
                $url  = cms_resolve_image($path, $theme, $vars['THEME_URL'], $base_url);
                return 'url(' . $m[4] . $url . $m[4] . ')';
            }
            if ($dir !== '' && !preg_match('~^(css|js|images)/~', $path)) {
                $path = $dir . '/' . $path;
            }
            return 'url(' . $m[4] . $vars['THEME_URL'] . '/' . $path . $m[4] . ')';
        }
        $path = $m['imgpath'];
        if (preg_match('~^(?:https?:)?//|^/~', $path)) {
            return $m[0];
        }
        if (preg_match('~^/?themes/~i', $path)) {
            return 'newImage(' . $m[6] . $path . $m[6] . ')';
        }
        $p      = parse_url($path, PHP_URL_PATH) ?? '';
        $ext    = strtolower(pathinfo($p, PATHINFO_EXTENSION));
        $images = ['png', 'jpg', 'jpeg', 'gif', 'svg', 'ico', 'webp'];
        if (!in_array($ext, $images, true)) {
            return $m[0];
        }
        $clean = ltrim($path, './');
        if (stripos($clean, 'storefront/') === 0) {
            $clean = substr($clean, 11);
        }
        if (stripos($clean, 'images/') === 0) {
            $clean = substr($clean, 7);
        }
        if (str_starts_with($clean, 'capsules/')) {
            $base = rtrim($base_url, '/') . '/';
            return 'newImage(' . $m[6] . $base . 'storefront/images/' . $clean . $m[6] . ')';
        }
        $path = preg_replace('~^(?:img|images)/~i', '', $clean);
        $path = preg_replace('~^storefront/~', '', $path);
        $path = ltrim($path, '/');
        $url  = cms_resolve_image($path, $theme, $vars['THEME_URL'], $base_url);
        return 'newImage(' . $m[6] . $url . $m[6] . ')';
    }, $html);

    // Storefront pages also carry URLs the pass above leaves alone because
    // they arrive already resolved: the header/footer partials and Twig
    // helpers write root-absolute themes/<theme>/images/... paths, layouts
    // name the root storefront/ and images/storefront/ copies, and 2007's
    // free.twig points at themes/2006_v2/storefront/. Swap each one for the
    // active theme's storefront copy when that copy exists.
    if ($isStorefront) {
        $html = cms_storefront_prefer_theme_assets($html, $theme, $base_url);
    }
    return $html;
}

/**
 * Theme-relative path (as cms_rewrite_css_file() takes it) of the stylesheet
 * $name for a storefront page, or null when the theme has no copy. The
 * storefront folder wins - css/ in 2006+, its root in 2004/2005 - unless the
 * page asked for the theme-root sheet ($rootFirst, search.php's
 * theme_css_scope=root), in which case the storefront copy is the fallback.
 */
function cms_storefront_css_path(string $theme, string $name, bool $rootFirst = false): ?string
{
    $name       = basename($name);
    $storefront = ["storefront/css/$name", "storefront/$name"];
    $site       = ["css/$name", $name];
    $dir        = dirname(__DIR__) . "/themes/$theme/";
    foreach ($rootFirst ? array_merge($site, $storefront) : array_merge($storefront, $site) as $rel) {
        if (cms_is_file($dir . $rel)) {
            return $rel;
        }
    }
    return null;
}

/**
 * For the hand-written 2004 in-client store pages (storefront/packs.php,
 * games.php, 3rdparty.php) that print HTML without the template engine:
 * buffer the page and send it through cms_storefront_prefer_theme_assets(),
 * so their storefront.css, /pop.js and /storefront/images/... references
 * load from the active theme's storefront folder.
 */
function cms_storefront_raw_page_begin(): void
{
    $theme = cms_get_current_theme();
    $base  = cms_base_url();
    require_once __DIR__ . '/holiday.php';
    ob_start(static fn(string $html): string => cms_holiday_inject(
        cms_storefront_prefer_theme_assets($html, $theme, $base, 'storefront/'),
        $theme
    ));
}

/**
 * Webroot-relative paths at which the active theme's storefront folder would
 * hold its own copy of the asset at webroot-relative $path, most specific
 * first. Empty when $path already is in that folder or has no counterpart.
 */
function cms_storefront_asset_candidates(string $path, string $theme): array
{
    $sf   = "themes/$theme/storefront/";
    $name = basename($path);
    $out  = [];
    if (preg_match('~^themes/([^/]+)/storefront/(.+)$~i', $path, $m)) {
        if ($m[1] === $theme) {
            return [];
        }
        $out[] = $sf . $m[2];                       // another theme's storefront copy
    } elseif (preg_match('~^themes/[^/]+/(.+)$~i', $path, $m)) {
        $out[] = $sf . $m[1];                       // themes/<t>/images/x -> storefront/images/x
        if (preg_match('~^(?:images|img)/(.+)$~i', $m[1], $n)) {
            $out[] = $sf . 'images/' . $n[1];
            $out[] = $sf . 'images/img/' . $n[1];   // 2005_v1 nests img/ under images/
            $out[] = $sf . 'img/' . $n[1];
        }
    } elseif (preg_match('~^storefront/(.+)$~i', $path, $m)) {
        $out[] = $sf . $m[1];                       // the shared root storefront/ copies
    } elseif (preg_match('~^images/storefront/(.+)$~i', $path, $m)) {
        $out[] = $sf . 'images/' . $m[1];
    } elseif (preg_match('~^images/icons/(.+)$~i', $path, $m)) {
        $out[] = $sf . 'images/ico/' . $m[1];       // markup says ico/<name>
        $out[] = $sf . 'images/icons/' . $m[1];
    } elseif (preg_match('~^images/(.+)$~i', $path, $m)) {
        $out[] = $sf . 'images/' . $m[1];
    } elseif (preg_match('~^includes/(js|css)/(.+)$~i', $path, $m)) {
        $out[] = $sf . strtolower($m[1]) . '/' . $m[2];
    } elseif (preg_match('~^(?:img|gfx|backcatalog|minimum_req)/~i', $path)) {
        $out[] = $sf . $path;
    } elseif (strpos($path, '/') === false) {
        $out[] = $sf . $path;                       // pop.js, storefront.css
    } else {
        // Anything else (css/<name> from a "./" root-forced stylesheet, the
        // archive mirrors, ...) was placed there on purpose: leave it.
        return [];
    }
    $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));
    if ($ext === 'css' || $ext === 'js') {
        $out[] = $sf . $ext . '/' . $name;
        $out[] = $sf . $name;
    }
    return array_values(array_unique($out));
}

/**
 * The active theme's storefront copy of the asset at webroot-relative $path,
 * as a webroot-relative path, or null when the theme does not ship one.
 * Results go through the persistent asset manifest like cms_resolve_image().
 */
function cms_storefront_theme_asset(string $path, string $theme): ?string
{
    static $memo = [];
    $key = 'sf|' . $path;
    if (array_key_exists($theme . '|' . $key, $memo)) {
        return $memo[$theme . '|' . $key];
    }
    $hit = cms_asset_cache_get($theme, $key);
    if ($hit === null) {
        $hit  = '';
        $root = dirname(__DIR__) . '/';
        foreach (cms_storefront_asset_candidates($path, $theme) as $candidate) {
            if (cms_is_file($root . $candidate)) {
                $hit = $candidate;
                break;
            }
        }
        cms_asset_cache_set($theme, $key, $hit);
    }
    return $memo[$theme . '|' . $key] = ($hit === '' ? null : $hit);
}

/**
 * Point every local asset URL in a storefront page at the active theme's
 * storefront folder (themes/<theme>/storefront/...) where it has a copy;
 * anything it lacks keeps its resolved fallback URL. $relativeTo is the
 * webroot-relative folder bare relative URLs are relative to ('storefront/'
 * for the raw 2004 in-client pages); by default only URLs that name a
 * themes/, storefront/, images/ or includes/ path are considered.
 */
function cms_storefront_prefer_theme_assets(string $html, string $theme, string $base_url, string $relativeTo = ''): string
{
    if ($theme === '' || !is_dir(dirname(__DIR__) . "/themes/$theme/storefront")) {
        return $html;
    }
    $base   = rtrim($base_url, '/');
    $assets = ['css', 'js', 'png', 'jpg', 'jpeg', 'gif', 'svg', 'ico', 'webp'];
    $map    = function (string $url) use ($theme, $base, $assets, $relativeTo): ?string {
        if ($url === '' || preg_match('~^(?:[a-z][a-z0-9+.-]*:|//|#)~i', $url)) {
            return null;
        }
        $suffix = '';
        if (preg_match('~^([^?#]*)([?#].*)$~', $url, $m)) {
            [$url, $suffix] = [$m[1], $m[2]];
        }
        if (!in_array(strtolower(pathinfo($url, PATHINFO_EXTENSION)), $assets, true)) {
            return null;
        }
        if ($base !== '' && stripos($url, $base . '/') === 0) {
            $path = substr($url, strlen($base) + 1);
        } elseif ($url[0] === '/') {
            $path = ltrim($url, '/');
        } elseif (preg_match('~^(?:themes|storefront|images|includes)/~i', $url)) {
            $path = $url;
        } elseif ($relativeTo !== '') {
            $path = rtrim($relativeTo, '/') . '/' . preg_replace('~^\./~', '', $url);
        } else {
            return null;
        }
        $hit = cms_storefront_theme_asset($path, $theme);
        return $hit === null ? null : $base . '/' . $hit . $suffix;
    };
    return preg_replace_callback(
        '/((?<![.\w])(?:src|href|background)=)(["\'])([^"\']+)\2|(url\(\s*)(["\']?)([^)"\']+)\5(\s*\))|(newImage\()(["\'])([^"\']+)\9(\))/i',
        function ($m) use ($map) {
            if ($m[1] !== '') {
                $new = $map($m[3]);
                return $new === null ? $m[0] : $m[1] . $m[2] . $new . $m[2];
            }
            if (($m[4] ?? '') !== '') {
                $new = $map(trim($m[6]));
                return $new === null ? $m[0] : $m[4] . $m[5] . $new . $m[5] . $m[7];
            }
            $new = $map($m[10]);
            return $new === null ? $m[0] : $m[8] . $m[9] . $new . $m[9] . $m[11];
        },
        $html
    ) ?? $html;
}

/**
 * Point every stats/status link in a rendered page at the era-correct URL
 * (see cms_stats_page_url): status/status.html before 2006_v2,
 * index.php?area=stats for 2006_v2 - 2007_v2, /stats/ from 2008 on.
 * Archived markup uses all of these spellings (relative, root-relative, and
 * absolute steampowered.com addresses), so normalise them in one place.
 */
function cms_rewrite_stats_links(string $html, string $theme): string
{
    if (cms_theme_era_rank($theme) === null) {
        return $html;
    }
    $url  = cms_stats_url($theme);
    $root = preg_quote(cms_root_path(), '~');
    $pattern = '~(\bhref=)(["\'])(?:https?://(?:www\.)?steampowered\.com)?(?:' . $root . ')?(?:/v)?/?'
             . '(?:status/status\.html|index\.php\?area=stat(?:s|us)|status\.php|stats/?)\2~i';
    return preg_replace($pattern, '$1$2' . $url . '$2', $html) ?? $html;
}

/**
 * Last pass over a public page before it is sent. Runs after the template
 * cache so per-visitor markup (the admin link) is never stored in it.
 */
/**
 * Sign-in link and cart of the 2009+ store header, per visitor (the templates
 * always print them for somebody who is not signed in and has an empty cart).
 */
function cms_store_visitor_html(string $html, string $theme): string
{
    $rank = cms_theme_era_rank($theme) ?? 0;
    if ($rank < 20090 || strpos($html, 'area=login') === false) {
        return $html;
    }
    $root = cms_root_path();
    $user = null;
    $count = 0;
    if (isset($_COOKIE['steamLogin']) || isset($_COOKIE['shoppingCartGID'])) {
        try {
            require_once __DIR__ . '/steam_store.php';
            $user = steam_user();
            $count = steam_cart_count();
        } catch (Throwable $e) {
            error_log('store header: ' . $e->getMessage());     // the page itself does not need them
        }
    }
    $login = '~<a((?: class="[^"]*")?) href="[^"]*index\.php\?area=login">(login)</a>~i';
    if ($user) {
        $name = htmlspecialchars($user['name']);
        $token = steam_store_token();
        $html = preg_replace($login, '<a$1 href="' . $root . '/account/">' . $name . '</a>&nbsp;|&nbsp;<a$1 href="' . $root . '/logout/?t=' . $token . '">'
            . ($rank < 20110 ? 'Logout' : 'logout') . '</a>', $html, 1) ?? $html;
    } else {
        $html = preg_replace($login, '<a$1 href="' . $root . '/login/">$2</a>', $html) ?? $html;
        $html = str_replace('href="index.php?area=login"', 'href="' . $root . '/login/"', $html);
    }
    $html = str_replace('href="index.php?area=cart"', 'href="' . $root . '/cart/"', $html);
    if ($count > 0) {
        $button = '<div class="store_header_btn_green store_header_btn" id="store_header_cart_btn"><div class="store_header_btn_caps store_header_btn_leftcap"></div>'
            . '<div class="store_header_btn_caps store_header_btn_rightcap"></div><a id="cart_link" class="store_header_btn_content" href="' . $root . '/cart/">Cart (<span id="cart_item_count_value">'
            . $count . '</span>)</a></div>';
        if ($rank < 20100) {
            $html = str_replace('<div id="cart_status_data"></div>', '<div id="cart_status_data"><a href="' . $root . '/cart/">Cart (' . $count . ')</a></div>', $html);
        } elseif (strpos($html, 'id="store_header_cart_btn"') !== false) {
            $html = str_replace(['id="store_header_cart_btn" style="display: none;"', '<span id="cart_item_count_value">0</span>'],
                ['id="store_header_cart_btn"', '<span id="cart_item_count_value">' . $count . '</span>'], $html);
        } else {
            $html = preg_replace('~(<div id="cart_status_data">)~', '$1' . $button, $html, 1) ?? $html;
        }
    }
    return $html;
}

function cms_finalize_public_html(string $html, string $theme): string
{
    $html = cms_rewrite_stats_links($html, $theme);
    require_once __DIR__ . '/contact_emails.php';
    $html = cms_contact_replace($html);
    $html = cms_store_visitor_html($html, $theme);
    $root = cms_root_path();

    // Content copied from the period site (custom pages, FAQ bodies, news)
    // links root-absolute: href="/?area=...", src="/img/...", href="/forums/".
    // When the CMS is mounted in a sub-folder (/2004_cms/) those escape it, so
    // anchor them to the mount point. Already-anchored and protocol-relative
    // (//host/...) URLs are left alone.
    if ($root !== '' && $root !== '/') {
        $q = preg_quote($root, '~');
        $html = preg_replace(
            '~(\b(?:href|src|action|background)\s*=\s*["\'])/(?!/)(?!' . ltrim($q, '/') . '(?:/|["\'?#]))~i',
            '$1' . $root . '/',
            $html
        ) ?? $html;
        $html = preg_replace(
            '~(url\(\s*["\']?)/(?!/)(?!' . ltrim($q, '/') . '/)~i',
            '$1' . $root . '/',
            $html
        ) ?? $html;
    }

    // status/... and stats/... addresses (status.html, survey.html, ep1/,
    // stats/csmarket/, ...) are served by index.php through rewrites, so the
    // browser resolves the page's relative links against that folder. Anchor
    // them back to the CMS root.
    // The same holds for every other historic sub-folder address that the
    // root .htaccess serves in place (support/HTML/..., eula/..., ...): any
    // request whose folder differs from the folder of the script answering it.
    $reqPath = parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH) ?: '';
    $reqDir = substr($reqPath, 0, strrpos($reqPath, '/') + 1);
    $scriptDir = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/')), '/') . '/';
    $rewrittenDir = $reqDir !== '' && strcasecmp(rawurldecode($reqDir), $scriptDir) !== 0
        && strcasecmp($scriptDir, $root . '/') === 0;
    if ((preg_match('~/(?:status|stats)/~i', $reqPath) || $rewrittenDir) && stripos($html, '<base ') === false) {
        $base = '<base href="' . htmlspecialchars($root . '/') . '">';
        $count = 0;
        $html = preg_replace('~<head\b[^>]*>~i', '$0' . $base, $html, 1, $count);
        if (!$count) {
            $html = $base . $html;
        }
    }

    // December snow/holiday style (Admin > Theme) for themes that ship one.
    require_once __DIR__ . '/holiday.php';
    $html = cms_holiday_inject($html, $theme);

    // Admin link (header, top right) and the tiny key (footer, bottom left)
    // on 2003_v1 and later themes.
    $rank = cms_theme_era_rank($theme);
    if ($rank === null || $rank < 20031) {
        return $html;
    }
    require_once __DIR__ . '/admin_session_probe.php';
    $adminUrl = htmlspecialchars($root . '/cms/admin/index.php');
    $isAdmin  = cms_request_admin_id() !== null;

    // Everything here also has to run in the browsers of the oldest themes
    // (IE5.5/6, Netscape 7, Firefox 1): ES3 only, no querySelectorAll /
    // addEventListener / pageXOffset without a fallback, and a glyph that
    // fonts of that time have (U+2022 is in WGL4; an emoji draws as a box).
    $markup = '<a id="cms-admin-key" href="' . $adminUrl . '" title="Admin" '
            . 'style="position:absolute;left:2px;top:0;z-index:2147483000;font:7px/1 Arial,sans-serif;'
            . 'color:#8a9580;opacity:.35;filter:alpha(opacity=35);text-decoration:none;border:0;padding:0;margin:0;'
            . 'background:none;visibility:hidden;" '
            . 'onmouseover="this.style.opacity=1;this.style.filter=\'\'" '
            . 'onmouseout="this.style.opacity=.35;this.style.filter=\'alpha(opacity=35)\'">&#8226;</a>';
    if ($isAdmin) {
        $markup .= '<a id="cms-admin-link" href="' . $adminUrl . '" '
                 . 'style="position:absolute;right:8px;top:4px;z-index:2147483000;'
                 . 'font:bold 11px/1 Verdana,Arial,sans-serif;color:#fff;background:#4c5844;'
                 . 'border:1px solid #8a9580;padding:3px 7px;text-decoration:none;letter-spacing:0;'
                 . 'visibility:hidden;">Admin</a>';
    }
    $markup .= <<<'JS'
<script type="text/javascript">
(function () {
    // "#id" or ".class" only - no selector engine in the old browsers.
    function find(sel) {
        if (sel.charAt(0) === '#') {
            var one = document.getElementById(sel.substring(1));
            return one ? [one] : [];
        }
        var cls = ' ' + sel.substring(1) + ' ', out = [];
        var all = document.getElementsByTagName('*');
        for (var i = 0; i < all.length; i++) {
            if ((' ' + all[i].className + ' ').indexOf(cls) !== -1) { out[out.length] = all[i]; }
        }
        return out;
    }
    function first(list, last) {
        for (var i = 0; i < list.length; i++) {
            var els = find(list[i]);
            for (var j = 0; j < els.length; j++) {
                var el = els[last ? els.length - 1 - j : j];
                if (el.offsetWidth || el.offsetHeight) { return el; }
            }
        }
        return null;
    }
    function scroll(axis) {
        var d = document.documentElement, b = document.body;
        if (axis === 'x') {
            return window.pageXOffset || (d && d.scrollLeft) || (b && b.scrollLeft) || 0;
        }
        return window.pageYOffset || (d && d.scrollTop) || (b && b.scrollTop) || 0;
    }
    function place() {
        var sx = scroll('x'), sy = scroll('y');
        var doc = document.documentElement, body = document.body;
        var link = document.getElementById('cms-admin-link');
        if (link) {
            var head = first(['#v4headerBar', '#global_header', '.globalHeadBar', '.header']);
            var hr = head && head.getBoundingClientRect ? head.getBoundingClientRect() : null;
            var right = hr ? hr.right + sx : (doc.clientWidth || body.clientWidth);
            var top = hr ? hr.top + sy : 0;
            link.style.right = 'auto';
            link.style.left = Math.max(0, right - link.offsetWidth - 8) + 'px';
            link.style.top = (top + 4) + 'px';
            link.style.visibility = 'visible';
        }
        var key = document.getElementById('cms-admin-key');
        if (key) {
            var foot = first(['#footer', '.footer', '.footer-wrap', '.footerfix'], true);
            if (foot && foot.tagName === 'SPAN') {
                var t = foot.parentNode;
                while (t && t.tagName !== 'TABLE') { t = t.parentNode; }
                foot = t || foot.parentNode;
            }
            var fr = foot && foot.getBoundingClientRect ? foot.getBoundingClientRect() : null;
            var bottom = fr ? fr.bottom + sy : Math.max(doc.scrollHeight, body ? body.scrollHeight : 0);
            key.style.left = ((fr ? fr.left + sx : 0) + 2) + 'px';
            key.style.top = Math.max(0, bottom - key.offsetHeight - 2) + 'px';
            key.style.visibility = 'visible';
        }
    }
    function on(type, fn) {
        if (window.addEventListener) { window.addEventListener(type, fn, false); }
        else if (window.attachEvent) { window.attachEvent('on' + type, fn); }
    }
    if (document.readyState === 'complete') { place(); }
    else { on('load', place); }
    on('resize', place);
})();
</script>
JS;

    $pos = strripos($html, '</body>');
    return $pos === false ? $html . $markup : substr_replace($html, $markup, $pos, 0);
}

function cms_render_template(string $path, array $vars = []): void
{
    $theme = cms_get_current_theme(); // Use safer function that ensures non-empty theme
    // Defensive fallback in case theme is still empty
    if ($theme === '' || $theme === null) {
        $theme = '2004';
    }
    $isAdminLayout = cms_is_admin_layout($path);
    $contentIsHtml = $isAdminLayout || !empty($vars['content_is_html']);
    // Pages of the admin panel, finished bodies and answers to a form are never
    // stored: they hold personal data and tokens.
    $cache_enabled = !$contentIsHtml && ($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST'
        && cms_get_setting('enable_cache', '0') === '1';
    
    if ($cache_enabled) {
        // Use new cache manager with source file tracking
        $cache_manager = cms_cache_manager();
        $cache_key = md5($path . '|' . serialize($vars) . '|' . $theme);
        
        // Register source files
        $source_files = [
            $path,
            __FILE__, // template_engine.php
            __DIR__ . '/news.php',
            __DIR__ . '/db.php'
        ];
        
        // Add theme files if they exist
        $theme_dir = dirname(dirname(__FILE__)) . "/themes/$theme";
        if (is_dir($theme_dir)) {
            $theme_files = glob($theme_dir . '/*.css');
            if ($theme_files) {
                $source_files = array_merge($source_files, $theme_files);
            }
        }
        
        $cache_manager->registerSourceFiles($cache_key, $source_files, 'templates');
        
        // Try to get from cache
        $cached_html = $cache_manager->get($cache_key, 'templates', 3600); // 1 hour TTL
        if ($cached_html !== null) {
            echo cms_finalize_public_html($cached_html, $theme);
            return;
        }
    }

    cms_set_current_theme($theme);
    $tpl_dir = dirname($path);
    $subdir = $vars['theme_subdir'] ?? '';
    $base_url = cms_base_url();

    // Handle storefront-specific CSS
    $css_path = '';
    if ($subdir === 'storefront') {
        // Check for storefront-specific CSS first
        $storefront_css = "themes/$theme/storefront/css/" . ltrim(cms_get_theme_css($theme), '/');
        if (cms_is_file(dirname(__DIR__) . '/' . $storefront_css)) {
            $css_path = (rtrim($base_url, '/') . '/') . $storefront_css;
        } else {
            // Fall back to theme storefront CSS (e.g., storefront.css)
            $fallback_css = "themes/$theme/storefront/css/storefront.css";
            if (cms_is_file(dirname(__DIR__) . '/' . $fallback_css)) {
                $css_path = (rtrim($base_url, '/') . '/') . $fallback_css;
            } else {
                // Fall back to main theme CSS
                $css_path = (rtrim($base_url, '/') . '/') . "themes/$theme/" . ltrim(cms_get_theme_css($theme), '/');
            }
        }
    } else {
        // Regular theme CSS
        $css_path = (rtrim($base_url, '/') . '/') . "themes/$theme/" . ltrim(cms_get_theme_css($theme), '/');
    }

    $vars += [
        'CMS_ROOT'  => __DIR__,
        'THEME_DIR' => $tpl_dir,
        'THEME_URL' => (rtrim($base_url, '/') . '/') . "themes/$theme" . ($subdir ? "/$subdir" : ''),
        'CSS_PATH'  => $css_path,
        'BASE'      => $base_url,
    ];

    // Only run the page body through Twig when there is a body to run. An empty
    // string still satisfies isset(), and rendering one hands back whatever the
    // template_post_render hooks append to it - the bundled demo plugins add an
    // HTML comment each - so a blank body comes back non-blank. Layouts that
    // fall back with {% if content is defined and content %} then take the
    // content branch and print those comments instead of their own default,
    // which is what left the 2006/2007 news pages with an empty article column.
    if (isset($vars['content']) && trim((string)$vars['content']) !== '') {
        $vars['content'] = $contentIsHtml ? cms_admin_page_content($vars['content'], $vars) : cms_render_string($vars['content'], $vars, $tpl_dir);
    }

    $hook = ['type' => 'file', 'template' => basename($path), 'vars' => $vars, 'path' => $path];
    $hook = cms_apply_hooks('template_pre_render', $hook);

    $env = cms_twig_env($tpl_dir);
    cms_set_current_template($hook['template']);
    $html = $env->render($hook['template'], $hook['vars']);
    $html = cms_apply_hooks('template_post_render', $html);

    // Admin panel layouts (themes/{x}_admin/...) are not part of the public
    // theme asset system - their relative paths are authored to resolve
    // against the admin page's own URL (e.g. cms/admin/images/...), so they
    // must not be rewritten into the public storefront theme's asset paths.
    if (!$isAdminLayout) {
        $html = cms_process_all_assets($html, $vars, $theme, $base_url);
    }


    if ($cache_enabled) {
        // Store in new cache system
        $cache_manager->set($cache_key, $html, 'templates');
    }
    // Per-visitor markup is added after caching, and never to admin layouts.
    echo $isAdminLayout ? $html : cms_finalize_public_html($html, $theme);
}

function cms_render_template_theme(string $path, string $theme, array $vars = []): void
{
    // Defensive fallback in case theme is empty
    if ($theme === '' || $theme === null) {
        $theme = cms_get_current_theme();
        if ($theme === '' || $theme === null) {
            $theme = '2004';
        }
    }
    cms_set_current_theme($theme);
    $tpl_dir = dirname($path);
    $subdir   = $vars['theme_subdir'] ?? '';
    $base_url = cms_base_url();

    // Handle storefront-specific CSS
    $css_path = '';
    if ($subdir === 'storefront') {
        // Check for storefront-specific CSS first
        $storefront_css = "themes/$theme/storefront/css/" . ltrim(cms_get_theme_css($theme), '/');
        if (cms_is_file(dirname(__DIR__) . '/' . $storefront_css)) {
            $css_path = (rtrim($base_url, '/') . '/') . $storefront_css;
        } else {
            // Fall back to theme storefront CSS (e.g., storefront.css)
            $fallback_css = "themes/$theme/storefront/css/storefront.css";
            if (cms_is_file(dirname(__DIR__) . '/' . $fallback_css)) {
                $css_path = (rtrim($base_url, '/') . '/') . $fallback_css;
            } else {
                // Fall back to main theme CSS
                $css_path = (rtrim($base_url, '/') . '/') . "themes/$theme/" . ltrim(cms_get_theme_css($theme), '/');
            }
        }
    } else {
        // Regular theme CSS
        $css_path = (rtrim($base_url, '/') . '/') . "themes/$theme/" . ltrim(cms_get_theme_css($theme), '/');
    }

    $vars += [
        'CMS_ROOT'  => __DIR__,
        'THEME_DIR' => $tpl_dir,
        'THEME_URL' => (rtrim($base_url, '/') . '/') . "themes/$theme" . ($subdir ? "/$subdir" : ''),
        'CSS_PATH'  => $css_path,
        'BASE'      => $base_url,
    ];

    // Only run the page body through Twig when there is a body to run. An empty
    // string still satisfies isset(), and rendering one hands back whatever the
    // template_post_render hooks append to it - the bundled demo plugins add an
    // HTML comment each - so a blank body comes back non-blank. Layouts that
    // fall back with {% if content is defined and content %} then take the
    // content branch and print those comments instead of their own default,
    // which is what left the 2006/2007 news pages with an empty article column.
    if (isset($vars['content']) && trim((string)$vars['content']) !== '') {
        $vars['content'] = cms_is_admin_layout($path) || !empty($vars['content_is_html']) ? cms_admin_page_content($vars['content'], $vars) : cms_render_string($vars['content'], $vars, $tpl_dir);
    }

    $hook = ['type' => 'file', 'template' => basename($path), 'vars' => $vars, 'path' => $path];
    $hook = cms_apply_hooks('template_pre_render', $hook);

    $env = cms_twig_env($tpl_dir);
    cms_set_current_template($hook['template']);
    $html = $env->render($hook['template'], $hook['vars']);
    $html = cms_apply_hooks('template_post_render', $html);

    $html = cms_process_all_assets($html, $vars, $theme, $base_url);

    echo cms_finalize_public_html($html, $theme);
}

/**
 * PERFORMANCE: Cache theme path resolution (Optimization #23)
 * Added runtime caching for persistent lookups across requests
 */
function cms_resolve_image(string $path, string $theme, string $theme_url, string $base_url): string
{
    static $imageCache = [];
    $path = ltrim($path, '/');

    // Defensive fallback: ensure theme is never empty
    if ($theme === '') {
        $theme = '2004';
        // Also fix theme_url if it's missing the theme name
        if (strpos($theme_url, '/themes/images') !== false || preg_match('#/themes/?$#', $theme_url)) {
            $theme_url = rtrim(preg_replace('#/themes/?$#', '', $theme_url), '/') . '/themes/' . $theme;
        }
    }
    $key  = $theme . '|' . $path . '|' . $theme_url . '|' . $base_url;

    // Check static cache first (fastest)
    if (isset($imageCache[$key])) {
        return $imageCache[$key];
    }

    // PERFORMANCE: persistent manifest. Resolving an asset costs up to four
    // is_file() probes, and the old runtime cache died with the request, so
    // every page view re-probed the filesystem for every image on the page.
    $cached = cms_asset_cache_get($theme, 'img|' . $path . '|' . $theme_url . '|' . $base_url);
    if ($cached !== null) {
        $imageCache[$key] = $cached;
        return $cached;
    }

    // Check if we're in storefront context
    $isStorefront = strpos($theme_url, '/storefront') !== false;

    $result = null;

    if ($isStorefront) {
        // For storefront pages, check storefront images directory first
        // images/ is where most of the storefront folder's art is, but the
        // 2004/2005 folders also keep gfx/, img/ and backcatalog/ beside it
        // and 2005_v1 nests img/ inside images/, so probe those before
        // leaving the theme's storefront folder.
        $storefrontDir = dirname(__DIR__) . "/themes/$theme/storefront/";
        // probe without a cache-buster (v5/store_header_search.png?v=2)
        $query = '';
        if (preg_match('~^([^?#]*)([?#].*)$~', $path, $qm)) {
            [$path, $query] = [$qm[1], $qm[2]];
        }
        $bare = preg_replace('~^img/~i', '', $path);
        foreach (array_unique(['images/' . $path, 'images/img/' . $bare, 'img/' . $bare, $path, 'images/' . $bare]) as $rel) {
            if (cms_is_file($storefrontDir . $rel)) {
                $result = $theme_url . '/' . $rel;
                break;
            }
        }
        if ($result !== null) {
            // found in the theme's storefront folder
        } else {
            // Fall back to theme images directory
            $themeFile = dirname(__DIR__) . "/themes/$theme/images/" . $path;
            if (cms_is_file($themeFile)) {
                $result = rtrim(str_replace('/storefront', '', $theme_url), '/') . '/images/' . $path;
            } elseif (cms_is_file(dirname(__DIR__) . '/images/' . $path)) {
                // Per-app art (gfx/apps/<appid>/...) and other shared assets only
                // exist under the root images directory, never per theme.
                $result = rtrim($base_url, '/') . '/images/' . $path;
            } elseif (cms_is_file(dirname(__DIR__) . '/images/icons/' . basename($path))) {
                // The shared icon set lives in images/icons/, but the archived
                // markup refers to it as ico/<name>, so try the basename there
                // before giving up and emitting a theme path that 404s.
                $result = rtrim($base_url, '/') . '/images/icons/' . basename($path);
            } elseif (cms_is_file(dirname(__DIR__) . '/images/storefront/' . basename($path))) {
                // Same arrangement for the shared storefront chrome (the sp_*
                // corner gifs): the markup names them bare, the files live in
                // images/storefront/, and only the older themes carry a copy.
                $result = rtrim($base_url, '/') . '/images/storefront/' . basename($path);
            } else {
                // Missing everywhere: name the storefront folder's copy, which
                // is where the asset belongs on a storefront page (it 404s
                // either way; this keeps the 404 pointing at the right place).
                $result = $theme_url . '/images/' . $path;
            }
        }
        $result .= $query;
    } else {
        // Check theme images directory FIRST
        $themeFile = dirname(__DIR__) . "/themes/$theme/images/" . $path;
        if (cms_is_file($themeFile)) {
            $result = $theme_url . '/images/' . $path;
        } else {
            // Historical site layouts can share their matching storefront assets.
            $storefrontFile = dirname(__DIR__) . "/themes/$theme/storefront/images/" . $path;
            if (cms_is_file($storefrontFile)) {
                $result = $theme_url . '/storefront/images/' . $path;
            } else {
                // Fallback to root images directory
                $rootFile = dirname(__DIR__) . '/images/' . $path;
                if (cms_is_file($rootFile)) {
                    $result = rtrim($base_url, '/') . '/images/' . $path;
                } elseif (cms_is_file(dirname(__DIR__) . '/images/icons/' . basename($path))) {
                    // Shared icon set: markup says ico/<name>, files live in
                    // images/icons/.
                    $result = rtrim($base_url, '/') . '/images/icons/' . basename($path);
                } elseif (cms_is_file(dirname(__DIR__) . '/images/storefront/' . basename($path))) {
                    // Shared storefront chrome, same arrangement as the icons.
                    $result = rtrim($base_url, '/') . '/images/storefront/' . basename($path);
                } else {
                    // File not found - use theme path (let it 404 from theme)
                    $result = $theme_url . '/images/' . $path;
                }
            }
        }
    }

    $imageCache[$key] = $result;
    cms_asset_cache_set($theme, 'img|' . $path . '|' . $theme_url . '|' . $base_url, $result);

    return $result;
}

function cms_rewrite_css_urls(string $css, string $theme, string $theme_url, string $css_dir, string $base_url): string
{
    return preg_replace_callback('/url\(\s*(["\']?)([^"\')]*)\1\s*\)/i', function ($m) use ($theme, $theme_url, $css_dir, $base_url) {
        // "url( ../images/x.png )" and "url('../images/x.png' )" - archived
        // stylesheets pad the path with spaces, inside or outside the quotes
        $path = trim($m[2]);
        if (preg_match('~^(?:https?:)?//|^/~', $path)) {
            return $m[0];
        }
        if (preg_match('~^/?themes/~i', $path)) {
            return 'url('.$m[1].$path.$m[1].')';
        }
        $p   = parse_url($path, PHP_URL_PATH) ?? '';
        $ext = strtolower(pathinfo($p, PATHINFO_EXTENSION));
        $assets = ['css', 'js', 'png', 'jpg', 'jpeg', 'gif', 'svg', 'ico', 'webp'];
        if (!in_array($ext, $assets, true)) {
            return $m[0];
        }
        if ($ext === 'css') {
            if (str_starts_with($path, './')) {
                $path = ltrim(substr($path, 2), '/');
                $base = rtrim($base_url, '/') . '/';
                return 'url('.$m[1].$base.$path.$m[1].')';
            }
            $dir  = $css_dir;
            $path = basename($path);
        } elseif ($ext === 'js') {
            $dir = 'js';
        } else {
            $clean = ltrim($path, './');
            if (stripos($clean, 'storefront/') === 0) {
                $clean = substr($clean, 11);
            }
            if (stripos($clean, 'images/') === 0) {
                $clean = substr($clean, 7);
            }
            if (str_starts_with($clean, 'capsules/')) {
                $base = rtrim($base_url, '/') . '/';
                return 'url('.$m[1].$base.'storefront/images/'.$clean.$m[1].')';
            }
            $path = preg_replace('~^(?:img|images)/~i', '', $clean);
            $path = preg_replace('~^storefront/~', '', $path);
            $path = ltrim($path, '/');
            // Cache-busting queries ("store_header_search.png?v=2") are not
            // part of the file name the resolver looks up.
            $query = '';
            if (($q = strpos($path, '?')) !== false) {
                $query = substr($path, $q);
                $path  = substr($path, 0, $q);
            }
            $url  = cms_resolve_image($path, $theme, $theme_url, $base_url);
            return 'url('.$m[1].$url.$query.$m[1].')';
        }
        if ($dir !== '' && !preg_match('~^(css|js|images)/~', $path)) {
            $path = $dir.'/'.$path;
        }
        return 'url('.$m[1].$theme_url.'/'.$path.$m[1].')';
    }, $css);
}

function cms_rewrite_css_file(string $theme, string $css_path, string $theme_url, string $base_url): string
{
    static $cache = [];
    $key  = $theme . '|' . $css_path . '|' . $theme_url . '|' . $base_url;
    if (isset($cache[$key])) {
        return $cache[$key];
    }

    $full = dirname(__DIR__)."/themes/$theme/".ltrim($css_path, '/');
    if (!cms_file_exists($full)) {
        return $cache[$key] = $theme_url.'/'.ltrim($css_path, '/');
    }

    // Use new cache manager for CSS
    $cache_manager = cms_cache_manager();
    $cache_key = md5($key);
    
    // Register source files
    $cache_manager->registerSourceFiles($cache_key, [$full], 'css');
    
    // Try to get from cache
    $cached_css = $cache_manager->get($cache_key, 'css');
    if ($cached_css !== null) {
        // Write to legacy cache location for web serving
        $hash = md5($cached_css);
        $cache_dir = __DIR__.'/cache';
        $cached = $cache_dir.'/'.$hash.'.css';
        if (!cms_file_exists($cached)) {
            if (!is_dir($cache_dir)) {
                mkdir($cache_dir);
            }
            file_put_contents($cached, $cached_css);
        }
        return $cache[$key] = (rtrim($base_url, '/') . '/').'cms/cache/'.basename($cached);
    }
    
    // Generate CSS
    $css = file_get_contents($full);
    $css_dir = trim(dirname($css_path), '/');
    if ($css_dir === '.') {
        $css_dir = '';
    }
    $css = cms_rewrite_css_urls($css, $theme, $theme_url, $css_dir, $base_url);
    
    // Store in cache manager
    $cache_manager->set($cache_key, $css, 'css');
    
    // Also write to legacy cache location for web serving
    $hash = md5($css);
    $cache_dir = __DIR__.'/cache';
    $cached = $cache_dir.'/'.$hash.'.css';
    if (!is_dir($cache_dir)) {
        mkdir($cache_dir);
    }
    file_put_contents($cached, $css);
    
    return $cache[$key] = (rtrim($base_url, '/') . '/').'cms/cache/'.basename($cached);
}

/**
 * Load store sidebar links from database
 */
function cms_store_sidebar_links(){
    $db = cms_get_db();
    try {
        $res = $db->query('SELECT id,label,url,type,ord,visible FROM store_sidebar_links WHERE visible=1 ORDER BY ord,id');
        return $res->fetchAll(PDO::FETCH_ASSOC);
    } catch(PDOException $e){
        if($e->getCode()==='42S02') return [];
        throw $e;
    }
}
