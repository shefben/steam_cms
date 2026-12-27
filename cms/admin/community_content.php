<?php
/** What members wrote and uploaded: search, hide, restore and delete. */
require_once __DIR__ . '/../community_bridge.php';
$actor = cms_community_page('community_content.php');
require_once __DIR__ . '/../community_view.php';

$community = cms_community_db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    cms_community_answer(function () use ($community, $actor): array {
        // Numbers of files are longer than those of accounts.
        $id = preg_match('/\A\d{1,18}\z/', cms_community_post('id')) ? (int)$_POST['id'] : 0;
        $type = cms_community_post('type');
        $reason = cms_community_post('reason');
        switch (cms_community_post('action')) {
            case 'hide':
                return ManageHideContent($community, $actor, $type, $id, $reason) ? [] : ['notice' => cms_community_text('It was hidden already.')];
            case 'restore':
                ManageRestoreContent($community, $actor, $type, $id, $reason);
                return [];
            case 'delete':
                return ManageDeleteContent($community, $actor, $type, $id, cms_community_post('confirmed') === '1', $reason) ? ['notice' => cms_community_text('Deleted.')]
                    : ['notice' => cms_community_text('Deleted, but its picture could not be removed.'), 'pictures' => $id];
            case 'pictures':
                return ManageDeletePictures($community, $actor, $id) ? ['notice' => cms_community_text('The picture is removed.')]
                    : ['notice' => cms_community_text('The picture could not be removed.'), 'pictures' => $id];
            case 'bulk_hide':
                return cms_community_bulk(fn(int $id) => ManageHideContent($community, $actor, $type, $id, $reason), 'Hidden already: %s.');
        }
        throw new DomainException(cms_community_text('Unknown action.'));
    });
}

$type = is_string($_GET['type'] ?? null) && isset(MANAGE_CONTENT_TYPES[$_GET['type']]) ? $_GET['type'] : 'profile_comment';

/** The details of an item with its whole text and the buttons for what the actor may do. */
function community_content_details(string $type, array $item): string
{
    $id = (int)$item['ID'];
    $may = $item['May'];
    $kind = cms_community_text(MANAGE_CONTENT_TYPES[$type]);
    $row = fn(string $label, string $html): string => '<tr><th>' . cms_community_html($label) . "</th><td>$html</td></tr>";
    $fields = ['type' => $type, 'id' => $id];

    $html = '<p>' . ($item['Hidden'] ? cms_community_badge(cms_community_text('Hidden'), 'orange') : cms_community_badge(cms_community_text('Visible'), 'green')) . '</p><p>';
    if ($may['hide']) {
        $html .= cms_community_ask_button(cms_community_text('Hide'), ['action' => 'hide'] + $fields, ['title' => cms_community_text('Hide: %s', $kind),
            'text' => cms_community_text('Only its author and the administration still see it, with a note. The author can read the reason.'), 'button' => cms_community_text('Hide')]);
    }
    if ($may['restore']) {
        $html .= cms_community_ask_button(cms_community_text('Restore'), ['action' => 'restore'] + $fields, ['title' => cms_community_text('Restore: %s', $kind), 'text' => cms_community_text('Everybody sees it again.'), 'button' => cms_community_text('Restore')]);
    }
    if ($may['delete']) {
        $html .= cms_community_ask_button(cms_community_text('Delete'), ['action' => 'delete'] + $fields, ['title' => cms_community_text('Delete: %s', $kind),
            'text' => cms_community_text('To take it out of view only, hide it instead.'), 'warning' => $type === 'group' ? cms_community_text('This is final. The group, its members, announcements, events, comments and discussions are deleted.')
                : cms_community_text('This is final. It is deleted with everything that belongs to it, such as replies and comments.'),
            'confirm' => cms_community_text('Yes, delete it for good'), 'button' => cms_community_text('Delete')]);
    }
    $html .= '</p>' . ($may['note'] !== '' ? '<p>' . cms_community_html($may['note']) . '</p>' : '');
    $html .= '<div class="cms-community-whole">' . htmlspecialchars($item['Text']) . '</div><table>' . $row('Author', cms_community_member_link((int)$item['Author'], $item['AuthorName'])) . $row('Date', cms_community_time($item['Date']));
    if ($item['GroupName'] !== null) $html .= $row('Group', cms_community_link('community_groups.php', htmlspecialchars($item['GroupName']), ['group' => $item['GroupID']]));
    if ($item['Hidden']) $html .= $row('State', htmlspecialchars(cms_community_hidden($item['Hidden'])));
    if ($item['Path'] !== null) $html .= $row('Page', cms_community_public_link($item['Path'], cms_community_html('Open in the community')));
    return $html . $row('Number', (string)$id) . '</table>' . cms_community_zone();
}

