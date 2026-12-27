<?php
/**
 * Column admin_users.steam_account_id: the Steam account of an administrator of
 * the CMS, for what needs one in the community (owning an official group).
 *
 * install.php creates it with the table. For an existing install run:
 *   php sql/install_admin_steam_account.php
 * Only adds, and may be run again.
 */
if (!isset($pdo) || !($pdo instanceof PDO)) {
    if (PHP_SAPI !== 'cli') {
        http_response_code(404);
        exit;
    }
    require_once __DIR__ . '/../cms/db.php';
    $pdo = cms_get_db();
}
$pdo->exec('ALTER TABLE admin_users
    ADD COLUMN IF NOT EXISTS steam_account_id INT NULL DEFAULT NULL,
    ADD UNIQUE KEY IF NOT EXISTS uniq_steam_account (steam_account_id)');
echo "Administrators: Steam account column is there\n";
