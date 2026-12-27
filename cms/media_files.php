<?php
/**
 * The media library: table media and the files in cms/content/media. The table
 * holds paths, and older rows may hold anything, so a path is only used after
 * cms_media_locate(). A DomainException has a message to show.
 */
require_once __DIR__ . '/admin_files.php';

const CMS_MEDIA_PATH = '/cms/content/media/';

/**
 * Where a path of the table leads: ['inside', file on disk, path as it is stored],
 * ['missing'] for a file of the media folder that is gone, or ['outside'] for
 * everything else. Links are followed: what counts is where the file really is.
 */
function cms_media_locate(mixed $path): array
{
    if (!is_string($path) || !str_starts_with($path, CMS_MEDIA_PATH)) {
        return ['outside'];
    }
    foreach (explode('/', substr($path, strlen(CMS_MEDIA_PATH))) as $name) {
        if (!cms_admin_plain_name($name) || $name[0] === '.') {
            return ['outside'];
        }
    }
    $folder = realpath(CMS_ROOT . rtrim(CMS_MEDIA_PATH, '/'));
    if ($folder === false) {
        return ['missing'];
    }
    $folder .= DIRECTORY_SEPARATOR;
    $file = realpath(CMS_ROOT . $path);
    if ($file === false) {
        $parent = realpath(dirname(CMS_ROOT . $path));
        return [$parent === false || str_starts_with($parent . DIRECTORY_SEPARATOR, $folder) ? 'missing' : 'outside'];
    }
    if (!str_starts_with($file, $folder) || !is_file($file)) {
        return ['outside'];
    }
    return ['inside', $file, CMS_MEDIA_PATH . str_replace(DIRECTORY_SEPARATOR, '/', substr($file, strlen($folder)))];
}

/** Enters a file of the media folder. Returns [id, whether it is new]. */
function cms_media_register(mixed $path): array
{
    $found = cms_media_locate($path);
    if ($found[0] !== 'inside') {
        throw new DomainException('Only files that are in the media folder can be registered.');
    }
    $db = cms_get_db();
    // One at a time, so that a file is not entered twice.
    $lock = $db->quote('cms_media_' . $db->query('SELECT DATABASE()')->fetchColumn());
    if (!$db->query("SELECT GET_LOCK($lock, 10)")->fetchColumn()) {
        throw new RuntimeException('The media library is locked');
    }
    try {
        $stmt = $db->prepare('SELECT id FROM media WHERE filename = ?');
        $stmt->execute([$found[2]]);
        if ($id = (int)$stmt->fetchColumn()) {
            return [$id, false];
        }
        $db->beginTransaction();
        $db->prepare('INSERT INTO media(filename, uploaded) VALUES(?, NOW())')->execute([$found[2]]);
        $id = (int)$db->lastInsertId();
        cms_admin_log('Registered media file: ' . $found[2]);
        $db->commit();
        return [$id, true];
    } finally {
        if ($db->inTransaction()) {
            $db->rollBack();
        }
        $db->query("SELECT RELEASE_LOCK($lock)")->fetchColumn();
    }
}

/**
 * cms_media_locate() for a stored path that is about to be deleted or shown. A path
 * that only gets to a file through a link counts as outside: that file is not its own.
 */
function cms_media_entry(string $path): array
{
    $found = cms_media_locate($path);
    return $found[0] === 'inside' && mb_strtolower($found[2], 'UTF-8') !== mb_strtolower($path, 'UTF-8') ? ['outside'] : $found;
}

/** Stores an uploaded picture and enters it. */
function cms_media_upload(mixed $upload): void
{
    $name = cms_admin_store_picture($upload, CMS_ROOT . rtrim(CMS_MEDIA_PATH, '/'), pathinfo((string)($upload['name'] ?? ''), PATHINFO_FILENAME));
    try {
        cms_media_register(CMS_MEDIA_PATH . $name);
    } catch (Throwable $e) {
        // Without an entry nobody would find it again.
        unlink(CMS_ROOT . CMS_MEDIA_PATH . $name);
        throw $e;
    }
}

function cms_media_stored_path(int $id): string
{
    $stmt = cms_get_db()->prepare('SELECT filename FROM media WHERE id = ?');
    $stmt->execute([$id]);
    $path = $stmt->fetch(PDO::FETCH_NUM);
    if (!$path) {
        throw new DomainException('This entry does not exist any more.');
    }
    return (string)$path[0];
}

/** Deletes the file and its entry; only the entry when the file is gone already. Returns whether there was a file. */
function cms_media_delete(int $id): bool
{
    $path = cms_media_stored_path($id);
    $found = cms_media_entry($path);
    if ($found[0] === 'outside') {
        throw new DomainException('This entry does not lead to a file of its own in the media folder, so nothing was deleted. You can remove only the entry.');
    }
    $deleted = $found[0] === 'inside' && @unlink($found[1]);
    clearstatcache();
    // Somebody else may have deleted it in the same moment.
    if (!$deleted && $found[0] === 'inside' && file_exists($found[1])) {
        throw new RuntimeException("Could not delete the media file $path");
    }
    cms_get_db()->prepare('DELETE FROM media WHERE id = ?')->execute([$id]);
    cms_admin_log(($deleted ? 'Deleted media file: ' : 'Removed the entry of a missing media file: ') . $path);
    return $deleted;
}

/** Removes an entry and leaves the disk alone. */
function cms_media_remove_entry(int $id): void
{
    $path = cms_media_stored_path($id);
    cms_get_db()->prepare('DELETE FROM media WHERE id = ?')->execute([$id]);
    cms_admin_log("Removed media entry, no file deleted: $path");
}
