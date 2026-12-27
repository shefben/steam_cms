<?php
/**
 * The community pages of the admin panel: who may open them, what they show to
 * whom, and every change, also forged and without permission.
 *
 *     php tests/CommunityPagesTest.php
 *
 * Runs a copy of the panel on PHP's own web server (127.0.0.1:8096) with two
 * scratch databases, all removed afterwards; the live ones are only read for the
 * structure of their tables.
 */
const TEST_CMS = 'cms_community_pages_test';
const CMS_COMMUNITY_DATABASE = 'community_pages_test';

// ------------------------------------------- start of every request of the server
if (PHP_SAPI === 'cli-server') {
    require_once dirname(__DIR__) . '/cms/db.php';
    cms_get_db()->exec('USE ' . TEST_CMS);
    if (isset($_COOKIE['who'])) {
        session_start();
        $_SESSION = ['admin_id' => (int)$_COOKIE['who'], 'csrf_token' => 'right'];
    }
    return;
}
if (PHP_SAPI !== 'cli') exit;

$web = str_replace('\\', '/', dirname(__DIR__));
$server = null;
$failures = 0;
require_once "$web/cms/db.php";
require_once "$web/community/include/manage/load.php";
require_once "$web/cms/community_pages.php";
$db = cms_get_db();
$live = $db->query('SELECT DATABASE()')->fetchColumn();
register_shutdown_function(function () use ($db) {
    global $failures, $server;
    if ($server) {
        proc_terminate($server);
        proc_close($server);
    }
    $db->exec('DROP DATABASE IF EXISTS ' . TEST_CMS);
    $db->exec('DROP DATABASE IF EXISTS ' . CMS_COMMUNITY_DATABASE);
    if ($failures) register_shutdown_function(fn() => exit(1));   // after the copy is removed
});
require_once __DIR__ . '/admin_site_copy.php';

function check(string $name, bool $ok): void
{
    global $failures;
    if (!$ok) $failures++;
    echo ($ok ? 'ok   ' : 'FAIL ') . $name . "\n";
}
/** [status, body, Location]. $who: id of the administrator, 0 logged out. */
function request(string $page, int $who, ?array $post = null, bool $script = true): array
{
    $curl = curl_init("http://127.0.0.1:8096/cms/admin/$page");
    curl_setopt_array($curl, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 60, CURLOPT_COOKIE => $who ? "who=$who" : '', CURLOPT_HTTPHEADER => $script ? ['X-Requested-With: XMLHttpRequest'] : []]
        + ($post === null ? [] : [CURLOPT_POSTFIELDS => http_build_query($post)]));
    $body = (string)curl_exec($curl);
    return [curl_getinfo($curl, CURLINFO_HTTP_CODE), $body, (string)curl_getinfo($curl, CURLINFO_REDIRECT_URL)];
}
/** Sends a change with the token: '' when it worked, else the status and message. */
function send(string $page, int $who, array $post): string
{
    [$status, $body] = request($page, $who, $post + ['csrf_token' => 'right']);
    $answer = json_decode($body, true);
    return $status === 200 && ($answer['ok'] ?? false) === true ? '' : $status . ' ' . ($answer['message'] ?? 'no JSON');
}
/** What a page sends to its script. */
function answer(string $page, int $who): array
{
    return json_decode(request($page, $who)[1], true) ?: [];
}
function one(string $sql): mixed
{
    global $community;
    return $community->query($sql)->fetchColumn();
}
function state(bool $log = true): string
{
    global $community, $db;
    $rows = [$db->query('SELECT * FROM admin_users')->fetchAll(PDO::FETCH_NUM)];
    foreach (['userregistry', 'friends_registry', 'community_profile', 'community_administrators', 'community_member_restrictions', 'community_violation_reports', 'community_hidden_content',
        'friends_groups', 'friends_group_members', 'community_profile_comments', 'community_group_announcements', 'community_group_events', 'community_themes', 'community_admin_widgets', 'community_maintenance_schedule', 'community_game_group_art', 'community_game_group_avatars', ...($log ? ['community_admin_log'] : [])] as $table) {
        $rows[] = $community->query("SELECT * FROM $table")->fetchAll(PDO::FETCH_NUM);
    }
    $rows[] = $community->query('SELECT SettingKey, SettingValue FROM community_site_settings ORDER BY 1')->fetchAll(PDO::FETCH_NUM);
    return md5(serialize($rows));
}

