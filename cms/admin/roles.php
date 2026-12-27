<?php
require_once __DIR__ . '/admin_header.php';
require_once __DIR__ . '/../admin_accounts.php';
require_once __DIR__ . '/admin_popup.php';
cms_require_permission('manage_admins');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    cms_admin_answer(function (): array {
        switch ($_POST['action'] ?? '') {
            case 'save':
                return ['id' => cms_save_role($_POST)];
            case 'delete':
                cms_delete_role((int)($_POST['id'] ?? 0));
                return [];
        }
        throw new DomainException('Unknown action.');
    });
}

$holder = (string)cms_admin_permissions((int)cms_current_admin());
$roles = array_values(cms_read_roles());
usort($roles, fn(array $a, array $b): int => strcasecmp((string)$a['name'], (string)$b['name']));
$perPage = 20;
$pages = max(1, (int)ceil(count($roles) / $perPage));
$page = min($pages, max(1, (int)($_GET['page'] ?? 1)));
$roles = array_slice($roles, ($page - 1) * $perPage, $perPage);

$tbodyHtml = '';
foreach ($roles as $r) {
    $tbodyHtml .= '<tr><td>' . htmlspecialchars((string)$r['name']) . '</td>'
        . '<td>' . htmlspecialchars(str_replace(',', ', ', $r['permissions'])) . '</td>'
        . '<td class="actions">' . (cms_may_grant($holder, $r['permissions'])
            ? '<button type="button" class="editBtn btn btn-small" data-id="' . (int)$r['id'] . '">Edit</button> '
                . '<button type="button" class="deleteBtn btn btn-small btn-danger" data-id="' . (int)$r['id'] . '">Delete</button>'
            : 'Has permissions that you do not have') . '</td></tr>';
}
$paginationHtml = cms_admin_pagination($page, $pages);

if (isset($_GET['ajax'])) {
    header('Content-Type: application/json');
    echo json_encode(['tbody' => $tbodyHtml, 'pagination' => $paginationHtml, 'rows' => $roles, 'page' => $page]);
    exit;
}
echo cms_admin_popup_assets();
?>
<!-- One block: the default theme puts the parts of a page side by side. -->
<div style="width:100%">
<h2>Roles</h2>
<p class="page-description" style="color:#666;margin-bottom:15px;">Manage admin roles and their permission sets.</p>
<button type="button" id="addBtn" class="btn btn-primary">Add Role</button>
<p id="pageMessage" role="alert"></p>
<table class="data-table">
<thead><tr><th>Name</th><th>Permissions</th><th>Actions</th></tr></thead>
<tbody id="roles-body">
<?php echo $tbodyHtml; ?>
</tbody>
</table>
<?php echo $paginationHtml; ?>
</div>

<template id="editor">
<div class="cms-popup" role="dialog" aria-modal="true" aria-labelledby="editorTitle">
<div class="cms-popup-box">
<h3 id="editorTitle"></h3>
<form id="editorForm">
<input type="hidden" name="action" value="save">
<input type="hidden" name="id">
<label>Name <input type="text" name="name" maxlength="100"></label>
<?php echo cms_admin_permission_boxes($holder); ?>
<p class="cms-popup-message" role="alert"></p>
<p><button type="submit">Save</button> <button type="button" class="cms-popup-close">Cancel</button></p>
</form>
</div>
</div>
</template>
<script>
$(function(){
    var csrf=<?php echo json_encode(cms_get_csrf_token()); ?>, url='roles.php';
    var table=adminTable(url,$('#roles-body'));
    table.use(<?php echo json_encode($roles, JSON_HEX_TAG); ?>);
    table.page=<?php echo $page; ?>;

    var editor=adminPopup('editor'), form=$('#editorForm')[0];
    function edit(role){
        form.id.value=role?role.id:0;
        $(form).find('[name=name]').val(role?role.name||'':'');
        adminTickPermissions($(form),role?role.permissions:'');
        $('#editorTitle').text(role?'Edit role':'Add role');
        editor.open();
    }
    $('#addBtn').on('click',function(){ edit(null); });
    $('#roles-body').on('click','.editBtn',function(){ edit(table.rows[$(this).data('id')]); });
    $(form).on('submit',function(e){
        e.preventDefault();
        adminPost(url,$(form).serialize(),csrf,editor.$.find('.cms-popup-message')).done(function(){ editor.close(); table.load(table.page); });
    });
    $('#roles-body').on('click','.deleteBtn',function(){
        var role=table.rows[$(this).data('id')];
        if(!confirm('Delete the role "'+role.name+'"?')) return;
        adminPost(url,{action:'delete',id:role.id},csrf,$('#pageMessage')).done(function(){ table.load(table.page); });
    });
});
</script>
<?php include __DIR__ . '/admin_footer.php'; ?>
