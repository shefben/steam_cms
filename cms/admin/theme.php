<?php
$upload_msg = '';
require_once 'admin_header.php';
require_once __DIR__ . '/../theme_config.php';
cms_require_permission('manage_settings');
$theme = cms_get_setting('theme','2004');
$show = cms_get_setting('support2003_show','1');
$html = cms_get_setting('support2003_html','<div class="notification"><b>:: REQUIRED UPDATE AVAILABLE</b></div>');
$auto_theme = cms_get_setting('auto_theme','0');
$themes = [];
foreach(glob(dirname(__DIR__,2).'/themes/*', GLOB_ONLYDIR) as $dir){
    $name = basename($dir);
    // Skip admin themes and forum themes
    if(substr($name,-6) == '_admin') continue;
    if(substr($name,-6) == '_forum') continue;
    if($name === '_shared') continue; // era-less layouts, not a theme
    $themes[] = $name;
}
sort($themes);

// Handle AJAX auto_theme toggle request
if(isset($_POST['ajax_auto_theme']) && isset($_SERVER['HTTP_X_REQUESTED_WITH'])){
    header('Content-Type: application/json');
    $response = ['success' => false, 'message' => '', 'enabled' => false];

    $enabled = isset($_POST['auto_theme']) && $_POST['auto_theme'] === '1';
    $response['theme'] = $theme;
    if($enabled){
        // Switch to the theme for the blob date STMServer last wrote (CDRDATE)
        $blob_theme = cms_theme_for_cdr_date(cms_get_setting('CDRDATE',''));
        if($blob_theme === null || !in_array($blob_theme, $themes)){
            $response['message'] = 'No usable STMServer blob date (CDRDATE) found. Start STMServer with the CMS enabled first.';
            echo json_encode($response);
            exit;
        }
        cms_set_setting('theme', $blob_theme);
        require_once __DIR__.'/../update_htaccess.php';
        cms_update_htaccess();
        $response['theme'] = $blob_theme;
    }
    cms_set_setting('auto_theme', $enabled ? '1' : '0');
    require_once __DIR__.'/../cache_manager.php';
    cms_clear_all_caches();
    $response['success'] = true;
    $response['enabled'] = $enabled;
    $response['message'] = $enabled ? 'Theme and storefront now follow the STMServer blob date: '.$response['theme'] : 'Theme selection is manual again';

    echo json_encode($response);
    exit;
}

// Holiday (snow) style - see cms/holiday.php
require_once __DIR__ . '/../holiday.php';
if(isset($_POST['ajax_holiday']) && isset($_SERVER['HTTP_X_REQUESTED_WITH'])){
    header('Content-Type: application/json');
    $mode  = $_POST['holiday_mode'] ?? 'off';
    $src   = $_POST['holiday_date_source'] ?? 'server';
    $start = cms_holiday_parse_md((string)($_POST['holiday_start'] ?? ''));
    $end   = cms_holiday_parse_md((string)($_POST['holiday_end'] ?? ''));
    if(!in_array($mode, ['off','on','auto'], true) || !in_array($src, ['server','blob'], true)){
        echo json_encode(['success' => false, 'message' => 'Invalid holiday setting.']);
        exit;
    }
    if($start === null || $end === null){
        echo json_encode(['success' => false, 'message' => 'Enter the window as MM-DD, for example 12-15 and 01-05.']);
        exit;
    }
    cms_set_setting('holiday_mode', $mode);
    cms_set_setting('holiday_start', $start);
    cms_set_setting('holiday_end', $end);
    cms_set_setting('holiday_date_source', $src);
    cms_set_setting('holiday_snow', ($_POST['holiday_snow'] ?? '0') === '1' ? '1' : '0');
    // The style is added after the template cache; only whole cached pages hold it.
    require_once __DIR__ . '/../full_page_cache.php';
    cms_clear_fullpage_cache();
    cms_admin_log('Updated holiday style settings');

    $active = cms_holiday_enabled();
    echo json_encode([
        'success' => true,
        'active'  => $active,
        'start'   => $start,
        'end'     => $end,
        'message' => 'Holiday style saved - currently ' . ($active ? 'showing' : 'not showing') . '.',
    ]);
    exit;
}
$holiday = cms_holiday_settings();
$holiday_themes = cms_holiday_supported_themes();
$holiday_active = cms_holiday_enabled($holiday);
$holiday_blob = cms_holiday_blob_date();

