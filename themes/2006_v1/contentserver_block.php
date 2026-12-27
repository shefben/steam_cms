<style type="text/css">
 div.statsTop {
        width:auto;
        text-align:center;
 }
 .statsTop table {
        margin-left:15px;
        font-family:Verdana, Arial, Helvetica, sans-serif;
        font-size:16px;
        font-weight:normal;
        color:#787878;
 }
 .statsTop td {
        padding-top:2px;
        padding-bottom:3px;
        font-family:Verdana, Arial, Helvetica, sans-serif;
        font-size:11px;
 }
 .statsTopHi {
        color:#c98d33;
        font-weight:bold;
 }
 .statsTopSmall {
        font-size:11px;
 }
 TABLE.statusGraph {
        cell-spacing:0px;
        cell-padding:0px;
        height:4px;
        margin:4px 0px 0px 0px;
 }
 TD.CurrentLoad {
        background:#C98D33;
        height:4px;
 }
 TD.AvailableBytesPerSecond {
        background:#5B5B5B;
 }
 a#detailLink{
        color:#c98d33;
        font-size:13px;
 }
 .capsule {
        width:611px;
        margin-bottom:8px;
        padding-top:14px;
 }
 .capsule a,.capsule a:visited, .capsule a:hover {
        color:#c98d33;
 }
 a.filter_link, a:visited.filter_link {
        color:#5B5B5B;
 }
 .capsuleRegionName {
        font-size:14px;
        font-weight:bold;
        padding-bottom:4px;
        padding-top:5px;
        font-family:Verdana, Arial, Helvetica, sans-serif;
 }
 .capsule_table td {
        font-size:11px;
        font-family:Verdana, Arial, Helvetica, sans-serif;
 }
