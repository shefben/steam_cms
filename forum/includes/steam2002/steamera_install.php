<?php
/**
 * Adds the era filter (steamera.php) to the board: tables, option, plugins.
 * From the forum folder, safe to run again:
 *     php includes/steam2002/steamera_install.php
 */
if (PHP_SAPI != 'cli') { exit; }
error_reporting(E_ERROR | E_PARSE);
define('VB_AREA', 'Maint'); define('THIS_SCRIPT', 'steamera_install'); define('SKIP_SESSIONCREATE', 1); define('NOCOOKIES', 1);
$_SERVER += array('REMOTE_ADDR' => '127.0.0.1', 'HTTP_HOST' => 'localhost', 'REQUEST_URI' => '/', 'REQUEST_METHOD' => 'GET', 'HTTP_USER_AGENT' => 'cli');
define('CWD', getcwd());
require('./includes/init.php');
require_once(DIR . '/includes/adminfunctions.php');
require_once(DIR . '/includes/adminfunctions_language.php');
require_once(DIR . '/includes/adminfunctions_options.php');
require_once(DIR . '/includes/steam2002/steam2002.php');
require_once(DIR . '/includes/steam2002/steamera.php');
$vbulletin->userinfo = array('userid' => 0, 'username' => 'steam2002', 'permissions' => array('adminpermissions' => 0)) + (array)$vbulletin->userinfo;
$db = $vbulletin->db;
$p  = TABLE_PREFIX;

// -------------------------------------------------------------------- tables
$last = "lastpost INT UNSIGNED NOT NULL DEFAULT 0, lastposter VARCHAR(100) NOT NULL DEFAULT '', lastposterid INT UNSIGNED NOT NULL DEFAULT 0, lastpostid INT UNSIGNED NOT NULL DEFAULT 0";
$db->query_write("CREATE TABLE IF NOT EXISTS {$p}steamera_state (id TINYINT NOT NULL PRIMARY KEY, cutoff INT NOT NULL DEFAULT 0,
	members INT UNSIGNED NOT NULL DEFAULT 0, newuserid INT UNSIGNED NOT NULL DEFAULT 0, newusername VARCHAR(100) NOT NULL DEFAULT '') ENGINE=MyISAM DEFAULT CHARSET=latin1");
$db->query_write("CREATE TABLE IF NOT EXISTS {$p}steamera_thread (threadid INT UNSIGNED NOT NULL PRIMARY KEY, $last,
	replycount INT NOT NULL DEFAULT 0, eralastpost INT UNSIGNED NOT NULL DEFAULT 0, eralastpostid INT UNSIGNED NULL, eralastuserid INT UNSIGNED NOT NULL DEFAULT 0) ENGINE=MyISAM DEFAULT CHARSET=latin1");
$db->query_write("CREATE TABLE IF NOT EXISTS {$p}steamera_forum (forumid SMALLINT UNSIGNED NOT NULL PRIMARY KEY, $last,
	threadcount INT NOT NULL DEFAULT 0, replycount INT NOT NULL DEFAULT 0, lastthread VARCHAR(250) NOT NULL DEFAULT '', lastthreadid INT UNSIGNED NOT NULL DEFAULT 0,
	lasticonid SMALLINT NOT NULL DEFAULT 0, lastprefixid VARCHAR(25) NOT NULL DEFAULT '') ENGINE=MyISAM DEFAULT CHARSET=latin1");
$db->query_write("CREATE TABLE IF NOT EXISTS {$p}steamera_opened (forumid SMALLINT UNSIGNED NOT NULL PRIMARY KEY, created INT UNSIGNED NOT NULL) ENGINE=MyISAM DEFAULT CHARSET=latin1");
$db->query_write("INSERT IGNORE INTO {$p}steamera_state (id, cutoff) VALUES (1, 0)");

