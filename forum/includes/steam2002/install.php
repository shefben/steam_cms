<?php
/**
 * Builds (or rebuilds) the 2002_v1 and 2002_v2 styles. From the forum folder:
 *     php includes/steam2002/install.php
 *
 * Safe to run again after editing templates/*.tpl: styles, templates and
 * plugins are replaced, boards and topics are only created once.
 */
if (PHP_SAPI != 'cli') { exit; }
error_reporting(E_ERROR | E_PARSE);
define('VB_AREA', 'Maint'); define('THIS_SCRIPT', 'steam2002_install'); define('SKIP_SESSIONCREATE', 1); define('NOCOOKIES', 1);
$_SERVER += array('REMOTE_ADDR' => '127.0.0.1', 'HTTP_HOST' => 'localhost', 'REQUEST_URI' => '/', 'REQUEST_METHOD' => 'GET', 'HTTP_USER_AGENT' => 'cli');
define('CWD', getcwd());
require('./includes/init.php');
require_once(DIR . '/includes/adminfunctions.php');
require_once(DIR . '/includes/adminfunctions_template.php');
require_once(DIR . '/includes/functions_databuild.php');
require_once(DIR . '/includes/steam2002/steam2002.php');
$vbulletin->userinfo = array('userid' => 0, 'username' => 'steam2002', 'permissions' => array('adminpermissions' => 0)) + (array)$vbulletin->userinfo;

$db   = $vbulletin->db;
$p    = TABLE_PREFIX;
$here = DIR . '/includes/steam2002';
$data = json_decode(file_get_contents("$here/archive.json"), true);
$text = function ($s) { return htmlspecialchars_uni(mb_convert_encoding($s, 'Windows-1252', 'UTF-8')); };
$say  = function ($s) { fwrite(STDOUT, "$s\n"); };

// -------------------------------------------------------------------- tables
$db->query_write("CREATE TABLE IF NOT EXISTS {$p}steam2002_author (
	username VARCHAR(100) NOT NULL PRIMARY KEY, posts INT UNSIGNED NOT NULL DEFAULT 0, donor TINYINT NOT NULL DEFAULT 0) ENGINE=MyISAM");
$db->query_write("CREATE TABLE IF NOT EXISTS {$p}steam2002_moderator (
	forumid SMALLINT UNSIGNED NOT NULL, displayorder SMALLINT UNSIGNED NOT NULL, username VARCHAR(100) NOT NULL, PRIMARY KEY (forumid, displayorder)) ENGINE=MyISAM");
foreach ($data['authors'] AS $name => $a)
{
	$db->query_write("REPLACE INTO {$p}steam2002_author VALUES ('" . $db->escape_string($name) . "', " . intval($a['posts']) . ", " . intval($a['donor']) . ")");
}

// -------------------------------------------------------------------- styles
$colours = array(
	'v1' => array('width' => '600',  'head' => '#001052', 'headtext' => '#E2E3E6', 'row' => '#606275', 'dot' => '#6b6d84', 'baredot' => '6b6d84',
		'page' => 'silver', 'text' => 'white', 'link' => '#B8C2AE', 'vlink' => '#B8C2AE', 'hover' => '#FAAE4C', 'signup' => 'Signup',
		'end' => "</p>\n", 'postclose' => "</p></td>\n</tr>\n</table>\n\n\n"),
	'v2' => array('width' => '100%', 'head' => '#424B3C', 'headtext' => '#EBEDEA', 'row' => '#424B3C', 'dot' => '#4C5844', 'baredot' => '4C5844',
		'page' => '#626d5c', 'text' => '#c4cabe', 'link' => '#bfba50', 'vlink' => '#938f3c', 'hover' => '#938f3c', 'signup' => 'Create Account',
		'end' => "</td>\n</tr>\n</table>\n", 'postclose' => "</td>\n</tr>\n</table>\n</div>\n\n\n\n"),
);
$titles = array('v1' => '2002_v1 Steam Message Board (Chatbear)', 'v2' => '2002_v2 Steam Support Forums (Chatbear)');
$config = array('styles' => array(), 'forums' => array());

