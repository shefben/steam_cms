<?php
/**
 * Era filter: the board shows what existed on the date of the STMServer blob
 * the emulator is running (setting CDRDATE of the CMS), or everything when the
 * option "Posts shown on the forum" in the control panel says so.
 *
 * Reading: vB_Database::execute_query() passes every query through sql(), which
 * limits the dated tables to rows from up to the cut-off. Nothing is deleted.
 *
 * Counters: a topic that was still being answered after the cut-off, and every
 * forum, carry a reply count and a last post from later. apply() puts the
 * values of the date in the thread and forum tables when the date changes and
 * keeps the difference in steamera_thread / steamera_forum, so that restore()
 * brings the full values back, with whatever was posted in the meantime added.
 */
class steamera
{
	/** The archive ends on June 8, 2010; whoever registered later is a member of this server. */
	const ARCHIVE_END = 1277942400;

	/** Forums up to this id were there from the start: Steam's own boards and the 2003/2004 games. */
	const FIRST_FORUMS = 59;

	/** Last second shown, 0 = no limit. */
	public static $cutoff = 0;
	private static $counted = false;	// thread and forum tables hold the counters of that date
	private static $off = false;
	private static $pattern = '';
	private static $state = array();

	// ------------------------------------------------------------------ the date

	/** Last second (Unix time) of a CDRDATE like 12/31/2005, by Valve's clock; 0 when there is none. */
	public static function cutoff_of($cdrdate)
	{
		if (!preg_match('~^\s*(\d{1,2})/(\d{1,2})/(\d{4})~', (string)$cdrdate, $m) OR !checkdate($m[1], $m[2], $m[3])) { return 0; }
		return gmmktime(23 + 8, 59, 59, $m[1], $m[2], $m[3]);
	}

	/** At the start of every request, before anything is read. */
	public static function start($vbulletin)
	{
		if (defined('VB_AREA') AND in_array(VB_AREA, array('Install', 'Upgrade', 'Maint'))) { return; }
		$want = empty($vbulletin->options['steamera_mode']) ? 0 : self::cutoff_of(steam2002::cms_setting('CDRDATE'));

		$admincp = (defined('VB_AREA') AND VB_AREA == 'AdminCP');
		if (!$admincp)
		{
			self::$state = $vbulletin->db->query_first("SELECT * FROM " . TABLE_PREFIX . "steamera_state WHERE id = 1");
			if (!self::$state OR self::$state['cutoff'] != $want) { self::apply($want); }
			self::$counted = (self::$state AND self::$state['cutoff'] == $want);
		}
		// the control panel works on the whole archive, except that its counter
		// rebuilds have to produce the numbers the board shows
		else if (!(THIS_SCRIPT == 'misc' AND isset($_REQUEST['do']) AND in_array($_REQUEST['do'], array('updatethread', 'updateforum')))) { return; }

		self::$cutoff = $want;
		if (!$want) { return; }
		self::$pattern = "~'(?:[^'\\\\]|\\\\.)*+'"
			. '|"(?:[^"\\\\]|\\\\.)*+"'
			. '|\b(FROM|JOIN)\s+`?' . TABLE_PREFIX . '(post|thread|editlog|announcement|event|pollvote|searchcore|searchgroup' . (THIS_SCRIPT == 'memberlist' ? '|user' : '') . ')\b`?(?!\s*\.)'
				. '(?:\s+AS\s+(\w+)|\s+(?!(?:WHERE|ORDER|GROUP|LEFT|RIGHT|INNER|CROSS|JOIN|ON|USING|LIMIT|HAVING|UNION|FOR|AS|SET)\b)(\w+))?'
			. '|,\s*' . TABLE_PREFIX . '(post|thread)\s+AS\s+(\w+)~is';
		if ($admincp) { return; }
		self::hide_forums($vbulletin);
		$vbulletin->options['externalcutoff'] = 0;	// the feeds count their days back from today
		if (self::$counted)
		{
			$vbulletin->userstats = array_merge((array)$vbulletin->userstats, array('numbermembers' => self::$state['members'],
				'newuserid' => self::$state['newuserid'], 'newusername' => self::$state['newusername']));
		}
	}

	// ------------------------------------------------------------------ reading

	/** The query with its dated tables limited to the era; anything but a SELECT comes back as it is. */
	public static function sql($sql)
	{
		if (!self::$cutoff OR self::$off OR !preg_match('/^[\s(]*SELECT\b/i', $sql)) { return $sql; }
		$out = preg_replace_callback(self::$pattern, array(__CLASS__, 'table'), $sql);
		return $out === null ? $sql : $out;
	}

