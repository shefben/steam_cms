<?php
/**
 * Admin menu entries for pages that had no sidebar link.
 *
 * install.php runs cms_admin_nav_add_missing() over its default menu before
 * saving it. For an existing install run:  php sql/install_admin_nav_links.php
 * Idempotent: an entry is only added when its file is not in the menu yet.
 */

require_once __DIR__ . '/../cms/community_pages.php';

const CMS_ADMIN_NAV_LINKS = [
    // [item, insert after this file (else at the end of the parent's children)]
    [['file' => 'cafe_accounts.php', 'label' => 'Cafe Accounts', 'visible' => 1, 'parent' => 'cafe_management', 'icon' => '🏠'], 'cafe_signups.php'],
    [['file' => 'cafe_discounts.php', 'label' => 'Cafe Discount Codes', 'visible' => 1, 'parent' => 'cafe_management', 'icon' => '🏷️'], 'cafe_pricing.php'],
    [['file' => 'cafe_email.php', 'label' => 'Email Cafe Signups', 'visible' => 1, 'parent' => 'cafe_management', 'icon' => '✉️'], 'cafe_representatives.php'],
    [['file' => 'bulk_email.php', 'label' => 'Bulk Email', 'visible' => 1, 'parent' => 'cms_settings', 'icon' => '📧'], 'admin_users.php'],
    [['file' => 'faq_edit.php', 'label' => 'Add FAQ Entry', 'visible' => 1, 'parent' => 'faq_management', 'icon' => '➕'], 'faq_categories.php'],
    [['file' => 'support_2003.php', 'label' => '2003 Support Notification', 'visible' => 1, 'parent' => 'support_faq', 'icon' => '📣'], 'support_page.php'],
    [['file' => 'news_settings.php', 'label' => 'News Settings', 'visible' => 1, 'parent' => 'content_management', 'icon' => '📰'], 'scheduled_content.php'],
    [['file' => 'localization.php', 'label' => 'Localization', 'visible' => 1, 'parent' => 'cms_settings', 'icon' => '🌐'], 'header_footer.php'],
    [['file' => 'performance.php', 'label' => 'Performance', 'visible' => 1, 'parent' => 'cms_settings', 'icon' => '⚡'], 'redirects.php'],
    [['file' => 'storefront.php', 'label' => 'Featured Items', 'visible' => 1, 'parent' => 'storefront_management', 'icon' => '⭐'], 'storefront_main.php'],
    [['file' => 'tabbed_capsule_management.php', 'label' => 'Tabbed Capsule Management', 'visible' => 1, 'parent' => 'index_management', 'icon' => '🗂️'], 'single_large_capsule.php'],
    [['file' => 'storefront_home.php', 'label' => 'Store Front Home (2008+)', 'visible' => 1, 'parent' => 'index_management', 'icon' => '🏠'], 'capsule_management_2006.php'],
    [['file' => 'wallet_codes.php', 'label' => 'Steam Wallet Codes', 'visible' => 1, 'parent' => 'storefront_management', 'icon' => '💳'], 'storefront.php'],
    [['file' => '../../forum/admincp/index.php', 'label' => 'Forum Admin Panel', 'visible' => 1, 'parent' => '', 'icon' => '💬'], 'tournaments.php'],
];

/** CMS_ADMIN_NAV_LINKS and the community's pages, which the menu hides until they can be used. */
function cms_admin_nav_links(): array
{
    $links = CMS_ADMIN_NAV_LINKS;
    $links[] = [['file' => CMS_COMMUNITY_MENU, 'label' => 'Community', 'visible' => 1, 'parent' => '', 'icon' => '🌍'], '../../forum/admincp/index.php'];
    $after = CMS_COMMUNITY_MENU;
    foreach (CMS_COMMUNITY_PAGES as $file => [$label, $icon]) {
        $links[] = [['file' => $file, 'label' => $label, 'visible' => 1, 'parent' => CMS_COMMUNITY_MENU, 'icon' => $icon], $after];
        $after = $file;
    }
    return $links;
}

/** Changes to menus saved by older versions: no Media, no "Storefront" inside Storefront Management, bulk mail in the settings. */
function cms_admin_nav_update(array $nav): array
{
    $new = [];
    foreach ($nav as $item) {
        $file = $item['file'] ?? '';
        if ($file === 'media.php' || $file === 'storefront' || ($file === 'bulk_email.php' && ($item['parent'] ?? '') === 'cafe_management')) {
            continue;
        }
        if (($item['parent'] ?? '') === 'storefront') {
            $item['parent'] = 'storefront_management';
        }
        $new[] = $item;
    }
    return $new;
}

function cms_admin_nav_add_missing(array $nav): array
{
    $nav = cms_admin_nav_update($nav);
    foreach (cms_admin_nav_links() as [$item, $after]) {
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
    $kept = cms_admin_nav_update($nav);
    $pdo->prepare("REPLACE INTO settings (`key`, value) VALUES ('nav_items', ?)")->execute([json_encode($new)]);
    echo 'Admin menu: added ' . (count($new) - count($kept)) . ', removed ' . (count($nav) - count($kept)) . " entries\n";
}
