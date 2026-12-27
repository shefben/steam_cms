<?php 
session_start(); 
setcookie( "certed", "YES", time()+86400, "/"); 
include_once( '../includes/inc/header.php' );
//include_once( '../includes/inc/cafeuser.php' );
include_once( '../includes/inc/c3_wrapper.php' );
?>
<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">
<head>
	<title>Client Certificate Verified</title>
	<meta http-equiv="Content-Type" content="text/html; charset=utf-8">
	<meta http-equiv="pragma" content="no-cache">
	<meta name="ROBOTS" content="ALL">
	<meta name="DESCRIPTION" content="SteamPowered">
	<meta name="KEYWORDS" content="Steam, account, account creation, signup">
	<meta name="AUTHOR" content="Valve LLC">
	<link rel="stylesheet" type="text/css" href="../includes/css/steampowered.css">
	<link rel="stylesheet" type="text/css" href="../includes/css/cafePilot_c3.css">
	<link rel="stylesheet" type="text/css" href="../includes/css/styles_cafe.css">
	<link rel="Shortcut Icon" type="image/png" href="webicon.png">
</head>
<body>
<?php echo cafe_cms_header_html(); ?>
<table width="100%" border="0" cellspacing="0" cellpadding="0">
<tr>
	<td height="175" align="center" valign="top">
		<table width="760" height="102" border="0" cellpadding="0" cellspacing="5" background="../img/img_head_top.jpg" cool gridx="16" gridy="16" showgridx showgridy>
		<tr >
			<!-- InstanceBeginEditable name="header" -->
			<td width="493">
				<h4 align="left">CLIENT CERTIFICATE VERIFIED</h4>
				<h5 align="left">VALVE CYBER CAF&Eacute; PROGRAM</h5>
			</td>
			<!-- InstanceEndEditable -->
			<!-- InstanceBeginEditable name="loginInfo" -->
			<td width="267" align="center" valign="bottom">
				<table width="250" border="0" cellpadding="0" cellspacing="0">
				<tr>
					<td height="30" colspan="2" class="logInTitle">Cyber Caf&eacute; Program</td>
				</tr>
				<tr>
					<td width="90" class="textTight"><div align="right">logged in as:&nbsp;</div></td>
					<td width="154" class="textTight"><div id="CafeName" name="CafeName"></div></td>
				</tr>
				<tr>
					<td class="textTight"><div align="right">Caf&eacute; ID:&nbsp;</div></td>
					<td class="textTight"><div id="CafeID" name="CafeID"></div></td>
				</tr>
				<tr>
					<td colspan="2" class="textTight"><div align="center"><a href="../index.php?area=cafe/loggedOut&_event=logout">log-out</a></div></td>
				</tr>
				</table>
			</td>
		</tr>
		</table>
		<?php
		include( $DOCUMENT_ROOT . '../includes/inc/cafemenu.php' );
		?>
		
		<table width="760"  border="0" cellpadding="0" cellspacing="0" class="tablePage">
		<tr>
			<td height="11" colspan="2"><img src="../img/img_pg_top.jpg" width="760" height="11"></td>
		</tr>
		<tr>
			<td colspan="2" bgcolor="#282b1d" valign="top">
				<table width="760" border="0" cellspacing="0" cellpadding="0">
				<tr>
					<td valign="top" width="700">
						<h6>Congratulations!</h6>
						<p class="textTight">Your Client Certificate has been successfully installed and verified!</p>
						
						<p class="textTight">Certificate Details:<br>
								<?php
								// The details used to come from the SSL client certificate
								// (CERT_SUBJECT / CERT_ISSUER). The emulator certifies a PC
								// by address instead -- genrequest.php has already recorded
								// it and left what it did in the session.
								$certified = isset( $_SESSION[ 'cafe_certified_pc' ] ) ? $_SESSION[ 'cafe_certified_pc' ] : null;
								if ( !$certified )
								{
									echo "<br><font color=red><b>No certificate request was found for this PC. "
										. "Please add it from the <a href=\"../index.php?area=cafe/addPC\">Add PC</a> page.</b></font><br><br>";
								}
								else
								{
									$_SESSION[ 'certed' ] = "YES";
									echo "<b>Computer Name:</b> " . htmlspecialchars( (string)$certified[ 'name' ] ) . "<br>";
									echo "<b>IP Address:</b> " . htmlspecialchars( (string)$certified[ 'ip' ] ) . "<br>";
									echo "<b>Organization:</b> " . htmlspecialchars( (string)$certified[ 'cafe' ] ) . "<br>";
									echo "<b>Certificate Authority:</b> Valve Cyber Caf&eacute; Program";
								}
								?>
							</p>
							<hr>
						<table cellpadding="0" cellspacing="0" border="0" width="550" height="46">
							<tr>
								<td onclick="document.location.href = '../CAC/SteamCafe_Install.exe';" onmouseover="this.style.background='#000000 url(../img/big_btn_over.gif)';" onmouseout="this.style.background='#000000 url(../img/big_btn.gif)';" height="46" width="235" background="../img/big_btn.gif" style="background-repeat: no-repeat;"><font class="detail_install_Title"><b><a href="../CAC/SteamCafe_Install.exe">INSTALL CAFE CLIENT</a></b></font><Br> If you haven't already done so.
								</td>
								<td><img src="../img/_spacer.gif" height="1" width="10">
								</td>
							<td onclick="document.location.href = '../index.php?area=cafe/loggedOut&_event=logout';" onmouseover="this.style.background='#000000 url(../img/big_btn_over.gif)';" onmouseout="this.style.background='#000000 url(../img/big_btn.gif)';" height="46" width="235" background="../img/big_btn.gif" style="background-repeat: no-repeat;"><font class="detail_install_Title"><b>LOG OUT</b></font><br>This PC is ready to play
								</td>
							</tr>
						</table>
					</td>
				</tr>
				</table>
			</td>
		</tr>
		<tr>
			<td colspan="2" height="11"><img src="../img/img_pg_btm.jpg" width="760" height="11"></td>
		</tr>
		</table>
		<!-- InstanceEndEditable -->
	</td>
