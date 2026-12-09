<?php

/**
 * Read-only admin session probe for public pages.
 *
 * Public entry points never call session_start(), so $_SESSION['admin_id'] is
 * empty there even while an administrator is signed in. This opens the
 * session read-only - and only when the browser already sent a session cookie,
 * so anonymous visitors never get a session created for them - and reports the
 * signed-in admin id. Used by the full-page cache (never cache or serve a
 * cached page to an admin) and by the public renderer (admin header link).
 */
if (!function_exists('cms_request_admin_id')) {
    function cms_request_admin_id(): ?int
    {
        static $resolved = false;
        static $adminId  = null;
        if ($resolved) {
            return $adminId;
        }
        $resolved = true;

        if (session_status() !== PHP_SESSION_ACTIVE) {
            $name = session_name();
            if (empty($_COOKIE[$name]) || headers_sent()) {
                $adminId = isset($_SESSION['admin_id']) ? (int)$_SESSION['admin_id'] : null;
                return $adminId;
            }
            // read_and_close: no session lock held for the page render;
            // empty cache_limiter: don't turn public pages into no-store.
            @session_start(['read_and_close' => true, 'cache_limiter' => '']);
        }

        $adminId = !empty($_SESSION['admin_id']) ? (int)$_SESSION['admin_id'] : null;
        return $adminId;
    }
}
