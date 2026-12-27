<?php
/**
 * Repair/seed the Get Steam Now page configuration for themes that have none.
 *
 * install_download_pages.php seeds this on a fresh install, but any database
 * created before it covered 2006_v2 has no download_pages row, no system
 * requirements and no per-file settings for that theme. getsteamnow.php then
 * renders an empty left column, an empty SYSTEM REQUIREMENTS block and an empty
 * DEDICATED SERVER list, which is exactly what the page did.
 *
 * Idempotent: safe to run against an already-seeded database.
 *
 * Standalone:  php sql/fix_download_page_themes.php
 * From install: require __DIR__.'/sql/fix_download_page_themes.php';  ($pdo set)
 */

if (!isset($pdo) || !($pdo instanceof PDO)) {
    require_once __DIR__ . '/../cms/db.php';
    $pdo = cms_get_db();
}
$say = static function (string $line): void {
    echo $line . "\n";
};

// ---------------------------------------------------------------- tables ----

try {
    $pdo->query('SELECT 1 FROM download_system_requirements LIMIT 1');
} catch (PDOException $e) {
    if ($e->getCode() === '42S02') {
        $pdo->exec('CREATE TABLE download_system_requirements('
            . 'theme VARCHAR(32) NOT NULL, version INT NOT NULL, '
            . 'content TEXT NOT NULL, PRIMARY KEY(theme,version))');
        $say('  created download_system_requirements');
    } else {
        throw $e;
    }
}

// download_file_versions.render_type is an ENUM, so the two sidebar render
// types added for the 2006 storefront have to be declared before a save from
// the admin panel can store them.
try {
    $col = $pdo->query("SHOW COLUMNS FROM download_file_versions LIKE 'render_type'")
               ->fetch(PDO::FETCH_ASSOC);
    if ($col && strpos((string)$col['Type'], "'right_link'") === false) {
        $pdo->exec("ALTER TABLE download_file_versions MODIFY render_type ENUM("
            . "'title_size_mirrors_buttons','title_size_mirrors_links',"
            . "'title_no_size_mirrors_links','mirrors_buttons_no_title',"
            . "'single_button','single_link','title_single_link_with_size',"
            . "'floating_box_single_link','floating_box_title_mirrors_links',"
            . "'black_buttons_table','right_link','right_link_mirrors'"
            . ") NOT NULL DEFAULT 'title_size_mirrors_buttons'");
        $say('  extended download_file_versions.render_type with the sidebar types');
    }
} catch (PDOException $e) {
    if ($e->getCode() !== '42S02') {
        throw $e;
    }
}

// ------------------------------------------------------------ 2006_v2 page ----

// The page copy: the interface screenshot and the feature list. Editable from
// Admin > Download/Get Steam Now Management afterwards.
$content2006v2 = <<<'HTML'
<h1><img height="416" src="img/steamscreens_rotated.jpg" title="Elements of the Steam Interface" width="609" alt="Elements of the Steam Interface"></h1>
<ul>
<li><span class="copyHead">Fast access to games:</span> The full Steam library and all future Steam releases are at your fingertips. After you've purchased a game, download it immediately and start playing.</li>
<li><span class="copyHead">Automatic game updates:</span> Hunting for patches and downloading from unorganized web sites is so twentieth-century. On Steam, your games stay up-to-date by themselves. No hassles.</li>
<li><span class="copyHead">Instant-messaging that works in-game:</span> With Steam's "Friends" service, you can talk to your friends while you play. You can also see when they're playing games and easily join the same servers together.</li>
<li><span class="copyHead">Easy browsing of multiplayer game servers:</span> Steam's integrated server browser makes it easy to navigate thousands of Internet game servers.</li>
<li><span class="copyHead">Steam-only special offers:</span> From pre-release discounts to free-play weekends, Steam delivers what gamers value most.</li>
<li><span class="copyHead">Play your games on any PC:</span> Once you have a Steam account, you can sign in from any PC and access your games. Your games are associated with your account, not your computer.</li>
</ul>
HTML;

$requirements2006v2 = <<<'HTML'
<ul>
<li>Windows 98, ME, 2000 or XP</li>
<li>64 MB RAM</li>
<li>400 Mhz processor</li>
<li>1GB HD space (recommended)</li>
<li>Internet connection (broadband recommended)</li>
</ul>
<p>If you are not sure your computer meets these system requirements, please check with your computer manufacturer.</p>
HTML;

