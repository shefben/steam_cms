<?php
/** Lists pictures, like file_manager_standalone.php, without uploads. */
require_once __DIR__ . '/../admin_files.php';
cms_admin_guard(['manage_store', 'manage_pages'], true, true);
cms_admin_file_api(['list']);
