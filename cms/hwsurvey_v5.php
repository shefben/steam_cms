<?php
/**
 * Steam Hardware & Software Survey as the 2010 - 2012 store showed it
 * (themes 2010 and later; the 2008 / 2009 design is cms/hwsurvey.php).
 * Archive: archived_steampowered/status_pages/2010_survey_stats and
 * 2012_survey_stats. Template: themes/2010/layouts/hwsurvey.twig.
 *
 * Both follow the hwsurvey_source setting:
 *   official  Valve's numbers from sql/hwsurvey_official_v5.json: the surveys of
 *             August 2010, April, July and November 2011 and April 2012, plus the
 *             months behind the detail pages and graphs. Stored next to the
 *             2008 - 2009 months under category slugs v5_* (overview), v5d_*
 *             (detail pages), v5p_* (overview, Windows only), v5c_* (2010 graphs) and v5a_* (2011 graphs).
 *   server    the categories cms_hws_generate() builds from every survey the
 *             emulator received, whatever year it came from
 *
 * Graphs: cms/hwsurvey_chart.php?design=v5, drawn by cms/utilities/steam_graph.php.
 * Until late 2011 they were pies and small trends, then stacked areas throughout.
 */

require_once __DIR__ . '/hwsurvey.php';

const CMS_HWS5_AREA_SINCE = '2011-11-01';     // first survey with the area graphs

/** Overview lists: official slug => [title, server slug]. */
const CMS_HWS5_OVERVIEW = [
    'v5_os'         => ['OS Version', 'os'],
    'v5_ram'        => ['System RAM', 'ram_gb'],
    'v5_cpu_intel'  => ['Intel CPU Speeds', 'cpu_speed_intel'],
    'v5_cpus'       => ['Physical CPUs', 'physical_cpus'],
    'v5_cards'      => ['Video Card Description', 'video_card'],
    'v5_vram'       => ['VRAM', 'vram'],
    'v5_resolution' => ['Primary Display Resolution', 'resolution'],
    'v5_multimon'   => ['Multi-Monitor Desktop Resolution', 'multimon_resolution'],
    'v5_mic'        => ['Microphones', 'microphone'],
    'v5_language'   => ['Language', 'language'],
    'v5_hd_free'    => ['Free Hard Drive Space', 'hd_free'],
    'v5_hd_total'   => ['Total Hard Drive Space', 'hd_total'],
    'v5_net'        => ['Network Speed', 'net_speed'],
    'v5_other'      => ['Other Settings', 'other_settings'],
];

/** The same for "Windows Only"; also what server data is shown as (its machines run Windows). */
const CMS_HWS5_WINDOWS = [
    'v5p_windows'    => ['Windows Version', 'os'],
    'v5p_ram'        => ['System RAM (PC)', 'ram_gb'],
    'v5p_vendor'     => ['Processor Vendor (PC)', 'cpu_vendor'],
    'v5p_intel'      => ['Intel CPU Speeds (PC)', 'cpu_speed_intel'],
    'v5p_amd'        => ['AMD CPU Speeds (PC)', 'cpu_speed_amd'],
    'v5p_cpus'       => ['Physical CPUs (PC)', 'physical_cpus'],
    'v5p_dx11sys'    => ['DirectX 11 Systems (Vista/Win7 & DX 11 GPU)', 'dx11_systems'],
    'v5p_dx11'       => ['DirectX 11 GPUs', 'dx11_gpus'],
    'v5p_dx10sys'    => ['DirectX 10 Systems (Vista/Win7 & DX 10 GPU)', 'dx10_systems'],
    'v5p_dx10'       => ['DirectX 10 GPUs', 'dx10_only_gpus'],
    'v5p_sm3'        => ['DirectX 9 Shader Model 2b and 3.0 GPUs', 'dx9_sm3_gpus'],
    'v5p_sm2'        => ['DirectX 9 Shader Model 2.0 GPUs', 'dx9_sm2_gpus'],
    'v5p_msaa'       => ['MSAA Support Level', 'msaa'],
    'v5p_nvidia'     => ['NVIDIA Drivers', 'drivers_nvidia'],
    'v5p_ati'        => ['ATI Drivers', 'drivers_ati'],
    'v5p_driver'     => ['Video Card Driver Name (PC)', 'driver_name'],
    'v5p_cards'      => ['Video Card Description (PC)', 'video_card'],
    'v5p_multigpu'   => ['Multi-GPU Systems (PC)', 'multi_gpu'],
    'v5p_vram'       => ['VRAM (PC)', 'vram'],
    'v5p_resolution' => ['Primary Display Resolution (PC)', 'resolution'],
    'v5p_multimon'   => ['Multi-Monitor Desktop Resolution (PC)', 'multimon_resolution'],
    'v5p_audio'      => ['Audio Devices (PC)', 'audio'],
    'v5p_mic'        => ['Microphones (PC)', 'microphone'],
    'v5p_language'   => ['Language (PC)', 'language'],
    'v5p_drive'      => ['Drive Type (PC)', 'drive_type'],
    'v5p_hd_free'    => ['Free Hard Drive Space (PC)', 'hd_free'],
    'v5p_hd_total'   => ['Total Hard Drive Space (PC)', 'hd_total'],
    'v5p_net'        => ['Network Speed (PC)', 'net_speed'],
    'v5p_other'      => ['Other Settings (PC)', 'other_settings'],
];

