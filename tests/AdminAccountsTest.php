<?php
/**
 * Administrators and roles: who may change what, passwords, logins, and what the
 * search of the admin panel shows.
 *
 *     php tests/AdminAccountsTest.php
 *
 * Works on a scratch database, removed afterwards; the live one is only read.
 * Requests are sent to the real pages, each in a process of its own.
 */
if (PHP_SAPI !== 'cli') exit;

// A name of its own for every run; the processes of the requests get it from the environment.
define('TEST_CMS', getenv('CMS_TEST_DB') ?: 'cms_accounts_test_' . getmypid());
putenv('CMS_TEST_DB=' . TEST_CMS);

$_SESSION = [];
$_SERVER['REMOTE_ADDR'] = '192.0.2.7';

// ------------------------------------------------- one request, in its own process
if (isset($argv[1])) {
    $request = json_decode(base64_decode($argv[1]), true);
    $_SERVER['REQUEST_METHOD'] = $request['post'] === null ? 'GET' : 'POST';
    $_SERVER['REQUEST_URI'] = $_SERVER['SCRIPT_NAME'] = $_SERVER['PHP_SELF'] = '/cms/' . $request['page'];
    if ($request['ajax']) $_SERVER['HTTP_X_REQUESTED_WITH'] = 'XMLHttpRequest';
    $_GET = $request['get'];
    $_POST = $request['post'] ?? [];
    if (isset($request['cookie'])) $_COOKIE['cms_admin_token'] = $request['cookie'];
    ob_start();
    require __DIR__ . '/../cms/db.php';
    cms_get_db()->exec('USE ' . (empty($request['broken']) ? TEST_CMS : 'information_schema'));
    session_start();
    $_SESSION = $request['session'];
    register_shutdown_function(function () {
        while (ob_get_level()) ob_end_flush();
        echo "\n@@" . json_encode(['status' => http_response_code() ?: 200, 'session' => $_SESSION]);
        // The page may have closed it.
        @session_start();
        @session_destroy();
    });
    chdir(dirname(__DIR__) . '/cms/' . dirname($request['page']));
    // login.php starts the session itself, which only gives a notice here.
    error_reporting(E_ALL & ~E_NOTICE);
    // The guard of the community pages, which do not exist yet.
    if ($request['page'] === 'admin/community_test.php') {
        require_once __DIR__ . '/../cms/community_bridge.php';
        cms_community_page('community_groups.php');
        exit;
    }
    require getcwd() . '/' . basename($request['page']);
    exit;
}

ob_start();
require_once __DIR__ . '/../cms/community_bridge.php';
require_once __DIR__ . '/../cms/admin_search.php';
require_once __DIR__ . '/../cms/admin/admin_popup.php';
$db = cms_get_db();

$failures = 0;
function check(string $name, bool $ok): void
{
    global $failures;
    if (!$ok) $failures++;
    echo ($ok ? 'ok   ' : 'FAIL ') . $name . "\n";
}

/** [status, body, session afterwards]. $as: id of who is logged in, or a whole session. */
function request(string $page, int|array $as, ?array $post = null, array $more = []): array
{
    $session = (is_array($as) ? $as : ['admin_id' => $as]) + ['csrf_token' => 'right'];
    $data = $more + ['page' => $page, 'session' => $session, 'post' => $post, 'get' => [], 'ajax' => $post !== null];
    $output = (string)shell_exec(escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg($GLOBALS['site'] . '/tests/AdminAccountsTest.php') . ' ' . base64_encode(json_encode($data)) . ' 2>&1');
    [$body, $end] = explode("\n@@", $output, 2) + [1 => '{}'];
    $end = json_decode($end, true);
    return [$end['status'] ?? 0, $body, $end['session'] ?? []];
}
/** Sends a change with the token; the message of the refusal, or '' when it was done. */
function send(string $page, int|array $as, array $post): string
{
    [$status, $body] = request("admin/$page", $as, $post + ['csrf_token' => 'right']);
    $answer = json_decode($body, true);
    if ($status === 200 && ($answer['ok'] ?? false) === true) return '';
    return $status . ' ' . ($answer['message'] ?? 'NO JSON: ' . substr($body, 0, 200));
}
function user(int $id): ?array
{
    global $db;
    return $db->query("SELECT * FROM admin_users WHERE id = $id")->fetch(PDO::FETCH_ASSOC) ?: null;
}
function role(int $id): ?string
{
    global $db;
    return $db->query("SELECT permissions FROM admin_roles WHERE id = $id")->fetchColumn() ?: null;
}
function lastLog(): string
{
    global $db;
    return (string)$db->query('SELECT action FROM admin_logs ORDER BY id DESC LIMIT 1')->fetchColumn();
}