</tr>
</table>
<div class="footer" align="center">
	<table cellpadding="0" cellspacing="0" width="760">
		<tr>
			<td><a href="http://www.valvesoftware.com"><img src="../img/valve_greenlogo.gif"></a></td>
			<td>&nbsp;</td>
			<td><span class="footerfix">&copy; 2006 Valve Corporation. All rights reserved. Valve, the Valve logo, Half-Life, the Half-Life logo, the Lambda logo, Steam, the Steam logo, Team Fortress, the Team Fortress logo, Opposing Force, Day of Defeat, the Day of Defeat logo, Counter-Strike, the Counter-Strike logo, Source, the Source logo and Counter-Strike: Condition Zero are trademarks and/or registered trademarks of Valve Corporation. <a href="http://www.valvesoftware.com/privacy.htm">Privacy Policy</a>. <a href="http://www.valvesoftware.com/legal.htm">Legal</a>. <a href="http://www.steampowered.com/index.php?area=subscriber_agreement">Steam Subscriber Agreement</a>.</span></td>
			<td width="5">&nbsp;</td>
		</tr>
	</table>
	</div>
<br />
</center>
<script>
		function get_cookie ( cookie_name )
		{
		  var results = document.cookie.match ( cookie_name + '=(.*?)(;|$)' );
		
		  if ( results )
		    return ( unescape ( results[1] ) );
		  else
		    return null;
		}
		var CafeName = get_cookie ( "CafeName" );
		var CafeID = get_cookie ( "CafeID" );
		var splitCafe = (CafeName || "").split("+");
		var joinCafe = splitCafe.join(" ");
		document.getElementById('CafeName').appendChild(document.createTextNode(joinCafe));
		document.getElementById('CafeID').appendChild(document.createTextNode(CafeID || ""));
		</script>

</body>
</html></div>
</div>
<!-- End Left Collumn Content -->

</div>
<br clear="left" />
</div>

<div class="footer" align="center"><table width="910px"  border="0" cellpadding="0" cellspacing="0" background="../img/img_footer_bg.jpg"><tr>  <td width="12" height="73" background="../img/img_footer_l.jpg">&nbsp;</td>  <td width="110" align="center"><a href="http://www.valvesoftware.com"><img src="../img/logo_valve_footer.jpg" alt="link: Valve Software" width="92" height="26" border="0" /></a></td>  <td class="tightText_NoMargin"><div class="legal">&copy; 2007 Valve Corporation. All rights reserved. All trademarks are property of their respective owners in the US and other countries.<br />    <a class="tightText_NoMargin" href="http://www.valvesoftware.com/privacy.htm"> Privacy Policy.</a> <a href="http://www.valvesoftware.com/legal.htm">Legal.</a> <a href="http://storefront.steampowered.com/v/?area=subscriber_agreement">Steam Subscriber Agreement.</a></div></td>  <td width="14" height="73" background="../img/img_footer_r.jpg">&nbsp;</td></tr></table></div>

<br />

</center>
</body>
</html>