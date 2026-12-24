<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/admin_auth.php';
cms_require_any_permission(['manage_faq','faq_add','faq_edit','faq_delete']);
$db=cms_get_db();
require_once __DIR__.'/faq_order.php';
require_once __DIR__.'/../faq_pages.php';
cms_faq_ensure_modified_column($db);
cms_faq_ensure_pinned_column($db);

$export = $_GET['export'] ?? '';
if ($export === 'csv' || $export === 'json') {
    cms_require_permission('faq_edit');
    $data = $db->query('SELECT faqid1,faqid2,catid1,catid2,title,body,views,modified,pinned FROM faq_content ORDER BY faqid1,faqid2')->fetchAll(PDO::FETCH_ASSOC);
    $file = 'faq.' . ($export === 'csv' ? 'csv' : 'json');
    if ($export === 'csv') {
        header('Content-Type: text/csv');
        header('Content-Disposition: attachment; filename=' . $file);
        $out = fopen('php://output', 'w');
        if ($data) {
            fputcsv($out, array_keys($data[0]));
            foreach ($data as $r) {
                fputcsv($out, $r);
            }
        }
        fclose($out);
    } else {
        header('Content-Type: application/json');
        header('Content-Disposition: attachment; filename=' . $file);
        echo json_encode($data);
    }
    exit;
}

if(isset($_POST['reorder']) && isset($_POST['order'])){
    cms_save_faq_order($_POST['order'], isset($_SERVER['HTTP_X_REQUESTED_WITH']));
    exit;
}
if(isset($_POST['delete'])){
    cms_require_permission('faq_delete');
    $stmt=$db->prepare('DELETE FROM faq_content WHERE faqid1=? AND faqid2=?');
    $stmt->execute([$_POST['faqid1'],$_POST['faqid2']]);
    cms_admin_log('Deleted FAQ '.$_POST['faqid1'].'-'.$_POST['faqid2']);
}

if (isset($_GET['getfaq'])) {
    cms_require_permission('faq_edit');
    $stmt = $db->prepare('SELECT catid1,catid2,title,body,pinned FROM faq_content WHERE faqid1=? AND faqid2=?');
    $stmt->execute([(int)$_GET['faqid1'], (int)$_GET['faqid2']]);
    header('Content-Type: application/json');
    echo json_encode($stmt->fetch(PDO::FETCH_ASSOC));
    exit;
}

// Pin and save answer in JSON; both can move a question to the top of its list.
if (isset($_POST['set_pinned']) || isset($_POST['ajax_save'])) {
    $error = null;
    if (!cms_verify_csrf($_POST['csrf_token'] ?? '')) {
        $error = [400, 'Invalid CSRF token.'];
    } elseif (isset($_POST['set_pinned']) && !cms_has_permission('faq_edit')) {
        $error = [403, 'Access denied.'];
    }
    if ($error) {
        http_response_code($error[0]);
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => $error[1]]);
        exit;
    }
}

if (isset($_POST['set_pinned'])) {
    $faqid1 = (int)($_POST['faqid1'] ?? 0);
    $faqid2 = (int)($_POST['faqid2'] ?? 0);
    $pinned = $_POST['set_pinned'] === '1';
    cms_faq_set_pinned($db, $faqid1, $faqid2, $pinned);
    cms_admin_log(($pinned ? 'Pinned' : 'Unpinned') . ' FAQ '.$faqid1.'-'.$faqid2);
    cms_faq_clear_page_cache();
    header('Content-Type: application/json');
    echo json_encode(['success' => true, 'pinned' => $pinned]);
    exit;
}

