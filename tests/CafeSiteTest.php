<?php
/**
 * The café site: nothing is changed by a link or by a form of another site, the
 * password needs the current one, and stored names come out as text.
 *
 *     php tests/CafeSiteTest.php
 *
 * PHP's own web server on a free port, with a copy of the site and a scratch
 * database (CMS_TEST_DB names it); both are removed afterwards.
 */
if (PHP_SAPI !== 'cli') exit;

$web = str_replace('\\', '/', dirname(__DIR__));
$scratch = getenv('CMS_TEST_DB') ?: 'cms_cafe_test_' . getmypid();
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
foreach (['settings', 'legacy_form_pages', 'cafe_directory_names'] as $table) $db->exec("INSERT INTO $table SELECT * FROM `$live`.$table");
$db->exec("REPLACE INTO settings (`key`, value) VALUES ('theme', '2004')");
$site = admin_site_copy($web);
copy("$web/cafe_signup.php", "$site/cafe_signup.php");
$copy = function (string $from, string $to) use (&$copy) {
    @mkdir($to, 0777, true);
    foreach (array_diff(scandir($from), ['.', '..']) as $name) {
        if (is_dir("$from/$name")) $copy("$from/$name", "$to/$name");
        elseif (preg_match('/\.(twig|php|html|css|js)$/', $name)) copy("$from/$name", "$to/$name");
    }
};
foreach (['themes', 'cafe'] as $part) $copy("$web/$part", "$site/$part");
if ($overlay = getenv('CMS_TEST_OVERLAY')) admin_site_copy_folder(str_replace('\\', '/', $overlay), $site);
file_put_contents("$site/cms/config.php", '<?php $c = include ' . var_export("$web/cms/config.php", true) . "; \$c['dbname'] = '$scratch'; return \$c;");
$port = admin_test_port();
$server = proc_open([PHP_BINARY, '-d', 'zend.exception_ignore_args=1', '-S', "127.0.0.1:$port", '-t', $site],
    [['file', 'NUL', 'r'], ['file', "$site/server.log", 'w'], ['file', "$site/server.log", 'a']], $pipes, $site);
for ($i = 0; $i < 100 && !@fsockopen('127.0.0.1', $port); $i++) usleep(100000);

/** [status, body, address it sends to] */
function request(string $page, ?array $post = null, array $headers = []): array
{
    global $port, $site;
    $c = curl_init("http://127.0.0.1:$port/$page");
    curl_setopt_array($c, [CURLOPT_RETURNTRANSFER => true, CURLOPT_HEADER => true, CURLOPT_TIMEOUT => 60, CURLOPT_COOKIEFILE => "$site/jar", CURLOPT_COOKIEJAR => "$site/jar", CURLOPT_HTTPHEADER => $headers]
        + ($post === null ? [] : [CURLOPT_POSTFIELDS => http_build_query($post)]));
    $answer = (string)curl_exec($c);
    $size = curl_getinfo($c, CURLINFO_HEADER_SIZE);
    preg_match('~^Location: (\S+)~mi', substr($answer, 0, $size), $m);
    curl_setopt($c, CURLOPT_COOKIELIST, 'FLUSH');
    return [curl_getinfo($c, CURLINFO_HTTP_CODE), substr($answer, $size), $m[1] ?? ''];
}
const CAFE = 'cafe/index.php?area=cafe/';
/** What a browser sends for the form $name on a page: its hidden fields and what is typed. */
function form(string $page, string $name, array $typed): array
{
    $html = request(CAFE . $page)[1];
    if (!preg_match('~<form\b[^>]*\bname="' . $name . '"[^>]*>(.*?)</form>~s', $html, $form)) return ['no such form' => 1];
    preg_match_all('~<input\b[^>]*type="hidden"[^>]*>~', $form[1], $m);
    $fields = [];
    foreach ($m[0] as $input) {
        preg_match('~\bname="([^"]*)"~', $input, $n);
        preg_match('~\bvalue="([^"]*)"~', $input, $v);
        $fields[$n[1] ?? ''] = html_entity_decode($v[1] ?? '', ENT_QUOTES);
    }
    return $typed + $fields;
}
function files_below(string $folder): array
{
    if (!is_dir($folder)) return [];
    $out = [];
    foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($folder, FilesystemIterator::SKIP_DOTS)) as $f) $out[] = str_replace('\\', '/', $f->getPathname());
    return $out;
}
$one = fn(string $sql) => $db->query($sql)->fetchColumn();
$raw = fn(string $html): bool => (bool)preg_match('~<b>x</b>~i', $html);

