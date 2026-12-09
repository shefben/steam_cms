<?php
/**
 * Installs the archived steampowered.com pages kept in sql/legacy_pages_*.php
 * as custom pages (index.php?area=<slug>). Historic addresses that point at
 * them are mapped in cms/legacy_paths.php.
 *
 * Idempotent: each (slug, theme scope) row is replaced, so re-running it
 * refreshes the content without creating duplicates.
 *
 * Included by install.php (expects $pdo); can also be run from the command
 * line: php sql/install_legacy_pages.php
 */
if (!isset($pdo)) {
    require_once __DIR__ . '/../cms/db.php';
    $pdo = cms_get_db();
}

$legacyFiles = glob(__DIR__ . '/legacy_pages_*.php') ?: [];
sort($legacyFiles);
$del = $pdo->prepare('DELETE FROM custom_pages WHERE slug = ? AND theme = ?');
$ins = $pdo->prepare(
    'INSERT INTO custom_pages (slug, page_name, title, content, theme, template, header_image, created, updated, status)
     VALUES (?, ?, ?, ?, ?, ?, NULL, NOW(), NOW(), "published")'
);
$legacyCount = 0;
foreach ($legacyFiles as $legacyFile) {
    foreach (require $legacyFile as [$slug, $pageName, $title, $content, $theme, $template]) {
        $del->execute([$slug, $theme]);
        $ins->execute([$slug, $pageName, $title, $content, $theme, $template]);
        $legacyCount++;
    }
}
if (PHP_SAPI === 'cli' && realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    echo "Installed $legacyCount archived pages\n";
}
