<?php
/**
 * Steam Hardware Survey (store.steampowered.com/hwsurvey, 2008+), see
 * cms/hwsurvey.php for how the tables are used.
 *
 *   hwsurvey_categories  one per reported statistic: slug, overview title and
 *                        position, detail page + section, vendor icons
 *   hwsurvey_months      one per survey month and source:
 *                          official  Valve's published results (seeded here)
 *                          server    built from the emulator's stmserver survey
 *                                    tables by cms_hws_generate()
 *                        `locked` stops regeneration from overwriting a month
 *                        an admin has edited; `published` months can be the
 *                        page's current survey, the others only fill history
 *                        columns (Valve's detail pages kept months whose
 *                        overview was never archived)
 *   hwsurvey_entries     one per item: label, percentage, samples, order, vendor
 *
 * Setting hwsurvey_source (official | server) picks what the public pages show.
 * The installer's "Use official survey stats" option sets it to official and
 * loads Valve's July 2008 - March 2009 results (sql/hwsurvey_official.php);
 * otherwise the pages show the server's own survey data.
 *
 * Idempotent. Included by install.php (expects $pdo, optional
 * $hwsurveyUseOfficial); CLI: php sql/install_hwsurvey.php [official|server]
 */
if (!isset($pdo)) {
    require_once __DIR__ . '/../cms/db.php';
    $pdo = cms_get_db();
}
$cli = PHP_SAPI === 'cli' && realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__;
if (!isset($hwsurveyUseOfficial)) {
    $hwsurveyUseOfficial = $cli ? (($argv[1] ?? 'official') === 'official') : false;
}

