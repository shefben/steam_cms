<?php
/**
 * Every file of cms/admin opened directly: logged out, without the permission,
 * with it, and with a forged request; and the file pickers' folders and uploads.
 *
 *     php tests/AdminPagesTest.php
 *
 * Starts PHP's own web server on a free port with a scratch database and a
 * scratch folder for the files; both are removed afterwards.
 */
// A name of its own for every run; the server and other processes get it from the environment.
define('TEST_CMS', getenv('CMS_TEST_DB') ?: 'cms_pages_test_' . getmypid());

// ------------------------------------------- start of every request of the server
if (PHP_SAPI === 'cli-server') {
    define('CMS_ROOT', getenv('CMS_TEST_FOLDER'));
    require_once dirname(__DIR__) . '/cms/db.php';
    cms_get_db()->exec('USE ' . TEST_CMS);
    if (str_ends_with($_SERVER['SCRIPT_NAME'], '/content_servers.php')) {
        require_once dirname(__DIR__) . '/cms/utilities/functions.php';
        db_connect()->exec('USE ' . TEST_CMS);
    }
    if (isset($_COOKIE['who'])) {
        session_start();
        $_SESSION = ['admin_id' => (int)$_COOKIE['who'], 'csrf_token' => 'right'];
    }
    return;
}
if (PHP_SAPI !== 'cli') exit;

$web = str_replace('\\', '/', dirname(__DIR__));
$folder = str_replace('\\', '/', sys_get_temp_dir()) . '/admin_pages_test_' . getmypid();
require_once "$web/cms/db.php";
require_once __DIR__ . '/admin_site_copy.php';
require_once "$web/cms/community_pages.php";
$db = cms_get_db();
$live = $db->query('SELECT DATABASE()')->fetchColumn();
$server = null;
$port = admin_test_port();
$failures = 0;
function check(string $name, bool $ok): void
{
    global $failures;
    if (!$ok) $failures++;
    echo ($ok ? 'ok   ' : 'FAIL ') . $name . "\n";
}
/** [status, body, Location]. $who: id of the administrator, 0 logged out. */
function request(string $page, int $who, ?array $post = null, bool $script = false): array
{
    global $port;
    $curl = curl_init("http://127.0.0.1:$port/$page");
    curl_setopt_array($curl, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 60, CURLOPT_COOKIE => $who ? "who=$who" : '', CURLOPT_HTTPHEADER => $script ? ['X-Requested-With: XMLHttpRequest'] : []]
        + ($post === null ? [] : [CURLOPT_POSTFIELDS => array_filter($post, 'is_object') ? $post : http_build_query($post)]));
    $body = (string)curl_exec($curl);
    return [curl_getinfo($curl, CURLINFO_HTTP_CODE), $body, (string)curl_getinfo($curl, CURLINFO_REDIRECT_URL)];
}
/** What the tables hold, without logs and what the plugins enter when they are loaded. */
function state(): string
{
    global $db, $tables;
    $rows = [];
    foreach (array_diff($tables, ['admin_logs', 'error_logs', 'notifications', 'plugin_settings', 'plugin_migrations', 'sidebar_section_types', 'sidebar_section_type_fields']) as $table) $rows[$table] = $db->query("SELECT * FROM `$table`")->fetchAll(PDO::FETCH_NUM);
    return md5(serialize($rows));
}
function files(): array
{
    global $folder;
    $files = [];
    foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($folder, FilesystemIterator::SKIP_DOTS), RecursiveIteratorIterator::SELF_FIRST) as $file) {
        $files[] = str_replace([str_replace('/', DIRECTORY_SEPARATOR, $folder), $folder, '\\'], ['', '', '/'], $file->getPathname());
    }
    sort($files);
    return $files;
}
register_shutdown_function(function () use ($db, $folder) {
    global $failures, $server;
    if ($server) {
        proc_terminate($server);
        proc_close($server);
    }
    $db->exec('DROP DATABASE IF EXISTS ' . TEST_CMS);
    if (is_dir("$folder/images/link")) @rmdir("$folder/images/link") || @unlink("$folder/images/link");
    foreach (array_reverse(is_dir($folder) ? files() : []) as $file) is_dir($folder . $file) ? @rmdir($folder . $file) : @unlink($folder . $file);
    @rmdir($folder);
    if ($failures) exit(1);
});

