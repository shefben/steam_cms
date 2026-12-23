<?php
/**
 * Two archived /Steam/Marketing/<page>/ pages that were missing from the
 * steam_marketing table: DODS_fw_notice (Day of Defeat: Source free weekend,
 * Feb 2006) and December30.2005 (Steam update: Source mods).
 *
 * Built from the original page copies (webroot/old/Steam/Marketing/<page>/):
 * the page's message.css is inlined and its img/ references point at the
 * shared marketing images (images/steam_marketing/<file>, which
 * Steam/Marketing/index.php serves from Steam/Marketing/img/).
 * December30.2005's img/background.gif is the same image as background1.gif.
 *
 * Builds the rows from webroot/old/Steam/Marketing/ into the steam_marketing table;
 * then regenerate sql/install_marketing_extra.php from them (see that file).
 */
if (!isset($pdo)) {
    require_once dirname(__DIR__, 2) . '/cms/db.php';
    $pdo = cms_get_db();
}

$src = dirname(__DIR__, 3) . '/old/Steam/Marketing';
$pages = [
    // filename => [title, date published, image renames]
    'DODS_fw_notice'  => ['Steam', '2006-02-08', []],
    'December30.2005' => ['Steam - Update', '2005-12-30', ['background.gif' => 'background1.gif']],
];
$up = $pdo->prepare('INSERT INTO steam_marketing (filename, title, content, date_published) VALUES (?, ?, ?, ?)
                     ON DUPLICATE KEY UPDATE title = VALUES(title), content = VALUES(content), date_published = VALUES(date_published)');
$done = 0;
foreach ($pages as $file => [$title, $date, $renames]) {
    $html = @file_get_contents("$src/$file/index.html");
    $css  = @file_get_contents("$src/$file/message.css");
    if ($html === false || $css === false) {
        continue;
    }
    $img = static fn(string $s) => preg_replace_callback('#img/([A-Za-z0-9_.-]+)#',
        static fn($m) => 'images/steam_marketing/' . ($renames[$m[1]] ?? $m[1]), $s);
    $html = preg_replace('#<link href="message\.css"[^>]*>#i', "<style type=\"text/css\">\n" . trim($img($css)) . "\n</style>", $html);
    $html = $img($html);
    $html = str_replace(["\r\n", "\r"], "\n", $html);
    $html = mb_convert_encoding($html, 'UTF-8', 'Windows-1252');
    $up->execute([$file, $title, $html, $date]);
    $done++;
}
if (PHP_SAPI === 'cli' && PHP_SAPI === 'cli') {
    echo "Installed $done marketing pages\n";
}
