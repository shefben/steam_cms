<?php
require_once __DIR__ . '/../admin_guard.php';
cms_admin_guard(['manage_store']);
require_once __DIR__ . '/../store_capsules.php';
$db = cms_get_db();

// One capsule from the pop-up, without a page around the answer.
if (isset($_POST['update'])) {
    header('Content-Type: application/json');
    try {
        cms_store_capsule_save($_POST['position'] ?? '', $_POST['appid'] ?? 0, $_POST['image'] ?? '');
        cms_admin_log('Changed front page capsule ' . $_POST['position']);
        echo json_encode(['ok' => true]);
    } catch (DomainException $e) {
        http_response_code(400);
        echo json_encode(['ok' => false, 'message' => $e->getMessage()]);
    }
    exit;
}
require_once 'admin_header.php';
$theme = cms_get_setting('theme', '2004');
$is2006 = preg_match('/^200[67]/',$theme) === 1;
if ($is2006) {
    require __DIR__ . '/storefront_main_dynamic.php';
    include 'admin_footer.php';
    return;
}
// 2008+ store fronts are built from storefront_home_items blocks; their
// editor is Store Front Home (this legacy form only reaches 2004/2005 slots).
if ((cms_theme_era_rank($theme) ?? 0) >= 20080) {
    $to = 'storefront_home.php?theme=' . rawurlencode($theme);
    echo '<p>The ' . htmlspecialchars(cms_theme_era_label($theme)) . ' store front home page is edited in '
        . '<a href="' . htmlspecialchars($to) . '">Store Front Home</a>.</p>'
        . '<script>location.replace(' . json_encode($to) . ');</script>';
    include 'admin_footer.php';
    return;
}
$showTabs = $theme === '2007_v2';
$page_slugs = ['all'=>'All Games','browse'=>'Browse Games','search'=>'Search'];
$pages = [];
foreach(array_keys($page_slugs) as $slug){
    $pages[$slug] = cms_get_store_page($slug);
}

if(isset($_POST['save_pages'])){
    foreach($page_slugs as $slug=>$label){
        $title = trim($_POST[$slug.'_title'] ?? '');
        $img   = trim($_POST[$slug.'_image'] ?? '');
        cms_set_store_page($slug, $title, $img);
        $pages[$slug] = ['title' => $title, 'titleimage' => $img];
    }
}

$capsule_error = '';
if (isset($_POST['save_caps'])) {
    try {
        foreach (array_keys(CMS_CAPSULE_POSITIONS) as $pos) {
            $appid = (int)($_POST['appid'][$pos] ?? 0);
            if (!$appid) {
                continue;
            }
            cms_store_capsule_save($pos, $appid);
            $price = trim((string)($_POST['price'][$pos] ?? ''));
            if (is_numeric($price) && $price >= 0) {
                $db->prepare('UPDATE store_apps SET price=? WHERE appid=?')->execute([$price, $appid]);
            }
        }
    } catch (DomainException $e) {
        $capsule_error = $e->getMessage();
    }
}

if ($showTabs && isset($_POST['save_tabs'])) {
    $tabsIn = $_POST['tab'] ?? [];
    foreach ($tabsIn as $i => $tab) {
        $id = (int)($tab['id'] ?? 0);
        if (!empty($tab['delete'])) {
            if ($id) {
                $db->prepare('DELETE FROM storefront_tabs WHERE id=?')->execute([$id]);
                $db->prepare('DELETE FROM storefront_tab_games WHERE tab_id=?')->execute([$id]);
            }
            continue;
        }
        $title = trim($tab['title'] ?? '');
        $ord = $i + 1;
        if ($id) {
            $db->prepare('UPDATE storefront_tabs SET title=?, ord=? WHERE id=?')->execute([$title,$ord,$id]);
        } else {
            $stmt = $db->prepare('INSERT INTO storefront_tabs(theme,title,ord) VALUES(?,?,?)');
            $stmt->execute([$theme,$title,$ord]);
            $id = $db->lastInsertId();
        }
        $db->prepare('DELETE FROM storefront_tab_games WHERE tab_id=?')->execute([$id]);
        if (!empty($tab['games'])) {
            $o=1;
            foreach ($tab['games'] as $appid) {
                $appid = (int)$appid;
                $db->prepare('INSERT INTO storefront_tab_games(tab_id,appid,ord) VALUES(?,?,?)')->execute([$id,$appid,$o++]);
            }
        }
    }
}



