<?php
/**
 * What visitors upload: only pictures, written anew under a name of our own, in the
 * café sign-up; and only stored, never run or shown as a page, in the map contest.
 *
 *     php tests/PublicUploadsTest.php
 *
 * PHP's own web server on a free port, with a copy of the site and a scratch
 * database (CMS_TEST_DB names it); both are removed afterwards. All files are harmless.
 */
if (PHP_SAPI !== 'cli') exit;

$web = str_replace('\\', '/', dirname(__DIR__));
$scratch = getenv('CMS_TEST_DB') ?: 'cms_uploads_test_' . getmypid();
if (!preg_match('/^\w*test\w*$/', $scratch)) exit("CMS_TEST_DB must have \"test\" in its name\n");
require_once "$web/cms/db.php";
restore_exception_handler();
require_once __DIR__ . '/admin_site_copy.php';

$server = null;
$failures = 0;
function check(string $name, bool $ok): void
{
    global $failures;
    if (!$ok) $failures++;
    echo ($ok ? 'ok   ' : 'FAIL ') . $name . "\n";
}
$db = cms_get_db();
$live = $db->query('SELECT DATABASE()')->fetchColumn();
register_shutdown_function(function () use ($db, $scratch) {
    global $server;
    if ($server) {
        proc_terminate($server);
        proc_close($server);
    }
    $db->exec("DROP DATABASE IF EXISTS $scratch");
});
admin_test_tables($db, $live, $scratch);
$db->exec("INSERT INTO settings SELECT * FROM `$live`.settings WHERE `key` <> 'MapContest'");
foreach (['legacy_form_pages', 'cafe_directory_names'] as $table) $db->exec("INSERT INTO $table SELECT * FROM `$live`.$table");
$db->exec("REPLACE INTO settings (`key`, value) VALUES ('theme', '2004')");

$site = admin_site_copy($web);
foreach (glob("$web/*.php") as $file) if (basename($file) !== 'install.php') copy($file, "$site/" . basename($file));
$copy = function (string $from, string $to) use (&$copy) {
    @mkdir($to, 0777, true);
    foreach (array_diff(scandir($from), ['.', '..']) as $name) {
        if (is_dir("$from/$name")) $copy("$from/$name", "$to/$name");
        elseif (preg_match('/\.(twig|php|html|css|js)$/', $name)) copy("$from/$name", "$to/$name");
    }
};
foreach (['themes', 'cafe', 'storefront'] as $part) $copy("$web/$part", "$site/$part");
if ($overlay = getenv('CMS_TEST_OVERLAY')) admin_site_copy_folder(str_replace('\\', '/', $overlay), $site);
file_put_contents("$site/cms/config.php", '<?php $c = include ' . var_export("$web/cms/config.php", true) . "; \$c['dbname'] = '$scratch'; return \$c;");
array_map('unlink', glob("$site/cafe/tmp/*") ?: []);
$port = admin_test_port();
$server = proc_open([PHP_BINARY, '-d', 'zend.exception_ignore_args=1', '-S', "127.0.0.1:$port", '-t', $site],
    [['file', 'NUL', 'r'], ['file', "$site/server.log", 'w'], ['file', "$site/server.log", 'a']], $pipes, $site);
for ($i = 0; $i < 100 && !@fsockopen('127.0.0.1', $port); $i++) usleep(100000);

/** Sends a form with files, written by hand so that a file can have any name. [status, body, headers] */
function send(string $page, array $fields, array $files, string $jar): array
{
    global $port;
    $line = 'ptest' . bin2hex(random_bytes(8));
    $body = '';
    foreach ($fields as $name => $value) $body .= "--$line\r\nContent-Disposition: form-data; name=\"$name\"\r\n\r\n$value\r\n";
    foreach ($files as $name => [$as, $bytes]) $body .= "--$line\r\nContent-Disposition: form-data; name=\"$name\"; filename=\"$as\"\r\nContent-Type: image/jpeg\r\n\r\n$bytes\r\n";
    $c = curl_init("http://127.0.0.1:$port/$page");
    curl_setopt_array($c, [CURLOPT_RETURNTRANSFER => true, CURLOPT_HEADER => true, CURLOPT_TIMEOUT => 90, CURLOPT_COOKIEFILE => $jar, CURLOPT_COOKIEJAR => $jar]);
    if ($fields || $files) curl_setopt_array($c, [CURLOPT_POSTFIELDS => "$body--$line--\r\n", CURLOPT_HTTPHEADER => ["Content-Type: multipart/form-data; boundary=$line"]]);
    $answer = (string)curl_exec($c);
    $size = curl_getinfo($c, CURLINFO_HEADER_SIZE);
    curl_setopt($c, CURLOPT_COOKIELIST, 'FLUSH');
    return [curl_getinfo($c, CURLINFO_HTTP_CODE), substr($answer, $size), substr($answer, 0, $size)];
}
function files(string $folder): array
{
    if (!is_dir($folder)) return [];
    $out = [];
    foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($folder, FilesystemIterator::SKIP_DOTS)) as $f) $out[] = str_replace('\\', '/', $f->getPathname());
    sort($out);
    return $out;
}

