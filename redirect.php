<?php
/**
 * index.php?area=redirect&id=<banner>&app=N | &preload=N | &media=N
 *
 * Click-through links of the 2006-2011 storefront banners and capsules; the
 * id named the banner for Valve's click counting. Send the visitor where the
 * banner pointed: the game page (app, preload), the media page (media), or
 * the store front page.
 *
 * redirect/?ackguestpass=<hex> | ?ackgiftpass=<hex> is the Steam3 servers'
 * guest pass acknowledgement address (@sGuestPassAckURL): a page that hands
 * the pass id back to the client (themes/_shared/layouts/guestpass_ack.twig).
 */
require_once __DIR__ . '/cms/bootstrap.php';

foreach (['ackguestpass' => false, 'ackgiftpass' => true] as $param => $gift) {
    if (isset($_GET[$param])) {
        require_once __DIR__ . '/cms/template_engine.php';
        $pass = preg_replace('/[^0-9A-Fa-f]/', '', (string)$_GET[$param]);
        cms_render_template(cms_theme_layout('guestpass_ack.twig'), [
            'gift'    => $gift,
            'ack_url' => 'steam://ackMessage/ackGuestPass/' . $pass,
        ]);
        exit;
    }
}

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
