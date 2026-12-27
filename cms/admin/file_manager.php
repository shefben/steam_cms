<?php
/** Lists, uploads and deletes pictures and creates folders. Only for administrators with all permissions. */
require_once __DIR__ . '/../admin_files.php';
cms_admin_guard(['admin'], true, true);
cms_admin_file_api(['list', 'upload', 'delete', 'create_folder']);
