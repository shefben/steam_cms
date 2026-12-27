<?php
require_once __DIR__ . '/../media_files.php';
cms_admin_guard(['manage_pages']);
require_once 'admin_header.php';
require_once __DIR__ . '/admin_popup.php';
echo cms_admin_popup_assets();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        if (isset($_POST['upload'])) {
            cms_media_upload($_FILES['file'] ?? null);
            $message = 'File uploaded.';
        } elseif (isset($_POST['delete'])) {
            $message = cms_media_delete((int)$_POST['delete']) ? 'File deleted.' : 'The file was already gone. Its entry was removed.';
        } elseif (isset($_POST['remove_entry'])) {
            cms_media_remove_entry((int)$_POST['remove_entry']);
            $message = 'Entry removed. No file was deleted.';
        } else {
            $message = 'Unknown action.';
        }
    } catch (DomainException $e) {
        $message = $e->getMessage();
    } catch (RuntimeException $e) {
        cms_log_php_error('exception', $e->getMessage(), $e->getFile(), $e->getLine());
        $message = 'This did not work. Please try again later.';
    }
    echo '<p role="status">' . htmlspecialchars($message) . '</p>';
}

$rows = cms_get_db()->query('SELECT * FROM media ORDER BY uploaded DESC')->fetchAll(PDO::FETCH_ASSOC);
?>
<!-- One block: the default theme puts the parts of a page side by side. -->
<div style="width:100%">
<h2>Media Library</h2>
<p><button type="button" class="btn btn-primary" id="media-upload">Upload Picture</button></p>
<template id="uploadPopup">
<div class="cms-popup" role="dialog" aria-modal="true" aria-labelledby="uploadTitle">
<div class="cms-popup-box">
<h3 id="uploadTitle">Upload picture</h3>
<form method="post" enctype="multipart/form-data"><?php echo cms_admin_token_field(); ?>
<label>File (<?php echo implode(', ', CMS_ADMIN_UPLOAD_TYPES); ?>, at most 10 MB) <input type="file" name="file" accept="image/jpeg,image/png,image/gif,image/webp" required></label>
<p><button type="submit" name="upload" value="1">Upload</button> <button type="button" class="cms-popup-close">Cancel</button></p>
</form>
</div>
</div>
</template>
<script>
$(function(){
    var popup=adminPopup('uploadPopup');
    $('#media-upload').on('click',popup.open);
});
</script>
<table border="1" cellpadding="2">
<tr><th>File</th><th>Uploaded</th><th>Action</th></tr>
<?php foreach($rows as $r): ?>
<?php $path = (string)$r['filename']; $state = cms_media_entry($path)[0]; ?>
<tr>
<?php if ($state === 'outside'): ?>
<td><?php echo htmlspecialchars($path); ?> <em>(not a file of its own in the media folder)</em></td>
<?php else: ?>
<td><a href="<?php echo htmlspecialchars(cms_base_url() . $path); ?>" target="_blank"><?php echo htmlspecialchars(basename($path)); ?></a><?php echo $state === 'missing' ? ' <em>(file is missing)</em>' : ''; ?></td>
<?php endif; ?>
<td><?php echo htmlspecialchars((string)$r['uploaded']); ?></td>
<td>
<form method="post" style="display:inline"><?php echo cms_admin_token_field(); ?>
<?php if ($state === 'outside'): ?>
<input type="hidden" name="remove_entry" value="<?php echo (int)$r['id']; ?>"><input type="submit" value="Remove only the entry (no file is deleted)">
<?php else: ?>
<input type="hidden" name="delete" value="<?php echo (int)$r['id']; ?>"><input type="submit" value="Delete">
<?php endif; ?>
</form>
</td>
</tr>
<?php endforeach; ?>
</table>
</div>
<?php include 'admin_footer.php'; ?>
