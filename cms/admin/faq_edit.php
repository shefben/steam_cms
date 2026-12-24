<?php
$faqid1=isset($_GET['faqid1'])?(int)$_GET['faqid1']:0;
$faqid2=isset($_GET['faqid2'])?(int)$_GET['faqid2']:0;
require_once 'admin_header.php';
cms_require_permission(($faqid1&&$faqid2)?'faq_edit':'faq_add');
$db=cms_get_db();
require_once __DIR__.'/../faq_pages.php';
cms_faq_ensure_modified_column($db);
cms_faq_ensure_pinned_column($db);
if($faqid1&&$faqid2){
    $stmt=$db->prepare('SELECT * FROM faq_content WHERE faqid1=? AND faqid2=?');
    $stmt->execute([$faqid1,$faqid2]);
    $faq=$stmt->fetch(PDO::FETCH_ASSOC);
    if(!$faq){echo 'FAQ not found';include 'admin_footer.php';exit;}
}else{
    $faq=['catid1'=>'','catid2'=>'','title'=>'','body'=>'','pinned'=>0];
}
if(isset($_POST['save'])){
    if(!cms_verify_csrf($_POST['csrf_token'] ?? '')){
        http_response_code(400);
        echo 'Invalid CSRF token';
        include 'admin_footer.php';
        exit;
    }
    $pinned=!empty($_POST['pinned']);
    $cat=explode(',',$_POST['category']);
    $title=$_POST['title'];
    $body=$_POST['body'];
    if($faqid1&&$faqid2){
        cms_faq_update($db,$faqid1,$faqid2,$cat,$title,$body);
        cms_faq_set_pinned($db,$faqid1,$faqid2,$pinned);
        cms_admin_log('Updated FAQ '.$faqid1.'-'.$faqid2);
    }else{
        $t=microtime(true);$sec=floor($t);$usec=(int)(($t-$sec)*1e6);$faqid1=$sec;$faqid2=$usec*100;
        $db->prepare('INSERT INTO faq_content(catid1,catid2,faqid1,faqid2,title,body,pinned) VALUES(?,?,?,?,?,?,?)')
            ->execute([$cat[0],$cat[1],$faqid1,$faqid2,$title,$body,$pinned?1:0]);
        cms_admin_log('Created FAQ '.$faqid1.'-'.$faqid2);
    }
    cms_faq_clear_page_cache();
    header('Location: faq.php');
    exit;
}
$cats=$db->query('SELECT * FROM faq_categories ORDER BY name')->fetchAll(PDO::FETCH_ASSOC);
?>
<h2><?php echo $faqid1? 'Edit':'Add'; ?> FAQ</h2>
<p class="page-description" style="color:#666;margin-bottom:15px;">Add or edit an individual FAQ entry.</p>
<form method="post">
<input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(cms_get_csrf_token()); ?>">
Category:
<select name="category">
<?php foreach($cats as $c): $sel=($c['id1']==$faq['catid1']&&$c['id2']==$faq['catid2'])?'selected':'';?>
<option value="<?php echo $c['id1'].','.$c['id2']; ?>" <?php echo $sel; ?>><?php echo htmlspecialchars($c['name']); ?></option>
<?php endforeach; ?>
</select><br><br>
<label><input type="checkbox" name="pinned" value="1"<?php if(!empty($faq['pinned'])) echo ' checked'; ?>> Pinned (first in its category, with a yellow square)</label><br><br>
Title:<br>
<input type="text" name="title" value="<?php echo htmlspecialchars($faq['title']); ?>"><br><br>
Body:<br>
<textarea name="body" id="faq-body" rows="10"><?php echo htmlspecialchars($faq['body']); ?></textarea><br>
<input type="submit" name="save" value="Save">
</form>
<script src="https://cdn.ckeditor.com/4.16.2/standard/ckeditor.js"></script>
<script>
CKEDITOR.replace('faq-body', {baseHref: '/' });
</script>
<p><a href="faq.php">Back</a></p>
<?php include 'admin_footer.php'; ?>
