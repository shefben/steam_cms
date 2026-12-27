<?php
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}
require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/../template_engine.php';
require_once __DIR__ . '/../plugin_api.php'; // load plugin system
require_once __DIR__ . '/../cache_manager.php'; // load cache system

try {
    if (!cms_current_admin()) {
        if (isset($_COOKIE['cms_admin_token'])) {
            $uid = cms_validate_admin_token($_COOKIE['cms_admin_token']);
            if ($uid) {
                session_regenerate_id(true);
                $_SESSION['admin_id'] = $uid;
            }
        }
        if (!cms_current_admin()) {
            $ret = urlencode($_SERVER['REQUEST_URI']);
            header("Location: ../login.php?return=$ret");
            exit;
        }
    }
} catch (PDOException $e) {
    cms_database_unavailable(strtolower($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'xmlhttprequest');
}
