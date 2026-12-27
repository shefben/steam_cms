<?php
if (!defined('CMS_ROOT')) {
    define('CMS_ROOT', dirname(__DIR__));
}
/**
 * PERFORMANCE: Global in-memory caches for repeated lookups.
 *
 * Legacy globals are kept for backward compatibility; new code should prefer
 * the cms_cache_* helpers which now use a simple runtime cache that does not
 * rely on optional PHP extensions.
 */
$cms_settings_cache = [];
$cms_theme_header_cache = [];
$cms_theme_footer_cache = [];
$cms_theme_css_cache = [];
$cms_theme_config_cache = [];
$cms_theme_setting_cache = [];
$cms_prepared_statements = [];

// Load lightweight runtime cache helpers
require_once __DIR__ . '/cache.php';
require_once __DIR__ . '/community_pages.php';

/**
 * Normalize a configured database host.
 *
 * PERFORMANCE: on Windows the MySQL client resolves "localhost" through the
 * resolver and tries ::1 first. When the server only listens on IPv4 that
 * attempt times out, making every fresh connection cost ~2 seconds (measured:
 * 2069ms for localhost vs 16ms for 127.0.0.1). Always dial the loopback
 * address directly.
 */
function cms_db_host(string $host): string
{
    return strcasecmp(trim($host), 'localhost') === 0 ? '127.0.0.1' : $host;
}

function cms_get_db(): PDO
{
    static $db;
    if ($db instanceof PDO) {
        return $db;
    }
    if (!file_exists(__DIR__ . '/config.php')) {
        throw new RuntimeException('CMS not installed. Please run install.php');
    }

    // Check if database is disabled
    if (defined('USE_DATABASE') && !USE_DATABASE) {
        throw new RuntimeException('Database is disabled in config (USE_DATABASE=false). Cannot proceed.');
    }
    $cfg = include __DIR__ . '/config.php';
    $host = cms_db_host($cfg['host'] ?? '127.0.0.1');
    $dsn = "mysql:host={$host};port={$cfg['port']};dbname={$cfg['dbname']};charset=utf8mb4";
    $options = [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        // PERFORMANCE: Enable persistent connections (reuse across requests)
        // Reduces connection overhead by ~5-10ms per request
        PDO::ATTR_PERSISTENT => true,
        // Keep buffered queries for compatibility (unbuffered mode breaks multiple queries)
        PDO::MYSQL_ATTR_USE_BUFFERED_QUERY => true,
        PDO::ATTR_EMULATE_PREPARES => false,
        PDO::MYSQL_ATTR_INIT_COMMAND => "SET sql_mode=(SELECT REPLACE(@@sql_mode,'ONLY_FULL_GROUP_BY',''))",
    ];
    $db = new PDO($dsn, $cfg['user'], $cfg['pass'], $options);
    return $db;
}

function cms_get_prepared_statement(string $sql): PDOStatement
{
    global $cms_prepared_statements;
    if (!isset($cms_prepared_statements[$sql])) {
        $db = cms_get_db();
        $cms_prepared_statements[$sql] = $db->prepare($sql);
    }
    return $cms_prepared_statements[$sql];
}

/**
 * Run a CREATE TABLE IF NOT EXISTS at most once per cache lifetime.
 *
 * PERFORMANCE: these helpers used to fire DDL on every request. Even a no-op
 * CREATE TABLE IF NOT EXISTS is a server round-trip plus a dictionary lookup,
 * and a *failing* one costs hundreds of milliseconds. A marker file under
 * cms/cache/schema/ records success so the statement is never re-sent.
 */
function cms_ensure_table(string $table, string $ddl): void
{
    static $done = [];
    if (isset($done[$table])) {
        return;
    }
    $marker = __DIR__ . '/cache/schema/' . preg_replace('/[^a-z0-9_]/i', '', $table) . '.ok';
    if (is_file($marker)) {
        $done[$table] = true;
        return;
    }
    cms_get_db()->exec($ddl);
    if (!is_dir(dirname($marker))) {
        mkdir(dirname($marker), 0777, true);
    }
    @file_put_contents($marker, (string) time());
    $done[$table] = true;
}

function cms_ensure_plugin_migrations_table(): void
{
    cms_ensure_table('plugin_migrations', "CREATE TABLE IF NOT EXISTS plugin_migrations (
        id INT AUTO_INCREMENT PRIMARY KEY,
        plugin_name VARCHAR(100) NOT NULL,
        version VARCHAR(50) NOT NULL,
        executed_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        UNIQUE KEY plugin_version (plugin_name, version)
    )");
}

function cms_ensure_plugin_settings_table(): void
{
    cms_ensure_table('plugin_settings', "CREATE TABLE IF NOT EXISTS plugin_settings (
        id INT AUTO_INCREMENT PRIMARY KEY,
        plugin_name VARCHAR(100) NOT NULL,
        setting_key VARCHAR(100) NOT NULL,
        setting_value TEXT,
        setting_type VARCHAR(20) DEFAULT 'string',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        UNIQUE KEY plugin_setting (plugin_name, setting_key)
    )");
}

function cms_load_settings(): void
{
    global $cms_settings_cache;
    if ($cms_settings_cache !== []) {
        return;
    }

    $db = cms_get_db();
    try {
        $cms_settings_cache = $db
            ->query('SELECT `key`, value FROM settings')
            ->fetchAll(PDO::FETCH_KEY_PAIR);
    } catch (PDOException $e) {
        if ($e->getCode() === '42S02') {
            $cms_settings_cache = [];
        } else {
            throw $e;
        }
    }
}

function cms_get_setting($key, $default = null)
{
    global $cms_settings_cache;
    cms_load_settings();
    return array_key_exists($key, $cms_settings_cache) ? $cms_settings_cache[$key] : $default;
}

function cms_set_setting($key, $value): void
{
    global $cms_settings_cache;
    $db = cms_get_db();
    $stmt = $db->prepare('REPLACE INTO settings(`key`,value) VALUES(?,?)');
    $stmt->execute([$key, $value]);
    $cms_settings_cache[$key] = $value;
}

/**
 * The stored spelling of a table's name, quoted for use in a query.
 *
 * MariaDB on Windows keeps table names in lower case while on Linux they are
 * case-sensitive, so a database moved from Windows has "marketingmessages"
 * where one created on Linux has "MarketingMessages". Falls back to the name
 * as given when there is no such table.
 */
function cms_table_name(PDO $db, string $table, string $schema = ''): string
{
    $stmt = $db->prepare('SELECT TABLE_NAME FROM information_schema.TABLES WHERE TABLE_SCHEMA = '
        . ($schema === '' ? 'DATABASE()' : '?') . ' AND LOWER(TABLE_NAME) = ? ORDER BY BINARY TABLE_NAME = ? DESC LIMIT 1');
    $stmt->execute(array_merge($schema === '' ? [] : [$schema], [strtolower($table), $table]));
    $name = (string)($stmt->fetchColumn() ?: $table);
    return ($schema === '' ? '' : '`' . $schema . '`.') . '`' . $name . '`';
}

function cms_get_custom_page($slug,$theme=null){
    $db = cms_get_db();
    try {
        $stmt = $db->prepare('SELECT page_name,title,content,theme,template,header_image FROM custom_pages WHERE slug=? AND status="published"');
        $stmt->execute([$slug]);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        if ($e->getCode() === '42S22') { // column missing
            $stmt = $db->prepare('SELECT title,content,theme FROM custom_pages WHERE slug=? AND status="published"');
            $stmt->execute([$slug]);
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
            if (!$rows) return null;
            foreach ($rows as $row) {
                if ($theme !== null && $row['theme'] !== null && $row['theme'] !== '') {
                    $themes = array_map('trim', explode(',', $row['theme']));
                    if (in_array($theme, $themes, true)) {
                        unset($row['theme']);
                        $row['template'] = null;
                        $row['page_name'] = null;
                        cms_set_content_header_image(null);
                        return $row;
                    }
                } elseif (!isset($default)) {
                    $default = $row;
                }
            }
            if (!empty($default)) {
                unset($default['theme']);
                $default['template'] = null;
                $default['page_name'] = null;
                cms_set_content_header_image(null);
                return $default;
            }
            return null;
        }
        if ($e->getCode() === '42S02') return null; // table missing
        throw $e;
    }
    if (!$rows) return null;
    $match = null;
    $default = null;
    foreach ($rows as $row) {
        if ($row['theme'] !== null && $row['theme'] !== '') {
            $themes = array_map('trim', explode(',', $row['theme']));
            if ($theme !== null && in_array($theme, $themes, true)) {
                $match = $row;
                break;
            }
        } elseif ($default === null) {
            $default = $row;
        }
    }
    if ($match === null) {
        if ($default === null) return null;
        $match = $default;
    }
    unset($match['theme']);
    if (!isset($match['template']) || $match['template'] === '') $match['template'] = null;
    cms_set_content_header_image($match['header_image'] ?? null);
    return $match;
}

function cms_get_support_page(string $theme): ?array
{
    $db = cms_get_db();
    try {
        $stmt = $db->prepare('SELECT * FROM support_pages WHERE FIND_IN_SET(?, years)');
        $stmt->execute([$theme]);
        $page = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$page) return null;
        $faqStmt = $db->prepare(
            'SELECT f.*,FROM_UNIXTIME(f.faqid1) AS created,spf.ord FROM support_page_faqs spf '
            .'JOIN faq_content f ON f.faqid1=spf.faqid1 AND f.faqid2=spf.faqid2 '
            .'WHERE spf.support_id=? ORDER BY spf.ord'
        );
        $faqStmt->execute([$page['id']]);
        $page['faqs'] = $faqStmt->fetchAll(PDO::FETCH_ASSOC);
        return $page;
    } catch (PDOException $e) {
        if ($e->getCode()==='42S02') return null;
        throw $e;
    }
}

/**
 * The Get Steam Now page versions a theme ships, as ['v1' => 'Version 1', ...].
 *
 * Discovered from the theme's own downloadpage templates rather than a literal
 * list, because the list used to be hard-coded in both admin download pages and
 * in getsteamnow.php: any theme that was not 2003_v2 or 2004 therefore had no
 * versions at all, which left the admin panel with nothing to configure and the
 * page with nothing to render. Returns null for a theme that ships none.
 */
function cms_theme_download_versions(string $theme): ?array
{
    static $cache = [];
    if (array_key_exists($theme, $cache)) {
        return $cache[$theme];
    }

    $base  = dirname(__DIR__) . '/themes/' . $theme;
    $found = [];
    foreach (['layouts', 'layout'] as $dir) {
        foreach (glob("$base/$dir/downloadpage_v*.twig") ?: [] as $file) {
            if (preg_match('/downloadpage_v(\d+)\.twig$/', $file, $m)) {
                $found[(int)$m[1]] = true;
            }
        }
        // A theme with a single unversioned template still needs one version to
        // hang its per-file settings and its download_pages row off.
        if (!$found && is_file("$base/$dir/downloadpage.twig")) {
            $found[1] = true;
        }
    }
    if (!$found) {
        return $cache[$theme] = null;
    }

    ksort($found);
    $versions = [];
    foreach (array_keys($found) as $num) {
        $versions['v' . $num] = 'Version ' . $num;
    }
    return $cache[$theme] = $versions;
}

/**
 * Everything the download page and its admin screens need to agree on.
 *
 * config_theme is the theme that owns the stored configuration. A theme without
 * its own downloadpage templates renders 2004's, so it also has to read and
 * write 2004's download_file_versions and download_links rows - otherwise the
 * admin panel saves per-file settings under a theme name the front end never
 * queries, and the changes silently do nothing.
 */
function cms_download_page_context(?string $theme = null): array
{
    $theme    = $theme ?: cms_get_current_theme();
    $versions = cms_theme_download_versions($theme);
    $config   = $theme;

    if ($versions === null) {
        $config   = '2004';
        $versions = cms_theme_download_versions('2004') ?: ['v3' => 'Version 3'];
    }

    // Historic per-theme defaults; anything else starts at its first version.
    $defaults = ['2003_v2' => 'v2', '2004' => 'v3'];
    $default  = $defaults[$config] ?? (string)array_key_first($versions);
    if (!isset($versions[$default])) {
        $default = (string)array_key_first($versions);
    }

    $settingKey = 'download_page_' . $theme;
    $versionKey = (string)cms_get_setting($settingKey, $config . '_' . $default);

    // Stored keys look like 2004_v3, 2003_v2_v2 or 2006_v2_v1, so the page
    // version is whatever follows the config theme name. The old code pulled it
    // with /v(\d+)/, which matched the _v2 inside "2006_v2_v1" and asked for a
    // version the theme does not have.
    $pageVersion = '';
    if (strncmp($versionKey, $config . '_', strlen($config) + 1) === 0) {
        $pageVersion = substr($versionKey, strlen($config) + 1);
    }
    if (!isset($versions[$pageVersion])) {
        $pageVersion = $default;
        $versionKey  = $config . '_' . $default;
    }

    return [
        'theme'        => $theme,
        'config_theme' => $config,
        'versions'     => $versions,
        'default'      => $default,
        'page_version' => $pageVersion,
        'version_key'  => $versionKey,
        'setting_key'  => $settingKey,
    ];
}

