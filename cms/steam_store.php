<?php
/**
 * Buying on the website (2009+ themes): cart, checkout, Steam Wallet.
 *
 * What a purchase leaves in the emulator's database is what its own Steam3
 * purchase handler leaves (utilities/database/purchase_db.py): one
 * steam3_transactions_record per package with its address and card or PayPal
 * record, and on completion a steam3_license_record, or for a gift a pass in
 * GuestPasses_Registry. Clients get the licenses at their next logon; for one
 * that is on, the row in web_purchases tells the emulator to send them now
 * (steam3/Managers/web_purchases.py), which also adds the guest passes that
 * come with a package.
 *
 * Amounts are US cents throughout.
 */
require_once __DIR__ . '/steam_users.php';
require_once __DIR__ . '/store_archive.php';

const STEAM_CART_COOKIE = 'shoppingCartGID';

// EPaymentMethod / ECreditCardType of the emulator (steam3/Types/steam_types.py)
const STEAM_PAY_NONE   = 0;
const STEAM_PAY_CARD   = 2;
const STEAM_PAY_PAYPAL = 4;
const STEAM_PAY_WALLET = 128;
const STEAM_WALLET_AMOUNTS = [500, 1000, 2500, 5000, 10000];

/** key => [name, ECreditCardType, number pattern, digits of the security code] */
const STEAM_CARDS = [
    'visa'       => ['Visa', 1, '/^4(\d{12}|\d{15})$/', 3],
    'mastercard' => ['MasterCard', 2, '/^(5[1-5]\d{14}|2(22[1-9]|2[3-9]\d|[3-6]\d\d|7[01]\d|720)\d{12})$/', 3],
    'americanexpress' => ['American Express', 3, '/^3[47]\d{13}$/', 4],
    'discover'   => ['Discover', 4, '/^(6011\d{12}|65\d{14}|64[4-9]\d{13})$/', 3],
    'jcb'        => ['JCB', 6, '/^35(2[89]|[3-8]\d)\d{12}$/', 3],
];

/** A message for the buyer. */
class SteamStoreError extends RuntimeException
{
}

function steam_store_schema(): array
{
    return [
        'store_carts' => "CREATE TABLE IF NOT EXISTS store_carts (
            gid BIGINT UNSIGNED PRIMARY KEY,
            token_hash CHAR(64) NOT NULL,
            updated DATETIME NOT NULL,
            KEY idx_updated (updated)
        )",
        'store_cart_items' => "CREATE TABLE IF NOT EXISTS store_cart_items (
            gid INT AUTO_INCREMENT PRIMARY KEY,
            cart_gid BIGINT UNSIGNED NOT NULL,
            subid INT NOT NULL DEFAULT 0,
            wallet_cents INT NOT NULL DEFAULT 0,
            KEY idx_cart (cart_gid)
        )",
        // one checkout; subid 0 in the items is money for the Steam Wallet
        'store_orders' => "CREATE TABLE IF NOT EXISTS store_orders (
            id INT AUTO_INCREMENT PRIMARY KEY,
            cart_gid BIGINT UNSIGNED NOT NULL,
            account_id INT NOT NULL,
            status VARCHAR(12) NOT NULL DEFAULT 'pending',
            payment_method INT NOT NULL DEFAULT 0,
            payment_label VARCHAR(64) NOT NULL DEFAULT '',
            paypal_token VARCHAR(20) NOT NULL DEFAULT '',
            is_gift TINYINT(1) NOT NULL DEFAULT 0,
            gift_email VARCHAR(255) NOT NULL DEFAULT '',
            gift_name VARCHAR(255) NOT NULL DEFAULT '',
            bill_name VARCHAR(255) NOT NULL DEFAULT '',
            bill_address1 VARCHAR(255) NOT NULL DEFAULT '',
            bill_address2 VARCHAR(255) NOT NULL DEFAULT '',
            bill_city VARCHAR(255) NOT NULL DEFAULT '',
            bill_state VARCHAR(64) NOT NULL DEFAULT '',
            bill_postcode VARCHAR(25) NOT NULL DEFAULT '',
            bill_country CHAR(2) NOT NULL DEFAULT '',
            bill_phone VARCHAR(64) NOT NULL DEFAULT '',
            created DATETIME NOT NULL,
            completed DATETIME NULL,
            KEY idx_account (account_id, status), KEY idx_token (paypal_token)
        )",
        'store_order_items' => "CREATE TABLE IF NOT EXISTS store_order_items (
            id INT AUTO_INCREMENT PRIMARY KEY,
            order_id INT NOT NULL,
            subid INT NOT NULL DEFAULT 0,
            title VARCHAR(255) NOT NULL DEFAULT '',
            base INT NOT NULL DEFAULT 0,
            discount INT NOT NULL DEFAULT 0,
            tax INT NOT NULL DEFAULT 0,
            transaction_id BIGINT NULL,
            KEY idx_order (order_id), KEY idx_transaction (transaction_id)
        )",
        'store_wallet_codes' => "CREATE TABLE IF NOT EXISTS store_wallet_codes (
            id INT AUTO_INCREMENT PRIMARY KEY,
            code CHAR(17) NOT NULL,
            amount INT NOT NULL,
            created DATETIME NOT NULL,
            redeemed_by INT NULL,
            redeemed DATETIME NULL,
            UNIQUE KEY uq_code (code)
        )",
    ];
}

