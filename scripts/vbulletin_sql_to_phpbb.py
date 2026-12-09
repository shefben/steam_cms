#!/usr/bin/env python3
"""
VBulletin SQL Dump → phpBB Historical Forum Data Converter

Parses the raw vBulletin MySQL dump (db-03-01-2.valvesoftware.com-mysql-vb_steam.sql)
and converts forums, users, threads, and posts into phpBB-compatible SQL
with is_historical=1 flags for the steamcms historical_filter extension.

Output matches the format used by historical_forum_data_complete.sql:
  - Forums:  phpbb_forums  (forum_id, forum_name, forum_desc, parent_id, forum_type, is_historical)
  - Users:   phpbb_users   (user_id, username, username_clean, user_password, user_email, user_regdate, is_historical)
  - Topics:  phpbb_topics  (topic_id, forum_id, topic_title, topic_poster, topic_time, topic_posts_approved, topic_views, is_historical)
  - Posts:   phpbb_posts   (post_id, topic_id, forum_id, poster_id, post_time, post_subject, post_text, poster_ip, is_historical)

Usage:
    python vbulletin_sql_to_phpbb.py <input_sql> [output_sql]
    python vbulletin_sql_to_phpbb.py ../db-03-01-2.valvesoftware.com-mysql-vb_steam.sql historical_forum_vbulletin_import.sql
"""

import re
import sys
import os
import csv
import io
from datetime import datetime
from collections import OrderedDict


# ============================================================
# Configuration
# ============================================================

# ID offsets to avoid collisions with existing phpBB data
FORUM_ID_OFFSET = 1000    # vb forumid 7 -> phpbb forum_id 1007
USER_ID_OFFSET = 100000   # vb userid 4 -> phpbb user_id 100004
# Topics and posts keep their original vBulletin IDs since they're
# already in high ranges and won't collide with phpBB auto-increment

# Prefix for historical display names
HISTORICAL_PREFIX = '[2004] '

# Placeholder email for historical users
HISTORICAL_EMAIL = 'historical@steamforums.local'

# Maximum posts per INSERT batch (prevents huge single statements)
BATCH_SIZE = 500

# vBulletin forum categories that are actually categories (forum_type=0 in phpBB)
# These will be detected from parentid=-1 in the vBulletin data


# ============================================================
# SQL Value Parser
# ============================================================

def parse_sql_values(line):
    """
    Parse a MySQL INSERT INTO ... VALUES (...),(...),... statement.
    Returns (column_names, list_of_tuples).

    Handles:
    - Escaped quotes within strings (\' and \")
    - Commas inside quoted strings
    - NULL values
    - Numeric values
    """
    # Extract column names
    col_match = re.match(r"INSERT INTO `\w+`\s*\(([^)]+)\)\s*VALUES\s*", line)
    if not col_match:
        return None, []

    columns = [c.strip().strip('`') for c in col_match.group(1).split(',')]
    values_start = col_match.end()
    values_str = line[values_start:].rstrip(';\n\r ')

    rows = []
    pos = 0
    length = len(values_str)

    while pos < length:
        # Find opening paren
        while pos < length and values_str[pos] != '(':
            pos += 1
        if pos >= length:
            break
        pos += 1  # skip '('

        # Parse values within this tuple
        row = []
        while pos < length:
            # Skip whitespace
            while pos < length and values_str[pos] == ' ':
                pos += 1

            if pos >= length:
                break

            if values_str[pos] == ')':
                pos += 1  # skip ')'
                break
            elif values_str[pos] == ',':
                pos += 1  # skip comma between values
                continue
            elif values_str[pos] == '\'':
                # String value - find matching closing quote
                pos += 1
                val_parts = []
                while pos < length:
                    if values_str[pos] == '\\' and pos + 1 < length:
                        # Escaped character
                        val_parts.append(values_str[pos + 1])
                        pos += 2
                    elif values_str[pos] == '\'':
                        # Check for '' escape
                        if pos + 1 < length and values_str[pos + 1] == '\'':
                            val_parts.append("'")
                            pos += 2
                        else:
                            pos += 1  # skip closing quote
                            break
                    else:
                        val_parts.append(values_str[pos])
                        pos += 1
                row.append(''.join(val_parts))
            elif values_str[pos:pos+4].upper() == 'NULL':
                row.append(None)
                pos += 4
            else:
                # Numeric value
                val_start = pos
                while pos < length and values_str[pos] not in (',', ')'):
                    pos += 1
                row.append(values_str[val_start:pos].strip())

        if len(row) == len(columns):
            rows.append(tuple(row))
        elif len(row) > 0:
            # Pad or truncate to match columns
            if len(row) < len(columns):
                row.extend([None] * (len(columns) - len(row)))
            rows.append(tuple(row[:len(columns)]))

    return columns, rows


