<?php

declare(strict_types=1);

/**
 * Persistent asset URL manifest.
 *
 * Resolving one themed asset means up to four is_file() probes (theme images,
 * theme storefront images, root images, fallback). On Windows a cold stat is
 * expensive - enumerating a six-file theme directory measured 171ms - and the
 * old caches (CmsRuntimeCache, FilesystemCache) are plain in-memory arrays that
 * die with the request, so every request re-probed the filesystem for every
 * image on the page.
 *
 * This keeps the resolved theme+path => URL mapping in a per-theme JSON file so
 * the probing happens once per theme, not once per request. The manifest is
 * written at shutdown only when something new was resolved.
 *
 * Invalidate with cms_asset_cache_clear() whenever theme files change (admin
 * saves, uploads, theme switches).
 */

final class CmsAssetManifest
{
    /** @var array<string, array<string, string>> theme => key => url */
    private static array $loaded = [];

    /** @var array<string, bool> themes with unsaved additions */
    private static array $dirty = [];

    private static bool $shutdownRegistered = false;

    private static function dir(): string
    {
        return __DIR__ . '/cache/assets';
    }

    private static function file(string $theme): string
    {
        $safe = preg_replace('/[^A-Za-z0-9_.-]/', '_', $theme === '' ? '_default' : $theme);
        return self::dir() . '/' . $safe . '.json';
    }

    private static function load(string $theme): void
    {
        if (isset(self::$loaded[$theme])) {
            return;
        }
        self::$loaded[$theme] = [];
        $file = self::file($theme);
        if (is_file($file)) {
            $decoded = json_decode((string) file_get_contents($file), true);
            if (is_array($decoded)) {
                self::$loaded[$theme] = array_filter($decoded, 'is_string');
            }
        }
        if (!self::$shutdownRegistered) {
            self::$shutdownRegistered = true;
            register_shutdown_function([self::class, 'flush']);
        }
    }

    public static function get(string $theme, string $key): ?string
    {
        self::load($theme);
        return self::$loaded[$theme][$key] ?? null;
    }

    public static function set(string $theme, string $key, string $url): void
    {
        self::load($theme);
        if ((self::$loaded[$theme][$key] ?? null) === $url) {
            return;
        }
        self::$loaded[$theme][$key] = $url;
        self::$dirty[$theme] = true;
    }

    /**
     * Write every theme that gained entries during this request.
     */
    public static function flush(): void
    {
        if (self::$dirty === []) {
            return;
        }
        if (!is_dir(self::dir()) && !@mkdir(self::dir(), 0777, true) && !is_dir(self::dir())) {
            self::$dirty = [];
            return;
        }
        foreach (array_keys(self::$dirty) as $theme) {
            // PHP stores an all-digit array key as an int, so wholly numeric
            // theme names ("2004", "2008", "2009") come back out of the keys
            // as ints and would trip the string parameter under strict_types.
            $theme = (string) $theme;
            $file = self::file($theme);
            $tmp  = $file . '.' . getmypid() . '.tmp';
            if (@file_put_contents($tmp, json_encode(self::$loaded[$theme])) !== false) {
                // Atomic swap so a concurrent reader never sees a half-written file.
                if (!@rename($tmp, $file)) {
                    @unlink($tmp);
                }
            }
        }
        self::$dirty = [];
    }

    public static function clear(?string $theme = null): int
    {
        $cleared = 0;
        if ($theme !== null) {
            self::$loaded[$theme] = [];
            unset(self::$dirty[$theme]);
            if (is_file(self::file($theme)) && @unlink(self::file($theme))) {
                $cleared++;
            }
            return $cleared;
        }

        self::$loaded = [];
        self::$dirty  = [];
        foreach (glob(self::dir() . '/*.json') ?: [] as $f) {
            if (@unlink($f)) {
                $cleared++;
            }
        }
        return $cleared;
    }
}

if (!function_exists('cms_asset_cache_get')) {
    function cms_asset_cache_get(string $theme, string $key): ?string
    {
        return CmsAssetManifest::get($theme, $key);
    }
}

if (!function_exists('cms_asset_cache_set')) {
    function cms_asset_cache_set(string $theme, string $key, string $url): void
    {
        CmsAssetManifest::set($theme, $key, $url);
    }
}

if (!function_exists('cms_asset_cache_clear')) {
    function cms_asset_cache_clear(?string $theme = null): int
    {
        return CmsAssetManifest::clear($theme);
    }
}
