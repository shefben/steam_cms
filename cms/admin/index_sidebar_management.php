<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/admin_auth.php';
require_once __DIR__ . '/../cache_manager.php';
cms_require_permission('manage_store');

$theme       = cms_get_setting('theme', '2006_v1');
$themes_all  = cms_get_themes();
// Only the 2006 / 2007 home pages render these sidebar sections
// (custom_index_sidebar_configurations / sidebar_section); 2008+ sidebars are
// part of the store front home template.
$themes      = array_values(array_filter($themes_all, fn($t) => ($r = cms_theme_era_rank($t)) !== null && $r >= 20060 && $r < 20080));
$csrf_token  = cms_get_csrf_token();
$db          = cms_get_db();

/** The sections as the site shows them, for the preview: pictures get the addresses they have on the site. */
function cms_sidebar_preview(string $theme): string
{
    require_once __DIR__ . '/../template_engine.php';
    return cms_process_all_assets(cms_get_sidebar_sections_html($theme, true), ['THEME_URL' => rtrim(cms_base_url(), '/') . "/themes/$theme"], $theme, rtrim(cms_base_url(), '/'));
}

/** Icon, order and the rest of a section are kept with each of its versions (sidebar_section_variants). */
function cms_sidebar_add_section(PDO $db, string $title, ?string $sidebarName = null): int
{
    $db->prepare('INSERT INTO sidebar_sections (title, sidebar_name) VALUES (?, ?)')->execute([$title, $sidebarName]);
    return (int)$db->lastInsertId();
}

function cms_sidebar_add_variant(PDO $db, int $section, string $themes, string $html, array $options = []): void
{
    $order = $options['sort_order'] ?? (int)$db->query('SELECT COALESCE(MAX(sort_order), 0) + 1 FROM sidebar_section_variants')->fetchColumn();
    $db->prepare('INSERT INTO sidebar_section_variants (section_id, theme_list, html_content, sort_order, icon_path, is_collapsible, collapsible_id, has_icicles) VALUES (?, ?, ?, ?, ?, ?, ?, ?)')
        ->execute([$section, $themes, $html, $order, ($options['icon_path'] ?? '') ?: null, (int)($options['is_collapsible'] ?? 0), ($options['collapsible_id'] ?? '') ?: null, (int)($options['has_icicles'] ?? 0)]);
}

$builtins = [
    'getsteamnow'      => ['title' => 'GET STEAM NOW',      'html' => '{{ sidebar_section("get_steam_now")|raw }}'],
    'spotlight'        => ['title' => 'SPOTLIGHT',          'html' => '{{ sidebar_section("spotlight")|raw }}'],
    'findmore'         => ['title' => 'FIND MORE',          'html' => '{{ sidebar_section("find_more")|raw }}'],
    'searchbar'        => ['title' => 'SEARCHBAR',          'html' => '{{ sidebar_section("search")|raw }}'],
    'latestnews'       => ['title' => 'LATEST NEWS',        'html' => '{{ sidebar_section("latest_news")|raw }}'],
    'publishercatalogs'=> ['title' => 'PUBLISHER CATALOGS', 'html' => '{{ sidebar_section("publisher_catalogs")|raw }}'],
    'browsecatalog'    => ['title' => 'BROWSE THE CATALOG', 'html' => '{{ sidebar_section("browse_catalog")|raw }}'],
    'newonsteam'       => ['title' => 'NEW ON STEAM',       'html' => '{{ sidebar_section("new_on_steam")|raw }}'],
    'comingsoon'       => ['title' => 'COMING SOON TO STEAM','html' => '{{ sidebar_section("coming_soon")|raw }}'],
];

$plugin_types = [];
try {
    $stmt = $db->query('SELECT type_name,title,theme_list FROM sidebar_section_types ORDER BY title');
    $all_types = $stmt->fetchAll(PDO::FETCH_ASSOC);
    foreach ($all_types as $pt) {
        $themes_ok = empty($pt['theme_list']) || in_array($theme, array_map('trim', explode(',', $pt['theme_list'])));
        if ($themes_ok) {
            $plugin_types[] = $pt;
        }
    }
} catch (PDOException $e) {
    if ($e->getCode() !== '42S02') {
        throw $e;
    }
}

