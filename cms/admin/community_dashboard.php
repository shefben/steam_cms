<?php
/** Start page of the community's administration: numbers, restrictions and the latest actions. */
require_once __DIR__ . '/../community_bridge.php';
$actor = cms_community_page('community_dashboard.php');
require_once __DIR__ . '/../community_view.php';

$statistics = ($_GET['view'] ?? '') === 'statistics';
$views = '<div class="cms-community-views">' . ($statistics ? '<a href="community_dashboard.php">' . cms_community_html('Overview') . '</a><strong>' . cms_community_html('Statistics') . '</strong>'
    : '<strong>' . cms_community_html('Overview') . '</strong><a href="community_dashboard.php?view=statistics">' . cms_community_html('Statistics') . '</a>') . '</div>';

if ($statistics) {
    $numbers = ManageStatistics(cms_community_db(), $actor);
    require_once __DIR__ . '/admin_header.php';
    echo cms_community_assets();
    ?>
<div class="cms-community">
<h2><?php echo cms_community_html('Statistics of the community'); ?></h2>
<?php echo $views; ?>
<p class="cms-community-about"><?php echo cms_community_html('Members, groups, comments and other numbers with a page of their own are in the overview.'); ?></p>
<div class="cms-community-tiles">
<?php foreach (['Profiles' => 'Profiles', 'Friendships' => 'Friendships', 'Memberships' => 'Members of groups, counted for each group', 'GroupComments' => 'Comments on groups', 'Games' => 'Applications known to the server', 'PlaySessions' => 'Play sessions',
    'Staff' => 'Administrators and moderators', 'Log' => 'Entries in the activity log'] as $key => $label) : if (($numbers['Counts'][$key] ?? null) !== null) : ?>
    <div class="cms-community-tile"><strong><?php echo $numbers['Counts'][$key]; ?></strong><?php $label = cms_community_html($label);
        echo match ($key) { 'GroupComments' => cms_community_link('community_content.php', $label, ['type' => 'group_comment']), 'Staff' => cms_community_link('community_moderators.php', $label), 'Log' => cms_community_link('community_log.php', $label), default => $label }; ?></div>
<?php endif; endforeach; ?>
</div>
<?php if (isset($numbers['Newest'])) : ?>
<h3><?php echo cms_community_html('Newest accounts'); ?></h3>
<div class="cms-community-scroll">
<table class="data-table">
<thead><tr><?php foreach (['Number', 'Account name', 'Nickname', 'Created'] as $label) echo '<th>' . cms_community_html($label) . '</th>'; ?></tr></thead>
<tbody>
<?php foreach ($numbers['Newest'] as $row) : ?>
<tr><td><?php echo (int)$row['AccountID']; ?></td><td><?php echo cms_community_member_link((int)$row['AccountID'], $row['AccountName']); ?></td><td><?php echo htmlspecialchars((string)$row['Nickname']); ?></td><td><?php echo htmlspecialchars((string)$row['Created']); ?></td></tr>
<?php endforeach; ?>
</tbody>
</table>
</div>
<?php echo cms_community_zone(); ?>
<?php endif; ?>
</div>
    <?php
    include __DIR__ . '/admin_footer.php';
    exit;
}
require_once __DIR__ . '/admin_header.php';

$overview = ManageOverview(cms_community_db(), $actor);
$restrictions = $overview['Restrictions']['newest'] ?? [];
$actions = $overview['Actions'] ?? [];
$details = cms_community_details($actions);
$name = cms_community_names(array_map(fn(array $row): array => [$row['ActorType'], $row['ActorID']], [...$restrictions, ...$actions]));

$tiles = [];
if (isset($overview['Reports'])) $tiles[] = [$overview['Reports'], cms_community_link('community_reports.php', cms_community_html('Open reports'))];
if (isset($overview['Restrictions'])) $tiles[] = [$overview['Restrictions']['members'], cms_community_link('community_members.php', cms_community_html('Muted or suspended'), ['state' => 'restricted'])];
foreach (['Members' => ['Members', 'community_members.php', []], 'Online' => ['Online now', 'community_members.php', ['state' => 'online']], 'SteamBans' => ['Banned from Steam', 'community_members.php', ['state' => 'banned']],
    'Groups' => ['Groups', 'community_groups.php', []], 'Comments' => ['Profile comments', 'community_content.php', ['type' => 'profile_comment']],
    'Announcements' => ['Announcements', 'community_content.php', ['type' => 'announcement']], 'Events' => ['Events', 'community_content.php', ['type' => 'event']]] as $key => [$label, $file, $query]) {
    if ($overview['Counts'][$key] !== null) {
        $tiles[] = [$overview['Counts'][$key], cms_community_link($file, cms_community_html($label), $query)];
    }
}
foreach ($overview['Widgets'] ?? [] as $widget) {
    if ($widget['Type'] === 'counter') $tiles[] = [(int)($widget['Data'][0]['value'] ?? 0), htmlspecialchars($widget['Title'])];
}
echo cms_community_assets();
?>
<div class="cms-community">
<h2><?php echo cms_community_html('Community'); ?></h2>
<p class="cms-community-about"><?php echo cms_community_html('What is going on in the community, and what its administrators and moderators did last.'); ?></p>
<?php echo $views; ?>
<div class="cms-community-tiles">
<?php foreach ($tiles as [$number, $label]) : ?>
    <div class="cms-community-tile"><strong><?php echo (int)$number; ?></strong><?php echo $label; ?></div>
