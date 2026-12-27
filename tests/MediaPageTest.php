<?php
/**
 * The media library: only files that really are in cms/content/media are
 * registered, stored and deleted.
 *
 *     php tests/MediaPageTest.php
 *
 * PHP's own web server on a free port, prepared by AdminPagesTest.php, with a
 * scratch database and a scratch folder; both are removed afterwards.
 */
if (PHP_SAPI !== 'cli') exit;

// A name of its own for every run; the server and other processes get it from the environment.
define('TEST_CMS', getenv('CMS_TEST_DB') ?: 'cms_pages_test_' . getmypid());

$web = str_replace('\\', '/', dirname(__DIR__));

// ---------------------------------- one of several processes doing the same at once
if (isset($argv[1])) {
    [, $do, $at, $arguments] = $argv;
    define('CMS_ROOT', getenv('CMS_TEST_FOLDER'));
    $_SESSION = [];
    require_once "$web/cms/media_files.php";
    cms_get_db()->exec('USE ' . TEST_CMS);
    $results = [];
    foreach (json_decode(base64_decode($arguments), true) as $i => $argument) {
        // Everybody starts each round at the same time.
        while (microtime(true) < $at + $i * 0.15) usleep(100);
        try {
            $results[] = match ($do) {
                'name' => cms_admin_take_name(CMS_ROOT . '/names', $argument, 'png'),
                'register' => cms_media_register($argument)[0],
                'delete' => cms_media_delete($argument),
            };
        } catch (DomainException $e) {
            $results[] = 'refused';
        } catch (Throwable $e) {
            $results[] = 'ERROR ' . $e->getMessage();
        }
    }
    echo json_encode($results);
    exit;
}
$folder = str_replace('\\', '/', sys_get_temp_dir()) . '/media_page_test_' . getmypid();
$media = "$folder/cms/content/media";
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
/** [status, body] */
function request(string $page, int $who, ?array $post = null): array
{
    global $port;
    $curl = curl_init("http://127.0.0.1:$port/cms/admin/$page");
    curl_setopt_array($curl, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 60, CURLOPT_COOKIE => $who ? "who=$who" : '']
        + ($post === null ? [] : [CURLOPT_POSTFIELDS => array_filter($post, 'is_object') ? $post : http_build_query($post)]));
    $body = (string)curl_exec($curl);
    return [curl_getinfo($curl, CURLINFO_HTTP_CODE), $body];
}
function files(): array
{
    global $folder;
    $files = [];
    foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($folder, FilesystemIterator::SKIP_DOTS), RecursiveIteratorIterator::SELF_FIRST) as $file) {
        $files[] = str_replace('\\', '/', substr($file->getPathname(), strlen($folder)));
    }
    sort($files);
    return $files;
}
register_shutdown_function(function () use ($db, $folder, $media) {
    global $failures, $server;
    if ($server) {
        proc_terminate($server);
        proc_close($server);
    }
    $db->exec('DROP DATABASE IF EXISTS ' . TEST_CMS);
    // The link first, so that nothing behind it is touched.
    if (is_dir("$media/link")) @rmdir("$media/link");
    foreach (array_reverse(is_dir($folder) ? files() : []) as $file) is_dir($folder . $file) ? @rmdir($folder . $file) : @unlink($folder . $file);
    @rmdir($folder);
    if ($failures) exit(1);
});

$tables = admin_test_tables($db, $live, TEST_CMS);
$db->exec("INSERT INTO settings (`key`, value) VALUES ('admin_theme', 'v2'), ('root_path', '/'), ('nav_items', '[]')");
$db->exec("INSERT INTO admin_users (id, username, permissions, password) VALUES (1, 'commtest1', 'manage_pages', 'x'), (2, 'commtest2', 'manage_store', 'x')");

$png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==');
foreach ([$media . '/sub', "$folder/cms/content/mediaX", "$folder/secret", "$folder/cms/cms/content/media"] as $sub) mkdir($sub, 0777, true);
foreach (["$media/a.png", "$media/sub/b.png", "$media/.htaccess", "$folder/cms/content/mediaX/x.png", "$folder/cms/content/c.png", "$folder/secret/s.png", "$folder/index.php", "$folder/cms/config.php", "$folder/cms/cms/content/media/a.png"] as $file) {
    file_put_contents($file, $png);
}
exec('cmd /c mklink /J ' . escapeshellarg(str_replace('/', '\\', "$media/link")) . ' ' . escapeshellarg(str_replace('/', '\\', "$folder/secret")) . ' 2>&1');
clearstatcache();
check('the scratch folder has a link to the outside', is_file("$media/link/s.png"));

