<?php
/**
 * Shared data helpers for the Episode One / Episode Two / TF2 gameplay stats
 * and achievements pages (cms/stats/ep1_stats.php, ep2_stats.php,
 * ep2_achievements.php, tf2_stats.php, tf2_achievements.php).
 *
 * Everything is read from the emulator's own database (stmserver, on the
 * same MariaDB server as the CMS) - nothing here writes to it:
 *
 *   achievement_master      appID, achNumber, iconClosed, name, description, apiname
 *   achievement_percent     appID, achNumber, percent (the SteamDB global dump)
 *   user_achievements       steam_id, app_id, stat_id, bit_position, achieved_at
 *   user_stats_data         steam_id, app_id, stat_id, stat_value, last_updated
 *   user_stats              user_id, app_id, stat (name), value
 *   minutesplayedperday     AccountID, GameID, DayPlayed (RTime32, 0 = lifetime), MinutesPlayed
 *   cser_events             event_type 'gamestats' = one Source game-stats upload
 *                           (sent when a game session ends), data = JSON
 *
 * Stat ids (user_stats_data / user_achievements) are mapped to names with
 * the app's newest text stats schema, files/stat_schemas/<app>_v<n>_stats.vdf,
 * the same file the emulator's StatsManager uses. The schema is only read
 * when there is player data to map.
 */
require_once __DIR__ . '/../db.php';

const CMS_GS_TZ = 'America/Los_Angeles';

/** Rows of a stmserver query, [] on any database error. */
function cms_gs_rows(string $sql, array $params = []): array
{
    try {
        $st = cms_get_db()->prepare($sql);
        $st->execute($params);
        return $st->fetchAll(PDO::FETCH_ASSOC);
    } catch (Throwable $e) {
        error_log('gameplay stats: ' . $e->getMessage());
        return [];
    }
}

function cms_gs_row(string $sql, array $params = []): array
{
    return cms_gs_rows($sql, $params)[0] ?? [];
}

/**
 * Repairs names that were stored as UTF-8 read as Windows-1252 and encoded
 * again, possibly more than once ("PiÃƒÂ±ata Party" -> "Piñata Party").
 */
function cms_gs_fix_text(string $s): string
{
    static $cp1252 = [
        0x20AC => 0x80, 0x201A => 0x82, 0x0192 => 0x83, 0x201E => 0x84, 0x2026 => 0x85,
        0x2020 => 0x86, 0x2021 => 0x87, 0x02C6 => 0x88, 0x2030 => 0x89, 0x0160 => 0x8A,
        0x2039 => 0x8B, 0x0152 => 0x8C, 0x017D => 0x8E, 0x2018 => 0x91, 0x2019 => 0x92,
        0x201C => 0x93, 0x201D => 0x94, 0x2022 => 0x95, 0x2013 => 0x96, 0x2014 => 0x97,
        0x02DC => 0x98, 0x2122 => 0x99, 0x0161 => 0x9A, 0x203A => 0x9B, 0x0153 => 0x9C,
        0x017E => 0x9E, 0x0178 => 0x9F,
    ];
    for ($pass = 0; $pass < 4; $pass++) {
        if (!preg_match('/[\x{00C2}-\x{00C5}][\x{0080}-\x{00BF}\x{0152}-\x{2122}]/u', $s)) {
            break;
        }
        $bytes = '';
        foreach (preg_split('//u', $s, -1, PREG_SPLIT_NO_EMPTY) as $ch) {
            $cp = mb_ord($ch, 'UTF-8');
            if ($cp < 0x100) {
                $bytes .= chr($cp);
            } elseif (isset($cp1252[$cp])) {
                $bytes .= chr($cp1252[$cp]);
            } else {
                return $s;
            }
        }
        if ($bytes === $s || !mb_check_encoding($bytes, 'UTF-8')) {
            break;
        }
        $s = $bytes;
    }
    return $s;
}