// Handle AJAX save request
if(isset($_POST['ajax_save']) && isset($_SERVER['HTTP_X_REQUESTED_WITH'])){
    header('Content-Type: application/json');
    $response = ['success' => false, 'message' => ''];

    // While the blob date picks the theme the radios are disabled; keep the current theme
    if($auto_theme === '1'){
        $_POST['theme'] = $theme;
    }
    if(isset($_POST['theme'])){
        $newTheme = trim($_POST['theme']);
        if(in_array($newTheme, $themes)){
            cms_set_setting('theme', $newTheme);
            if($newTheme === '2003_v1'){
                $showVal = isset($_POST['support2003_show']) ? '1' : '0';
                $htmlVal = $_POST['support2003_html'] ?? '';
                cms_set_setting('support2003_show', $showVal);
                cms_set_setting('support2003_html', $htmlVal);
            }
            cms_save_theme_settings($newTheme, $_POST);
            require_once __DIR__.'/../update_htaccess.php';
            cms_update_htaccess();
            require_once __DIR__.'/../cache_manager.php';
            cms_clear_all_caches();
            $response['success'] = true;
            $response['message'] = 'Theme saved successfully!';
        } else {
            $response['message'] = 'Invalid theme selected.';
        }
    } else {
        $response['message'] = 'No theme selected.';
    }

    echo json_encode($response);
    exit;
}

if(isset($_POST['upload']) && isset($_FILES['theme_zip']) && is_uploaded_file($_FILES['theme_zip']['tmp_name'])){
    $file = $_FILES['theme_zip'];
    if(strtolower(pathinfo($file['name'], PATHINFO_EXTENSION)) !== 'zip'){
        $upload_msg = '<p class="error">Only .zip files are allowed.</p>';
    }else{
        $base = pathinfo($file['name'], PATHINFO_FILENAME);
        $name = preg_replace('/[^a-zA-Z0-9_-]/','', $base);
        if($name === ''){
            $upload_msg = '<p class="error">Invalid file name.</p>';
        }else{
            $dest = dirname(__DIR__,2).'/themes/'.$name;
            if(is_dir($dest)){
                $upload_msg = '<p class="error">Theme already exists.</p>';
            }else{
                mkdir($dest, 0777, true);
                $zip = new ZipArchive();
                if($zip->open($file['tmp_name']) === true){
                    $zip->extractTo($dest);
                    $zip->close();
                    $valid = false;
                    foreach (['layouts', 'layout'] as $dir) {
                        if (is_dir($dest.'/' . $dir) && glob($dest.'/' . $dir . '/*.twig')) {
                            $valid = true;
                            break;
                        }
                    }
                    $valid = $valid && is_dir($dest.'/assets');
                    if($valid){
                        cms_install_theme_settings($name);
                        cms_refresh_themes();
                        $themes = cms_get_themes();
                        $upload_msg = '<p>Theme uploaded successfully.</p>';
                    }else{
                        $iter = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dest, FilesystemIterator::SKIP_DOTS), RecursiveIteratorIterator::CHILD_FIRST);
                        foreach($iter as $f){
                            if($f->isDir()) rmdir($f->getPathname());
                            else unlink($f->getPathname());
                        }
                        rmdir($dest);
                        $upload_msg = '<p class="error">Archive missing templates or assets.</p>';
                    }
                }else{
                    rmdir($dest);
                    $upload_msg = '<p class="error">Could not open archive.</p>';
                }
            }
        }
    }
}
?>
<style>
#theme-save-message {
    display: none;
    background: #155724;
    color: #fff;
    padding: 12px 20px;
    border-radius: 4px;
    margin-bottom: 20px;
    font-weight: bold;
}
#theme-save-message.show {
    display: block;
}
.auto-theme-checkbox-label {
    margin-bottom: 10px;
    display: inline-flex;
    align-items: center;
    cursor: pointer;
    font-size: 1em;
}
.auto-theme-checkbox-label input[type="checkbox"] {
    margin-right: 8px;
    transform: scale(1.2);
    cursor: pointer;
}
.theme-table {
    width: 100%;
    border-collapse: collapse;
    margin-bottom: 20px;
}
.theme-table th, .theme-table td {
    padding: 10px 15px;
    text-align: left;
    border-bottom: 1px solid #ddd;
}
.theme-table th {
    background: #f5f5f5;
    font-weight: bold;
}
.theme-table tr:hover {
    background: #fafafa;
}
.theme-table input[type="radio"] {
    cursor: pointer;
    transform: scale(1.2);
}
.theme-table .theme-name {
    font-size: 1.1em;
}
</style>

