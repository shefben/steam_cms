<?php
/**
 * What visitors type never runs as template code on the public pages, shows as it
 * was typed, and is not left in cms/cache; stored pages still run as templates.
 * Nothing from the address or a form comes out as HTML or script, café site included,
 * and pages about one person are not kept in cms/cache/fullpage.
 *
 *     php tests/PublicTemplatesTest.php
 *
 * PHP's own web server on a free port, with a copy of the site and a scratch
 * database (CMS_TEST_DB names it); both are removed afterwards.
 */
if (PHP_SAPI !== 'cli') exit;

$web = str_replace('\\', '/', dirname(__DIR__));
$scratch = getenv('CMS_TEST_DB') ?: 'cms_templates_test_' . getmypid();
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

// ------------------------------------------------------------ database and site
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
$tables = admin_test_tables($db, $live, $scratch);
// The site's own texts and settings only, no visitor's or member's data.
foreach (['settings', 'custom_pages', 'legacy_form_pages', 'theme_headers', 'theme_footers', 'themes', 'tournament_games',
    'tournament_registration_options', 'faq_categories', 'cafe_directory_names'] as $table) {
    if (in_array($table, $tables, true)) $db->exec("INSERT INTO `$table` SELECT * FROM `$live`.`$table`");
}
$db->exec("DELETE FROM settings WHERE `key` LIKE 'cafe_signup_page_%' OR `key` = 'MapContest'");
$db->exec('CREATE TABLE IF NOT EXISTS userregistry (UniqueID INT PRIMARY KEY, UniqueUserName VARCHAR(255))');
$setting = fn(string $key, string $value) => $db->prepare('REPLACE INTO settings (`key`, value) VALUES (?, ?)')->execute([$key, $value]);

$site = admin_site_copy($web);
foreach (glob("$web/*.php") as $file) if (basename($file) !== 'install.php') copy($file, "$site/" . basename($file));
admin_site_copy_folder("$web/storefront", "$site/storefront");
$copyThemes = function (string $from, string $to) use (&$copyThemes) {     // without the pictures
    @mkdir($to, 0777, true);
    foreach (array_diff(scandir($from), ['.', '..']) as $name) {
        if (is_dir("$from/$name")) $copyThemes("$from/$name", "$to/$name");
        elseif (preg_match('/\.(twig|php|css|js)$/', $name)) copy("$from/$name", "$to/$name");
    }
};
$copyThemes("$web/themes", "$site/themes");
$copyThemes("$web/cafe", "$site/cafe");
foreach (glob("$web/cafe/includes/{inc,cafe}/*.html", GLOB_BRACE) as $file) copy($file, $site . substr($file, strlen($web)));
if ($overlay = getenv('CMS_TEST_OVERLAY')) admin_site_copy_folder(str_replace('\\', '/', $overlay), $site);
file_put_contents("$site/cms/config.php", '<?php $c = include ' . var_export("$web/cms/config.php", true) . "; \$c['dbname'] = '$scratch'; return \$c;");
// This page names the emulator's database itself.
file_put_contents("$site/dormant.php", str_replace('stmserver.userregistry', "$scratch.userregistry", file_get_contents("$site/dormant.php")));

$port = admin_test_port();
$log = "$site/server.log";
$server = proc_open([PHP_BINARY, '-d', 'zend.exception_ignore_args=1', '-S', "127.0.0.1:$port", '-t', $site],
    [['file', 'NUL', 'r'], ['file', $log, 'w'], ['file', $log, 'a']], $pipes, $site);
for ($i = 0; $i < 100 && !@fsockopen('127.0.0.1', $port); $i++) usleep(100000);

/** [status, body] */
function request(string $page, ?array $post = null, string $jar = '', bool $cache = false): array
{
    global $port;
    // "nocache" passes by the cache of whole pages for visitors (cms/full_page_cache.php).
    $c = curl_init("http://127.0.0.1:$port/$page" . ($cache ? '' : (str_contains($page, '?') ? '&' : '?') . 'nocache=1'));
    curl_setopt_array($c, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 90, CURLOPT_COOKIEFILE => $jar, CURLOPT_COOKIEJAR => $jar]
        + ($post === null ? [] : [CURLOPT_POSTFIELDS => http_build_query($post)]));
    $body = (string)curl_exec($c);
    return [curl_getinfo($c, CURLINFO_HTTP_CODE), $body];
}
/** Files of a cache folder that hold $text. */
function cached(string $folder, string $text): int
{
    global $site;
    if (!is_dir("$site/cms/cache/$folder")) return 0;
    $n = 0;
    foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator("$site/cms/cache/$folder", FilesystemIterator::SKIP_DOTS)) as $f) {
        $n += str_contains(file_get_contents($f->getPathname()), $text) ? 1 : 0;
    }
    return $n;
}
/** The page is there and has the text as it was typed, whatever way its characters are written. */
function shows(array $answer, string $text): bool
{
    return $answer[0] === 200 && str_contains(html_entity_decode($answer[1], ENT_QUOTES | ENT_HTML5, 'UTF-8'), $text);
}

