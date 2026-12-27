<?php
/**
 * Emulated PayPal Express Checkout page:
 *   paypal/webscr?cmd=_express-checkout&token=EC-...   (and webscr?...)
 *
 * The neutered SteamUI opens this instead of www.paypal.com/cgi-bin/webscr
 * after ClientInitPurchase with PayPal. The token is the one the emulator
 * stored with the transaction; the buyer approves or cancels the payment
 * here and is sent on to the era's PayPal return page (paypal.php). See
 * cms/paypal.php for the whole flow.
 *
 * This is a stand-in for PayPal, not a copy of it: it asks for no PayPal
 * login or payment details.
 *
 * With real PayPal enabled (cms/paypal_config.php, see the .sample file) the
 * buyer is sent to PayPal instead, and PayPal sends them back here
 * (cmd=_return / _cancel), where the payment is captured.
 */
require_once __DIR__ . '/cms/template_engine.php';
require_once __DIR__ . '/cms/paypal.php';

header('Cache-Control: no-store, private');     // one buyer's payment
$cmd = (string)($_GET['cmd'] ?? '');

// Real PayPal (cms/paypal_config.php): PayPal sends the buyer back here as
// ?cmd=_return|_cancel&ec=<checkout token>&token=<PayPal order id>.
if (cms_paypal_live_config() && in_array($cmd, ['_return', '_cancel'], true)) {
    $checkout = cms_paypal_checkout(strtoupper((string)($_GET['ec'] ?? '')));
    $paid = false;
    $error = null;
    if ($checkout && $cmd === '_return') {
        try {
            $paid = cms_paypal_live_capture($checkout, (string)($_GET['token'] ?? ''));
        } catch (Throwable $e) {
            error_log('PayPal capture: ' . $e->getMessage());
        }
        $error = $paid ? null : 'PayPal did not complete this payment.';
    } elseif ($checkout) {
        cms_paypal_decide($checkout, false);
    }
    $checkout = $checkout ? (cms_paypal_checkout($checkout['token']) ?? $checkout) : null;
    if ($checkout && $checkout['state'] !== 'pending') {
        header('Location: ' . cms_paypal_return_url($checkout, $checkout['state'] !== 'cancelled'), true, 303);
        exit;
    }
    $token = $checkout['token'] ?? '';
} else {
    $token    = strtoupper(trim((string)($_POST['token'] ?? $_GET['token'] ?? '')));
    $checkout = cms_paypal_checkout($token);
    $error    = null;
}

// Real PayPal: send a pending checkout on to PayPal.
if ($checkout && $checkout['state'] === 'pending' && cms_paypal_live_config() && $cmd === '_express-checkout') {
    $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $self   = $scheme . '://' . $_SERVER['HTTP_HOST'] . rtrim(cms_base_url(), '/') . '/paypal/webscr';
    try {
        header('Location: ' . cms_paypal_live_create_order($checkout,
            $self . '?cmd=_return&ec=' . rawurlencode($checkout['token']),
            $self . '?cmd=_cancel&ec=' . rawurlencode($checkout['token'])), true, 302);
        exit;
    } catch (Throwable $e) {
        error_log('PayPal order: ' . $e->getMessage());
        $error = 'PayPal is not available right now. Please try again later.';
    }
}

if ($checkout && $_SERVER['REQUEST_METHOD'] === 'POST' && !cms_paypal_live_config()) {
    $approve = ($_POST['action'] ?? '') === 'pay';
    cms_paypal_decide($checkout, $approve);
    $checkout = cms_paypal_checkout($token) ?? $checkout;
    if ($checkout['state'] === 'approved' || $checkout['state'] === 'cancelled') {
        header('Location: ' . cms_paypal_return_url($checkout, $checkout['state'] === 'approved'), true, 303);
        exit;
    }
}

if (!$checkout) {
    http_response_code(404);
}

$money = static fn(int $c): string => cms_paypal_money($c);
cms_render_template(cms_theme_layout('paypal_checkout.twig'), [
    'page_title'  => 'PayPal Express Checkout',
    'token'       => $token,
    'checkout'    => $checkout,
    'lines'       => $checkout ? array_values(array_filter([
        ['label' => $checkout['package_name'], 'amount' => $money($checkout['base'])],
        $checkout['discount'] ? ['label' => 'Discount', 'amount' => $money(-$checkout['discount'])] : null,
        $checkout['tax'] ? ['label' => 'Tax', 'amount' => $money($checkout['tax'])] : null,
        $checkout['shipping'] ? ['label' => 'Shipping', 'amount' => $money($checkout['shipping'])] : null,
    ])) : [],
    'total'       => $checkout ? $money($checkout['total']) : '',
    'action_url'  => rtrim(cms_base_url(), '/') . '/paypal/webscr',
    'live'        => cms_paypal_live_config() !== null,
    'error'       => $error,
    'retry_url'   => rtrim(cms_base_url(), '/') . '/paypal/webscr?cmd=_express-checkout&token=' . rawurlencode($token),
    'return_url'  => $checkout && $checkout['state'] !== 'pending'
        ? cms_paypal_return_url($checkout, $checkout['state'] !== 'cancelled') : null,
]);