// ------------------------------------------------------------ a café with two locations and two PCs
$r = request('cafe_signup.php', ['form_company_name' => 'Ptest Cafe', 'form_admin_email' => 'ptest@example.invalid', 'form_company_country' => 'US']);
preg_match('~ID is: <b>([^<]+).*?password is: <b>([^<]+)~s', $r[1], $m);
[, $id, $password] = array_map('html_entity_decode', $m + ['', '', '']);
$db->exec("UPDATE cafe_accounts SET password_changed = NOW(), status = 'Active'");
$login = ['_event' => 'login', 'sAccountIdIn' => $id, 'sPasswordIn' => $password];
request(CAFE . "login&_event=login&sAccountIdIn=$id&sPasswordIn=" . urlencode($password));
check('logging in by a link does not work', request(CAFE . 'mycafe')[0] === 302);
request(CAFE . 'login', $login);
check('logging in by the form works', request(CAFE . 'mycafe')[0] === 200);
$loc = (int)$one('SELECT id FROM cafe_accounts');

// ------------------------------------------------------------ the forms work, without a script
request('cafe/index.php', form('addip', 'AddComputerSingle', ['add_ip_address' => '10.0.0.5', 'add_name' => 'One', 'add_loc' => $loc]));
check('add a PC by address', $one("SELECT COUNT(*) FROM cafe_pcs WHERE name = 'One' AND ip_address = '10.0.0.5'") == 1);
$r = request('cafe/index.php', form('addPC', 'addPC', ['add_name' => 'Two', 'add_loc' => $loc]));
check('add this PC', $one("SELECT COUNT(*) FROM cafe_pcs WHERE name = 'Two'") == 1);
$pc = (int)$one("SELECT id FROM cafe_pcs WHERE name = 'One'");
request('cafe/index.php', form("viewpcs&loc=$loc&edit=$pc", 'formAllowedComputers', ['_event' => 'savename', 'loc' => $loc, 'deviceName' => 'Renamed', 'sIPAddress' => '10.0.0.6', 'nLocationID' => $loc]));
check('rename a PC', $one("SELECT CONCAT(name, ip_address) FROM cafe_pcs WHERE id = $pc") === 'Renamed10.0.0.6');
request('cafe/index.php', form('locationNew', 'UpdateContacts', ['sCafeName' => 'Second', 'sAddress1' => '2 St', 'sCity' => 'B', 'sState' => 'WA', 'sCountry' => 'US', 'sPostalCode' => '1', 'sPhone' => '5', 'sCafeOwner' => 'Ann', 'sContactEmail' => 'ptest@example.invalid', 'sContactPhone' => '5']));
check('add a location', $one("SELECT COUNT(*) FROM cafe_accounts WHERE name = 'Second'") == 1);
$second = $one("SELECT cafe_account_id FROM cafe_accounts WHERE name = 'Second'");
$address = ['sCafeName' => 'Second', 'sAddress1' => '3 St', 'sCity' => 'B', 'sState' => 'WA', 'sCountry' => 'US', 'sPostalCode' => '1', 'sPhone' => '5'];
request('cafe/index.php', form("addressEdit&loc=$second", 'UpdateCafeLocation', $address));
check('change an address', $one("SELECT address1 FROM cafe_accounts WHERE name = 'Second'") === '3 St');

