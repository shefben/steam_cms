<?php
/**
 * Data handler for the Team Fortress 2 gameplay stats page
 * (status/tf2/tf2_stats.php, ?area=tf2_stats).
 *
 * TF2 keeps per-class lifetime totals in each player's Steam stats
 * ("<Class>.accum.iPlayTime", ".iPointsScored", ".iNumberOfKills",
 * ".iKillAssists", ".iPointCaptures", ".iNumDeaths"): stmserver.user_stats_data
 * by stat id (named through the stats schema) and stmserver.user_stats by
 * name. Summed over all players they give the six per-class charts of the
 * archived page. The weapon and map charts (damage, crits, rounds, round
 * wins, server hours per map) came from game-server logs the emulator does
 * not collect, so they have no data.
 *
 * The per-class charts are drawn by steam_graph.php as horizontal bar graphs
 * (graphs.*); the weapon and map charts stay empty placeholders.
 */
require_once __DIR__ . '/gameplay_lib.php';
require_once __DIR__ . '/graph_lib.php';

$classes = ['Scout', 'Soldier', 'Pyro', 'Demoman', 'Heavy', 'Engineer', 'Medic', 'Sniper', 'Spy'];
$wanted  = ['iPlayTime', 'iPointsScored', 'iNumberOfKills', 'iKillAssists', 'iPointCaptures', 'iNumDeaths'];

// totals[class][stat]
$totals = [];
foreach ($classes as $c) {
    $totals[$c] = array_fill_keys($wanted, 0.0);
}
$add = function (string $name, float $value) use (&$totals) {
    if (preg_match('/^(\w+)\.accum\.(\w+)$/', $name, $m) && isset($totals[$m[1]][$m[2]])) {
        $totals[$m[1]][$m[2]] += $value;
    }
};

$byId = cms_gs_rows(
    'SELECT stat_id, SUM(stat_value) AS v FROM stmserver.user_stats_data WHERE app_id = 440 GROUP BY stat_id');
if ($byId) {
    $names = cms_gs_schema(440)['stats'];
    foreach ($byId as $r) {
        if (isset($names[(int)$r['stat_id']])) {
            $add($names[(int)$r['stat_id']], (float)$r['v']);
        }
    }
}
foreach (cms_gs_rows(
    "SELECT stat, SUM(CAST(value AS DECIMAL(20,2))) AS v FROM stmserver.user_stats
      WHERE app_id = 440 AND stat LIKE '%.accum.%' GROUP BY stat") as $r) {
    $add((string)$r['stat'], (float)$r['v']);
}

$allSeconds = array_sum(array_column($totals, 'iPlayTime'));
$rows = [];
foreach ($classes as $c) {
    $t = $totals[$c];
    $hours = $t['iPlayTime'] / 3600;
    $per = fn(string $k) => $hours > 0 ? round($t[$k] / $hours, 2) : 0;
    $rows[] = [
        'class'                => $c,
        'playtime_seconds'     => (int)$t['iPlayTime'],
        // Total time played per class (%)
        'playtime_percent'     => $allSeconds > 0 ? round(100 * $t['iPlayTime'] / $allSeconds, 2) : 0,
        // Average points / kills / assists / captures per class per hour
        'points_per_hour'      => $per('iPointsScored'),
        'kills_per_hour'       => $per('iNumberOfKills'),
        'assists_per_hour'     => $per('iKillAssists'),
        'captures_per_hour'    => $per('iPointCaptures'),
        // Average lifespan per class in minutes
        'lifespan_minutes'     => $t['iNumDeaths'] > 0 ? round($t['iPlayTime'] / 60 / $t['iNumDeaths'], 2) : 0,
    ];
}

$range = cms_gs_row(
    'SELECT MIN(last_updated) AS a, MAX(last_updated) AS b FROM stmserver.user_stats_data WHERE app_id = 440');
[$first, $last] = cms_gs_range([[$range['a'] ?? null, $range['b'] ?? null]]);

$chart = fn(string $key, string $title) => cms_stats_graph_hbars(array_column($rows, $key, 'class'), $title);

return [
    'graphs' => [
        'totaltimeplayedbyclass' => $chart('playtime_percent', 'Total time played per class (%)'),
        'avgpointshour'          => $chart('points_per_hour', 'Average points earned per class per hour'),
        'avgkillshour'           => $chart('kills_per_hour', 'Average kills per class per hour'),
        'avgassistshour'         => $chart('assists_per_hour', 'Average assists earned per class per hour'),
        'avgcaptureshour'        => $chart('captures_per_hour', 'Average captures per class per hour'),
        'avgtimelifeminutes'     => $chart('lifespan_minutes', 'Average lifespan per class in minutes'),
        // Weapon and map charts: game-server log data the emulator does not have.
        'damagedealtofalldamage' => null, 'avgdamagehit' => null, 'avgdamagedistancegameinches' => null,
        'ofattackscritical' => null, 'totaltimeplayedserverhours' => null, 'totalroundsplayed' => null,
        'avgtimeroundminutes' => null, 'roundwinpercentagebyteam' => null,
    ],
    'gs' => [
        // "09-23-2008 - 09-30-2008"
        'collected' => $first ? $first->format('m-d-Y') . ' - ' . $last->format('m-d-Y') : '',
    ],
    'tf2' => [
        'classes' => $rows,
    ],
];
