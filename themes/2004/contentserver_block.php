<style type="text/css">
BODY {color:#A0AA95; font-size:8pt;}
.capsule { background:#2C3329; width:100%; margin:8px 0;}
.captop div{ background:url(/img/tl.gif) no-repeat top left; }
.captop{ background:url(/img/tr.gif) no-repeat top right; }
.capbot div{ background:url(/img/bl.gif) no-repeat bottom left; }
.capbot{ background:url(/img/br.gif) no-repeat bottom right; }
.captop div,.captop,.capbot div,.capbot{ width:100%; height:7px; font-size:1px; }
.capcontent{ margin:0 7px; }
.content{ background:#4C5844; padding:8px 0 32px; margin:0 0 24px 68px; width:760px; }
TABLE{ margin:0; border:none; }
TD{ font-size:8pt; padding:0 16px 0 0; }
.legend{ margin:0 0 0 16px; padding:4px; margin:0 7px; }
.legendRight{ float:right; text-align:right; margin:4px 7px; line-height:18px; }
</style>
<script src="/pop.js"></script>
<h1>CONTENT SERVERS</h1>
<span style="float:right;">This page last updated: <?php $now = new DateTime('now', new DateTimeZone('-08:00')); echo $now->format('g:ia'), ' PST (', gmdate('H:i', $now->getTimestamp()), ' GMT), ', $now->format('F d Y'); ?></span>
Total Available Bandwidth: <?php echo number_format($total_capacity,2); ?>Mbps<br>
Total Used Bandwidth: <?php echo number_format($total_capacity-$total_available,2); ?>Mbps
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
<div class="captop"><div></div></div>
<div class="capcontent">
<table width="100%">
<tr><td align="right" width="260"></td><td><b><?php echo htmlspecialchars($region); ?></b></td></tr>
<?php foreach ($list as $s) {
    $used = ($s['total_capacity'] ?? 0) - ($s['available_bandwidth'] ?? 0);
    $load = ($s['total_capacity'] ?? 0) > 0 ? ($used / $s['total_capacity']) * 100 : 0;
    $load = max(0, min(100, $load));
    $avail = 100 - $load;
    $capWidth = $maxCapacity > 0 ? ($s['total_capacity'] / $maxCapacity) * 100 : 0;
    ?>
<tr>
<td align="right">
<?php if(!empty($s['website'])): ?>
    <a href="<?php echo htmlspecialchars($s['website']); ?>"><?php echo htmlspecialchars($s['name']); ?></a>
<?php else: ?>
    <?php echo htmlspecialchars($s['name']); ?>
<?php endif; ?>
<?php if(!empty($s['filtered'])): ?> <font color="#5B5B5B">[<a class="filter_link" href="javascript:popUp('filtered_servers.php')">filtered</a>]</font><?php endif; ?>
</td>
<td>
<table class="statusGraph" width="<?php echo (int) $capWidth; ?>%" cellspacing="0">
<tr><td class="CurrentLoad" width="<?php echo (int) $load; ?>%"></td><td class="AvailableBytesPerSecond" width="<?php echo (int) $avail; ?>%"></td></tr>
</table>
</td>
</tr>
<?php } ?>
</table>
</div>
<div class="capbot"><div></div></div>
</div>
<?php } ?>
