<?php

declare(strict_types=1);

/**
 * Full-Page Caching for Anonymous Users (Optimization #18)
 *
 * Caches entire HTML output for anonymous (non-logged-in) users
 * Bypasses PHP execution and database queries on cached pages
 *
 * PERFORMANCE IMPACT: 10-50x faster page loads for cached pages
 * Can serve 1000+ requests/sec from cache vs 10-20/sec dynamic
 */

class FullPageCache
{
    private const CACHE_DIR = __DIR__ . '/cache/fullpage';

    /**
     * Default lifetime of a cached page.
     *
     * This used to be 300s, which meant every public URL went cold every five
     * minutes and paid a full dynamic render. Content changes invalidate the
     * cache explicitly (cms_clear_fullpage_cache()), so a long TTL is correct;
     * the `fullpage_cache_ttl` setting overrides it.
     */
    private const DEFAULT_TTL = 21600; // 6 hours
    private const MAX_CACHE_SIZE = 100 * 1024 * 1024; // 100MB

    /**
     * Query parameters that never change the rendered page. Everything else is
     * part of the cache key, so no page can be served the wrong content; these
     * are only stripped so tracking junk and cache-busters cannot shard one
     * page into hundreds of identical entries.
     */
    private const IGNORED_PARAMS = [
        'utm_source', 'utm_medium', 'utm_campaign', 'utm_term', 'utm_content',
        'utm_id', 'utm_name', 'gclid', 'fbclid', 'msclkid', 'dclid', 'yclid',
        'mc_cid', 'mc_eid', 'igshid', 'ref_src', '_ga', '_gl', 'cb', '_',
    ];

    /**
     * Resolve the configured TTL, falling back to the default.
     */
    public static function ttl(): int
    {
        if (function_exists('cms_get_setting')) {
            $configured = (int) cms_get_setting('fullpage_cache_ttl', '0');
            if ($configured > 0) {
                return $configured;
            }
        }
        return self::DEFAULT_TTL;
    }

    /**
     * Check if current request is cacheable
     */
    public static function isCacheable(): bool
    {
        // Don't cache if:
        // 1. User is logged in (check session or auth cookie)
        // 2. Request method is not GET
        // 3. Query string contains certain parameters
        // 4. Request is to admin area

        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET') {
            return false;
        }

        // Never cache a response built for a signed-in visitor.
        // Public pages never start a session, so probe it read-only: a page
        // rendered for an admin carries the admin header link and must not be
        // stored, and an admin must not be served the anonymous copy.
        require_once __DIR__ . '/admin_session_probe.php';
        // steamLogin / shoppingCartGID: the store header shows the account and the cart
        if (!empty($_COOKIE['steamLogin']) || !empty($_COOKIE['shoppingCartGID'])) {
            return false;
        }
        if (isset($_COOKIE['admin_session']) || isset($_COOKIE['cms_admin_token'])
            || cms_request_admin_id() !== null
            || isset($_SESSION['user_id']) || isset($_SESSION['username'])) {
            return false;
        }

        // ?s= is the list of what the visitor owns, kept in the owndata cookie
        // (cms_get_owned_appids()); store pages are marked with it.
        if (!empty($_GET['s']) || !empty($_COOKIE['owndata'])) {
            return false;
        }

        // Check if URL is admin area
        $requestUri = $_SERVER['REQUEST_URI'] ?? '';
        if (!str_starts_with($requestUri, '/') || str_starts_with($requestUri, '//') || parse_url($requestUri) === false) {
            return false;
        }
        if (strpos($requestUri, '/admin/') !== false) {
            return false;
        }

        // Don't cache URLs with certain query parameters
        // Never cache dynamic/mutating/AJAX endpoints, even on GET.
        $skipParams = ['nocache', 'preview', 'debug', 'search', 'ajax', 'action', 'step', 'upload', 'prof'];
        foreach ($skipParams as $param) {
            if (isset($_GET[$param])) {
                return false;
            }
        }