/** Detail pages: heading, default sort, official slug => [title, server slug, keeps its own order]. */
const CMS_HWS5_PAGES = [
    'videocard' => ['PC Video card usage details', 'pct', [
        'v5d_class' => ['Overall distribution of cards', 'gpu_class_v5', true],
        'v5d_cards' => ['All video cards', 'video_card', false],
        'v5d_dx11'  => ['DirectX 11 GPUs', 'dx11_gpus', false],
        'v5d_dx10'  => ['DirectX 10 GPUs', 'dx10_only_gpus', false],
        'v5d_sm3'   => ['DirectX 9 Shader Model 2b and 3.0 GPUs', 'dx9_sm3_gpus', false],
        'v5d_sm2'   => ['DirectX 9 Shader Model 2.0 GPUs', 'dx9_sm2_gpus', false],
    ]],
    'directx' => ['DirectX 10/11 & Vista/Win7 details', 'pct', [
        'v5d_systems' => ['DX 10/11 Systems (Vista/Win7 & DX10/11 GPU)', 'dx10_systems', false],
        'v5d_windows' => ['Windows Version', 'os', false],
    ]],
    'processormfg' => ['PC Processor usage details', 'pct', [
        'v5d_vendor' => ['Processor Vendor (PC)', 'cpu_vendor', false],
        'v5d_intel'  => ['Intel CPU Speeds (PC)', 'cpu_speed_intel', false],
        'v5d_amd'    => ['AMD CPU Speeds (PC)', 'cpu_speed_amd', false],
    ]],
    'cpus' => ['PC Physical CPU details', 'name', [
        'v5d_cpus' => ['Physical CPUs (PC)', 'physical_cpus', false],
    ]],
];

/**
 * Graphs: heading, detail page, [pie-era slug, area-era slug, server slug],
 * label => [2010 color, 2011 color, top of its 2011 caption].
 */