$caps = [];
foreach ($db->query('SELECT position, image, appid FROM store_capsules') as $r) {
    $caps[$r['position']] = $r;
}
$capsule_src = static fn(?string $image): string => '../../' . cms_resolve_capsule_image((string)$image);
$apps = $db->query('SELECT appid,name,price,images FROM store_apps ORDER BY name')->fetchAll(PDO::FETCH_ASSOC);
$price_map = [];
foreach ($apps as $a) { $price_map[$a['appid']] = $a['price']; }

$tabs = [];
if ($showTabs) {
    $stmt = $db->prepare('SELECT * FROM storefront_tabs WHERE theme=? ORDER BY ord,id');
    $stmt->execute([$theme]);
    $tabs = $stmt->fetchAll(PDO::FETCH_ASSOC);
    foreach ($tabs as &$t) {
        $g = $db->prepare('SELECT appid FROM storefront_tab_games WHERE tab_id=? ORDER BY ord');
        $g->execute([$t["id"]]);
        $t['games'] = $g->fetchAll(PDO::FETCH_COLUMN);
    }
    unset($t);
}
?>
<h2>Main Page</h2>
<p class="page-description" style="color:#666;margin-bottom:15px;">Manage the storefront homepage content.</p>
<form method="post" style="margin-bottom:15px;">
  <?php echo cms_admin_token_field(); ?>
  <fieldset>
    <legend>Page Titles</legend>
    <table class="table">
      <tr><th>Page</th><th>Title</th><th>Image Path</th></tr>
      <?php foreach($page_slugs as $slug=>$label): ?>
      <tr>
        <td><?php echo $label; ?></td>
        <td><input type="text" name="<?php echo $slug; ?>_title" value="<?php echo htmlspecialchars($pages[$slug]['title']); ?>"></td>
        <td><input type="text" name="<?php echo $slug; ?>_image" value="<?php echo htmlspecialchars($pages[$slug]['titleimage']); ?>"></td>
      </tr>
      <?php endforeach; ?>
    </table>
    <button type="submit" name="save_pages" class="btn btn-primary">Save Titles</button>
  </fieldset>
</form>
<form method="post" style="margin-bottom:15px;">
  <?php echo cms_admin_token_field(); ?>
  <fieldset class="capsule-box-group">
    <legend>Capsule Links</legend>
    <p>These four capsules are on the front page of the 2005 themes.</p>
    <?php if ($capsule_error !== ''): ?><p class="error"><?php echo htmlspecialchars($capsule_error); ?></p><?php endif; ?>
    <?php
      foreach(CMS_CAPSULE_POSITIONS as $p=>[$label]):
      $app = $caps[$p]['appid'] ?? 0;
      $img = $caps[$p]['image'] ?? '';
      $price = $price_map[$app] ?? '';
    ?>
    <div class="capsule-box">
      <img id="preview_<?php echo $p; ?>" src="<?php echo htmlspecialchars($capsule_src($img)); ?>" alt="<?php echo $label; ?> preview" class="capsule-preview">
      <button type="button" class="btn change-btn" data-pos="<?php echo $p; ?>">Change Capsule</button>
      <div>
        <input type="text" class="filter" data-select="sel_<?php echo $p; ?>" placeholder="Filter apps"><br>
        <select id="sel_<?php echo $p; ?>" name="appid[<?php echo $p; ?>]" size="5" class="capsule-select">
          <?php foreach($apps as $a): ?>
          <?php $imgs = json_decode($a['images'] ?? '[]', true); $imgp = $imgs ? $imgs[0] : ''; ?>
          <option value="<?php echo $a['appid']; ?>" data-img="<?php echo htmlspecialchars($imgp); ?>" <?php if($app==$a['appid']) echo 'selected'; ?>><?php echo $a['appid'].' - '.htmlspecialchars($a['name']); ?></option>
          <?php endforeach; ?>
        </select>
        <img id="img_sel_<?php echo $p; ?>" style="display:none;position:absolute;z-index:1000" alt="preview">
        <label>Price <input type="text" name="price[<?php echo $p; ?>]" value="<?php echo htmlspecialchars($price); ?>" size="6"></label>
      </div>
    </div>
    <?php endforeach; ?>
    <button type="submit" name="save_caps" class="btn btn-primary" style="margin-top:10px;">Save Capsules</button>
  </fieldset>
