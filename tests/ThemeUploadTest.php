<?php
/**
 * Theme archives (cms/admin/theme.php) and the favicon (settings.php).
 *
 *     php tests/ThemeUploadTest.php
 *
 * The pages run from a copy (admin_site_copy.php) with a scratch database and a
 * scratch folder; all of it is removed afterwards.
 */
if (PHP_SAPI !== 'cli') exit;

// A name of its own for every run; the server and other processes get it from the environment.
define('TEST_CMS', getenv('CMS_TEST_DB') ?: 'cms_pages_test_' . getmypid());

$web = str_replace('\\', '/', dirname(__DIR__));
require_once "$web/cms/db.php";
require_once __DIR__ . '/admin_site_copy.php';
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
/** [status, body, Location] */
function request(string $page, int $who, ?array $post = null, bool $script = false): array
{
    global $port;
    $curl = curl_init("http://127.0.0.1:$port/cms/admin/$page");
    curl_setopt_array($curl, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 60, CURLOPT_COOKIE => $who ? "who=$who" : '', CURLOPT_HTTPHEADER => $script ? ['X-Requested-With: XMLHttpRequest'] : []]
        + ($post === null ? [] : [CURLOPT_POSTFIELDS => $post]));
    $body = (string)curl_exec($curl);
    return [curl_getinfo($curl, CURLINFO_HTTP_CODE), $body, (string)curl_getinfo($curl, CURLINFO_REDIRECT_URL)];
}
/** Path => hash of every file and folder of the copy and the scratch folder, and what is left of uploads in the cache. */
function disk(): array
{
    global $site, $folder;
    $files = [];
    foreach ([$site, $folder] as $root) {
        foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS), RecursiveIteratorIterator::SELF_FIRST) as $file) {
            $path = str_replace('\\', '/', substr($file->getPathname(), strlen($root)));
            if (str_starts_with($path, '/cms/cache') && !preg_match('/theme_(upload|open)_/', $path)) continue;
            $files[$path] = $file->isDir() ? 'folder' : md5_file($file->getPathname());
        }
    }
    ksort($files);
    return $files;
}
$rows = fn(): array => [$db->query('SELECT * FROM themes ORDER BY name')->fetchAll(PDO::FETCH_NUM), $db->query('SELECT * FROM theme_settings ORDER BY theme, name')->fetchAll(PDO::FETCH_NUM),
    $db->query('SELECT * FROM settings ORDER BY `key`')->fetchAll(PDO::FETCH_NUM)];

$temp = str_replace('\\', '/', sys_get_temp_dir());
$folder = "$temp/admin_site_copy_theme_" . getmypid();
register_shutdown_function(function () use ($db, $folder) {
    global $server;
    if ($server) {
        proc_terminate($server);
        proc_close($server);
    }
    $db->exec('DROP DATABASE IF EXISTS ' . TEST_CMS);
    admin_site_remove($folder);
});
$site = admin_site_copy($web);
register_shutdown_function(function () {
    if ($GLOBALS['failures']) exit(1);
});
mkdir("$folder/zips", 0777, true);
$live_before = [scandir("$web/themes"), scandir("$web/cms"), scandir($web)];

$tables = admin_test_tables($db, $live, TEST_CMS);
$db->exec("INSERT INTO settings (`key`, value) VALUES ('admin_theme', 'v2'), ('root_path', '/'), ('nav_items', '[]'), ('theme', '2004'), ('favicon', '/favicon.ico'), ('auto_theme', '0')");
$db->exec("INSERT INTO admin_users (id, username, permissions, password) VALUES (1, 'commtest1', 'manage_settings', 'x'), (2, 'commtest2', 'manage_pages', 'x')");

putenv("CMS_TEST_FOLDER=$folder");
putenv('CMS_TEST_DB=' . TEST_CMS);
$server = proc_open([PHP_BINARY, '-d', "auto_prepend_file=$site/tests/AdminPagesTest.php", '-S', "127.0.0.1:$port", '-t', $site], [['file', 'NUL', 'r'], ['file', 'NUL', 'w'], ['file', 'NUL', 'w']], $pipes);
for ($i = 0; $i < 50 && !@fsockopen('127.0.0.1', $port); $i++) usleep(100000);