<?php endforeach; ?>
</div>
<?php if (isset($overview['Restrictions'])) : ?>
<h3><?php echo cms_community_html('Current restrictions'); ?></h3>
<div class="cms-community-scroll">
<table class="data-table">
<thead><tr><th><?php echo cms_community_html('Member'); ?></th><th><?php echo cms_community_html('Restriction'); ?></th><th><?php echo cms_community_html('Reason'); ?></th><th><?php echo cms_community_html('Until'); ?></th><th><?php echo cms_community_html('Set by'); ?></th></tr></thead>
<tbody>
<?php foreach ($restrictions as $row) : ?>
<tr><td><a href="community_members.php?member=<?php echo (int)$row['AccountID']; ?>"><?php echo htmlspecialchars($row['Nickname'] ?? cms_community_text('Deleted account %s', (int)$row['AccountID'])); ?></a></td>
<td><?php echo $row['Kind'] === 'mute' ? cms_community_badge(cms_community_text('Muted'), 'orange') : cms_community_badge(cms_community_text('Suspended'), 'red'); ?></td>
<td><?php echo htmlspecialchars($row['Reason']); ?></td>
<td><?php echo $row['EndsAt'] === null ? cms_community_html('Until lifted') : cms_community_time($row['EndsAt']); ?></td>
<td><?php echo htmlspecialchars($name($row['ActorType'], $row['ActorID'])); ?></td></tr>
<?php endforeach; ?>
<?php if (!$restrictions) : ?><tr><td colspan="5"><?php echo cms_community_html('Nobody is restricted.'); ?></td></tr><?php endif; ?>
</tbody>
</table>
</div>
<?php endif; ?>
<?php if (isset($overview['Actions'])) : ?>
<h3><?php echo cms_community_link('community_log.php', cms_community_html('Latest actions')); ?></h3>
<div class="cms-community-scroll">
<table class="data-table">
<thead><tr><th><?php echo cms_community_html('When'); ?></th><th><?php echo cms_community_html('Who'); ?></th><th><?php echo cms_community_html('Action'); ?></th><th><?php echo cms_community_html('About'); ?></th><th><?php echo cms_community_html('Reason'); ?></th><th><?php echo cms_community_html('Details'); ?></th></tr></thead>
<tbody>
<?php foreach ($actions as $i => $row) : [$about, $file, $query] = cms_community_target($row); ?>
<tr><td><?php echo cms_community_time($row['CreatedAt']); ?></td>
<td><?php echo htmlspecialchars($name($row['ActorType'], $row['ActorID'])); ?></td>
<td><?php echo htmlspecialchars(cms_community_action($row['ActionType'])); ?></td>
<td><?php echo cms_community_link($file, htmlspecialchars($about), $query); ?></td>
<td><?php echo htmlspecialchars((string)$row['Reason']); ?></td>
<td><?php echo htmlspecialchars(mb_strimwidth($details[$i], 0, 120, '…')); ?></td></tr>
<?php endforeach; ?>
<?php if (!$actions) : ?><tr><td colspan="6"><?php echo cms_community_html('Nothing has been done yet.'); ?></td></tr><?php endif; ?>
</tbody>
</table>
</div>
<?php endif; ?>
<?php foreach ($overview['Widgets'] ?? [] as $widget) : ?>
<?php if ($widget['Type'] !== 'counter' && $widget['Data']) : ?>
<h3><?php echo htmlspecialchars($widget['Title']); ?></h3>
<table class="data-table"><tbody>
<?php foreach ($widget['Data'] as $row) : ?>
<tr><td><?php echo htmlspecialchars((string)($row['label'] ?? '')); ?></td><td><?php echo htmlspecialchars((string)($row['value'] ?? $row['subtitle'] ?? '')); ?></td></tr>
<?php endforeach; ?>
</tbody></table>
<?php endif; ?>
<?php endforeach; ?>
<?php echo cms_community_zone(); ?>
</div>
<?php include __DIR__ . '/admin_footer.php'; ?>
