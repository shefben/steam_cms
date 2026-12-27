<?php
/** Reports of members and visitors: the queue with what was reported beside it, and what can be done about it. */
require_once __DIR__ . '/../community_bridge.php';
$actor = cms_community_page('community_reports.php');
require_once __DIR__ . '/../community_view.php';

$community = cms_community_db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    cms_community_answer(function () use ($community, $actor): array {
        $id = cms_community_post_id('id');
        $reason = cms_community_post('reason');
        switch (cms_community_post('action')) {
            case 'hide':
            case 'mute':
            case 'suspend':
                $done = ManageHandleReport($community, $actor, $id, $_POST['action'], $reason, $_POST['action'] === 'hide' ? null : cms_community_post_days(), cms_community_post('also') === '1');
                return ['notice' => implode(' ', array_filter([$done['already'] ? cms_community_text('It was hidden already. The report is closed.') : '',
                    $done['others'] ? cms_community_text('Other reports closed with it: %s.', $done['others']) : '']))];
            case 'dismiss':
                ManageResolveReport($community, $actor, $id, 'resolved', $reason);
                return [];
            case 'review':
                ManageResolveReport($community, $actor, $id, 'reviewed', $reason);
                return [];
            case 'bulk_hide':
                return cms_community_bulk(fn(int $id) => !ManageHandleReport($community, $actor, $id, 'hide', $reason)['already'], 'Hidden already, so only closed: %s.');
            case 'bulk_dismiss':
                return cms_community_bulk(fn(int $id) => ManageResolveReport($community, $actor, $id, 'resolved', $reason));
        }
        throw new DomainException(cms_community_text('Unknown action.'));
    });
}

const REPORT_STATUSES = ['pending' => ['Open', 'red'], 'reviewed' => ['Being looked at', 'orange'], 'resolved' => ['Closed', 'green']];

function community_report_status(array $report): string
{
    [$label, $colour] = REPORT_STATUSES[$report['Status']];
    return cms_community_badge(cms_community_text($label), $colour);
}

/** What was reported: its kind, the text, and its state. */
function community_report_item(array $report): string
{
    $target = $report['Target'];
    $html = '<strong>' . cms_community_html(['member' => 'Member', 'group' => 'Group', 'event' => 'Event'][$report['Type']]) . '</strong> ';
    if (!$target) {
        return $html . cms_community_badge(cms_community_text('Does not exist any more'), 'grey');
    }
    return $html . ($target['Hidden'] ? cms_community_badge(cms_community_text('Hidden'), 'orange') : '') . '<br>' . htmlspecialchars(mb_strimwidth($target['Text'], 0, 160, '…'));
}