if (isset($_POST['ajax_save'])) {
    $faqid1 = (int)($_POST['faqid1'] ?? 0);
    $faqid2 = (int)($_POST['faqid2'] ?? 0);
    $cat = explode(',', $_POST['category']);
    $title = $_POST['title'];
    $body  = $_POST['body'];
    $pinned = !empty($_POST['pinned']);
    if ($faqid1 && $faqid2) {
        cms_require_permission('faq_edit');
        cms_faq_update($db, $faqid1, $faqid2, $cat, $title, $body);
        cms_faq_set_pinned($db, $faqid1, $faqid2, $pinned);
        cms_admin_log('Updated FAQ '.$faqid1.'-'.$faqid2);
    } else {
        cms_require_permission('faq_add');
        $t = microtime(true);
        $sec = floor($t);
        $usec = (int)(($t - $sec) * 1e6);
        $faqid1 = $sec;
        $faqid2 = $usec * 100;
        $db->prepare('INSERT INTO faq_content(catid1,catid2,faqid1,faqid2,title,body,pinned) VALUES(?,?,?,?,?,?,?)')
            ->execute([$cat[0], $cat[1], $faqid1, $faqid2, $title, $body, $pinned ? 1 : 0]);
        cms_admin_log('Created FAQ '.$faqid1.'-'.$faqid2);
    }
    cms_faq_clear_page_cache();
    $catstmt = $db->prepare('SELECT name FROM faq_categories WHERE id1=? AND id2=?');
    $catstmt->execute([$cat[0], $cat[1]]);
    $catname = $catstmt->fetchColumn() ?: '';
    header('Content-Type: application/json');
    echo json_encode([
        'success' => true,
        'faqid1' => $faqid1,
        'faqid2' => $faqid2,
        'catid1' => $cat[0],
        'catid2' => $cat[1],
        'catname' => $catname,
        'title' => $title,
        'body' => $body,
        'pinned' => $pinned
    ]);
    exit;
}

require_once 'admin_header.php';

$rows=$db->query('SELECT f.*,c.name as catname FROM faq_content f JOIN faq_categories c ON c.id1=f.catid1 AND c.id2=f.catid2 ORDER BY c.name,title')->fetchAll(PDO::FETCH_ASSOC);
$cats=$db->query('SELECT * FROM faq_categories ORDER BY name')->fetchAll(PDO::FETCH_ASSOC);
$order = cms_get_setting('faq_order','');
$order = $order !== '' ? explode(',', $order) : [];
usort($rows,function($a,$b) use($order){
    $ia = array_search($a['faqid1'].'-'.$a['faqid2'],$order);
    $ib = array_search($b['faqid1'].'-'.$b['faqid2'],$order);
    if($ia===false) $ia = PHP_INT_MAX;
    if($ib===false) $ib = PHP_INT_MAX;
    return $ia <=> $ib;
});
$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = 15;
$total = count($rows);
$pages = max(1, (int)ceil($total/$perPage));
$rows = array_slice($rows, ($page-1)*$perPage, $perPage);
?>
<h2>FAQs</h2>
<p class="page-description" style="color:#666;margin-bottom:15px;">Manage frequently asked questions shown on the support pages, including categories and display order.</p>
<?php if(cms_has_permission('faq_edit') || cms_has_permission('faq_add')): ?>
<p>
    <?php if(cms_has_permission('faq_edit')): ?>
    <a class="btn btn-secondary" href="faq.php?export=csv">Export CSV</a>
    <a class="btn btn-secondary" href="faq.php?export=json">Export JSON</a>
    <?php endif; ?>
    <?php if(cms_has_permission('faq_add')): ?>
    <a class="btn btn-secondary" href="faq_import.php">Import</a>
    <?php endif; ?>
</p>
<?php endif; ?>

<?php if(cms_has_permission('faq_add')): ?>
<p><button type="button" id="add-faq" class="btn btn-primary">Add FAQ</button></p>
<?php endif; ?>
<form id="faqOrder" method="post">
<input type="hidden" name="order" id="faq-order">
<table id="faq-table" class="data-table">
<thead><tr><th></th><th>Category</th><th>Title</th><th>Views</th><th>Pinned</th><th>Actions</th></tr></thead>
<tbody id="faq-body">
<?php foreach($rows as $r): ?>
<tr data-id="<?php echo $r['faqid1'].'-'.$r['faqid2']; ?>">
<td class="handle">☰</td>
<td><?php echo htmlspecialchars($r['catname']); ?></td>
<td><?php echo htmlspecialchars($r['title']); ?></td>
<td><?php echo (int)$r['views']; ?></td>
<td class="pin-cell" data-pinned="<?php echo (int)$r['pinned']; ?>"></td>
<td>
<?php if(cms_has_permission('faq_edit')): ?>
    <button type="button" class="btn btn-primary edit-btn" data-faqid1="<?php echo $r['faqid1']; ?>" data-faqid2="<?php echo $r['faqid2']; ?>">Edit</button>
<?php endif; ?>
<?php if(cms_has_permission('faq_delete')): ?>
    <form method="post" style="display:inline"><input type="hidden" name="faqid1" value="<?php echo $r['faqid1']; ?>"><input type="hidden" name="faqid2" value="<?php echo $r['faqid2']; ?>"><input type="submit" name="delete" value="Delete"></form>