// ------------------------------------------------------------ the files
$image = imagecreatetruecolor(300, 150);
imagefill($image, 0, 0, imagecolorallocate($image, 200, 60, 60));
ob_start(); imagejpeg($image); $jpeg = ob_get_clean();
ob_start(); imagepng($image); $png = ob_get_clean();
ob_start(); imagegif($image); $gif = ob_get_clean();
$chunk = fn(string $type, string $data) => pack('N', strlen($data)) . $type . $data . pack('N', crc32($type . $data));
$huge = "\x89PNG\r\n\x1a\n" . $chunk('IHDR', pack('NNCCCCC', 60000, 60000, 8, 2, 0, 0, 0)) . $chunk('IDAT', gzcompress('x')) . $chunk('IEND', '');
$words = 'ptest plain words';

// ------------------------------------------------------------ the café sign-up's logo
$tmp = "$site/cafe/tmp";
$known = files("$site/cafe");
$jar = "$site/jar";
$step = 'cafe/index.php?area=cafe/signup&country=US&page=4';
send('cafe/index.php?area=cafe/signup&country=US&page=1', [], [], $jar);
$logo = function (string $name, string $bytes) use ($step, $jar) { return send($step, ['sCafeName' => 'Ptest Cafe'], ['uploaded' => [$name, $bytes]], $jar); };
$goesOn = fn(array $r) => $r[0] === 200 && str_contains($r[1], 'name="CardHolder"') && str_contains($r[1], '</html>') && !str_contains($r[1], 'Fatal error');
$names = ['a.php', 'a.php.jpg', 'a.jpg.php', 'a.phtml', '.htaccess', '../x.jpg', "a.php\0.jpg", 'a%00.jpg', "it's \\\"quoted\\\".jpg", 'words.jpg', 'words.png'];
foreach ($names as $name) {
    $before = files("$site/cafe");
    $r = $logo($name, $words);
    check('logo, plain words named ' . addcslashes($name, "\0") . ': refused, the sign-up goes on', files("$site/cafe") === $before && $goesOn($r) && str_contains($r[1], 'must be a JPEG or PNG picture'));
}
foreach (['a.php', 'a.jpg.php', 'a.php.jpg', 'a.phtml', '.htaccess', '../x.jpg', "a.php\0.jpg", "it's \\\"quoted\\\".jpg", 'a.png'] as $name) {
    $r = $logo($name, $jpeg);
    $new = array_values(array_diff(files("$site/cafe"), $known));
    check('logo, a real picture named ' . addcslashes($name, "\0") . ': stored under a name of our own', $goesOn($r) && count($new) === 1 && preg_match('~/cafe/tmp/[0-9a-f]{32}\.jpg$~', $new[0]));
}
foreach (['jpg' => [$jpeg, IMAGETYPE_JPEG], 'png' => [$png, IMAGETYPE_PNG]] as $ending => [$bytes, $type]) {
    $r = $logo("logo.$ending", $bytes . $words);
    $new = array_values(array_diff(files("$site/cafe"), $known));
    $info = $new ? @getimagesize($new[0]) : false;
    check("logo, $ending with text behind it: only the scaled picture is stored", $goesOn($r) && count($new) === 1 && $info && [$info[0], $info[1], $info[2]] === [100, 50, $type]
        && !str_contains(file_get_contents($new[0]), 'ptest') && str_ends_with($new[0], ".$ending"));
    $review = send('cafe/index.php?area=cafe/signup&country=US&page=5', ['CardHolder' => 'x'], [], $jar);
    check("logo, $ending: shown on the review page", $new && str_contains($review[1], '<img src="tmp/' . basename($new[0]) . '">'));
    check("logo, $ending: can be opened", $new && send('cafe/tmp/' . basename($new[0]), [], [], $jar)[1] === file_get_contents($new[0]));
}
$before = files("$site/cafe");
foreach (['claiming 60000 x 60000 pixels' => $huge, 'a GIF' => $gif, 'more than 2 MB' => $jpeg . str_repeat('x', 2 * 1024 * 1024), 'cut off' => substr($png, 0, 60), 'empty' => ''] as $what => $bytes) {
    $r = $logo('a.png', $bytes);
    check("logo, $what: refused, the sign-up goes on", files("$site/cafe") === $before && $goesOn($r) && str_contains($r[1], 'You can go on without it.'));
}
$r = send($step, ['sCafeName' => 'Ptest Cafe'], ['uploaded[]' => ['a.php', $words]], $jar);
check('logo, a list of files: refused', files("$site/cafe") === $before && $goesOn($r));
$r = send($step, ['sCafeName' => 'Ptest Cafe'], ['uploaded' => ['', '']], $jar);
check('no logo: no message', $goesOn($r) && !str_contains($r[1], 'go on without it'));
check('the sign-up never moves the sent file', !preg_match('/move_uploaded_file\s*\(|copy\s*\(/', file_get_contents("$site/cafe/signup.php")));
check('cafe/tmp/.htaccess lets only pictures through', str_contains((string)@file_get_contents(is_file("$tmp/.htaccess") ? "$tmp/.htaccess" : "$web/cafe/tmp/.htaccess"), 'Require all denied'));

