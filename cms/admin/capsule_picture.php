<?php
/**
 * The picture of a front page capsule, for the previews of the admin pages: goes on to
 * where the site finds it (cms_resolve_capsule_image()). ?path=2006_v1/380.png
 */
require_once __DIR__ . '/../admin_guard.php';
cms_admin_guard(['manage_store']);
$path = is_string($_GET['path'] ?? null) ? $_GET['path'] : '';
if (!preg_match('~^[\w./ ()-]+\.(png|jpe?g|gif|webp)$~i', $path) || str_contains($path, '..')) {
    http_response_code(404);
    exit;
}
header('Cache-Control: no-cache');
header('Location: ' . rtrim(cms_base_url(), '/') . '/' . str_replace('%2F', '/', rawurlencode(ltrim(cms_resolve_capsule_image($path), '/'))), true, 302);