const CMS_HWS5_GRAPHS = [
    'gpu' => ['PC Video card usage by mfg', 'videocard', ['v5c_gpu', 'v5a_gpu', 'gpu_vendor'], 'hws_pcvideocardmfg_bg.gif', [
        'NVIDIA' => ['80b919', '80b919', 50], 'ATI' => ['c00000', 'c00000', 90], 'Intel' => ['0070c0', '0070c0', 70], 'Other' => ['8064a2', '8064a2', 110]]],
    'dx' => ['DX10/11 Systems (Vista/Win7 + DX10/11 GPU)', 'directx', ['v5c_dx', 'v5a_dx', 'dx_win'], 'hws_dxsystems_bg.gif', [
        'DX11 GPU & Win7' => ['40699d', '40699d', 38], 'DX10 GPU & Win7' => ['6c93d1', '6c93d1', 53], 'DX10/11 GPU & XP' => ['99bfee', '99bfee', 68],
        'DX9 SM 2b & 3.0' => ['cee1a6', 'cee1a6', 83], 'DX9 SM 2 GPU' => ['819e46', '819e46', 98], 'DX8 GPU & below' => ['596c32', '596c32', 113]]],
    'cpu' => ['PC Processor usage by manufacturer', 'processormfg', ['v5c_cpu', 'v5a_cpu', 'cpu_maker'], 'hws_pccpumfg_bg.gif', [
        'Intel' => ['1f497d', '1f497d', 90], 'AMD' => ['05851a', '05851a', 40]]],
    'cpus' => ['PC Number of CPUs per computer', 'cpus', ['v5c_cpus', 'v5a_cpus', 'physical_cpus'], 'hws_numcpus_bg.gif', [
        '4 CPUs' => ['d9aaa9', 'd9aaa9', 65], '2 CPUs' => ['c0504d', 'c0504d', 85], '1 CPU' => ['9e413e', '9e413e', 105], 'Other' => [null, 'ffffff', 45]]],
    'mac' => ['Mac Hardware ownership', null, ['v5c_mac', 'v5a_mac', null], 'hws_machardware_bg.gif', [
        'MacBookPro' => ['376092', '40699d', 40], 'iMac' => ['77933c', '6c93d1', 55], 'MacBook' => ['95b3d7', '99bfee', 70],
        'MacPro' => ['4f6228', 'cee1a6', 85], 'MacMini' => ['c3d69b', '819e46', 100], 'Other' => ['948a54', '596c32', 115]]],
    'macram' => ['Mac System RAM', null, ['v5c_macram', 'v5a_macram', null], 'hws_macram_bg.gif', [
        '4 GB' => ['004ba8', '004ba8', 57], '2 GB' => ['31859c', '31859c', 93], '5+ GB' => ['376092', '95b3d7', 39],
        '1 GB' => ['93cddd', '93cddd', 111], '3 GB' => ['215968', '215968', 75]]],
];
/** Stacking order of the area graphs, top to bottom, where it differs from the listed one. */
const CMS_HWS5_STACK = ['gpu' => ['Other', 'NVIDIA', 'Intel', 'ATI'], 'cpu' => ['AMD', 'Intel'], 'cpus' => ['Other', '4 CPUs', '2 CPUs', '1 CPU'],
                        'macram' => ['5+ GB', '4 GB', '3 GB', '2 GB', '1 GB']];

function cms_hws5_active(?string $theme = null): bool
{
    $rank = cms_theme_era_rank($theme ?: cms_get_current_theme());
    return $rank !== null && $rank >= 20100;
}