// ------------------------------------------------------------ the map contest
$store = "$site/cms/private/map_contest";
$jar = "$site/jar2";
$contest = fn(array $files) => send('map_contest.php', ['mc_page' => '2', 'mapName' => 'Ptest', 'mapDescription' => 'x'], $files, $jar);
send('map_contest.php', ['mc_page' => '1', 'cEmail' => 'ptest@example.invalid'] + array_fill_keys(['cFullName', 'cAddress', 'cCity', 'cState', 'cCountry', 'cZip', 'cDOB', 'cPhone'], 'x'), [], $jar);
$contest(['screenshot1' => ['a.txt', $words]]);     // makes the visitor's folder and its mark
$page2 = fn(array $r) => $r[0] === 200 && str_contains($r[1], 'Page 2 of 3');
foreach (['a.php', 'a.jpg.php', 'a.phtml', '.htaccess', 'a.html', 'a.svg', 'a.jpg', '../x.png'] as $name) {
    $before = files($site);
    $r = $contest(['screenshot1' => [$name, $words]]);
    check("map contest, plain words named $name as a screenshot: refused", files("$store") === array_values(array_filter($before, fn($f) => str_starts_with($f, $store))) && $page2($r) && str_contains($r[1], 'mc-msg'));
}
foreach (['a.html' => $words, 'a.php' => 'VBSP', 'a.zip' => $words, 'a.rar' => $words, 'a.7z' => $words, 'a.svg' => $words] as $name => $bytes) {
    $before = files($store);
    $r = $contest(['sourceFiles' => [$name, $bytes]]);
    check("map contest, no archive but named $name: refused", files($store) === $before && str_contains($r[1], 'Source files:'));
}
$before = files($store);
$r = $contest(['screenshot1' => ['a.png', $huge]]);
check('map contest, a picture claiming 60000 x 60000 pixels: refused', files($store) === $before && $page2($r) && str_contains($r[1], 'larger than'));
$r = $contest(['screenshot1' => ['a.php.jpg', $jpeg . $words]]);
$new = array_values(array_diff(files($store), $before));
check('map contest, a picture with text behind it: only the picture is stored', count($new) === 1 && preg_match('~/screen_[0-9a-f]{16}\.jpg$~', $new[0])
    && !str_contains(file_get_contents($new[0]), 'ptest') && @getimagesize($new[0])[0] === 300);
$r = $new ? send('map_contest.php?ajax=1&preview=' . basename($new[0]), [], [], $jar) : [0, '', ''];
check('map contest, the entrant sees the picture', $r[0] === 200 && $new && $r[1] === file_get_contents($new[0]) && str_contains($r[2], 'Content-Type: image/jpeg') && str_contains($r[2], 'nosniff'));
$before = files($store);
$zip = "PK\x03\x04 $words";
$r = $contest(['mapFile' => ["..\\it's.bsp", "VBSP $words"], 'sourceFiles' => ['a.php.zip', $zip]]);
$new = array_values(array_diff(files($store), $before));
sort($new);
check('map contest, a map and an archive are taken, under names of our own', count($new) === 2 && preg_match('~/map_[0-9a-f]{16}\.bsp$~', $new[0]) && preg_match('~/source_[0-9a-f]{16}\.zip$~', $new[1])
    && file_get_contents($new[1]) === $zip && str_contains($r[1], 'Page 3 of 3'));