	private static function table($m)
	{
		if (!empty($m[5])) { return ', ' . self::rows(strtolower($m[5])) . " AS $m[6]"; }
		if (empty($m[2])) { return $m[0]; }		// a quoted string
		$alias = !empty($m[3]) ? $m[3] : (!empty($m[4]) ? $m[4] : TABLE_PREFIX . $m[2]);
		return "$m[1] " . self::rows(strtolower($m[2])) . " AS $alias";
	}

	/** Simple enough for the server to merge into the query, so the indexes keep working. */
	private static function rows($table)
	{
		$p = TABLE_PREFIX;
		$c = self::$cutoff;
		switch ($table)
		{
			case 'thread':       $where = "dateline <= $c" . (self::$counted ? " AND lastpost <= $c" : ''); break;
			case 'announcement': $where = "startdate <= $c"; break;
			case 'pollvote':     $where = "votedate <= $c"; break;
			case 'user':         $where = "(joindate <= $c OR joindate > " . self::ARCHIVE_END . ')'; break;
			// dated by the last reply, so ask the topic
			case 'searchgroup':  return "(SELECT eg.* FROM {$p}searchgroup AS eg LEFT JOIN {$p}thread AS et ON (eg.contenttypeid = 2 AND et.threadid = eg.groupid) WHERE eg.contenttypeid <> 2 OR et.dateline <= $c)";
			case 'searchcore':   $where = "(dateline <= $c OR contenttypeid <> 1)"; break;	// 1 = post, 3 = forum
			default:             $where = "dateline <= $c";
		}
		return "(SELECT * FROM $p$table WHERE $where)";
	}

	/** Forums opened after the date, unless a forum inside them is older. */
	private static function hide_forums($vbulletin)
	{
		if (empty($vbulletin->forumcache)) { return; }
		$old = array();
		$new = array();
		$rows = $vbulletin->db->query_read_slave("SELECT forumid, created FROM " . TABLE_PREFIX . "steamera_opened WHERE created > " . self::$cutoff);
		while ($row = $vbulletin->db->fetch_array($rows)) { $new[$row['forumid']] = true; }
		foreach ($vbulletin->forumcache AS $forumid => $forum)
		{
			if (isset($new[$forumid]) OR !$forum['displayorder']) { continue; }
			foreach (explode(',', $forum['parentlist']) AS $parentid) { $old[$parentid] = true; }
		}
		foreach (array_keys($new) AS $forumid)
		{
			if (!isset($old[$forumid]) AND isset($vbulletin->forumcache[$forumid])) { $vbulletin->forumcache[$forumid]['displayorder'] = 0; }
		}
	}

	// ------------------------------------------------------------------ posting

	/** While a new post is being saved it still carries today's date: show everything until posted() has dated it. */
	public static function posting() { self::$off = true; }

	/** Date the new post inside the era: today's time of day on the blob's date, after the topic's last reply. */
	public static function posted($type, $post, $threadinfo)
	{
		global $vbulletin;
		if (self::$cutoff AND $post['postid'] AND $threadinfo['threadid'])
		{
			$db = $vbulletin->db;
			$p = TABLE_PREFIX;
			$postid = intval($post['postid']);
			$threadid = intval($threadinfo['threadid']);
			$time = self::$cutoff - 86399 + (TIMENOW - 28800) % 86400;
			if ($type != 'thread')
			{
				$last = $db->query_first("SELECT MAX(dateline) AS dateline FROM {$p}post WHERE threadid = $threadid AND postid <> $postid AND dateline <= " . self::$cutoff);
				$time = min(self::$cutoff, max($time, $last['dateline'] + 1));
			}
			$db->query_write("UPDATE {$p}post SET dateline = $time WHERE postid = $postid");
			$db->query_write("UPDATE {$p}thread SET lastpost = $time" . ($type == 'thread' ? ", dateline = $time" : '') . " WHERE threadid = $threadid AND lastpost > " . self::$cutoff);
			$db->query_write("UPDATE {$p}forum SET lastpost = $time WHERE lastpostid = $postid");
			$db->query_write("UPDATE {$p}searchcore SET dateline = $time WHERE contenttypeid = 1 AND primaryid = $postid");
			$db->query_write("UPDATE {$p}searchgroup SET dateline = $time WHERE contenttypeid = 2 AND groupid = $threadid");
		}
		self::$off = false;
	}

	// ------------------------------------------------------------------ counters

