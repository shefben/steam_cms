<?php
/**
 * Installing a theme from a .zip archive. Themes hold PHP and Twig, so the kinds
 * of files are not limited; where they go is: into the theme's own folder only.
 *
 * The archive is unpacked beside the themes first and moved into place when all of
 * it is good. When anything fails, everything is as before.
 */
require_once __DIR__ . '/admin_files.php';
require_once __DIR__ . '/theme_config.php';

const CMS_THEME_MAX_FILES = 50000;
const CMS_THEME_MAX_BYTES = 1024 * 1024 * 1024;

/** The theme exists already; $theme is its name. */
class CmsThemeExists extends DomainException
{
    public function __construct(public readonly string $theme)
    {
        parent::__construct("The theme \"$theme\" already exists. Nothing was changed.");
    }
}

/**
 * Installs an uploaded archive as the theme it is named after. Returns the name.
 * An existing theme is only replaced when $replace is its name. A DomainException
 * has a message to show.
 */
function cms_install_theme_archive(mixed $upload, string $replace = ''): string
{
    if (!is_array($upload) || !is_string($upload['name'] ?? null)) {
        throw new DomainException('Please choose a .zip file.');
    }
    if ($upload['error'] === UPLOAD_ERR_INI_SIZE) {
        throw new DomainException('The archive is too large (at most ' . ini_get('upload_max_filesize') . ').');
    }
    if ($upload['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($upload['tmp_name'])) {
        throw new DomainException('The file did not arrive. Please try again.');
    }
    if (strtolower(pathinfo($upload['name'], PATHINFO_EXTENSION)) !== 'zip') {
        throw new DomainException('Only .zip files are allowed.');
    }
    $theme = preg_replace('/[^a-zA-Z0-9_-]/', '', pathinfo($upload['name'], PATHINFO_FILENAME));
    if (!cms_admin_plain_name($theme) || strlen($theme) > 50) {
        throw new DomainException('The name of the archive becomes the name of the theme. Please use up to 50 letters, digits, "_" and "-".');
    }
    $target = dirname(__DIR__) . '/themes/' . $theme;
    $replaces = file_exists($target);
    if ($replaces) {
        // As it is written on disk: on Windows "MYTHEME" is "mytheme" too.
        $theme = basename((string)realpath($target));
        if (preg_match('/_(admin|forum)$/i', $theme) || in_array($theme, CMS_NON_THEME_DIRS, true) || !is_dir($target)) {
            throw new DomainException("\"$theme\" is a part of the site and cannot be replaced.");
        }
        if ($replace !== $theme) {
            throw new CmsThemeExists($theme);
        }
        $target = dirname(__DIR__) . '/themes/' . $theme;
    }

    // On the same drive as the themes, so that moving is one step.
    $work = __DIR__ . '/cache/theme_upload_' . bin2hex(random_bytes(8));
    if (!mkdir("$work/new", 0777, true)) {
        throw new RuntimeException("Could not create $work");
    }
    // Puts everything back as it was, once. Also at the end of the request: the
    // theme's own PHP runs when it is set up, and can end the request with exit or
    // with an error that cannot be caught.
    $undo = null;
    $ended = false;
    $clean = function () use (&$undo, &$ended, $work): void {
        if ($ended) {
            return;
        }
        $ended = true;
        try {
            if ($undo) {
                $undo();
            }
        } finally {
            // Still there: the older theme, which could not be moved back. Never deleted.
            if (!is_dir("$work/keep")) {
                cms_remove_folder($work);
            }
        }
    };
    register_shutdown_function(function () use (&$ended, $clean, $theme): void {
        if ($ended) {
            return;
        }
        try {
            $clean();
            cms_log_php_error('error', "The theme $theme ended the request while it was set up, so it was not installed.", __FILE__, __LINE__);
        } catch (Throwable $e) {
            cms_log_php_error('exception', $e->getMessage(), $e->getFile(), $e->getLine());
        }
        echo '<p role="alert">The theme could not be installed, so nothing was changed. The error log says why.</p>';
    });
    try {
        cms_unpack_theme($upload['tmp_name'], "$work/new");
        if (!is_dir("$work/new/assets") || !glob("$work/new/layouts/*.twig") && !glob("$work/new/layout/*.twig")) {
            throw new DomainException('The archive has no templates (layouts/*.twig) or no assets folder.');
        }
        cms_place_theme($theme, $target, $work, $replaces, $undo);
    } finally {
        $clean();
    }
    return $theme;
}

/**
 * Moves the unpacked theme into place and sets it up. $replaces: whether replacing
 * was confirmed. $undo: what to call while it is not finished; null afterwards.
 */
function cms_place_theme(string $theme, string $target, string $work, bool $replaces, ?callable &$undo): void
{
    $db = cms_get_db();
    $rows = [];
    foreach (['themes' => 'name', 'theme_settings' => 'theme'] as $table => $column) {
        $stmt = $db->prepare("SELECT * FROM $table WHERE $column = ?");
        $stmt->execute([$theme]);
        $rows[$table] = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    clearstatcache();
    if (!$replaces && file_exists($target)) {
        // Somebody else made it since: nobody has agreed to replace that one.
        throw new CmsThemeExists($theme);
    }
    $moved = $placed = false;
    $undo = function () use (&$moved, &$placed, $db, $rows, $theme, $target, $work): void {
        if ($placed && !@rename($target, "$work/failed")) {
            // After an error that cannot be caught PHP still has the file with the error
            // open, and Windows then moves no folder around it. Files it does move.
            $files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($target, FilesystemIterator::SKIP_DOTS));
            foreach (iterator_to_array($files, false) as $i => $file) {
                if (strtolower($file->getExtension()) === 'php') {
                    // Not into $work, which could not be deleted before the file is closed.
                    $open = dirname($work) . '/theme_open_' . substr(basename($work), -16) . "_$i";
                    @rename($file->getPathname(), $open) && @unlink($open);
                }
            }
            unset($files);
            @rename($target, "$work/failed") || cms_remove_folder($target);
        }
        for ($try = 0; $moved && !@rename("$work/old", $target); $try++) {
            if ($try === 10) {
                @rename("$work/old", "$work/keep");
                throw new RuntimeException("The older theme $theme could not be moved back; it is in $work/keep.");
            }
            usleep(200000);
        }
        cms_forget_compiled($target);
        foreach (['themes' => 'name', 'theme_settings' => 'theme'] as $table => $column) {
            $db->prepare("DELETE FROM $table WHERE $column = ?")->execute([$theme]);
            foreach ($rows[$table] as $row) {
                $db->prepare("INSERT INTO $table (`" . implode('`, `', array_keys($row)) . '`) VALUES (' . implode(', ', array_fill(0, count($row), '?')) . ')')->execute(array_values($row));
            }
        }
    };
    if ($replaces && !($moved = @rename($target, "$work/old"))) {
        throw new DomainException('The theme is in use at the moment, so it was not replaced. Please try again.');
    }
    if (!($placed = @rename("$work/new", $target))) {
        throw new RuntimeException("Could not move the theme to $target");
    }
    cms_forget_compiled($target);
    cms_install_theme_settings($theme);
    cms_refresh_themes();
    cms_admin_log(($replaces ? 'Replaced theme ' : 'Installed theme ') . $theme);
    $undo = null;
}

/** Makes PHP read the files of a folder anew: it keeps compiled ones by their path, for a while without looking. */
function cms_forget_compiled(string $folder): void
{
    if (!function_exists('opcache_invalidate') || !is_dir($folder)) {
        return;
    }
    foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($folder, FilesystemIterator::SKIP_DOTS)) as $file) {
        if (strtolower($file->getExtension()) === 'php') {
            @opcache_invalidate($file->getPathname(), true);
        }
    }
}

