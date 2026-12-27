<?php
/**
 * PayPal return pages the Steam client's checkout window lands on after the
 * PayPal leg of a purchase.
 *
 * Steam3 server config (BSPayPalStoreReturnURL / BSPayPalStoreCancelURL,
 * and the 2008 BSPayPalReturnURL / BSPayPalCancelURL defaults) pointed
 * PayPal back to these addresses; all are routed here by
 * cms/update_htaccess.php:
 *   2007-2008  https://paypal.steampowered.com/success.html | cancel.html
 *   2009-2012  https://store.steampowered.com/paypal/success/ | cancel/
 *   2013+      https://store.steampowered.com/paypal/success/<transid>/
 *
 * The page hands control back to the client: the store's checkout popup is
 * told through window.opener.OnPayPalSuccess(), and the client's own browser
 * through steam://checkout_return/paypal_<status>[/<transid>].
 * The 2013+ page (with a transaction id) is the store-v5 "external landing"
 * page; the older one is the plain green page.
 *
 * Sources: archived_steampowered/2007-2012_paypal_succcess.html and
 * archived_steampowered/paypal_sucess_transid_transaction_complete.html.
 */
require_once __DIR__ . '/cms/template_engine.php';

$status  = strtolower((string)($_GET['status'] ?? 'success')) === 'cancel' ? 'cancel' : 'success';
$transid = preg_replace('/[^0-9]/', '', (string)($_GET['transid'] ?? $_GET['transid_q'] ?? ''));
$era     = $transid !== '' ? '2013' : '2007';

if ($transid !== '') {
    header('Cache-Control: no-store, private');     // one buyer's payment
}
$return = 'steam://checkout_return/paypal_' . $status . ($transid !== '' ? '/' . $transid : '');

cms_render_template(cms_theme_layout("paypal_return_$era.twig"), [
    'status'     => $status,
    'transid'    => $transid,
    'return_url' => $return,
    'page_title' => $era === '2013'
        ? ($status === 'success' ? 'Success' : 'Cancelled')
        : 'Paypal - ' . ($status === 'success' ? 'Success' : 'Cancel'),
]);