check('map contest: the web server keeps the folder closed', str_contains((string)file_get_contents(is_file("$site/cms/private/.htaccess") ? "$site/cms/private/.htaccess" : "$web/cms/private/.htaccess"), 'Require all denied'));

// ------------------------------------------------------------ files named by the address
file_put_contents("$site/storefront/image_ptest-1.php", 'ptest image page');
mkdir("$site/storefront/image_x");
file_put_contents("$site/storefront/ptest_other.php", 'ptest other page');
check('storefront/image.php: an ordinary id', str_contains(send('storefront/image.php?id=ptest-1', [], [], $jar)[1], 'ptest image page'));
foreach (['x/../ptest_other', 'x%5C..%5Cptest_other', 'ptest-1%0A'] as $id) {
    check("storefront/image.php: id=$id", !str_contains(send("storefront/image.php?id=$id", [], [], $jar)[1], 'ptest other page') && !str_contains(send("storefront/image.php?id=$id", [], [], $jar)[1], 'ptest image page'));
}
$jar = "$site/jar3";
$id = $password = '';
$r = send('cafe_signup.php', ['form_company_name' => 'Ptest Cafe', 'form_admin_email' => 'ptest@example.invalid', 'form_company_country' => 'US'], [], $jar);
if (preg_match('~ID is: <b>([^<]+).*?password is: <b>([^<]+)~s', $r[1], $m)) [, $id, $password] = array_map('html_entity_decode', $m);
$db->exec("UPDATE cafe_accounts SET password_changed = NOW(), status = 'Active'");
send('cafe/index.php?area=cafe/login', ['_event' => 'login', 'sAccountIdIn' => $id, 'sPasswordIn' => $password], [], $jar);
$before = files("$site/cafe");
foreach (['5', 'x/../../../../ptest'] as $loc) {
    send('cafe/index.php?area=cafe/usage&loc=' . urlencode($loc), [], [], $jar);
    @mkdir("$site/cafe/graphing/data/" . substr($id, 0, 2) . "/$id/30days_x", 0777, true);
    send('cafe/graphing/xml_30_days_loc.php', [], [], $jar);
    $new = array_values(array_diff(files("$site/cafe"), $before));
    check("café graph for loc=$loc: stays in the café's folder", $new && !array_filter($new, fn($f) => !preg_match('~/graphing/data/\w\w/\w+/30days_\d+\.xml$~', $f)));
}

// ------------------------------------------------------------ limits and old files
$stale = "$site/cafe/tmp/" . str_repeat('a', 32) . '.png';
$fresh = "$site/cafe/tmp/" . str_repeat('b', 32) . '.png';
$other = "$site/cafe/tmp/keep.png";
foreach ([$stale, $fresh, $other] as $f) file_put_contents($f, 'x');
touch($stale, time() - 90000);
touch($other, time() - 90000);
$jar = "$site/jar4";
send('cafe/index.php?area=cafe/signup&country=US&page=1', [], [], $jar);
send($step, ['sCafeName' => 'x'], ['uploaded' => ['a.png', $png]], $jar);
clearstatcache();
check('a new logo removes logos older than a day, and only those', !is_file($stale) && is_file($fresh) && is_file($other));

$start = function (string $jar) {
    send('map_contest.php', ['mc_page' => '1', 'cEmail' => 'ptest@example.invalid'] + array_fill_keys(['cFullName', 'cAddress', 'cCity', 'cState', 'cCountry', 'cZip', 'cDOB', 'cPhone'], 'x'), [], $jar);
    return send('map_contest.php', ['mc_page' => '2', 'mapName' => 'x', 'mapDescription' => 'x'], ['mapFile' => ['a.bsp', 'VBSP ' . str_repeat('x', 1000)]], $jar);
};
$code = "$site/cms/map_contest.php";
$source = file_get_contents($code);
$old = "$store/_tmp/" . str_repeat('c', 64);
@mkdir($old, 0777, true);
file_put_contents("$old/map_0123456789abcdef.bsp", 'x');
touch($old, time() - 90000);
$contest(['screenshot1' => ['a.png', $png]]);      // a visitor who has a folder already
clearstatcache();
check('map contest, any upload removes old unfinished entries', !is_dir($old));
$answers = [];
for ($i = 0; $i < 8; $i++) $answers[] = str_contains($start("$site/jarm$i")[1], 'Page 3 of 3');
check('map contest, one address: a few entries a day, not any number', $answers[0] && $answers[2] && !$answers[7]);
check('map contest, the address is not kept', !preg_grep('~127\.0\.0\.1~', files($store)));
foreach (glob("$store/_tmp/*/from_*") ?: [] as $f) touch($f, time() - 90000);
check('map contest, the next day it goes on', str_contains($start("$site/jarn")[1], 'Page 3 of 3'));
file_put_contents($code, preg_replace('/const CMS_MC_TOTAL_BYTES = [^;]+;/', 'const CMS_MC_TOTAL_BYTES = 3000;', $source, 1, $changed));
sleep(4);       // PHP looks at a changed file again after a while only (opcache.revalidate_freq)
foreach (glob("$store/_tmp/*/from_*") ?: [] as $f) touch($f, time() - 90000);
check('map contest, full in all: a message', $changed === 1 && str_contains($start("$site/jaro")[1], 'No more files can be stored'));