def make_row_dict(columns, row):
    """Convert a column list and value tuple to a dict."""
    return {columns[i]: row[i] for i in range(min(len(columns), len(row)))}


# ============================================================
# BBCode Converter (vBulletin → phpBB)
# ============================================================

def convert_bbcode(text):
    """
    Convert vBulletin BBCode to phpBB-compatible BBCode.
    Most tags are identical, but some differ.
    """
    if not text:
        return ''

    # vBulletin uses [QUOTE=username;postid] -> phpBB uses [quote="username"]
    text = re.sub(
        r'\[QUOTE=([^;\]]+);?\d*\]',
        r'[quote="\1"]',
        text, flags=re.IGNORECASE
    )
    text = re.sub(r'\[QUOTE\]', '[quote]', text, flags=re.IGNORECASE)
    text = re.sub(r'\[/QUOTE\]', '[/quote]', text, flags=re.IGNORECASE)

    # [FONT=...] -> strip (phpBB doesn't support font tags by default)
    text = re.sub(r'\[FONT=[^\]]*\]', '', text, flags=re.IGNORECASE)
    text = re.sub(r'\[/FONT\]', '', text, flags=re.IGNORECASE)

    # [SIZE=N] -> [size=N] (phpBB supports this)
    text = re.sub(r'\[SIZE=', '[size=', text, flags=re.IGNORECASE)
    text = re.sub(r'\[/SIZE\]', '[/size]', text, flags=re.IGNORECASE)

    # [COLOR=...] -> [color=...]
    text = re.sub(r'\[COLOR=', '[color=', text, flags=re.IGNORECASE)
    text = re.sub(r'\[/COLOR\]', '[/color]', text, flags=re.IGNORECASE)

    # [INDENT] -> strip (not standard in phpBB)
    text = re.sub(r'\[INDENT\]', '', text, flags=re.IGNORECASE)
    text = re.sub(r'\[/INDENT\]', '', text, flags=re.IGNORECASE)

    # [THREAD=id]text[/THREAD] -> [url]text[/url]
    text = re.sub(r'\[THREAD=\d+\]', '[url]', text, flags=re.IGNORECASE)
    text = re.sub(r'\[/THREAD\]', '[/url]', text, flags=re.IGNORECASE)

    # [POST=id]text[/POST] -> [url]text[/url]
    text = re.sub(r'\[POST=\d+\]', '', text, flags=re.IGNORECASE)
    text = re.sub(r'\[/POST\]', '', text, flags=re.IGNORECASE)

    # [ATTACH]id[/ATTACH] -> [attachment]id[/attachment] (or strip)
    text = re.sub(r'\[ATTACH\](\d+)\[/ATTACH\]', r'[attachment]\1[/attachment]', text, flags=re.IGNORECASE)

    # [SIGPIC] -> strip
    text = re.sub(r'\[SIGPIC\].*?\[/SIGPIC\]', '', text, flags=re.IGNORECASE)

    # [HIGHLIGHT] -> [b] (approximate)
    text = re.sub(r'\[HIGHLIGHT\]', '[b]', text, flags=re.IGNORECASE)
    text = re.sub(r'\[/HIGHLIGHT\]', '[/b]', text, flags=re.IGNORECASE)

    # Normalize line endings
    text = text.replace('\r\n', '\n').replace('\r', '\n')

    return text


# ============================================================
# SQL Escaping
# ============================================================