function cms_get_download_page(string $theme): ?array
{
    $db  = cms_get_db();
    $ctx = cms_download_page_context($theme);
    $ver = $ctx['version_key'];
    try {
        $linkStmt = $db->prepare('SELECT category,label,url FROM download_links WHERE version=? ORDER BY ord,id');
        $linkStmt->execute([$ver]);
        $links = $linkStmt->fetchAll(PDO::FETCH_ASSOC);

        $categories = [];
        try {
            $catStmt = $db->query('SELECT * FROM download_categories ORDER BY id');
            // themes: the themes that show the category; empty for all.
            $categories = array_values(array_filter($catStmt->fetchAll(PDO::FETCH_ASSOC), static fn(array $c): bool => ($c['themes'] ?? '') === ''
                || in_array($theme, explode(',', $c['themes']), true)));
        } catch (PDOException $e) {
            if ($e->getCode() !== '42S02') {
                throw $e;
            }
        }
        $verNum = 0;
        if (preg_match('/v(\d+)$/', $ver, $m2)) {
            $verNum = (int)$m2[1];
        }
        $sr = '';
        try {
            $srStmt = $db->prepare('SELECT content FROM download_system_requirements WHERE theme=? AND version=?');
            // A theme without download pages of its own shows those of another, with their requirements.
            $srStmt->execute([$ctx['config_theme'],$verNum]);
            $val = $srStmt->fetchColumn();
            if ($val !== false) {
                $sr = $val;
            }
        } catch (PDOException $e) {
            if ($e->getCode() !== '42S02') {
                throw $e;
            }
        }
        $contentStmt = $db->prepare('SELECT content FROM download_pages WHERE version=?');
        $contentStmt->execute([$ver]);
        $content = $contentStmt->fetchColumn();
        return [
            'version'    => $ver,
            'links'      => $links,
            'categories' => $categories,
            'system_requirements' => $sr,
            'content' => $content === false ? '' : (string)$content,
        ];
    } catch (PDOException $e) {
        if ($e->getCode()==='42S02') return null;
        throw $e;
    }
}

function cms_extract_legacy_body(string $html): string
{
    if (preg_match('/<div class="content"[^>]*>(.*)<div class="footer">/s', $html, $m)) {
        return trim($m[1]);
    }
    if (preg_match('/<body[^>]*>(.*)<\/body>/s', $html, $m)) {
        return trim($m[1]);
    }
    return trim($html);
}

function cms_rewrite_legacy_paths(string $html): string
{
    $html = preg_replace(
        '#https://web\.archive\.org/.+?steampowered\.com(:80)?/index\.php#',
        'index.php',
        $html
    );
    // Fix form actions to use correct base path
    $base_url = cms_root_path();
    $action_url = ($base_url === '' ? '' : $base_url) . '/index.php';
    return str_replace('action="index.php"', 'action="' . $action_url . '"', $html);
}

/**
 * Get legacy form page content from database or fallback to archived file.
 * @param string $formType Type of form (cafe_signup, cheat_form, cd_account)
 * @param string $version Version key (e.g., 2004_signup_v1)
 * @param array $files Fallback file paths keyed by version
 * @return string|null Processed content or null if not found
 */
