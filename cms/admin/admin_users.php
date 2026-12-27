<?php
require_once __DIR__ . '/admin_header.php';
require_once __DIR__ . '/../admin_accounts.php';
require_once __DIR__ . '/admin_popup.php';
cms_require_permission('manage_admins');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    cms_admin_answer(function (): array {
        switch ($_POST['action'] ?? '') {
            case 'save':
                return ['id' => cms_save_admin($_POST)];
            case 'delete':
                cms_delete_admin((int)($_POST['id'] ?? 0));
                return [];
            case 'steam_search':
                $accounts = [];
                foreach (cms_find_steam_accounts(is_string($_POST['q'] ?? null) ? $_POST['q'] : '') as $id => $name) {
                    $accounts[] = ['id' => $id, 'name' => $name];
                }
                return ['accounts' => $accounts];
            case 'steam_link':
                cms_link_steam_account((int)($_POST['id'] ?? 0), (int)($_POST['account'] ?? 0));
                return [];
            case 'steam_unlink':
                cms_link_steam_account((int)($_POST['id'] ?? 0), null);
                return [];
        }
        throw new DomainException('Unknown action.');
    });
}

$db = cms_get_db();
$holder = (string)cms_admin_permissions((int)cms_current_admin());
$roles = cms_read_roles();
uasort($roles, fn(array $a, array $b): int => strcasecmp((string)$a['name'], (string)$b['name']));
$steamReady = cms_admin_steam_ready();

$search = is_string($_GET['q'] ?? null) ? trim(mb_scrub($_GET['q'], 'UTF-8')) : '';
$where = '';
$params = [];
if ($search !== '') {
    $where = 'WHERE username LIKE ? OR email LIKE ?';
    $params = array_fill(0, 2, '%' . addcslashes($search, '%_\\') . '%');
}
$stmt = $db->prepare("SELECT COUNT(*) FROM admin_users $where");
$stmt->execute($params);
$perPage = 20;
$pages = max(1, (int)ceil($stmt->fetchColumn() / $perPage));
$page = min($pages, max(1, (int)($_GET['page'] ?? 1)));

// Everything selected here goes to the browser: never the password.
$stmt = $db->prepare('SELECT id, username, email, first_name, last_name, language, permissions, role_id, created'
    . ($steamReady ? ', steam_account_id' : '') . " FROM admin_users $where ORDER BY username, id LIMIT $perPage OFFSET " . ($page - 1) * $perPage);
$stmt->execute($params);
$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Without the names the accounts are shown by their SteamID.
$steamNames = [];
$steamAccounts = array_filter(array_column($rows, 'steam_account_id'));
if ($steamAccounts && cms_community_available()) {
    try {
        $steamNames = cms_steam_account_names($steamAccounts);
    } catch (RuntimeException $e) {
        cms_log_php_error('exception', $e->getMessage(), $e->getFile(), $e->getLine());
    }
}

$tbodyHtml = '';
foreach ($rows as $r) {
    $effective = (string)($r['role_id'] ? $roles[$r['role_id']]['permissions'] ?? '' : $r['permissions']);
    $mayChange = cms_may_grant($holder, $effective);
    $tbodyHtml .= '<tr>';
    $tbodyHtml .= '<td>' . htmlspecialchars($r['username'] ?? '') . '</td>';
    $tbodyHtml .= '<td>' . htmlspecialchars($r['email'] ?? '') . '</td>';
    $tbodyHtml .= '<td>' . htmlspecialchars($r['created'] ?? '') . '</td>';
    $tbodyHtml .= '<td>' . htmlspecialchars($r['role_id'] ? $roles[$r['role_id']]['name'] ?? 'Unknown' : str_replace(',', ', ', (string)$r['permissions'])) . '</td>';
    if ($steamReady) {
        $steamId = (int)$r['steam_account_id'];
        $steamText = $steamId ? (isset($steamNames[$steamId]) ? "$steamNames[$steamId] (STEAM_0:0:$steamId)" : "STEAM_0:0:$steamId") : '';
        $tbodyHtml .= '<td>' . htmlspecialchars($steamText !== '' ? $steamText : 'None')
            . ($mayChange ? ' <button type="button" class="steamBtn btn btn-small" data-id="' . (int)$r['id'] . '" data-account="' . htmlspecialchars($steamText) . '">Change</button>' : '') . '</td>';
    }
    $tbodyHtml .= '<td class="actions">' . ($mayChange
        ? '<button type="button" class="editBtn btn btn-small" data-id="' . (int)$r['id'] . '">Edit</button> '
            . '<button type="button" class="deleteBtn btn btn-small btn-danger" data-id="' . (int)$r['id'] . '">Delete</button>'
        : 'Has permissions that you do not have') . '</td>';
    $tbodyHtml .= '</tr>';
}
$paginationHtml = cms_admin_pagination($page, $pages, $search !== '' ? ['q' => $search] : []);