$tables = admin_test_tables($db, $live, TEST_CMS);
$db->exec("INSERT INTO settings (`key`, value) VALUES ('admin_theme', 'v2'), ('root_path', '/'), ('nav_items', '[]'), ('theme', '2004')");
$add = $db->prepare('INSERT INTO admin_users (id, username, permissions, password) VALUES (?, ?, ?, ?)');
foreach (['all', '', 'manage_settings', 'manage_store', 'manage_pages', 'manage_game_stats'] as $i => $permissions) $add->execute([$i + 1, "commtest$i", $permissions, 'x']);
$who = ['manage_settings' => 3, 'manage_store' => 4, 'manage_pages' => 5, 'manage_game_stats' => 6];
$db->exec("INSERT INTO notifications (id, admin_id, type, message, is_read) VALUES (1, 0, 'x', 'for all', 0), (2, 5, 'x', 'for five', 0)");
$db->exec("INSERT INTO content_servers (id, name, ip, port, total_capacity) VALUES (1, 'one', '127.0.0.1', 1, 1)");
$db->exec("INSERT INTO server_stats (server_id, last_checked) VALUES (1, NOW())");
$db->exec("INSERT INTO settings (`key`, value) VALUES ('main_network_ip', '127.0.0.1'), ('main_network_port', '1')");
$db->exec("INSERT INTO store_apps (appid, name, price) VALUES (70, 'Test app', 1)");

$png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==');
foreach (['images/sub', 'imagesX', 'storefront/images', 'secret', 'cms/admin'] as $sub) mkdir("$folder/$sub", 0777, true);
foreach (['images/a.png', 'images/sub/b.png', 'imagesX/x.png', 'secret/s.png', 'images/code.php'] as $file) file_put_contents("$folder/$file", $png);
exec('cmd /c mklink /J ' . escapeshellarg(str_replace('/', '\\', "$folder/images/link")) . ' ' . escapeshellarg(str_replace('/', '\\', "$folder/secret")) . ' 2>&1');
clearstatcache();

putenv("CMS_TEST_FOLDER=$folder");
putenv('CMS_TEST_DB=' . TEST_CMS);
// The pages run from a copy: nothing they do can reach the live files.
$web = admin_site_copy($web);
$server = proc_open([PHP_BINARY, '-d', "auto_prepend_file=$web/tests/AdminPagesTest.php", '-S', "127.0.0.1:$port", '-t', $web], [['file', 'NUL', 'r'], ['file', 'NUL', 'w'], ['file', 'NUL', 'w']], $pipes);
for ($i = 0; $i < 50 && !@fsockopen('127.0.0.1', $port); $i++) usleep(100000);

// ------------------------------------------------------------ every file, logged out
$wrong = [];
$open = [];
$before = [state(), files()];
foreach (glob("$web/cms/admin/*.php") as $file) {
    $name = basename($file);
    [$status, $body, $to] = request("cms/admin/$name", 0);
    [$status2, $body2, $to2] = request("cms/admin/$name", 0, ['action' => 'save', 'save' => '1', 'id' => '1', 'delete' => '1'], true);
    $closed = fn(int $status, string $body, string $to): bool => in_array($status, [401, 403, 404, 503], true) || str_contains($to, 'login.php') || trim($body) === '' && $to === '';
    if ($name === 'legacy_storefront.php') $closed = fn(int $status, string $body, string $to): bool => trim($body) === '' && str_ends_with($to, 'legacy_storefront_games.php');
    if ($name === 'admin_footer.php') $closed = fn(int $status, string $body, string $to): bool => !str_contains($body, 'commtest');
    if (!$closed($status, $body, $to) || !$closed($status2, $body2, $to2)) $wrong[] = "$name $status $status2";
}
check('logged out: no file of cms/admin does or shows anything' . ($wrong ? ': ' . implode(', ', $wrong) : ''), !$wrong && $before === [state(), files()]);