$texts = ['{{ 7*7 }}', '{{', '{% endverbatim %}', '{# x #}', '{BASE}', '{% endverbatim %}{{ 7*7 }}', '<b title="\'">&amp;'];

// ------------------------------------------------------------ the pages
$setting('theme', '2004');
$setting('enable_cache', '1');      // whole pages in cms/cache/templates too
$db->exec("UPDATE legacy_form_pages SET content = CONCAT('<i>stored {{ 6*7 }} {BASE}/x</i>', content) WHERE form_type = 'cafe_signup'");
$signup = request('cafe_signup.php');
check('cafe sign-up: the stored form is there and runs as a template', $signup[0] === 200
    && str_contains($signup[1], 'stored 42') && str_contains($signup[1], 'form_company_name') && !str_contains($signup[1], '{BASE}'));
foreach ($texts as $i => $text) {
    $mark = "ptestcafe$i";
    $r = request('cafe_signup.php', ['form_company_name' => "$mark $text", 'form_company_city' => "$mark-city", 'form_admin_email' => 'no address']);
    check("cafe sign-up, form after an error: $text", shows($r, "$mark $text") && shows($r, "$mark-city")
        && str_contains($r[1], 'valid email address') && str_contains($r[1], 'stored 42'));
}
check('cafe sign-up: nothing typed is in the cache', cached('twig', 'ptestcafe') + cached('templates', 'ptestcafe') === 0);
$r = request('cafe_signup.php', ['form_company_name' => 'ptestcompany', 'form_admin_email' => 'ptest@example.invalid', 'form_company_country' => 'US']);
preg_match('~temporary password is: <b>([^<]+)</b>~', $r[1], $m);
check('cafe sign-up: the confirmation shows the new password', $r[0] === 200 && isset($m[1]));
check('cafe sign-up: the password is not in the cache', isset($m[1]) && cached('twig', html_entity_decode($m[1])) + cached('twig', $m[1]) + cached('templates', $m[1]) === 0);

foreach ($texts as $i => $text) {
    $mark = "ptestchange$i";
    check("cafe change form, confirmation: $text", shows(request('cafe_changeform_submit.php', ['form_cafe_id' => "$mark $text", 'form_new_seats' => '5']), "$mark $text"));
}
check('cafe change form: nothing typed is in the cache', cached('twig', 'ptestchange') + cached('templates', 'ptestchange') === 0);

foreach ($texts as $i => $text) {
    $name = "ptestaccount$i $text";
    $db->prepare('INSERT INTO userregistry VALUES (?, ?)')->execute([$i + 1, $name]);
    check("dormant, account name: $text", shows(request('dormant.php?accountID=' . ($i + 1)), $name));
    check("dormant, answer recorded: $text", shows(request('dormant.php', ['accountID' => $i + 1, 'reason' => 'My CD-Key no longer works.']), $name));
}
check('dormant: no account name is in the cache', cached('twig', 'ptestaccount') + cached('templates', 'ptestaccount') === 0);

$jar = "$site/jar";
foreach ($texts as $i => $text) {
    $mark = "ptestmap$i";
    check("map contest, page 1 after an error: $text", shows(request('map_contest.php', ['mc_page' => 1, 'cFullName' => "$mark $text"], $jar), "$mark $text"));
    request('map_contest.php', ['mc_page' => 1, 'cEmail' => 'ptestmap@example.invalid'] + array_fill_keys(['cFullName', 'cAddress', 'cCity', 'cState', 'cCountry', 'cZip', 'cDOB', 'cPhone'], 'x'), $jar);
    check("map contest, page 2 after an error: $text", shows(request('map_contest.php', ['mc_page' => 2, 'mapName' => 'x', 'mapDescription' => "$mark $text"], $jar), "$mark $text"));
}
check('map contest: nothing typed is in the cache', cached('twig', 'ptestmap') + cached('templates', 'ptestmap') === 0);

