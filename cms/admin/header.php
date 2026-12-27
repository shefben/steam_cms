<?php
require_once __DIR__ . '/../admin_files.php';
cms_admin_guard(['manage_settings']);
require_once 'admin_header.php';
$base = cms_base_url();
$default_logo = file_exists(__DIR__.'/../content/logo.png') ? $base.'/cms/content/logo.png' : $base.'/img/steam_logo_onblack.gif';
$json = cms_get_setting('header_config', null);
$data = $json?json_decode($json,true):['logo'=>$default_logo,'buttons'=>[]];
if(!$data) $data=['logo'=>$default_logo,'buttons'=>[]];
if(isset($_POST['reorder']) && isset($_POST['order'])){
    $indices = array_map('intval', explode(',', $_POST['order']));
    $buttons = $data['buttons'];
    $reordered = [];
    foreach($indices as $i){
        if(isset($buttons[$i])) $reordered[] = $buttons[$i];
    }
    $data['buttons'] = $reordered;
    cms_set_setting('header_config', json_encode($data));
    if(isset($_SERVER['HTTP_X_REQUESTED_WITH'])){
        echo 'ok';
    }
    exit;
}
if(isset($_POST['save'])){
    $logo = trim($_POST['logo']);
    $buttons = $_POST['buttons'] ?? [];
    $out = [];
    $errors = [];
    foreach($buttons as $i=>$b){
        if(isset($b['delete'])) continue;
        if(trim($b['url'])=='' && trim(($b['img']??''))=='' && trim(($b['text']??''))=='') continue;

        $img = trim($b['img']);
        $hover = trim($b['hover']);
        foreach(['img_file'=>'', 'hover_file'=>'hover_'] as $field=>$part){
            $upload = [];
            foreach(['name','tmp_name','error','size'] as $k) $upload[$k] = $_FILES[$field][$k][$i] ?? null;
            if(($upload['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) continue;
            // A picture that cannot be stored is left out: the button keeps the one it had.
            try {
                $url = '/cms/content/'.cms_admin_store_picture($upload, CMS_ROOT.'/cms/content', 'btn_'.(int)$i.'_'.$part.time());
                if($field === 'img_file') $img = $url; else $hover = $url;
            } catch(DomainException $e){
                $errors[] = $e->getMessage();
            } catch(RuntimeException $e){
                cms_log_php_error('exception', $e->getMessage(), $e->getFile(), $e->getLine());
                $errors[] = 'A picture could not be stored.';
            }
        }
        $out[] = [
            'url'=>trim($b['url']),
            'img'=>$img,
            'hover'=>$hover,
            'alt'=>trim($b['alt']),
            'text'=>trim($b['text'])
        ];
    }
    $data = ['logo'=>$logo,'buttons'=>$out];
    cms_set_setting('header_config', json_encode($data));
}
if(isset($_POST['add'])){
    $data['buttons'][] = ['url'=>'','img'=>'','hover'=>'','alt'=>'','text'=>''];
}
?>
<h2>Edit Header</h2>
<?php foreach(array_unique($errors ?? []) as $e): ?><p role="alert" style="color:#b00;"><?php echo htmlspecialchars($e); ?></p><?php endforeach; ?>
<p class="page-description" style="color:#666;margin-bottom:15px;">Configure the site header logo and navigation buttons.</p>
<p>Current logo:</p>
<?php $logo = $data['logo']; if($logo && $logo[0]=='/') $logo = $base.$logo; ?>
<img src="<?php echo htmlspecialchars($logo); ?>" id="logo-preview" alt="logo" style="max-height:40px"><br>
<form method="post" enctype="multipart/form-data">
<?php echo cms_admin_token_field(); ?>
Logo URL: <input type="text" name="logo" id="logo-url" value="<?php echo htmlspecialchars($data['logo']); ?>" size="50"><br><br>
<table id="buttons-table" class="data-table">
<thead><tr><th></th><th>Preview</th><th>URL</th><th>Text</th><th>Image</th><th>Hover</th><th>Alt</th><th>Delete</th></tr></thead>
<tbody>
<?php foreach($data['buttons'] as $i=>$b): ?>
<tr class="button-row" data-index="<?php echo $i; ?>">
<td class="handle">☰</td>
<td>
<?php if(!empty($b['img'])): ?>
    <img src="<?php echo htmlspecialchars($b['img']); ?>" data-hover="<?php echo htmlspecialchars($b['hover']); ?>" class="preview" style="max-height:24px">
<?php else: ?>
    <span class="text-preview preview"><?php echo htmlspecialchars($b['text'] ?: $b['url']); ?></span>
<?php endif; ?>
</td>
<td><input type="text" name="buttons[<?php echo $i; ?>][url]" value="<?php echo htmlspecialchars($b['url']); ?>"></td>
<td><input type="text" name="buttons[<?php echo $i; ?>][text]" value="<?php echo htmlspecialchars($b['text'] ?? ''); ?>"></td>
<td><input type="hidden" name="buttons[<?php echo $i; ?>][img]" value="<?php echo htmlspecialchars($b['img']); ?>"><input type="file" name="img_file[<?php echo $i; ?>]" class="img-file"></td>
<td><input type="hidden" name="buttons[<?php echo $i; ?>][hover]" value="<?php echo htmlspecialchars($b['hover']); ?>"><input type="file" name="hover_file[<?php echo $i; ?>]" class="hover-file"></td>
<td><input type="text" name="buttons[<?php echo $i; ?>][alt]" value="<?php echo htmlspecialchars($b['alt']); ?>"></td>
<td><input type="checkbox" name="buttons[<?php echo $i; ?>][delete]"></td>
</tr>
<?php endforeach; ?>
</tbody>
</table>
<br>
<button type="button" id="add-button" class="btn btn-primary">Add Button</button>
<input type="submit" name="save" value="Save" class="btn btn-success">
</form>
<script>
$(function(){
    var tbody = document.querySelector('#buttons-table tbody');
    function sendOrder(){
        var ids=[];
        tbody.querySelectorAll('tr').forEach(function(tr){ids.push(tr.dataset.index);});
        var data=new URLSearchParams();
        data.set('reorder','1');
        data.set('csrf_token',<?php echo json_encode(cms_get_csrf_token()); ?>);
        data.set('order',ids.join(','));
        fetch('header.php',{method:'POST',body:data});
    }
    new Sortable(tbody, {handle: '.handle', onEnd: sendOrder});

    $('#add-button').on('click', function(){
        var idx = $('#buttons-table tbody tr').length;
        var row = `<tr class="button-row" data-index="${idx}">
            <td class="handle">☰</td>
            <td><span class="text-preview preview"></span></td>
            <td><input type="text" name="buttons[${idx}][url]"></td>
            <td><input type="text" name="buttons[${idx}][text]"></td>
            <td><input type="hidden" name="buttons[${idx}][img]"><input type="file" name="img_file[${idx}]" class="img-file"></td>
            <td><input type="hidden" name="buttons[${idx}][hover]"><input type="file" name="hover_file[${idx}]" class="hover-file"></td>
            <td><input type="text" name="buttons[${idx}][alt]"></td>
            <td><input type="checkbox" name="buttons[${idx}][delete]"></td>
        </tr>`;
        $('#buttons-table tbody').append(row);
    });

    $(document).on('change','.img-file',function(){
        var img = this.files[0];
        var row = $(this).closest('tr');
        if(img){
            if(!row.find('img.preview').length){
                row.find('.preview').replaceWith('<img class="preview" style="max-height:24px">');
            }
            var reader = new FileReader();
            reader.onload = function(e){
                row.find('img.preview').attr('src',e.target.result);
            };
            reader.readAsDataURL(img);
        }
    });

    $(document).on('change','.hover-file',function(){
        var img = this.files[0];
        var row = $(this).closest('tr');
        if(img){
            if(!row.find('img.preview').length){
                row.find('.preview').replaceWith('<img class="preview" style="max-height:24px">');
            }
            var reader = new FileReader();
            reader.onload = function(e){
                row.find('img.preview').attr('data-hover',e.target.result);
            };
            reader.readAsDataURL(img);
        }
    });

    $(document).on('input','input[type="text"]',function(){
        var row=$(this).closest('tr');
        var text=row.find('input[name*="[text]"]').val() || row.find('input[name*="[url]"]').val();
        row.find('.text-preview').text(text);
    });

    $(document).on('mouseenter','img.preview',function(){
        var hover=$(this).data('hover');
        if(hover){ $(this).data('orig',$(this).attr('src')).attr('src',hover); }
    }).on('mouseleave','img.preview',function(){
        var orig=$(this).data('orig');
        if(orig){ $(this).attr('src',orig); }
    });
});
</script>
<p><a href="index.php">Back</a></p>
<?php include 'admin_footer.php'; ?>