// ----------------------------------------------------- every file, without permissions
$everybody = ['index.php', 'search.php', 'notifications.php'];
$parts = ['admin_auth.php', 'admin_header.php', 'admin_footer.php', 'admin_popup.php', 'breadcrumbs.php', 'faq_order.php', 'legacy_storefront.php', 'storefront_main_dynamic.php'];
$wrong = [];
foreach (glob("$web/cms/admin/*.php") as $file) {
    $name = basename($file);
    if (in_array($name, [...$everybody, ...$parts], true)) continue;
    [$status, $body] = request("cms/admin/$name", 2);
    if ($status !== 403 && !str_contains($body, 'Access denied.')) $wrong[] = "$name $status";
}
check('without permissions: every page refuses' . ($wrong ? ': ' . implode(', ', $wrong) : ''), !$wrong && $before === [state(), files()]);
check('but the pages for everybody open', !array_filter($everybody, fn(string $name): bool => str_contains(request("cms/admin/$name", 2)[1], 'Access denied.')));

// ------------------------------------------------------------- the pages of this round
$count = fn(string $table): int => (int)$db->query("SELECT COUNT(*) FROM $table")->fetchColumn();
$setting = fn(string $key) => $db->query('SELECT value FROM settings WHERE `key` = ' . $db->quote($key))->fetchColumn();
$cases = [
    // page, permission, change, whether it was made, sent by script
    ['product_enhancements.php?action=save&type=overlays', 'manage_store', ['appid' => 70, 'title' => 'T', 'content' => '', 'start_date' => '', 'end_date' => '', 'active' => 1], fn() => $count('product_content_overlays') === 1],
    ['product_enhancements.php?action=save&type=discounts', 'manage_store', ['appid' => 70, 'discount_value' => 5, 'start_date' => '', 'end_date' => ''], fn() => $count('product_discounts') === 1],
    ['product_enhancements.php?action=delete&type=overlays', 'manage_store', ['id' => 1], fn() => $count('product_content_overlays') === 0],
    ['content_servers.php', 'manage_settings', ['delete' => 1], fn() => $count('content_servers') === 0],
    ['footer.php', 'manage_settings', ['save' => '1', 'footer' => 'new footer'], fn() => $setting('footer_html') === 'new footer'],
    ['header.php', 'manage_settings', ['save' => '1', 'logo' => 'new logo'], fn() => str_contains((string)$setting('header_config'), 'new logo')],
    ['survey_stats.php', 'manage_game_stats', ['add_category' => '', 'slug' => 'x', 'title' => 'X'], fn() => $count('survey_categories') === 1],
    ['survey_stats.php', 'manage_game_stats', ['add_entry' => '', 'category_id' => 1, 'label' => 'x', 'count' => 1], fn() => $count('survey_entries') === 1],
    ['survey_stats.php', 'manage_game_stats', ['delete_entry' => '', 'entry_id' => 1], fn() => $count('survey_entries') === 0],
    ['update_history.php?ajax=1', 'manage_pages', ['action' => 'save', 'appid' => 7, 'date' => '2004-01-01', 'title' => 'T', 'content' => ''], fn() => $count('platform_update_history') === 1, true],
    ['update_history.php?ajax=1', 'manage_pages', ['action' => 'delete', 'id' => 1], fn() => $count('platform_update_history') === 0, true],
    ['tabbed_capsule_management.php?action=create_tab', 'manage_store', ['tab_name' => 'T', 'tab_order' => 1], fn() => $count('tabbed_capsules') === 1],
    ['plugin.php?page=demo_settings', 'manage_settings', ['demo_option' => 'new'], fn() => $setting('demo_option') === 'new'],
];
foreach ($cases as $case) {
    [$page, $permission, $post, $made, $script] = $case + [4 => false];
    $before = state();
    $page = "cms/admin/$page";
    $name = basename($page) . ' ' . implode(' ', array_keys(array_slice($post, 0, 2)));
    $right = $post + ['csrf_token' => 'right'];
    $other = $permission === 'manage_game_stats' ? 5 : 6;
    check("$name: refused logged out and without $permission", str_contains(request($page, 0, $right)[2], 'login.php') && request($page, 0, $right, true)[0] === 401
        && request($page, 2, $right)[0] === 403 && request($page, $other, $right, true)[0] === 403 && $before === state());
    check("$name: refused when forged", request($page, $who[$permission], $post)[0] === 403 && request($page, $who[$permission], $post + ['csrf_token' => 'wrong'], true)[0] === 403 && $before === state());
    [$status, $body] = request($page, $who[$permission], $right, $script);
    check("$name: done with $permission", in_array($status, [200, 302], true) && $made());
}
$db->exec("INSERT INTO product_content_overlays (appid, title) VALUES (70, 'needle')");
foreach (['product_enhancements.php' => 'manage_store', 'content_servers.php' => 'manage_settings', 'footer.php' => 'manage_settings', 'header.php' => 'manage_settings', 'survey_stats.php' => 'manage_game_stats',
    'update_history.php' => 'manage_pages', 'tabbed_capsule_management.php' => 'manage_store', 'troubleshooter.php' => 'manage_pages', 'plugin.php?page=demo_settings' => 'manage_settings'] as $page => $permission) {
    [$status, $body] = request("cms/admin/$page", $who[$permission]);
    preg_match_all('/<form[^>]*method="post".*?<\/form>/si', $body, $forms);
    $without = array_filter($forms[0], fn(string $form): bool => !str_contains($form, 'name="csrf_token" value="right"'));
    check("$page opens, and every form has the token", $status === 200 && str_contains($body, '</html>') && !$without && !preg_match('/<b>(Warning|Fatal error|Deprecated|Notice)/', $body));
}
check('custom_pages.php shows no page before the check', str_contains(request('cms/admin/custom_pages.php?ajax=1&edit=x', 2)[1], 'Access denied.'));
check('product_enhancements.php prints no typed-in type', !str_contains(request('cms/admin/product_enhancements.php?type=%22%3E%3Cscript%3Ex', 4)[1], '"><script>x'));
$read = fn(int $id): int => (int)$db->query("SELECT is_read FROM notifications WHERE id = $id")->fetchColumn();
$dismiss = fn(int $id, int $who, string $token): int => request('cms/admin/notifications.php', $who, ['id' => $id, 'csrf_token' => $token], true)[0];
check('notifications: only with the token, and only the own ones', $dismiss(1, 2, 'wrong') === 403 && $read(1) === 0 && $dismiss(2, 2, 'right') === 404 && $read(2) === 0
    && $dismiss(1, 2, 'right') === 200 && $read(1) === 1 && $dismiss(2, 5, 'right') === 200 && $read(2) === 1);

