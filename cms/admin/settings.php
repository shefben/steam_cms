<?php
require_once __DIR__ . '/../admin_guard.php';
cms_admin_check_size();
// Buffer output so we can safely redirect after saving settings
ob_start();
require_once 'admin_header.php';
cms_require_permission('manage_settings');
$site_title = cms_get_setting('site_title','Steam');
$news_cdr_date_limit = cms_get_setting('news_cdr_date_limit','0');
// STMServer blob date (CDRDATE, written by the emulator on start) driving the
// theme and the storefront; same setting as the Theme page checkbox.
require_once __DIR__ . '/../theme_config.php';
$auto_theme = cms_get_setting('auto_theme','0');
$cdr_date = trim((string)cms_get_setting('CDRDATE',''));
$cdr_theme = $cdr_date !== '' ? cms_theme_for_cdr_date($cdr_date) : null;
if ($cdr_theme !== null && !is_dir(dirname(__DIR__,2) . '/themes/' . $cdr_theme)) {
    $cdr_theme = null;
}
$support_email = cms_get_setting('supportemail','');
$site_address = cms_get_setting('site_address','');
$smtp_host = cms_get_setting('smtp_host','');
$smtp_port = cms_get_setting('smtp_port','');
$smtp_user = cms_get_setting('smtp_user','');
$smtp_pass = cms_get_setting('smtp_pass','');
$root_path = cms_get_setting('root_path','');
$admin_theme = cms_get_setting('admin_theme','default');
$news_year_only = cms_get_setting('news_year_only','1');
$json_nav = cms_get_setting('nav_items', null);
$nav_items = $json_nav ? json_decode($json_nav, true) : [];
$favicon = cms_get_setting('favicon','/favicon.ico');
$themes = [];
foreach(glob(dirname(__DIR__,2).'/themes/*_admin',GLOB_ONLYDIR) as $dir){
    $themes[] = basename($dir,'_admin');
}
if($_SERVER['REQUEST_METHOD'] === 'POST' && !cms_verify_csrf(is_string($_POST['csrf_token'] ?? null) ? $_POST['csrf_token'] : '')){
    ob_end_clean();
    http_response_code(403);
    exit('This page is out of date, so nothing was saved. Please go back and reload it.');
}
if(isset($_POST['reorder']) && isset($_POST['items'])){
    $items = json_decode($_POST['items'], true) ?: [];
    $clean = [];
    foreach($items as $it){
        $clean[] = [
            'file' => trim($it['file'] ?? ''),
            'label' => trim($it['label'] ?? ''),
            'icon' => trim($it['icon'] ?? ''),
            'visible' => !empty($it['visible']) ? 1 : 0,
            'parent' => trim($it['parent'] ?? '')
        ];
    }
    cms_set_setting('nav_items', json_encode($clean));
    $nav_items = $clean;
    if(isset($_SERVER['HTTP_X_REQUESTED_WITH'])){
        ob_end_clean();
        echo 'ok';
    }
    exit;
}
if(isset($_POST['save'])){
    cms_set_setting('site_title',trim($_POST['site_title']));
    cms_set_setting('news_cdr_date_limit', $_POST['news_cdr_date_limit']);
    cms_set_setting('supportemail',trim($_POST['supportemail']));
    if(isset($_POST['site_address'])) cms_set_setting('site_address',rtrim(trim($_POST['site_address']),'/'));
    cms_set_setting('smtp_host',trim($_POST['smtp_host']));
    cms_set_setting('smtp_port',trim($_POST['smtp_port']));
    cms_set_setting('smtp_user',trim($_POST['smtp_user']));
    cms_set_setting('smtp_pass',trim($_POST['smtp_pass']));
    cms_set_setting('root_path',trim($_POST['root_path']));
    cms_set_setting('admin_theme',$_POST['admin_theme']);
    cms_set_setting('news_year_only', $_POST['news_year_only']);
    $auto_error = '';
    $want_auto = ($_POST['auto_theme'] ?? '0') === '1';
    if ($want_auto && $cdr_theme === null) {
        // Nothing to follow yet: leave the theme and storefront on manual.
        $want_auto = false;
        $auto_error = '&blob=missing';
    }
    if ($want_auto !== ($auto_theme === '1') || ($want_auto && cms_get_setting('theme','') !== $cdr_theme)) {
        cms_set_setting('auto_theme', $want_auto ? '1' : '0');
        if ($want_auto) {
            cms_set_setting('theme', $cdr_theme);
            require_once __DIR__ . '/../update_htaccess.php';
            cms_update_htaccess();
        }
        // Storefront lists, game pages and cached pages all depend on it.
        require_once __DIR__ . '/../cache_manager.php';
        cms_clear_all_caches();
    }
    if(isset($_POST['nav_items'])){
        $items = [];
        foreach($_POST['nav_items'] as $it){
            $items[] = [
                'file'=>trim($it['file']),
                'label'=>trim($it['label']),
                'icon'=>trim($it['icon'] ?? ''),
                'visible'=>isset($it['visible'])?1:0,
                'parent'=>trim($it['parent'] ?? '')
            ];
        }
        cms_set_setting('nav_items', json_encode($items));
    }
    // header and footer settings moved to header_footer.php
    $favicon_error = '';
    if(($_FILES['favicon']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE){
        require_once __DIR__ . '/../admin_files.php';
        $upload = $_FILES['favicon'];
        try {
            // An icon file, or one of the pictures that the panel takes elsewhere.
            $is_icon = $upload['error'] === UPLOAD_ERR_OK && is_string($upload['name']) && strtolower(pathinfo($upload['name'], PATHINFO_EXTENSION)) === 'ico'
                && (@getimagesize($upload['tmp_name'])[2] ?? 0) === IMAGETYPE_ICO && $upload['size'] <= CMS_ADMIN_UPLOAD_BYTES;
            $extension = $is_icon ? 'ico' : cms_admin_picture_type($upload);
            cms_set_setting('favicon', '/cms/content/' . cms_admin_store_upload($upload, CMS_ROOT . '/cms/content', 'favicon', $extension));
        } catch (DomainException $e) {
            $favicon_error = '&favicon=refused';
        } catch (RuntimeException $e) {
            cms_log_php_error('exception', $e->getMessage(), $e->getFile(), $e->getLine());
            $favicon_error = '&favicon=failed';
        }
    }
    // header navigation settings moved to header_footer.php
    cms_admin_log('Updated site settings');
    // redirect to avoid mixed-theme output
    ob_end_clean();
    header('Location: settings.php?saved=1' . $auto_error . $favicon_error);
    exit;
}
?>
<?php if(isset($_GET['saved'])) echo '<p>Settings saved.</p>'; ?>
<?php if(isset($_GET['favicon'])) echo '<p role="alert" style="color:#b00">The favicon was not changed: ' . ($_GET['favicon'] === 'refused' ? 'please choose an .ico, .png, .jpg, .gif or .webp picture of at most 10 MB.' : 'the file could not be stored.') . '</p>'; ?>
<?php if(isset($_GET['blob'])) echo '<p style="color:#b00">STMServer has not written a usable blob date (CDRDATE) yet, so the theme and storefront stay on manual. Start STMServer with the CMS enabled first.</p>'; ?>
<h2>Site Settings <?php echo cms_help_icon('settings','site'); ?></h2>
<p class="page-description" style="color:#666;margin-bottom:15px;">Configure general CMS settings.</p>
<form method="post" enctype="multipart/form-data">
<input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(cms_get_csrf_token()); ?>">
Site Title: <input type="text" name="site_title" value="<?php echo htmlspecialchars($site_title); ?>" title="Displayed in browser titles"><br><br>
Use STMServer CDR Date to limit displayed news:
<select name="news_cdr_date_limit" title="When enabled, only news articles up to and including the CDRDATE will be displayed">
    <option value="1" <?php echo $news_cdr_date_limit==='1'?'selected':''; ?>>Enabled</option>
    <option value="0" <?php echo $news_cdr_date_limit==='0'?'selected':''; ?>>Disabled</option>
</select><br><br>
Use STMServer blob date for the website theme and storefront:
<select name="auto_theme" title="When enabled, the theme switches to the one for the emulator's blob date, and the storefront only shows the games, packages and developers that were on the store on that date. STMServer updates it each time it starts.">
    <option value="1" <?php echo $auto_theme==='1'?'selected':''; ?>>Enabled</option>
    <option value="0" <?php echo $auto_theme!=='1'?'selected':''; ?>>Disabled</option>
</select>
<span style="color:#666"><?php echo $cdr_date !== ''
    ? 'Blob date: ' . htmlspecialchars($cdr_date) . ($cdr_theme ? ' (theme ' . htmlspecialchars($cdr_theme) . ')' : ' (no matching theme)')
    : 'No blob date from STMServer yet'; ?></span><br>
<small style="color:#666">Disabled: the theme is chosen on the Theme page and the storefront shows everything up to the end of that theme's era.</small><br><br>
Admin Theme: <select name="admin_theme" title="Color scheme for the admin panel">
<?php foreach($themes as $t): ?>
<option value="<?php echo htmlspecialchars($t); ?>" <?php echo $t==$admin_theme?'selected':''; ?>><?php echo htmlspecialchars($t); ?></option>
<?php endforeach; ?>
</select><br><br>
Only display news for specific year of theme:
<select name="news_year_only">
    <option value="1" <?php echo $news_year_only==='1'?'selected':''; ?>>Yes</option>
    <option value="0" <?php echo $news_year_only==='0'?'selected':''; ?>>No</option>
</select><br><br>
Support Email Address: <input type="text" name="supportemail" value="<?php echo htmlspecialchars($support_email); ?>" title="Email address for user support"><br><br>
Site Address: <input type="text" name="site_address" value="<?php echo htmlspecialchars($site_address); ?>" placeholder="http://www.example.com" title="Address of this website for links in mails, like the one for a forgotten admin password. Empty: the address of the server"><br><br>
SMTP Host: <input type="text" name="smtp_host" value="<?php echo htmlspecialchars($smtp_host); ?>" title="Mail server host"><br>
SMTP Port: <input type="text" name="smtp_port" value="<?php echo htmlspecialchars($smtp_port); ?>" title="Mail server port"><br>
SMTP User: <input type="text" name="smtp_user" value="<?php echo htmlspecialchars($smtp_user); ?>" title="Username for the mail server"><br>
SMTP Password: <input type="password" name="smtp_pass" value="<?php echo htmlspecialchars($smtp_pass); ?>" title="Password for the mail server"><br><br>
Root Path: <input type="text" name="root_path" value="<?php echo htmlspecialchars($root_path); ?>" title="Prefix for all local links"><br><br>
Favicon: <img src="<?php echo htmlspecialchars($favicon); ?>" alt="favicon"> <input type="file" name="favicon" accept=".ico,image/x-icon,image/png,image/jpeg,image/gif,image/webp" title="Upload a custom site favicon"><br><br>
<h3>Sidebar Navigation <?php echo cms_help_icon('settings','sidebar'); ?></h3>
<?php $file_options = array_unique(array_column($nav_items,'file')); ?>
<datalist id="nav-files">
<?php foreach($file_options as $f): ?>
    <option value="<?php echo htmlspecialchars($f); ?>">
<?php endforeach; ?>
</datalist>
<table id="nav-table" class="data-table" cellpadding="2">
<thead>
    <tr><th></th><th>#</th><th>File</th><th>Label</th><th>Icon</th><th>Parent</th><th>Visible</th><th>Remove</th></tr>
</thead>
<tbody id="nav-body">
<?php foreach($nav_items as $idx=>$it): ?>
<tr data-index="<?php echo $idx; ?>">
    <td class="handle">&#9776;</td>
    <td class="order"><?php echo $idx+1; ?></td>
    <td><input type="text" name="nav_items[<?php echo $idx; ?>][file]" value="<?php echo htmlspecialchars($it['file']); ?>" title="Relative admin page path"></td>
    <td><input type="text" name="nav_items[<?php echo $idx; ?>][label]" value="<?php echo htmlspecialchars($it['label']); ?>" title="Display text in the sidebar"></td>
    <td><input type="text" name="nav_items[<?php echo $idx; ?>][icon]" value="<?php echo htmlspecialchars($it['icon'] ?? ''); ?>" style="width:50px" title="Emoji or text icon"></td>
    <td><input type="text" list="nav-files" name="nav_items[<?php echo $idx; ?>][parent]" value="<?php echo htmlspecialchars($it['parent'] ?? ''); ?>" style="width:150px" title="Parent menu file"></td>
    <td><input type="checkbox" name="nav_items[<?php echo $idx; ?>][visible]" <?php echo !empty($it['visible'])?'checked':''; ?> title="Show this link in the sidebar"></td>
    <td><button type="button" class="remove btn btn-small">Remove</button></td>
</tr>
<?php endforeach; ?>
</tbody>
</table>
<button type="button" id="add-nav-item" class="btn btn-primary">Add Link</button><br><br>
<!-- header and footer settings moved to header_footer.php -->
<input type="submit" name="save" value="Save">
</form>
<script>
document.addEventListener('DOMContentLoaded',function(){
    var tbody=document.getElementById('nav-body');
    function renumber(){
        tbody.querySelectorAll('tr').forEach(function(tr,i){
            tr.querySelector('.order').textContent=i+1;
            tr.querySelectorAll('input').forEach(function(inp){
                var m=inp.name.match(/^nav_items\[\d+\]\[(.+)\]/);
                if(m) inp.name='nav_items['+i+']['+m[1]+']';
            });
        });
    }
    function collect(){
        var items=[];
        tbody.querySelectorAll('tr').forEach(function(tr){
            items.push({
                file:tr.querySelector('input[name$="[file]"]').value,
                label:tr.querySelector('input[name$="[label]"]').value,
                icon:tr.querySelector('input[name$="[icon]"]').value,
                parent:tr.querySelector('input[name$="[parent]"]').value,
                visible:tr.querySelector('input[name$="[visible]"]').checked?1:0
            });
        });
        return items;
    }
    function sendOrder(){
        var data=new URLSearchParams();
        data.set('reorder','1');
        data.set('csrf_token',<?php echo json_encode(cms_get_csrf_token()); ?>);
        data.set('items',JSON.stringify(collect()));
        fetch('settings.php',{method:'POST',body:data,headers:{'X-Requested-With':'XMLHttpRequest'}})
            .then(function(res){ if(!res.ok) return res.text().then(function(text){ alert(text); }); });
    }
    new Sortable(tbody,{handle:'.handle',animation:150,onEnd:function(){renumber();sendOrder();}});
    document.getElementById('add-nav-item').addEventListener('click',function(){
        var idx=tbody.querySelectorAll('tr').length;
        var tr=document.createElement('tr');
        tr.innerHTML='<td class="handle">&#9776;</td>'+
                     '<td class="order">'+(idx+1)+'</td>'+
                    '<td><input type="text" name="nav_items['+idx+'][file]" style="width:150px"></td>'+
                    '<td><input type="text" name="nav_items['+idx+'][label]" style="width:150px"></td>'+
                    '<td><input type="text" name="nav_items['+idx+'][icon]" style="width:50px"></td>'+
                    '<td><input type="text" list="nav-files" name="nav_items['+idx+'][parent]" style="width:150px"></td>'+
                    '<td><input type="checkbox" name="nav_items['+idx+'][visible]" checked></td>'+
                    '<td><button type="button" class="remove btn btn-small">Remove</button></td>';
        tbody.appendChild(tr);
        renumber();
        sendOrder();
    });
    tbody.addEventListener('click',function(e){
        if(e.target.classList.contains('remove')){
            e.preventDefault();
            e.target.closest('tr').remove();
            renumber();
            sendOrder();
        }
    });
});
</script>
<p><a href="index.php">Back</a></p>
<?php include 'admin_footer.php'; ?>
<?php ob_end_flush(); ?>
