<?php 
session_start(); 
// Loaded on its own (as a frame on signup page 1), from the cafe folder, so
// it does not get the PHP 4 era error mask cafe/index.php sets.
error_reporting( E_ALL ^ E_NOTICE ^ E_WARNING ^ E_DEPRECATED );
include_once( 'includes/inc/c3_wrapper.php' );
//discount handler

$link = static fn(string $k): string => is_string($_GET[$k] ?? null) ? urlencode($_GET[$k]) : '';
$msg = '';
$jscript = '';
if(isset($_POST['discountcode']))
{
	$discountcode = $_POST['discountcode'];
	$c3 = new C3_Wrapper();
	$thisDiscount = $c3->GetDiscount($discountcode);
	if(!$thisDiscount || !$thisDiscount->nDiscount)
	{
		$msg = '<font color="red">You entered an invalid or expired code</font>';
		$actualdiscount = 0;
		$discountcode = '';
	}
	else 
	{
		$actualdiscount = $thisDiscount->nDiscount;
		$_SESSION['discountcode'] = $discountcode;
		$jscript = "<script language=\"javascript\">passValues($actualdiscount, " . json_encode((string)$discountcode, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) . ");</script>\n";
		$msg = '<font color="white">'.$thisDiscount->sDescription.'</font>';
	}
}
else 
{
	$discountcode = '';
}
	
?>
<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">
<head>
	<title>Caf&eacute; Signup - Valve Cyber Caf&eacute; Program</title>
	<meta http-equiv="Content-Type" content="text/html; charset=utf-8">
	<meta http-equiv="pragma" content="no-cache">
	<meta name="ROBOTS" content="ALL">
	<meta name="DESCRIPTION" content="SteamPowered">
	<meta name="KEYWORDS" content="Steam, account, account creation, signup">
	<meta name="AUTHOR" content="Valve LLC">
	<link rel="stylesheet" type="text/css" href="includes/css/steampowered.css">
	<link rel="stylesheet" type="text/css" href="includes/css/cafePilot_c3.css">
	<link rel="stylesheet" type="text/css" href="includes/css/styles_cafe.css">
	<link rel="Shortcut Icon" type="image/png" href="webicon.png">
	<?php
	if ($_GET['source'] == "purchase"){
		$formname = "account_maint"; 
		$background = "#292b1e";
	} else {
		$formname = "NewCafe";
		$background = "#424242";
	}
	?>
	<script language="JavaScript">
		function passValues( percent, discountcode )
		{
		  <?php if ($_GET['method'] == "iframe"){ ?>
		  	
		  	window.top.document.<?=$formname;?>.discount.value = percent + "%";
		  	window.top.document.<?=$formname;?>.discount_code.value = discountcode;
		  	window.top.document.<?=$formname;?>.idiscount.value = (percent / 100);
		  	<?php
		  	if ($_GET['source'] == "purchase"){
		  	echo 'window.top.document.getElementById(\'discount_tr\').style.display = \'\';';
		  	}
		  	?>
		    window.top.testing();
		  <?php } else { ?>
		    window.opener.document.<?=$formname;?>.discount.value = percent + "%";
		    window.opener.document.<?=$formname;?>.discount_code.value = discountcode;
		    window.opener.testing();
		    window.close();
		  <?php } ?>
		}
	</script>
	<?= $jscript; ?>
	<SCRIPT TYPE="text/javascript" src=validation.js></SCRIPT>
</head>
	<body background="<?=$background;?>" bgcolor="<?=$background;?>" style="background-color: <?=$background;?>;">
		<table background="#424242"" cellpadding="0" cellspacing="0" border="0" class="borderless">
			<tr>
				<td align="center">
					Enter your discount code and click apply.
					<form action="discount.php?method=<?=$link('method');?>&source=<?=$link('source');?>" method="post" id="Discount" name="Discount" class="form">
						<input type="text" id="discountcode" name="discountcode" class="formTextInput" value="<?= htmlspecialchars((string)$discountcode, ENT_QUOTES); ?>">
						<input name="submit" id="submit" type="image" src="img/apply.gif" style="position: relative; bottom: -1px;"><br>
						<?=$msg;?>
					</form>
				</td>
			</tr>
		</table>
	</body>
</html></div>
</div>
<!-- End Left Collumn Content -->

</div>
<br clear="left" />
</div>

<div class="footer" align="center"><table width="910px"  border="0" cellpadding="0" cellspacing="0" background="img/img_footer_bg.jpg"><tr>  <td width="12" height="73" background="img/img_footer_l.jpg">&nbsp;</td>  <td width="110" align="center"><a href="http://www.valvesoftware.com"><img src="img/logo_valve_footer.jpg" alt="link: Valve Software" width="92" height="26" border="0" /></a></td>  <td class="tightText_NoMargin"><div class="legal">&copy; 2007 Valve Corporation. All rights reserved. All trademarks are property of their respective owners in the US and other countries.<br />    <a class="tightText_NoMargin" href="http://www.valvesoftware.com/privacy.htm"> Privacy Policy.</a> <a href="http://www.valvesoftware.com/legal.htm">Legal.</a> <a href="http://storefront.steampowered.com/v/?area=subscriber_agreement">Steam Subscriber Agreement.</a></div></td>  <td width="14" height="73" background="img/img_footer_r.jpg">&nbsp;</td></tr></table></div>

<br />

</center>
</body>
</html>