// ------------------------------------------------------------ one upload after the other, and a word to the administrators
$room = function (string $bytes) use ($code, $source, $store) {
    file_put_contents($code, preg_replace('/const CMS_MC_TOTAL_BYTES = [^;]+;/', "const CMS_MC_TOTAL_BYTES = $bytes;", $source));
    foreach (glob("$store/_tmp/*/from_*") ?: [] as $f) touch($f, time() - 90000);
    sleep(4);
};
$told = fn() => (int)$db->query("SELECT COUNT(*) FROM notifications WHERE type = 'Map Contest' AND message LIKE '%full%'")->fetchColumn();
$used = fn() => array_sum(array_map('filesize', files($store)));
$before = $told();
$room((string)($used() * 10));
$start("$site/jarp1");
check('map contest, enough room: nothing is reported', $told() === $before);
$room((string)(int)(($used() + 3000) / 0.95));
$start("$site/jarp2");
$start("$site/jarp3");
check('map contest, more than 80% full: the administrators are told once', $told() === $before + 1);
$room((string)($used() * 10));
$start("$site/jarp4");
$room((string)(int)(($used() + 1500) / 0.95));
$start("$site/jarp5");
check('map contest, full again after there was room: told again', $told() === $before + 2);
// The notice cannot be stored: the upload goes on, and the next one tells.
$room((string)($used() * 10));
$start("$site/jarp6");
$db->exec('RENAME TABLE notifications TO notifications_away');
$db->exec('CREATE TABLE notifications (id INT)');
$room((string)(int)(($used() + 3000) / 0.95));
$r = $start("$site/jarp7");
check('map contest, the notice fails: the upload does not', str_contains($r[1], 'Page 3 of 3') && !is_file("$store/.told"));
$db->exec('DROP TABLE notifications');
$db->exec('RENAME TABLE notifications_away TO notifications');
$start("$site/jarp8");
check('map contest, and the next upload tells', $told() === $before + 3 && is_file("$store/.told"));
file_put_contents($code, $source);
sleep(4);
foreach (glob("$store/_tmp/*/from_*") ?: [] as $f) touch($f, time() - 90000);
$lock = fopen("$store/.lock", 'c');
flock($lock, LOCK_EX);
$ask = curl_init("http://127.0.0.1:$port/map_contest.php");
send('map_contest.php', ['mc_page' => '1', 'cEmail' => 'ptest@example.invalid'] + array_fill_keys(['cFullName', 'cAddress', 'cCity', 'cState', 'cCountry', 'cZip', 'cDOB', 'cPhone'], 'x'), [], "$site/jarq");
file_put_contents("$site/plain.bsp", 'VBSP x');
curl_setopt_array($ask, [CURLOPT_RETURNTRANSFER => true, CURLOPT_COOKIEFILE => "$site/jarq", CURLOPT_POSTFIELDS => ['mc_page' => '2', 'mapName' => 'x', 'mapDescription' => 'x', 'mapFile' => new CURLFile("$site/plain.bsp", '', 'a.bsp')]]);
$multi = curl_multi_init();
curl_multi_add_handle($multi, $ask);
$run = function (float $seconds) use ($multi): bool {
    $end = microtime(true) + $seconds;
    do { curl_multi_exec($multi, $active); usleep(20000); } while ($active && microtime(true) < $end);
    return !$active;
};
$early = $run(2);
flock($lock, LOCK_UN);
fclose($lock);       // an open file could not be removed with the copy
check('map contest, an upload waits for the one before it', !$early && $run(20) && str_contains((string)curl_multi_getcontent($ask), 'Page 3 of 3'));

echo $failures ? "\n$failures FAILED\n" : "\nall passed\n";
exit($failures ? 1 : 0);
