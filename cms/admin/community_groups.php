<?php
/** Groups of the community: search, details, edit, state, members, picture, official status and deletion. */
require_once __DIR__ . '/../community_bridge.php';
$actor = cms_community_page('community_groups.php');
require_once __DIR__ . '/../community_view.php';
require_once __DIR__ . '/../admin_files.php';

$community = cms_community_db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    cms_admin_check_size();
    cms_community_answer(function () use ($community, $actor): array {
        $id = cms_community_post_id('id');
        $reason = cms_community_post('reason');
        $fields = is_array($_POST['fields'] ?? null) ? $_POST['fields'] : [];
        switch (cms_community_post('action')) {
            case 'edit':
                ManageUpdateGroup($community, $actor, $id, $fields, $reason);
                return [];
            case 'state':
                ManageSetGroupState($community, $actor, $id, cms_community_post('state'), $reason);
                return [];
            case 'hide':
                return ManageHideContent($community, $actor, 'group', $id, $reason) ? [] : ['notice' => cms_community_text('It was hidden already.')];
            case 'restore':
                ManageRestoreContent($community, $actor, 'group', $id, $reason);
                return [];
            case 'member':
                ManageChangeGroupMember($community, $actor, $id, cms_community_post_id('account'), cms_community_post('change'), $reason);
                return [];
            case 'create':
                return ['group' => ManageCreateOfficialGroup($community, $actor, array_filter($fields, fn($value): bool => $value !== ''), $reason)];
            case 'official':
                ManageSetOfficial($community, $actor, $id, true, $reason, cms_community_post('game_appid'));
                return [];
            case 'unofficial':
                ManageSetOfficial($community, $actor, $id, false, $reason);
                return [];
            case 'picture':
                $kind = cms_community_post('kind');
                if (($_FILES['picture']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
                    cms_admin_picture_type($_FILES['picture']);
                    ManageSetGroupPicture($community, $actor, $kind, $id, $_FILES['picture']['tmp_name'], $reason);
                } else {
                    ManageUpdateGroup($community, $actor, $id, [$kind === 'logo' ? 'game_logo_hash' : 'avatar' => cms_community_post('hash')], $reason);
                }
                return [];
            case 'delete':
                ManageDeleteGroup($community, $actor, $id, cms_community_post('confirmed') === '1', $reason);
                return ['notice' => cms_community_text('Deleted.')];
        }
        throw new DomainException(cms_community_text('Unknown action.'));
    });
}

/** What is special about a group, as badges. */
function community_group_badges(array $group): string
{
    $html = '';
    foreach (['is_official' => ['Official', 'green'], 'is_locked' => ['Locked', 'orange'], 'is_closed' => ['Closed', 'red']] as $key => [$label, $colour]) {
        if ((int)$group[$key] === 1) $html .= cms_community_badge(cms_community_text($label), $colour);
    }
    if ($group['Hidden']) $html .= cms_community_badge(cms_community_text('Hidden'), 'orange');
    return $html . ((int)$group['is_public'] === 1 ? '' : cms_community_badge(cms_community_text('Not public'), 'grey'));
}

/** The logo of a group's game, or nothing. */
function community_group_logo(array $group): string
{
    $path = ManageGroupPicturePath('logo', (string)$group['game_logo_hash'], (int)$group['game_appid']);
    return $path === null ? '' : '<img alt="" src="' . htmlspecialchars(cms_community_url($path)) . '">';
}