/** Load Valve's 2010 - 2012 numbers once (new installations and updated ones alike). */
function cms_hws5_seed(bool $force = false): void
{
    if (!$force && cms_get_setting('hwsurvey_v5_seeded', '') === '1') {
        return;
    }
    $file = dirname(__DIR__) . '/sql/hwsurvey_official_v5.json';
    $data = json_decode((string)@file_get_contents($file), true);
    if (!is_array($data) || empty($data['months'])) {
        error_log('hwsurvey: cannot read ' . $file);
        return;
    }
    $db = cms_get_db();
    $titles = [];
    foreach (CMS_HWS5_OVERVIEW as $slug => [$title]) {
        $titles[$slug] = "2010+: $title";
    }
    foreach (CMS_HWS5_WINDOWS as $slug => [$title]) {
        $titles[$slug] = "2010+ Windows: $title";
    }
    foreach (CMS_HWS5_PAGES as [, , $sections]) {
        foreach ($sections as $slug => [$title]) {
            $titles[$slug] = "2010+ detail: $title";
        }
    }
    foreach (CMS_HWS5_GRAPHS as [$title, , $slugs]) {
        $titles[$slugs[0]] = "2010 graph: $title";
        $titles[$slugs[1]] = "2011+ graph: $title";
    }
    $titles['software'] = 'Application, service or suite';
    $db->beginTransaction();
    try {
        $cat = $db->prepare('INSERT IGNORE INTO hwsurvey_categories (slug, title, overview_ord, page, page_ord, vendor_icons, max_items) VALUES (?, ?, NULL, NULL, 0, 0, 0)');
        foreach ($titles as $slug => $title) {
            $cat->execute([$slug, mb_substr($title, 0, 120)]);
        }
        $catIds = $db->query('SELECT slug, id FROM hwsurvey_categories')->fetchAll(PDO::FETCH_KEY_PAIR);
        $month = $db->prepare("INSERT IGNORE INTO hwsurvey_months (month, source, samples, generated_at, locked, published) VALUES (?, 'official', 0, NOW(), 1, ?)");
        $rows = [];
        $flush = static function () use (&$rows, $db) {
            if ($rows) {
                $db->prepare('INSERT IGNORE INTO hwsurvey_entries (month_id, category_id, label, percentage, samples, ord, vendor) VALUES '
                    . implode(',', array_fill(0, intdiv(count($rows), 6), '(?, ?, ?, ?, 0, ?, ?)')))->execute($rows);
                $rows = [];
            }
        };
        foreach ($data['months'] as $date => $slugs) {
            $month->execute([$date, in_array($date, $data['published'], true) ? 1 : 0]);
        }
        $monthIds = $db->query("SELECT month, id FROM hwsurvey_months WHERE source = 'official'")->fetchAll(PDO::FETCH_KEY_PAIR);
        foreach ($data['months'] as $date => $slugs) {
            foreach ($slugs as $slug => $items) {
                foreach ($items as $i => [$label, $pct, $vendor]) {
                    array_push($rows, $monthIds[$date], $catIds[$slug], mb_substr($label, 0, 190), $pct, $i, $vendor);
                    if (count($rows) >= 3000) {
                        $flush();
                    }
                }
            }
        }
        $flush();
        $db->commit();
    } catch (Throwable $e) {
        $db->rollBack();
        throw $e;
    }
    cms_set_setting('hwsurvey_v5_seeded', '1');
}

/**
 * [months up to the shown survey, index of that survey]. Official: Valve's
 * latest survey of the emulated date, or its first one for earlier dates.
 */
function cms_hws5_months(): array
{
    static $result = null;
    if ($result !== null) {
        return $result;
    }
    if (cms_hws_source() === 'server') {
        $months = cms_hws_visible_months();
        return $result = [$months, count($months) - 1];
    }
    cms_hws5_seed();
    require_once __DIR__ . '/storefront_home.php';
    $until = cms_sh_era_end(cms_get_current_theme());
    $months = cms_hws_months('official');
    $shown = -1;
    foreach ($months as $i => $m) {
        if ((int)$m['published'] && $m['month'] >= '2010-08-01' && ($shown < 0 || $m['month'] <= $until)) {
            $shown = $i;
        }
    }
    return $result = [$shown < 0 ? [] : array_slice($months, 0, $shown + 1), $shown];
}

/** The late 2011 design (area graphs) at the emulated date? */
function cms_hws5_area_style(): bool
{
    [$months, $shown] = cms_hws5_months();
    if (cms_hws_source() === 'official') {
        return $shown >= 0 && $months[$shown]['month'] >= CMS_HWS5_AREA_SINCE;
    }
    require_once __DIR__ . '/storefront_home.php';
    return cms_sh_era_end(cms_get_current_theme()) >= CMS_HWS5_AREA_SINCE;
}

/** Entries of one list in a month: label => [percentage, vendor]. */
function cms_hws5_list(array $month, string $official, ?string $server): array
{
    $isServer = $month['source'] === 'server';
    $slug = $isServer ? $server : $official;
    $out = [];
    foreach ($slug === null ? [] : (cms_hws_entries((int)$month['id'])[$slug] ?? []) as $label => $e) {
        $pct = (float)$e['percentage'];
        // Valve's 2010 lists give Intel and AMD speeds as shares of all machines.
        if ($isServer && in_array($slug, ['cpu_speed_intel', 'cpu_speed_amd'], true) && (int)$month['samples'] > 0) {
            $pct = round((int)$e['samples'] * 100 / (int)$month['samples'], 2);
        }
        $out[$label] = [$pct, $e['vendor']];
    }
    return $out;
}

