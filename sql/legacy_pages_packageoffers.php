<?php
/**
 * "Products on Steam": index.php?area=product_packageoffers, the page the
 * "Get the Games" links of the 2005 front page open. Text, prices, order and
 * links from archived_steampowered/2005/v1/productpackage.html.
 *
 * The panel backgrounds of the original (img/productpage/Cel_GoldOffer.jpg,
 * Cel_CSCZ.jpg, Cel_PremierePack.jpg) were never archived; the box art of the
 * same packages from the 2004 store (storefront/images/p*.gif) stands in.
 *
 * Loaded by sql/install_legacy_pages.php.
 * Row: [slug, page_name, title, content, theme scope, template]
 */
$buttons = static fn(int $subid): string =>
    '<a href="steam://purchase/' . $subid . '"><img src="./images/productpage/but_withsteam.gif" width="150" height="35" border="0" alt="I have Steam"></a><br><br>'
    . '<a href="index.php?area=getsteamnow"><img src="./images/productpage/but_withoutsteam.gif" width="150" height="35" border="0" alt="I do not have Steam"></a>';
$requirements = '<a href="storefront/minimum_req/index.php?l=english" target="_blank"><b>HL2 SYSTEM REQUIREMENTS</b></a>';
$unreleased = 'This is an unreleased product and will be made available to purchasers upon its release. The release date for this product is uncertain and purchasers should not rely on any estimated release date.';
$list = static fn(array $items): string => '&middot; ' . implode("<br>\n&middot; ", $items) . '<br>';
// One panel: heading, art, text, buttons.
$panel = static fn(string $anchor, string $title, string $art, string $text, int $subid): string => '
<a name="' . $anchor . '"></a>
<table class="po_panel" border="0" cellpadding="0" cellspacing="0" width="781">
<tr><td class="po_head" colspan="3">' . $title . '</td></tr>
<tr valign="top">
<td class="po_art" width="240" align="center"><img src="./storefront/images/' . $art . '" alt=""></td>
<td class="po_text">' . $text . '</td>
<td class="po_buy" width="180">' . $buttons($subid) . '</td>
</tr>
</table>';

$content = '<style type="text/css">
.po_page { width:801px; margin:16px auto; background:#fff; text-align:left; line-height:14px; }
.po_page td { font-family:verdana,arial,sans-serif; }
.po_page a, .po_page a:link, .po_page a:visited { color:#2d2d2d; }
.po_top { padding:14px 10px 10px 10px; color:#000; font-size:10pt; }
.po_top a, .po_top a:link, .po_top a:visited { color:#000; font-weight:bold; }
.po_main { color:#747474; font:bold 24pt "trebuchet ms",verdana,sans-serif; line-height:34px; }
.po_panel { margin:0 10px 12px 10px; background:#e4e7e0; }
.po_panel td.po_head { background:#cdd3c6; color:#636f5b; font:bold 16pt "trebuchet ms",verdana,sans-serif; line-height:28px; padding:2px 8px; }
.po_panel td.po_art { background:#4c5844; padding:10px 0; vertical-align:middle; }
.po_panel td.po_text { color:#747474; font-size:8pt; font-weight:bold; padding:12px 14px; }
.po_panel td.po_text p { margin:10px 0 0 0; }
.po_panel td.po_buy { padding:16px 14px; }
.po_sub { color:#000; }
.po_small { color:#000; font-size:7pt; font-weight:normal; }
</style>
<div class="po_page">
<div class="po_top">
<a name="Half-Life2"></a><div class="po_main">PRODUCT OFFERS</div>
<p><a href="index.php?area=product_packageoffers#Half-Life2">Half-Life 2</a> | <a href="index.php?area=product_packageoffers#CSCZ">Counter-Strike: Condition Zero</a> | <a href="index.php?area=product_packageoffers#ValvePremiere">Valve Premier Pack</a></p>
</div>'
. $panel('HL2Gold', 'HALF-LIFE 2 GOLD', 'p50.gif',
    '<span class="po_sub">HALF-LIFE 2 GOLD INCLUDES:</span><br>
' . $list(['Half-Life 2', 'Counter-Strike: Source', 'Half-Life: Source', 'Half-Life 2: Deathmatch', 'Day of Defeat: Source*', "Valve's back catalog available on Steam"]) . '<br>
<span class="po_sub">HALF-LIFE 2 MERCHANDISE:</span><br>
' . $list(['HL2 posters (3 total)', 'HL2 soundtrack', 'HL2 hat', 'HL2 sticker', 'City 17 postcard', "Prima's HL2 Strategy Guide", "Special collector's box"]) . '
<p class="po_small">Allow 6-8 weeks for delivery of merchandise included in the Half-Life 2 gold package.<br>
* ' . $unreleased . '<br><br>' . $requirements . '</p>', 13)
. $panel('HL2Silver', 'HALF-LIFE 2 SILVER', 'p51.gif',
    '<span class="po_sub">HALF-LIFE 2 SILVER INCLUDES:</span><br>
' . $list(['Half-Life 2', 'Counter-Strike: Source', 'Half-Life: Source', 'Half-Life 2: Deathmatch', 'Day of Defeat: Source*',
        'PLUS: Valve\'s <a href="backcatalog/" onclick="window.open(this.href, \'_blank\', \'scrollbars=1,resizable=1,width=320,height=300\'); return false;"><b>BACK CATALOG</b></a> available on Steam']) . '
<p class="po_small">* ' . $unreleased . '<br><br>' . $requirements . '</p>', 10)
. $panel('HL2Bronze', 'HALF-LIFE 2 BRONZE', 'p52.gif',
    '<span class="po_sub">HALF-LIFE 2 BRONZE INCLUDES:</span><br>
' . $list(['Half-Life 2', 'Counter-Strike: Source', 'Half-Life 2: Deathmatch']) . '
<p class="po_small">' . $requirements . '</p>', 9)
. $panel('CSCZ', 'COUNTER-STRIKE: CONDITION ZERO', 'p43.gif',
    '<span class="po_sub">CONDITION ZERO INCLUDES:</span><br>
' . $list(['Counter-Strike: Condition Zero', 'Condition Zero Deleted Scenes', 'Counter-Strike 1.6']) . '
<p>Log onto the world\'s number 1 online action game. Play online or offline with the official CS Bot. Or enjoy the single player Deleted Scenes.</p>
<p class="po_small"><a href="http://www.cs-conditionzero.com" target="_blank"><b>COUNTER-STRIKE: CONDITION ZERO WEBSITE</b></a></p>', 7)
. $panel('ValvePremiere', 'VALVE PREMIER PACK', 'p44.gif',
    '<span class="po_sub">VALVE PREMIER PACK INCLUDES:</span><br>
' . $list(['Half-Life', 'Half-Life: Opposing Force', 'Day of Defeat', 'Team Fortress Classic', 'Deathmatch Classic', 'Ricochet']) . '
<p>With 6 incredible games from Valve, including Half-Life and Day of Defeat, the Valve Premier Pack is an incredible value at just $19.95. Included products are a mix of single player and multiplayer games. Order your copy now.</p>', 8)
. '
</div>';

return [
    ['product_packageoffers', 'Product Package Offers', 'Products on Steam', $content, '2005_v1,2005_v2', 'productoffers.twig'],
];
