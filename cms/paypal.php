<?php
/**
 * PayPal Express Checkout, shared with the emulator (STMServer).
 *
 * The flow, as Steam ran it 2007-2012:
 *   1. The client sends ClientInitPurchase with payment method PayPal. The
 *      emulator creates the transaction (stmserver.steam3_transactions_record)
 *      and a checkout record (stmserver.external_purchase_record, TransactionType
 *      4) holding a new "EC-..." token, and returns the token to the client.
 *   2. SteamUI opens .../webscr?cmd=_express-checkout&token=<token> (neutered
 *      from www.paypal.com to this site). paypal_webscr.php looks the checkout
 *      up by the token and lets the buyer approve or cancel it; that is
 *      recorded here (PayerID + DateApproved, or DateCancelled).
 *   3. The buyer is sent to the era's PayPal return page (paypal.php), which
 *      hands control back to the client, and the client sends
 *      ClientCompletePurchase. The emulator only charges an approved
 *      checkout, and then stores PayPal's transaction id (PayPalTxnID).
 */

/** PayPal payment method (EPaymentMethod.PayPal). */
const CMS_PAYPAL_METHOD = 4;

/** Whether $token looks like a checkout token ("EC-" + 17 characters). */
function cms_paypal_valid_token(string $token): bool
{
    return (bool)preg_match('/^EC-[A-Z0-9]{17}$/', $token);
}

/**
 * The checkout and its transaction for a token, or null when there is none
 * (or the emulator database is not reachable). Amounts are in cents.
 */