/** "+0.40%", "0.00%" and its class; '' without a previous value. */
function cms_hws5_change(?float $now, ?float $before): array
{
    if ($now === null || $before === null) {
        return ['text' => '', 'class' => '', 'value' => 0.0];
    }
    $d = round($now - $before, 2) + 0.0;
    return ['text' => ($d > 0 ? '+' : '') . number_format($d, 2) . '%', 'class' => $d > 0 ? 'stat_increase' : ($d < 0 ? 'stat_decrease' : 'stat_unchanged'), 'value' => $d];
}

/** Variables of the overview page, or null without data. $platform: combined or pc (official data). */
function cms_hws5_overview(string $platform = 'combined'): ?array
{
    [$months, $shown] = cms_hws5_months();
    if ($shown < 0) {
        return null;
    }
    $windows = $platform === 'pc' || $months[$shown]['source'] === 'server';
    $layout = $windows ? CMS_HWS5_WINDOWS : CMS_HWS5_OVERVIEW;
    // Valve's Windows page is archived for July 2010 and April 2012: the latest one until then.
    if ($windows && $months[$shown]['source'] === 'official') {
        $found = null;
        foreach ($months as $i => $m) {
            if ($i <= $shown && in_array($m['month'], ['2010-07-01', '2012-04-01'], true) && cms_hws5_list($m, 'v5p_windows', null)) {
                $found = $i;
            }
        }
        $shown = $found ?? $shown;
    }
    $cur = $months[$shown];
    $prev = $months[$shown - 1] ?? null;
    if ($prev && $prev['month'] !== date('Y-m-01', strtotime($cur['month'] . ' -1 month'))) {
        $prev = null;
    }
    $cats = [];
    foreach ($layout as $slug => [$title, $server]) {
        $now = cms_hws5_list($cur, $slug, $server);
        if (!$now) {
            continue;
        }
        $before = $prev ? cms_hws5_list($prev, $slug, $server) : [];
        $items = [];
        $top = null;
        foreach ($now as $label => [$pct, $vendor]) {
            $item = ['label' => $label, 'vendor' => $vendor, 'pct' => number_format($pct, 2) . '%', 'value' => $pct, 'change' => cms_hws5_change($pct, $before[$label][0] ?? null)];
            $items[] = $item;
            if ($label !== 'Other' && ($top === null || $pct > $top['value'])) {
                $top = $item;
            }
        }
        if ($cur['source'] === 'server' && $slug === 'v5p_other') {
            usort($items, static fn($a, $b) => $b['value'] <=> $a['value']);
        }
        $cats[] = ['title' => $title, 'items' => $items, 'top' => $top ?? $items[0]];
    }
    if (!$cats) {
        return null;
    }
    // Valve published the software list once (July 2010) and kept showing it.
    $software = [];
    $softwareMonth = null;
    foreach (array_reverse($months) as $i => $m) {
        $list = cms_hws5_list($m, 'software', 'software');
        if ($list) {
            $older = $months[$shown - $i - 1] ?? null;
            $before = $older ? cms_hws5_list($older, 'software', 'software') : [];
            foreach ($list as $label => [$pct]) {
                $software[] = ['label' => $label, 'pct' => number_format($pct, 2) . '%', 'change' => cms_hws5_change($pct, $before[$label][0] ?? null)];
            }
            $softwareMonth = cms_hws_month_title($m['month']);
            break;
        }
    }
    $graphs = cms_hws5_graphs();
    return [
        'month_title' => cms_hws_month_title($cur['month']),
        'month' => $cur['month'],
        'official' => $cur['source'] === 'official',
        'windows' => $windows,
        'area_style' => cms_hws5_area_style(),
        'categories' => $cats,
        'software' => $software,
        'software_month' => $softwareMonth,
        'graphs' => $graphs,
        'has_mac' => (bool)array_intersect(['mac', 'macram'], array_column($graphs, 'key')),
    ];
}