putenv("CMS_TEST_FOLDER=$folder");
putenv('CMS_TEST_DB=' . TEST_CMS);
// The pages run from a copy: nothing they do can reach the live files.
$web = admin_site_copy($web);
$server = proc_open([PHP_BINARY, '-d', "auto_prepend_file=$web/tests/AdminPagesTest.php", '-S', "127.0.0.1:$port", '-t', $web], [['file', 'NUL', 'r'], ['file', 'NUL', 'w'], ['file', 'NUL', 'w']], $pipes);
for ($i = 0; $i < 50 && !@fsockopen('127.0.0.1', $port); $i++) usleep(100000);

$right = ['csrf_token' => 'right'];
$register = fn(mixed $path, int $who = 1, array $token = ['csrf_token' => 'right']): array => request('media_register.php', $who, ['filename' => $path] + $token);
$rows = fn(): array => $db->query('SELECT filename FROM media ORDER BY id')->fetchAll(PDO::FETCH_COLUMN);
$id = function (string $path) use ($db): int {
    $stmt = $db->prepare('SELECT id FROM media WHERE filename = ?');
    $stmt->execute([$path]);
    return (int)$stmt->fetchColumn();
};
$p = '/cms/content/media/';
$windows = str_replace('/', '\\', $folder);
$drive = substr($windows, 0, 1);
$bad = [
    '/../index.php', '/index.php', '/cms/config.php', 'index.php', $p . '../c.png', $p . '../../config.php', $p . '../../../index.php', $p . 'sub/../../c.png', $p . 'sub/../a.png',
    $p . '..\\c.png', $p . '..\\..\\..\\index.php', '\\cms\\content\\media\\a.png', $p . '....//c.png', $p . '.. /c.png', $p . '..%2fc.png', $p . '%2e%2e/c.png', $p . '..%5cc.png', '%2fcms%2fcontent%2fmedia%2fa.png',
    "$folder/secret/s.png", "$windows\\secret\\s.png", "$media/a.png", "$p$windows\\secret\\s.png", "{$drive}:index.php", 'file:///' . "$folder/index.php", "\\\\localhost\\$drive\$" . substr($windows, 2) . '\\index.php',
    "//localhost/$drive\$" . substr($folder, 2) . '/index.php', '\\\\?\\' . "$windows\\index.php", '\\\\.\\' . "$windows\\index.php", $p . 'a.png.', $p . 'a.png ', $p . 'a.png::$DATA', $p . 'a.png:x', $p . 'sub::$INDEX_ALLOCATION/b.png',
    $p . 'link/s.png', $p . 'link', $p . 'sub', $p . 'sub/', $p, '/cms/content/media', '/cms/content/mediaX/x.png', $p . '.htaccess', $p . './a.png', $p . '/a.png', $p . 'nul', $p . 'con.png', $p . "a.png\0.txt", 'javascript:alert(1)', '',
];

// ------------------------------------------------------------------- registration
$disk = files();
$answer = json_decode($register($p . 'a.png')[1], true);
check('a file of the media folder is registered', $answer['success'] === true && $answer['id'] === $id($p . 'a.png') && $rows() === [$p . 'a.png']);
$again = json_decode($register($p . 'A.PNG')[1], true);
check('and only once, also in other letters', $again['success'] === true && $again['id'] === $answer['id'] && count($rows()) === 1);
check('also from a folder in it', $register($p . 'sub/b.png')[0] === 200 && $rows() === [$p . 'a.png', $p . 'sub/b.png']);
$let = array_filter($bad, fn(string $path): bool => $register($path)[0] !== 400);
check('no other path is' . ($let ? ': ' . json_encode(array_values($let)) : ''), !$let && $register($p . 'none.png')[0] === 400 && $register([$p . 'a.png'])[0] === 400 && request('media_register.php', 1, $right)[0] === 400 && count($rows()) === 2);
check('nothing without login, permission or token', $register($p . 'a.png', 0)[0] === 401 && $register($p . 'a.png', 2)[0] === 403 && $register($p . 'a.png', 1, [])[0] === 403
    && $register($p . 'a.png', 1, ['csrf_token' => 'wrong'])[0] === 403 && request('media_register.php?filename=' . urlencode($p . 'sub/b.png'), 1)[0] === 405 && count($rows()) === 2);
