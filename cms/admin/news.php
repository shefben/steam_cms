<?php
require_once 'admin_header.php';
cms_require_any_permission(['manage_news','news_create','news_edit','news_delete']);
$db = cms_get_db();
$titleFilter = trim($_GET['title'] ?? '');
$authorFilter = trim($_GET['author'] ?? '');
$csrfToken = cms_get_csrf_token();
$isAjax = isset($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !cms_verify_csrf($_POST['csrf_token'] ?? '')) {
    http_response_code(400);
    echo 'Invalid CSRF token';
    return;
}
// save new order
if(isset($_POST['reorder']) && isset($_POST['order'])){
    cms_require_permission('news_edit');
    $ids = array_values(array_unique(array_filter(array_map('intval', explode(',', $_POST['order'])))));
    // The page sends the rows it shows: they change places among themselves, all others stay.
    $all = json_decode((string)cms_get_setting('news_order', '[]'), true) ?: [];
    $all = array_values(array_unique(array_merge(array_map('intval', $all), array_map('intval', $db->query('SELECT id FROM news ORDER BY publish_at DESC')->fetchAll(PDO::FETCH_COLUMN)))));
    $places = array_keys(array_intersect($all, $ids));
    foreach (array_values(array_intersect($ids, $all)) as $i => $moved) {
        $all[$places[$i]] = $moved;
    }
    // Up to the last article that was moved; all others follow by date anyway.
    $order = json_encode(array_slice($all, 0, $places ? max($places) + 1 : 0));
    if (strlen($order) > 65000) {
        http_response_code(400);
        exit('Articles this far back in the list cannot be moved.');
    }
    cms_set_setting('news_order', $order);
    cms_admin_log('Reordered news articles');
    if($isAjax){
        echo 'ok';
    }else{
        header('Location: news.php');
    }
    return;
}
// delete
if(isset($_POST['delete'])){
    cms_require_permission('news_delete');
    $stmt = $db->prepare('DELETE FROM news WHERE id=?');
    $delId = (int)$_POST['delete'];
    $stmt->execute([$delId]);
    cms_admin_log('Deleted news article '.$delId);
    if($isAjax){
        header('Content-Type: application/json');
        echo json_encode(['status'=>'ok']);
        return;
    }
}
// change date format
if(isset($_POST['set_date_format'])){
    cms_require_permission('manage_news');
    $val = $_POST['set_date_format'] === 'iso' ? 'iso' : 'long';
    cms_set_setting('news_date_format', $val);
    cms_admin_log('Changed news date format to ' . $val);
    if($isAjax){
        echo 'ok';
    }else{
        header('Location: news.php');
    }
    return;
}
// move up/down by swapping publish dates
if(isset($_GET['move']) && isset($_GET['id'])){
    cms_require_permission('news_edit');
    $id = (int)$_GET['id'];
    $direction = $_GET['move'] === 'up' ? 'up' : ($_GET['move'] === 'down' ? 'down' : null);
    if (!$direction) {
        header('Location: news.php');
        return;
    }
    $posts = $db->query('SELECT id,publish_at FROM news ORDER BY publish_at DESC')->fetchAll(PDO::FETCH_ASSOC);
    $postCount = count($posts);
    
    // Bounds checking to prevent infinite loops
    if ($postCount === 0) {
        header('Location: news.php');
        return;
    }
    
    for($i=0; $i < $postCount; $i++){
        if($posts[$i]['id']==$id){
            try {
                if($direction=='up' && $i>0){
                    $prev = $posts[$i-1];
                    $db->beginTransaction();
                    $db->prepare('UPDATE news SET publish_at=? WHERE id=?')->execute([$prev['publish_at'],$id]);
                    $db->prepare('UPDATE news SET publish_at=? WHERE id=?')->execute([$posts[$i]['publish_at'],$prev['id']]);
                    $db->commit();
                }elseif($direction=='down' && $i < ($postCount-1)){
                    $next = $posts[$i+1];
                    $db->beginTransaction();
                    $db->prepare('UPDATE news SET publish_at=? WHERE id=?')->execute([$next['publish_at'],$id]);
                    $db->prepare('UPDATE news SET publish_at=? WHERE id=?')->execute([$posts[$i]['publish_at'],$next['id']]);
                    $db->commit();
                }
            } catch (Exception $e) {
                if ($db->inTransaction()) {
                    $db->rollback();
                }
                error_log("News reordering failed: " . $e->getMessage());
            }
            break;
        }
    }
    header('Location: news.php');
    return;
}
$sql = 'SELECT id,title,author,category,publish_date,status,views,associated_appids FROM news WHERE 1';
$params = [];
if ($titleFilter !== '') {
    $sql .= ' AND title LIKE ?';
    $params[] = '%' . $titleFilter . '%';
}
if ($authorFilter !== '') {
    $sql .= ' AND author LIKE ?';
    $params[] = '%' . $authorFilter . '%';
}
// A click on a heading sorts all articles, not only the page that is shown.
$sortColumns = ['title', 'author', 'category', 'publish_date', 'status', 'views', 'associated_appids'];
$sort = in_array($_GET['sort'] ?? '', $sortColumns, true) ? $_GET['sort'] : '';
$descending = ($_GET['dir'] ?? '') === 'desc';
$sql .= $sort !== '' ? " ORDER BY $sort" . ($descending ? ' DESC' : '') . ', id' : ' ORDER BY publish_at DESC';
$stmt = $db->prepare($sql);
$stmt->execute($params);

