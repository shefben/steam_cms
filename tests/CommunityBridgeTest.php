<?php
/**
 * The bridge between the CMS and the community: availability, who acts, links,
 * the menu, the pages' own check, and the Steam account of an administrator.
 *
 *     php tests/CommunityBridgeTest.php
 *
 * Works on two scratch databases and a scratch folder, removed afterwards; the
 * live databases are only read. What ends a request runs in a process of its own.
 */
if (PHP_SAPI !== 'cli') exit;

const TEST_CMS = 'cms_bridge_test';
const CMS_COMMUNITY_DATABASE = 'community_bridge_test';

$child = $argv[1] ?? '';
$folder = $child !== '' ? $argv[2] : str_replace('\\', '/', sys_get_temp_dir()) . '/community_bridge_test_' . getmypid();
define('CMS_ROOT', $folder);

$_SERVER['REMOTE_ADDR'] = '192.0.2.7';
$_SERVER['REQUEST_METHOD'] = 'GET';
$_SERVER['REQUEST_URI'] = $_SERVER['SCRIPT_NAME'] = $_SERVER['PHP_SELF'] = '/cms/admin/index.php';
$_SESSION = [];

ob_start();
require_once __DIR__ . '/../cms/community_bridge.php';
$db = cms_get_db();

// ------------------------------------------------- one request, in its own process
if ($child !== '') {
    $db->exec('USE ' . TEST_CMS);
    [, , , $admin, $ajax] = $argv;
    session_start();
    if ($admin !== '0') $_SESSION['admin_id'] = (int)$admin;
    if ($ajax === '1') $_SERVER['HTTP_X_REQUESTED_WITH'] = 'XMLHttpRequest';
    register_shutdown_function(function () {
        echo "\nstatus " . (http_response_code() ?: 200);
        session_destroy();
    });
    if ($child === 'page') {
        $actor = cms_community_page('community_groups.php');
        echo "actor {$actor->type} {$actor->id}";
    } else {
        require_once __DIR__ . '/../cms/admin/admin_header.php';
        echo 'page content';
        include __DIR__ . '/../cms/admin/admin_footer.php';
    }
    exit;
}

// -------------------------------------------------------------------- preparation
$failures = 0;
function check(string $name, bool $ok): void
{
    global $failures;
    if (!$ok) $failures++;
    echo ($ok ? 'ok   ' : 'FAIL ') . $name . "\n";
}
function request(string $kind, int $admin, bool $ajax = false): string
{
    return (string)shell_exec(escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg(__FILE__) . " $kind " . escapeshellarg(CMS_ROOT) . " $admin " . (int)$ajax . ' 2>&1');
}
function refused(callable $call): string
{
    try {
        $call();
    } catch (DomainException $e) {
        return $e->getMessage();
    }
    return '';
}
/** Files of the menu that somebody sees. Every administrator is only used for one set of permissions. */
function menu(int $admin, array $nav): array
{
    $_SESSION['admin_id'] = $admin;
    return array_column(cms_community_filter_menu($nav), 'file');
}

$live = $db->query('SELECT DATABASE()')->fetchColumn();
$liveNav = json_decode((string)cms_get_setting('nav_items', '[]'), true);
register_shutdown_function(function () use ($db, $folder) {
    global $failures;
    $db->exec('DROP DATABASE IF EXISTS ' . TEST_CMS);
    $db->exec('DROP DATABASE IF EXISTS ' . CMS_COMMUNITY_DATABASE);
    foreach (['community/include/manage/load.php', 'community/include/manage/load.off', 'emulator.ini'] as $file) @unlink("$folder/$file");
    array_map('unlink', glob("$folder/cms/admin/*.php"));
    foreach (['community/include/manage', 'community/include', 'community', 'cms/admin', 'cms', ''] as $sub) @rmdir("$folder/$sub");
    if ($failures) exit(1);
});
foreach ([TEST_CMS, CMS_COMMUNITY_DATABASE] as $name) {
    $db->exec("DROP DATABASE IF EXISTS $name");
    $db->exec("CREATE DATABASE $name CHARACTER SET utf8mb4");
}
foreach (['admin_users', 'admin_roles', 'admin_logs', 'admin_tokens', 'settings', 'notifications', 'error_logs', 'plugin_settings', 'plugin_migrations', 'sidebar_section_types', 'sidebar_section_type_fields'] as $table) {
    $db->exec('CREATE TABLE ' . TEST_CMS . ".$table LIKE `$live`.$table");
}
$db->exec('CREATE TABLE ' . CMS_COMMUNITY_DATABASE . '.userregistry LIKE stmserver.userregistry');
$db->exec('USE ' . TEST_CMS);
$db->exec('ALTER TABLE admin_users DROP COLUMN IF EXISTS steam_account_id');
mkdir("$folder/community/include/manage", 0777, true);
mkdir("$folder/cms/admin", 0777, true);
$loadFile = "$folder/community/include/manage/load.php";
file_put_contents($loadFile, '<?php require_once ' . var_export(str_replace('\\', '/', dirname(__DIR__)) . '/community/include/manage/load.php', true) . ';');