function steam_store_ensure_schema(): void
{
    static $done = false;
    if ($done) {
        return;
    }
    steam_users_ensure_schema();
    foreach (steam_store_schema() as $table => $ddl) {
        cms_ensure_table($table, $ddl);
    }
    // read by the emulator, so it lives in the emulator's database (its model creates it too)
    cms_ensure_table('stmserver_web_purchases', 'CREATE TABLE IF NOT EXISTS stmserver.web_purchases (
        UniqueID INT AUTO_INCREMENT PRIMARY KEY,
        AccountID INT NOT NULL,
        TransactionID BIGINT NULL,
        DateAdded DATETIME NULL,
        Processed INT NOT NULL DEFAULT 0
    )');
    $done = true;
}

function steam_money(int $cents): string
{
    return ($cents < 0 ? '-' : '') . '$' . number_format(abs($cents) / 100, 2);
}

// ------------------------------------------------------------------- packages

/** The package in the emulator's content database on the date of the blob it runs, or null. */
function steam_cddb_package(int $subid): ?array
{
    $date = DateTime::createFromFormat('!m/d/Y', trim((string)cms_get_setting('CDRDATE', '')));
    try {
        // without a blob date: the newest version of the package
        $st = cms_get_db()->prepare('SELECT sub_name, sub_cost, is_disabled FROM contentdescriptiondb.subscriptions FOR SYSTEM_TIME '
            . ($date ? "AS OF TIMESTAMP'" . $date->format('Y-m-d') . " 23:59:59' WHERE sub_id = ?" : 'ALL WHERE sub_id = ? ORDER BY ROW_START DESC LIMIT 1'));
        $st->execute([$subid]);
        return $st->fetch(PDO::FETCH_ASSOC) ?: null;
    } catch (PDOException $e) {
        error_log('steam_cddb_package: ' . $e->getMessage());
        return null;
    }
}

/**
 * A package as the store sells it: ['subid','title','base','discount','price','capsule_url','link'].
 * Only packages of the running blob can be bought: the emulator shows clients no others.
 */
function steam_store_package(int $subid): ?array
{
    static $cache = [];
    if (array_key_exists($subid, $cache)) {
        return $cache[$subid];
    }
    $cddb = $subid > 0 ? steam_cddb_package($subid) : null;
    if (!$cddb || !empty($cddb['is_disabled'])) {
        return $cache[$subid] = null;
    }
    $sub = cms_store_sub($subid);
    $cost = max(0, (int)$cddb['sub_cost']);
    $base = $cost;
    $price = $cost;
    // the price on the product page, when it is in dollars; captures in other currencies use the blob's price
    if ($sub && in_array($sub['currency'], ['', 'USD'], true) && $sub['price_value'] !== null
        && !preg_match('/€|£|eur|gbp|руб|pуб/iu', $sub['price_display'] . $sub['cost_to_you'])) {
        $base = (int)round(100 * $sub['price_value']);
        $pay = cms_sa_money($sub['cost_to_you']);
        $price = $pay !== null && $pay * 100 < $base ? (int)round($pay * 100) : $base;
    }
    $capsule = $sub['capsule_url'] ?? null;
    foreach ($sub['items'] ?? [] as $item) {
        $capsule = $capsule ?: $item['capsule_url'];
    }
    return $cache[$subid] = [
        'subid' => $subid,
        'title' => preg_replace('/^(Buy|Pre-Purchase) /', '', (string)($sub['title'] ?? '')) ?: (string)$cddb['sub_name'],
        'base' => $base,
        'discount' => $base - $price,
        'price' => $price,
        'capsule_url' => $capsule,
        'platforms' => $sub['platforms'] ?? ['win'],
        'link' => $sub ? 'index.php?area=package&SubId=' . $subid : '',
    ];
}

