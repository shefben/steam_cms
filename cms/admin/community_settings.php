<?php
/** Settings and maintenance of the community and, for those who may, the addresses that members log in from. */
require_once __DIR__ . '/../community_bridge.php';
$actor = cms_community_page('community_settings.php');
require_once __DIR__ . '/../community_view.php';

$community = cms_community_db();
$maySet = $actor->can('community_settings');
$seesIp = $actor->can('community_ip_log');

if ($_SERVER['REQUEST_METHOD'] === 'POST' && cms_community_post('action') !== 'list') {
    cms_community_answer(function () use ($community, $actor): array {
        $reason = cms_community_post('reason');
        $confirmed = cms_community_post('confirmed') === '1';
        switch (cms_community_post('action')) {
            case 'setting':
                return cms_community_save_settings($actor, [cms_community_post('key') => cms_community_post('value')]);
            case 'maintenance':
                return cms_community_save_settings($actor, ['maintenance_mode' => cms_community_post('value')]);
            case 'schedule':
                // As a field for date and time sends them: 2026-12-31T23:59.
                ManageScheduleMaintenance($community, $actor, str_replace('T', ' ', cms_community_post('start')), str_replace('T', ' ', cms_community_post('end')), $confirmed, $reason);
                return ['notice' => cms_community_text('Planned.')];
            case 'cancel':
                ManageCancelMaintenance($community, $actor, cms_community_post_id('id'), $reason);
                return ['notice' => cms_community_text('Cancelled.')];
        }
        throw new DomainException(cms_community_text('Unknown action.'));
    });
}

$addresses = $seesIp && (!$maySet || ($_GET['view'] ?? '') === 'addresses');
[$sent, $page, $byScript] = cms_community_list_request();
$views = '';
if ($maySet && $seesIp) {
    foreach (['Settings and maintenance' => [!$addresses, 'community_settings.php'], 'IP addresses' => [$addresses, 'community_settings.php?view=addresses']] as $label => [$here, $to]) {
        $views .= $here ? '<strong>' . cms_community_html($label) . '</strong>' : "<a href=\"$to\">" . cms_community_html($label) . '</a>';
    }
    $views = "<div class=\"cms-community-views\">$views</div>";
}