def fix_mojibake(s):
    """
    Fix double-encoded UTF-8 (UTF-8 bytes stored in Latin1 columns).
    e.g. 'PortuguÃªs' -> 'Português'
    """
    try:
        # Try to re-encode as Latin1 and decode as UTF-8
        # This reverses the double-encoding: str -> latin1 bytes -> utf-8 str
        fixed = s.encode('latin1').decode('utf-8')
        return fixed
    except (UnicodeDecodeError, UnicodeEncodeError):
        # Mixed encoding or actual Latin1 data - return as-is
        return s


def sql_escape(val):
    """Escape a string value for MySQL INSERT."""
    if val is None:
        return 'NULL'
    s = str(val)
    # Fix double-encoded UTF-8 from Latin1 MySQL dumps
    s = fix_mojibake(s)
    s = s.replace('\\', '\\\\')
    s = s.replace("'", "\\'")
    s = s.replace('\n', '\\n')
    s = s.replace('\r', '\\r')
    s = s.replace('\t', '\\t')
    s = s.replace('\0', '')
    return f"'{s}'"


def sql_int(val, default=0):
    """Convert a value to int for SQL, with a default."""
    if val is None:
        return str(default)
    try:
        return str(int(val))
    except (ValueError, TypeError):
        return str(default)


# ============================================================
# Main Parser Class
# ============================================================