function cms_get_legacy_form_page(string $formType, string $version, array $files): ?string
{
    // Try database first
    try {
        $db = cms_get_db();
        $stmt = $db->prepare('SELECT content FROM legacy_form_pages WHERE form_type = ? AND version = ?');
        $stmt->execute([$formType, $version]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($row && !empty($row['content'])) {
            return $row['content'];
        }
    } catch (PDOException $e) {
        // Table doesn't exist yet (during installation) - fall through to file fallback
    }

    // Fallback to archived file (for installation/migration)
    if (!isset($files[$version]) || !file_exists($files[$version])) {
        return null;
    }
    $html = file_get_contents($files[$version]);
    $html = cms_rewrite_legacy_paths($html);
    return cms_extract_legacy_body($html);
}

function cms_get_cafe_signup_page(string $theme): ?string
{
    $files = [
        '2004_signup_v1' => __DIR__ . '/../archived_steampowered/2004/Cyber Café Sign-up_version_1.html',
        '2004_signup_v2' => __DIR__ . '/../archived_steampowered/2004/Cyber Café Sign-up_version_2.html',
    ];
    $default = '2004_signup_v1';
    $ver = cms_get_setting('cafe_signup_page_' . $theme, $default);
    return cms_get_legacy_form_page('cafe_signup', $ver, $files);
}

function cms_get_cheat_form_page(string $theme): ?string
{
    $files = [
        '2004_cheat_v1' => __DIR__ . '/../archived_steampowered/2004/cheat_form_version_1.html',
        '2004_cheat_v2' => __DIR__ . '/../archived_steampowered/2004/cheat_form_version_2.html',
    ];
    $default = '2004_cheat_v1';
    $ver = cms_get_setting('cheat_form_page_' . $theme, $default);
    return cms_get_legacy_form_page('cheat_form', $ver, $files);
}

function cms_get_cd_account_page(string $theme): ?string
{
    $files = [
        '2004_cd_v1' => __DIR__ . '/../archived_steampowered/2004/cd_account_form_version_1.html',
        '2004_cd_v2' => __DIR__ . '/../archived_steampowered/2004/cd_account_form_version_2.html',
    ];
    $default = '2004_cd_v1';
    $ver = cms_get_setting('cd_account_page_' . $theme, $default);
    return cms_get_legacy_form_page('cd_account', $ver, $files);
}

function cms_get_download_files(int $limit = 10, int $offset = 0): array
{
    $db = cms_get_db();
    $stmt = $db->prepare('SELECT * FROM download_files ORDER BY id LIMIT ? OFFSET ?');
    $stmt->bindValue(1, $limit, PDO::PARAM_INT);
    $stmt->bindValue(2, $offset, PDO::PARAM_INT);
    $stmt->execute();
    $files = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Fix N+1 query: Get all mirrors in single query
    if (!empty($files)) {
        $fileIds = array_column($files, 'id');
        $placeholders = str_repeat('?,', count($fileIds) - 1) . '?';
        $mirrorStmt = $db->prepare("SELECT file_id, host, url FROM download_file_mirrors WHERE file_id IN ($placeholders) ORDER BY file_id, ord, id");
        $mirrorStmt->execute($fileIds);
        $allMirrors = $mirrorStmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Group mirrors by file_id
        $mirrorsByFile = [];
        foreach ($allMirrors as $mirror) {
            $mirrorsByFile[$mirror['file_id']][] = ['host' => $mirror['host'], 'url' => $mirror['url']];
        }
        
        // Assign mirrors to files
        foreach ($files as &$f) {
            $f['mirrors'] = $mirrorsByFile[$f['id']] ?? [];
        }
    }
    return $files;
}

function cms_get_all_download_files(?string $theme = null, ?string $version = null): array
{
    $db = cms_get_db();

    if ($theme !== null && $version !== null) {
        try {
            // Get files with their version-specific settings from new table structure
            $stmt = $db->prepare('
                SELECT df.*,
                       COALESCE(dfv.is_visible, 1) as is_visible,
                       COALESCE(dfv.render_type, "title_size_mirrors_buttons") as render_type,
                       COALESCE(dfv.location, "main_content") as location,
                       COALESCE(dfv.sort_order, df.id) as sort_order
                FROM download_files df
                LEFT JOIN download_file_versions dfv ON df.id = dfv.file_id
                    AND dfv.theme = ? AND dfv.page_version = ?
                WHERE COALESCE(dfv.is_visible, 1) = 1
                ORDER BY COALESCE(dfv.sort_order, df.id), df.id
            ');
            $stmt->execute([$theme, $version]);
            $files = $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            // Fallback to old structure if new table doesn't exist yet
            if ($e->getCode() === '42S02') {
                $files = $db->query('SELECT *, 1 as is_visible, "title_size_mirrors_buttons" as render_type, "main_content" as location, 0 as sort_order FROM download_files ORDER BY id')->fetchAll(PDO::FETCH_ASSOC);
            } else {
                throw $e;
            }
        }
    } else {
        $files = $db->query('SELECT *, 1 as is_visible, "title_size_mirrors_buttons" as render_type, "main_content" as location, 0 as sort_order FROM download_files ORDER BY id')->fetchAll(PDO::FETCH_ASSOC);
    }

    // Fix N+1 query: Get all mirrors in single query
    $out = [];
    if (!empty($files)) {
        $fileIds = array_column($files, 'id');
        $placeholders = str_repeat('?,', count($fileIds) - 1) . '?';
        $mirrorStmt = $db->prepare("SELECT file_id, host, url FROM download_file_mirrors WHERE file_id IN ($placeholders) ORDER BY file_id, ord, id");
        $mirrorStmt->execute($fileIds);
        $allMirrors = $mirrorStmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Group mirrors by file_id
        $mirrorsByFile = [];
        foreach ($allMirrors as $mirror) {
            $mirrorsByFile[$mirror['file_id']][] = ['host' => $mirror['host'], 'url' => $mirror['url']];
        }
        
        // Process files with mirrors
        foreach ($files as $f) {
            $f['mirrors'] = $mirrorsByFile[$f['id']] ?? [];
            if (empty($f['main_url']) && !empty($f['mirrors'])) {
                $f['main_url'] = $f['mirrors'][0]['url'];
            }
            $out[] = $f;
        }
    }
    return $out;
}

function cms_get_cached_categories(): array
{
    static $cached_categories = null;
    static $cache_time = null;
    
    if ($cached_categories === null || (time() - $cache_time) > 300) { // 5min cache
        $db = cms_get_db();
        $cached_categories = $db->query('SELECT id,name FROM store_categories WHERE visible=1 ORDER BY ord')->fetchAll(PDO::FETCH_ASSOC);
        $cache_time = time();
    }
    return $cached_categories;
}

function cms_get_cached_developers(): array
{
    static $cached_developers = null;
    static $cache_time = null;
    
    if ($cached_developers === null || (time() - $cache_time) > 300) { // 5min cache
        $db = cms_get_db();
        $cached_developers = $db->query('SELECT id,name FROM store_developers ORDER BY name')->fetchAll(PDO::FETCH_ASSOC);
        $cache_time = time();
    }
    return $cached_developers;
}

function cms_render_download_file(array $file, string $theme = '2004'): string
{
    require_once __DIR__ . '/utilities/text_styler.php';
    
    $renderType = $file['render_type'] ?? 'title_size_mirrors_buttons';
    $title = htmlspecialchars($file['title']);
    $size = htmlspecialchars($file['file_size'] ?? '');
    $mainUrl = htmlspecialchars($file['main_url'] ?? '');
    $mirrors = $file['mirrors'] ?? [];
    
    // Use single button for legacy usingbutton field
    if (isset($file['usingbutton']) && $file['usingbutton'] && $renderType === 'title_size_mirrors_buttons') {
        $renderType = 'single_button';
    }
    
    switch ($renderType) {
        case 'black_buttons_table':
            // Specific layout for 2003 v2 with black buttons in table layout
            $html = "<table><tr><td width=\"220\">\n";
            $count = 0;
            foreach ($mirrors as $mirror) {
                $host = htmlspecialchars($mirror['host'] ?? 'Mirror');
                $url = htmlspecialchars($mirror['url']);
                $orderNum = $count + 1;
                
                $html .= "<table cellspacing=\"0\"><tr>\n";
                $html .= "<td><img height=\"24\" src=\"images/black_button_leftside.gif\" width=\"10\"></td>\n";
                $html .= "<td align=\"middle\" bgcolor=\"#000000\"><a class=\"maize\" href=\"{$url}\">{$orderNum}: {$host}</a></td>\n";
                $html .= "<td><img height=\"24\" src=\"images/black_button_rightside.gif\" width=\"10\"></td>\n";
                $html .= "</tr></table>\n<br>\n";
                
                $count++;
                // Switch to second column after 5 buttons
                if ($count === 5) {
                    $html .= "</td><td>\n";
                }
            }
            $html .= "</td></tr></table>\n";
            break;
            
        case 'title_size_mirrors_buttons':
            $html = "<h3>{$title}";
            if ($size) $html .= " ({$size})";
            $html .= "</h3>\n";
            
            if ($mainUrl) {
                $html .= "<a href=\"{$mainUrl}\" class=\"download-button\">Download</a>\n";
            }
            foreach ($mirrors as $mirror) {
                $host = htmlspecialchars($mirror['host'] ?? 'Mirror');
                $url = htmlspecialchars($mirror['url']);
                $html .= "<a href=\"{$url}\" class=\"download-button\">{$host}</a>\n";
            }
            break;
            
        case 'title_size_mirrors_links':
            $html = "<h3>{$title}";
            if ($size) $html .= " ({$size})";
            $html .= "</h3>\n";
            
            if ($mainUrl) {
                $html .= "<a href=\"{$mainUrl}\" class=\"download-link\">Download</a><br>\n";
            }
            foreach ($mirrors as $mirror) {
                $host = htmlspecialchars($mirror['host'] ?? 'Mirror');
                $url = htmlspecialchars($mirror['url']);
                $html .= "<a href=\"{$url}\" class=\"download-link\">{$host}</a><br>\n";
            }
            break;
            
        case 'title_no_size_mirrors_links':
            $html = "<h3>{$title}</h3>\n";
            
            if ($mainUrl) {
                $html .= "<a href=\"{$mainUrl}\" class=\"download-link\">Download</a><br>\n";
            }
            foreach ($mirrors as $mirror) {
                $host = htmlspecialchars($mirror['host'] ?? 'Mirror');
                $url = htmlspecialchars($mirror['url']);
                $html .= "<a href=\"{$url}\" class=\"download-link\">{$host}</a><br>\n";
            }
            break;
            
        case 'mirrors_buttons_no_title':
            $html = '';
            if ($mainUrl) {
                $html .= "<a href=\"{$mainUrl}\" class=\"download-button\">Download</a>\n";
            }
            foreach ($mirrors as $mirror) {
                $host = htmlspecialchars($mirror['host'] ?? 'Mirror');
                $url = htmlspecialchars($mirror['url']);
                $html .= "<a href=\"{$url}\" class=\"download-button\">{$host}</a>\n";
            }
            break;
            
        case 'single_button':
            $url = $mainUrl ?: ($mirrors[0]['url'] ?? '');
            if ($url) {
                // No text of its own: the script writes the original one.
                $buttonText = trim((string)($file['buttonText'] ?? ''));
                $button = cms_root_path() . '/cms/utilities/steam_button.php' . ($buttonText !== '' ? '?text=' . rawurlencode($buttonText) : '');
                $html = '<a href="' . $url . '"><img src="' . htmlspecialchars($button) . '" border="0" alt="' . ($buttonText !== '' ? htmlspecialchars($buttonText) : 'Download the Steam installer') . '"></a>';
            } else {
                $html = '';
            }
            break;
            
        case 'single_link':
            $url = $mainUrl ?: ($mirrors[0]['url'] ?? '');
            if ($url) {
                $html = "<a href=\"{$url}\" class=\"download-link\">{$title}</a>";
            } else {
                $html = '';
            }
            break;
            
        case 'title_single_link_with_size':
            $url = $mainUrl ?: ($mirrors[0]['url'] ?? '');
            if ($url) {
                $html = "<a href=\"{$url}\" class=\"download-link\">{$title}</a>";
                if ($size) $html .= " ({$size})";
            } else {
                $html = '';
            }
            break;
            
        case 'floating_box_single_link':
            $url = $mainUrl ?: ($mirrors[0]['url'] ?? '');
            if ($url) {
                $html = "<div class=\"floating-box\"><a href=\"{$url}\" class=\"download-link\">{$title}</a></div>";
            } else {
                $html = '';
            }
            break;
            
        case 'right_link':
            // Sidebar link in the 2006+ storefront style: blue arrow icon then
            // the title. The icon path is deliberately theme-relative so the
            // template engine rewrites it to the active theme.
            $url = $mainUrl ?: htmlspecialchars($mirrors[0]['url'] ?? '');
            $html = $url
                ? "<a class=\"rightLink\" href=\"{$url}\"><img border=\"0\" height=\"7\" src=\"img/ico/ico_arrow_blue_wd.gif\" width=\"22\"> {$title}</a>\n"
                : '';
            break;

        case 'right_link_mirrors':
            // Same, but one arrow link per mirror under a shared heading.
            $html = "<h1>{$title}</h1>\n<div class=\"rightCol_2_Hr\"></div>\n";
            foreach ($mirrors as $mirror) {
                $host = htmlspecialchars($mirror['host'] ?? 'Mirror');
                $url  = htmlspecialchars($mirror['url']);
                $html .= "<a class=\"rightLink\" href=\"{$url}\"><img border=\"0\" height=\"7\" src=\"img/ico/ico_arrow_blue_wd.gif\" width=\"22\"> {$host}</a>\n";
            }
            break;

        case 'floating_box_title_mirrors_links':
            $html = "<div class=\"floating-box\">\n";
            $html .= "<h4>{$title}</h4>\n";
            
            if ($mainUrl) {
                $html .= "<a href=\"{$mainUrl}\" class=\"download-link\">Download</a><br>\n";
            }
            foreach ($mirrors as $mirror) {
                $host = htmlspecialchars($mirror['host'] ?? 'Mirror');
                $url = htmlspecialchars($mirror['url']);
                $html .= "<a href=\"{$url}\" class=\"download-link\">{$host}</a><br>\n";
            }
            $html .= "</div>\n";
            break;
            
        default:
            $html = "<p>{$title}</p>";
            break;
    }
    
    return $html;
}

/**
 * Resolve a stored capsule image path to one that exists on disk.
 *
 * The image_path columns hold a theme-prefixed name ("2006_v2/1510.png") left
 * over from when every theme kept its own copy of the app art. The art is
 * shared now and lives in one pool, storefront/images/capsules/app_capsules/,
 * so the stored path resolves to nothing and every capsule on the storefront
 * index renders a broken image. Probe the pool and the root images directory
 * by basename before giving up.
 *
 * Returns a path relative to the webroot with no leading slash, so callers can
 * keep prefixing it with cms_base_url() or "../" the way they already do.
 * gfx/ paths and absolute URLs are handed back untouched.
 */
function cms_resolve_capsule_image(string $imgPath): string
{
    static $cache = [];
    $imgPath = ltrim($imgPath, '/');
    if ($imgPath === '' || preg_match('#^https?://#i', $imgPath)) {
        return $imgPath;
    }
    // Per-app gallery art. Callers prefix the webroot base themselves, and this
    // art only ever lives under the root images directory, so point at it
    // directly instead of handing back a path relative to the webroot root.
    if (str_starts_with($imgPath, 'gfx/')) {
        return is_file(dirname(__DIR__) . '/images/' . $imgPath) ? 'images/' . $imgPath : $imgPath;
    }
    if (isset($cache[$imgPath])) {
        return $cache[$imgPath];
    }

    $root = dirname(__DIR__) . '/';
    $name = basename($imgPath);
    foreach ([
        'storefront/images/capsules/' . $imgPath,
        'storefront/images/capsules/app_capsules/' . $name,
        'images/capsules/' . $imgPath,
        'images/capsules/all/' . $name,
        'images/capsules/' . $name,
    ] as $rel) {
        if (is_file($root . $rel)) {
            return $cache[$imgPath] = $rel;
        }
    }

    // Nothing matched. Keep the historical location so the 404 names where the
    // file was expected instead of pointing at a guess.
    return $cache[$imgPath] = 'storefront/images/capsules/' . $imgPath;
}

function cms_get_featured_capsules(?string $theme = null): array
{
    $db    = cms_get_db();
    $theme = $theme ?? cms_get_setting('theme', '2005_v2');
    $useAll = cms_get_setting('capsules_same_all', '1') === '1';

    $capsules = [];

    // The four positions of store_capsules (admin: Main Page) for the 2005 and 2006_v1 themes
    if (in_array($theme, ['2005_v1', '2005_v2', '2006_v1'], true)) {
        try {
            $res = $db->query('SELECT position, appid, image FROM store_capsules');
            foreach ($res as $row) {
                $capsules[$row['position']] = [
                    'appid' => (int)$row['appid'],
                    'image' => $row['image'],
                ];
            }
        } catch (PDOException $e) {
            $capsules = [];
        }
        if ($capsules) {
            return $capsules;
        }
    }

    // Fall back to dynamic capsule items table introduced for 2006+
    $stmt = $db->prepare('SELECT appid, image_path FROM storefront_capsule_items WHERE theme = ? ORDER BY ord LIMIT 4');
    $stmt->execute([$theme]);
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    if (!$rows && $useAll) {
        $stmt = $db->query('SELECT appid, image_path FROM storefront_capsule_items WHERE theme IS NULL ORDER BY ord LIMIT 4');
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    if ($rows) {
        $positions = ['top', 'middle', 'bottom_left', 'bottom_right'];
        foreach ($rows as $i => $r) {
            if (isset($positions[$i])) {
                $capsules[$positions[$i]] = [
                    'appid' => (int)$r['appid'],
                    'image' => $r['image_path'],
                ];
            }
        }
    }

    // Fall back to file system capsules if no database entries found
    if (empty($capsules)) {
        $positions = ['top', 'middle', 'bottom_left', 'bottom_right'];
        
        foreach ($positions as $position) {
            $capsule_dir = dirname(__DIR__) . "/storefront/images/capsules/$position/";
            if (is_dir($capsule_dir)) {
                $files = glob($capsule_dir . "*.png");
                if (!empty($files)) {
                    // Get the most recent file by modification time
                    usort($files, function($a, $b) {
                        return filemtime($b) - filemtime($a);
                    });
                    
                    $latest_file = basename($files[0]);
                    $capsules[$position] = [
                        'appid' => 10, // Default to Half-Life for demo
                        'image' => "$position/$latest_file",
                    ];
                }
            }
        }
    }

    // Storefront > Featured Items (setting store_featured): once an admin has
    // saved it (store_featured_active), a game picked for a position takes it
    // over, with its own archived art of the slot's shape unless the capsule
    // already there is the same game. The installer's default picks stay off,
    // so a fresh site keeps the archived capsules.
    $picked = cms_get_setting('store_featured_active', '0') === '1'
        ? json_decode((string)cms_get_setting('store_featured', ''), true) : null;
    if (is_array($picked)) {
        $shapes = [
            'top'          => ['capsule_616x353', 'capsule_467x181', 'header'],
            'middle'       => ['capsule_616x353', 'capsule_467x181', 'header'],
            'bottom_left'  => ['header_292x136', 'header', 'capsule_231x87'],
            'bottom_right' => ['header_292x136', 'header', 'capsule_231x87'],
        ];
        foreach ($shapes as $position => $kinds) {
            $appid = (int)($picked[$position] ?? 0);
            if ($appid <= 0 || (int)($capsules[$position]['appid'] ?? 0) === $appid) {
                continue;
            }
            $image = '';
            foreach ($kinds as $kind) {
                $hit = glob(dirname(__DIR__) . "/images/gfx/apps/$appid/$kind{,_*}.{jpg,png}", GLOB_BRACE) ?: [];
                if ($hit) {
                    $image = "gfx/apps/$appid/" . basename($hit[0]);
                    break;
                }
            }
            $capsules[$position] = ['appid' => $appid, 'image' => $image];
        }
    }

    return $capsules;
}

function cms_insert_support_request(string $page, array $fields, string $lang = 'en'): void
{
    $db = cms_get_db();
    $vals = array_fill(0, 10, null);
    foreach ($fields as $i => $val) {
        if ($i < 10) {
            $vals[$i] = $val;
        }
    }
    $stmt = $db->prepare('INSERT INTO support_requests(page,language,f1,f2,f3,f4,f5,f6,f7,f8,f9,f10,created) '
        .'VALUES(?,?,?,?,?,?,?,?,?,?,?,?,NOW())');
    $stmt->execute(array_merge([$page,$lang], $vals));

    $map = [
        'troubleshooter'   => 'Troubleshooter request',
        'cd_account_form'  => 'CD key form submission',
        'cheat_form'       => 'Cheat form submission',
        'cybercafe_changeform' => 'Cyber cafe change request',
    ];
    if (isset($map[$page])) {
        cms_create_notification('form', $map[$page]);
    }
}

function cms_insert_bug_report(array $data): int
{
    $db = cms_get_db();
    $stmt = $db->prepare('INSERT INTO bug_reports(email_address, description, reproducible, repro_steps, os, connection_type, file_system, reporter_comments, created, updated) VALUES(?,?,?,?,?,?,?,?,NOW(),NOW())');
    $stmt->execute([
        $data['email_address'] ?? '',
        $data['description'] ?? '',
        $data['repro'] ?? '',
        $data['repro_steps'] ?? '',
        $data['os'] ?? '',
        $data['connection_type'] ?? '',
        $data['file_system'] ?? '',
        $data['reporter_comments'] ?? '',
    ]);
    return (int) $db->lastInsertId();
}

function cms_get_bug_reports(): array
{
    $db = cms_get_db();
    $stmt = $db->query('SELECT * FROM bug_reports ORDER BY created DESC');
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function cms_get_bug_report(int $id): ?array
{
    $db = cms_get_db();
    $stmt = $db->prepare('SELECT * FROM bug_reports WHERE id=?');
    $stmt->execute([$id]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    return $row ?: null;
}

function cms_update_bug_report(int $id, array $data): void
{
    $db = cms_get_db();
    $stmt = $db->prepare('UPDATE bug_reports SET email_address=?, description=?, reproducible=?, repro_steps=?, os=?, connection_type=?, file_system=?, reporter_comments=?, updated=NOW() WHERE id=?');
    $stmt->execute([
        $data['email_address'] ?? '',
        $data['description'] ?? '',
        $data['repro'] ?? '',
        $data['repro_steps'] ?? '',
        $data['os'] ?? '',
        $data['connection_type'] ?? '',
        $data['file_system'] ?? '',
        $data['reporter_comments'] ?? '',
        $id,
    ]);
}

function cms_delete_bug_report(int $id): void
{
    $db = cms_get_db();
    $stmt = $db->prepare('DELETE FROM bug_reports WHERE id=?');
    $stmt->execute([$id]);
}

function cms_record_visit($page){
    $db = cms_get_db();
    $date = date('Y-m-d');
    $stmt = $db->prepare('INSERT INTO page_views(date,page,views) VALUES(?,?,1) '
        .'ON DUPLICATE KEY UPDATE views=views+1');
    $stmt->execute([$date,$page]);
}

function cms_create_admin_token($user_id){
    $token = bin2hex(random_bytes(32));
    $hash = hash('sha256', $token);
    $db = cms_get_db();
    $stmt = $db->prepare('INSERT INTO admin_tokens(token_hash,user_id,expires) VALUES(?, ?, DATE_ADD(NOW(), INTERVAL 7 DAY))');
    $stmt->execute([$hash, $user_id]);
    return $token;
}

function cms_validate_admin_token($token){
    $hash = hash('sha256', $token);
    $db = cms_get_db();
    $stmt = $db->prepare('SELECT user_id FROM admin_tokens WHERE token_hash=? AND expires>NOW()');
    $stmt->execute([$hash]);
    return $stmt->fetchColumn();
}

function cms_clear_admin_token($token){
    $hash = hash('sha256', $token);
    $db = cms_get_db();
    $stmt = $db->prepare('DELETE FROM admin_tokens WHERE token_hash=?');
    $stmt->execute([$hash]);
}

/** Ends an admin request while the database fails. Nobody is logged out for it: the session stays. */
function cms_database_unavailable(bool $script): never
{
    $message = 'The database cannot be reached at the moment. Please try again later.';
    http_response_code(503);
    if ($script) {
        header('Content-Type: application/json');
        exit(json_encode(['ok' => false, 'success' => false, 'message' => $message, 'error' => $message]));
    }
    exit($message);
}

/** Kept in the session of an administrator: a new password ends the logins made with the old one. */
function cms_admin_login_mark(?string $passwordHash): string
{
    return hash('sha256', 'admin login ' . $passwordHash);
}

/**
 * Id of the logged-in administrator, or null. Asks the database once per request
 * whether the account still exists and has the password of this login; if not, the
 * login ends. When the database fails it throws and the session stays as it is.
 */
function cms_current_admin(){
    static $checked = null;
    $id = $_SESSION['admin_id'] ?? null;
    if (!$id || $checked === (int)$id) {
        return $id ?: null;
    }
    $stmt = cms_get_db()->prepare('SELECT password FROM admin_users WHERE id=?');
    $stmt->execute([$id]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    // Logins from before there was a mark, and those by cookie, get theirs here.
    if ($row) {
        $mark = cms_admin_login_mark($row['password']);
        $_SESSION['admin_login_mark'] ??= $mark;
    }
    if (!$row || !hash_equals($mark, $_SESSION['admin_login_mark'])) {
        unset($_SESSION['admin_id'], $_SESSION['admin_login_mark'], $_SESSION['admin_logged_in'], $_SESSION['admin_lang']);
        return null;
    }
    $checked = (int)$id;
    return $id;
}

function cms_all_permissions(){
    return [
        'manage_admins'    => 'Manage Administrators',
        'manage_settings'  => 'Manage Site Settings',
        'manage_pages'     => 'Manage Custom Pages',
        'manage_signups'   => 'Manage Café Signups',
        'manage_news'      => 'Manage All News',
        'manage_store'     => 'Manage Storefront',
        'manage_game_stats'=> 'Manage Game Stats',
        'news_create'      => 'Create News',
        'news_edit'        => 'Edit News',
        'news_delete'      => 'Delete News',
        'manage_faq'       => 'Manage FAQ',
        'faq_add'          => 'Add FAQ',
        'faq_edit'         => 'Edit FAQ',
        'faq_delete'       => 'Delete FAQ',
        'faqcat_add'       => 'Add FAQ Category',
        'faqcat_edit'      => 'Edit FAQ Category',
        'faqcat_delete'    => 'Delete FAQ Category'
    ] + CMS_COMMUNITY_PERMISSIONS;
}

/**
 * An administrator's permissions as stored: 'all' or a comma list. Those of the
 * role go before their own. Null when there is no such administrator.
 */
function cms_admin_permissions(int $id): ?string
{
    static $cache = [];
    if (!isset($cache[$id])) {
        $db = cms_get_db();
        $row = $db->prepare('SELECT role_id, permissions FROM admin_users WHERE id=?');
        $row->execute([$id]);
        $info = $row->fetch(PDO::FETCH_ASSOC);
        if (!$info) {
            return null;
        }
        $perms = $info['permissions'];
        if ($info['role_id']) {
            $stmt = $db->prepare('SELECT permissions FROM admin_roles WHERE id=?');
            $stmt->execute([$info['role_id']]);
            $perms = $stmt->fetchColumn();
        }
        $cache[$id] = (string)$perms;
    }
    return $cache[$id];
}

function cms_has_permission($perm){
    $id = cms_current_admin();
    if(!$id) return false;

    return cms_permissions_include((string)cms_admin_permissions((int)$id), $perm);
}

/** Whether stored permissions ('all' or a comma list) cover one. */
function cms_permissions_include(string $perms, string $perm): bool
{
    if($perms==='') return false;
    if($perms==='all') return true;
    $list = array_map('trim', explode(',', $perms));
    if(in_array($perm,$list)) return true;
    $parents = [
        'news_create'  => 'manage_news',
        'news_edit'    => 'manage_news',
        'news_delete'  => 'manage_news',
        'faq_add'      => 'manage_faq',
        'faq_edit'     => 'manage_faq',
        'faq_delete'   => 'manage_faq',
        'faqcat_add'   => 'manage_faq',
        'faqcat_edit'  => 'manage_faq',
        'faqcat_delete'=> 'manage_faq'
    ];
    if(isset($parents[$perm]) && in_array($parents[$perm], $list)) return true;
    return false;
}

/**
 * Backward-compatible wrapper for cms_has_permission().
 *
 * Some legacy components still call cms_check_permission(); keep this
 * helper as a thin alias so those calls resolve correctly without
 * duplicating permission logic.
 *
 * @param string $perm Permission identifier to verify
 * @return bool        Whether the current admin has the permission
 */
function cms_check_permission($perm){
    return cms_has_permission($perm);
}

/**
 * Runs $do as soon as a permission check of this request has passed, or at once if
 * one has. $passed: a check has just passed.
 */
function cms_after_permission(?callable $do = null, bool $passed = false): void
{
    static $allowed = false, $waiting = [];
    $allowed = $allowed || $passed;
    if ($do) {
        $waiting[] = $do;
    }
    while ($allowed && $waiting) {
        array_shift($waiting)();
    }
}

function cms_require_permission($perm){
    if(!cms_has_permission($perm)){
        echo '<p>Access denied.</p>';
        include __DIR__.'/admin/admin_footer.php';
        exit;
    }
    cms_after_permission(null, true);
}

function cms_require_any_permission($perms){
    foreach($perms as $p){
        if(cms_has_permission($p)){
            cms_after_permission(null, true);
            return;
        }
    }
    echo '<p>Access denied.</p>';
    include __DIR__.'/admin/admin_footer.php';
    exit;
}

function cms_root_path(): string
{
    static $cached_root_path = null;
    if ($cached_root_path !== null) {
        return $cached_root_path;
    }

    // 1. Prefer config setting
    //    ("/" means the CMS sits at the web root)
    $setting = trim((string)cms_get_setting('root_path', ''));
    if ($setting !== '') {
        return $cached_root_path = rtrim($setting, '/');
    }

    // 2. Auto-detect from script name
    $script_name = $_SERVER['SCRIPT_NAME'] ?? '';

    // The cafe app has its own folder, and one of its pages sits a level
    // deeper again in cafe/secure, so everything from /cafe onwards is cut
    // off instead of a fixed number of levels. Without this the detection
    // below reads cafe/index.php as a CMS root file and reports
    // /<install>/cafe as the root, which breaks every link in the header.
    $cafe_pos = stripos($script_name, '/cafe/');
    if ($cafe_pos !== false) {
        $root_path = rtrim(substr($script_name, 0, $cafe_pos), '/');
        return $cached_root_path = ($root_path === '/' ? '' : $root_path);
    }

    // Enhanced patterns to handle all installation scenarios
    $patterns = [
        // Deep subfolder patterns (most specific first)
        '/cms/admin/'   => '/cms/admin',
        '/storefront/'  => '/storefront',
        '/cms/'         => '/cms',
    ];

    foreach ($patterns as $needle => $strip) {
        if (strpos($script_name, $needle) !== false) {
            $root_path = str_replace($strip, '', dirname($script_name));
            $root_path = rtrim(str_replace('\\', '/', $root_path), '/');
            return $cached_root_path = ($root_path === '/' ? '' : $root_path);
        }
    }

    // 3. Special handling for root installation 
    // If script is directly in a known CMS file, try to detect CMS structure
    // (dirname('/index.php') is "\" on Windows)
    $script_dir = str_replace('\\', '/', dirname($script_name));
    $script_base = basename($script_name, '.php');
    
    // Check if this looks like a CMS root file
    $cms_root_files = ['index', 'downloads', 'faq', 'news', 'cybercafes', 'content_servers'];
    if (in_array($script_base, $cms_root_files) || 
        file_exists($_SERVER['DOCUMENT_ROOT'] . $script_dir . '/cms/db.php') ||
        file_exists($_SERVER['DOCUMENT_ROOT'] . $script_dir . '/storefront/index.php')) {
        
        return $cached_root_path = ($script_dir === '/' ? '' : $script_dir);
    }

    // 4. Default fallback: parent directory
    $root_path = rtrim($script_dir, '/');
    return $cached_root_path = ($root_path === '/' ? '' : $root_path);
}


function cms_base_url(){
    // Use consistent logic with cms_root_path()
    return cms_root_path();
}

/**
 * Replace {{ BASE }} placeholders in content with the CMS base URL.
 * This mirrors Twig's {{ BASE }} variable for use in database content
 * such as news articles, allowing URLs to work regardless of CMS install path.
 *
 * Example: <a href="{{ BASE }}/app/123"> becomes <a href="/cms/app/123">
 *          (if CMS is installed at /cms/)
 *
 * @param string $content The content containing {{ BASE }} placeholders
 * @return string Content with placeholders replaced by actual base URL
 */
function cms_replace_base_urls(string $content): string {
    $base_url = cms_base_url();
    return str_replace('{{ BASE }}', $base_url, $content);
}

function cms_set_current_template(string $tpl): void {
    $GLOBALS['cms_current_template'] = basename($tpl, '.twig');
}

function cms_set_current_theme(string $theme): void {
    $GLOBALS['cms_current_theme'] = $theme;
}

function cms_get_current_theme(): string {
    if (!empty($GLOBALS['cms_current_theme'])) {
        return $GLOBALS['cms_current_theme'];
    }
    $theme = cms_get_setting('theme', '2004');
    // Ensure theme is never empty - fallback to '2004' if empty string
    return ($theme !== '' && $theme !== null) ? $theme : '2004';
}

/**
 * Sortable era rank for a public theme name: year * 10 + version, so
 * 2003_v1 => 20031, 2004 => 20040, 2007_v1 => 20071. Themes that are not
 * year-named (2002_forum, cache_test_theme, ...) return null.
 */
function cms_theme_era_rank(string $theme): ?int {
    if (!preg_match('/^(\d{4})(?:_v(\d+))?$/', $theme, $m)) {
        return null;
    }
    return (int)$m[1] * 10 + (isset($m[2]) ? (int)$m[2] : 0);
}

/**
 * "Select your preferred language" above the header, from archived_steampowered/2007/v2/index.html.
 * Only for show: the site has no translations yet, so choosing a language changes nothing.
 */
function cms_language_bar(string $map): string
{
    $options = '';
    foreach (['Danish', 'Dutch', 'English', 'Finnish', 'French', 'German', 'Italian', 'Japanese', 'Korean', 'Norwegian', 'Polish', 'Portuguese', 'Russian', 'Simplified Chinese', 'Traditional Chinese', 'Spanish', 'Swedish', 'Thai'] as $language) {
        $options .= '<option>' . $language . '</option>';
    }
    return '<div id="language_select" style="width: 100%; height: 55px; background-color: #c26413;"><table cellpadding="0" cellspacing="0" width="100%"><tr height="55">'
        . '<td width="119"><img src="' . htmlspecialchars($map) . '" align="left" alt=""></td><td width="20"></td>'
        . '<td align="left"><span style="font-family: Verdana; color: #222222; font-size: 10px;">Select your preferred language.</span><br>'
        . '<select style="margin-top: 3px;" onchange="this.selectedIndex = 0;"><option>- choose language -</option>' . $options . '</select></td></tr></table></div>';
}

/** Human-readable era for a theme, e.g. "2006 (version 2)". */
function cms_theme_era_label(string $theme): string {
    if (!preg_match('/^(\d{4})(?:_v(\d+))?$/', $theme, $m)) {
        return $theme;
    }
    return $m[1] . (isset($m[2]) ? ' (version ' . (int)$m[2] . ')' : '');
}

/**
 * Era-correct address of the network stats page. Sites before 2006_v2
 * linked to status/status.html; 2006_v2 and 2007 used index.php?area=stats;
 * 2008 moved it to /stats/.
 */
function cms_stats_url(?string $theme = null): string {
    return cms_stats_page_url('home', $theme);
}

/**
 * Era-correct address of one of the stats-section pages, or null when that
 * page did not exist yet (or any more) in the theme's era.
 *
 *   home              status/status.html (< 2006_v2), index.php?area=stats, /stats/ (2008+)
 *   content           index.php?area=content_stats, /stats/content/ (2008+)
 *   survey            status/survey.html (2006_v1+), /hwsurvey/ (2008+)
 *   csmarket          /stats/csmarket/ (2006_v2 - 2009)
 *   csmarket_algorithm /stats/csmarket/algorithm.html (2006_v2 - 2009)
 *   ep1               status/ep1/ (2006_v2+)
 *   ep2, ep2_achievements, tf2, tf2_achievements   status/{ep2,tf2}/... (2007_v2+)
 *
 * The 2008 theme is the "2008_v2" era (the v4 site); there is no earlier
 * 2008 theme, so anything that starts in 2008_v2 starts with it.
 */
function cms_stats_page_url(string $page, ?string $theme = null): ?string {
    $theme = $theme ?? cms_get_current_theme();
    $rank  = cms_theme_era_rank($theme) ?? 20080;
    switch ($page) {
        case 'home':
            $path = $rank < 20062 ? '/status/status.html' : ($rank < 20080 ? '/index.php?area=stats' : '/stats/');
            break;
        case 'content':
            $path = $rank < 20080 ? '/index.php?area=content_stats' : '/stats/content/';
            break;
        case 'survey':
            // The 2008 store moved the survey to the Steam Hardware Survey pages.
            $path = $rank < 20080 ? '/status/survey.html' : '/hwsurvey/';
            break;
        case 'csmarket':
            $path = ($rank >= 20062 && $rank < 20100) ? '/stats/csmarket/' : null;
            break;
        case 'csmarket_algorithm':
            $path = ($rank >= 20062 && $rank < 20100) ? '/stats/csmarket/algorithm.html' : null;
            break;
        case 'ep1':
            $path = $rank >= 20061 ? '/status/ep1/' : null;
            break;
        case 'ep2':
            $path = $rank >= 20072 ? '/status/ep2/ep2_stats.php' : null;
            break;
        case 'ep2_achievements':
            $path = $rank >= 20072 ? '/status/ep2/achievements.php' : null;
            break;
        case 'tf2':
            $path = $rank >= 20072 ? '/status/tf2/tf2_stats.php' : null;
            break;
        case 'tf2_achievements':
            $path = $rank >= 20072 ? '/status/tf2/achievements.php' : null;
            break;
        default:
            $path = null;
    }
    return $path === null ? null : cms_root_path() . $path;
}

function cms_get_current_page(): string {
    return $GLOBALS['cms_current_template'] ?? ($_GET['area'] ?? basename($_SERVER['SCRIPT_NAME'], '.php'));
}

function cms_set_header_logo_override(?string $path): void {
    if ($path === null) {
        unset($GLOBALS['cms_header_logo_override']);
    } else {
        $GLOBALS['cms_header_logo_override'] = $path;
    }
}

function cms_get_header_logo_override(): ?string {
    return $GLOBALS['cms_header_logo_override'] ?? null;
}

function cms_set_content_header_image(?string $path): void {
    if ($path === null || $path === '') {
        unset($GLOBALS['cms_content_header_image']);
    } else {
        $GLOBALS['cms_content_header_image'] = $path;
    }
}

function cms_get_content_header_image(): ?string {
    if (isset($GLOBALS['cms_content_header_image'])) {
        return $GLOBALS['cms_content_header_image'];
    }
    $img = cms_get_setting('content_header_image', '');
    return $img !== '' ? $img : null;
}

function cms_get_theme_header_data($theme, string $page = ''){
    global $cms_theme_header_cache;
    $cacheKey = $theme.'|'.$page;
    if (isset($cms_theme_header_cache[$cacheKey])) {
        return $cms_theme_header_cache[$cacheKey];
    }

    $db = cms_get_db();

    static $hasBold;
    if ($hasBold === null) {
        try {
            $db->query('SELECT bold FROM theme_headers LIMIT 1');
            $hasBold = true;
        } catch (PDOException $e) {
            if ($e->getCode() === '42S22') {
                $hasBold = false;
            } elseif ($e->getCode() === '42S02') {
                return ['logo' => '', 'spacer' => '', 'buttons' => []];
            } else {
                throw $e;
            }
        }
    }

    $cols = 'logo,text,img,hover,depressed,url,visible,spacer' . ($hasBold ? ',bold' : '');

    try {
        $stmt = $db->prepare("SELECT $cols FROM theme_headers WHERE theme=? AND page=? ORDER BY ord,id");
        $stmt->execute([$theme, $page]);
    } catch (PDOException $e) {
        if ($e->getCode() === '42S22') {
            // older schema without page column
            $stmt = $db->prepare("SELECT $cols FROM theme_headers WHERE theme=? ORDER BY ord,id");
            $stmt->execute([$theme]);
        } elseif ($e->getCode() === '42S02') {
            return ['logo' => '', 'spacer' => '', 'buttons' => []];
        } else {
            throw $e;
        }
    }

    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
    if (!$rows && $page !== '') {
        try {
            $stmt->execute([$theme, '']);
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            // ignore if schema lacks page column
        }
    }

    if (!$rows) {
        $cms_theme_header_cache[$cacheKey] = ['logo' => '', 'spacer' => '', 'buttons' => []];
        return $cms_theme_header_cache[$cacheKey];
    }

    $logo    = $rows[0]['logo'];
    $spacer  = $rows[0]['spacer'];
    $buttons = [];

    foreach ($rows as $r) {
        $buttons[] = [
            'text'     => $r['text'],
            'img'      => $r['img'],
            'hover'    => $r['hover'],
            'depressed'=> $r['depressed'],
            'url'      => $r['url'],
            'visible'  => $r['visible'],
            'bold'     => $hasBold ? (int)$r['bold'] : 0,
        ];
    }

    $cms_theme_header_cache[$cacheKey] = ['logo' => $logo, 'spacer' => $spacer, 'buttons' => $buttons];
    return $cms_theme_header_cache[$cacheKey];
}

function cms_get_theme_footer($theme)
{
    global $cms_theme_footer_cache;
    if (isset($cms_theme_footer_cache[$theme])) {
        return $cms_theme_footer_cache[$theme];
    }
    $db = cms_get_db();
    try {
        $stmt = $db->prepare('SELECT html FROM theme_footers WHERE theme=?');
        // Exact theme, then its year ('2007_v1' -> the '2007' row), then 2004.
        $html = false;
        foreach (array_unique([(string)$theme, substr((string)$theme, 0, 4), '2004']) as $key) {
            $stmt->execute([$key]);
            $html = $stmt->fetchColumn();
            if ($html !== false) {
                break;
            }
        }

        if ($html === false) {
            $cms_theme_footer_cache[$theme] = '';
            return '';
        }

        $cms_theme_footer_cache[$theme] = $html;
        return $html;
    } catch (PDOException $e) {
        if ($e->getCode() === '42S02') {
            $cms_theme_footer_cache[$theme] = '';
            return '';
        }
        throw $e;
    }
}

/**
 * The one footer renderer behind {{ footer() }}, for every theme.
 *
 * The footer text (copyright, legal links) is the theme's theme_footers row,
 * editable in the admin. Themes whose archived footer has more structure
 * than that text (2008/2009's v4 footer with the Valve logo and language
 * picker, 2010+'s v5 footer with its flyout menus) ship the structure as
 * themes/{theme}/layouts/partials/footer.twig, which places the DB text via
 * {{ legal|raw }}. Themes without a partial print the DB text as-is.
 *
 * $plain skips the partial, for layouts that draw their own footer frame
 * (the stats page, and the 2004 default layout other themes fall back to).
 */
function cms_render_footer(string $theme = '', bool $plain = false): string
{
    $theme = $theme !== '' ? $theme : cms_get_current_theme();
    $root_path = cms_root_path();
    if (!function_exists('cms_twig_env')) {
        // Hand-built PHP pages (cms/footer.php) load db.php without bootstrap.
        require_once __DIR__ . '/template_engine.php';
    }

    $html  = str_ireplace('{BASE}', '{{ BASE }}', (string)cms_get_theme_footer($theme));
    $legal = $html === '' ? '' : cms_twig_env('.')->createTemplate($html)->render(['BASE' => $root_path]);

    $partial = dirname(__DIR__) . "/themes/$theme/layouts/partials/footer.twig";
    if ($plain || !is_file($partial)) {
        return $legal;
    }
    return cms_twig_env(dirname($partial))->render('footer.twig', [
        'root'  => $root_path,
        'theme' => $theme,
        'legal' => $legal,
    ]);
}

function cms_get_theme_css($theme){
    global $cms_theme_css_cache;
    if (isset($cms_theme_css_cache[$theme])) {
        return $cms_theme_css_cache[$theme];
    }
    $db = cms_get_db();
    try {
        $stmt = $db->prepare('SELECT css_path FROM themes WHERE name=?');
        $stmt->execute([$theme]);
        $css = $stmt->fetchColumn();
        if($css===false || $css==='') {
            $cms_theme_css_cache[$theme] = 'steampowered02.css';
            return 'steampowered02.css';
        }
        $cms_theme_css_cache[$theme] = $css;
        return $css;
    } catch(PDOException $e){
        if(in_array($e->getCode(), ['42S02','42S22'])) {
            $cms_theme_css_cache[$theme] = 'steampowered02.css';
            return 'steampowered02.css';
        }
        throw $e;
    }
}

function cms_get_theme_setting(string $theme, string $name, $default = null){
    global $cms_theme_setting_cache;
    $cacheKey = $theme.'|'.$name;
    if (array_key_exists($cacheKey, $cms_theme_setting_cache)) {
        return $cms_theme_setting_cache[$cacheKey];
    }

    $db = cms_get_db();
    try {
        $stmt = $db->prepare('SELECT value FROM theme_settings WHERE theme=? AND name=?');
        $stmt->execute([$theme,$name]);
        $val = $stmt->fetchColumn();
        $cms_theme_setting_cache[$cacheKey] = $val!==false ? $val : $default;
        return $cms_theme_setting_cache[$cacheKey];
    } catch(PDOException $e){
        if($e->getCode()==='42S02') {
            $cms_theme_setting_cache[$cacheKey] = $default;
            return $default;
        }
        throw $e;
    }
}

function cms_get_theme_config(string $theme): array
{
    global $cms_theme_config_cache;
    if (isset($cms_theme_config_cache[$theme])) {
        return $cms_theme_config_cache[$theme];
    }
    $db = cms_get_db();
    try {
        $stmt = $db->prepare('SELECT name, value FROM theme_settings WHERE theme=?');
        $stmt->execute([$theme]);
        $rows = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);
        $cms_theme_config_cache[$theme] = $rows ?: [];
        return $cms_theme_config_cache[$theme];
    } catch (PDOException $e) {
        if ($e->getCode() === '42S02') {
            $cms_theme_config_cache[$theme] = [];
            return [];
        }
        throw $e;
    }
}

function cms_set_theme_setting(string $theme, string $name, $value){
    global $cms_theme_setting_cache, $cms_theme_config_cache;
    $db = cms_get_db();
    $stmt = $db->prepare('REPLACE INTO theme_settings(theme,name,value) VALUES(?,?,?)');
    $stmt->execute([$theme,$name,$value]);
    $cms_theme_setting_cache[$theme.'|'.$name] = $value;
    if (isset($cms_theme_config_cache[$theme])) {
        $cms_theme_config_cache[$theme][$name] = $value;
    }
}
function cms_nav_buttons_html($theme, string $spacer_style = '', ?string $spacer_override = null, ?string $spacer_color = null){
    $page    = cms_get_current_page();
    $data    = cms_get_theme_header_data($theme, $page);
    $buttons = $data['buttons'];
    $spacer  = $spacer_override !== null ? $spacer_override : ($data['spacer'] ?? '');
    $out = '';
    $first = true;
    $base = cms_base_url();
    foreach($buttons as $b){
        if(!$b['visible']) continue;
        $text = trim($b['text']);
        $url  = str_ireplace('{BASE}', $base, $b['url']);
        $url  = htmlspecialchars($url);
        $segment = '';
        if($b['img']){
            $imgPath = str_ireplace('{BASE}', $base, $b['img']);
            $img = htmlspecialchars($imgPath);
            $alt = htmlspecialchars($text);
            $segment = '<a href="'.$url.'"><img src="'.$img.'" alt="'.$alt.'"></a>';
        }else{
            $titleAttr = htmlspecialchars($text);
            $label = htmlspecialchars($text);
            if(in_array($theme, ['2002_v2','2003_v1']) && !empty($b['bold'])){
                $label = '<b>'.$label.'</b>';
            }
            $segment = '<a href="'.$url.'" title="'.$titleAttr.'">'.$label.'</a>';
        }
        if(!$first && $spacer !== ''){
            $styleParts = [];
            if($spacer_style){
                $styleParts[] = $spacer_style;
            }
            if($spacer_color && preg_match('/^#?[0-9a-fA-F]{3,6}$/', $spacer_color)){
                $color = ltrim($spacer_color,'#');
                $styleParts[] = 'color:#'.$color;
            }
            $style = $styleParts ? ' style="'.htmlspecialchars(implode(';', $styleParts)).'"' : '';
            $out .= '<span class="navSpacer"'.$style.'>'.$spacer.'</span>';
        }
        $out .= $segment;
        $first = false;
    }
    if(cms_current_admin() || isset($_COOKIE['cms_admin_token'])){
        if(!$first && $spacer !== ''){
            $styleParts = [];
            if($spacer_style){
                $styleParts[] = $spacer_style;
            }
            if($spacer_color && preg_match('/^#?[0-9a-fA-F]{3,6}$/', $spacer_color)){
                $color = ltrim($spacer_color,'#');
                $styleParts[] = 'color:#'.$color;
            }
            $style = $styleParts ? ' style="'.htmlspecialchars(implode(';', $styleParts)).'"' : '';
            $out .= '<span class="navSpacer"'.$style.'>'.$spacer.'</span>';
        }
        $base = cms_base_url();
        $out .= '<a href="'.$base.'/cms/admin/index.php" title="Admin">ADMIN</a>';
    }
    return $out;
}
/**
 * Visible header-bar buttons for a theme, from the theme_headers table, with
 * URLs and images resolved against the CMS root and the active item flagged.
 * Theme header partials (themes/{theme}/layouts/partials/header.twig) loop
 * over this; cms_header_buttons_html() renders the classic bar from it.
 */
function cms_header_buttons(string $theme): array {
    $data      = cms_get_theme_header_data($theme, cms_get_current_page());
    $base      = cms_base_url();
    $root_path = cms_root_path();
    $curArea   = (string)($_GET['area'] ?? '');
    // Pages reached by their own script (news.php, support.php, ...) rather
    // than index.php?area= light the same header item.
    if ($curArea === '') {
        $script  = strtolower(basename((string)($_SERVER['SCRIPT_NAME'] ?? '')));
        $curArea = [
            'news.php' => 'news', 'news_archive.php' => 'news', 'productnews.php' => 'news',
            'support.php' => 'support', 'faq.php' => 'support', 'troubleshooter.php' => 'support',
            'status.php' => 'stats', 'stats_pages.php' => 'stats', 'hwsurvey.php' => 'stats',
        ][$script] ?? (str_contains((string)($_SERVER['SCRIPT_NAME'] ?? ''), '/storefront/') && $script !== 'index.php' ? 'search' : '');
    }
    // The v5 store (2010+) lit STORE on every store page - search, product,
    // package and browse lists - not only the front page.
    $storeAreas = ['search', 'game', 'package', 'browse', 'all', 'games', 'packs', '3rdparty', 'free', 'media', 'cart', 'genre', 'storefront'];
    $storeLit   = (cms_theme_era_rank($theme) ?? 0) >= 20100 && in_array($curArea, $storeAreas, true);
    $resolve   = static function (string $u) use ($base, $root_path): string {
        $u = str_ireplace('{BASE}', $base, $u);
        if (strpos($u, '/') === 0) {
            return $root_path . $u;
        }
        if (preg_match('~^(index|support|contact)\.php~', $u)) {
            return $root_path . '/' . $u;
        }
        return $u;
    };
    $out = [];
    foreach ($data['buttons'] as $b) {
        if (!$b['visible']) {
            continue;
        }
        $url = (string)$b['url'];
        parse_str((string)parse_url($url, PHP_URL_QUERY), $q);
        $isHome = (bool)preg_match('~^/?(index\.php)?$~', $url);
        $out[] = [
            'text'   => trim((string)$b['text']),
            'url'    => $resolve($url),
            'img'    => $b['img'] ? $resolve((string)$b['img']) : '',
            'bold'   => (int)$b['bold'],
            'active' => $curArea === '' || $storeLit ? $isHome : (($q['area'] ?? null) === $curArea),
        ];
    }
    return $out;
}

function cms_header_buttons_html($theme, string $spacer_style = '', ?string $spacer_override = null, ?string $spacer_color = null){
    $data   = cms_get_theme_header_data($theme, cms_get_current_page());
    $spacer = $spacer_override !== null ? $spacer_override : ($data['spacer'] ?? '');
    $styleParts = [];
    if ($spacer_style) {
        $styleParts[] = $spacer_style;
    }
    if ($spacer_color && preg_match('/^#?[0-9a-fA-F]{3,6}$/', $spacer_color)) {
        $styleParts[] = 'color:#' . ltrim($spacer_color, '#');
    }
    $spacerHtml = '<span class="navSpacer"' . ($styleParts ? ' style="' . htmlspecialchars(implode(';', $styleParts)) . '"' : '') . '>' . $spacer . '</span>';

    $segments = [];
    foreach (cms_header_buttons((string)$theme) as $b) {
        $url  = htmlspecialchars($b['url']);
        $text = htmlspecialchars($b['text']);
        if ($b['img'] !== '') {
            $segments[] = '<a href="' . $url . '"><img src="' . htmlspecialchars($b['img']) . '" alt="' . $text . '"></a>';
        } else {
            $label = (in_array($theme, ['2002_v2', '2003_v1'], true) && $b['bold']) ? '<b>' . $text . '</b>' : $text;
            $segments[] = '<div class="globalNavItem"><a href="' . $url . '" title="' . $text . '"><span class="globalNavLink">' . $label . '</span></a></div>';
        }
    }
    return implode($spacer !== '' ? $spacerHtml : '', $segments);
}

function cms_render_header(string $theme, bool $with_buttons = true): string {
    cms_record_visit($_SERVER['REQUEST_URI'] ?? '');
    $data  = cms_get_theme_header_data($theme);
    $base  = cms_base_url();
    $root_path = cms_root_path();
    $logo  = $data['logo'] ?: '/images/steam_logo_onblack.gif';
    $override = cms_get_header_logo_override();
    if ($override !== null) {
        $logo = $override;
        if (!preg_match('~^(?:https?://|/)~', $logo)) {
            // A bare file name names a theme asset, and theme art lives under
            // images/, not at the theme root: themes/2006_v1/logo_steam_main.jpg
            // 404s while the file sits in themes/2006_v1/images/. Probe the
            // places a theme keeps art before falling back to the old guess.
            $rel  = ltrim($logo, '/');
            // Layouts write the name either bare ("logo_steam_main.jpg") or with
            // the folder they expect it in ("images/steam_logo_onblack.gif"), so
            // probe on the bare name too - otherwise the second form looks for
            // images/images/<name> everywhere and finds nothing.
            $name = basename($rel);
            $logo = "themes/$theme/$rel";
            foreach ([
                "themes/$theme/$rel",
                "themes/$theme/images/$rel",
                "themes/$theme/images/$name",
                "themes/$theme/storefront/images/$name",
                "images/$rel",
                "images/$name",
                "images/storefront/$name",
            ] as $candidate) {
                if (is_file(dirname(__DIR__) . '/' . $candidate)) {
                    $logo = $candidate;
                    break;
                }
            }
        }
    }
    
    // Make logo path absolute from CMS root
    if ($logo && $logo[0] == '/') {
        // Already absolute path, prepend root
        $logo = $root_path . $logo;
    } elseif ($logo && !preg_match('~^https?://~', $logo)) {
        // Relative path (like themes/xxx), make absolute from CMS root
        $logo = $root_path . '/' . ltrim($logo, '/');
    }

    // Themes whose archived header is not the classic logo + nav bar (2008's
    // v4 bar, 2010's v5 global header, ...) ship the markup as a Twig partial.
    // The links still come from theme_headers; only the shape is per theme.
    $partial = dirname(__DIR__) . "/themes/$theme/layouts/partials/header.twig";
    if (is_file($partial)) {
        if (function_exists('cms_require_template_engine')) {
            cms_require_template_engine();
        }
        // The theme's own logo: a header_logo() override comes from layouts
        // shared with older themes and names their art, not this bar's.
        $own = (string)($data['logo'] ?: '/images/steam_logo_onblack.gif');
        if (!preg_match('~^https?://~', $own)) {
            $own = $root_path . '/' . ltrim($own, '/');
        }
        return cms_twig_env(dirname($partial))->render('header.twig', [
            'root'         => $root_path,
            'logo'         => $own,
            'buttons'      => $with_buttons ? cms_header_buttons($theme) : [],
            'with_buttons' => $with_buttons,
            'theme'        => $theme,
        ]);
    }
    //
    // Check for theme-specific navbar.css override
    $base_path         = rtrim($base, '/');
    $theme_navbar_css  = "themes/$theme/css/navbar.css";
    $includes_navbar_css = "./includes/css/navbar.css";

    // Determine which navbar stylesheet to load. If the active theme provides
    // its own navbar.css it should completely replace the global one so that
    // duplicate rules do not conflict. Assign an ID so templates can reference
    // or replace the link if needed.
    if (is_file(dirname(__DIR__) . "/$theme_navbar_css")) {
        $navbar_css = $base_path . '/' . $theme_navbar_css;
    } else {
        $navbar_css = $includes_navbar_css;
    }
    $out  = '<link href="' . $navbar_css . '" rel="stylesheet" type="text/css" id="navbar-css">';
    if ($theme === '2007_v1' || $theme === '2007_v2') {
        $out .= cms_language_bar($base_path . "/themes/$theme/images/main/worldMap_languageSel.gif");
    }
    $out .= '<div style="min-width:850px;">';
    $logo_dimensions = in_array($theme, ['2006_v2', '2007_v1', '2007_v2'], true)
        ? ' height="38" width="165" style="height:38px;width:165px;"'
        : ' height="54" width="152"';
    $out .= '<div class="globalHeadBar_logo"><a href="'.$base.'/index.php"><img border="0" src="'.htmlspecialchars($logo).'" alt="[Valve]"'.$logo_dimensions.'></a></div>';

    $nav = $with_buttons ? cms_header_buttons_html($theme) : '';
    $out .= '<div class="globalHeadBar">'.$nav.'</div>';

    $out .= '</div><br clear="all">';
    return $out;
}


/** Folders in themes/ that are not site themes and are left out of every theme list. */
const CMS_NON_THEME_DIRS = ['_shared', 'cache_test_theme', 'examples', 'platform'];

function cms_refresh_themes(){
    $db = cms_get_db();
    $stmt = $db->prepare('REPLACE INTO themes(name, css_path) VALUES(?,?)');
    $base = dirname(__DIR__);
    foreach(glob($base.'/themes/*', GLOB_ONLYDIR) as $dir){
        $name = basename($dir);
        if(substr($name,-6) === '_admin') continue;
        if(in_array($name, CMS_NON_THEME_DIRS, true)) continue;
        $css = 'steampowered02.css';
        if(!file_exists("$dir/css/$css")){
            $css = file_exists("$dir/css/steampowered.css") ? 'steampowered.css' : '';
            if($css === ''){
                $files = glob("$dir/css/*.css");
                $css = $files ? basename($files[0]) : '';
            }
        }
        $css_path = $css ? 'css/'.$css : '';
        $stmt->execute([$name,$css_path]);

        $cfg_file = "$dir/config.php";
        if(file_exists($cfg_file)){
            $cfg = include $cfg_file;
            if(is_array($cfg)){
                foreach($cfg as $k=>$v){
                    cms_set_theme_setting($name, $k, (string)$v);
                }
            }
        }

        $sql_dir = "$dir/sql";
        if(is_dir($sql_dir)){
            foreach(glob($sql_dir.'/*.sql') as $sql){
                $hash = md5_file($sql);
                $key  = 'sql_'.basename($sql);
                $stored = cms_get_theme_setting($name, $key, '');
                if($stored !== $hash){
                    $db->exec(file_get_contents($sql));
                    cms_set_theme_setting($name, $key, $hash);
                }
            }
        }
    }
}

function cms_get_themes(){
    $db = cms_get_db();
    $res = $db->query('SELECT name FROM themes ORDER BY name');
    return $res ? array_values(array_diff($res->fetchAll(PDO::FETCH_COLUMN), CMS_NON_THEME_DIRS)) : [];
}


function cms_get_store_page(string $slug): array
{
    $db = cms_get_db();
    try {
        $stmt = $db->prepare('SELECT title, title_image AS titleimage FROM store_pages WHERE slug=?');
        $stmt->execute([$slug]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if(!$row) { return ['title' => '', 'titleimage' => '']; }
        return $row;
    } catch (PDOException $e) {
        if ($e->getCode() === '42S02') {
            return ['title' => '', 'titleimage' => ''];
        }
        throw $e;
    }
}

function cms_set_store_page(string $slug, string $title, string $image): void
{
    $db = cms_get_db();
    $stmt = $db->prepare('REPLACE INTO store_pages(slug,title,title_image) VALUES(?,?,?)');
    $stmt->execute([$slug,$title,$image]);
}

/**
 * Determine which appids the current visitor owns.
 *
 * The Steam client (and archived storefront links) pass the account's
 * owned SubIds via the "s" GET parameter (comma separated), e.g.
 * index.php?area=all&s=7,25,44 - mirrors Latest_2005_cms's HandleUserData().
 * The list is persisted in a cookie so it survives subsequent page loads
 * that don't repeat the ?s= parameter, then resolved to appids via
 * subscription_apps.
 */
function cms_get_owned_appids(): array
{
    static $cache = null;
    if ($cache !== null) {
        return $cache;
    }

    $subids = [];
    if (isset($_GET['s']) && preg_match('~^\d+(,\d+)*$~', $_GET['s'])) {
        $subids = array_map('intval', explode(',', $_GET['s']));
    }

    $cookieData = json_decode($_COOKIE['owndata'] ?? '', true);
    if (is_array($cookieData) && !empty($cookieData['s'])) {
        $subids = array_unique(array_merge($subids, array_map('intval', (array)$cookieData['s'])));
    }

    if ($subids && (!isset($cookieData['s']) || array_map('intval', (array)$cookieData['s']) !== $subids)) {
        setcookie('owndata', json_encode(['s' => $subids]), time() + 60 * 60 * 24 * 30, '/');
    }

    if (!$subids) {
        return $cache = [];
    }

    $db = cms_get_db();
    $placeholders = implode(',', array_fill(0, count($subids), '?'));
    $stmt = $db->prepare("SELECT DISTINCT appid FROM subscription_apps WHERE subid IN ($placeholders)");
    $stmt->execute($subids);
    return $cache = array_flip(array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN)));
}

function cms_get_app_screenshots(int $appid): array
{
    $db = cms_get_db();
    try {
        $stmt = $db->prepare('SELECT id,filename,hidden,ord FROM store_screenshots WHERE appid=? ORDER BY ord,id');
        $stmt->execute([$appid]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        if ($e->getCode() === '42S02') {
            return [];
        }
        throw $e;
    }
}

function cms_set_app_screenshot(int $appid, string $file, bool $hidden, int $ord): void
{
    $db = cms_get_db();
    $stmt = $db->prepare('INSERT INTO store_screenshots(appid,filename,hidden,ord) VALUES(?,?,?,?)');
    $stmt->execute([$appid,$file,$hidden?1:0,$ord]);
}

function cms_app_screenshot_fs_dir(int $appid): string
{
    return CMS_ROOT . '/storefront/images/apps/' . $appid . '/screenshots/';
}

function cms_app_header_fs_dir(int $appid): string
{
    return CMS_ROOT . '/storefront/apps/' . $appid . '/headers/';
}

function cms_app_screenshot_url(int $appid, string $file): string
{
    return rtrim(cms_base_url(), '/') . '/storefront/images/apps/' . $appid . '/screenshots/' . $file;
}

function cms_app_header_url(int $appid, string $file): string
{
    return rtrim(cms_base_url(), '/') . '/storefront/apps/' . $appid . '/headers/' . $file;
}

/**
 * Filesystem media for an app, read from /images/gfx/apps/<appid>/.
 *
 * That directory is the archived Steam layout: header.jpg plus a set of
 * screenshots named <id>.jpg (thumbnail), <id>_thumb.jpg / <id>.thumb.jpg
 * (thumbnails) and <id>.1024x768.jpg / <id>.800x600.jpg (full size). It is the
 * only source of art for third-party / back-catalog apps that carry no rows in
 * store_screenshots and no main_image in store_apps.
 *
 * @return array{header:?string,screenshots:array<int,array{id:string,thumb:string,full:array<string,string>}>}
 */
function cms_app_gfx_media(int $appid): array
{
    static $cache = [];
    if (isset($cache[$appid])) {
        return $cache[$appid];
    }

    $empty = ['header' => null, 'screenshots' => []];
    if ($appid <= 0) {
        return $cache[$appid] = $empty;
    }

    $dir = CMS_ROOT . '/images/gfx/apps/' . $appid;
    if (!is_dir($dir)) {
        return $cache[$appid] = $empty;
    }
    $files = scandir($dir);
    if ($files === false) {
        return $cache[$appid] = $empty;
    }
    $have = [];
    foreach ($files as $f) {
        if ($f !== '.' && $f !== '..') {
            $have[strtolower($f)] = $f;
        }
    }

    $base = rtrim(cms_base_url(), '/') . '/images/gfx/apps/' . $appid . '/';

    $header = null;
    foreach (['header.jpg', 'header.png', 'capsule_231x87.jpg', 'capsule_sm.jpg'] as $cand) {
        if (isset($have[$cand])) {
            $header = $base . $have[$cand];
            break;
        }
    }

    // Group every screenshot file under its numeric id, then pick the best
    // thumbnail and the widest full-size variant available for that id.
    // ids: "0000000132" (2004-2012) or "ss_<sha1>" (2012+); sizes: ".thumb", ".1024x768",
    // ".600x338", ".116x65" (the 2010+ strip thumbnail)
    $shots = [];
    foreach ($have as $lower => $orig) {
        if (!preg_match('/^(\d{3,12}|ss_[0-9a-f]{40})(?:[._](thumb|\d+x\d+))?\.(jpg|jpeg|png|gif)$/', $lower, $m)) {
            continue;
        }
        $id      = $m[1];
        $variant = $m[2] ?? '';
        $shots[$id][$variant] = $orig;
    }

    $screenshots = [];
    uksort($shots, static function ($a, $b) {   // newest id first, matching the archived pages
        return [ctype_digit((string)$b) ? (int)$b : 0, (string)$a] <=> [ctype_digit((string)$a) ? (int)$a : 0, (string)$b];
    });
    foreach ($shots as $id => $variants) {
        $thumb = null;
        foreach (['thumb', ''] as $v) {
            if (isset($variants[$v])) {
                $thumb = $base . $variants[$v];
                break;
            }
        }
        $full = [];
        $small = [];
        foreach ($variants as $v => $file) {
            if (preg_match('/^(\d+)x\d+$/', (string)$v, $m)) {
                if ((int)$m[1] <= 200) {
                    $small[(int)$m[1]] = $base . $file;     // 116x65 strip thumbnail
                } else {
                    $full[$m[1]] = $base . $file;
                }
            }
        }
        if ($thumb === null && $small) {
            ksort($small);
            $thumb = reset($small);
        }
        if ($thumb === null && $full) {
            ksort($full, SORT_NUMERIC);
            $thumb = reset($full);
        }
        if ($thumb === null) {
            continue;
        }
        if (!$full && isset($variants[''])) {
            $full['1024'] = $base . $variants[''];
        }
        $screenshots[] = ['id' => (string)$id, 'thumb' => $thumb, 'full' => $full];
    }

    return $cache[$appid] = ['header' => $header, 'screenshots' => $screenshots];
}

/**
 * Pick the full-size screenshot URL closest to the requested popup width.
 */
function cms_app_gfx_full_url(array $shot, string $size = '1024'): string
{
    if (isset($shot['full'][$size])) {
        return $shot['full'][$size];
    }
    if (!$shot['full']) {
        return $shot['thumb'];
    }
    $widths = array_map('intval', array_keys($shot['full']));
    rsort($widths);
    foreach ($widths as $w) {
        if ($w <= (int)$size) {
            return $shot['full'][(string)$w];
        }
    }
    return $shot['full'][(string)$widths[count($widths) - 1]];
}

/**
 * Small capsule art for an app, used by the 2008/2009 package contents list.
 */
function cms_app_capsule_url(int $appid): ?string
{
    static $cache = [];
    if (isset($cache[$appid])) {
        return $cache[$appid];
    }
    if ($appid <= 0) {
        return $cache[$appid] = null;
    }
    $dir = CMS_ROOT . '/images/gfx/apps/' . $appid . '/';
    foreach (['capsule_sm_120.jpg', 'capsule_sm.jpg', 'capsule_231x87.jpg'] as $file) {
        if (is_file($dir . $file)) {
            return $cache[$appid] = rtrim(cms_base_url(), '/') . '/images/gfx/apps/' . $appid . '/' . $file;
        }
    }
    return $cache[$appid] = null;
}

/**
 * ESRB art for an app, from game_details.game_rating ("E", "E10+", "T", "M").
 *
 * Returns null when the app carries no rating or the matching gif is absent,
 * so the caller can leave the ratings block out entirely as the archived
 * pages did for unrated products.
 */
function cms_app_rating_image(int $appid): ?string
{
    static $cache = [];
    if (isset($cache[$appid])) {
        return $cache[$appid];
    }
    $rating = '';
    try {
        $db   = cms_get_db();
        $stmt = $db->prepare('SELECT game_rating FROM game_details WHERE app_id=?');
        $stmt->execute([$appid]);
        $rating = trim((string)($stmt->fetchColumn() ?: ''));
    } catch (PDOException $e) {
        $rating = '';
    }
    if ($rating === '') {
        return $cache[$appid] = null;
    }
    $slug = strtolower(preg_replace('/[^A-Za-z0-9]/', '', $rating));
    $slug = $slug === 'e10plus' ? 'e10' : $slug;
    $file = 'esrb_' . $slug . '.gif';
    if (!is_file(CMS_ROOT . '/images/ratings/' . $file)) {
        return $cache[$appid] = null;
    }
    return $cache[$appid] = rtrim(cms_base_url(), '/') . '/images/ratings/' . $file;
}

/**
 * Product kind for the 2008/2009 storefront, which renders a different column
 * layout per kind: 'video', 'demo', 'mod' or 'game'.
 */
function cms_app_product_kind(int $appid): string
{
    static $cache = [];
    if (isset($cache[$appid])) {
        return $cache[$appid];
    }
    $db = cms_get_db();
    try {
        $stmt = $db->prepare('SELECT 1 FROM trailers WHERE trailer_app_id=? LIMIT 1');
        $stmt->execute([$appid]);
        if ($stmt->fetchColumn()) {
            return $cache[$appid] = 'video';
        }
    } catch (PDOException $e) {
        // table absent on older installs
    }
    try {
        $stmt = $db->prepare('SELECT category_id FROM app_categories WHERE appid=?');
        $stmt->execute([$appid]);
        $cats = array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));
        if (in_array(10, $cats, true)) {
            return $cache[$appid] = 'demo';
        }
        if (array_intersect([6, 7], $cats)) {
            return $cache[$appid] = 'mod';
        }
    } catch (PDOException $e) {
        // table absent on older installs
    }
    return $cache[$appid] = 'game';
}

/**
 * Package banner art, read from /images/gfx/subs/<subid>/header.jpg.
 *
 * The 2006+ package page drops this 710px banner straight into the content
 * column; packages without their own art fall back to the generic header the
 * template supplies.
 */
function cms_sub_header_image_url(int $subid): ?string
{
    static $cache = [];
    if (isset($cache[$subid])) {
        return $cache[$subid];
    }
    if ($subid <= 0) {
        return $cache[$subid] = null;
    }
    $dir = CMS_ROOT . '/images/gfx/subs/' . $subid . '/';
    foreach (['header.jpg', 'header.png', 'header.gif'] as $file) {
        if (is_file($dir . $file)) {
            return $cache[$subid] = rtrim(cms_base_url(), '/') . '/images/gfx/subs/' . $subid . '/' . $file;
        }
    }
    return $cache[$subid] = null;
}

/**
 * Normalized screenshot list for an app, in the order the storefront shows it.
 *
 * Managed screenshots (store_screenshots, then the legacy store_apps.images
 * JSON) win; apps with neither fall back to /images/gfx/apps/<appid>/.
 *
 * @return array<int,array{id:string,thumb:string,full:array<string,string>}>
 */
function cms_app_screenshot_list(int $appid): array
{
    static $cache = [];
    if (isset($cache[$appid])) {
        return $cache[$appid];
    }

    $files = [];
    try {
        $rows = cms_get_app_screenshots($appid);
        if ($rows) {
            $files = array_column(array_filter($rows, fn($r) => empty($r['hidden'])), 'filename');
        }
    } catch (Exception $e) {
        $files = [];
    }
    if (!$files) {
        try {
            $db   = cms_get_db();
            $stmt = $db->prepare('SELECT images FROM store_apps WHERE appid=?');
            $stmt->execute([$appid]);
            $files = json_decode((string)($stmt->fetchColumn() ?: '[]'), true) ?: [];
        } catch (Exception $e) {
            $files = [];
        }
    }

    if (!$files) {
        return $cache[$appid] = cms_app_gfx_media($appid)['screenshots'];
    }

    $dir  = CMS_ROOT . '/storefront/images/apps/' . $appid . '/screenshots/';
    $list = [];
    foreach ($files as $file) {
        $file = basename((string)$file);
        if ($file === '') {
            continue;
        }
        $id   = preg_replace('/(_thumb|\.thumb)?\.(jpg|jpeg|png|gif)$/i', '', $file);
        $full = preg_replace('/_thumb(\.[a-z]+)$/i', '$1', $file);
        if (!is_file($dir . $full)) {
            $full = $file;
        }
        $list[] = [
            'id'    => $id,
            'thumb' => cms_app_screenshot_url($appid, $file),
            'full'  => ['1024' => cms_app_screenshot_url($appid, $full)],
        ];
    }

    return $cache[$appid] = $list;
}

/**
 * Header art for an app's 2006+ detail page.
 *
 * store_apps.main_image holds a screenshot thumbnail for most rows, so it is
 * only honoured when it actually names header/capsule art; everything else
 * comes from the archived /images/gfx/apps/<appid>/ directory.
 */
function cms_app_header_image_url(int $appid, ?string $main_image = null): ?string
{
    $main_image = trim((string)$main_image);
    if ($main_image !== '' && preg_match('/header|capsule/i', $main_image)) {
        if (preg_match('~^(?:https?:)?//|^/~', $main_image)) {
            return $main_image;
        }
        $rel = ltrim($main_image, '/');
        foreach ([
            ['/images/gfx/apps/' . $appid . '/', $rel],
            ['/storefront/images/apps/' . $appid . '/', $rel],
        ] as [$prefix, $file]) {
            if (is_file(CMS_ROOT . $prefix . $file)) {
                return rtrim(cms_base_url(), '/') . $prefix . $file;
            }
        }
    }
    return cms_app_gfx_media($appid)['header'];
}

function cms_admin_language(?int $userId = null): string
{
    if ($userId === null) {
        if (isset($_SESSION['admin_lang'])) {
            return $_SESSION['admin_lang'];
        }
        $userId = cms_current_admin();
    }
    $db = cms_get_db();
    try {
        $stmt = $db->prepare('SELECT language FROM admin_users WHERE id=?');
        $stmt->execute([$userId]);
        $lang = $stmt->fetchColumn();
    } catch (PDOException $e) {
        if ($e->getCode() === '42S22') {
            return 'en';
        }
        throw $e;
    }
    $lang = $lang ?: 'en';
    if ($userId === cms_current_admin()) {
        $_SESSION['admin_lang'] = $lang;
    }
    return $lang;
}

function cms_admin_translate(string $key): string
{
    $lang = cms_admin_language();
    static $cache = [];
    if (!isset($cache[$lang])) {
        $json = cms_get_setting('admin_translations_' . $lang, '{}');
        $cache[$lang] = json_decode($json, true) ?: [];
    }
    return $cache[$lang][$key] ?? $key;
}

function cms_get_unread_notifications(int $userId): array
{
    // PERFORMANCE: Cache unread notifications in session for 30 seconds to avoid DB hits on every page load
    $cache_key = 'unread_notes_' . $userId;
    if (isset($_SESSION[$cache_key]) && isset($_SESSION[$cache_key . '_time']) && time() - $_SESSION[$cache_key . '_time'] < 30) {
        return $_SESSION[$cache_key];
    }
    
    $db = cms_get_db();
    try {
        $stmt = $db->prepare('SELECT id,type,message FROM notifications WHERE is_read = 0 AND (admin_id = ? OR admin_id = 0) ORDER BY created DESC');
        $stmt->execute([$userId]);
        $res = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $_SESSION[$cache_key] = $res;
        $_SESSION[$cache_key . '_time'] = time();
        return $res;
    } catch (PDOException $e) {
        if ($e->getCode() === '42S02') {
            return [];
        }
        throw $e;
    }
}

function cms_mark_notification_read(int $id): void
{
    $db = cms_get_db();
    $stmt = $db->prepare('UPDATE notifications SET is_read=1 WHERE id=?');
    $stmt->execute([$id]);
    unset($_SESSION['unread_notes_' . cms_current_admin()]);
}

function cms_create_notification(string $type, string $message, int $adminId = 0): void
{
    $db = cms_get_db();
    $db->exec('CREATE TABLE IF NOT EXISTS notifications (
        id INT AUTO_INCREMENT PRIMARY KEY,
        admin_id INT DEFAULT 0,
        type VARCHAR(50) NOT NULL,
        message TEXT NOT NULL,
        data JSON NULL,
        is_read TINYINT(1) DEFAULT 0,
        created TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )');
    $stmt = $db->prepare('INSERT INTO notifications(admin_id,type,message) VALUES(?,?,?)');
    $stmt->execute([$adminId, $type, $message]);
}

function cms_admin_log(string $action, ?int $userId = null): void
{
    $db = cms_get_db();
    if ($userId === null) {
        $userId = cms_current_admin();
    }
    $stmt = $db->prepare('INSERT INTO admin_logs(`user`, action, ts) VALUES(?,?,NOW())');
    $stmt->execute([$userId, $action]);
}

function cms_get_help_text(string $page, string $field): string
{
    $db = cms_get_db();
    try {
        $stmt = $db->prepare('SELECT content FROM help_texts WHERE page=? AND field=?');
        $stmt->execute([$page, $field]);
        $txt = $stmt->fetchColumn();
        return $txt !== false ? $txt : '';
    } catch (PDOException $e) {
        if ($e->getCode() === '42S02') return '';
        throw $e;
    }
}

function cms_help_icon(string $page, string $field): string
{
    $text = cms_get_help_text($page, $field);
    if ($text === '') return '';
    $esc = htmlspecialchars($text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    return '<span class="help-icon" data-help="' . $esc . '" tabindex="0" role="button" aria-label="Help">?</span>';
}

function cms_get_sidebar_sections_html(string $theme, bool $for_admin = false): string
{
    static $sectionCache = [];
    $cacheKey = $theme . '|' . ($for_admin ? '1' : '0');
    if (isset($sectionCache[$cacheKey])) {
        return $sectionCache[$cacheKey];
    }

    $db = cms_get_db();
    try {
        $stmt = cms_get_prepared_statement(
            'SELECT v.variant_id, s.section_id, s.title, v.icon_path, v.is_collapsible, v.collapsible_id, v.has_icicles, v.html_content
             FROM sidebar_sections s
             JOIN sidebar_section_variants v ON s.section_id = v.section_id
             WHERE FIND_IN_SET(?, v.theme_list)
             ORDER BY v.sort_order, s.section_id'
        );
        $stmt->execute([$theme]);
        $sections = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        if ($e->getCode() === '42S02') {
            return '';
        }
        throw $e;
    }

    $out = '';
    foreach ($sections as $section) {
        $sid = (int)$section['section_id'];
        $vid = (int)$section['variant_id'];
        $html = $section['html_content'];
        if (strpos($html, '{{entries}}') !== false) {
            $estmt = cms_get_prepared_statement(
                'SELECT entry_content FROM sidebar_section_entries WHERE parent_variant_id=? AND (theme_list IS NULL OR theme_list="" OR FIND_IN_SET(?, theme_list)) ORDER BY entry_order'
            );
            $estmt->execute([$vid, $theme]);
            $entries = '';
            foreach ($estmt->fetchAll(PDO::FETCH_ASSOC) as $erow) {
                $entries .= $erow['entry_content'];
            }
            $html = str_replace('{{entries}}', $entries, $html);
        }
        $icon = $section['icon_path'] ? '<img src="' . htmlspecialchars($section['icon_path'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '" alt="" align="absmiddle"> ' : '';
        $title = trim($section['title']);
        $titleEsc = htmlspecialchars($title, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $html = cms_render_string($html, [], dirname(__DIR__) . '/themes/' . $theme);
        if (!empty($section['has_icicles']) && in_array($theme, ['2007_v1','2007_v2'], true)) {
            $style = 'background-image: url(./images/ice/ice_right.jpg); background-repeat: no-repeat;';
            if (preg_match('/^<([a-z0-9]+)([^>]*)style="([^"]*)"/i', $html)) {
                $html = preg_replace('/^<([a-z0-9]+)([^>]*)style="([^"]*)"/i', '<$1$2style="$3 ' . $style . '"', $html, 1);
            } else {
                $html = preg_replace('/^<([a-z0-9]+)([^>]*)>/i', '<$1$2 style="' . $style . '">', $html, 1);
            }
        }
        $hasTitle = $titleEsc !== '';
        if ($for_admin) {
            $out .= '<div class="sidebar-section" data-id="' . $sid . '">';
            if ($hasTitle) {
                $out .= '<h1>' . $icon . $titleEsc . '</h1>';
            }
            $out .= '<div class="section-controls"><button class="edit-section" data-id="' . $sid
                . '">Edit</button> <button class="delete-section" data-id="' . $sid . '">Delete</button></div>'
                . $html;
            if ($hasTitle) {
                $out .= '<div class="rightColHr"></div>';
            }
            $out .= '</div>';
        } else {
            if ($hasTitle && in_array($theme, ['2007_v1', '2007_v2'], true)) {
                // The grey bars of the 2007 pages. A collapsible section remembers its state in a
                // cookie (js/collapse.js); at first only the catalog is open, as archived.
                $fold = !empty($section['is_collapsible']) && preg_match('/^\w+$/', (string)$section['collapsible_id']) ? $section['collapsible_id'] : '';
                $out .= '<div class="usr_edit_right_header"' . ($fold ? ' onclick="toggle_section(\'' . $fold . '\');" style="cursor: pointer;"' : '') . '><div style="float:left;">' . $titleEsc . '</div>'
                    . ($fold ? '<div class="usr_edit_right_control"><img id="' . $fold . '_header" src="ico/ico_arrow_dn.gif" width="14" height="14" border="0" alt=""></div>' : '') . '</div>'
                    . ($fold ? '<div id="' . $fold . '_content">' . $html . '<br clear="all"></div><script type="text/javascript">check_section(\'' . $fold . '\', \'' . ($fold === 'browseCatalog' ? 'open' : 'closed') . '\');</script>'
                        : $html . '<br clear="left"><div class="rightColHr"></div>');
            } elseif ($hasTitle) {
                $out .= '<h1>' . $icon . $titleEsc . '</h1>' . $html . '<div class="rightColHr"></div>';
            } else {
                $out .= $html;
            }
        }
    }
    $sectionCache[$cacheKey] = $out;
    return $out;
}

function cms_get_csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function cms_verify_csrf(string $token): bool
{
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

function cms_log_php_error(string $level, string $message, string $file, int $line): void
{
    try {
        $db = cms_get_db();
        $stmt = $db->prepare(
            'INSERT INTO error_logs(level, message, file, line, created) VALUES(?,?,?,?,NOW())'
        );
        $stmt->execute([$level, $message, $file, $line]);
    } catch (Throwable $e) {
        // ignore logging failures
    }
}

function cms_log_missing_file(string $path): void
{
    cms_log_php_error('missing_file', 'Missing file: ' . $path, $path, 0);
}

function cms_error_handler(int $errno, string $errstr, string $errfile, int $errline): bool
{
    $root = realpath(CMS_ROOT);
    if ($root && str_starts_with(realpath($errfile), $root)) {
        $levels = [
            E_ERROR             => 'error',
            E_WARNING           => 'warning',
            E_PARSE             => 'parse',
            E_NOTICE            => 'notice',
            E_CORE_ERROR        => 'core_error',
            E_CORE_WARNING      => 'core_warning',
            E_COMPILE_ERROR     => 'compile_error',
            E_COMPILE_WARNING   => 'compile_warning',
            E_USER_ERROR        => 'user_error',
            E_USER_WARNING      => 'user_warning',
            E_USER_NOTICE       => 'user_notice',
            E_STRICT            => 'strict',
            E_RECOVERABLE_ERROR => 'recoverable_error',
            E_DEPRECATED        => 'deprecated',
            E_USER_DEPRECATED   => 'user_deprecated',
        ];
        $level = $levels[$errno] ?? 'error';
        cms_log_php_error($level, $errstr, $errfile, $errline);
    }
    return false;
}

function cms_exception_handler(Throwable $e): void
{
    $root = realpath(CMS_ROOT);
    if ($root && str_starts_with(realpath($e->getFile()), $root)) {
        cms_log_php_error('exception', $e->getMessage(), $e->getFile(), $e->getLine());
    }
    throw $e;
}

function cms_shutdown_handler(): void
{
    $err = error_get_last();
    if ($err && in_array($err['type'], [E_ERROR, E_CORE_ERROR, E_COMPILE_ERROR, E_PARSE], true)) {
        cms_error_handler($err['type'], $err['message'], $err['file'], $err['line']);
    }
}


error_reporting(E_ALL);
set_error_handler('cms_error_handler', E_ALL);
set_exception_handler('cms_exception_handler');
register_shutdown_function('cms_shutdown_handler');
?>
