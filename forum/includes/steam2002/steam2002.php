<?php
/**
 * Runtime for the two 2002 Steam message board styles (Chatbear era):
 *   v1  January 2002, blue/silver     v2  April 2002, black/olive
 *
 * Called from the plugins of the "steam2002" product; every entry point does
 * nothing unless one of the two styles is showing. install.php builds the
 * styles, plugins, boards and archived topics, and writes config.php.
 */
class steam2002
{
	/** Special codes listed on the archived "Post Message" page => BB code. */
	const CODES = array(
		'~b\[(.+?)\]b~s' => '[b]$1[/b]',  '~i\[(.+?)\]i~s' => '[i]$1[/i]',  '~u\[(.+?)\]u~s' => '[u]$1[/u]',
		'~-\[(.+?)\]-~s' => '[s]$1[/s]',  '~q\[(.+?)\]q~s' => '[indent]$1[/indent]',
		'~\+\[(.+?)\]\+\r?\n?~s' => '[list][*]$1[/list]', '~c\[(.+?)\]c~s' => '[code]$1[/code]',
		'~1\{(.+?)\}1~s' => '[color=#d6e4e2]$1[/color]', '~2\{(.+?)\}2~s' => '[color=#eecfcc]$1[/color]',
		'~3\{(.+?)\}3~s' => '[color=#cceed2]$1[/color]', '~4\{(.+?)\}4~s' => '[color=#cfd5f5]$1[/color]',
	);

	/** Set when an email/password typed into a page was wrong. */
	public static $loginerror = '';
	private static $login = null;
	private static $config = null;

	public static function config()
	{
		if (self::$config === null)
		{
			self::$config = (is_file(DIR . '/includes/steam2002/config.php') ? include(DIR . '/includes/steam2002/config.php') : array('styles' => array(), 'forums' => array()));
		}
		return self::$config;
	}

	/** 'v1', 'v2' or false when another style is showing. */
	public static function skin()
	{
		$config = self::config();
		return (defined('STYLEID') AND isset($config['styles'][STYLEID])) ? $config['styles'][STYLEID] : false;
	}

	// ------------------------------------------------------------------ forum style of the CMS theme

	/** A setting of the CMS: "theme" ("2004", "2006_v2") or "CDRDATE" (12/31/2005); '' when the CMS can't be read. */
	public static function cms_setting($name)
	{
		static $settings = null;
		if ($settings === null)
		{
			$settings = array();
			$file = dirname(DIR) . '/cms/config.php';
			$cms  = is_file($file) ? include($file) : false;
			if (is_array($cms))
			{
				try
				{
					$db = new PDO("mysql:host=$cms[host];port=$cms[port];dbname=$cms[dbname]", $cms['user'], $cms['pass'],
						array(PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_TIMEOUT => 2));
					$settings = $db->query("SELECT `key`, value FROM settings WHERE `key` IN ('theme', 'CDRDATE')")->fetchAll(PDO::FETCH_KEY_PAIR);
				}
				catch (Exception $e) { }
			}
		}
		return isset($settings[$name]) ? (string)$settings[$name] : '';
	}

	/**
	 * Style to show instead of $styleid: always the one of the active CMS theme's
	 * year, whatever the member, a cookie, ?styleid=N or a phone asks for. Only
	 * style sheets are left alone (they name the style they belong to).
	 */
	public static function cms_styleid($styleid)
	{
		global $vbulletin;
		if (THIS_SCRIPT == 'css') { return $styleid; }
		$config = self::config();
		if (empty($config['themes']) OR !preg_match('/^(\d{4})(?:_v(\d+))?$/', self::cms_setting('theme'), $m)) { return $styleid; }
		$rank = $m[1] * 10 + (isset($m[2]) ? $m[2] : 0);
		foreach ($config['themes'] AS $from => $id)
		{
			if ($rank >= $from) { $styleid = $id; }
		}
		$vbulletin->userinfo['styleid'] = $styleid;
		return $styleid;
	}

	// ------------------------------------------------------------------ small helpers

	public static function h($text) { return htmlspecialchars_uni((string)$text); }

	/** Board clock, e.g. "Feb 2, 01:37". */
	public static function date($time)
	{
		// not vbdate(): it applies this server's daylight saving rules to the old dates
		return $time ? gmdate('M j, H:i', $time + (float)$GLOBALS['vbulletin']->userinfo['tzoffset'] * 3600) : '';
	}

	public static function rank($posts)
	{
		// consistent with every "Posts: N ; Rank: X" in the archived listings
		foreach (array(500 => 'Guru', 400 => 'Graduate', 300 => 'Apprentice', 200 => 'Amateur', 100 => 'Novice') AS $min => $rank)
		{
			if ($posts >= $min) { return $rank; }
		}
		return 'Bearcub';
	}

	private static function dot() { return self::skin() == 'v1' ? '#6b6d84' : '#4C5844'; }

	public static function view()
	{
		$view = isset($_REQUEST['view']) ? $_REQUEST['view'] : '';
		return in_array($view, array('threads', 'flatnew', 'flatold'), true) ? $view : 'flatold';
	}