// ------------------------------------------------------------ not by a link, not from another site
$state = fn() => md5(serialize([$db->query('SELECT * FROM cafe_accounts ORDER BY id')->fetchAll(PDO::FETCH_NUM), $db->query('SELECT * FROM cafe_pcs ORDER BY id')->fetchAll(PDO::FETCH_NUM)]));
$other = $password . 'X1a';
$actions = [
    'add a PC' => ['area' => 'cafe/addip', '_event' => 'addsingle', 'add_ip_address' => '10.0.0.7', 'add_name' => 'ptest', 'add_loc' => $loc],
    'delete a PC' => ['area' => 'cafe/viewpcs', '_event' => 'delete', 'computerSelected' => [$pc], 'loc' => $loc],
    'rename a PC' => ['area' => 'cafe/viewpcs', '_event' => 'savename', 'sVttPcIdIn' => $pc, 'nVTTID' => $loc, 'nLocationID' => $loc, 'deviceName' => 'ptest', 'sIPAddress' => '10.0.0.8'],
    'change an address' => ['area' => 'cafe/addressEdit', '_event' => 'updateaddress', 'loc' => $second, 'sAddress1' => 'ptest'] + $address,
    'add a location' => ['area' => 'cafe/locationNew', '_event' => 'newlocation', 'sCafeName' => 'ptest'] + $address,
    'change the password' => ['area' => 'cafe/passwordChange', '_event' => 'passwordChange', 'sCurrentPasswordIn' => $password, 'sNewPasswordIn' => $other, 'sConfirmNewPasswordIn' => $other],
    'add this PC' => ['area' => 'cafe/genRequest', 'add_name' => 'ptest', 'add_loc' => $loc],
];
foreach ($actions as $what => $fields) {
    $before = $state();
    request('cafe/index.php?' . http_build_query($fields));
    check("$what: not by a link", $state() === $before);
    $r = request('cafe/index.php', $fields, ['Origin: http://other.example', 'Referer: http://other.example/']);
    check("$what: not by a form of another site", $state() === $before && $r[0] === 403);
    $r = request('cafe/index.php', $fields);
    check("$what: not without the token when the browser names no site", $state() === $before && $r[0] === 403);
    $r = request('cafe/index.php?' . http_build_query($fields), ['x' => '1', 'cafe_token' => str_repeat('0', 64)]);
    check("$what: not with a wrong token", $state() === $before && $r[0] === 403);
}
$before = $state();
request('cafe/genrequest.php', ['add_name' => 'ptest', 'add_loc' => $loc]);
check('the script opened directly: not without the token', $state() === $before);
if ($one("SELECT COUNT(*) FROM cafe_pcs WHERE id = $pc") == 0) $db->exec("INSERT INTO cafe_pcs (id, location_id, name, ip_address, mac_address, enabled, created) VALUES ($pc, $loc, 'x', '10.0.0.5', '', 1, NOW())");

// ------------------------------------------------------------ the password
$hash = fn() => $one("SELECT password_hash FROM cafe_accounts WHERE id = $loc");
$before = $hash();
$token = explode("\t", urldecode(preg_match('~CafeUserLogin\s+(\S+)~', file_get_contents("$site/jar"), $m) ? $m[1] : ''))[1] ?? '';
foreach (['none' => '', 'a wrong one' => 'Wrong pass1', 'the secret of the login cookie' => $token] as $what => $current) {
    request('cafe/index.php', form('passwordChange', 'passwordChange', ['sCurrentPasswordIn' => $current, 'sNewPasswordIn' => $other, 'sConfirmNewPasswordIn' => $other]));
    check("new password with $what as the current password: refused", $hash() === $before);
}
check('the page asks for the current password', str_contains(request(CAFE . 'passwordChange')[1], 'name="sCurrentPasswordIn" type="password"'));
check('and says when it is wrong', str_contains(request(CAFE . 'passwordChange&result=5')[1], 'current password is not correct'));
request('cafe/index.php', form('passwordChange', 'passwordChange', ['sCurrentPasswordIn' => $password, 'sNewPasswordIn' => $other, 'sConfirmNewPasswordIn' => $other]));
check('with the current password it is changed', $hash() !== $before && password_verify($other, (string)$hash()));

