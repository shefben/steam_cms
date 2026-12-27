<?php
require_once __DIR__ . '/../admin_guard.php';
cms_admin_check_size();
$isAjax = isset($_GET['ajax']) || isset($_POST['ajax']);
if(!$isAjax){
    require_once 'admin_header.php';
} else {
    // For AJAX requests, we still need to include the core dependencies
    // and handle admin session validation
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_start();
    }
    require_once __DIR__ . '/../db.php';
    require_once __DIR__ . '/../template_engine.php';
    
    // Handle admin session validation for AJAX requests (copied from admin_header.php)
    try {
        if (!cms_current_admin()) {
            if (isset($_COOKIE['cms_admin_token'])) {
                $uid = cms_validate_admin_token($_COOKIE['cms_admin_token']);
                if ($uid) {
                    session_regenerate_id(true);
                    $_SESSION['admin_id'] = $uid;
                }
            }
            if (!cms_current_admin()) {
                if($isAjax){ echo '<div class="modal-content"><p>Session expired. Please refresh and log in again.</p></div>'; exit; }
                $ret = urlencode($_SERVER['REQUEST_URI']);
                header('Location: ../login.php?return=' . $ret);
                exit;
            }
        }
        cms_require_permission('manage_store');
    } catch (PDOException $e) {
        // The pop-up shows the answer as it is.
        http_response_code(503);
        echo '<div class="modal-content"><p>The database cannot be reached at the moment. Please try again later.</p></div>';
        exit;
    }
}
cms_require_permission('manage_store');
require_once __DIR__ . '/../admin_files.php';
$db = cms_get_db();
$appid = (int)($_GET['id'] ?? $_POST['id'] ?? 0);
$isNew = $appid === 0;
$imgDir = $isNew ? '' : cms_app_screenshot_fs_dir($appid);
$publicImg = $isNew ? '' : rtrim(cms_base_url(), '/') . '/storefront/images/apps/' . $appid . '/screenshots/';
$headerDir = $isNew ? '' : cms_app_header_fs_dir($appid);
$publicHeader = $isNew ? '' : rtrim(cms_base_url(), '/') . '/storefront/apps/' . $appid . '/headers/';
if(!$isNew){
    $stmt = $db->prepare('SELECT * FROM store_apps WHERE appid=?');
    $stmt->execute([$appid]);
    $app = $stmt->fetch(PDO::FETCH_ASSOC);
    if(!$app){
        if($isAjax && isset($_POST['save'])){
            http_response_code(400);
            header('Content-Type: application/json');
            exit(json_encode(['success'=>false, 'error'=>'This product no longer exists. Nothing was saved.']));
        }
        if($isAjax){ echo '<div class="modal-content"><p>Unknown app.</p></div>'; exit; }
        echo '<p>Unknown app.</p>';
        include 'admin_footer.php';
        exit;
    }
    $screens = cms_get_app_screenshots($appid);
} else {
    $app = ['appid'=>'','name'=>'','price'=>'','developer'=>'','availability'=>'','description'=>'','metacritic'=>'','metacritic_url'=>'','trailer_url'=>'','hide_trailer'=>0,'sysreq_min'=>'','sysreq_rec'=>'','main_image'=>'','is_preload'=>0,'preload_start'=>'','preload_end'=>'','show_metascore'=>0];
    $screens = [];
}

if(isset($_GET['list']) && !$isNew){
    $dir = $_GET['list'] === 'headers' ? $headerDir : $imgDir;
    $files = [];
    if($dir && is_dir($dir)){
        foreach(glob($dir.'*') as $f){ $files[] = basename($f); }
    }
    header('Content-Type: application/json');
    echo json_encode($files);
    exit;
}

