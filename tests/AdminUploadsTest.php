<?php
/**
 * Uploads in the pages of cms/admin: only what a page is for is stored, under a
 * name made by the server and in the folder of the page.
 *
 *     php tests/AdminUploadsTest.php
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
/** [status, body] */
function request(string $page, int $who, ?array $post = null, bool $script = false): array
{
    global $port;
    $curl = curl_init("http://127.0.0.1:$port/cms/admin/$page");
    curl_setopt_array($curl, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 60, CURLOPT_COOKIE => $who ? "who=$who" : '', CURLOPT_HTTPHEADER => $script ? ['X-Requested-With: XMLHttpRequest'] : []]
        + ($post === null ? [] : [CURLOPT_POSTFIELDS => $post]));
    $body = (string)curl_exec($curl);
    return [curl_getinfo($curl, CURLINFO_HTTP_CODE), $body];
}
/** Files of the copy and of the scratch folder, without caches. */
function files(): array
{
    global $site, $folder;
    $files = [];
    foreach ([$site, $folder] as $root) {
        foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS)) as $file) {
            $path = str_replace('\\', '/', substr($file->getPathname(), strlen($root)));
            if (!str_starts_with($path, '/cms/cache/')) $files[] = $path;
        }
    }
    sort($files);
    return $files;
}
$live_files = fn(): array => array_map(fn(string $sub): array => is_dir("$web/$sub") ? scandir("$web/$sub") : [], ['.', 'cms', 'cms/admin', 'cms/content', 'downloads', 'storefront/images', 'images/headers/custom_pages', 'platform/banner/2003/img', 'themes/2004/images']);
$untouched = $live_files();

