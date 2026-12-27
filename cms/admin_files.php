<?php
/**
 * Pictures on disk for the file pickers of the admin panel. Everything stays
 * below the folders in CMS_ADMIN_FILE_FOLDERS, and only pictures are listed,
 * stored and deleted. A DomainException has a message to show.
 */
require_once __DIR__ . '/admin_guard.php';

const CMS_ADMIN_FILE_FOLDERS = ['images', 'storefront/images', 'themes', 'platform/banner', 'media', 'uploads'];
const CMS_ADMIN_FILE_TYPES = ['jpg', 'jpeg', 'png', 'gif', 'webp', 'svg', 'bmp'];
/** What can be uploaded: type of the picture => extension it gets. No svg, which can hold scripts. */
const CMS_ADMIN_UPLOAD_TYPES = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_GIF => 'gif', IMAGETYPE_WEBP => 'webp'];
const CMS_ADMIN_UPLOAD_BYTES = 10 * 1024 * 1024;

/** Whether a name can only mean itself: not another folder, drive, stream or device. */
function cms_admin_plain_name(string $name): bool
{
    return $name !== '' && mb_check_encoding($name, 'UTF-8') && !preg_match('~[<>:"|?*%/\\\\\x00-\x1f]|[. ]$~', $name)
        && !preg_match('/^(con|prn|aux|nul|com\d|lpt\d)(\.|$)/i', $name);
}

/** [folder on disk, path below the web root] of what a script asked for. */
function cms_admin_folder(mixed $path, bool $create = false): array
{
    $names = is_string($path) ? explode('/', trim(str_replace('\\', '/', $path), '/')) : [];
    $path = implode('/', $names);
    $root = null;
    foreach (CMS_ADMIN_FILE_FOLDERS as $folder) {
        if ($path === $folder || str_starts_with($path, $folder . '/')) {
            $root = $folder;
        }
    }
    if ($root === null || array_filter($names, fn(string $name): bool => !cms_admin_plain_name($name))) {
        throw new DomainException('This folder cannot be used.');
    }
    $disk = CMS_ROOT;
    $rootDisk = null;
    $done = [];
    foreach ($names as $name) {
        $disk .= DIRECTORY_SEPARATOR . $name;
        $done[] = $name;
        if (!is_dir($disk) && (!$create || !mkdir($disk, 0755))) {
            throw new DomainException('Directory not found: ' . $path);
        }
        if (implode('/', $done) === $root) {
            $rootDisk = realpath($disk);
        }
        // A link in between could lead elsewhere.
        if ($rootDisk && !str_starts_with(realpath($disk) . DIRECTORY_SEPARATOR, $rootDisk . DIRECTORY_SEPARATOR)) {
            throw new DomainException('This folder cannot be used.');
        }
    }
    return [realpath($disk), $path];
}

/** Pictures of a folder by name: name, path below the web root, bytes, time, type. */
function cms_admin_list_files(mixed $path): array
{
    [$disk, $path] = cms_admin_folder($path);
    $files = [];
    foreach (scandir($disk) ?: [] as $name) {
        $file = $disk . DIRECTORY_SEPARATOR . $name;
        $type = strtolower(pathinfo($name, PATHINFO_EXTENSION));
        if ($name[0] !== '.' && in_array($type, CMS_ADMIN_FILE_TYPES, true) && is_file($file)) {
            $files[] = ['name' => $name, 'path' => "$path/$name", 'bytes' => (int)filesize($file), 'time' => (int)filemtime($file), 'type' => $type];
        }
    }
    return $files;
}

/** Extension for an uploaded picture. What the file is decides it, not what it is called; anything else is refused. */
function cms_admin_picture_type(mixed $upload): string
{
    if (!is_array($upload) || !is_string($upload['name'] ?? null)) {
        throw new DomainException('No file uploaded');
    }
    if ($upload['error'] === UPLOAD_ERR_INI_SIZE || $upload['size'] > CMS_ADMIN_UPLOAD_BYTES) {
        throw new DomainException('File too large (max 10MB)');
    }
    if ($upload['error'] !== UPLOAD_ERR_OK) {
        throw new DomainException('The file did not arrive. Please try again.');
    }
    $extension = CMS_ADMIN_UPLOAD_TYPES[@getimagesize($upload['tmp_name'])[2] ?? 0] ?? null;
    if ($extension === null || !in_array(strtolower(pathinfo($upload['name'], PATHINFO_EXTENSION)), [$extension, $extension === 'jpg' ? 'jpeg' : $extension], true)) {
        throw new DomainException('Only pictures can be uploaded: ' . implode(', ', CMS_ADMIN_UPLOAD_TYPES));
    }
    return $extension;
}

/**
 * Moves an uploaded file into a folder on disk, under a free name made of $base.
 * The name is taken by creating it, so that two uploads at once cannot get the
 * same one. Returns the name.
 */
function cms_admin_store_upload(array $upload, string $disk, string $base, string $extension): string
{
    if (!is_dir($disk) && !@mkdir($disk, 0755, true) && !is_dir($disk)) {
        throw new RuntimeException("Could not create the folder $disk");
    }
    $name = cms_admin_take_name($disk, $base, $extension);
    if (!move_uploaded_file($upload['tmp_name'], $disk . DIRECTORY_SEPARATOR . $name)) {
        unlink($disk . DIRECTORY_SEPARATOR . $name);
        throw new RuntimeException("Could not store the upload $name in $disk");
    }
    return $name;
}

