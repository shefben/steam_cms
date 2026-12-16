<?php
/**
 * Screenshot popup for the 2006-2009 storefronts.
 *
 * Two modes, matching the archived store.steampowered.com pages:
 *   ?appid=N                -> /screenshot/app/N/   (thumbnail gallery)
 *   ?appid=N&id=XXXXXXXXXX  -> /screenshot/view/ID/ (single image + prev/next)
 *
 * ?size=1024 (default) or ?size=800 picks the popup geometry and the widest
 * full-size variant that fits.
 */
require_once __DIR__.'/../cms/template_engine.php';
require_once __DIR__.'/../cms/db.php';

$db      = cms_get_db();
$appid   = (int)($_GET['appid'] ?? 0);
$imageid = preg_replace('/[^A-Za-z0-9_.-]/', '', (string)($_GET['id'] ?? ''));
$size    = ($_GET['size'] ?? '1024') === '800' ? '800' : '1024';

$canvas_w = $size === '800' ? 800 : 1024;
$canvas_h = $size === '800' ? 600 : 768;

$base  = rtrim(cms_base_url(), '/');
$icons = $base . '/images/icons/';

require_once __DIR__ . '/../cms/store_archive.php';
$app = $appid > 0 ? cms_store_app($appid) : null;

$title = $app['title'] ?? 'Missing Screenshot';
// same archived order the product page uses
$shots = $app ? $app['screenshots'] : [];

// Locate the requested screenshot so prev/next can walk the same ordering the
// gallery and the product page use.
$index = -1;
if ($imageid !== '') {
    foreach ($shots as $i => $shot) {
        if ($shot['id'] === $imageid) {
            $index = $i;
            break;
        }
    }
}

$gallery_url = $base . '/storefront/images.php?appid=' . $appid . '&amp;size=' . $size;
$view_url = function (int $i) use ($base, $appid, $shots, $size): string {
    return $base . '/storefront/images.php?appid=' . $appid
        . '&amp;id=' . rawurlencode($shots[$i]['id']) . '&amp;size=' . $size;
};

$h = fn($v) => htmlspecialchars((string)$v, ENT_QUOTES);

// The archived gallery wraps its 110px cells (cellspacing 4) inside the
// 1024/800px canvas; one endless row made the page thousands of pixels wide.
$per_row = max(1, intdiv($canvas_w - 4, 114));

/**
 * Full-size image for the viewer, scaled to fit the canvas. cms_app_gfx_full_url()
 * only returns variants no wider than the canvas, so 2012+ apps (600x338 and
 * 1920x1080 only) showed a small 600px image; prefer the smallest variant
 * that fills the canvas and scale it down with width/height attributes.
 *
 * @return array{0:string,1:?int,2:?int} url, display width, display height
 */
$fit_full = function (array $shot) use ($canvas_w, $canvas_h, $size): array {
    $best = null;
    foreach ($shot['full'] ?? [] as $url) {
        if (!preg_match('/\.(\d+)x(\d+)\.[a-z]+$/i', (string)$url, $m)) {
            continue;
        }
        $w = (int)$m[1];
        $hh = (int)$m[2];
        $fills = $w >= $canvas_w || $hh >= $canvas_h;
        $rank = [$fills ? 0 : 1, $fills ? $w : -$w];
        if ($best === null || $rank < $best[3]) {
            $best = [(string)$url, $w, $hh, $rank];
        }
    }
    if ($best === null) {
        return [cms_app_gfx_full_url($shot, $size), null, null];
    }
    [$url, $w, $hh] = $best;
    $scale = min(1, $canvas_w / $w, $canvas_h / $hh);
    return [$url, (int)round($w * $scale), (int)round($hh * $scale)];
};