$form = request('tourney_limited_signup.php');
check('tournament sign-up: the stored page runs as a template', $form[0] === 200 && str_contains($form[1], 'value="' . date('Y') . '"') && !str_contains($form[1], '{%'));
foreach ($texts as $i => $text) {
    $mark = "ptesttour$i";
    check("tournament sign-up, form after an error: $text", shows(request('tourney_limited_signup.php', ['tOrgName' => "$mark $text"]), "$mark $text"));
}
$day = ['n' => (int)date('n'), 'j' => (int)date('j'), 'Y' => (int)date('Y')];
foreach ($texts as $i => $text) {
    // The address is allowed to hold braces and an asterisk.
    $mail = $i === 0 ? '{{7*7}}ptesttour@example.com' : "ptesttour$i@example.com";
    $r = request('tourney_limited_signup.php', ['tOrgName' => 'ptesttour', 'tOrgEmail' => $mail, 'tTourName' => "ptesttour$i $text", 'tTourDescription' => "ptesttour-about$i $text",
        'tTourStartMonth' => $day['n'], 'tTourStartDay' => $day['j'], 'tTourStartYear' => $day['Y'], 'tTourEndMonth' => $day['n'], 'tTourEndDay' => $day['j'], 'tTourEndYear' => $day['Y'],
        'tTourOnlineOnly' => '1', 'tInCalendar' => '1', 'tAgreeToLicense' => '1']);
    check("tournament sign-up, confirmation: $mail", shows($r, $mail) && str_contains($r[1], 'has been submitted'));
}
check('tournaments: an unapproved one is not shown', !str_contains(request('tourney_calendar.php')[1], 'ptesttour'));
foreach ($texts as $i => $text) {
    $db->exec("UPDATE tournaments SET status = 'pending'");
    $db->prepare("UPDATE tournaments SET status = 'approved', show_on_calendar = 1 WHERE title = ?")->execute(["ptesttour$i $text"]);
    $r = request('tourney_calendar.php');
    check("tournament list, name and description: $text", shows($r, "ptesttour$i $text") && shows($r, "ptesttour-about$i $text"));
    check("tournament calendar, name: $text", shows(request('tourney_limited.php'), "ptesttour$i $text"));
}
check('tournaments: nothing typed is in the cache', cached('twig', 'ptesttour') + cached('templates', 'ptesttour') === 0);

foreach ($texts as $i => $text) {
    $db->exec('DELETE FROM cafe_representatives');
    $db->prepare("INSERT INTO cafe_representatives (website, rep_name, email, url, address, city_province, country, zip, phone) VALUES ('', ?, '', '', '', '', '', '', '')")->execute(["ptestrep$i $text"]);
    check("hand-written page (cms/footer.php): $text", shows(request('cafe_representatives.php'), "ptestrep$i $text"));
}
check('hand-written pages: not in the cache', cached('twig', 'ptestrep') + cached('templates', 'ptestrep') === 0);

$db->exec("INSERT INTO faq_content (catid1, catid2, faqid1, faqid2, title, body) VALUES (1, 1, 77, 78, 'ptestfaq', '<p>ptestfaq {{ 7*7 }}</p>')");
check('FAQ answer shows braces as written', shows(request('faq_entry.php?id=1,1,77,78'), 'ptestfaq {{ 7*7 }}'));
check('FAQ answer: the address cannot switch that off', shows(request('faq_entry.php?id=1,1,77,78&return=endverbatim'), 'ptestfaq {{ 7*7 }}'));

// ------------------------------------------------------------ nothing from the address or a form as HTML or script
$bad = '"\'><b>x</b>';
/** The marker came out as it was sent, or can end a quoted text of a script. */
$breaks = function (string $html) : bool {
    $html = strtolower($html);      // some pages print it in capitals
    if (str_contains($html, '><b>x</b>')) return true;
    preg_match_all('~\son\w+\s*=\s*("[^"]*"|\'[^\']*\')~i', $html, $m);
    foreach ($m[1] as $script) if (str_contains(html_entity_decode($script, ENT_QUOTES | ENT_HTML5), "'><b>x")) return true;
    return false;
};
foreach (['packs', 'games', '3rdparty'] as $page) {
    foreach (['s', 'i'] as $name) {
        $r = request("storefront/$page.php?$name=" . urlencode($bad));
        check("storefront/$page.php: $name", $r[0] === 200 && !$breaks($r[1]) && str_contains($r[1], "$name=" . urlencode($bad)));
    }
    $r = request("storefront/$page.php?s=7,25,44&i=1");
    check("storefront/$page.php: ordinary links as before", str_contains($r[1], '?s=7,25,44&i=1&a=&l=english'));
    $r = request("storefront/$page.php?s[]=x&i[]=x");
    check("storefront/$page.php: a list instead of a text counts as empty", str_contains($r[1], '?s=&i=&a=&l=english') && !str_contains($r[1], 'Array'));
}

