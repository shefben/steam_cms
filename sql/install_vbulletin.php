<?php
/**
 * Installs the vBulletin forum (forum/) from the dump in sql/vbulletin_forum/.
 *
 * The import is a list of small tasks. Finished ones are noted in the table
 * cms_install_progress of the forum database, so it can be stopped and carried
 * on at any time. install.php runs it a few seconds per request with a progress
 * bar; from the command line, in the CMS folder:
 *
 *     php sql/install_vbulletin.php http://host/path-of-the-cms [forum database] [password for all accounts]
 *
 * takes the connection from cms/config.php and carries on where the browser
 * left off. A forum that is already there is kept, never overwritten; to start
 * over, drop its database first.
 */
class VBulletinInstall
{
    /** Tables big enough to build their indexes after the rows. */
    private const BIG = 3000000;

    private PDO $db;
    private string $dir;
    private array $manifest;

    /**
     * $c: host, port, user, pass, forum_dbname, url (of the CMS), email;
     * password: for every account of the archive (default: the dump's own,
     * "slsmaster"); support_email: replaces Valve's in the page footer
     */
    public function __construct(private array $c)
    {
        if (!preg_match('/^[A-Za-z0-9_]{1,64}$/', $c['forum_dbname'])) {
            throw new RuntimeException('The forum database name may only contain letters, digits and underscores.');
        }
        $this->dir = __DIR__ . '/vbulletin_forum';
        $this->manifest = json_decode((string)@file_get_contents($this->dir . '/manifest.json'), true) ?: [];
        $this->db = new PDO("mysql:host=$c[host];port=" . (int)$c['port'], $c['user'], $c['pass'], [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_NUM,
        ]);
        // the dump is raw bytes; vBulletin's schema predates strict mode
        $this->db->exec("SET NAMES binary");
        $this->db->exec("SET SESSION sql_mode = '', foreign_key_checks = 0, wait_timeout = 28800");
        foreach (['myisam_sort_buffer_size' => 268435456, 'bulk_insert_buffer_size' => 67108864, 'max_statement_time' => 0] as $name => $value) {
            try { $this->db->exec("SET SESSION $name = $value"); } catch (PDOException $e) { /* not on this server */ }
        }
    }

    private function one(string $sql)
    {
        return $this->db->query($sql)->fetchColumn();
    }