// Tables with rows of a product, whether or not the database links them. Older
// installs have developer_apps; since then store_apps.developer holds the name.
$product_tables = function() use ($db): array {
    $tables = ['subscription_apps.appid', 'app_categories.appid', 'store_capsules.appid', 'store_screenshots.appid'];
    if($db->query("SHOW TABLES LIKE 'developer_apps'")->fetchColumn() !== false) $tables[] = 'developer_apps.appid';
    $linked = $db->query("SELECT CONCAT(TABLE_NAME, '.', COLUMN_NAME) FROM information_schema.KEY_COLUMN_USAGE WHERE TABLE_SCHEMA = DATABASE()
        AND REFERENCED_TABLE_SCHEMA = DATABASE() AND REFERENCED_TABLE_NAME = 'store_apps' AND REFERENCED_COLUMN_NAME = 'appid'")->fetchAll(PDO::FETCH_COLUMN);
    return array_map(fn(string $t): array => explode('.', $t), array_unique(array_merge($tables, $linked)));
};
// Holds a product until the transaction ends, so that nobody changes or deletes it meanwhile.
$lock_product = function(int $id) use ($db): void {
    $stmt = $db->prepare('SELECT 1 FROM store_apps WHERE appid=? FOR UPDATE');
    $stmt->execute([$id]);
    if(!$stmt->fetchColumn()) throw new DomainException('This product no longer exists.');
};
if(isset($_POST['delete_app'])){
    $id = (int)$_POST['delete_app'];
    $tables = array_intersect(['subscription_apps', 'app_categories', 'store_capsules', 'store_screenshots', 'developer_apps'], array_column($product_tables(), 0));
    $db->beginTransaction();
    try {
        $lock_product($id);
        foreach($tables as $table) $db->prepare("DELETE FROM `$table` WHERE appid=?")->execute([$id]);
        $db->prepare('DELETE FROM store_apps WHERE appid=?')->execute([$id]);
        $db->commit();
    } catch (Throwable $e) {
        if($db->inTransaction()) $db->rollBack();
        $known = $e instanceof DomainException;
        if(!$known) cms_log_php_error('exception', $e->getMessage(), $e->getFile(), $e->getLine());
        http_response_code($known ? 400 : 500);
        header('Content-Type: application/json');
        exit(json_encode(['success'=>false, 'error'=>$known ? $e->getMessage() : 'The product could not be deleted. Nothing was changed.']));
    }
    if($isAjax){ echo json_encode(['success'=>true]); exit; }
}

if(isset($_POST['add_screens']) && !$isNew){
    $files = array_map('basename', (array)$_POST['add_screens']);
    $max_ord = 0;
    foreach ($screens as $s) {
        if ($s['ord'] > $max_ord) {
            $max_ord = $s['ord'];
        }
    }
    $added = [];
    foreach ($files as $f) {
        if (!$f) {
            continue;
        }
        $max_ord++;
        cms_set_app_screenshot($appid, $f, false, $max_ord);
        $id = (int)$db->lastInsertId();
        $added[] = ['id' => $id, 'filename' => $f, 'url' => $publicImg . $f];
    }
    if ($isAjax) {
        header('Content-Type: application/json');
        echo json_encode(['success' => true, 'screens' => $added]);
        exit;
    }
}
if(!$screens && !empty($app['images'])){
    $list = json_decode($app['images'], true) ?: [];
    $o = 1;
    foreach($list as $img){
        cms_set_app_screenshot($appid, $img, 0, $o++);
    }
    $screens = cms_get_app_screenshots($appid);
}

if(isset($_POST['save'])){
    $new_id = (int)$_POST['appid'];
    $imgDir = cms_app_screenshot_fs_dir($new_id);
    $publicImg = rtrim(cms_base_url(), '/') . '/storefront/images/apps/' . $new_id . '/screenshots/';
    $headerDir = cms_app_header_fs_dir($new_id);
    $publicHeader = rtrim(cms_base_url(), '/') . '/storefront/apps/' . $new_id . '/headers/';
    $name    = trim($_POST['name']);
    $price   = floatval($_POST['price']);
    $desc    = trim($_POST['description']);
    $dev_id  = (int)$_POST['developer'];
    $dev_name = $db->prepare('SELECT name FROM store_developers WHERE id=?');
    $dev_name->execute([$dev_id]);
    $dev_name = $dev_name->fetchColumn();
    $avail   = $_POST['availability'];
    $meta    = trim($_POST['metacritic']);
    $meta_url = trim($_POST['metacritic_url'] ?? '');
    $min_req = trim($_POST['sysreq_min']);
    $rec_req = trim($_POST['sysreq_rec']);
    $show_ms = isset($_POST['show_metascore']) ? 1 : 0;
    $trailer = trim($_POST['trailer_url']);
    $hide_trailer = isset($_POST['hide_trailer']) ? 1 : 0;
    $is_preload = isset($_POST['is_preload']) ? 1 : 0;
    $pre_start = $_POST['preload_start'] ?: null;
    $pre_end   = $_POST['preload_end'] ?: null;

    $main_image = $_POST['main_image_existing'] ?? ($app['main_image'] ?? '');
    // All pictures are checked before anything is stored or saved.
    $sent = fn(array $upload): bool => $upload['error'] !== UPLOAD_ERR_NO_FILE;
    $pictures = [];
    if(is_array($_FILES['screenshots']['name'] ?? null)){
        foreach($_FILES['screenshots']['name'] as $i=>$n){
            $pictures[] = ['name'=>$n, 'tmp_name'=>$_FILES['screenshots']['tmp_name'][$i], 'error'=>$_FILES['screenshots']['error'][$i], 'size'=>$_FILES['screenshots']['size'][$i]];
        }
    }
    $pictures = array_filter($pictures, $sent);
    $header = isset($_FILES['main_image']) && $sent($_FILES['main_image']) ? $_FILES['main_image'] : null;
    // The product, its rows and its pictures: all of it or nothing.
    $save_error = '';
    $stored = [];
    try {
        if($new_id <= 0) throw new DomainException('Please enter an App ID.');
        $taken = $db->prepare('SELECT 1 FROM store_apps WHERE appid=?');
        $taken->execute([$new_id]);
        if($new_id !== $appid && $taken->fetchColumn()) throw new DomainException('There is already a product with this App ID.');
        array_map('cms_admin_picture_type', array_merge($pictures, $header ? [$header] : []));

        $db->beginTransaction();
        if(!$isNew){
            $lock_product($appid);
            $screens = cms_get_app_screenshots($appid);
        }
        if($isNew){
            // First, as the rows of the screenshots need it. The rest follows below.
            $db->prepare('INSERT INTO store_apps(appid) VALUES(?)')->execute([$new_id]);
        }elseif($new_id !== $appid){
            // The database does not let a number change that other rows refer to:
            // copy the product, move those rows, then delete the old one.
            $columns = array_diff($db->query('SHOW COLUMNS FROM store_apps')->fetchAll(PDO::FETCH_COLUMN), ['appid']);
            $columns = '`' . implode('`, `', $columns) . '`';
            $db->prepare("INSERT INTO store_apps(appid, $columns) SELECT ?, $columns FROM store_apps WHERE appid=?")->execute([$new_id, $appid]);
            foreach($product_tables() as [$table, $column]){
                $db->prepare("UPDATE `$table` SET `$column`=? WHERE `$column`=?")->execute([$new_id, $appid]);
            }
            $db->prepare('UPDATE store_apps SET parent_appid=? WHERE parent_appid=?')->execute([$new_id, $appid]);
            // Tables of the store without a link in the database. The imported catalogue
            // (games and what belongs to it) keeps its numbers.
            $there = fn(string $table): bool => $db->query("SHOW TABLES LIKE '$table'")->fetchColumn() !== false;
            if($there('storefront_home_items')){
                $db->prepare('UPDATE storefront_home_items SET appid=? WHERE appid=?')->execute([$new_id, $appid]);
            }
            if($there('store_free_items')){
                // One entry of each kind for a number.
                $both = $db->prepare('SELECT 1 FROM store_free_items a JOIN store_free_items b ON b.content_type = a.content_type WHERE a.appid=? AND b.appid=? LIMIT 1');
                $both->execute([$appid, $new_id]);
                if($both->fetchColumn()) throw new DomainException("The free items already have another entry for App ID $new_id.");
                $db->prepare('UPDATE store_free_items SET appid=? WHERE appid=?')->execute([$new_id, $appid]);
            }
            if($there('app_links')){
                // A link that the new number has already is the same link: the older one goes.
                foreach(['appid', 'linked_appid'] as $column){
                    $db->prepare("UPDATE IGNORE app_links SET $column=? WHERE $column=?")->execute([$new_id, $appid]);
                    $db->prepare("DELETE FROM app_links WHERE $column=?")->execute([$appid]);
                }
                $db->prepare('DELETE FROM app_links WHERE appid=? AND linked_appid=?')->execute([$new_id, $new_id]);
            }
            $db->prepare('DELETE FROM store_apps WHERE appid=?')->execute([$appid]);
            // The pictures lie in folders named after the number.
            $take = function(string $from, string $to, string $file) use (&$stored): string {
                if($file !== basename($file) || !is_file($from.$file)) return $file;
                if(!is_dir($to) && !@mkdir($to, 0755, true) && !is_dir($to)) throw new RuntimeException("Could not create the folder $to");
                if(is_file($to.$file) && md5_file($to.$file) === md5_file($from.$file)) return $file;
                $name = file_exists($to.$file) ? cms_admin_take_name(rtrim($to, '/'), pathinfo($file, PATHINFO_FILENAME), pathinfo($file, PATHINFO_EXTENSION)) : $file;
                $stored[] = $to.$name;
                if(!copy($from.$file, $to.$name)) throw new RuntimeException("Could not copy $from$file");
                return $name;
            };
            $main_image = $take(cms_app_header_fs_dir($appid), $headerDir, (string)$main_image);
            foreach(cms_get_app_screenshots($new_id) as $s){
                $db->prepare('UPDATE store_screenshots SET filename=? WHERE id=?')->execute([$take(cms_app_screenshot_fs_dir($appid), $imgDir, (string)$s['filename']), $s['id']]);
            }
        }

        $base = fn(array $upload): string => pathinfo($upload['name'], PATHINFO_FILENAME);
        if($header){
            $main_image = cms_admin_store_picture($header, rtrim($headerDir, '/'), $base($header));
            $stored[] = $headerDir.$main_image;
        }
        $max_ord = max([0, ...array_column($screens, 'ord')]);
        foreach($screens as $s){
            $db->prepare('UPDATE store_screenshots SET hidden=? WHERE id=? AND appid=?')->execute([empty($_POST['hide'][$s['id']]) ? 0 : 1, $s['id'], $new_id]);
        }
        foreach($pictures as $picture){
            $file = cms_admin_store_picture($picture, rtrim($imgDir, '/'), $base($picture));
            $stored[] = $imgDir.$file;
            cms_set_app_screenshot($new_id, $file, false, ++$max_ord);
        }
        foreach($_POST['delete'] ?? [] as $id=>$val){
            $db->prepare('DELETE FROM store_screenshots WHERE id=? AND appid=?')->execute([$id, $new_id]);
        }
        $images = array_column(cms_get_app_screenshots($new_id), 'filename');

        $upd = $db->prepare('UPDATE store_apps SET name=?,price=?,description=?,developer=?,availability=?,show_metascore=?,metacritic=?,metacritic_url=?,sysreq_min=?,sysreq_rec=?,trailer_url=?,hide_trailer=?,is_preload=?,preload_start=?,preload_end=?,images=?,main_image=? WHERE appid=?');
        $upd->execute([$name,$price,$desc,$dev_name,$avail,$show_ms,$meta,$meta_url,$min_req,$rec_req,$trailer,$hide_trailer,$is_preload,$pre_start,$pre_end,json_encode($images),$main_image,$new_id]);
        $db->prepare('DELETE FROM subscription_apps WHERE appid=?')->execute([$new_id]);
        foreach($_POST['packages'] ?? [] as $sub){
            $db->prepare('INSERT INTO subscription_apps(subid,appid) VALUES(?,?)')->execute([(int)$sub,$new_id]);
        }
        $db->prepare('DELETE FROM app_categories WHERE appid=?')->execute([$new_id]);
        foreach($_POST['categories'] ?? [] as $cat){
            $db->prepare('INSERT INTO app_categories(appid,category_id) VALUES(?,?)')->execute([$new_id,(int)$cat]);
        }
        $db->commit();
    } catch (DomainException $e) {
        $save_error = $e->getMessage() . ' The product was not saved.';
        http_response_code(400);
    } catch (Throwable $e) {
        cms_log_php_error('exception', $e->getMessage(), $e->getFile(), $e->getLine());
        $save_error = ($e instanceof RuntimeException && !$e instanceof PDOException ? 'A picture could not be stored. ' : '') . 'The product was not saved.';
        http_response_code(500);
    }
    if($save_error !== ''){
        if($db->inTransaction()) $db->rollBack();
        // They belong to nothing now.
        foreach($stored as $file) @unlink($file);
        if($isAjax){
            header('Content-Type: application/json');
            exit(json_encode(['success'=>false, 'error'=>$save_error]));
        }
        echo '<p role="alert" style="color:#b00;">'.htmlspecialchars($save_error).'</p><p><a href="storefront_product.php?id='.$appid.'">Back</a></p>';
        include 'admin_footer.php';
        exit;
    }
    if($isAjax){
        echo json_encode(['success'=>true]);
    }else{
        header('Location: storefront_products.php');
    }
    exit;
}
 $developers = $db->query('SELECT id,name FROM store_developers ORDER BY name')->fetchAll(PDO::FETCH_ASSOC);
 $dev_id = $db->prepare('SELECT id FROM store_developers WHERE name=?');
 $dev_id->execute([$app['developer']]);
 $cur_dev = $dev_id->fetchColumn();
 $images = array_column($screens, 'filename');
 $packages = $db->query('SELECT subid,name FROM subscriptions ORDER BY name')->fetchAll(PDO::FETCH_ASSOC);
 $cur_packs = $db->prepare('SELECT subid FROM subscription_apps WHERE appid=?');
 $cur_packs->execute([$appid]);
 $cur_packs = $cur_packs->fetchAll(PDO::FETCH_COLUMN);
 $categories = $db->query('SELECT id,name FROM store_categories WHERE visible=1 ORDER BY ord')->fetchAll(PDO::FETCH_ASSOC);
 $cur_cats = $db->prepare('SELECT category_id FROM app_categories WHERE appid=?');
 $cur_cats->execute([$appid]);
 $cur_cats = $cur_cats->fetchAll(PDO::FETCH_COLUMN);

ob_start();
?>
<h2><?php echo $isNew ? 'Add Product' : 'Edit Product'; ?></h2>
<p class="page-description" style="color:#666;margin-bottom:15px;">Add or edit a single storefront product/game entry.</p>
<form id="product-form" method="post" enctype="multipart/form-data">
<label>App ID <input type="text" name="appid" value="<?php echo $app['appid']?>"></label><br>
<?php if(!$isNew): ?><small style="color:#666">A new App ID takes the store's entries along. The imported game catalogue (games, their media and details) keeps the old number.</small><br><?php endif; ?>
<label>Name <input type="text" name="name" value="<?php echo htmlspecialchars($app['name'])?>"></label><br>
<label>Price <input type="text" name="price" value="<?php echo $app['price']?>"></label><br>
<label>Developer <select name="developer">
<?php foreach($developers as $d): ?>
<option value="<?php echo $d['id']?>" <?php if($d['id']==$cur_dev) echo 'selected';?>><?php echo htmlspecialchars($d['name'])?></option>
<?php endforeach; ?>
</select></label><br>
<label>Availability <select name="availability">
<?php foreach(['Available','n/a','Comming Soon','New release'] as $opt): ?>
<option value="<?php echo $opt?>" <?php if($opt==$app['availability']) echo 'selected';?>><?php echo $opt?></option>
<?php endforeach; ?>
</select></label><br>
<label>Description<br><textarea name="description" rows="5" cols="60"><?php echo htmlspecialchars($app['description'])?></textarea></label>
<br><label>Metascore <input type="text" name="metacritic" value="<?php echo htmlspecialchars($app['metacritic'])?>"></label>
<br><label>Metascore URL <input type='text' name='metacritic_url' value='<?php echo htmlspecialchars($app['metacritic_url'] ?? '')?>'></label>
<br><label>Trailer URL <input type='text' name='trailer_url' value='<?php echo htmlspecialchars($app['trailer_url'] ?? '')?>'></label>
<br><label><input type="checkbox" name="hide_trailer" value="1" <?php if(!empty($app['hide_trailer'])) echo 'checked'; ?>> Hide trailer link</label>
<br><label>Upload Trailer <input type="file" name="trailer_file"></label>
<br><label>Minimum Requirements<br><textarea name="sysreq_min" rows="3" cols="60"><?php echo htmlspecialchars($app['sysreq_min'])?></textarea></label>
<br><label>Recommended Requirements<br><textarea name="sysreq_rec" rows="3" cols="60"><?php echo htmlspecialchars($app['sysreq_rec'])?></textarea></label>
<div>
 <button type="button" id="mainImageBtn" class="btn btn-secondary">Select Main Image</button>
 <input type="hidden" name="main_image_existing" id="main_image_existing" value="<?php echo htmlspecialchars($app['main_image']); ?>">
 <?php if($app['main_image']): ?>
  <div id="main-image-preview"><img src="<?php echo $publicHeader . $app['main_image']; ?>" width="100"></div>
 <?php else: ?>
  <div id="main-image-preview"></div>
 <?php endif; ?>
</div>
<div>
 <input type="file" id="screenshotsUpload" name="screenshots[]" multiple style="display:none">
 <button type="button" id="screenshotsBtn" class="btn btn-secondary">Add Screenshot</button>
</div>
<div class="screenshot-list">
<?php foreach($screens as $sc): ?>
 <div class="shot-item">
  <img src="<?php echo $publicImg . $sc['filename']; ?>" width="100" alt="screenshot">
  <div><?php echo htmlspecialchars($sc['filename']); ?></div>
  <label>Hide <input type="checkbox" name="hide[<?php echo $sc['id']; ?>]" value="1" <?php echo $sc['hidden']?'checked':''; ?>></label>
  <label>Delete <input type="checkbox" name="delete[<?php echo $sc['id']; ?>]" value="1"></label>
 </div>
<?php endforeach; ?>
</div>
<br><label><input type="checkbox" name="is_preload" value="1" <?php if($app['is_preload']) echo 'checked'; ?>> Is preload</label>
<br>Preload Start <input type="date" name="preload_start" value="<?php echo htmlspecialchars($app['preload_start']); ?>">
<br>Preload End <input type="date" name="preload_end" value="<?php echo htmlspecialchars($app['preload_end']); ?>">
<br><label>Packages<br><select name="packages[]" multiple size="5">
<?php foreach($packages as $p): $sel=in_array($p['subid'],$cur_packs)?'selected':''; ?>
<option value="<?php echo $p['subid']; ?>" <?php echo $sel; ?>><?php echo htmlspecialchars($p['name']); ?></option>
<?php endforeach; ?>
</select></label>
<br><strong>Categories:</strong><br>
<?php foreach($categories as $c): $checked=in_array($c['id'],$cur_cats)?'checked':''; ?>
<label><input type="checkbox" name="categories[]" value="<?php echo $c['id']; ?>" <?php echo $checked; ?>> <?php echo htmlspecialchars($c['name']); ?></label><br>
<?php endforeach; ?>
<br><label><input type="checkbox" name="show_metascore" value="1" <?php if($app['show_metascore']) echo 'checked';?>> Show Metascore</label>
<div>
</div>
<button type="submit" name="save" class="btn btn-primary">Save</button>
<button type="button" class="btn btn-secondary cancel-btn">Cancel</button>
</form>
<div id="image-upload-modal" class="modal" style="display:none">
  <div class="modal-content">
    <button type="button" id="upload-new" class="btn btn-secondary">Upload Image</button>
    <button type="button" id="choose-existing" class="btn btn-secondary">Choose Existing Image</button>
    <input type="file" id="hidden-upload" name="main_image" form="product-form" style="display:none">
  </div>
</div>
<div id="existing-images-modal" class="modal" style="display:none">
  <div class="modal-content">
    <select id="existing-image-select" class="image-picker show-html"></select>
    <button type="button" id="existing-image-save" class="btn btn-primary">Save</button>
    <button type="button" class="btn btn-secondary cancel-btn">Cancel</button>
  </div>
</div>
<div id="screenshot-upload-modal" class="modal" style="display:none">
  <div class="modal-content">
    <button type="button" id="upload-screenshot-new" class="btn btn-secondary">Upload Image</button>
    <button type="button" id="choose-screenshot-existing" class="btn btn-secondary">Choose Existing Image</button>
  </div>
</div>
<div id="existing-screens-modal" class="modal" style="display:none">
  <div class="modal-content">
    <select id="existing-screens-select" multiple class="image-picker show-html"></select>
    <button type="button" id="existing-screens-save" class="btn btn-primary">Save</button>
    <button type="button" class="btn btn-secondary cancel-btn">Cancel</button>
  </div>
</div>
<link rel="stylesheet" href="css/image-picker.css">
<script src="js/image-picker.min.js"></script>
<script>
function initImagePicker(){
  $('#mainImageBtn').on('click',function(){ $('#image-upload-modal').show(); });
  $('#upload-new').on('click',function(){ $('#hidden-upload').click(); });
  $('#hidden-upload').on('change',function(){
    $('#image-upload-modal').hide();
    if(this.files && this.files[0]){
      var reader=new FileReader();
      reader.onload=function(e){ $('#main-image-preview').html('<img src="'+e.target.result+'" width="100">'); };
      reader.readAsDataURL(this.files[0]);
    }
  });
  $('#choose-existing').on('click',function(){
    $.get('storefront_product.php',{ajax:1,list:'headers',id:<?php echo $appid; ?>},function(files){
      var sel=$('#existing-image-select').empty();
      $.each(files,function(i,f){ sel.append('<option data-img-src="<?php echo $publicHeader; ?>'+f+'" value="'+f+'">'+f+'</option>'); });
      sel.imagepicker();
      $('#existing-images-modal').show();
    },'json');
  });
  $('#existing-image-save').on('click',function(){
    var val=$('#existing-image-select').val();
    if(val){
      $('#main_image_existing').val(val);
      $('#main-image-preview').html('<img src="<?php echo $publicHeader; ?>'+val+'" width="100">');
    }
    $('#existing-images-modal').hide();
    $('#image-upload-modal').hide();
  });
  $('#screenshotsBtn').on('click',function(){ $('#screenshot-upload-modal').show(); });
  $('#upload-screenshot-new').on('click',function(){ $('#screenshotsUpload').click(); });
  $('#screenshotsUpload').on('change',function(){ $('#screenshot-upload-modal').hide(); });
  $('#choose-screenshot-existing').on('click',function(){
    $.get('storefront_product.php',{ajax:1,list:'screenshots',id:<?php echo $appid; ?>},function(files){
      var sel=$('#existing-screens-select').empty();
      $.each(files,function(i,f){ sel.append('<option data-img-src="<?php echo $publicImg; ?>'+f+'" value="'+f+'">'+f+'</option>'); });
      sel.imagepicker();
      $('#existing-screens-modal').show();
    },'json');
  });
  $('#existing-screens-save').on('click',function(){
    var vals=$('#existing-screens-select').val() || [];
    if(vals.length){
      $.post('storefront_product.php',{ajax:1,id:<?php echo $appid; ?>,add_screens:vals},function(res){
        if(res.success){
          $.each(res.screens,function(i,s){
            var item=$('<div class="shot-item"><img src="'+s.url+'" width="100" alt="screenshot"><div>'+s.filename+'</div><label>Hide <input type="checkbox" name="hide['+s.id+']" value="1"></label><label>Delete <input type="checkbox" name="delete['+s.id+']" value="1"></label></div>');
            $('.screenshot-list').append(item);
          });
        }
      },'json');
    }
    $('#existing-screens-modal').hide();
    $('#screenshot-upload-modal').hide();
  });
  $(document).on('click','.modal .cancel-btn',function(e){ e.stopPropagation(); $(this).closest('.modal').hide(); });
}
$(function(){ initImagePicker(); });
</script>
<?php
$form = ob_get_clean();
if($isAjax){
    echo '<div class="modal-content">'.$form.'</div>';
    exit;
}
echo $form;
include 'admin_footer.php';