/** The details of a group, with the buttons for what the actor may do. */
function community_group_details(array $group): string
{
    $id = (int)$group['UniqueID'];
    $may = $group['May'];
    $who = (string)$group['name'];
    $row = fn(string $label, string $html): string => '<tr><th>' . cms_community_html($label) . "</th><td>$html</td></tr>";
    $ask = fn(string $label, array $fields, string $title, string $text, array $more = []): string => cms_community_ask_button(cms_community_text($label), $fields + ['id' => $id],
        ['title' => cms_community_text($title, $who), 'text' => cms_community_text($text), 'button' => cms_community_text($label)] + $more);

    $html = '<p>' . cms_community_avatar($group['avatar']) . community_group_badges($group) . '</p><p>';
    if ($may['edit']) {
        $html .= '<button type="button" class="editBtn">' . cms_community_html('Edit') . '</button><button type="button" class="membersBtn">' . cms_community_html('Members') . '</button><button type="button" class="pictureBtn" data-kind="avatar">' . cms_community_html('Picture') . '</button>'
            . ((int)$group['is_official'] === 1 ? '<button type="button" class="pictureBtn" data-kind="logo">' . cms_community_html('Logo of the game') . '</button>' : '')
            . ((int)$group['is_locked'] === 1 ? $ask('Unlock', ['action' => 'state', 'state' => 'unlock'], 'Unlock %s', 'Its officers can change the group again.')
                : $ask('Lock', ['action' => 'state', 'state' => 'lock'], 'Lock %s', 'Its officers can no longer change the group.'))
            . ((int)$group['is_closed'] === 1 ? $ask('Reopen', ['action' => 'state', 'state' => 'reopen'], 'Reopen %s', 'Visitors see the group again.')
                : $ask('Close group', ['action' => 'state', 'state' => 'close'], 'Close %s', 'Visitors see a notice instead of the group, with the reason you give here.'));
    }
    if ($may['hide']) $html .= $ask('Hide', ['action' => 'hide'], 'Hide %s', 'Only its owner and the administration still see the group and what is in it, with a note. The owner can read the reason.');
    if ($may['restore']) $html .= $ask('Restore', ['action' => 'restore'], 'Restore %s', 'Everybody sees it again.');
    if ($may['official']) {
        if ($may['needs_account']) {
            $html .= '<button type="button" class="linkFirst">' . cms_community_html((int)$group['is_official'] === 1 ? 'End official status' : 'Make official') . '</button>';
        } elseif ((int)$group['is_official'] === 1) {
            $html .= $ask('End official status', ['action' => 'unofficial'], 'End the official status of %s', $group['owner_accountID'] ? 'It becomes a normal group. Its game stays as it is.' : 'It becomes a normal group, and your Steam account its owner. Its game stays as it is.');
        } else {
            $html .= '<button type="button" class="officialBtn">' . cms_community_html('Make official') . '</button>';
        }
    }
    if ($may['delete']) {
        $html .= $ask('Delete', ['action' => 'delete'], 'Delete %s', 'To take it out of view only, close or hide it instead.', [
            'warning' => cms_community_text('This is final. The group, its members, announcements, events, comments and discussions are deleted.'), 'confirm' => cms_community_text('Yes, delete it for good')]);
    }
    $html .= '</p>' . ($may['note'] !== '' ? '<p>' . cms_community_html($may['note']) . '</p>' : '');

    $game = (int)$group['game_appid'] ? htmlspecialchars(($group['GameName'] ?? cms_community_text('Unknown game')) . ' (' . (int)$group['game_appid'] . ')') : cms_community_html('None');
    $logo = community_group_logo($group);
    $html .= '<table>' . $row('Number', (string)$id) . $row('Abbreviation', htmlspecialchars((string)$group['abbreviated_name'])) . $row('Address', htmlspecialchars((string)$group['url']))
        . $row('Owner', cms_community_member_link((int)$group['owner_accountID'], $group['OwnerName'])) . $row('Members', (string)(int)$group['MemberCount']) . $row('Created', cms_community_time($group['creationdate']))
        . $row('Game', $game) . ($logo !== '' ? $row('Logo of the game', "<span class=\"cms-community-logo\">$logo</span>") : '') . $row('Headline', htmlspecialchars($group['headLine'])) . $row('Summary', nl2br(htmlspecialchars($group['summary'])));
    $place = implode(', ', array_filter([(string)$group['city'], (string)$group['state'], (string)$group['country']], fn(string $part): bool => $part !== ''));
    if ($place !== '') $html .= $row('Place', htmlspecialchars($place));
    if ((string)$group['closed_reason'] !== '') $html .= $row('Closed because', htmlspecialchars($group['closed_reason']));
    if ($group['Hidden']) $html .= $row('State', htmlspecialchars(cms_community_hidden($group['Hidden'])));
    $html .= $row('Page', cms_community_public_link($group['Path'], cms_community_html('Open in the community')));
    if (cms_community_allows('community_content.php')) {
        $html .= $row('Content', implode(', ', array_map(fn(string $type, string $label): string => cms_community_link('community_content.php', cms_community_html($label), ['type' => $type, 'group' => $id]),
            ['announcement', 'event', 'group_comment', 'topic', 'post'], ['Announcements', 'Events', 'Comments', 'Discussions', 'Replies'])));
    }
    return $html . '</table>' . cms_community_zone();
}