$pdo->exec('CREATE TABLE IF NOT EXISTS hwsurvey_categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    slug VARCHAR(40) NOT NULL,
    title VARCHAR(120) NOT NULL,
    overview_ord INT NULL,
    page VARCHAR(20) NULL,
    page_ord INT NOT NULL DEFAULT 0,
    page_title VARCHAR(120) NULL,
    vendor_icons TINYINT(1) NOT NULL DEFAULT 0,
    max_items INT NOT NULL DEFAULT 0,
    UNIQUE KEY uniq_slug (slug)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci');

$pdo->exec('CREATE TABLE IF NOT EXISTS hwsurvey_months (
    id INT AUTO_INCREMENT PRIMARY KEY,
    month DATE NOT NULL,
    source VARCHAR(10) NOT NULL,
    samples INT NOT NULL DEFAULT 0,
    generated_at DATETIME NULL,
    locked TINYINT(1) NOT NULL DEFAULT 0,
    published TINYINT(1) NOT NULL DEFAULT 1,
    UNIQUE KEY uniq_month_source (source, month)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci');
$pdo->exec('ALTER TABLE hwsurvey_months ADD COLUMN IF NOT EXISTS published TINYINT(1) NOT NULL DEFAULT 1 AFTER locked');

$pdo->exec('CREATE TABLE IF NOT EXISTS hwsurvey_entries (
    id INT AUTO_INCREMENT PRIMARY KEY,
    month_id INT NOT NULL,
    category_id INT NOT NULL,
    label VARCHAR(190) NOT NULL,
    percentage DECIMAL(7,2) NOT NULL DEFAULT 0,
    samples INT NOT NULL DEFAULT 0,
    ord INT NOT NULL DEFAULT 0,
    vendor VARCHAR(10) NULL,
    UNIQUE KEY uniq_item (month_id, category_id, label),
    KEY idx_category (category_id),
    CONSTRAINT fk_hwsurvey_entries_month FOREIGN KEY (month_id) REFERENCES hwsurvey_months (id) ON DELETE CASCADE,
    CONSTRAINT fk_hwsurvey_entries_category FOREIGN KEY (category_id) REFERENCES hwsurvey_categories (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci');

// 'software' (installed programs, 2010+ pages) is added by cms_hws_generate().
// slug => [title, overview position, detail page, page position, page section title, vendor icons, max items]
// Order and titles follow the archived November 2008 overview; max_items caps
// lists built from server data (the rest are summed into "Other").
$hwsCategories = [
    'os'                  => ['Windows Version', 0, 'directx', 1, null, 0, 0],
    'ram'                 => ['System RAM', 1, null, 0, null, 0, 0],
    'cpu_vendor'          => ['Processor Vendor', 2, 'processormfg', 0, null, 0, 0],
    'cpu_speed_intel'     => ['Intel CPU Speeds', 3, 'processormfg', 1, null, 0, 0],
    'cpu_speed_amd'       => ['AMD CPU Speeds', 4, 'processormfg', 2, null, 0, 0],
    'physical_cpus'       => ['Physical CPUs', 5, 'cpus', 0, null, 0, 0],
    'dx10_systems'        => ['DirectX 10 Systems (Vista with DirectX 10 GPU)', 6, 'directx', 0, null, 1, 60],
    'dx10_gpus'           => ['DirectX 10 GPUs', 7, 'videocard', 2, null, 1, 40],
    'dx9_sm3_gpus'        => ['DirectX 9 Shader Model 2b and 3.0 GPUs', 8, 'videocard', 3, null, 1, 40],
    'dx9_sm2_gpus'        => ['DirectX 9 Shader Model 2.0 GPUs', 9, 'videocard', 4, null, 1, 30],
    'msaa'                => ['MSAA Support Level', 10, null, 0, null, 0, 0],
    'drivers_nvidia'      => ['NVIDIA Drivers', 11, null, 0, null, 0, 15],
    'drivers_ati'         => ['ATI Drivers', 12, null, 0, null, 0, 35],
    'driver_name'         => ['Video Card Driver Name', 13, null, 0, null, 1, 5],
    'video_card'          => ['Video Card Description', 14, 'videocard', 1, 'All Video Cards', 1, 50],
    'multi_gpu'           => ['Multi-GPU Systems', 15, null, 0, null, 1, 0],
    'vram'                => ['VRAM', 16, null, 0, null, 0, 11],
    'resolution'          => ['Primary Display Resolution', 17, null, 0, null, 0, 12],
    'multimon_resolution' => ['Multi-Monitor Desktop Resolution', 18, null, 0, null, 0, 23],
    'display_size_4x3'    => ['4:3 Displays Physical Size', 19, null, 0, null, 0, 0],
    'display_size_16x9'   => ['16:9 Displays Physical Size', 20, null, 0, null, 0, 0],
    'audio'               => ['Audio Devices', 21, null, 0, null, 0, 17],
    'microphone'          => ['Microphones', 22, null, 0, null, 0, 0],
    'language'            => ['Language', 23, null, 0, null, 0, 0],
    'drive_type'          => ['Drive Type', 24, null, 0, null, 0, 0],
    'hd_free'             => ['Free Hard Drive Space', 25, null, 0, null, 0, 0],
    'hd_total'            => ['Total Hard Drive Space', 26, null, 0, null, 0, 0],
    'net_speed'           => ['Network Speed', 27, null, 0, null, 0, 0],
    'other_settings'      => ['Other Settings', 28, null, 0, null, 0, 0],
    // detail page and chart only
    'gpu_class'           => ['Overall distribution of cards', null, 'videocard', 0, null, 0, 0],
    'gpu_vendor'          => ['Video card manufacturers (chart)', null, null, 0, null, 0, 0],
    'cpu_maker'           => ['Processor manufacturers (chart)', null, null, 0, null, 0, 0],
];
$catIns = $pdo->prepare('INSERT INTO hwsurvey_categories (slug, title, overview_ord, page, page_ord, page_title, vendor_icons, max_items)
    VALUES (?, ?, ?, ?, ?, ?, ?, ?)
    ON DUPLICATE KEY UPDATE title = VALUES(title), overview_ord = VALUES(overview_ord), page = VALUES(page),
        page_ord = VALUES(page_ord), page_title = VALUES(page_title), vendor_icons = VALUES(vendor_icons), max_items = VALUES(max_items)');
foreach ($hwsCategories as $slug => [$title, $ovOrd, $page, $pageOrd, $pageTitle, $icons, $max]) {
    $catIns->execute([$slug, $title, $ovOrd, $page, $pageOrd, $pageTitle, $icons, $max]);
}
$catIds = $pdo->query('SELECT slug, id FROM hwsurvey_categories')->fetchAll(PDO::FETCH_KEY_PAIR);

if ($hwsurveyUseOfficial) {
    $official = require __DIR__ . '/hwsurvey_official.php';
    $pdo->exec("DELETE FROM hwsurvey_months WHERE source = 'official'");
    $monthIns = $pdo->prepare("INSERT INTO hwsurvey_months (month, source, samples, generated_at, locked, published) VALUES (?, 'official', 0, NOW(), 1, ?)");
    $monthIds = [];
    foreach ($official['months'] as $m) {
        $monthIns->execute([$m, in_array($m, $official['published'], true) ? 1 : 0]);
        $monthIds[$m] = (int)$pdo->lastInsertId();
    }
    $entryIns = $pdo->prepare('INSERT INTO hwsurvey_entries (month_id, category_id, label, percentage, samples, ord, vendor) VALUES (?, ?, ?, ?, 0, ?, ?)');
    $ord = [];
    foreach ($official['entries'] as [$m, $slug, $label, $pct, $vendor]) {
        $k = $m . '|' . $slug;
        $ord[$k] = ($ord[$k] ?? -1) + 1;
        $entryIns->execute([$monthIds[$m], $catIds[$slug], $label, $pct, $ord[$k], $vendor]);
    }
}
$pdo->prepare('REPLACE INTO settings (`key`, value) VALUES (?, ?)')
    ->execute(['hwsurvey_source', $hwsurveyUseOfficial ? 'official' : 'server']);

// Admin menu entry (Stats Management > Hardware Survey) on installs whose menu
// predates it; fresh installs get it from install.php's default menu.
$navJson = $pdo->query("SELECT value FROM settings WHERE `key` = 'nav_items'")->fetchColumn();
$nav = $navJson ? json_decode($navJson, true) : null;
if (is_array($nav) && !in_array('hwsurvey.php', array_column($nav, 'file'), true)) {
    $item = ['file' => 'hwsurvey.php', 'label' => 'Hardware Survey (2008+)', 'visible' => 1, 'parent' => 'stats_management', 'icon' => '🖥️'];
    $at = array_search('survey_stats.php', array_column($nav, 'file'), true);
    array_splice($nav, $at === false ? count($nav) : $at + 1, 0, [$item]);
    $pdo->prepare("REPLACE INTO settings (`key`, value) VALUES ('nav_items', ?)")->execute([json_encode($nav)]);
}

if ($cli) {
    echo 'Steam Hardware Survey: ' . count($hwsCategories) . ' categories, source '
        . ($hwsurveyUseOfficial ? 'official (' . count($official['entries']) . ' entries)' : 'server') . "\n";
}
