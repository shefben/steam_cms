<?php
/**
 * Search of the admin panel: only what the administrator may open, and never a
 * password, key or token. Nothing is found that is not in one of these lists, so a
 * new page or table has to be entered here.
 */
require_once __DIR__ . '/community_bridge.php';

/** Pages of cms/admin with their permissions, as they check them; one is enough. []: every administrator. */
const CMS_ADMIN_SEARCH_PAGES = [
    'index.php' => [],
    'activity_log.php' => ['manage_admins'], 'admin_users.php' => ['manage_admins'], 'error_log.php' => ['manage_admins'], 'roles.php' => ['manage_admins'],
    'content_servers.php' => ['manage_settings'], 'contentserver_banners.php' => ['manage_settings'], 'header_footer.php' => ['manage_settings'], 'localization.php' => ['manage_settings'],
    'performance.php' => ['manage_settings'], 'plugins.php' => ['manage_settings'], 'settings.php' => ['manage_settings'], 'theme.php' => ['manage_settings'],
    'bug_reports.php' => ['manage_pages'], 'cafe_directory.php' => ['manage_pages'], 'cafe_pricing.php' => ['manage_pages'],
    'cafe_representatives.php' => ['manage_pages'], 'custom_pages.php' => ['manage_pages'], 'custom_titles.php' => ['manage_pages'],
    'download_files.php' => ['manage_pages'], 'download_settings.php' => ['manage_pages'], 'error_page.php' => ['manage_pages'],
    'main_content.php' => ['manage_pages'], 'map_contest_submissions.php' => ['manage_pages'], 'media.php' => ['manage_pages'],
    'page_selection.php' => ['manage_pages'], 'preload_marketing.php' => ['manage_pages'], 'random_content.php' => ['manage_pages'],
    'random_groups.php' => ['manage_pages'], 'redirects.php' => ['manage_pages'], 'scheduled_content.php' => ['manage_pages'],
    'support_2003.php' => ['manage_pages'], 'support_page.php' => ['manage_pages'], 'tournaments.php' => ['manage_pages'],
    'troubleshooter.php' => ['manage_pages'], 'update_history.php' => ['manage_pages'], 'troubleshooter_manage.php' => ['manage_pages'], 'troubleshooter_requests.php' => ['manage_pages'],
    'bulk_email.php' => ['manage_settings'], 'cafe_email.php' => ['manage_signups'], 'cafe_accounts.php' => ['manage_signups'], 'cafe_discounts.php' => ['manage_signups'], 'cafe_signups.php' => ['manage_signups'],
    'game_stats.php' => ['manage_game_stats'], 'survey_stats.php' => ['manage_game_stats'], 'hwsurvey.php' => ['manage_game_stats'],
    'capsule_management_2006.php' => ['manage_store'], 'index_management.php' => ['manage_store'], 'index_sidebar_management.php' => ['manage_store'],
    'legacy_storefront_games.php' => ['manage_store'], 'legacy_storefront_packages.php' => ['manage_store'], 'legacy_storefront_thirdparty.php' => ['manage_store'],
    'product_enhancements.php' => ['manage_store'], 'single_large_capsule.php' => ['manage_store'], 'storefront.php' => ['manage_store'],
    'storefront_categories.php' => ['manage_store'], 'storefront_developers.php' => ['manage_store'], 'storefront_home.php' => ['manage_store'],
    'storefront_main.php' => ['manage_store'], 'storefront_products.php' => ['manage_store'], 'storefront_sidebar.php' => ['manage_store'],
    'tabbed_capsule_management.php' => ['manage_store'], 'wallet_codes.php' => ['manage_store'],
    'news.php' => ['manage_news', 'news_create', 'news_edit', 'news_delete'], 'news_edit.php' => ['news_create'], 'news_import.php' => ['news_create'],
    'news_settings.php' => ['manage_news'],
    'faq.php' => ['manage_faq', 'faq_add', 'faq_edit', 'faq_delete'], 'faq_categories.php' => ['manage_faq', 'faqcat_add', 'faqcat_edit', 'faqcat_delete'],
    'faq_edit.php' => ['faq_add'], 'faq_import.php' => ['faq_add'],
    'marketing_messages.php' => ['manage_content', 'admin'],
];

