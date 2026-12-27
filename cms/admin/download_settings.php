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
if (isset($_GET['sysreq'])) {
    $stmt = $db->prepare('SELECT content FROM download_system_requirements WHERE theme=? AND version=?');
    $stmt->execute([$configTheme, (int)$_GET['sysreq']]);
    while (ob_get_level()) ob_end_clean();
    header('Content-Type: application/json');
    exit(json_encode(['content' => (string)$stmt->fetchColumn()], JSON_INVALID_UTF8_SUBSTITUTE));
}
$siteThemes = array_values(array_filter(cms_get_themes(), static fn(string $t): bool => cms_theme_era_rank($t) !== null));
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
    // All ticked, or none, is stored as empty: shown on every theme.
    $catThemes = array_values(array_intersect($siteThemes, (array)($_POST['themes'] ?? [])));
    $catThemes = count($catThemes) === count($siteThemes) || !$catThemes ? null : implode(',', $catThemes);
    if ($name !== '') {
        if ($id > 0) {
            $stmt = $db->prepare('UPDATE download_categories SET name=?,file_size=?,themes=? WHERE id=?');
            $stmt->execute([$name,$size,$catThemes,$id]);
            echo '<p>Category updated.</p>';
        } else {
            $stmt = $db->prepare('INSERT INTO download_categories(name,file_size,themes) VALUES(?,?,?)');
            $stmt->execute([$name,$size,$catThemes]);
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
    $stmt->execute([$configTheme,$ver,$content]);
    echo '<p>System requirements saved.</p>';
}

$verNums = [];
foreach ($versions as $k => $label) {
    if (preg_match('/v(\d+)$/', $k, $m)) {
        $verNums[(int)$m[1]] = $label;
    }
}

$cats = $db->query('SELECT * FROM download_categories ORDER BY id')->fetchAll(PDO::FETCH_ASSOC);
$firstVer = (int)preg_replace('/^.*v(\d+)$/', '$1', $current);
/** The themes of a category as tick boxes in a box that opens. */
$themeBoxes = static function (?string $themes, string $form) use ($siteThemes): string {
    $chosen = (string)$themes === '' ? $siteThemes : explode(',', $themes);
    $html = '<details class="cat-themes"><summary>' . (count($chosen) >= count($siteThemes) ? 'All themes' : htmlspecialchars(implode(', ', $chosen))) . '</summary>';
    foreach ($siteThemes as $t) {
        $html .= '<label><input type="checkbox" form="' . $form . '" name="themes[]" value="' . $t . '"' . (in_array($t, $chosen, true) ? ' checked' : '') . '> ' . $t . '</label>';
    }
    return $html . '</details>';
};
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
<tr><th>ID</th><th>Name</th><th>File Size</th><th>Shown on themes</th><th>Action</th></tr>
<?php foreach (array_merge([['id' => 0, 'name' => '', 'file_size' => '', 'themes' => null]], $cats) as $c): $form = 'cat' . (int)$c['id']; ?>
<tr>
    <td><?php echo (int)$c['id'] ?: 'new'; ?><form method="post" id="<?php echo $form; ?>"><input type="hidden" name="id" value="<?php echo (int)$c['id']; ?>"></form></td>
    <td><input type="text" form="<?php echo $form; ?>" name="name" value="<?php echo htmlspecialchars((string)$c['name']); ?>" aria-label="Name" style="width:100%"></td>
    <td><input type="text" form="<?php echo $form; ?>" name="file_size" value="<?php echo htmlspecialchars((string)$c['file_size']); ?>" aria-label="File size"></td>
    <td><?php echo $themeBoxes($c['themes'] ?? null, $form); ?></td>
    <td style="white-space:nowrap">
        <button type="submit" form="<?php echo $form; ?>" name="save_cat" class="btn btn-small btn-primary"><?php echo $c['id'] ? 'Save' : 'Add'; ?></button>
        <?php if ($c['id']): ?><button type="submit" form="<?php echo $form; ?>" name="delete_cat" class="btn btn-small btn-danger" onclick="return confirm('Delete?');">Delete</button><?php endif; ?>
    </td>
</tr>
<?php endforeach; ?>
</table>

<h3 style="margin-top:20px;">System Requirements</h3>
<form method="post" id="sysreqForm">
<label>Version:
<select name="sys_version" id="sysreqVersion">
<?php foreach ($verNums as $num => $label): ?>
    <option value="<?php echo $num; ?>"<?php echo $num === $firstVer ? ' selected' : ''; ?>><?php echo htmlspecialchars($label); ?></option>
<?php endforeach; ?>
</select>
</label><br>
<div id="sysReqBox" class="wysiwyg" contenteditable="true" style="margin-top:5px;"></div>
<input type="hidden" name="sys_content" id="sysReqInput">
<button type="submit" name="save_sysreq" class="btn btn-primary" style="margin-top:10px;">Save System Requirements</button>
</form>
<script>
$(function () {
    var box = $('#sysReqBox'), save = $('#sysreqForm [type=submit]');
    function load() {
        // Not saved over what is still on its way.
        save.prop('disabled', true);
        $.getJSON('download_settings.php', { sysreq: $('#sysreqVersion').val() }).done(function (answer) { box.html(answer.content); save.prop('disabled', false); })
            .fail(function () { box.text('The system requirements could not be loaded. Please reload the page.'); });
    }
    $('#sysreqVersion').on('change', load);
    $('#sysreqForm').on('submit', function () { $('#sysReqInput').val(box.html()); });
    load();
});
</script>
<style>
.wysiwyg{border:1px solid #ccc;min-height:100px;padding:4px;}
.cat-themes summary{cursor:pointer;max-width:260px}
.cat-themes label{display:inline-block;width:88px;margin:2px 4px 2px 0;white-space:nowrap}
</style>
<?php include 'admin_footer.php'; ?>
