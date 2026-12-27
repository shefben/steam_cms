<?php
/** What administrators and moderators did in the community: search, undo and download. */
require_once __DIR__ . '/../community_bridge.php';
$actor = cms_community_page('community_log.php');
require_once __DIR__ . '/../community_view.php';

$community = cms_community_db();
$seesIp = $actor->can('community_ip_log');

/** The filters of the page, as ManageListLog() wants them. */
function community_log_filters(array $sent, bool $seesIp): array
{
    $filters = [];
    foreach (['action' => 'action', 'about' => 'target_type', 'number' => 'target_id', 'from' => 'from', 'to' => 'to'] + ($seesIp ? ['ip' => 'ip'] : []) as $name => $filter) {
        $filters[$filter] = is_string($sent[$name] ?? null) ? trim(mb_scrub($sent[$name], 'UTF-8')) : '';
    }
    if (is_string($sent['who'] ?? null) && preg_match('/\A(steam|cms)-(\d{1,10})\z/', $sent['who'], $who)) {
        $filters += ['actor_type' => $who[1], 'actor_id' => $who[2]];
    }
    return $filters;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && cms_community_post('action') === 'export') {
    // Logged, so it needs the token; an answer in JSON only when it does not work.
    if (!cms_verify_csrf(cms_community_post('csrf_token'))) {
        cms_community_refuse(cms_community_text('This page is out of date. Please reload it.'), false);
    }
    try {
        $parts = ManageExportLog($community, $actor, community_log_filters(is_array($_POST['filters'] ?? null) ? $_POST['filters'] : [], $seesIp));
    } catch (ManageError $e) {
        cms_community_refuse(cms_community_text($e->getMessage()), false, 400);
    }
    while (ob_get_level()) {
        ob_end_clean();
    }
    set_time_limit(0);
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="community_log_' . date('Y-m-d_His') . '.csv"');
    $file = fopen('php://output', 'w');
    fwrite($file, "\xEF\xBB\xBF");   // or spreadsheets take it for another encoding
    cms_community_csv($file, (function () use ($parts, $community, $seesIp): Generator {
        yield ['Number', 'Time (UTC' . ManageServerZone($community) . ')', 'Who', 'Kind of account', 'Number of account', 'Action', 'About', 'Number of it', 'Name', 'Reason', 'Details', ...($seesIp ? ['IP address'] : [])];
        foreach ($parts as $rows) {
            $name = cms_community_names(array_map(fn(array $row): array => [$row['ActorType'], $row['ActorID']], $rows));
            $details = cms_community_details($rows);
            foreach ($rows as $i => $row) {
                yield [$row['ID'], $row['CreatedAt'], $name($row['ActorType'], $row['ActorID']), $row['ActorType'] === 'cms' ? 'CMS' : 'Steam', $row['ActorID'], cms_community_action($row['ActionType']),
                    $row['TargetType'], $row['TargetID'], $row['TargetName'], $row['Reason'], $details[$i], ...($seesIp ? [$row['IPAddress']] : [])];
            }
            flush();
        }
    })());
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && cms_community_post('action') !== 'list') {
    cms_community_answer(function () use ($community, $actor): array {
        if (cms_community_post('action') !== 'undo') {
            throw new DomainException(cms_community_text('Unknown action.'));
        }
        ManageUndo($community, $actor, cms_community_post_id('id'), cms_community_post('reason'));
        return ['notice' => cms_community_text('Undone.')];
    });
}

[$sent, $page, $byScript] = cms_community_list_request();
$filters = community_log_filters($sent, $seesIp);
try {
    $found = ManageListLog($community, $actor, $filters, $page);
    if (!$found['rows'] && $found['page'] > $found['pages']) {
        $found = ManageListLog($community, $actor, $filters, $found['pages']);
    }
    $choices = ManageLogChoices($community, $actor);
    $empty = cms_community_html('Nothing found.');
} catch (ManageError $e) {
    $found = ['rows' => [], 'total' => 0, 'page' => 1, 'pages' => 1];
    $choices ??= ['Actors' => [], 'Actions' => [], 'TargetTypes' => []];
    $empty = cms_community_html($e->getMessage());
}
$name = cms_community_names([...$choices['Actors'], ...array_map(fn(array $row): array => [$row['ActorType'], $row['ActorID']], $found['rows'])]);
$columns = $seesIp ? 8 : 7;
$tbodyHtml = $found['rows'] ? '' : "<tr><td colspan=\"$columns\">$empty</td></tr>";
$details = cms_community_details($found['rows']);
foreach ($found['rows'] as $i => $row) {
    $action = cms_community_action($row['ActionType']);
    [$about, $file, $query] = cms_community_target($row);
    $tbodyHtml .= '<tr><td class="cms-community-when">' . cms_community_time($row['CreatedAt']) . '</td><td>' . htmlspecialchars($name($row['ActorType'], $row['ActorID'])) . '<br>'
        . cms_community_badge($row['ActorType'] === 'cms' ? cms_community_text('Administrator') : cms_community_text('Steam account'), 'grey') . '</td>'
        . '<td>' . htmlspecialchars($action) . '</td><td class="actions">' . ($row['Undo'] ? cms_community_ask_button(cms_community_text('Undo'), ['action' => 'undo', 'id' => (int)$row['ID']],
            ['title' => cms_community_text('Undo: %s, %s', $action, $about), 'text' => ($row['Replaced'] ? cms_community_text('It replaced an earlier one, which does not come back: afterwards none of this kind is left.') . ' ' : '') . cms_community_text('This is entered in the log as well.'), 'button' => cms_community_text('Undo')], 'btn btn-small') : '') . '</td>'
        . '<td class="cms-community-text">' . cms_community_link($file, htmlspecialchars($about), $query) . '</td><td class="cms-community-text">' . htmlspecialchars((string)$row['Reason']) . '</td>'
        . '<td class="cms-community-text">' . nl2br(htmlspecialchars($details[$i])) . '</td>' . ($seesIp ? '<td>' . htmlspecialchars((string)$row['IPAddress']) . '</td>' : '') . '</tr>';
}
$typed = array_filter(array_intersect_key($sent, array_flip(['who', 'action', 'about', 'number', 'from', 'to', ...($seesIp ? ['ip'] : [])])), fn($value): bool => is_string($value) && $value !== '');
$paginationHtml = cms_admin_pagination($found['page'], $found['pages'], array_diff_key($typed, ['ip' => 1]));
$totalText = cms_community_text('Entries: %s', $found['total']);

