<?php
/**
 * Admin menu entries for pages that had no sidebar link.
 *
 * install.php runs cms_admin_nav_add_missing() over its default menu before
 * saving it. For an existing install run:  php sql/install_admin_nav_links.php
 * Idempotent: an entry is only added when its file is not in the menu yet.
 */

const CMS_ADMIN_NAV_LINKS = [
    // [item, insert after this file (else at the end of the parent's children)]
    [['file' => 'bulk_email.php', 'label' => 'Email Cafe Signups', 'visible' => 1, 'parent' => 'cafe_management', 'icon' => '✉️'], 'cafe_representatives.php'],
    [['file' => 'faq_edit.php', 'label' => 'Add FAQ Entry', 'visible' => 1, 'parent' => 'faq_management', 'icon' => '➕'], 'faq_categories.php'],
    [['file' => 'support_2003.php', 'label' => '2003 Support Notification', 'visible' => 1, 'parent' => 'support_faq', 'icon' => '📣'], 'support_page.php'],
    [['file' => 'news_settings.php', 'label' => 'News Settings', 'visible' => 1, 'parent' => 'content_management', 'icon' => '📰'], 'scheduled_content.php'],
    [['file' => 'localization.php', 'label' => 'Localization', 'visible' => 1, 'parent' => 'cms_settings', 'icon' => '🌐'], 'header_footer.php'],
    [['file' => 'performance.php', 'label' => 'Performance', 'visible' => 1, 'parent' => 'cms_settings', 'icon' => '⚡'], 'redirects.php'],
    [['file' => 'storefront.php', 'label' => 'Featured Items', 'visible' => 1, 'parent' => 'storefront', 'icon' => '⭐'], 'storefront_main.php'],
    [['file' => 'tabbed_capsule_management.php', 'label' => 'Tabbed Capsule Management', 'visible' => 1, 'parent' => 'index_management', 'icon' => '🗂️'], 'single_large_capsule.php'],
    [['file' => 'storefront_home.php', 'label' => 'Store Front Home (2008+)', 'visible' => 1, 'parent' => 'index_management', 'icon' => '🏠'], 'capsule_management_2006.php'],
    [['file' => 'wallet_codes.php', 'label' => 'Steam Wallet Codes', 'visible' => 1, 'parent' => 'storefront', 'icon' => '💳'], 'storefront.php'],
    [['file' => '../../forum/admincp/index.php', 'label' => 'Forum Admin Panel', 'visible' => 1, 'parent' => '', 'icon' => '💬'], 'tournaments.php'],
];

function cms_admin_nav_add_missing(array $nav): array
{
    foreach (CMS_ADMIN_NAV_LINKS as [$item, $after]) {
        $files = array_column($nav, 'file');
        if (in_array($item['file'], $files, true)) {
            continue;
        }
        $at = array_search($after, $files, true);
        if ($at === false) {
            // Fall back to after the parent's last child, then the parent itself.
            foreach ($nav as $i => $n) {
                if (($n['parent'] ?? '') === $item['parent'] || $n['file'] === $item['parent']) {
                    $at = $i;
                }
            }
        }
        array_splice($nav, $at === false ? count($nav) : $at + 1, 0, [$item]);
    }
    return $nav;
}

if (PHP_SAPI === 'cli' && realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    require_once __DIR__ . '/../cms/db.php';
    $pdo = cms_get_db();
    $nav = json_decode((string)$pdo->query("SELECT value FROM settings WHERE `key` = 'nav_items'")->fetchColumn(), true);
    if (!is_array($nav)) {
        fwrite(STDERR, "No nav_items setting found.\n");
        exit(1);
    }
    $new = cms_admin_nav_add_missing($nav);
    $pdo->prepare("REPLACE INTO settings (`key`, value) VALUES ('nav_items', ?)")->execute([json_encode($new)]);
    echo 'Admin menu: added ' . (count($new) - count($nav)) . " entries\n";
}