if (isset($_GET['ajax'], $_GET['item'])) {
    header('Content-Type: application/json');
    try {
        $item = ManageGetContent($community, $actor, $type, is_string($_GET['item']) ? (int)$_GET['item'] : 0);
        $answer = ['ok' => true, 'name' => cms_community_text(MANAGE_CONTENT_TYPES[$type]), 'details' => community_content_details($type, $item)];
    } catch (ManageError $e) {
        http_response_code(400);
        $answer = ['ok' => false, 'message' => cms_community_text($e->getMessage())];
    }
    echo json_encode($answer, JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}

// ------------------------------------------------------------------------ the list
$typed = fn(string $name): string => is_string($_GET[$name] ?? null) ? trim(mb_scrub($_GET[$name], 'UTF-8')) : '';
$states = ['' => 'All', 'visible' => 'Visible', 'hidden' => 'Hidden'];
$state = isset($states[$typed('state')]) ? $typed('state') : '';
$search = ['q' => $typed('q'), 'author' => $typed('author'), 'group' => $typed('group'), 'profile' => $type === 'profile_comment' ? $typed('profile') : ''];
try {
    $filters = ['text' => $search['q'], 'hidden' => ['visible' => false, 'hidden' => true][$state] ?? null];
    foreach (['author' => 'Give the author as an account ID or SteamID.', 'profile' => 'Give the profile as an account ID or SteamID.'] as $name => $message) {
        $filters[$name] = $search[$name] === '' ? 0 : cms_steam_account_number($search[$name]) ?? throw new ManageError($message);
    }
    if ($search['group'] !== '' && !preg_match('/\A[1-9]\d{0,9}\z/', $search['group'])) {
        throw new ManageError('Give the group as its number.');
    }
    $filters['group'] = (int)$search['group'];
    $found = ManageListContent($community, $actor, $type, $filters, (int)($_GET['page'] ?? 1));
    if (!$found['items'] && $found['page'] > $found['pages']) {
        $found = ManageListContent($community, $actor, $type, $filters, $found['pages']);
    }
    $empty = cms_community_html('Nothing found.');
} catch (ManageError $e) {
    $found = ['items' => [], 'total' => 0, 'page' => 1, 'pages' => 1];
    $empty = cms_community_html($e->getMessage());
}
$tbodyHtml = $found['items'] ? '' : "<tr><td colspan=\"7\">$empty</td></tr>";
foreach ($found['items'] as $item) {
    $id = (int)$item['ID'];
    $text = trim($item['Text']) !== '' ? mb_strimwidth($item['Text'], 0, 160, '…') : cms_community_text('No text');
    $tbodyHtml .= '<tr><td>' . ($item['May']['hide'] ? '<input type="checkbox" class="communityPick" value="' . $id . '" aria-label="' . cms_community_html('Choose number %s', $id) . '">' : '') . '</td>'
        . '<td class="actions"><button type="button" class="openBtn btn btn-small" data-id="' . $id . '">' . cms_community_html('Open') . '</button></td>'
        . '<td class="cms-community-text">' . htmlspecialchars($text) . '</td><td>' . cms_community_member_link((int)$item['Author'], $item['AuthorName']) . '</td>'
        . '<td>' . ($item['GroupName'] !== null ? cms_community_link('community_groups.php', htmlspecialchars($item['GroupName']), ['group' => $item['GroupID']]) : '') . '</td><td class="cms-community-when">' . cms_community_time($item['Date']) . '</td>'
        . '<td>' . ($item['Hidden'] ? cms_community_badge(cms_community_text('Hidden'), 'orange') : cms_community_badge(cms_community_text('Visible'), 'green')) . '</td></tr>';
}
$paginationHtml = cms_admin_pagination($found['page'], $found['pages'], array_filter(['type' => $type, 'state' => $state] + $search, fn(string $value): bool => $value !== ''));
$totalText = cms_community_text('Found: %s', $found['total']);

if (isset($_GET['ajax'])) {
    header('Content-Type: application/json');
    echo json_encode(['tbody' => $tbodyHtml, 'pagination' => $paginationHtml, 'rows' => [], 'page' => $found['page'], 'total' => $totalText, 'type' => $type], JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}

require_once __DIR__ . '/admin_header.php';
echo cms_community_assets();
?>
<div class="cms-community">
<h2><?php echo cms_community_html('Content'); ?></h2>
<p class="cms-community-about"><?php echo cms_community_html('What members wrote and uploaded, the newest first. Hidden content can be restored, deleted content cannot.'); ?></p>
<form method="get" id="search-form" class="cms-community-filter">
    <label><?php echo cms_community_html('Kind'); ?> <select name="type">
<?php foreach (MANAGE_CONTENT_TYPES as $key => $label) : ?>
        <option value="<?php echo $key; ?>"<?php echo $key === $type ? ' selected' : ''; ?>><?php echo cms_community_html($label); ?></option>
<?php endforeach; ?>
    </select></label>
    <label><?php echo cms_community_html('State'); ?> <select name="state">
<?php foreach ($states as $key => $label) : ?>
        <option value="<?php echo $key; ?>"<?php echo $key === $state ? ' selected' : ''; ?>><?php echo cms_community_html($label); ?></option>
<?php endforeach; ?>
    </select></label>
    <label><?php echo cms_community_html('Text'); ?> <input type="text" name="q" maxlength="255" value="<?php echo htmlspecialchars($search['q']); ?>"></label>
    <label><?php echo cms_community_html('Author (ID or SteamID)'); ?> <input type="text" name="author" maxlength="32" value="<?php echo htmlspecialchars($search['author']); ?>"></label>
    <label><?php echo cms_community_html('Group (number)'); ?> <input type="text" name="group" maxlength="10" value="<?php echo htmlspecialchars($search['group']); ?>"></label>
    <label id="onProfile"><?php echo cms_community_html('On the profile of (ID or SteamID)'); ?> <input type="text" name="profile" maxlength="32" value="<?php echo htmlspecialchars($search['profile']); ?>"></label>
    <button type="submit" class="btn btn-small"><?php echo cms_community_html('Search'); ?></button>
</form>
<p id="pageMessage" role="alert"></p>
<p id="total"><?php echo htmlspecialchars($totalText); ?></p>
<p><?php echo cms_community_bulk_button(cms_community_text('Hide the chosen'), ['action' => 'bulk_hide'], ['title' => cms_community_text('Hide %s items'),
    'text' => cms_community_text('One reason for all. The authors can read it.'), 'button' => cms_community_text('Hide')]); ?></p>
<div class="cms-community-scroll">
<table class="data-table">
<thead><tr><th><input type="checkbox" id="pickAll" aria-label="<?php echo cms_community_html('Choose all'); ?>"></th><?php foreach (['Actions', 'Text', 'Author', 'Group', 'Date', 'State'] as $label) echo '<th>' . cms_community_html($label) . '</th>'; ?></tr></thead>
<tbody id="content-body">
<?php echo $tbodyHtml; ?>
</tbody>
</table>
</div>
<?php echo $paginationHtml . cms_community_zone(); ?>
</div>
<?php echo cms_community_details_popup('contentPopup'); ?>
<script>
$(function(){
    var csrf=<?php echo json_encode(cms_get_csrf_token()); ?>, url='community_content.php', $body=$('#content-body'), $filter=$('.cms-community-filter');
    var again=<?php echo json_encode(cms_community_text('Try again'), JSON_HEX_TAG); ?>;
    function field(name){ return $filter.find('[name='+name+']').val(); }
    function filters(){
        return {type:field('type'),state:field('state'),q:field('q'),author:field('author'),group:field('group'),profile:field('profile')};
    }
    var table=adminTable(url,$body,filters);
    table.page=<?php echo (int)$found['page']; ?>;
    function onProfile(){ $('#onProfile').toggle(field('type')==='profile_comment'); }
    onProfile();
    $filter.on('change','select',function(){ onProfile(); table.load(1); });
    $filter.on('input','input',function(){ table.load(1); });
    $('#search-form').on('submit',function(e){ e.preventDefault(); table.load(1); });

    var details=communityDetails('contentPopup',url);
    $body.on('click','.openBtn',function(){ details.open({type:shown,item:$(this).data('id')}); });
    function notice(res){
        var $message=communitySay(res.notice||'');
        // A picture that is left would still open at its address.
        if(res.pictures) $('<button type="button" class="btn btn-small">').text(again).appendTo($message).on('click',function(){
            adminPost(url,{action:'pictures',id:res.pictures},csrf,$('<p>').appendTo($message)).done(notice);
        });
    }
    var ask=communityAsk(url,csrf,function(res,fields){
        table.load(table.page);
        if(fields.action==='delete') details.popup.close(); else details.reload();
        notice(res);
    });
    // The kind of the rows, not the one that may be chosen by now.
    var shown=field('type'), unpick=communityBulk($body,function(what){ what.fields.type=shown; ask(what); });
    table.loaded=function(res){ $('#total').text(res.total); shown=res.type; unpick(); };
<?php if (is_string($_GET['item'] ?? null) && ctype_digit($_GET['item'])) : ?>
    details.open({type:field('type'),item:<?php echo json_encode($_GET['item']); ?>});
<?php endif; ?>
});
</script>
<?php include __DIR__ . '/admin_footer.php'; ?>