$jar = "$site/cafejar";
foreach (['directory&country=' => '', 'directory&directory_listings=' => '', 'directory&country_name=' => '', 'program&signup_locations=' => '',
    'logininfo&result=' => '', 'loginFailure&goto=' => '', 'loginFailure&err=x&goto=' => '', 'loggedOut&goto=' => '', 'loggedOut&loc=' => '',
    'signup&error=' => '', 'signup&page=1&country=' => ''] as $page => $_) {
    $r = request("cafe/index.php?area=cafe/$page" . urlencode($bad));
    check("cafe: $page", in_array($r[0], [200, 302], true) && !$breaks($r[1]));
}
foreach (['method', 'source'] as $name) check("cafe/discount.php: $name", !$breaks(request("cafe/discount.php?$name=" . urlencode($bad))[1]));
foreach (['US', 'CA', 'DE', 'XX', ''] as $country) {
    $r = request("cafe/index.php?area=cafe/directory&country=$country&state=" . urlencode($bad));
    check("cafe directory, state with country=$country", $r[0] === 200 && !$breaks($r[1]));
}
check('cafe directory: a state is still named', str_contains(request('cafe/index.php?area=cafe/directory&country=CA&state=on')[1], ':: ON'));
$fields = ['sCafeName', 'sAddress1', 'sAddress2', 'sCity', 'sPostalCode', 'sURL', 'sCafeOwner', 'sContactEmail', 'sContactPhone', 'sTechContactName', 'CardHolder', 'BillingAddress1', 'BillingCity', 'BillingZip', 'discount_code'];
foreach ([1, 2, 3, 4, 5] as $step) {
    $typed = array_combine($fields, array_map(fn($f) => "$f $bad", $fields)) + ['annual_seats' => "5$bad", 'onetime_months' => "3$bad", 'recurring' => 'YEAR'];
    foreach (['', 'cafe/index.php?area=cafe/'] as $way) {
        $address = $way === '' ? 'cafe/signup.php?' : $way . 'signup&';
        $r = request("{$address}country=US&page=$step", $typed, $jar);
        check("cafe sign-up, page $step" . ($way === '' ? ', opened directly' : ''), $r[0] === 200 && str_contains($r[1], '</html>') && !$breaks($r[1]) && !str_contains($r[1], '"\\"\'><b>'));
    }
}
$r = request('cafe/index.php?area=cafe/signup&country=US&page=3', ['sCafeName' => 'Ptest & "Sons"', 'annual_seats' => '7'], $jar);
check('cafe sign-up keeps what was typed', shows($r, 'value="Ptest & "Sons""'));
$r = request('cafe/index.php?area=cafe/signup&country=US&page=4', ['sCafeName' => 'Ptest & "Sons"'], $jar);
check('cafe sign-up passes it on in a hidden field', str_contains($r[1], 'name="sCafeName" value="Ptest &amp; &quot;Sons&quot;">'));
$r = request('cafe/index.php?area=cafe/directory&country=US');
check('cafe: the directory of a country', $r[0] === 200 && str_contains($r[1], 'country=US&state=UNSPECIFIED'));

// ------------------------------------------------------------ pages about one person and the cache of whole pages
$setting('enable_cache', '0');
$kept = function (string $page) use ($site): bool {
    request($page, null, '', true);
    $n = 0;
    foreach (glob("$site/cms/cache/fullpage/*/*.meta") as $f) if (ltrim(json_decode(file_get_contents($f), true)['url'] ?? '', '/') === $page) $n++;
    return $n > 0;
};
check('an ordinary page is kept', $kept('faq.php') && $kept('index.php?area=news'));
foreach (['index.php?area=dormant&accountID=1', 'index.php?area=dormant&account=ptestaccount', 'index.php?area=paypal_webscr&token=x', 'index.php?area=paypal&transid=12',
    'index.php?area=redirect&ackguestpass=12', 'index.php?area=all&s=7,25', 'index.php?area=store&s=7'] as $page) {
    check("not kept: $page", !$kept($page));
}