if (isset($_GET['ajax'])) {
    header('Content-Type: application/json');
    echo json_encode(['tbody' => $tbodyHtml, 'pagination' => $paginationHtml, 'rows' => $rows, 'page' => $page]);
    exit;
}
echo cms_admin_popup_assets();
?>
<!-- One block: the default theme puts the parts of a page side by side. -->
<div style="width:100%">
<h2>Administrators</h2>
<p class="page-description" style="color:#666;margin-bottom:15px;">Manage admin accounts, credentials, and permission assignments.</p>
<form method="get" id="search-form" style="margin-bottom:10px;">
    <label>Search: <input type="text" id="search-box" name="q" value="<?php echo htmlspecialchars($search); ?>" placeholder="Search by username or email"></label>
    <button type="submit" class="btn btn-small">Search</button>
</form>
<button type="button" id="addBtn" class="btn btn-primary">Add Administrator</button>
<p id="pageMessage" role="alert"></p>
<table class="data-table">
<thead><tr><th>Username</th><th>Email</th><th>Created</th><th>Role/Permissions</th><?php if ($steamReady) echo '<th>Steam Account</th>'; ?><th>Actions</th></tr></thead>
<tbody id="users-body">
<?php echo $tbodyHtml; ?>
</tbody>
</table>
<?php echo $paginationHtml; ?>
</div>

<template id="editor">
<div class="cms-popup" role="dialog" aria-modal="true" aria-labelledby="editorTitle">
<div class="cms-popup-box">
<h3 id="editorTitle"></h3>
<form id="editorForm" autocomplete="off">
<input type="hidden" name="action" value="save">
<input type="hidden" name="id">
<label>Username <input type="text" name="username" maxlength="100"></label>
<label>Email <input type="text" name="email" maxlength="255"></label>
<label>First name <input type="text" name="first_name" maxlength="255"></label>
<label>Last name <input type="text" name="last_name" maxlength="255"></label>
<label>Language <select name="language">
<?php foreach (CMS_ADMIN_LANGUAGES as $language) : ?>
    <option value="<?php echo $language; ?>"><?php echo $language; ?></option>
<?php endforeach; ?>
</select></label>
<label>Role <select name="role_id">
    <option value="">Custom Permissions</option>
<?php foreach ($roles as $role) : ?>
<?php if (cms_may_grant($holder, $role['permissions'])) : ?>
    <option value="<?php echo (int)$role['id']; ?>"><?php echo htmlspecialchars((string)$role['name']); ?></option>