function steam_owned_packages(int $accountId): array
{
    $db = cms_get_db();
    $st = $db->prepare('SELECT PackageID FROM ' . steam_t('steam3_license_record') . ' WHERE AccountID = ?
        UNION SELECT SubscriptionID FROM ' . steam_t('accountsubscriptionsrecord') . ' WHERE UserRegistry_UniqueID = ?');
    $st->execute([$accountId, $accountId]);
    return array_map('intval', $st->fetchAll(PDO::FETCH_COLUMN));
}

// ----------------------------------------------------------------------- cart

/** Id of the visitor's cart, or null. The cookie holds "<gid>|<secret>". */
function steam_cart_gid(bool $create = false): ?string
{
    static $gid = null;
    if ($gid !== null) {
        return $gid;
    }
    [$id, $secret] = explode('|', (string)($_COOKIE[STEAM_CART_COOKIE] ?? '') . '|');
    if (ctype_digit($id) && $secret !== '') {
        steam_store_ensure_schema();
        $st = cms_get_db()->prepare('SELECT gid FROM store_carts WHERE gid = ? AND token_hash = ?');
        $st->execute([$id, hash('sha256', $secret)]);
        if ($st->fetchColumn()) {
            return $gid = $id;
        }
    }
    if (!$create) {
        return null;
    }
    steam_store_ensure_schema();
    $db = cms_get_db();
    $db->exec('DELETE c, i FROM store_carts c LEFT JOIN store_cart_items i ON i.cart_gid = c.gid WHERE c.updated < NOW() - INTERVAL 30 DAY');
    $gid = (string)random_int(1000000000000000000, 8999999999999999999);
    $secret = bin2hex(random_bytes(16));
    $db->prepare('INSERT INTO store_carts VALUES (?, ?, NOW())')->execute([$gid, hash('sha256', $secret)]);
    steam_set_cookie(STEAM_CART_COOKIE, "$gid|$secret", time() + 30 * 86400);
    return $gid;
}

/** The cart: items (with 'gid'), subtotal, whether it is money for the wallet. */
function steam_cart(): array
{
    $cart = ['gid' => steam_cart_gid(), 'items' => [], 'total' => 0, 'wallet' => false];
    if ($cart['gid'] === null) {
        return $cart;
    }
    $st = cms_get_db()->prepare('SELECT gid, subid, wallet_cents FROM store_cart_items WHERE cart_gid = ? ORDER BY gid');
    $st->execute([$cart['gid']]);
    foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $row) {
        $amount = (int)$row['wallet_cents'];
        $item = $amount ? ['subid' => 0, 'title' => 'Steam Wallet Funds', 'base' => $amount, 'discount' => 0, 'price' => $amount, 'capsule_url' => null, 'platforms' => [], 'link' => '']
            : steam_store_package((int)$row['subid']);
        if ($item) {
            $cart['items'][] = $item + ['gid' => (int)$row['gid']];
            $cart['total'] += $item['price'];
            $cart['wallet'] = $cart['wallet'] || $amount;
        }
    }
    return $cart;
}

/** Number of items for the header, without loading them. */
function steam_cart_count(): int
{
    $gid = steam_cart_gid();
    if ($gid === null) {
        return 0;
    }
    $st = cms_get_db()->prepare('SELECT COUNT(*) FROM store_cart_items WHERE cart_gid = ?');
    $st->execute([$gid]);
    return (int)$st->fetchColumn();
}

/** Returns a message when the package could not be added, else ''. */
function steam_cart_add(int $subid): string
{
    $package = steam_store_package($subid);
    if (!$package) {
        return 'That item is not available for purchase.';
    }
    $cart = steam_cart();
    if (in_array($subid, array_column($cart['items'], 'subid'), true)) {
        return $package['title'] . ' is already in your cart.';
    }
    $gid = steam_cart_gid(true);
    $db = cms_get_db();
    // money for the wallet is bought by itself
    $db->prepare('DELETE FROM store_cart_items WHERE cart_gid = ? AND wallet_cents > 0')->execute([$gid]);
    $db->prepare('INSERT INTO store_cart_items (cart_gid, subid) VALUES (?, ?)')->execute([$gid, $subid]);
    $db->prepare('UPDATE store_carts SET updated = NOW() WHERE gid = ?')->execute([$gid]);
    return '';
}

/** Put money for the wallet in the cart, in place of what is there. */
function steam_cart_add_funds(int $cents): void
{
    if (!in_array($cents, STEAM_WALLET_AMOUNTS, true)) {
        throw new SteamStoreError('Please choose one of the listed amounts.');
    }
    $gid = steam_cart_gid(true);
    cms_get_db()->prepare('DELETE FROM store_cart_items WHERE cart_gid = ?')->execute([$gid]);
    cms_get_db()->prepare('INSERT INTO store_cart_items (cart_gid, wallet_cents) VALUES (?, ?)')->execute([$gid, $cents]);
}

function steam_cart_remove(int $itemGid): void
{
    $gid = steam_cart_gid();
    if ($gid !== null) {
        cms_get_db()->prepare('DELETE FROM store_cart_items WHERE cart_gid = ? AND gid = ?')->execute([$gid, $itemGid]);
    }
}

// --------------------------------------------------------------------- wallet

function steam_wallet_balance(int $accountId): int
{
    $st = cms_get_db()->prepare('SELECT balance FROM ' . steam_t('Account_Wallet') . ' WHERE accountID = ?');
    $st->execute([$accountId]);
    return (int)$st->fetchColumn();
}

/** Change a wallet, inside the caller's transaction (the emulator's cmdb.adjust_wallet()). */
function steam_wallet_adjust(int $accountId, int $cents, string $reason): void
{
    $db = cms_get_db();
    $wallet = steam_t('Account_Wallet');
    $st = $db->prepare("SELECT balance, currency FROM $wallet WHERE accountID = ? FOR UPDATE");
    $st->execute([$accountId]);
    $row = $st->fetch(PDO::FETCH_ASSOC);
    $balance = (int)($row['balance'] ?? 0) + $cents;
    if ($balance < 0) {
        throw new SteamStoreError('Your Steam Wallet balance is too low to cover this transaction!');
    }
    if ($row && (int)$row['currency'] !== 1) {
        throw new SteamStoreError('Your Steam Wallet uses a different currency than this store.');
    }
    $db->prepare($row ? "UPDATE $wallet SET balance = ?, last_modified = NOW() WHERE accountID = ?" : "INSERT INTO $wallet (balance, accountID, currency, last_modified) VALUES (?, ?, 1, NOW())")
        ->execute([$balance, $accountId]);
    $db->prepare('INSERT INTO ' . steam_t('Account_Wallet_Transactions') . ' (accountID, amount, balance_after, currency, reason, timestamp) VALUES (?, ?, ?, 1, ?, NOW())')
        ->execute([$accountId, $cents, $balance, mb_substr($reason, 0, 128)]);
}

