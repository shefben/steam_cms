<?php
/** Members of the community: search, details, edit, mute, suspend, profile state and the Steam ban. */
require_once __DIR__ . '/../community_bridge.php';
$actor = cms_community_page('community_members.php');
require_once __DIR__ . '/../community_view.php';

$community = cms_community_db();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && cms_community_post('action') !== 'list') {
    cms_community_answer(function () use ($community, $actor): array {
        $id = cms_community_post_id('id');
        $reason = cms_community_post('reason');
        switch (cms_community_post('action')) {
            case 'edit':
                ManageUpdateMember($community, $actor, $id, is_array($_POST['fields'] ?? null) ? $_POST['fields'] : [], $reason);
                return [];
            case 'restrict':
                ManageRestrict($community, $actor, $id, cms_community_post('kind'), $reason, cms_community_post_days());
                return [];
            case 'lift':
                ManageLiftRestriction($community, $actor, cms_community_post_id('restriction'), $reason);
                return [];
            case 'state':
                ManageSetProfileState($community, $actor, $id, cms_community_post('state'), $reason);
                return [];
            case 'steam_ban':
                ManageSteamBan($community, $actor, $id, true, cms_community_post('confirmed') === '1', $reason);
                return [];
            case 'steam_unban':
                ManageSteamBan($community, $actor, $id, false, false, $reason);
                return [];
        }
        throw new DomainException(cms_community_text('Unknown action.'));
    });
}

/** What holds the member back and whether they are online, as badges. */
function community_member_badges(array $member, array $restrictions): string
{
    $html = '';
    if ((int)$member['Banned'] !== 0) $html .= cms_community_badge(cms_community_text('Banned from Steam'), 'red');
    foreach (array_unique(array_column($restrictions, 'Kind')) as $kind) {
        $html .= $kind === 'mute' ? cms_community_badge(cms_community_text('Muted'), 'orange') : cms_community_badge(cms_community_text('Suspended'), 'red');
    }
    if (!empty($member['State']['locked'])) $html .= cms_community_badge(cms_community_text('Profile locked'), 'orange');
    if (!empty($member['State']['closed'])) $html .= cms_community_badge(cms_community_text('Profile closed'), 'red');
    return $html . ((int)$member['Status'] > 0 ? cms_community_badge(cms_community_text('Online'), 'green') : cms_community_badge(cms_community_text('Offline'), 'grey'));
}

/** Years and months since the account was made; the emulator stores the time as text. */
function community_member_age(string $created): string
{
    $time = DateTime::createFromFormat('m/d/Y H:i:s', $created);
    $age = $time ? $time->diff(new DateTime()) : null;
    return $age ? cms_community_text('%s years, %s months', $age->y, $age->m) : '';
}