</form>
<div id="caps" style="position:relative;width:590px;height:511px;">
  <?php
      $dimsMap = [];
      foreach (CMS_CAPSULE_POSITIONS as $p => [, $left, $top, $w, $hgt]):
        $dimsMap[$p] = ['width' => $w, 'height' => $hgt];
        $style = "left:{$left}px;top:{$top}px;width:{$w}px;height:{$hgt}px";
        $img=$caps[$p]['image']??'';
        $appid=$caps[$p]['appid']??0;
  ?>
  <img src="<?php echo htmlspecialchars($capsule_src($img)); ?>" data-pos="<?php echo $p?>" data-app="<?php echo $appid?>" style="position:absolute;<?php echo $style; ?>;border:0;cursor:pointer;" alt="<?php echo ucfirst(str_replace('_',' ', $p)); ?> capsule" aria-label="<?php echo ucfirst(str_replace('_',' ', $p)); ?> capsule preview">
  <?php endforeach; ?>
</div>
  <div id="capsuleModal" class="capsule-modal" aria-label="Change capsule">
    <div class="dialog">
      <img id="modalPreview" src="" alt="selected image" style="display:none;max-width:100%;margin-bottom:10px;">
      <div id="capChoose">
        <button type="button" id="btnSelectExisting" class="btn btn-secondary">Choose Existing Image</button>
        <button type="button" id="btnUploadNew" class="btn btn-secondary">Upload New Image</button>
      </div>
      <div id="capExisting" style="display:none;">
        <button type="button" id="selectExistingImg" class="btn btn-secondary">Select Image</button>
        <label>App
          <select id="existingAppid"></select>
        </label>
        <div class="modal-actions">
          <button type="button" id="existingAccept" class="btn btn-primary">Accept</button>
          <button type="button" class="btn btn-secondary cancel">Cancel</button>
        </div>
      </div>
      <div id="capUpload" style="display:none;">
        <label>App <select id="uploadAppid"></select></label><br>
        <input type="file" id="uploadFile" accept="image/png"><br>
        <div id="cropContainer" style="display:none;max-width:100%;margin-top:10px">
          <img id="cropImage" style="max-width:100%;" alt="crop">
        </div><br>
        <div class="modal-actions">
          <button type="button" id="uploadAccept" class="btn btn-primary">OK</button>
          <button type="button" class="btn btn-secondary cancel">Cancel</button>
        </div>
      </div>
    </div>
  </div>
<?php if ($showTabs): ?>
<h3>Spotlight Tabs</h3>
<form method="post" id="tabsForm" style="margin-top:10px;">
  <?php echo cms_admin_token_field(); ?>
 <table class="table" id="tabs-table">
  <thead><tr><th></th><th>Title</th><th>Games</th><th>Remove</th></tr></thead>
  <tbody>
  <?php foreach($tabs as $i=>$t): ?>
   <tr class="tab-row">
    <td class="handle">&#9776;</td>
    <td><input type="text" name="tab[<?php echo $i;?>][title]" value="<?php echo htmlspecialchars($t['title']);?>"></td>
    <td>
      <table class="table games-table"><tbody>
      <?php foreach($t['games'] as $g): ?>
       <tr><td class="handle">&#9776;</td><td>
          <select name="tab[<?php echo $i;?>][games][]">
           <?php foreach($apps as $a): ?>
            <option value="<?php echo $a['appid']; ?>" <?php if($a['appid']==$g) echo 'selected';?>><?php echo $a['appid'].' - '.htmlspecialchars($a['name']); ?></option>
           <?php endforeach; ?>
          </select>
       </td><td><button type="button" class="remove-game btn btn-small">x</button></td></tr>
      <?php endforeach; ?>
      </tbody></table>
      <button type="button" class="add-game btn btn-secondary" data-tab="<?php echo $i;?>">Add Game</button>
    </td>
    <td><button type="button" class="remove-tab btn btn-danger btn-small">Remove</button></td>
    <input type="hidden" name="tab[<?php echo $i;?>][id]" value="<?php echo $t['id']; ?>">
    <input type="hidden" name="tab[<?php echo $i;?>][delete]" value="">
   </tr>
  <?php endforeach; ?>
  </tbody>
 </table>
 <button type="button" id="add-tab" class="btn btn-secondary">Add Tab</button>
 <input type="submit" name="save_tabs" value="Save Tabs" class="btn btn-primary">
