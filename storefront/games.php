<?php
require_once __DIR__.'/../cms/db.php';
require_once __DIR__.'/../cms/template_engine.php';
cms_storefront_raw_page_begin(); // assets from themes/<theme>/storefront/
// From the address into a link inside a script inside an attribute: encoded for all three.
$link = static fn(string $k): string => is_string($_GET[$k] ?? null) ? str_replace('%2C', ',', urlencode($_GET[$k])) : '';
$s = $link('s');
$i = $link('i');
// The rows hold character entities (&trade;, &apos;): decode them, then encode once.
$text = static fn($v): string => htmlentities(html_entity_decode((string)$v, ENT_QUOTES | ENT_HTML5, 'UTF-8'), ENT_QUOTES, 'UTF-8');
$games = cms_get_db()->query("SELECT * FROM `0405_storefront_games` WHERE isHidden=0 ORDER BY id")->fetchAll(PDO::FETCH_ASSOC);
?>
<html>
<head>
    <title>Browse Games</title>
    <link rel="stylesheet" type="text/css" href="storefront.css">
</head>
<body>
<table bgcolor="black" width="100%" cellspacing="0">
<tr><td>&nbsp;</td></tr>
<tr>
        <td width="100%" style="border-bottom: 2px Solid #889180;">&nbsp;&nbsp;<!-- spacer / back button --></td>
        <td nowrap class="tab_enabled"
                onMouseOver="this.style.color='#BDBE52'"
                onMouseOut="this.style.color='white'"
                onClick="window.open('packs.php?s=<?php echo $s ?>&i=<?php echo $i ?>&a=&l=english', '_top');"
                style="cursor: hand;"
                >GAME PACKAGES</td>
        <td nowrap width="10" style="border-bottom: 2px Solid #889180;">&nbsp;</td>
        <td nowrap class="tab_active">INDIVIDUAL GAMES</td>
        <td nowrap width="10" style="border-bottom: 2px Solid #889180;">&nbsp;</td>
        <td nowrap class="tab_enabled"
                onMouseOver="this.style.color='#BDBE52'"
                onMouseOut="this.style.color='white'"
                onClick="window.open('3rdparty.php?s=<?php echo $s ?>&i=<?php echo $i ?>&a=&l=english', '_top');"
                style="cursor: hand;"
                >THIRD-PARTY GAMES</td>
        <td nowrap width="20" style="border-bottom: 2px Solid #889180;">&nbsp;</td>
</tr>
</table>
<br>
<?php foreach($games as $game): ?>
<div class="capsule">
    <div class="captop"><div> &nbsp; &nbsp;
<!-- start game title area -->
<?php if(preg_match('~^/storefront/images/~',$game['title'])): ?>
<img src="<?php echo htmlspecialchars($game['title']); ?>">
<?php else: ?>
<?php echo $text($game['title']); ?>
<?php endif; ?>
<!-- end game title area -->
</div></div>
    <div class="capcontent">
    <table width="96%">
    <tr>
        <td valign="bottom" height="100%"><!-- start game image area -->
<img src="<?php echo htmlspecialchars($game['image_thumb']); ?>">
<!-- end game image area --></td>
        <td nowrap>&nbsp;</td>
        <td style="padding-left:12px;" width="100%">
<!-- start game description area -->
<?php echo $text($game['description']); ?>
<!-- end game description area -->
</td>
        <td height="100%">
            <table height="100%" cellspacing="0" cellpadding="0">
            <tr height="100%">
                <td><div><!-- start screenshot area -->
<?php if (!empty($game['image_screenshot'])): ?><img src="<?php echo htmlspecialchars($game['image_screenshot']); ?>"><?php endif; ?>
<!-- end screenshot area --></div><div></div></td>
            </tr>
            <tr>
                <td>
                <table cellspacing="0" width="100%">
                <tr>
                    <td height="10"><spacer></spacer></td>
                </tr>
<!-- start game purchase button area -->
                <tr onmouseover="this.style.color='#BDBE52'" onmouseout="this.style.color='white'" onclick="window.open('steam://run/<?php echo $game['appid']; ?>', '_top');" style="cursor: pointer; color: white;">
                    <td nowrap class="purchase"><?php echo $text($game['purchaseButtonStr']); ?>&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;</td>
                    <td nowrap class="purchase2">&nbsp;</td>
                </tr>
<!-- end game purchase button area -->
                </table>
                </td>
            </tr>
            </table>
        </td>
    </tr>
    </table>
    </div><!-- end capcontent -->
    <div class="capbot"><div></div></div>
</div>
<?php endforeach; ?>
</body>
</html>
