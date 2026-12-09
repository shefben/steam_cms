<?php
/**
 * Data handler for the Counter-Strike: Source Weapons Market page
 * (stats/csmarket/, ?area=csmarket). Returns the Twig variables.
 *
 * Sorting works like the original page: ?sortby=price_projected|price_current|
 * price_change_percent and ?r=1 (descending, the default) / r=0 (ascending).
 * Both lists (primary weapons + equipment, pistols) use the same sort.
 */
require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/graph_lib.php';

$sortOptions = [
    'price_projected'      => 'Projected Price',
    'price_current'        => 'Current Price',
    'price_change_percent' => 'Price Change %',
];
$sortby = (string)($_GET['sortby'] ?? 'price_change_percent');
if (!isset($sortOptions[$sortby])) {
    $sortby = 'price_change_percent';
}
$reverse = !isset($_GET['r']) || (string)$_GET['r'] !== '0';

$groups   = ['primary' => [], 'pistol' => []];
$byId     = [];
$bargain  = null;
$launch   = null;

/** "+23.85", "-0.17", "3.7" -> with sign, at most two decimals, no trailing zeros. */
$fmtPercent = static function (float $pct): string {
    $s = rtrim(rtrim(number_format(round($pct, 2), 2, '.', ''), '0'), '.');
    if ($s === '-0') {
        $s = '0';
    }
    return ($pct > 0 && $s !== '0' ? '+' : '') . $s;
};

try {
    $pdo = cms_get_db();
    $rows = $pdo->query('SELECT weapon_id, name, weapon_group, price_current, price_projected, purchases_week, `order`
                         FROM csmarket_weapons ORDER BY `order`, weapon_id')->fetchAll(PDO::FETCH_ASSOC);
    foreach ($rows as $r) {
        $cur  = (int)$r['price_current'];
        $proj = (int)$r['price_projected'];
        $pct  = $cur > 0 ? ($proj - $cur) / $cur * 100 : 0.0;
        $w = [
            'id'               => (int)$r['weapon_id'],
            'name'             => $r['name'],
            'price_current'    => $cur,
            'price_projected'  => $proj,
            'change_percent'   => $pct,
            'change_text'      => $fmtPercent($pct),
            'direction'        => round($pct, 2) > 0 ? 'up' : 'dn',
            'purchases'        => (int)$r['purchases_week'],
            'dollars'          => (int)$r['purchases_week'] * $cur,
            'order'            => (int)$r['order'],
        ];
        $groups[$r['weapon_group'] === 'pistol' ? 'pistol' : 'primary'][] = $w;
        $byId[$w['id']] = $w;
    }

    $b = $pdo->query('SELECT weapon_id, description FROM csmarket_bargain WHERE is_active = 1 ORDER BY id DESC LIMIT 1')
             ->fetch(PDO::FETCH_ASSOC);
    if ($b && isset($byId[(int)$b['weapon_id']])) {
        $bargain = [
            'weapon_id'   => (int)$b['weapon_id'],
            'price'       => $byId[(int)$b['weapon_id']]['price_current'],
            'description' => $b['description'],
        ];
    }

    $launch = $pdo->query('SELECT launch_date FROM csmarket_settings WHERE id = 1')->fetchColumn() ?: null;

    // Price graphs (550x230 on #353535 like the archived wdata_<id>.xml
    // graphs): the recorded daily prices, then the current price and the
    // projected price, which is drawn in the projection colour.
    $history = [];
    try {
        foreach ($pdo->query('SELECT weapon_id, price_date, price FROM csmarket_price_history
                              WHERE price_date >= CURDATE() - INTERVAL 30 DAY ORDER BY weapon_id, price_date')
                     ->fetchAll(PDO::FETCH_ASSOC) as $h) {
            $history[(int)$h['weapon_id']][] = [(new DateTimeImmutable($h['price_date']))->format('M j'), (int)$h['price']];
        }
    } catch (Throwable $e) {
        // Table from an older install: no history yet.
    }
    foreach ($groups as &$list) {
        foreach ($list as &$w) {
            $points = $history[$w['id']] ?? [];
            $points[] = ['Current', $w['price_current']];
            $points[] = ['Projected', $w['price_projected']];
            $w['graph'] = cms_stats_graph_lines($points, 470, 160, $w['name'],
                ['ttPre' => '$', 'showProjection' => 'true', 'projectionRange' => 1,
                 'projectionColor' => '#a3db30'],
                1, cms_stats_graph_ceiling(max(array_column($points, 1)) * 1.1));
        }
        unset($w);
    }
    unset($list);
} catch (Throwable $e) {
    error_log('csmarket: ' . $e->getMessage());
}

$key = ['price_projected' => 'price_projected', 'price_current' => 'price_current',
        'price_change_percent' => 'change_percent'][$sortby];
foreach ($groups as &$list) {
    usort($list, static function (array $a, array $b) use ($key, $reverse): int {
        $c = $a[$key] <=> $b[$key];
        if ($reverse) {
            $c = -$c;
        }
        return $c !== 0 ? $c : $a['order'] <=> $b['order'];
    });
}
unset($list);

return [
    'csmarket_primary'      => $groups['primary'],
    'csmarket_pistols'      => $groups['pistol'],
    'csmarket_bargain'      => $bargain,
    // e.g. "October 11th"
    'csmarket_launch'       => $launch ? (new DateTimeImmutable($launch, new DateTimeZone('UTC')))->format('F jS') : '',
    'csmarket_sort_options' => $sortOptions,
    'csmarket_sortby'       => $sortby,
    'csmarket_reverse'      => $reverse,
];