// --------------------------------------------------------------------- IP addresses
if ($addresses) {
    $typed = array_filter(array_intersect_key($sent, array_flip(['member', 'ip', 'action', 'from', 'to'])), fn($value): bool => is_string($value) && trim($value) !== '');
    // An email address, as old accounts have for a name, is neither taken from nor put into the
    // address of the page, see cms_community_list_request().
    $private = str_contains($typed['member'] ?? '', '@');
    if ($private && $_SERVER['REQUEST_METHOD'] !== 'POST') {
        unset($typed['member']);
        $private = false;
    }
    $filters = array_map(fn(string $value): string => trim(mb_scrub($value, 'UTF-8')), array_diff_key($typed, ['member' => 1]));
    if (isset($typed['member'])) {
        // A number or SteamID means the account, all else a name.
        $member = trim(mb_scrub($typed['member'], 'UTF-8'));
        $account = cms_steam_account_number($member);
        $filters += $account !== null ? ['account' => (string)$account] : ['name' => $member];
    }
    $found = ['rows' => [], 'total' => 0, 'page' => 1, 'pages' => 1, 'Actions' => [], 'ManyAddresses' => [], 'ManyMembers' => []];
    $empty = cms_community_html('Nothing found.');
    try {
        $found = ManageListAddresses($community, $actor, $filters, $page);
    } catch (ManageError $e) {
        $empty = cms_community_html($e->getMessage());
    }
    $who = fn(array $row): string => cms_community_member_link((int)$row['AccountID'], $row['Nickname'] ?? $row['AccountName']);
    $actions = ['client_login' => 'Login from the client', 'browser_login' => 'Login in the browser', 'login' => 'Login'];
    $tbodyHtml = $found['rows'] ? '' : "<tr><td colspan=\"6\">$empty</td></tr>";
    foreach ($found['rows'] as $row) {
        $tbodyHtml .= '<tr><td class="cms-community-when">' . cms_community_time($row['CreatedAt']) . '</td><td>' . $who($row) . '</td><td>' . htmlspecialchars($row['IPAddress']) . '</td><td>' . cms_community_html($actions[$row['Action']] ?? $row['Action'])
            . '</td><td>' . htmlspecialchars(implode(', ', array_filter([(string)$row['City'], (string)$row['Country']]))) . '</td><td class="cms-community-text">' . htmlspecialchars((string)$row['UserAgent']) . '</td></tr>';
    }
    $paginationHtml = cms_admin_pagination($found['page'], $found['pages'], ['view' => 'addresses'] + array_diff_key($typed, ['ip' => 1]), $private ? 'search-form' : '');
    $totalText = cms_community_text('Entries: %s', $found['total']);
    if ($byScript) {
        header('Content-Type: application/json');
        echo json_encode(['tbody' => $tbodyHtml, 'pagination' => $paginationHtml, 'rows' => [], 'page' => $found['page'], 'total' => $totalText], JSON_INVALID_UTF8_SUBSTITUTE);
        exit;
    }
    $input = fn(string $name, string $label, string $type = 'text'): string => '<label>' . cms_community_html($label) . " <input type=\"$type\" name=\"filters[$name]\" data-filter=\"$name\" maxlength=\"100\" value=\"" . htmlspecialchars($typed[$name] ?? '') . '"></label>';
    $options = '<option value="">' . cms_community_html('All') . '</option>';
    foreach ($found['Actions'] as $action) {
        $options .= '<option value="' . htmlspecialchars($action) . '"' . (($typed['action'] ?? '') === $action ? ' selected' : '') . '>' . cms_community_html($actions[$action] ?? $action) . '</option>';
    }
    require_once __DIR__ . '/admin_header.php';
    echo cms_community_assets();
    ?>
<div class="cms-community">
<h2><?php echo cms_community_html('IP addresses'); ?></h2>
<?php echo $views; ?>
<p class="cms-community-about"><?php echo cms_community_html('The addresses from which members logged in to the community. Each time this list is opened, searched or paged, that is entered in the Community Activity Log.'); ?></p>
<form method="post" action="community_settings.php?view=addresses" id="search-form" class="cms-community-filter">
    <input type="hidden" name="action" value="list"><input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(cms_get_csrf_token()); ?>">
    <?php echo $input('member', 'Member: name, ID or SteamID'), $input('ip', 'IP address'), '<label>', cms_community_html('Action'), " <select name=\"filters[action]\" data-filter=\"action\">$options</select></label>", $input('from', 'From', 'date'), $input('to', 'Until', 'date'); ?>
    <button type="submit" class="btn btn-small"><?php echo cms_community_html('Search'); ?></button>
</form>
<p id="total"><?php echo htmlspecialchars($totalText); ?></p>
<div class="cms-community-scroll">
<table class="data-table">
<thead><tr><?php foreach (['When', 'Member', 'IP address', 'Action', 'Place', 'Browser'] as $label) echo '<th>' . cms_community_html($label) . '</th>'; ?></tr></thead>
<tbody id="addresses-body">
<?php echo $tbodyHtml; ?>
</tbody>
</table>
</div>
<?php echo $paginationHtml; ?>
<?php foreach (['ManyAddresses' => 'Members with five or more addresses in the last seven days', 'ManyMembers' => 'Addresses of three or more members in the last seven days'] as $key => $title) : ?>
<h3><?php echo cms_community_html($title); ?></h3>
<?php if ($found[$key]) : ?>
<table class="data-table"><tbody>
<?php foreach ($found[$key] as $row) : ?><tr><td><?php echo $key === 'ManyMembers' ? htmlspecialchars($row['IPAddress']) : $who($row); ?></td><td><?php echo (int)$row['Number']; ?></td></tr><?php endforeach; ?>
</tbody></table>
<?php else : ?><p><?php echo cms_community_html('None.'); ?></p><?php endif; ?>
<?php endforeach; ?>
<?php echo cms_community_zone(); ?>
</div>
<script>
$(function(){
    // Searched with the button only: each search is logged.
    var $form=$('#search-form'), sent={};
    function read(){ sent={}; $form.find('[data-filter]').each(function(){ if(this.value!=='') sent[$(this).data('filter')]=this.value; }); }
    read();
    var table=adminTable('community_settings.php?view=addresses',$('#addresses-body'),function(){ return sent; },<?php echo json_encode(cms_get_csrf_token()); ?>);
    table.loaded=function(res){ $('#total').text(res.total); };
    $form.on('submit',function(e){ e.preventDefault(); read(); table.load(1); });
});
</script>
    <?php
    include __DIR__ . '/admin_footer.php';
    exit;
}

