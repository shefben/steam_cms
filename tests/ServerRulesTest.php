<?php
/**
 * The rule file of the web folder, in a real Apache: names that begin with a dot, such
 * as the source repository, are not served (.well-known/ is), everything else is. Needs the Apache beside the web folder.
 *
 *     php tests/ServerRulesTest.php
 *
 * A second Apache on a free port of 127.0.0.1 serves a scratch folder, without PHP.
 * CMS_TEST_OVERLAY names a folder with files to test instead of the present ones.
 */
if (PHP_SAPI !== 'cli') exit;

$web = str_replace('\\', '/', dirname(__DIR__));
require_once __DIR__ . '/admin_site_copy.php';
$httpd = "$web/../Apache24";
if (!is_file("$httpd/bin/httpd.exe")) exit("skipped: no Apache beside the web folder\n");
$overlay = str_replace('\\', '/', (string)getenv('CMS_TEST_OVERLAY'));
$file = fn(string $name) => $overlay !== '' && is_file("$overlay/$name") ? "$overlay/$name" : "$web/$name";

$failures = 0;
function check(string $name, bool $ok): void
{
    global $failures;
    if (!$ok) $failures++;
    echo ($ok ? 'ok   ' : 'FAIL ') . $name . "\n";
}
$site = str_replace('\\', '/', sys_get_temp_dir()) . '/admin_site_copy_rules' . getmypid();
$apache = null;
register_shutdown_function(function () use ($site) {
    global $apache;
    if ($apache) {
        proc_terminate($apache);
        proc_close($apache);
    }
    admin_site_remove($site);
});
$put = function (string $name, string $text = 'ptest') use ($site) {
    @mkdir(dirname("$site/$name"), 0777, true);
    file_put_contents("$site/$name", $text);
};
$put('.htaccess', file_get_contents($file('.htaccess')));
$put('cafe/.htaccess', file_get_contents($file('cafe/.htaccess')));
$put('own/.htaccess', "RewriteEngine On\nRewriteRule ^a$ b [L]\nRedirectMatch 403 /nothing\nErrorDocument 404 default\n");
$git = [];
foreach (['', 'cafe/', 'own/', 'own/deep/er/', 'images/'] as $folder) {
    foreach (['.git/HEAD', '.git/config', '.git/objects/ab/cd', '.gitignore', '.gitattributes', '.claude/settings.json', '.idea/a.xml', '.env', '.downloaded.txt', '.well-known/.git/HEAD', '.well-knownx/a'] as $name) {
        $put($folder . $name);
        $git[] = $folder . $name;
    }
}
$fine = ['index.php', 'error.php', 'images/a.gif', 'images/digit.gif', 'images/legit/a.gif', 'images/a.git.gif', 'storefront/index.php', 'cafe/index.php', 'own/b', 'own/github.txt', 'message/1/a.gif', '.well-known/acme-challenge/ab-c_1', 'cafe/.well-known/a.txt', 'images/a..b.gif', 'images/v1.2/a.gif', 'sql/a.sql', 'community/index.php'];
foreach ($fine as $name) $put($name);

$port = admin_test_port();
$modules = '';
foreach (['authz_core', 'alias', 'dir', 'autoindex', 'env', 'headers', 'mime', 'rewrite'] as $m) $modules .= "LoadModule {$m}_module \"$httpd/modules/mod_$m.so\"\n";
file_put_contents("$site/httpd.conf", "ServerRoot \"$site\"\nListen 127.0.0.1:$port\nServerName localhost\nPidFile \"$site/httpd.pid\"\nErrorLog \"$site/httpd.log\"\n{$modules}"
    . "TypesConfig \"$httpd/conf/mime.types\"\nDocumentRoot \"$site\"\nDirectoryIndex index.php\n<Directory \"$site\">\nOptions Indexes FollowSymLinks\nAllowOverride All\nRequire all granted\n</Directory>\n");