// A refusal stays one while it cannot be logged.
$db->exec('RENAME TABLE admin_logs TO admin_logs_off');
$status = [request('cms/admin/footer.php', 2)[0], request('cms/admin/simple_file_api.php', 6, ['action' => 'list'])[0]];
$db->exec('RENAME TABLE admin_logs_off TO admin_logs');
check('a failing log does not change a refusal', $status === [403, 403]);

// Refused requests leave the caches alone. The marker is in the cache folder of the copy.
$marker = "$web/cms/cache/twig/admin_pages_test/marker";
$clears = function (string $page, int $who, array $post) use ($marker): bool {
    @mkdir(dirname($marker), 0777, true);
    file_put_contents($marker, '');
    request("cms/admin/$page", $who, $post);
    clearstatcache();
    $cleared = !is_file($marker);
    @unlink($marker);
    @rmdir(dirname($marker));
    return $cleared;
};
check('no cache is cleared for somebody whom the page refuses', !$clears('support_2003.php', 2, ['save' => '1']) && !$clears('performance.php', 5, ['save' => '1', 'clear_cache' => '1']) && !$clears('footer.php', 3, ['save' => '1', 'footer' => 'x']));
check('but for those who may save, with or without the token', $clears('support_2003.php', 5, ['save_nothing' => '1']) && $clears('performance.php', 3, ['save' => '1', 'clear_cache' => '1']) && $clears('footer.php', 3, ['save' => '1', 'footer' => 'x', 'csrf_token' => 'right']));
$script = (string)file_get_contents("$web/cms/admin/js/reliable-file-picker.js");
check('the picker asks for files only when it is opened', !str_contains($script, 'preload') && substr_count($script, 'action=list') === 1);
preg_match('/js\/admin-popup\.js\?v=(\d+)"/', request('cms/admin/roles.php', 1)[1], $version);
check('the script of the pop-ups is asked for by its time', (int)($version[1] ?? 0) === filemtime("$web/cms/admin/js/admin-popup.js"));

