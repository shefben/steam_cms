<?php
/**
 * Steam News page data for the store-era themes (2009 v4, 2010+ v5).
 *
 * news.php hands this to the theme's layouts/store_news.twig when the theme
 * has one, so the archived news page markup of each era lives in the theme:
 *   2009  archived_steampowered/2008/news.html layout (v4: col_center_news,
 *         right-hand search / categories / archive / RSS boxes)
 *   2010  archived_steampowered/2010/news.html (v5: newsrightcol posts,
 *         newsleftcol Channels / Search / Archive blocks)
 *
 * Only news published up to the theme's era date (cms_sh_era_end()) is listed.
 *
 * Query parameters (both eras' spellings):
 *   id / news        one article
 *   filter / feed    category: releases|updates|client|press|announce
 *                    (v4) or steam_release|steam_updates|... (v5)
 *   headlines=1      v5 "Headlines" view (titles only)
 *   term             title / text search
 *   month=YYYY-MM    archive month
 *   year=YYYY        archive year
 *   p                page (1-based)
 */

require_once __DIR__ . '/storefront_home.php';
require_once __DIR__ . '/news.php';

/** [key => [v5 feed, v4 filter, label, news.category]] */
function cms_store_news_feeds(): array
{
    return [
        'announce' => ['steam_announce', 'announce', 'Announcements', 'Announcement'],
        'client'   => ['steam_client', 'client', 'Client Updates', 'Client Update'],
        'press'    => ['steam_press', 'press', 'Press Releases', 'Press Release'],
        'releases' => ['steam_release', 'releases', 'Product Releases', 'Product Release'],
        'updates'  => ['steam_updates', 'updates', 'Product Updates', 'Product Update'],
    ];
}