// --------------------------------------------------------- settings and maintenance
if (!$maySet) {
    cms_community_refuse(cms_community_text('Access denied.'), isset($_GET['ajax']));
}
// Those of the appearance have their own page, and the switch for maintenance its own button.
$settings = array_filter(ManageGetSettings($community, $actor), fn(array $setting): bool => $setting['permission'] === 'community_settings');
$settings = array_diff_key($settings, ['maintenance_mode' => 1]);
cms_community_setting_request($settings);

/** Whether the site is closed, why and until when, with the button for the switch. */
function community_maintenance_state(array $state): string
{
    $staff = cms_community_html('Administrators and moderators of the community still get in once they are logged in with their Steam account; a CMS account alone is not enough. The CMS and this panel stay open, and so do the servers of the emulator.');
    $login = cms_community_html('They can log in here:') . ' ' . cms_community_public_link('login.php', htmlspecialchars(cms_community_url('login.php')));
    $window = $state['Window'];
    $html = '';
    if ($state['Switch'] || $window) {
        $html .= '<div class="cms-community-closed" role="status"><strong>' . cms_community_html('The community is closed for maintenance now.') . '</strong>'
            . ($state['Switch'] ? '<p>' . cms_community_html('It was switched off by hand and stays closed until somebody opens it again.') . '</p>' : '')
            . ($window ? '<p>' . cms_community_html('Planned maintenance %s is running until %s.', $window['ID'], cms_community_time($window['End'])) . ($state['Switch'] ? '' : ' ' . cms_community_html('Cancel it below to open the site now.')) . '</p>' : '')
            . "<p>$staff $login</p></div>";
    } else {
        $html .= '<p><strong>' . cms_community_html('The community is open.') . '</strong></p>';
    }
    return $html . '<p>' . ($state['Switch']
        ? cms_community_ask_button(cms_community_text('Open the community'), ['action' => 'maintenance', 'value' => 0], ['title' => cms_community_text('Open the community'),
            'text' => $window ? cms_community_text('Planned maintenance %s is still running: the site stays closed until %s, or until you cancel it as well.', $window['ID'], cms_community_time($window['End'])) : cms_community_text('Everybody can use the site again.'), 'button' => cms_community_text('Open the community')])
        : cms_community_ask_button(cms_community_text('Close the community now'), ['action' => 'maintenance', 'value' => 1], ['title' => cms_community_text('Close the community now'),
            'text' => cms_community_text('Administrators and moderators of the community still get in once they are logged in with their Steam account; a CMS account alone is not enough. The CMS and this panel stay open, and so do the servers of the emulator.'),
            'warning' => cms_community_text('Everybody else gets the maintenance page at once, until somebody opens the site again.'), 'confirm' => cms_community_text('Yes, close it now'), 'button' => cms_community_text('Close it')])) . '</p>';
}

/** The planned windows, with their paging. */
function community_maintenance_windows(array $found): string
{
    $states = ['running' => ['Running', 'red'], 'planned' => ['Planned', 'orange'], 'ended' => ['Ended', 'grey'], 'cancelled' => ['Cancelled', 'grey'], 'without end' => ['No effect', 'grey']];
    $html = '<div class="cms-community-scroll"><table class="data-table"><thead><tr>' . implode('', array_map(fn(string $label): string => '<th>' . cms_community_html($label) . '</th>', ['Number', 'Start', 'End', 'Reason', 'State', 'Actions'])) . '</tr></thead><tbody>';
    foreach ($found['rows'] as $row) {
        [$label, $colour] = $states[$row['State']];
        $open = in_array($row['State'], ['running', 'planned'], true);
        $html .= '<tr><td>' . (int)$row['ID'] . '</td><td class="cms-community-when">' . cms_community_time($row['Start']) . '</td><td class="cms-community-when">' . ($row['End'] === null ? cms_community_html('None: made in the old panel') : cms_community_time($row['End'])) . '</td><td class="cms-community-text">'
            . htmlspecialchars($row['Reason']) . '</td><td>' . cms_community_badge(cms_community_text($label), $colour) . '</td><td class="actions">' . ($open ? cms_community_ask_button(cms_community_text('Cancel maintenance'), ['action' => 'cancel', 'id' => (int)$row['ID']],
                ['title' => cms_community_text('Cancel maintenance %s', (int)$row['ID']), 'text' => cms_community_text($row['State'] === 'running' ? 'The site opens again at once, unless it is also closed by hand or by another window.' : 'The site stays open in that time.'),
                    'button' => cms_community_text('Cancel maintenance')], 'btn btn-small') : '') . '</td></tr>';
    }
    if (!$found['rows']) $html .= '<tr><td colspan="6">' . cms_community_html('Nothing planned so far.') . '</td></tr>';
    return $html . '</tbody></table></div>' . cms_community_pages($found);
}