<?php endif; ?>
<?php endforeach; ?>
</select></label>
<div id="permRow"><?php echo cms_admin_permission_boxes($holder); ?></div>
<p id="passwordHint">Leave the password empty to keep it. A new one ends the other logins of this account.</p>
<label>Password <input type="password" name="password" autocomplete="new-password"></label>
<label>Repeat password <input type="password" name="confirm" autocomplete="new-password"></label>
<p class="cms-popup-message" role="alert"></p>
<p><button type="submit">Save</button> <button type="button" class="cms-popup-close">Cancel</button></p>
</form>
</div>
</div>
</template>
<?php if ($steamReady) : ?>
<template id="steamPopup">
<div class="cms-popup" role="dialog" aria-modal="true" aria-labelledby="steamTitle">
<div class="cms-popup-box">
<h3 id="steamTitle"></h3>
<p>Used for actions in the community that need a Steam account, such as owning an official group. It gives no other rights.</p>
<p>Linked account: <strong id="steamCurrent"></strong> <button type="button" id="steamUnlink">Remove</button></p>
<form id="steamForm">
<label>Account name or SteamID <input type="text" name="q" maxlength="64" autocomplete="off"></label>
<p><button type="submit">Search</button> <button type="button" class="cms-popup-close">Close</button></p>
</form>
<p class="cms-popup-message" role="alert"></p>
<ul id="steamResults"></ul>
</div>
</div>
</template>
<?php endif; ?>
<script>
$(function(){
    var csrf=<?php echo json_encode(cms_get_csrf_token()); ?>, url='admin_users.php';
    var table=adminTable(url,$('#users-body'),function(){ return {q:$('#search-box').val()}; });
    table.use(<?php echo json_encode($rows, JSON_HEX_TAG); ?>);
    table.page=<?php echo $page; ?>;
    $('#search-box').on('input',function(){ table.load(1); });
    $('#search-form').on('submit',function(e){ e.preventDefault(); table.load(1); });

    var editor=adminPopup('editor'), form=$('#editorForm')[0];
    function togglePermissions(){ $('#permRow').toggle(form.role_id.value===''); }
    function edit(user){
        form.reset();
        form.id.value=user?user.id:0;
        form.username.value=user?user.username||'':'';
        form.username.readOnly=!!user;
        form.email.value=user?user.email||'':'';
        form.first_name.value=user?user.first_name||'':'';
        form.last_name.value=user?user.last_name||'':'';
        form.language.value=user&&user.language||'en';
        form.role_id.value=user&&user.role_id||'';
        adminTickPermissions($(form),user&&!user.role_id?user.permissions:'');
        $('#editorTitle').text(user?'Edit administrator':'Add administrator');
        $('#passwordHint').toggle(!!user);
        togglePermissions();
        editor.open();
    }
    $(form.role_id).on('change',togglePermissions);
    $('#addBtn').on('click',function(){ edit(null); });
    $('#users-body').on('click','.editBtn',function(){ edit(table.rows[$(this).data('id')]); });
    $(form).on('submit',function(e){
        e.preventDefault();
        adminPost(url,$(form).serialize(),csrf,editor.$.find('.cms-popup-message')).done(function(){ editor.close(); table.load(table.page); });
    });
    $('#users-body').on('click','.deleteBtn',function(){
        var user=table.rows[$(this).data('id')];
        if(!confirm('Delete the administrator "'+user.username+'"?')) return;
        adminPost(url,{action:'delete',id:user.id},csrf,$('#pageMessage')).done(function(){ table.load(table.page); });
    });
<?php if ($steamReady) : ?>

    var steam=adminPopup('steamPopup'), admin=0, request=0;
    function steamPost(action,fields){
        // An answer that is late, for another search or administrator, is not used.
        var mine=++request, result=$.Deferred();
        adminPost(url,$.extend({action:action,id:admin},fields),csrf,steam.$.find('.cms-popup-message')).done(function(res){ if(mine===request) result.resolve(res); });
        return result;
    }
    function changed(){ steam.close(); table.load(table.page); }
    steam.$.on('popup:close',function(){ request++; });
    $('#users-body').on('click','.steamBtn',function(){
        var account=$(this).attr('data-account');
        admin=$(this).data('id');
        $('#steamTitle').text('Steam account of '+table.rows[admin].username);
        $('#steamCurrent').text(account||'None');
        $('#steamUnlink').toggle(account!=='');
        $('#steamForm')[0].q.value='';
        $('#steamResults').empty();
        steam.open();
    });
    $('#steamForm').on('submit',function(e){
        e.preventDefault();
        steamPost('steam_search',{q:this.q.value}).done(function(res){
            var $list=$('#steamResults').empty();
            if(!res.accounts.length) steam.$.find('.cms-popup-message').text('No account found.');
            $.each(res.accounts,function(i,account){
                $('<li>').text(account.name+' (STEAM_0:0:'+account.id+') ')
                    .append($('<button type="button">Link</button>').on('click',function(){ steamPost('steam_link',{account:account.id}).done(changed); }))
                    .appendTo($list);
            });
        });
    });
    $('#steamUnlink').on('click',function(){ steamPost('steam_unlink',{}).done(changed); });
<?php endif; ?>
});
</script>
<?php include __DIR__ . '/admin_footer.php'; ?>