$right = ['csrf_token' => 'right'];
$good = ['layouts/index.twig' => 'one', 'assets/css/a.css' => 'a', 'config.php' => "<?php return ['colour' => 'red'];", 'images/a%20b.gif' => 'x'];
/** An archive as a string. $links: names that are written as links. */
$zip = function (array $files, array $links = []) use ($folder): string {
    static $number = 0;
    $path = "$folder/zips/" . $number++ . '.zip';
    $zip = new ZipArchive();
    $zip->open($path, ZipArchive::CREATE);
    foreach ($files as $name => $content) {
        str_ends_with((string)$name, '/') ? $zip->addEmptyDir(rtrim($name, '/')) : $zip->addFromString((string)$name, $content);
        if (in_array($name, $links, true)) $zip->setExternalAttributesName($name, ZipArchive::OPSYS_UNIX, 0120777 << 16);
    }
    $zip->close();
    $data = (string)file_get_contents($path);
    unlink($path);
    return $data;
};
$send = fn(string $name, string $data, array $more = [], int $who = 1): array => request('theme.php', $who, $more + $right + ['upload' => 'Upload', 'theme_zip' => new CURLStringFile($data, $name, 'application/zip')]);

// ------------------------------------------------------------------ a good archive
request('theme.php', 1);
[$status, $body] = $send('commtest one.zip', $zip($good + ['theme.json' => '{"settings":[{"name":"commtest_colour","default":"blue"}]}', 'empty/' => '']));
$new = "$site/themes/commtestone";
check('a theme with PHP and Twig is installed', str_contains($body, 'was installed') && is_dir("$new/empty") && file_get_contents("$new/config.php") === $good['config.php'] && file_get_contents("$new/images/a%20b.gif") === 'x');
check('and set up', $db->query("SELECT value FROM theme_settings WHERE theme = 'commtestone' AND name = 'colour'")->fetchColumn() === 'red' && $db->query("SELECT value FROM settings WHERE `key` = 'commtest_colour'")->fetchColumn() === 'blue'
    && $db->query("SELECT 1 FROM themes WHERE name = 'commtestone'")->fetchColumn() && str_contains($body, 'value="commtestone"'));
$send('slashes.zip', $zip(['layouts\\index.twig' => '1', 'assets\\a.css' => 'a']));
check('also from a program that writes "\\"', is_file("$site/themes/slashes/layouts/index.twig"));

// ------------------------------------------------------------------- bad archives
$state = [disk(), $rows()];
$wrong = [];
$drive = substr($site, 0, 2);
$names = ['../evil.php', '../../evil.php', 'assets/../../evil.php', '..\\evil.php', 'assets\\..\\..\\evil.php', '/evil.php', '\\evil.php', "$drive/evil.php", "$site/evil.php", str_replace('/', '\\', "$site\\evil.php"), 'C:evil.php', '//localhost/share/evil.php',
    '\\\\localhost\\share\\evil.php', 'assets/a.css:evil.php', 'assets::$INDEX_ALLOCATION/evil.php', '.. /evil.php', '.../evil.php', './evil.php', 'assets//evil.php', 'evil.php.', 'evil.php ', 'nul', 'assets/con.php', 'assets/COM1', "a\nb", 'a|b', '../'];
foreach ($names as $name) {
    [$status, $body] = $send('evil.zip', $zip($good + [$name => 'evil']));
    if (!str_contains($body, 'does not stay in the folder') || [disk(), $rows()] !== $state) $wrong[] = $name;
}
check('an entry that leaves the folder refuses the whole archive' . ($wrong ? ': ' . json_encode($wrong) : ''), !$wrong);
$refuse = fn(string $name, string $data, string $why): bool => str_contains($send($name, $data)[1], $why) && [disk(), $rows()] === $state;
check('so does a link', $refuse('evil.zip', $zip($good + ['assets/link' => '../../../cms'], ['assets/link']), 'is a link'));
check('the same file twice', $refuse('evil.zip', $zip($good + ['LAYOUTS/INDEX.twig' => 'two']), 'in it twice') && $refuse('evil.zip', $zip($good + ['assets/x' => '1', 'assets/x/y' => '2']), 'in it twice'));
$damaged = $zip(['layouts/index.twig' => 'x', 'assets/a.css' => $long = str_repeat(bin2hex(random_bytes(500)), 5)]);
$at = strpos($damaged, 'assets/a.css') + 60;
$damaged = substr_replace($damaged, str_repeat("\xff", 80), $at, 80);
check('a damaged archive, no archive, and one without templates', $refuse('evil.zip', $damaged, 'is damaged') && $refuse('evil.zip', 'no zip', 'cannot be opened') && $refuse('evil.zip', $zip(['assets/a.css' => 'a']), 'has no templates')
    && $refuse('evil.zip', $zip(['layouts/index.twig' => 'a']), 'has no templates') && $refuse('evil.rar', $zip($good), 'Only .zip') && $refuse('....zip', $zip($good), 'name of the archive') && $refuse('nul.zip', $zip($good), 'name of the archive'));