/** Creates an empty file under a free, plain name made of $base. Returns the name. */
function cms_admin_take_name(string $disk, string $base, string $extension): string
{
    $base = substr(preg_replace('/[^a-zA-Z0-9_-]/', '_', $base), 0, 100);
    $base = cms_admin_plain_name($base) ? $base : 'file' . $base;
    for ($i = 0; ; $i++) {
        $name = $base . ($i ? "_$i" : '') . '.' . $extension;
        $path = $disk . DIRECTORY_SEPARATOR . $name;
        if ($file = @fopen($path, 'x')) {
            fclose($file);
            return $name;
        }
        clearstatcache(true, $path);
        if (!file_exists($path)) {
            throw new RuntimeException("Could not create $name in $disk");
        }
    }
}

/** Stores an uploaded picture in a folder on disk, under a free name made of $base. Returns the name. */
function cms_admin_store_picture(mixed $upload, string $disk, string $base): string
{
    return cms_admin_store_upload($upload, $disk, $base, cms_admin_picture_type($upload));
}

/** Stores an uploaded picture for a file picker. Returns its path below the web root. */
function cms_admin_upload_file(mixed $upload, mixed $path): string
{
    cms_admin_picture_type($upload);   // before a folder is made for it
    [$disk, $path] = cms_admin_folder($path, true);
    $name = cms_admin_store_picture($upload, $disk, pathinfo($upload['name'], PATHINFO_FILENAME));
    cms_admin_log("Uploaded file: $path/$name");
    return "$path/$name";
}

function cms_admin_delete_file(mixed $path): void
{
    $path = is_string($path) ? str_replace('\\', '/', $path) : '';
    $name = basename($path);
    if (!cms_admin_plain_name($name) || !in_array(strtolower(pathinfo($name, PATHINFO_EXTENSION)), CMS_ADMIN_FILE_TYPES, true)) {
        throw new DomainException('This file cannot be deleted.');
    }
    [$disk, $folder] = cms_admin_folder(dirname($path));
    if (!is_file($disk . DIRECTORY_SEPARATOR . $name)) {
        throw new DomainException('File not found');
    }
    if (!unlink($disk . DIRECTORY_SEPARATOR . $name)) {
        throw new RuntimeException("Could not delete $folder/$name");
    }
    cms_admin_log("Deleted file: $folder/$name");
}

function cms_admin_create_folder(mixed $path, mixed $name): void
{
    $name = is_string($name) ? preg_replace('/[^a-zA-Z0-9_-]/', '_', $name) : '';
    if (!cms_admin_plain_name($name)) {
        throw new DomainException('Folder name required');
    }
    [$disk, $path] = cms_admin_folder($path);
    if (file_exists($disk . DIRECTORY_SEPARATOR . $name)) {
        throw new DomainException('Folder already exists');
    }
    cms_admin_folder("$path/$name", true);
    cms_admin_log("Created folder: $path/$name");
}

function cms_admin_file_size(int $bytes): string
{
    return $bytes >= 1048576 ? number_format($bytes / 1048576, 2) . ' MB' : ($bytes >= 1024 ? number_format($bytes / 1024, 2) . ' KB' : $bytes . ' bytes');
}

/** Answers a request of a file picker. $actions: what this file offers, of list, upload, delete and create_folder. */
function cms_admin_file_api(array $actions): never
{
    $action = $_POST['action'] ?? $_GET['action'] ?? '';
    if (!in_array($action, $actions, true)) {
        cms_admin_refuse('Unknown action', true, 400);
    }
    if ($action !== 'list') {
        cms_admin_check_token(true);
    }
    $url = fn(string $path): string => cms_base_url() . '/' . $path;
    try {
        $path = $_POST['path'] ?? ($action === 'list' ? $_GET['path'] ?? 'images' : 'images');
        if ($action === 'list') {
            $files = array_map(fn(array $file): array => ['name' => $file['name'], 'path' => $url($file['path']), 'size' => cms_admin_file_size($file['bytes']),
                'modified' => date('Y-m-d H:i', $file['time']), 'thumbnail' => $url($file['path']), 'type' => $file['type']], cms_admin_list_files($path));
            $answer = ['files' => $files, 'path' => $path, 'total' => count($files)];
        } elseif ($action === 'upload') {
            $file = cms_admin_upload_file($_FILES['file'] ?? null, $path);
            $answer = ['filename' => basename($file), 'path' => $url($file), 'size' => cms_admin_file_size((int)$_FILES['file']['size']), 'message' => 'File uploaded successfully'];
        } elseif ($action === 'delete') {
            cms_admin_delete_file($path);
            $answer = ['message' => 'File deleted successfully'];
        } else {
            cms_admin_create_folder($path, $_POST['name'] ?? '');
            $answer = ['message' => 'Folder created successfully'];
        }
    } catch (DomainException $e) {
        cms_admin_refuse($e->getMessage(), true, 400);
    } catch (RuntimeException $e) {
        cms_log_php_error('exception', $e->getMessage(), $e->getFile(), $e->getLine());
        cms_admin_refuse('This did not work. Please try again later.', true, 500);
    }
    header('Content-Type: application/json');
    echo json_encode(['success' => true] + $answer, JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}