// ------------------------------------------------------------ stored text
$name = '<b>x</b> "A&B\' $0 \\1 %cafe_id%';
$db->prepare('UPDATE cafe_accounts SET name = ?, owner = ?, address1 = ?, address2 = ?, city = ?, state = ?, phone = ?, contact_phone = ?, tech_name = ?, bill_name = ?')->execute(array_fill(0, 10, $name));
$db->exec("UPDATE cafe_accounts SET url = 'javascript:void(0)', email = '<b>x</b>@example.invalid', contact_email = '<b>x</b>@example.invalid'");
$db->prepare('UPDATE cafe_pcs SET name = ?, mac_address = ?')->execute([$name, '<b>x</b>']);
$pages = ['mycafe', "viewpcs&loc=$loc", "viewpcs&loc=$loc&edit=$pc", "existingPC&loc=$loc&edit=$pc", "locationDetails&loc=$id&nid=$loc", 'locations', "addressEdit&loc=$id", 'locationNew', 'addip', 'addPC', 'missingcert', "locationPCs&loc=$loc", "PCsmissingCerts&loc=$loc",
    'passwordChange', 'usage', 'setup', 'tips', 'cafeManual', 'cafePricing', 'cafeFeatures', 'cafeAbout', 'aboutCertificates', 'certed', 'addressFind', 'tournamentLimited', 'program', 'directory'];
foreach ($pages as $page) {
    $r = request(CAFE . $page);
    check("$page: stored names are text", in_array($r[0], [200, 302], true) && !$raw($r[1]) && !preg_match('~href="javascript:void~', $r[1]) && !str_contains($r[1], 'Fatal error'));
}
$r = request(CAFE . "viewpcs&loc=$loc&edit=$pc");
check('a PC name stays as it is in its field', str_contains(html_entity_decode($r[1], ENT_QUOTES), 'value="' . $name . '"'));
$r = request(CAFE . "addressEdit&loc=$id");
check('an address stays as it is in its field', str_contains(html_entity_decode($r[1], ENT_QUOTES), 'value="' . $name . '"'));

request('cafe/index.php', form("viewpcs&loc=$loc", 'formAllowedComputers', ['_event' => 'delete', 'loc' => $loc, 'computerSelected' => [$pc]]));
check('delete a PC', $one("SELECT COUNT(*) FROM cafe_pcs WHERE id = $pc AND enabled = 1") == 0);
request(CAFE . 'loggedOut&_event=logout');
check('logging out by the link works', request(CAFE . 'mycafe')[0] === 302 && $one('SELECT COUNT(*) FROM cafe_sessions') < 2);
$r = request('cafe/index.php', form('cafeLogin', 'form1', ['sAccountIdIn' => $id, 'sPasswordIn' => $other]));
check('logging in again works', request(CAFE . 'mycafe')[0] === 200);

// ------------------------------------------------------------ areas
request(CAFE . 'loggedOut&_event=logout');
$r = request(CAFE . 'index');
check('area=index does not include itself without end', $r[0] === 200 && !str_contains($r[1], 'Fatal error') && strlen($r[1]) > 1000);
check('area as a list', request('cafe/index.php?area[]=x')[0] === 200);
request('cafe/index.php', form('cafeLogin', 'form1', ['sAccountIdIn' => $id, 'sPasswordIn' => $other]));
foreach (glob("$site/cafe/*.php") as $file) {
    $area = basename($file, '.php');
    if (!in_array($area, ['index', 'discount_codes'], true)) check("the area list has $area", (bool)preg_match("~'$area'[,\n]~", file_get_contents("$site/cafe/index.php")));
}
$r = request(CAFE . "viewpcs&loc=$loc&sortby=" . urlencode('a(b/c') . '&sort_dir=asc');
check('viewpcs: any text as sortby', $r[0] === 200 && !str_contains($r[1], 'Fatal error') && str_contains($r[1], '</html>'));
check('cafe/graphing/data/.htaccess closes the folder', str_contains((string)@file_get_contents(is_file("$site/cafe/graphing/data/.htaccess") ? "$site/cafe/graphing/data/.htaccess" : "$web/cafe/graphing/data/.htaccess"), 'Require all denied'));

