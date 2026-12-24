<?php
/**
 * Steam Hardware Survey (2008+): store.steampowered.com/hwsurvey and its four
 * detail pages (videocard, directx, processormfg, cpus).
 *
 * Data lives in hwsurvey_categories / hwsurvey_months / hwsurvey_entries
 * (sql/install_hwsurvey.php). Two sources, picked by the hwsurvey_source
 * setting:
 *   official  Valve's published results, July 2008 - March 2009, seeded by the
 *             installer's "Use official survey stats" option
 *   server    built by cms_hws_generate() from the emulator's own survey
 *             tables in the stmserver database:
 *               steam3_survey_data  Steam3 clients (WizardData fields)
 *               steam3_survey_software  installed programs of a Steam3 survey
 *               survey_raw          Steam2 CSER survey submissions (JSON; field
 *                                   names: emulator/utilities/cser_survey.py)
 *             one record per machine (its latest), bucketed into the same
 *             items Valve published. A month is regenerated at most every
 *             hwsurvey_refresh_minutes (default 60) unless an admin locked it.
 *
 * The older status/survey.html page follows the same setting and records
 * (cms/survey_classic.php).
 *
 * The 2010+ themes show the same data in their own design (cms/hwsurvey_v5.php).
 *
 * Public pages: hwsurvey.php (index.php?area=hwsurvey[&page=...]); charts:
 * cms/hwsurvey_chart.php; admin: cms/admin/hwsurvey.php.
 */

require_once __DIR__ . '/db.php';

const CMS_HWS_PAGES = [
    'videocard'    => 'Video card usage details',
    'directx'      => 'DirectX 10 &amp; Vista details',
    'processormfg' => 'Processor usage details',
    'cpus'         => 'Physical CPU details',
];

function cms_hws_source(): string
{
    return cms_get_setting('hwsurvey_source', 'server') === 'official' ? 'official' : 'server';
}

/** How long server results are kept before they are generated again. */
function cms_hws_refresh_seconds(): int
{
    return max(1, (int)cms_get_setting('hwsurvey_refresh_minutes', '60')) * 60;
}

/** Pages built from server data must not outlive that in the full-page cache. */
function cms_hws_limit_page_cache(): void
{
    $GLOBALS['cms_cache_max_ttl'] = min($GLOBALS['cms_cache_max_ttl'] ?? PHP_INT_MAX, cms_hws_refresh_seconds());
}

/** slug => category row */
function cms_hws_categories(): array
{
    static $cats = null;
    if ($cats === null) {
        $cats = [];
        foreach (cms_get_db()->query('SELECT * FROM hwsurvey_categories ORDER BY COALESCE(overview_ord, 999), page, page_ord, id') as $r) {
            $cats[$r['slug']] = $r;
        }
    }
    return $cats;
}