/** Tables by the page that shows them: who may open the page may find their rows. */
const CMS_ADMIN_SEARCH_TABLES = [
    'activity_log.php' => ['admin_logs'], 'roles.php' => ['admin_roles'], 'error_log.php' => ['error_logs'],
    'settings.php' => ['settings', 'help_texts'], 'header_footer.php' => ['theme_headers', 'theme_footers'],
    'news.php' => ['news'], 'faq.php' => ['faq_content'], 'faq_categories.php' => ['faq_categories'],
    'custom_pages.php' => ['custom_pages'], 'custom_titles.php' => ['custom_titles'], 'media.php' => ['media'],
    'random_content.php' => ['random_content'], 'random_groups.php' => ['random_groups'], 'redirects.php' => ['redirects'],
    'scheduled_content.php' => ['scheduled_content'], 'support_page.php' => ['support_pages'], 'bug_reports.php' => ['bug_reports'],
    'download_files.php' => ['download_files', 'download_file_mirrors', 'download_categories', 'download_links', 'download_pages'],
    'tournaments.php' => ['tournaments', 'tournament_games', 'tournament_content_blocks'],
    'troubleshooter_manage.php' => ['troubleshooter_pages'], 'troubleshooter_requests.php' => ['support_requests'],
    'map_contest_submissions.php' => ['map_contest_entries'],
    'cafe_directory.php' => ['cafe_directory'], 'cafe_representatives.php' => ['cafe_representatives'], 'cafe_signups.php' => ['ccafe_registration'], 'cafe_accounts.php' => ['cafe_accounts', 'cafe_pcs'], 'cafe_discounts.php' => ['cafe_discounts'],
    'content_servers.php' => ['content_servers'], 'update_history.php' => ['platform_update_history'],
    'tabbed_capsule_management.php' => ['tabbed_capsules', 'tabbed_capsule_games'], 'survey_stats.php' => ['survey_categories', 'survey_entries'],
    'game_stats.php' => ['game_stats'], 'hwsurvey.php' => ['hwsurvey_categories'],
    'storefront_categories.php' => ['store_categories'], 'storefront_developers.php' => ['store_developers'], 'storefront_sidebar.php' => ['store_sidebar_links'],
    'storefront_main.php' => ['store_pages', 'storefront_tabs'], 'storefront_home.php' => ['storefront_home_sections', 'storefront_home_items', 'storefront_home_tabs'],
    'single_large_capsule.php' => ['single_large_capsule'], 'index_sidebar_management.php' => ['sidebar_sections', 'sidebar_section_entries'],
    'legacy_storefront_games.php' => ['0405_storefront_games'], 'legacy_storefront_packages.php' => ['0405_storefront_packages'],
    'legacy_storefront_thirdparty.php' => ['0405_storefront_thirdpartgames'],
    'marketing_messages.php' => ['marketingmessages', 'steam_marketing'],
];

/** Names of columns and settings that hold a secret. */
const CMS_ADMIN_SEARCH_SECRET = '/pass|pwd|secret|token|hash|salt|session|key|rsa|auth|cred|hook|verif/i';

function cms_admin_search_allows(string $page): bool
{
    if (isset(CMS_COMMUNITY_PAGES[$page])) {
        return cms_community_allows($page);
    }
    $permissions = CMS_ADMIN_SEARCH_PAGES[$page] ?? null;
    return $permissions === [] || (bool)array_filter($permissions ?? [], 'cms_has_permission');
}