// -------------------------------------------------------------------- preparation
foreach ([TEST_CMS, CMS_COMMUNITY_DATABASE] as $name) {
    $db->exec("DROP DATABASE IF EXISTS $name");
    $db->exec("CREATE DATABASE $name CHARACTER SET utf8mb4");
}
foreach (['admin_users', 'admin_roles', 'admin_logs', 'admin_tokens', 'settings', 'notifications', 'error_logs', 'plugin_settings', 'plugin_migrations', 'sidebar_section_types', 'sidebar_section_type_fields', 'theme_settings'] as $table) {
    if ($db->query("SHOW TABLES LIKE '$table'")->fetch()) $db->exec('CREATE TABLE ' . TEST_CMS . ".$table LIKE `$live`.$table");
}
foreach (['userregistry', 'friends_registry', 'community_profile', 'community_site_settings', 'community_administrators', 'community_admin_log', 'community_profile_comments', 'friends_friendslist',
    'friends_group_members', 'friends_groups', 'friends_play_history', 'steamapplications', 'community_group_announcements', 'community_group_events',
    'community_group_comments', 'community_file_comments', 'community_discussion_topics', 'community_discussion_posts', 'ucmscreenshots', 'community_videos', 'ucmpublishedfiles', 'community_shared_items', 'community_blotter_events',
    'community_game_group_avatars', 'community_game_group_art', 'chatrooms_registry', 'community_themes', 'community_collection_items', 'community_file_votes', 'community_file_favorites'] as $table) {
    $db->exec('CREATE TABLE ' . CMS_COMMUNITY_DATABASE . ".$table LIKE stmserver.$table");
}
$db->exec('USE ' . TEST_CMS);
$cfg = include "$web/cms/config.php";
$community = new PDO('mysql:host=' . cms_db_host($cfg['host'] ?? '127.0.0.1') . ";port=$cfg[port];dbname=" . CMS_COMMUNITY_DATABASE . ';charset=utf8mb4', $cfg['user'], $cfg['pass'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$community->exec("SET SESSION sql_mode = ''");
ManageEnsureSchema($community);

require_once "$web/sql/install_admin_nav_links.php";
$nav = json_encode(cms_admin_nav_add_missing([['file' => 'index.php', 'label' => 'Dashboard', 'visible' => 1]]));
$db->prepare("INSERT INTO settings (`key`, value) VALUES ('admin_theme', 'v2'), ('root_path', '/'), ('nav_items', ?), ('theme', '2004'), ('admin_translations_de', ?)")
    ->execute([$nav, json_encode(['Members' => 'Mitglieder', 'Muted' => 'Stumm', 'Members: %s' => '100% von %s', 'This member is not a moderator.' => 'Kein Moderator.'])]);
// One administrator for every permission: 11 to 18, in the order of the list.
$admins = [1 => 'all', 2 => 'manage_news', 3 => 'community_moderators,manage_admins', 4 => 'all', 5 => 'all', 6 => 'community_groups,manage_admins', 7 => 'community_members,community_ip_log'];
foreach (array_keys(CMS_COMMUNITY_PERMISSIONS) as $i => $permission) $admins[11 + $i] = $permission;
[$moderate, $members, $ban, , $looks, $settings, $moderators, $ip] = range(11, 18);
$add = $db->prepare("INSERT INTO admin_users (id, username, permissions, password, language) VALUES (?, ?, ?, 'x', ?)");
foreach ($admins as $id => $permissions) $add->execute([$id, "commtest_admin$id", $permissions, $id === 4 ? 'de' : 'en']);
$db->exec('UPDATE admin_users SET steam_account_id = 103 WHERE id = 5');

$script = '<script>alert(1)</script>';
foreach ([100 => 'alice', 101 => 'bob', 102 => 'carol', 103 => 'dave', 200 => 'mod', 201 => 'owner', 202 => 'boss', 203 => 'oldboss'] as $id => $name) {
    $community->exec("INSERT INTO userregistry (UniqueID, UniqueUserName, AccountEmailAddress, ipaddress, AccountCreationTime) VALUES ($id, 'commtest_$name', '$name@example.test', '192.0.2.$id', '01/02/2009 03:04:05')");
    $community->exec("INSERT INTO friends_registry (accountID, nickname) VALUES ($id, 'Nick $name')");
    $community->exec("INSERT INTO community_profile (friendRegistryID, profile_url, headLine, country) VALUES ($id, 'commtest$id', 'Hello', 'DE')");
}
$community->prepare('UPDATE friends_registry SET nickname = ? WHERE accountID = 103')->execute([$script]);
$community->exec('INSERT INTO community_administrators (UserID, Role, IsActive) VALUES (200, 3, 1), (201, 1, 1), (202, 2, 1), (203, 2, 0)');
for ($i = 1000; $i < 1300; $i++) $community->exec("INSERT INTO userregistry (UniqueID, UniqueUserName) VALUES ($i, 'commtest_page$i')");

$site = admin_site_copy($web);
copy(__FILE__, "$site/tests/CommunityPagesTest.php");
// The shared functions as well: they store pictures beside themselves.
admin_site_copy_folder("$web/community/include/manage", "$site/community/include/manage");
mkdir("$site/community/assets/ugc/avatars/aa", 0777, true);
foreach (['', '_medium', '_full'] as $size) file_put_contents("$site/community/assets/ugc/avatars/aa/" . str_repeat('a', 40) . "$size.jpg", 'x');
foreach (['countries', 'era', 'item_activity', 'member_text', 'site_settings', 'later_columns'] as $name) copy("$web/community/include/$name.php", "$site/community/include/$name.php");
foreach (['skin_2007', 'skin_1', 'skin_2011'] as $theme) {
    mkdir("$site/community/assets/community/public/css/$theme", 0777, true);
    file_put_contents("$site/community/assets/community/public/css/$theme/global.css", 'x');
}
$server = proc_open([PHP_BINARY, '-d', "auto_prepend_file=$site/tests/CommunityPagesTest.php", '-S', '127.0.0.1:8096', '-t', $site], [['file', 'NUL', 'r'], ['file', 'NUL', 'w'], ['file', 'NUL', 'w']], $pipes);
for ($i = 0; $i < 50 && !@fsockopen('127.0.0.1', 8096); $i++) usleep(100000);

const DASHBOARD = 'community_dashboard.php';
const MEMBERS = 'community_members.php';
const MODERATORS = 'community_moderators.php';
const GROUPS = 'community_groups.php';
const REPORTS = 'community_reports.php';
const CONTENT = 'community_content.php';
const LOG = 'community_log.php';
const APPEARANCE = 'community_appearance.php';
const WIDGETS = 'community_widgets.php';
const SETTINGS = 'community_settings.php';
const ADDRESSES = SETTINGS . '?view=addresses';

// ------------------------------------------------------------------- who may open
foreach ([DASHBOARD, MEMBERS, MODERATORS, GROUPS, REPORTS, CONTENT, LOG, APPEARANCE, WIDGETS, SETTINGS] as $page) {
    [$status, , $to] = request($page, 0, null, false);
    check("$page: logged out goes to the login", $status === 302 && str_contains($to, 'login.php'));
    check("$page: a script gets a message", request($page, 0) [0] === 403 && str_contains(request($page, 0)[1], 'Please log in again.'));
    $wrong = [];
    foreach ($admins as $id => $permissions) {
        [$status, $body] = request($page, $id, null, false);
        $may = $permissions === 'all' || array_intersect(explode(',', $permissions), CMS_COMMUNITY_PAGES[$page][2]);
        if ($may ? $status !== 200 || !str_contains($body, '</html>') : $status !== 403 || !str_contains($body, 'Access denied.')) $wrong[] = "$permissions $status";
        if (preg_match('/(Warning|Notice|Fatal error|Deprecated)<\/b>|SQLSTATE/', $body)) $wrong[] = "$permissions: a PHP message";
    }
    check("$page opens for its permissions only" . ($wrong ? ': ' . implode(', ', $wrong) : ''), !$wrong);
}

/** Groups, content, reports and log entries for the pages about them, always the same. */
function content_of_the_test(): void
{
    global $community, $script;
    foreach (['community_violation_reports', 'community_hidden_content', 'friends_groups', 'friends_group_members', 'community_profile_comments', 'community_group_announcements', 'community_group_events', 'community_member_restrictions', 'community_admin_log'] as $table) {
        $community->exec("DELETE FROM $table");
    }
    $community->exec("INSERT INTO friends_groups (UniqueID, name, abbreviated_name, url, owner_accountID, is_public, is_official, headLine, summary) VALUES (1, 'commtest One', 'one', 'commtest_one', 100, 1, 0, 'Head', 'Sum'), (2, 'commtest Game', 'two', 'commtest_two', NULL, 1, 1, '', ''), (3, 'commtest Staff', 'three', 'commtest_three', 200, 0, 0, '', '')");
    $community->exec('INSERT INTO friends_group_members (GroupID, friendRegistryID, relation) VALUES (1, 100, 1), (1, 101, 3), (1, 102, 4), (1, 103, 1)');
    $comment = $community->prepare("INSERT INTO community_profile_comments (UniqueID, UserID, ProfileID, Comment, Date) VALUES (?, ?, (SELECT UniqueID FROM community_profile WHERE friendRegistryID = ?), ?, '2009-03-04 05:06:07')");
    foreach ([[1, 100, 101, $script . str_repeat(' long', 100) . ' end of it'], [2, 101, 100, 'second'], [3, 200, 100, 'by the moderator'], [4, 100, 101, 'hidden one']] as $row) $comment->execute($row);
    $community->exec("INSERT INTO community_hidden_content (ContentType, ContentID, Reason, ActorType, ActorID) VALUES ('profile_comment', 4, 'was spam', 'cms', 1)");
    $community->exec("INSERT INTO community_group_events (UniqueID, GroupID, EventName, Description, CreatedBy, CreatedAt) VALUES (1, 1, 'commtest party', 'come', 101, NOW())");
    $community->exec("INSERT INTO community_group_announcements (UniqueID, GroupID, Title, Description, PostedBy, PublishDateTime) VALUES (1, 1, 'commtest news', 'text', 100, NOW())");
    $report = $community->prepare('INSERT INTO community_violation_reports (UniqueID, pageTypeReported, typeID, reportingUserID, violationType, problemDescription) VALUES (?, ?, ?, ?, 3, ?)');
    foreach ([[1, 'Event', '1', '76561197960265928', "rude $script"], [2, 'Player', '76561197960265930', null, 'insults'], [3, 'Group', '3', null, 'staff'], [4, 'Event', '99', null, 'gone'], [5, 'Group', '1', null, 'name']] as $row) $report->execute($row);
    $community->exec("INSERT INTO community_admin_log (UniqueID, ActorType, AdminUserID, CmsAdminID, ActionType, TargetType, TargetID, Details, Reason, IPAddress) VALUES
        (1, 'cms', 0, 1, 'content_hide', 'profile_comment', '4', 'Author: 100', 'was spam', '192.0.2.201'), (2, 'steam', 200, NULL, 'user_edit', 'user', '101', 'Changed: city', '=1+1', '192.0.2.202'), (3, 'cms', 0, 1, 'group_edit', 'group', '1', 'Changed: name', NULL, '192.0.2.201')");
}

/** Themes, widgets, maintenance, pictures, settings and addresses for the pages about them, always the same. */
function site_of_the_test(): void
{
    global $community, $script;
    foreach (['community_themes', 'community_admin_widgets', 'community_maintenance_schedule', 'community_game_group_art', 'community_game_group_avatars', 'community_site_settings', 'community_ip_log'] as $table) $community->exec("DELETE FROM $table");
    $community->exec("INSERT INTO community_themes (ThemeName, DirectoryName, Description, IsActive) VALUES ('commtest 2007', 'skin_2007', 'old', 1), ('commtest 2008', 'skin_1', '', 0), ('commtest gone', 'skin_gone', '', 0)");
    $community->prepare("INSERT INTO community_admin_widgets (UniqueID, WidgetKey, WidgetTitle, WidgetType, WidgetQuery, SortOrder) VALUES (1, 'groups_total', ?, 'counter', NULL, 0), (2, 'pending_reports', 'commtest open', 'counter', NULL, 1), (3, 'typed', 'commtest typed', 'counter', 'DELETE FROM friends_groups', 2)")->execute([$script]);
    $community->exec("INSERT INTO community_maintenance_schedule (UniqueID, StartDateTime, EndDateTime, Reason, CreatedBy) VALUES (1, NOW() + INTERVAL 1 DAY, NOW() + INTERVAL 2 DAY, 'commtest disks', 0), (2, '2009-01-01', '2009-01-02', '', 0), (3, '2009-01-01', NULL, '', 1)");
    foreach (['art' => 'ImageHash', 'avatars' => 'AvatarHash'] as $table => $column) $community->exec("INSERT INTO community_game_group_$table (UniqueID, GroupID, $column, SortOrder) VALUES (1, 2, '" . str_repeat('a', 40) . "', 0), (2, 2, '" . str_repeat('b', 40) . "', 1), (3, 2, '" . str_repeat('c', 40) . "', 2)");
    $community->exec("INSERT INTO community_site_settings (SettingKey, SettingValue, SettingType, Category) VALUES ('active_theme', 'skin_2007', 'string', 'in use'), ('disable_auto_login', '1', 'string', 'in use'), ('theme_follow_blob', '0', 'string', 'theme'), ('maintenance_mode', '0', 'string', 'general')");
    $community->exec("INSERT INTO community_ip_log (UserID, IPAddress, Action, UserAgent) VALUES (100, '192.0.2.100', 'client_login', 'commtest browser'), (101, '192.0.2.101', 'browser_login', '')");
}

// ---------------------------------------------------------------- forged requests
$changes = [
    MEMBERS => [
        ['action' => 'edit', 'id' => 100, 'fields' => ['headLine' => 'x']], ['action' => 'restrict', 'id' => 100, 'kind' => 'mute', 'days' => 1, 'reason' => 'x'],
        ['action' => 'lift', 'restriction' => 1], ['action' => 'state', 'id' => 100, 'state' => 'lock'],
        ['action' => 'steam_ban', 'id' => 100, 'confirmed' => 1], ['action' => 'steam_unban', 'id' => 102],
    ],
    MODERATORS => [
        ['action' => 'search', 'q' => 'alice'], ['action' => 'appoint', 'id' => 100], ['action' => 'dismiss', 'id' => 200],
        ['action' => 'replace', 'id' => 202, 'confirmed' => 1], ['action' => 'link', 'id' => 202, 'admin' => 2],
    ],
    GROUPS => [
        ['action' => 'edit', 'id' => 1, 'fields' => ['headLine' => 'x']], ['action' => 'state', 'id' => 1, 'state' => 'lock'], ['action' => 'hide', 'id' => 1], ['action' => 'restore', 'id' => 1],
        ['action' => 'member', 'id' => 1, 'account' => 101, 'change' => 'promote'], ['action' => 'create', 'fields' => ['name' => 'commtest new']], ['action' => 'official', 'id' => 1, 'game_appid' => '70'], ['action' => 'unofficial', 'id' => 2],
        ['action' => 'picture', 'kind' => 'avatar', 'id' => 1, 'hash' => str_repeat('a', 40)], ['action' => 'delete', 'id' => 1, 'confirmed' => 1],
    ],
    REPORTS => [
        ['action' => 'hide', 'id' => 1], ['action' => 'mute', 'id' => 2, 'days' => 2], ['action' => 'suspend', 'id' => 2, 'days' => 2], ['action' => 'dismiss', 'id' => 1], ['action' => 'review', 'id' => 1],
        ['action' => 'bulk_hide', 'ids' => '1,5'], ['action' => 'bulk_dismiss', 'ids' => '1,2'],
    ],
    CONTENT => [
        ['action' => 'hide', 'type' => 'profile_comment', 'id' => 2], ['action' => 'restore', 'type' => 'profile_comment', 'id' => 4], ['action' => 'delete', 'type' => 'profile_comment', 'id' => 2, 'confirmed' => 1],
        ['action' => 'pictures', 'id' => 77], ['action' => 'bulk_hide', 'type' => 'profile_comment', 'ids' => '1,2'],
    ],
    LOG => [['action' => 'undo', 'id' => 1]],
    APPEARANCE => [
        ['action' => 'setting', 'key' => 'theme2007_show_new_stat', 'value' => '0'], ['action' => 'look', 'fields' => ['theme_follow_blob' => '1']], ['action' => 'register', 'name' => 'commtest new', 'directory' => 'skin_2011'],
        ['action' => 'upload', 'kind' => 'avatar', 'id' => 2], ['action' => 'order', 'kind' => 'avatar', 'id' => 2, 'ids' => '3,1,2'], ['action' => 'delete', 'kind' => 'avatar', 'id' => 1, 'confirmed' => 1],
    ],
    WIDGETS => [['action' => 'add', 'key' => 'members_total'], ['action' => 'hide', 'id' => 1], ['action' => 'order', 'ids' => '3,1,2'], ['action' => 'delete', 'id' => 2]],
    SETTINGS => [
        ['action' => 'setting', 'key' => 'moderator_max_days', 'value' => '14'], ['action' => 'maintenance', 'value' => '1', 'confirmed' => 1], ['action' => 'schedule', 'start' => '2030-01-01T10:00', 'end' => '2030-01-01T11:00', 'confirmed' => 1], ['action' => 'cancel', 'id' => 1],
    ],
];
$community->exec('DROP TABLE IF EXISTS community_ip_log');
$community->exec('CREATE TABLE community_ip_log LIKE stmserver.community_ip_log');
site_of_the_test();
content_of_the_test();
$community->exec('UPDATE userregistry SET Banned = 1 WHERE UniqueID = 102');
$community->exec("INSERT INTO community_member_restrictions (RestrictionID, AccountID, Kind, Reason, EndsAt, ActorType, ActorID) VALUES (1, 101, 'mute', 'first', NOW() + INTERVAL 2 DAY, 'cms', 1)");
$before = state();
foreach ($changes as $page => $list) {
    $wrong = [];
    foreach ($list as $post) {
        foreach ([[], ['csrf_token' => 'wrong'], ['csrf_token' => ['right']]] as $token) {
            [$status, $body] = request($page, 1, $post + $token);
            if ($status !== 403 || !str_contains($body, 'out of date') || str_contains($body, 'commtest')) $wrong[] = $post['action'];
        }
        if (request($page . '?' . http_build_query($post + ['csrf_token' => 'right']), 1)[0] !== 200) $wrong[] = "$post[action] by GET";
        if (request($page, 0, $post + ['csrf_token' => 'right'])[0] !== 403) $wrong[] = "$post[action] logged out";
        if (request($page, 2, $post + ['csrf_token' => 'right'])[0] !== 403) $wrong[] = "$post[action] without permission";
    }
    check("$page: no change without the token, by GET, logged out or without permission" . ($wrong ? ': not ' . implode(', ', array_unique($wrong)) : ''), !$wrong);
}
check('and nothing was changed', state() === $before);

// Each permission alone: what is not offered is refused as well.
$allowed = [$moderate => ['restrict'], $members => ['edit', 'restrict', 'lift', 'state'], $ban => ['steam_ban', 'steam_unban']];
foreach ($allowed as $who => $actions) {
    $wrong = [];
    foreach ($changes[MEMBERS] as $post) {
        $before = state(false);
        $sent = send(MEMBERS, $who, $post);
        if (in_array($post['action'], $actions, true) ? $sent !== '' : $sent === '' || $before !== state(false)) $wrong[] = "$post[action] $sent";
    }
    check("$admins[$who] can " . implode(', ', $actions) . ' and nothing else' . ($wrong ? ': ' . implode('; ', $wrong) : ''), !$wrong);
    $community->exec('DELETE FROM community_member_restrictions WHERE RestrictionID > 1');
    $community->exec('UPDATE community_member_restrictions SET LiftedAt = NULL');
    $community->exec('UPDATE userregistry SET Banned = UniqueID = 102');
    $community->exec("UPDATE community_profile SET is_locked = 0, headLine = 'Hello'");
}

$community->exec('DELETE FROM community_member_restrictions');
foreach ([
    [GROUPS, 5, ['edit', 'state', 'hide', 'restore', 'member', 'create', 'official', 'unofficial', 'picture', 'delete']], [GROUPS, 14, ['edit', 'state', 'member', 'picture', 'delete']], [GROUPS, $moderate, ['hide']], [GROUPS, $members, ['hide', 'restore']],
    [REPORTS, $moderate, ['hide', 'mute', 'suspend', 'dismiss', 'review', 'bulk_hide', 'bulk_dismiss']], [REPORTS, $members, ['hide', 'mute', 'suspend', 'dismiss', 'review', 'bulk_hide', 'bulk_dismiss']],
    [CONTENT, $moderate, ['hide', 'bulk_hide']], [CONTENT, $members, ['hide', 'restore', 'delete', 'pictures', 'bulk_hide']], [LOG, $members, ['undo']], [LOG, $moderators, []],
    [APPEARANCE, $looks, ['setting', 'look', 'register', 'order', 'delete']], [WIDGETS, $looks, ['add', 'hide', 'order', 'delete']], [SETTINGS, $settings, ['setting', 'maintenance', 'schedule', 'cancel']], [SETTINGS, $ip, []],
] as [$page, $who, $actions]) {
    $wrong = [];
    foreach ($changes[$page] as $post) {
        content_of_the_test();
        if (in_array($page, [APPEARANCE, WIDGETS, SETTINGS], true)) site_of_the_test();
        if ($page === GROUPS && $post['action'] === 'restore') $community->exec("INSERT INTO community_hidden_content (ContentType, ContentID, ActorType, ActorID) VALUES ('group', 1, 'cms', 1)");
        $before = state(false);
        $sent = send($page, $who, $post + ['reason' => 'r']);
        $works = $sent === '' && ($post['action'] === 'pictures' || $before !== state(false));
        if (in_array($post['action'], $actions, true) ? !$works : $sent === '' || $before !== state(false)) $wrong[] = "$post[action] $sent";
    }
    check("$page: $admins[$who] can " . (implode(', ', $actions) ?: 'read') . ' and nothing else' . ($wrong ? ': ' . implode('; ', $wrong) : ''), !$wrong);
}
foreach (['community_member_restrictions', 'community_admin_log', 'community_violation_reports', 'community_hidden_content', 'friends_groups', 'friends_group_members', 'community_profile_comments', 'community_group_announcements', 'community_group_events'] as $table) $community->exec("DELETE FROM $table");
$community->exec("INSERT INTO community_member_restrictions (RestrictionID, AccountID, Kind, Reason, EndsAt, ActorType, ActorID) VALUES (1, 101, 'mute', 'first', NOW() + INTERVAL 2 DAY, 'cms', 1)");

// ----------------------------------------------------------------------- members
/** The list of members, searched as the script does it: by POST, see adminTable(). */
$listed = fn(array $filters, int $who = 1, array $more = []): array => json_decode(request(MEMBERS, $who, $more + ['action' => 'list', 'ajax' => 1, 'page' => 1, 'filters' => $filters, 'csrf_token' => 'right'])[1], true) ?: [];
$list = answer(MEMBERS . '?ajax=1', 1);
check('the list has pages of 25', substr_count($list['tbody'], '<tr>') === 25 && $list['page'] === 1 && $list['total'] === 'Members: 308' && str_contains($list['pagination'], '... '));
check('a page after the last is the last', answer(MEMBERS . '?ajax=1&page=99', 1)['page'] === 13);
check('names are escaped', str_contains($list['tbody'], '&lt;script&gt;alert') && !str_contains($list['tbody'], $script));
check('states are shown', str_contains($list['tbody'], 'Muted') && str_contains($list['tbody'], 'Banned from Steam'));
foreach ([['name', 'alice', 'commtest_alice'], ['id', 'STEAM_0:0:101', 'commtest_bob'], ['id', '76561197960265928', 'commtest_alice'], ['email', 'bob@', 'commtest_bob'], ['ip', '192.0.2.100', 'commtest_alice']] as [$by, $q, $found]) {
    $rows = $listed(['by' => $by, 'q' => $q])['tbody'];
    check("search by $by: $q", substr_count($rows, '<tr>') === 1 && str_contains($rows, $found));
    $open = request(MEMBERS . '?' . http_build_query(['by' => $by, 'q' => $q]), 1, null, false)[1];
    $private = in_array($by, ['email', 'ip'], true);
    check('  in the address of the page ' . ($private ? 'it is ignored, and in no link' : 'it works, for links'), str_contains($open, 'Members: ' . ($private ? '308' : '1') . '<') && (!$private || !str_contains($open, "q=" . rawurlencode($q)) && !str_contains($open, 'value="' . $q . '"')));
}
$pages = $listed(['by' => 'email', 'q' => '@'], 1, ['page' => 2]);
check('search by email: paging works, and its links do not hold the search', $pages['total'] === 'Members: 8' && !str_contains($pages['pagination'], '%40'));
$pages = $listed(['by' => 'name', 'q' => 'commtest_page'], 1, ['page' => 2]);
$plain = fn(array $post): string => request(MEMBERS, 1, $post + ['action' => 'list', 'csrf_token' => 'right'], false)[1];
$community->exec("UPDATE userregistry SET AccountEmailAddress = 'x@pages.test' WHERE UniqueID >= 1000");
$first = $plain(['filters' => ['by' => 'email', 'q' => '@pages.test']]);
$second = $plain(['filters' => ['by' => 'email', 'q' => '@pages.test'], 'page' => 2]);
check('without scripts: the pages of a search by email are buttons of its form, and keep the search', preg_match('/<button type="submit" form="search-form" name="page" value="2" data-page="2">/', $first) === 1 && !str_contains($first, 'href="?page') && str_contains($second, '<strong>2</strong>') && str_contains($second, 'Members: 300<') && str_contains($second, 'value="@pages.test"'));
$community->exec("UPDATE userregistry SET AccountEmailAddress = NULL WHERE UniqueID >= 1000");
check('search by name: the second page', $pages['page'] === 2 && $pages['total'] === 'Members: 300' && str_contains($pages['pagination'], 'q=commtest_page'));
check('a name that is an address is not taken from the address of the page', str_contains(request(MEMBERS . '?by=name&q=alice%40example.test', 1, null, false)[1], 'Members: 308<'));
check('the search needs the token', request(MEMBERS, 1, ['action' => 'list', 'ajax' => 1, 'filters' => ['by' => 'ip', 'q' => '192.0.2.100']])[0] === 403);
check('a search that is not possible says why', str_contains(answer(MEMBERS . '?ajax=1&by=id&q=x', 1)['tbody'], 'must be a number') && str_contains(answer(MEMBERS . '?ajax=1&q=nobodyhere', 1)['tbody'], 'No member found.'));

foreach ([1 => [true, true], $moderate => [false, false], $members => [true, false], $ban => [false, false]] as $who => [$email, $address]) {
    $all = request(MEMBERS, $who, null, false)[1] . request(MEMBERS . '?ajax=1', $who)[1] . request(MEMBERS . '?ajax=1&member=100', $who)[1];
    check("$admins[$who] sees " . ($email ? '' : 'no ') . 'email and ' . ($address ? '' : 'no ') . 'IP addresses', str_contains($all, '@example.test') === $email && str_contains($all, '192.0.2.') === $address
        && str_contains($all, 'value="email"') === $email && str_contains($all, 'value="ip"') === $address);
    if (!$email) check('  nor by searching for one', substr_count($listed(['by' => 'email', 'q' => 'alice@'], $who)['tbody'], 'commtest_alice') === 0);
}
$member = answer(MEMBERS . '?ajax=1&member=101', 1);
check('details: who set a restriction, reason and history', str_contains($member['details'], 'first') && str_contains($member['details'], 'commtest_admin1 (CMS)') && str_contains($member['details'], 'STEAM_0:0:101'));
$offers = fn(string $page, int $who): array => array_values(array_filter(['editBtn', 'restrictBtn', '"lock"', '"close"', '"steam_ban"', '"lift"'], fn(string $button): bool => str_contains(html_entity_decode(answer($page, $who)['details']), $button)));
check('details: everything is offered to "all"', $offers(MEMBERS . '?ajax=1&member=101', 1) === ['editBtn', 'restrictBtn', '"lock"', '"close"', '"steam_ban"', '"lift"']);
check('details: only what is possible is offered to others', $offers(MEMBERS . '?ajax=1&member=101', $moderate) === ['restrictBtn'] && answer(MEMBERS . '?ajax=1&member=101', $moderate)['kinds'] === ['suspend']
    && $offers(MEMBERS . '?ajax=1&member=101', $members) === ['editBtn', 'restrictBtn', '"lock"', '"close"', '"lift"'] && $offers(MEMBERS . '?ajax=1&member=101', $ban) === ['"steam_ban"']);
$staff = answer(MEMBERS . '?ajax=1&member=200', $moderate);
check('details: a moderator is out of reach for them, with the reason', $offers(MEMBERS . '?ajax=1&member=200', $moderate) === [] && str_contains($staff['details'], 'administrator or moderator') && $staff['fields'] === '');
check('the ban has its warning', str_contains(html_entity_decode($member['details']), 'This person will not be able to log in to Steam at all.'));
[$status, $body] = request(MEMBERS . '?ajax=1&member=5555', 1);
check('an unknown member', $status === 400 && str_contains($body, 'no member with this ID'));

check('edit', send(MEMBERS, 1, ['action' => 'edit', 'id' => 100, 'fields' => ['headLine' => 'New', 'nickname' => 'Nick anna']]) === '' && one('SELECT headLine FROM community_profile WHERE friendRegistryID = 100') === 'New'
    && one('SELECT nickname FROM friends_registry WHERE accountID = 100') === 'Nick anna');
check('edit: only known fields', str_contains(send(MEMBERS, 1, ['action' => 'edit', 'id' => 100, 'fields' => ['avatarID' => 'x']]), 'cannot be changed here') && str_contains(send(MEMBERS, 1, ['action' => 'edit', 'id' => 100]), 'Nothing to change'));
check('mute with reason and end', send(MEMBERS, 1, ['action' => 'restrict', 'id' => 100, 'kind' => 'mute', 'days' => 3, 'reason' => 'spam']) === ''
    && one("SELECT CONCAT(Kind, Reason, TIMESTAMPDIFF(DAY, StartsAt, EndsAt), ActorType, ActorID) FROM community_member_restrictions WHERE AccountID = 100 AND LiftedAt IS NULL") === 'mutespam3cms1');
check('without days or "no end" nothing happens', str_contains(send(MEMBERS, 1, ['action' => 'restrict', 'id' => 100, 'kind' => 'suspend', 'reason' => 'x']), 'number of days') && str_contains(send(MEMBERS, 1, ['action' => 'restrict', 'id' => 100, 'kind' => 'suspend', 'days' => '-3']), 'number of days')
    && one("SELECT COUNT(*) FROM community_member_restrictions WHERE Kind = 'suspend'") == 0);
check('suspend without an end', send(MEMBERS, 1, ['action' => 'restrict', 'id' => 100, 'kind' => 'suspend', 'days' => 5, 'no_end' => 1, 'reason' => 'x']) === '' && one("SELECT EndsAt FROM community_member_restrictions WHERE Kind = 'suspend' AND AccountID = 100") === null);
check('a limited administrator: at most 30 days, never without an end', str_contains(send(MEMBERS, $moderate, ['action' => 'restrict', 'id' => 103, 'kind' => 'mute', 'days' => 31]), 'at most 30 days') && str_contains(send(MEMBERS, $moderate, ['action' => 'restrict', 'id' => 103, 'kind' => 'mute', 'no_end' => 1]), 'end date')
    && answer(MEMBERS . '?ajax=1&member=103', $moderate)['max_days'] === 30);
$id = (int)one("SELECT RestrictionID FROM community_member_restrictions WHERE Kind = 'suspend' AND AccountID = 100");
check('lift, once', send(MEMBERS, 1, ['action' => 'lift', 'restriction' => $id, 'reason' => 'sorry']) === '' && str_contains(send(MEMBERS, 1, ['action' => 'lift', 'restriction' => $id]), 'already been lifted') && str_contains(answer(MEMBERS . '?ajax=1&member=100', 1)['details'], 'sorry'));
foreach (['lock' => 'is_locked = 1', 'unlock' => 'is_locked = 0', 'close' => "is_closed = 1 AND closed_reason = 'why'", 'reopen' => 'is_closed = 0'] as $state => $is) {
    check("profile: $state", send(MEMBERS, 1, ['action' => 'state', 'id' => 100, 'state' => $state, 'reason' => 'why']) === '' && one("SELECT COUNT(*) FROM community_profile WHERE friendRegistryID = 100 AND $is") == 1);
}
check('Steam ban: not without its confirmation', str_contains(send(MEMBERS, 1, ['action' => 'steam_ban', 'id' => 100]), 'This person will not be able to log in to Steam at all.') && one('SELECT Banned FROM userregistry WHERE UniqueID = 100') == 0);
check('a stored value that is no choice says so', str_contains(answer(MEMBERS . '?ajax=1&member=100', 1)['fields'], '>Not set</option>') && !str_contains(answer(MEMBERS . '?ajax=1&member=100', 1)['fields'], '></option>'));
check('the name opens the details like the button', substr_count(answer(MEMBERS . '?ajax=1&q=alice', 1)['tbody'], 'class="openBtn') === 2 && str_contains(answer(MEMBERS . '?ajax=1&q=page1000', 1)['tbody'], 'No nickname</a>'));
$zone = 'UTC' . ManageServerZone($community);
check('the pages name their time zone', !array_filter([DASHBOARD, MEMBERS, MODERATORS], fn(string $page): bool => !str_contains(request($page, 1, null, false)[1], $zone)) && str_contains(answer(MEMBERS . '?ajax=1&member=100', 1)['details'], $zone));
check('Steam ban, and lifted', send(MEMBERS, 1, ['action' => 'steam_ban', 'id' => 100, 'confirmed' => 1]) === '' && one('SELECT Banned FROM userregistry WHERE UniqueID = 100') == 1 && send(MEMBERS, 1, ['action' => 'steam_unban', 'id' => 100]) === '' && one('SELECT Banned FROM userregistry WHERE UniqueID = 100') == 0);
check('an unknown action', str_contains(send(MEMBERS, 1, ['action' => 'delete', 'id' => 100]), 'Unknown action.'));

// -------------------------------------------------------------------- moderators
$list = answer(MODERATORS . '?ajax=1', 3);
check('moderators and former administrators apart', str_contains($list['tbody'], 'commtest_mod') && !str_contains($list['tbody'], 'boss') && str_contains($list['former'], 'commtest_owner') && str_contains($list['former'], 'commtest_boss')
    && str_contains($list['former'], 'commtest_oldboss') && !str_contains($list['former'], 'commtest_mod<'));
check('a CMS account is only linked with manage_admins', str_contains($list['former'], 'linkBtn') && !str_contains(answer(MODERATORS . '?ajax=1', $moderators)['former'], 'linkBtn') && answer(MODERATORS . '?ajax=1', $moderators)['admins'] === ''
    && !str_contains(request(MODERATORS, $moderators, null, false)[1], 'linkPopup"') && str_contains(send(MODERATORS, $moderators, ['action' => 'link', 'id' => 202, 'admin' => 2]), 'not allowed'));
check('and only accounts that one may change', !str_contains($list['admins'], 'commtest_admin1<') && !str_contains($list['admins'], 'commtest_admin2<') && str_contains($list['admins'], 'commtest_admin3<') && str_contains(answer(MODERATORS . '?ajax=1', 1)['admins'], 'commtest_admin2<')
    && str_contains(send(MODERATORS, 3, ['action' => 'link', 'id' => 202, 'admin' => 1]), 'permissions that you do not have'));
$rights = fn(): string => serialize($db->query('SELECT id, permissions, role_id FROM admin_users ORDER BY id')->fetchAll(PDO::FETCH_NUM));
$before = $rights();
check('link', send(MODERATORS, 1, ['action' => 'link', 'id' => 202, 'admin' => 2]) === '' && $db->query('SELECT steam_account_id FROM admin_users WHERE id = 2')->fetchColumn() == 202);
$list = answer(MODERATORS . '?ajax=1', 1);
check('  shown in the list and among the choices', str_contains($list['former'], 'commtest_admin2') && str_contains($list['admins'], 'commtest_admin2 (now linked to STEAM_0:0:202)'));

$found = fn(string $q): array => json_decode(request(MODERATORS, $moderators, ['action' => 'search', 'q' => $q, 'csrf_token' => 'right'])[1], true)['accounts'] ?? [];
check('search by account name, nickname and SteamID', array_column($found('commtest_ali'), 'id') === [100] && array_column($found('Nick bo'), 'id') === [101, 202] && array_column($found('STEAM_0:0:103'), 'id') === [103]);
check('who has a role cannot be chosen', $found('commtest_mod')[0]['free'] === false && str_contains($found('commtest_boss')[0]['name'], 'administrator') && $found('commtest_alice')[0]['free'] === true);
$community->exec('UPDATE community_member_restrictions SET LiftedAt = NOW() WHERE LiftedAt IS NULL');
check('appoint, once', send(MODERATORS, $moderators, ['action' => 'appoint', 'id' => 100, 'reason' => 'helps']) === '' && one('SELECT Role FROM community_administrators WHERE UserID = 100 AND IsActive = 1') == 3
    && str_contains(send(MODERATORS, $moderators, ['action' => 'appoint', 'id' => 100]), 'moderator already'));
check('  shown with who did it', str_contains(answer(MODERATORS . '?ajax=1', 1)['tbody'], "commtest_admin$moderators (CMS)"));
check('appointing an administrator does nothing', str_contains(send(MODERATORS, 1, ['action' => 'appoint', 'id' => 202]), 'administrator of the community') && one('SELECT Role FROM community_administrators WHERE UserID = 202') == 2);
check('remove', send(MODERATORS, $moderators, ['action' => 'dismiss', 'id' => 100]) === '' && one('SELECT IsActive FROM community_administrators WHERE UserID = 100') == 0 && !str_contains(answer(MODERATORS . '?ajax=1', 1)['tbody'], 'commtest_alice'));
check('an administrator is not removed like that', str_contains(send(MODERATORS, 1, ['action' => 'dismiss', 'id' => 201]), 'administrator of the community'));
$asks = html_entity_decode(answer(MODERATORS . '?ajax=1', 1)['former']);
check('make moderator: who is switched off gets rights, the others lose them', substr_count($asks, 'they get rights again') === 1 && substr_count($asks, 'delete what others wrote') === 2 && !str_contains($asks, 'old admin panel'));
check('make moderator: not without confirmation', str_contains(send(MODERATORS, 1, ['action' => 'replace', 'id' => 202]), 'Please confirm') && one('SELECT Role FROM community_administrators WHERE UserID = 202') == 2);
check('make moderator', send(MODERATORS, $moderators, ['action' => 'replace', 'id' => 202, 'confirmed' => 1, 'reason' => 'as agreed']) === '' && one('SELECT Role FROM community_administrators WHERE UserID = 202') == 3
    && one("SELECT CONCAT(CmsAdminID, Reason, Details) FROM community_admin_log WHERE ActionType = 'moderator_replace'") === $moderators . 'as agreedWas administrator');
check('nobody\'s rights in the CMS changed by any of this', $rights() === $before);

// --------------------------------------------------------------------- dashboard
$page = request(DASHBOARD, 1, null, false)[1];
check('dashboard: numbers, restrictions and actions with names', preg_match('~<strong>308</strong><a href="community_members.php">Members</a>~', $page) && str_contains($page, 'Administrator made a moderator') && str_contains($page, 'commtest_admin1 (CMS)') && str_contains($page, 'Nobody is restricted.'));
check('no addresses on it', !preg_match('/192\.0\.2\.|127\.0\.0\.1<|example\.test/', $page));
check('refusals are in the log, too', str_contains($page, 'Refused') || one("SELECT COUNT(*) FROM community_admin_log WHERE ActionType = 'denied'") > 0);
$page = request(DASHBOARD, $ip, null, false)[1];
check('with a permission that has nothing to do with it: only numbers', str_contains($page, 'Groups') && !str_contains($page, 'Latest actions') && !str_contains($page, 'Current restrictions') && !str_contains($page, 'href="community_members.php'));
send(MEMBERS, 1, ['action' => 'restrict', 'id' => 103, 'kind' => 'mute', 'days' => 3, 'reason' => $script]);
$page = request(DASHBOARD, 1, null, false)[1];
check('names and reasons are escaped', str_contains($page, 'community_members.php?member=103') && str_contains($page, '&lt;script&gt;alert') && !str_contains($page, $script));

// ----------------------------------------------------------------------- reports
$text = fn(array $answer): string => html_entity_decode($answer['details'] ?? '');
content_of_the_test();
$list = answer(REPORTS . '?ajax=1', 1);
check('reports: the open ones, with what was reported beside them', $list['total'] === 'Reports: 5' && str_contains($list['tbody'], 'commtest party') && str_contains($list['tbody'], '/groups/commtest_one/events/1') && str_contains($list['tbody'], 'Does not exist any more')
    && str_contains($list['tbody'], '&lt;script&gt;') && !str_contains($list['tbody'], $script));
check('  who reported it, only for those who may see members', str_contains($list['tbody'], 'Nick anna (ID 100)') && str_contains(answer(REPORTS . '?ajax=1', $moderate)['tbody'], 'a member') && !str_contains(answer(REPORTS . '?ajax=1', $moderate)['tbody'], 'Nick anna (ID')
    && !str_contains(answer(REPORTS . '?ajax=1&report=1', $moderate)['details'], '(ID 100)'));
$offered = fn(string $page, int $who): array => preg_match_all('/"action":"(\w+)"/', $GLOBALS['text'](answer($page, $who)), $m) ? array_values(array_unique($m[1])) : [];
check('  what can be done is offered', $offered(REPORTS . '?ajax=1&report=1', 1) === ['hide', 'mute', 'suspend', 'dismiss', 'review'] && $offered(REPORTS . '?ajax=1&report=2', $moderate) === ['mute', 'suspend', 'dismiss', 'review'] && $offered(REPORTS . '?ajax=1&report=4', 1) === ['dismiss', 'review']);
check('  about staff: nothing for a limited one, and no box to tick', $offered(REPORTS . '?ajax=1&report=3', $moderate) === [] && str_contains(answer(REPORTS . '?ajax=1&report=3', $moderate)['details'], 'administrator or moderator') && !str_contains(answer(REPORTS . '?ajax=1', $moderate)['tbody'], 'class="communityPick" value="3"')
    && str_contains(send(REPORTS, $moderate, ['action' => 'dismiss', 'id' => 3]), 'administrator or moderator'));
check('  hide: closed with it, and only once', send(REPORTS, 1, ['action' => 'hide', 'id' => 1, 'reason' => 'rude']) === '' && one("SELECT Reason FROM community_hidden_content WHERE ContentType = 'event'") === 'rude' && one('SELECT Status FROM community_violation_reports WHERE UniqueID = 1') == 2
    && str_contains(send(REPORTS, 1, ['action' => 'mute', 'id' => 1, 'days' => 2]), 'already handled') && one('SELECT COUNT(*) FROM community_member_restrictions') == 0);
$details = $text(answer(REPORTS . '?ajax=1&report=1', 1));
check('  shown afterwards: who, and that it is hidden', str_contains($details, 'commtest_admin1 (CMS)') && str_contains($details, 'Hidden by') && str_contains(answer(REPORTS . '?ajax=1&status=resolved', 1)['tbody'], 'commtest party'));
check('  mute without days', str_contains(send(REPORTS, 1, ['action' => 'mute', 'id' => 2]), 'number of days') && str_contains(send(REPORTS, $moderate, ['action' => 'mute', 'id' => 2, 'days' => 31]), 'at most 30 days') && one('SELECT Status FROM community_violation_reports WHERE UniqueID = 2') == 0);
[$status, $body] = request(REPORTS, 1, ['action' => 'bulk_hide', 'ids' => '5,2,4', 'reason' => 'all of them', 'csrf_token' => 'right']);
$notice = json_decode($body, true)['notice'] ?? '';
check('  several at once: done, and why not', str_contains($notice, '1 of 3 done.') && str_contains($notice, 'Not done: 2. A member cannot be hidden') && str_contains($notice, 'Not done: 4. This item does not exist') && one("SELECT COUNT(*) FROM community_hidden_content WHERE ContentType = 'group' AND ContentID = 1 AND Reason = 'all of them'") == 1
    && one('SELECT GROUP_CONCAT(UniqueID ORDER BY UniqueID) FROM community_violation_reports WHERE Status = 2') === '1,5');
send(REPORTS, 1, ['action' => 'bulk_dismiss', 'ids' => '2,3', 'reason' => 'nothing in it']);
check('  each is logged', one("SELECT COUNT(*) FROM community_admin_log WHERE ActionType = 'report_update' AND Reason = 'nothing in it' AND TargetID IN ('2', '3')") == 2);
content_of_the_test();
$community->exec("INSERT INTO community_violation_reports (UniqueID, pageTypeReported, typeID, violationType) VALUES (6, 'Event', '1', 3), (7, 'Event', '1', 3)");
check('  others about the same are offered to be closed as well', str_contains($text(answer(REPORTS . '?ajax=1&report=1', 1)), 'about the same (2)') && !str_contains($text(answer(REPORTS . '?ajax=1&report=5', 1)), 'about the same'));
$done = json_decode(request(REPORTS, 1, ['action' => 'mute', 'id' => 1, 'days' => 2, 'also' => 1, 'reason' => 'x', 'csrf_token' => 'right'])[1], true);
check('  and closed when asked for', $done['ok'] === true && str_contains($done['notice'], 'closed with it: 2.') && one('SELECT GROUP_CONCAT(UniqueID ORDER BY UniqueID) FROM community_violation_reports WHERE Status = 2') === '1,6,7');
$community->exec("INSERT INTO community_hidden_content (ContentType, ContentID, ActorType, ActorID) VALUES ('group', 1, 'cms', 1)");
$community->exec('UPDATE community_violation_reports SET Status = 0');
$notice = json_decode(request(REPORTS, 1, ['action' => 'bulk_hide', 'ids' => '1,5,2', 'reason' => 'x', 'csrf_token' => 'right'])[1], true)['notice'];
check('  several: what was hidden already is named', str_contains($notice, '1 of 3 done. Hidden already, so only closed: 5. Not done: 2.'));
$notice = json_decode(request(CONTENT, 1, ['action' => 'bulk_hide', 'type' => 'profile_comment', 'ids' => '2,4', 'reason' => 'x', 'csrf_token' => 'right'])[1], true)['notice'];
check('  for content too', $notice === '1 of 2 done. Hidden already: 4.');
check('  not without a choice, nor with nonsense', str_contains(send(REPORTS, 1, ['action' => 'bulk_dismiss']), 'Choose between') && str_contains(send(REPORTS, 1, ['action' => 'bulk_dismiss', 'ids' => '4 OR 1']), 'Choose between') && str_contains(send(REPORTS, 1, ['action' => 'bulk_dismiss', 'ids' => implode(',', range(1, 101))]), 'Choose between'));

// ----------------------------------------------------------------------- content
content_of_the_test();
$list = answer(CONTENT . '?ajax=1', 1);
check('content: shortened and escaped in the list, whole in the details', $list['total'] === 'Found: 4' && str_contains($list['tbody'], '&lt;script&gt;') && !str_contains($list['tbody'], $script) && !str_contains($list['tbody'], 'end of it')
    && str_contains(answer(CONTENT . '?ajax=1&item=1', 1)['details'], 'end of it') && !str_contains(answer(CONTENT . '?ajax=1&item=1', 1)['details'], $script));
foreach (['state=hidden' => 1, 'state=visible' => 3, 'q=second' => 1, 'author=100' => 2, 'author=STEAM_0:0:101' => 1, 'profile=100' => 2, 'profile=76561197960265928&author=200' => 1, 'type=event&group=1' => 1, 'type=announcement&q=news' => 1, 'type=group&q=commtest' => 3, 'type=topic' => 0] as $query => $count) {
    check("  $query", answer(CONTENT . "?ajax=1&$query", 1)['total'] === "Found: $count");
}
foreach (['author=nobody!' => 'account ID or SteamID', 'group=x' => 'number'] as $query => $message) check("  $query is refused in words", str_contains(answer(CONTENT . "?ajax=1&$query", 1)['tbody'], $message));
$wrong = array_filter(array_keys(MANAGE_CONTENT_TYPES), fn(string $type): bool => request(CONTENT . "?type=$type", 1, null, false)[0] !== 200);
check('  every kind opens' . implode(', ', $wrong), !$wrong);
check('  offered by permission', $offered(CONTENT . '?ajax=1&item=2', 1) === ['hide', 'delete'] && $offered(CONTENT . '?ajax=1&item=2', $moderate) === ['hide'] && $offered(CONTENT . '?ajax=1&item=4', $moderate) === [] && $offered(CONTENT . '?ajax=1&item=4', $members) === ['restore', 'delete']
    && $offered(CONTENT . '?ajax=1&item=3', $moderate) === [] && $offered(CONTENT . '?ajax=1&type=group&item=1', $members) === ['hide']);
check('  delete: only with its confirmation', str_contains(send(CONTENT, 1, ['action' => 'delete', 'type' => 'profile_comment', 'id' => 2]), 'confirm') && one('SELECT COUNT(*) FROM community_profile_comments') == 4 && send(CONTENT, 1, ['action' => 'delete', 'type' => 'profile_comment', 'id' => 2, 'confirmed' => 1, 'reason' => 'x']) === ''
    && one('SELECT COUNT(*) FROM community_profile_comments') == 3 && one("SELECT Details FROM community_admin_log WHERE ActionType = 'content_delete'") === "Author: 101\nText: second");
check('  hide and restore', send(CONTENT, 1, ['action' => 'hide', 'type' => 'announcement', 'id' => 1, 'reason' => 'x']) === '' && one("SELECT COUNT(*) FROM community_hidden_content WHERE ContentType = 'announcement'") == 1 && send(CONTENT, 1, ['action' => 'restore', 'type' => 'announcement', 'id' => 1]) === '' && one("SELECT COUNT(*) FROM community_hidden_content WHERE ContentType = 'announcement'") == 0);
check('  an unknown kind', str_contains(send(CONTENT, 1, ['action' => 'hide', 'type' => 'userregistry', 'id' => 1]), 'no such kind') && answer(CONTENT . '?ajax=1&type=userregistry', 1)['type'] === 'profile_comment');
$links = html_entity_decode(answer(MEMBERS . '?ajax=1&member=100', 1)['details']);
check('  reached from a member, for what they wrote and what is on their profile', str_contains($links, 'community_content.php?type=profile_comment&author=100') && str_contains($links, 'community_content.php?type=profile_comment&profile=100') && !str_contains(answer(MEMBERS . '?ajax=1&member=100', $ban)['details'], 'community_content.php'));

// ------------------------------------------------------------------------ groups
content_of_the_test();
$list = answer(GROUPS . '?ajax=1', 1);
check('groups: the list, a search and the official ones', $list['total'] === 'Groups: 3' && str_contains($list['tbody'], 'Nick anna') && answer(GROUPS . '?ajax=1&q=commtest_two', 1)['total'] === 'Groups: 1' && answer(GROUPS . '?ajax=1&official=1', 1)['total'] === 'Groups: 1');
$group = answer(GROUPS . '?ajax=1&group=1', 5);
check('  details and what is offered', str_contains($group['details'], 'officialBtn') && str_contains($group['details'], 'membersBtn') && $offered(GROUPS . '?ajax=1&group=1', 5) === ['state', 'hide', 'delete'] && str_contains($group['fields'], 'name="abbreviated_name" value="one"'));
check('  with fewer rights', $offered(GROUPS . '?ajax=1&group=1', $moderate) === ['hide'] && !str_contains(answer(GROUPS . '?ajax=1&group=1', $moderate)['details'], 'editBtn') && answer(GROUPS . '?ajax=1&group=1', $moderate)['fields'] === '' && $offered(GROUPS . '?ajax=1&group=3', 14) === ['state']
    && request(GROUPS . '?ajax=1&members=1', $moderate)[0] === 400 && request(GROUPS . '?ajax=1&pictures=1', $moderate)[0] === 400);
check('  without a linked Steam account: what is missing, and the way there', str_contains($text(answer(GROUPS . '?ajax=1&group=1', 6)), 'linkFirst') && str_contains($page = request(GROUPS, 6, null, false)[1], 'Link your Steam account first.') && str_contains($page, 'href="admin_users.php?q=commtest_admin6"') && !str_contains($page, 'createPopup"')
    && str_contains($page = request(GROUPS, 14, null, false)[1], 'Link your Steam account first.') && !str_contains($page, 'href="admin_users.php?q=') && str_contains(send(GROUPS, 6, ['action' => 'create', 'fields' => ['name' => 'commtest x']]), 'Link your Steam account first'));
check('  edit', send(GROUPS, 1, ['action' => 'edit', 'id' => 1, 'fields' => ['name' => 'commtest Uno', 'country' => 'DE'], 'reason' => 'x']) === '' && one('SELECT CONCAT(name, country) FROM friends_groups WHERE UniqueID = 1') === 'commtest UnoDE' && str_contains(send(GROUPS, 1, ['action' => 'edit', 'id' => 1, 'fields' => ['owner_accountID' => '1']]), 'cannot be changed'));
foreach (['lock' => 'is_locked = 1', 'unlock' => 'is_locked = 0', 'close' => "is_closed = 1 AND closed_reason = 'why'", 'reopen' => 'is_closed = 0'] as $state => $is) {
    check("  $state", send(GROUPS, 1, ['action' => 'state', 'id' => 1, 'state' => $state, 'reason' => 'why']) === '' && one("SELECT COUNT(*) FROM friends_groups WHERE UniqueID = 1 AND $is") == 1);
}
$found = $text(answer(GROUPS . '?ajax=1&members=1', 1));
check('  members with their ranks and changes', substr_count($found, '<tr>') === 5 && str_contains($found, '"account":101,"change":"promote"') && str_contains($found, '"account":102,"change":"unban"') && !str_contains($found, '"account":102,"change":"remove"') && !str_contains($found, '"account":100,'));
$rank = fn(int $account): mixed => one("SELECT relation FROM friends_group_members WHERE GroupID = 1 AND friendRegistryID = $account");
$change = fn(int $account, string $change): string => send(GROUPS, 1, ['action' => 'member', 'id' => 1, 'account' => $account, 'change' => $change, 'reason' => 'x']);
check('  removing somebody does not lift a ban', str_contains($change(102, 'remove'), 'Lift the ban first') && $rank(102) == 4);
check('  rank, ban, lift, remove', $change(101, 'promote') === '' && $rank(101) == 1 && $change(101, 'demote') === '' && $rank(101) == 3 && $change(101, 'ban') === '' && $rank(101) == 4 && $change(101, 'unban') === '' && $rank(101) === false && $change(103, 'remove') === '' && $rank(103) === false);
check('  official with its game, for a linked account', send(GROUPS, 5, ['action' => 'official', 'id' => 1, 'game_appid' => '70', 'reason' => 'x']) === '' && one('SELECT CONCAT(is_official, game_appid) FROM friends_groups WHERE UniqueID = 1') === '170');
[$status, $body] = request(GROUPS, 5, ['action' => 'create', 'fields' => ['name' => 'commtest New', 'abbreviated_name' => '', 'url' => 'commtest_new', 'game_appid' => '80'], 'csrf_token' => 'right']);
$new = json_decode($body, true)['group'] ?? 0;
check('  create: belongs to the linked account', $new && one("SELECT CONCAT(owner_accountID, is_official, game_appid) FROM friends_groups WHERE UniqueID = $new") === '103180');
check('  delete: only with its confirmation', str_contains(send(GROUPS, 1, ['action' => 'delete', 'id' => $new]), 'confirm') && one("SELECT COUNT(*) FROM friends_groups WHERE UniqueID = $new") == 1 && send(GROUPS, 1, ['action' => 'delete', 'id' => $new, 'confirmed' => 1]) === '' && one("SELECT COUNT(*) FROM friends_groups WHERE UniqueID = $new") == 0);
// The picture, with a real upload.
$upload = function (string $content, string $name, string $token = 'right', string $kind = 'avatar') use ($site): array {
    file_put_contents("$site/upload.tmp", $content);
    $curl = curl_init('http://127.0.0.1:8096/cms/admin/' . GROUPS);
    curl_setopt_array($curl, [CURLOPT_RETURNTRANSFER => true, CURLOPT_COOKIE => 'who=1', CURLOPT_HTTPHEADER => ['X-Requested-With: XMLHttpRequest'], CURLOPT_POSTFIELDS => ['action' => 'picture', 'kind' => $kind, 'id' => '1', 'hash' => '', 'csrf_token' => $token, 'picture' => new CURLFile("$site/upload.tmp", 'image/png', $name)]]);
    $body = (string)curl_exec($curl);
    return [curl_getinfo($curl, CURLINFO_HTTP_CODE), json_decode($body, true)['message'] ?? ''];
};
$image = imagecreatetruecolor(120, 90);
imagefilledrectangle($image, 10, 10, 60, 60, 0x3366cc);
ob_start();
imagepng($image);
$png = ob_get_clean();
check('  a picture: not without the token, and nothing but pictures', $upload($png, 'a.png', 'wrong')[0] === 403 && $upload('<?php echo 1;', 'a.png')[0] === 400 && $upload($png, 'a.php')[0] === 400 && count(glob("$site/community/assets/ugc/avatars/*")) === 1);
$sent = $upload($png, 'a.png');
$hash = (string)one('SELECT avatar FROM friends_groups WHERE UniqueID = 1');
check('  a picture is stored where the community has them', $sent[0] === 200 && preg_match('/^[0-9a-f]{40}$/', $hash) === 1 && count(glob("$site/community/assets/ugc/avatars/" . substr($hash, 0, 2) . "/$hash*.jpg")) === 3);
check('  it can be chosen for others, or none', str_contains(answer(GROUPS . '?ajax=1&pictures=3', 1)['pictures'], $hash) && send(GROUPS, 1, ['action' => 'picture', 'kind' => 'avatar', 'id' => 3, 'hash' => $hash]) === '' && one('SELECT avatar FROM friends_groups WHERE UniqueID = 3') === $hash
    && send(GROUPS, 1, ['action' => 'picture', 'kind' => 'avatar', 'id' => 3, 'hash' => '']) === '' && one('SELECT avatar FROM friends_groups WHERE UniqueID = 3') === '' && str_contains(send(GROUPS, 1, ['action' => 'picture', 'kind' => 'avatar', 'id' => 3, 'hash' => '../x']), 'not a picture') && str_contains(send(GROUPS, 1, ['action' => 'picture', 'kind' => 'avatar', 'id' => 3, 'hash' => str_repeat('b', 40)]), 'not on the server'));
check('  the logo of the game: only for official groups, uploaded, shown and offered to others', $upload($png, 'a.png', 'right', 'logo')[0] === 200 && preg_match('/^[0-9a-f]{40}$/', $logo = (string)one('SELECT game_logo_hash FROM friends_groups WHERE UniqueID = 1')) === 1
    && str_contains(answer(GROUPS . '?ajax=1&group=1', 1)['details'], "{$logo}_full.jpg") && str_contains(answer(GROUPS . '?ajax=1&group=1', 1)['details'], 'data-kind="logo"') && !str_contains(answer(GROUPS . '?ajax=1&group=3', 1)['details'], 'data-kind="logo"')
    && str_contains(answer(GROUPS . '?ajax=1&pictures=2&kind=logo', 1)['pictures'], $logo) && !str_contains(answer(GROUPS . '?ajax=1&pictures=2&kind=avatar', 1)['pictures'], $logo) && send(GROUPS, 1, ['action' => 'picture', 'kind' => 'logo', 'id' => 2, 'hash' => $logo]) === ''
    && str_contains(send(GROUPS, 1, ['action' => 'picture', 'kind' => 'logo', 'id' => 2, 'hash' => str_repeat('b', 40)]), 'not on the server') && !str_contains($group['fields'], 'game_logo_hash'));
check('  no address of digits', str_contains(send(GROUPS, 1, ['action' => 'edit', 'id' => 1, 'fields' => ['url' => '3']]), 'at least one letter'));
check('  the note about staff names what it is about', str_contains(answer(GROUPS . '?ajax=1&group=3', 14)['details'], 'cannot hide or delete this group'));

// --------------------------------------------------------------------------- log
content_of_the_test();
$list = answer(LOG . '?ajax=1', 1);
check('log: administrators and moderators by name, with what it was about', $list['total'] === 'Entries: 3' && str_contains($list['tbody'], 'commtest_admin1 (CMS)') && str_contains($list['tbody'], 'Nick mod') && str_contains($list['tbody'], 'Group commtest One') && str_contains($list['tbody'], 'Author: Nick anna (100)') && str_contains(html_entity_decode($list['tbody']), 'community_content.php?type=profile_comment&item=4'));
foreach (['who=steam-200' => 1, 'who=cms-1' => 2, 'action=group_edit' => 1, 'about=user&number=101' => 1, 'from=2001-01-01&to=2001-01-02' => 0] as $query => $count) check("  $query", answer(LOG . "?ajax=1&$query", 1)['total'] === "Entries: $count");
$found = fn(int $who, string $ip): string => json_decode(request(LOG, $who, ['action' => 'list', 'ajax' => 1, 'filters' => ['ip' => $ip], 'csrf_token' => 'right'])[1], true)['total'] ?? '';
check('  by address: sent by POST with the token only', $found(1, '192.0.2.202') === 'Entries: 1' && answer(LOG . '?ajax=1&ip=192.0.2.202', 1)['total'] === 'Entries: 3' && request(LOG, 1, ['action' => 'list', 'ajax' => 1, 'filters' => ['ip' => '192.0.2.202']])[0] === 403);
check('  a wrong date is refused in words', str_contains(answer(LOG . '?ajax=1&from=x', 1)['tbody'], 'Give dates as'));
$export = fn(int $who, array $filters = [], string $token = 'right'): array => request(LOG, $who, ['action' => 'export', 'filters' => $filters, 'csrf_token' => $token], false);
foreach ([[7, true], [$members, false], [$moderators, false]] as [$who, $address]) {
    $all = request(LOG, $who, null, false)[1] . request(LOG . '?ajax=1', $who)[1] . $export($who)[1];
    check("  $admins[$who] sees " . ($address ? '' : 'no ') . 'addresses, in the page, the filter and the file', str_contains($all, '192.0.2.20') === $address && str_contains($all, 'data-filter="ip"') === $address);
}
check('  nor learns one by searching for it', $found($members, '192.0.2.202') === $found($members, '192.0.2.99'));
content_of_the_test();
$community->prepare('UPDATE community_admin_log SET Details = ? WHERE UniqueID = 3')->execute(["\tcmd, \"quoted\"\nnext line"]);
$file = $export(1);
$rows = [];
$handle = fopen('php://memory', 'w+');
fwrite($handle, substr($file[1], 3));
rewind($handle);
while ($row = fgetcsv($handle, escape: '')) $rows[] = $row;
check('  the file: every entry, readable', $file[0] === 200 && str_starts_with($file[1], "\xEF\xBB\xBF") && count($rows) === 4 && $rows[0][2] === 'Who' && $rows[1][2] === 'commtest_admin1 (CMS)' && $rows[2][2] === 'Nick mod' && $rows[1][8] === 'commtest One' && count($rows[1]) === 12);
check('  nothing in it is taken for a formula', $rows[2][9] === "'=1+1" && $rows[1][10] === "'\tcmd, \"quoted\"\nnext line");
foreach (['=', '+', '-', '@', "\t", "\r"] as $first) {
    $community->prepare('UPDATE community_admin_log SET Reason = ? WHERE UniqueID = 2')->execute([$first . '1']);
    if (!str_contains($export(1, ['who' => 'steam-200'])[1], "'{$first}1")) $rows = [];
}
check('  whatever it starts with, and filtered', $rows !== [] && !str_contains($export(1, ['who' => 'steam-200'])[1], 'commtest One'));
check('  not without the token or permission', $export(1, [], 'wrong')[0] === 403 && !str_contains($export(1, [], 'wrong')[1], 'Nick mod') && $export($moderate)[0] === 403 && $export(0)[0] === 302);
// Read in the test itself: an error halfway cannot be had by a request.
require_once "$web/cms/community_view.php";
restore_exception_handler();
$cells = ['plain' => 'plain', 'a;=1+1' => '"a;\'=1+1"', 'a;"=1"' => '"a;\'""=1""' . '"', "x\n-2;;@y" => "\"x\n'-2;;'@y\"", '=1' => "'=1", 'a, b' => '"a, b"', 'say "hi"' => '"say ""hi""' . '"', "a\tb" => "\"a\tb\"", '1-2' => '1-2', "\t=1" => "\"'\t'=1\""];
$wrong = array_filter($cells, fn(string $expected, string|int $value): bool => cms_community_csv_cell((string)$value) !== $expected, ARRAY_FILTER_USE_BOTH);
check('  cells: quoted, and no formula after a character that may split them' . ($wrong ? json_encode(array_map('cms_community_csv_cell', array_keys($wrong))) : ''), !$wrong);
$file = fopen('php://memory', 'w+');
$errors = $db->query('SELECT COUNT(*) FROM error_logs')->fetchColumn();
cms_community_csv($file, (function () { yield ['one', '1']; throw new PDOException('secret detail'); })());
rewind($file);
$written = stream_get_contents($file);
check('  an error halfway: the last line says so, without details, and it is logged', str_starts_with($written, "one,1\r\n") && str_contains($written, 'INCOMPLETE') && str_ends_with($written, "\r\n") && !str_contains($written, 'secret') && $db->query('SELECT COUNT(*) FROM error_logs')->fetchColumn() == $errors + 1);
content_of_the_test();
$undo = html_entity_decode(answer(LOG . '?ajax=1', 1)['tbody']);
check('  undo is offered for what is hidden', substr_count($undo, '"action":"undo"') === 1 && str_contains($undo, '"id":1}') && !str_contains(answer(LOG . '?ajax=1', $moderators)['tbody'], 'communityAsk'));
check('  undo, once, itself logged', send(LOG, 1, ['action' => 'undo', 'id' => 1, 'reason' => 'fine']) === '' && one('SELECT COUNT(*) FROM community_hidden_content') == 0 && one("SELECT Reason FROM community_admin_log WHERE ActionType = 'content_restore'") === 'fine'
    && str_contains(send(LOG, 1, ['action' => 'undo', 'id' => 1]), 'cannot be undone') && str_contains(send(LOG, 1, ['action' => 'undo', 'id' => 3]), 'cannot be undone'));
ManageRestrict($community, ManageActor::cms(1, 'all', null, null), 101, 'mute', 'r', 3);
$single = html_entity_decode(answer(LOG . '?ajax=1&action=user_mute', 1)['tbody']);
ManageRestrict($community, ManageActor::cms(1, 'all', null, null), 101, 'mute', 'r', 5);
check('  undoing one that replaced another says that none is left', !str_contains($single, 'does not come back') && str_contains(html_entity_decode(answer(LOG . '?ajax=1&action=user_mute', 1)['tbody']), 'does not come back'));
$community->exec('DELETE FROM community_member_restrictions');
$zone = 'UTC' . ManageServerZone($community);
check('the new pages name their time zone', !array_filter([GROUPS, REPORTS, CONTENT, LOG], fn(string $page): bool => !str_contains(request($page, 1, null, false)[1], $zone)));
$page = html_entity_decode(request(DASHBOARD, 1, null, false)[1]);
foreach (['community_reports.php"', 'community_members.php?state=restricted"', 'community_members.php?state=online"', 'community_members.php?state=banned"', 'community_groups.php"', 'community_content.php?type=profile_comment"', 'community_content.php?type=announcement"', 'community_content.php?type=event"', 'community_log.php"'] as $link) {
    if (!str_contains($page, "<a href=\"$link")) $page = "missing: $link";
}
check('the numbers of the dashboard lead to the filtered pages ' . (strlen($page) < 99 ? $page : ''), strlen($page) > 99);
$community->exec('UPDATE userregistry SET Banned = 1 WHERE UniqueID = 102');
check('  members by state', answer(MEMBERS . '?ajax=1&state=banned', 1)['total'] === 'Members: 1' && answer(MEMBERS . '?ajax=1&state=restricted', 1)['total'] === 'Members: 0');

// -------------------------------------------------------------------- appearance
content_of_the_test();
site_of_the_test();
$community->exec("INSERT IGNORE INTO steamapplications (AppID, Name) VALUES (70, 'commtest Half-Life')");
$community->exec('UPDATE friends_groups SET game_appid = 70 WHERE UniqueID = 2');
$setting = fn(string $key): mixed => one("SELECT SettingValue FROM community_site_settings WHERE SettingKey = '$key'");
$entries = fn(): int => (int)one('SELECT COUNT(*) FROM community_admin_log');
$post = fn(string $page, int $who, array $fields): array => json_decode(request($page, $who, $fields + ['csrf_token' => 'right'])[1], true) ?: [];
$themes = answer(APPEARANCE . '?ajax=1&themes=1', $looks);
check('appearance: the themes with preview, the one in use and what decides it', substr_count($themes['themes'], '<img') === 3 && str_contains($themes['themes'], 'Theme and date are picked by hand') && str_contains($themes['themes'], 'commtest 2007 as of 2008-07-06') && substr_count($themes['themes'], 'cms-community-shown') === 1
    && str_contains($themes['themes'], 'Files are missing') && !str_contains($themes['themes'], 'data-theme="skin_gone"') && array_keys($themes['usable']) === ['skin_2007', 'skin_1'] && $themes['usable']['skin_1']['from'] === '2008-07-07');
check('  only settings of the appearance, each once', substr_count($themes['settings'], 'data-key=') === 2 && str_contains($themes['settings'], 'theme2007_games_link_mode') && !str_contains($themes['settings'], 'maintenance_mode'));
check('  theme and date, only what was changed', $post(APPEARANCE, $looks, ['action' => 'look', 'fields' => ['active_theme' => 'skin_1', 'theme_manual_date' => '2009-02-03'], 'reason' => 'commtest why'])['notice'] === 'Saved.' && $setting('active_theme') === 'skin_1' && $setting('theme_manual_date') === '2009-02-03'
    && one('SELECT CONCAT(Reason, Details) FROM community_admin_log ORDER BY UniqueID DESC LIMIT 1') === "commtest whyactive_theme: skin_2007 -> skin_1\ntheme_manual_date:  -> 2009-02-03" && str_contains(answer(APPEARANCE . '?ajax=1&themes=1', $looks)['themes'], 'commtest 2008 as of 2009-02-03'));
$before = $entries();
check('  the same again is no change and not logged', $post(APPEARANCE, $looks, ['action' => 'look', 'fields' => ['active_theme' => 'skin_1']])['notice'] === 'Nothing was changed.' && $entries() === $before);
check('  a date outside of the theme, a theme without files, and other settings', str_contains(send(APPEARANCE, $looks, ['action' => 'look', 'fields' => ['theme_manual_date' => '2007-10-10']]), 'period of the theme') && str_contains(send(APPEARANCE, $looks, ['action' => 'look', 'fields' => ['active_theme' => 'skin_gone']]), 'no such theme')
    && str_contains(send(APPEARANCE, $looks, ['action' => 'look', 'fields' => ['maintenance_mode' => '1']]), 'Nothing was sent') && str_contains(send(APPEARANCE, $looks, ['action' => 'setting', 'key' => 'maintenance_mode', 'value' => '1', 'confirmed' => 1]), 'not allowed') && $setting('maintenance_mode') === '0');
send(APPEARANCE, $looks, ['action' => 'look', 'fields' => ['theme_follow_blob' => '1']]);
$text2 = answer(APPEARANCE . '?ajax=1&themes=1', $looks)['themes'];
check('  following the emulator: said, and that picking has no effect', str_contains($text2, 'no blob was found') || str_contains($text2, 'follows the emulator, whose blob is from') && str_contains($text2, 'has no effect until this is changed'));
check('  a theme is registered', send(APPEARANCE, $looks, ['action' => 'register', 'name' => $script, 'directory' => 'skin_2011']) === '' && str_contains(send(APPEARANCE, $looks, ['action' => 'register', 'name' => 'x', 'directory' => 'skin_2011']), 'already') && str_contains(send(APPEARANCE, $looks, ['action' => 'register', 'name' => 'x', 'directory' => '../x']), 'letters')
    && str_contains($page = answer(APPEARANCE . '?ajax=1&themes=1', $looks)['themes'], '&lt;script&gt;') && !str_contains($page, $script));
check('  and offered to be copied at once', str_contains(answer(APPEARANCE . '?ajax=1&themes=1', $looks)['copies'], 'value="skin_2011"'));
check('  also as a copy', send(APPEARANCE, $looks, ['action' => 'register', 'name' => 'commtest copy', 'directory' => 'commtest_copy', 'copy_of' => 'skin_1']) === '' && is_file("$site/community/assets/community/public/css/commtest_copy/global.css"));
$list = answer(APPEARANCE . '?ajax=1', $looks);
check('  the official groups, found by group and game', $list['total'] === 'Groups: 1' && str_contains($list['tbody'], 'commtest Half-Life (70)') && str_contains($list['tbody'], '<td>3</td><td>3</td>') && answer(APPEARANCE . '?ajax=1&q=half', $looks)['total'] === 'Groups: 1' && answer(APPEARANCE . '?ajax=1&q=One', $looks)['total'] === 'Groups: 0');
$group = html_entity_decode(answer(APPEARANCE . '?ajax=1&group=2', $looks)['details']);
check('  the pictures of a group, with the warning before deleting', substr_count($group, '<li ') === 6 && substr_count($group, 'This is final.') === 6 && str_contains($group, 'Who has it as their avatar keeps it') && request(APPEARANCE . '?ajax=1&group=1', $looks)[0] === 400);
$order = fn(string $kind): string => (string)one('SELECT GROUP_CONCAT(UniqueID ORDER BY SortOrder) FROM community_game_group_' . $kind);
foreach (['art' => 'art', 'avatar' => 'avatars'] as $kind => $table) {
    check("  $kind: ordered, but not a list that has changed", send(APPEARANCE, $looks, ['action' => 'order', 'kind' => $kind, 'id' => 2, 'ids' => '3,1,2']) === '' && $order($table) === '3,1,2' && str_contains(send(APPEARANCE, $looks, ['action' => 'order', 'kind' => $kind, 'id' => 2, 'ids' => '1,2']), 'has changed')
        && str_contains(send(APPEARANCE, $looks, ['action' => 'order', 'kind' => $kind, 'id' => 2, 'ids' => '1 OR 1']), 'has changed') && $order($table) === '3,1,2');
    check("  $kind: deleted only with the confirmation, with a reason", str_contains(send(APPEARANCE, $looks, ['action' => 'delete', 'kind' => $kind, 'id' => 1]), 'confirm') && $order($table) === '3,1,2' && send(APPEARANCE, $looks, ['action' => 'delete', 'kind' => $kind, 'id' => 1, 'confirmed' => 1, 'reason' => 'commtest r']) === '' && $order($table) === '3,2'
        && one('SELECT Reason FROM community_admin_log ORDER BY UniqueID DESC LIMIT 1') === 'commtest r');
}
check('  no third kind', str_contains(send(APPEARANCE, $looks, ['action' => 'order', 'kind' => 'x', 'id' => 2, 'ids' => '1']), 'art or avatar'));
imagefilledrectangle($image, 20, 20, 90, 40, 0xcc6633);   // not the one of the groups
ob_start();
imagepng($image);
$png = ob_get_clean();
$add = function (string $content, string $name, string $kind, string $token = 'right', int $who = 15) use ($site): array {
    file_put_contents("$site/upload.tmp", $content);
    $curl = curl_init('http://127.0.0.1:8096/cms/admin/' . APPEARANCE);
    curl_setopt_array($curl, [CURLOPT_RETURNTRANSFER => true, CURLOPT_COOKIE => "who=$who", CURLOPT_HTTPHEADER => ['X-Requested-With: XMLHttpRequest'], CURLOPT_POSTFIELDS => ['action' => 'upload', 'kind' => $kind, 'id' => '2', 'csrf_token' => $token, 'picture' => new CURLFile("$site/upload.tmp", 'image/png', $name)]]);
    $body = (string)curl_exec($curl);
    return [curl_getinfo($curl, CURLINFO_HTTP_CODE), json_decode($body, true)['message'] ?? ''];
};
$stored = fn(): int => count(glob("$site/community/assets/ugc/*/*.jpg")) + count(glob("$site/community/assets/ugc/avatars/*/*.jpg"));
$before = [$stored(), $order('art'), $order('avatars')];
$refusals = [$add($png, 'a.png', 'art', 'wrong'), $add($png, 'a.png', 'art', 'right', $settings), $add('<?php echo 1;', 'a.png', 'art'), $add($png, 'a.php', 'avatar'), $add(substr($png, 0, 60), 'a.png', 'avatar'), $add($png . str_repeat("\0", 10485761), 'a.png', 'art'), $add($png . str_repeat("\0", ini_parse_quantity((string)ini_get('post_max_size'))), 'a.png', 'art')];
check('  uploads refused: forged, without permission, no picture, a wrong name, broken, too large' . json_encode($refusals), array_column(array_slice($refusals, 0, 6), 0) === [403, 403, 400, 400, 400, 400] && $refusals[6][0] === 413 && $before === [$stored(), $order('art'), $order('avatars')]);
check('  uploads: art and avatar are stored at the end', $add($png, 'a.png', 'art')[0] === 200 && $add($png, 'a.png', 'avatar')[0] === 200 && $stored() === $before[0] + 5 && str_starts_with($order('art'), '3,2,') && str_contains($add($png, 'a.png', 'art')[1], 'already'));

// ----------------------------------------------------------------------- widgets
site_of_the_test();
$list = answer(WIDGETS . '?ajax=1', $looks);
check('widgets: in order, escaped, old ones never run', substr_count($list['tbody'], '<tr data-id') === 3 && !str_contains($list['tbody'], $script) && str_contains($list['tbody'], 'never run or shown') && str_contains($list['tbody'], 'do not include these numbers') && one('SELECT COUNT(*) FROM friends_groups') == 3 && !str_contains($list['options'], 'groups_total'));
check('  add, once, and only from the list', send(WIDGETS, $looks, ['action' => 'add', 'key' => 'members_total', 'title' => 'commtest all']) === '' && str_contains(send(WIDGETS, $looks, ['action' => 'add', 'key' => 'members_total']), 'already') && str_contains(send(WIDGETS, $looks, ['action' => 'add', 'key' => 'SELECT 1']), 'from the list') && !str_contains(answer(WIDGETS . '?ajax=1', $looks)['options'], 'members_total'));
$new = (int)one("SELECT UniqueID FROM community_admin_widgets WHERE WidgetKey = 'members_total'");
check('  order', send(WIDGETS, $looks, ['action' => 'order', 'ids' => "$new,3,2,1"]) === '' && $order2 = one('SELECT GROUP_CONCAT(UniqueID ORDER BY SortOrder) FROM community_admin_widgets') === "$new,3,2,1" && str_contains(send(WIDGETS, $looks, ['action' => 'order', 'ids' => '1,2,3']), 'has changed'));
$page = request(DASHBOARD, 1, null, false)[1];
check('  the dashboard shows them, in their order', ($all = strpos($page, 'commtest all')) && ($open = strpos($page, 'commtest open')) && $all < $open && !str_contains($page, 'commtest typed'));
$page = request(DASHBOARD, $ip, null, false)[1];
check('  to everybody whose permissions include the numbers', str_contains($page, 'commtest all') && !str_contains($page, 'commtest open') && str_contains(request(DASHBOARD, $moderate, null, false)[1], 'commtest open'));
check('  hide, show, delete', send(WIDGETS, $looks, ['action' => 'hide', 'id' => $new]) === '' && !str_contains(request(DASHBOARD, 1, null, false)[1], '</strong>commtest all') && send(WIDGETS, $looks, ['action' => 'show', 'id' => $new]) === '' && str_contains(request(DASHBOARD, 1, null, false)[1], '</strong>commtest all')
    && send(WIDGETS, $looks, ['action' => 'delete', 'id' => $new, 'reason' => 'commtest r']) === '' && str_contains(send(WIDGETS, $looks, ['action' => 'delete', 'id' => $new]), 'no widget') && one('SELECT CONCAT(Reason, Details) FROM community_admin_log WHERE ActionType = \'widget_delete\' ORDER BY UniqueID DESC LIMIT 1') === 'commtest rWidget: commtest all');

// ---------------------------------------------------------- settings and maintenance
site_of_the_test();
$parts = answer(SETTINGS . '?ajax=1', $settings);
$known = array_filter(ManageKnownSettings(), fn(array $one): bool => $one['permission'] === 'community_settings');
preg_match_all('/data-key="(\w+)"/', $parts['settings'], $keys);
check('settings: every one but the switch for maintenance, with its description', $keys[1] === array_values(array_diff(array_keys($known), ['maintenance_mode'])) && !array_filter($known, fn(array $one): bool => $one['name'] !== 'Down for maintenance' && !str_contains(html_entity_decode($parts['settings']), $one['description'])));
check('  what is not stored is said, not made up', substr_count($parts['settings'], 'include/global.php of the community decides') === 1 && substr_count($parts['settings'], 'class="cms-community-careful"') === 2);
$form = answer(SETTINGS . '?ajax=1&setting=disable_auto_login', $settings);
check('  the risk is in the pop-up before saving', str_contains($form['risks']['0'], 'different account') && str_contains($form['risks']['0'], 'any account') && $form['risks']['1'] === '' && request(SETTINGS . '?ajax=1&setting=active_theme', 1)[0] === 400 && request(SETTINGS . '?ajax=1&setting=maintenance_mode', 1)[0] === 400);
$login = ['action' => 'setting', 'key' => 'disable_auto_login', 'value' => '0'];
check('  allowing automatic login needs the confirmation', str_contains(send(SETTINGS, $settings, $login), 'Please confirm') && $setting('disable_auto_login') === '1' && send(SETTINGS, $settings, $login + ['confirmed' => 1]) === '' && $setting('disable_auto_login') === '0');
send(SETTINGS, $settings, ['action' => 'setting', 'key' => 'use_onetime', 'value' => '1']);
check('  so does going without the one-time password then', str_contains(send(SETTINGS, $settings, ['action' => 'setting', 'key' => 'use_onetime', 'value' => '0']), 'any account') && $setting('use_onetime') === '1' && send(SETTINGS, $settings, ['value' => '1'] + $login) === '');
check('  a wrong value is refused in words', str_contains(send(SETTINGS, $settings, ['action' => 'setting', 'key' => 'moderator_max_days', 'value' => '0']), 'whole number from 1 to 365') && str_contains(send(SETTINGS, $settings, ['action' => 'setting', 'key' => 'site_name', 'value' => 'x']), 'does not exist'));
$before = $entries();
check('  the default again is no change', $post(SETTINGS, $settings, ['action' => 'setting', 'key' => 'moderator_max_days', 'value' => '30'])['notice'] === 'Nothing was changed.' && $entries() === $before && $setting('moderator_max_days') === false);
check('maintenance: open, and the states of the windows', str_contains($parts['state'], 'The community is open.') && str_contains($parts['windows'], 'commtest disks') && substr_count($parts['windows'], 'communityAsk') === 1 && str_contains($parts['windows'], 'No effect') && str_contains($parts['windows'], 'Ended') && str_contains($parts['now'], 'UTC' . ManageServerZone($community)));
$close = ['action' => 'maintenance', 'value' => '1'];
check('  closing needs the confirmation', str_contains(send(SETTINGS, $settings, $close), 'closed at once') && $setting('maintenance_mode') === '0' && send(SETTINGS, $settings, $close + ['confirmed' => 1, 'reason' => 'commtest r']) === '' && $setting('maintenance_mode') === '1');
$page = request(SETTINGS, $settings, null, false)[1];
check('  while closed that is at the top, with who still gets in', str_contains($page, 'The community is closed for maintenance now.') && strpos($page, 'closed for maintenance now') < strpos($page, 'id="settings-body"') && str_contains($page, 'still get in once they are logged in'));
check('  opening does not', send(SETTINGS, $settings, ['action' => 'maintenance', 'value' => '0']) === '' && $setting('maintenance_mode') === '0');
$when = fn(string $offset): string => str_replace(' ', 'T', one("SELECT DATE_FORMAT(NOW() + INTERVAL $offset, '%Y-%m-%d %H:%i')"));
$plan = ['action' => 'schedule', 'start' => $when('-1 HOUR'), 'end' => $when('1 HOUR'), 'reason' => 'commtest now'];
check('  planning needs start, end and the confirmation', str_contains(send(SETTINGS, $settings, $plan), 'confirm') && str_contains(send(SETTINGS, $settings, ['end' => '', 'confirmed' => 1] + $plan), 'real date and time') && str_contains(send(SETTINGS, $settings, ['end' => $plan['start'], 'start' => $plan['end'], 'confirmed' => 1] + $plan), 'after the start') && one('SELECT COUNT(*) FROM community_maintenance_schedule') == 3);
check('  one that is running closes the site', send(SETTINGS, $settings, $plan + ['confirmed' => 1]) === '' && str_contains($state = answer(SETTINGS . '?ajax=1', $settings)['state'], 'is running until') && str_contains($state, 'Cancel it below'));
$window = (int)one("SELECT UniqueID FROM community_maintenance_schedule WHERE Reason = 'commtest now'");
check('  until it is cancelled, once', send(SETTINGS, $settings, ['action' => 'cancel', 'id' => $window, 'reason' => 'commtest r']) === '' && str_contains(answer(SETTINGS . '?ajax=1', $settings)['state'], 'The community is open.') && str_contains(send(SETTINGS, $settings, ['action' => 'cancel', 'id' => $window]), 'already been cancelled') && send(SETTINGS, $settings, ['action' => 'cancel', 'id' => 1]) === '');

// ------------------------------------------------------------------ IP addresses
site_of_the_test();
$log = fn(): int => (int)one("SELECT COUNT(*) FROM community_admin_log WHERE ActionType = 'view_addresses'");
$before = $log();
$all = request(SETTINGS, $settings, null, false)[1] . request(ADDRESSES, $settings, null, false)[1] . request(ADDRESSES . '&ajax=1', $settings)[1];
check('addresses: none without the permission, nor a way to them', !str_contains($all, '192.0.2.') && !str_contains($all, 'view=addresses') && $log() === $before);
$page = request(SETTINGS, $ip, null, false)[1];
check('  only them with this permission alone', str_contains($page, '192.0.2.100') && !str_contains($page, 'settings-body') && !str_contains($page, 'maintenanceState') && !str_contains($page, 'cms-community-views">') && $log() === $before + 1);
check('  with both: two views, and addresses only in theirs', !str_contains($page = request(SETTINGS, 1, null, false)[1], '192.0.2.') && str_contains($page, 'view=addresses') && $log() === $before + 1 && str_contains(request(ADDRESSES, 1, null, false)[1], '192.0.2.100') && $log() === $before + 2);
/** A list that is asked for by POST, as its script does. */
$listed = function (string $page, int $who, string $query, string $token = 'right'): array {
    parse_str($query, $filters);
    return json_decode(request($page, $who, ['action' => 'list', 'ajax' => 1, 'page' => 1, 'filters' => $filters, 'csrf_token' => $token])[1], true) ?: [];
};
foreach (['member=100' => 1, 'member=STEAM_0:0:101' => 1, 'member=Nick+anna' => 1, 'member=nobody' => 0, 'ip=192.0.2.10' => 2, 'action=client_login' => 1, 'to=2001-01-01' => 0] as $query => $count) check("  $query", $listed(ADDRESSES, $ip, $query)['total'] === "Entries: $count");
$wrong = [$listed(ADDRESSES, $ip, 'ip=192.0.2.10', 'wrong'), $listed(ADDRESSES, $settings, 'ip=192.0.2.10')];
check('  not without the token, nor without the permission', str_contains($wrong[0]['message'] ?? '', 'out of date') && !str_contains(json_encode($wrong), '192.0.2.'));
check('  a wrong date is refused in words', str_contains($listed(ADDRESSES, $ip, 'from=x')['tbody'], 'Give dates as'));
for ($i = 0; $i < 60; $i++) $community->exec("INSERT INTO community_ip_log (UserID, IPAddress, Action) VALUES (100, '192.0.2.100', 'login')");
$many = request(ADDRESSES, $ip, ['action' => 'list', 'filters' => ['ip' => '192.0.2.1', 'member' => 'nna'], 'csrf_token' => 'right'], false)[1];
check('  a search for an address is in no link, and not taken from the address of the page', !preg_match('/href="[^"]*192\.0/', $many) && preg_match('/href="[^"]*member=nna/', $many) === 1 && answer(ADDRESSES . '&ajax=1&ip=192.0.2.101', $ip)['total'] === 'Entries: 62');
$community->exec("INSERT INTO userregistry (UniqueID, UniqueUserName, AccountEmailAddress, ipaddress, AccountCreationTime) VALUES (990, 'x@pages.test', 'x@pages.test', '192.0.2.9', '01/02/2009 03:04:05')");
for ($i = 0; $i < 60; $i++) $community->exec("INSERT INTO community_ip_log (UserID, IPAddress, Action) VALUES (990, '192.0.2.9', 'login')");
$private = request(ADDRESSES, 1, ['action' => 'list', 'filters' => ['member' => 'x@pages'], 'csrf_token' => 'right'], false)[1];
$second = request(ADDRESSES, 1, ['action' => 'list', 'filters' => ['member' => 'x@pages'], 'page' => 2, 'csrf_token' => 'right'], false)[1];
check('  a name that is an email address is in no link: its pages are buttons of the form', str_contains($private, 'Entries: 60<') && str_contains($second, 'Entries: 60<') && !preg_match('/href="[^"]*(%40|@pages)/', $private . $second)
    && str_contains($private, '<button type="submit" form="search-form" name="page" value="2"'));
check('  nor taken from the address of the page', !str_contains(request(ADDRESSES . '&member=x%40pages', 1, null, false)[1], 'Entries: 60<'));
check('  nor in the log', one("SELECT COUNT(*) FROM community_admin_log WHERE ActionType = 'view_addresses' AND Details LIKE '%@%'") == 0 && one("SELECT COUNT(*) FROM community_admin_log WHERE ActionType = 'view_addresses' AND Details LIKE '%filtered by name'") == 2);
$community->exec('DELETE FROM community_ip_log WHERE UserID = 990');
$community->exec('DELETE FROM userregistry WHERE UniqueID = 990');
check('  each search is in the log, without the address', $log() === $before + 14 && one("SELECT COUNT(*) FROM community_admin_log WHERE ActionType = 'view_addresses' AND Details LIKE '%192.0%'") == 0);

// -------------------------------------------------------------------- statistics
$page = request(DASHBOARD . '?view=statistics', 1, null, false)[1];
check('statistics: the numbers and the newest accounts', str_contains($page, 'Play sessions') && str_contains($page, 'Entries in the activity log') && str_contains($page, 'commtest_page1299') && !preg_match('/192\.0\.2\.|example\.test/', $page) && str_contains(request(DASHBOARD, 1, null, false)[1], 'view=statistics'));
$page = request(DASHBOARD . '?view=statistics', $ip, null, false)[1];
check('  accounts, log and staff only for those who may see them', str_contains($page, 'Play sessions') && !str_contains($page, 'commtest_page') && !str_contains($page, 'Entries in the activity log') && !str_contains($page, 'Administrators and moderators'));
$wrong = array_filter(array_keys($admins), fn(int $id): bool => preg_match('/(Warning|Notice|Fatal error|Deprecated)<\/b>|SQLSTATE/', request(DASHBOARD . '?view=statistics', $id, null, false)[1]) === 1);
check('  no PHP messages' . implode(', ', $wrong), !$wrong);

// ------------------------------------------- what members write is no template code
content_of_the_test();
site_of_the_test();
$twig = 'A {{ 7*7 }} {{ {% endverbatim %} {BASE} Z';
$community->prepare('UPDATE friends_registry SET nickname = ? WHERE accountID = 101')->execute([$twig]);
$community->prepare('UPDATE friends_groups SET name = ? WHERE UniqueID = 1')->execute([$twig]);
$community->prepare('UPDATE community_violation_reports SET problemDescription = ? WHERE UniqueID = 1')->execute([$twig]);
$community->prepare('INSERT INTO community_ip_log (UserID, IPAddress, Action, UserAgent) VALUES (101, ?, ?, ?)')->execute(['192.0.2.234', 'client_login', $twig]);
$cached = function () use ($site): array {
    $found = [];
    foreach (is_dir("$site/cms/cache") ? new RecursiveIteratorIterator(new RecursiveDirectoryIterator("$site/cms/cache", FilesystemIterator::SKIP_DOTS)) : [] as $file) $found[$file->getPathname()] = (string)file_get_contents($file->getPathname());
    return $found;
};
$q = '&q=' . rawurlencode($twig);
$places = ['nickname' => MEMBERS . '?by=id&q=101', 'nickname in the log of addresses' => ADDRESSES, 'group name' => GROUPS . '?q=commtest_one', 'report text' => REPORTS, 'searched member' => MEMBERS . '?by=name' . $q, 'searched group' => GROUPS . '?x=1' . $q, 'searched text in the log of addresses' => ADDRESSES . '&member=' . rawurlencode($twig), 'searched text' => CONTENT . '?x=1' . $q, 'searched game' => APPEARANCE . '?x=1' . $q];
foreach ($places as $name => $page) {
    [$status, $body] = request($page, 1, null, false);
    check("no template code: $name appears as it was typed", $status === 200 && str_contains($body, $twig) && str_contains($body, '</html>'));
}
$body = request(ADDRESSES, 1, null, false)[1];
check('  the browser name too', substr_count($body, $twig) >= 2 && str_contains($body, '192.0.2.234'));
$files = $cached();
check('  no address, token or page of the panel is in the cache folder', $files && !array_filter($files, fn(string $text): bool => str_contains($text, '192.0.2.') || str_contains($text, 'Universal Admin') || str_contains($text, 'cms-community')));
foreach (['?by=name&q=other1', '?by=name&q=other2'] as $query) request(MEMBERS . $query, 1, null, false);
request(ADDRESSES . '&ip=192.0.2.1', 1, null, false);
check('  opening pages adds no file there', array_keys($cached()) === array_keys($files));
$db->exec("INSERT INTO settings (`key`, value) VALUES ('enable_cache', '1') ON DUPLICATE KEY UPDATE value = '1'");
request(ADDRESSES, 1, null, false);
check('  nor with the cache for pages switched on', array_keys($cached()) === array_keys($files));
$db->exec("DELETE FROM settings WHERE `key` = 'enable_cache'");
$community->exec("UPDATE friends_registry SET nickname = 'Nick bob' WHERE accountID = 101");

// ------------------------------------------------------------------------- texts
ManageRestrict($community, ManageActor::cms(1, 'all', null, null), 103, 'mute', 'r', 3);
$page = request(MEMBERS, 4, null, false)[1];
check('texts are translated, a wrong % does no harm', str_contains($page, '<h2>Mitglieder</h2>') && str_contains($page, 'Stumm') && str_contains($page, '100% von 308'));
check('messages too', send(MODERATORS, 4, ['action' => 'dismiss', 'id' => 101]) === '400 Kein Moderator.');

// ---------------------------------------------------------- without the community
$community->exec('DROP TABLE community_member_restrictions');
check('an older database: the new pages open', !array_filter([GROUPS, REPORTS, CONTENT, LOG], fn(string $page): bool => request($page, 1, null, false)[0] !== 200));
check('an older database: the pages open', request(MEMBERS, 1, null, false)[0] === 200 && request(DASHBOARD, 1, null, false)[0] === 200 && (answer(MEMBERS . '?ajax=1&member=100', 1)['ok'] ?? false));
$community->exec('RENAME TABLE friends_registry TO friends_registry_off');
$bodies = [request(MEMBERS, 1, null, false), request(MEMBERS . '?ajax=1', 1), request(MEMBERS, 1, ['action' => 'edit', 'id' => 100, 'fields' => ['nickname' => 'x'], 'csrf_token' => 'right'])];
check('a failing query: a plain message, and the details only in the log', array_column($bodies, 0) === [500, 500, 500] && !preg_match('/SQLSTATE|friends_registry|PDO|\.php/', implode(array_column($bodies, 1))) && str_contains($bodies[0][1], 'This did not work.')
    && str_contains((string)$db->query('SELECT message FROM error_logs ORDER BY id DESC LIMIT 1')->fetchColumn(), 'friends_registry'));
$db->exec('DROP DATABASE ' . CMS_COMMUNITY_DATABASE);
[$status, $body] = request(MEMBERS, 1, null, false);
check('without its database: a message', $status === 503 && str_contains($body, 'not available at the moment') && !str_contains($body, 'SQLSTATE'));
