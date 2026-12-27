<?php
require_once __DIR__ . '/../config.php';
function db_connect() {
    static $db;
    if ($db instanceof PDO) {
        try {
            // Check if connection is still alive
            $db->getAttribute(PDO::ATTR_CONNECTION_STATUS);
            return $db;
        } catch (PDOException $e) {
            // Connection lost, need to reconnect
            $db = null;
        }
    }

    $config_path = __DIR__ . '/../config.php';  // use __DIR__ or you deserve the pain
    if (!file_exists($config_path)) {
        throw new RuntimeException('CMS not installed. Please run install.php');
    }

    $cfg = include $config_path;
    if (!is_array($cfg)) {
        throw new RuntimeException('Invalid config file. Expected an array.');
    }

    try {
        // PERFORMANCE: "localhost" costs ~2s per connect on Windows (IPv6 ::1
        // attempt times out before the IPv4 retry), and this connection is not
        // persistent, so the page paid it on every request. See cms_db_host().
        $host = (function_exists('cms_db_host'))
            ? cms_db_host($cfg['host'] ?? '127.0.0.1')
            : (strcasecmp(trim((string) ($cfg['host'] ?? '')), 'localhost') === 0 ? '127.0.0.1' : (string) $cfg['host']);
        $dsn = "mysql:host={$host};port={$cfg['port']};dbname={$cfg['dbname']};charset=utf8mb4";
        $options = [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            // Reuse pooled connections like cms_get_db() does.
            PDO::ATTR_PERSISTENT => true,
            PDO::MYSQL_ATTR_USE_BUFFERED_QUERY => true,
            PDO::ATTR_EMULATE_PREPARES => false,
        ];
        $db = new PDO($dsn, $cfg['user'], $cfg['pass'], $options);
        return $db;
    } catch (PDOException $e) {
        throw new RuntimeException('Connection failed: ' . $e->getMessage(), 0, $e);
    }
}