// ------------------------------------------------------------ scripts: no cookie or address as HTML
$bad = [];
$all = new RecursiveIteratorIterator(new RecursiveDirectoryIterator("$web/cafe", FilesystemIterator::SKIP_DOTS));
foreach ($all as $f) {
    if (!preg_match('~\.(html?|js|php)$~i', $f->getFilename())) continue;
    $name = str_replace('\\', '/', substr($f->getPathname(), strlen("$web/")));
    $text = file_get_contents(is_file("$site/$name") ? "$site/$name" : $f->getPathname());
    if ($overlay && is_file("$overlay/$name")) $text = file_get_contents("$overlay/$name");
    // variables filled from a cookie or the address, and from such variables
    $from = 'get_cookie|document\.cookie|location\.(?:search|hash|href|pathname)|document\.(?:URL|referrer)';
    // (a menu's onchange="window.location.href=this.value" fills no variable)
    $code = preg_replace('~\bon\w+=("[^"]*"|\'[^\']*\')~i', '', $text);
    for ($i = 0; $i < 4; $i++) {
        preg_match_all('~\b(\w+)\s*=(?!=)[^;\n]*\b(?:' . $from . ')\b~', $code, $m);
        $from = implode('|', array_unique(array_merge(explode('|', $from), array_diff($m[1], ['href', 'cookie', 'value', 'offset', 'end']))));
    }
    if (preg_match('~(?:\.(?:innerHTML|outerHTML)\s*\+?=(?!=)|insertAdjacentHTML\s*\(|document\.write(?:ln)?\s*\(|\beval\s*\()[^;\n]*\b(?:' . $from . ')\b~', $text)) $bad[] = $name;
}
check('no script writes a cookie or the address as HTML' . ($bad ? ': ' . implode(', ', $bad) : ''), !$bad);
foreach (['cafe/secure/index.php', 'cafe/CertRequests/ieRequired.htm', 'cafe/includes/cafe/ierequired.html'] as $name) {
    $text = file_get_contents($overlay && is_file("$overlay/$name") ? "$overlay/$name" : "$web/$name");
    check("$name: a missing cookie does not stop the script", str_contains($text, '(CafeName || "").split') && str_contains($text, 'createTextNode(CafeID || "")'));
}

// ------------------------------------------------------------ wrong passwords
$fails = fn() => (int)$one('SELECT COUNT(*) FROM store_login_failures');
$db->exec('CREATE TABLE IF NOT EXISTS store_login_failures (id INT AUTO_INCREMENT PRIMARY KEY, visitor CHAR(64) NOT NULL, failed DATETIME NOT NULL)');
$db->exec('DELETE FROM store_login_failures');
$try = function (string $id, string $password): array {
    @unlink($GLOBALS['site'] . '/jar');
    $r = request('cafe/index.php', ['area' => 'cafe/loginFailure', '_event' => 'login', 'sAccountIdIn' => $id, 'sPasswordIn' => $password]);
    return [$r[2], preg_match('~<body.*~s', request('cafe/' . ($r[2] ?: 'index.php'))[1], $m) ? $m[0] : ''];
};
$in = fn(array $answer): bool => str_contains($answer[0], 'myCafe');
check('the right password logs in, and is not counted', $in($try($id, $other)) && $fails() === 0);
$wrong = $try($id, 'Wrong pass1');
$unknown = $try('US999999', 'Wrong pass1');
check('a wrong password and an unknown café get the same answer', !$in($wrong) && $wrong === $unknown && $fails() === 4);
check('the right password clears the café\'s number, not the address\'s', $in($try($id, $other)) && $fails() === 3);
request(CAFE . 'mycafe');
check('using the login counts nothing', $fails() === 3);
request('cafe/index.php', form('passwordChange', 'passwordChange', ['sCurrentPasswordIn' => 'Wrong pass1', 'sNewPasswordIn' => $password, 'sConfirmNewPasswordIn' => $password]));
check('a wrong current password counts', $fails() === 5);
for ($i = 0; $i < 25; $i++) $last = $try($id, "Wrong pass$i");
check('after 20 wrong ones from an address: refused, with the same answer', !$in($try($id, $other)) && $try($id, $other) === $wrong && $last === $wrong);
$n = $fails();
$try($id, 'Wrong pass1');
check('a refused try is not counted', $fails() === $n);
@unlink("$site/jar");
$r = request('cafe/graphing/xml_2_days.php', null, ['Cookie: CafeUserLogin=' . rawurlencode("$id\t$other\t" . time())]);
check('nor does a password in the cookie get around it', str_contains($r[1], 'No valid account'));
$db->exec('UPDATE store_login_failures SET failed = failed - INTERVAL 16 MINUTE');
check('after 15 minutes it goes on', $in($try($id, $other)));
// A stranger elsewhere uses up the café's number.
$db->exec('DELETE FROM store_login_failures');
$add = $db->prepare('INSERT INTO store_login_failures (visitor, failed) VALUES (?, NOW())');
for ($i = 0; $i < 60; $i++) $add->execute([hash('sha256', 'cafe login for ' . strtoupper($id))]);
check('strangers cannot lock a café out', $in($try($id, $other)));
$db->exec('DELETE FROM store_login_failures');
for ($i = 0; $i < 60; $i++) $add->execute([hash('sha256', 'cafe login for ' . strtoupper($id))]);
for ($i = 0; $i < 3; $i++) $try($id, "Wrong pass$i");
check('but each address gets only a few tries at it', !$in($try($id, $other)));
$db->exec('DELETE FROM store_login_failures');
$db->exec("UPDATE cafe_accounts SET status = 'Pending' WHERE id = $loc");
check('an account that waits for approval: told with the right password only', str_contains($try($id, $other)[0], 'err=pending') && !str_contains($try($id, 'Wrong pass1')[0], 'pending'));
$db->exec("UPDATE cafe_accounts SET status = 'Active' WHERE id = $loc");
$db->exec('DELETE FROM store_login_failures');

