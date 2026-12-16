<?php
/**
 * 3rd-party mod players page: index.php?area=thirdparty_Status, also
 * status/3rdparty_status.html (.htaccess). Only the 2002 - 2006_v2 sites had
 * it; index.php sends other themes to the not-found page.
 *
 * Same capsule layout and graph module as the 2004/2005 network status page
 * (status.php). The graph is cms/utilities/player_graph.php?series=3rdparty;
 * it and the legend below read the same seeded thirdparty_player_data(), so
 * the current/min/max numbers match the lines.
 */
$page_title = 'Steam Network Status';

require_once __DIR__.'/cms/utilities/functions.php';
require_once __DIR__.'/cms/template_engine.php';
require_once __DIR__.'/cms/db.php';
$theme = cms_get_setting('theme', '2004');
// 2006_v1/v2 put page content in a 710px column: fit the capsule (and the
// 720px graph) to it instead of the 2004/2005 fixed 760px block.
$fitColumn = (cms_theme_era_rank($theme) ?? 0) >= 20061;

$data = thirdparty_player_data();
$rows = [
    ['#BEAD45', 'HL1 Player Count',       $data['hl1']],
    ['#A0AA95', 'Source Player Count',    $data['source']],
    ['#FF2222', 'Total 3rd Party Count',  $data['total']],
];

// "This page last updated: 4:25pm PST (00:25 GMT), December 19 2008"
$updated = (new DateTime('@' . ($data['start'] + 144 * 1200)))->setTimezone(new DateTimeZone('America/Los_Angeles'));
$updatedGmt = (clone $updated)->setTimezone(new DateTimeZone('UTC'));

ob_start();
?>
<link rel="stylesheet" type="text/css" href="steampowered.css">
<style type="text/css">
	BODY	{color:#A0AA95; font-size:8pt;}
	.tpCapsule	{ background: #2C3329; width: 100%; margin:8px 0px 8px 0px;}
	.tpCaptop div  { background: url(./images/tl.gif) no-repeat top left; }
	.tpCaptop      { background: url(./images/tr.gif) no-repeat top right; }
	.tpCapbot div  { background: url(./images/bl.gif) no-repeat bottom left; }
	.tpCapbot      { background: url(./images/br.gif) no-repeat bottom right; }
	.tpCaptop div, .tpCaptop, .tpCapbot div, .tpCapbot {
		width: 100%;
		height: 7px;
		font-size: 1px;
		}
	.tpCapcontent  { margin: 0 7px; border-bottom-style:solid;border-bottom-color:#4C5844;border-bottom-width:2px;}
	.tpContent	 { background:#4C5844;
		padding:8px 0px 32px 0px;
		margin:0px 0px 24px 68px;
		width:760px;}
	TABLE {
		margin:0px 0px 0px 0px;
		border:none;
		}
	TD {
		font-size:8pt;
		padding:0px 32px 0px 0px;
		}
	.tpLegend {
		margin:0px 0px 0px 16px;
		padding:4px 4px 4px 4px;
		margin: 0 7px;
		}
	.tpLegendRight {
		float:right;
		text-align:right;
		margin: 4px 7px;
		line-height:18px;
		}
<?php if ($fitColumn): ?>
	.tpContent	 { margin:0px; width:auto; }
	.tpCapcontent img { max-width:100%; }
<?php endif; ?>
</style>
	<div class="tpContent">
		<h1>3RD PARTY PLAYERS</h1>
		<span style="float:right;">This page last updated: <?= $updated->format('g:ia T') ?> (<?= $updatedGmt->format('H:i') ?> GMT), <?= $updated->format('F d Y') ?></span>
		<div class="tpCapsule" name="players">
			<div class="tpCaptop"><div></div></div><div class="tpCapcontent">
				<b style="margin-left:42px;">3rd PARTY MOD PLAYERS -- most recent 48 hours</b><br>
				<img src="./cms/utilities/player_graph.php?series=3rdparty"><br><br>
				</div><div class="tpLegendRight">Average player minutes per month: <?= human_unit_format($data['minutes']) ?><br></div><div class="tpLegend"><table><tr><td></td><td align="right">current</td><td align="right">min</td><td align="right">max</td></tr>
<?php foreach ($rows as [$color, $label, $series]): ?>
<tr><td><span style="color:<?= $color ?>;font-family:wingdings;">n</span> <?= $label ?></td><td align="right"><?= number_format(end($series)) ?> </td><td align="right"><?= number_format(min($series)) ?> </td><td align="right"><?= number_format(max($series)) ?> </td></tr>
<?php endforeach; ?>
</table></div><div class="tpCapbot"><div></div></div>
		</div>
	</div>
<?php
$content = ob_get_clean();
$tpl = cms_theme_layout('default.twig', $theme);
cms_render_template($tpl, [
    'page_title' => $page_title,
    'content'    => $content,
]);
