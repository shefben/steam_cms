<?php
require_once __DIR__ . '/../admin_guard.php';
cms_admin_check_size(true);
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/admin_auth.php';
require_once __DIR__ . '/../admin_files.php';
require_once __DIR__ . '/admin_popup.php';
cms_require_permission('manage_pages');

/** The page asked for with ?id=, or with ?edit=<slug>&theme=<themes>, where no theme is stored as NULL or ''. */
function cms_custom_page_row(): ?array
{
    if(isset($_GET['id'])){
        $stmt=cms_get_db()->prepare('SELECT * FROM custom_pages WHERE id=?');
        $stmt->execute([(int)$_GET['id']]);
    }else{
        $stmt=cms_get_db()->prepare("SELECT * FROM custom_pages WHERE slug=? AND COALESCE(theme,'')=? ORDER BY status='published' DESC, id DESC LIMIT 1");
        $stmt->execute([preg_replace('/[^a-zA-Z0-9_-]/','',(string)$_GET['edit']),preg_replace('/[^a-zA-Z0-9_,]/','',(string)($_GET['theme'] ?? ''))]);
    }
    return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
}

if(isset($_GET['ajax']) && (isset($_GET['edit']) || isset($_GET['id']))){
    header('Content-Type: application/json');
    echo json_encode(cms_custom_page_row(),JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}
$db=cms_get_db();
$headerDir=dirname(__DIR__,2).'/images/headers/custom_pages';
if(!is_dir($headerDir)){
    mkdir($headerDir,0777,true);
}
$themes = cms_get_themes();
$current_theme = cms_get_setting('theme','2004');
// Templates of the current theme and the shared ones; a page of another theme keeps its own.
$template_files = [];
foreach([$current_theme,'_shared'] as $templateTheme){
    foreach(['layout','layouts'] as $templateDir){
        foreach(glob(CMS_ROOT.'/themes/'.$templateTheme.'/'.$templateDir.'/*.twig') ?: [] as $templateFile) $template_files[]=basename($templateFile);
    }
}
$template_files = array_values(array_unique($template_files));
sort($template_files);

if(isset($_GET['list_header_images'])){
    $files=[];
    foreach(scandir($headerDir) as $f){
        if(preg_match('/\.(png|jpe?g|gif|webp)$/i',$f)){
            $files[]=$f;
        }
    }
    header('Content-Type: application/json');
    echo json_encode($files);
    exit;
}

if(isset($_POST['upload_header_image']) && isset($_FILES['header_image'])){
    header('Content-Type: application/json');
    try {
        $name=cms_admin_store_picture($_FILES['header_image'],$headerDir,pathinfo((string)($_FILES['header_image']['name'] ?? ''),PATHINFO_FILENAME));
    } catch (DomainException $e) {
        http_response_code(400);
        exit(json_encode(['error'=>$e->getMessage()]));
    } catch (RuntimeException $e) {
        cms_log_php_error('exception',$e->getMessage(),$e->getFile(),$e->getLine());
        http_response_code(500);
        exit(json_encode(['error'=>'The picture could not be stored.']));
    }
    $rel='images/headers/custom_pages/'.$name;
    // The page gets it with Save; a row made here would be a stray draft.
    cms_set_content_header_image($rel);
    header('Content-Type: application/json');
    echo json_encode(['path'=>$rel]);
    exit;
}

if(isset($_POST['select_header_image'])){
    $img=basename($_POST['image'] ?? '');
    $rel='images/headers/custom_pages/'.$img;
    // The page gets it with Save; a row made here would be a stray draft.
    cms_set_content_header_image($rel);
    header('Content-Type: application/json');
    echo json_encode(['path'=>$rel]);
    exit;
}
if(isset($_POST['save_page']) || isset($_POST['delete_page'])){
    cms_admin_answer(function() use($db,$themes,$template_files): ?array {
        $id=(int)($_POST['page_id'] ?? 0);
        $old=null;
        if($id){
            $stmt=$db->prepare('SELECT id,slug,theme,template FROM custom_pages WHERE id=?');
            $stmt->execute([$id]);
            $old=$stmt->fetch(PDO::FETCH_ASSOC);
            if(!$old) throw new DomainException('This page is gone. Please reload the list.');
        }
        if(isset($_POST['delete_page'])){
            if(!$old) throw new DomainException('This page is gone. Please reload the list.');
            $db->prepare('DELETE FROM custom_pages WHERE id=?')->execute([$id]);
            cms_admin_log('Deleted custom page '.$old['slug'].' theme '.($old['theme'] ?: 'all'));
            cms_clear_selective_cache('templates');
            return null;
        }
        $slug=$old['slug'] ?? preg_replace('/[^a-zA-Z0-9_-]/','',(string)($_POST['slug'] ?? ''));
        if($slug==='') throw new DomainException('Please enter a page ID.');
        $template=(string)($_POST['template'] ?? '');
        if($template==='') $template=null;
        elseif(!in_array($template,$template_files,true) && $template!==($old['template'] ?? null)) throw new DomainException('Unknown template.');
        $selThemes=array_intersect($themes,(array)($_POST['themes'] ?? []));
        $themeStr=$selThemes ? implode(',',$selThemes) : null;
        $stmt=$db->prepare("SELECT 1 FROM custom_pages WHERE slug=? AND COALESCE(theme,'')=? AND status='published' AND id<>?");
        $stmt->execute([$slug,(string)$themeStr,$id]);
        if($stmt->fetchColumn()) throw new DomainException('There is a page with this ID for the same themes already.');
        $values=[$slug,trim((string)($_POST['page_name'] ?? '')),trim((string)($_POST['title'] ?? '')),(string)($_POST['content'] ?? ''),$themeStr,$template,trim((string)($_POST['header_image'] ?? ''))];
        if($old){
            $db->prepare('UPDATE custom_pages SET slug=?,page_name=?,title=?,content=?,theme=?,template=?,header_image=?,updated=NOW(),status="published" WHERE id=?')->execute([...$values,$id]);
            cms_admin_log('Updated custom page '.$slug);
        }else{
            $db->prepare('INSERT INTO custom_pages(slug,page_name,title,content,theme,template,header_image,created,updated,status) VALUES(?,?,?,?,?,?,?,NOW(),NOW(),"published")')->execute($values);
            cms_admin_log('Added custom page '.$slug);
        }
        cms_clear_selective_cache('templates');
        return null;
    });
}

require_once 'admin_header.php';

$pages=$db->query("SELECT id,slug,title,theme,status FROM custom_pages WHERE slug NOT LIKE '%_index' ORDER BY slug")->fetchAll(PDO::FETCH_ASSOC);
$edit = isset($_GET['edit']) ? cms_custom_page_row() : null;
?>
<h2>Custom Pages</h2>
<p class="page-description" style="color:#666;margin-bottom:15px;">Create and edit standalone custom CMS pages, per-theme visibility, and header images.</p>
<link rel="stylesheet" href="css/image-picker.css">
<?php echo cms_admin_popup_assets(); ?>
<style>
/* The corner at the bottom right changes the size; the content field takes what is left. */
#editor{background:white;color:#222;border-radius:8px;width:900px;height:85vh;min-width:420px;min-height:420px;max-width:98vw;max-height:97vh;resize:both;overflow:hidden;display:flex;flex-direction:column;box-shadow:0 4px 12px rgba(0,0,0,0.3)}
#editor form{padding:20px;flex:1;min-height:0;overflow:auto;display:flex;flex-direction:column}
#editor form>div{flex:none}
#editor .content-field{flex:1 0 330px;display:flex;flex-direction:column}
#editor .content-field textarea{flex:1;min-height:250px;font-family:monospace}
#editorSize{float:right;font-size:12px}
</style>
<p role="status" id="pageMessage" style="color:#a00000;font-weight:bold"></p>
<button type="button" id="addBtn" class="btn btn-primary">Add Custom Page</button>
<table>
<tr><th>Slug</th><th>Status</th><th>Themes</th><th>Title</th><th>Actions</th></tr>
<?php foreach($pages as $p): ?>
<tr><td><?php echo htmlspecialchars($p['slug'] ?? ''); ?></td>
<td><?php echo $p['status'] === 'published' ? 'Published' : 'Draft'; ?></td>
<td><?php echo htmlspecialchars(str_replace(',', ', ', $p['theme'] ?? '')) ?: '<em>all</em>'; ?></td>
<td><?php echo htmlspecialchars($p['title'] ?? ''); ?></td>
<td style="white-space:nowrap"><button type="button" class="edit-btn btn btn-primary btn-small" data-id="<?php echo (int)$p['id']; ?>">Edit</button>
 <button type="button" class="delete-btn btn btn-danger btn-small" data-id="<?php echo (int)$p['id']; ?>" data-name="<?php echo htmlspecialchars($p['slug'].($p['theme'] ? ' ('.$p['theme'].')' : '')); ?>">Delete</button></td></tr>
<?php endforeach; ?>
</table>
<div id="editorOverlay" style="display:none;position:fixed;top:0;left:0;width:100%;height:100%;background:rgba(0,0,0,0.7);z-index:1000;justify-content:center;align-items:center;">
  <div id="editor">
    <div style="padding:15px;border-bottom:1px solid #ddd;"><button type="button" id="editorSize" class="btn btn-small">Full size</button><h3 style="margin:0;" id="editorTitle">Edit Custom Page</h3></div>
    <form method="post" id="pageForm">
      <?php echo cms_admin_token_field(); ?>
      <input type="hidden" name="page_id" id="page_id" value="">
      <div style="margin-bottom:15px;">
        <label style="display:block;margin-bottom:5px;font-weight:bold;">Page ID (Slug):</label>
        <input type="text" name="slug" id="slug" placeholder="Page ID" style="width:100%;padding:8px;border:1px solid #ccc;border-radius:4px;box-sizing:border-box;"><br>
      </div>
      <div style="margin-bottom:15px;">
        <label style="display:block;margin-bottom:5px;font-weight:bold;">Page Name:</label>
        <input type="text" name="page_name" id="page_name" value="<?php echo isset($edit['page_name']) ? htmlspecialchars($edit['page_name']) : ''; ?>" style="width:100%;padding:8px;border:1px solid #ccc;border-radius:4px;box-sizing:border-box;">
      </div>
      <div style="margin-bottom:15px;">
        <label style="display:block;margin-bottom:5px;font-weight:bold;">Page Title:</label>
        <input type="text" name="title" id="title" style="width:100%;padding:8px;border:1px solid #ccc;border-radius:4px;box-sizing:border-box;">
      </div>
      <div style="margin-bottom:15px;">
        <label style="display:block;margin-bottom:5px;font-weight:bold;">Visible For Themes:</label>
        <?php foreach($themes as $t): ?>
            <label style="display:inline-block;margin-right:15px;"><input type="checkbox" name="themes[]" value="<?php echo htmlspecialchars($t); ?>" class="themeChk"> <?php echo htmlspecialchars($t); ?></label>
        <?php endforeach; ?>
      </div>
      <div style="margin-bottom:15px;">
        <label style="display:block;margin-bottom:5px;font-weight:bold;">Template:</label>
        <select name="template" id="template" style="width:100%;padding:8px;border:1px solid #ccc;border-radius:4px;box-sizing:border-box;">
            <option value="">default.twig</option>
            <?php foreach($template_files as $f): ?>
                <option value="<?php echo htmlspecialchars($f); ?>"<?php if(isset($edit['template']) && $edit['template']===$f) echo ' selected'; ?>><?php echo htmlspecialchars($f); ?></option>
            <?php endforeach; ?>
        </select>
      </div>
      <div style="margin-bottom:15px;">
        <label style="display:block;margin-bottom:5px;font-weight:bold;">Content Header Image:</label>
        <div id="headerImagePreview" style="margin-bottom:10px;"></div>
        <input type="hidden" name="header_image" id="header_image">
        <input type="file" id="headerImageFile" style="display:none;">
        <button type="button" id="uploadHeaderBtn" class="btn btn-small" style="margin-right:5px;">Upload Image</button>
        <button type="button" id="selectHeaderBtn" class="btn btn-small">Select Existing</button>
      </div>
      <div class="content-field" style="margin-bottom:15px;">
        <label style="display:block;margin-bottom:5px;font-weight:bold;">Content:</label>
        <textarea name="content" id="content" style="width:100%;padding:8px;border:1px solid #ccc;border-radius:4px;box-sizing:border-box;"></textarea>
      </div>
      <div style="display:flex;justify-content:flex-end;align-items:center;gap:10px;padding:12px 0 14px;border-top:1px solid #ddd;position:sticky;bottom:-20px;background:#fff;z-index:5;">
        <span id="lastSaved" role="status" style="color:#a00000;font-weight:bold;margin-right:auto;"></span>
        <button type="button" id="previewBtn" class="btn btn-secondary" style="display:none;">Preview</button>
        <button type="button" id="restoreDraft" class="btn btn-secondary" style="display:none;">Restore unsaved text</button>
        <button type="button" id="cancel" class="btn" style="padding:8px 16px;border:1px solid #ccc;background:#f5f5f5;border-radius:4px;cursor:pointer;">Cancel</button>
        <input type="submit" name="save_page" value="Save" class="btn btn-primary" style="padding:8px 16px;background:#007bff;color:white;border:none;border-radius:4px;cursor:pointer;">
      </div>
    </form>
    </div>
</div>
<div id="headerImageDialog" title="Select Header Image" style="display:none;">
    <select id="headerImageList"></select>
</div>
<script src="js/image-picker.min.js"></script>
<script>
// Wait for DOM and universal admin scripts to be ready
$(document).ready(function(){
    // Load CKEditor dynamically with timeout handling
    var ckEditorLoaded = false;
    var ckEditorScript = document.createElement('script');
    ckEditorScript.src = 'https://cdn.ckeditor.com/4.16.2/standard/ckeditor.js';
    ckEditorScript.onload = function() {
        ckEditorLoaded = true;
        // Pages hold whole layouts: without allowedContent the editor throws away the
        // <div>, class and id that it does not know. Twig tags and scripts stay as they are.
        CKEDITOR.replace('content', {
            baseHref: '/', allowedContent: true, entities: false, resize_enabled: false, removePlugins: 'elementspath',
            autoParagraph: false, fillEmptyBlocks: false,
            protectedSource: [/\{\{[\s\S]*?\}\}/g, /\{%[\s\S]*?%\}/g, /<style[\s\S]*?<\/style>/gi, /<script[\s\S]*?<\/script>/gi],
            on: { instanceReady: fitEditor }
        });
    };
    ckEditorScript.onerror = function() {
        console.error('Failed to load CKEditor from CDN');
        $('#content').css('height', '400px').css('font-family', 'monospace');
    };
    document.head.appendChild(ckEditorScript);
    
    // Fallback timeout
    setTimeout(function() {
        if (!ckEditorLoaded) {
            console.warn('CKEditor loading timeout');
            $('#content').css('height', '400px').css('font-family', 'monospace');
        }
    }, 10000);
    
    var loadReq;
var token = <?php echo json_encode(cms_get_csrf_token()); ?>, $box = $('#editor'), pageId = 0, loaded = '';

// The content field fills the window that was pulled larger or smaller.
function fitEditor() {
    var editor = typeof CKEDITOR !== 'undefined' && CKEDITOR.instances.content, field = $box.find('.content-field')[0];
    if (editor && editor.status === 'ready' && field.offsetHeight) editor.resize('100%', Math.max(300, field.clientHeight - 26));
}
if (window.ResizeObserver) new ResizeObserver(function () {
    fitEditor();
    var box = $box[0];
    if (box.offsetWidth && !$box.data('full')) try { localStorage.setItem('customPageSize', box.style.width + '|' + box.style.height); } catch (e) {}
}).observe($box[0]);
try {
    var size = (localStorage.getItem('customPageSize') || '').split('|');
    if (size[0]) $box.css('width', size[0]);
    if (size[1]) $box.css('height', size[1]);
} catch (e) {}
$('#editorSize').on('click', function () {
    var full = !$box.data('full');
    if (full) $box.data('before', [$box[0].style.width, $box[0].style.height]);
    $box.data('full', full).css(full ? { width: '98vw', height: '97vh' } : { width: $box.data('before')[0], height: $box.data('before')[1] });
    $(this).text(full ? 'Normal size' : 'Full size');
});

function getContent() {
    return typeof CKEDITOR !== 'undefined' && CKEDITOR.instances.content ? CKEDITOR.instances.content.getData() : $('#content').val();
}
function setContent(text) {
    $('#content').val(text);
    if (typeof CKEDITOR !== 'undefined' && CKEDITOR.instances.content) CKEDITOR.instances.content.setData(text, { callback: function () { loaded = getContent(); } });
    loaded = text;
}
// Unsaved text is kept in this browser only: the page on the site changes with Save alone.
function draftKey() { return 'customPageDraft' + pageId; }
function keepDraft() {
    if (!$('#editorOverlay').is(':visible')) return;
    var text = getContent();
    if (text !== loaded && text !== '') try { localStorage.setItem(draftKey(), text); } catch (e) {}
}
setInterval(keepDraft, 10000);
function openEditor(d) {
    pageId = d ? Number(d.id) : 0;
    $('#pageForm')[0].reset();
    $('#editorTitle').text(d ? 'Edit Custom Page' : 'Add Custom Page');
    $('#lastSaved').text('');
    $('#page_id').val(pageId || '');
    $('#slug').val(d ? d.slug : '').prop('readonly', !!d);
    $('#page_name').val(d && d.page_name || '');
    $('#title').val(d && d.title || '');
    // A page of another theme can have a template that is not in the list.
    $('#template .own').remove();
    var template = d && d.template || '';
    if (!$('#template option').filter(function () { return this.value === template; }).length) $('<option class="own">').val(template).text(template).appendTo('#template');
    $('#template').val(template);
    setHeaderImage(d && d.header_image || '');
    var themes = (d && d.theme || '').split(',');
    $('.themeChk').each(function () { this.checked = themes.indexOf(this.value) >= 0; });
    $('#editorOverlay').css('display', 'flex');
    setContent(d && d.content || '');
    fitEditor();
    var draft = null;
    try { draft = localStorage.getItem(draftKey()); } catch (e) {}
    $('#restoreDraft').toggle(draft !== null && draft !== (d && d.content || '')).off('click').on('click', function () { setContent(draft); $(this).hide(); });
    $('#previewBtn').toggle(!!d);
}
function closeEditor() {
    keepDraft();
    $('#editorOverlay').hide();
}
function loadPage(what) {
    if (loadReq) loadReq.abort();
    loadReq = $.ajax({ url: 'custom_pages.php', data: $.extend({ ajax: 1 }, what), dataType: 'json', cache: false }).done(function (d) {
        if (d) openEditor(d); else $('#pageMessage').text('This page is gone. Please reload the list.');
    }).fail(function (xhr, status) { if (status !== 'abort') $('#pageMessage').text(window.CMS_POPUP_FAILED); });
}
$('#pageForm').on('submit', function (e) {
    e.preventDefault();
    var text = getContent();
    $('#content').val(text);
    adminPost('custom_pages.php', $(this).serialize() + '&save_page=1', token, $('#lastSaved')).done(function () {
        try { localStorage.removeItem(draftKey()); } catch (e) {}
        location.href = 'custom_pages.php';
    });
});
// Shows the text as it is in the window, without saving it.
$('#previewBtn').on('click', function () {
    var $form = $('<form method="post" target="_blank">').attr('action', '../../preview.php?type=page&theme=' + encodeURIComponent($('.themeChk:checked').first().val() || <?php echo json_encode($current_theme); ?>)).appendTo('body');
    $.each({ csrf_token: token, title: $('#title').val(), template: $('#template').val(), content: getContent() }, function (name, value) { $('<input type="hidden">').attr('name', name).val(value).appendTo($form); });
    $form.trigger('submit').remove();
});
$('.delete-btn').on('click', function () {
    if (confirm('Delete the page "' + $(this).data('name') + '"?')) adminPost('custom_pages.php', { delete_page: 1, page_id: $(this).data('id') }, token, $('#pageMessage')).done(function () { location.reload(); });
});

$(document).on('click','.edit-btn',function(){ $('#pageMessage').text(''); loadPage({ id: $(this).data('id') }); });
$('#addBtn').on('click',function(){ openEditor(null); });
<?php if($edit): ?>
loadPage({ id: <?php echo (int)$edit['id']; ?> });
<?php endif; ?>
$('#cancel').on('click',closeEditor);
// Only a click that begins outside: pulling the corner may end there.
$('#editorOverlay').on('mousedown',function(e){ if(e.target === this) closeEditor(); });

function setHeaderImage(path){
    $('#header_image').val(path);
    if(path){
        $('#headerImagePreview').html('<img src="../../'+path+'" style="max-width:200px;">');
    }else{
        $('#headerImagePreview').empty();
    }
}

$('#uploadHeaderBtn').on('click',function(){
    $('#headerImageFile').click();
});

$('#headerImageFile').on('change',function(){
    var file=this.files[0];
    if(!file)return;
    var fd=new FormData();
    fd.append('upload_header_image',1);
    fd.append('header_image',file);
    fetch('custom_pages.php',{method:'POST',body:fd}).then(r=>r.json()).then(function(res){
        if(res.error){ alert(res.error); return; }
        setHeaderImage(res.path);
    });
});

$('#selectHeaderBtn').on('click',function(){
    fetch('custom_pages.php?list_header_images=1').then(r=>r.json()).then(function(list){
        var select=$('#headerImageList');
        if(select.data('picker')){
            select.data('picker').destroy();
        }
        select.empty();
        list.forEach(function(name){
            $('<option>').val(name).attr('data-img-src','../../images/headers/custom_pages/'+name).appendTo(select);
        });
        select.imagepicker({hide_select:true});
        $('#headerImageDialog').dialog({
            modal:true,
            width:600,
            buttons:{
                'Select':function(){
                    var selected=select.val();
                    if(selected){
                        var fd=new FormData();
                        fd.append('select_header_image',1);
                        fd.append('image',selected);
                        fetch('custom_pages.php',{method:'POST',body:fd}).then(r=>r.json()).then(function(res){
                            setHeaderImage(res.path);
                        });
                    }
                    $(this).dialog('close');
                },
                'Cancel':function(){
                    $(this).dialog('close');
                }
            }
        });
    });
}); // End click handler

}); // End document.ready
</script>
<?php include 'admin_footer.php'; ?>