<?php endif; ?>
</td>
</tr>
<?php endforeach; ?>
</tbody>
</table>
<button type="button" id="save-faq" class="btn btn-success">Save Order</button>
</form>
<div class="pagination">
<?php if($page>1): ?><a href="?page=<?php echo $page-1; ?>">&laquo; Prev</a><?php endif; ?>
<?php for($i=1;$i<=$pages;$i++): ?>
<a href="?page=<?php echo $i; ?>"<?php if($i==$page) echo ' class="current"'; ?>><?php echo $i; ?></a>
<?php endfor; ?>
<?php if($page<$pages): ?><a href="?page=<?php echo $page+1; ?>">Next &raquo;</a><?php endif; ?>
</div>
<div id="faq-modal" style="display:none;position:fixed;top:0;left:0;width:100%;height:100%;background:rgba(0,0,0,0.7);z-index:1000;justify-content:center;align-items:center;" aria-modal="true" role="dialog">
<div class="modal" style="background:white;border-radius:8px;padding:0;width:90%;max-width:600px;box-shadow:0 4px 12px rgba(0,0,0,0.3);">
<form id="faq-form">
    <input type="hidden" name="faqid1" id="faqid1">
    <input type="hidden" name="faqid2" id="faqid2">
    <div style="padding:20px;border-bottom:1px solid #ddd;"><h3 id="faqModalTitle" style="margin:0;">Add FAQ</h3></div>
    <div class="modal-body" style="padding:20px;max-height:600px;overflow-y:auto;">
    <div style="margin-bottom:12px;"><label style="display:block;margin-bottom:4px;font-weight:bold;">Category:</label>
        <select name="category" id="faq-category" style="width:100%;padding:8px;">
            <?php foreach($cats as $c): ?>
            <option value="<?php echo $c['id1'].','.$c['id2']; ?>"><?php echo htmlspecialchars($c['name']); ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div style="margin-bottom:12px;"><label><input type="checkbox" name="pinned" id="faq-pinned" value="1"> Pinned (first in its category, with a yellow square)</label></div>
    <div style="margin-bottom:12px;"><label style="display:block;margin-bottom:4px;font-weight:bold;">Title:</label><input type="text" name="title" id="faq-title" style="width:100%;padding:8px;"></div>
    <div style="margin-bottom:12px;"><label style="display:block;margin-bottom:4px;font-weight:bold;">Body:</label><textarea name="body" id="faq-text" rows="10" style="width:100%;padding:8px;"></textarea></div>
    </div>
    <div class="modal-footer" style="padding:15px 20px;border-top:1px solid #ddd;display:flex;justify-content:flex-end;gap:10px;">
        <button type="button" id="faq-cancel" class="btn" style="padding:8px 16px;border:1px solid #ccc;border-radius:4px;background:#f5f5f5;cursor:pointer;">Cancel</button>
        <button type="submit" class="btn btn-primary" style="padding:8px 16px;border:none;border-radius:4px;background:#007bff;color:white;cursor:pointer;">Save</button>
    </div>
    <input type="hidden" name="ajax_save" value="1">