// ------------------------------------------------------------------------ file pickers
$apis = ['simple_file_api.php' => 4, 'file_manager_simple.php' => 5, 'file_manager_standalone.php' => 4, 'file_manager.php' => 1];
$list = fn(string $api, int $who, mixed $path): array => request("cms/admin/$api", $who, ['action' => 'list', 'path' => $path]);
$bad = ['../secret', 'images/../secret', 'images/..\\..\\secret', 'images/....//secret', '..%2fsecret', '%2e%2e/secret', 'secret', '/secret', '\\secret', 'imagesX', 'images/link', 'images/.. /secret', 'images/sub/../../secret',
    "$folder/secret", str_replace('/', '\\', "$folder/images"), 'file:///secret', 'images::$INDEX_ALLOCATION', "images\0/../secret", '.', '..', '', ['images']];
foreach ($apis as $api => $admin) {
    $names = array_column(json_decode($list($api, $admin, 'images')[1], true)['files'] ?? [], 'name');
    $refused = array_filter($bad, fn($path): bool => $list($api, $admin, $path)[0] === 400);
    check("$api: lists pictures of its folders and nothing else", $names === ['a.png'] && $refused === $bad && $list($api, $admin, '/images/sub/')[0] === 200);
    check("$api: refused logged out and without permission", $list($api, 0, 'images')[0] === 401 && $list($api, 6, 'images')[0] === 403 && !str_contains($list($api, 0, 'images')[1], 'a.png'));
}
check('simple_file_api.php answers as before', json_decode($list('simple_file_api.php', 4, 'images')[1], true) === ['success' => true, 'files' => [['name' => 'a.png', 'path' => 'images/a.png', 'type' => 'file', 'size' => strlen($png), 'url' => '/images/a.png']]]);

$upload = function (string $name, string $content, string $path, string $token = 'right', int $who = 4, string $api = 'file_manager_standalone.php'): int {
    return request("cms/admin/$api", $who, ['action' => 'upload', 'path' => $path, 'csrf_token' => $token, 'file' => new CURLStringFile($content, $name, 'image/png')])[0];
};
$code = '<?php echo 1;';
$before = files();
$stopped = $upload('x.php', $code, 'images') === 400 && $upload('x.png', $code, 'images') === 400 && $upload('x.gif', '<html><script>1</script></html>', 'images') === 400
    && $upload('x.php', $png, 'images') === 400 && $upload('x.html', $png, 'images') === 400 && $upload('x.phtml', $png, 'images') === 400 && $upload('.htaccess', $png, 'images') === 400
    && $upload('x.gif', $png, 'images') === 400 && $upload('x.svg', '<svg xmlns="http://www.w3.org/2000/svg"/>', 'images') === 400;
check('no PHP, HTML or svg can be uploaded', $stopped && $before === files());
$stopped = !array_filter(array_filter($bad, 'is_string'), fn(string $path): bool => $upload('x.png', $png, $path) !== 400);
check('nor anything outside the folders', $stopped && $before === files());
check('nor without the token or permission', $upload('x.png', $png, 'images', 'wrong') === 403 && $upload('x.png', $png, 'images', 'right', 0) === 401 && $upload('x.png', $png, 'images', 'right', 6) === 403 && $before === files());
$upload('new.php.png', $png, 'images');
$upload('a.png', $png, 'images/new folder');
$upload('a.png', $png, 'images');
$upload('nul.png', $png, 'images', 'right', 1, 'file_manager.php');
check('pictures are stored under a free, plain name', array_values(array_diff(files(), $before)) === ['/images/a_1.png', '/images/filenul.png', '/images/new folder', '/images/new folder/a.png', '/images/new_php.png']);