function cms_store_news_page(array $get, int $perPage = 10): array
{
    $db = cms_get_db();
    $feeds = cms_store_news_feeds();
    $endDate = cms_sh_era_end();
    $end = strtotime($endDate . ' 23:59:59');

    $filter = '';
    $want = (string)($get['filter'] ?? $get['feed'] ?? '');
    foreach ($feeds as $key => $f) {
        if ($want === $key || $want === $f[0]) {
            $filter = $key;
        }
    }
    $term = trim((string)($get['term'] ?? ''));
    if ($term === 'enter search term') {
        $term = '';
    }
    $month = preg_match('/^(\d{4})-(\d{2})$/', (string)($get['month'] ?? ''), $mm) ? $mm[0] : '';
    $yearFilter = preg_match('/^\d{4}$/', (string)($get['year'] ?? '')) ? (int)$get['year'] : 0;
    $page = max(1, (int)($get['p'] ?? 1));
    $product = is_string($get['AppId'] ?? null) ? (int)$get['AppId'] : 0;

    $row = static function (array $r) use ($feeds): array {
        $feedClass = 'steam_announce';
        foreach ($feeds as $f) {
            if ($r['category'] === $f[3]) {
                $feedClass = $f[0];
            }
        }
        $ts = (int)$r['publish_at'];
        return [
            'id'         => (int)$r['id'],
            'title'      => (string)$r['title'],
            'url'        => cms_news_url((int)$r['id']),
            'author'     => trim((string)$r['author']) !== '' ? (string)$r['author'] : 'Valve',
            'category'   => trim((string)$r['category'], " -") ?: 'Announcement',
            'feed_class' => $feedClass,
            'date_text'  => date('M j, Y', $ts),
            'datetime_text' => date('M j, Y, g:i a', $ts),
            'long_date'  => date('l, F j, Y', $ts),
            // stored bodies address CMS assets as {{ BASE }}/images/...
            'body'       => cms_replace_base_urls(str_ireplace('{BASE}', '{{ BASE }}', (string)$r['content'])),
        ];
    };

    $vars = [
        'feeds' => array_map(static fn($k, $f) => ['key' => $k, 'feed' => $f[0], 'label' => $f[2]], array_keys($feeds), $feeds),
        'filter' => $filter,
        'filter_label' => $filter !== '' ? $feeds[$filter][2] : '',
        'headlines' => !empty($get['headlines']),
        'term' => $term,
        'month' => $month,
        'era_end' => $endDate,
        'steam_time' => date('l, F j, Y - g:i a', $end - 15 * 3600),
        'single' => null,
        'articles' => [],
    ];

    // "Filter by product" of the 2008 and 2009 pages.
    $vars['products'] = cms_news_products(['status IN ("published","final")', 'publish_at <= ' . (int)$end]);
    $vars['product'] = $product = isset($vars['products'][$product]) ? $product : 0;

    // Archive months of the era year, newest first.
    $year = (int)substr($endDate, 0, 4);
    $months = [];
    for ($m = (int)substr($endDate, 5, 2); $m >= 1; $m--) {
        $months[] = ['key' => sprintf('%04d-%02d', $year, $m), 'label' => date('M', mktime(0, 0, 0, $m, 1, $year))];
    }
    $vars['archive_year'] = $year;
    $vars['archive_months'] = $months;
    $vars['archive_years'] = range($year, 2002);

    $id = (int)($get['id'] ?? $get['news'] ?? 0);
    if ($id > 0) {
        $stmt = $db->prepare('SELECT * FROM news WHERE id = ? AND status IN ("published","final")');
        $stmt->execute([$id]);
        if ($r = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $db->prepare('UPDATE news SET views = views + 1 WHERE id = ?')->execute([$id]);
            $vars['single'] = $row($r);
            $vars['page_title'] = $r['title'];
        }
        return $vars;
    }

    $where = ['status IN ("published","final")', 'publish_at <= ?'];
    $params = [$end];
    if ($product) {
        $where[] = "FIND_IN_SET($product, associated_appids)";
    }
    if ($filter !== '') {
        $where[] = 'category = ?';
        $params[] = $feeds[$filter][3];
    }
    if ($term !== '') {
        $where[] = '(title LIKE ? OR content LIKE ?)';
        $params[] = '%' . $term . '%';
        $params[] = '%' . $term . '%';
    }
    if ($yearFilter) {
        $where[] = 'publish_at >= ? AND publish_at < ?';
        $params[] = mktime(0, 0, 0, 1, 1, $yearFilter);
        $params[] = mktime(0, 0, 0, 1, 1, $yearFilter + 1);
    }
    if ($month !== '') {
        $from = strtotime($month . '-01 00:00:00');
        $where[] = 'publish_at >= ? AND publish_at < ?';
        $params[] = $from;
        $params[] = strtotime('+1 month', $from);
    }
    $sqlWhere = implode(' AND ', $where);
    $count = $db->prepare("SELECT COUNT(*) FROM news WHERE $sqlWhere");
    $count->execute($params);
    $total = (int)$count->fetchColumn();
    $stmt = $db->prepare("SELECT * FROM news WHERE $sqlWhere ORDER BY publish_at DESC, id DESC LIMIT " . $perPage . ' OFFSET ' . (($page - 1) * $perPage));
    $stmt->execute($params);
    $vars['articles'] = array_map($row, $stmt->fetchAll(PDO::FETCH_ASSOC));
    $vars['total'] = $total;
    $vars['page'] = $page;
    $vars['pages'] = (int)ceil($total / $perPage);

    // Links that keep the current filter when paging.
    $keep = array_filter(['AppId' => $product ?: null, 'filter' => $filter, 'term' => $term, 'month' => $month, 'year' => $yearFilter ?: null, 'headlines' => $vars['headlines'] ? 1 : null]);
    $base = 'index.php?' . http_build_query(['area' => 'news'] + $keep);
    $vars['newer_url'] = $page > 1 ? $base . '&p=' . ($page - 1) : '';
    $vars['older_url'] = $page < $vars['pages'] ? $base . '&p=' . ($page + 1) : '';
    $vars['view_url'] = 'index.php?' . http_build_query(['area' => 'news'] + array_diff_key($keep, ['headlines' => 1]));
    return $vars;
}