function cms_paypal_checkout(string $token): ?array
{
    if (!cms_paypal_valid_token($token)) {
        return null;
    }
    if ($web = cms_paypal_web_checkout($token)) {
        return $web;
    }
    try {
        $st = cms_get_db()->prepare(
            'SELECT e.UniqueID AS entry_id, e.TransactionData AS token, e.PayerID AS payer_id,
                    e.PayPalTxnID AS paypal_txn_id, e.DateApproved AS date_approved,
                    e.DateCancelled AS date_cancelled,
                    CAST(t.UniqueID AS CHAR) AS transid, t.AccountID AS account_id,
                    t.PackageID AS package_id, t.BaseCostInCents AS base, t.DiscountsInCents AS discount,
                    t.TaxCostInCents AS tax, t.ShippingCostInCents AS shipping,
                    t.DateCompleted AS date_completed, t.DateCancelled AS transaction_cancelled,
                    t.GifteeName AS giftee_name, t.GifteeEmail AS giftee_email,
                    u.UniqueUserName AS account_name
               FROM stmserver.external_purchase_record e
               JOIN stmserver.steam3_transactions_record t
                 ON t.PaymentEntryID = e.UniqueID AND t.PaymentType = e.TransactionType
               LEFT JOIN stmserver.userregistry u ON u.UniqueID = t.AccountID
              WHERE e.TransactionData = ? AND e.TransactionType = ?
              ORDER BY t.TransactionDate DESC LIMIT 1');
        $st->execute([$token, CMS_PAYPAL_METHOD]);
        $row = $st->fetch(PDO::FETCH_ASSOC);
    } catch (Throwable $e) {
        return null;
    }
    if (!$row) {
        return null;
    }
    foreach (['base', 'discount', 'tax', 'shipping'] as $k) {
        $row[$k] = (int)$row[$k];
    }
    $row['total'] = max(0, $row['base'] - $row['discount'] + $row['tax'] + $row['shipping']);
    $row['package_name'] = cms_paypal_package_name((int)$row['package_id']);
    $row['state'] = $row['date_completed'] ? 'completed'
        : (($row['date_cancelled'] || $row['transaction_cancelled']) ? 'cancelled'
        : ($row['date_approved'] ? 'approved' : 'pending'));
    return $row;
}

/**
 * A checkout of the website's own store (cms/steam_store.php): it may hold
 * several packages, or money for the Steam Wallet, under one token.
 */
function cms_paypal_web_checkout(string $token): ?array
{
    try {
        $st = cms_get_db()->prepare(
            'SELECT o.id AS order_id, o.status, e.UniqueID AS entry_id, e.TransactionData AS token, e.PayerID AS payer_id,
                    e.PayPalTxnID AS paypal_txn_id, e.DateApproved AS date_approved, e.DateCancelled AS date_cancelled,
                    o.account_id, MAX(i.subid) AS package_id, SUM(i.base) AS base, SUM(i.discount) AS discount, SUM(i.tax) AS tax,
                    GROUP_CONCAT(i.title ORDER BY i.id SEPARATOR \', \') AS package_name,
                    COALESCE(CAST(MIN(i.transaction_id) AS CHAR), CONCAT(\'W\', o.id)) AS transid,
                    o.gift_name AS giftee_name, o.gift_email AS giftee_email, u.UniqueUserName AS account_name
               FROM store_orders o
               JOIN store_order_items i ON i.order_id = o.id
               JOIN stmserver.external_purchase_record e ON e.TransactionData = o.paypal_token AND e.AccountID = o.account_id
               LEFT JOIN stmserver.userregistry u ON u.UniqueID = o.account_id
              WHERE o.paypal_token = ? GROUP BY o.id');
        $st->execute([$token]);
        $row = $st->fetch(PDO::FETCH_ASSOC);
    } catch (Throwable $e) {
        return null;    // no website store on this installation
    }
    if (!$row) {
        return null;
    }
    foreach (['base', 'discount', 'tax'] as $k) {
        $row[$k] = (int)$row[$k];
    }
    $row['shipping'] = 0;
    $row['total'] = max(0, $row['base'] - $row['discount'] + $row['tax']);
    $row['web'] = true;
    $row['state'] = $row['status'] === 'completed' ? 'completed'
        : (($row['date_cancelled'] || $row['status'] === 'cancelled') ? 'cancelled' : ($row['date_approved'] ? 'approved' : 'pending'));
    return $row;
}

/**
 * Name of a package: the archived store's, else the emulator CDR's (whose
 * newest rows sit outside MariaDB's "current" window, so read the newest
 * version of any), else "Package <id>".
 */
function cms_paypal_package_name(int $subid): string
{
    require_once __DIR__ . '/store_archive.php';
    $sub = $subid > 0 ? cms_store_sub($subid) : null;
    if (!empty($sub['title'])) {
        return (string)$sub['title'];
    }
    try {
        $st = cms_get_db()->prepare('SELECT sub_name FROM contentdescriptiondb.subscriptions
            FOR SYSTEM_TIME ALL WHERE sub_id = ? ORDER BY ROW_START DESC LIMIT 1');
        $st->execute([$subid]);
        $name = (string)($st->fetchColumn() ?: '');
    } catch (Throwable $e) {
        $name = '';
    }
    return $name !== '' ? $name : 'Package ' . $subid;
}

/**
 * Record the buyer's decision on a pending checkout. Approving gives the
 * buyer a PayPal payer id (13 characters). Returns false when the checkout
 * was already decided or completed.
 */
function cms_paypal_decide(array $checkout, bool $approve): bool
{
    if ($checkout['state'] !== 'pending') {
        return false;
    }
    $db = cms_get_db();
    if ($approve) {
        $payer = '';
        for ($i = 0; $i < 13; $i++) {
            $payer .= '0123456789ABCDEFGHIJKLMNOPQRSTUVWXYZ'[random_int(0, 35)];
        }
        $st = $db->prepare('UPDATE stmserver.external_purchase_record
            SET PayerID = ?, DateApproved = NOW()
            WHERE UniqueID = ? AND DateApproved IS NULL AND DateCancelled IS NULL');
        $st->execute([$payer, $checkout['entry_id']]);
    } else {
        $st = $db->prepare('UPDATE stmserver.external_purchase_record
            SET DateCancelled = NOW()
            WHERE UniqueID = ? AND DateApproved IS NULL AND DateCancelled IS NULL');
        $st->execute([$checkout['entry_id']]);
    }
    return $st->rowCount() > 0;
}

/**
 * The era's PayPal return address (Steam3 BSPayPal*ReturnURL / CancelURL),
 * with the query PayPal appended (token, and PayerID on success):
 *   to 2008    success.html | cancel.html
 *   2009-2012  paypal/success/ | paypal/cancel/
 *   2013+      paypal/success/<transid>/ | paypal/cancel/<transid>/
 */
function cms_paypal_return_url(array $checkout, bool $success, ?string $theme = null): string
{
    $status = $success ? 'success' : 'cancel';
    if (!empty($checkout['web'])) {      // bought on the website: back to its checkout
        return rtrim(cms_base_url(), '/') . '/checkout/?' . http_build_query(['paypal' => $checkout['token'], 'status' => $status]);
    }
    $rank   = cms_theme_era_rank($theme ?? cms_get_current_theme()) ?? 20040;
    if ($rank < 20090) {
        $path = "$status.html";
    } elseif ($rank < 20130) {
        $path = "paypal/$status/";
    } else {
        $path = "paypal/$status/" . $checkout['transid'] . '/';
    }
    $query = ['token' => $checkout['token']];
    if ($success && !empty($checkout['payer_id'])) {
        $query['PayerID'] = $checkout['payer_id'];
    }
    return rtrim(cms_base_url(), '/') . '/' . $path . '?' . http_build_query($query);
}

// ============================================================================ real PayPal (optional)
//
// With cms/paypal_config.php enabled, paypal_webscr.php sends the buyer to
// PayPal instead of showing the emulated page: it creates a PayPal order
// (Orders API v2) for the transaction's amounts, and when PayPal sends the
// buyer back it captures the payment and records the checkout as approved,
// with PayPal's payer id and capture id (as PayPalTxnID; the emulator keeps
// an id that is already set). The emulator needs no PayPal credentials.

/** The PayPal API settings, or null when real PayPal is off. */
function cms_paypal_live_config(): ?array
{
    static $cfg = false;
    if ($cfg === false) {
        $file = __DIR__ . '/paypal_config.php';
        $cfg = is_file($file) ? (include $file) : null;
        if (!is_array($cfg) || empty($cfg['enabled']) || empty($cfg['client_id']) || empty($cfg['client_secret'])) {
            $cfg = null;
        }
    }
    return $cfg;
}

/** PayPal REST call; returns [http status, decoded body]. */
function cms_paypal_api(string $method, string $path, ?array $body = null): array
{
    $cfg  = cms_paypal_live_config();
    $base = ($cfg['mode'] ?? 'sandbox') === 'live' ? 'https://api-m.paypal.com' : 'https://api-m.sandbox.paypal.com';

    static $access = null;
    if ($access === null) {
        $ch = curl_init("$base/v1/oauth2/token");
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => 'grant_type=client_credentials',
            CURLOPT_USERPWD => $cfg['client_id'] . ':' . $cfg['client_secret'],
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 30,
        ]);
        $res = json_decode((string)curl_exec($ch), true);
        curl_close($ch);
        $access = (string)($res['access_token'] ?? '');
        if ($access === '') {
            throw new RuntimeException('PayPal authentication failed: ' . ($res['error_description'] ?? 'no response'));
        }
    }
    $ch = curl_init($base . $path);
    curl_setopt_array($ch, [
        CURLOPT_CUSTOMREQUEST => $method,
        CURLOPT_HTTPHEADER => ['Content-Type: application/json', 'Authorization: Bearer ' . $access],
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 30,
    ]);
    if ($body !== null || $method === 'POST') {
        curl_setopt($ch, CURLOPT_POSTFIELDS, $body !== null ? json_encode($body) : '');
    }
    $raw    = curl_exec($ch);
    $status = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    if ($raw === false) {
        throw new RuntimeException('PayPal request failed');
    }
    return [$status, json_decode((string)$raw, true) ?: []];
}

/** Cents as a PayPal amount string ("12.34"). */
function cms_paypal_amount(int $cents): string
{
    return number_format($cents / 100, 2, '.', '');
}

/**
 * Create a PayPal order for a pending checkout and return the address to
 * send the buyer to. PayPal returns the buyer to $returnUrl / $cancelUrl
 * with &token=<order id>&PayerID=<payer> appended.
 */
function cms_paypal_live_create_order(array $checkout, string $returnUrl, string $cancelUrl): string
{
    $cfg = cms_paypal_live_config();
    $cur = (string)($cfg['currency'] ?? 'USD');
    $amount = ['currency_code' => $cur, 'value' => cms_paypal_amount($checkout['total']), 'breakdown' => [
        'item_total' => ['currency_code' => $cur, 'value' => cms_paypal_amount($checkout['base'])],
        'tax_total'  => ['currency_code' => $cur, 'value' => cms_paypal_amount($checkout['tax'])],
        'shipping'   => ['currency_code' => $cur, 'value' => cms_paypal_amount($checkout['shipping'])],
        'discount'   => ['currency_code' => $cur, 'value' => cms_paypal_amount($checkout['discount'])],
    ]];
    [$status, $order] = cms_paypal_api('POST', '/v2/checkout/orders', [
        'intent' => 'CAPTURE',
        'purchase_units' => [[
            'reference_id' => (string)$checkout['transid'],
            'custom_id'    => $checkout['token'],
            'invoice_id'   => 'steam-' . $checkout['transid'],
            'description'  => mb_substr($checkout['package_name'], 0, 127),
            'amount'       => $amount,
            'items' => [[
                'name' => mb_substr($checkout['package_name'], 0, 127),
                'quantity' => '1',
                'category' => 'DIGITAL_GOODS',
                'unit_amount' => ['currency_code' => $cur, 'value' => cms_paypal_amount($checkout['base'])],
            ]],
        ]],
        'application_context' => [
            'brand_name' => (string)($cfg['brand_name'] ?? 'Steam'),
            'shipping_preference' => $checkout['shipping'] > 0 ? 'GET_FROM_FILE' : 'NO_SHIPPING',
            'user_action' => 'PAY_NOW',
            'return_url' => $returnUrl,
            'cancel_url' => $cancelUrl,
        ],
    ]);
    foreach ($order['links'] ?? [] as $link) {
        if (($link['rel'] ?? '') === 'approve' || ($link['rel'] ?? '') === 'payer-action') {
            return (string)$link['href'];
        }
    }
    throw new RuntimeException("PayPal did not create the order (HTTP $status): " . ($order['message'] ?? ''));
}

/**
 * Capture the order the buyer approved on PayPal and record the checkout as
 * approved. The order must be the one created for this checkout (custom_id)
 * and for its amount. Returns false when it is not, or was not paid.
 */
function cms_paypal_live_capture(array $checkout, string $orderId): bool
{
    if ($checkout['state'] !== 'pending' || !preg_match('/^[A-Z0-9]{1,36}$/', $orderId)) {
        return false;
    }
    [, $order] = cms_paypal_api('GET', '/v2/checkout/orders/' . $orderId);
    $unit = $order['purchase_units'][0] ?? [];
    if (($unit['custom_id'] ?? '') !== $checkout['token']
        || ($unit['amount']['value'] ?? '') !== cms_paypal_amount($checkout['total'])) {
        return false;
    }
    if (($order['status'] ?? '') !== 'COMPLETED') {
        [, $order] = cms_paypal_api('POST', '/v2/checkout/orders/' . $orderId . '/capture', null);
    }
    $capture = $order['purchase_units'][0]['payments']['captures'][0] ?? [];
    if (($order['status'] ?? '') !== 'COMPLETED' || ($capture['status'] ?? '') !== 'COMPLETED') {
        return false;
    }
    $st = cms_get_db()->prepare('UPDATE stmserver.external_purchase_record
        SET PayerID = ?, PayPalTxnID = ?, DateApproved = NOW()
        WHERE UniqueID = ? AND DateApproved IS NULL AND DateCancelled IS NULL');
    $st->execute([
        substr((string)($order['payer']['payer_id'] ?? ''), 0, 13),
        substr((string)($capture['id'] ?? ''), 0, 17),
        $checkout['entry_id'],
    ]);
    return $st->rowCount() > 0;
}

/** Cents as "$12.34". */
function cms_paypal_money(int $cents): string
{
    return ($cents < 0 ? '-' : '') . '$' . number_format(abs($cents) / 100, 2);
}