$existing_sections = [];
try {
    $stmt = $db->query('SELECT section_id,title FROM sidebar_sections ORDER BY title');
    $existing_sections = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    if ($e->getCode() !== '42S02') {
        throw $e;
    }
}

if (isset($_GET['ajax']) && $_GET['ajax'] == 1) {
    if (isset($_GET['fetch']) && $_GET['fetch'] === 'html') {
        echo cms_sidebar_preview($theme);
        exit;
    }
    if (isset($_GET['id'])) {
        $id = (int)$_GET['id'];
        $stmt = $db->prepare('SELECT s.section_id,s.title,v.icon_path,v.is_collapsible,v.collapsible_id,v.has_icicles FROM sidebar_sections s LEFT JOIN sidebar_section_variants v ON v.section_id=s.section_id WHERE s.section_id=? ORDER BY v.variant_id LIMIT 1');
        $stmt->execute([$id]);
        $section = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($section) {
            $v = $db->prepare('SELECT variant_id,theme_list,html_content FROM sidebar_section_variants WHERE section_id=? ORDER BY variant_id');
            $v->execute([$id]);
            $section['variants'] = $v->fetchAll(PDO::FETCH_ASSOC);
            $ts = $db->prepare('SELECT t.type_name FROM sidebar_sections s JOIN sidebar_section_types t ON s.sidebar_name=t.type_name WHERE s.section_id=?');
            $ts->execute([$id]);
            if ($type = $ts->fetchColumn()) {
                $f = $db->prepare('SELECT field_key,field_label,field_type FROM sidebar_section_type_fields WHERE type_name=? ORDER BY field_order');
                $f->execute([$type]);
                $section['fields'] = $f->fetchAll(PDO::FETCH_ASSOC);
                $ev = $db->prepare('SELECT e.entry_id FROM sidebar_section_entries e JOIN sidebar_section_variants v ON e.parent_variant_id=v.variant_id WHERE v.section_id=? ORDER BY e.entry_order');
                $ev->execute([$id]);
                $section['entries'] = [];
                $entry_ids = $ev->fetchAll(PDO::FETCH_COLUMN);
                if (!empty($entry_ids)) {
                    $in = str_repeat('?,', count($entry_ids) - 1) . '?';
                    $ef = $db->prepare("SELECT entry_id, field_key, field_value FROM sidebar_section_entry_fields WHERE entry_id IN ($in)");
                    $ef->execute($entry_ids);
                    $fields_by_entry = [];
                    while ($row = $ef->fetch(PDO::FETCH_ASSOC)) {
                        $fields_by_entry[$row['entry_id']][$row['field_key']] = $row['field_value'];
                    }
                    foreach ($entry_ids as $eid) {
                        $section['entries'][] = ['entry_id' => $eid, 'fields' => $fields_by_entry[$eid] ?? []];
                    }
                }
                $section['sidebar_name'] = $type;
            }
        }
        header('Content-Type: application/json');
        echo json_encode($section);
        exit;
    }
}
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ajax'])) {
    if (!cms_verify_csrf($_POST['csrf_token'] ?? '')) {
        http_response_code(400);
        echo 'bad csrf';
        exit;
    }
    $action = $_POST['action'] ?? '';
    // Texts of the built-in Spotlight and Join Steam sections (settings).
    if ($action === 'builtin_text') {
        $key = (string)($_POST['key'] ?? '');
        if (in_array($key, ['spotlight_content', 'join_steam_text'], true)) {
            cms_set_setting($key, (string)($_POST['value'] ?? ''));
            require_once __DIR__ . '/../cache_manager.php';
            cms_clear_selective_cache('sidebar');
            cms_admin_log('Index sidebar: edited ' . $key);
            echo 'ok';
        } else {
            http_response_code(400);
            echo 'unknown key';
        }
        exit;
    }
    if ($action === 'insert_existing') {
        $source = $_POST['source'] ?? '';
        if (str_starts_with($source, 'builtin:')) {
            if ($b = $builtins[substr($source, 8)] ?? null) {
                cms_sidebar_add_variant($db, cms_sidebar_add_section($db, $b['title']), implode(',', $themes), $b['html']);
            }
        } elseif (str_starts_with($source, 'section:')) {
            $stmt = $db->prepare('SELECT s.title, s.sidebar_name, v.* FROM sidebar_sections s JOIN sidebar_section_variants v ON v.section_id = s.section_id WHERE s.section_id = ? ORDER BY v.variant_id');
            $stmt->execute([(int)substr($source, 8)]);
            $newId = 0;
            $order = (int)$db->query('SELECT COALESCE(MAX(sort_order), 0) + 1 FROM sidebar_section_variants')->fetchColumn();
            foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
                $newId = $newId ?: cms_sidebar_add_section($db, $row['title'], $row['sidebar_name']);
                cms_sidebar_add_variant($db, $newId, (string)$row['theme_list'], (string)$row['html_content'], ['sort_order' => $order] + $row);
            }
        } elseif (str_starts_with($source, 'plugin:')) {
            $type = substr($source, 7);
            $stmt = $db->prepare('SELECT title,theme_list FROM sidebar_section_types WHERE type_name=?');
            $stmt->execute([$type]);
            if ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                cms_sidebar_add_variant($db, cms_sidebar_add_section($db, $row['title'], $type), $row['theme_list'] ?: implode(',', $themes), '{{ sidebar_section("' . $type . '")|raw }}');
            }
        }
        cms_clear_selective_cache('sidebar');
        echo 'ok';
        exit;
    }
    if ($action === 'order') {
        $order = $_POST['order'] ?? [];
        $ord = 1;
        $stmt = $db->prepare('UPDATE sidebar_section_variants SET sort_order=? WHERE section_id=?');
        foreach ($order as $sid) {
            $stmt->execute([$ord++, (int)$sid]);
        }
        echo 'ok';
        exit;
    }
    if ($action === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        $db->prepare('DELETE FROM sidebar_section_variants WHERE section_id=?')->execute([$id]);
        $db->prepare('DELETE FROM sidebar_sections WHERE section_id=?')->execute([$id]);
        cms_clear_selective_cache('sidebar');
        echo 'ok';
        exit;
    }
    if ($action === 'save') {
        $id = isset($_POST['id']) ? (int)$_POST['id'] : 0;
        $title = trim($_POST['title'] ?? '');
        $icon = trim($_POST['icon'] ?? '');
        $is_collapsible = isset($_POST['collapsible']) ? 1 : 0;
        $collapsible_id = trim($_POST['collapsible_id'] ?? '');
        $has_icicles = isset($_POST['icicles']) ? 1 : 0;
        $options = ['icon_path' => $icon, 'is_collapsible' => $is_collapsible, 'collapsible_id' => $collapsible_id, 'has_icicles' => $has_icicles];
        if ($id) {
            $db->prepare('UPDATE sidebar_sections SET title=?,updated_at=NOW() WHERE section_id=?')->execute([$title, $id]);
            $db->prepare('UPDATE sidebar_section_variants SET icon_path=?,is_collapsible=?,collapsible_id=?,has_icicles=? WHERE section_id=?')->execute([$icon ?: null, $is_collapsible, $collapsible_id ?: null, $has_icicles, $id]);
            $stmt = $db->prepare('SELECT MIN(sort_order) FROM sidebar_section_variants WHERE section_id=?');
            $stmt->execute([$id]);
            if (($order = $stmt->fetchColumn()) !== null) {
                $options['sort_order'] = (int)$order;
            }
        } else {
            $id = cms_sidebar_add_section($db, $title);
        }
        $v_ids = $_POST['variant_id'] ?? [];
        $v_themes = $_POST['variant_themes'] ?? [];
        $v_html = $_POST['variant_html'] ?? [];
        $allowed = $themes;
        for ($i = 0; $i < count($v_themes); $i++) {
            $vid = (int)($v_ids[$i] ?? 0);
            $theme_list = array_filter(array_map('trim', explode(',', $v_themes[$i] ?? '')), fn($t) => in_array($t, $allowed, true));
            if ($vid) {
                // Themes that have no tick box here stay as they are.
                $old = $db->prepare('SELECT theme_list FROM sidebar_section_variants WHERE variant_id=?');
                $old->execute([$vid]);
                $theme_list = array_merge($theme_list, array_diff(array_filter(array_map('trim', explode(',', (string)$old->fetchColumn()))), $allowed));
            }
            $html = $v_html[$i] ?? '';
            if ($vid) {
                $stmt = $db->prepare('UPDATE sidebar_section_variants SET theme_list=?,html_content=?,updated_at=NOW() WHERE variant_id=? AND section_id=?');
                $stmt->execute([implode(',', $theme_list), $html, $vid, $id]);
            } else {
                cms_sidebar_add_variant($db, $id, implode(',', $theme_list), $html, $options);
            }
        }
        $del = $_POST['delete_variants'] ?? [];
        foreach ($del as $dv) {
            $db->prepare('DELETE FROM sidebar_section_variants WHERE variant_id=? AND section_id=?')->execute([(int)$dv, $id]);
        }

        $typeStmt = $db->prepare('SELECT sidebar_name FROM sidebar_sections WHERE section_id=?');
        $typeStmt->execute([$id]);
        $sidebar_name = $typeStmt->fetchColumn();
        $fstmt = $db->prepare('SELECT field_key FROM sidebar_section_type_fields WHERE type_name=? ORDER BY field_order');
        $fstmt->execute([$sidebar_name]);
        $field_keys = $fstmt->fetchAll(PDO::FETCH_COLUMN);
        if ($field_keys) {
            $vidStmt = $db->prepare('SELECT variant_id FROM sidebar_section_variants WHERE section_id=? LIMIT 1');
            $vidStmt->execute([$id]);
            $variantId = (int)$vidStmt->fetchColumn();
            $db->prepare('DELETE FROM sidebar_section_entries WHERE parent_variant_id=?')->execute([$variantId]);
            $entryCount = count($_POST['entry_' . $field_keys[0]] ?? []);
            for ($i = 0; $i < $entryCount; $i++) {
                $entryFields = [];
                foreach ($field_keys as $fk) {
                    $entryFields[$fk] = $_POST['entry_' . $fk][$i] ?? '';
                }
                cms_add_sidebar_entry($sidebar_name, $entryFields, $variantId);
            }
        }
        cms_clear_selective_cache('sidebar');
        echo 'ok';
        exit;
    }
}
require_once 'admin_header.php';
?>
<h2>Index Sidebar Management</h2>
<?php echo cms_admin_theme_css($theme, ['styles_global.css', 'styles_content.css', 'styles_home.css'], '#sidebar-preview'); ?>
<style>#sidebar-preview{color:#fff;background:#262626;width:320px;margin:0 0 15px;float:none;}#sidebar-preview .sidebar-section{clear:both;overflow:hidden;border:1px solid #ccc;margin-bottom:10px;padding:5px;}#sidebar-preview h1{font-size:1.2em;margin:0 0 5px;}</style>
<div id="sidebar-preview" class="rightCol_1 site-preview">
<?php echo cms_sidebar_preview($theme); ?>
</div>
<button id="add-content" class="btn btn-primary">Add Content</button>
<h3 style="margin-top:20px">Built-in section texts</h3>
<table class="table" id="builtin-texts">
<tr><th>Section</th><th>Text</th><th></th></tr>
<?php foreach ([
    'spotlight_content' => ['SPOTLIGHT', cms_get_setting('spotlight_content', '<p>Spotlight content</p>')],
    'join_steam_text'   => ['Join Steam', cms_get_setting('join_steam_text', 'Join Steam for free and get games delivered straight to your desktop with automatic updates and a massive gaming community.')],
] as $bk => [$blabel, $btext]): ?>
<tr data-key="<?= $bk ?>"><td><?= htmlspecialchars($blabel) ?></td>
<td class="builtin-value" style="max-width:520px;font-size:12px;"><?= htmlspecialchars(mb_strimwidth(strip_tags($btext), 0, 160, '...')) ?></td>
<td><button type="button" class="btn btn-small builtin-edit">Edit</button>
<textarea class="builtin-raw" style="display:none"><?= htmlspecialchars($btext) ?></textarea></td></tr>
<?php endforeach; ?>
</table>
<div id="builtin-overlay" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,.6);z-index:1001;align-items:center;justify-content:center;">
  <div style="background:#fff;color:#222;padding:14px;border-radius:6px;width:560px;max-width:94%;">
    <h3 id="builtin-title" style="margin-top:0"></h3>
    <textarea id="builtin-text" rows="8" style="width:100%;box-sizing:border-box;"></textarea>
    <div style="text-align:right;margin-top:10px;"><button type="button" class="btn btn-primary" id="builtin-save">Save</button> <button type="button" class="btn" id="builtin-cancel">Cancel</button></div>
  </div>