// The pages run from a copy with caches of its own: others may empty the live ones meanwhile.
require_once __DIR__ . '/admin_site_copy.php';
$site = admin_site_copy(str_replace('\\', '/', dirname(__DIR__)));
copy(__FILE__, "$site/tests/AdminAccountsTest.php");
$live = $db->query('SELECT DATABASE()')->fetchColumn();
register_shutdown_function(function () use ($db) {
    global $failures;
    $db->exec('DROP DATABASE IF EXISTS ' . TEST_CMS);
    if ($failures) exit(1);
});
$db->exec('DROP DATABASE IF EXISTS ' . TEST_CMS);
$db->exec('CREATE DATABASE ' . TEST_CMS . ' CHARACTER SET utf8mb4');
foreach (['admin_users', 'admin_roles', 'admin_logs', 'admin_tokens', 'settings', 'notifications', 'error_logs', 'plugin_settings', 'plugin_migrations',
    'sidebar_section_types', 'sidebar_section_type_fields', 'help_texts', 'news', 'cafe_accounts', 'store_apps', 'app_categories', 'store_categories', 'storefront_capsule_items'] as $table) {
    $db->exec('CREATE TABLE ' . TEST_CMS . ".$table LIKE `$live`.$table");
}
$db->exec('USE ' . TEST_CMS);
$db->exec('ALTER TABLE admin_users ADD FOREIGN KEY (role_id) REFERENCES admin_roles (id)');
$db->exec("INSERT INTO settings (`key`, value) VALUES ('admin_theme', 'v2'), ('smtp_pass', 'needle-smtp'), ('site_title', 'needle-title'), ('other', '{\"api_key\":\"needle-json\"}'),
    ('nav_items', '[{\"file\":\"settings.php\",\"label\":\"Settings\"},{\"file\":\"other_settings.php\",\"label\":\"Other\"},{\"file\":\"x\",\"url\":\"plugin.php?page=x\",\"label\":\"X\"}]')");
$db->exec("INSERT INTO admin_roles (id, name, permissions) VALUES (1, 'All', 'all'), (2, 'Admins', 'manage_admins,manage_faq'), (3, 'Store', 'manage_store'), (4, 'Unused', 'manage_faq')");
$old = 'manage_admins,manage_settings,manage_pages,manage_signups,manage_news,manage_store,manage_game_stats,news_create,news_edit,news_delete,manage_faq,faq_add,faq_edit,faq_delete,faqcat_add,faqcat_edit,faqcat_delete';
$hash = password_hash('old password', PASSWORD_DEFAULT, ['cost' => 4]);
$add = $db->prepare('INSERT INTO admin_users (id, username, role_id, permissions, password) VALUES (?, ?, ?, ?, ?)');
foreach ([[1, 'boss', 1, ''], [2, 'limited', 2, ''], [3, 'equal', null, 'manage_admins,manage_faq'], [4, 'store', 3, ''], [5, 'complete', null, $old],
    [6, 'null', null, null], [7, 'news', null, 'manage_news'], [8, 'settings', null, 'manage_settings']] as $row) {
    $add->execute([...$row, $hash]);
}
// Fills the caches. Once an hour a plugin asks for opcache, which the command line has not, and prints a warning.
request('admin/index.php', 1);
$form = fn(int $id, array $fields = []): array => $fields + ['action' => 'save', 'id' => (string)$id, 'username' => 'commtest', 'email' => 'x@example.com', 'first_name' => 'A',
    'last_name' => 'B', 'language' => 'en', 'role_id' => '', 'perm' => [], 'password' => '', 'confirm' => ''];
$all = array_keys(cms_all_permissions());
$list = fn(string $names): array => explode(',', $names);

// -------------------------------------------------------------- a limited administrator
check('limited: may save the own account', send('admin_users.php', 2, $form(2, ['role_id' => '2'])) === '' && user(2)['role_id'] == 2 && user(2)['email'] === 'x@example.com');
check('limited: cannot give the own account more', str_starts_with(send('admin_users.php', 2, $form(2, ['perm' => $list('manage_admins,manage_store')])), '400 You can only give'));
check('limited: nor by a role', str_contains(send('admin_users.php', 2, $form(2, ['role_id' => '1'])), 'This role has permissions') && str_contains(send('admin_users.php', 2, $form(2, ['role_id' => '3'])), 'This role has permissions'));
check('limited: nor all of them', str_contains(send('admin_users.php', 2, $form(2, ['perm' => $all])), 'You can only give') && str_contains(send('admin_users.php', 2, $form(2, ['all' => '1'])), 'You can only give') && user(2)['permissions'] !== 'all');
$db->exec("UPDATE admin_users SET role_id = 2, permissions = '' WHERE id = 2");
check('limited: may change an equal, with what a permission includes', send('admin_users.php', 2, $form(3, ['perm' => $list('manage_admins,faq_add')])) === '' && user(3)['permissions'] === 'manage_admins,faq_add');
check('limited: but not give an equal more', str_contains(send('admin_users.php', 2, $form(3, ['perm' => $list('manage_admins,manage_news')])), 'You can only give') && user(3)['permissions'] === 'manage_admins,faq_add');
foreach ([1 => 'with "all"', 4 => 'with another permission by role', 5 => 'with more'] as $id => $who) {
    $row = user($id);
    $refused = 'This administrator has permissions';
    check("limited: cannot touch an account $who", str_contains(send('admin_users.php', 2, $form($id, ['role_id' => '2'])), $refused)
        && str_contains(send('admin_users.php', 2, $form($id, ['password' => 'x', 'confirm' => 'x'])), $refused)
        && str_contains(send('admin_users.php', 2, ['action' => 'delete', 'id' => (string)$id]), $refused)
        && str_contains(send('admin_users.php', 2, ['action' => 'steam_unlink', 'id' => (string)$id]), $refused) && user($id) === $row);
}
check('limited: a new account cannot have more either', str_contains(send('admin_users.php', 2, $form(0, ['perm' => ['manage_store'], 'password' => 'x', 'confirm' => 'x'])), 'You can only give')
    && str_contains(send('admin_users.php', 2, $form(0, ['role_id' => '1', 'password' => 'x', 'confirm' => 'x'])), 'This role has'));
check('limited: roles with more cannot be changed or deleted', str_contains(send('roles.php', 2, ['action' => 'save', 'id' => '1', 'name' => 'x']), 'This role has')
    && str_contains(send('roles.php', 2, ['action' => 'delete', 'id' => '3']), 'This role has') && role(1) === 'all' && role(3) === 'manage_store');
check('limited: the own role cannot get more', str_contains(send('roles.php', 2, ['action' => 'save', 'id' => '2', 'name' => 'Admins', 'perm' => $list('manage_admins,manage_faq,manage_store')]), 'You can only give')
    && role(2) === 'manage_admins,manage_faq');
check('limited: nor a new role', str_contains(send('roles.php', 2, ['action' => 'save', 'id' => '0', 'name' => 'New', 'perm' => $all]), 'You can only give')
    && str_contains(send('roles.php', 2, ['action' => 'save', 'id' => '0', 'name' => 'New', 'all' => '1']), 'You can only give'));
check('without manage_admins nothing is possible', str_contains(send('admin_users.php', 7, $form(7, ['perm' => ['manage_admins']])), 'Access denied.')
    && user(7)['permissions'] === 'manage_news');
$page = request('admin/admin_users.php', 2)[1];
check('limited: the page offers only what is possible', !str_contains($page, 'value="manage_store"') && str_contains($page, 'value="faq_add"') && !str_contains($page, '<option value="1">')
    && str_contains($page, '<option value="2">') && !preg_match('/class="(edit|delete|steam)Btn[^>]*data-id="1"/', $page) && str_contains($page, 'editBtn btn btn-small" data-id="3"'));

// ---------------------------------------------------------------- lists of permissions
check('invented and repeated names count for nothing', send('admin_users.php', 1, $form(3, ['perm' => array_merge(array_fill(0, 23, 'manage_faq'), ['x', 'manage_admins'])])) === ''
    && user(3)['permissions'] === 'manage_admins,manage_faq');
check('also in roles', send('roles.php', 1, ['action' => 'save', 'id' => '4', 'name' => 'Unused', 'perm' => array_map(fn($i) => "x$i", range(1, 25))]) === '' && role(4) === null);
check('an older complete list stays what it was', send('admin_users.php', 1, $form(5, ['perm' => $list($old)])) === '' && user(5)['permissions'] === $old);
$save = fn(array $fields): string => send('roles.php', 1, $fields + ['action' => 'save', 'id' => '4', 'name' => 'Unused']);
check('a complete list is a list', $save(['perm' => $all]) === '' && role(4) === implode(',', $all));
check('and becomes "all" only by its own choice', $save(['perm' => $all]) === '' && role(4) === implode(',', $all) && $save(['perm' => $all, 'all' => '1']) === '' && role(4) === 'all');
check('and a list again', $save(['perm' => $all]) === '' && role(4) === implode(',', $all));
check('the same for an account', send('admin_users.php', 1, $form(5, ['all' => '1'])) === '' && user(5)['permissions'] === 'all' && send('admin_users.php', 1, $form(5, ['perm' => $list($old)])) === '' && user(5)['permissions'] === $old);
check('only somebody with "all" is offered it', str_contains(request('admin/roles.php', 1)[1], 'name="all"') && !str_contains(request('admin/roles.php', 2)[1], 'name="all"') && !str_contains(request('admin/admin_users.php', 2)[1], 'name="all"'));
check('NULL permissions stay nothing', send('admin_users.php', 1, $form(6)) === '' && user(6)['permissions'] === '');
$db->exec("UPDATE admin_users SET permissions = NULL WHERE id = 6");
$page = request('admin/admin_users.php', 1)[1];
check('and the page has no warnings for them', str_contains($page, '</html>') && !preg_match('/Deprecated|Warning|Notice/', $page));

// ------------------------------------------------------------------- the last with "all"
$last = 'At least one administrator with all permissions';
check('the last with "all" cannot be deleted', str_contains(send('admin_users.php', 1, ['action' => 'delete', 'id' => '1']), $last) && user(1) !== null);
check('nor lose it', str_contains(send('admin_users.php', 1, $form(1, ['perm' => $list($old)])), $last) && str_contains(send('admin_users.php', 1, $form(1, ['role_id' => '2'])), $last) && user(1)['role_id'] == 1);
check('nor by the role', str_contains(send('roles.php', 1, ['action' => 'save', 'id' => '1', 'name' => 'All', 'perm' => ['manage_admins']]), $last) && role(1) === 'all');
send('admin_users.php', 1, $form(4, ['all' => '1']));
$db->exec("UPDATE admin_users SET password = NULL WHERE id = 4");
check('one without a password does not count', user(4)['permissions'] === 'all' && str_contains(send('admin_users.php', 1, ['action' => 'delete', 'id' => '1']), $last)
    && str_contains(send('admin_users.php', 1, $form(1, ['perm' => ['manage_admins']])), $last));
$db->exec("UPDATE admin_users SET password = '' WHERE id = 4");
check('nor one with an empty one', str_contains(send('admin_users.php', 1, ['action' => 'delete', 'id' => '1']), $last) && user(1) !== null);
$db->prepare('UPDATE admin_users SET password = ? WHERE id = 4')->execute([$hash]);
check('with a second one it can', send('admin_users.php', 1, $form(4, ['all' => '1'])) === '' && send('admin_users.php', 1, $form(1, ['perm' => $list('manage_admins')])) === '');
check('and then only that one can give it back', str_contains(send('admin_users.php', 1, $form(1, ['role_id' => '1'])), 'This role has') && send('admin_users.php', 4, $form(1, ['role_id' => '1'])) === '');
send('admin_users.php', 1, $form(4, ['role_id' => '3']));

// ---------------------------------------------------------------------- plain messages
check('a role in use is not deleted', str_contains(send('roles.php', 1, ['action' => 'delete', 'id' => '3']), 'in use by: store') && role(3) !== null);
check('an unused one is', send('roles.php', 1, ['action' => 'delete', 'id' => '4']) === '' && lastLog() === 'Deleted role 4');
check('an unknown role', str_contains(send('admin_users.php', 1, $form(3, ['role_id' => '99'])), 'This role does not exist') && str_contains(send('admin_users.php', 1, $form(3, ['role_id' => ['1']])), 'does not exist'));
check('a second role of the same name', str_contains(send('roles.php', 1, ['action' => 'save', 'id' => '0', 'name' => 'Store']), 'already a role'));
check('a second account of the same name', str_contains(send('admin_users.php', 1, $form(0, ['username' => 'BOSS', 'password' => 'x', 'confirm' => 'x'])), 'already an administrator'));
check('unknown accounts and roles', str_contains(send('admin_users.php', 1, $form(99)), 'does not exist') && str_contains(send('roles.php', 1, ['action' => 'delete', 'id' => '99']), 'does not exist'));

// ------------------------------------------------------------------------------- token
$rows = [$db->query('SELECT * FROM admin_users')->fetchAll(), $db->query('SELECT * FROM admin_roles')->fetchAll(), $db->query('SELECT * FROM settings')->fetchAll()];
$refused = true;
foreach (['admin/admin_users.php' => [$form(3), ['action' => 'delete', 'id' => '3'], ['action' => 'steam_unlink', 'id' => '3']], 'admin/roles.php' => [['action' => 'save', 'id' => '3', 'name' => 'x'], ['action' => 'delete', 'id' => '3']],
    'admin/settings.php' => [['save' => '1', 'site_title' => 'x', 'admin_theme' => 'neon'], ['reorder' => '1', 'items' => '[]']]] as $page => $posts) {
    foreach ($posts as $post) {
        foreach ([[], ['csrf_token' => 'wrong'], ['csrf_token' => ['right']]] as $token) {
            foreach ([true, false] as $ajax) $refused = request($page, 1, $post + $token, ['ajax' => $ajax])[0] === 403 && $refused;
        }
    }
}
check('nothing is changed without the token', $refused && $rows === [$db->query('SELECT * FROM admin_users')->fetchAll(), $db->query('SELECT * FROM admin_roles')->fetchAll(), $db->query('SELECT * FROM settings')->fetchAll()]);
$nav = [['file' => 'settings.php', 'label' => 'Settings', 'icon' => '', 'visible' => 1, 'parent' => '']];
check('the menu editor works with it', request('admin/settings.php', 1, ['reorder' => '1', 'items' => json_encode($nav), 'csrf_token' => 'right'])[1] === 'ok'
    && json_decode($db->query("SELECT value FROM settings WHERE `key` = 'nav_items'")->fetchColumn(), true) === $nav);
check('and the settings page sends it', substr_count(request('admin/settings.php', 1)[1], 'right') === 3);

// --------------------------------------------------------------------------- passwords
$log = lastLog();
check('a new account needs a password', str_contains(send('admin_users.php', 1, $form(0)), 'enter a password'));
check('the passwords must be the same', str_contains(send('admin_users.php', 1, $form(0, ['password' => 'a', 'confirm' => 'b'])), 'not the same') && str_contains(send('admin_users.php', 1, $form(3, ['password' => 'a'])), 'not the same')
    && str_contains(send('admin_users.php', 1, $form(3, ['confirm' => 'a'])), 'enter a password'));
check('nothing of this was done or logged', lastLog() === $log && password_verify('old password', user(3)['password']) && !$db->query("SELECT 1 FROM admin_users WHERE username = 'commtest'")->fetchColumn());
check('a new account is made', send('admin_users.php', 1, $form(0, ['password' => 'secret', 'confirm' => 'secret'])) === '' && lastLog() === 'Created admin user commtest');
check('nobody logs in with an empty password', (function () use ($db) {
    $db->prepare("UPDATE admin_users SET password = ? WHERE username = 'commtest'")->execute([password_hash('', PASSWORD_DEFAULT, ['cost' => 4])]);
    $try = fn(string $name, string $password): bool => isset(request('login.php', [], ['username' => $name, 'password' => $password, 'csrf_token' => 'right'])[2]['admin_id']);
    return !$try('commtest', '') && !$try('boss', '') && $try('boss', 'old password');
})());
foreach (['admin/admin_users.php', 'admin/roles.php'] as $page) {
    $html = request($page, 1)[1] . request($page, 1, null, ['get' => ['ajax' => '1'], 'ajax' => true])[1];
    check("$page sends no password hashes", str_contains($html, '"rows"') && !str_contains($html, '$2y$') && !str_contains($html, '"password":'));
}

// ------------------------------------------------------------------------------ logins
$is = fn(array $session, array $more = []): int => (int)(request('admin/notifications.php', $session, null, $more + ['ajax' => true, 'get' => ['action' => 'recent']])[2]['admin_id'] ?? 0);
$mark = cms_admin_login_mark(user(3)['password']);
$session = ['admin_id' => 3, 'admin_login_mark' => $mark];
check('a login is good, also one from before the update', $is($session) === 3 && $is(['admin_id' => 3]) === 3);
$db->exec("INSERT INTO admin_tokens VALUES ('" . hash('sha256', 'cookie') . "', 3, NOW() + INTERVAL 1 DAY)");
check('a cookie logs in', $is([], ['cookie' => 'cookie']) === 3);
[$status, , $kept] = request('admin/admin_users.php', $session, $form(3, ['perm' => $list('manage_admins,manage_faq'), 'password' => 'new', 'confirm' => 'new', 'csrf_token' => 'right']));
check('changing the own password keeps this login', $status === 200 && password_verify('new', user(3)['password']) && $is($kept) === 3);
check('and ends the others, by session and cookie', $is($session) === 0 && $is([], ['cookie' => 'cookie']) === 0 && !$db->query('SELECT 1 FROM admin_tokens WHERE user_id = 3')->fetchColumn());
check('so does somebody else changing it', send('admin_users.php', 1, $form(3, ['perm' => ['manage_admins'], 'password' => 'newer', 'confirm' => 'newer'])) === '' && $is($kept) === 0);
check('other changes end nothing', (function () use ($is, $form) {
    $session = ['admin_id' => 3, 'admin_login_mark' => cms_admin_login_mark(user(3)['password'])];
    return send('admin_users.php', 1, $form(3, ['perm' => ['manage_admins']])) === '' && $is($session) === 3;
})());
[$status, $body, $kept] = request('admin/index.php', $session, null, ['broken' => true]);
check('a database that fails logs nobody out', $status === 503 && !str_contains($body, 'SQLSTATE') && $kept['admin_id'] === 3 && $kept['admin_login_mark'] === $mark);
foreach (['index.php' => null, 'admin/storefront_product.php' => ['ajax' => '1'], 'admin/content_servers.php' => null, 'admin/community_test.php' => null] as $page => $get) {
    foreach ([false, true] as $ajax) {
        [$status, $body, $kept] = request($page, $session, null, ['broken' => true, 'ajax' => $ajax, 'get' => $get ?? []]);
        $json = json_decode($body, true);
        check("the same in $page" . ($ajax ? ' for scripts' : ''), $status === 503 && str_contains($body, 'cannot be reached') && !preg_match('/SQLSTATE|PDO|information_schema/', $body)
            && $kept['admin_id'] === 3 && (!$ajax || $get || $page === 'index.php' || $json['ok'] === false));
    }
}
$db->exec('UPDATE admin_users SET role_id = 3 WHERE id = 8');
$db->exec('RENAME TABLE admin_roles TO admin_roles_off');
[$status, $body] = request('admin/storefront_product.php', 8, null, ['ajax' => true, 'get' => ['ajax' => '1']]);
$db->exec('RENAME TABLE admin_roles_off TO admin_roles');
$db->exec('UPDATE admin_users SET role_id = NULL WHERE id = 8');
check('storefront_product.php: also when only the permissions cannot be read', $status === 503 && str_contains($body, 'cannot be reached') && !str_contains($body, 'SQLSTATE'));
send('admin_users.php', 1, ['action' => 'delete', 'id' => '3']);
check('a deleted administrator is out at once', user(3) === null && $is(['admin_id' => 3]) === 0 && request('admin/index.php', 3)[0] === 302);
check('deleting oneself works too', send('admin_users.php', 2, ['action' => 'delete', 'id' => '2']) === '' && user(2) === null);

// ------------------------------------------------------------------------------ search
$db->exec("INSERT INTO admin_tokens VALUES ('needle-token', 1, NOW() + INTERVAL 1 DAY)");
$db->exec("INSERT INTO news (title, author, category, publish_date, content) VALUES ('needle-news', 'needle-author', '', UNIX_TIMESTAMP(), '')");
$db->exec("INSERT INTO admin_logs (user, action, ts) VALUES (1, 'needle-log', NOW())");
$text = function (int $admin, string $search): string {
    $_SESSION = ['admin_id' => $admin];
    return json_encode(cms_admin_search($search));
};
$found = $text(1, 'needle');
check('search: finds what one may open', str_contains($found, 'needle-news') && str_contains($found, 'needle-log') && str_contains($found, 'needle-title'));
check('search: also the author of news', str_contains($text(7, 'needle-author'), 'author: needle-author'));
check('search: but no secrets', !preg_match('/needle-(smtp|token|json)/', $found) && $text(1, 'needle-smtp') === '[]' && $text(1, 'smtp_pass') === '[]' && $text(1, 'needle-token') === '[]');
check('search: not by password hash', $text(1, '$2y$') === '[]' && !str_contains($text(1, 'boss'), '$2y$'));
$found = $text(7, 'needle');
check('search: only the own area', str_contains($found, 'needle-news') && !preg_match('/needle-(log|title)/', $found) && $text(7, 'boss') === '[]' && $text(8, 'boss') === '[]' && str_contains($text(8, 'needle'), 'needle-title'));
check('search: only pages one may open', $text(7, 'admin users') === '[]' && str_contains($text(1, 'admin users'), 'admin_users.php') && str_contains($text(7, 'news'), '"news.php"') && !str_contains($text(7, 'settings'), '"settings.php"'));
check('search: % is meant as typed', $text(1, '%') === '[]');
$html = request('admin/search.php', 1, null, ['get' => ['q' => 'needle-<b>']])[1];
check('search: the page works', str_contains($html, 'needle-&lt;b&gt;') && str_contains($html, 'Nothing found.') && str_contains($html, '</html>'));
$wrong = [];
foreach (CMS_ADMIN_SEARCH_PAGES as $file => $permissions) {
    $source = (string)@file_get_contents(__DIR__ . "/../cms/admin/$file");
    if ($source === '') $wrong[] = "$file is missing";
    if (preg_match("/^cms_admin_guard\(\['(\w+)'\]\)/m", $source, $m) && $permissions !== [$m[1]]) $wrong[] = $file;
    if (preg_match("/^cms_require_permission\('(\w+)'\)/m", $source, $m) && $permissions !== [$m[1]]) $wrong[] = $file;
    if (preg_match("/^cms_require_any_permission\(\[([^]]+)\]\)/m", $source, $m) && $permissions !== array_map(fn($p) => trim($p, " '"), explode(',', $m[1]))) $wrong[] = $file;
}
check('search: the list agrees with the pages' . ($wrong ? ' - ' . implode(', ', $wrong) : ''), !$wrong);
check('search: every table has a page of the list', !array_diff_key(CMS_ADMIN_SEARCH_TABLES, CMS_ADMIN_SEARCH_PAGES));

// ---------------------------------------------------------------------- menu and paging
$db->prepare("UPDATE settings SET value = ? WHERE `key` = 'nav_items'")->execute([json_encode([['file' => 'settings.php', 'label' => 'S'], ['file' => 'other_settings.php', 'label' => 'O'],
    ['file' => '../../forum/admincp/index.php', 'label' => 'F'], ['file' => 'index.php', 'label' => 'D'], ['file' => 'x', 'url' => 'plugin.php?page=x', 'label' => 'X'], ['file' => 'y', 'url' => 'plugin.php?page=y', 'label' => 'Y']])]);
$active = function (string $page, array $get = []): array {
    preg_match('/<ul class="nav-menu">.*?<\/ul>/s', request("admin/$page", 1, null, ['get' => $get])[1], $menu);
    preg_match_all('/href="([^"]*)" class="active"/', $menu[0] ?? '', $m);
    return $m[1];
};
check('only the page itself is marked in the menu', $active('settings.php') === ['settings.php'] && $active('admin_users.php') === []);
check('pages of plugins by their parameter', $active('plugin.php', ['page' => 'y']) === ['plugin.php?page=y']);
$paging = fn(int $page, int $pages): string => trim(preg_replace('/\s+/', ' ', strip_tags(html_entity_decode(cms_admin_pagination($page, $pages)))));
check('paging: five before, ..., the last five', $paging(10, 30) === '« Prev 5 6 7 8 9 10 ... 26 27 28 29 30 Next »');
check('paging: at the ends', $paging(1, 3) === '1 2 3 Next »' && $paging(3, 3) === '« Prev 1 2 3' && $paging(30, 30) === '« Prev 25 26 27 28 29 30' && $paging(1, 1) === '');