/** New wallet code: XXXXX-XXXXX-XXXXX. */
function steam_wallet_code_new(int $cents): string
{
    steam_store_ensure_schema();
    $code = '';
    for ($i = 0; $i < 15; $i++) {
        $code .= ($i && $i % 5 === 0 ? '-' : '') . '23456789ABCDEFGHJKLMNPQRTVWXYZ'[random_int(0, 29)];
    }
    cms_get_db()->prepare('INSERT INTO store_wallet_codes (code, amount, created) VALUES (?, ?, NOW())')->execute([$code, $cents]);
    return $code;
}

/** Amount of an unused code, or null. */
function steam_wallet_code_amount(string $code, bool $lock = false): ?int
{
    steam_store_ensure_schema();
    $st = cms_get_db()->prepare('SELECT amount FROM store_wallet_codes WHERE code = ? AND redeemed_by IS NULL' . ($lock ? ' FOR UPDATE' : ''));
    $st->execute([strtoupper(trim($code))]);
    $amount = $st->fetchColumn();
    return $amount === false ? null : (int)$amount;
}

function steam_wallet_redeem(int $accountId, string $code): int
{
    $db = cms_get_db();
    $db->beginTransaction();
    try {
        $amount = steam_wallet_code_amount($code, true);
        if ($amount === null) {
            throw new SteamStoreError('The code you have entered is not valid or has already been used.');
        }
        $db->prepare('UPDATE store_wallet_codes SET redeemed_by = ?, redeemed = NOW() WHERE code = ?')->execute([$accountId, strtoupper(trim($code))]);
        steam_wallet_adjust($accountId, $amount, 'Steam Wallet Code');
        steam_notify_emulator($accountId, null);
        $db->commit();
        return $amount;
    } catch (Throwable $e) {
        $db->rollBack();
        throw $e;
    }
}

// ------------------------------------------------------------------- checkout

/** Luhn check digit. */
function steam_luhn(string $number): bool
{
    $sum = 0;
    foreach (array_reverse(str_split($number)) as $i => $digit) {
        $digit = (int)$digit * ($i % 2 ? 2 : 1);
        $sum += $digit > 9 ? $digit - 9 : $digit;
    }
    return $sum % 10 === 0;
}

/** Today of the store: the blob's date, so that cards of the era are not expired. */
function steam_store_today(): DateTime
{
    return DateTime::createFromFormat('!m/d/Y', trim((string)cms_get_setting('CDRDATE', ''))) ?: new DateTime('today');
}

/** Sales tax of an address, in percent (the emulator's get_tax_rate_for_address()). */
function steam_tax_rate(string $country, string $state): float
{
    $us = strtoupper($country) === 'US';
    $st = cms_get_db()->prepare('SELECT tax_rate FROM ' . steam_t($us ? 'state_sales_tax' : 'country_tax') . ' WHERE ' . ($us ? 'state' : 'country') . ' = ?');
    $st->execute([strtoupper($us ? $state : $country)]);
    return (float)$st->fetchColumn();
}

function steam_countries(): array
{
    return cms_get_db()->query('SELECT iso2, name FROM ' . steam_t('countries') . " WHERE iso2 <> '' ORDER BY name")->fetchAll(PDO::FETCH_KEY_PAIR);
}

function steam_us_states(): array
{
    return cms_get_db()->query('SELECT iso2, name FROM ' . steam_t('states') . " WHERE country_code = 'US' AND iso2 REGEXP '^[A-Z]{2}$' ORDER BY name")->fetchAll(PDO::FETCH_KEY_PAIR);
}

/** Check the payment form. Returns [billing fields, card fields or null]; throws with the message for the buyer. */
function steam_check_payment(array $form, int $method): array
{
    $get = static fn(string $k, int $max = 255): string => mb_substr(trim(is_string($form[$k] ?? null) ? $form[$k] : ''), 0, $max);
    $errors = [];
    $card = null;
    if ($method === STEAM_PAY_CARD) {
        [$name, $type, $pattern, $codeLength] = STEAM_CARDS[$get('payment_method')] ?? ['', 0, '/^$/', 3];
        $number = preg_replace('/[\s-]/', '', $get('card_number'));
        if (!preg_match($pattern, $number) || !steam_luhn($number)) {
            $errors[] = "Please enter a valid $name card number.";
        }
        $year = (int)$get('expiration_year');
        $month = (int)$get('expiration_month');
        if (!checkdate($month, 1, $year) || new DateTime("last day of $year-" . sprintf('%02d', $month)) < steam_store_today()) {
            $errors[] = 'Please enter an expiration date that has not passed.';
        }
        if (!preg_match('/^\d{' . $codeLength . '}$/', $get('security_code'))) {
            $errors[] = "Please enter the $codeLength-digit security code of your card.";
        }
        $card = ['name' => $name, 'type' => $type, 'last4' => substr($number, -4), 'digits' => strlen($number), 'year' => $year, 'month' => $month];
    }
    $country = strtoupper($get('billing_country', 2));
    $bill = [
        'name' => trim($get('first_name', 120) . ' ' . $get('last_name', 120)),
        'address1' => $get('billing_address'), 'address2' => $get('billing_address_two'), 'city' => $get('billing_city'),
        'state' => $country === 'US' ? strtoupper($get('billing_state_select', 2)) : $get('billing_state_text', 64),
        'postcode' => $get('billing_postal_code', 25), 'country' => $country, 'phone' => $get('billing_phone', 64),
    ];
    if (!isset(steam_countries()[$country])) {
        $errors[] = 'Please select your country.';
    }
    if ($country === 'US' && !isset(steam_us_states()[$bill['state']])) {
        $errors[] = 'Please select your state.';
    }
    if ($method === STEAM_PAY_CARD) {
        foreach (['first_name' => 'first name', 'last_name' => 'last name', 'billing_address' => 'billing address', 'billing_city' => 'city',
            'billing_postal_code' => 'zip or postal code', 'billing_phone' => 'phone number'] as $field => $label) {
            if ($get($field) === '') {
                $errors[] = "Please enter your $label.";
            }
        }
    }
    if ($errors) {
        throw new SteamStoreError(implode('<br>', array_slice($errors, 0, 4)));
    }
    return [$bill, $card];
}

