<script>
var minusImg = new Image();
minusImg.src = "<?php echo cms_root_path(); ?>/images/minus.gif";
var plusImg = new Image();
plusImg.src = "<?php echo cms_root_path(); ?>/images/plus.gif";
function showBranch(branch){
    var objBranch = document.getElementById(branch).style;
    objBranch.display = objBranch.display=="block"?"none":"block";
}
function swapPlus(img){
    var objImg = document.getElementById(img);
    objImg.src = (objImg.src.indexOf('plus.gif')>-1) ? minusImg.src : plusImg.src;
}
</script>
<h1>STEAM NETWORK STATUS</h1>
<h2>STEAM IS <span style="color: <?php echo $steam_online ? '#00A000' : 'red'; ?>;"><?php echo $steam_online ? 'ONLINE' : 'OFFLINE'; ?></span></h2><img src="./images/Graphic_box.jpg" height="6" width="24" alt=""><br>
<br>
<div class="statusContent">
This page last updated: <?php echo (new DateTime('now', new DateTimeZone('-08:00')))->format('g:ia, F d Y'); ?> (Pacific Time, GMT -8)<br>
<hr class="status">
<div id="misc">
<table class="status" cellpadding="0" cellspacing="0">
<tr>
<td class="details">Total current system capacity</td>
<td><?php echo number_format($total_capacity,2); ?>Mbps</td>
</tr>
<tr>
<td class="details">Total available</td>
<td><?php echo number_format($total_available,2); ?>Mbps</td>
</tr>
</table>
</div><br>
<?php foreach ($servers as $s): ?>
<?php echo render_server_block($s, $fastest); ?>
<?php endforeach; ?>
</div>
