<?php
/**
 * storefront_home_items: what the 2008+ store front home pages show in each
 * slot (promo banner, large capsule / main cluster, small capsules, the four
 * tabs, spotlight, videos, demos, specials), one row per slot in page order.
 *
 *   section  promo | large | small | small_mac | spotlight | special |
 *            tab_new | tab_top | tab_rated | tab_soon | tab_specials |
 *            video | demo | dailydeal
 *   appid / subid   the product (title, price and art come from the
 *                   archived-store tables at render time); both null for a
 *                   promo that links to a sale page (url)
 *   image_path      art for the slot, relative to the CMS root; empty uses
 *                   the product's own capsule of the slot's size
 *   title, content  headline and blurb (cluster capsules, spotlight); for
 *                   list slots the name the archived page printed
 *   price, original_price  the price the archived page printed (original
 *                   only during a sale); empty uses the catalogue price
 *
 * A theme with no rows for a section gets automatic, era-dated picks
 * (cms/storefront_home.php). The seed rows are the selections on the archived
 * 2008, 2009 and 2010 home pages (sql/storefront_home_items.php); the admin
 * page cms/admin/storefront_home.php edits them per theme.
 *
 * Idempotent: the seeded themes' rows are replaced. Included by install.php
 * (expects $pdo); also runnable as: php sql/install_storefront_home.php
 */
if (!isset($pdo)) {
    require_once __DIR__ . '/../cms/db.php';
    $pdo = cms_get_db();
}

$pdo->exec('CREATE TABLE IF NOT EXISTS storefront_home_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    theme VARCHAR(20) NOT NULL,
    section VARCHAR(20) NOT NULL,
    ord INT NOT NULL DEFAULT 0,
    appid INT NULL,
    subid INT NULL,
    image_path VARCHAR(255) NOT NULL DEFAULT \'\',
    title VARCHAR(255) NOT NULL DEFAULT \'\',
    content TEXT NULL,
    url VARCHAR(255) NOT NULL DEFAULT \'\',
    price VARCHAR(32) NOT NULL DEFAULT \'\',
    original_price VARCHAR(32) NOT NULL DEFAULT \'\',
    KEY idx_theme_section (theme, section, ord)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci');
// Tables created before the price columns existed.
$pdo->exec('ALTER TABLE storefront_home_items
    ADD COLUMN IF NOT EXISTS price VARCHAR(32) NOT NULL DEFAULT \'\',
    ADD COLUMN IF NOT EXISTS original_price VARCHAR(32) NOT NULL DEFAULT \'\'');

$homeRows = require __DIR__ . '/storefront_home_items.php';
$homeThemes = array_values(array_unique(array_column($homeRows, 0)));
$del = $pdo->prepare('DELETE FROM storefront_home_items WHERE theme = ?');
foreach ($homeThemes as $t) {
    $del->execute([$t]);
}
$ins = $pdo->prepare('INSERT INTO storefront_home_items
    (theme, section, ord, appid, subid, image_path, title, content, url, price, original_price)
    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
foreach ($homeRows as $r) {
    $ins->execute($r);
}
// Home page layout (cms/storefront_home_layout.php): the sections of each
// theme's home page and the tabs of the tabbed ones. A theme without rows
// shows its archived page's sections; the admin copies them here on the
// first change, so existing layouts are left alone.
$pdo->exec('CREATE TABLE IF NOT EXISTS storefront_home_sections (
    id INT AUTO_INCREMENT PRIMARY KEY,
    theme VARCHAR(20) NOT NULL,
    area VARCHAR(8) NOT NULL DEFAULT \'main\',
    ord INT NOT NULL DEFAULT 0,
    type VARCHAR(20) NOT NULL,
    title VARCHAR(255) NOT NULL DEFAULT \'\',
    item_limit INT NOT NULL DEFAULT 0,
    per_page INT NOT NULL DEFAULT 0,
    slot VARCHAR(20) NOT NULL DEFAULT \'\',
    auto_source VARCHAR(20) NOT NULL DEFAULT \'\',
    auto_param VARCHAR(255) NOT NULL DEFAULT \'\',
    content MEDIUMTEXT NULL,
    enabled TINYINT(1) NOT NULL DEFAULT 1,
    KEY idx_theme_area (theme, area, ord)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci');
$pdo->exec('CREATE TABLE IF NOT EXISTS storefront_home_tabs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    section_id INT NOT NULL,
    ord INT NOT NULL DEFAULT 0,
    label VARCHAR(100) NOT NULL DEFAULT \'\',
    icon VARCHAR(8) NOT NULL DEFAULT \'\',
    slot VARCHAR(20) NOT NULL DEFAULT \'\',
    auto_source VARCHAR(20) NOT NULL DEFAULT \'\',
    auto_param VARCHAR(255) NOT NULL DEFAULT \'\',
    item_limit INT NOT NULL DEFAULT 0,
    KEY idx_section (section_id, ord),
    CONSTRAINT fk_sh_tab_section FOREIGN KEY (section_id) REFERENCES storefront_home_sections (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci');

if (PHP_SAPI === 'cli' && realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    echo 'Installed ' . count($homeRows) . ' store front home items for ' . implode(', ', $homeThemes) . "\n";
}
