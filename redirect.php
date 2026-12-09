<?php
/**
 * index.php?area=redirect&id=<banner>&app=N | &preload=N | &media=N
 *
 * Click-through links of the 2006-2011 storefront banners and capsules; the
 * id named the banner for Valve's click counting. Send the visitor where the
 * banner pointed: the game page (app, preload), the media page (media), or
 * the store front page.
 */
require_once __DIR__ . '/cms/bootstrap.php';

$num = fn(string $k) => (int)preg_replace('/[^0-9].*$/', '', (string)($_GET[$k] ?? ''));
if (($app = $num('app')) > 0 || ($app = $num('preload')) > 0) {
    $target = 'index.php?area=game&AppId=' . $app;
} elseif (($media = $num('media')) > 0) {
    $target = 'index.php?area=media&id=' . $media;
} else {
    $target = 'index.php?area=store';
}
header('Location: ' . cms_root_path() . '/' . $target, true, 302);
exit;