// ------------------------------------------------------------ other logins end with the old password
$db->exec('DELETE FROM cafe_sessions');
$try($id, $other);
copy("$site/jar", "$site/jar_other");
$try($id, $other);
$sessions = (int)$one('SELECT COUNT(*) FROM cafe_sessions');
request('cafe/index.php', form('passwordChange', 'passwordChange', ['sCurrentPasswordIn' => $other, 'sNewPasswordIn' => 'New pass77', 'sConfirmNewPasswordIn' => 'New pass77']));
check('a new password ends the other logins', $sessions === 2 && $one('SELECT COUNT(*) FROM cafe_sessions') == 1);
check('and keeps the one that changed it', request(CAFE . 'mycafe')[0] === 200);
copy("$site/jar_other", "$site/jar");
check('the other one is out', request(CAFE . 'mycafe')[0] === 302);
$try($id, 'New pass77');

// ------------------------------------------------------------ small things
$plain = request(CAFE . 'locations')[1];
foreach (['x', '-5', '0', '1.5', '[]'] as $n) {
    $r = request(CAFE . 'locations&n' . ($n === '[]' ? '[]=x' : "=$n"));
    check("locations, n=$n counts as missing", $r[0] === 200 && $r[1] === $plain && !str_contains($r[1], 'Fatal error'));
}
foreach (['example.com:8080' => 'http://example.com:8080', 'example.com:8080/a?b=1' => 'http://example.com:8080/a?b=1', 'https://example.com:1/' => 'https://example.com:1/', 'http://example.com' => 'http://example.com',
    'example.com' => 'example.com', 'javascript:void(0)' => '', "java\tscript:1" => '', 'data:text/html,x' => ''] as $url => $link) {
    $db->prepare('UPDATE cafe_accounts SET url = ? WHERE id = ?')->execute([$url, $loc]);
    check('café address ' . json_encode($url), str_contains(html_entity_decode(request(CAFE . 'mycafe')[1], ENT_QUOTES), '<a href="' . $link . '" target="_blank">' . $link . '</a>'));
}