class VBulletinSQLParser:
    def __init__(self, input_path, output_path=None):
        self.input_path = input_path
        self.output_path = output_path or 'historical_forum_vbulletin_import.sql'

        # Collected data
        self.forums = OrderedDict()   # vb forumid -> dict
        self.users = OrderedDict()    # vb userid -> dict
        self.threads = OrderedDict()  # vb threadid -> dict
        self.posts = []               # list of post dicts

        # User ID mapping: vb_userid -> phpbb_user_id
        self.user_id_map = {}
        self.next_user_id = USER_ID_OFFSET + 1

        # Track which tables we've seen
        self.current_table = None

        # Stats
        self.stats = {
            'forums': 0,
            'users': 0,
            'threads': 0,
            'posts': 0,
            'invisible_posts': 0,
            'invisible_threads': 0,
        }

    def map_user_id(self, vb_userid):
        """Get or create phpBB user ID for a vBulletin user ID."""
        vb_userid = str(vb_userid)
        if vb_userid not in self.user_id_map:
            self.user_id_map[vb_userid] = self.next_user_id
            self.next_user_id += 1
        return self.user_id_map[vb_userid]

    def map_forum_id(self, vb_forumid):
        """Convert vBulletin forum ID to phpBB forum ID."""
        return int(vb_forumid) + FORUM_ID_OFFSET

    def parse(self):
        """Parse the SQL dump file."""
        print(f"Parsing {self.input_path}...")
        file_size = os.path.getsize(self.input_path)
        print(f"File size: {file_size / (1024*1024):.1f} MB")

        current_table = None
        line_buffer = []
        lines_processed = 0

        with open(self.input_path, 'rb') as f:
            for raw_line in f:
                lines_processed += 1
                if lines_processed % 100000 == 0:
                    print(f"  Processed {lines_processed} lines... "
                          f"(forums={self.stats['forums']}, users={self.stats['users']}, "
                          f"threads={self.stats['threads']}, posts={self.stats['posts']})")

                # Decode Latin1 bytes to proper Unicode (the vBulletin dump is Latin1)
                line = raw_line.decode('latin1')
                stripped = line.strip()

                # Detect table context from comments or DROP/CREATE
                if stripped.startswith('-- Dumping data for table'):
                    table_match = re.search(r'`(\w+)`', stripped)
                    if table_match:
                        current_table = table_match.group(1)

                # Only process INSERT statements for tables we care about
                if not stripped.startswith('INSERT INTO'):
                    continue

                table_match = re.match(r'INSERT INTO `(\w+)`', stripped)
                if not table_match:
                    continue

                table_name = table_match.group(1)

                if table_name == 'forum':
                    self._parse_forum_insert(stripped)
                elif table_name == 'user':
                    self._parse_user_insert(stripped)
                elif table_name == 'thread':
                    self._parse_thread_insert(stripped)
                elif table_name == 'post':
                    self._parse_post_insert(stripped)

        print(f"\nParsing complete!")
        print(f"  Forums:  {self.stats['forums']}")
        print(f"  Users:   {self.stats['users']}")
        print(f"  Threads: {self.stats['threads']}")
        print(f"  Posts:   {self.stats['posts']}")
        print(f"  Invisible posts:   {self.stats['invisible_posts']}")
        print(f"  Invisible threads: {self.stats['invisible_threads']}")

    def _parse_forum_insert(self, line):
        """Parse INSERT INTO `forum` statement."""
        columns, rows = parse_sql_values(line)
        if not columns:
            return

        for row in rows:
            d = make_row_dict(columns, row)
            forumid = d.get('forumid')
            if forumid is None:
                continue

            self.forums[forumid] = {
                'forumid': int(forumid),
                'title': d.get('title', ''),
                'description': d.get('description', ''),
                'parentid': int(d.get('parentid', 0) or 0),
                'displayorder': int(d.get('displayorder', 0) or 0),
            }
            self.stats['forums'] += 1

    def _parse_user_insert(self, line):
        """Parse INSERT INTO `user` statement."""
        columns, rows = parse_sql_values(line)
        if not columns:
            return

        for row in rows:
            d = make_row_dict(columns, row)
            userid = d.get('userid')
            if userid is None:
                continue

            self.users[userid] = {
                'userid': int(userid),
                'username': d.get('username', ''),
                'joindate': int(d.get('joindate', 0) or 0),
                'posts': int(d.get('posts', 0) or 0),
                'usertitle': d.get('usertitle', ''),
                'homepage': d.get('homepage', ''),
            }
            self.stats['users'] += 1

    def _parse_thread_insert(self, line):
        """Parse INSERT INTO `thread` statement."""
        columns, rows = parse_sql_values(line)
        if not columns:
            return

        for row in rows:
            d = make_row_dict(columns, row)
            threadid = d.get('threadid')
            if threadid is None:
                continue

            visible = int(d.get('visible', 0) or 0)
            title = d.get('title', '')
            if visible != 1:
                self.stats['invisible_threads'] += 1
                title = '[invisible] ' + title

            self.threads[threadid] = {
                'threadid': int(threadid),
                'title': title,
                'forumid': int(d.get('forumid', 0) or 0),
                'postuserid': int(d.get('postuserid', 0) or 0),
                'postusername': d.get('postusername', ''),
                'dateline': int(d.get('dateline', 0) or 0),
                'replycount': int(d.get('replycount', 0) or 0),
                'views': int(d.get('views', 0) or 0),
                'sticky': int(d.get('sticky', 0) or 0),
                'firstpostid': int(d.get('firstpostid', 0) or 0),
                'visible': visible,
            }
            self.stats['threads'] += 1

    def _parse_post_insert(self, line):
        """Parse INSERT INTO `post` statement."""
        columns, rows = parse_sql_values(line)
        if not columns:
            return

        for row in rows:
            d = make_row_dict(columns, row)
            postid = d.get('postid')
            if postid is None:
                continue

            visible = int(d.get('visible', 0) or 0)
            if visible != 1:
                self.stats['invisible_posts'] += 1

            self.posts.append({
                'postid': int(postid),
                'threadid': int(d.get('threadid', 0) or 0),
                'userid': int(d.get('userid', 0) or 0),
                'username': d.get('username', ''),
                'title': d.get('title', ''),
                'dateline': int(d.get('dateline', 0) or 0),
                'pagetext': d.get('pagetext', ''),
                'ipaddress': d.get('ipaddress', ''),
            })
            self.stats['posts'] += 1

    # ========================================================
    # SQL Output Generation
    # ========================================================

    def generate_output(self):
        """Generate the phpBB-compatible historical SQL file."""
        print(f"\nGenerating output: {self.output_path}")

        # Build user ID map for all users referenced in posts/threads
        self._build_user_map()

        with open(self.output_path, 'w', encoding='utf-8') as f:
            self._write_header(f)
            self._write_schema_alterations(f)
            self._write_forums(f)
            self._write_users(f)
            self._write_topics(f)
            self._write_posts(f)
            self._write_forum_stats_update(f)
            self._write_footer(f)

        output_size = os.path.getsize(self.output_path)
        print(f"Output file: {self.output_path} ({output_size / (1024*1024):.1f} MB)")

    def _build_user_map(self):
        """Build the vBulletin userid -> phpBB user_id mapping."""
        # Map all known users
        for vb_uid in sorted(self.users.keys(), key=lambda x: int(x)):
            self.map_user_id(vb_uid)

        # Also map users referenced in posts who might not be in user table
        # (userid=0 means guest in vBulletin - map to anonymous)
        post_userids = set()
        for post in self.posts:
            uid = str(post['userid'])
            if uid != '0' and uid not in self.user_id_map:
                post_userids.add(uid)

        for uid in sorted(post_userids):
            self.map_user_id(uid)

        # Map thread posters
        for tid, thread in self.threads.items():
            uid = str(thread['postuserid'])
            if uid != '0' and uid not in self.user_id_map:
                self.map_user_id(uid)

        print(f"  User ID map: {len(self.user_id_map)} users mapped")

    def _write_header(self, f):
        """Write SQL file header."""
        now = datetime.now().strftime('%Y-%m-%d %H:%M:%S')
        f.write(f"-- Historical Steam Forum Data (vBulletin Import)\n")
        f.write(f"-- Source: {os.path.basename(self.input_path)}\n")
        f.write(f"-- Generated: {now}\n")
        f.write(f"-- This data only displays when using Steam 2003/2004 phpBB styles\n")
        f.write(f"--\n")
        f.write(f"-- Forums:  {self.stats['forums']}\n")
        f.write(f"-- Users:   {self.stats['users']}\n")
        f.write(f"-- Threads: {self.stats['threads']}\n")
        f.write(f"-- Posts:   {self.stats['posts']}\n")
        f.write(f"--\n")
        f.write(f"-- ID Offsets:\n")
        f.write(f"--   Forum IDs:  vb_id + {FORUM_ID_OFFSET}\n")
        f.write(f"--   User IDs:   sequential from {USER_ID_OFFSET + 1}\n")
        f.write(f"--   Topic/Post: original vBulletin IDs\n")
        f.write(f"\n")

    def _write_schema_alterations(self, f):
        """Write ALTER TABLE statements to add is_historical columns."""
        f.write("SET FOREIGN_KEY_CHECKS = 0;\n")
        f.write("SET NAMES utf8mb4;\n\n")
        f.write("-- Add historical data columns if not present\n")
        f.write("ALTER TABLE phpbb_users ADD COLUMN IF NOT EXISTS is_historical TINYINT(1) DEFAULT 0;\n")
        f.write("ALTER TABLE phpbb_forums ADD COLUMN IF NOT EXISTS is_historical TINYINT(1) DEFAULT 0;\n")
        f.write("ALTER TABLE phpbb_topics ADD COLUMN IF NOT EXISTS is_historical TINYINT(1) DEFAULT 0;\n")
        f.write("ALTER TABLE phpbb_posts ADD COLUMN IF NOT EXISTS is_historical TINYINT(1) DEFAULT 0;\n")
        f.write("\n")
        f.write("-- Add indexes for historical filter performance\n")
        f.write("-- These are safe to run multiple times (IF NOT EXISTS)\n")
        f.write("ALTER TABLE phpbb_posts ADD INDEX IF NOT EXISTS idx_posts_historical (is_historical);\n")
        f.write("ALTER TABLE phpbb_posts ADD INDEX IF NOT EXISTS idx_posts_topic_historical (topic_id, is_historical);\n")
        f.write("ALTER TABLE phpbb_posts ADD INDEX IF NOT EXISTS idx_posts_forum_historical (forum_id, is_historical);\n")
        f.write("ALTER TABLE phpbb_topics ADD INDEX IF NOT EXISTS idx_topics_historical (is_historical);\n")
        f.write("ALTER TABLE phpbb_forums ADD INDEX IF NOT EXISTS idx_forums_historical (is_historical);\n")
        f.write("\n")

    def _write_forums(self, f):
        """Write forum INSERT statements."""
        f.write("-- " + "=" * 60 + "\n")
        f.write("-- Historical Forums\n")
        f.write("-- " + "=" * 60 + "\n\n")

        # Separate categories (parentid == -1 or 0 in vBulletin = top-level category)
        # and forums (parentid > 0 = subforum)
        categories = []
        forums = []

        for fid, forum in sorted(self.forums.items(), key=lambda x: int(x[0])):
            parent = forum['parentid']
            if parent <= 0:
                categories.append(forum)
            else:
                forums.append(forum)

        # Write categories (forum_type=0 = category in phpBB)
        if categories:
            f.write("-- Categories (forum_type=0)\n")
            f.write("INSERT IGNORE INTO phpbb_forums (forum_id, forum_name, forum_desc, parent_id, forum_type, left_id, right_id, is_historical) VALUES\n")
            lines = []
            for i, forum in enumerate(categories):
                phpbb_id = self.map_forum_id(forum['forumid'])
                name = sql_escape(HISTORICAL_PREFIX + forum['title'])
                desc = sql_escape(forum['description'] or '')
                # left_id/right_id: use large values to not conflict; will need REPAIR later
                left_id = phpbb_id * 2
                right_id = left_id + 1
                lines.append(f"({phpbb_id}, {name}, {desc}, 0, 0, {left_id}, {right_id}, 1)")
            f.write(',\n'.join(lines) + ';\n\n')

        # Write forums (forum_type=1 = forum in phpBB)
        if forums:
            f.write("-- Forums (forum_type=1)\n")
            f.write("INSERT IGNORE INTO phpbb_forums (forum_id, forum_name, forum_desc, parent_id, forum_type, left_id, right_id, is_historical) VALUES\n")
            lines = []
            for forum in forums:
                phpbb_id = self.map_forum_id(forum['forumid'])
                phpbb_parent = self.map_forum_id(forum['parentid'])
                name = sql_escape(HISTORICAL_PREFIX + forum['title'])
                desc = sql_escape(forum['description'] or '')
                left_id = phpbb_id * 2
                right_id = left_id + 1
                lines.append(f"({phpbb_id}, {name}, {desc}, {phpbb_parent}, 1, {left_id}, {right_id}, 1)")
            f.write(',\n'.join(lines) + ';\n\n')

    def _write_users(self, f):
        """Write user INSERT statements."""
        f.write("-- " + "=" * 60 + "\n")
        f.write("-- Historical Users\n")
        f.write("-- " + "=" * 60 + "\n\n")

        # Collect all users: from user table + any referenced in posts/threads
        all_users = {}

        # Users from the user table
        for vb_uid, user in self.users.items():
            phpbb_uid = self.user_id_map.get(str(vb_uid))
            if phpbb_uid is None:
                continue
            all_users[phpbb_uid] = {
                'user_id': phpbb_uid,
                'username': user['username'],
                'joindate': user['joindate'],
                'posts': user['posts'],
            }

        # Users only known from posts (not in user table)
        post_users = {}
        for post in self.posts:
            uid_str = str(post['userid'])
            if uid_str != '0' and uid_str not in self.users:
                phpbb_uid = self.user_id_map.get(uid_str)
                if phpbb_uid and phpbb_uid not in all_users:
                    post_users[phpbb_uid] = {
                        'user_id': phpbb_uid,
                        'username': post['username'],
                        'joindate': post['dateline'],
                        'posts': 0,
                    }

        all_users.update(post_users)

        # Write in batches
        users_sorted = sorted(all_users.values(), key=lambda u: u['user_id'])
        for batch_start in range(0, len(users_sorted), BATCH_SIZE):
            batch = users_sorted[batch_start:batch_start + BATCH_SIZE]
            f.write("INSERT IGNORE INTO phpbb_users (user_id, username, username_clean, user_password, user_email, user_regdate, user_posts, user_type, is_historical) VALUES\n")
            lines = []
            for user in batch:
                uid = user['user_id']
                display_name = HISTORICAL_PREFIX + user['username']
                clean_name = user['username'].lower().replace(' ', '_')
                regdate = user['joindate']
                posts = user['posts']
                lines.append(
                    f"({uid}, {sql_escape(display_name)}, {sql_escape(clean_name)}, "
                    f"'', {sql_escape(HISTORICAL_EMAIL)}, {sql_int(regdate)}, "
                    f"{sql_int(posts)}, 2, 1)"
                )
            f.write(',\n'.join(lines) + ';\n\n')

        print(f"  Users written: {len(all_users)}")

    def _write_topics(self, f):
        """Write topic/thread INSERT statements."""
        f.write("-- " + "=" * 60 + "\n")
        f.write("-- Historical Topics (Threads)\n")
        f.write("-- " + "=" * 60 + "\n\n")

        threads_sorted = sorted(self.threads.values(), key=lambda t: t['threadid'])
        for batch_start in range(0, len(threads_sorted), BATCH_SIZE):
            batch = threads_sorted[batch_start:batch_start + BATCH_SIZE]
            f.write("INSERT IGNORE INTO phpbb_topics (topic_id, forum_id, topic_title, topic_poster, topic_time, topic_posts_approved, topic_views, topic_status, is_historical) VALUES\n")
            lines = []
            for thread in batch:
                topic_id = thread['threadid']
                forum_id = self.map_forum_id(thread['forumid'])
                title = sql_escape(HISTORICAL_PREFIX + thread['title'])

                # Map poster
                vb_uid = str(thread['postuserid'])
                if vb_uid == '0':
                    # Guest poster - create/find user from username
                    poster_id = 1  # anonymous/guest
                else:
                    poster_id = self.user_id_map.get(vb_uid, 1)

                topic_time = thread['dateline']
                posts_approved = thread['replycount'] + 1  # replies + original post
                views = thread['views']
                # topic_status: 0=unlocked, 1=locked (vBulletin open: 1=open, 0=closed)
                status = 0  # all historical topics are effectively locked

                lines.append(
                    f"({topic_id}, {forum_id}, {title}, {poster_id}, "
                    f"{sql_int(topic_time)}, {sql_int(posts_approved)}, "
                    f"{sql_int(views)}, {status}, 1)"
                )
            f.write(',\n'.join(lines) + ';\n\n')

        print(f"  Topics written: {len(threads_sorted)}")

    def _write_posts(self, f):
        """Write post INSERT statements."""
        f.write("-- " + "=" * 60 + "\n")
        f.write("-- Historical Posts\n")
        f.write("-- " + "=" * 60 + "\n\n")

        # Build thread->forum mapping
        thread_forum_map = {}
        for tid, thread in self.threads.items():
            thread_forum_map[thread['threadid']] = self.map_forum_id(thread['forumid'])

        posts_sorted = sorted(self.posts, key=lambda p: p['postid'])
        posts_written = 0
        posts_skipped_no_thread = 0

        for batch_start in range(0, len(posts_sorted), BATCH_SIZE):
            batch = posts_sorted[batch_start:batch_start + BATCH_SIZE]
            lines = []

            for post in batch:
                threadid = post['threadid']
                forum_id = thread_forum_map.get(threadid)
                if forum_id is None:
                    # Post belongs to an invisible/deleted thread - skip
                    posts_skipped_no_thread += 1
                    continue

                post_id = post['postid']
                topic_id = threadid

                # Map poster
                vb_uid = str(post['userid'])
                if vb_uid == '0':
                    poster_id = 1
                else:
                    poster_id = self.user_id_map.get(vb_uid, 1)

                post_time = post['dateline']
                subject = sql_escape(post['title'] or '')
                text = convert_bbcode(post['pagetext'] or '')
                text_escaped = sql_escape(text)
                ip = post.get('ipaddress', '127.0.0.1') or '127.0.0.1'

                lines.append(
                    f"({post_id}, {topic_id}, {forum_id}, {poster_id}, "
                    f"{sql_int(post_time)}, {subject}, {text_escaped}, "
                    f"{sql_escape(ip)}, 1)"
                )
                posts_written += 1

            if lines:
                f.write("INSERT IGNORE INTO phpbb_posts (post_id, topic_id, forum_id, poster_id, post_time, post_subject, post_text, poster_ip, is_historical) VALUES\n")
                f.write(',\n'.join(lines) + ';\n\n')

        print(f"  Posts written: {posts_written}")
        print(f"  Posts skipped (no matching thread): {posts_skipped_no_thread}")

    def _write_forum_stats_update(self, f):
        """Write UPDATE statements to set forum topic/post counts."""
        f.write("-- " + "=" * 60 + "\n")
        f.write("-- Update forum statistics\n")
        f.write("-- " + "=" * 60 + "\n\n")

        # Count topics and posts per forum
        forum_topics = {}
        forum_posts = {}

        for tid, thread in self.threads.items():
            fid = self.map_forum_id(thread['forumid'])
            forum_topics[fid] = forum_topics.get(fid, 0) + 1

        thread_forum_map = {}
        for tid, thread in self.threads.items():
            thread_forum_map[thread['threadid']] = self.map_forum_id(thread['forumid'])

        for post in self.posts:
            fid = thread_forum_map.get(post['threadid'])
            if fid:
                forum_posts[fid] = forum_posts.get(fid, 0) + 1

        for fid in sorted(set(list(forum_topics.keys()) + list(forum_posts.keys()))):
            topics = forum_topics.get(fid, 0)
            posts = forum_posts.get(fid, 0)
            f.write(f"UPDATE phpbb_forums SET forum_topics_approved = {topics}, "
                    f"forum_posts_approved = {posts} WHERE forum_id = {fid};\n")

        f.write("\n")

        # Update topic first/last post IDs
        f.write("-- Update topic first/last post references\n")
        f.write("UPDATE phpbb_topics t SET\n")
        f.write("  topic_first_post_id = (SELECT MIN(p.post_id) FROM phpbb_posts p WHERE p.topic_id = t.topic_id AND p.is_historical = 1),\n")
        f.write("  topic_last_post_id = (SELECT MAX(p.post_id) FROM phpbb_posts p WHERE p.topic_id = t.topic_id AND p.is_historical = 1),\n")
        f.write("  topic_last_post_time = (SELECT MAX(p.post_time) FROM phpbb_posts p WHERE p.topic_id = t.topic_id AND p.is_historical = 1)\n")
        f.write("WHERE t.is_historical = 1;\n\n")

        # Update forum last post references
        f.write("-- Update forum last post references\n")
        f.write("UPDATE phpbb_forums f SET\n")
        f.write("  forum_last_post_id = (SELECT MAX(p.post_id) FROM phpbb_posts p WHERE p.forum_id = f.forum_id AND p.is_historical = 1),\n")
        f.write("  forum_last_post_time = (SELECT MAX(p.post_time) FROM phpbb_posts p WHERE p.forum_id = f.forum_id AND p.is_historical = 1)\n")
        f.write("WHERE f.is_historical = 1;\n\n")

    def _write_footer(self, f):
        """Write SQL file footer."""
        f.write("SET FOREIGN_KEY_CHECKS = 1;\n\n")
        f.write(f"-- Import complete. Run phpBB's ACP -> Forums -> Resync to fix left/right IDs.\n")