$state = ManageMaintenanceState($community, $actor);
$parts = ['state' => community_maintenance_state($state), 'windows' => community_maintenance_windows(ManageListMaintenance($community, $actor, (int)($_GET['windows'] ?? 1))), 'settings' => cms_community_setting_rows($settings),
    'now' => cms_community_text('It is %s now on the clock of the server (UTC%s), which all times here mean.', cms_community_time($state['Now']), ManageServerZone($community))];

if (isset($_GET['ajax'])) {
    header('Content-Type: application/json');
    echo json_encode($parts, JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}

require_once __DIR__ . '/admin_header.php';
echo cms_community_assets();
?>
<div class="cms-community">
<h2><?php echo cms_community_html('Settings & Maintenance'); ?></h2>
<?php echo $views; ?>
<p id="pageMessage" role="alert"></p>
<div id="maintenanceState"><?php echo $parts['state']; ?></div>
<h3><?php echo cms_community_html('Planned maintenance'); ?></h3>
<p class="cms-community-about maintenanceNow"><?php echo htmlspecialchars($parts['now']); ?></p>
<p><button type="button" id="planBtn" class="btn btn-primary"><?php echo cms_community_html('Plan maintenance'); ?></button></p>
<div id="maintenanceWindows"><?php echo $parts['windows']; ?></div>
<h3><?php echo cms_community_html('Settings'); ?></h3>
<?php echo cms_community_settings($settings); ?>
<?php if ($actor->can('community_appearance')) : ?>
<p class="cms-community-about"><?php echo cms_community_link('community_appearance.php', cms_community_html('Settings of the themes are on the page Themes & Game Art.')); ?></p>
<?php endif; ?>
</div>
<?php
echo cms_community_form_popup('planPopup', 'Plan maintenance', '<input type="hidden" name="action" value="schedule"><p class="maintenanceNow">' . htmlspecialchars($parts['now']) . '</p><label>' . cms_community_html('Start') . ' <input type="datetime-local" name="start" required></label><label>'
    . cms_community_html('End') . ' <input type="datetime-local" name="end" required></label>', 'Plan it', true,
    ['The community is closed from start to end for everybody but its own administrators and moderators. A start that is over already closes it at once.', 'Yes, close it in this time']);
?>
<script>
$(function(){
    var csrf=<?php echo json_encode(cms_get_csrf_token()); ?>, url='community_settings.php', page=1, request=0;
    function load(done){
        var mine=++request;
        $.get(url,{ajax:1,windows:page},null,'json').done(function(res){
            if(mine!==request) return;
            $('#maintenanceState').html(res.state);
            $('#maintenanceWindows').html(res.windows);
            $('#settings-body').html(res.settings);
            $('.maintenanceNow').text(res.now);
            if(done) done();
        }).fail(function(){ location.reload(); });
    }
    function changed(res){ load(); $('#pageMessage').text(res.notice||''); }
    communityAsk(url,csrf,changed);
    communitySettings(url,csrf,changed);
    $('#maintenanceWindows').on('click','.cms-community-pages a',function(e){ e.preventDefault(); page=$(this).data('page'); load(); });
    var plan=communityForm('planPopup',url,csrf,changed);
    $('#planBtn').on('click',function(){ plan.form.reset(); load(plan.open); });
});
</script>
<?php include __DIR__ . '/admin_footer.php'; ?>