/** Unpacks an archive into an empty folder, file by file; refuses it whole when one entry is not plain. */
function cms_unpack_theme(string $archive, string $folder): void
{
    $zip = new ZipArchive();
    if ($zip->open($archive, ZipArchive::RDONLY) !== true) {
        throw new DomainException('The archive cannot be opened.');
    }
    try {
        $entries = [];
        $bytes = 0;
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $entry = $zip->statIndex($i);
            $path = $entry === false ? null : cms_theme_entry_path($entry['name']);
            $system = $attributes = 0;
            $zip->getExternalAttributesIndex($i, $system, $attributes);
            // The type of file as Unix writes it: none, a file or a folder. No links or devices.
            if ($path === null || !in_array($attributes >> 16 & 0170000, [0, 0100000, 0040000], true)) {
                throw new DomainException('The archive was refused: "' . mb_strimwidth(mb_scrub((string)($entry['name'] ?? ''), 'UTF-8'), 0, 100, '...', 'UTF-8')
                    . '" is a link or does not stay in the folder of the theme.');
            }
            $bytes += $entry['size'];
            $entries[$i] = [$path, str_ends_with(str_replace('\\', '/', $entry['name']), '/'), $entry['size']];
        }
        if (count($entries) > CMS_THEME_MAX_FILES || $bytes > CMS_THEME_MAX_BYTES) {
            throw new DomainException('The archive holds too much for a theme.');
        }
        foreach ($entries as $i => [$path, $is_folder, $size]) {
            $parent = $is_folder ? "$folder/$path" : dirname("$folder/$path");
            if (!is_dir($parent) && !@mkdir($parent, 0777, true)) {
                throw new DomainException("The archive was refused: \"$path\" is in it twice or cannot be stored.");
            }
            if ($is_folder) {
                continue;
            }
            // "x": never over another file, also not one that differs in letter case only.
            $from = $zip->getStream($zip->getNameIndex($i));
            $to = $from ? @fopen("$folder/$path", 'x') : false;
            $written = $to ? stream_copy_to_stream($from, $to, $size + 1) : false;
            if ($to) {
                fclose($to);
            }
            if ($from) {
                fclose($from);
            }
            if ($written !== $size) {
                throw new DomainException("The archive was refused: \"$path\" is damaged, protected or in it twice.");
            }
        }
    } finally {
        $zip->close();
    }
}

