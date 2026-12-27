<?php
/**
 * Between the CMS and the community (community/), which keeps its own site,
 * database and logins. The admin pages use the community's shared functions
 * (community/include/manage/) and its database, never its web address and never
 * its global.php.
 *
 * A community page of the admin panel starts with
 *
 *     require_once __DIR__ . '/../community_bridge.php';
 *     $actor = cms_community_page('community_members.php');
 *     require_once __DIR__ . '/admin_header.php';
 */
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/community_pages.php';
require_once __DIR__ . '/admin_accounts.php';

if (!defined('CMS_COMMUNITY_DATABASE')) {
    define('CMS_COMMUNITY_DATABASE', 'stmserver');   // the emulator's, see also steam_users.php
}

function cms_community_load_file(): string
{
    return CMS_ROOT . '/community/include/manage/load.php';
}

/**
 * Whether the community is installed and its database is there. Cheap enough for
 * every admin page: that database is on the CMS's own server, so the connection
 * that is open anyway answers it and there is nothing to wait for.
 */
function cms_community_available(): bool
{
    if (!is_file(cms_community_load_file())) {
        return false;
    }
    try {
        cms_get_db()->query('SELECT 1 FROM `' . CMS_COMMUNITY_DATABASE . '`.userregistry LIMIT 1')->fetchAll();
        return true;
    } catch (PDOException $e) {
        return false;
    }
}

/** The community's database, connected on first use with the CMS's own login data. */
function cms_community_db(): PDO
{
    static $db = null;
    if ($db === null) {
        $cfg = include __DIR__ . '/config.php';
        try {
            $db = new PDO('mysql:host=' . cms_db_host($cfg['host'] ?? '127.0.0.1') . ";port={$cfg['port']};dbname=" . CMS_COMMUNITY_DATABASE . ';charset=utf8mb4',
                $cfg['user'], $cfg['pass'], [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_EMULATE_PREPARES => false,
                    PDO::ATTR_TIMEOUT => 5,
                ]);
        } catch (PDOException $e) {
            // Not passed on: it holds the login data.
            throw new RuntimeException('The community database cannot be reached.');
        }
    }
    return $db;
}

/** The logged-in administrator, as the community's shared functions want them. */
function cms_community_actor(): ManageActor
{
    $id = (int)cms_current_admin();
    $permissions = cms_admin_permissions($id);
    if ($permissions === null) {
        throw new RuntimeException('Nobody is logged in.');
    }
    require_once cms_community_load_file();
    return ManageActor::cms($id, $permissions, cms_admin_steam_account($id), $_SERVER['REMOTE_ADDR'] ?? null);
}

/**
 * Host (and port) of the community's own site, or '' when it has no name of its
 * own: community_domainname and community_port of emulator.ini, read as the
 * emulator's config.py does (the last value counts, ; and # start a comment).
 */
function cms_community_host(string $iniFile): string
{
    $values = ['community_domainname' => '', 'community_port' => ''];
    if (is_file($iniFile) && preg_match_all('/^[ \t]*(community_domainname|community_port)[ \t]*[=:][ \t]*(?:"([^"\r\n]*)"|\'([^\'\r\n]*)\'|([^;#\r\n]*))/mi',
            (string)file_get_contents($iniFile), $found, PREG_SET_ORDER)) {
        foreach ($found as $match) {
            $values[strtolower($match[1])] = trim(implode('', array_slice($match, 2)));
        }
    }
    $host = $values['community_domainname'];
    if (!preg_match('/\A[a-z0-9.-]+(:\d+)?\z/i', $host)) {
        return '';
    }
    $port = $values['community_port'] !== '' ? $values['community_port'] : '443';
    // Plain HTTP on every port, also on 443.
    return str_contains($host, ':') || $port === '80' || !ctype_digit($port) ? $host : "$host:$port";
}

/** Address of a page of the community, for links. */
function cms_community_url(string $path): string
{
    static $host = null;
    $host ??= cms_community_host(dirname(CMS_ROOT, 2) . '/emulator.ini');
    return ($host !== '' ? 'http://' . $host : cms_base_url() . '/community') . '/' . ltrim($path, '/');
}