<h2>Theme Configuration</h2>
<p class="page-description" style="color:#666;margin-bottom:15px;">Configure the active site theme.</p>

<div id="theme-save-message"></div>

<?php echo $upload_msg; ?>

<form method="post" enctype="multipart/form-data" style="margin-bottom: 30px;">
    Upload theme (.zip): <input type="file" name="theme_zip" accept=".zip" required>
    <input type="submit" name="upload" value="Upload">
</form>

<h3>Available Themes</h3>
<label class="auto-theme-checkbox-label">
    <input type="checkbox" id="auto-theme-checkbox" <?php echo $auto_theme === '1' ? 'checked' : ''; ?>>
    utilize current stmserver blob date to determine theme and storefront contents
</label>
<form id="theme-form">
    <table class="theme-table data-table">
        <thead>
            <tr>
                <th style="width: 80px;">Enabled</th>
                <th>Theme Title</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach($themes as $t): ?>
            <tr>
                <td>
                    <input type="radio" name="theme" value="<?php echo htmlspecialchars($t); ?>" <?php echo $t === $theme ? 'checked' : ''; ?> <?php echo $auto_theme === '1' ? 'disabled' : ''; ?>>
                </td>
                <td class="theme-name"><?php echo htmlspecialchars($t); ?></td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>

    <div id="support-options" style="display: <?php echo $theme === '2003_v1' ? 'block' : 'none'; ?>;">
        <h3>2003 Support Notification</h3>
        <label><input type="checkbox" name="support2003_show" value="1" <?php echo $show === '1' ? 'checked' : ''; ?>> Show notification</label><br><br>
        <textarea name="support2003_html" style="width:100%;height:200px;"><?php echo htmlspecialchars($html); ?></textarea><br><br>
    </div>

    <button type="button" id="save-theme-btn" class="btn btn-primary">Save</button>
</form>

<h3 id="holiday-style">Holiday / Snow Style</h3>
<p class="page-description" style="color:#666;margin-bottom:10px;">
    The December look of the period site, added on top of the active theme:
    icicles under the news column (2007), the night-blue Holiday Sale frame
    (2008, 2009) and the Holiday Sale backdrop (2010), with optional falling snow.
    Themes with a holiday style:
    <strong><?php echo $holiday_themes ? htmlspecialchars(implode(', ', $holiday_themes)) : 'none'; ?></strong>.
    <?php if (!in_array($theme, $holiday_themes, true)): ?>
        <br><span style="color:#b00">The active theme (<?php echo htmlspecialchars($theme); ?>) has none, so this has no effect until one of those is active.</span>
    <?php endif; ?>