// handle CSV/JSON export before further processing
$export = $_GET['export'] ?? '';
if ($export === 'csv' || $export === 'json') {
    $expSql = str_replace(
        'SELECT id,title,author,category,publish_date,status,views,associated_appids',
        'SELECT id,title,author,category,publish_date,status,views,associated_appids,content',
        $sql
    );
    $expStmt = $db->prepare($expSql);
    $expStmt->execute($params);
    $data = $expStmt->fetchAll(PDO::FETCH_ASSOC);
    $file = 'news_export.' . ($export === 'csv' ? 'csv' : 'json');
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

$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
$order = cms_get_setting('news_order', null);
$order = $order ? json_decode($order, true) : [];
// Create order lookup map for O(1) access instead of O(n) array_search
$orderMap = array_flip($order);
if ($sort === '') {
    usort($rows, function($a,$b) use($orderMap){
        $ia = $orderMap[$a['id']] ?? PHP_INT_MAX;
        $ib = $orderMap[$b['id']] ?? PHP_INT_MAX;
        return $ia <=> $ib;
    });
}
$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = 15;
$total = count($rows);
$pages = max(1, (int)ceil($total/$perPage));
$page = min($page, $pages);
$tbodyHtml = '';
foreach (array_slice($rows, ($page - 1) * $perPage, $perPage) as $row) {
    $tbodyHtml .= "<tr data-id='{$row['id']}'>";
    $tbodyHtml .= '<td class="handle">☰</td>';
    $tbodyHtml .= '<td>' . htmlspecialchars($row['title'] ?? '') . '</td>';
    $tbodyHtml .= '<td>' . htmlspecialchars($row['author'] ?? '') . '</td>';
    $tbodyHtml .= '<td>' . htmlspecialchars($row['category'] ?? '') . '</td>';
    // Format Unix timestamp to readable date
    $timestamp = is_numeric($row['publish_date']) ? (int)$row['publish_date'] : strtotime($row['publish_date']);
    $formatted_date = date('F j, Y  g:i a', $timestamp);
    $tbodyHtml .= '<td>' . htmlspecialchars($formatted_date) . '</td>';
    $tbodyHtml .= '<td>' . htmlspecialchars($row['status']) . '</td>';
    $tbodyHtml .= '<td>' . (int)$row['views'] . '</td>';
    $tbodyHtml .= '<td>' . htmlspecialchars($row['associated_appids'] ?? '') . '</td>';
    $tbodyHtml .= '<td>';
    if (cms_has_permission('news_edit')) {
        $tbodyHtml .= '<button type="button" class="btn btn-primary btn-small edit-btn" data-id="' . $row['id'] . '">Edit</button>';
    }
    $tbodyHtml .= '</td><td>';
    if (cms_has_permission('news_delete')) {
        $tbodyHtml .= '<button type="button" class="btn btn-danger btn-small delete-btn" data-id="' . $row['id'] . '">Delete</button>';
    }
    $tbodyHtml .= '</td></tr>';
}

$paginationHtml = cms_admin_pagination((int)$page, (int)$pages, array_filter(['title' => $titleFilter, 'author' => $authorFilter, 'sort' => $sort, 'dir' => $sort !== '' && $descending ? 'desc' : ''], 'strlen'));

if (isset($_GET['ajax'])) {
    header('Content-Type: application/json');
    echo json_encode(['tbody' => $tbodyHtml, 'pagination' => $paginationHtml, 'page' => $page], JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}
?>
<h2>News Articles</h2>
<p class="page-description" style="color:#666;margin-bottom:15px;">Manage news articles shown on the site.</p>
<?php if(cms_has_permission('news_create')): ?>
<?php $fmt = cms_get_setting('news_date_format','long'); ?>
<div id="news-date-format" style="margin-bottom:15px;">
    <h3>Change Date/Time display</h3>
    <label style="margin-right:10px;">
        <input type="radio" name="date_format" value="long"<?php if($fmt==='long') echo ' checked'; ?>>
        August 11, 2004, 2:15 pm
    </label>
    <label>
        <input type="radio" name="date_format" value="iso"<?php if($fmt==='iso') echo ' checked'; ?>>
        2004-08-20 15:33:00
    </label>
</div>
<p><button type="button" id="add-news" class="btn btn-primary">Add New Article</button></p>
<?php endif; ?>
<p>
    <a class="btn btn-secondary" href="news.php?export=csv">Export CSV</a>
    <a class="btn btn-secondary" href="news.php?export=json">Export JSON</a>
    <?php if(cms_has_permission('news_create')): ?>
    <a class="btn btn-secondary" href="news_import.php">Import</a>
    <?php endif; ?>
</p>
<div id="filter-bar" style="margin-bottom:10px;">
    <button type="button" id="apply-filter" class="btn btn-primary" aria-expanded="false" aria-controls="filter-fields">Filter</button>
    <span id="filter-fields"<?php if ($titleFilter === '' && $authorFilter === '') echo ' style="display:none"'; ?>>
    <label>Title: <input type="text" id="filter-title" value="<?php echo htmlspecialchars($titleFilter); ?>"></label>
    <label>Author: <input type="text" id="filter-author" value="<?php echo htmlspecialchars($authorFilter); ?>"></label>
    </span>
</div>
<form id="orderForm" method="post">
<input type="hidden" name="order" id="order-input">
<table id="news-table" class="data-table">
<thead><tr><th></th><th class="sortable" data-sort="title" style="cursor:pointer">Title</th><th class="sortable" data-sort="author" style="cursor:pointer">Author</th><th class="sortable" data-sort="category" style="cursor:pointer">Category</th><th class="sortable" data-sort="publish_date" style="cursor:pointer">Date</th><th class="sortable" data-sort="status" style="cursor:pointer">Status</th><th class="sortable" data-sort="views" style="cursor:pointer">Views</th><th class="sortable" data-sort="associated_appids" style="cursor:pointer">App IDs</th><th colspan="2">Actions</th></tr></thead>
<tbody id="news-body">
<?php echo $tbodyHtml; ?>
</tbody>
</table>
<button type="button" id="save-order" class="btn btn-success">Save Order</button>
</form>
<?php echo $paginationHtml; ?>
<p><a href="index.php">Back</a></p>
<div id="newsModalOverlay" class="modal-overlay" style="display:none;background:rgba(0,0,0,0.7);position:fixed;top:0;left:0;width:100%;height:100%;z-index:1000;justify-content:center;align-items:center;">
  <div class="modal" role="dialog" aria-modal="true" style="background:white;border-radius:8px;padding:0;width:90%;max-width:600px;box-shadow:0 4px 12px rgba(0,0,0,0.3);">
    <form id="newsForm">
      <input type="hidden" name="id" id="newsId">
      <div style="padding:20px;border-bottom:1px solid #ddd;">
        <h3 style="margin:0;">Article Editor</h3>
      </div>
      <div class="modal-body" style="padding:20px;max-height:600px;overflow-y:auto;">
        <div style="margin-bottom:15px;">
          <label style="display:block;margin-bottom:5px;font-weight:bold;">Title:</label>
          <input type="text" name="title" id="newsTitle" style="width:100%;padding:8px;border:1px solid #ccc;border-radius:4px;box-sizing:border-box;">
        </div>
        <div style="margin-bottom:15px;">
          <label style="display:block;margin-bottom:5px;font-weight:bold;">Author:</label>
          <input type="text" name="author" id="newsAuthor" style="width:100%;padding:8px;border:1px solid #ccc;border-radius:4px;box-sizing:border-box;">
        </div>
        <div style="margin-bottom:15px;">
          <label style="display:block;margin-bottom:5px;font-weight:bold;">App IDs:</label>
          <input type="text" name="appids" id="newsAppIDs" placeholder="Comma-separated app IDs" style="width:100%;padding:8px;border:1px solid #ccc;border-radius:4px;box-sizing:border-box;">
        </div>
        <div style="margin-bottom:15px;">
          <label style="display:block;margin-bottom:5px;font-weight:bold;">Publish Date:</label>
          <input type="datetime-local" name="publish_at" id="newsPublish" style="width:100%;padding:8px;border:1px solid #ccc;border-radius:4px;box-sizing:border-box;">
        </div>
        <div style="margin-bottom:15px;">
          <label style="display:block;margin-bottom:5px;font-weight:bold;">Content:</label>
          <textarea name="content" id="newsContent" style="width:100%;height:250px;padding:8px;border:1px solid #ccc;border-radius:4px;box-sizing:border-box;"></textarea>
        </div>
      </div>
      <div class="modal-footer" style="padding:15px 20px;border-top:1px solid #ddd;display:flex;justify-content:flex-end;gap:10px;">
        <button type="button" id="newsCancel" class="btn" style="padding:8px 16px;border:1px solid #ccc;border-radius:4px;background:#f5f5f5;cursor:pointer;">Cancel</button>
        <button type="submit" class="btn btn-primary" style="padding:8px 16px;border:none;border-radius:4px;background:#007bff;color:white;cursor:pointer;">Save</button>
      </div>
    </form>
  </div>
</div>
<script src="https://cdn.ckeditor.com/4.16.2/standard/ckeditor.js"></script>
<script>
document.addEventListener('DOMContentLoaded',function(){
    var csrfToken = '<?= htmlspecialchars($csrfToken, ENT_QUOTES) ?>';
    var body=document.getElementById('news-body');
    var currentPage=<?php echo $page; ?>;
    var sortable;
    var formHasChanges = false;
    function sendOrder(){
        var ids=[];
        body.querySelectorAll('tr').forEach(function(tr){ids.push(tr.dataset.id);});
        $.post('news.php',{reorder:1,order:ids.join(','),csrf_token:csrfToken}).fail(function(xhr){
            alert(xhr.status === 400 ? xhr.responseText : 'The order could not be saved. Please reload the page.');
        });
    }
    function initSortable(){
        if(sortable){sortable.destroy();}
        sortable=new Sortable(body,{handle:'.handle',onEnd:sendOrder});
    }
    
    // Memory management for CKEditor instances
    function destroyAllEditors() {
        for(var instance in CKEDITOR.instances) {
            CKEDITOR.instances[instance].destroy(true);
        }
    }
    
    // Clean up on page unload
    window.addEventListener('beforeunload', function() {
        destroyAllEditors();
    });
    var filterRequest = null, sort = { by: <?php echo json_encode($sort); ?>, dir: <?php echo json_encode($descending ? 'desc' : ''); ?> };
    // One page of rows, for the filter, the sorting and the page that are chosen.
    function refreshList(){
        if (filterRequest) filterRequest.abort();   // only the latest typing counts
        var wanted = { page: currentPage, title: $('#filter-title').val(), author: $('#filter-author').val(), sort: sort.by, dir: sort.dir };
        $.each(wanted, function (name, value) { if (value === '') delete wanted[name]; });
        filterRequest = $.getJSON('news.php', $.extend({ ajax: 1 }, wanted), function(res){
            $('#news-body').html(res.tbody);
            $('.pagination').replaceWith(res.pagination);
            currentPage = wanted.page = res.page;
            history.replaceState(null, '', '?' + $.param(wanted));
        });
    }
    $(document).on('click', '.pagination [data-page]', function(e){
        e.preventDefault();
        currentPage = Number($(this).data('page'));
        refreshList();
    });
    function openModal(id){
        $('#newsForm')[0].reset();
        $('#newsId').val('');
        formHasChanges = false;
        if(CKEDITOR.instances.newsContent){CKEDITOR.instances.newsContent.destroy(true);}
        if(id){
            $.get('news_edit.php',{id:id,ajax:1},function(d){
                $('#newsId').val(d.id);
                $('#newsTitle').val(d.title || '');
                $('#newsAuthor').val(d.author || '');
                var publishAt = d.publish_at;
                if (typeof publishAt === 'number') {
                    var dt = new Date(publishAt * 1000);
                    publishAt = dt.toISOString().slice(0,16);
                } else {
                    publishAt = String(publishAt || '').replace(' ','T').slice(0,16);
                }
                $('#newsPublish').val(publishAt);
                $('#newsContent').val(d.content || '');
                $('#newsAppIDs').val(d.associated_appids || '');
                CKEDITOR.replace('newsContent', {baseHref: '/' });
                CKEDITOR.instances.newsContent.setData(d.content || '');
                $('#newsModalOverlay').css('display','flex');
                formHasChanges = false;
            },'json').fail(function(xhr){
                console.error('news.php: edit load failed', xhr.status, xhr.responseText);
                alert('Failed to load article for editing.');
            });
        }else{
            $('#newsAuthor').val(<?php echo json_encode(getenv('USER') ?: 'Admin'); ?>);
            $('#newsPublish').val(new Date().toISOString().slice(0,16));
            CKEDITOR.replace('newsContent', {baseHref: '/' });
            $('#newsModalOverlay').css('display','flex');
            formHasChanges = false;
        }
    }
    function closeModal(){
        if(formHasChanges && !confirm('You have unsaved changes. Are you sure you want to discard them?')){
            return;
        }
        $('#newsModalOverlay').hide();
        $('#newsForm')[0].reset();
        formHasChanges = false;
        if(CKEDITOR.instances.newsContent){
            CKEDITOR.instances.newsContent.destroy(true);
            delete CKEDITOR.instances.newsContent;
        }
    }
    $('#news-table th.sortable').on('click',function(){
        var by = $(this).data('sort');
        sort = { by: by, dir: sort.by === by && sort.dir === '' ? 'desc' : '' };
        currentPage = 1;
        refreshList();
    });
    // Track form changes for unsaved changes warning
    $('#newsForm input, #newsForm textarea').on('change keyup',function(){ formHasChanges = true; });

    // Close modal when clicking on the overlay background
    $('#newsModalOverlay').on('click',function(e){
        if(e.target.id === 'newsModalOverlay'){
            closeModal();
        }
    });

    // The button shows the fields; the list follows while typing. Hiding them ends the filter.
    var filterTimer = null;
    $('#apply-filter').on('click',function(){
        var show = !$('#filter-fields').is(':visible');
        $('#filter-fields').toggle(show);
        $(this).attr('aria-expanded', show);
        if (show) $('#filter-title').trigger('focus');
        else if ($('#filter-title').val() || $('#filter-author').val()) { $('#filter-fields input').val(''); currentPage = 1; refreshList(); }
    });
    $('#filter-fields input').on('input',function(){
        clearTimeout(filterTimer);
        filterTimer = setTimeout(function(){ currentPage = 1; refreshList(); }, 250);
    });
    $('#add-news').on('click',function(){ openModal(); });
    $('#news-body').on('click','.edit-btn',function(){ openModal($(this).data('id')); });
    $('#newsCancel').on('click',function(){ closeModal(); });
    $('#newsForm').on('submit',function(e){
        e.preventDefault();
        var id=$('#newsId').val();
        var data={
            save:1,
            title:$('#newsTitle').val(),
            author:$('#newsAuthor').val(),
            publish_at:$('#newsPublish').val(),
            associated_appids:$('#newsAppIDs').val(),
            content:CKEDITOR.instances.newsContent.getData(),
            csrf_token:csrfToken
        };
        var url='news_edit.php'+(id?'?id='+id:'');
        $.post(url,data,function(){
            formHasChanges = false;
            closeModal();
            refreshList();
        },'json');
    });
    $('#news-body').on('click','.delete-btn',function(){
        var id=$(this).data('id');
        if(confirm('Delete this article?')){
            $.post('news.php',{delete:id,csrf_token:csrfToken},function(){
                refreshList();
            });
        }
    });
    initSortable();
    document.getElementById('save-order').addEventListener('click',function(e){
        e.preventDefault();
        sendOrder();
    });
    $('input[name="date_format"]').on('change',function(){
        $.post('news.php',{set_date_format:$(this).val(),csrf_token:csrfToken});
    });
});
</script>
<?php include 'admin_footer.php'; ?>