if ($byScript) {
    header('Content-Type: application/json');
    echo json_encode(['tbody' => $tbodyHtml, 'pagination' => $paginationHtml, 'rows' => [], 'page' => $found['page'], 'total' => $totalText], JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}

/** A choice of the filter: [value => text]. */
$select = function (string $name, string $label, array $options) use ($typed): string {
    asort($options);
    $html = '<option value="">' . cms_community_html('All') . '</option>';
    foreach ($options as $value => $text) {
        $html .= '<option value="' . htmlspecialchars((string)$value) . '"' . (($typed[$name] ?? '') === (string)$value ? ' selected' : '') . '>' . htmlspecialchars($text) . '</option>';
    }
    return '<label>' . cms_community_html($label) . " <select name=\"filters[$name]\" data-filter=\"$name\">$html</select></label>";
};
$input = fn(string $name, string $label, string $type = 'text'): string => '<label>' . cms_community_html($label) . " <input type=\"$type\" name=\"filters[$name]\" data-filter=\"$name\" maxlength=\"100\" value=\"" . htmlspecialchars($typed[$name] ?? '') . '"></label>';
$who = [];
foreach ($choices['Actors'] as [$type, $id]) {
    $who["$type-$id"] = $name($type, $id);
}

require_once __DIR__ . '/admin_header.php';
echo cms_community_assets();
?>
<div class="cms-community">
<h2><?php echo cms_community_html('Community Activity Log'); ?></h2>
<p class="cms-community-about"><?php echo cms_community_html('What administrators and moderators did in the community, the latest first. Hidden content, mutes and suspensions, and locked or closed profiles and groups can be undone while they are in force.'); ?></p>
<form method="post" action="community_log.php" id="search-form" class="cms-community-filter">
<input type="hidden" name="action" value="list"><input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(cms_get_csrf_token()); ?>">
<?php echo $select('who', 'Who', $who), $select('action', 'Action', array_combine($choices['Actions'], array_map('cms_community_action', $choices['Actions']))),
    $select('about', 'About', array_combine($choices['TargetTypes'], array_map(fn(string $type): string => cms_community_text(MANAGE_CONTENT_TYPES[$type] ?? ($type === 'user' ? 'Member' : ucfirst(str_replace('_', ' ', $type)))), $choices['TargetTypes']))),
    $input('number', 'Number of it'), $input('from', 'From', 'date'), $input('to', 'Until', 'date'), $seesIp ? $input('ip', 'IP address') : ''; ?>
    <button type="submit" class="btn btn-small"><?php echo cms_community_html('Search'); ?></button>
</form>
<p><button type="button" id="exportBtn" class="btn btn-small"><?php echo cms_community_html('Download as CSV'); ?></button></p>
<p id="pageMessage" role="alert"></p>
<p id="total"><?php echo htmlspecialchars($totalText); ?></p>
<div class="cms-community-scroll">
<table class="data-table">
<thead><tr><?php foreach (['When', 'Who', 'Action', 'Undo', 'About', 'Reason', 'Details', ...($seesIp ? ['IP address'] : [])] as $label) echo '<th>' . cms_community_html($label) . '</th>'; ?></tr></thead>
<tbody id="log-body">
<?php echo $tbodyHtml; ?>
</tbody>
</table>
</div>
<?php echo $paginationHtml . cms_community_zone(); ?>
</div>
<script>
$(function(){
    var csrf=<?php echo json_encode(cms_get_csrf_token()); ?>, url='community_log.php', $filter=$('.cms-community-filter');
    function filters(){
        var chosen={};
        $filter.find('[data-filter]').each(function(){ if(this.value!=='') chosen[$(this).data('filter')]=this.value; });
        return chosen;
    }
    var table=adminTable(url,$('#log-body'),filters,csrf);
    table.page=<?php echo (int)$found['page']; ?>;
    table.loaded=function(res){ $('#total').text(res.total); };
    $filter.on('change','select,input[type=date]',function(){ table.load(1); });
    $filter.on('input','input[type=text]',function(){ table.load(1); });
    $('#search-form').on('submit',function(e){ e.preventDefault(); table.load(1); });

    communityAsk(url,csrf,function(res){ table.load(table.page); $('#pageMessage').text(res.notice); });

    // The list as it is filtered now, as a download.
    $('#exportBtn').on('click',function(){
        var $form=$('<form method="post">').attr('action',url).hide();
        function add(name,value){ $('<input type="hidden">').attr('name',name).val(value).appendTo($form); }
        add('action','export');
        add('csrf_token',csrf);
        $.each(filters(),function(name,value){ add('filters['+name+']',value); });
        $form.appendTo('body').trigger('submit').remove();
    });
});
</script>
<?php include __DIR__ . '/admin_footer.php'; ?>