// ---------------------------------------------------------------- admin pages

/** Whether the administrator has one of the permissions of a community page. */
function cms_community_allows(string $file): bool
{
    foreach (CMS_COMMUNITY_PAGES[$file][2] ?? [] as $permission) {
        if (cms_has_permission($permission)) {
            return true;
        }
    }
    return false;
}

/**
 * The menu without the community pages that are not there or not allowed, and
 * without their parent when nothing is left below it. The database is asked last
 * and only if a page would be shown.
 */
function cms_community_filter_menu(array $nav): array
{
    $available = null;
    $nav = array_filter($nav, function (array $item) use (&$available): bool {
        $file = $item['file'] ?? '';
        return !isset(CMS_COMMUNITY_PAGES[$file])
            || is_file(CMS_ROOT . '/cms/admin/' . $file) && cms_community_allows($file) && ($available ??= cms_community_available());
    });
    foreach ($nav as $item) {
        if (($item['parent'] ?? '') === CMS_COMMUNITY_MENU && ($item['visible'] ?? 1)) {
            return array_values($nav);
        }
    }
    return array_values(array_filter($nav, fn(array $item): bool => ($item['file'] ?? '') !== CMS_COMMUNITY_MENU));
}

/**
 * Start of every community page, before admin_header.php: ends the request unless
 * somebody is logged in who may use the page and the community is available.
 * Returns who acts.
 */
function cms_community_page(string $file): ManageActor
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_start();
    }
    $ajax = strtolower($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'xmlhttprequest';
    try {
        if ($ajax && !cms_current_admin() && !cms_validate_admin_token((string)($_COOKIE['cms_admin_token'] ?? ''))) {
            cms_community_refuse('Please log in again.', true);
        }
        // Logs in by cookie, or goes to the login page.
        require_once __DIR__ . '/admin/admin_auth.php';

        if (!cms_community_allows($file)) {
            try {
                cms_admin_log('Access denied: ' . $file);
            } catch (PDOException $e) {
                // The administrator was deleted meanwhile, or the log fails: still refused.
                error_log('Could not log a refused admin page: ' . $file);
            }
            cms_community_refuse('Access denied.', $ajax);
        }
        if (!cms_community_available()) {
            cms_community_refuse('The community is not available at the moment.', $ajax, 503);
        }
        return cms_community_actor();
    } catch (PDOException $e) {
        cms_database_unavailable($ajax);
    }
}

/** Ends the request with a message: JSON for scripts, else a page of the panel. */
function cms_community_refuse(string $message, bool $ajax, int $status = 403): never
{
    http_response_code($status);
    if ($ajax) {
        header('Content-Type: application/json');
        echo json_encode(['ok' => false, 'message' => $message]);
        exit;
    }
    // Header and footer share their variables, so both are included here.
    require __DIR__ . '/admin/admin_header.php';
    echo '<p>' . htmlspecialchars($message) . '</p>';
    include __DIR__ . '/admin/admin_footer.php';
    exit;
}

// ------------------------------------------------ Steam account of an administrator

/** The linked account, or null. Also null while the column is missing. */
function cms_admin_steam_account(int $adminId): ?int
{
    try {
        $stmt = cms_get_db()->prepare('SELECT steam_account_id FROM admin_users WHERE id = ?');
        $stmt->execute([$adminId]);
        $account = $stmt->fetchColumn();
    } catch (PDOException $e) {
        if ($e->getCode() === '42S22') {
            return null;
        }
        throw $e;
    }
    return $account ? (int)$account : null;
}

/** Whether accounts can be linked: sql/install_admin_steam_account.php was run. */
function cms_admin_steam_ready(): bool
{
    return (bool)cms_get_db()->query("SHOW COLUMNS FROM admin_users LIKE 'steam_account_id'")->fetch();
}