check('registering changes no files', $disk === files());

// ------------------------------------------------------------------------- deletion
$insert = $db->prepare('INSERT INTO media (filename, uploaded) VALUES (?, NOW())');
$before = count($rows());
foreach ($bad as $path) $insert->execute([$path]);
$ids = array_slice($db->query('SELECT id FROM media ORDER BY id')->fetchAll(PDO::FETCH_COLUMN), $before);
$wrong = [];
foreach ($ids as $i => $bad_id) {
    [$status, $body] = request('media.php', 1, ['delete' => $bad_id] + $right);
    if (!str_contains($body, 'so nothing was deleted') || $disk !== files()) $wrong[] = $bad[$i];
}
check('older rows with any other path delete nothing' . ($wrong ? ': ' . json_encode($wrong) : ''), !$wrong && count($rows()) === $before + count($bad));
[$status, $body] = request('media.php', 1);
check('the page offers to remove only the entry of these', substr_count($body, 'Remove only the entry (no file is deleted)') === count($bad) && substr_count($body, 'name="delete"') === $before
    && !str_contains($body, 'href="javascript:') && !preg_match('/<b>(Warning|Deprecated|Fatal error|Notice)/', $body));
preg_match_all('/<form[^>]*method="post".*?<\/form>/s', $body, $forms);
check('every form has the token', count($forms[0]) === $before + count($bad) + 1 && !array_filter($forms[0], fn(string $form): bool => !str_contains($form, 'name="csrf_token" value="right"')));
check('a forged request deletes and removes nothing', request('media.php', 1, ['delete' => $answer['id']])[0] === 403 && request('media.php', 1, ['delete' => $answer['id'], 'csrf_token' => 'wrong'])[0] === 403
    && request('media.php', 1, ['remove_entry' => $ids[0]])[0] === 403 && request('media.php', 2, ['delete' => $answer['id']] + $right)[0] === 403 && request('media.php', 0, ['delete' => $answer['id']] + $right)[0] === 302
    && request('media.php?delete=' . $answer['id'], 1)[0] === 200 && $disk === files() && count($rows()) === $before + count($bad));
foreach ($ids as $bad_id) request('media.php', 1, ['remove_entry' => $bad_id] + $right);
check('removing the entries leaves the disk alone', $disk === files() && $rows() === [$p . 'a.png', $p . 'sub/b.png']);
[$status, $body] = request('media.php', 1, ['delete' => $answer['id']] + $right);
check('a file is deleted with its entry, and only that', str_contains($body, 'File deleted.') && array_values(array_diff($disk, files())) === [$p . 'a.png'] && $rows() === [$p . 'sub/b.png']);
unlink("$media/sub/b.png");
check('of a file that is gone the entry goes', str_contains(request('media.php', 1)[1], '(file is missing)') && str_contains(request('media.php', 1, ['delete' => $id($p . 'sub/b.png')] + $right)[1], 'already gone') && $rows() === []);

// A link inside the media folder to another folder of it.
mkdir("$media/real");
file_put_contents("$media/real/c.png", $png);
exec('cmd /c mklink /J ' . escapeshellarg(str_replace('/', '\\', "$media/link2")) . ' ' . escapeshellarg(str_replace('/', '\\', "$media/real")) . ' 2>&1');
$insert->execute([$p . 'link2/c.png']);
$body = request('media.php', 1, ['delete' => $id($p . 'link2/c.png')] + $right)[1];
check('through a link in the folder nothing is deleted', is_file("$media/link2/c.png") && str_contains($body, 'so nothing was deleted') && is_file("$media/real/c.png") && str_contains($body, 'Remove only the entry (no file is deleted)'));
$insert->execute([$p . 'REAL/c.PNG']);
request('media.php', 1, ['delete' => $id($p . 'REAL/c.PNG')] + $right);
clearstatcache();
check('other letters are the same file', !is_file("$media/real/c.png"));
$db->exec('DELETE FROM media');
rmdir("$media/link2");
rmdir("$media/real");