/** The details of a member, with the buttons for what the actor may do. */
function community_member_details(array $member): string
{
    $id = (int)$member['AccountID'];
    $may = $member['May'];
    $who = $member['Nickname'] ?? $member['AccountName'];
    $active = array_filter($member['Restrictions'], fn(array $row): bool => (bool)$row['Active']);
    $name = cms_community_names(array_merge(...array_map(fn(array $row): array => [[$row['ActorType'], $row['ActorID']], [$row['LiftedByType'], $row['LiftedByID']]], $member['Restrictions'])));
    $row = fn(string $label, string $html): string => '<tr><th>' . cms_community_html($label) . "</th><td>$html</td></tr>";

    $html = '<p>' . cms_community_avatar($member['Profile']['avatarID'] ?? null) . community_member_badges($member, $active) . '</p><p>';
    if ($may['edit']) $html .= '<button type="button" class="editBtn">' . cms_community_html('Edit') . '</button>';
    if ($may['restrict']) $html .= '<button type="button" class="restrictBtn">' . cms_community_html('Mute or suspend') . '</button>';
    if ($may['state']) {
        $html .= $member['State']['locked']
            ? cms_community_ask_button(cms_community_text('Unlock profile'), ['action' => 'state', 'id' => $id, 'state' => 'unlock'],
                ['title' => cms_community_text('Unlock the profile of %s', $who), 'text' => cms_community_text('They can edit their profile again.'), 'button' => cms_community_text('Unlock profile')])
            : cms_community_ask_button(cms_community_text('Lock profile'), ['action' => 'state', 'id' => $id, 'state' => 'lock'],
                ['title' => cms_community_text('Lock the profile of %s', $who), 'text' => cms_community_text('They can no longer edit their own profile.'), 'button' => cms_community_text('Lock profile')]);
        $html .= $member['State']['closed']
            ? cms_community_ask_button(cms_community_text('Reopen profile'), ['action' => 'state', 'id' => $id, 'state' => 'reopen'],
                ['title' => cms_community_text('Reopen the profile of %s', $who), 'text' => cms_community_text('Visitors see the profile again.'), 'button' => cms_community_text('Reopen profile')])
            : cms_community_ask_button(cms_community_text('Close profile'), ['action' => 'state', 'id' => $id, 'state' => 'close'],
                ['title' => cms_community_text('Close the profile of %s', $who), 'text' => cms_community_text('Visitors see a notice instead of the profile, with the reason you give here.'), 'button' => cms_community_text('Close profile')]);
    }
    if ($may['steam_ban']) {
        $html .= (int)$member['Banned'] !== 0
            ? cms_community_ask_button(cms_community_text('Lift Steam ban'), ['action' => 'steam_unban', 'id' => $id],
                ['title' => cms_community_text('Lift the Steam ban of %s', $who), 'text' => cms_community_text('This person can log in to Steam again.'), 'button' => cms_community_text('Lift Steam ban')])
            : cms_community_ask_button(cms_community_text('Ban from Steam'), ['action' => 'steam_ban', 'id' => $id],
                ['title' => cms_community_text('Ban %s from Steam', $who), 'text' => cms_community_text('To keep somebody out of the community only, suspend them instead.'),
                    'warning' => cms_community_text('This person will not be able to log in to Steam at all.'), 'confirm' => cms_community_text('Yes, ban this Steam account'), 'button' => cms_community_text('Ban from Steam')]);
    }
    $age = community_member_age((string)$member['Created']);
    $html .= '</p>' . ($may['note'] !== '' ? '<p>' . cms_community_html($may['note']) . '</p>' : '');

    $html .= '<table>' . $row('Account name', htmlspecialchars($member['AccountName'])) . $row('Account ID', (string)$id)
        . $row('SteamID', "STEAM_0:0:$id, " . (76561197960265728 + 2 * $id));
    if (isset($member['Email'])) $html .= $row('Email', htmlspecialchars($member['Email']));
    if (isset($member['IP'])) $html .= $row('IP address', htmlspecialchars($member['IP']));
    $html .= $row('Created', htmlspecialchars($member['Created'] . ($age !== '' ? " ($age)" : '')))
        . $row('Last login', cms_community_time($member['LastLogin']) ?: cms_community_html('Never'))
        . $row('Profile', $member['Profile'] ? '<a href="' . htmlspecialchars(cms_community_profile_url($id)) . '" target="_blank" rel="noopener">' . cms_community_html('Open in the community') . '</a>' : cms_community_html('None yet'));
    if ($member['State']['closed_reason'] !== '') $html .= $row('Closed because', htmlspecialchars($member['State']['closed_reason']));
    foreach (['CommentsMade' => 'Comments made', 'CommentsReceived' => 'Comments received', 'FriendCount' => 'Friends', 'GroupCount' => 'Groups', 'PlaySessions' => 'Play sessions'] as $key => $label) {
        $number = (string)$member['Stats'][$key];
        $comments = ['CommentsMade' => 'author', 'CommentsReceived' => 'profile'][$key] ?? null;
        $html .= $row($label, $comments ? cms_community_link('community_content.php', $number, ['type' => 'profile_comment', $comments => $id]) : $number);
    }
    $html .= '</table><h4>' . cms_community_html('Mutes and suspensions') . '</h4>';
    if ($member['Restrictions']) {
        $html .= '<table><tr>' . implode('', array_map(fn(string $label): string => '<th>' . cms_community_html($label) . '</th>', ['Kind', 'Reason', 'From', 'Until', 'Set by', 'Lifted'])) . '</tr>';
        foreach ($member['Restrictions'] as $entry) {
            $kind = $entry['Kind'] === 'mute' ? 'Mute' : 'Suspension';
            $lifted = $entry['LiftedAt'] === null ? '' : htmlspecialchars(cms_community_time($entry['LiftedAt']) . ', ' . $name($entry['LiftedByType'], $entry['LiftedByID'])
                . ((string)$entry['LiftReason'] !== '' ? ': ' . cms_community_text($entry['LiftReason']) : ''));
            if (in_array((int)$entry['RestrictionID'], $may['lift'], true)) {
                $lifted = cms_community_ask_button(cms_community_text('Lift'), ['action' => 'lift', 'id' => $id, 'restriction' => (int)$entry['RestrictionID']],
                    ['title' => $entry['Kind'] === 'mute' ? cms_community_text('Lift the mute of %s', $who) : cms_community_text('Lift the suspension of %s', $who), 'button' => cms_community_text('Lift')]);
            }
            $html .= '<tr><td>' . ($entry['Active'] ? '<strong>' . cms_community_html($kind) . '</strong>' : cms_community_html($kind)) . '</td><td>' . htmlspecialchars($entry['Reason']) . '</td><td>'
                . cms_community_time($entry['StartsAt']) . '</td><td>' . ($entry['EndsAt'] === null ? cms_community_html('Until lifted') : cms_community_time($entry['EndsAt'])) . '</td><td>'
                . htmlspecialchars($name($entry['ActorType'], $entry['ActorID'])) . "</td><td>$lifted</td></tr>";
        }
        $html .= '</table>';
    } else {
        $html .= '<p>' . cms_community_html('None so far.') . '</p>';
    }
    if ($member['Groups']) {
        $html .= '<h4>' . cms_community_html('Groups') . '</h4><ul>';
        foreach ($member['Groups'] as $group) {
            $html .= '<li><a href="' . htmlspecialchars(cms_community_url('groups/' . rawurlencode((string)($group['Url'] ?: $group['GroupID'])))) . '" target="_blank" rel="noopener">' . htmlspecialchars((string)$group['Name']) . '</a>'
                . ($group['Officer'] ? ' (' . cms_community_html('Officer') . ')' : '') . '</li>';
        }
        $html .= '</ul>';
    }
    if ($member['Played']) {
        $html .= '<h4>' . cms_community_html('Played last') . '</h4><table><tr><th>' . cms_community_html('Game') . '</th><th>' . cms_community_html('From') . '</th><th>' . cms_community_html('Until') . '</th></tr>';
        foreach ($member['Played'] as $game) {
            $html .= '<tr><td>' . htmlspecialchars($game['Name'] ?? "App $game[AppID]") . '</td><td>' . cms_community_time($game['Started']) . '</td><td>' . (cms_community_time($game['Ended']) ?: cms_community_html('Not ended')) . '</td></tr>';
        }
        $html .= '</table>';
    }
    return $html . cms_community_zone();
}