/** Heading => list of [title, url, text]; rows of tables have a text instead of a title. */
function cms_admin_search(string $search): array
{
    $db = cms_get_db();
    $like = '%' . addcslashes($search, '%_\\') . '%';
    $results = [];

    $community = null;
    foreach (array_merge(array_keys(CMS_ADMIN_SEARCH_PAGES), array_keys(CMS_COMMUNITY_PAGES)) as $page) {
        $title = ucwords(str_replace('_', ' ', basename($page, '.php')));
        if (stripos($title, $search) !== false && is_file(CMS_ROOT . '/cms/admin/' . $page) && cms_admin_search_allows($page)
            && (!isset(CMS_COMMUNITY_PAGES[$page]) || ($community ??= cms_community_available()))) {
            $results['Administration pages'][] = [$title, $page, ''];
        }
    }

    $existing = array_map('strtolower', $db->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN));
    $find = function (string $heading, array $tables, string $sql, array $values, callable $link) use ($db, $existing, &$results): void {
        if (array_diff($tables, $existing)) return;
        $stmt = $db->prepare($sql);
        $stmt->execute($values);
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            [$group, $title, $url] = $link($row);
            $results[$heading . $group][] = [$title, $url, ''];
        }
    };
    if (cms_admin_search_allows('admin_users.php')) {
        $find('Admin users', [], 'SELECT username, first_name, last_name FROM admin_users WHERE username LIKE ? OR first_name LIKE ? OR last_name LIKE ? LIMIT 20',
            [$like, $like, $like], function (array $row): array {
                $name = trim($row['first_name'] . ' ' . $row['last_name']);
                return ['', $name !== '' ? "$name ($row[username])" : (string)$row['username'], 'admin_users.php?q=' . urlencode((string)$row['username'])];
            });
    }
    if (cms_admin_search_allows('storefront_products.php')) {
        $find('2006 capsules', ['storefront_capsule_items', 'store_apps'], "SELECT c.id, COALESCE(c.title, a.name) AS title FROM storefront_capsule_items c
            LEFT JOIN store_apps a ON c.appid = a.appid WHERE (c.title LIKE ? OR a.name LIKE ?) AND c.theme LIKE '2006%'",
            [$like, $like], fn(array $row): array => ['', (string)$row['title'], 'capsule_management_2006.php?edit=' . $row['id']]);
        $find('Storefront products: ', ['store_apps', 'app_categories', 'store_categories'], "SELECT a.appid, a.name, COALESCE(sc.name, 'Uncategorized') AS category
            FROM store_apps a LEFT JOIN app_categories ac ON a.appid = ac.appid LEFT JOIN store_categories sc ON ac.category_id = sc.id WHERE a.name LIKE ? ORDER BY category, a.name",
            [$like], fn(array $row): array => [$row['category'], (string)$row['name'], 'storefront_product.php?appid=' . $row['appid']]);
    }

    foreach (CMS_ADMIN_SEARCH_TABLES as $page => $tables) {
        if (!cms_admin_search_allows($page)) continue;
        foreach (array_intersect($tables, $existing) as $table) {
            $rows = $table === 'settings' ? cms_admin_search_settings($like) : cms_admin_search_table($table, $like);
            foreach ($rows as $row) {
                $text = [];
                foreach ($row as $column => $value) {
                    $text[] = $column . ': ' . mb_strimwidth((string)$value, 0, 200, '...', 'UTF-8');
                }
                $results[ucwords(str_replace('_', ' ', $table))][] = ['', $page, implode(', ', $text)];
            }
        }
    }
    return $results;
}

/** Up to five rows of a table; columns with secrets are neither searched nor read. */
function cms_admin_search_table(string $table, string $like): array
{
    $columns = array_filter(cms_get_db()->query("SHOW COLUMNS FROM `$table`")->fetchAll(PDO::FETCH_ASSOC),
        // "author" only looks like "auth".
        fn(array $column): bool => $column['Field'] === 'author' || !preg_match(CMS_ADMIN_SEARCH_SECRET, $column['Field']));
    $texts = array_filter($columns, fn(array $column): bool => (bool)preg_match('/char|text/i', $column['Type']));
    if (!$texts) return [];
    $stmt = cms_get_db()->prepare('SELECT `' . implode('`, `', array_column($columns, 'Field')) . "` FROM `$table` WHERE `"
        . implode('` LIKE ? OR `', array_column($texts, 'Field')) . '` LIKE ? LIMIT 5');
    $stmt->execute(array_fill(0, count($texts), $like));
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

/** Up to five settings, without those that hold a secret by their name or by a name inside. */
function cms_admin_search_settings(string $like): array
{
    $stmt = cms_get_db()->prepare('SELECT `key`, value FROM settings WHERE `key` LIKE ? OR value LIKE ? ORDER BY `key`');
    $stmt->execute([$like, $like]);
    $inside = '/"[^"]*(?:pass|pwd|secret|token|api_?key|cred|hook)[^"]*"\s*:/i';
    return array_slice(array_filter($stmt->fetchAll(PDO::FETCH_ASSOC),
        fn(array $row): bool => !preg_match(CMS_ADMIN_SEARCH_SECRET, $row['key']) && !preg_match($inside, (string)$row['value'])), 0, 5);
}