function get_setting($db, $key) {
    $stmt = $db->prepare("SELECT value FROM settings WHERE `key`=?");
    $stmt->execute([$key]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    return $row ? $row['value'] : null;
}

function set_setting($db, $key, $val) {
    $stmt = $db->prepare("REPLACE INTO settings(`key`, value) VALUES(?,?)");
    $stmt->execute([$key, $val]);
}

function get_total_capacity($servers){
    $sum = 0;
    foreach ($servers as $s) $sum += $s['total_capacity'];
    return $sum;
}

function get_total_available($servers){
    $sum = 0;
    foreach ($servers as $s) $sum += $s['available_bandwidth'];
    return $sum;
}

/**
 * Probe a host:port, caching the verdict briefly.
 *
 * PERFORMANCE: this used to run a blocking fsockopen on every page render. With
 * an unreachable or unresolvable host that is a full connect/DNS timeout in the
 * request path (measured ~2s on content_servers.php). The verdict is now cached
 * on disk for a short window so at most one request per interval pays for it.
 */
function check_online($ip, $port, int $ttl = 60){
    static $memo = [];
    $key = $ip . ':' . $port;
    if (isset($memo[$key])) {
        return $memo[$key];
    }

    $cacheFile = dirname(__DIR__) . '/cache/netprobe/' . md5($key) . '.json';
    if (is_file($cacheFile) && (time() - (int) @filemtime($cacheFile)) < $ttl) {
        $cached = json_decode((string) @file_get_contents($cacheFile), true);
        if (is_array($cached) && array_key_exists('up', $cached)) {
            return $memo[$key] = (bool) $cached['up'];
        }
    }

    $fp = @fsockopen($ip, $port, $errno, $errstr, 0.5);
    $up = false;
    if ($fp) {
        fclose($fp);
        $up = true;
    } else {
        error_log("Server check failed for $ip:$port - $errstr ($errno)");
    }

    if (!is_dir(dirname($cacheFile))) {
        @mkdir(dirname($cacheFile), 0777, true);
    }
    @file_put_contents($cacheFile, json_encode(['up' => $up, 'at' => time()]), LOCK_EX);

    return $memo[$key] = $up;
}

function get_servers($db){
    // PERFORMANCE: the three SHOW COLUMNS probes below are schema introspection
    // and never change within a request; memoize them.
    static $cols = null;
    if ($cols === null) {
        try {
            $res = $db->query("SHOW COLUMNS FROM content_servers LIKE 'region'");
        } catch(PDOException $e){
            if($e->getCode()===1146) return [];
            throw $e;
        }
        $cols = ['region' => (bool) ($res && $res->rowCount() > 0)];
        $res = $db->query("SHOW COLUMNS FROM content_servers LIKE 'website'");
        $cols['website'] = (bool) ($res && $res->rowCount() > 0);
        $res = $db->query("SHOW COLUMNS FROM content_servers LIKE 'filtered'");
        $cols['filtered'] = (bool) ($res && $res->rowCount() > 0);
        $res = $db->query("SHOW COLUMNS FROM content_servers LIKE 'source'");
        $cols['source'] = (bool) ($res && $res->rowCount() > 0);
    }
    $has_region   = $cols['region'];
    $has_website  = $cols['website'];
    $has_filtered = $cols['filtered'];
    $select = "cs.id, cs.name, cs.ip, cs.port, cs.total_capacity";
    if($has_region) $select .= ", cs.region";
    if($has_website) $select .= ", cs.website";
    if($has_filtered) $select .= ", cs.filtered";
    $sql = "SELECT $select, ss.available_bandwidth, ss.unique_connections, ss.last_checked, ss.status FROM content_servers cs LEFT JOIN server_stats ss ON cs.id=ss.server_id";
    // Valve's list of 2004 and the servers added in the admin panel, or only the latter.
    if ($cols['source'] && get_setting($db, 'content_server_source') === 'own') $sql .= " WHERE cs.source = 'own'";
    try {
        $res = $db->query($sql);
    } catch(PDOException $e){
        if($e->getCode()===1146) return [];
        throw $e;
    }
    $servers = [];
    while ($row = $res->fetch(PDO::FETCH_ASSOC)){
        if(!isset($row['region'])) $row['region'] = 'Unknown';
        if(!isset($row['website'])) $row['website'] = null;
        if(!isset($row['filtered'])) $row['filtered'] = 0;
        $servers[] = $row;
    }
    return $servers;
}

function get_last_update($db){
    $res = $db->query("SELECT MAX(last_checked) AS last_update FROM server_stats");
    $row = $res->fetch(PDO::FETCH_ASSOC);
    return $row ? $row['last_update'] : null;
}

function update_server_stats($db, &$server){
    if (!$server['last_checked'] || strtotime($server['last_checked']) < time() - 43200) {
        $status = 'DOWN';
        $available = 0;
        $unique = 0;
        $fp = @fsockopen($server['ip'], $server['port'], $errno, $errstr, 0.5);
        if (!$fp) {
            error_log("Failed to connect to server {$server['ip']}:{$server['port']} - $errstr ($errno)");
        }
        if ($fp) {
            fwrite($fp, "STATS\n");
            stream_set_timeout($fp, 2);
            $response = fgets($fp, 1024);
            if ($response) {
                list($available, $unique) = array_map('intval', explode(' ', trim($response)));
                $status = 'UP';
            }
            fclose($fp);
        }
        $stmt = $db->prepare("REPLACE INTO server_stats(server_id, available_bandwidth, unique_connections, last_checked, status) VALUES(?, ?, ?, NOW(), ?)");
        $stmt->execute([$server['id'], $available, $unique, $status]);
        $server['available_bandwidth'] = $available;
        $server['unique_connections'] = $unique;
        $server['status'] = $status;
        $server['last_checked'] = date('Y-m-d H:i:s');
    }
}

/**
 * Fills in what the content server pages draw from server_stats: the bandwidth that
 * is free, the load and the free part in percent, and whether the server is down.
 * A server without figures counts as idle.
 */
function cms_server_loads(array $servers): array {
    foreach ($servers as &$s) {
        $capacity  = max(0, (float)($s['total_capacity'] ?? 0));
        $s['down'] = strtoupper((string)($s['status'] ?? '')) === 'DOWN';
        $free = $s['down'] ? 0 : (float)($s['available_bandwidth'] ?? $capacity);
        $s['total_capacity']      = $capacity;
        $s['available_bandwidth'] = max(0, min($capacity, $free));
        $s['load_percent']  = $capacity > 0 && !$s['down'] ? (1 - $s['available_bandwidth'] / $capacity) * 100 : 0;
        $s['avail_percent'] = 100 - $s['load_percent'];
    }
    unset($s);
    return $servers;
}

/**
 * One server of the 2003 status page (archived_steampowered/status_pages/2003_server_status).
 * $fastest is the largest capacity on the page: its bar has the full width.
 */
function render_server_block(array $s, float $fastest): string {
    $id    = (int)$s['id'];
    $h     = fn($text): string => htmlspecialchars((string)$text);
    $mbps  = fn($n): string => number_format((float)$n, 2, '.', '') . 'Mbps';
    $down  = $s['down'];
    $load  = (int)$s['load_percent'];
    $width = $fastest > 0 ? (int)round($s['total_capacity'] / $fastest * 100) : 0;
    $title = $down ? 'Server is down.  No information available.'
        : 'Available: ' . $mbps($s['total_capacity']) . ' | Current Load: ' . number_format($s['load_percent'], 1) . '%';
    $host  = !empty($s['website']) ? '<a href="' . $h($s['website']) . '">' . $h($s['name']) . '</a>'
        : $h($s['ip'] ?: $s['name']);
    ob_start();
    ?>
    <!-- ===== BEGIN CONTENT SERVER BLOCK ===== -->
    <span class="linky" onclick="showBranch('Server<?php echo $id; ?>Details');swapPlus('plus<?php echo $id; ?>')"><img class="plusMinus" id="plus<?php echo $id; ?>" src="./img/plus.gif" alt=""></span>
    <div class="statusBlock" title="<?php echo $title; ?>">
    <h2 class="<?php echo $down ? 'status-down' : 'status'; ?>">CONTENT SERVER <?php echo $id; ?> - <?php echo $h(mb_strtoupper((string)$s['name'], 'UTF-8')); ?><?php if ($down) echo ' - DOWN'; ?></h2>
    <?php if (!$down): ?>
    <table class="statusGraph" cellspacing="0" width="<?php echo $width; ?>%">
            <tr>
                    <?php if ($load > 0): ?><td class="CurrentLoad" width="<?php echo $load; ?>%" height="6"></td><?php endif; ?>
                    <td class="AvailableBytesPerSecond" width="<?php echo 100 - $load; ?>%" height="6"></td>
            </tr>
    </table>
    <?php endif; ?>
    <div class="statusDetails" id="Server<?php echo $id; ?>Details">
    <table class="status">
            <tr>
                    <td class="details">Status</td>
                    <td class="<?php echo $down ? 'status-down' : 'maize'; ?>"><?php echo $down ? 'DOWN' : 'Alive'; ?></td>
            </tr>
            <tr>
                    <td>Host</td>
                    <td><?php echo $host; ?><?php if (!empty($s['filtered'])): ?> [<a class="filter_link" href="filtered_servers.php">filtered</a>]<?php endif; ?></td>
            </tr>
            <?php if (!$down): ?>
            <tr>
                    <td>Total capacity (bandwidth)</td>
                    <td><?php echo $mbps($s['total_capacity']); ?></td>
            </tr>
            <tr>
                    <td>Current available bandwidth</td>
                    <td><?php echo $mbps($s['available_bandwidth']); ?></td>
            </tr>
            <?php endif; ?>
    </table>
    </div>
    </div>
    <!-- ===== END CONTENT SERVER BLOCK ===== -->
    <?php
    return ob_get_clean();
}

function rng_player_series(int $pts, int $start, int $step, int $cap): array {
    $usage = [];
    for ($i = 0; $i <= $pts; $i++) {
        $ts   = $start + $i * $step;
        $prev = ($i > 0 && isset($usage[$i-1]['v'])) ? $usage[$i-1]['v'] : rand(10_000, 90_000);
        $usage[] = ['t'=>$ts, 'v'=>max(0,min($cap, $prev + rand(-3_000,3_000)))];
    }
    // servers = cream line with a few bumps
    $baseline = 50_000;
    $capArr   = array_fill(0, $pts+1, $baseline);
    for ($j = 0; $j < 10; $j++) {
        $k = rand(10, $pts-10);
        $capArr[$k] += rand(200, 50_000);
    }
    return [$usage, $capArr];
}

function rng_bw_series(int $pts, int $start, int $step, int $cap): array {
    $usage = [];
    for ($i = 0; $i <= $pts; $i++) {
        $ts   = $start + $i * $step;
        $prev = $usage[$i-1]['v'] ?? rand(2_500, 5_500);
        $usage[] = ['t'=>$ts, 'v'=>max(1_200,min(6_500, $prev + rand(-300,300)))];
    }
    // capacity spikes (white stubs)
    $capArr = array_fill(0, $pts+1, $cap);
    for ($j = 0; $j < 6; $j++) {
        $k = rand(5, $pts-5);
        $capArr[$k] += rand(400,1_600);
    }
    return [$usage, $capArr];
}

/* ────────────────────────────────────────────────────────────
 * Monthly-average headline stats
 *   • unique users  (distinct SteamIDs per calendar month)
 *   • player minutes (Σ of session-minutes per month)
 * Returns: ['users'=>int, 'minutes'=>int]
 * ──────────────────────────────────────────────────────────── */
function headline_stats(int $maxConcurrent): array
{
    $useDB = false; /*(USE_DATABASE && ($_GET['source'] ?? '') !== 'rng')
             || ($_GET['source'] ?? '') === 'db';*/

    if ($useDB) {
        $db = db_connect();   // <- your own connector

        /* 12-month window, one row per calendar month, then AVG() */
        $sql = "
          SELECT
             AVG(m.users)   AS avg_users,
             AVG(m.minutes) AS avg_minutes
          FROM (
              SELECT
                  COUNT(DISTINCT user_id)             AS users,
                  SUM(TIMESTAMPDIFF(MINUTE,
                                   session_start,
                                   session_end))      AS minutes
              FROM   player_sessions
              WHERE  session_start >= CURDATE() - INTERVAL 12 MONTH
              GROUP  BY YEAR(session_start), MONTH(session_start)
          ) m";
        $row = $db->query($sql)->fetch_assoc();

        // DB columns are NULL if you don’t have 12 full months yet ⇒ fall back.
        if ($row && $row['avg_users'] !== null && $row['avg_minutes'] !== null) {
            return ['users'   => (int) $row['avg_users'],
                    'minutes' => (int) $row['avg_minutes']];
        }
        /* <— fall through to RNG if query empty */
    }

    /* ───── Random, but plausible ───── */
    $avgUsers   = max($maxConcurrent + rand(50_000, 200_000), 1_000_000);
    $avgMinutes = rand(3_500_000_000, 5_000_000_000);   // 3.5-5.0 B

    return ['users'=>$avgUsers, 'minutes'=>$avgMinutes];
}

function human_unit_format(int|float $n): string {
    $n = (float)$n;
    if ($n >= 1_000_000_000) {
        return number_format($n / 1_000_000_000, 3) . ' billion';
    }
    if ($n >= 1_000_000) {
        return number_format($n / 1_000_000, 2) . ' million';
    }
    if ($n >= 1_000) {
        return number_format($n / 1_000, 1) . ' thousand';
    }
    if ($n >= 100) {
        return number_format($n / 100, 0) . ' hundred';
    }
    return (string)number_format($n);
}

/**
 * 3rd-party mod player counts for status/3rdparty_status.html: HL1 mods,
 * Source mods and their total, one point per $step seconds over 48 hours
 * ending at the current $step bucket. Seeded by that bucket, so the graph
 * (cms/utilities/player_graph.php?series=3rdparty) and the page's
 * current/min/max legend show the same numbers until the next bucket.
 * Returns ['start'=>int, 'hl1'=>int[], 'source'=>int[], 'total'=>int[],
 *          'minutes'=>int (player minutes per month)].
 */
function thirdparty_player_data(int $pts = 144, int $step = 1200): array {
    $end   = intdiv(time(), $step) * $step;
    $start = $end - $pts * $step;
    mt_srand(intdiv($end, $step));
    $hl1 = $src = $tot = [];
    $h = mt_rand(3_000, 6_000);
    $s = mt_rand(12_000, 20_000);
    for ($i = 0; $i <= $pts; $i++) {
        // Daily swing on top of a random walk: busiest in the evening (PST).
        $hour  = (int)gmdate('G', $start + $i * $step - 8 * 3600);
        $daily = sin(($hour - 14) / 24 * 2 * M_PI);
        $h = max(800,   min(9_000,  $h + mt_rand(-250, 250)));
        $s = max(5_000, min(28_000, $s + mt_rand(-700, 700)));
        $hl1[] = (int)round($h * (1 + 0.25 * $daily));
        $src[] = (int)round($s * (1 + 0.25 * $daily));
        $tot[] = $hl1[$i] + $src[$i];
    }
    $minutes = mt_rand(900_000_000, 1_400_000_000);
    mt_srand();   // later callers get unseeded numbers again
    return ['start' => $start, 'hl1' => $hl1, 'source' => $src, 'total' => $tot,
            'minutes' => $minutes];
}

/* ---------- unified getters ---------- */
function player_data(int $pts, int $start, int $step, int $cap): array {
    /*if ((USE_DATABASE && ($_GET['source']??'')!=='rng') || ($_GET['source']??'')==='db') {
        return rng_player_series($pts, $start, $step, $cap);   // or rng_bw_series(…)
    }*/
    return rng_player_series($pts, $start, $step, $cap);
}

function bw_data(int $pts, int $start, int $step, int $cap): array {
    /*if ((USE_DATABASE && ($_GET['source']??'')!=='rng') || ($_GET['source']??'')==='db') {
        return  rng_bw_series($pts, $start, $step, $cap);
    }*/
    return rng_bw_series($pts, $start, $step, $cap);
}

/**
 * Load game stats data for the 2006+ status page template
 */
function load_game_stats_data(): array {
    $db = db_connect();

    // Load game stats from database
    $stats = [];
    $totalPlayers = 0;
    $totalServers = 0;
    $totalMinutes = 0;

    try {
        $res = $db->query('SELECT * FROM game_stats ORDER BY display_order ASC');
        while ($row = $res->fetch(PDO::FETCH_ASSOC)) {
            $players = (int)$row['current_players'];
            $servers = (int)$row['current_servers'];
            $minutes = (int)$row['player_minutes_per_month'];

            $totalPlayers += $players;
            $totalServers += $servers;
            $totalMinutes += $minutes;

            $stats[] = [
                'game_name'         => $row['game_name'],
                'game_website'      => $row['game_website'] ?? null,
                'players_formatted' => number_format($players),
                'servers_formatted' => number_format($servers),
                'minutes_label'     => human_unit_format($minutes),
            ];
        }
    } catch (PDOException $e) {
        // Table might not exist
    }

    // Load summary settings
    $avgUsers         = get_setting($db, 'game_stats_avg_users') ?: '2,357,340';
    $avgMinutes       = (int)(get_setting($db, 'game_stats_avg_minutes') ?: 9434000000);
    $lastUpdatedText  = get_setting($db, 'game_stats_last_updated_text') ?: date('g:ia T, F d Y');
    $currentPlayersTotal = get_setting($db, 'game_stats_current_players_total') ?: number_format($totalPlayers);
    $peakPlayersTotal    = get_setting($db, 'game_stats_peak_players_total') ?: number_format($totalPlayers);
    $currentServersTotal = get_setting($db, 'game_stats_current_servers_total') ?: number_format($totalServers);
    $peakServersTotal    = get_setting($db, 'game_stats_peak_servers_total') ?: number_format($totalServers);

    // Format avg minutes as "X.XXX billion (Y,YYY years)"
    $avgMinutesLabel = human_unit_format($avgMinutes);
    $avgMinutesYears = number_format(floor($avgMinutes / 60 / 24 / 365));

    return [
        'stats' => $stats,
        'summary' => [
            'current_players' => is_numeric($currentPlayersTotal) ? number_format((int)$currentPlayersTotal) : $currentPlayersTotal,
            'peak_players'    => is_numeric($peakPlayersTotal) ? number_format((int)$peakPlayersTotal) : $peakPlayersTotal,
            'current_servers' => is_numeric($currentServersTotal) ? number_format((int)$currentServersTotal) : $currentServersTotal,
            'peak_servers'    => is_numeric($peakServersTotal) ? number_format((int)$peakServersTotal) : $peakServersTotal,
        ],
        'totals' => [
            'players_formatted' => number_format($totalPlayers),
            'servers_formatted' => number_format($totalServers),
            'minutes_label'     => human_unit_format($totalMinutes),
        ],
        'avg_users'          => is_numeric($avgUsers) ? number_format((int)$avgUsers) : $avgUsers,
        'avg_minutes_label'  => $avgMinutesLabel,
        'avg_minutes_years'  => $avgMinutesYears,
        'last_updated_text'  => $lastUpdatedText,
    ];
}
?>
