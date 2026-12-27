<?php
/** Moderators of the community, and its former administrators (roles 1 and 2 of the old panel). */
require_once __DIR__ . '/../community_bridge.php';
$actor = cms_community_page('community_moderators.php');
require_once __DIR__ . '/../community_view.php';

$community = cms_community_db();
$mayLink = cms_has_permission('manage_admins') && cms_admin_steam_ready();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    cms_community_answer(function () use ($community, $actor, $mayLink): array {
        $id = cms_community_post_id('id');
        $reason = cms_community_post('reason');
        switch (cms_community_post('action')) {
            case 'search':
                $search = cms_community_post('q');
                $accounts = [];
                foreach (ManageFindCandidates($community, $actor, $search, cms_steam_account_number(trim($search))) as $row) {
                    $accounts[] = ['id' => (int)$row['AccountID'], 'free' => $row['Role'] === null,
                        'name' => $row['AccountName'] . ($row['Nickname'] !== null ? " ($row[Nickname])" : '') . ', STEAM_0:0:' . $row['AccountID'] . ($row['Role'] !== null ? ': ' . cms_community_text($row['Role']) : '')];
                }
                return ['accounts' => $accounts];
            case 'appoint':
                ManageSetModerator($community, $actor, $id, $reason);
                return [];
            case 'dismiss':
                ManageRemoveModerator($community, $actor, $id, $reason);
                return [];
            case 'replace':
                ManageReplaceAdministrator($community, $actor, $id, cms_community_post('confirmed') === '1', $reason);
                return [];
            case 'link':
                if (!$mayLink) {
                    throw new DomainException(cms_community_text('You are not allowed to manage administrators.'));
                }
                cms_link_steam_account(cms_community_post_id('admin'), $id);
                return [];
        }
        throw new DomainException(cms_community_text('Unknown action.'));
    });
}

$staff = ManageListModerators($community, $actor);
$name = cms_community_names(array_map(fn(array $row): array => $row['AddedBy'] !== null ? ['steam', $row['AddedBy']] : ['cms', $row['AddedByCmsAdmin']], $staff));
$moderators = array_values(array_filter($staff, fn(array $row): bool => $row['Role'] === 'moderator'));
$former = array_filter($staff, fn(array $row): bool => $row['Role'] !== 'moderator');
$linked = cms_linked_steam_accounts();

$perPage = 25;
$pages = max(1, (int)ceil(count($moderators) / $perPage));
$page = min($pages, max(1, (int)($_GET['page'] ?? 1)));

/** Nickname (as a link to the profile) and account name of a row, as cells. */
function community_staff_cells(array $row): string
{
    return '<td><a href="' . htmlspecialchars(cms_community_profile_url((int)$row['AccountID'])) . '" target="_blank" rel="noopener">' . htmlspecialchars($row['Nickname'] ?? cms_community_text('No nickname')) . '</a></td>'
        . '<td>' . htmlspecialchars($row['AccountName'] ?? cms_community_text('Deleted account %s', (int)$row['AccountID'])) . '</td><td>STEAM_0:0:' . (int)$row['AccountID'] . '</td>';
}

$tbodyHtml = '';
foreach (array_slice($moderators, ($page - 1) * $perPage, $perPage) as $row) {
    $who = $row['Nickname'] ?? $row['AccountName'] ?? (string)$row['AccountID'];
    $by = $row['AddedBy'] !== null ? $name('steam', $row['AddedBy']) : ($row['AddedByCmsAdmin'] !== null ? $name('cms', $row['AddedByCmsAdmin']) : '');
    $tbodyHtml .= '<tr>' . community_staff_cells($row) . '<td>' . cms_community_time($row['AddedAt']) . '</td><td>' . htmlspecialchars($by) . '</td><td class="actions">'
        . cms_community_ask_button(cms_community_text('Remove'), ['action' => 'dismiss', 'id' => (int)$row['AccountID']],
            ['title' => cms_community_text('Remove %s as moderator', $who), 'text' => cms_community_text('They lose their rights at once. What they did stays as it is.'), 'button' => cms_community_text('Remove')], 'btn btn-small btn-danger')
        . '</td></tr>';
}
$tbodyHtml = $tbodyHtml ?: '<tr><td colspan="6">' . cms_community_html('There are no moderators.') . '</td></tr>';