</p>
<form id="holiday-form">
    <table class="theme-table data-table">
        <tbody>
            <tr>
                <th style="width:200px;">Mode</th>
                <td>
                    <label><input type="radio" name="holiday_mode" value="off" <?php echo $holiday['mode'] === 'off' ? 'checked' : ''; ?>> Off</label>&nbsp;&nbsp;
                    <label><input type="radio" name="holiday_mode" value="on" <?php echo $holiday['mode'] === 'on' ? 'checked' : ''; ?>> Always on</label>&nbsp;&nbsp;
                    <label><input type="radio" name="holiday_mode" value="auto" <?php echo $holiday['mode'] === 'auto' ? 'checked' : ''; ?>> Automatic (date window)</label>
                </td>
            </tr>
            <tr class="holiday-auto-row">
                <th>Window (MM-DD)</th>
                <td>
                    from <input type="text" name="holiday_start" value="<?php echo htmlspecialchars($holiday['start']); ?>" size="5" maxlength="5" placeholder="12-15" title="First day, MM-DD">
                    to <input type="text" name="holiday_end" value="<?php echo htmlspecialchars($holiday['end']); ?>" size="5" maxlength="5" placeholder="01-05" title="Last day, MM-DD; may be in the next year">
                    <small style="color:#666">inclusive; a window that ends before it starts runs over the new year</small>
                </td>
            </tr>
            <tr class="holiday-auto-row">
                <th>Date to test</th>
                <td>
                    <label><input type="radio" name="holiday_date_source" value="server" <?php echo $holiday['date_source'] === 'server' ? 'checked' : ''; ?>> Server date (today)</label>&nbsp;&nbsp;
                    <label><input type="radio" name="holiday_date_source" value="blob" <?php echo $holiday['date_source'] === 'blob' ? 'checked' : ''; ?>> STMServer blob date</label>
                    <small style="color:#666"><?php echo $holiday_blob
                        ? '(blob date ' . htmlspecialchars($holiday_blob->format('Y-m-d')) . ')'
                        : '(no blob date yet - falls back to the server date)'; ?></small>
                </td>
            </tr>
            <tr>
                <th>Falling snow</th>
                <td><label><input type="checkbox" name="holiday_snow" value="1" <?php echo $holiday['snow'] ? 'checked' : ''; ?>> Add falling snow over the page</label></td>
            </tr>
            <tr>
                <th>Status</th>
                <td id="holiday-status"><?php echo $holiday_active ? 'Showing now' : 'Not showing now'; ?></td>
            </tr>
        </tbody>
    </table>
    <button type="button" id="save-holiday-btn" class="btn btn-primary">Save Holiday Style</button>
    <small style="color:#666;margin-left:10px;">Preview any page with <code>?holiday=1</code> (or <code>?holiday=0</code>) without saving.</small>
</form>
<script>
document.addEventListener('DOMContentLoaded', function() {
    var form = document.getElementById('holiday-form');
    var messageDiv = document.getElementById('theme-save-message');
    var status = document.getElementById('holiday-status');

    function syncAutoRows() {
        var mode = form.querySelector('input[name="holiday_mode"]:checked');
        var auto = mode && mode.value === 'auto';
        form.querySelectorAll('.holiday-auto-row').forEach(function(row) {
            row.style.opacity = auto ? '1' : '0.5';
            row.querySelectorAll('input').forEach(function(inp) { inp.disabled = !auto; });
        });
    }
    form.querySelectorAll('input[name="holiday_mode"]').forEach(function(radio) {
        radio.addEventListener('change', syncAutoRows);
    });
    syncAutoRows();

    function flash(text, ok) {
        messageDiv.textContent = text;
        messageDiv.style.background = ok ? '#155724' : '#dc3545';
        messageDiv.className = 'show';
        messageDiv.scrollIntoView({block: 'nearest'});
        if (ok) { setTimeout(function() { messageDiv.className = ''; }, 5000); }
    }

    document.getElementById('save-holiday-btn').addEventListener('click', function() {
        // Disabled inputs are left out of FormData; send the window anyway.
        form.querySelectorAll('input').forEach(function(inp) { inp.disabled = false; });
        var formData = new FormData(form);
        syncAutoRows();
        formData.append('ajax_holiday', '1');
        if (!formData.has('holiday_snow')) { formData.append('holiday_snow', '0'); }

        fetch('theme.php', {
            method: 'POST',
            body: formData,
            headers: {'X-Requested-With': 'XMLHttpRequest'}
        })
        .then(function(response) { return response.json(); })
        .then(function(data) {
            if (data.success) {
                form.querySelector('input[name="holiday_start"]').value = data.start;
                form.querySelector('input[name="holiday_end"]').value = data.end;
                status.textContent = data.active ? 'Showing now' : 'Not showing now';
            }
            flash(data.message || 'Failed to save the holiday style.', !!data.success);
        })
        .catch(function() {
            flash('An error occurred while saving.', false);
        });
    });
});
</script>