</div>
<div id="content-modal" style="display:none;" title="Add Content">
    <label for="action-select">Action</label>
    <select id="action-select">
        <option value="existing">Existing Content Sections</option>
        <option value="add">Add New Content Section</option>
        <option value="edit">Edit Pre-Existing Section Content</option>
    </select>

    <div id="existing-container">
        <label for="existing-select">Section</label>
        <select id="existing-select">
            <option value="">Select...</option>
<?php foreach ($builtins as $key => $info): ?>
            <option value="builtin:<?php echo htmlspecialchars($key); ?>">Built-in: <?php echo htmlspecialchars($info['title']); ?></option>
<?php endforeach; ?>
<?php foreach ($plugin_types as $pt): ?>
            <option value="plugin:<?php echo htmlspecialchars($pt['type_name']); ?>">Plugin: <?php echo htmlspecialchars($pt['title']); ?></option>
<?php endforeach; ?>
<?php foreach ($existing_sections as $sec): ?>
            <option value="section:<?php echo (int)$sec['section_id']; ?>"><?php echo htmlspecialchars($sec['title']); ?></option>
<?php endforeach; ?>
        </select>
    </div>

    <div id="edit-container" style="display:none;">
        <label for="edit-select">Section</label>
        <select id="edit-select">
            <option value="">Select...</option>
