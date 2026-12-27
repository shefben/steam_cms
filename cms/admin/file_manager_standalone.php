<?php
/**
 * File pickers (js/file-picker.js, js/simple-file-picker.js, js/fancybox-file-picker.js):
 * lists pictures and stores uploads. Used by the store and the content pages.
 */
require_once __DIR__ . '/../admin_files.php';
cms_admin_guard(['manage_store', 'manage_pages'], true, true);
cms_admin_file_api(['list', 'upload']);