// The buttons of header.php: the key of a button is typed in too.
$before = files();
$button = function (string $key, string $name, string $content, string $field = 'img_file') use ($setting): array {
    $body = request('cms/admin/header.php', 3, ['save' => '1', 'logo' => 'l', 'csrf_token' => 'right', "buttons[$key][url]" => 'u', "buttons[$key][img]" => 'old', "buttons[$key][hover]" => '',
        "buttons[$key][alt]" => '', "buttons[$key][text]" => '', "{$field}[$key]" => new CURLStringFile($content, $name, 'image/jpeg')])[1];
    return [$body, json_decode((string)$setting('header_config'), true)['buttons'][0] ?? []];
};
$kept = !array_filter([['0', 'x.jpg', $code], ['0', 'x.jpg', '<html><script>1</script></html>'], ['0', 'x.php', $png], ['a/../../x', 'x.jpg', $code], ['0', 'x.png', $code, 'hover_file']], function (array $file) use ($button): bool {
    [$body, $stored] = $button(...$file);
    return !str_contains($body, 'Only pictures can be uploaded') || $stored['img'] !== 'old' || $stored['hover'] !== '';
});
check('header.php: no PHP or HTML named as a picture, and the button keeps its picture', $kept && $before === files());
[, $first] = $button('0', 'x.png', $png);
[, $odd] = $button('a/../../x', 'x.png', $png);
[, $hover] = $button('../../../x', 'x.png', $png, 'hover_file');
$new = array_values(array_diff(files(), $before, ['/cms/content']));
$urls = [$first['img'], $odd['img'], $hover['hover']];
sort($urls);
check('header.php: pictures go to cms/content, whatever the key', $new === $urls && !array_filter($new, fn(string $file): bool => !preg_match('~^/cms/content/btn_0_(hover_)?\d+(_\d+)?\.png$~', $file)));
foreach ($new as $file) unlink($folder . $file);
rmdir("$folder/cms/content");
file_put_contents("$folder/cms/content", '');
[$body, $stored] = $button('0', 'x.png', $png);
check('header.php: a picture that cannot be stored is not entered', str_contains($body, 'A picture could not be stored.') && $stored['img'] === 'old' && !preg_match('/<b>Fatal|admin_pages_test/', $body));
unlink("$folder/cms/content");

$manage = fn(array $post, int $who = 1): int => request('cms/admin/file_manager.php', $who, $post + ['csrf_token' => 'right'])[0];
$before = files();
$stopped = !array_filter(['../secret/s.png', 'images/../secret/s.png', 'secret/s.png', 'images/link/s.png', 'imagesX/x.png', 'images/code.php', 'images/code.php::$DATA', 'images/a.png.', 'images', '', "$folder/secret/s.png"],
    fn(string $path): bool => $manage(['action' => 'delete', 'path' => $path]) !== 400);
check('nothing else can be deleted', $stopped && $manage(['action' => 'delete', 'path' => 'images/a.png'], 4) === 403 && $manage(['action' => 'delete', 'path' => 'images/a.png', 'csrf_token' => 'wrong'] ) === 403 && $before === files());
$stopped = $manage(['action' => 'create_folder', 'path' => '../secret', 'name' => 'n']) === 400 && $manage(['action' => 'create_folder', 'path' => 'images/link', 'name' => 'n']) === 400 && $manage(['action' => 'create_folder', 'path' => 'images', 'name' => '']) === 400;
check('nor folders made elsewhere', $stopped && $before === files() && $manage(['action' => 'create_folder', 'path' => 'images', 'name' => '../n']) === 200 && is_dir("$folder/images/___n"));
check('a picture can be deleted', $manage(['action' => 'delete', 'path' => 'images/a.png']) === 200 && !is_file("$folder/images/a.png"));

// ------------------------------------------------- a finished page is no template code
$twig = 'A {{ 7*7 }} {{ {% endverbatim %} {BASE} Z';
$db->prepare('INSERT INTO admin_users (id, username, permissions, password) VALUES (7, ?, ?, ?)')->execute([$twig, 'all', 'x']);
$db->prepare("INSERT INTO notifications (id, admin_id, type, message, is_read) VALUES (7, 7, 'x', ?, 0)")->execute([$twig]);
$db->prepare("INSERT INTO settings (`key`, value) VALUES ('error_html', ?) ON DUPLICATE KEY UPDATE value = VALUES(value)")->execute([$twig]);
$body = request('cms/admin/error_page.php', 7)[1];
check('the name of an administrator, a notification and an editor show it as it was typed', substr_count($body, $twig) >= 3 && str_contains($body, '>' . $twig . '</textarea>') && str_contains($body, '</html>'));
$compiled = [];
foreach (is_dir("$web/cms/cache") ? new RecursiveIteratorIterator(new RecursiveDirectoryIterator("$web/cms/cache", FilesystemIterator::SKIP_DOTS)) : [] as $file) {
    if (str_contains((string)file_get_contents($file->getPathname()), 'Universal Admin')) $compiled[] = $file->getFilename();
}
check('after all these pages none of them is in the cache folder', !$compiled);

// ------------------------------------------------------------------- files beside them
check('tools for the command line do not run here', request('cms/utilities/fill.php', 1)[0] === 404 && request('sql/install_admin_steam_account.php', 1)[0] === 404 && $count('server_stats') === 0);
