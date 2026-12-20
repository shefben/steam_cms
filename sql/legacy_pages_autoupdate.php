<?php
/**
 * "Auto-Update via Steam" (steampowered.com/autoupdate/, Sept 2004): the page
 * outdated Day of Defeat clients were sent to. Stand-alone page rendered in
 * themes/_shared/layouts/popup_autoupdate.twig for every theme (empty theme
 * scope); .htaccess redirects autoupdate/ and autoupdate/index.html here.
 * Source: archived_steampowered/2003/v2/autoupdate/index.html.
 * Loaded by sql/install_legacy_pages.php.
 * Row: [slug, page_name, title, content, theme scope, template]
 */
return [
    ['autoupdate', 'Auto-Update via Steam', 'Auto-Update via Steam', '<center>
<div style="
	width:440px;
	background:#a99d78;
	text-align:center;
	padding:24px 48px 32px 48px;
	color:black;
	border:8px solid black;
	line-height:150%;
	">

<img border="0" src="./images/dod_logo.gif"><br>
<br><br>
<b style="font-size:14px;">The version of Day of Defeat you currently<br>have installed is now out of date.</b><br>
<br>
In order to continue playing online using the Valve master servers, you\'ll need to upgrade to the latest version of the game.  A free upgrade for this game is provided via Steam.  To get the latest version of DoD, install Steam using the link below.  Steam will then keep DoD (and your other Valve games) up to date automatically.<br>
<br><br>
<a style="background:black;padding:6px;font-weight:bold;" href="index.php?area=getsteamnow">Get Steam Now</a><br>
<br><br>
<a style="background:black;padding:6px;font-weight:bold;" href="index.php">More information about Steam</a><br>
</div>
</center>', '', 'popup_autoupdate.twig'],
];