foreach ($colours AS $skin => $c)
{
	$style = $db->query_first("SELECT styleid FROM {$p}style WHERE title = '" . $db->escape_string($titles[$skin]) . "'");
	if ($style) { $styleid = intval($style['styleid']); }
	else
	{
		$db->query_write("INSERT INTO {$p}style (title, parentid, parentlist, userselect, displayorder, type)
			VALUES ('" . $db->escape_string($titles[$skin]) . "', 2, '', 1, 1, 'standard')");
		$styleid = $db->insert_id();
		$db->query_write("UPDATE {$p}style SET parentlist = '$styleid,2,-1' WHERE styleid = $styleid");
	}
	$config['styles'][$styleid] = $skin;

	$header = file_get_contents("$here/templates/{$skin}_header.tpl");
	$footer = file_get_contents("$here/templates/{$skin}_footer.tpl");
	$body   = strpos($header, '<body');
	$after  = strpos($header, '>', $body) + 1;
	$post   = $footer;
	// that page was served without its last closing tags
	$post = $skin == 'v2' ? str_replace("</div>\n</body>", "\n</body>", $post) : str_replace('</td></tr></table></body>', '</body>', $post);
	$macro = array(
		'@@open@@'      => $header,
		'@@openfull@@'  => str_replace('</head>', "{vb:raw headinclude}\n</head>", $header),
		'@@close@@'     => $c['end'] . $footer,
		'@@postclose@@' => $c['postclose'] . $post,
	);
	foreach ($c AS $name => $value) { if (!isset($macro["@@$name@@"])) { $macro["@@$name@@"] = $value; } }

	$templates = array(
		'header' => substr($header, $after),
		// vBulletin's own pages write their </body></html> after the footer
		'footer' => $c['end'] . preg_replace('~</body>\s*</html>\s*$~', '', $footer),
	);
	foreach (glob("$here/templates/*.tpl") AS $file)
	{
		$name = basename($file, '.tpl');
		if (!preg_match('/^v\d_/', $name)) { $templates[$name] = rtrim(strtr(file_get_contents($file), $macro), "\n") . "\n"; }
	}
	$db->query_write("DELETE FROM {$p}template WHERE styleid = $styleid");
	foreach ($templates AS $name => $source)
	{
		$errors = array();
		$compiled = compile_template($source, false, $errors);
		if ($errors) { $say("template $name: " . print_r($errors, true)); }
		$db->query_write("INSERT INTO {$p}template (styleid, title, template, template_un, templatetype, dateline, username, version, product)
			VALUES ($styleid, '" . $db->escape_string($name) . "', '" . $db->escape_string($compiled) . "', '" . $db->escape_string($source) . "',
				'template', " . TIMENOW . ", 'steam2002', '" . $db->escape_string($vbulletin->options['templateversion']) . "', 'steam2002')");
	}
	$say("$titles[$skin]: style $styleid, " . count($templates) . ' templates');
}

// -------------------------------------------------------------------- boards and archived topics
$like  = $db->query_first("SELECT options FROM {$p}forum WHERE forumid = 13");
$board = $db->query_first("SELECT options FROM {$p}forum WHERE forumid = 17");
$names = array('v1' => 'Steam Message Board (January 2002)', 'v2' => 'Steam Support Forums (April 2002)');
$addforum = function ($title, $description, $parent, $order, $options, $counts = array()) use ($db, $p)
{
	$db->query_write("INSERT INTO {$p}forum (title, title_clean, description, description_clean, parentid, parentlist, childlist, displayorder, options, daysprune, defaultsortfield, defaultsortorder, threadcount, replycount)
		VALUES ('" . $db->escape_string($title) . "', '" . $db->escape_string(strip_tags($title)) . "', '" . $db->escape_string($description) . "', '" . $db->escape_string(strip_tags($description)) . "',
		$parent, '', '', $order, $options, -1, 'lastpost', 'desc', " . intval(isset($counts[0]) ? $counts[0] : 0) . ", " . intval(isset($counts[1]) ? $counts[1] : 0) . ")");
	return $db->insert_id();
};
$note = '[i]The text of this message was not preserved in the archive.[/i]';
foreach ($names AS $skin => $title)
{
	$cat = $db->query_first("SELECT forumid FROM {$p}forum WHERE title = '" . $db->escape_string($title) . "' AND parentid = -1");
	if ($cat) { $config['forums'][$skin] = intval($cat['forumid']); continue; }

	// display order 0 keeps the category out of every other style's listing
	$catid = $config['forums'][$skin] = $addforum($title, '', -1, 0, intval($like['options']));
	foreach ($data['boards'][$skin] AS $n => $b)
	{
		$forumid = $addforum($text($b['name']), $text($b['description']), $catid, $n + 1, intval($board['options']), array($b['topics'], $b['posts']));
		$last = array('time' => $b['updated'], 'title' => '', 'id' => 0, 'post' => 0, 'by' => '');
		foreach ((array)$data['moderators'][$skin][$b['id']] AS $o => $name)
		{
			$db->query_write("INSERT INTO {$p}steam2002_moderator VALUES ($forumid, $o, '" . $db->escape_string($name) . "')");
		}
		foreach ((array)$data['topics'][$skin][$b['id']] AS $t)
		{
			$by = $db->escape_string($text($t['author']));
			$tt = $db->escape_string($text($t['title']));
			$db->query_write("INSERT INTO {$p}thread (title, lastpost, forumid, open, replycount, postusername, postuserid, lastposter, dateline, visible, postercount)
				VALUES ('$tt', $t[updated], $forumid, 1, " . ($t['posts'] - 1) . ", '$by', 0, '$by', $t[created], 1, 1)");
			$threadid = $db->insert_id();
			$db->query_write("INSERT INTO {$p}post (threadid, username, userid, title, dateline, pagetext, allowsmilie, visible, ipaddress)
				VALUES ($threadid, '$by', 0, '$tt', $t[created], '" . $db->escape_string($note) . "', 0, 1, '')");
			$postid = $db->insert_id();
			$db->query_write("UPDATE {$p}thread SET firstpostid = $postid, lastpostid = $postid WHERE threadid = $threadid");
			if (!$last['id']) { $last = array('time' => $b['updated'], 'title' => $tt, 'id' => $threadid, 'post' => $postid, 'by' => $by); }
		}
		$db->query_write("UPDATE {$p}forum SET lastpost = $last[time], lastthread = '$last[title]', lastthreadid = $last[id], lastpostid = $last[post], lastposter = '$last[by]' WHERE forumid = $forumid");
	}
	$say("$title: category $catid, " . count($data['boards'][$skin]) . ' boards');
}

// -------------------------------------------------------------------- plugins
$plugins = array(
	'style_fetch'             => '$styleid = steam2002::cms_styleid($styleid);',
	'init_startup_session_setup_start'    => 'steam2002::session_start($vbulletin);',
	'init_startup_session_setup_complete' => 'steam2002::session_ready($vbulletin);',
	'forumhome_complete'      => '$forumbits = steam2002::boards();',
	'forumdisplay_start'      => 'steam2002::board_start();',
	'threadbit_process'       => 'steam2002::thread($thread);',
	'forumdisplay_complete'   => 'vB_Template::preRegister("FORUMDISPLAY", array("cb" => steam2002::board($foruminfo, $totalthreads, $vbulletin->GPC["pagenumber"], 40)));',
	'showthread_start'        => 'steam2002::thread_start();',
	'postbit_display_complete' => 'steam2002::post($post, is_array($this->thread) ? $this->thread : array("threadid" => 0, "forumid" => 0, "title" => $post["title"]));',
	'showthread_complete'     => 'vB_Template::preRegister("SHOWTHREAD", array("cb" => steam2002::topic($thread, $foruminfo["forumid"], $vbulletin->GPC["pagenumber"])));',
	'newthread_start'         => 'steam2002::newthread($foruminfo);',
	'newthread_form_complete' => 'steam2002::post_form("newthread.php?do=postthread&amp;f=" . $foruminfo["forumid"], "subject", array("do" => "postthread", "f" => $foruminfo["forumid"]), $subject, $newpost["message"], $postpreview);',
	'newreply_start'          => 'steam2002::newreply($threadinfo, $foruminfo, $postinfo);',
	'newreply_form_complete'  => 'steam2002::reply_form($threadinfo, $postid, $title, $newpost["message"], $postpreview);',
	'editpost_edit_complete'  => 'steam2002::editpost($postid, $title, $newpost["message"], $postpreview, !empty($show["deletepostoption"]));',
	'search_intro'            => 'steam2002::search_form(is_array($errors) ? $errors : array());',
	'misc_start'              => 'if ($_REQUEST["do"] == "chatbear") { steam2002::misc(); }',
	'private_messagelist_messagebit' => '$pm["cb_date"] = steam2002::date($pm["dateline"]); $pm["cb_user"] = (trim((string)$userbit) !== "" ? $userbit : steam2002::author($pm["fromusername"], $pm["fromuserid"], 0));',
	'error_nopermission'      => 'vB_Template::preRegister("STANDARD_ERROR", array("cb" => steam2002::error_vars()));',
	'error_generic'           => 'vB_Template::preRegister("STANDARD_ERROR", array("cb" => steam2002::error_vars())); vB_Template::preRegister("STANDARD_ERROR_LOGIN", array("cb" => steam2002::error_vars()));',
	'global_complete'         => '$output = steam2002::output($output);',
);
$db->query_write("REPLACE INTO {$p}product (productid, title, description, version, active, url, versioncheckurl)
	VALUES ('steam2002', '2002 Steam message boards', 'The 2002_v1 and 2002_v2 styles (Chatbear era).', '1.0', 1, '', '')");
$db->query_write("DELETE FROM {$p}plugin WHERE product = 'steam2002' AND title NOT LIKE 'Era filter:%'");
foreach ($plugins AS $hook => $code)
{
	// first in line (an older plugin on forumhome_complete dies), but last to touch the finished page;
	// the two session hooks run before the style is known (they act on the 2002 forms only), style_fetch picks it
	$if = (strpos($hook, 'init_') === 0 OR $hook == 'style_fetch') ? '' : 'if (steam2002::skin()) ';
	$db->query_write("INSERT INTO {$p}plugin (title, hookname, phpcode, product, devkey, active, executionorder)
		VALUES ('2002 styles: $hook', '$hook', '" . $db->escape_string("require_once(DIR . '/includes/steam2002/steam2002.php'); $if{ $code }") . "', 'steam2002', '', 1, " . ($hook == 'global_complete' ? 9 : 1) . ")");
}
// CMS theme (year * 10 + version) from which each style is used
$config['themes'] = array(0 => array_search('v1', $config['styles']), 20022 => array_search('v2', $config['styles']));
foreach (array(
	20031 => '2003 Steam Forums (vB2.2.9 era)',  // 2003
	20040 => '2004 Steam Forums (vB2 era)',      // 2004, 2005
	20061 => 'Current Style',                    // 2006 - 2008: the v4 storefront look
	20090 => '2010 UI update beta',              // 2009 and later
) AS $from => $title)
{
	$style = $db->query_first("SELECT styleid FROM {$p}style WHERE title = '" . $db->escape_string($title) . "'");
	if ($style) { $config['themes'][$from] = intval($style['styleid']); }
	else { $say("no style called \"$title\""); }
}
file_put_contents("$here/config.php", "<?php\n// written by install.php: style id => skin, skin => forum category, CMS theme => style id\nreturn " . var_export($config, true) . ";\n");

// -------------------------------------------------------------------- caches
ob_start();
build_forum_permissions();
vBulletinHook::build_datastore($db);
build_product_datastore();
build_template_parentlists();
foreach (array_keys($config['styles']) AS $styleid)
{
	build_style($styleid, '', array('docss' => 1, 'dostylevars' => 1, 'doreplacements' => 1, 'doposteditor' => 1), "$styleid,2,-1");
}
build_style_datastore();
ob_end_clean();
$say('done: ' . json_encode($config));
