<?php
/** The widgets of the community's dashboard: add, show, hide, delete and order. */
require_once __DIR__ . '/../community_bridge.php';
$actor = cms_community_page('community_widgets.php');
require_once __DIR__ . '/../community_view.php';

$community = cms_community_db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    cms_community_answer(function () use ($community, $actor): array {
        $id = cms_community_post_id('id');
        switch (cms_community_post('action')) {
            case 'add':
                ManageAddWidget($community, $actor, cms_community_post('key'), cms_community_post('title'));
                return ['notice' => cms_community_text('Added.')];
            case 'show':
            case 'hide':
                ManageShowWidget($community, $actor, $id, $_POST['action'] === 'show');
                return [];
            case 'order':
                ManageOrderWidgets($community, $actor, cms_community_post_ids());
                return [];
            case 'delete':
                ManageDeleteWidget($community, $actor, $id, cms_community_post('reason'));
                return ['notice' => cms_community_text('Deleted.')];
        }
        throw new DomainException(cms_community_text('Unknown action.'));
    });
}

$queries = ManageWidgetQueries();
$widgets = ManageListWidgets($community, $actor);

/** What a widget shows at the moment, in short. */
function community_widget_now(array $widget): string
{
    if (!$widget['Known']) return cms_community_html('Made in the old panel with a query of its own. It is never run or shown; you can only delete it.');
    if (!$widget['Shown']) return '';
    if (!$widget['Allowed']) return '<em>' . cms_community_html('Your permissions do not include these numbers.') . '</em>';
    if ($widget['Data'] === null) return '<em>' . cms_community_html('Could not be read.') . '</em>';
    return $widget['Type'] === 'counter' ? (string)(int)($widget['Data'][0]['value'] ?? 0) : cms_community_html('Lines: %s', count($widget['Data']));
}

$tbodyHtml = $widgets ? '' : '<tr><td colspan="6">' . cms_community_html('No widgets yet.') . '</td></tr>';
foreach ($widgets as $widget) {
    $id = $widget['ID'];
    $tbodyHtml .= "<tr data-id=\"$id\"><td class=\"cms-community-handle\" title=\"" . cms_community_html('Drag to order') . '">&#x2630;</td><td>' . htmlspecialchars($widget['Title']) . '</td><td>'
        . cms_community_html($widget['Known'] ? $queries[$widget['Key']]['title'] : 'Unknown') . '</td><td class="cms-community-text">' . community_widget_now($widget) . '</td><td>'
        . ($widget['Shown'] && $widget['Known'] ? cms_community_badge(cms_community_text('Shown'), 'green') : cms_community_badge(cms_community_text('Hidden'), 'grey')) . '</td><td class="actions">'
        . ($widget['Known'] ? '<button type="button" class="toggleBtn btn btn-small" data-id="' . $id . '" data-action="' . ($widget['Shown'] ? 'hide' : 'show') . '">' . cms_community_html($widget['Shown'] ? 'Hide' : 'Show') . '</button> ' : '')
        . cms_community_ask_button(cms_community_text('Delete'), ['action' => 'delete', 'id' => $id], ['title' => cms_community_text('Delete the widget %s', $widget['Title']), 'text' => cms_community_text($widget['Known'] ? 'Only the widget is deleted, not what it counts. It can be added again.' : 'Its query is deleted with it.'),
            'button' => cms_community_text('Delete')], 'btn btn-small') . '</td></tr>';
}
// Each of them can only be there once.
$free = array_diff_key($queries, array_flip(array_column($widgets, 'Key')));
$optionsHtml = '';
foreach ($free as $key => $query) {
    $optionsHtml .= '<option value="' . $key . '">' . cms_community_html($query['title']) . '</option>';
}

if (isset($_GET['ajax'])) {
    header('Content-Type: application/json');
    echo json_encode(['tbody' => $tbodyHtml, 'options' => $optionsHtml], JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}

require_once __DIR__ . '/admin_header.php';
echo cms_community_assets();
?>
<div class="cms-community">
<h2><?php echo cms_community_html('Widgets'); ?></h2>
<p class="cms-community-about"><?php echo cms_community_html('Extra numbers and lists on the Community Dashboard, in this order. Everybody who can open the dashboard sees them, except numbers that their permissions do not include.'), ' ', cms_community_link('community_dashboard.php', cms_community_html('Open the dashboard')); ?></p>
<p><button type="button" id="addBtn" class="btn btn-primary"<?php echo $free ? '' : ' disabled'; ?>><?php echo cms_community_html('Add a widget'); ?></button></p>
<p id="pageMessage" role="alert"></p>
<div class="cms-community-scroll">
<table class="data-table">
<thead><tr><?php foreach (['Order', 'Title', 'Shows', 'Now', 'State', 'Actions'] as $label) echo '<th>' . cms_community_html($label) . '</th>'; ?></tr></thead>
<tbody id="widgets-body">
<?php echo $tbodyHtml; ?>
</tbody>
</table>
</div>
</div>
<?php echo cms_community_form_popup('addPopup', 'Add a widget', '<input type="hidden" name="action" value="add"><label>' . cms_community_html('What it shows') . " <select name=\"key\" id=\"addKey\" required>$optionsHtml</select></label><label>"
    . cms_community_html('Title (empty: the usual one)') . ' <input type="text" name="title" maxlength="200"></label>', 'Add', false); ?>
<script>
$(function(){
    var csrf=<?php echo json_encode(cms_get_csrf_token()); ?>, url='community_widgets.php', $body=$('#widgets-body'), $message=$('#pageMessage'), request=0;
    function load(){
        var mine=++request;
        $.get(url,{ajax:1},null,'json').done(function(res){
            if(mine!==request) return;
            $body.html(res.tbody);
            $('#addKey').html(res.options);
            $('#addBtn').prop('disabled',!res.options);
        }).fail(function(){ location.reload(); });
    }
    function changed(res){ load(); $message.text((res&&res.notice)||''); }
    communityOrder($body[0],'.cms-community-handle',url,csrf,{action:'order'},$message,load);
    communityAsk(url,csrf,changed);
    $body.on('click','.toggleBtn',function(){
        var $button=$(this).prop('disabled',true);
        adminPost(url,{action:$button.data('action'),id:$button.data('id')},csrf,$message).done(changed).fail(function(){ $button.prop('disabled',false); });
    });
    var add=communityForm('addPopup',url,csrf,changed);
    $('#addBtn').on('click',function(){ add.form.reset(); add.open(); });
});
</script>
<?php include __DIR__ . '/admin_footer.php'; ?>