// ---------------------------------------------------------------- several at once
$together = function (string $do, array $arguments): array {
    $at = microtime(true) + 2.5;
    $all = [];
    for ($i = 0; $i < 6; $i++) {
        $all[$i] = proc_open([PHP_BINARY, __FILE__, $do, (string)$at, base64_encode(json_encode($arguments))], [['file', 'NUL', 'r'], ['pipe', 'w'], ['file', 'NUL', 'w']], $out[$i]);
    }
    $results = [];
    foreach ($all as $i => $process) {
        $results[] = json_decode(stream_get_contents($out[$i][1]), true) ?? ['ERROR no answer'];
        proc_close($process);
    }
    return $results;
};
$rounds = range(1, 15);
mkdir("$folder/names");
file_put_contents("$folder/names/same.png", 'taken');
$names = array_merge(...$together('name', array_fill(0, 15, 'same')));
check('names taken at once are all different, and a taken one stays', count($names) === 90 && count(array_unique($names)) === 90 && !in_array('same.png', $names, true) && !preg_grep('/^ERROR/', $names) && file_get_contents("$folder/names/same.png") === 'taken');
foreach ($rounds as $i) file_put_contents("$media/r$i.png", $png);
$results = $together('register', array_map(fn(int $i): string => $p . "r$i.png", $rounds));
check('a file registered at once has one entry', count($rows()) === 15 && count(array_unique($rows())) === 15 && count(array_unique(array_map('json_encode', $results))) === 1 && !preg_grep('/^ERROR/', array_merge(...$results)));
$results = $together('delete', $results[0]);
check('a file deleted at once gives no error', !preg_grep('/^ERROR/', array_merge(...$results)) && $rows() === [] && !glob("$media/r*.png"));
array_map('unlink', glob("$folder/names/*"));

// A move that fails leaves no reservation: this file was not uploaded.
require_once dirname(__DIR__) . '/cms/admin_files.php';
file_put_contents("$folder/secret/tmp.png", $png);
$error = '';
try {
    cms_admin_store_picture(['name' => 'x.png', 'tmp_name' => "$folder/secret/tmp.png", 'error' => 0, 'size' => 70], "$folder/names", 'x');
} catch (RuntimeException $e) {
    $error = $e->getMessage();
}
check('a move that fails leaves nothing behind', str_contains($error, 'Could not store') && !glob("$folder/names/*") && is_file("$folder/secret/tmp.png"));
unlink("$folder/secret/tmp.png");
rmdir("$folder/names");

// --------------------------------------------------------------------------- upload
$upload = fn(string $name, string $content, array $token = ['csrf_token' => 'right'], int $who = 1): array => request('media.php', $who, ['upload' => '1', 'file' => new CURLStringFile($content, $name, 'image/png')] + $token);
$disk = files();
$code = '<?php echo 1;';
$stopped = !array_filter([['x.php', $code], ['x.png', $code], ['x.gif', '<html></html>'], ['x.php', $png], ['x.html', $png], ['.htaccess', $png], ['x.svg', '<svg xmlns="http://www.w3.org/2000/svg"/>'], ['x.gif', $png], ['x.png::$DATA', $png], ['x.png.', $png]],
    fn(array $file): bool => !str_contains($upload(...$file)[1], 'Only pictures can be uploaded'));
check('only pictures can be uploaded', $stopped && $disk === files() && $rows() === []);
check('and not without login, permission or token', $upload('x.png', $png, [])[0] === 403 && $upload('x.png', $png, $right, 2)[0] === 403 && $upload('x.png', $png, $right, 0)[0] === 302 && $disk === files());
$db->exec("CREATE TRIGGER media_fails BEFORE INSERT ON media FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'secret text'");
$body = $upload('new.png', $png)[1];
$db->exec('DROP TRIGGER media_fails');
check('without an entry the file is removed again', str_contains($body, 'This did not work') && !str_contains($body, 'secret text') && $disk === files() && $rows() === []);
$body = request('media.php', 1)[1];
check('the page has an upload form with the token, and no dead button', preg_match('/<template id="uploadPopup">.*?<form method="post" enctype="multipart\/form-data"><input type="hidden" name="csrf_token" value="right">.*?type="file" name="file".*?name="upload" value="1".*?<\/template>/s', $body) === 1
    && str_contains($body, 'js/admin-popup.js?v=') && !str_contains($body, 'openFilePicker'));
$upload('new.png', $png);
$upload('new.png', $png);
$upload('..\\..\\up.php.png', $png);
check('they get a free name in the media folder and are registered', array_values(array_diff(files(), $disk)) === [$p . 'new.png', $p . 'new_1.png', $p . 'up_php.png'] && $rows() === [$p . 'new.png', $p . 'new_1.png', $p . 'up_php.png']);
request('media.php', 1, ['delete' => $id($p . 'new.png')] + $right);
check('and can be deleted again', !is_file("$media/new.png") && is_file("$media/new_1.png") && count($rows()) === 2);