    /** 'none', 'unfinished' (an import of ours was interrupted) or 'installed'. */
    public function state(): string
    {
        $tables = $this->db->query("SELECT table_name FROM information_schema.tables WHERE table_schema = '{$this->c['forum_dbname']}'
            AND table_name IN ('cms_install_progress', 'post', 'user')")->fetchAll(PDO::FETCH_COLUMN);
        return in_array('cms_install_progress', $tables) ? 'unfinished' : ($tables ? 'installed' : 'none');
    }

    // ------------------------------------------------------------- the tasks

    /** [name, label, share of the progress bar], in order */
    private function tasks(): array
    {
        $tasks = [['schema', 'Creating the forum tables', 1]];
        $files = $this->manifest['files'];
        foreach ($files as $i => $file) {
            $table = array_key_first($file['tables']);
            $tasks[] = ["file:$i", count($file['tables']) > 1 ? 'Importing settings, styles and forums' : "Importing: $table", $file['bytes'] / 1e6];
            if ($file['bytes'] > self::BIG && $table !== array_key_first($files[$i + 1]['tables'] ?? ['' => 0])) {
                $tasks[] = ["keys:$table", "Building the indexes: $table", $file['bytes'] / 1e6];
            }
        }
        $tasks[] = ['accounts', 'Setting the password of the accounts', 5];
        $tasks[] = ['groups', 'Building the search index: thread titles', 60];
        for ($from = 0; $from <= $this->manifest['lastpostid']; $from += 500000) {
            $tasks[] = ["search:$from", 'Building the search index: posts', 60];
        }
        foreach (['groupid', 'ipaddress', 'dateline', 'userid', 'searchgroupid'] as $key) {
            $tasks[] = ["index:$key", 'Building the search index: sorting', 40];
        }
        $tasks[] = ['keys:searchcore_text', 'Building the search index: words (the longest step)', 900];
        $tasks[] = ['finish', 'Setting up the forum', 1];
        return $tasks;
    }

    /**
     * Work for about $seconds (a single task may take longer).
     * Returns ['done' => bool, 'percent' => int, 'label' => what comes next].
     */
    public function run(float $seconds): array
    {
        if (!$this->manifest) {
            throw new RuntimeException('The forum dump (sql/vbulletin_forum/) is missing.');
        }
        if (!is_dir(dirname(__DIR__) . '/forum/includes') || !is_writable(dirname(__DIR__) . '/forum/includes')) {
            throw new RuntimeException('The folder forum/includes/ is missing or not writable, so the forum cannot be set up.');
        }
        $name = $this->c['forum_dbname'];
        // a page that is reloaded must not start a second import beside the first
        if (!$this->one("SELECT GET_LOCK('$name.install', 0)")) {
            return $this->progress(true);
        }
        $state = $this->state();
        if ($state === 'none') {
            $this->db->exec("CREATE DATABASE IF NOT EXISTS `$name` CHARACTER SET latin1 COLLATE latin1_swedish_ci");
        }
        $this->db->exec("USE `$name`");
        if ($state === 'installed') {
            $this->finish();
            return ['done' => true, 'percent' => 100, 'label' => 'The forum database was already there and has been kept.'];
        }
        $this->db->exec('CREATE TABLE IF NOT EXISTS cms_install_progress (task VARCHAR(64) NOT NULL PRIMARY KEY)');

        $done = array_flip($this->db->query('SELECT task FROM cms_install_progress')->fetchAll(PDO::FETCH_COLUMN));
        $start = microtime(true);
        foreach ($this->tasks() as [$task, $label]) {
            if (isset($done[$task])) { continue; }
            if (microtime(true) - $start > $seconds) { return $this->progress(false); }
            [$kind, $arg] = explode(':', $task . ':');
            $this->{'task_' . $kind}($arg);
            if ($task === 'finish') {
                $this->db->exec('DROP TABLE cms_install_progress');
                return ['done' => true, 'percent' => 100, 'label' => 'The forum is ready.'];
            }
            $this->db->exec("INSERT INTO cms_install_progress VALUES ('$task')");
        }
        return ['done' => true, 'percent' => 100, 'label' => 'The forum is ready.'];
    }

    private function progress(bool $busy): array
    {
        $done = [];
        try {
            $done = array_flip($this->db->query("SELECT task FROM `{$this->c['forum_dbname']}`.cms_install_progress")->fetchAll(PDO::FETCH_COLUMN));
        } catch (PDOException $e) { /* the other request is only just starting */ }
        $all = $part = 0;
        $next = '';
        foreach ($this->tasks() as [$task, $label, $size]) {
            $all += $size;
            if (isset($done[$task])) { $part += $size; } elseif ($next === '') { $next = $label; }
        }
        return ['done' => false, 'busy' => $busy, 'percent' => (int)floor(100 * $part / $all), 'label' => $next];
    }

    private function task_schema(): void
    {
        foreach (explode(";\n", (string)file_get_contents($this->dir . '/schema.sql')) as $sql) {
            if (trim($sql) !== '') { $this->db->exec($sql); }
        }
        // these five are put back sorted, after the rows
        $this->db->exec('ALTER TABLE searchcore DROP KEY groupid, DROP KEY ipaddress, DROP KEY dateline, DROP KEY userid, DROP KEY searchgroupid');
        $this->db->exec('ALTER TABLE searchcore_text DISABLE KEYS');
    }

    private function task_file(string $i): void
    {
        $file = $this->manifest['files'][(int)$i];
        $first = true;
        foreach (array_slice($this->manifest['files'], 0, (int)$i) as $before) {
            if (array_key_first($before['tables']) === array_key_first($file['tables'])) { $first = false; }
        }
        if ($first) {
            foreach (array_keys($file['tables']) as $table) {
                $this->db->exec("TRUNCATE TABLE `$table`");
                if ($file['bytes'] > self::BIG && count($file['tables']) === 1) { $this->db->exec("ALTER TABLE `$table` DISABLE KEYS"); }
            }
        }
        $in = @gzopen($this->dir . '/' . $file['file'], 'rb');
        if (!$in) { throw new RuntimeException("Cannot read sql/vbulletin_forum/$file[file]."); }
        $sql = '';
        $bytes = 0;
        while (($line = gzgets($in)) !== false) {
            $bytes += strlen($line);
            $sql .= $line;
            // rows have no line breaks of their own, so this can only be the end of a statement;
            // IGNORE: when a file is read again after an interruption, some rows are there already
            if (str_ends_with($line, ");\n")) {
                $this->db->exec('INSERT IGNORE' . substr($sql, 6));
                $sql = '';
            }
        }
        gzclose($in);
        if ($bytes !== $file['bytes'] || $sql !== '') { throw new RuntimeException("sql/vbulletin_forum/$file[file] is damaged or incomplete."); }
    }

    private function task_keys(string $table): void
    {
        $this->db->query("ALTER TABLE `$table` ENABLE KEYS")->closeCursor();
    }

    /** Every archived member gets the password chosen in the installer. */
    private function task_accounts(): void
    {
        if (($this->c['password'] ?? '') !== '') {
            $this->db->prepare('UPDATE user SET password = MD5(CONCAT(?, salt))')->execute([md5($this->c['password'])]);
        }
        if (($this->c['support_email'] ?? '') !== '') {
            foreach (['template', 'template_un'] as $column) {
                $this->db->prepare("UPDATE template SET `$column` = REPLACE(REPLACE(`$column`, 'steamsupport@valvesoftware.com', ?), 'SteamSupport@ValveSoftware.com', ?)
                    WHERE product = 'steam2002'")->execute([$this->c['support_email'], $this->c['support_email']]);
            }
        }
    }

    /** What vBulletin's own "Rebuild Search Index" would write, in SQL: threads ... */
    private function task_groups(): void
    {
        $this->db->exec('TRUNCATE TABLE searchgroup');
        $this->db->exec('TRUNCATE TABLE searchgroup_text');
        $this->db->exec('INSERT INTO searchgroup (contenttypeid, groupid, dateline, userid, username)
            SELECT 2, threadid, lastpost, postuserid, postusername FROM thread WHERE open <> 10 ORDER BY threadid');
        $this->db->exec('INSERT INTO searchgroup_text (searchgroupid, title)
            SELECT searchgroupid, title FROM searchgroup INNER JOIN thread ON (threadid = groupid) WHERE contenttypeid = 2');
    }

    /** ... and posts, a range at a time; the id of the post serves as id of the entry. */
    private function task_search(string $from): void
    {
        $range = 'p.postid >= ' . (int)$from . ' AND p.postid < ' . ((int)$from + 500000);
        $this->db->exec("INSERT IGNORE INTO searchcore (searchcoreid, contenttypeid, primaryid, groupcontenttypeid, groupid, dateline, userid, username, ipaddress, searchgroupid)
            SELECT p.postid, 1, p.postid, 2, p.threadid, p.dateline, p.userid, p.username, p.ipaddress, g.searchgroupid
            FROM post AS p INNER JOIN searchgroup AS g ON (g.contenttypeid = 2 AND g.groupid = p.threadid) WHERE $range");
        $this->db->exec("INSERT IGNORE INTO searchcore_text (searchcoreid, title, keywordtext)
            SELECT p.postid, p.title, CONCAT(p.title, ' ', p.pagetext) FROM post AS p WHERE $range");
    }

    private function task_index(string $key): void
    {
        $columns = $key === 'groupid' ? 'groupcontenttypeid, groupid' : $key;
        if (!$this->db->query("SHOW INDEX FROM searchcore WHERE key_name = '$key'")->fetch()) {
            $this->db->exec("ALTER TABLE searchcore ADD KEY `$key` ($columns)");
        }
    }

    private function task_finish(): void
    {
        foreach ($this->manifest['rows'] as $table => $rows) {
            $have = (int)$this->one("SELECT COUNT(*) FROM `$table`");
            if ($have < $rows) { throw new RuntimeException("The forum table $table has $have of $rows rows."); }
        }
        $this->finish();
    }

    // ------------------------------------------------------- address and config

    private function finish(): void
    {
        $options = ['bburl' => rtrim($this->c['url'], '/') . '/forum'];
        if (!empty($this->c['email'])) { $options['webmasteremail'] = $this->c['email']; }
        $stored = @unserialize((string)$this->one("SELECT data FROM datastore WHERE title = 'options'"), ['allowed_classes' => false]);
        foreach ($options as $name => $value) {
            $this->db->prepare('UPDATE setting SET value = ? WHERE varname = ?')->execute([$value, $name]);
            if (is_array($stored)) { $stored[$name] = $value; }
        }
        if (is_array($stored)) {
            $this->db->prepare("UPDATE datastore SET data = ? WHERE title = 'options'")->execute([serialize($stored)]);
        }

        $v = fn($value) => var_export($value, true);
        $config = "<?php
// written by the CMS installer (sql/install_vbulletin.php)
\$config['Database']['dbtype'] = 'mysqli';
\$config['Database']['dbname'] = {$v($this->c['forum_dbname'])};
\$config['Database']['tableprefix'] = '';
\$config['Database']['technicalemail'] = '';
\$config['Database']['force_sql_mode'] = true;

\$config['MasterServer']['servername'] = {$v($this->c['host'])};
\$config['MasterServer']['port'] = {$v((int)$this->c['port'])};
\$config['MasterServer']['username'] = {$v($this->c['user'])};
\$config['MasterServer']['password'] = {$v($this->c['pass'])};
\$config['MasterServer']['usepconnect'] = 0;

\$config['SlaveServer']['servername'] = '';
\$config['SlaveServer']['port'] = 3306;
\$config['SlaveServer']['username'] = '';
\$config['SlaveServer']['password'] = '';
\$config['SlaveServer']['usepconnect'] = 0;

\$config['Misc']['admincpdir'] = 'admincp';
\$config['Misc']['modcpdir'] = 'modcp';
\$config['Misc']['cookieprefix'] = 'bb';
\$config['Misc']['forumpath'] = '';
\$config['Misc']['cookie_security_hash'] = '';
\$config['Misc']['maxwidth'] = 2592;
\$config['Misc']['maxheight'] = 1944;

// user ids; 9 is \"Steampowered.com Administrator\"
\$config['SpecialUsers']['canviewadminlog'] = '9';
\$config['SpecialUsers']['canpruneadminlog'] = '9';
\$config['SpecialUsers']['canrunqueries'] = '';
\$config['SpecialUsers']['undeletableusers'] = '';
\$config['SpecialUsers']['superadministrators'] = '9';

\$config['Datastore']['class'] = 'vB_Datastore';
\$config['Mysqli']['ini_file'] = '';
";
        if (file_put_contents(dirname(__DIR__) . '/forum/includes/config.php', $config) === false) {
            throw new RuntimeException('forum/includes/config.php could not be written.');
        }
    }
}

if (PHP_SAPI === 'cli' && realpath($_SERVER['SCRIPT_FILENAME']) === __FILE__) {
    if (empty($argv[1])) { exit("Usage: php sql/install_vbulletin.php http://host/path-of-the-cms [forum database] [password]\n"); }
    $c = require dirname(__DIR__) . '/cms/config.php';
    set_time_limit(0);
    $install = new VBulletinInstall($c + ['forum_dbname' => $argv[2] ?? 'vb_steam', 'url' => $argv[1], 'email' => '', 'password' => $argv[3] ?? '']);
    do {
        $r = $install->run(0.1);
        printf("%s %3d%%  %s\n", date('H:i:s'), $r['percent'], $r['label']);
        if (!empty($r['busy'])) { sleep(5); }
    } while (!$r['done']);
}