// --------------------------------------------------------------- formatting

/** 1234567 -> "1,234,567". */
function cms_gs_count(int $n): string
{
    return number_format($n);
}

/** 12.3456 -> "12.35%". */
function cms_gs_pct2(float $p): string
{
    return number_format($p, 2) . '%';
}

/** Achievement percentages as the archive shows them: "79.6%", "71%". */
function cms_gs_pct1(float $p): string
{
    $s = number_format($p, 1, '.', '');
    if (substr($s, -2) === '.0') {
        $s = substr($s, 0, -2);
    }
    return $s . '%';
}

/** Minutes -> "4h 03m". */
function cms_gs_hm(float $minutes): string
{
    $m = (int)round($minutes);
    return sprintf('%dh %02dm', intdiv($m, 60), $m % 60);
}

/** A UTC 'Y-m-d H:i:s' / unix time as Valve's local time. */
function cms_gs_local($when): ?DateTimeImmutable
{
    if ($when === null || $when === '' || $when === 0 || $when === '0') {
        return null;
    }
    try {
        $utc = new DateTimeZone('UTC');
        $d = is_numeric($when)
            ? (new DateTimeImmutable('@' . (int)$when))->setTimezone($utc)
            : new DateTimeImmutable((string)$when, $utc);
        return $d->setTimezone(new DateTimeZone(CMS_GS_TZ));
    } catch (Throwable $e) {
        return null;
    }
}

/**
 * [earliest, latest] of several (first, last) pairs, as local DateTimes;
 * [null, null] when there is no data at all.
 */
function cms_gs_range(array $pairs): array
{
    $first = $last = null;
    foreach ($pairs as [$a, $b]) {
        $a = cms_gs_local($a);
        $b = cms_gs_local($b);
        if ($a && (!$first || $a < $first)) {
            $first = $a;
        }
        if ($b && (!$last || $b > $last)) {
            $last = $b;
        }
    }
    return [$first, $last];
}

// -------------------------------------------------------------- stats schema

/** The emulator's newest text stats schema for an app, or null. */
function cms_gs_schema_file(int $appid): ?string
{
    $files = dirname(CMS_ROOT, 2); // .../emulator/files (CMS is files/webroot/2004_cms)
    $best = null;
    $bestVer = -1;
    foreach (['stats_schemas', 'stat_schemas'] as $dir) {
        foreach (glob("$files/$dir/{$appid}_v*_stats.vdf") ?: [] as $f) {
            if (preg_match('/_v(\d+)_stats\.vdf$/i', $f, $m) && (int)$m[1] > $bestVer) {
                $bestVer = (int)$m[1];
                $best = $f;
            }
        }
        if ($best !== null) {
            break;
        }
    }
    return $best;
}

/**
 * Stat ids of an app's schema: ['stats' => [id => name],
 * 'achievements' => [lower api name => [stat id, bit]]].
 */
function cms_gs_schema(int $appid): array
{
    static $cache = [];
    if (isset($cache[$appid])) {
        return $cache[$appid];
    }
    $out = ['stats' => [], 'achievements' => []];
    $file = cms_gs_schema_file($appid);
    $text = $file ? @file_get_contents($file) : false;
    if ($text === false || $text === '') {
        return $cache[$appid] = $out;
    }
    // Tokenise the KeyValues text: quoted strings and braces.
    preg_match_all('/"((?:[^"\\\\]|\\\\.)*)"|([{}])/', $text, $m, PREG_SET_ORDER);
    $stack = [];
    $key = null;
    foreach ($m as $tok) {
        if (isset($tok[2]) && $tok[2] !== '') {
            if ($tok[2] === '{') {
                $stack[] = $key === null ? '' : strtolower($key);
                $key = null;
            } else {
                array_pop($stack);
            }
            continue;
        }
        if ($key === null) {
            $key = $tok[1];
            continue;
        }
        // key/value pair at path $stack
        $depth = count($stack);
        $name = strtolower($key);
        if ($name === 'name') {
            // <app> / stats / <id> / name
            if ($depth === 3 && $stack[1] === 'stats' && ctype_digit($stack[2])) {
                $out['stats'][(int)$stack[2]] = $tok[1];
            }
            // <app> / stats / <id> / bits / <bit> / name
            if ($depth === 5 && $stack[1] === 'stats' && $stack[3] === 'bits'
                && ctype_digit($stack[2]) && ctype_digit($stack[4])) {
                $out['achievements'][strtolower($tok[1])] = [(int)$stack[2], (int)$stack[4]];
            }
        }
        $key = null;
    }
    return $cache[$appid] = $out;
}

