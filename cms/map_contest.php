<?php
/**
 * Half-Life 2: Deathmatch Map Making Contest (Dec 2004 - Jan 2005): storage
 * and upload checks shared by the public entry form (map_contest.php) and the
 * admin pages (cms/admin/map_contest_*.php).
 *
 * Entry files are kept out of the public web space: cms/private/map_contest/
 * is denied to HTTP by its .htaccess, and files are only ever read back
 * through PHP (the entrant's own screenshot previews, the admin download
 * script). Stored names are random, with a whitelisted extension, so an
 * upload can never become a script.
 *
 *   <storage>/_tmp/<session hash>/   uploads of an entry still being filled in
 *   <storage>/<entry id>/            files of a submitted entry
 * map_contest_entries.map_file etc. hold paths relative to <storage>.
 */
require_once __DIR__ . '/db.php';

const CMS_MC_TYPES = [
    'map'    => ['bsp'],
    'source' => ['zip', 'rar', '7z'],
    'screen' => ['jpg', 'jpeg', 'png', 'gif', 'bmp'],
];
const CMS_MC_MAX_SCREENS = 3;

function cms_mc_storage(): string
{
    $dir = __DIR__ . '/private/map_contest';
    if (!is_dir($dir)) {
        mkdir($dir, 0775, true);
    }
    $guard = dirname($dir) . '/.htaccess';
    if (!is_file($guard)) {
        file_put_contents($guard, "# Private CMS data: never served over HTTP.\n"
            . "<IfModule mod_authz_core.c>\n\tRequire all denied\n</IfModule>\n"
            . "<IfModule !mod_authz_core.c>\n\tOrder allow,deny\n\tDeny from all\n</IfModule>\n");
    }
    return $dir;
}

/** Temp upload folder of the current visitor's unfinished entry. */
function cms_mc_tmp_dir(): string
{
    $dir = cms_mc_storage() . '/_tmp/' . hash('sha256', session_id());
    if (!is_dir($dir)) {
        cms_mc_purge_tmp();
        mkdir($dir, 0775, true);
    }
    return $dir;
}

/** Remove temp upload folders of entries abandoned more than a day ago. */
function cms_mc_purge_tmp(): void
{
    foreach (glob(cms_mc_storage() . '/_tmp/*', GLOB_ONLYDIR) ?: [] as $dir) {
        if (filemtime($dir) < time() - 86400) {
            cms_mc_remove_dir($dir);
        }
    }
}

/**
 * Validate one uploaded file of $kind and move it into $dir under a random
 * name. Returns [stored name, null] or [null, error message].
 */
function cms_mc_store_upload(?array $file, string $kind, string $dir): array
{
    if (!$file || ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return [null, 'No file was uploaded.'];
    }
    if (in_array($file['error'], [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true)) {
        return [null, 'The file is larger than this server accepts (' . ini_get('upload_max_filesize') . ').'];
    }
    if ($file['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name'])) {
        return [null, 'The upload failed, please try again.'];
    }
    $ext = strtolower(pathinfo((string)$file['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, CMS_MC_TYPES[$kind], true)) {
        return [null, 'Only ' . implode(', ', array_map(fn($e) => ".$e", CMS_MC_TYPES[$kind])) . ' files are accepted here.'];
    }
    if ($kind === 'screen' && @getimagesize($file['tmp_name']) === false) {
        return [null, 'That file is not an image.'];
    }
    if ($kind === 'map') {
        $magic = (string)@file_get_contents($file['tmp_name'], false, null, 0, 4);
        if ($magic !== 'VBSP') {
            return [null, 'That file is not a Source engine map (.bsp).'];
        }
    }
    $name = $kind . '_' . bin2hex(random_bytes(8)) . '.' . $ext;
    if (!move_uploaded_file($file['tmp_name'], $dir . '/' . $name)) {
        return [null, 'The upload could not be saved.'];
    }
    return [$name, null];
}

/** Absolute path of a stored entry file, or null if it is not a valid stored path. */
function cms_mc_path(?string $rel): ?string
{
    if (!$rel || !preg_match('~^(?:\d+|_tmp/[0-9a-f]{64})/(?:map|source|screen)_[0-9a-f]{16}\.[a-z0-9]{2,4}$~', $rel)) {
        return null;
    }
    $path = cms_mc_storage() . '/' . $rel;
    return is_file($path) ? $path : null;
}

/** Stream a stored file (images inline, everything else as a download). */
function cms_mc_send(string $path, string $downloadName): void
{
    $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));
    $types = ['jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png', 'gif' => 'image/gif', 'bmp' => 'image/bmp'];
    $image = isset($types[$ext]);
    header('Content-Type: ' . ($types[$ext] ?? 'application/octet-stream'));
    header('Content-Length: ' . filesize($path));
    header('X-Content-Type-Options: nosniff');
    header('Content-Disposition: ' . ($image ? 'inline' : 'attachment') . '; filename="'
        . preg_replace('/[^A-Za-z0-9._-]/', '_', $downloadName) . '"');
    readfile($path);
}

/** Delete a folder of entry files (one entry, or one visitor's temp folder). */
function cms_mc_remove_dir(string $dir): void
{
    if (!is_dir($dir) || strpos(realpath($dir), realpath(cms_mc_storage())) !== 0 || realpath($dir) === realpath(cms_mc_storage())) {
        return;
    }
    foreach (glob($dir . '/*') ?: [] as $f) {
        is_file($f) && unlink($f);
    }
    @rmdir($dir);
}

/** Drop the contest pages from the full-page cache (contest opened/closed). */
function cms_mc_clear_page_cache(): void
{
    if (!function_exists('cms_clear_fullpage_cache')) {
        require_once __DIR__ . '/full_page_cache.php';
    }
    cms_clear_fullpage_cache('~map_contest~i');
}