// The key is the address as it was sent.
require_once is_file("$site/cms/full_page_cache.php") ? "$site/cms/full_page_cache.php" : "$web/cms/full_page_cache.php";
$key = function (string $uri): array {
    $_SERVER['REQUEST_URI'] = $uri;
    $_SERVER['HTTP_HOST'] = 'h';
    $_SERVER['REQUEST_METHOD'] = 'GET';
    $_COOKIE = [];
    parse_str(explode('?', $uri, 2)[1] ?? '', $_GET);
    return [FullPageCache::getCacheKey(), FullPageCache::isCacheable()];
};
foreach (['///index.php?area=news', '//index.php?area=news', '//', '///', '/index.php:80?area=news', 'x', 'http:///x', '/?area=news', '/index.php', '/x:1'] as $uri) {
    [$k, $stored] = $key($uri);
    check("cache: $uri does not get the key of the front page", $k !== $key('/')[0]);
}
foreach (['///index.php?area=news', '//', '//x/?a=1', 'x', ''] as $uri) check("cache: \"$uri\" is not stored", !$key($uri)[1]);
check('cache: the order of the parameters and tracking marks do not matter', $key('/index.php?area=a&b=1&utm_source=x')[0] === $key('/index.php?b=1&area=a')[0] && $key('/index.php?area=a')[1]);
$_GET = [];

// ------------------------------------------------------------ store lists and tournament addresses
$setting('theme', '2005_v2');
$db->exec("INSERT INTO store_apps SELECT * FROM `$live`.store_apps LIMIT 40");
foreach (['all', 'media'] as $area) {
    $r = request("index.php?area=$area");
    check("store list $area", $r[0] === 200 && str_contains($r[1], 'HiLiteRow') && str_contains($r[1], 'sort_last=Name'));
    foreach (['{{ 7*7 }}', 'ptestsort'] as $text) {
        $r = request("index.php?area=$area&sort_by=" . urlencode($text));
        check("store list $area, sort_by=$text: falls back to the name", $r[0] === 200 && !str_contains($r[1], urlencode($text)) && str_contains($r[1], 'sort_last=Name'));
    }
    check("store list $area, lists as parameters", request("index.php?area=$area&sort_by[]=x&sort_order[]=x")[0] === 200);
    $db->exec("UPDATE store_apps SET name = 'ptest {{ 7*7 }} app', trailer_url = 'x' LIMIT 1");
    check("store list $area, a name with braces", shows(request("index.php?area=$area"), 'ptest {{ 7*7 }} app') || !str_contains(request("index.php?area=$area")[1], 'ptest'));
}
$setting('theme', '2004');
$entry = ['tOrgName' => 'ptesttour', 'tOrgEmail' => 'ptesttour@example.com', 'tTourName' => 'ptestlink', 'tTourStartMonth' => $day['n'], 'tTourStartDay' => $day['j'], 'tTourStartYear' => $day['Y'],
    'tTourEndMonth' => $day['n'], 'tTourEndDay' => $day['j'], 'tTourEndYear' => $day['Y'], 'tTourOnlineOnly' => '1', 'tInCalendar' => '1', 'tAgreeToLicense' => '1'];
foreach (['javascript://x/%0Avoid(0)', 'JavaScript://x', 'data://x', 'ftp://example.com/'] as $address) {
    check("tournament website $address: refused", str_contains(request('tourney_limited_signup.php', ['tTourWeb' => $address] + $entry)[1], 'must be a valid URL'));
}
check('tournament website https://...: taken', str_contains(request('tourney_limited_signup.php', ['tTourWeb' => 'https://example.com/a'] + $entry)[1], 'has been submitted'));
$db->exec("UPDATE tournaments SET status = 'approved', show_on_calendar = 1 WHERE title = 'ptestlink'");
check('tournament website: the link is there', str_contains(request('tourney_calendar.php')[1], 'href="https://example.com/a"'));
$db->exec("UPDATE tournaments SET event_website = 'javascript://x/' WHERE title = 'ptestlink'");
$r = request('tourney_calendar.php');
check('tournament website stored earlier: no link', str_contains($r[1], 'ptestlink') && !str_contains($r[1], 'javascript://x'));

// ------------------------------------------------------------ stored pages
$db->exec("INSERT INTO custom_pages (slug, title, content, status, template) VALUES ('ptestpage', 'x', '<p>ptestpage {{ 6*7 }} {BASE}/end</p>', 'published', 'default.twig')");
foreach (['2003_v2', '2004', '2006_v1', '2008'] as $theme) {
    $setting('theme', $theme);
    $r = request("index.php?area=ptestpage");
    check("$theme: a stored page still runs as a template", $r[0] === 200 && str_contains($r[1], 'ptestpage 42') && !str_contains($r[1], '{BASE}'));
}

echo $failures ? "\n$failures FAILED\n" : "\nall passed\n";
exit($failures ? 1 : 0);