header('Content-Type: text/html; charset=UTF-8');
?><!DOCTYPE html PUBLIC "-//W3C//DTD HTML 4.01 Transitional//EN">
<html>
<head>
<meta http-equiv="Content-Type" content="text/html; charset=UTF-8">
<title><?php echo $h($title); ?></title>
<link href="<?php echo $h($base); ?>/storefront/styles_screenshots.css" rel="stylesheet" type="text/css">
</head>
<body bgcolor="#424242">
<?php if ($index >= 0): ?>
<div class="imgArea" title="<?php echo $h($title); ?>">
<table width="<?php echo $canvas_w; ?>" height="<?php echo $canvas_h; ?>" border="0" cellspacing="0" cellpadding="0">
  <tr>
    <td align="center" valign="middle" bgcolor="#000000" onclick="window.open('<?php echo $gallery_url; ?>', '_self' );">
		<div class="imgBG" onclick="window.open('<?php echo $gallery_url; ?>', '_self' );">
			<?php [$full_src, $full_w, $full_h] = $fit_full($shots[$index]); ?>
			<img src="<?php echo $h($full_src); ?>"<?php if ($full_w): ?> width="<?php echo $full_w; ?>" height="<?php echo $full_h; ?>"<?php endif; ?> style="max-width: <?php echo $canvas_w; ?>px; max-height: <?php echo $canvas_h; ?>px;" alt="<?php echo $h($title); ?>">
		</div>
	</td>
  </tr>
</table>
</div>

<div id="Comment" class="Comment"></div>

<table width="100%" cellpadding="0" cellspacing="0">
<tr>
	<td align="left" height="35" width="20%"><span class="btn_ssNav">
	<?php if ($index > 0): ?>
	<a href="<?php echo $view_url($index - 1); ?>">
		<img src="<?php echo $h($icons); ?>ico_ss_prev.gif" border="0" align="absmiddle">&nbsp;&nbsp;previous	</a>
	<?php else: ?>
	<a style="color: #626262;">
		<img src="<?php echo $h($icons); ?>ico_ss_prev.gif" border="0" align="absmiddle">&nbsp;&nbsp;previous	</a>
	<?php endif; ?>
	</span></td>
	<td width="30%" height="35" align="right" valign="middle"><span class="gameTitle"><?php echo $h($title); ?></span>&nbsp;&nbsp;<br><span class="imageCount">(Showing<!-- results --> <?php echo $index + 1; ?> of <?php echo count($shots); ?>)</span>&nbsp;&nbsp;</td>
	<td align="left" height="35" width="30%"><span class="btn_ssNav"><a href="<?php echo $gallery_url; ?>"><img src="<?php echo $h($icons); ?>ico_ss_thumbs.gif" border="0" align="absmiddle">&nbsp;</a></span></td>
	<td align="right" height="35" width="20%"><span class="btn_ssNav">
	<?php if ($index < count($shots) - 1): ?>
	<a href="<?php echo $view_url($index + 1); ?>">
		<img src="<?php echo $h($icons); ?>ico_ss_next.gif" border="0" align="absmiddle">&nbsp;&nbsp;next	</a>
	<?php else: ?>
	<a style="color: #626262;">
		<img src="<?php echo $h($icons); ?>ico_ss_next.gif" border="0" align="absmiddle">&nbsp;&nbsp;next	</a>
	<?php endif; ?>
	</span></td>
</tr>
</table>
<?php else: ?>
<table width="<?php echo $canvas_w; ?>" height="<?php echo $canvas_h; ?>" border="0" cellspacing="0" cellpadding="0">
  <tr>
    <td align="center" valign="top" bgcolor="#000000">

		<table border="0" cellspacing="4" cellpadding="0" align="center">
		<tr>
<?php foreach ($shots as $i => $shot): ?>
<?php if ($i > 0 && $i % $per_row === 0): ?>
		</tr>
		<tr>
<?php endif; ?>
			<td width="110" height="110" align="center" valign="middle" style="cursor: pointer;" onmouseover="this.style.background='#323232';" onmouseout="this.style.background=''" onclick="location.href='<?php echo $view_url($i); ?>';">
				<img src="<?php echo $h($shot['thumb']); ?>" border="0" style="max-width: 110px; max-height: 110px;" alt="<?php echo $h($title); ?>">
			</td>
<?php endforeach; ?>
<?php if (!$shots): ?>
			<td align="center" valign="middle"><span class="gameTitle">No screenshots available.</span></td>
<?php endif; ?>
		</tr>
		</table>
	</td>
  </tr>
</table>

<table width="100%" cellpadding="0" cellspacing="0">
<tr>
	<td height="35" align="left" valign="middle"><span class="gameTitle">&nbsp;&nbsp;<?php echo $h($title); ?></span></td>
	<td align="right" height="35" width="20%" valign="middle"><span class="btn_ssNav"><a href="#" onclick="window.close(); return false;">close&nbsp;<img src="<?php echo $h($icons); ?>ico_ss_close.gif" border="0" align="absmiddle"></a></span></td>
</tr>
</table>
<?php endif; ?>
</body>
</html>