/** The path of an entry with "/" between its names, or null when it could mean another place than one in the folder. */
function cms_theme_entry_path(string $name): ?string
{
    // Some programs write "\".
    $path = str_replace('\\', '/', $name);
    $path = str_ends_with($path, '/') ? substr($path, 0, -1) : $path;
    if (strlen($path) > 200 || !mb_check_encoding($path, 'UTF-8')) {
        return null;
    }
    foreach (explode('/', $path) as $part) {
        // An empty name also stands for a path from the root; ":" for a drive or a stream.
        if ($part === '' || preg_match('/[<>:"|?*\x00-\x1f]|[. ]$/', $part) || preg_match('/^(con|prn|aux|nul|com\d|lpt\d)(\.|$)/i', $part)) {
            return null;
        }
    }
    return $path;
}

/** Deletes a folder with everything in it. A link is removed, not what it leads to. */
function cms_remove_folder(string $folder): void
{
    if (is_link($folder)) {
        @rmdir($folder) || @unlink($folder);
        return;
    }
    foreach (is_dir($folder) ? array_diff(scandir($folder), ['.', '..']) : [] as $name) {
        $path = "$folder/$name";
        // rmdir() first: it takes away links to folders and empty ones, and leaves all others.
        if (is_dir($path)) {
            @rmdir($path) || cms_remove_folder($path);
        } else {
            @unlink($path);
        }
    }
    @rmdir($folder);
}