/** The details of a report, with the buttons for what the actor may do. */
function community_report_details(array $report): string
{
    $id = $report['ID'];
    $may = $report['May'];
    $target = $report['Target'];
    $author = (int)($target['Author'] ?? 0);
    $row = fn(string $label, string $html): string => '<tr><th>' . cms_community_html($label) . "</th><td>$html</td></tr>";
    $closes = cms_community_text('The report is closed with it.');
    $also = $report['Others'] ? ['also' => cms_community_text('Also close the other open reports about the same (%s)', $report['Others'])] : [];

    $html = '<p>' . community_report_status($report) . '</p><p>';
    if ($may['hide']) {
        $html .= cms_community_ask_button(cms_community_text('Hide it'), ['action' => 'hide', 'id' => $id], ['title' => cms_community_text('Hide what was reported'),
            'text' => cms_community_text('Only its author and the administration still see it, with a note. The author can read the reason.') . ' ' . $closes, 'button' => cms_community_text('Hide it')] + $also);
    }
    foreach ($may['restrict'] as $kind) {
        $mute = $kind === 'mute';
        $who = $target['AuthorName'] ?? cms_community_text('Account %s', $author);
        $html .= cms_community_ask_button($mute ? cms_community_text('Mute') : cms_community_text('Suspend'), ['action' => $kind, 'id' => $id], ['title' => $mute ? cms_community_text('Mute %s', $who) : cms_community_text('Suspend %s', $who),
            'text' => ($mute ? cms_community_text('They cannot post, comment, upload or invite.') : cms_community_text('They cannot use the community. Steam itself keeps working.')) . ' '
                . ($may['max_days'] ? cms_community_text('At most %s days.', $may['max_days']) . ' ' : '') . cms_community_text('They see the reason.') . ' ' . $closes,
            'days' => (int)$may['max_days'], 'button' => $mute ? cms_community_text('Mute') : cms_community_text('Suspend')] + $also);
    }
    if ($may['dismiss']) {
        $html .= cms_community_ask_button(cms_community_text('Dismiss'), ['action' => 'dismiss', 'id' => $id],
            ['title' => cms_community_text('Dismiss the report'), 'text' => cms_community_text('The report is closed and nothing else happens.'), 'button' => cms_community_text('Dismiss')]);
    }
    if ($may['review']) {
        $html .= cms_community_ask_button(cms_community_text('Mark as being looked at'), ['action' => 'review', 'id' => $id],
            ['title' => cms_community_text('Mark the report as being looked at'), 'text' => cms_community_text('Others see that somebody takes care of it. It can still be handled afterwards.'), 'button' => cms_community_text('Mark')]);
    }
    $html .= '</p>' . ($may['note'] !== '' ? '<p>' . cms_community_html($may['note']) . '</p>' : '');

    $html .= '<table>' . $row('Reported for', cms_community_html($report['Kind'])) . $row('Description', nl2br(htmlspecialchars($report['Description'])))
        . $row('Reported by', htmlspecialchars(cms_community_text($report['Reporter']))) . $row('Date', cms_community_time($report['Created']));
    if ($report['ReviewedAt'] !== null) {
        $html .= $row('Handled', htmlspecialchars(cms_community_time($report['ReviewedAt']) . ', ' . cms_community_names([[$report['ReviewedByType'], $report['ReviewedByID']]])($report['ReviewedByType'], $report['ReviewedByID'])));
    }
    $html .= $row('What was reported', community_report_item($report));
    if ($target) {
        if ($report['Type'] !== 'member') $html .= $row('Made by', cms_community_member_link($author, $target['AuthorName']));
        if ($target['Hidden']) $html .= $row('State', htmlspecialchars(cms_community_hidden($target['Hidden'])));
        $here = ['member' => ['community_members.php', ['member' => $target['ID']]], 'group' => ['community_groups.php', ['group' => $target['ID']]], 'event' => ['community_content.php', ['type' => 'event', 'item' => $target['ID']]]][$report['Type']];
        $html .= $row('Open', cms_community_public_link($target['Path'], cms_community_html('In the community')) . (cms_community_allows($here[0]) ? ', ' . cms_community_link($here[0], cms_community_html('In this panel'), $here[1]) : ''));
    }
    return $html . '</table>' . cms_community_zone();
}