<?php foreach ($existing_sections as $sec): ?>
            <option value="<?php echo (int)$sec['section_id']; ?>"><?php echo htmlspecialchars($sec['title']); ?></option>
<?php endforeach; ?>
        </select>
    </div>

    <form id="section-form" style="display:none;">
        <input type="hidden" id="section-id" name="id">
        <label>Sidebar Title <input type="text" id="section-title" name="title" required></label>
        <label>Header Icon <input type="text" id="section-icon" name="icon"></label>
        <label><input type="checkbox" id="section-collapsible" name="collapsible"> Collapsible</label>
        <div id="collapsible-id-field" style="display:none;"><label>Collapsible Content ID <input type="text" id="section-cid" name="collapsible_id"></label></div>
        <label><input type="checkbox" id="section-icicles" name="icicles"> Icicles</label>
        <div id="variants-container"></div>
        <div id="plugin-entries" style="display:none;">
            <button type="button" class="btn" id="add-entry">+ Add Entry</button>
            <div id="entries-container"></div>
        </div>
        <button type="button" id="add-variant" class="btn">+ Add New Version HTML</button>
    </form>

    <button id="save-section" class="btn btn-primary" style="display:none;">Save</button>
    <button id="cancel-modal" class="btn">Cancel</button>
</div>
<script>
var CSRF_TOKEN = <?php echo json_encode($csrf_token); ?>;
var themes = <?php echo json_encode($themes); ?>;
var deletedVariants = [];
var pluginFields = [];
function entryBlock(data){
    var block = $('<div class="entry-block"></div>');
    pluginFields.forEach(function(f){
        var input = $('<input type="text" data-field="'+f.field_key+'" name="entry_'+f.field_key+'[]">');
        if(data && data[f.field_key]){ input.val(data[f.field_key]); }
        block.append($('<label>'+f.field_label+'</label>').append(input));
    });
    block.append('<button type="button" class="btn delete-entry">Remove</button>');
    return block;
}
function variantBlock(id, themeList, html){
    var block = $('<div class="variant-block"></div>');
    block.append('<input type="hidden" class="variant-id" value="'+(id||'')+'">');
    var checks = $('<div class="theme-checks"></div>');
    themes.forEach(function(t){
        var chk = $('<label><input type="checkbox" class="theme-check" value="'+t+'"> '+t+'</label>');
        if(themeList && themeList.indexOf(t) >= 0){ chk.find('input').prop('checked', true); }
        checks.append(chk);
    });
    block.append(checks);
    var editor = $('<div class="wysiwyg" contenteditable="true"></div>').html(html||'');
    block.append(editor);
    var del = $('<button type="button" class="btn delete-variant">Remove Variant</button>');
    block.append(del);
    return block;
}
function addVariant(id, themeList, html){
    $('#variants-container').append(variantBlock(id, themeList, html));
}
function resetForm(){
    deletedVariants = [];
    pluginFields = [];
    $('#section-form')[0].reset();
    $('#variants-container').empty();
    $('#plugin-entries').hide();
    $('#section-id').val('');
    $('#collapsible-id-field').hide();
    $('#entries-container').empty();
}
$(function(){
    var bkey = null;
    function bclose(){ $('#builtin-overlay').hide(); bkey = null; }
    $('#builtin-texts').on('click', '.builtin-edit', function(){
        var $tr = $(this).closest('tr');
        bkey = $tr.data('key');
        $('#builtin-title').text('Edit ' + $tr.find('td:first').text());
        $('#builtin-text').val($tr.find('.builtin-raw').val());
        $('#builtin-overlay').css('display', 'flex');
    });
    $('#builtin-overlay').on('click', function(e){ if (e.target === this) { bclose(); } });
    $('#builtin-cancel').on('click', bclose);
    $('#builtin-save').on('click', function(){
        var key = bkey, val = $('#builtin-text').val();
        $.post('index_sidebar_management.php', {ajax:1, action:'builtin_text', key:key, value:val, csrf_token:CSRF_TOKEN}, function(){
            var $tr = $('#builtin-texts tr[data-key="' + key + '"]');
            $tr.find('.builtin-raw').val(val);
            $tr.find('.builtin-value').text($('<div>').html(val).text().slice(0, 160));
            bclose();
            refreshPreview();
        }).fail(function(){ alert('Save failed'); });
    });
});
function refreshPreview(){
    $('#sidebar-preview').load('index_sidebar_management.php?ajax=1&fetch=html', setupPreview);
}
function setupPreview(){
    new Sortable(document.getElementById('sidebar-preview'), {handle:'h1', onEnd: saveOrder});
}
function saveOrder(){
    var order = [];
    $('#sidebar-preview .sidebar-section').each(function(){ order.push($(this).data('id')); });
    $.post('index_sidebar_management.php', {ajax:1,action:'order',order:order,csrf_token:CSRF_TOKEN});
}
$(function(){
    setupPreview();
    $('#add-content').on('click', function(){
        resetForm();
        $('#action-select').val('existing').trigger('change');
        $('#content-modal').show();
    });
    $('#cancel-modal').on('click', function(){ $('#content-modal').hide(); });
    $('#action-select').on('change', function(){
        var val = $(this).val();
        $('#existing-container').toggle(val==='existing');
        $('#edit-container').toggle(val==='edit');
        $('#section-form').toggle(val==='add' || val==='edit');
        $('#save-section').toggle(val==='add' || val==='edit');
    }).trigger('change');
    $('#existing-select').on('change', function(){
        var val = $(this).val();
        if(!val) return;
        $.post('index_sidebar_management.php', {ajax:1,action:'insert_existing',source:val,csrf_token:CSRF_TOKEN}, function(){
            refreshPreview();
            $('#content-modal').hide();
            $('#existing-select').val('');
        });
    });
    $('#edit-select').on('change', function(){
        var id = $(this).val();
        if(!id) return;
        resetForm();
        $.getJSON('index_sidebar_management.php', {ajax:1,id:id}, function(sec){
            $('#section-id').val(sec.section_id);
            $('#section-title').val(sec.title);
            $('#section-icon').val(sec.icon_path);
            if(sec.is_collapsible==1){ $('#section-collapsible').prop('checked',true); $('#collapsible-id-field').show(); $('#section-cid').val(sec.collapsible_id); }
            if(sec.has_icicles==1){ $('#section-icicles').prop('checked',true); }
            if(sec.variants){ sec.variants.forEach(function(v){ addVariant(v.variant_id, v.theme_list ? v.theme_list.split(',') : [], v.html_content); }); }
            if(sec.fields){
                pluginFields = sec.fields;
                $('#plugin-entries').show();
                $('#entries-container').empty();
                if(sec.entries){ sec.entries.forEach(function(e){ $('#entries-container').append(entryBlock(e.fields)); }); }
            }
            $('#section-form').show();
            $('#save-section').show();
        });
    });
    $('#section-collapsible').on('change', function(){ $('#collapsible-id-field').toggle(this.checked); });
    $('#add-variant').on('click', function(){ addVariant(0, [], ''); });
    $('#add-entry').on('click', function(){ $('#entries-container').append(entryBlock()); });
    $('#entries-container').on('click', '.delete-entry', function(){ $(this).closest('.entry-block').remove(); });
    $('#variants-container').on('click', '.delete-variant', function(){
        var vid = $(this).closest('.variant-block').find('.variant-id').val();
        if(vid){ deletedVariants.push(vid); }
        $(this).closest('.variant-block').remove();
    });
    $('#save-section').on('click', function(){
        var data = {ajax:1,action:'save',csrf_token:CSRF_TOKEN};
        data.id = $('#section-id').val();
        data.title = $('#section-title').val();
        data.icon = $('#section-icon').val();
        if($('#section-collapsible').is(':checked')){ data.collapsible = 1; data.collapsible_id = $('#section-cid').val(); }
        if($('#section-icicles').is(':checked')){ data.icicles = 1; }
        data['variant_id'] = [];
        data['variant_themes'] = [];
        data['variant_html'] = [];
        $('#variants-container .variant-block').each(function(){
            data['variant_id'].push($(this).find('.variant-id').val());
            var tlist = [];
            $(this).find('.theme-check:checked').each(function(){ tlist.push($(this).val()); });
            data['variant_themes'].push(tlist.join(','));
            data['variant_html'].push($(this).find('.wysiwyg').html());
        });
        data['delete_variants'] = deletedVariants;
        pluginFields.forEach(function(f){ data['entry_'+f.field_key] = []; });
        $('#entries-container .entry-block').each(function(){
            pluginFields.forEach(function(f){
                data['entry_'+f.field_key].push($(this).find('input[data-field='+f.field_key+']').val());
            });
        });
        $.post('index_sidebar_management.php', data, function(){
            refreshPreview();
            $('#content-modal').hide();
        });
    });
    $('#sidebar-preview').on('click', '.edit-section', function(){
        var id = $(this).data('id');
        $('#action-select').val('edit').trigger('change');
        $('#edit-select').val(id).trigger('change');
        $('#content-modal').show();
    });
    $('#sidebar-preview').on('click', '.delete-section', function(){
        if(!confirm('Delete section?')) return;
        var id = $(this).data('id');
        $.post('index_sidebar_management.php', {ajax:1,action:'delete',id:id,csrf_token:CSRF_TOKEN}, function(){ refreshPreview(); });
    });
});
</script>
<style>
#content-modal{background:#fff;border:1px solid #333;padding:10px;position:fixed;top:10%;left:50%;transform:translateX(-50%);z-index:1000;width:600px;}
#content-modal label{display:block;margin-top:5px;}
.variant-block{border:1px solid #ccc;padding:5px;margin-top:8px;}
.variant-block .theme-checks label{margin-right:6px;}
.wysiwyg{border:1px solid #ccc;min-height:80px;padding:4px;margin-top:4px;}
.entry-block{border:1px solid #ccc;padding:5px;margin-top:8px;}
</style>
<?php require_once 'admin_footer.php'; ?>
