<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/admin_auth.php';
cms_require_permission('manage_store');
$db = cms_get_db();
require_once __DIR__ . '/admin_popup.php';

$page = max(1, (int)($_GET['p'] ?? 1));
$per = 25;
$offset = ($page - 1) * $per;
$stmt = $db->prepare('SELECT * FROM store_apps ORDER BY appid LIMIT :lim OFFSET :off');
$stmt->bindValue(':lim', $per, PDO::PARAM_INT);
$stmt->bindValue(':off', $offset, PDO::PARAM_INT);
$stmt->execute();
$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
$total = (int)$db->query('SELECT COUNT(*) FROM store_apps')->fetchColumn();

 $export = $_GET['export'] ?? '';
 if ($export === 'csv' || $export === 'json') {
     $dataStmt = $db->query('SELECT appid,name,developer,price,availability FROM store_apps ORDER BY appid');
     $data = $dataStmt->fetchAll(PDO::FETCH_ASSOC);
     $file = 'products.' . ($export === 'csv' ? 'csv' : 'json');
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

 $tbodyHtml = '';
 foreach ($rows as $r) {
     $tbodyHtml .= '<tr>';
     $tbodyHtml .= '<td>' . $r['appid'] . '</td>';
     $imgs = json_decode($r['images'] ?: '[]', true);
     $imgTag = '';
    if ($imgs) {
        $img = htmlspecialchars($imgs[0]);
        $imgTag = '<img src="../../storefront/images/apps/' . $r['appid'] . '/screenshots/' . $img . '" width="40">';
    }
     $tbodyHtml .= '<td>' . $imgTag . '</td>';
     $tbodyHtml .= '<td>' . htmlspecialchars((string)$r['name']) . '</td>';
     $tbodyHtml .= '<td>' . htmlspecialchars((string)$r['developer']) . '</td>';
    $tbodyHtml .= '<td>' . $r['price'] . '</td>';
    $tbodyHtml .= '<td>' . htmlspecialchars((string)$r['availability']) . '</td>';
    $tbodyHtml .= '<td>';
    $tbodyHtml .= '<button class="btn btn-primary edit-btn" data-id="' . $r['appid'] . '">Edit</button> ';
    $tbodyHtml .= '<button class="btn btn-danger delete-btn" data-id="' . $r['appid'] . '">Delete</button>';
    $tbodyHtml .= '</td>';
    $tbodyHtml .= '</tr>';
}

 $pages = (int)ceil($total / $per);
 $paginationHtml = str_replace('<div class="pagination">', '<div class="pagination" data-page="' . (int)$page . '" data-pages="' . (int)$pages . '">', cms_admin_pagination((int)$page, (int)$pages, [], '', 'p'));

 if (isset($_GET['ajax'])) {
     header('Content-Type: application/json');
     echo json_encode(['tbody' => $tbodyHtml, 'pagination' => $paginationHtml]);
     exit;
 }
 
require_once 'admin_header.php';
?>
<h2>Store Products</h2>
<p class="page-description" style="color:#666;margin-bottom:15px;">Manage storefront product/game listings.</p>
<p>
    <a class="btn btn-secondary" href="storefront_products.php?export=csv">Export CSV</a>
    <a class="btn btn-secondary" href="storefront_products.php?export=json">Export JSON</a>
    <button id="addProduct" class="btn btn-success">Add Product</button>
</p>
<table class="table">
<tr><th>ID</th><th>Image</th><th>Name</th><th>Developer</th><th>Price</th><th>Avail</th><th></th></tr>
<tbody id="products-body">
<?php echo $tbodyHtml; ?>
</tbody>
</table>
<?php echo $paginationHtml; ?>
<div id="product-modal" class="modal" style="display:none"></div>
<style>
.modal{position:fixed;top:0;left:0;width:100%;height:100%;background:rgba(0,0,0,0.6);overflow:auto;z-index:1000;}
.modal .modal-content{background:#fff;margin:5% auto;padding:20px;width:80%;}
</style>
<script>
function loadProducts(p){
    $.get('storefront_products.php',{ajax:1,p:p},function(res){
        $('#products-body').html(res.tbody);
        $('.pagination').replaceWith(res.pagination);
        bindPagination();
    },'json');
}
function bindPagination(){
    $('.pagination').on('click','a',function(e){
        e.preventDefault();
        var p=$(this).data('page');
        loadProducts(p);
    });
}
function bindRowActions(){
    $('#products-body').on('click','.edit-btn',function(){
        var id=$(this).data('id');
        $('#product-modal').load('storefront_product.php?ajax=1&id='+id,function(){
            $('#product-modal').show();
            bindForm(id);
        });
    });
    $('#products-body').on('click','.delete-btn',function(){
        var id=$(this).data('id');
        if(confirm('Delete this product?')){
            $.post('storefront_product.php',{ajax:1,delete_app:id},function(){
                loadProducts($('.pagination').data('page'));
            },'json').fail(function(xhr){
                alert((xhr.responseJSON&&xhr.responseJSON.error)||'This did not work. Please try again later.');
                loadProducts($('.pagination').data('page'));
            });
        }
    });
}
// id: the product being changed, 0 for a new one. The App ID in the form may be a new one.
function bindForm(id){
    $('#product-form').off('submit').on('submit',function(e){
        e.preventDefault();
        var data=new FormData(this);
        data.append('ajax',1);
        data.append('save',1); // FormData leaves the button out
        $.ajax({url:'storefront_product.php?id='+id,type:'POST',data:data,processData:false,contentType:false,dataType:'json',error:function(xhr){ alert((xhr.responseJSON&&xhr.responseJSON.error)||'This did not work. Please try again later.'); },success:function(){
            $('#product-modal').hide().empty();
            loadProducts($('.pagination').data('page'));
        }});
    });
    $('#product-modal').off('click','.cancel-btn').on('click','.cancel-btn',function(){ $('#product-modal').hide().empty(); });
}
$(function(){
    bindPagination();
    bindRowActions();
    $('#addProduct').on('click',function(){
        $('#product-modal').load('storefront_product.php?ajax=1',function(){
            $('#product-modal').show();
            bindForm(0);
        });
    });
});
</script>
<?php include 'admin_footer.php'; ?>