# ============================================================
# Main
# ============================================================

def main():
    if len(sys.argv) < 2:
        print("Usage: python vbulletin_sql_to_phpbb.py <input_sql> [output_sql]")
        print()
        print("Example:")
        print("  python vbulletin_sql_to_phpbb.py ../db-03-01-2.valvesoftware.com-mysql-vb_steam.sql")
        print("  python vbulletin_sql_to_phpbb.py ../db-03-01-2.valvesoftware.com-mysql-vb_steam.sql historical_vb_import.sql")
        sys.exit(1)

    input_path = sys.argv[1]
    output_path = sys.argv[2] if len(sys.argv) > 2 else 'historical_forum_vbulletin_import.sql'

    if not os.path.exists(input_path):
        print(f"Error: Input file not found: {input_path}")
        sys.exit(1)

    parser = VBulletinSQLParser(input_path, output_path)
    parser.parse()
    parser.generate_output()

    print("\nDone! Next steps:")
    print(f"  1. Review the output file: {output_path}")
    print(f"  2. Import into phpBB database: mysql -u root phpbb < {output_path}")
    print(f"  3. Run phpBB ACP -> Forums -> Resync Statistics")
    print(f"  4. Verify historical data shows in 2003/2004 themes")


if __name__ == '__main__':
    main()