$requirements2007 = str_replace(['Windows 98, ME, 2000 or XP', '64 MB RAM'], ['Windows 2000, XP or Vista', '256 MB RAM'], $requirements2006v2);

$now = date('Y-m-d H:i:s');

// The 2007 sites showed the same page (archived_steampowered/2007/v1/getsteamnow.html).
foreach (['2006_v2' => $requirements2006v2, '2007_v1' => $requirements2007, '2007_v2' => $requirements2007] as $pageTheme => $requirements) {

// download_pages has no unique key on version in older schemas, so check first
// rather than relying on ON DUPLICATE KEY.
$exists = $pdo->prepare('SELECT COUNT(*) FROM download_pages WHERE version=?');
$updPage = $pdo->prepare('UPDATE download_pages SET content=?, updated=? WHERE version=? AND (content IS NULL OR content=\'\')');
$insPage = $pdo->prepare('INSERT INTO download_pages(version,years,content,created,updated) VALUES(?,?,?,?,?)');

$exists->execute(["{$pageTheme}_v1"]);
if ((int)$exists->fetchColumn() === 0) {
    $insPage->execute(["{$pageTheme}_v1", $pageTheme, $content2006v2, $now, $now]);
    $say("  inserted download_pages row {$pageTheme}_v1");
} else {
    $updPage->execute([$content2006v2, $now, "{$pageTheme}_v1"]);
    if ($updPage->rowCount() > 0) {
        $say("  filled empty download_pages content for {$pageTheme}_v1");
    }
}

$srExists = $pdo->prepare('SELECT COUNT(*) FROM download_system_requirements WHERE theme=? AND version=?');
$srExists->execute([$pageTheme, 1]);
if ((int)$srExists->fetchColumn() === 0) {
    $pdo->prepare('INSERT INTO download_system_requirements(theme,version,content) VALUES(?,?,?)')
        ->execute([$pageTheme, 1, $requirements]);
    $say("  inserted system requirements for $pageTheme version 1");
}

// ---- per-file rows ----

// The archived page carries only the two HLDS update tools, in the sidebar,
// and no download links in the main column - the install button is the
// download. Everything else is hidden for this theme and can be switched on
// per file from Admin > Download Files.
$sidebar = [];
foreach ($pdo->query("SELECT id,title FROM download_files")->fetchAll(PDO::FETCH_ASSOC) as $f) {
    if (stripos($f['title'], 'HLDS Update Tool') !== false) {
        $sidebar[(int)$f['id']] = $f['title'];
    }
}

$dfv = $pdo->prepare(
    'INSERT INTO download_file_versions (file_id, theme, page_version, is_visible, render_type, location, sort_order) '
    . 'VALUES (?,?,?,?,?,?,?) ON DUPLICATE KEY UPDATE id = id'
);
$dfvHas = $pdo->prepare('SELECT COUNT(*) FROM download_file_versions WHERE file_id=? AND theme=? AND page_version=?');

$seeded = 0;
$order  = 1;
foreach ($pdo->query('SELECT id FROM download_files ORDER BY id')->fetchAll(PDO::FETCH_COLUMN) as $fileId) {
    $fileId = (int)$fileId;
    $dfvHas->execute([$fileId, $pageTheme, 'v1']);
    if ((int)$dfvHas->fetchColumn() > 0) {
        continue;
    }
    $isSidebar = isset($sidebar[$fileId]);
    $dfv->execute([
        $fileId,
        $pageTheme,
        'v1',
        $isSidebar ? 1 : 0,
        $isSidebar ? 'right_link' : 'title_size_mirrors_buttons',
        $isSidebar ? 'floating_box' : 'main_content',
        $isSidebar ? $order++ : 100 + $fileId,
    ]);
    $seeded++;
}
if ($seeded) {
    $say("  seeded $seeded download_file_versions rows for $pageTheme/v1 ("
        . count($sidebar) . ' in the sidebar)');
}

// The selected page version, so the admin radio reflects reality.
$setStmt = $pdo->prepare('INSERT INTO settings(`key`,`value`) VALUES(?,?) ON DUPLICATE KEY UPDATE `value`=`value`');
$setStmt->execute(["download_page_$pageTheme", "{$pageTheme}_v1"]);
}

$say('Download page configuration check complete.');