$db->exec("INSERT INTO admin_roles (id, name, permissions) VALUES (1, 'All', 'all'), (2, 'News', 'manage_news, manage_faq,manage_admins'), (3, 'Groups', 'community_groups')");
$add = $db->prepare('INSERT INTO admin_users (id, username, role_id, permissions) VALUES (?, ?, ?, ?)');
foreach ([[1, 'all', 1, ''], [2, 'limited', 2, 'all'], [3, 'groups', 3, ''], [4, 'own', null, 'community_members'], [5, 'none', null, null], [6, 'ip', null, 'community_ip_log'], [8, 'ban', null, 'community_ban_steam'], [9, 'moderate', null, 'community_moderate']] as $row) {
    $add->execute($row);
}
$db->exec("INSERT INTO settings (`key`, value) VALUES ('admin_theme', 'v2')");
$nav = cms_admin_nav();
$db->prepare("INSERT INTO settings (`key`, value) VALUES ('nav_items', ?)")->execute([json_encode($nav)]);

function cms_admin_nav(): array
{
    require_once __DIR__ . '/../sql/install_admin_nav_links.php';
    return cms_admin_nav_add_missing([['file' => 'index.php', 'label' => 'Dashboard', 'visible' => 1], ['file' => '../logout.php', 'label' => 'Logout', 'visible' => 1]]);
}

// -------------------------------------------------------------------- permissions
$names = array_keys(CMS_COMMUNITY_PERMISSIONS);
$has = function (int $admin) use ($names): array {
    $_SESSION['admin_id'] = $admin;
    return array_values(array_filter($names, 'cms_has_permission'));
};
check('there are eight permissions, all in the list of the CMS', count($names) === 8 && !array_diff($names, array_keys(cms_all_permissions())));
check('a role with "all" has all eight', $has(1) === $names);
check('an older limited role has none, whatever the own permissions say', $has(2) === []);
check('the role still gives its own permissions', cms_has_permission('manage_news') && cms_has_permission('news_edit') && !cms_has_permission('manage_store'));
check('no permission brings another', $has(3) === ['community_groups'] && $has(4) === ['community_members']);
check('without permissions there are none', $has(5) === [] && $has(99) === []);
$_SESSION = [];
check('without a login neither', array_filter($names, 'cms_has_permission') === []);

// ------------------------------------------------------------------- availability
check('the community is available', cms_community_available());
rename($loadFile, "$folder/community/include/manage/load.off");
clearstatcache();
check('not without its folder', !cms_community_available());
rename("$folder/community/include/manage/load.off", $loadFile);
clearstatcache();

// -------------------------------------------------------------------- who acts
$_SESSION['admin_id'] = 3;
$actor = cms_community_actor();
check('works while the column is missing', $actor->steamAccountId === null && !cms_admin_steam_ready());
check('linking says what is missing', str_contains(refused(fn() => cms_link_steam_account(3, 1)), 'install_admin_steam_account.php'));
check('the actor is the administrator with the permissions of the role', $actor->type === 'cms' && $actor->id === 3 && $actor->can('community_groups') && !$actor->can('community_members'));
check('and the address', $actor->ip === '192.0.2.7');
check('the community knows the same permissions', !array_diff(ManageActor::PERMISSIONS, $names) && !array_diff($names, ManageActor::PERMISSIONS));

$pdo = $db;
ob_start();
require __DIR__ . '/../sql/install_admin_steam_account.php';
require __DIR__ . '/../sql/install_admin_steam_account.php';
ob_end_clean();
check('the column is added once, also when run again', cms_admin_steam_ready()
    && count($db->query("SHOW INDEX FROM admin_users WHERE Key_name LIKE 'uniq_steam_account%'")->fetchAll()) === 1);

$community = cms_community_db();
check('the connection is of its own, to the community', $community !== $db && $community->query('SELECT DATABASE()')->fetchColumn() === CMS_COMMUNITY_DATABASE);
check('with utf8mb4, exceptions and real prepared statements', $community->query('SELECT @@character_set_client')->fetchColumn() === 'utf8mb4'
    && $community->getAttribute(PDO::ATTR_ERRMODE) === PDO::ERRMODE_EXCEPTION && !$community->getAttribute(PDO::ATTR_EMULATE_PREPARES));