$folder = str_replace('\\', '/', sys_get_temp_dir()) . '/admin_site_copy_uploads_' . getmypid();
register_shutdown_function(function () use ($db, $folder) {
    global $failures, $server;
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
mkdir($folder);
mkdir("$site/themes/2004/images", 0777, true);

$tables = admin_test_tables($db, $live, TEST_CMS);
$db->exec("INSERT INTO settings (`key`, value) VALUES ('admin_theme', 'v2'), ('root_path', '/'), ('nav_items', '[]'), ('theme', '2004')");
$db->exec("INSERT INTO themes (name) VALUES ('2004')");
$db->exec("INSERT INTO admin_users (id, username, permissions, password) VALUES (1, 'commtest1', 'all', 'x'), (2, 'commtest2', 'manage_faq', 'x')");
$db->exec("INSERT INTO store_apps (appid, name, price, main_image) VALUES (70, 'Test app', 1, 'old.png')");
$one = fn(string $sql) => $db->query($sql)->fetchColumn();

putenv("CMS_TEST_FOLDER=$folder");
putenv('CMS_TEST_DB=' . TEST_CMS);
$server = proc_open([PHP_BINARY, '-d', "auto_prepend_file=$site/tests/AdminPagesTest.php", '-d', 'post_max_size=1M', '-S', "127.0.0.1:$port", '-t', $site], [['file', 'NUL', 'r'], ['file', 'NUL', 'w'], ['file', 'NUL', 'w']], $pipes);
for ($i = 0; $i < 50 && !@fsockopen('127.0.0.1', $port); $i++) usleep(100000);

$png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==');
$image = imagecreatetruecolor(340, 56);
ob_start();
imagepng($image);
$banner = ob_get_clean();
$code = '<?php echo 1;';
$html = '<html><script>1</script></html>';
$right = ['csrf_token' => 'right'];
$file = fn(string $name, string $content): CURLStringFile => new CURLStringFile($content, $name, 'image/png');

// Page => [address, field of the file, other fields, a picture it takes, where that goes]
$legacy = '~^/storefront/images/%s(_\d+)?\.png$~';
$pages = [
    'header_footer.php, logo' => ['header_footer.php?theme=2004', 'new_logo', $right + ['upload_logo' => '1', 'theme' => '2004', 'page' => ''], $png, '~^/themes/2004/images/up_php(_\d+)?\.png$~'],
    'custom_pages.php' => ['custom_pages.php', 'header_image', ['upload_header_image' => '1', 'slug' => 's'], $png, '~^/images/headers/custom_pages/up_php(_\d+)?\.png$~'],
    'contentserver_banners.php' => ['contentserver_banners.php', 'banner', ['upload' => '1', 'year' => '2004', 'ajax' => '1'], $banner, '~^/platform/banner/2004/img/up_php(_\d+)?\.png$~'],
    'legacy_storefront_games.php' => ['legacy_storefront_games.php?ajax=upload', 'file', ['appid' => '70/../x', 'type' => 'title'], $png, sprintf($legacy, 'gn_70')],
    'legacy_storefront_packages.php' => ['legacy_storefront_packages.php?ajax=upload', 'file', ['subid' => '5', 'type' => 'thumb'], $png, sprintf($legacy, 'p5')],
    'legacy_storefront_thirdparty.php' => ['legacy_storefront_thirdparty.php?ajax=upload', 'file', ['id' => '6', 'type' => 'screen'], $png, sprintf($legacy, 't2_6')],
];
request('contentserver_banners.php', 1);   // makes its folders
foreach ($pages as $name => [$page, $field, $fields, $picture, $place]) {
    $before = files();
    $bad = [];
    foreach ([['up.php', $picture], ['up.php', $code], ['up.jpg', $code], ['up.gif', $html], ['up.html', $picture], ['.htaccess', $picture], ['up.png.phtml', $picture]] as [$sent, $content]) {
        [$status, $body] = request($page, 1, $fields + [$field => $file($sent, $content)], true);
        if (files() !== $before || preg_match('/<b>(Warning|Fatal error)/', $body)) $bad[] = $sent;
        $before = files();
    }
    check("$name: neither PHP nor HTML, by name or by content" . ($bad ? ': ' . implode(', ', $bad) : ''), !$bad);
    $plain = array_filter([['up.jpg', $code]], function (array $f) use ($page, $fields, $field, $file): bool {
        $body = request($page, 1, $fields + [$field => $file(...$f)], true)[1];
        return !str_contains($body, 'Only pictures can be uploaded') && !str_contains($body, 'Banner must be');
    });
    check("$name: says why", !$plain);
    $before = files();
    $answers = [];
    foreach (['up.php.png', '..\\..\\up.php.png'] as $sent) $answers[] = request($page, 1, $fields + [$field => $file($sent, $picture)], true);
    $new = array_values(array_diff(files(), $before));
    check("$name: a picture is stored in its folder, never over another", count($new) === 2 && !array_filter($new, fn(string $path): bool => !preg_match($place, $path)) && $answers[0][0] === 200);
    $before = files();
    request($page, 2, $fields + [$field => $file('up.png', $picture)], true);
    request($page, 0, $fields + [$field => $file('up.png', $picture)], true);
    check("$name: not without permission or login", $before === files());
}

// ------------------------------------------------------------------- header_footer.php
$save = $right + ['save' => '1', 'theme' => '2004', 'page' => '', 'logo' => '/l.png', 'css_path' => '', 'footer_html' => 'f', 'no_header_pages' => '', 'header_bar_pages' => '', 'no_footer_pages' => '', 'logo_overrides' => ''];
$button = fn(string $key, array $file_of): array => ["buttons[$key][url]" => 'u', "buttons[$key][img]" => 'old', "buttons[$key][hover]" => 'oldhover', "buttons[$key][alt]" => '', "buttons[$key][text]" => 't'] + $file_of;
$stored = fn(): array => $db->query("SELECT img, hover FROM theme_headers WHERE theme = '2004' AND page = ''")->fetch(PDO::FETCH_NUM) ?: [];
$before = files();
$kept = true;
foreach ([['0', 'x.jpg', $code], ['a/../../x', 'x.jpg', $html], ['a/../../x', 'x.php', $png]] as [$key, $sent, $content]) {
    [$status, $body] = request('header_footer.php', 1, $save + $button($key, ["img_file[$key]" => $file($sent, $content)]));
    $kept = $kept && str_contains($body, 'Only pictures can be uploaded') && $stored() === ['old', 'oldhover'];
}
check('header_footer.php, buttons: nothing but pictures, and the button keeps its picture', $kept && $before === files());
$shown = request('header_footer.php', 1, $save + $button('a/../../x', ['img_file[a/../../x]' => $file('x.png', $png), 'hover_file[a/../../x]' => $file('x.png', $png)]))[1];
check('header_footer.php: the page shows what was saved', str_contains($shown, 'value="' . ($stored()[0] ?? '-') . '"'));
$new = array_values(array_diff(files(), $before));
$urls = $stored();
sort($urls);
check('header_footer.php, buttons: pictures go to cms/content, whatever the key', count($new) === 2 && $new === $urls && !array_filter($new, fn(string $path): bool => !preg_match('~^/cms/content/btn_0_(hover_)?\d+\.png$~', $path)));
$before = [files(), $stored(), $one("SELECT COUNT(*) FROM theme_headers"), $one("SELECT html FROM theme_footers WHERE theme = '2004'")];
$other = $right + ['upload_logo' => '1', 'page' => '', 'theme' => '../../cms', 'new_logo' => $file('t.png', $png)];
request('header_footer.php?theme=' . urlencode('../../cms'), 1, $other);
$new = array_values(array_diff(files(), $before[0]));
check('header_footer.php: a theme that does not exist is no folder', count($new) === 1 && str_starts_with($new[0], '/themes/2004/images/t'));
unlink($site . $new[0]);
$before[1] = $stored();
$refused = true;
foreach ([$save, ['reorder' => '1', 'order' => ''], ['upload_logo' => '1', 'new_logo' => $file('x.png', $png)], ['add' => '1']] as $post) {
    unset($post['csrf_token']);
    foreach ([[], ['csrf_token' => 'wrong']] as $token) $refused = $refused && request('header_footer.php?theme=2004', 1, $post + $token)[0] === 403;
}
$refused = $refused && request('header_footer.php', 2, $save)[0] === 403 && request('header_footer.php', 0, $save)[0] === 302;
request('header_footer.php?theme=2004&save=1&reorder=1&order=&upload_logo=1&add=1', 1);
check('header_footer.php: no change without token, permission or by address', $refused && $before === [files(), $stored(), $one("SELECT COUNT(*) FROM theme_headers"), $one("SELECT html FROM theme_footers WHERE theme = '2004'")]);
[$status, $body] = request('header_footer.php?theme=2004', 1);
[, $part] = request('header_footer.php?ajax_form=1&theme=2004', 1, null, true);
check('header_footer.php: form, loaded form and script have the token', $status === 200 && str_contains($body, '</html>') && preg_match('/id="hf-form">\s*<input type="hidden" name="csrf_token" value="right">/', $body)
    && str_contains($body, "data.set('csrf_token',\"right\")") && str_contains($part, 'name="csrf_token" value="right"') && !preg_match('/<b>(Warning|Deprecated|Fatal error|Notice)/', $body));
// The logo: what the page offers is what an upload stores and what a save keeps.
$logo = fn() => $db->query("SELECT logo FROM theme_headers WHERE theme = '2004' AND page = ''")->fetchColumn();
$choices = function () use ($right): array {
    preg_match('/<select name="logo_choice".*?<\/select>/s', request('header_footer.php?theme=2004', 1)[1], $select);
    preg_match_all('/<option value="([^"]*)".*?(selected)?>/s', $select[0] ?? '', $m, PREG_SET_ORDER);
    return [array_column($m, 1), array_values(array_column(array_filter($m, fn(array $o): bool => isset($o[2])), 1))];
};
$save_logo = fn(string $choice) => request('header_footer.php', 1, ['logo_choice' => $choice] + $save + ['buttons[0][url]' => 'u', 'buttons[0][img]' => 'old', 'buttons[0][hover]' => 'oldhover', 'buttons[0][alt]' => '', 'buttons[0][text]' => 't']);
$agree = true;
foreach (['images/valve_head.gif', 'themes/2004/images/mylogo.png', 'http://example.com/l.gif', ''] as $value) {
    $save_logo($value);
    $agree = $agree && $logo() === $value && $choices()[1] === [$value];
}
request('header_footer.php', 1, $right + ['upload_logo' => '1', 'theme' => '2004', 'page' => '', 'new_logo' => $file('mylogo.png', $png)]);
$uploaded = $logo();
[$offered, $selected] = $choices();
$save_logo($selected[0] ?? 'nothing');
check('header_footer.php: a stored or uploaded logo is selected and survives a save', $agree && $uploaded === '/themes/2004/images/mylogo.png' && $selected === [$uploaded] && $logo() === $uploaded && array_count_values($offered)[$uploaded] === 1);
$save_logo('images/other.gif');
check('header_footer.php: the uploaded logo stays on offer', in_array($uploaded, $choices()[0], true));
check('header_footer.php: reordering works', request('header_footer.php?theme=2004', 1, $right + ['reorder' => '1', 'order' => '0'], true)[1] === 'ok' && $stored() === ['old', 'oldhover']);
// A file in the place of the folder: nothing can be stored there.
foreach (glob("$folder/cms/content/*") as $path) unlink($path);
rmdir("$folder/cms/content");
file_put_contents("$folder/cms/content", '');
[$status, $body] = request('header_footer.php', 1, $save + $button('0', ['img_file[0]' => $file('x.png', $png)]));
check('header_footer.php: a picture that cannot be stored is not entered', str_contains($body, 'The picture could not be stored.') && $stored() === ['old', 'oldhover'] && !str_contains($body, 'admin_site_copy'));

// -------------------------------------------------------------- storefront_product.php
$product = ['ajax' => '1', 'save' => '1', 'appid' => '70', 'name' => 'New name', 'price' => '2', 'description' => '', 'developer' => '0', 'availability' => 'n/a', 'metacritic' => '', 'sysreq_min' => '', 'sysreq_rec' => '',
    'trailer_url' => '', 'preload_start' => '', 'preload_end' => '', 'main_image_existing' => 'old.png'];
$before = files();
$bad = [];
foreach ([['x.php', $png], ['x.jpg', $code], ['x.gif', $html]] as $f) {
    foreach (['main_image', 'screenshots[0]'] as $field) {
        [$status, $body] = request('storefront_product.php?id=70', 1, $product + ['screenshots[1]' => $file('good.png', $png), $field => $file(...$f)]);
        if ($status !== 400 || !str_contains((string)(json_decode($body, true)['error'] ?? ''), 'Only pictures') || files() !== $before) $bad[] = "$f[0] as $field";
        $before = files();
    }
}
check('storefront_product.php: one wrong file and nothing is stored or saved' . ($bad ? ': ' . implode(', ', $bad) : ''), !$bad && $one('SELECT name FROM store_apps WHERE appid = 70') === 'Test app' && $one('SELECT COUNT(*) FROM store_screenshots') == 0);
[$status, $body] = request('storefront_product.php?id=70', 1, $product + ['main_image' => $file('main.php.png', $png), 'screenshots[0]' => $file('..\\shot.png', $png), 'screenshots[1]' => $file('shot.png', $png)]);
$new = array_values(array_diff(files(), $before));
check('storefront_product.php: pictures are stored and entered', $new === ['/storefront/apps/70/headers/main_php.png', '/storefront/images/apps/70/screenshots/shot.png', '/storefront/images/apps/70/screenshots/shot_1.png']
    && $db->query('SELECT filename FROM store_screenshots ORDER BY ord')->fetchAll(PDO::FETCH_COLUMN) === ['shot.png', 'shot_1.png'] && $one('SELECT main_image FROM store_apps WHERE appid = 70') === 'main_php.png');

$before = files();
file_put_contents("$folder/storefront/apps/70/screens_file", '');
rename("$folder/storefront/images/apps/70/screenshots", "$folder/storefront/images/apps/70/off");
file_put_contents("$folder/storefront/images/apps/70/screenshots", '');
$during = files();
[$status, $body] = request('storefront_product.php?id=70', 1, $product + ['main_image' => $file('partly.png', $png), 'screenshots[0]' => $file('partly.png', $png)]);
check('storefront_product.php: a failure partway leaves no picture', $status === 500 && str_contains($body, 'could not be stored') && files() === $during && $one('SELECT main_image FROM store_apps WHERE appid = 70') === 'main_php.png');
unlink("$folder/storefront/images/apps/70/screenshots");
rename("$folder/storefront/images/apps/70/off", "$folder/storefront/images/apps/70/screenshots");
unlink("$folder/storefront/apps/70/screens_file");
$script = request('storefront_products.php', 1)[1];
check('storefront_products.php: the pop-up sends which product it is', str_contains($script, "url:'storefront_product.php?id='+id,") && str_contains($script, 'bindForm(id);') && str_contains($script, 'bindForm(0);')
    && str_contains($script, "data.append('save',1);") && str_contains(request('storefront_product.php?ajax=1&id=70', 1)[1], 'name="main_image" form="product-form"'));
[$status, $body] = request('storefront_product.php?id=0', 1, $product + ['main_image' => $file('again.png', $png)]);
check('storefront_product.php: a second product of the same number is refused, without leaving pictures', $status === 400 && str_contains($body, 'already a product') && files() === $before && $one('SELECT COUNT(*) FROM store_apps') == 1);
[$status, $body] = request('storefront_product.php?id=0', 1, ['appid' => '71'] + $product + ['main_image' => $file('new.png', $png)]);
check('storefront_product.php: a new one is added', $status === 200 && $one('SELECT main_image FROM store_apps WHERE appid = 71') === 'new.png' && $one('SELECT name FROM store_apps WHERE appid = 70') === 'New name');

// The database links the rows of a product to it, as the live one does.
$links = $db->query("SELECT COUNT(*) FROM information_schema.KEY_COLUMN_USAGE WHERE TABLE_SCHEMA = DATABASE() AND REFERENCED_TABLE_NAME = 'store_apps'")->fetchColumn();
check('the scratch tables have their foreign keys, and no developer_apps', $links >= 10 && !$db->query("SHOW TABLES LIKE 'developer_apps'")->fetchColumn());
$db->exec("INSERT INTO store_categories (id, name) VALUES (1, 'C')");
$db->exec("INSERT INTO subscriptions (subid, name) VALUES (5, 'S')");
$more = ['categories[0]' => '1', 'packages[0]' => '5'];
$of = fn(int $id): array => array_map(fn(string $table) => (int)$one("SELECT COUNT(*) FROM $table WHERE appid = $id"), ['store_apps', 'store_screenshots', 'app_categories', 'subscription_apps', 'store_capsules', 'product_content_overlays']);
$tables_now = fn(): array => array_map(fn(string $t): array => $db->query("SELECT * FROM $t")->fetchAll(PDO::FETCH_NUM), ['store_apps', 'store_screenshots', 'app_categories', 'subscription_apps', 'store_capsules', 'product_content_overlays', 'storefront_home_items', 'store_free_items', 'app_links']);

[$status, $body] = request('storefront_product.php?id=0', 1, ['appid' => '80', 'main_image_existing' => ''] + $product + $more + ['main_image' => $file('m.png', $png), 'screenshots[0]' => $file('s1.png', $png), 'screenshots[1]' => $file('s2.png', $png)]);
check('a new product with screenshots is saved under its number', $status === 200 && $of(80) === [1, 2, 1, 1, 0, 0] && $one('SELECT images FROM store_apps WHERE appid = 80') === '["s1.png","s2.png"]' && is_file("$folder/storefront/images/apps/80/screenshots/s2.png"));

$db->exec("INSERT INTO store_capsules (position, appid) VALUES ('x', 80)");
$db->exec("INSERT INTO product_content_overlays (appid, title) VALUES (80, 'T')");
$db->exec("UPDATE store_apps SET store_since = '2004-01-01' WHERE appid = 80");
$db->exec('INSERT INTO store_apps (appid, parent_appid) VALUES (90, 80)');
$db->exec("INSERT INTO storefront_home_items (theme, section, appid) VALUES ('2008', 's', 80)");
$db->exec("INSERT INTO store_free_items (content_type, appid, name) VALUES ('demo', 80, 'D'), ('video', 81, 'V')");
$db->exec("INSERT INTO app_links (appid, linked_appid, link_type) VALUES (80, 90, 'parent'), (81, 90, 'parent'), (90, 80, 'dlc'), (80, 81, 'parent'), (90, 70, 'dlc')");
$db->exec("INSERT INTO games (app_id, title) VALUES (80, 'G')");
mkdir("$folder/storefront/images/apps/81/screenshots", 0777, true);
file_put_contents("$folder/storefront/images/apps/81/screenshots/s1.png", 'another picture');

// Every change of the database fails once: what is there stays, and no picture is left.
$state = [$tables_now(), files()];
$wrong = [];
foreach (['store_screenshots BEFORE INSERT', 'store_screenshots BEFORE UPDATE', 'store_apps BEFORE UPDATE', 'store_apps BEFORE DELETE', 'subscription_apps BEFORE INSERT', 'app_categories BEFORE INSERT', 'product_content_overlays BEFORE UPDATE', 'storefront_home_items BEFORE UPDATE', 'store_free_items BEFORE UPDATE', 'app_links BEFORE DELETE'] as $when) {
    [$table, , $what] = explode(' ', $when);
    $db->exec("CREATE TRIGGER fails BEFORE $what ON $table FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'secret text'");
    [$status, $body] = request('storefront_product.php?id=80', 1, ['appid' => '81', 'main_image_existing' => 'm.png'] + $product + $more + ['main_image' => $file('n.png', $png), 'screenshots[0]' => $file('s3.png', $png)]);
    $db->exec('DROP TRIGGER fails');
    if ($status !== 500 || (json_decode($body, true)['success'] ?? null) !== false || str_contains($body, 'secret text') || [$tables_now(), files()] !== $state) $wrong[] = $when;
}
$db->exec("CREATE TRIGGER fails BEFORE INSERT ON store_screenshots FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'secret text'");
$new_one = request('storefront_product.php?id=0', 1, ['appid' => '82'] + $product + ['screenshots[0]' => $file('s.png', $png)])[0];
$db->exec('DROP TRIGGER fails');
check('a failure in the middle changes nothing' . ($wrong ? ': ' . implode(', ', $wrong) : ''), !$wrong && $new_one === 500 && [$tables_now(), files()] === $state);

$db->exec("INSERT INTO store_free_items (content_type, appid, name) VALUES ('demo', 81, 'other')");
$state = [$tables_now(), files()];
[$status, $body] = request('storefront_product.php?id=80', 1, ['appid' => '81', 'main_image_existing' => 'm.png'] + $product + $more);
check('a free item of the same kind under the new number refuses the change', $status === 400 && str_contains($body, 'free items already have another entry for App ID 81') && [$tables_now(), files()] === $state);
$db->exec("DELETE FROM store_free_items WHERE name = 'other'");
$hide = $one("SELECT id FROM store_screenshots WHERE appid = 80 AND filename = 's2.png'");
[$status, $body] = request('storefront_product.php?id=80', 1, ['appid' => '81', 'main_image_existing' => 'm.png', "hide[$hide]" => '1'] + $product + $more + ['screenshots[0]' => $file('s3.png', $png)]);
$shots = $db->query('SELECT filename, hidden FROM store_screenshots WHERE appid = 81 ORDER BY ord')->fetchAll(PDO::FETCH_NUM);
check('a changed number takes all rows along', $status === 200 && $of(80) === [0, 0, 0, 0, 0, 0] && $of(81) === [1, 3, 1, 1, 1, 1] && $one('SELECT store_since FROM store_apps WHERE appid = 81') === '2004-01-01' && $one('SELECT parent_appid FROM store_apps WHERE appid = 90') == 81);
check('also those the database does not link; the catalogue stays', $one('SELECT appid FROM storefront_home_items') == 81 && $db->query('SELECT content_type FROM store_free_items WHERE appid = 81 ORDER BY id')->fetchAll(PDO::FETCH_COLUMN) === ['demo', 'video']
    && array_map(fn(array $r): string => implode(' ', $r), $db->query('SELECT appid, linked_appid, link_type FROM app_links ORDER BY appid, linked_appid')->fetchAll(PDO::FETCH_NUM)) === ['81 90 parent', '90 70 dlc', '90 81 dlc'] && $one('SELECT app_id FROM games') == 80);
check('and the page says so', str_contains(request('storefront_product.php?ajax=1&id=81', 1)[1], 'keeps the old number') && !str_contains(request('storefront_product.php?ajax=1', 1)[1], 'keeps the old number'));
check('and its pictures, never over another', array_column($shots, 0) === ['s1_1.png', 's2.png', 's3.png'] && array_map('intval', array_column($shots, 1)) === [0, 1, 0] && !array_filter($shots, fn(array $s): bool => file_get_contents("$folder/storefront/images/apps/81/screenshots/$s[0]") !== $png)
    && file_get_contents("$folder/storefront/images/apps/81/screenshots/s1.png") === 'another picture' && is_file("$folder/storefront/apps/81/headers/m.png") && $one('SELECT main_image FROM store_apps WHERE appid = 81') === 'm.png');

$state = $tables_now();
$db->exec("CREATE TRIGGER fails BEFORE DELETE ON store_apps FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'secret text'");
[$status, $body] = request('storefront_product.php', 1, ['ajax' => '1', 'delete_app' => '81']);
$db->exec('DROP TRIGGER fails');
check('a deletion that fails deletes nothing', $status === 500 && !str_contains($body, 'secret text') && $tables_now() === $state);
[$status, $body] = request('storefront_product.php', 1, ['ajax' => '1', 'delete_app' => '81']);
check('a product is deleted with its rows, and no other', $body === '{"success":true}' && $of(81) === [0, 0, 0, 0, 0, 0] && $of(70)[0] === 1 && $of(90)[0] === 1);
// Somebody else deletes the product while a request for it is on its way.
$meanwhile = function (string $page, array $post) use ($db, $file): array {
    global $port;
    $db->exec("INSERT INTO store_apps (appid, name) VALUES (95, 'gone')");
    $db->beginTransaction();
    $db->exec('DELETE FROM store_apps WHERE appid = 95');
    $curl = curl_init("http://127.0.0.1:$port/cms/admin/$page");
    curl_setopt_array($curl, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 60, CURLOPT_COOKIE => 'who=1', CURLOPT_POSTFIELDS => $post]);
    $multi = curl_multi_init();
    curl_multi_add_handle($multi, $curl);
    $start = microtime(true);
    do {
        curl_multi_exec($multi, $running);
        curl_multi_select($multi, 0.1);
        if ($db->inTransaction() && microtime(true) - $start > 3) $db->commit();
    } while ($running && microtime(true) - $start < 40);
    $long = microtime(true) - $start > 3;
    if ($db->inTransaction()) $db->commit();
    return [curl_getinfo($curl, CURLINFO_HTTP_CODE), json_decode((string)curl_multi_getcontent($curl), true)['error'] ?? '', $long];
};
$before = files();
$saved = $meanwhile('storefront_product.php?id=95', ['appid' => '95'] + $product + ['screenshots[0]' => $file('late.png', $png)]);
$deleted = $meanwhile('storefront_product.php', ['ajax' => '1', 'delete_app' => '95']);
check('a product that was deleted meanwhile is not saved or deleted: the request waits, then says so', $saved === [400, 'This product no longer exists. The product was not saved.', true] && $deleted === [400, 'This product no longer exists.', true] && files() === $before && $of(95)[0] === 0);
$gone = [request('storefront_product.php?id=95', 1, ['appid' => '95'] + $product), request('storefront_product.php', 1, ['ajax' => '1', 'delete_app' => '95'])];
check('nor one that was gone before', $gone[0][0] === 400 && str_contains($gone[0][1], 'no longer exists') && $gone[1][0] === 400 && str_contains($gone[1][1], 'no longer exists'));
check('storefront_products.php shows why a deletion failed', preg_match('/delete_app:id\}.*?\.fail\(function\(xhr\)\{\s*alert\(\(xhr\.responseJSON&&xhr\.responseJSON\.error\)/s', request('storefront_products.php', 1)[1]) === 1);

$db->exec("INSERT INTO store_developers (id, name) VALUES (1, 'one'), (2, 'two')");
$without = request('storefront_developer.php', 1, ['delete' => '1'], true);
$db->exec('CREATE TABLE developer_apps (developer_id INT, appid INT)');
$db->exec('INSERT INTO developer_apps VALUES (2, 70)');
$with = request('storefront_developer.php', 1, ['delete' => '2'], true);
check('storefront_developer.php deletes with and without developer_apps', [$without[0], $without[1], $with[0], $with[1]] === [200, 'ok', 200, 'ok'] && $one('SELECT COUNT(*) FROM store_developers') == 0 && $one('SELECT COUNT(*) FROM developer_apps') == 0);
$db->exec('INSERT INTO developer_apps VALUES (1, 90), (1, 70)');
[$status, $body] = request('storefront_product.php?id=90', 1, ['appid' => '91', 'main_image_existing' => ''] + $product);
$moved = $one('SELECT COUNT(*) FROM developer_apps WHERE appid = 91');
request('storefront_product.php', 1, ['ajax' => '1', 'delete_app' => '91']);
check('an older install with developer_apps has it kept in step', $status === 200 && $moved == 1 && $db->query('SELECT appid FROM developer_apps')->fetchAll(PDO::FETCH_COLUMN) == [70]);

// --------------------------------------------------------- more than PHP takes at once
$huge = str_repeat('x', 1024 * 1024 + 1000);
$before = files();
$quiet = [];
foreach (['header_footer.php?theme=2004', 'custom_pages.php', 'contentserver_banners.php', 'legacy_storefront_games.php?ajax=upload', 'legacy_storefront_packages.php?ajax=upload', 'legacy_storefront_thirdparty.php?ajax=upload', 'storefront_product.php?id=70', 'download_files.php', 'settings.php', 'theme.php', 'media.php'] as $page) {
    foreach ([true, false] as $script) {
        [$status, $body] = request($page, 1, ['x' => $huge], $script);
        if ($status !== 413 || !str_contains($body, 'At most 1M')) $quiet[] = $page . (int)$script . " $status";
    }
}
check('a form that is too large says so' . ($quiet ? ': ' . implode(', ', $quiet) : ''), !$quiet && files() === $before);

// ------------------------------------------------------------------ download_files.php
$download = ['ajax' => '1', 'title' => 'T', 'description' => '', 'file_size' => '', 'main_url' => 'old'];
$before = files();
$bad = [];
foreach (['x.php', 'x.phtml', 'x.html', 'x.svg', 'x.js', '.htaccess', 'x.zip.php', 'x'] as $sent) {
    [$status, $body] = request('download_files.php', 1, $download + ['main_file' => $file($sent, $code)], true);
    if ($status !== 400 || files() !== $before) $bad[] = $sent;
    $before = files();
}
check('download_files.php: nothing the server or a browser would run' . ($bad ? ': ' . implode(', ', $bad) : ''), !$bad && $one('SELECT COUNT(*) FROM download_files') == 0);
request('download_files.php', 1, $download + ['main_file' => $file('..\\Setup.php 1.0.exe', 'MZ')], true);
request('download_files.php', 1, $download + ['main_file' => $file('Setup.php 1.0.exe', 'MZ')], true);
check('download_files.php: installers are, under a plain, free name', array_values(array_diff(files(), $before)) === ['/downloads/Setup_php_1_0.exe', '/downloads/Setup_php_1_0_1.exe']
    && $db->query('SELECT main_url FROM download_files ORDER BY id')->fetchAll(PDO::FETCH_COLUMN) === ['downloads/Setup_php_1_0.exe', 'downloads/Setup_php_1_0_1.exe']);
$missing = array_filter(['bin', 'sh', 'run', 'deb', 'rpm', 'iso', 'torrent'], function (string $type) use ($download, $file): bool {
    global $folder;
    return request('download_files.php', 1, $download + ['main_file' => $file("hldsupdatetool.$type", 'x')], true)[1] !== 'ok' || !is_file("$folder/downloads/hldsupdatetool.$type");
});
check('download_files.php: also .bin and other files for Linux' . ($missing ? ': ' . implode(', ', $missing) : ''), !$missing);
check('download_files.php: the page says that a newer file gets a new address', str_contains(request('download_files.php', 1)[1], 'gets a new address'));

check('the live folders are as before', $untouched === $live_files());