// --------------------------------------------------------------- players

/** Account ids (low 32 bits of the SteamID) with stats/achievements for an app. */
function cms_gs_stat_players(int $appid): array
{
    $ids = [];
    foreach (cms_gs_rows(
        'SELECT DISTINCT (steam_id & 4294967295) AS a FROM stmserver.user_stats_data WHERE app_id = ?
         UNION SELECT DISTINCT (steam_id & 4294967295) FROM stmserver.user_achievements WHERE app_id = ?
         UNION SELECT DISTINCT (user_id & 4294967295) FROM stmserver.user_stats WHERE app_id = ?',
        [$appid, $appid, $appid]) as $r) {
        $ids[(int)$r['a']] = true;
    }
    return $ids;
}

/** [stat id, bit] => number of players who unlocked it. */
function cms_gs_unlock_counts(int $appid): array
{
    $out = [];
    foreach (cms_gs_rows(
        'SELECT stat_id, bit_position, COUNT(DISTINCT steam_id & 4294967295) AS n
           FROM stmserver.user_achievements
          WHERE app_id = ? AND achieved_at <> 0
          GROUP BY stat_id, bit_position', [$appid]) as $r) {
        $out[(int)$r['stat_id'] . ':' . (int)$r['bit_position']] = (int)$r['n'];
    }
    return $out;
}

// ----------------------------------------------------------- achievements

/**
 * An app's achievements, most-earned first, for the achievements pages.
 * Percentages are the emulator's own players' unlocks over the players with
 * stats for the app (as the emulator's GetGlobalAchievementPercentagesForApp
 * does); with no players yet, the stmserver.achievement_percent dump.
 *
 * @param callable|null $keep fn(int $achNumber): bool - which achievements to list
 */
function cms_gs_achievements(int $appid, ?callable $keep = null): array
{
    $rows = cms_gs_rows(
        'SELECT m.achNumber, m.iconClosed, m.name, m.description, m.apiname, p.percent
           FROM stmserver.achievement_master m
           LEFT JOIN stmserver.achievement_percent p ON p.appID = m.appID AND p.achNumber = m.achNumber
          WHERE m.appID = ?
          ORDER BY m.achNumber', [$appid]);
    if ($keep !== null) {
        $rows = array_values(array_filter($rows, fn($r) => $keep((int)$r['achNumber'])));
    }

    $players = count(cms_gs_stat_players($appid));
    $live = null;
    if ($players > 0) {
        $schema = cms_gs_schema($appid)['achievements'];
        if ($schema) {
            $counts = cms_gs_unlock_counts($appid);
            $live = [];
            foreach ($rows as $r) {
                $sb = $schema[strtolower((string)$r['apiname'])] ?? null;
                $n = $sb ? ($counts[$sb[0] . ':' . $sb[1]] ?? 0) : 0;
                $live[(int)$r['achNumber']] = 100.0 * $n / $players;
            }
        }
    }

    $root = cms_root_path();
    $out = [];
    foreach ($rows as $r) {
        $num = (int)$r['achNumber'];
        $pct = $live !== null ? $live[$num] : (float)($r['percent'] ?? 0);
        // The icons are mirrored locally in images/apps/<app>/ (the
        // media.steampowered.com community images path).
        $file = basename((string)parse_url((string)$r['iconClosed'], PHP_URL_PATH));
        $icon = ($file !== '' && is_file(CMS_ROOT . "/images/apps/$appid/$file"))
            ? "$root/images/apps/$appid/" . rawurlencode($file)
            : (string)$r['iconClosed'];
        $out[] = [
            'number'      => $num,
            'apiname'     => (string)$r['apiname'],
            'name'        => cms_gs_fix_text((string)$r['name']),
            'description' => cms_gs_fix_text((string)$r['description']),
            'icon'        => $icon,
            'percent_raw' => $pct,
            'percent'     => cms_gs_pct1($pct),
        ];
    }
    usort($out, fn($a, $b) => [$b['percent_raw'], $a['number']] <=> [$a['percent_raw'], $b['number']]);
    return $out;
}

// ------------------------------------------------- Episode One / Two overview

/**
 * The overview numbers of the Episode One / Episode Two stats pages.
 *
 *   sessions         game-stats uploads (cser_events 'gamestats', one per
 *                    finished session) for the app / its game directory
 *   total_time       minutesplayedperday: minutes / players
 *   session_time     minutesplayedperday minutes / sessions
 *   games_completed  players who unlocked the "beat the game" achievement /
 *                    players with playtime or stats for the app
 *   hdr, captions, commentary, completion_time, final_map: carried only
 *                    inside the raw game-stats blobs, which the emulator does
 *                    not decode - always zero for now.
 *   collected        date range of the uploads / playtime / unlocks
 */
function cms_gs_episode_overview(int $appid, string $gamedir, string $beatApi): array
{
    $ev = cms_gs_row(
        "SELECT COUNT(*) AS n, MIN(event_time) AS a, MAX(event_time) AS b
           FROM stmserver.cser_events
          WHERE event_type = 'gamestats'
            AND (JSON_VALUE(data, '$.app_id') = ? OR LOWER(JSON_VALUE(data, '$.game_directory')) = ?)",
        [(string)$appid, strtolower($gamedir)]);
    $sessions = (int)($ev['n'] ?? 0);

    $pt = cms_gs_row(
        'SELECT SUM(MinutesPlayed) AS m, COUNT(DISTINCT AccountID) AS p,
                MIN(NULLIF(DayPlayed, 0)) AS a, MAX(NULLIF(DayPlayed, 0)) AS b
           FROM stmserver.minutesplayedperday WHERE GameID = ? AND MinutesPlayed > 0', [$appid]);
    $minutes = (float)($pt['m'] ?? 0);
    $ptPlayers = (int)($pt['p'] ?? 0);

    // Everyone with playtime or stats for the app.
    $players = cms_gs_stat_players($appid);
    foreach (cms_gs_rows('SELECT DISTINCT AccountID FROM stmserver.minutesplayedperday WHERE GameID = ? AND MinutesPlayed > 0', [$appid]) as $r) {
        $players[(int)$r['AccountID']] = true;
    }
    $completed = 0;
    $ach = cms_gs_row(
        'SELECT MIN(NULLIF(achieved_at, 0)) AS a, MAX(achieved_at) AS b
           FROM stmserver.user_achievements WHERE app_id = ?', [$appid]);
    if ($players) {
        $sb = cms_gs_schema($appid)['achievements'][strtolower($beatApi)] ?? null;
        if ($sb) {
            $completed = cms_gs_unlock_counts($appid)[$sb[0] . ':' . $sb[1]] ?? 0;
        }
    }

    [$first, $last] = cms_gs_range([
        [$ev['a'] ?? null, $ev['b'] ?? null],
        [$pt['a'] ?? null, $pt['b'] ?? null],
        [$ach['a'] ?? null, $ach['b'] ?? null],
    ]);

    return [
        'sessions'        => cms_gs_count($sessions),
        'games_completed' => cms_gs_pct2($players ? 100.0 * $completed / count($players) : 0),
        'session_time'    => cms_gs_hm($sessions ? $minutes / $sessions : 0),
        'total_time'      => cms_gs_hm($ptPlayers ? $minutes / $ptPlayers : 0),
        'completion_time' => cms_gs_hm(0),
        'hdr'             => cms_gs_pct2(0),
        'captions'        => cms_gs_pct2(0),
        'commentary'      => cms_gs_pct2(0),
        'final_map'       => cms_gs_pct2(0),
        // "since June 10th" in the info boxes
        'since'           => $first ? $first->format('F jS') : '',
        // "6/10/06 - 7/10/07 02:31 pm" (+ the first upload's time in a comment)
        'collected'       => $first ? $first->format('n/j/y') . ' - ' . $last->format('n/j/y h:i a') : '',
        'collected_first' => $first ? $first->format('n/d/y h:i a') : '',
    ];
}

// ---------------------------------------------------------------- graphs

/**
 * Graph data (steam_graph arrays, see cms/stats/graph_lib.php) for the
 * Episode One / Two stats pages.
 *
 *   total_play_time    % of players by lifetime hours played
 *                      (stmserver.minutesplayedperday)
 *   completion_time, highest_map_played, deaths_per_map, dxlevels, difficulty:
 *                      only in the undecoded game-stats uploads, so the
 *                      categories are drawn with zero values.
 *
 * @param string[] $maps the episode's maps in play order
 */
function cms_gs_episode_graphs(int $appid, array $maps, bool $wideMaps = false): array
{
    require_once __DIR__ . '/graph_lib.php';

    // Lifetime minutes per account: the DayPlayed = 0 total when present,
    // else the sum of the per-day rows.
    $perAccount = [];
    foreach (cms_gs_rows(
        'SELECT AccountID, COALESCE(MAX(CASE WHEN DayPlayed = 0 THEN MinutesPlayed END),
                                    SUM(CASE WHEN DayPlayed <> 0 THEN MinutesPlayed END)) AS m
           FROM stmserver.minutesplayedperday WHERE GameID = ? AND MinutesPlayed > 0
          GROUP BY AccountID', [$appid]) as $r) {
        $perAccount[] = (float)$r['m'];
    }
    $hours = [];
    for ($h = 1; $h <= 20; $h++) {
        $hours[$h === 20 ? '20+' : (string)$h] = 0;
    }
    foreach ($perAccount as $m) {
        $h = (int)ceil($m / 60);
        $key = $h >= 20 ? '20+' : (string)max(1, $h);
        $hours[$key]++;
    }
    $players = count($perAccount);
    $playPct = array_map(fn($n) => $players ? 100 * $n / $players : 0, $hours);
    $zeroHours = array_map(fn() => 0, $hours);

    $mapWidth = $wideMaps ? 740 : 600;
    $mapHeight = $wideMaps ? 160 : 140;
    $zeroMaps = array_fill_keys($maps, 0);

    return [
        'completion_time'    => cms_stats_graph_bars($zeroHours, 600, 120, '%', 100),
        'total_play_time'    => cms_stats_graph_bars($playPct, 600, 120, '%', $players ? null : 100),
        'highest_map_played' => cms_stats_graph_bars($zeroMaps, $mapWidth, $mapHeight, '%', 100),
        'deaths_per_map'     => cms_stats_graph_bars($zeroMaps, $mapWidth, $mapHeight, '', 10),
        'dxlevels'           => cms_stats_graph_bars(['7.0' => 0, '8.0' => 0, '8.1' => 0, '9.0' => 0, '9.5' => 0], 260, 130, '%', 100),
        'difficulty'         => cms_stats_graph_bars(['Easy' => 0, 'Normal' => 0, 'Hard' => 0], 260, 130, '%', 100),
    ];
}
