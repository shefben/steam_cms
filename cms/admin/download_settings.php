<?php
require_once 'admin_header.php';
cms_require_permission('manage_pages');

$theme = cms_get_setting('theme','2004');
$db = cms_get_db();

// Versions come from cms_download_page_context() so this screen, the download
// file manager and getsteamnow.php all agree on which stored rows belong to the
// active theme. The list used to be hard-coded for 2003_v2 and 2004 only, which
// left every other theme with no versions, no radio buttons and no editable
// system requirements - the page simply had nothing on it.
$ctx        = cms_download_page_context($theme);
$configTheme = $ctx['config_theme'];
$versions   = [];
foreach ($ctx['versions'] as $v => $label) {
    $versions[$configTheme . '_' . $v] = $label;
}
$defaultVer = $configTheme . '_' . $ctx['default'];
$settingKey = $ctx['setting_key'];
$current    = $ctx['version_key'];

if (isset($_POST['save_type']) && isset($_POST['download_version'])) {
    $sel = $_POST['download_version'];
    if (isset($versions[$sel])) {
        cms_set_setting($settingKey, $sel);
        $current = $sel;
        echo '<p>Download page type saved.</p>';
    }
}


if (isset($_POST['save_cat'])) {
    $id = (int)($_POST['id'] ?? 0);
    $name = trim($_POST['name'] ?? '');
    $size = trim($_POST['file_size'] ?? '');
    if ($name !== '') {
        if ($id > 0) {
            $stmt = $db->prepare('UPDATE download_categories SET name=?,file_size=? WHERE id=?');
            $stmt->execute([$name,$size,$id]);
            echo '<p>Category updated.</p>';
        } else {
            $stmt = $db->prepare('INSERT INTO download_categories(name,file_size) VALUES(?,?)');
            $stmt->execute([$name,$size]);
            echo '<p>Category added.</p>';
        }
    }
}
if (isset($_POST['delete_cat'])) {
    $id = (int)($_POST['id'] ?? 0);
    $db->prepare('DELETE FROM download_categories WHERE id=?')->execute([$id]);
    echo '<p>Category deleted.</p>';
}
if (isset($_POST['save_sysreq'])) {
    $ver = (int)($_POST['sys_version'] ?? 0);
    $content = $_POST['sys_content'] ?? '';
    $stmt = $db->prepare('REPLACE INTO download_system_requirements(theme,version,content) VALUES(?,?,?)');
    $stmt->execute([$theme,$ver,$content]);
    echo '<p>System requirements saved.</p>';
}

$verNums = [];
foreach ($versions as $k => $label) {
    if (preg_match('/v(\d+)$/', $k, $m)) {
        $verNums[(int)$m[1]] = $label;
    }
}

$cats = $db->query('SELECT * FROM download_categories ORDER BY id')->fetchAll(PDO::FETCH_ASSOC);
$sysReqs = [];
$srStmt = $db->prepare('SELECT version,content FROM download_system_requirements WHERE theme=?');
$srStmt->execute([$theme]);
foreach ($srStmt->fetchAll(PDO::FETCH_ASSOC) as $sr) {
    $sysReqs[(int)$sr['version']] = $sr['content'];
}
reset($verNums);
$firstVer = key($verNums);
?>
<h2>Download/Get Steam Now Management</h2>
<p class="page-description" style="color:#666;margin-bottom:15px;">Configure download page appearance and available client versions.</p>
<form method="post">
<div style="display:flex;gap:20px;">
<?php foreach ($versions as $ver => $label):
    // Thumbnails are named <theme>_dlv<n>.png. Only the 2003_v2 and 2004 sets
    // were ever drawn, so fall back to the label alone rather than a broken
    // image for themes that have none yet.
    $thumb = preg_replace('/_v(\d+)$/', '_dlv$1', $ver);
    $thumbFile = __DIR__ . '/images/downloadpage_thumbnails/' . $thumb . '.png';
    ?>
    <label style="text-align:center;">
        <input type="radio" name="download_version" value="<?php echo $ver; ?>" <?php echo $ver == $current ? 'checked' : ''; ?>><br>
        <?php if (is_file($thumbFile)): ?>
        <img src="images/downloadpage_thumbnails/<?php echo $thumb; ?>.png" alt="<?php echo htmlspecialchars($label); ?>">
        <?php else: ?>
        <span style="display:inline-block;padding:20px 14px;border:1px solid #ccc;background:#f6f6f6;"><?php echo htmlspecialchars($label); ?></span>
        <?php endif; ?>
    </label>
<?php endforeach; ?>
</div>
<button type="submit" name="save_type" class="btn btn-primary" style="margin-top:10px;">Save Download page type</button>
</form>


<h3 style="margin-top:20px;">Download Categories</h3>
<table class="data-table" style="margin-top:10px;">
<tr><th>ID</th><th>Name</th><th>File Size</th><th>Action</th></tr>
<tr>
    <form method="post">
    <td>new</td>
    <td><input type="text" name="name"></td>
    <td><input type="text" name="file_size"></td>
    <td><button type="submit" name="save_cat" class="btn btn-small">Add</button></td>
    </form>
</tr>
<?php foreach ($cats as $c): ?>
<tr>
    <form method="post">
    <td><?php echo $c['id']; ?><input type="hidden" name="id" value="<?php echo $c['id']; ?>"></td>
    <td><input type="text" name="name" value="<?php echo htmlspecialchars($c['name']); ?>"></td>
    <td><input type="text" name="file_size" value="<?php echo htmlspecialchars($c['file_size']); ?>"></td>
    <td>
        <button type="submit" name="save_cat" class="btn btn-small">Save</button>
        <button type="submit" name="delete_cat" class="btn btn-small" onclick="return confirm('Delete?');">Delete</button>
    </td>
    </form>
</tr>
<?php endforeach; ?>
</table>

<h3 style="margin-top:20px;">System Requirements</h3>
<form method="post" id="sysreqForm">
<label>Version:
<select name="sys_version" id="sysreqVersion">
<?php foreach ($verNums as $num => $label): ?>
    <option value="<?php echo $num; ?>"><?php echo $label; ?></option>
<?php endforeach; ?>
</select>
</label><br>
<div id="sysReqBox" class="wysiwyg" contenteditable="true" style="margin-top:5px;">
<?php echo htmlspecialchars($sysReqs[$firstVer] ?? ''); ?>
</div>
<input type="hidden" name="sys_content" id="sysReqInput">
<button type="submit" name="save_sysreq" class="btn btn-primary" style="margin-top:10px;">Save System Requirements</button>
</form>
<script>
var sysReqData = <?php echo json_encode($sysReqs, JSON_HEX_TAG|JSON_HEX_APOS|JSON_HEX_QUOT|JSON_HEX_AMP); ?>;
var box = $('#sysReqBox');
$('#sysreqVersion').on('change', function(){ box.html(sysReqData[$(this).val()] || ''); });
$('#sysreqForm').on('submit', function(){ $('#sysReqInput').val(box.html()); });
</script>
<style>
.wysiwyg{border:1px solid #ccc;min-height:100px;padding:4px;}
</style>
<?php include 'admin_footer.php'; ?>