/** Months of a source, oldest first: [id, month, samples, generated_at, locked, published]. */
function cms_hws_months(string $source, ?string $until = null): array
{
    $sql = 'SELECT * FROM hwsurvey_months WHERE source = ?' . ($until ? ' AND month <= ?' : '') . ' ORDER BY month';
    $stmt = cms_get_db()->prepare($sql);
    $stmt->execute($until ? [$source, $until] : [$source]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

/** [category slug => [label => entry row]] of one month, in item order. */
function cms_hws_entries(int $monthId): array
{
    static $cache = [];
    if (isset($cache[$monthId])) {
        return $cache[$monthId];
    }
    $stmt = cms_get_db()->prepare('SELECT c.slug, e.* FROM hwsurvey_entries e JOIN hwsurvey_categories c ON c.id = e.category_id
                                   WHERE e.month_id = ? ORDER BY e.category_id, e.ord, e.id');
    $stmt->execute([$monthId]);
    $out = [];
    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $r) {
        $out[$r['slug']][$r['label']] = $r;
    }
    return $cache[$monthId] = $out;
}

/** "November 2008" */
function cms_hws_month_title(string $month): string
{
    return date('F Y', strtotime($month));
}

/**
 * The months a theme's pages show: its source's months up to the theme's era
 * (2008 -> November 2008, 2009 -> March 2009 with the official data). Server
 * data has no era; the current month is generated on demand.
 */
function cms_hws_visible_months(?string $theme = null): array
{
    $source = cms_hws_source();
    if ($source === 'server') {
        cms_hws_limit_page_cache();
        cms_hws_refresh();
        return cms_hws_months('server');
    }
    require_once __DIR__ . '/storefront_home.php';
    // Later official months belong to the 2010+ design (cms/hwsurvey_v5.php).
    $last = '2009-03-01';
    $months = cms_hws_months('official', min($last, cms_sh_era_end($theme ?: cms_get_current_theme()))) ?: cms_hws_months('official', $last);
    // The current survey is the latest published month; later history-only
    // months are left out.
    while ($months && !(int)end($months)['published']) {
        array_pop($months);
    }
    return $months;
}

// ============================================================================ server data

/** Emulators up to December 2026 also added an empty Steam3 row for every CSER survey. */
const CMS_HWS_S3_FILLED = 'COALESCE(OSVersion, CPUVendor, RAM, VideoCard, AdapterDescription) IS NOT NULL';

/** Rows of a stmserver query; [] when the emulator database is unavailable. */
function cms_hws_server_rows(string $sql): array
{
    try {
        return cms_get_db()->query($sql)->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        return [];
    }
}

/** Machines in the emulator's survey tables (cheap count for the admin page). */
function cms_hws_server_machine_count(): int
{
    $n = 0;
    foreach (['SELECT COUNT(DISTINCT COALESCE(machineid, uniqueID)) AS n FROM stmserver.steam3_survey_data WHERE ' . CMS_HWS_S3_FILLED,
              'SELECT COUNT(*) AS n FROM stmserver.survey_raw'] as $sql) {
        $n += (int)(cms_hws_server_rows($sql)[0]['n'] ?? 0);
    }
    return $n;
}

/**
 * Every surveyed machine's latest submission, normalized to one shape from
 * both client generations. Keys (missing = unknown): os, os64, ram_mb,
 * cpu_vendor, cpu_mhz, cpus, card, driver_dll, driver_version, driver_date,
 * vendor_id, vram_mb, msaa, multi_gpu, sli_gpus, width, height, desk_width,
 * desk_height, monitors, diag_in, audio, mic, language, drive, hd_free_gb,
 * hd_total_gb, net_kbps, language_name, rdtsc, cmov, fcmov, sse, sse2, 3dnow,
 * ntfs, ht, bus_type, bus_rate, agpgart, refresh, bpp, game_width, game_depth,
 * renderer (1 software, 2 OpenGL, 3 Direct3D; Half-Life's settings)
 */
function cms_hws_server_records(): array
{
    $records = [];
    $num = static fn($v) => is_numeric($v) ? (float)$v : null;

    // Installed programs (clients from August 2010 on), per submission.
    $software = [];
    foreach (cms_hws_server_rows('SELECT survey_id, name FROM stmserver.steam3_survey_software') as $r) {
        $software[$r['survey_id']][] = (string)$r['name'];
    }

    // Steam3: one row per submission, uniqueID ascending; keep the latest per machine.
    foreach (cms_hws_server_rows('SELECT * FROM stmserver.steam3_survey_data WHERE ' . CMS_HWS_S3_FILLED . ' ORDER BY uniqueID') as $r) {
        $key = 's3:' . ($r['machineid'] ?: 'row' . $r['uniqueID']);
        $records[$key] = [
            'os' => $r['OSVersion'], 'os64' => $r['Is64BitOS'],
            'ram_mb' => cms_hws_mb($num($r['RAM'])),
            'cpu_vendor' => $r['CPUVendor'], 'cpu_mhz' => cms_hws_mhz($num($r['CPUSpeed'])),
            'cpus' => $r['PhysicalProcessors'],
            'card' => $r['VideoCard'] ?: $r['AdapterDescription'],
            'driver_dll' => $r['DXVideoCardDriver'],
            'driver_version' => $r['DriverVersion'] ?: $r['DXVideoCardVersion'], 'driver_date' => $r['DriverDate'],
            'vendor_id' => $r['DXVendorID'],
            'vram_mb' => cms_hws_mb($num($r['VRAMSize'])),
            'msaa' => $r['MSAAModes'], 'multi_gpu' => $r['MultiGPU'], 'sli_gpus' => $r['NumSLIGPUs'],
            'width' => $r['MonitorWidthInPixels'], 'height' => $r['MonitorHeightInPixels'],
            'desk_width' => $r['DesktopWidthInPixels'], 'desk_height' => $r['DesktopHeightInPixels'],
            'monitors' => $r['NumMonitors'],
            'diag_in' => $num($r['MonitorDiagonalInMillimeters']) ? $r['MonitorDiagonalInMillimeters'] / 25.4 : null,
            'audio' => $r['AudioDeviceDescription'],
            'mic' => $r['Microphone'],
            'language' => $r['LanguageId'], 'drive' => $r['DriveType'],
            'hd_free_gb' => cms_hws_gb($num($r['FreeHD'])), 'hd_total_gb' => cms_hws_gb($num($r['TotalHD'])),
            // NetSpeedLabel is the answer in the client's language; the site lists speeds.
            'net_kbps' => cms_hws_kbps($num($r['NetSpeed'])), 'language_name' => null,
            // Every CPU a Steam3 client runs on has RDTSC, CMOV and SSE; the client no longer reports them.
            'rdtsc' => 1, 'cmov' => 1, 'sse' => 1, '3dnow' => null,
            'fcmov' => $r['FCMOV'], 'sse2' => $r['SSE2'], 'ntfs' => $r['NTFS'], 'ht' => $r['HyperThreading'],
            'bus_type' => $r['BusType'], 'bus_rate' => $r['BusRate'], 'agpgart' => null,
            'refresh' => $r['RefreshRate'], 'bpp' => $r['BitDepth'], 'game_width' => null, 'game_depth' => null, 'renderer' => null,
            'sse3' => $r['SSE3'], 'sse41' => $r['SSE41'], 'sse42' => $r['SSE42'], 'sse4a' => $r['SSE4a'],
            'software' => $software[$r['uniqueID']] ?? [],
        ];
    }

    // Steam2 CSER survey: JSON per submission (field names differ by client version).
    foreach (cms_hws_server_rows('SELECT id, data FROM stmserver.survey_raw ORDER BY id') as $r) {
        $d = json_decode((string)$r['data'], true);
        if (is_string($d)) {
            $d = json_decode($d, true);      // stored as a JSON-encoded string
        }
        if (!is_array($d)) {
            continue;
        }
        $g = static function (string ...$keys) use ($d) {
            foreach ($keys as $k) {
                if (isset($d[$k]) && $d[$k] !== '') {
                    return $d[$k];
                }
            }
            return null;
        };
        $key = 's2:' . ($g('clientid') ?? 'row' . $r['id']);
        $dy = $g('driver_year');
        $records[$key] = [
            'os' => $g('os_version', 'winver'), 'os64' => $g('is_64bit'),
            'ram_mb' => cms_hws_mb($num($g('ramsize'))),
            'cpu_vendor' => $g('cpu_vendor', 'proctype'), 'cpu_mhz' => cms_hws_mhz($num($g('processorspeed'))),
            'cpus' => $g('physical_processors', 'physicalproccesorcount'),
            'rdtsc' => $g('rdtsc'), 'cmov' => $g('cmov'), 'sse' => $g('sse'), '3dnow' => $g('3dnow'),
            'card' => $g('video_card', 'adapter', 'videocard'),
            'driver_dll' => $g('directx_videocard_driver', 'videodriverdll'),
            'driver_version' => $g('driver_version', 'directx_videocard_version'),
            'driver_date' => $dy ? sprintf('%d/%d/%d', $g('driver_month'), $g('driver_day'), $dy) : null,
            'vendor_id' => $g('d3d_vendor_id', 'cardvendorid'),
            'vram_mb' => cms_hws_mb($num($g('vram_size'))),
            'msaa' => $g('msaa_modes'), 'multi_gpu' => $g('multi_gpu'), 'sli_gpus' => $g('number_sli_gpus'),
            'width' => $g('monitor_width_px'), 'height' => $g('monitor_height_px'),
            'desk_width' => $g('desktop_width_px'), 'desk_height' => $g('desktop_height_px'),
            'monitors' => $g('number_of_monitors'),
            'diag_in' => $num($g('monitor_diagonal_mm')) ? $g('monitor_diagonal_mm') / 25.4 : null,
            'audio' => is_string($g('audio_device')) ? $g('audio_device') : null, 'mic' => $g('microphone'),
            // The numeric ids changed twice between client versions; the emulator stores the name.
            'language' => $g('language_id', 'languageid'), 'language_name' => $g('language'),
            'drive' => $g('drive_type', 'mediatype'),
            'hd_free_gb' => cms_hws_gb($num($g('free_hd_space', 'freehdblock'))),
            'hd_total_gb' => cms_hws_gb($num($g('total_hd_space', 'totalhdspace'))),
            'net_kbps' => cms_hws_kbps($num($g('netspeed'))),
            'bus_type' => $g('bus_type'), 'bus_rate' => $g('bus_rate'), 'agpgart' => $g('agpgart'),
            // Up to survey version 2 (2005) the color depth is the game's, later the desktop's.
            'refresh' => $g('monitor_refresh_rate'), 'bpp' => $g('monitor_refresh_rate') !== null ? $g('bit_depth') : null,
            'game_width' => $g('goldsrc_screen_width', 'screensize'),
            'game_depth' => $g('goldsrc_screen_depth') ?? ($g('monitor_refresh_rate') === null ? $g('bit_depth', 'bitdepth') : null),
            'renderer' => $g('renderer', 'rendermode'),
            'fcmov' => $g('fcmov'), 'sse2' => $g('sse2'), 'ntfs' => $g('ntfs'), 'ht' => $g('hyperthreading'),
        ];
    }
    return array_values($records);
}

/** Bytes / KB / MB -> MB (clients report RAM and VRAM in different units). */
function cms_hws_mb(?float $v): ?float
{
    if (!$v || $v <= 0) {
        return null;
    }
    if ($v >= 64 * 1024 * 1024) {
        return $v / 1048576;          // bytes
    }
    if ($v >= 256 * 1024) {
        return $v / 1024;             // KB
    }
    return $v;
}

function cms_hws_mhz(?float $v): ?float
{
    if (!$v || $v <= 0) {
        return null;
    }
    return $v > 100000 ? $v / 1e6 : ($v < 20 ? $v * 1000 : $v);
}

/** Hard drive size -> GB. Steam2 and Steam3 clients both report MB. */
function cms_hws_gb(?float $v): ?float
{
    return $v === null || $v < 0 ? null : $v / 1024;
}

/** Connection speed answer -> Kbps. Clients send bits per second (768000), 0 = "Don't know". */
function cms_hws_kbps(?float $v): ?float
{
    return !$v || $v <= 0 ? null : $v / 1000;
}

/** "768.0 Kbps" / "Unspecified", as Valve's pages list the connection speeds. */
function cms_hws_net_label(?float $kbps): string
{
    return $kbps ? number_format($kbps, 1) . ' Kbps' : 'Unspecified';
}

/** The microphone question's answer: the client sends 0 = yes, 1 = no, -1 = don't know. */
function cms_hws_mic_label($mic): string
{
    return match (is_numeric($mic) ? (int)$mic : null) { 0 => 'Yes', 1 => 'No', default => 'Unknown' };
}

/** Language of a record; 2004-2006 clients had two Korean versions, the site lists one. */
function cms_hws_record_language(array $r): string
{
    $name = trim((string)($r['language_name'] ?? ''));
    return $name === '' ? cms_hws_language($r['language']) : preg_replace('/^Korean .*/', 'Korean', $name);
}

/** "Windows XP 32 bit" style label of a reported OS. */
function cms_hws_os_label($os, $is64): string
{
    $s = strtolower((string)$os);
    $bits = $is64 === null || $is64 === '' ? (str_contains($s, '64') ? ' 64 bit' : ' 32 bit') : ((int)$is64 ? ' 64 bit' : ' 32 bit');
    $name = match (true) {
        preg_match('/windows 8|win8|\b6\.[23]\b/', $s) === 1 => 'Windows 8',
        str_contains($s, 'vista') || preg_match('/\b6\.0/', $s) === 1 => 'Windows Vista',
        str_contains($s, 'windows 7') || str_contains($s, 'win7') || preg_match('/\b6\.1/', $s) === 1 => 'Windows 7',
        str_contains($s, '2003') || preg_match('/\b5\.2/', $s) === 1 => 'Windows 2003',
        str_contains($s, 'xp') || preg_match('/\b5\.1/', $s) === 1 => 'Windows XP',
        str_contains($s, '2000') || preg_match('/\b5\.0/', $s) === 1 => 'Windows 2000',
        default => '',
    };
    if ($name === '') {
        return 'Other';
    }
    return $name === 'Windows 2000' ? $name : $name . $bits;
}

/**
 * A video card's family as the survey lists it ("NVIDIA GeForce 8800",
 * "ATI Radeon HD 4800 Series", "Mobile Intel 945GM Express") and its class:
 * dx10 | dx9_sm3 | dx9_sm2 | dx8.
 */
function cms_hws_card(string $card): array
{
    $c = trim(preg_replace('/\s+/', ' ', preg_replace('/\((?:R|TM)\)|®|™|\bPCI-?E?\b|\bAGP\b|\b\d+\s*MB\b|\b(?:Chipset|Family|Graphics|Controller)\b/i', '', $card)));
    $l = strtolower($c);
    $family = $c;
    if (preg_match('/geforce\s*(go\s*)?(gtx|gts|gt)?\s*(\d{3,4})(m)?/i', $c, $m)) {
        $num = $m[3];
        $family = 'NVIDIA GeForce ' . ($m[1] ? 'Go ' : '') . (strlen($num) === 3 ? strtoupper(trim($m[2] ?: 'GTX')) . ' ' . $num : $num) . strtoupper($m[4] ?? '');
    } elseif (preg_match('/geforce\s*fx\s*(go)?\s*(\d{4})/i', $c, $m)) {
        $family = 'NVIDIA GeForce FX ' . ($m[1] ? 'Go' : '') . $m[2];
    } elseif (preg_match('/radeon\s*hd\s*(\d)(\d)\d\d/i', $c, $m)) {
        $family = 'ATI Radeon HD ' . $m[1] . $m[2] . '00 Series';
    } elseif (preg_match('/(mobility\s*)?radeon\s*(x\d{3,4}|\d{4})/i', $c, $m)) {
        $family = 'ATI ' . ($m[1] ? 'Mobility ' : '') . 'Radeon ' . strtoupper($m[2]);
    }
    $class = 'dx8';
    if (preg_match('/geforce\s*(?:go\s*)?(?:gtx|gts|gt)?\s*(\d{3,4})/', $l, $m)) {
        $n = (int)$m[1];
        $class = ($n >= 8000 || $n < 1000) ? 'dx10' : ($n >= 6000 ? 'dx9_sm3' : 'dx8');
    } elseif (str_contains($l, 'geforce fx')) {
        $class = 'dx9_sm2';
    } elseif (str_contains($l, 'radeon hd')) {
        $class = 'dx10';
    } elseif (preg_match('/radeon\s*x1\d{3}/', $l)) {
        $class = 'dx9_sm3';
    } elseif (preg_match('/radeon\s*(x\d{3}|9[5-8]\d\d)/', $l)) {
        $class = 'dx9_sm2';
    } elseif (preg_match('/intel.*(g?m?a\s*x?\s*(3[15]00|4500)|96[05]|g3[135]|g4[1345]|gm45)/', $l)) {
        $class = 'dx10';
    } elseif (preg_match('/intel.*(9[14]5|g96|gma\s*9[05]0)/', $l)) {
        $class = 'dx9_sm2';
    }
    return [$family, $class];
}

/** DirectX 11 cards; the lists of 2010 and later separate them from the DirectX 10 ones. */
function cms_hws_is_dx11(string $card): bool
{
    return preg_match('/geforce\s*(?:gtx?|gts)?\s*[4-9]\d\d(?!\d)|radeon\s*(?:hd\s*[5-8]\d{3}|r[579]\b)|intel.*hd\s*(?:graphics\s*)?(?:2500|4\d00|5\d{3})/i', $card) === 1
        && preg_match('/geforce\s*(?:gt\s*)?(?:405|415)\b/i', $card) !== 1;
}

function cms_hws_vendor($vendorId, string $card): ?string
{
    $id = is_numeric($vendorId) ? (int)$vendorId : 0;
    $l = strtolower($card);
    if ($id === 0x10DE || str_contains($l, 'nvidia') || str_contains($l, 'geforce')) {
        return 'nvidia';
    }
    if ($id === 0x1002 || str_contains($l, 'ati ') || str_contains($l, 'radeon')) {
        return 'ati';
    }
    if ($id === 0x8086 || str_contains($l, 'intel')) {
        return 'intel';
    }
    if ($id === 0x5333 || $id === 0x1106 || str_contains($l, 's3') || str_contains($l, 'via')) {
        return 's3';
    }
    return null;
}

/**
 * The application a program's Add/Remove entry counts for, as the 2010+ pages
 * list them: "Mozilla Firefox (3.6.8)" -> "Mozilla Firefox".
 */
function cms_hws_software_label(string $name): ?string
{
    // Families of the archived pages whose entries do not simply start with the listed name.
    static $families = [
        '/^adobe (reader|acrobat)/i' => 'Adobe Acrobat', '/^adobe flash player/i' => 'Adobe Flash Player',
        '/^steam(\(tm\)|\xE2\x84\xA2)?$/i' => 'Steam', '/^(mozilla )?firefox/i' => 'Mozilla Firefox',
        '/^microsoft office (powerpoint|word|excel|onenote|access|infopath|groove|outlook|publisher)/i' => 'Microsoft Office $1',
        '/^microsoft office/i' => 'Microsoft Office', '/^microsoft games for windows/i' => 'Microsoft Games for Windows',
        '/^windows live (messenger|mail|sync|essentials|writer)/i' => 'Windows Live $1',
        '/^skype/i' => 'Skype', '/^openoffice/i' => 'OpenOffice', '/^avast/i' => 'avast!', '/^ccleaner/i' => 'Piriform CCleaner',
        '/^punkbuster/i' => 'PunkBuster', '/^(\xC2\xB5|\xCE\xBC|u)torrent/i' => "\u{B5}Torrent", '/^catalyst control center|^ati catalyst/i' => 'ATI Catalyst Control Center',
        '/^(windows )?internet explorer/i' => 'Microsoft Internet Explorer', '/^teamspeak/i' => 'TeamSpeak', '/^winrar/i' => 'WinRAR',
    ];
    $name = trim(preg_replace('/\s+/u', ' ', $name) ?? $name);
    foreach ($families as $re => $label) {
        if (preg_match($re, $name, $m)) {
            return str_replace('$1', $m[1] ?? '', $label);
        }
    }
    // Otherwise the name without its version, architecture and language.
    $short = preg_replace(['/\s*[(\[][^)\]]*[)\]]/u', '/\s+(?:v(?:ersion)?\.?\s*)?\d+(?:\.\d+)+.*$/iu', '/[\s\-]+$/u'], '', $name) ?? $name;
    return $short !== '' ? mb_substr($short, 0, 190) : null;
}

/** Steam's language ids (ELanguage). */
function cms_hws_language($id): string
{
    static $names = ['English', 'German', 'French', 'Italian', 'Korean', 'Spanish', 'Simplified Chinese',
        'Traditional Chinese', 'Russian', 'Thai', 'Japanese', 'Portuguese', 'Polish', 'Danish', 'Dutch',
        'Finnish', 'Norwegian', 'Swedish', 'Hungarian', 'Czech', 'Romanian', 'Turkish'];
    return is_numeric($id) && isset($names[(int)$id]) ? $names[(int)$id] : 'Unknown';
}

/** First bucket whose upper bound the value is under: [[bound, label], ..., [INF, label]] */
function cms_hws_bucket(?float $v, array $buckets): ?string
{
    if ($v === null) {
        return null;
    }
    foreach ($buckets as [$bound, $label]) {
        if ($v < $bound) {
            return $label;
        }
    }
    return null;
}

/**
 * Category items from the records: slug => [label => [count, vendor]], plus
 * each category's denominator and the fixed label order of bucketed ones.
 */
function cms_hws_tally(array $records): array
{
    $t = [];
    $den = [];
    $fixed = [];
    $add = static function (string $slug, ?string $label, ?string $vendor = null) use (&$t) {
        if ($label === null || $label === '') {
            return;
        }
        $t[$slug][$label][0] = ($t[$slug][$label][0] ?? 0) + 1;
        $t[$slug][$label][1] = $vendor;
    };
    $yes = static fn($v) => $v !== null && $v !== '' && (int)$v !== 0;

    $speed = [[1400, 'Below 1.4 Ghz'], [1500, '1.4 Ghz to 1.49 Ghz'], [1700, '1.5 Ghz to 1.69 Ghz'], [2000, '1.7 Ghz to 1.99 Ghz'],
              [2300, '2.0 Ghz to 2.29 Ghz'], [2700, '2.3 Ghz to 2.69 Ghz'], [3000, '2.7 Ghz to 2.99 Ghz'],
              [3300, '3.0 Ghz to 3.29 Ghz'], [3700, '3.3 Ghz to 3.69 Ghz'], [INF, '3.7 Ghz and above']];
    $ram = [[512, 'Less than 512 MB'], [1000, '512 Mb to 999 MB'], [1536, '1 Gb to 1.49 GB'], [2000, '1.5 Gb to 1.99 GB'], [INF, '2.0 Gb and above']];
    $ramGb = [[512, 'Less than 512 MB'], [1000, '512 Mb to 999 MB'], [2000, '1 GB'], [3000, '2 GB'], [4000, '3 GB'], [5000, '4 GB'], [INF, '5 GB and higher']];
    $hd = [[10, 'Less than 10 GB'], [100, '10 GB to 99 GB'], [250, '100 GB to 249 GB'], [500, '250 GB to 499 GB'],
           [750, '500 GB to 749 GB'], [1000, '750 GB to 999 GB'], [INF, 'Above 1 TB']];
    $fixed += ['ram_gb' => array_column($ramGb, 1),
               'gpu_class_v5' => ['DirectX 11 GPUs', 'DirectX 10 GPUs', 'DirectX 9 Shader Model 2b and 3.0 GPUs', 'DirectX 9 Shader Model 2.0 GPUs', 'DirectX 8 GPUs and below'],
               'dx_win' => ['DX11 GPU & Win7', 'DX10 GPU & Win7', 'DX10/11 GPU & XP', 'DX9 SM 2b & 3.0', 'DX9 SM 2 GPU', 'DX8 GPU & below'],
               'ram' => array_column($ram, 1), 'cpu_speed_intel' => array_column($speed, 1), 'cpu_speed_amd' => array_column($speed, 1),
               'hd_free' => array_column($hd, 1), 'hd_total' => array_column($hd, 1),
               'gpu_class' => ['DirectX 10 GPUs', 'DirectX 9 Shader Model 2b and 3.0 GPUs', 'DirectX 9 Shader Model 2.0 GPUs', 'DirectX 8 GPUs and below'],
               'microphone' => ['Yes', 'No', 'Unknown'], 'drive_type' => ['DVD', 'CD-Rom', 'Undetermined'],
               'other_settings' => ['FCMOV', 'NTFS', 'SSE2', 'SSE3', 'SSE4.1', 'HyperThreading', 'SSE4.2', 'SSE4a'],
               'gpu_vendor' => ['NVIDIA', 'ATI', 'Intel', 'Other'], 'cpu_maker' => ['Intel', 'AMD'],
               'msaa' => ['2x', '4x', '6x', '8x']];
    $classLabel = ['dx10' => 'DirectX 10 GPUs', 'dx9_sm3' => 'DirectX 9 Shader Model 2b and 3.0 GPUs',
                   'dx9_sm2' => 'DirectX 9 Shader Model 2.0 GPUs', 'dx8' => 'DirectX 8 GPUs and below'];
    $classSlug = ['dx10' => 'dx10_gpus', 'dx9_sm3' => 'dx9_sm3_gpus', 'dx9_sm2' => 'dx9_sm2_gpus'];

    $n = count($records);
    foreach ($records as $r) {
        $os = cms_hws_os_label($r['os'], $r['os64']);
        $add('os', $os);
        $add('ram', cms_hws_bucket($r['ram_mb'], $ram));
        $add('ram_gb', cms_hws_bucket($r['ram_mb'], $ramGb));
        $cv = trim((string)$r['cpu_vendor']);
        $add('cpu_vendor', $cv ?: null);
        $maker = stripos($cv, 'intel') !== false ? 'Intel' : (stripos($cv, 'amd') !== false ? 'AMD' : null);
        $add('cpu_maker', $maker);
        if ($maker) {
            $slug = $maker === 'Intel' ? 'cpu_speed_intel' : 'cpu_speed_amd';
            $add($slug, cms_hws_bucket($r['cpu_mhz'], $speed));
            $den[$slug] = ($den[$slug] ?? 0) + ($r['cpu_mhz'] ? 1 : 0);
        }
        if (is_numeric($r['cpus']) && (int)$r['cpus'] > 0) {
            $add('physical_cpus', (int)$r['cpus'] . ((int)$r['cpus'] === 1 ? ' cpu' : ' cpus'));
        }

        $card = trim((string)$r['card']);
        $vendor = cms_hws_vendor($r['vendor_id'], $card);
        $add('gpu_vendor', match ($vendor) { 'nvidia' => 'NVIDIA', 'ati' => 'ATI', 'intel' => 'Intel', default => $card !== '' ? 'Other' : null });
        if ($card !== '') {
            [$family, $class] = cms_hws_card($card);
            $add('video_card', $family, $vendor);
            $add('gpu_class', $classLabel[$class]);
            $dx11 = $class === 'dx10' && cms_hws_is_dx11($card);
            $modern = preg_match('/^Windows (Vista|7|8)/', $os) === 1;
            $add('gpu_class_v5', $dx11 ? 'DirectX 11 GPUs' : $classLabel[$class]);
            $add('dx_win', match ($class) {
                'dx10' => !$modern ? 'DX10/11 GPU & XP' : ($dx11 ? 'DX11 GPU & Win7' : 'DX10 GPU & Win7'),
                'dx9_sm3' => 'DX9 SM 2b & 3.0', 'dx9_sm2' => 'DX9 SM 2 GPU', default => 'DX8 GPU & below',
            });
            if ($class === 'dx10') {
                $slug = $dx11 ? 'dx11_gpus' : 'dx10_only_gpus';
                $add($slug, $family, $vendor);
                $den[$slug] = ($den[$slug] ?? 0) + 1;
            }
            if (isset($classSlug[$class])) {
                $add($classSlug[$class], $family, $vendor);
                $den[$classSlug[$class]] = ($den[$classSlug[$class]] ?? 0) + 1;
            }
            if ($dx11 && $modern) {
                $add('dx11_systems', $family, $vendor);
            }
            if ($class === 'dx10' && $modern) {
                $add('dx10_systems', $family, $vendor);
            }
        }
        if ($vendor === 'nvidia' || $vendor === 'ati') {
            $ver = trim((string)$r['driver_version']);
            if ($ver !== '') {
                $date = trim((string)$r['driver_date']);
                if (preg_match('/^(\d{4})-?(\d{2})-?(\d{2})/', $date, $dm)) {
                    $date = (int)$dm[2] . '/' . (int)$dm[3] . '/' . $dm[1];
                }
                $slug = 'drivers_' . $vendor;
                $add($slug, $ver . ($date !== '' ? ' (' . $date . ')' : ''));
                $den[$slug] = ($den[$slug] ?? 0) + 1;
            }
        }
        $dll = strtolower(trim((string)$r['driver_dll']));
        $dllVendor = match (true) {
            str_starts_with($dll, 'nv') => 'nvidia',
            str_starts_with($dll, 'ati') || str_starts_with($dll, 'amd') => 'ati',
            str_starts_with($dll, 'ialm') || str_starts_with($dll, 'ig') => 'intel',
            str_starts_with($dll, 's3') || str_starts_with($dll, 'via') => 's3',
            default => null,
        };
        $add('driver_name', $dll ?: null, $dllVendor);
        foreach (array_unique(array_filter(preg_split('/[^0-9]+/', (string)$r['msaa']))) as $mode) {
            if (in_array((int)$mode, [2, 4, 6, 8], true)) {
                $add('msaa', (int)$mode . 'x');
            }
        }
        if ($yes($r['multi_gpu']) && (int)$r['sli_gpus'] > 1 && in_array($vendor, ['nvidia', 'ati'], true)) {
            $add('multi_gpu', ($vendor === 'nvidia' ? 'NVIDIA SLI' : 'ATI Crossfire') . ' (' . (int)$r['sli_gpus'] . ' GPUs)', $vendor);
        }
        if ($r['vram_mb']) {
            $add('vram', (int)round($r['vram_mb']) . ' MB');
        }
        if ((int)$r['width'] > 0 && (int)$r['height'] > 0) {
            $add('resolution', (int)$r['width'] . ' x ' . (int)$r['height']);
            $aspect = $r['width'] / $r['height'];
            if ($r['diag_in']) {
                $in = (int)round($r['diag_in']);
                if ($aspect < 1.4) {
                    $add('display_size_4x3', $in > 21 ? 'Over 21"' : $in . '"');
                } else {
                    $add('display_size_16x9', $in > 27 ? 'Over 27"' : $in . '"');
                }
            }
        }
        if ((int)$r['desk_width'] > 0 && ((int)$r['monitors'] > 1 || (int)$r['desk_width'] > (int)$r['width'] + 100)) {
            $add('multimon_resolution', (int)$r['desk_width'] . ' x ' . (int)$r['desk_height']);
        }
        $audio = trim((string)$r['audio']);
        $add('audio', $audio !== '' ? mb_substr($audio, 0, 31) : null);
        $add('microphone', cms_hws_mic_label($r['mic']));
        $add('language', cms_hws_record_language($r));
        $drive = is_numeric($r['drive']) ? (int)$r['drive'] : null;
        $add('drive_type', $drive === 2 ? 'DVD' : ($drive === 1 ? 'CD-Rom' : 'Undetermined'));
        $add('hd_free', cms_hws_bucket($r['hd_free_gb'], $hd));
        $add('hd_total', cms_hws_bucket($r['hd_total_gb'], $hd));
        $add('net_speed', cms_hws_net_label($r['net_kbps']));
        foreach (['fcmov' => 'FCMOV', 'ntfs' => 'NTFS', 'sse2' => 'SSE2', 'sse3' => 'SSE3', 'sse41' => 'SSE4.1', 'sse42' => 'SSE4.2',
                  'sse4a' => 'SSE4a', 'ht' => 'HyperThreading'] as $k => $label) {
            if ($yes($r[$k] ?? null)) {
                $add('other_settings', $label);
            }
        }
        if (!empty($r['software'])) {
            $den['software'] = ($den['software'] ?? 0) + 1;       // share of the machines that sent a list
            foreach (array_unique(array_filter(array_map('cms_hws_software_label', $r['software']))) as $label) {
                $add('software', $label);
            }
        }
    }
    // Denominators: lists within a class / vendor use that subset; the rest all machines.
    foreach (array_keys($t) as $slug) {
        $den[$slug] ??= $n;
    }
    foreach (['os', 'ram', 'ram_gb', 'gpu_class_v5', 'dx_win', 'cpu_vendor', 'cpu_maker', 'physical_cpus', 'gpu_vendor', 'video_card', 'gpu_class', 'resolution',
              'audio', 'language', 'drive_type', 'hd_free', 'hd_total', 'net_speed', 'vram', 'driver_name'] as $slug) {
        if (isset($t[$slug])) {
            $den[$slug] = array_sum(array_column($t[$slug], 0));
        }
    }
    foreach (['display_size_4x3', 'display_size_16x9', 'multimon_resolution'] as $slug) {
        if (isset($t[$slug])) {
            $den[$slug] = array_sum(array_column($t[$slug], 0));
        }
    }
    return [$t, $den, $fixed, $n];
}

/** Regenerate the server source's current month (or $month) unless it is locked. */
function cms_hws_generate(?string $month = null, bool $force = false): array
{
    $db = cms_get_db();
    $month = $month ?: date('Y-m-01');
    $stmt = $db->prepare("SELECT * FROM hwsurvey_months WHERE source = 'server' AND month = ?");
    $stmt->execute([$month]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($row && $row['locked'] && !$force) {
        return ['ok' => false, 'message' => 'This month is locked; unlock it to regenerate.', 'samples' => (int)$row['samples']];
    }
    // Lists of the 2010+ pages; sites installed before December 2026 do not have them yet.
    $db->exec("INSERT IGNORE INTO hwsurvey_categories (slug, title, overview_ord, page, page_ord, vendor_icons, max_items) VALUES
               ('software', 'Application, service or suite', NULL, NULL, 0, 0, 100), ('ram_gb', '2010+: System RAM', NULL, NULL, 0, 0, 0),
               ('gpu_class_v5', '2010+: Overall distribution of cards', NULL, NULL, 0, 0, 0), ('dx11_gpus', '2010+: DirectX 11 GPUs', NULL, NULL, 0, 1, 60),
               ('dx10_only_gpus', '2010+: DirectX 10 GPUs', NULL, NULL, 0, 1, 60),
               ('dx11_systems', '2010+: DirectX 11 Systems', NULL, NULL, 0, 1, 60), ('dx_win', '2010+: DirectX and Windows (graph)', NULL, NULL, 0, 0, 0)");
    $records = cms_hws_server_records();
    [$tally, $den, $fixed, $n] = cms_hws_tally($records);
    $cats = cms_hws_categories();

    $db->beginTransaction();
    if ($row) {
        $monthId = (int)$row['id'];
        $db->prepare('DELETE FROM hwsurvey_entries WHERE month_id = ?')->execute([$monthId]);
        $db->prepare('UPDATE hwsurvey_months SET samples = ?, generated_at = NOW() WHERE id = ?')->execute([$n, $monthId]);
    } else {
        $db->prepare("INSERT INTO hwsurvey_months (month, source, samples, generated_at, locked) VALUES (?, 'server', ?, NOW(), 0)")->execute([$month, $n]);
        $monthId = (int)$db->lastInsertId();
    }
    $ins = $db->prepare('INSERT INTO hwsurvey_entries (month_id, category_id, label, percentage, samples, ord, vendor) VALUES (?, ?, ?, ?, ?, ?, ?)');
    $items = 0;
    foreach ($tally as $slug => $labels) {
        if (!isset($cats[$slug])) {
            continue;
        }
        $total = max(1, (int)$den[$slug]);
        if (isset($fixed[$slug])) {
            $order = array_values(array_unique(array_merge(array_intersect($fixed[$slug], array_keys($labels)), array_keys($labels))));
        } else {
            uksort($labels, static fn($a, $b) => $labels[$b][0] <=> $labels[$a][0] ?: strnatcasecmp($a, $b));
            $order = array_keys($labels);
            // Resolutions, VRAM and display sizes read in size order.
            if (in_array($slug, ['resolution', 'multimon_resolution', 'vram', 'display_size_4x3', 'display_size_16x9', 'net_speed', 'physical_cpus'], true)) {
                $max = (int)$cats[$slug]['max_items'];
                $order = $max > 0 ? array_slice($order, 0, $max) : $order;
                usort($order, static fn($a, $b) => (str_starts_with($b, 'Unspecified') <=> str_starts_with($a, 'Unspecified'))
                    ?: strnatcmp(str_replace(',', '', $a), str_replace(',', '', $b)));
                $order = array_merge($order, array_diff(array_keys($labels), $order));
            }
        }
        $max = (int)$cats[$slug]['max_items'];
        $other = 0;
        $ord = 0;
        foreach ($order as $i => $label) {
            [$count, $vendor] = $labels[$label];
            if ($max > 0 && $i >= $max) {
                $other += $count;
                continue;
            }
            $ins->execute([$monthId, $cats[$slug]['id'], $label, round($count * 100 / $total, 2), $count, $ord++, $vendor]);
            $items++;
        }
        if ($other > 0 && $slug !== 'software') {        // a machine has many programs: no "Other" share
            $ins->execute([$monthId, $cats[$slug]['id'], 'Other', round($other * 100 / $total, 2), $other, $ord, null]);
            $items++;
        }
    }
    $db->commit();
    cms_hws_clear_page_cache();
    return ['ok' => true, 'message' => "Generated $items items from $n surveyed machines.", 'samples' => $n, 'month_id' => $monthId];
}

/** Drop cached copies of the survey pages after their data changed. */
function cms_hws_clear_page_cache(): void
{
    require_once __DIR__ . '/full_page_cache.php';
    cms_clear_fullpage_cache('~survey~i');
    foreach (glob(__DIR__ . '/cache/survey_classic*.json') ?: [] as $file) {
        @unlink($file);
    }
}

/** Keep the server source's current month fresh (public page views call this). */
function cms_hws_refresh(): void
{
    static $done = false;
    if ($done) {
        return;
    }
    $done = true;
    $stmt = cms_get_db()->prepare("SELECT locked, generated_at FROM hwsurvey_months WHERE source = 'server' AND month = ?");
    $stmt->execute([date('Y-m-01')]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    // Age by the database clock: generated_at is its NOW(), PHP's zone may differ.
    $age = $row ? (int)cms_get_db()->query('SELECT TIMESTAMPDIFF(SECOND, ' . cms_get_db()->quote((string)$row['generated_at']) . ', NOW())')->fetchColumn() : 0;
    if (!$row || (!$row['locked'] && ($age < 0 || $age > cms_hws_refresh_seconds()))) {
        try {
            cms_hws_generate();
        } catch (Throwable $e) {
            error_log('hwsurvey: generation failed: ' . $e->getMessage());
        }
    }
}

// ============================================================================ page data

/** Signed change text and class against the previous month ("+0.98%", stat_increase). */
function cms_hws_change(?float $now, ?float $prev): array
{
    if ($now === null || $prev === null) {
        return ['text' => '', 'class' => ''];
    }
    $d = round($now - $prev, 2);
    return ['text' => ($d >= 0 ? '+' : '') . number_format($d, 2) . '%', 'class' => $d >= 0 ? 'stat_increase' : 'stat_decrease'];
}

/** Overview data: [title month, months, categories with items, most popular, change]. */
function cms_hws_overview(): ?array
{
    $months = cms_hws_visible_months();
    if (!$months) {
        return null;
    }
    $cur = end($months);
    $prev = count($months) > 1 ? $months[count($months) - 2] : null;
    $now = cms_hws_entries((int)$cur['id']);
    $before = $prev ? cms_hws_entries((int)$prev['id']) : [];
    $cats = [];
    foreach (cms_hws_categories() as $slug => $c) {
        if ($c['overview_ord'] === null || empty($now[$slug])) {
            continue;
        }
        $items = [];
        $top = null;
        foreach ($now[$slug] as $label => $e) {
            $pct = (float)$e['percentage'];
            $old = isset($before[$slug][$label]) ? (float)$before[$slug][$label]['percentage'] : null;
            $item = ['label' => $label, 'pct' => number_format($pct, 2) . '%', 'value' => $pct,
                     'vendor' => $c['vendor_icons'] ? $e['vendor'] : null, 'change' => cms_hws_change($pct, $old)];
            $items[] = $item;
            // Ties go to the later item, as on Valve's page (MSAA 2x/4x).
            if ($label !== 'Other' && ($top === null || $pct >= $top['value'])) {
                $top = $item;
            }
        }
        $cats[] = ['slug' => $slug, 'title' => $c['title'], 'items' => $items, 'top' => $top];
    }
    if (!$cats) {
        return null;          // no submissions yet
    }
    return [
        'month_title' => cms_hws_month_title($cur['month']),
        'month' => $cur,
        'categories' => $cats,
        'pages' => CMS_HWS_PAGES,
        'chart_version' => substr(md5($cur['id'] . '|' . $cur['generated_at']), 0, 8),
    ];
}

/**
 * Detail page data: each section lists the items of the current survey with
 * the last five months that section has data for (Valve's columns skip months
 * it did not report, e.g. "Oct Nov Dec Jan Mar").
 */
function cms_hws_detail(string $page, string $sort = 'pct'): ?array
{
    if (!isset(CMS_HWS_PAGES[$page])) {
        return null;
    }
    $all = cms_hws_visible_months();
    if (!$all) {
        return null;
    }
    $cur = end($all);
    $sections = [];
    $cats = array_filter(cms_hws_categories(), static fn($c) => $c['page'] === $page);
    uasort($cats, static fn($a, $b) => (int)$a['page_ord'] <=> (int)$b['page_ord']);
    foreach ($cats as $slug => $c) {
        $months = array_values(array_filter($all, static fn($m) => !empty(cms_hws_entries((int)$m['id'])[$slug])));
        $months = array_slice($months, -5);
        if (!$months || end($months)['id'] !== $cur['id']) {
            continue;
        }
        $entries = array_map(static fn($m) => cms_hws_entries((int)$m['id'])[$slug], $months);
        $last = count($months) - 1;
        $rows = [];
        foreach ($entries[$last] as $label => $e) {       // items of the current survey, stored order
            $vals = array_map(static fn($m) => isset($m[$label]) ? (float)$m[$label]['percentage'] : null, $entries);
            $now = (float)$vals[$last];
            $prev = $last > 0 ? $vals[$last - 1] : null;
            $rows[] = [
                'label' => $label,
                'vendor' => $c['vendor_icons'] ? $e['vendor'] : null,
                'history' => array_map(static fn($v) => $v === null ? '-' : number_format($v, 2) . '%', array_slice($vals, 0, $last)),
                'now' => number_format($now, 2) . '%',
                'value' => $now,
                'delta' => $prev === null ? 0.0 : $now - $prev,
                'change' => cms_hws_change($now, $prev),
            ];
        }
        // "Other" stays at the bottom whatever the sort.
        $cmp = match ($sort) {
            'chg' => static fn($a, $b) => $b['delta'] <=> $a['delta'],
            'name' => static fn($a, $b) => strnatcasecmp($a['label'], $b['label']),
            default => static fn($a, $b) => $b['value'] <=> $a['value'],
        };
        usort($rows, static fn($a, $b) => (($a['label'] === 'Other') <=> ($b['label'] === 'Other')) ?: $cmp($a, $b));
        $sections[] = [
            'slug' => $slug,
            'title' => $c['page_title'] ?: $c['title'],
            'month_names' => array_map(static fn($m) => date('M', strtotime($m['month'])), $months),
            'rows' => $rows,
        ];
    }
    if (!$sections) {
        return null;
    }
    return [
        'page' => $page,
        'heading' => CMS_HWS_PAGES[$page],
        'month_title' => cms_hws_month_title($cur['month']),
        'sections' => $sections,
        'sort' => in_array($sort, ['pct', 'chg', 'name'], true) ? $sort : 'pct',
    ];
}

// ============================================================================ chart data

/**
 * Data behind each overview chart:
 *   videocard     pie, video card makers (gpu_vendor)
 *   processormfg  pie, processor makers (cpu_maker)
 *   directx       stacked trend: DX10 on Vista / DX10 on XP / DX9 SM2b-3 / DX9 SM2 / DX8 and below
 *   cpus          stacked trend: 1 / 2 / 4 CPUs
 */
function cms_hws_chart_data(string $chart): ?array
{
    $months = cms_hws_visible_months();
    if (!$months) {
        return null;
    }
    $cur = end($months);
    $now = cms_hws_entries((int)$cur['id']);
    $pct = static fn(array $e, string $slug, string $label) => isset($e[$slug][$label]) ? (float)$e[$slug][$label]['percentage'] : null;

    if ($chart === 'videocard' || $chart === 'processormfg') {
        $slug = $chart === 'videocard' ? 'gpu_vendor' : 'cpu_maker';
        $slices = [];
        foreach ($now[$slug] ?? [] as $label => $e) {
            $slices[] = ['label' => $label, 'value' => (float)$e['percentage']];
        }
        if (!$slices && $chart === 'processormfg') {
            foreach ($now['cpu_vendor'] ?? [] as $label => $e) {
                $slices[] = ['label' => stripos($label, 'intel') !== false ? 'Intel' : (stripos($label, 'amd') !== false ? 'AMD' : $label),
                             'value' => (float)$e['percentage']];
            }
        }
        return $slices ? ['type' => 'pie', 'chart' => $chart, 'slices' => $slices] : null;
    }

    // Trend charts: the last eleven months that have the data.
    $series = $chart === 'directx'
        ? ['DX10 GPU on Vista', 'DX10 GPU on XP', 'DX9 SM 2b &3.0', 'DX9 SM 2 GPU', 'DX8 GPU and below']
        : ['1 CPU', '2 CPUS', '4 CPUS'];
    $points = [];
    foreach (array_slice($months, -11) as $m) {
        $e = cms_hws_entries((int)$m['id']);
        if ($chart === 'directx') {
            $dx10 = $pct($e, 'gpu_class', 'DirectX 10 GPUs');
            if ($dx10 === null) {
                continue;
            }
            $vista = min($dx10, array_sum(array_map(static fn($r) => (float)$r['percentage'], $e['dx10_systems'] ?? [])));
            $vals = [$vista, $dx10 - $vista, (float)$pct($e, 'gpu_class', 'DirectX 9 Shader Model 2b and 3.0 GPUs'),
                     (float)$pct($e, 'gpu_class', 'DirectX 9 Shader Model 2.0 GPUs'), (float)$pct($e, 'gpu_class', 'DirectX 8 GPUs and below')];
        } else {
            if (empty($e['physical_cpus'])) {
                continue;
            }
            $vals = [(float)$pct($e, 'physical_cpus', '1 cpu'), (float)$pct($e, 'physical_cpus', '2 cpus'), (float)$pct($e, 'physical_cpus', '4 cpus')];
        }
        $points[] = ['month' => $m['month'], 'values' => $vals];
    }
    if (!$points) {
        return null;
    }
    return ['type' => 'trend', 'chart' => $chart, 'series' => $series, 'points' => $points];
}