/** Variables of a detail page, or null without data. */
function cms_hws5_detail(string $page, ?string $sort): ?array
{
    [$months, $shown] = cms_hws5_months();
    if ($shown < 0 || !isset(CMS_HWS5_PAGES[$page])) {
        return null;
    }
    [$heading, $defaultSort, $layout] = CMS_HWS5_PAGES[$page];
    $sort = in_array($sort, ['pct', 'chg', 'name'], true) ? $sort : $defaultSort;
    // Valve's detail pages were archived at other times than its overviews: the
    // months around the shown survey count, up to two after it.
    if ($months[$shown]['source'] === 'official') {
        $limit = date('Y-m-01', strtotime($months[$shown]['month'] . ' +2 months'));
        $months = cms_hws_months('official', $limit);
    }
    $sections = [];
    $latest = null;
    foreach ($layout as $slug => [$title, $server, $fixed]) {
        $lists = [];
        foreach ($months as $m) {
            if ($list = cms_hws5_list($m, $slug, $server)) {
                $lists[$m['month']] = $list;
            }
        }
        $lists = array_slice($lists, -5, null, true);
        if (!$lists) {
            continue;
        }
        $names = array_keys($lists);
        $latest = max($latest ?? '', end($names));
        $now = end($lists);
        $before = count($lists) > 1 ? array_values($lists)[count($lists) - 2] : [];
        $rows = [];
        foreach ($now as $label => [$pct, $vendor]) {
            $history = [];
            foreach (array_slice($lists, 0, -1, true) as $list) {
                $history[] = isset($list[$label]) ? number_format($list[$label][0], 2) . '%' : '-';
            }
            $rows[] = ['label' => $label, 'vendor' => $vendor, 'history' => $history, 'now' => number_format($pct, 2) . '%', 'value' => $pct,
                       'change' => cms_hws5_change($pct, $before ? ($before[$label][0] ?? 0.0) : null)];     // new items count from 0
        }
        if (!$fixed || $sort !== 'pct') {
            $cmp = match ($sort) {
                'chg' => static fn($a, $b) => $b['change']['value'] <=> $a['change']['value'],
                'name' => static fn($a, $b) => strcasecmp($a['label'], $b['label']),
                default => static fn($a, $b) => $b['value'] <=> $a['value'],
            };
            usort($rows, static fn($a, $b) => (($a['label'] === 'Other') <=> ($b['label'] === 'Other')) ?: $cmp($a, $b));
        }
        $sections[] = ['title' => $title, 'months' => array_map(static fn($m) => strtoupper(date('M', strtotime($m))), $names), 'rows' => $rows];
    }
    return $sections ? ['heading' => $heading, 'sections' => $sections, 'sort' => $sort, 'page' => $page, 'month_title' => cms_hws_month_title($latest),
                        'month' => $latest, 'official' => cms_hws_source() === 'official'] : null;
}

/** Series of a graph, oldest first: [month => [label => share]]. */
function cms_hws5_series(string $key, bool $area): array
{
    [, , [$pieSlug, $areaSlug, $server], , $labels] = CMS_HWS5_GRAPHS[$key];
    [$months] = cms_hws5_months();
    $out = [];
    foreach ($months as $m) {
        $list = cms_hws5_list($m, $area ? $areaSlug : $pieSlug, $server);
        if (!$list) {
            continue;
        }
        $row = array_fill_keys(array_keys($labels), 0.0);
        foreach ($list as $label => [$pct]) {
            if ($key === 'cpus' && $m['source'] === 'server') {
                $label = match ((int)$label) { 1 => '1 CPU', 2 => '2 CPUs', 4 => '4 CPUs', default => 'Other' };
            }
            if (isset($row[$label])) {
                $row[$label] += $pct;
            } elseif (isset($row['Other'])) {
                $row['Other'] += $pct;
            }
        }
        $out[$m['month']] = $row;
    }
    return $out;
}