/** 64-bit transaction id in Valve's GlobalID format. Box 510 is the website; the emulator's is "cmboxid" (1). */
function steam_global_id(): int
{
    $seconds = time() + (int)date('Z') - gmmktime(0, 0, 0, 1, 1, 2005);
    return (510 << 54) | (random_int(0, 15) << 50) | (($seconds & 0x3FFFFFFF) << 20) | random_int(0, 0xFFFFF);
}

/** Tell the emulator about a change to an account (license list, wallet, gift). */
function steam_notify_emulator(int $accountId, ?int $transactionId): void
{
    cms_get_db()->prepare('INSERT INTO ' . steam_t('web_purchases') . ' (AccountID, TransactionID, DateAdded) VALUES (?, ?, NOW())')->execute([$accountId, $transactionId]);
}

/**
 * Start buying what is in the cart. Returns the order id.
 * $gift: null, or ['email', 'name', 'message', 'sentiment', 'signature'].
 */
function steam_order_create(array $user, array $form, ?array $gift): int
{
    steam_store_ensure_schema();
    $cart = steam_cart();
    if (!$cart['items']) {
        throw new SteamStoreError('Your shopping cart is empty.');
    }
    if ($gift !== null) {
        if ($cart['wallet']) {
            throw new SteamStoreError('Steam Wallet funds cannot be bought as a gift.');
        }
        if (!filter_var($gift['email'], FILTER_VALIDATE_EMAIL) || $gift['name'] === '') {
            throw new SteamStoreError('Please enter the name and a valid email address of the person the gift is for.');
        }
        if (strcasecmp($gift['email'], (string)$user['email']) === 0) {
            throw new SteamStoreError('You cannot send a gift to yourself.');
        }
    } else {
        $owned = steam_owned_packages((int)$user['id']);
        foreach ($cart['items'] as $item) {
            if ($item['subid'] && in_array($item['subid'], $owned, true)) {
                throw new SteamStoreError(htmlspecialchars($item['title']) . ' is already in your Steam account. Remove it from your cart, or buy it as a gift.');
            }
        }
    }

    $choice = is_string($form['payment_method'] ?? null) ? $form['payment_method'] : '';
    $method = $cart['total'] === 0 ? STEAM_PAY_NONE : (isset(STEAM_CARDS[$choice]) ? STEAM_PAY_CARD
        : (['paypal' => STEAM_PAY_PAYPAL, 'steamaccount' => STEAM_PAY_WALLET][$choice] ?? -1));
    if ($method === -1 || ($method === STEAM_PAY_WALLET && ($cart['wallet'] || !steam_wallet_enabled()))) {
        throw new SteamStoreError('Please select a payment method.');
    }
    [$bill, $card] = steam_check_payment($form, $method);
    // no sales tax on money for the wallet: it is due when that is spent
    $rate = $cart['wallet'] ? 0.0 : steam_tax_rate($bill['country'], $bill['state']);

    if ($method === STEAM_PAY_WALLET) {
        $due = array_sum(array_map(static fn($i) => $i['price'] + (int)round($i['price'] * $rate / 100), $cart['items']));
        if (steam_wallet_balance((int)$user['id']) < $due) {
            throw new SteamStoreError('Your Steam Wallet balance is too low to cover this transaction! Please select another payment method.');
        }
    }

    $db = cms_get_db();
    $me = (int)$user['id'];
    $db->beginTransaction();
    try {
        steam_orders_cancel_pending($me);
        $label = $card ? $card['name'] . ' ending in ' . $card['last4'] : [STEAM_PAY_PAYPAL => 'PayPal', STEAM_PAY_WALLET => 'My Steam Wallet', STEAM_PAY_NONE => 'None'][$method];
        $token = '';
        if ($method === STEAM_PAY_PAYPAL) {
            $token = 'EC-';
            for ($i = 0; $i < 17; $i++) { $token .= 'ABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789'[random_int(0, 35)]; }
        }
        $db->prepare('INSERT INTO store_orders (cart_gid, account_id, payment_method, payment_label, paypal_token, is_gift, gift_email, gift_name,
                bill_name, bill_address1, bill_address2, bill_city, bill_state, bill_postcode, bill_country, bill_phone, created)
            VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,NOW())')->execute([$cart['gid'], $me, $method, $label, $token, (int)($gift !== null), $gift['email'] ?? '', $gift['name'] ?? '',
            $bill['name'], $bill['address1'], $bill['address2'], $bill['city'], $bill['state'], $bill['postcode'], $bill['country'], $bill['phone']]);
        $order = (int)$db->lastInsertId();

        // address and payment records of the emulator
        $db->prepare('INSERT INTO ' . steam_t('steam3_transaction_address_record') . ' (AccountID, Name, Address1, Address2, City, PostCode, State, CountryCode, Phone) VALUES (?,?,?,?,?,?,?,?,?)')
            ->execute([$me, $bill['name'], $bill['address1'], $bill['address2'], $bill['city'], $bill['postcode'], $bill['state'], $bill['country'], $bill['phone']]);
        $address = (int)$db->lastInsertId();
        $payment = 0;
        if ($card) {
            // Only the last four digits are kept, and no security code: receipts
            // need no more, and somebody may type in a real card after all.
            $db->prepare('INSERT INTO ' . steam_t('steam3_cc_record') . ' (AccountID, CardType, CardNumber, CardHolderName, CardExpYear, CardExpMonth, CardCVV2, DateAdded) VALUES (?,?,?,?,?,?,0,NOW())')
                ->execute([$me, $card['type'], str_repeat('*', $card['digits'] - 4) . $card['last4'], $bill['name'], $card['year'], $card['month']]);
            $payment = (int)$db->lastInsertId();
        } elseif ($token !== '') {
            $db->prepare('INSERT INTO ' . steam_t('external_purchase_record') . ' (AccountID, PackageID, TransactionType, TransactionData, DateAdded) VALUES (?,?,?,?,NOW())')
                ->execute([$me, $cart['items'][0]['subid'], STEAM_PAY_PAYPAL, $token]);
            $payment = (int)$db->lastInsertId();
        }

        foreach ($cart['items'] as $item) {
            $tax = (int)round($item['price'] * $rate / 100);
            $transaction = null;
            if ($item['subid']) {
                $transaction = steam_global_id();
                $db->prepare('INSERT INTO ' . steam_t('steam3_transactions_record') . " (UniqueID, AccountID, PaymentType, PaymentEntryID, PackageID,
                        GifterAccountID, GifteeEmail, GifteeAccountID, GiftMessage, GifteeName, Sentiment, Signature,
                        AddressEntryID, TransactionDate, BaseCostInCents, DiscountsInCents, TaxCostInCents, ShippingCostInCents, PassInformation)
                    VALUES (?,?,?,?,?, ?,?,?,?,?,?,?, ?,NOW(),?,?,?,0,'\"{}\"')")->execute([$transaction, $me, $method, $payment, $item['subid'],
                    $gift ? $me : null, $gift['email'] ?? null, $gift ? '0' : null, $gift['message'] ?? null, $gift['name'] ?? null, $gift['sentiment'] ?? null, $gift['signature'] ?? null,
                    $address, $item['base'], $item['discount'], $tax]);
            }
            $db->prepare('INSERT INTO store_order_items (order_id, subid, title, base, discount, tax, transaction_id) VALUES (?,?,?,?,?,?,?)')
                ->execute([$order, $item['subid'], mb_substr($item['title'], 0, 255), $item['base'], $item['discount'], $tax, $transaction]);
        }
        $db->commit();
        return $order;
    } catch (Throwable $e) {
        $db->rollBack();
        throw $e;
    }
}