/** The fields of the edit form with what is stored; the script sends those that were changed. */
function community_member_fields(array $member): string
{
    $input = fn(string $name, string $label, ?string $value): string => cms_community_input($name, cms_community_html($label), $value);
    $profile = $member['Profile'];
    $html = $member['Nickname'] === null ? '' : $input('nickname', 'Nickname', $member['Nickname']);
    if (!$profile) {
        return $html;
    }
    require CMS_ROOT . '/community/include/countries.php';   // $country_code
    $html .= $input('real_name', 'Real name', $profile['real_name']) . $input('headLine', 'Headline', $profile['headLine'])
        . cms_community_textarea('summary', cms_community_html('Summary'), $profile['summary'])
        . $input('profile_url', 'Profile address', $profile['profile_url'])
        . cms_community_select('country', cms_community_html('Country'), (string)$profile['country'], $country_code)
        . $input('state', 'State', $profile['state']) . $input('city', 'City', $profile['city']);
    for ($i = 1; $i <= 3; $i++) {
        $html .= cms_community_input("website_title$i", cms_community_html('Website %s: title', $i), $profile["website_title$i"])
            . cms_community_input("website_url$i", cms_community_html('Website %s: address', $i), $profile["website_url$i"]);
    }
    return $html . cms_community_select('profile_visibility', cms_community_html('Who can see the profile'), (string)$profile['profile_visibility'], ['0' => cms_community_text('Everybody'), '1' => cms_community_text('Friends only'), '2' => cms_community_text('Private')])
        . cms_community_select('comment_permissions', cms_community_html('Who can comment on it'), (string)$profile['comment_permissions'], ['0' => cms_community_text('Everybody'), '1' => cms_community_text('Friends only'), '2' => cms_community_text('Nobody')]);
}