</form>
<?php endif; ?>
  <style>
  #capsuleModal {display:none;position:fixed;top:0;left:0;width:100%;height:100%;background:rgba(0,0,0,0.6);align-items:center;justify-content:center;z-index:1000;}
  #capsuleModal .dialog{background:#fff;padding:20px;border:1px solid #333;max-width:600px;}
  </style>
  <link rel="stylesheet" href="css/image-picker.css">
  <link rel="stylesheet" href="<?php echo htmlspecialchars($theme_url); ?>/cropper.min.css">
  <script src="<?php echo htmlspecialchars($theme_url); ?>/js/cropper.min.js"></script>
  <div id="existingImageDialog" title="Select Image" style="display:none;">
    <select id="existingImageList"></select>
  </div>
  <script src="js/image-picker.min.js"></script>
  <script>
  $(function(){
  var apps = <?php echo json_encode($apps);?>;
  var dims = <?php echo json_encode($dimsMap); ?>;
  var cropper = null;
  var csrf = <?php echo json_encode(cms_get_csrf_token()); ?>;
  function capsuleFailed(x){ alert((x.responseJSON && x.responseJSON.message) || 'The capsule could not be saved.'); }
  var selectedFile='';

  function populateAppLists() {
    var opts='';
    $.each(apps,function(i,a){ opts+='<option value="'+a.appid+'">'+a.appid+' - '+$('<div>').text(a.name).html()+'</option>';});
    $('#existingAppid,#uploadAppid').html(opts);
  }
  populateAppLists();

  $('.change-btn').on('click',function(){
    var pos=$(this).data('pos');
    if(cropper){ cropper.destroy(); cropper=null; }
    var src=$('#preview_'+pos).attr('src');
    $('#modalPreview').attr('src',src).show();
    $('#capsuleModal').data('pos',pos).css('display','flex');
    $('#capChoose').show();
    $('#capExisting,#capUpload').hide();
    $('#cropContainer').hide();
    $('#uploadAccept').prop('disabled',true);
  });

  $('#btnSelectExisting').on('click',function(){
    if(cropper){ cropper.destroy(); cropper=null; }
    selectedFile='';
    $('#existingAppid').val('');
    $('#capChoose').hide();
    $('#capExisting').show();
    $('#cropContainer').hide();
    $('#uploadAccept').prop('disabled',false);
  });

  $('#selectExistingImg').on('click',function(){
    $.getJSON('list_capsule_images.php',function(files){
      var opts='';
      $.each(files,function(i,file){
        opts+='<option data-img-src="../../storefront/images/capsules/'+file+'" value="'+file+'">'+file+'</option>';
      });
      $('#existingImageList').html(opts).imagepicker();
      $('#existingImageList').on('change',function(){
        var f=$(this).val();
        if(f){ $('#modalPreview').attr('src','../../storefront/images/capsules/'+f).show(); }
      });
      $('#existingImageDialog').dialog({modal:true,width:600,buttons:{
          'Select': function(){
              selectedFile=$('#existingImageList').val();
              $(this).dialog('close');
          },
          'Cancel': function(){ $(this).dialog('close'); }
      }});
    });
  });

  $('#existingAccept').on('click',function(){
    var pos=$('#capsuleModal').data('pos');
    var file=selectedFile;
    var appid=$('#existingAppid').val();
    if(!file||!appid){ alert('Select image and app'); return; }
    $.post('storefront_main.php',{update:1,position:pos,image:file,appid:appid,csrf_token:csrf},function(){
       $('#preview_'+pos).attr('src','../../storefront/images/capsules/'+file);
       $('#sel_'+pos).val(appid);
       $('img[data-pos='+pos+']').attr('src','../../storefront/images/capsules/'+file).data('app',appid);
       $('#capsuleModal').hide();
       $('#cropContainer').hide();
       $('#uploadAccept').prop('disabled',false);
       if(cropper){ cropper.destroy(); cropper=null; }
    },'json').fail(capsuleFailed);
  });

  $('#btnUploadNew').on('click',function(){
    $('#uploadFile').val('');
    $('#uploadAppid').val('');
    if(cropper){ cropper.destroy(); cropper=null; }
    $('#cropContainer').hide();
    $('#uploadAccept').prop('disabled',true);
    $('#capChoose').hide();
    $('#capUpload').show();
  });

  $('#uploadFile').on('change',function(){
    var pos=$('#capsuleModal').data('pos');
    var file=this.files[0];
    if(!file){
      if(cropper){ cropper.destroy(); cropper=null; }
      $('#cropContainer').hide();
      return;
    }
    var reader=new FileReader();
    reader.onload=function(e){
      $('#cropImage').attr('src',e.target.result);
      $('#modalPreview').attr('src',e.target.result).show();
      $('#cropContainer').show();
      var dw=dims[pos].width, dh=dims[pos].height;
      if(cropper){ cropper.destroy(); }
      cropper=new Cropper(document.getElementById('cropImage'),{aspectRatio:dw/dh,viewMode:1});
      $('#uploadAccept').prop('disabled',false);
    };
    reader.readAsDataURL(file);
  });

  $('#uploadAccept').on('click',function(){
    if($(this).prop('disabled')) return;
    var pos=$('#capsuleModal').data('pos');
    var appid=$('#uploadAppid').val();
    if(!appid||!cropper){ alert('All fields required'); return; }
    var dw=dims[pos].width, dh=dims[pos].height;
    cropper.getCroppedCanvas({width:dw,height:dh}).toBlob(function(blob){
      var fd=new FormData();
      fd.append('csrf_token',csrf);
      fd.append('position',pos);
      fd.append('appid',appid);
      fd.append('file',blob,'capsule.png');
      $.ajax({url:'upload_capsule.php',type:'POST',data:fd,processData:false,contentType:false,dataType:'json',error:capsuleFailed,success:function(d){
         var rel=d.image;
         $('#preview_'+pos).attr('src','../../storefront/images/capsules/'+rel);
         $('#sel_'+pos).val(appid);
         $('img[data-pos='+pos+']').attr('src','../../storefront/images/capsules/'+rel).data('app',appid);
         $('#capsuleModal').hide();
         $('#cropContainer').hide();
         cropper.destroy();
         cropper=null;
      }});
    },'image/png');
  });

  $('.cancel').on('click',function(){
    $('#capsuleModal').hide();
    $('#modalPreview').hide();
    if(cropper){ cropper.destroy(); cropper=null; }
    $('#cropContainer').hide();
    $('#uploadAccept').prop('disabled',false);
  });

  $('#capsuleModal').on('click', function(e){
    if(e.target === this) {
      $(this).hide();
      $('#modalPreview').hide();
      if(cropper){ cropper.destroy(); cropper=null; }
      $('#cropContainer').hide();
      $('#uploadAccept').prop('disabled',false);
    }
  });

  $('.filter').on('input',function(){
    var sel=$('#'+$(this).data('select')+' option');
    var val=$(this).val().toLowerCase();
    sel.each(function(){
      $(this).toggle($(this).text().toLowerCase().indexOf(val)>=0);
    });
  });

  $('.capsule-select').on('mousemove change',function(e){
    var opt=$(this).find('option:selected');
    var img=opt.data('img');
    var tgt='#img_'+this.id;
    if(img){
      $(tgt).attr('src','../archived_steampowered/2005/storefront/screenshots/'+img).css({top:e.pageY+5,left:e.pageX+5}).show();
    }
  });
  $('.capsule-select').on('mouseleave',function(){ $('#img_'+this.id).hide(); });

<?php if ($showTabs): ?>
  var tabIndex = <?php echo count($tabs); ?>;
  function gameRow(idx){
    var opts='';
    $.each(apps,function(i,a){opts+='<option value="'+a.appid+'">'+a.appid+' - '+$('<div>').text(a.name).html()+'</option>';});
    return '<tr><td class="handle">&#9776;</td><td><select name="tab['+idx+'][games][]">'+opts+'</select></td><td><button type="button" class="remove-game btn btn-small">x</button></td></tr>';
  }
  function initTabSort(row){
    Sortable.create($(row).find('.games-table tbody')[0],{handle:'.handle',animation:150});
  }
  $('#add-tab').on('click',function(){
    var idx=tabIndex++;
    var row='<tr class="tab-row">'+
      '<td class="handle">&#9776;</td>'+
      '<td><input type="text" name="tab['+idx+'][title]"></td>'+
      '<td><table class="table games-table"><tbody></tbody></table><button type="button" class="add-game btn btn-secondary" data-tab="'+idx+'">Add Game</button></td>'+
      '<td><button type="button" class="remove-tab btn btn-danger btn-small">Remove</button></td>'+
      '<input type="hidden" name="tab['+idx+'][id]" value="0"><input type="hidden" name="tab['+idx+'][delete]" value="">'+
      '</tr>';
    $('#tabs-table tbody').append(row);
    initTabSort($('#tabs-table tbody tr').last());
  });
  $('#tabsForm').on('click','.add-game',function(){
    var idx=$(this).data('tab');
    $(this).siblings('table').find('tbody').append(gameRow(idx));
  });
  $('#tabsForm').on('click','.remove-game',function(){ $(this).closest('tr').remove(); });
  $('#tabsForm').on('click','.remove-tab',function(){
    $(this).closest('tr').find('input[name$="[delete]"]').val('1');
    $(this).closest('tr').hide();
  });
  Sortable.create(document.querySelector('#tabs-table tbody'),{handle:'.handle',animation:150});
  $('#tabs-table tbody tr').each(function(){initTabSort(this);});
<?php endif; ?>
  });
  </script>
<?php include 'admin_footer.php';?>