/** The fields of the edit form with what is stored; the script sends those that were changed. */
function community_group_fields(array $group): string
{
    require CMS_ROOT . '/community/include/countries.php';   // $country_code
    $input = fn(string $name, string $label): string => cms_community_input($name, cms_community_html($label), $group[$name]);
    $html = $input('name', 'Name') . $input('abbreviated_name', 'Abbreviation') . $input('url', 'Address') . $input('headLine', 'Headline')
        . cms_community_textarea('summary', cms_community_html('Summary'), $group['summary']) . cms_community_select('country', cms_community_html('Country'), (string)$group['country'], $country_code)
        . $input('state', 'State') . $input('city', 'City');
    for ($i = 1; $i <= 3; $i++) {
        $html .= cms_community_input("website_title$i", cms_community_html('Website %s: title', $i), $group["website_title$i"]) . cms_community_input("website_url$i", cms_community_html('Website %s: address', $i), $group["website_url$i"]);
    }
    return $html . cms_community_select('is_public', cms_community_html('Who can join'), (string)$group['is_public'], ['1' => cms_community_text('Everybody'), '0' => cms_community_text('Only who is invited')])
        . $input('game_appid', 'Game (AppID)');
}

/** One page of the members of a group. */
function community_group_members(array $found): string
{
    $group = $found['group'];
    $roles = ['owner' => 'Owner', 'officer' => 'Officer', 'member' => 'Member', 'invited' => 'Invited', 'banned' => 'Banned'];
    $changes = [
        'promote' => ['Make officer', 'Make %s an officer', 'Officers can change the group and its members.'], 'demote' => ['Make member', 'Make %s a normal member', 'They lose the rights of an officer.'],
        'remove' => ['Remove', 'Remove %s from the group', 'They can join again. A ban keeps them out.'], 'ban' => ['Ban', 'Ban %s from the group', 'They leave the group and cannot join again. This is not a Steam ban.'],
        'unban' => ['Lift ban', 'Lift the ban of %s from the group', 'They can join again, but are no member yet.'],
    ];
    $html = '<p>' . cms_community_html('With invited and banned accounts: %s', $found['total']) . '</p><table><tr>' . implode('', array_map(fn(string $label): string => '<th>' . cms_community_html($label) . '</th>', ['Member', 'Account name', 'Rank', 'Actions'])) . '</tr>';
    foreach ($found['members'] as $member) {
        $account = (int)$member['AccountID'];
        $who = $member['Nickname'] ?? $member['AccountName'] ?? cms_community_text('Deleted account %s', $account);
        $html .= '<tr><td>' . cms_community_member_link($account, $member['Nickname'] ?? $member['AccountName']) . '</td><td>' . htmlspecialchars((string)$member['AccountName']) . '</td><td>' . cms_community_html($roles[$member['Role']] ?? 'Unknown') . '</td><td>';
        foreach ($member['May'] as $change) {
            [$label, $title, $text] = $changes[$change];
            $html .= cms_community_ask_button(cms_community_text($label), ['action' => 'member', 'id' => (int)$group['GroupID'], 'account' => $account, 'change' => $change],
                ['title' => cms_community_text($title, $who), 'text' => cms_community_text($text), 'button' => cms_community_text($label)]);
        }
        $html .= '</td></tr>';
    }
    if (!$found['members']) $html .= '<tr><td colspan="4">' . cms_community_html('Nobody.') . '</td></tr>';
    return $html . '</table>' . cms_community_pages($found);
}