/** Everything the page and the chart script need for each graph that has data. */
function cms_hws5_graphs(): array
{
    $area = cms_hws5_area_style();
    $graphs = [];
    foreach (CMS_HWS5_GRAPHS as $key => [$title, $page, , $background, $labels]) {
        $series = cms_hws5_series($key, $area);
        // 13 months of DirectX and 18 of CPUs in 2010, 18 of everything later.
        $series = array_slice($series, $area || $key === 'cpus' ? -18 : -13, null, true);
        if (!$series) {
            continue;
        }
        $names = array_keys($series);
        $last = end($series);
        $first = reset($series);
        $fmt = static fn(float $v) => rtrim(rtrim(number_format($v, 2, '.', ''), '0'), '.') . '%';
        $caption = '';
        if ($key === 'dx') {
            $caption = $fmt($last['DX10 GPU & Win7']) . ' are DX10, ' . $fmt($last['DX11 GPU & Win7']) . ' are DX11';
        } elseif ($key === 'cpus') {
            $d = round($last['4 CPUs'] - $first['4 CPUs'], 2);
            // Valve's own figure for its archived May 2010 graph, which its pixels give as 15.4.
            if (end($names) === '2010-05-01' && cms_hws_source() === 'official') {
                $d = 15.45;
            }
            $caption = '4 CPU adoption trend: ' . ($d >= 0 ? '+' : '') . $fmt($d) . ' (' . count($series) . ' mos)';
        }
        $values = [];
        foreach ($labels as $label => [, $color, $top]) {
            $values[] = ['text' => $fmt($last[$label]), 'color' => $color, 'top' => $top];
        }
        usort($values, static fn($a, $b) => $a['top'] <=> $b['top']);
        $range = static fn(string $sep) => date('F', strtotime($names[0])) . $sep . date('Y', strtotime($names[0])) . ' - '
            . date('F', strtotime(end($names))) . $sep . date('Y', strtotime(end($names)));
        $graphs[] = [
            'key' => $key, 'title' => $title, 'page' => $page, 'background' => $background, 'caption' => $caption, 'area' => $area,
            'range' => $range($area ? ' ' : ', '), 'values' => $values, 'series' => $series,
            'version' => substr(md5(json_encode([$series, $caption])), 0, 8),
        ];
    }
    return $graphs;
}

/** PNG of one graph, or null. */
function cms_hws5_draw(string $key): ?string
{
    require_once __DIR__ . '/utilities/steam_graph.php';
    $graph = array_values(array_filter(cms_hws5_graphs(), static fn($g) => $g['key'] === $key))[0] ?? null;
    if (!$graph) {
        return null;
    }
    $labels = CMS_HWS5_GRAPHS[$key][4];
    $stack = static function (array $order, int $color) use ($graph, $labels): array {
        $out = [];
        foreach ($order as $label) {
            $values = array_values(array_map(static fn($row) => $row[$label], $graph['series']));
            $out[] = ['color' => $labels[$label][$color], 'values' => $values, 'last' => end($values)];
        }
        return $out;
    };
    if ($graph['area']) {
        return steam_graph_survey_area($stack(CMS_HWS5_STACK[$key] ?? array_keys($labels), 1));
    }
    if ($key === 'dx' || $key === 'cpus') {
        return steam_graph_survey_trend(['style' => $key === 'dx' ? 'dx' : 'cpu', 'title' => $graph['caption'], 'range' => $graph['range'], 'link' => true,
                                         'series' => $stack($key === 'dx' ? array_keys($labels) : ['4 CPUs', '2 CPUs', '1 CPU'], 0)]);
    }
    $slices = [];
    foreach (end($graph['series']) as $label => $value) {
        $slices[] = ['label' => $label, 'value' => $value, 'color' => $labels[$label][0], 'hidden' => $key === 'mac' && $label === 'Other']
            + ($key === 'macram' && $label === '5+ GB' ? ['text' => '95b3d7'] : []);
    }
    // Where each of Valve's pies begins, and the order of the Mac RAM slices.
    $start = ['gpu' => -11.039, 'cpu' => -5.501, 'mac' => 4.962, 'macram' => -11.833][$key];
    return steam_graph_survey_pie($slices, ['start' => $start, 'link' => $graph['page'] !== null] + ($key === 'macram' ? ['order' => [0, 2, 3, 1, 4]] : []));
}