// When was each forum opened? The archive has no date, but forum ids were handed
// out in order: a forum is no younger than the forums with higher ids. Skipping
// the oldest 5% of a forum's topics leaves out those moved in from elsewhere;
// 314 is an archive of old announcements.
$boards = array_map('intval', array_merge(array(0), steam2002::config()['forums']));
$dates = array();
$rows = $db->query_read("
	SELECT forumid, MIN(dateline) AS created FROM (
		SELECT forumid, dateline, PERCENT_RANK() OVER (PARTITION BY forumid ORDER BY dateline) AS part, COUNT(*) OVER (PARTITION BY forumid) AS topics
		FROM {$p}thread WHERE visible = 1 AND dateline < " . steamera::ARCHIVE_END . ") AS r
	WHERE part >= 0.05 AND topics >= 15 AND forumid <> 314 GROUP BY forumid");
while ($row = $db->fetch_array($rows)) { $dates[$row['forumid']] = $row['created']; }
$db->query_write("DELETE FROM {$p}steamera_opened");
$created = steamera::ARCHIVE_END - 1;
$hidden = 0;
$rows = $db->query_read("SELECT forumid, parentid FROM {$p}forum ORDER BY forumid DESC");
while ($row = $db->fetch_array($rows))
{
	$id = intval($row['forumid']);
	if ($id <= steamera::FIRST_FORUMS OR in_array($id, $boards, true) OR in_array(intval($row['parentid']), $boards, true)) { continue; }
	if (isset($dates[$id])) { $created = min($created, $dates[$id]); }
	$db->query_write("INSERT INTO {$p}steamera_opened VALUES ($id, $created)");
	$hidden++;
}
echo "$hidden forums dated\n";

// -------------------------------------------------------------------- option
$db->query_write("REPLACE INTO {$p}settinggroup (grouptitle, displayorder, product, volatile) VALUES ('steamera', 5, 'steam2002', 1)");
$db->query_write("INSERT IGNORE INTO {$p}setting (varname, grouptitle, value, defaultvalue, datatype, optioncode, displayorder, advanced, volatile, validationcode, blacklist, product)
	VALUES ('steamera_mode', 'steamera', '1', '1', 'number', 'select:piped\n1|steamera_mode_era\n0|steamera_mode_all', 10, 0, 1, '', 0, 'steam2002')");
foreach (array(
	'settinggroup_steamera'      => 'Steam Era (Posts by Date)',
	'setting_steamera_mode_title' => 'Posts Shown on the Forum',
	'setting_steamera_mode_desc' => 'Show only the threads, replies, forums and members that existed on the date of the blob STMServer is running, or the whole archive (2002 to 2010) at all times. Nothing is deleted either way. The first page view after a change takes a few seconds longer while the counters are brought to the date.',
	'steamera_mode_era'          => 'Only up to the date of the selected blob',
	'steamera_mode_all'          => 'All posts, all the time',
) AS $name => $text)
{
	$db->query_write("DELETE FROM {$p}phrase WHERE varname = '$name' AND languageid = -1");
	$db->query_write("INSERT INTO {$p}phrase (languageid, varname, text, fieldname, product, username, dateline, version)
		VALUES (-1, '$name', '" . $db->escape_string($text) . "', '" . (strpos($name, 'setting') === 0 ? 'vbsettings' : 'cpoption') . "', 'steam2002', 'steam2002', " . TIMENOW . ", '1.0')");
}
// the style follows the CMS theme, so there is nothing to choose
$db->query_write("UPDATE {$p}setting SET value = '0' WHERE varname = 'allowchangestyles'");

// -------------------------------------------------------------------- plugins
$load = "require_once(DIR . '/includes/steam2002/steam2002.php'); require_once(DIR . '/includes/steam2002/steamera.php'); ";
$db->query_write("DELETE FROM {$p}plugin WHERE product = 'steam2002' AND title LIKE 'Era filter:%'");
foreach (array('init_startup' => 'steamera::start($vbulletin);', 'newpost_complete' => 'steamera::posted($type, $post, $threadinfo);') AS $hook => $code)
{
	$db->query_write("INSERT INTO {$p}plugin (title, hookname, phpcode, product, devkey, active, executionorder)
		VALUES ('Era filter: $hook', '$hook', '" . $db->escape_string($load . $code) . "', 'steam2002', '', 1, 1)");
}
ob_start();
vBulletinHook::build_datastore($db);
build_options();
build_language(-1);
ob_end_clean();
echo "done\n";
