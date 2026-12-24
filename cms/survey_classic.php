<?php
/**
 * Data of the older hardware survey page (status/survey.html, ?area=survey):
 * the "Valve Survey Summary" capsules of the 2004 - 2007 sites. The 2008+
 * Steam Hardware Survey is cms/hwsurvey.php; both follow its hwsurvey_source
 * setting (Admin > Stats Management):
 *   official  Valve's published results of the theme's time: April 2004 (themes
 *             before 2006) and April 2006 (2006 themes) from
 *             sql/survey_official_2004_2006.json; later themes August 2007, or
 *             what an admin edited in Admin > Survey Stats (survey_info /
 *             survey_categories / survey_entries)
 *   server    built from the surveys the emulator received - Steam2 clients through
 *             the CSER server, Steam3 clients through the CM (cms_hws_server_records())
 *
 * Each era's page has its own lists (CMS_SURVEY_ERAS); the machines counted in
 * them are always all surveyed ones, whatever client they ran.
 *
 * Server results are kept in cms/cache/survey_classic_<era>.json for
 * hwsurvey_refresh_minutes, so a page view does not re-read every submission.
 */

require_once __DIR__ . '/hwsurvey.php';

/** Lists the 2006 page did not have yet (microphone question and Vista came in 2007). */
const CMS_SURVEY_NOT_2006 = ['mic', 'vistadx10'];

/** Which archived page a theme shows: 2004, 2006 or 2007. */
function cms_survey_classic_era(?string $theme = null): string
{
    $rank = cms_theme_era_rank($theme ?: cms_get_current_theme());
    return $rank !== null && $rank < 20060 ? '2004' : ($rank !== null && $rank < 20070 ? '2006' : '2007');
}

/**
 * ['info' => [unique_samples, start_date, last_updated] | null,
 *  'categories' => [[slug, title, rows => [[label, percentage, count], ...]], ...]]
 * Dates are Pacific wall-clock times (UTC-08:00), as in survey_info.
 */
function cms_survey_classic_data(): array
{
    if (cms_hws_source() === 'server') {
        cms_hws_limit_page_cache();
        return cms_survey_classic_server();
    }
    $era = cms_survey_classic_era();
    if ($era !== '2007') {
        $data = json_decode((string)@file_get_contents(dirname(__DIR__) . '/sql/survey_official_2004_2006.json'), true)[$era] ?? null;
        if ($data) {
            return [
                'info' => array_combine(['unique_samples', 'start_date', 'last_updated'], $data['info']),
                'categories' => array_map(static fn($c) => ['slug' => $c[0], 'title' => $c[1],
                    'rows' => array_map(static fn($r) => ['label' => $r[0], 'percentage' => $r[1], 'count' => $r[2]], $c[2])], $data['categories']),
            ];
        }
    }
    $db = cms_get_db();
    $info = $db->query('SELECT unique_samples, start_date, last_updated FROM survey_info ORDER BY id DESC LIMIT 1')->fetch(PDO::FETCH_ASSOC) ?: null;
    $rows = [];
    foreach ($db->query('SELECT category_id, label, percentage, count FROM survey_entries ORDER BY category_id, ord, id') as $e) {
        $rows[$e['category_id']][] = ['label' => (string)$e['label'], 'percentage' => (float)$e['percentage'], 'count' => (int)$e['count']];
    }
    $cats = [];
    foreach ($db->query('SELECT id, slug, title FROM survey_categories ORDER BY ord, id') as $c) {
        $cats[] = ['slug' => (string)$c['slug'], 'title' => (string)$c['title'], 'rows' => $rows[$c['id']] ?? []];
    }
    return ['info' => $info, 'categories' => $cats];
}

function cms_survey_classic_cache_file(): string
{
    return __DIR__ . '/cache/survey_classic_' . cms_survey_classic_era() . '.json';
}