</form>
</div>
</div>
<script src="https://cdn.ckeditor.com/4.16.2/standard/ckeditor.js"></script>
<script>
document.addEventListener('DOMContentLoaded',function(){
    var body=document.getElementById('faq-body');
    var csrfToken='<?php echo htmlspecialchars(cms_get_csrf_token(), ENT_QUOTES); ?>';
    var canPin=<?php echo cms_has_permission('faq_edit') ? 'true' : 'false'; ?>;
    // Marker and pin/unpin button of one row.
    function showPinned(cell,pinned){
        cell.dataset.pinned=pinned?'1':'0';
        cell.innerHTML=pinned?'<img src="../../images/square2.gif" alt=""> Pinned ':'';
        if(canPin){
            var b=document.createElement('button');
            b.type='button';b.className='btn btn-secondary pin-btn';b.textContent=pinned?'Unpin':'Pin';
            cell.appendChild(b);
        }
    }
    body.querySelectorAll('.pin-cell').forEach(function(c){showPinned(c,c.dataset.pinned==='1');});
    body.addEventListener('click',function(e){
        if(!e.target.classList.contains('pin-btn')) return;
        var cell=e.target.closest('td'),id=e.target.closest('tr').dataset.id.split('-');
        var data=new URLSearchParams({set_pinned:cell.dataset.pinned==='1'?'0':'1',faqid1:id[0],faqid2:id[1],csrf_token:csrfToken});
        e.target.disabled=true;
        fetch('faq.php',{method:'POST',body:data}).then(r=>r.json()).then(function(res){
            if(!res.success) throw new Error(res.message);
            showPinned(cell,res.pinned);
        }).catch(function(err){e.target.disabled=false;alert('Could not change the pin: '+err.message);});
    });
    function sendOrder(){
        var ids=[];
        body.querySelectorAll('tr').forEach(function(tr){ids.push(tr.dataset.id);});
        var data=new URLSearchParams();
        data.set('reorder','1');
        data.set('order',ids.join(','));
        fetch('faq.php',{method:'POST',body:data});
    }
    new Sortable(body,{handle:'.handle',onEnd:sendOrder});
    document.getElementById('save-faq').addEventListener('click',function(e){
        e.preventDefault();
        sendOrder();
    });

    var modal=document.getElementById('faq-modal');
    var form=document.getElementById('faq-form');
    var addBtn=document.getElementById('add-faq');
    var cancelBtn=document.getElementById('faq-cancel');
    var editor=CKEDITOR.replace('faq-text', {baseHref: '/' });

    function openModal(faq){
        document.getElementById('faqModalTitle').textContent = faq ? 'Edit FAQ' : 'Add FAQ';
        document.getElementById('faqid1').value=faq?faq.faqid1:'';
        document.getElementById('faqid2').value=faq?faq.faqid2:'';
        document.getElementById('faq-category').value=faq?(faq.catid1+','+faq.catid2):'';
        document.getElementById('faq-title').value=faq?faq.title:'';
        document.getElementById('faq-pinned').checked=!!faq&&Number(faq.pinned)===1;
        editor.setData(faq?faq.body:'');
        modal.style.display='flex';
    }
    modal.addEventListener('click',function(e){
        if(e.target.id === 'faq-modal'){ modal.style.display='none'; }
    });
    if(addBtn){addBtn.addEventListener('click',function(){openModal(null);});}
    body.addEventListener('click',function(e){
        if(e.target.classList.contains('edit-btn')){
            var btn=e.target;
            fetch('faq.php?getfaq=1&faqid1='+btn.dataset.faqid1+'&faqid2='+btn.dataset.faqid2)
                .then(r=>r.json())
                .then(function(res){
                    res.faqid1=btn.dataset.faqid1;
                    res.faqid2=btn.dataset.faqid2;
                    openModal(res);
                });
        }
    });
    cancelBtn.addEventListener('click',function(){modal.style.display='none';});
    form.addEventListener('submit',function(e){
        e.preventDefault();
        var data=new FormData(form);
        data.set('body',editor.getData());
        data.set('csrf_token',csrfToken);
        fetch('faq.php',{method:'POST',body:data})
            .then(r=>r.json())
            .then(function(res){
                if(res.success){
                    modal.style.display='none';
                    var id=res.faqid1+'-'+res.faqid2;
                    var tr=body.querySelector('tr[data-id="'+id+'"]');
                    if(!tr){
                        tr=document.createElement('tr');
                        tr.dataset.id=id;
                        var td1=document.createElement('td');td1.className='handle';td1.textContent='☰';tr.appendChild(td1);
                        var td2=document.createElement('td');tr.appendChild(td2);
                        var td3=document.createElement('td');tr.appendChild(td3);
                        var td4=document.createElement('td');td4.textContent='0';tr.appendChild(td4);
                        var tdp=document.createElement('td');tdp.className='pin-cell';tr.appendChild(tdp);
                        var td5=document.createElement('td');
                        <?php if(cms_has_permission('faq_edit')): ?>
                        var eb=document.createElement('button');eb.type='button';eb.className='btn btn-primary edit-btn';eb.textContent='Edit';eb.dataset.faqid1=res.faqid1;eb.dataset.faqid2=res.faqid2;td5.appendChild(eb);
                        <?php endif; ?>
                        <?php if(cms_has_permission('faq_delete')): ?>
                        var df=document.createElement('form');df.method='post';df.style.display='inline';df.innerHTML='<input type="hidden" name="faqid1" value="'+res.faqid1+'"><input type="hidden" name="faqid2" value="'+res.faqid2+'"><input type="submit" name="delete" value="Delete">';td5.appendChild(df);
                        <?php endif; ?>
                        tr.appendChild(td5);
                        body.appendChild(tr);
                    }
                    tr.querySelector('td:nth-child(2)').textContent=res.catname;
                    tr.querySelector('td:nth-child(3)').textContent=res.title;
                    showPinned(tr.querySelector('.pin-cell'),res.pinned);
                }else{
                    alert(res.message||'Could not save the FAQ.');
                }
            });
    });
});
</script>
<?php include 'admin_footer.php'; ?>