/** An order the account did not finish is cancelled when it starts another. */
function steam_orders_cancel_pending(int $accountId): void
{
    $db = cms_get_db();
    $st = $db->prepare("SELECT id FROM store_orders WHERE account_id = ? AND status = 'pending' FOR UPDATE");
    $st->execute([$accountId]);
    foreach ($st->fetchAll(PDO::FETCH_COLUMN) as $id) {
        steam_order_close((int)$id, 'cancelled');
    }
}

function steam_order_close(int $id, string $status): void
{
    $db = cms_get_db();
    $db->prepare('UPDATE ' . steam_t('steam3_transactions_record') . ' t JOIN store_order_items i ON i.transaction_id = t.UniqueID
        SET t.DateCancelled = NOW() WHERE i.order_id = ? AND t.DateCompleted IS NULL AND t.DateCancelled IS NULL')->execute([$id]);
    $db->prepare("UPDATE store_orders SET status = ? WHERE id = ? AND status = 'pending'")->execute([$status, $id]);
}

/** An order of this account with its items and totals, or null. */
function steam_order(int $id, int $accountId): ?array
{
    steam_store_ensure_schema();
    $db = cms_get_db();
    $st = $db->prepare('SELECT * FROM store_orders WHERE id = ? AND account_id = ?');
    $st->execute([$id, $accountId]);
    $order = $st->fetch(PDO::FETCH_ASSOC);
    if (!$order) {
        return null;
    }
    $st = $db->prepare('SELECT * FROM store_order_items WHERE order_id = ? ORDER BY id');
    $st->execute([$id]);
    $order['items'] = $st->fetchAll(PDO::FETCH_ASSOC);
    $order['subtotal'] = $order['tax'] = 0;
    foreach ($order['items'] as $item) {
        $order['subtotal'] += $item['base'] - $item['discount'];
        $order['tax'] += $item['tax'];
    }
    $order['total'] = $order['subtotal'] + $order['tax'];
    $order['wallet'] = (int)($order['items'][0]['subid'] ?? 1) === 0;
    $order['code'] = (string)($order['items'][0]['transaction_id'] ?? '') ?: sprintf('W%010d', $id);
    return $order;
}

/** Take the payment and hand over the goods. Everything or nothing. */
function steam_order_complete(int $id, array $user): array
{
    $db = cms_get_db();
    $me = (int)$user['id'];
    $db->beginTransaction();
    try {
        $st = $db->prepare('SELECT status FROM store_orders WHERE id = ? AND account_id = ? FOR UPDATE');
        $st->execute([$id, $me]);
        $status = $st->fetchColumn();
        $order = steam_order($id, $me);
        if ($status === 'completed') {          // sent twice
            $db->commit();
            return $order;
        }
        if ($status !== 'pending' || !$order) {
            throw new SteamStoreError('This transaction has been cancelled. Please start again from your shopping cart.');
        }
        if ((int)$order['payment_method'] === STEAM_PAY_PAYPAL) {
            $st = $db->prepare('SELECT DateApproved, DateCancelled FROM ' . steam_t('external_purchase_record') . ' WHERE TransactionData = ? AND AccountID = ? FOR UPDATE');
            $st->execute([$order['paypal_token'], $me]);
            $paypal = $st->fetch(PDO::FETCH_ASSOC);
            if (!$paypal || !$paypal['DateApproved'] || $paypal['DateCancelled']) {
                throw new SteamStoreError('PayPal has not approved this payment.');
            }
            $txn = '';
            for ($i = 0; $i < 17; $i++) { $txn .= 'ABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789'[random_int(0, 35)]; }
            $db->prepare('UPDATE ' . steam_t('external_purchase_record') . ' SET PayPalTxnID = COALESCE(PayPalTxnID, ?) WHERE TransactionData = ? AND AccountID = ?')
                ->execute([$txn, $order['paypal_token'], $me]);
        }
        $owned = $order['is_gift'] ? [] : steam_owned_packages($me);
        foreach ($order['items'] as $item) {
            if ($item['subid'] && in_array((int)$item['subid'], $owned, true)) {
                throw new SteamStoreError(htmlspecialchars($item['title']) . ' is already in your Steam account.');
            }
        }
        if ((int)$order['payment_method'] === STEAM_PAY_WALLET) {
            steam_wallet_adjust($me, -$order['total'], 'Purchase: ' . implode(', ', array_column($order['items'], 'title')));
        }

        foreach ($order['items'] as $item) {
            if (!$item['subid']) {
                steam_wallet_adjust($me, (int)$item['base'], 'Added funds (' . $order['payment_label'] . ')');
                steam_notify_emulator($me, null);
                continue;
            }
            $license = $order['is_gift'] ? null : steam_grant_license($me, $order, $item);
            if ($order['is_gift']) {
                steam_grant_gift($user, $item);
            }
            // acknowledged: the site shows the receipt, the client need not
            $db->prepare('UPDATE ' . steam_t('steam3_transactions_record') . ' SET DateCompleted = NOW(), DateAcknowledged = NOW(), LicenseEntryID = ? WHERE UniqueID = ?')
                ->execute([$license, $item['transaction_id']]);
            steam_notify_emulator($me, (int)$item['transaction_id']);
        }
        $db->prepare("UPDATE store_orders SET status = 'completed', completed = NOW() WHERE id = ?")->execute([$id]);
        $db->prepare('DELETE FROM store_cart_items WHERE cart_gid = ?')->execute([$order['cart_gid']]);
        $db->commit();
        return $order;
    } catch (Throwable $e) {
        $db->rollBack();
        throw $e;
    }
}

function steam_grant_license(int $accountId, array $order, array $item): int
{
    $db = cms_get_db();
    $db->prepare('INSERT INTO ' . steam_t('steam3_license_record') . ' (AccountID, PackageID, DateAdded, LicenseType, LicenseFlags, PaymentType, PurchaseCountryCode,
            TimeLimit, MinutesUsed, TimeNextProcess, ChangeNumber, OwnerAccountID, MasterPackageID)
        VALUES (?, ?, NOW(), 1, 0, ?, ?, 0, 0, 0, 0, ?, ?)')->execute([$accountId, $item['subid'], $order['payment_method'], $order['bill_country'], $accountId, $item['subid']]);
    return (int)$db->lastInsertId();
}

/** The gift pass of the recipient (purchase_db._create_gift_pass()); redeeming it in the client gives the license. */
function steam_grant_gift(array $buyer, array $item): void
{
    $db = cms_get_db();
    $st = $db->prepare('SELECT GifteeEmail, GiftMessage, Sentiment, Signature FROM ' . steam_t('steam3_transactions_record') . ' WHERE UniqueID = ?');
    $st->execute([$item['transaction_id']]);
    $gift = $st->fetch(PDO::FETCH_ASSOC);
    $st = $db->prepare('SELECT UniqueID FROM ' . steam_t('userregistry') . ' WHERE AccountEmailAddress = ? ORDER BY email_verified DESC, UniqueID LIMIT 1');
    $st->execute([$gift['GifteeEmail']]);
    $recipient = (int)$st->fetchColumn() ?: null;
    $db->prepare('INSERT INTO ' . steam_t('GuestPasses_Registry') . " (PackageID, SourcePackageID, TimeCreated, TimeSent, TimeAcked, TimeRedeemed, Sent, Acked, Redeemed,
            RecipientAddress, RecipientAccountID, SenderAddress, SenderName, PassTimeLimit, PassTimeLimitUnit, AppIDOwnedRequirement, SenderAccountID,
            PassType, State, GiftMessage, Signature, Sentiment)
        VALUES (?, ?, NOW(), UNIX_TIMESTAMP(), 0, 0, 1, 0, 0, ?, ?, ?, ?, 0, 'Day', 0, ?, 1, 1, ?, ?, ?)")->execute([$item['subid'], $item['subid'],
        $gift['GifteeEmail'], $recipient, $buyer['email'], $buyer['name'], $buyer['id'],
        $gift['GiftMessage'] ?: null, $gift['Signature'] ?: null, $gift['Sentiment'] ?: null]);
    $pass = (int)$db->lastInsertId();       // before steam_t(), whose lookup resets it
    $db->prepare('INSERT INTO ' . steam_t('TransactionGuestPasses') . ' (transaction_id, guest_pass_id) VALUES (?, ?)')->execute([$item['transaction_id'], $pass]);
}