check('mistakes in its own PHP or SQL', $refuse('evil.zip', $zip(['config.php' => '<?php this is wrong'] + $good), 'could not be installed') && $refuse('evil.zip', $zip(['config.php' => "<?php throw new Exception('secret text');"] + $good), 'could not be installed')
    && $refuse('evil.zip', $zip($good + ['sql/a.sql' => 'WRONG SQL']), 'could not be installed'));

// ---------------------------------------------------------------- an existing theme
$other = ['layouts/index.twig' => 'two', 'assets/b.css' => 'b'];
[$status, $body] = $send('commtestone.zip', $zip($other));
check('an existing theme stays, and the page asks', str_contains($body, 'already exists. Nothing was changed.') && str_contains($body, 'name="replace" value="commtestone"') && [disk(), $rows()] === $state);
check('also in other letters, or with another name confirmed', str_contains($send('COMMTESTONE.zip', $zip($other))[1], 'already exists') && str_contains($send('commtestone.zip', $zip($other), ['replace' => 'slashes'])[1], 'already exists')
    && str_contains($send('commtestone.zip', $zip($other), ['replace' => '1'])[1], 'already exists') && [disk(), $rows()] === $state);
check('a failed replacement leaves the theme as it was', str_contains($send('commtestone.zip', $zip($other + ['../x' => '']), ['replace' => 'commtestone'])[1], 'does not stay') && str_contains($send('commtestone.zip', $zip($other + ['config.php' => '<?php wrong wrong']), ['replace' => 'commtestone'])[1], 'could not be installed')
    && str_contains($send('commtestone.zip', $zip($other + ['sql/a.sql' => 'WRONG']), ['replace' => 'commtestone'])[1], 'could not be installed') && [disk(), $rows()] === $state);