// ------------------------------------------------------------ error logs, in a real Apache
// PHP's own server ignores rule files. This Apache serves files only, without PHP.
$httpd = "$web/../Apache24";
if (!is_file("$httpd/bin/httpd.exe")) {
    echo "skip error logs: no Apache beside the web folder\n";
} else {
    foreach (['cafe/.htaccess', 'cafe/tmp/.htaccess', 'cafe/graphing/data/.htaccess'] as $name) {
        @mkdir(dirname("$site/$name"), 0777, true);
        copy($overlay && is_file("$overlay/$name") ? "$overlay/$name" : "$web/$name", "$site/$name");
    }
    $folders = ['cafe', 'cafe/graphing', 'cafe/secure', 'cafe/CertRequests', 'cafe/includes/inc', 'cafe/tmp', 'cafe/graphing/data', 'cafe/later/deep'];
    foreach ($folders as $folder) {
        @mkdir("$site/$folder/errors", 0777, true);
        file_put_contents("$site/$folder/errors/2006_01_02.txt", 'ptest log');
    }
    mkdir("$site/cafe/errors/signup");
    file_put_contents("$site/cafe/errors/signup/a.html", 'ptest log');
    @mkdir("$site/cafe/img", 0777, true);
    foreach (['cafe/img/ptest.gif', 'cafe/errorsheet.txt', 'cafe/tmp/ptest.jpg'] as $name) file_put_contents("$site/$name", 'ptest');
    $apachePort = admin_test_port();
    $modules = '';
    foreach (['authz_core', 'alias', 'dir', 'autoindex', 'headers', 'mime', 'rewrite'] as $m) $modules .= "LoadModule {$m}_module \"$httpd/modules/mod_$m.so\"\n";
    file_put_contents("$site/httpd.conf", "ServerRoot \"$site\"\nListen 127.0.0.1:$apachePort\nServerName localhost\nPidFile \"$site/httpd.pid\"\nErrorLog \"$site/httpd.log\"\n{$modules}"
        . "TypesConfig \"$httpd/conf/mime.types\"\nDocumentRoot \"$site\"\n<Directory \"$site\">\nOptions Indexes FollowSymLinks\nAllowOverride All\nRequire all granted\n</Directory>\n");
    $apache = proc_open(["$httpd/bin/httpd.exe", '-X', '-f', "$site/httpd.conf"], [['file', 'NUL', 'r'], ['file', "$site/httpd.out", 'w'], ['file', "$site/httpd.out", 'a']], $apachePipes, $site);
    for ($i = 0; $i < 100 && !@fsockopen('127.0.0.1', $apachePort); $i++) usleep(100000);
    $status = function (string $path) use ($apachePort): int {
        $c = curl_init("http://127.0.0.1:$apachePort/$path");
        curl_setopt_array($c, [CURLOPT_NOBODY => true, CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 20, CURLOPT_PATH_AS_IS => true]);
        curl_exec($c);
        return curl_getinfo($c, CURLINFO_HTTP_CODE);
    };
    foreach ($folders as $folder) check("$folder/errors/: a log is refused", $status("$folder/errors/2006_01_02.txt") === 403);
    foreach (['cafe/errors/', 'cafe/errors', 'cafe/errors/signup/a.html', 'cafe/errors/2099_01_01.txt'] as $path) check("$path: refused", $status($path) === 403);
    foreach (['cafe/ERRORS/2006_01_02.txt', 'cafe/%65rrors/2006_01_02.txt', 'cafe//errors//2006_01_02.txt', 'cafe/./errors/2006_01_02.txt', 'cafe/img/../errors/2006_01_02.txt',
        'cafe/errors%20/2006_01_02.txt', 'cafe/errors./2006_01_02.txt', 'cafe/errors%5C2006_01_02.txt', 'cafe/errors::$INDEX_ALLOCATION/2006_01_02.txt', 'CAFE/errors/2006_01_02.txt'] as $path) {
        check("$path: no way around it", $status($path) >= 400);
    }
    foreach (['cafe/index.php', 'cafe/secure/index.php', 'cafe/graphing/xml_2_days.php', 'cafe/functions.js', 'cafe/includes/css/styles_cafe.css', 'cafe/img/ptest.gif', 'cafe/errorsheet.txt', 'cafe/tmp/ptest.jpg'] as $path) {
        check("$path: still served", $status($path) === 200);
    }
    proc_terminate($apache);
    proc_close($apache);
}
// The log is still written.
mkdir("$site/cafe/fresh");
file_put_contents("$site/cafe/fresh/log.php", '<?php require "../includes/inc/c3_wrapper.php"; $_SERVER += ["HTTP_HOST" => "h", "REMOTE_ADDR" => "a", "HTTP_USER_AGENT" => "b"]; (new C3_Wrapper)->Error_Logger("ptest", [], "ptest fault");');
proc_close(proc_open([PHP_BINARY, 'log.php'], [['file', 'NUL', 'r'], ['file', 'NUL', 'w'], ['file', 'NUL', 'w']], $logPipes, "$site/cafe/fresh"));
check('Error_Logger() still writes into errors/', str_contains((string)@file_get_contents("$site/cafe/fresh/errors/" . date('Y_m_d') . '.txt'), 'ptest fault') || str_contains(implode('', array_map('file_get_contents', glob("$site/cafe/fresh/errors/*.txt") ?: [])), 'ptest fault'));