// ------------------------------------------------------------------ Steam account
// Text columns without a default get '' so that only the names matter here.
$columns = $community->query("SELECT COLUMN_NAME, DATA_TYPE FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'userregistry'
    AND IS_NULLABLE = 'NO' AND COLUMN_NAME NOT IN ('UniqueID', 'UniqueUserName')")->fetchAll(PDO::FETCH_KEY_PAIR);
$insert = $community->prepare('INSERT INTO userregistry (UniqueID, UniqueUserName, ' . implode(', ', array_keys($columns)) . ') VALUES (?, ?'
    . implode('', array_map(fn($type) => $type === 'int' ? ', 0' : ", ''", $columns)) . ')');
foreach ([[7, 'commtest_one'], [8, 'commtest_two'], [70, 'commtestXthree'], [71, 'commtest.mail@example.test']] as $row) $insert->execute($row);

check('SteamIDs of every kind', cms_steam_account_number('STEAM_0:0:7') === 7 && cms_steam_account_number('[U:1:14]') === 7
    && cms_steam_account_number('76561197960265742') === 7 && cms_steam_account_number('7') === 7);
check('and those that are nobody', array_filter(array_map('cms_steam_account_number', ['STEAM_0:1:7', 'U:1:15', '76561197960265743', '76561190000000000', 'name', ''])) === []);
check('search by name takes _ as it is', cms_find_steam_accounts('commtest_') === [7 => 'commtest_one', 8 => 'commtest_two']);
check('search by SteamID', cms_find_steam_accounts(' STEAM_0:0:8 ') === [8 => 'commtest_two']);
check('search for nothing or odd characters finds nobody', cms_find_steam_accounts(' ') === [] && cms_find_steam_accounts("\xF0\x9F\x98\x80") === [] && cms_find_steam_accounts("\xFF") === []);

// Old accounts have their email address as name.
foreach ([2 => 'without', 1 => 'with'] as $admin => $may) {
    $_SESSION['admin_id'] = $admin;
    $shown = $admin === 1 ? 'commtest.mail@example.test' : 'Account 71';
    check("$may community_members: an address as account name is " . ($admin === 1 ? 'shown and found' : 'neither shown nor found'),
        cms_steam_account_names([71]) === [71 => $shown] && cms_find_steam_accounts('STEAM_0:0:71') === [71 => $shown]
        && cms_find_steam_accounts('mail@example') === ($admin === 1 ? [71 => $shown] : []) && cms_find_steam_accounts('commtest.m') === ($admin === 1 ? [71 => $shown] : []));
}

$_SESSION['admin_id'] = 1;
cms_link_steam_account(3, 7);
check('an account is linked', cms_admin_steam_account(3) === 7);
check('and logged', str_contains((string)$db->query('SELECT action FROM admin_logs ORDER BY id DESC LIMIT 1')->fetchColumn(), 'Linked Steam account 7 to admin user 3'));
check('it cannot belong to two', str_contains(refused(fn() => cms_link_steam_account(4, 7)), 'already belongs') && cms_admin_steam_account(4) === null);
check('it must exist', str_contains(refused(fn() => cms_link_steam_account(4, 9)), 'does not exist') && str_contains(refused(fn() => cms_link_steam_account(4, 0)), 'does not exist'));
check('the administrator too', str_contains(refused(fn() => cms_link_steam_account(99, 8)), 'does not exist'));
$_SESSION['admin_id'] = 3;
check('the actor has the account', cms_community_actor()->steamAccountId === 7);
$_SESSION['admin_id'] = 1;
cms_link_steam_account(3, null);
$_SESSION['admin_id'] = 2;
check('only by somebody with the same permissions', str_contains(refused(fn() => cms_link_steam_account(3, 7)), 'permissions that you do not have') && cms_admin_steam_account(3) === null);
$_SESSION['admin_id'] = 3;
check('and with manage_admins', str_contains(refused(fn() => cms_link_steam_account(3, 7)), 'not allowed'));
check('the link is removed, and many can be without', cms_admin_steam_account(3) === null);

// -------------------------------------------------------------------------- links
$ini = "$folder/emulator.ini";
$host = function (string $text) use ($ini): string {
    file_put_contents($ini, $text);
    return cms_community_host($ini);
};
check('no address of its own: below the CMS', cms_community_host("$folder/none.ini") === '' && cms_community_url('/groups/x') === cms_base_url() . '/community/groups/x');
check('nor when it is commented out or only a comment', $host(";community_domainname=a.example\ncommunity_domainname=\t\t; Replaces it\n") === '');
check('its own domain with the port of the community', $host("community_domainname=com.example\t; text\r\ncommunity_port=443\t; text\r\n") === 'com.example:443');
check('port 80 is left out, the last value counts', $host("community_domainname=old.example\ncommunity_domainname = \"com.example\"\ncommunity_port=80\n") === 'com.example');
check('what is no host name is not used', $host("community_domainname=http://x/\"><script>\n") === '');

// --------------------------------------------------------------------------- menu
$pages = array_keys(CMS_COMMUNITY_PAGES);
check('pages that do not exist are not shown, nor the parent', menu(1, $nav) === array_values(array_diff(array_column($nav, 'file'), $pages, [CMS_COMMUNITY_MENU])));
foreach ($pages as $file) touch("$folder/cms/admin/$file");
clearstatcache();
check('with "all" the whole menu is shown, in order', menu(1, $nav) === array_column($nav, 'file')
    && array_values(array_filter(menu(1, $nav), fn($file) => isset(CMS_COMMUNITY_PAGES[$file]))) === $pages);
$ours = fn(int $admin): array => array_values(array_filter(menu($admin, $nav), fn($file) => str_starts_with($file, 'community_')));
check('older limited roles see nothing of it', $ours(2) === []);
check('one permission shows its pages', $ours(3) === [CMS_COMMUNITY_MENU, 'community_dashboard.php', 'community_groups.php']);
check('a page that is not listed is for nobody', !cms_community_allows('community_other.php'));
check('community_ban_steam opens members, community_moderate also groups', $ours(8) === [CMS_COMMUNITY_MENU, 'community_dashboard.php', 'community_members.php']
    && $ours(9) === [CMS_COMMUNITY_MENU, 'community_dashboard.php', 'community_members.php', 'community_groups.php', 'community_reports.php', 'community_content.php']);
check('who manages members may moderate', $ours(4) === [CMS_COMMUNITY_MENU, 'community_dashboard.php', 'community_members.php', 'community_groups.php', 'community_reports.php', 'community_content.php', 'community_log.php']);
check('hidden children do not keep the parent', !in_array(CMS_COMMUNITY_MENU, menu(3, array_map(fn($item) => ($item['parent'] ?? '') === CMS_COMMUNITY_MENU ? ['visible' => 0] + $item : $item, $nav)), true));

$once = cms_admin_nav_add_missing($liveNav);
check('the menu script adds to a copy of the live menu', count($once) >= count($liveNav) && !array_diff([CMS_COMMUNITY_MENU, ...$pages], array_column($once, 'file')));
check('and keeps what was there, in its order', array_values(array_filter($once, fn($item) => in_array($item, $liveNav, true))) === $liveNav);
check('the second time it adds nothing', cms_admin_nav_add_missing($once) === $once);
$moved = array_map(fn($item) => $item['file'] === 'community_log.php' ? ['label' => 'Mine', 'parent' => ''] + $item : $item, $once);
check('changes made by the user stay', cms_admin_nav_add_missing($moved) === $moved);

// ----------------------------------------------------------------------- requests
check('a page lets those in who may', str_contains(request('page', 3), 'actor cms 3'));
$answer = request('page', 2);
check('others get a page of the panel', str_contains($answer, 'Access denied.') && str_contains($answer, 'admin-wrapper') && str_contains($answer, '</html>') && str_contains($answer, 'status 403'));
check('and it is logged', $db->query('SELECT user, action FROM admin_logs ORDER BY id DESC LIMIT 1')->fetch(PDO::FETCH_NUM) === [2, 'Access denied: community_groups.php']);
check('scripts get JSON', request('page', 2, true) === '{"ok":false,"message":"Access denied."}' . "\nstatus 403");
check('also without a login', request('page', 0, true) === '{"ok":false,"message":"Please log in again."}' . "\nstatus 403");
check('pages go to the login', str_ends_with(request('page', 0), "status 302"));
check('a deleted administrator is refused', str_contains(request('page', 99, true), 'Please log in again.'));
$answer = request('admin', 3);
check('the header shows the menu', str_contains($answer, 'page content') && str_contains($answer, 'community_groups.php') && !str_contains($answer, 'community_members.php'));

$db->exec('DROP DATABASE ' . CMS_COMMUNITY_DATABASE);
check('without its database the community is not available', !cms_community_available());
check('and the menu is gone', $ours(1) === []);
$answer = request('admin', 1);
check('other pages still open', str_contains($answer, 'page content') && str_contains($answer, '</html>') && !str_contains($answer, 'community_') && str_contains($answer, 'status 200'));
$answer = request('page', 3);
check('a community page says so, without details', str_contains($answer, 'The community is not available at the moment.') && !preg_match('/SQLSTATE|PDO|bridge_test/', $answer) && str_contains($answer, 'status 503'));

// The shared functions beside all of the CMS: nothing is defined twice or printed.
foreach (['steam_users', 'steam_store', 'template_engine', 'plugin_api', 'cache_manager', 'theme_config', 'cafe_accounts', 'hwsurvey', 'tournaments_service'] as $part) {
    require_once __DIR__ . "/../cms/$part.php";
}
cms_load_plugins(CMS_PLUGIN_TYPE_ADMIN);
check('nothing clashes with the CMS', class_exists('ManageActor', false) && function_exists('ManageRun') && function_exists('steam_t'));