// PHP of the theme that ends the request while it is set up: exit, and an error that cannot be caught.
$ends = ['exit' => '<?php exit;', 'fatal error' => '<?php function cms_get_db() {}', 'memory' => "<?php ini_set('memory_limit', '20M'); \$x = str_repeat('x', 1 << 30);"];
$wrong = [];
foreach ($ends as $how => $php) {
    foreach (['commtestone.zip' => ['replace' => 'commtestone'], 'evil.zip' => []] as $sent => $more) {
        $body = $send($sent, $zip($other + ['config.php' => $php]), $more)[1];
        clearstatcache();
        if (!str_contains($body, 'could not be installed') || [disk(), $rows()] !== $state) $wrong[] = "$how $sent";
    }
}
check('a theme that ends the request leaves everything as it was' . ($wrong ? ': ' . implode(', ', $wrong) : ''), !$wrong);
// The folder appears between the question and the move.
file_put_contents("$folder/zips/late.php", '<?php define("CMS_ROOT", getenv("CMS_TEST_FOLDER")); require $argv[1] . "/cms/theme_archive.php"; cms_get_db()->exec("USE " . getenv("CMS_TEST_DB"));
    $work = $argv[1] . "/cms/cache/late"; mkdir("$work/new", 0777, true); $undo = null;
    try { cms_place_theme("slashes", $argv[1] . "/themes/slashes", $work, false, $undo); echo "placed"; } catch (CmsThemeExists $e) { echo "exists"; }
    if ($undo) $undo(); cms_remove_folder($work);');
$late = (string)shell_exec(escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg("$folder/zips/late.php") . ' ' . escapeshellarg($site));
unlink("$folder/zips/late.php");
check('a theme that appeared meanwhile is not replaced', $late === 'exists' && [disk(), $rows()] === $state);
check('parts of the site cannot be replaced', str_contains($send('v2_admin.zip', $zip($other), ['replace' => 'v2_admin'])[1], 'cannot be replaced') && str_contains($send('2002_forum.zip', $zip($other), ['replace' => '2002_forum'])[1], 'cannot be replaced') && [disk(), $rows()] === $state);
// A link in the old theme must not lead the deletion elsewhere.
file_put_contents("$folder/kept.txt", 'kept');
exec('cmd /c mklink /J ' . escapeshellarg(str_replace('/', '\\', "$new/link")) . ' ' . escapeshellarg(str_replace('/', '\\', $folder)) . ' 2>&1');
$linked = is_file("$new/link/kept.txt");
[$status, $body] = $send('commtestone.zip', $zip($other), ['replace' => 'commtestone']);
clearstatcache();
check('with its name confirmed it is replaced as a whole', str_contains($body, 'was installed') && file_get_contents("$new/layouts/index.twig") === 'two' && !file_exists("$new/config.php") && !file_exists("$new/link") && !glob("$site/cms/cache/theme_upload_*"));
check('and nothing behind a link in it is deleted', $linked && is_file("$folder/kept.txt"));

// -------------------------------------------------------------- token and permission
$state = [disk(), $rows()];
$changes = [['upload' => 'Upload', 'theme_zip' => new CURLStringFile($zip($good), 'forged.zip', 'application/zip')], ['ajax_save' => '1', 'theme' => 'slashes'], ['ajax_auto_theme' => '1', 'auto_theme' => '0'],
    ['ajax_holiday' => '1', 'holiday_mode' => 'on', 'holiday_start' => '12-15', 'holiday_end' => '01-05', 'holiday_date_source' => 'server']];
$refused = true;
foreach ($changes as $post) {
    foreach ([[1, []], [1, ['csrf_token' => 'wrong']], [2, $right], [0, $right]] as [$who, $token]) {
        foreach ([true, false] as $script) $refused = in_array(request('theme.php', $who, $post + $token, $script)[0], [401, 403, 302], true) && $refused;
    }
}
request('theme.php?upload=1&ajax_save=1&theme=slashes&ajax_auto_theme=1&auto_theme=1&ajax_holiday=1&holiday_mode=on', 1, null, true);
check('no change without token, permission or login, or by address', $refused && [disk(), $rows()] === $state);
$done = fn(array $post): bool => (json_decode(request('theme.php', 1, $post + $right, true)[1], true)['success'] ?? false) === true;
$setting = fn(string $key) => $db->query('SELECT value FROM settings WHERE `key` = ' . $db->quote($key))->fetchColumn();
check('with the token each works', $done($changes[1]) && $setting('theme') === 'slashes' && $done($changes[2]) && $done($changes[3]) && $setting('holiday_mode') === 'on');
[$status, $body] = request('theme.php', 1);
check('the form and the three scripts send it', substr_count($body, "formData.append('csrf_token', \"right\")") === 3 && preg_match('/<form method="post" enctype[^>]*>\s*<input type="hidden" name="csrf_token" value="right">/', $body) && !str_contains($body, 'name="replace"')
    && !preg_match('/<b>(Warning|Deprecated|Fatal error|Notice)/', $body));

// -------------------------------------------------------------------------- favicon
$png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==');
$ico = "\0\0\1\0\1\0" . "\1\1\0\0\1\0\x20\0" . pack('VV', strlen($png), 22) . $png;
$save = $right + ['save' => 'Save', 'site_title' => 'T', 'news_cdr_date_limit' => '0', 'supportemail' => '', 'smtp_host' => '', 'smtp_port' => '', 'smtp_user' => '', 'smtp_pass' => '', 'root_path' => '/', 'admin_theme' => 'v2', 'news_year_only' => '1'];
$favicon = fn(string $name, string $content): string => request('settings.php', 1, $save + ['favicon' => new CURLStringFile($content, $name, 'image/x-icon')])[2];
$content = fn(): array => is_dir("$folder/cms/content") ? array_values(array_diff(scandir("$folder/cms/content"), ['.', '..'])) : [];
$wrong = [];
foreach ([['favicon.ico', '<?php echo 1;'], ['favicon.php', $ico], ['favicon.html', $png], ['favicon.ico', $png], ['favicon.svg', '<svg xmlns="http://www.w3.org/2000/svg"/>']] as [$name, $data]) {
    if (!str_contains($favicon($name, $data), 'favicon=refused') || $content() || $setting('favicon') !== '/favicon.ico') $wrong[] = $name;
}
check('favicon: only icons and pictures, and the setting stays' . ($wrong ? ': ' . implode(', ', $wrong) : ''), !$wrong && $setting('site_title') === 'T');
check('favicon: the page says so', str_contains(request('settings.php?saved=1&favicon=refused', 1)[1], 'The favicon was not changed'));
$first = [$favicon('my.ico', $ico), $setting('favicon')];
$second = [$favicon('my.png', $png), $setting('favicon')];
$favicon('other.ico', $ico);
check('favicon: stored, the folder made, and the setting changed', !str_contains($first[0], 'favicon=') && $first[1] === '/cms/content/favicon.ico' && $second[1] === '/cms/content/favicon.png' && $setting('favicon') === '/cms/content/favicon_1.ico'
    && $content() === ['favicon.ico', 'favicon.png', 'favicon_1.ico'] && file_get_contents("$folder/cms/content/favicon.ico") === $ico);
request('settings.php', 1, $save);
check('favicon: saving without a file changes nothing', $setting('favicon') === '/cms/content/favicon_1.ico');
foreach ($content() as $name) unlink("$folder/cms/content/$name");
rmdir("$folder/cms/content");
file_put_contents("$folder/cms/content", '');
check('favicon: when it cannot be stored the setting stays', str_contains($favicon('my.ico', $ico), 'favicon=failed') && $setting('favicon') === '/cms/content/favicon_1.ico');

check('the live folders are as before', $live_before === [scandir("$web/themes"), scandir("$web/cms"), scandir($web)]);