	public static function button($name, $width, $url, $alt = '')
	{
		return '<a href="' . $url . '"><img' . ($alt ? ' alt="' . $alt . '"' : '') . ' border="0" height="19" src="2002_images/' . $name . '.gif" width="' . $width . '"/></a>';
	}

	private static function rows($query)
	{
		global $vbulletin;
		$rows = array();
		$result = $vbulletin->db->query_read_slave($query);
		while ($row = $vbulletin->db->fetch_array($result)) { $rows[] = $row; }
		return $rows;
	}

	/** Render one of the style's templates as the whole page. */
	public static function page($template, $vars)
	{
		$templater = vB_Template::create($template);
		$templater->register('cb', $vars);
		print_output($templater->render());
		exit;
	}

	/** A page that only says something. */
	public static function message($title, $html, $return = 'index.php')
	{
		self::page('chatbear_page', array('title' => $title, 'intro' => $html, 'body' => '', 'return' => $return));
	}

	// ------------------------------------------------------------------ people

	/** Archived members by lower-case name: posts, donor star. */
	private static function authors()
	{
		static $authors = null;
		if ($authors === null)
		{
			$authors = array();
			foreach (self::rows("SELECT * FROM " . TABLE_PREFIX . "steam2002_author") AS $row)
			{
				$authors[strtolower($row['username'])] = $row;
			}
		}
		return $authors;
	}

	/** Board moderators as the archived listing names them. */
	public static function moderators($forumid)
	{
		static $cache = array();
		if (!isset($cache[$forumid]))
		{
			$cache[$forumid] = array();
			foreach (self::rows("SELECT username FROM " . TABLE_PREFIX . "steam2002_moderator WHERE forumid = " . intval($forumid) . " ORDER BY displayorder") AS $row)
			{
				$cache[$forumid][] = $row['username'];
			}
		}
		return $cache[$forumid];
	}

	public static function user_url($username, $forumid = 0)
	{
		return 'misc.php?do=chatbear&amp;page=userinfo&amp;user=' . rawurlencode(unhtmlspecialchars($username)) . ($forumid ? '&amp;boardid=' . intval($forumid) : '');
	}

	/** Author link with the "Posts ; Rank" tooltip, donor star and moderator highlight. */
	public static function author($username, $userid, $forumid)
	{
		static $counts = array();
		$name = strtolower(unhtmlspecialchars($username));
		$authors = self::authors();
		$posts = isset($authors[$name]) ? $authors[$name]['posts'] : 0;
		if ($userid)
		{
			if (!isset($counts[$userid]))
			{
				$user = $GLOBALS['vbulletin']->db->query_first_slave("SELECT posts FROM " . TABLE_PREFIX . "user WHERE userid = " . intval($userid));
				$counts[$userid] = intval($user['posts']);
			}
			$posts = $counts[$userid];
		}
		$out = '<a href="' . self::user_url($username, $forumid) . '" title="Posts: ' . $posts . ' ; Rank: ' . self::rank($posts) . '">' . $username . '</a>';
		if (!$userid AND !empty($authors[$name]['donor']))
		{
			$out .= '<a href="misc.php?do=chatbear&amp;page=donations"><img alt="I helped save Chatbear!" border="0" height="10" src="2002_images/emoticons/star.gif" width="11"/></a>';
		}
		if (in_array($name, array_map('strtolower', self::moderators($forumid)), true))
		{
			$out = '<span style="background-color: ' . (self::skin() == 'v1' ? '#3C4770' : '#363e31') . '">&nbsp;&nbsp;&nbsp;' . $out . '&nbsp;&nbsp;&nbsp;</span>';
		}
		return $out;
	}

	// ------------------------------------------------------------------ signing in from any form