/** Account number of a SteamID (7656..., STEAM_0:0:1, [U:1:2]) or of a plain number, or null. */
function cms_steam_account_number(string $text): ?int
{
    // The number in a SteamID is twice the UniqueID, so STEAM_0:1:x is nobody.
    if (preg_match('/\ASTEAM_[0-5]:0:(\d{1,10})\z/i', $text, $m)) {
        return (int)$m[1];
    }
    if (preg_match('/\A\[?U:1:(\d{1,10})\]?\z/i', $text, $m)) {
        return $m[1] % 2 ? null : intdiv((int)$m[1], 2);
    }
    if (preg_match('/\A7656\d{13}\z/', $text)) {
        $number = (int)$text - 76561197960265728;
        return $number < 0 || $number % 2 ? null : intdiv($number, 2);
    }
    return preg_match('/\A\d{1,10}\z/', $text) ? (int)$text : null;
}

/**
 * The account name as SQL, for a query on userregistry u. Old accounts have their email
 * address as name: without community_members an administrator sees "Account 5" instead
 * and does not find them by it, as on the community pages.
 */
function cms_steam_account_name_sql(): string
{
    require_once cms_community_load_file();
    return ManageAccountNameSql(cms_has_permission('community_members'));
}

/** Steam accounts by part of the name or by SteamID, at most 20: UniqueID => account name. */
function cms_find_steam_accounts(string $search): array
{
    $search = trim($search);
    // Account names have no other characters, and the column cannot be compared with all.
    if (!preg_match('/\A[\x20-\x7E]{1,64}\z/', $search)) {
        return [];
    }
    $name = cms_steam_account_name_sql();
    $stmt = cms_community_db()->prepare("SELECT u.UniqueID, $name AS name FROM userregistry u WHERE u.UniqueID = ? OR $name LIKE ?
        ORDER BY u.UniqueID = ? DESC, $name = ? DESC, name LIMIT 20");
    $number = cms_steam_account_number($search) ?? 0;
    $stmt->execute([$number, '%' . addcslashes($search, '%_\\') . '%', $number, $search]);
    return $stmt->fetchAll(PDO::FETCH_KEY_PAIR);
}

/** Names of accounts by number; those that no longer exist are left out. */
function cms_steam_account_names(array $accountIds): array
{
    $ids = array_values(array_filter(array_map('intval', $accountIds)));
    if (!$ids) {
        return [];
    }
    $stmt = cms_community_db()->prepare('SELECT u.UniqueID, ' . cms_steam_account_name_sql() . ' FROM userregistry u WHERE u.UniqueID IN (' . implode(',', array_fill(0, count($ids), '?')) . ')');
    $stmt->execute($ids);
    return $stmt->fetchAll(PDO::FETCH_KEY_PAIR);
}

/** The administrators with a linked Steam account: account => [id, username]. */
function cms_linked_steam_accounts(): array
{
    if (!cms_admin_steam_ready()) {
        return [];
    }
    $linked = [];
    foreach (cms_get_db()->query('SELECT steam_account_id, id, username FROM admin_users WHERE steam_account_id IS NOT NULL')->fetchAll(PDO::FETCH_NUM) as [$account, $id, $name]) {
        $linked[(int)$account] = ['id' => (int)$id, 'username' => (string)$name];
    }
    return $linked;
}

/**
 * Links an administrator to a Steam account, or removes the link (null). The one
 * who does it needs every permission of that administrator. Throws DomainException
 * with a message to show.
 */
function cms_link_steam_account(int $adminId, ?int $accountId): void
{
    if (!cms_admin_steam_ready()) {
        throw new DomainException('The database is not prepared for this yet. Run sql/install_admin_steam_account.php first.');
    }
    if ($accountId !== null && !isset(cms_steam_account_names([$accountId])[$accountId])) {
        throw new DomainException('This Steam account does not exist.');
    }
    cms_change_admins(function (PDO $db, array $admins, array $roles, string $holder) use ($adminId, $accountId): void {
        $admin = cms_admin_to_change($admins, $adminId, $holder)['username'];
        try {
            $db->prepare('UPDATE admin_users SET steam_account_id = ? WHERE id = ?')->execute([$accountId, $adminId]);
        } catch (PDOException $e) {
            if ($e->getCode() === '23000') {
                throw new DomainException('This Steam account already belongs to another administrator.');
            }
            throw $e;
        }
        cms_admin_log($accountId === null ? "Removed the Steam account of admin user $adminId ($admin)" : "Linked Steam account $accountId to admin user $adminId ($admin)");
    });
}