	/** Bring the counters to another date (0 = the whole archive). One visitor does it, others don't wait. */
	public static function apply($cutoff)
	{
		global $vbulletin;
		$db = $vbulletin->db;
		$p = TABLE_PREFIX;
		$lock = $db->query_first("SELECT GET_LOCK(CONCAT(DATABASE(), '.steamera'), 0) AS got");
		if (!$lock['got']) { return; }
		self::$off = true;
		@set_time_limit(0);
		ignore_user_abort(true);

		$db->query_write("REPLACE INTO {$p}steamera_state (id, cutoff) VALUES (1, -1)");	// not finished
		self::restore();
		$members = array('members' => 0, 'newuserid' => 0, 'newusername' => '');
		if ($cutoff)
		{
			self::cut($cutoff);
			$joined = "(joindate <= $cutoff OR joindate > " . self::ARCHIVE_END . ")";
			$count = $db->query_first("SELECT COUNT(*) AS n, MAX(userid) AS last FROM {$p}user WHERE $joined");
			$user = $db->query_first("SELECT userid, username FROM {$p}user WHERE userid = " . intval($count['last']));
			$members = array('members' => intval($count['n']), 'newuserid' => intval($user['userid']), 'newusername' => (string)$user['username']);
		}
		foreach (array('externalcache', 'searchlog') AS $table) { $db->query_write("DELETE FROM $p$table"); }	// results for the other date
		$db->query_write("REPLACE INTO {$p}steamera_state (id, cutoff, members, newuserid, newusername)
			VALUES (1, " . intval($cutoff) . ", $members[members], $members[newuserid], '" . $db->escape_string($members['newusername']) . "')");
		self::$state = array('cutoff' => $cutoff) + $members;
		self::$off = false;
		$db->query_first("SELECT RELEASE_LOCK(CONCAT(DATABASE(), '.steamera')) AS done");
	}

	/** Full counters back. "lastpost" tells the changed rows from those already done, so a broken-off run can be repeated. */
	private static function restore()
	{
		global $vbulletin;
		$db = $vbulletin->db;
		$p = TABLE_PREFIX;
		$db->query_write("
			UPDATE {$p}thread AS t INNER JOIN {$p}steamera_thread AS s ON (s.threadid = t.threadid)
			SET t.replycount = t.replycount + s.replycount, t.lastposter = s.lastposter, t.lastposterid = s.lastposterid, t.lastpostid = s.lastpostid, t.lastpost = s.lastpost
			WHERE t.lastpost < s.lastpost");
		$db->query_write("
			UPDATE {$p}forum AS f INNER JOIN {$p}steamera_forum AS s ON (s.forumid = f.forumid)
			SET f.threadcount = GREATEST(0, CAST(f.threadcount AS SIGNED) + s.threadcount), f.replycount = GREATEST(0, CAST(f.replycount AS SIGNED) + s.replycount),
				f.lastposter = s.lastposter, f.lastposterid = s.lastposterid, f.lastpostid = s.lastpostid, f.lastthread = s.lastthread,
				f.lastthreadid = s.lastthreadid, f.lasticonid = s.lasticonid, f.lastprefixid = s.lastprefixid, f.lastpost = s.lastpost
			WHERE f.lastpost < s.lastpost");
		$db->query_write("DELETE FROM {$p}steamera_thread");
		$db->query_write("DELETE FROM {$p}steamera_forum");
	}

	private static function cut($c)
	{
		global $vbulletin;
		$db = $vbulletin->db;
		$p = TABLE_PREFIX;

		// topics with replies from both sides of the date; their posts are read once, in index order
		// (a subquery per topic takes minutes)
		$db->query_write("
			INSERT INTO {$p}steamera_thread (threadid, lastpost, lastposter, lastposterid, lastpostid)
			SELECT threadid, lastpost, lastposter, lastposterid, lastpostid FROM {$p}thread WHERE dateline <= $c AND lastpost > $c");
		$db->query_write("
			UPDATE {$p}steamera_thread AS s INNER JOIN (
				SELECT STRAIGHT_JOIN e.threadid, SUM(a.dateline > $c) AS later, MAX(IF(a.dateline <= $c, a.dateline, 0)) AS last
				FROM {$p}steamera_thread AS e INNER JOIN {$p}post AS a FORCE INDEX (threadid_visible_dateline) ON (a.threadid = e.threadid AND a.visible = 1)
				GROUP BY e.threadid) AS n ON (n.threadid = s.threadid)
			SET s.replycount = n.later, s.eralastpost = n.last");
		$db->query_write("
			UPDATE {$p}steamera_thread AS s INNER JOIN (
				SELECT STRAIGHT_JOIN e.threadid, MAX(b.postid * 10000000 + b.userid) AS both_ids
				FROM {$p}steamera_thread AS e INNER JOIN {$p}post AS b FORCE INDEX (threadid_visible_dateline) ON (b.threadid = e.threadid AND b.visible = 1 AND b.dateline = e.eralastpost)
				GROUP BY e.threadid) AS n ON (n.threadid = s.threadid)
			SET s.eralastpostid = n.both_ids DIV 10000000, s.eralastuserid = n.both_ids % 10000000");
		$db->query_write("
			UPDATE {$p}thread AS t INNER JOIN {$p}steamera_thread AS s ON (s.threadid = t.threadid)
				LEFT JOIN {$p}user AS u ON (u.userid = s.eralastuserid)
				LEFT JOIN {$p}post AS l ON (l.postid = s.eralastpostid AND u.userid IS NULL)	-- guests only: reading posts is slow
			SET t.replycount = IF(t.replycount > s.replycount, t.replycount - s.replycount, 0),
				t.lastposter = COALESCE(u.username, l.username, t.postusername), t.lastposterid = IF(s.eralastpostid IS NULL, t.postuserid, s.eralastuserid),
				t.lastpostid = IFNULL(s.eralastpostid, t.firstpostid), t.lastpost = IF(s.eralastpostid IS NULL, t.dateline, s.eralastpost)
			WHERE t.lastpost > $c");

		// forums; the 2002 boards list more topics than were archived, so there only what is hidden is taken off
		$config = steam2002::config();
		$boards = array_map('intval', array_merge(array(0), $config['forums']));
		$count = array();
		$rows = $db->query_read("
			SELECT forumid, SUM(dateline <= $c) AS threads, SUM(IF(dateline <= $c, replycount + 1, 0)) AS posts,
				SUM(dateline > $c) AS laterthreads, SUM(IF(dateline > $c, replycount + 1, 0)) AS laterposts
			FROM {$p}thread WHERE visible = 1 AND open <> 10 GROUP BY forumid");
		while ($row = $db->fetch_array($rows)) { $count[$row['forumid']] = $row; }
		$forums = $db->query_read("SELECT forumid, parentid, threadcount, replycount, lastpost, lastposter, lastposterid, lastpostid, lastthread, lastthreadid, lasticonid, lastprefixid
			FROM {$p}forum WHERE lastpost > $c");
		while ($f = $db->fetch_array($forums))
		{
			$id = intval($f['forumid']);
			$n = isset($count[$id]) ? $count[$id] : array('threads' => 0, 'posts' => 0, 'laterthreads' => 0, 'laterposts' => 0);
			$archived = in_array(intval($f['parentid']), $boards, true);
			$threads = $archived ? max(0, $f['threadcount'] - $n['laterthreads']) : intval($n['threads']);
			$posts   = $archived ? max(0, $f['replycount'] - $n['laterposts']) : intval($n['posts']);
			$last = $db->query_first("SELECT * FROM {$p}thread WHERE forumid = $id AND visible = 1 AND open <> 10 AND dateline <= $c AND lastpost <= $c ORDER BY lastpost DESC LIMIT 1");
			$db->query_write("
				INSERT INTO {$p}steamera_forum (forumid, threadcount, replycount, lastpost, lastposter, lastposterid, lastpostid, lastthread, lastthreadid, lasticonid, lastprefixid)
				SELECT forumid, CAST(threadcount AS SIGNED) - $threads, CAST(replycount AS SIGNED) - $posts, lastpost, lastposter, lastposterid, lastpostid, lastthread, lastthreadid, lasticonid, lastprefixid
				FROM {$p}forum WHERE forumid = $id");
			$db->query_write("
				UPDATE {$p}forum SET threadcount = $threads, replycount = $posts, lastpost = " . intval($last['lastpost'] ?? 0) . ",
					lastposter = '" . $db->escape_string($last['lastposter'] ?? '') . "', lastposterid = " . intval($last['lastposterid'] ?? 0) . ", lastpostid = " . intval($last['lastpostid'] ?? 0) . ",
					lastthread = '" . $db->escape_string($last['title'] ?? '') . "', lastthreadid = " . intval($last['threadid'] ?? 0) . ",
					lasticonid = " . (!empty($last['pollid']) ? -1 : intval($last['iconid'] ?? 0)) . ", lastprefixid = '" . $db->escape_string($last['prefixid'] ?? '') . "'
				WHERE forumid = $id");
		}
	}
}