$formerHtml = '';
foreach ($former as $row) {
    $id = (int)$row['AccountID'];
    $who = $row['Nickname'] ?? $row['AccountName'] ?? (string)$id;
    $formerHtml .= '<tr>' . community_staff_cells($row) . '<td>' . cms_community_html(ucfirst($row['Role'])) . ($row['IsActive'] ? '' : ' (' . cms_community_html('switched off') . ')') . '</td>'
        . '<td>' . cms_community_time($row['LastLogin']) . '</td><td>' . (isset($linked[$id]) ? htmlspecialchars($linked[$id]['username']) : cms_community_html('None'))
        . ($mayLink && !isset($linked[$id]) && $row['AccountName'] !== null ? ' <button type="button" class="linkBtn btn btn-small" data-id="' . $id . '" data-name="' . htmlspecialchars($who) . '">' . cms_community_html('Link to a CMS account') . '</button>' : '')
        . '</td><td class="actions">' . ($row['AccountName'] === null ? '' : cms_community_ask_button(cms_community_text('Make moderator'), ['action' => 'replace', 'id' => $id],
            ['title' => cms_community_text('Make %s a moderator', $who), 'text' => cms_community_text('An account in the CMS stays as it is.'),
                'warning' => $row['IsActive'] ? cms_community_text('They stop being an administrator of the community at once. On its pages they can no longer delete what others wrote or edit locked groups, and they can no longer run its installer or database update. The moderators\' panel stays open to them. This cannot be undone here.')
                    : cms_community_text('This administrator is switched off and has no rights now. As a moderator they get rights again: to hide content, and to mute or suspend members.'),
                'confirm' => cms_community_text('Yes, make this administrator a moderator'), 'button' => cms_community_text('Make moderator')], 'btn btn-small'))
        . '</td></tr>';
}
$formerHtml = $formerHtml ?: '<tr><td colspan="7">' . cms_community_html('There are none left.') . '</td></tr>';
$paginationHtml = cms_admin_pagination($page, $pages);

// The administrators of the CMS that this one may change, as choices.
$adminsHtml = '';
if ($mayLink) {
    $holder = (string)cms_admin_permissions((int)cms_current_admin());
    foreach (cms_read_admins(cms_read_roles()) as $id => $admin) {
        if (cms_may_grant($holder, $admin['effective'])) {
            $account = array_search($id, array_map(fn(array $link): int => $link['id'], $linked), true);
            $adminsHtml .= '<option value="' . $id . '">' . htmlspecialchars($admin['username'] . ($account !== false ? ' (' . cms_community_text('now linked to %s', "STEAM_0:0:$account") . ')' : '')) . '</option>';
        }
    }
}