if (isset($_GET['ajax'], $_GET['member'])) {
    header('Content-Type: application/json');
    try {
        $member = ManageGetMember($community, $actor, is_string($_GET['member']) ? (int)$_GET['member'] : 0);
        $answer = ['ok' => true, 'id' => (int)$member['AccountID'], 'name' => $member['Nickname'] ?? $member['AccountName'], 'details' => community_member_details($member),
            'fields' => $member['May']['edit'] ? community_member_fields($member) : '', 'kinds' => $member['May']['restrict'], 'max_days' => $member['May']['max_days']];
    } catch (ManageError $e) {
        http_response_code(400);
        $answer = ['ok' => false, 'message' => cms_community_text($e->getMessage())];
    }
    echo json_encode($answer, JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}

// ------------------------------------------------------------------------ the list
$searches = ['name' => 'Name', 'id' => 'Account ID or SteamID'];
if ($actor->can('community_members')) $searches['email'] = 'Email';
if ($actor->can('community_ip_log')) $searches['ip'] = 'IP address';
[$sent, $page, $byScript] = cms_community_list_request('');
$by = is_string($sent['by'] ?? null) && isset($searches[$sent['by']]) ? $sent['by'] : 'name';
$states = ['' => 'All', 'online' => 'Online', 'restricted' => 'Muted or suspended', 'banned' => 'Banned from Steam'];
$state = is_string($sent['state'] ?? null) && isset($states[$sent['state']]) ? $sent['state'] : '';
$search = is_string($sent['q'] ?? null) ? trim(mb_scrub($sent['q'], 'UTF-8')) : '';
// Neither taken from nor put into the address of the page, see cms_community_list_request().
$private = in_array($by, ['email', 'ip'], true) || str_contains($search, '@');
if ($private && $_SERVER['REQUEST_METHOD'] !== 'POST') $search = '';
$columns = 6 + $actor->can('community_members') + $actor->can('community_ip_log');

$tbodyHtml = '';
try {
    // A SteamID of any spelling, else as typed: what is no number is refused there.
    $value = $by === 'id' && $search !== '' ? (string)(cms_steam_account_number($search) ?? $search) : $search;
    $found = ManageFindMembers($community, $actor, [$by => $value, 'state' => $state], $page);
    if (!$found['members'] && $found['page'] > $found['pages']) {
        $found = ManageFindMembers($community, $actor, [$by => $value, 'state' => $state], $found['pages']);
    }
    if (!$found['members']) $tbodyHtml = "<tr><td colspan=\"$columns\">" . cms_community_html('No member found.') . '</td></tr>';
} catch (ManageError $e) {
    $found = ['members' => [], 'total' => 0, 'page' => 1, 'pages' => 1];
    $tbodyHtml = "<tr><td colspan=\"$columns\">" . cms_community_html($e->getMessage()) . '</td></tr>';
}
foreach ($found['members'] as $member) {
    $id = (int)$member['AccountID'];
    // Both open the details, and both are on the left: in a narrow theme the table is wider than its window.
    $tbodyHtml .= '<tr><td><a href="?member=' . $id . '" class="openBtn" data-id="' . $id . '">' . cms_community_avatar($member['AvatarID']) . htmlspecialchars($member['Nickname'] ?? cms_community_text('No nickname')) . '</a></td>'
        . '<td class="actions"><button type="button" class="openBtn btn btn-small" data-id="' . $id . '">' . cms_community_html('Open') . '</button></td><td>' . htmlspecialchars($member['AccountName']) . "</td><td>$id</td>"
        . (array_key_exists('Email', $member) ? '<td>' . htmlspecialchars((string)$member['Email']) . '</td>' : '')
        . (array_key_exists('IP', $member) ? '<td>' . htmlspecialchars((string)$member['IP']) . '</td>' : '')
        . '<td>' . community_member_badges($member, $member['Restrictions']) . '</td><td>' . (cms_community_time($member['LastLogin']) ?: cms_community_html('Never')) . '</td></tr>';
}
$paginationHtml = cms_admin_pagination($found['page'], $found['pages'], ($search !== '' && !$private ? ['by' => $by, 'q' => $search] : []) + ($state !== '' ? ['state' => $state] : []), $private && $search !== '' ? 'search-form' : '');
$totalText = cms_community_text('Members: %s', $found['total']);

if ($byScript) {
    header('Content-Type: application/json');
    echo json_encode(['tbody' => $tbodyHtml, 'pagination' => $paginationHtml, 'rows' => [], 'page' => $found['page'], 'total' => $totalText], JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}

require_once __DIR__ . '/admin_header.php';
echo cms_community_assets();
?>
<div class="cms-community">
<h2><?php echo cms_community_html('Members'); ?></h2>
<p class="cms-community-about"><?php echo cms_community_html('A mute stops somebody from posting, a suspension from using the community. Neither affects Steam itself.'); ?></p>
<form method="post" action="community_members.php" id="search-form" style="margin-bottom:10px;">
    <input type="hidden" name="action" value="list"><input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(cms_get_csrf_token()); ?>">
    <label><?php echo cms_community_html('Search by'); ?> <select name="filters[by]" id="search-by">
<?php foreach ($searches as $key => $label) : ?>
        <option value="<?php echo $key; ?>"<?php echo $key === $by ? ' selected' : ''; ?>><?php echo cms_community_html($label); ?></option>
<?php endforeach; ?>
    </select></label>
    <input type="text" id="search-box" name="filters[q]" maxlength="255" aria-label="<?php echo cms_community_html('Search for'); ?>" value="<?php echo htmlspecialchars($search); ?>">
    <label><?php echo cms_community_html('State'); ?> <select name="filters[state]" id="search-state">
<?php foreach ($states as $key => $label) : ?>
        <option value="<?php echo $key; ?>"<?php echo $key === $state ? ' selected' : ''; ?>><?php echo cms_community_html($label); ?></option>
<?php endforeach; ?>
    </select></label>
    <button type="submit" class="btn btn-small"><?php echo cms_community_html('Search'); ?></button>
</form>
<p id="pageMessage" role="alert"></p>
<p id="total"><?php echo htmlspecialchars($totalText); ?></p>
<div class="cms-community-scroll">
<table class="data-table">
<thead><tr><?php foreach (['Member', 'Actions', 'Account name', 'ID'] as $label) echo '<th>' . cms_community_html($label) . '</th>'; ?>
<?php if ($actor->can('community_members')) echo '<th>' . cms_community_html('Email') . '</th>'; ?>
<?php if ($actor->can('community_ip_log')) echo '<th>' . cms_community_html('IP address') . '</th>'; ?>
<?php foreach (['Status', 'Last login'] as $label) echo '<th>' . cms_community_html($label) . '</th>'; ?></tr></thead>
<tbody id="members-body">
<?php echo $tbodyHtml; ?>
</tbody>
</table>
</div>
<?php echo $paginationHtml . cms_community_zone(); ?>
</div>

<?php echo cms_community_details_popup('memberPopup'); ?>
<template id="editPopup">
<div class="cms-popup" role="dialog" aria-modal="true" aria-labelledby="editTitle">
<div class="cms-popup-box">
<h3 id="editTitle"></h3>
<form autocomplete="off">
<div id="editFields"></div>
<label><?php echo cms_community_html('Reason'); ?> <textarea name="reason" maxlength="500"></textarea></label>
<p class="cms-popup-message" role="alert"></p>
<p><button type="submit"><?php echo cms_community_html('Save'); ?></button> <button type="button" class="cms-popup-close"><?php echo cms_community_html('Cancel'); ?></button></p>
</form>
</div>
</div>
</template>
<template id="restrictPopup">
<div class="cms-popup" role="dialog" aria-modal="true" aria-labelledby="restrictTitle">
<div class="cms-popup-box">
<h3 id="restrictTitle"></h3>
<form>
<input type="hidden" name="action" value="restrict">
<input type="hidden" name="id">
<label><?php echo cms_community_html('What'); ?> <select name="kind">
    <option value="mute"><?php echo cms_community_html('Mute: cannot post, comment, upload or invite'); ?></option>
    <option value="suspend"><?php echo cms_community_html('Suspend: cannot use the community'); ?></option>
</select></label>
<label><?php echo cms_community_html('Days'); ?> <input type="number" name="days" min="1" step="1" required></label>
<p id="restrictMax"></p>
<label class="cms-popup-tick" id="noEnd"><input type="checkbox" name="no_end" value="1"> <?php echo cms_community_html('No end: until somebody lifts it'); ?></label>
<label><?php echo cms_community_html('Reason (the member sees it)'); ?> <textarea name="reason" maxlength="500"></textarea></label>
<p><?php echo cms_community_html('Replaces a restriction of the same kind.'); ?></p>
<p class="cms-popup-message" role="alert"></p>
<p><button type="submit"><?php echo cms_community_html('Restrict'); ?></button> <button type="button" class="cms-popup-close"><?php echo cms_community_html('Cancel'); ?></button></p>
</form>
</div>
</div>
</template>
<script>
$(function(){
    var csrf=<?php echo json_encode(cms_get_csrf_token()); ?>, url='community_members.php';
    var text=<?php echo json_encode(['edit' => cms_community_text('Edit %s'), 'restrict' => cms_community_text('Mute or suspend %s'), 'max' => cms_community_text('At most %s days.')], JSON_HEX_TAG); ?>;
    function filters(){ return {by:$('#search-by').val(),q:$('#search-box').val(),state:$('#search-state').val()}; }
    var table=adminTable(url,$('#members-body'),filters,csrf), shown=<?php echo json_encode(json_encode(['by' => $by, 'q' => $search, 'state' => $state], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE), JSON_HEX_TAG | JSON_HEX_AMP); ?>;
    table.page=<?php echo (int)$found['page']; ?>;
    table.loaded=function(res){ $('#total').text(res.total); shown=JSON.stringify(filters()); };
    $('#search-box').on('input',function(){ table.load(1); });
    $('#search-by,#search-state').on('change',function(){ table.load(1); });
    $('#search-form').on('submit',function(e){ e.preventDefault(); table.load(1); });
    // Coming back, the browser may fill in the search again beside the rows of the page without it. A page that it kept
    // whole still has its rows.
    function restored(){ if(JSON.stringify(filters())!==shown) table.load(1); }
    $(window).on('pageshow',restored);
    if(document.readyState==='complete') setTimeout(restored);   // it was shown before this ran

    var details=communityDetails('memberPopup',url);
    function changed(){ table.load(table.page); details.reload(); }
    $('#members-body').on('click','.openBtn',function(e){ e.preventDefault(); details.open({member:$(this).data('id')}); });

    communityAsk(url,csrf,changed);

    var edit=communityForm('editPopup',url,csrf,changed,function(form){
        return $.extend({action:'edit',id:details.answer.id,reason:form.reason.value},communityChanged($('#editFields')));
    });
    details.popup.$.on('click','.editBtn',function(){
        edit.form.reason.value='';
        $('#editFields').html(details.answer.fields);
        $('#editTitle').text(text.edit.replace('%s',function(){ return details.answer.name; }));
        edit.open();
    });

    var restrict=communityForm('restrictPopup',url,csrf,changed), form=restrict.form;
    $(form.no_end).on('change',function(){ form.days.disabled=this.checked; });
    details.popup.$.on('click','.restrictBtn',function(){
        form.reset();
        form.id.value=details.answer.id;
        $(form.kind).find('option').each(function(){ this.disabled=this.hidden=details.answer.kinds.indexOf(this.value)<0; });
        form.kind.value=details.answer.kinds[0];
        form.days.disabled=false;
        if(details.answer.max_days) form.days.max=details.answer.max_days; else form.days.removeAttribute('max');
        $('#restrictMax').text(details.answer.max_days?text.max.replace('%s',details.answer.max_days):'').toggle(!!details.answer.max_days);
        $('#noEnd').toggle(!details.answer.max_days);
        $('#restrictTitle').text(text.restrict.replace('%s',function(){ return details.answer.name; }));
        restrict.open();
    });
<?php if (is_string($_GET['member'] ?? null) && ctype_digit($_GET['member'])) : ?>
    details.open({member:<?php echo (int)$_GET['member']; ?>});
<?php endif; ?>
});
</script>
<?php include __DIR__ . '/admin_footer.php'; ?>