<script>
document.addEventListener('DOMContentLoaded', function() {
    var form = document.getElementById('theme-form');
    var saveBtn = document.getElementById('save-theme-btn');
    var messageDiv = document.getElementById('theme-save-message');
    var supportOptions = document.getElementById('support-options');
    var autoThemeCheckbox = document.getElementById('auto-theme-checkbox');

    // Disable the theme choices while the blob date picks the theme
    function setThemeChoicesDisabled(disabled) {
        form.querySelectorAll('input[name="theme"]').forEach(function(radio) {
            radio.disabled = disabled;
        });
    }

    // Auto-theme checkbox change handler
    autoThemeCheckbox.addEventListener('change', function() {
        setThemeChoicesDisabled(this.checked);
        var formData = new FormData();
        formData.append('ajax_auto_theme', '1');
        formData.append('auto_theme', this.checked ? '1' : '0');

        fetch('theme.php', {
            method: 'POST',
            body: formData,
            headers: {
                'X-Requested-With': 'XMLHttpRequest'
            }
        })
        .then(function(response) {
            return response.json();
        })
        .then(function(data) {
            if (data.success) {
                // Tick the theme the server picked from the blob date
                var picked = form.querySelector('input[name="theme"][value="' + data.theme + '"]');
                if (picked) {
                    picked.checked = true;
                    if (supportOptions) {
                        supportOptions.style.display = data.theme === '2003_v1' ? 'block' : 'none';
                    }
                }

                // Show success message briefly
                messageDiv.textContent = data.message;
                messageDiv.style.background = '#155724';
                messageDiv.className = 'show';
                setTimeout(function() {
                    messageDiv.className = '';
                }, 3000);
            } else {
                // Revert checkbox on failure
                autoThemeCheckbox.checked = !autoThemeCheckbox.checked;
                setThemeChoicesDisabled(autoThemeCheckbox.checked);
                messageDiv.textContent = data.message || 'Failed to save auto-theme setting.';
                messageDiv.style.background = '#dc3545';
                messageDiv.className = 'show';
            }
        })
        .catch(function(error) {
            // Revert checkbox on error
            autoThemeCheckbox.checked = !autoThemeCheckbox.checked;
            setThemeChoicesDisabled(autoThemeCheckbox.checked);
            messageDiv.textContent = 'An error occurred while saving.';
            messageDiv.style.background = '#dc3545';
            messageDiv.className = 'show';
        });
    });

    // Show/hide 2003 support options based on selected theme
    form.querySelectorAll('input[name="theme"]').forEach(function(radio) {
        radio.addEventListener('change', function() {
            if (supportOptions) {
                supportOptions.style.display = this.value === '2003_v1' ? 'block' : 'none';
            }
        });
    });

    // Save button click handler
    saveBtn.addEventListener('click', function() {
        var formData = new FormData(form);
        formData.append('ajax_save', '1');

        // Handle unchecked checkbox
        var checkbox = form.querySelector('input[name="support2003_show"]');
        if (checkbox && !checkbox.checked) {
            formData.set('support2003_show', '0');
        }

        fetch('theme.php', {
            method: 'POST',
            body: formData,
            headers: {
                'X-Requested-With': 'XMLHttpRequest'
            }
        })
        .then(function(response) {
            return response.json();
        })
        .then(function(data) {
            messageDiv.textContent = data.message;
            messageDiv.className = data.success ? 'show' : 'show error';
            if (!data.success) {
                messageDiv.style.background = '#dc3545';
            } else {
                messageDiv.style.background = '#155724';
            }

            // Auto-hide message after 5 seconds
            setTimeout(function() {
                messageDiv.className = '';
            }, 5000);
        })
        .catch(function(error) {
            messageDiv.textContent = 'An error occurred while saving.';
            messageDiv.style.background = '#dc3545';
            messageDiv.className = 'show';
        });
    });
});
</script>

<p><a href="index.php">Back</a></p>
<?php include 'admin_footer.php'; ?>