if (isset($_GET['ajax'])) {
    header('Content-Type: application/json');
    echo json_encode(['tbody' => $tbodyHtml, 'former' => $formerHtml, 'admins' => $adminsHtml, 'pagination' => $paginationHtml, 'rows' => [], 'page' => $page], JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}

require_once __DIR__ . '/admin_header.php';
echo cms_community_assets();
?>
<div class="cms-community">
<h2><?php echo cms_community_html('Moderators'); ?></h2>
<p class="cms-community-about"><?php echo cms_community_html('Steam accounts that keep the community clean: they can hide content, and mute or suspend members for a limited time. It gives no access to this panel.'); ?></p>
<button type="button" id="addBtn" class="btn btn-primary"><?php echo cms_community_html('Add moderator'); ?></button>
<div class="cms-community-scroll" style="margin-top:10px;">
<table class="data-table">
<thead><tr><?php foreach (['Nickname', 'Account name', 'SteamID', 'Since', 'Added by', 'Actions'] as $label) echo '<th>' . cms_community_html($label) . '</th>'; ?></tr></thead>
<tbody id="moderators-body">
<?php echo $tbodyHtml; ?>
</tbody>
</table>
</div>
<?php echo $paginationHtml; ?>
<h3><?php echo cms_community_html('Former community administrators'); ?></h3>
<p class="cms-community-about"><?php echo cms_community_html('They come from the old admin panel. Administrators are managed in the CMS now: link them to a CMS account, or make them moderators. Nobody gets access to the CMS by this.'); ?></p>
<div class="cms-community-scroll">
<table class="data-table">
<thead><tr><?php foreach (['Nickname', 'Account name', 'SteamID', 'Role', 'Last use', 'CMS account', 'Actions'] as $label) echo '<th>' . cms_community_html($label) . '</th>'; ?></tr></thead>
<tbody id="former-body">
<?php echo $formerHtml; ?>
</tbody>
</table>
</div>
<?php echo cms_community_zone(); ?>
</div>

<template id="addPopup">
<div class="cms-popup" role="dialog" aria-modal="true" aria-labelledby="addTitle">
<div class="cms-popup-box">
<h3 id="addTitle"><?php echo cms_community_html('Add moderator'); ?></h3>
<form id="findForm">
<label><?php echo cms_community_html('Name or SteamID'); ?> <input type="text" name="q" maxlength="64" autocomplete="off"></label>
<p><button type="submit"><?php echo cms_community_html('Search'); ?></button></p>
</form>
<ul id="found"></ul>
<form id="appointForm">
<input type="hidden" name="action" value="appoint">
<input type="hidden" name="id">
<p><?php echo cms_community_html('Chosen:'); ?> <strong id="chosen"></strong></p>
<label><?php echo cms_community_html('Reason'); ?> <textarea name="reason" maxlength="500"></textarea></label>
<p><button type="submit"><?php echo cms_community_html('Make moderator'); ?></button></p>
</form>
<p class="cms-popup-message" role="alert"></p>
<p><button type="button" class="cms-popup-close"><?php echo cms_community_html('Cancel'); ?></button></p>
</div>
</div>
</template>
<?php if ($mayLink) : ?>
<template id="linkPopup">
<div class="cms-popup" role="dialog" aria-modal="true" aria-labelledby="linkTitle">
<div class="cms-popup-box">
<h3 id="linkTitle"></h3>
<p><?php echo cms_community_html('The CMS account then acts in the community as this Steam account, for example as the owner of an official group. It gets no other rights.'); ?></p>
<form>
<input type="hidden" name="action" value="link">
<input type="hidden" name="id">
<label><?php echo cms_community_html('CMS account'); ?> <select name="admin"><?php echo $adminsHtml; ?></select></label>
<p><?php echo cms_community_html('A Steam account that is linked to it now is replaced.'); ?></p>
<p class="cms-popup-message" role="alert"></p>
<p><button type="submit"><?php echo cms_community_html('Link'); ?></button> <button type="button" class="cms-popup-close"><?php echo cms_community_html('Cancel'); ?></button></p>
</form>
</div>
</div>
</template>
<?php endif; ?>
<script>
$(function(){
    var csrf=<?php echo json_encode(cms_get_csrf_token()); ?>, url='community_moderators.php';
    var text=<?php echo json_encode(['choose' => cms_community_text('Choose'), 'none' => cms_community_text('No account found.'), 'link' => cms_community_text('Link %s to a CMS account')], JSON_HEX_TAG); ?>;
    var table=adminTable(url,$('#moderators-body')), link=null;
    table.page=<?php echo $page; ?>;
    table.loaded=function(res){
        $('#former-body').html(res.former);
        if(link) $(link.form.admin).html(res.admins);
    };
    function changed(){ table.load(table.page); }

    communityAsk(url,csrf,changed);

    var add=communityForm('addPopup',url,csrf,changed), $appoint=$('#appointForm'), request=0;
    add.$.on('popup:close',function(){ request++; });
    $('#addBtn').on('click',function(){
        $('#findForm')[0].reset();
        $appoint[0].reset();
        $appoint.hide();
        $('#found').empty();
        add.open();
    });
    $('#findForm').on('submit',function(e){
        e.preventDefault();
        var mine=++request, $message=add.$.find('.cms-popup-message');
        $appoint.hide();
        adminPost(url,{action:'search',q:this.q.value},csrf,$message).done(function(res){
            if(mine!==request) return;   // a later search is on its way
            var $list=$('#found').empty();
            if(!res.accounts.length) $message.text(text.none);
            $.each(res.accounts,function(i,account){
                var $row=$('<li>').text(account.name+' ').appendTo($list);
                if(account.free) $('<button type="button">').text(text.choose).appendTo($row).on('click',function(){
                    $appoint[0].id.value=account.id;
                    $('#chosen').text(account.name);
                    $list.empty();
                    $appoint.show().find('textarea').trigger('focus');
                });
            });
        });
    });
<?php if ($mayLink) : ?>

    link=communityForm('linkPopup',url,csrf,changed);
    $('#former-body').on('click','.linkBtn',function(){
        var who=$(this).attr('data-name');
        link.form.id.value=$(this).data('id');
        $('#linkTitle').text(text.link.replace('%s',function(){ return who; }));
        link.open();
    });
<?php endif; ?>
});
</script>
<?php include __DIR__ . '/admin_footer.php'; ?>
