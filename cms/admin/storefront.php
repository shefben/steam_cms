<?php
require_once 'admin_header.php';
cms_require_permission('manage_store');
$db = cms_get_db();
$featured = json_decode(cms_get_setting('store_featured','{}'), true) ?: [];

if(isset($_POST['save_featured'])){
    $featured = [
        'top'=>(int)$_POST['feat_top'],
        'middle'=>(int)$_POST['feat_middle'],
        'bottom_left'=>(int)$_POST['feat_bottom_left'],
        'bottom_right'=>(int)$_POST['feat_bottom_right']
    ];
    cms_set_setting('store_featured', json_encode($featured));
    cms_set_setting('store_featured_active', '1');
    cms_clear_selective_cache('storefront');
}
if (isset($_POST['reset_featured'])) {
    cms_set_setting('store_featured_active', '0');
    cms_clear_selective_cache('storefront');
}
$featuredActive = cms_get_setting('store_featured_active', '0') === '1';

?>
<h2>Featured Items</h2>
<p class="page-description" style="color:#666;margin-bottom:15px;">The four featured games of the 2005 - 2007 store pages.</p>
<div id="main">
<form method="post" style="margin-top:10px">
  <fieldset style="border:1px solid #ccc;padding:10px;width:340px;">
    <legend>Featured Apps</legend>
    <p style="margin:0 0 8px;font-size:12px;">The four featured capsules of the 2005 - 2007 storefront pages
      (<?php echo $featuredActive ? '<strong>in use</strong> - these games replace the capsules set in Index Capsule Management' : 'not in use - the pages show their capsules; saving puts these picks in place'; ?>).
      2008+ store fronts: <a href="storefront_home.php">Store Front Home</a>.</p>
    <?php $app_opts = $db->query('SELECT appid,name,images FROM store_apps ORDER BY name')->fetchAll(PDO::FETCH_ASSOC); ?>
    <div class="feat">
      <label>Top<br><input type="text" class="filter" data-select="ftop"><br>
      <select id="ftop" name="feat_top" size="5">
        <?php foreach($app_opts as $a): $im=json_decode($a['images']?:'[]',true);$img=$im? $im[0] : '';?><option value="<?php echo $a['appid']?>" data-img="<?php echo $img?>" <?php if(($featured['top']??0)==$a['appid']) echo 'selected';?>><?php echo $a['appid'].' - '.htmlspecialchars($a['name'])?></option><?php endforeach; ?>
      </select></label>
      <img id="img_ftop" style="display:none;position:absolute;z-index:1000"/>
    </div>
    <div class="feat">
      <label>Middle<br><input type="text" class="filter" data-select="fmid"><br>
      <select id="fmid" name="feat_middle" size="5">
        <?php foreach($app_opts as $a): $im=json_decode($a['images']?:'[]',true);$img=$im? $im[0] : '';?><option value="<?php echo $a['appid']?>" data-img="<?php echo $img?>" <?php if(($featured['middle']??0)==$a['appid']) echo 'selected';?>><?php echo $a['appid'].' - '.htmlspecialchars($a['name'])?></option><?php endforeach; ?>
      </select></label>
      <img id="img_fmid" style="display:none;position:absolute;z-index:1000"/>
    </div>
    <div class="feat">
      <label>Bottom Left<br><input type="text" class="filter" data-select="fbl"><br>
      <select id="fbl" name="feat_bottom_left" size="5">
        <?php foreach($app_opts as $a): $im=json_decode($a['images']?:'[]',true);$img=$im? $im[0] : '';?><option value="<?php echo $a['appid']?>" data-img="<?php echo $img?>" <?php if(($featured['bottom_left']??0)==$a['appid']) echo 'selected';?>><?php echo $a['appid'].' - '.htmlspecialchars($a['name'])?></option><?php endforeach; ?>
      </select></label>
      <img id="img_fbl" style="display:none;position:absolute;z-index:1000"/>
    </div>
    <div class="feat">
      <label>Bottom Right<br><input type="text" class="filter" data-select="fbr"><br>
      <select id="fbr" name="feat_bottom_right" size="5">
        <?php foreach($app_opts as $a): $im=json_decode($a['images']?:'[]',true);$img=$im? $im[0] : '';?><option value="<?php echo $a['appid']?>" data-img="<?php echo $img?>" <?php if(($featured['bottom_right']??0)==$a['appid']) echo 'selected';?>><?php echo $a['appid'].' - '.htmlspecialchars($a['name'])?></option><?php endforeach; ?>
      </select></label>
      <img id="img_fbr" style="display:none;position:absolute;z-index:1000"/>
    </div>
    <div style="clear:both"><input type="submit" name="save_featured" value="Save Featured" class="btn btn-primary">
      <?php if ($featuredActive): ?><input type="submit" name="reset_featured" value="Use the capsules instead" class="btn"><?php endif; ?></div>
  </fieldset>
</form>
</div>
<script>
$(function () {
  $('.filter').on('input', function () {
    var sel = $('#' + $(this).data('select') + ' option');
    var val = $(this).val().toLowerCase();
    sel.each(function () {
      var t = $(this).text().toLowerCase();
      $(this).toggle(t.indexOf(val) >= 0);
    });
  });

  $('select[id^=f]').on('change mousemove', function (e) {
    var opt = $(this).find('option:selected');
    var img = opt.data('img');
    var target = '#img_' + this.id;
    if (img) {
      $(target).attr('src', '../../archived_steampowered/2005/storefront/screenshots/' + img)
               .css({ top: e.pageY + 5, left: e.pageX + 5 }).show();
    }
  });

  $('select[id^=f]').on('mouseleave', function () {
    $('#img_' + this.id).hide();
  });
});
</script>
<?php include 'admin_footer.php'; ?>