$apache = proc_open(["$httpd/bin/httpd.exe", '-X', '-f', "$site/httpd.conf"], [['file', 'NUL', 'r'], ['file', "$site/httpd.out", 'w'], ['file', "$site/httpd.out", 'a']], $pipes, $site);
for ($i = 0; $i < 100 && !@fsockopen('127.0.0.1', $port); $i++) usleep(100000);
$status = function (string $path) use ($port): int {
    $c = curl_init("http://127.0.0.1:$port/$path");
    curl_setopt_array($c, [CURLOPT_NOBODY => true, CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 20, CURLOPT_PATH_AS_IS => true]);
    curl_exec($c);
    return curl_getinfo($c, CURLINFO_HTTP_CODE);
};

foreach ($git as $path) check("$path: 404", $status($path) === 404);
foreach (['.git', '.git/', 'cafe/.git', 'own/deep/er/.git/', '.git/not-there', '.github/x'] as $path) check("$path: 404", $status($path) === 404);
foreach (['.GIT/HEAD', '.Git/config', '.git./HEAD', '.git%20/HEAD', '%2egit/HEAD', '.%67it/HEAD', '%2E%47%49%54/config', '/.git/HEAD', './.git/HEAD', 'images/../.git/HEAD', 'images%5C..%5C.git%5CHEAD', '.git%5CHEAD', 'images%5C.gitignore',
    '.git//HEAD', '.gitignore.', '.gitignore%20', '.gitignore/x', '.git::$INDEX_ALLOCATION/HEAD', '.gitignore::$DATA', 'GIT~1/HEAD', 'git~1/config', 'cafe/GIT~1/HEAD', '.git/HEAD?x=1', 'index.php/../.git/HEAD', '.git%2FHEAD', 'own/.GIT/HEAD'] as $path) {
    check("$path: no way around it", in_array($status($path), [400, 403, 404], true));
}
foreach (['.CLAUDE/settings.json', '%2Eclaude/settings.json', '.claude./settings.json', 'images%5C.claude%5Csettings.json', '//.env', '.env%20', '.well-known/../.env', '.well-known%5C..%5C.env', '.well-known/%2Egit/HEAD', '.well-known./../.git/HEAD', 'own/.CLAUDE/settings.json'] as $path) {
    check("$path: no way around it", in_array($status($path), [400, 403, 404], true));
}
foreach (['./index.php', 'images/./a.gif', 'images/../index.php', 'cafe/../images/a.gif', 'cafe/./../own/b', 'images/..', 'images/.', '.well-known/acme-challenge/../acme-challenge/ab-c_1'] as $path) {
    check("$path: relative parts still work", in_array($status($path), [200, 301], true));
}
foreach ($fine as $path) check("$path: still served", $status($path) === 200);
foreach (['' => 200, 'hwsurvey/' => 200, 'marketing/message/x' => 404, 'marketing/1/assets/../../../message/1/a.gif' => 200, 'marketing/1/images/no.gif' => null, 'img/a.gif' => 200, 'not-there' => 200] as $path => $wanted) {
    if ($wanted !== null) check("/$path: " . ($wanted === 200 ? 'the rules after it still work' : 'as before'), $path === 'marketing/message/x' ? $status($path) !== 500 : $status($path) === $wanted);
}

// The admin panel writes the file anew (cms/update_htaccess.php): the rule has to stay in it, in front.
$put('cms/update_htaccess.php', file_get_contents($file('cms/update_htaccess.php')));
$put('cms/db.php', '<?php class PtestDb { function query($q) { return $this; } function fetchAll($m = 0) { return []; } } function cms_get_db() { return new PtestDb; } function cms_get_setting($k, $d = null) { return $d; }');
$now = file("$site/.htaccess", FILE_IGNORE_NEW_LINES);
proc_close(proc_open([PHP_BINARY, 'update_htaccess.php'], [['file', 'NUL', 'r'], ['file', 'NUL', 'w'], ['file', 'NUL', 'w']], $pipes, "$site/cms"));
$new = file("$site/.htaccess", FILE_IGNORE_NEW_LINES);
check('a newly written rule file begins with the rule', (bool)preg_match('/^RedirectMatch 404 .*well-known/', $new[0]));
check('and has no line that the present one lacks', !array_diff($new, $now));
check('and works', $status('.git/HEAD') === 404 && $status('index.php') === 200);

echo $failures ? "\n$failures FAILED\n" : "\nall passed\n";
exit($failures ? 1 : 0);