/** Server results, rebuilt when older than the refresh setting (or $force). */
function cms_survey_classic_server(bool $force = false): array
{
    $file = cms_survey_classic_cache_file();
    if (!$force && is_file($file) && filemtime($file) > time() - cms_hws_refresh_seconds()) {
        $data = json_decode((string)file_get_contents($file), true);
        if (is_array($data) && isset($data['categories'])) {
            return $data;
        }
    }
    $data = cms_survey_classic_build(cms_hws_server_records(), cms_survey_classic_era());
    $first = cms_hws_server_rows('SELECT MIN(ts) AS t FROM stmserver.survey_raw')[0]['t'] ?? null;     // UTC
    $data['info']['start_date'] = $first ? gmdate('Y-m-d H:i:s', strtotime($first . ' UTC') - 8 * 3600) : null;
    if (is_dir(dirname($file)) || @mkdir(dirname($file), 0775, true)) {
        @file_put_contents($file, json_encode($data, JSON_INVALID_UTF8_SUBSTITUTE), LOCK_EX);
    }
    return $data;
}

/** The archived page's capsules from normalized survey records. */
function cms_survey_classic_build(array $records, string $era = '2007'): array
{
    if ($era === '2004') {
        return cms_survey_classic_build_2004($records);
    }
    $n = count($records);
    $t = [];
    $users = [];                        // machines counted by a category whose title states them
    $add = static function (string $slug, ?string $label) use (&$t) {
        if ($label !== null && $label !== '') {
            $t[$slug][$label] = ($t[$slug][$label] ?? 0) + 1;
        }
    };
    $yes = static fn($v) => is_numeric($v) && (int)$v !== 0;

    $ram = [[96, 'Less than 96 Mb'], [128, '96 Mb to 127 Mb'], [256, '128 Mb to 255 Mb'], [512, '256 Mb to 511 Mb'], [1000, '512 Mb to 999 Mb'],
            [1536, '1 Gb to 1.49 Gb'], [2000, '1.5 Gb to 1.99 Gb'], [INF, '2.0 Gb and above']];
    $upper = [[1500, '1.4 Ghz to 1.49 Ghz'], [1700, '1.5 Ghz to 1.69 Ghz'], [2000, '1.7 Ghz to 1.99 Ghz'], [2300, '2.0 Ghz to 2.29 Ghz'],
              [2700, '2.3 Ghz to 2.69 Ghz'], [3000, '2.7 Ghz to 2.99 Ghz']];
    $intel = array_merge([[1400, 'Below 1.4 Ghz']], $upper, [[3300, '3.0 Ghz to 3.29 Ghz'], [3700, '3.3 Ghz to 3.69 Ghz'], [INF, '3.7 Ghz and above']]);
    $amd = array_merge([[1000, 'Below 1 Ghz'], [1100, '1 Ghz to 1.09 Ghz'], [1200, '1.1 Ghz to 1.19 Ghz'], [1300, '1.2 Ghz to 1.29 Ghz'],
                        [1400, '1.3 Ghz to 1.39 Ghz']], $upper, [[INF, '3.0 GHz and above']]);
    $tens = [];
    for ($g = 10; $g < 260; $g += 10) {
        $tens[] = [$g + 10, "$g Gb to " . ($g + 9) . '.9 Gb'];
    }
    $tens[] = [INF, 'Above 250 Gb'];
    $free = array_merge([[1, 'Less than 1Gb'], [5, '1Gb to 4.99 Gb'], [10, '5Gb to 9.9 Gb']], $tens);
    $total = array_merge([[1, 'Less than 1Gb'], [10, '1Gb to 9.9 Gb']], $tens);
    $order = [
        'ram' => array_column($ram, 1), 'intel_cpu' => array_column($intel, 1), 'amd_cpu' => array_column($amd, 1),
        'freehd' => array_column($free, 1), 'totalhd' => array_column($total, 1),
        'mic' => ['Yes', 'No', 'Unknown'], 'drivetype' => ['Undetermined', 'CD-Rom', 'DVD'],
        'settings' => ['RDTSC', 'CMOV', 'FCMOV', 'SSE', 'SSE2', '3DNOW', 'HyperThreading', 'NTFS'],
    ];
    $classSlug = ['dx10' => 'dx95cards', 'dx9_sm3' => 'dx95cards', 'dx9_sm2' => 'dx90cards', 'dx8' => 'dx80cards', 'dx7' => 'dx70cards'];

    foreach ($records as $r) {
        $add('netspeed', cms_hws_net_label($r['net_kbps']));
        $add('ram', cms_hws_bucket($r['ram_mb'], $ram));
        $cv = trim((string)$r['cpu_vendor']);
        $add('processor', $cv !== '' ? $cv : 'Unspecified');
        $cpus = (int)$r['cpus'];
        $add('processorcount', $cpus > 0 ? $cpus . ($cpus === 1 ? ' cpu' : ' cpus') : 'Unspecified');
        if (stripos($cv, 'intel') !== false) {
            $add('intel_cpu', cms_hws_bucket($r['cpu_mhz'], $intel));
        } elseif (stripos($cv, 'amd') !== false) {
            $add('amd_cpu', cms_hws_bucket($r['cpu_mhz'], $amd));
        }
        $dll = trim((string)$r['driver_dll']);
        $add('dxdriver', $dll !== '' ? $dll : 'Unspecified');

        $card = trim((string)$r['card']);
        $vendor = cms_hws_vendor($r['vendor_id'], $card);
        $os = preg_replace('/ 32 bit$/', '', cms_hws_os_label($r['os'], $r['os64']));
        if ($card !== '') {
            [$family, $class] = cms_hws_card($card);
            if ($class === 'dx8' && cms_survey_classic_is_dx7($card)) {
                $class = 'dx7';
            }
            $add('dxdescription', $family);
            $add($classSlug[$class], $family);
            if ($class === 'dx10' && (str_starts_with($os, 'Windows Vista') || str_starts_with($os, 'Windows 7'))) {
                $add('vistadx10', $family);
            }
        }
        $ver = trim((string)$r['driver_version']);
        if ($ver !== '' && ($vendor === 'ati' || $vendor === 'nvidia')) {
            $date = trim((string)$r['driver_date']);
            $add($vendor . '_videodrivers', $ver . ($date !== '' ? ' ( ' . str_replace('/', ' / ', $date) . ' )' : ''));
        }
        if ((int)$r['width'] > 0 && (int)$r['height'] > 0) {
            $add('display_res', (int)$r['width'] . ' x ' . (int)$r['height']);
            if ($r['diag_in']) {
                $in = (int)round($r['diag_in']);
                if ($r['width'] / $r['height'] < 1.4) {
                    $add('aspect43_displays', $in > 21 ? 'Over 21"' : $in . '"');
                } else {
                    $add('aspect16_9_displays', $in > 24 ? 'Over 24"' : $in . '"');
                }
            }
        }
        if ((int)$r['desk_width'] > 0 && ((int)$r['monitors'] > 1 || (int)$r['desk_width'] > (int)$r['width'] + 100)) {
            $add('multimon_desktop_res', (int)$r['desk_width'] . ' x ' . (int)$r['desk_height']);
        }
        if ($vendor === 'nvidia') {
            // Bus type 2 = AGP, 3 = PCI Express (NVIDIA driver interface).
            $bus = match ((int)$r['bus_type']) { 1 => 'PCI', 2 => 'AGP', 3 => 'PCIe', default => null };
            $rate = (int)$r['bus_rate'];
            $add('bus_type', $bus ? $bus . ($bus !== 'PCI' && $rate > 0 && $rate < 255 ? " {$rate}x" : '') : null);
            if ($bus === 'AGP' && (int)$r['agpgart'] > 0) {
                $add('agp_gart', (int)$r['agpgart'] . ' MB');
            }
        }
        if ($yes($r['multi_gpu']) && (int)$r['sli_gpus'] > 1 && ($vendor === 'nvidia' || $vendor === 'ati')) {
            $add('multi_gpu', ($vendor === 'nvidia' ? 'NVIDIA SLI' : 'ATI Crossfire') . ' (' . (int)$r['sli_gpus'] . ' GPUs)');
        }
        $add('refresh_rate', (int)$r['refresh'] > 1 ? (int)$r['refresh'] . 'Hz' : null);
        $add('vram', $r['vram_mb'] ? (int)round($r['vram_mb']) . ' MB' : null);
        $add('desktop_bpp', (int)$r['bpp'] > 0 ? (int)$r['bpp'] . ' bits per pixel' : null);
        foreach (array_unique(array_filter(preg_split('/[^0-9]+/', (string)$r['msaa']))) as $mode) {
            if ((int)$mode >= 2 && (int)$mode <= 16) {
                $add('msaa_support', (int)$mode . 'x');
            }
        }
        $audio = trim((string)$r['audio']);
        $add('audio', $audio !== '' ? mb_substr($audio, 0, 31) : null);
        $add('mic', cms_hws_mic_label($r['mic']));
        $add('os', $era === '2006' ? cms_survey_classic_os_text($r) : $os);
        $add('language', cms_hws_record_language($r));
        foreach (['rdtsc' => 'RDTSC', 'cmov' => 'CMOV', 'fcmov' => 'FCMOV', 'sse' => 'SSE', 'sse2' => 'SSE2', '3dnow' => '3DNOW',
                  'ht' => 'HyperThreading', 'ntfs' => 'NTFS'] as $k => $label) {
            $add('settings', $yes($r[$k]) ? $label : null);
        }
        $add('drivetype', match ((int)$r['drive']) { 1 => 'CD-Rom', 2 => 'DVD', default => 'Undetermined' });
        $add('freehd', cms_hws_bucket($r['hd_free_gb'], $free));
        $add('totalhd', cms_hws_bucket($r['hd_total_gb'], $total));
    }

    $sum = static fn(string $slug) => array_sum($t[$slug] ?? []);
    $ofTotal = static fn(string $slug) => sprintf('  (%d of %d Total Users (%s%% of Total) )', $sum($slug), $n, number_format($n ? $sum($slug) * 100 / $n : 0, 2));
    $dx10 = number_format($n ? $sum('vistadx10') * 100 / $n : 0, 2);
    // slug => [title, percentages of: all machines | this category's, rows kept before "Other" (0 = all), sort]
    $layout = [
        'netspeed' => ['Network Speed', 'all', 0, 'num'],
        'ram' => ['System RAM', 'all', 0, 'fixed'],
        'processor' => ['Processor Vendor', 'all', 0, 'name'],
        'processorcount' => ['Physical CPUs', 'all', 0, 'num'],
        'intel_cpu' => ['Intel CPU Speeds', 'all', 0, 'fixed'],
        'amd_cpu' => ['AMD CPU Speeds', 'all', 0, 'fixed'],
        'dxdriver' => ['Video Card Driver Name', 'all', 5, 'count'],
        'dxdescription' => ['Video Card Description', 'all', 41, 'count'],
        'dx95cards' => ['Cards which default to DirectX 9 Shader Model 3 Path on Source' . $ofTotal('dx95cards'), 'own', 27, 'count'],
        'dx90cards' => ['Cards which default to DirectX 9 Shader Model 2 Path on Source' . $ofTotal('dx90cards'), 'own', 19, 'count'],
        'dx80cards' => ['Cards which default to DirectX 8 Path on Source' . $ofTotal('dx80cards'), 'own', 10, 'count'],
        'dx70cards' => ['Cards which default to DirectX 7 Path on Source' . $ofTotal('dx70cards'), 'own', 10, 'count'],
        'ati_videodrivers' => ['ATI Drivers' . $ofTotal('ati_videodrivers'), 'own', 28, 'desc'],
        'nvidia_videodrivers' => ['NVIDIA Drivers' . $ofTotal('nvidia_videodrivers'), 'own', 16, 'desc'],
        'aspect43_displays' => ['4:3 Aspect Primary Displays' . $ofTotal('aspect43_displays'), 'own', 0, 'num'],
        'aspect16_9_displays' => ['16:9 Aspect Primary Displays' . $ofTotal('aspect16_9_displays'), 'own', 0, 'num'],
        'bus_type' => ['Bus Types  (' . $sum('bus_type') . ' NVIDIA  Users)', 'own', 0, 'num'],
        'agp_gart' => ['AGP GART Settings  (' . $sum('agp_gart') . ' NVIDIA AGP  Users)', 'own', 0, 'num'],
        'multi_gpu' => ['Multi-GPU Systems' . $ofTotal('multi_gpu'), 'own', 0, 'count'],
        'refresh_rate' => ['Monitor Refresh Rate  (' . $sum('refresh_rate') . ' Users)', 'own', 7, 'num'],
        'vram' => ['VRAM  (' . $sum('vram') . ' Users)', 'own', 9, 'num'],
        'desktop_bpp' => ['Desktop Bit Depth  (' . $sum('desktop_bpp') . ' Users)', 'own', 0, 'num'],
        'display_res' => ['Primary Display Resolution  (' . $sum('display_res') . ' Users)', 'own', 8, 'num'],
        'multimon_desktop_res' => ['Multi-Monitor Desktop Resolution' . $ofTotal('multimon_desktop_res'), 'own', 19, 'num'],
        'msaa_support' => ['MSAA - Percent of cards which support each MSAA level (some cards contribute to multiple rows)', 'all', 0, 'num'],
        'audio' => ['Audio Devices  (' . $sum('audio') . ' Users)', 'own', 17, 'count'],
        'mic' => ['Microphones', 'all', 0, 'fixed'],
        'os' => ['Windows Version', 'all', 0, 'count'],
        'vistadx10' => ["DirectX10 Systems (Vista with DirectX10 GPU) - $dx10% of users", 'all', 0, 'count'],
        'language' => ['Language', 'all', 0, 'count'],
        'settings' => ['Other Settings', 'all', 0, 'fixed'],
        'drivetype' => ['Drive Type', 'all', 0, 'fixed'],
        'freehd' => ['Free Hard Drive Space', 'all', 0, 'fixed'],
        'totalhd' => ['Total Hard Drive Space', 'all', 0, 'fixed'],
    ];

    $cats = [];
    foreach ($layout as $slug => [$title, $base, $max, $sort]) {
        if (empty($t[$slug]) || ($era === '2006' && in_array($slug, CMS_SURVEY_NOT_2006, true))) {
            continue;
        }
        $counts = $t[$slug];
        $all = $sum($slug);
        uksort($counts, static fn($a, $b) => $counts[$b] <=> $counts[$a] ?: strnatcasecmp((string)$a, (string)$b));
        $other = $counts['Other'] ?? 0;
        unset($counts['Other']);
        if ($max > 0 && count($counts) > $max) {
            $other += array_sum(array_slice($counts, $max));
            $counts = array_slice($counts, 0, $max, true);
        }
        // Stored order of the archived capsule.
        if ($sort === 'fixed') {
            $counts = array_replace(array_intersect_key(array_flip($order[$slug]), $counts), $counts);
        } elseif ($sort !== 'count') {
            uksort($counts, static function ($a, $b) use ($sort) {
                $a = str_replace(',', '', (string)$a);
                $b = str_replace(',', '', (string)$b);
                if ($sort === 'num' && ($u = str_starts_with($b, 'Unspecified') <=> str_starts_with($a, 'Unspecified'))) {
                    return $u;
                }
                if ($sort === 'num' && ($o = str_starts_with($a, 'Over') <=> str_starts_with($b, 'Over'))) {
                    return $o;
                }
                return $sort === 'desc' ? strnatcasecmp($b, $a) : strnatcasecmp($a, $b);
            });
        }
        if ($other > 0) {
            $counts['Other'] = $other;
        }
        $den = max(1, $base === 'own' ? $all : $n);
        $rows = [];
        foreach ($counts as $label => $c) {
            $rows[] = ['label' => (string)$label, 'percentage' => round($c * 100 / $den, 2), 'count' => $c];
        }
        $cats[] = ['slug' => $slug, 'title' => $title, 'rows' => $rows];
    }
    return [
        'info' => ['unique_samples' => $n, 'start_date' => null, 'last_updated' => gmdate('Y-m-d H:i:s', time() - 8 * 3600)],
        'categories' => $cats,
    ];
}