if (isset($_GET['ajax']) && (isset($_GET['group']) || isset($_GET['members']) || isset($_GET['pictures']))) {
    header('Content-Type: application/json');
    $number = fn(string $name): int => is_string($_GET[$name] ?? null) ? (int)$_GET[$name] : 0;
    try {
        if (isset($_GET['members'])) {
            $found = ManageGroupMembers($community, $actor, $number('members'), $number('page'));
            if (!$found['members'] && $found['page'] > $found['pages']) {
                $found = ManageGroupMembers($community, $actor, $number('members'), $found['pages']);   // the last one of the last page was removed
            }
            $answer = ['name' => cms_community_text('Members of %s', $found['group']['Name']), 'details' => community_group_members($found)];
        } elseif (isset($_GET['pictures'])) {
            $found = ManageListGroupPictures($community, $actor, ($_GET['kind'] ?? '') === 'logo' ? 'logo' : 'avatar', $number('pictures'), $number('page'));
            $html = '';
            foreach ($found['pictures'] as $picture) {
                $html .= '<button type="button" data-hash="' . $picture['Hash'] . '" aria-pressed="false" aria-label="' . cms_community_html('Choose this picture') . '">' . '<img alt="" src="' . htmlspecialchars(cms_community_url($picture['Thumbnail'])) . '"></button>';
            }
            $answer = ['pictures' => $html, 'pages' => cms_community_pages($found)];
        } else {
            $group = ManageGetGroup($community, $actor, $number('group'));
            $answer = ['id' => (int)$group['UniqueID'], 'name' => $group['name'], 'details' => community_group_details($group), 'fields' => $group['May']['edit'] ? community_group_fields($group) : '',
                'avatar' => ['hash' => (string)$group['avatar'], 'image' => cms_community_avatar($group['avatar'], '_medium')], 'logo' => ['hash' => (string)$group['game_logo_hash'], 'image' => community_group_logo($group)], 'game' => (int)$group['game_appid'] ?: ''];
        }
        $answer['ok'] = true;
    } catch (ManageError $e) {
        http_response_code(400);
        $answer = ['ok' => false, 'message' => cms_community_text($e->getMessage())];
    }
    echo json_encode($answer, JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}

// ------------------------------------------------------------------------ the list
$search = is_string($_GET['q'] ?? null) ? trim(mb_scrub($_GET['q'], 'UTF-8')) : '';
$official = ($_GET['official'] ?? '') === '1';
$filters = ['search' => $search, 'official' => $official];
try {
    $found = ManageFindGroups($community, $actor, $filters, (int)($_GET['page'] ?? 1));
    if (!$found['groups'] && $found['page'] > $found['pages']) {
        $found = ManageFindGroups($community, $actor, $filters, $found['pages']);
    }
    $empty = cms_community_html('No group found.');
} catch (ManageError $e) {
    $found = ['groups' => [], 'total' => 0, 'page' => 1, 'pages' => 1];
    $empty = cms_community_html($e->getMessage());
}
$tbodyHtml = $found['groups'] ? '' : "<tr><td colspan=\"7\">$empty</td></tr>";
foreach ($found['groups'] as $group) {
    $id = (int)$group['GroupID'];
    $tbodyHtml .= '<tr><td><a href="?group=' . $id . '" class="openBtn" data-id="' . $id . '">' . cms_community_avatar($group['Avatar']) . htmlspecialchars((string)$group['Name']) . '</a></td>'
        . '<td class="actions"><button type="button" class="openBtn btn btn-small" data-id="' . $id . '">' . cms_community_html('Open') . '</button></td><td>' . htmlspecialchars((string)$group['Url']) . "</td><td>$id</td>"
        . '<td>' . cms_community_member_link((int)$group['OwnerID'], $group['OwnerName']) . '</td><td>' . (int)$group['MemberCount'] . '</td><td>'
        . community_group_badges(['is_official' => $group['IsOfficial'], 'is_locked' => $group['IsLocked'], 'is_closed' => $group['IsClosed'], 'is_public' => $group['IsPublic'], 'Hidden' => $group['Hidden']]) . '</td></tr>';
}
$paginationHtml = cms_admin_pagination($found['page'], $found['pages'], ($search !== '' ? ['q' => $search] : []) + ($official ? ['official' => 1] : []));
$totalText = cms_community_text('Groups: %s', $found['total']);

if (isset($_GET['ajax'])) {
    header('Content-Type: application/json');
    echo json_encode(['tbody' => $tbodyHtml, 'pagination' => $paginationHtml, 'rows' => [], 'page' => $found['page'], 'total' => $totalText], JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}

$mayEdit = $actor->can('community_groups');
require_once __DIR__ . '/admin_header.php';
echo cms_community_assets();
?>
<div class="cms-community">
<h2><?php echo cms_community_html('Groups'); ?></h2>
<p class="cms-community-about"><?php echo cms_community_html('Groups of members, and the official groups of games.'); ?></p>
<form method="get" id="search-form" class="cms-community-filter">
    <label><?php echo cms_community_html('Name, address or number'); ?> <input type="text" name="q" id="search-box" maxlength="255" value="<?php echo htmlspecialchars($search); ?>"></label>
    <label><?php echo cms_community_html('Show'); ?> <select name="official" id="search-official">
        <option value=""><?php echo cms_community_html('All groups'); ?></option>
        <option value="1"<?php echo $official ? ' selected' : ''; ?>><?php echo cms_community_html('Official groups'); ?></option>
    </select></label>
    <button type="submit" class="btn btn-small"><?php echo cms_community_html('Search'); ?></button>
</form>
<?php if ($mayEdit) : ?>
<p><button type="button" id="createBtn" class="btn btn-primary"><?php echo cms_community_html('Create an official group'); ?></button></p>
<?php endif; ?>
<p id="pageMessage" role="alert"></p>
<p id="total"><?php echo htmlspecialchars($totalText); ?></p>
<div class="cms-community-scroll">
<table class="data-table">
<thead><tr><?php foreach (['Group', 'Actions', 'Address', 'Number', 'Owner', 'Members', 'State'] as $label) echo '<th>' . cms_community_html($label) . '</th>'; ?></tr></thead>
<tbody id="groups-body">
<?php echo $tbodyHtml; ?>
</tbody>
</table>
</div>
<?php echo $paginationHtml . cms_community_zone(); ?>
</div>
<?php echo cms_community_details_popup('groupPopup'); ?>
<?php if ($mayEdit) : ?>
<?php echo cms_community_details_popup('membersPopup'); ?>
<?php
$game = fn(string $name): string => '<label>' . cms_community_html('Game (AppID)') . " <input type=\"number\" name=\"$name\" min=\"1\" max=\"999999999\"></label>";
echo cms_community_form_popup('editPopup', 'Edit', '<div id="editFields"></div>', 'Save');
echo cms_community_form_popup('officialPopup', 'Make official', '<input type="hidden" name="action" value="official"><input type="hidden" name="id"><p>' . cms_community_html('It becomes the official group of a game. A group without an owner goes to your Steam account.') . '</p>' . $game('game_appid'), 'Make official');
echo cms_community_form_popup('picturePopup', 'Picture', '<input type="hidden" name="action" value="picture"><input type="hidden" name="id"><input type="hidden" name="kind"><input type="hidden" name="hash"><p class="cms-community-now">' . cms_community_html('Now chosen:') . ' <span id="pictureNow" class="cms-community-picture"></span> <button type="button" id="pictureNone">' . cms_community_html('No picture') . '</button></p>'
    . '<div id="pictureGrid" class="cms-community-pictures"></div><div id="picturePages"></div>' . cms_community_file_input('Or upload a new one (JPEG, PNG, GIF or WebP)'), 'Save');
if ($actor->steamAccountId !== null) {
    $input = fn(string $name, string $label): string => cms_community_input("fields[$name]", cms_community_html($label), '');
    echo cms_community_form_popup('createPopup', 'Create an official group', '<input type="hidden" name="action" value="create"><p>' . cms_community_html('It belongs to your linked Steam account: %s', cms_steam_account_names([$actor->steamAccountId])[$actor->steamAccountId] ?? '') . '</p>'
        . '<label>' . cms_community_html('Name') . ' <input type="text" name="fields[name]" maxlength="255" required></label>' . $input('abbreviated_name', 'Abbreviation') . $input('url', 'Address')
        . $game('fields[game_appid]') . '<p>' . cms_community_html('Its picture and the logo of the game are chosen in the window that opens afterwards.') . '</p>', 'Create');
}
?>
<template id="linkPopup">
<div class="cms-popup" role="dialog" aria-modal="true" aria-labelledby="linkTitle">
<div class="cms-popup-box">
<h3 id="linkTitle"><?php echo cms_community_html('Official group'); ?></h3>
<p><strong><?php echo cms_community_html('Link your Steam account first.'); ?></strong> <?php echo cms_community_html('An official group belongs to a Steam account, and your CMS account is not linked to one yet.'); ?></p>
<p><?php if (cms_has_permission('manage_admins') && cms_admin_steam_ready()) : ?>
<a href="admin_users.php?q=<?php echo urlencode(cms_read_admins(cms_read_roles())[$actor->id]['username'] ?? ''); ?>"><?php echo cms_community_html('Link it on the page Administrators, column Steam Account'); ?></a>
<?php else : echo cms_community_html('An administrator who manages accounts can link it on the page Administrators.'); endif; ?></p>
<p><button type="button" class="cms-popup-close"><?php echo cms_community_html('Close'); ?></button></p>
</div>
</div>
</template>
<?php endif; ?>
<script>
$(function(){
    var csrf=<?php echo json_encode(cms_get_csrf_token()); ?>, url='community_groups.php', $body=$('#groups-body');
    var table=adminTable(url,$body,function(){ return {q:$('#search-box').val(),official:$('#search-official').val()}; });
    table.page=<?php echo (int)$found['page']; ?>;
    table.loaded=function(res){ $('#total').text(res.total); };
    $('#search-box').on('input',function(){ table.load(1); });
    $('#search-official').on('change',function(){ table.load(1); });
    $('#search-form').on('submit',function(e){ e.preventDefault(); table.load(1); });

    var details=communityDetails('groupPopup',url), members=null;
    $body.on('click','.openBtn',function(e){ e.preventDefault(); details.open({group:$(this).data('id')}); });
    function changed(res,fields){
        table.load(table.page);
        if(fields&&fields.action==='delete') details.popup.close(); else details.reload();
        if(members) members.reload();
        communitySay((res&&res.notice)||'');
    }
    communityAsk(url,csrf,changed);
<?php if (is_string($_GET['group'] ?? null) && ctype_digit($_GET['group'])) : ?>
    details.open({group:<?php echo (int)$_GET['group']; ?>});
<?php endif; ?>
<?php if ($mayEdit) : ?>
    var text=<?php echo json_encode(['edit' => cms_community_text('Edit %s'), 'official' => cms_community_text('Make %s official'), 'avatar' => cms_community_text('Picture of %s'), 'logo' => cms_community_text('Logo of the game of %s'), 'none' => cms_community_text('None')], JSON_HEX_TAG); ?>;
    function title(what){ return text[what].replace('%s',function(){ return details.answer.name; }); }

    var edit=communityForm('editPopup',url,csrf,changed,function(form){
        return $.extend({action:'edit',id:details.answer.id,reason:form.reason.value},communityChanged($('#editFields')));
    });
    details.popup.$.on('click','.editBtn',function(){
        edit.form.reason.value='';
        $('#editFields').html(details.answer.fields);
        $('#editPopupTitle').text(title('edit'));
        edit.open();
    });

    members=communityDetails('membersPopup',url);
    details.popup.$.on('click','.membersBtn',function(){ members.open({members:details.answer.id,page:1}); });
    members.popup.$.on('click','.cms-community-pages a',function(e){ e.preventDefault(); members.open({members:members.query.members,page:$(this).data('page')}); });

    var official=communityForm('officialPopup',url,csrf,changed);
    details.popup.$.on('click','.officialBtn',function(){
        official.form.reset();
        official.form.id.value=details.answer.id;
        official.form.game_appid.value=details.answer.game;
        $('#officialPopupTitle').text(title('official'));
        official.open();
    });

    var picture=communityForm('picturePopup',url,csrf,changed,function(form){ return new FormData(form); }), preview=null, request=0;
    function choose(hash,$image){
        if(preview) URL.revokeObjectURL(preview);
        preview=null;
        picture.form.hash.value=hash;
        $('#pictureNow').empty().append($image);
        $('#pictureGrid button').each(function(){ $(this).attr('aria-pressed',String(hash!==''&&$(this).data('hash')===hash)); });
    }
    function pictures(page){
        var mine=++request;
        $.get(url,{ajax:1,pictures:details.answer.id,kind:picture.form.kind.value,page:page},null,'json').done(function(res){
            if(mine!==request) return;   // another page or group was asked for meanwhile
            $('#pictureGrid').html(res.pictures);
            $('#picturePages').html(res.pages);
            $('#pictureGrid button').each(function(){ $(this).attr('aria-pressed',String($(this).data('hash')===picture.form.hash.value)); });
        });
    }
    details.popup.$.on('click','.pictureBtn',function(){
        var kind=$(this).data('kind'), now=details.answer[kind];
        picture.form.reset();
        picture.form.id.value=details.answer.id;
        picture.form.kind.value=kind;
        $('#pictureGrid').empty().toggleClass('cms-community-logos',kind==='logo');
        $('#pictureNow').toggleClass('cms-community-logo',kind==='logo');
        choose(now.hash,now.image?$(now.image):$('<em>').text(text.none));
        $('#picturePopupTitle').text(title(kind));
        picture.open();
        pictures(1);
    });
    $('#pictureGrid').on('click','button',function(){ picture.form.picture.value=''; choose($(this).data('hash'),$(this).find('img').clone()); });
    $('#picturePages').on('click','a',function(e){ e.preventDefault(); pictures($(this).data('page')); });
    $('#pictureNone').on('click',function(){ picture.form.picture.value=''; choose('',$('<em>').text(text.none)); });
    $(picture.form.picture).on('change',function(){
        if(!this.files.length) return;
        choose('',$('<img alt="">'));
        preview=URL.createObjectURL(this.files[0]);
        $('#pictureNow img').attr('src',preview);
    });

    var link=adminPopup('linkPopup');
    details.popup.$.on('click','.linkFirst',link.open);
<?php if ($actor->steamAccountId !== null) : ?>
    var create=communityForm('createPopup',url,csrf,function(res){ changed(); details.open({group:res.group}); });
    $('#createBtn').on('click',function(){ create.form.reset(); create.open(); });
<?php else : ?>
    $('#createBtn').on('click',link.open);
<?php endif; ?>
<?php endif; ?>
});
</script>
<?php include __DIR__ . '/admin_footer.php'; ?>