if (isset($_GET['ajax'], $_GET['report'])) {
    header('Content-Type: application/json');
    try {
        $report = ManageGetReport($community, $actor, is_string($_GET['report']) ? (int)$_GET['report'] : 0);
        $answer = ['ok' => true, 'name' => cms_community_text('Report %s', $report['ID']), 'details' => community_report_details($report)];
    } catch (ManageError $e) {
        http_response_code(400);
        $answer = ['ok' => false, 'message' => cms_community_text($e->getMessage())];
    }
    echo json_encode($answer, JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}

// ------------------------------------------------------------------------ the list
$choices = ['pending' => 'Open', 'reviewed' => 'Being looked at', 'resolved' => 'Closed', 'all' => 'All'];
$status = is_string($_GET['status'] ?? null) && isset($choices[$_GET['status']]) ? $_GET['status'] : 'pending';
try {
    $found = ManageListReports($community, $actor, $status, (int)($_GET['page'] ?? 1));
    if (!$found['reports'] && $found['page'] > $found['pages']) {
        $found = ManageListReports($community, $actor, $status, $found['pages']);
    }
    $empty = cms_community_html($status === 'pending' ? 'There are no open reports.' : 'No report found.');
} catch (ManageError $e) {
    $found = ['reports' => [], 'total' => 0, 'page' => 1, 'pages' => 1];
    $empty = cms_community_html($e->getMessage());
}
$tbodyHtml = $found['reports'] ? '' : "<tr><td colspan=\"8\">$empty</td></tr>";
foreach ($found['reports'] as $report) {
    $id = $report['ID'];
    $target = $report['Target'];
    $tbodyHtml .= '<tr><td>' . ($report['May']['dismiss'] ? '<input type="checkbox" class="communityPick" value="' . $id . '" aria-label="' . cms_community_html('Choose report %s', $id) . '">' : '') . '</td>'
        . '<td class="actions"><button type="button" class="openBtn btn btn-small" data-id="' . $id . '">' . cms_community_html('Open') . '</button></td>'
        . '<td class="cms-community-text"><strong>' . cms_community_html($report['Kind']) . '</strong><br>' . htmlspecialchars(mb_strimwidth($report['Description'], 0, 160, '…')) . '</td>'
        . '<td class="cms-community-text">' . community_report_item($report) . ($target ? '<br>' . cms_community_public_link($target['Path'], cms_community_html('In the community')) : '') . '</td>'
        . '<td>' . ($target ? cms_community_member_link((int)$target['Author'], $target['AuthorName']) : '') . '</td>'
        . '<td>' . htmlspecialchars(cms_community_text($report['Reporter'])) . '</td><td class="cms-community-when">' . cms_community_time($report['Created']) . '</td><td>' . community_report_status($report) . '</td></tr>';
}
$paginationHtml = cms_admin_pagination($found['page'], $found['pages'], ['status' => $status]);
$totalText = cms_community_text('Reports: %s', $found['total']);

if (isset($_GET['ajax'])) {
    header('Content-Type: application/json');
    echo json_encode(['tbody' => $tbodyHtml, 'pagination' => $paginationHtml, 'rows' => [], 'page' => $found['page'], 'total' => $totalText], JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}

require_once __DIR__ . '/admin_header.php';
echo cms_community_assets();
?>
<div class="cms-community">
<h2><?php echo cms_community_html('Reports'); ?></h2>
<p class="cms-community-about"><?php echo cms_community_html('What members and visitors reported. Hiding, muting or suspending closes the report as well.'); ?></p>
<form method="get" id="search-form" class="cms-community-filter">
    <label><?php echo cms_community_html('Show'); ?> <select name="status" id="search-status">
<?php foreach ($choices as $key => $label) : ?>
        <option value="<?php echo $key; ?>"<?php echo $key === $status ? ' selected' : ''; ?>><?php echo cms_community_html($label); ?></option>
<?php endforeach; ?>
    </select></label>
    <button type="submit" class="btn btn-small"><?php echo cms_community_html('Show'); ?></button>
</form>
<p id="pageMessage" role="alert"></p>
<p id="total"><?php echo htmlspecialchars($totalText); ?></p>
<p><?php echo cms_community_bulk_button(cms_community_text('Hide the chosen'), ['action' => 'bulk_hide'], ['title' => cms_community_text('Hide what %s reports are about'),
        'text' => cms_community_text('One reason for all. Each report is closed with it; what cannot be hidden stays open.'), 'button' => cms_community_text('Hide')]),
    cms_community_bulk_button(cms_community_text('Dismiss the chosen'), ['action' => 'bulk_dismiss'], ['title' => cms_community_text('Dismiss %s reports'),
        'text' => cms_community_text('One reason for all. The reports are closed and nothing else happens.'), 'button' => cms_community_text('Dismiss')]); ?></p>
<div class="cms-community-scroll">
<table class="data-table">
<thead><tr><th><input type="checkbox" id="pickAll" aria-label="<?php echo cms_community_html('Choose all'); ?>"></th><?php foreach (['Actions', 'Report', 'What was reported', 'Made by', 'Reported by', 'Date', 'Status'] as $label) echo '<th>' . cms_community_html($label) . '</th>'; ?></tr></thead>
<tbody id="reports-body">
<?php echo $tbodyHtml; ?>
</tbody>
</table>
</div>
<?php echo $paginationHtml . cms_community_zone(); ?>
</div>
<?php echo cms_community_details_popup('reportPopup'); ?>
<script>
$(function(){
    var csrf=<?php echo json_encode(cms_get_csrf_token()); ?>, url='community_reports.php', $body=$('#reports-body');
    var table=adminTable(url,$body,function(){ return {status:$('#search-status').val()}; });
    table.page=<?php echo (int)$found['page']; ?>;
    $('#search-status').on('change',function(){ table.load(1); });
    $('#search-form').on('submit',function(e){ e.preventDefault(); table.load(1); });

    var details=communityDetails('reportPopup',url);
    $body.on('click','.openBtn',function(){ details.open({report:$(this).data('id')}); });
    var ask=communityAsk(url,csrf,function(res){
        table.load(table.page);
        details.reload();
        communitySay(res.notice||'');
    });
    var unpick=communityBulk($body,ask);
    table.loaded=function(res){ $('#total').text(res.total); unpick(); };
<?php if (is_string($_GET['report'] ?? null) && ctype_digit($_GET['report'])) : ?>
    details.open({report:<?php echo (int)$_GET['report']; ?>});
<?php endif; ?>
});
</script>
<?php include __DIR__ . '/admin_footer.php'; ?>