        return true;
    }

    /**
     * Generate cache key for current request
     */
    public static function getCacheKey(): string
    {
        $uri  = $_SERVER['REQUEST_URI'] ?? '/';
        $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
        // The address as it was sent. parse_url() fails for some (///index.php?area=news),
        // which must not get the key of another page.
        [$path, $query] = explode('?', $uri, 2) + ['', ''];

        // Normalize the query string: drop known tracking parameters and sort
        // the rest, so ?a=1&b=2 and ?b=2&a=1 share one entry.
        $params = [];
        parse_str($query, $params);
        $params = array_diff_key($params, array_flip(self::IGNORED_PARAMS));
        ksort($params);

        return md5($host . '|' . $path . '|' . http_build_query($params));
    }

    /**
     * Get cache file path
     */
    private static function getCacheFilePath(string $key): string
    {
        // Use subdirectories to avoid too many files in one directory
        $subdir = substr($key, 0, 2);
        $dir = self::CACHE_DIR . '/' . $subdir;

        if (!is_dir($dir)) {
            mkdir($dir, 0777, true);
        }

        return $dir . '/' . $key . '.html';
    }

    /**
     * Get cache metadata file path
     */
    private static function getMetaFilePath(string $key): string
    {
        $subdir = substr($key, 0, 2);
        return self::CACHE_DIR . '/' . $subdir . '/' . $key . '.meta';
    }

    /**
     * Try to serve from cache
     *
     * @return bool True if served from cache, false if cache miss
     */
    public static function serve(): bool
    {
        if (!self::isCacheable()) {
            return false;
        }

        $key = self::getCacheKey();
        $cacheFile = self::getCacheFilePath($key);
        $metaFile = self::getMetaFilePath($key);

        if (!file_exists($cacheFile) || !file_exists($metaFile)) {
            return false;
        }

        // Check if cache is still valid
        $meta = json_decode(file_get_contents($metaFile), true);
        if (!$meta || $meta['expires'] < time()) {
            // Cache expired
            @unlink($cacheFile);
            @unlink($metaFile);
            return false;
        }

        // Serve from cache
        header('X-Cache: HIT');
        header('X-Cache-Key: ' . $key);
        header('X-Cache-Expires: ' . date('Y-m-d H:i:s', $meta['expires']));

        // Set content type
        header('Content-Type: text/html; charset=UTF-8');

        // Output cached content
        readfile($cacheFile);

        return true;
    }

    /**
     * Start output buffering to capture page content
     */
    public static function start(): void
    {
        if (!self::isCacheable()) {
            return;
        }

        ob_start(function($content) {
            self::save($content);
            return $content;
        });
    }

    /**
     * Save page content to cache
     */
    public static function save(string $content, ?int $ttl = null): void
    {
        if (!self::isCacheable()) {
            return;
        }

        // Pages about one person say so themselves (dormant.php, paypal_webscr.php,
        // the pages behind links in mails, ...).
        foreach (headers_list() as $header) {
            if (preg_match('/^Cache-Control:.*\b(no-store|private)\b/i', $header)) {
                return;
            }
        }

        $ttl = $ttl ?? self::ttl();

        // In auto mode the holiday style switches itself on and off at the
        // window boundaries; a cached page must not carry the old state past
        // them.
        if (function_exists('cms_holiday_seconds_until_change')) {
            $untilChange = cms_holiday_seconds_until_change();
            if ($untilChange !== null) {
                $ttl = min($ttl, $untilChange);
            }
        }

        // A page showing today's date (tournament calendars) is stale at midnight.
        if (!empty($GLOBALS['cms_cache_max_ttl'])) {
            $ttl = min($ttl, (int) $GLOBALS['cms_cache_max_ttl']);
        }

        // Never cache redirects, errors or empty bodies - doing so pins a
        // broken response in place for the whole TTL.
        $status = function_exists('http_response_code') ? (int) http_response_code() : 200;
        if ($status !== 200 || trim($content) === '') {
            return;
        }

        // A PHP fatal raised after output has started still reports HTTP 200,
        // leaving a truncated page. Refuse to cache HTML that never closed, and
        // refuse anything carrying a fatal/uncaught error message.
        if (stripos($content, '<html') !== false && stripos($content, '</html>') === false) {
            return;
        }
        if (preg_match('/\b(Fatal error|Uncaught (Error|Exception|TypeError)|Parse error)\b/i', $content)) {
            return;
        }
        $lastError = error_get_last();
        if ($lastError !== null && in_array($lastError['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR, E_USER_ERROR], true)) {
            return;
        }

        $key = self::getCacheKey();
        $cacheFile = self::getCacheFilePath($key);
        $metaFile = self::getMetaFilePath($key);

        // Save content
        file_put_contents($cacheFile, $content);

        // Save metadata
        $meta = [
            'created' => time(),
            'expires' => time() + $ttl,
            'url' => $_SERVER['REQUEST_URI'] ?? '/',
            'size' => strlen($content),
        ];
        file_put_contents($metaFile, json_encode($meta, JSON_PRETTY_PRINT));

        // Add cache header for debugging
        if (!headers_sent()) {
            header('X-Cache: MISS');
            header('X-Cache-Key: ' . $key);
        }

        // Check cache size and clean if needed
        self::cleanIfNeeded();
    }

    /**
     * Clear all full-page cache
     */
    public static function clear(): int
    {
        $cleared = 0;

        if (!is_dir(self::CACHE_DIR)) {
            return 0;
        }

        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator(self::CACHE_DIR, RecursiveDirectoryIterator::SKIP_DOTS),
            RecursiveIteratorIterator::CHILD_FIRST
        );

        foreach ($iterator as $file) {
            if ($file->isFile()) {
                if (unlink($file->getPathname())) {
                    $cleared++;
                }
            } elseif ($file->isDir()) {
                @rmdir($file->getPathname());
            }
        }

        return $cleared;
    }

    /**
     * Clear cache for specific URL pattern
     */
    public static function clearPattern(string $pattern): int
    {
        $cleared = 0;

        if (!is_dir(self::CACHE_DIR)) {
            return 0;
        }

        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator(self::CACHE_DIR, RecursiveDirectoryIterator::SKIP_DOTS)
        );

        foreach ($iterator as $file) {
            if ($file->getExtension() === 'meta') {
                $meta = json_decode(file_get_contents($file->getPathname()), true);
                if ($meta && isset($meta['url']) && preg_match($pattern, $meta['url'])) {
                    $key = basename($file->getPathname(), '.meta');
                    $cacheFile = self::getCacheFilePath($key);

                    if (file_exists($cacheFile)) {
                        unlink($cacheFile);
                    }
                    unlink($file->getPathname());
                    $cleared++;
                }
            }
        }

        return $cleared;
    }

    /**
     * Clean old cache entries if cache size exceeds limit
     */
    private static function cleanIfNeeded(): void
    {
        // The old guard used a static, which is per-request, so every single
        // cache MISS walked the whole cache directory to total its size. The
        // marker file makes the interval survive across requests.
        $stamp = self::CACHE_DIR . '/.last_gc';
        if (is_file($stamp) && (time() - (int) @filemtime($stamp)) < 600) {
            return;
        }
        if (!is_dir(self::CACHE_DIR)) {
            return;
        }
        @touch($stamp);

        $size = self::getCacheSize();
        if ($size < self::MAX_CACHE_SIZE) {
            return;
        }

        // Remove oldest 20% of cache
        self::cleanOldest(0.2);
    }

    /**
     * Clean oldest cache entries
     */
    private static function cleanOldest(float $fraction = 0.2): int
    {
        if (!is_dir(self::CACHE_DIR)) {
            return 0;
        }

        $files = [];
        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator(self::CACHE_DIR, RecursiveDirectoryIterator::SKIP_DOTS)
        );

        foreach ($iterator as $file) {
            if ($file->getExtension() === 'meta') {
                $files[] = [
                    'path' => $file->getPathname(),
                    'mtime' => $file->getMTime(),
                ];
            }
        }

        // Sort by modification time
        usort($files, fn($a, $b) => $a['mtime'] <=> $b['mtime']);

        // Remove oldest fraction
        $toRemove = (int)ceil(count($files) * $fraction);
        $removed = 0;

        for ($i = 0; $i < $toRemove; $i++) {
            $metaFile = $files[$i]['path'];
            $key = basename($metaFile, '.meta');
            $cacheFile = self::getCacheFilePath($key);

            if (file_exists($cacheFile)) {
                unlink($cacheFile);
            }
            unlink($metaFile);
            $removed++;
        }

        return $removed;
    }

    /**
     * Get total cache size in bytes
     */
    public static function getCacheSize(): int
    {
        if (!is_dir(self::CACHE_DIR)) {
            return 0;
        }

        $size = 0;
        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator(self::CACHE_DIR, RecursiveDirectoryIterator::SKIP_DOTS)
        );

        foreach ($iterator as $file) {
            if ($file->isFile()) {
                $size += $file->getSize();
            }
        }

        return $size;
    }

    /**
     * Get cache statistics
     */
    public static function getStats(): array
    {
        if (!is_dir(self::CACHE_DIR)) {
            return [
                'enabled' => false,
                'total_entries' => 0,
                'total_size' => 0,
                'cache_dir' => self::CACHE_DIR,
            ];
        }

        $entries = 0;
        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator(self::CACHE_DIR, RecursiveDirectoryIterator::SKIP_DOTS)
        );

        foreach ($iterator as $file) {
            if ($file->getExtension() === 'html') {
                $entries++;
            }
        }

        return [
            'enabled' => true,
            'total_entries' => $entries,
            'total_size' => self::getCacheSize(),
            'total_size_mb' => round(self::getCacheSize() / 1024 / 1024, 2),
            'max_size_mb' => round(self::MAX_CACHE_SIZE / 1024 / 1024, 2),
            'cache_dir' => self::CACHE_DIR,
            'default_ttl' => self::DEFAULT_TTL,
        ];
    }
}

/**
 * Helper function to clear full-page cache on content updates
 * Call this in admin save operations
 */
function cms_clear_fullpage_cache(string $pattern = null): int
{
    if ($pattern) {
        return FullPageCache::clearPattern($pattern);
    }
    return FullPageCache::clear();
}