</style>
<script src="<?php echo cms_root_path(); ?>/pop.js"></script>
<p>&nbsp;</p>
<h1>CONTENT SERVER STATS</h1>
<p><img height="10" src="<?php echo $stats_images; ?>/content/hr_stats_clr.gif" width="636"/></p>
<div class="statsTop">
<table border="0" cellpadding="0" cellspacing="0" width="638">
<tr><td align="center"><span class="statsTopSmall">Updated: <?php echo htmlspecialchars($updated); ?></span></td></tr>
</table>
</div>
<?php if ($bandwidth !== null): ?>
<p><span class="copyHead">Content Server Bandwidth </span>(most recent 48 hours)</p>
<?php echo cms_stats_graph($bandwidth, 'stats', 670, 310); ?>
<?php endif; ?>
<div class="statsTop">
<table border="0" cellpadding="0" cellspacing="0" width="612">
<tr>
<td align="left" width="100%"><table border="0" cellpadding="5" cellspacing="0">
<tr>
<td align="left">&nbsp;</td>
<td align="right" width="85">current</td>
<td align="right" width="85">peak</td>
<td>&nbsp;</td>
</tr>
<tr>
<td align="left">Used Bandwidth:</td>
<td align="right"><span class="statsTopHi"><?php echo number_format($total_capacity - $total_available); ?></span></td>
<td align="right"><span class="statsTopHi"><?php echo number_format($total_capacity - $total_available); ?></span></td>
<td align="left">&nbsp;&nbsp;Mbit</td>
</tr>
<tr>
<td align="left">Available Bandwidth:</td>
<td align="right"><span class="statsTopHi"><?php echo number_format($total_capacity); ?></span></td>
<td align="right"><span class="statsTopHi"><?php echo number_format($total_capacity); ?></span></td>
<td align="left">&nbsp;&nbsp;Mbit</td>
</tr>
</table></td>
</tr>
</table>
</div>
<script type="text/javascript">
function toggleDetailStats()
{
        var thediv = document.getElementById('detailStats');
        if(thediv.style.display === 'block')
        {
                thediv.style.display = 'none';
        }
        else
        {
                thediv.style.display = 'block';
        }
}
</script>
<p align="center" style="width:auto; text-align:center;"><a href="javascript:void(0)" id="detailLink" onclick="toggleDetailStats()" onmouseout="window.status='';return true" onmouseover="window.status='Show Detailed Statistics';return true">View individual server statistics</a></p>
<div id="detailStats" style="display:none; width:630px; margin-left:40px;">
<?php
$regions = [];
$maxCapacity = 0.0;
foreach ($servers as $srv) {
    $reg = $srv['region'] ?? 'Unknown';
    $regions[$reg][] = $srv;
    if (($srv['total_capacity'] ?? 0) > $maxCapacity) {
        $maxCapacity = $srv['total_capacity'];
    }
}
ksort($regions, SORT_NATURAL | SORT_FLAG_CASE);
foreach ($regions as &$list) {
    usort($list, fn($a, $b) => strcasecmp($a['name'], $b['name']));
}
unset($list);
foreach ($regions as $region => $list) {
?>
<div class="capsule" name="<?php echo htmlspecialchars($region); ?>">
<table align="center" border="0" cellpadding="5" cellspacing="0" class="capsule_table" width="630">
<tr><td align="center" colspan="2"><span class="capsuleRegionName"><?php echo htmlspecialchars($region); ?></span></td></tr>
<?php foreach ($list as $s) {
    $used = ($s['total_capacity'] ?? 0) - ($s['available_bandwidth'] ?? 0);
    $load = ($s['total_capacity'] ?? 0) > 0 ? ($used / $s['total_capacity']) * 100 : 0;
    $load = max(0, min(100, $load));
    $avail = 100 - $load;
?>
<tr>
<td align="right" width="210">
<?php if (!empty($s['website'])): ?>
    <a href="<?php echo htmlspecialchars($s['website']); ?>"><?php echo htmlspecialchars($s['name']); ?></a>
<?php else: ?>
    <?php echo htmlspecialchars($s['name']); ?>
<?php endif; ?>
<?php if(!empty($s['filtered'])): ?> <font color="#5B5B5B">[<a class="filter_link" href="javascript:popUp('<?php echo cms_root_path(); ?>/filtered_servers.php')">filtered</a>]</font><?php endif; ?>&nbsp;&nbsp;
</td>
<td align="left" width="420"><table cellspacing="0" class="statusGraph" width="405">
<tr><td class="CurrentLoad" width="<?php echo (int) $load; ?>%"></td><td class="AvailableBytesPerSecond" width="<?php echo (int) $avail; ?>%"></td></tr></table></td>
</tr>
<?php } ?>
</table>
</div>
<?php } ?>
</div>
<p><img height="10" src="<?php echo $stats_images; ?>/content/hr_stats.gif" width="636"/></p>
<?php
$links = [
    ['Player and Server Statistics', cms_stats_page_url('home', $theme)], ['Day of Defeat Gameplay Stats ', 'http://www.dayofdefeat.com/stats/'],
    ['Steam Hardware Survey', cms_stats_page_url('survey', $theme)], ['Half-Life 2: Episode One Gameplay Stats ', cms_stats_page_url('ep1', $theme)],
    ['Counter-Strike Weapons Market', cms_stats_page_url('csmarket', $theme)], ['', null],
];
?>
<div class="statsOverview">
<table border="0" cellpadding="2" cellspacing="0" width="638">
<?php foreach (array_chunk($links, 2) as $row): ?>
<tr>
<?php foreach ($row as $n => [$label, $url]): ?>
<td width="<?php echo $n ? 328 : 302; ?>"><?php if ($url !== null): ?><img src="<?php echo $stats_images; ?>/content/ico_arrow_blue.gif" alt=""/>&nbsp;<a href="<?php echo htmlspecialchars($url); ?>"><?php echo $label; ?></a><?php else: ?>&nbsp;<?php endif; ?></td>
<?php endforeach; ?>
</tr>
<?php endforeach; ?>
</table>
</div>