// --------------------------------------------------------------- account page

/** What the account holds, newest first: [title, how it was acquired]. */
function steam_account_licenses(int $accountId): array
{
    $st = cms_get_db()->prepare('SELECT PackageID AS subid, PaymentType AS payment, DateAdded AS added FROM ' . steam_t('steam3_license_record') . ' WHERE AccountID = ?
        UNION ALL SELECT s.SubscriptionID, -1, STR_TO_DATE(s.SubscribedDate, \'%m/%d/%Y %H:%i:%s\') FROM ' . steam_t('accountsubscriptionsrecord') . ' s
        WHERE s.UserRegistry_UniqueID = ? AND s.SubscriptionID > 0 ORDER BY added DESC');
    $st->execute([$accountId, $accountId]);
    $how = [0 => 'Complimentary', 1 => 'Retail', 8 => 'Gift/Guest Pass', 16 => 'Hardware Promotion'];
    return array_map(static fn($r) => [
        'title' => steam_package_title((int)$r['subid']),
        'method' => $how[(int)$r['payment']] ?? 'Steam Store',
    ], $st->fetchAll(PDO::FETCH_ASSOC));
}

function steam_package_title(int $subid): string
{
    require_once __DIR__ . '/paypal.php';
    return preg_replace('/^(Buy|Pre-Purchase) /', '', cms_paypal_package_name($subid));
}

/** Purchases on the site and in the client, and money put in the wallet, newest first. */
function steam_account_transactions(int $accountId): array
{
    steam_store_ensure_schema();
    $db = cms_get_db();
    $rows = [];
    $st = $db->prepare("SELECT id FROM store_orders WHERE account_id = ? AND status = 'completed' ORDER BY completed DESC");
    $st->execute([$accountId]);
    foreach ($st->fetchAll(PDO::FETCH_COLUMN) as $id) {
        $o = steam_order((int)$id, $accountId);
        $rows[] = ['time' => $o['completed'], 'total' => $o['total'], 'event' => $o['is_gift'] ? 'Gift Purchase' : 'Purchase',
            'title' => implode(', ', array_column($o['items'], 'title')), 'note' => $o['is_gift'] ? 'Gift sent to ' . $o['gift_name'] : ''];
    }
    $st = $db->prepare('SELECT t.PackageID, t.DateCompleted, t.BaseCostInCents - t.DiscountsInCents + t.TaxCostInCents + COALESCE(t.ShippingCostInCents, 0) AS total, t.GifterAccountID
        FROM ' . steam_t('steam3_transactions_record') . ' t LEFT JOIN store_order_items i ON i.transaction_id = t.UniqueID
        WHERE t.AccountID = ? AND t.DateCompleted IS NOT NULL AND i.id IS NULL');
    $st->execute([$accountId]);
    foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $t) {
        $rows[] = ['time' => $t['DateCompleted'], 'total' => (int)$t['total'], 'event' => $t['GifterAccountID'] ? 'Gift Purchase' : 'Purchase',
            'title' => steam_package_title((int)$t['PackageID']), 'note' => ''];
    }
    $st = $db->prepare('SELECT amount, redeemed FROM store_wallet_codes WHERE redeemed_by = ?');
    $st->execute([$accountId]);
    foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $c) {
        $rows[] = ['time' => $c['redeemed'], 'total' => (int)$c['amount'], 'event' => 'Wallet Credit', 'title' => 'Steam Wallet Code', 'note' => ''];
    }
    usort($rows, static fn($a, $b) => strcmp((string)$b['time'], (string)$a['time']));
    return $rows;
}