/** The Windows version as the client describes it, e.g. "XP SP 2 (Build 2600)": the 2004 and 2006 pages list that. */
function cms_survey_classic_os_text(array $r): string
{
    $os = trim(preg_replace('/\s+/', ' ', (string)$r['os']));
    return $os === '' ? 'Unspecified' : $os . ((int)$r['os64'] === 1 && !str_contains($os, '64 bit') ? ' 64 bit' : '');
}

/** The April 2004 page: fewer lists, one for all processor speeds, and Half-Life's video settings. */
function cms_survey_classic_build_2004(array $records): array
{
    $n = count($records);
    $t = [];
    $add = static function (string $slug, ?string $label) use (&$t) {
        if ($label !== null && $label !== '') {
            $t[$slug][$label] = ($t[$slug][$label] ?? 0) + 1;
        }
    };
    $ram = [[24, 'Less than 24 Mb'], [32, '>=24 Mb to <32; Mb'], [64, '32 Mb to 64 Mb'], [96, '64 Mb to 96 Mb'], [128, '96 Mb to 128 Mb'],
            [256, '128 Mb to 256 Mb'], [512, '256 Mb to 512 Mb'], [1000, '512 Mb to 1 Gb'], [1536, '1 Gb to 1.5 Gb'], [2000, '1.5 Gb to 2.0 Gb'], [INF, 'Above 2.0 Gb']];
    $cpu = [[200, 'Below 200 Mhz'], [300, '>=200 Mhz to <300; Mhz']];
    for ($m = 300; $m < 900; $m += 100) {
        $cpu[] = [$m + 100, $m . ' Mhz to ' . ($m + 100) . ' Mhz'];
    }
    $cpu[] = [1000, '900 Mhz to 1 Ghz'];
    foreach ([[1.0, 1.1], [1.1, 1.2], [1.2, 1.3], [1.3, 1.4], [1.4, 1.5], [1.5, 1.7], [1.7, 2.0], [2.0, 2.3], [2.3, 2.7], [2.7, 3.0], [3.0, 3.3], [3.3, 3.7]] as [$a, $b]) {
        $cpu[] = [$b * 1000, ($a == 1.0 ? '1' : number_format($a, 1)) . ' Ghz to ' . number_format($b, 1) . ' Ghz'];
    }
    $cpu[] = [INF, 'Above 3.7 Ghz'];
    $order = ['ram' => array_column($ram, 1), 'cpu' => array_column($cpu, 1), 'renderer' => ['Unknown', 'Software', 'OpenGL', 'Direct3D'],
              'settings' => ['RDTSC', 'CMOV', 'FCMOV', 'SSE', 'SSE2', '3DNOW', 'HyperThreading', 'NTFS']];
    foreach ($records as $r) {
        $add('netspeed', cms_hws_net_label($r['net_kbps']));
        $add('ram', cms_hws_bucket($r['ram_mb'], $ram));
        $add('cpu', cms_hws_bucket($r['cpu_mhz'], $cpu));
        $add('driver', trim((string)$r['driver_dll']) ?: 'Unspecified');
        $card = trim((string)$r['card']);
        $add('card', $card !== '' ? cms_hws_card($card)[0] : 'Unknown');
        $add('os', cms_survey_classic_os_text($r));
        $add('vendor', trim((string)$r['cpu_vendor']) ?: 'Unspecified');
        $cpus = (int)$r['cpus'];
        $add('cpus', $cpus > 0 ? $cpus . ($cpus === 1 ? ' cpu' : ' cpus') : 'Unspecified');
        $width = (int)$r['game_width'];
        $add('width', $width > 0 ? number_format($width) . ' pixels' : 'Unspecified');
        $depth = (int)$r['game_depth'];
        $add('depth', $depth > 0 ? $depth . ' bpp' : 'Unspecified');
        $add('renderer', match ((int)$r['renderer']) { 1 => 'Software', 2 => 'OpenGL', 3 => 'Direct3D', default => 'Unknown' });
        $add('language', trim((string)($r['language_name'] ?? '')) ?: cms_hws_language($r['language']));
        foreach (['rdtsc' => 'RDTSC', 'cmov' => 'CMOV', 'fcmov' => 'FCMOV', 'sse' => 'SSE', 'sse2' => 'SSE2', '3dnow' => '3DNOW', 'ht' => 'HyperThreading', 'ntfs' => 'NTFS'] as $k => $label) {
            $add('settings', is_numeric($r[$k]) && (int)$r[$k] !== 0 ? $label : null);
        }
    }
    // slug => [title, sort, rows kept before "Other"]
    $layout = ['netspeed' => ['Network Speed', 'num', 0], 'ram' => ['RAM', 'fixed', 0], 'cpu' => ['CPU', 'fixed', 0], 'driver' => ['Video Card Driver Name', 'count', 20],
               'card' => ['Video Card Description', 'count', 47], 'os' => ['Windows Version', 'count', 20], 'vendor' => ['Processor Vendor', 'num', 0],
               'cpus' => ['Processor Count', 'num', 0], 'width' => ['Game Screen Width', 'num', 0], 'depth' => ['Game Screen Depth', 'num', 0],
               'renderer' => ['Game Renderer', 'fixed', 0], 'language' => ['Language', 'count', 0], 'settings' => ['Other Settings', 'fixed', 0]];
    $cats = [];
    foreach ($layout as $slug => [$title, $sort, $max]) {
        $counts = $t[$slug] ?? [];
        if (!$counts) {
            continue;
        }
        uksort($counts, static fn($a, $b) => $counts[$b] <=> $counts[$a] ?: strnatcasecmp((string)$a, (string)$b));
        $other = 0;
        if ($max > 0 && count($counts) > $max) {
            $other = array_sum(array_slice($counts, $max));
            $counts = array_slice($counts, 0, $max, true);
        }
        if ($sort === 'fixed') {
            $counts = array_replace(array_intersect_key(array_flip($order[$slug]), $counts), $counts);
        } elseif ($sort === 'num') {
            uksort($counts, static fn($a, $b) => ((string)$b === 'Unspecified') <=> ((string)$a === 'Unspecified')
                ?: strnatcasecmp(str_replace(',', '', (string)$a), str_replace(',', '', (string)$b)));
        }
        if ($other > 0) {
            $counts['Other'] = $other;
        }
        $rows = [];
        foreach ($counts as $label => $c) {
            $rows[] = ['label' => (string)$label, 'percentage' => round($c * 100 / max(1, $n), 2), 'count' => $c];
        }
        $cats[] = ['slug' => $slug, 'title' => $title, 'rows' => $rows];
    }
    return ['info' => ['unique_samples' => $n, 'start_date' => null, 'last_updated' => gmdate('Y-m-d H:i:s', time() - 8 * 3600)], 'categories' => $cats];
}

/** Cards Source ran on its DirectX 7 path (the archive's own list, e.g. GeForce4 MX, Radeon 7500, Intel 845). */
function cms_survey_classic_is_dx7(string $card): bool
{
    return preg_match('/geforce\s*4\s*(mx|4\d0\s*go)|geforce\s*2|geforce\s*256|\btnt|radeon\s*(7\d{3}|ve\b|ddr\b|igp)|\brage\b|intel.*(8(10|15|30|45|52|55|65)|82915|\b915g)/i', $card) === 1;
}
