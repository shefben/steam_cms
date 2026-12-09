<?php
// One-off utility: re-applies the download_file_versions seed logic from
// sql/install_download_files.php against an already-installed database,
// fixing files that were left implicitly "visible by default" instead of
// being explicitly hidden per theme/version.
// Run once via CLI: php tools/reapply_download_visibility.php
require_once __DIR__ . '/../cms/db.php';

$pdo = cms_get_db();
require __DIR__ . '/../sql/install_download_files.php';

echo "Download file visibility re-applied.\n";