	/**
	 * Before the session starts: the 2002 forms carry their own email and password.
	 * A correct pair signs the visitor in through vBulletin's own cookie login.
	 */
	public static function session_start($vbulletin)
	{
		self::search_request();
		if (empty($_POST['chatbear'])) { return; }

		if (isset($_POST['message']) AND is_string($_POST['message']))
		{
			$_POST['message'] = preg_replace(array_keys(self::CODES), array_values(self::CODES), $_POST['message']);
		}
		$email = isset($_POST['email']) ? trim((string)$_POST['email']) : '';
		$pass  = isset($_POST['password']) ? (string)$_POST['password'] : '';
		if ($pass === '' OR $email === '') { return; }	// the archived members have no email address

		require_once(DIR . '/includes/functions_login.php');
		if (verify_strike_status($email, true) === false)
		{
			self::$loginerror = 'You have used the wrong email address or password too many times. Please wait 15 minutes before trying again.';
			return;
		}
		$name = $vbulletin->db->escape_string(htmlspecialchars_uni($email));
		$found = $vbulletin->db->query_read("
			SELECT userid, username, password, salt FROM " . TABLE_PREFIX . "user
			WHERE email = '" . $vbulletin->db->escape_string($email) . "' OR username = '$name' LIMIT 10
		");
		while ($user = $vbulletin->db->fetch_array($found))
		{
			if ($user['password'] !== '' AND hash_equals($user['password'], md5(md5($pass) . $user['salt'])))
			{
				self::$login = $user['userid'];
				$cookie = md5($user['password'] . COOKIE_SALT);
				$vbulletin->GPC[COOKIE_PREFIX . 'userid'] = $user['userid'];
				$vbulletin->GPC[COOKIE_PREFIX . 'password'] = $cookie;
				$GLOBALS['sessionhash'] = '';
				if (!empty($_POST['rememberme']))
				{
					vbsetcookie('userid', $user['userid'], true, true, true);
					vbsetcookie('password', $cookie, true, true, true);
				}
				return;
			}
		}
		exec_strike_user($email);
		self::$loginerror = 'The email address or password you entered is incorrect.';
	}

	/** The password in the form vouches for it, so the token of the new session stands in for the guest one. */
	public static function session_ready($vbulletin)
	{
		if (self::$login AND $vbulletin->userinfo['userid'] == self::$login)
		{
			$_POST['securitytoken'] = $_REQUEST['securitytoken'] = $vbulletin->userinfo['securitytoken'];
		}
	}

	// ------------------------------------------------------------------ board listing

	/** Rows of the board listing: the boards of this style's era only. */
	public static function boards()
	{
		global $vbulletin;
		$config = self::config();
		$parent = $config['forums'][self::skin()];
		$out = '';
		$alt = 0;
		foreach ((array)$vbulletin->iforumcache[$parent] AS $forumid)
		{
			$forum = $vbulletin->forumcache[$forumid];
			if (!($vbulletin->userinfo['forumpermissions'][$forumid] & $vbulletin->bf_ugp_forumpermissions['canview'])) { continue; }
			$counts = $vbulletin->db->query_first_slave("SELECT threadcount, replycount, lastpost FROM " . TABLE_PREFIX . "forum WHERE forumid = " . intval($forumid));
			$templater = vB_Template::create('chatbear_boardbit');
			$templater->register('cb', array(
				'row'     => self::skin() == 'v1' ? ($alt % 2 ? '#6b6d84' : '#606275') : ($alt % 2 ? '#4C5844' : '#424B3C'),
				'url'     => 'forumdisplay.php?f=' . $forumid,
				'title'   => $forum['title'],
				'description' => $forum['description'],
				'topics'  => $counts['threadcount'],
				'posts'   => $counts['replycount'],
				'updated' => $counts['lastpost'] ? self::date($counts['lastpost']) : 'Never',
				'visit'   => self::last_visit($forum),
			));
			$out .= $templater->render();
			$alt++;
		}
		return $out;
	}

	public static function last_visit($forum)
	{
		global $vbulletin;
		if (!$vbulletin->userinfo['userid']) { return 'Never'; }
		$read = $vbulletin->db->query_first_slave("SELECT readtime FROM " . TABLE_PREFIX . "forumread WHERE userid = " . $vbulletin->userinfo['userid'] . " AND forumid = " . intval($forum['forumid']));
		return $read ? self::date($read['readtime']) : 'Never';
	}

	// ------------------------------------------------------------------ topic listing

	public static function board_start()
	{
		global $vbulletin;
		$vbulletin->options['maxthreads'] = 40;
		$vbulletin->userinfo['daysprune'] = -1;		// every topic, whatever its age
		$vbulletin->options['showstickies'] = 1;
	}

	/** Extra fields for a line of the topic listing. */
	public static function thread(&$thread)
	{
		global $vbulletin;
		$new = (!$vbulletin->userinfo['userid'] OR in_array('new', (array)$thread['status']) OR $thread['lastpost'] > $vbulletin->userinfo['lastvisit']);
		$thread['cb_new']     = $new ? '<font color="red">*</font>' : '<font color="' . self::dot() . '">.</font>';
		$thread['cb_created'] = self::date($thread['dateline']);
		$thread['cb_updated'] = self::date($thread['lastpost']);
		$thread['cb_posts']   = $thread['replycount'] + 1;
		$thread['cb_author']  = self::author($thread['postusername'], $thread['postuserid'], $thread['forumid']);
	}

	public static function board($foruminfo, $total, $page, $perpage)
	{
		$forumid = intval($foruminfo['forumid']);
		$mods = array();
		foreach (self::moderators($forumid) AS $name)
		{
			$mods[] = '<a href="' . self::user_url($name, $forumid) . '">' . self::h($name) . '</a>';
		}
		return array(
			'title'      => $foruminfo['title'],
			'forumid'    => $forumid,
			'visit'      => self::last_visit($foruminfo),
			'now'        => self::date(TIMENOW),
			'moderators' => implode(', ', $mods),
			'pager'      => self::pager($total, max(1, $page), $perpage, 'Topic', "forumdisplay.php?f=$forumid"),
		);
	}

	public static function pager($total, $page, $perpage, $noun, $url)
	{
		$total = intval(str_replace(',', '', (string)$total));
		$pages = max(1, (int)ceil($total / max(1, $perpage)));
		$link  = function ($n) use ($url) { return $url . ($n > 1 ? "&amp;page=$n" : ''); };
		$out   = '<center><font face="Arial" size="2"><b>' . "$total $noun(s). $pages page(s). Viewing page $page.</b><br/>";
		$out  .= $page > 1 ? '<a href="' . $link($page - 1) . '">&lt; Prev</a> [ ' : '&lt; Prev [ ';
		for ($n = 1; $n <= $pages; $n++)
		{
			$out .= $n == $page ? "<b>$n</b> " : '<b><a href="' . $link($n) . "\">$n</a></b> ";
		}
		return $out . '] ' . ($page < $pages ? '<a href="' . $link($page + 1) . '">Next &gt;</a>' : 'Next &gt;') . '</font></center>';
	}

	// ------------------------------------------------------------------ a topic

	public static function thread_start()
	{
		global $vbulletin;
		$vbulletin->userinfo['threadedmode'] = 0;
		$vbulletin->userinfo['postorder']    = (self::view() == 'flatnew' ? 1 : 0);
		$vbulletin->userinfo['maxposts']     = 0;
		$vbulletin->options['maxposts']      = (self::view() == 'threads' ? 1 : 40);
		$vbulletin->options['quickreply']    = 0;
	}

	public static function post(&$post, $thread)
	{
		global $vbulletin;
		$postid = intval($post['postid']);
		$post['cb_date']    = self::date($post['dateline']);
		$post['cb_author']  = self::author($post['username'], $post['userid'], $thread['forumid']);
		$post['cb_title']   = $post['title'] != '' ? $post['title'] : ($post['postcount'] > 1 ? 'Re: ' : '') . $thread['title'];
		$post['cb_buttons'] = self::button('postreply', 66, "newreply.php?do=newreply&amp;p=$postid") . "\n"
			. self::button('edit', 40, "editpost.php?do=editpost&amp;p=$postid") . "\n"
			. self::button('delete', 49, "editpost.php?do=editpost&amp;p=$postid&amp;delete=1");
		$post['cb_left']    = '';
		if (self::view() == 'threads' AND defined('THIS_SCRIPT') AND THIS_SCRIPT == 'showthread')
		{
			$n = $post['postcount'];
			$url = "showthread.php?t=" . intval($thread['threadid']) . '&amp;view=threads&amp;page=';
			$post['cb_left'] = ($n > 1 ? self::button('previouspost', 66, $url . ($n - 1), 'Previous Post') . "\n" : '')
				. ($n < self::post_total($thread) ? self::button('nextpost', 49, $url . ($n + 1), 'Next Post') : '');
		}
		if ($post['userid'] AND ($vbulletin->userinfo['permissions']['adminpermissions'] & $vbulletin->bf_ugp_adminpermissions['ismoderator'] OR can_moderate($thread['forumid'], 'canbanusers')))
		{
			$post['cb_left'] .= ' <font size="1"><a href="misc.php?do=chatbear&amp;page=banuser&amp;u=' . intval($post['userid']) . '&amp;boardid=' . intval($thread['forumid']) . '">Ban User</a></font>';
		}
	}

	private static function post_total($thread)
	{
		static $total = array();
		$id = intval($thread['threadid']);
		if (!isset($total[$id]))
		{
			$row = $GLOBALS['vbulletin']->db->query_first_slave("SELECT COUNT(*) AS n FROM " . TABLE_PREFIX . "post WHERE threadid = $id AND visible = 1");
			$total[$id] = $row['n'];
		}
		return $total[$id];
	}

	public static function topic($thread, $forumid, $page)
	{
		global $vbulletin;
		$id   = intval($thread['threadid']);
		$view = self::view();
		$near = function ($cmp, $dir) use ($vbulletin, $thread, $forumid)
		{
			$row = $vbulletin->db->query_first_slave("
				SELECT threadid FROM " . TABLE_PREFIX . "thread
				WHERE forumid = " . intval($forumid) . " AND visible = 1 AND open <> 10
					AND lastpost $cmp " . intval($thread['lastpost']) . "
				ORDER BY lastpost $dir LIMIT 1");
			return $row ? 'showthread.php?t=' . $row['threadid'] : '';
		};
		$newer = $near('>', 'ASC');
		$older = $near('<', 'DESC');
		$nav = ($newer ? self::button('previousthread', 23, $newer, 'Newer Thread') . "\n" : '')
			. self::button('topiclistings', 82, "forumdisplay.php?f=" . intval($forumid)) . "\n"
			. ($older ? self::button('nextthread', 23, $older, 'Older Thread') . "\n" : '')
			. self::button('boardlistings', 82, 'index.php');

		$total = self::post_total($thread);
		$options = '';
		foreach (array('threads' => 'Threads', 'flatnew' => 'Flat (Newest First)', 'flatold' => 'Flat (Oldest First)') AS $value => $label)
		{
			$options .= '<option' . ($value == $view ? ' selected=""' : '') . " value=\"$value\">$label</option>\n";
		}
		return array(
			'threadid' => $id,
			'nav'      => $nav,
			'options'  => $options,
			'tree'     => $view == 'threads' ? self::tree($thread, $forumid, max(1, $page)) : '',
			'pager'    => ($view != 'threads' AND $total > 40) ? self::pager($total, max(1, $page), 40, 'Post', "showthread.php?t=$id&amp;view=$view") : '',
		);
	}

	/** Threads view: every message, replies indented below the one they answer. */
	private static function tree($thread, $forumid, $current)
	{
		$posts = self::rows("
			SELECT postid, parentid, title, username, userid, dateline FROM " . TABLE_PREFIX . "post
			WHERE threadid = " . intval($thread['threadid']) . " AND visible = 1 ORDER BY dateline, postid");
		$index = array();
		foreach ($posts AS $i => $post) { $index[$post['postid']] = $i; }
		$kids = array();
		foreach ($posts AS $i => $post)
		{
			$parent = isset($index[$post['parentid']]) ? $index[$post['parentid']] : 0;
			$kids[$i == 0 ? 'root' : ($parent < $i ? $parent : 0)][] = $i;
		}
		$v1    = self::skin() == 'v1';
		$width = $v1 ? '600' : '100%';
		$blank = '<font color="' . self::dot() . '">.</font>';
		$line  = function ($cells, $bg) use ($width)
		{
			$out = "<div align=\"center\">\n<center>\n<table border=\"0\" cellspacing=\"0\" width=\"$width\">\n<tr>\n";
			foreach ($cells AS $i => $cell)
			{
				$out .= '<td' . ($i == 4 ? ' align="right"' : '') . ($bg ? " bgcolor=\"$bg\"" : '') . ' width="' . array('5%', '5%', '18%', '52%', '20%')[$i] . "\"><font face=\"Arial\" size=\"2\">$cell</font></td>\n";
			}
			return $out . "</tr>\n</table>\n</center>\n</div>\n";
		};
		$out   = $line(array($blank, $blank, '<b>Date</b>', '<b>Subject</b>', '<b>Author</b>'), '');
		$stack = array(array('root', 0, 0));
		while ($stack)
		{
			list($key, $pos, $depth) = array_pop($stack);
			if (!isset($kids[$key][$pos])) { continue; }
			$i = $kids[$key][$pos];
			$stack[] = array($key, $pos + 1, $depth);
			$stack[] = array($i, 0, $depth + 1);
			$post  = $posts[$i];
			$here  = ($i + 1 == $current);
			$title = $post['title'] != '' ? $post['title'] : ($i ? 'Re: ' : '') . $thread['title'];
			if (!$here) { $title = '<a href="showthread.php?t=' . intval($thread['threadid']) . '&amp;view=threads&amp;page=' . ($i + 1) . "\">$title</a>"; }
			$out .= $line(array($here ? '&gt;&gt;' : $blank, ($i + 1) . '.', self::date($post['dateline']),
				str_repeat('&nbsp;&nbsp;', min($depth, 12)) . $title, self::author($post['username'], $post['userid'], $forumid)), $here ? ($v1 ? '#606275' : '#424B3C') : '');
		}
		return $out;
	}

	// ------------------------------------------------------------------ posting

	/**
	 * The archived "Post Message" page for a new topic, reply or edit.
	 * $message and $subject arrive HTML-safe.
	 */
	public static function post_form($action, $subjectfield, $hidden, $subject, $message, $errors = '', $title = 'Post', $button = 'Post with Login (email/pw required)')
	{
		global $vbulletin;
		$fields = '';
		foreach ($hidden + array('s' => $vbulletin->session->vars['sessionhash'], 'securitytoken' => $vbulletin->userinfo['securitytoken'],
			'chatbear' => 1, 'signature' => 1, 'parseurl' => 1) AS $name => $value)
		{
			$fields .= '<input name="' . $name . '" type="hidden" value="' . self::h($value) . '"/>';
		}
		if (self::$loginerror) { $errors .= '<br/>' . self::$loginerror; }
		self::page('chatbear_post', array(
			'action' => $action, 'subjectfield' => $subjectfield, 'hidden' => $fields, 'subject' => $subject, 'message' => $message,
			'errors' => $errors ? "<br/>\n$errors" : '', 'title' => $title, 'button' => $button, 'email' => self::email(),
			'notify' => ($title == 'Post'), 'max' => max(40, vbstrlen($subject)),
		));
	}

	private static function email()
	{
		global $vbulletin;
		return self::h(isset($_POST['email']) ? $_POST['email'] : ($vbulletin->userinfo['userid'] ? $vbulletin->userinfo['email'] : ''));
	}

	/** Runs before vBulletin's permission check, which would turn guests away from the form. */
	public static function newthread($foruminfo)
	{
		global $vbulletin;
		if (!$foruminfo['forumid']) { return; }
		$posting = (isset($_POST['do']) AND $_POST['do'] == 'postthread');
		if ($posting)
		{
			self::notify();
			if ($vbulletin->userinfo['userid']) { return; }
			if (!self::$loginerror) { self::$loginerror = 'Please enter your email address and password.'; }
		}
		self::post_form('newthread.php?do=postthread&amp;f=' . $foruminfo['forumid'], 'subject', array('do' => 'postthread', 'f' => $foruminfo['forumid']),
			self::h($posting ? $_POST['subject'] : ''), self::h($posting ? $_POST['message'] : ''));
	}

	public static function newreply($threadinfo, $foruminfo, $postinfo)
	{
		global $vbulletin;
		if (!$threadinfo['threadid'] OR !$threadinfo['visible'] OR !empty($_REQUEST['ajax'])) { return; }
		if (!(fetch_permissions($threadinfo['forumid']) & $vbulletin->bf_ugp_forumpermissions['canview'])) { return; }
		if (!$threadinfo['open'] AND !can_moderate($threadinfo['forumid'], 'canopenclose')) { return; }
		$posting = (isset($_POST['do']) AND $_POST['do'] == 'postreply');
		if ($posting)
		{
			self::notify();
			if ($vbulletin->userinfo['userid']) { return; }
			if (!self::$loginerror) { self::$loginerror = 'Please enter your email address and password.'; }
			$subject = self::h($_POST['title']);
		}
		else
		{
			$subject = (!empty($postinfo['title']) ? $postinfo['title'] : $threadinfo['title']);
			$subject = preg_match('/^re:/i', $subject) ? $subject : "Re: $subject";
		}
		self::reply_form($threadinfo, isset($postinfo['postid']) ? $postinfo['postid'] : 0, $subject, self::h($posting ? $_POST['message'] : ''));
	}

	public static function reply_form($threadinfo, $postid, $subject, $message, $errors = '')
	{
		$hidden = array('do' => 'postreply', 't' => $threadinfo['threadid']);
		if ($postid) { $hidden['p'] = $postid; }
		self::post_form('newreply.php?do=postreply&amp;t=' . intval($threadinfo['threadid']), 'title', $hidden, $subject, $message, $errors);
	}

	/** "Bearkey Alert" watches the topic from the control panel, "Email me" also sends mail. */
	private static function notify()
	{
		if (!empty($_POST['alert']) OR !empty($_POST['notify']))
		{
			$_POST['subscribe'] = $_REQUEST['subscribe'] = 1;
			$_POST['emailupdate'] = $_REQUEST['emailupdate'] = (!empty($_POST['notify']) ? 1 : 0);
		}
	}

	public static function editpost($postid, $title, $message, $errors, $candelete)
	{
		global $vbulletin;
		if (!empty($_REQUEST['delete']))
		{
			if (!$candelete) { self::message('Delete Message', 'You do not have permission to delete this message.', 'showthread.php?p=' . intval($postid)); }
			self::page('chatbear_page', array('title' => 'Delete Message', 'return' => 'showthread.php?p=' . intval($postid),
				'intro' => 'To delete this message, click the button below. If it is the first message of the topic, the whole topic will be deleted.',
				'body' => '<form action="editpost.php?do=deletepost&amp;p=' . intval($postid) . '" method="POST"><input name="do" type="hidden" value="deletepost"/><input name="p" type="hidden" value="' . intval($postid)
					. '"/><input name="deletepost" type="hidden" value="delete"/><input name="securitytoken" type="hidden" value="' . $vbulletin->userinfo['securitytoken'] . '"/>'
					. '<p align="center"><input type="submit" value="Delete Message"/></p></form>'));
		}
		self::post_form('editpost.php?do=updatepost&amp;p=' . intval($postid), 'title', array('do' => 'updatepost', 'p' => $postid), $title, $message, $errors, 'Edit', 'Save Changes');
	}

	// ------------------------------------------------------------------ search

	/** The 2002 search form speaks Chatbear's field names; hand vBulletin its own before it reads them. */
	public static function search_request()
	{
		if (empty($_REQUEST['chatbearsearch'])) { return; }
		$text = trim(str_replace('"', '', (string)$_REQUEST['search']));
		$how  = isset($_REQUEST['how']) ? $_REQUEST['how'] : 'phrase';
		if ($text !== '')
		{
			$words = preg_split('/\s+/', $text);
			$text  = $how == 'any' ? implode(' OR ', $words) : ($how == 'all' || count($words) == 1 ? implode(' ', $words) : '"' . $text . '"');
		}
		$which = isset($_REQUEST['which']) ? $_REQUEST['which'] : 'all';
		$root   = intval($_REQUEST['root']);
		$set = array(
			'do' => 'process', 'contenttypeid' => 1, 'query' => $text, 'searchuser' => (string)$_REQUEST['poster'], 'exactname' => 1,
			'titleonly' => (isset($_REQUEST['where']) AND $_REQUEST['where'] == 'subject') ? 1 : 0, 'showposts' => 0,
			'forumchoice' => array($which == 'all' ? $root : intval($which)), 'childforums' => 1,
			'searchdate' => !empty($_REQUEST['within']) ? intval($_REQUEST['days']) : 0, 'beforeafter' => 'after', 'sortby' => 'dateline', 'order' => 'descending',
		);
		foreach ($set AS $name => $value) { $_REQUEST[$name] = $_POST[$name] = $value; }
	}

	public static function search_form($errors = array())
	{
		global $vbulletin;
		$errors = $errors ? '<br/>' . implode('<br/>', array_map('fetch_error', $errors)) : '';
		$config  = self::config();
		$current = intval(isset($_REQUEST['f']) ? $_REQUEST['f'] : 0);
		$options = '<option value="all">All Boards Belonging to this User</option>';
		foreach (self::rows("SELECT forumid, title FROM " . TABLE_PREFIX . "forum WHERE parentid = " . intval($config['forums'][self::skin()]) . " ORDER BY displayorder, title") AS $forum)
		{
			$options .= '<option' . ($forum['forumid'] == $current ? ' selected=""' : '') . " value=\"$forum[forumid]\">$forum[title]</option>";
		}
		self::page('chatbear_search', array('boards' => $options, 'errors' => $errors, 'root' => $config['forums'][self::skin()], 'token' => $vbulletin->userinfo['securitytoken'],
			'return' => $current ? "forumdisplay.php?f=$current" : 'index.php'));
	}

	// ------------------------------------------------------------------ pages vBulletin has no equivalent of

	public static function login_body($url, $button = 'Login')
	{
		return '<center><form action="misc.php?do=chatbear&amp;page=login" method="POST"><table border="0" cellspacing="0" width="100%">'
			. self::login_rows() . '</table><p align="center"><input name="submit" type="submit" value="' . $button . '"/></p>'
			. '<input name="chatbear" type="hidden" value="1"/><input name="securitytoken" type="hidden" value="guest"/><input name="url" type="hidden" value="' . self::h($url) . '"/></form></center>';
	}

	private static function login_rows()
	{
		$row = function ($label, $field) { return "<tr>\n<td width=\"20%\"><font face=\"Arial\" size=\"2\">$label</font></td>\n<td width=\"80%\">$field</td>\n</tr>\n"; };
		return $row('Email', '<input name="email" size="20" type="text" value="' . self::email() . '"/>')
			. $row('Password', '<input name="password" size="20" type="password" value=""/>' . "\n" . '<input name="rememberme" type="checkbox" value="ON"/><font face="Arial" size="2"> Remember Me</font>');
	}

	/** Only pages of this forum may be returned to. */
	private static function local($url)
	{
		$path = parse_url((string)$url, PHP_URL_PATH);
		$query = parse_url((string)$url, PHP_URL_QUERY);
		$file = basename((string)$path);
		return preg_match('/^[a-z]+\.php$/', $file) ? $file . ($query ? "?$query" : '') : 'index.php';
	}

	public static function misc()
	{
		global $vbulletin;
		$page    = isset($_REQUEST['page']) ? $_REQUEST['page'] : '';
		$boardid = intval(isset($_REQUEST['boardid']) ? $_REQUEST['boardid'] : 0);
		$return  = $boardid ? "forumdisplay.php?f=$boardid" : 'index.php';
		$text    = function ($html) { return '<font face="Arial" size="2">' . $html . '</font>'; };
		$row     = function ($label, $value) use ($text) { return "<tr>\n<td width=\"20%\">" . $text($label) . "</td>\n<td width=\"80%\">" . $text($value) . "</td>\n</tr>\n"; };

		if ($page == 'login')
		{
			$url = self::local(isset($_POST['url']) ? $_POST['url'] : '');
			if ($vbulletin->userinfo['userid'] AND !self::$loginerror) { exec_header_redirect($url); }
			self::page('chatbear_page', array('title' => 'Login', 'return' => 'index.php',
				'intro' => self::$loginerror ? '<b>' . self::$loginerror . '</b>' : 'Please enter your email address and password.', 'body' => self::login_body($url)));
		}
		if ($page == 'userinfo')
		{
			$name = isset($_REQUEST['user']) ? (string)$_REQUEST['user'] : '';
			$user = $vbulletin->db->query_first_slave("SELECT userid, username, posts, joindate, lastactivity FROM " . TABLE_PREFIX . "user WHERE username = '" . $vbulletin->db->escape_string(htmlspecialchars_uni($name)) . "'");
			$authors = self::authors();
			$archived = isset($authors[strtolower($name)]) ? $authors[strtolower($name)] : null;
			$ismod = ($boardid AND in_array(strtolower($name), array_map('strtolower', self::moderators($boardid)), true));
			if (!$user AND !$archived AND !$ismod) { self::message('User Information', 'There is no user with this name.', $return); }
			// an archived name is the 2002 member, not whoever registered it later
			$real = ($user AND !$archived);
			$posts = $real ? $user['posts'] : ($archived ? $archived['posts'] : 0);
			$rows = $row('Name', '<b>' . self::h($real ? unhtmlspecialchars($user['username']) : $name) . '</b>');
			if ($real OR $archived) { $rows .= $row('Posts', $posts) . $row('Rank', self::rank($posts)); }
			if ($ismod) { $rows .= $row('Status', 'Moderator'); }
			if ($real)
			{
				$rows .= $row('Joined', self::date($user['joindate'])) . $row('Last Visit', self::date($user['lastactivity']))
					. $row('Contact', '<a href="private.php?do=newpm&amp;u=' . $user['userid'] . '">Send a Private Message</a>');
			}
			self::page('chatbear_page', array('title' => 'User Information', 'intro' => 'Details of this Chatbear user.', 'return' => $return,
				'body' => '<table border="0" cellspacing="0" width="100%">' . $rows . '</table>'));
		}
		if ($page == 'banuser')
		{
			$user = $vbulletin->db->query_first_slave("SELECT userid, username FROM " . TABLE_PREFIX . "user WHERE userid = " . intval(isset($_REQUEST['u']) ? $_REQUEST['u'] : 0));
			if (!$user) { self::message('Ban User', 'There is no user with this name.', $return); }
			$note = '';
			if ($_SERVER['REQUEST_METHOD'] == 'POST')
			{
				if (!self::$loginerror AND $vbulletin->userinfo['userid'] AND can_moderate(0, 'canbanusers'))
				{
					// the ban itself is made in the moderators' control panel
					exec_header_redirect($vbulletin->config['Misc']['modcpdir'] . '/banning.php?do=banuser&u=' . $user['userid']);
				}
				$note = '<br/><b>' . (self::$loginerror ? self::$loginerror : 'You do not have permission to ban users.') . '</b>';
			}
			self::page('chatbear_page', array('title' => 'Ban User', 'return' => $return,
				'intro' => "\nTo ban $user[username] from this board, you must have moderator or administrator privileges.\nTo confirm the banning of this user, enter your email address and password to authenticate the change.\n<b>$note</b>",
				'body' => "<center>\n<form action=\"misc.php?do=chatbear&amp;page=banuser\" method=\"POST\">\n<table border=\"0\" cellspacing=\"0\" width=\"100%\">\n" . self::login_rows()
					. "</table>\n<p align=\"center\"><input name=\"submit\" type=\"submit\" value=\"Ban User\"/></p>\n<input name=\"chatbear\" type=\"hidden\" value=\"1\"/>\n<input name=\"securitytoken\" type=\"hidden\" value=\"" . $vbulletin->userinfo['securitytoken']
					. "\"/>\n<input name=\"boardid\" type=\"hidden\" value=\"$boardid\"/>\n<input name=\"u\" type=\"hidden\" value=\"$user[userid]\"/>\n</form>\n</center>"));
		}
		if ($page == 'donations')
		{
			self::message('Donations', 'Chatbear was kept running by donations from its users, who received a star next to their name. Donations are no longer being accepted. Thank you to everyone who helped save Chatbear!');
		}
		if ($page == 'terms')
		{
			self::message('Terms and Conditions', 'By using this messageboard you agree not to post any message that is knowingly false, abusive, vulgar, hateful, harassing, obscene, threatening, or that invades a person\'s privacy or breaks any law.<br/><br/>'
				. 'You remain responsible for the content of your messages. We are not responsible for the content of the posts made on this forum, and moderators may edit or remove any message, or ban any user, at any time.');
		}
	}

	/** vBulletin's error page; visitors who are not signed in get the login form with it. */
	public static function error_vars()
	{
		global $vbulletin;
		return array('login' => $vbulletin->userinfo['userid'] ? '' : self::login_body(self::local($_SERVER['REQUEST_URI'])));
	}

	// ------------------------------------------------------------------ the finished page

	/** The banner each archived page carried; pages without a capture rotate. */
	private static function banner()
	{
		$ads = array(
			1 => array('chatbearad', 'Chatbear - Get your own free messageboard!'),
			3 => array('alertsad', 'Bearkey Alerts - Download Bearkey Alerts Today'),
			5 => array('fridaypgad', 'Planet Groovy - 24 Hour Updates, Gaming, Entertainment, News and more!'),
		);
		$seen = array('index' => 5, 'forumhome' => 5, 'forum' => 5, 'forumdisplay' => 1);
		$id = 1;
		if (self::skin() == 'v2')
		{
			$id = isset($seen[THIS_SCRIPT]) ? $seen[THIS_SCRIPT] : ((isset($_REQUEST['page']) AND $_REQUEST['page'] == 'banuser') ? 3 : array_rand($ads));
		}
		return '<a href="index.php"><img alt="' . $ads[$id][1] . '" border="0" height="60" src="2002_images/shared/' . $ads[$id][0] . '.gif" width="468"/></a>';
	}

	public static function output($html)
	{
		global $vbulletin;
		// the 2002 pages had no DOCTYPE (they rely on quirks mode) and no template markers
		$html = preg_replace(array('/<!-- (?:BEGIN|END) TEMPLATE: [\w.]+ -->\s?/', '/<!DOCTYPE[^>]*>\s*/i'), '', $html);
		return strtr($html, array(
			'[[cb:banner]]'  => self::banner(),
			'[[cb:unread]]'  => $vbulletin->userinfo['userid'] ? intval($vbulletin->userinfo['pmunread']) : '?',
			'[[cb:elapsed]]' => (string)(int)round(microtime(true) - (defined('TIMESTART') ? (float)TIMESTART : $_SERVER['REQUEST_TIME_FLOAT'])),
		));
	}
}
