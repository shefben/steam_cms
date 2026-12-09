<?php

/**
 * Full-Page Cache Bootstrap
 *
 * Include this as the very first statement of any public-facing entry point,
 * before any output, to serve anonymous visitors straight from the full-page
 * cache instead of re-rendering:
 *
 * ```php
 * <?php
 * require_once __DIR__ . '/public_cache_bootstrap.php';
 * // ... rest of the page
 * ```
 *
 * Only index.php used to do this, so every standalone page (news.php,
 * game_stats.php, downloads.php, support.php, ...) paid a full dynamic render
 * on every single request.
 */

require_once __DIR__ . '/cms/full_page_cache.php';

if (FullPageCache::serve()) {
    exit;
}

FullPageCache::start();
