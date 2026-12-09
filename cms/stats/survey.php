<?php
/**
 * Data handler for the Steam Hardware Survey page (status/survey.html,
 * ?area=survey) for the 2006_v1+ themes. Returned array = Twig variables.
 *
 * Data: survey_info (unique_samples, start_date, last_updated),
 * survey_categories (slug, title, ord), survey_entries (category_id, label,
 * percentage, count, ord) - the same tables the pre-2006 survey.php and
 * cms/admin/survey_stats.php use.
 *
 * survey_info.last_updated is the Pacific wall-clock time of the update. The
 * archived pages always label it "PST" and give GMT as PST + 8 hours (even in
 * August), so it is read as a fixed UTC-08:00 time to reproduce them.
 */
require_once dirname(__DIR__) . '/db.php';

$db = cms_get_db();

$theme = cms_get_current_theme();
$era   = cms_theme_era_rank($theme) ?? 20080;

/**
 * Archive colour for a video hardware label (card name or driver dll), or
 * null when the archive left it uncoloured.
 *   ATI/AMD red #EE3333, NVIDIA green #63E800, Intel purple #8888FF,
 *   VIA/S3G orange #ffd200, SiS teal #007161.
 */
if (!function_exists('cms_survey_vendor_color')) {
function cms_survey_vendor_color(string $label): ?string
{
    $l = strtolower(trim($label));
    if ($l === '') {
        return null;
    }
    // Direct3D driver dlls (Video Card Driver Name).
    if (preg_match('/\.dll$/', $l)) {
        if (preg_match('/^(nv|nvd3d)/', $l)) {
            return '#63E800';
        }
        if (preg_match('/^(ati|amd)/', $l)) {
            return '#EE3333';
        }
        if (preg_match('/^(ialm|igd|igx)/', $l)) {
            return '#8888FF';
        }
        if (preg_match('/^(s3|via)/', $l)) {
            return '#ffd200';
        }
        if (preg_match('/^sis/', $l)) {
            return '#007161';
        }
        return null;
    }
    // Card descriptions ("NVIDIA GeForce 6600", "ATI Mobility Radeon X1600",
    // "Mobile Intel 945GM Express", "VIA/S3G UniChrome Pro IGP", "SiS 661FX").
    if (preg_match('/^(nvidia|geforce)\b/', $l)) {
        return '#63E800';
    }
    if (preg_match('/^(ati|amd|radeon)\b/', $l)) {
        return '#EE3333';
    }
    if (preg_match('/^(mobile )?intel\b/', $l)) {
        return '#8888FF';
    }
    if (preg_match('/^(via|s3)\b/', $l)) {
        return '#ffd200';
    }
    if (preg_match('/^sis\b/', $l)) {
        return '#007161';
    }
    return null;
}
}

/**
 * Capsules whose labels the archive colours by vendor: the video card /
 * driver / multi-GPU / DX10 lists. CPU vendors (AuthenticAMD, GenuineIntel),
 * CPU speeds, audio devices ("NVIDIA nForce Audio") etc. stay plain.
 */
$colouredSlugs = [
    'dxdriver', 'dxdescription', 'dx95cards', 'dx90cards', 'dx80cards',
    'dx70cards', 'multi_gpu', 'vistadx10',
];
// Vendor colours only on the 2006_v1 - 2008 sites.
$useColours = $era <= 20080;

$info = $db->query('SELECT unique_samples, start_date, last_updated FROM survey_info ORDER BY id DESC LIMIT 1')
           ->fetch(PDO::FETCH_ASSOC) ?: null;

$survey = null;
if ($info) {
    $pst = new DateTimeZone('-08:00');
    $start = $info['start_date'] ? new DateTimeImmutable($info['start_date'], $pst) : null;
    $upd   = $info['last_updated'] ? new DateTimeImmutable($info['last_updated'], $pst) : null;
    $gmt   = $upd ? $upd->setTimezone(new DateTimeZone('UTC')) : null;
    $survey = [
        'unique_samples' => (int)$info['unique_samples'],
        // "May 30th, 2007"
        'start_date'     => $start ? $start->format('F jS, Y') : '',
        // "8:01pm PST (04:01 GMT), August 21 2007"
        'last_updated'   => $upd ? $upd->format('g:ia') . ' PST (' . $gmt->format('H:i') . ' GMT), ' . $upd->format('F d Y') : '',
    ];
}

$categories = $db->query('SELECT id, slug, title FROM survey_categories ORDER BY ord, id')->fetchAll(PDO::FETCH_ASSOC);
$entryStmt  = $db->prepare('SELECT label, percentage, count FROM survey_entries WHERE category_id = ? ORDER BY ord, id');

$capsules = [];
foreach ($categories as $cat) {
    $entryStmt->execute([$cat['id']]);
    $colour = $useColours && in_array($cat['slug'], $colouredSlugs, true);
    $rows = [];
    foreach ($entryStmt->fetchAll(PDO::FETCH_ASSOC) as $e) {
        $pct = (float)$e['percentage'];
        $rows[] = [
            'label'      => (string)$e['label'],
            'color'      => $colour ? cms_survey_vendor_color((string)$e['label']) : null,
            'count'      => number_format((int)$e['count']),
            'percentage' => number_format($pct, 2) . ' %',
            // One bar image per percent (rounded, as the archive does); rows
            // with no bars have no fourth cell.
            'bars'       => (int)round($pct),
        ];
    }
    $capsules[] = [
        'slug'  => (string)$cat['slug'],
        'title' => (string)$cat['title'],
        'rows'  => $rows,
    ];
}

return [
    'survey'   => $survey,
    'capsules' => $capsules,
    'cms_root' => cms_root_path(),
];