// ------------------------------------------------------------ one café, one number, however its ID is written
$db->exec('DELETE FROM store_login_failures');
$forCafe = fn() => (int)$one("SELECT COUNT(*) FROM store_login_failures WHERE visitor = '" . hash('sha256', 'cafe login for ' . $id) . "'");
$spellings = ['as stored' => $id, 'small letters' => strtolower($id), 'an accent' => "\u{DA}" . substr($id, 1), 'a full-width digit' => substr($id, 0, 2) . "\u{FF10}" . substr($id, 3),
    'an invisible space inside' => substr($id, 0, 2) . "\u{200B}" . substr($id, 2), 'a no-break space behind' => $id . "\u{A0}", 'spaces around' => " $id "];
$find = $db->prepare('SELECT COUNT(*) FROM cafe_accounts WHERE cafe_account_id = ? AND parent_id IS NULL');
$n = 0;
foreach ($spellings as $what => $spelling) {
    $find->execute([strtoupper(trim($spelling))]);
    $matches = $find->fetchColumn() == 1;
    $try($spelling, 'Wrong pass1');
    $n += $matches ? 1 : 0;
    check("ID with $what: " . ($matches ? 'the database finds the café, its number goes up' : 'the database finds no café'), $forCafe() === $n);
}
check('most of these spellings do find the café', $n >= 5);
$db->exec('DELETE FROM store_login_failures');
$before = files_below("$site/cafe/graphing/data");
request('cafe/graphing/xml_7_days.php', null, ['Cookie: CafeUserLogin=' . rawurlencode($spellings['an accent'] . "\tNew pass77\t" . time())]);
$made = array_diff(files_below("$site/cafe/graphing/data"), $before);
check('a graph is stored under the stored ID', count($made) === 1 && str_contains(implode('', $made), "/$id/"));

// ------------------------------------------------------------ the lock of the counter
$db->exec('DELETE FROM store_login_failures');
$c = include "$web/cms/config.php";
$second = new PDO('mysql:host=' . cms_db_host($c['host'] ?? '127.0.0.1') . ";port=$c[port];dbname=$scratch;charset=utf8mb4", $c['user'], $c['pass'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
unset($c);
foreach (["'cafe_login'", "LEFT(CONCAT('cafe_login ', DATABASE()), 64)"] as $lock) $second->query("SELECT GET_LOCK($lock, 5)")->fetchAll();
$busy = $try($id, 'New pass77');
check('without the lock the try is refused, with the usual answer', !$in($busy) && $busy === $wrong && $fails() === 0);
check('and somebody else\'s lock is not released', $second->query("SELECT IS_USED_LOCK(LEFT(CONCAT('cafe_login ', DATABASE()), 64)) = CONNECTION_ID()")->fetchColumn() == 1);
$second = null;
usleep(300000);
check('afterwards the login works again', $in($try($id, 'New pass77')));

// ------------------------------------------------------------ the old test script
$db->exec('DELETE FROM store_login_failures');
$r = request('cafe/graphing/test.php');
check('cafe/graphing/test.php: 404 on the web, and no try is counted', $r[0] === 404 && $r[1] === '' && $fails() === 0);
$text = file_get_contents("$site/cafe/graphing/test.php");
check('it stops before anything is loaded', strpos($text, "PHP_SAPI !== 'cli'") !== false && strpos($text, "PHP_SAPI !== 'cli'") < strpos($text, 'include'));
$fixed = [];
foreach (files_below("$site/cafe") as $f) {
    if (str_ends_with($f, '.php') && !str_ends_with($f, '/graphing/test.php') && preg_match('~(?:generate_data_array|AuthenticateC3Account|->login)\s*\(\s*["\']~', file_get_contents($f))) $fixed[] = $f;
}
check('no other script logs in with a fixed ID', !$fixed);

echo $failures ? "\n$failures FAILED\n" : "\nall passed\n";
exit($failures ? 1 : 0);
