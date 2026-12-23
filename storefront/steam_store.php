<?php
/**
 * The signed-in part of the 2009+ store, at its original addresses:
 *
 *   cart/                                     shopping cart
 *   login/  login/getrsakey/  login/dologin/  sign in          logout/
 *   join/   join/<verifycaptcha|refreshcaptcha|checkavail|checkemailavail|createaccount>/
 *   checkout/?purchasetype=self|gift          payment, review, receipt
 *   checkout/<inittransaction|finalizetransaction>/
 *   account/                                  licenses and transactions
 *   account/<redeemwalletcode|validatewalletcode|confirmredeemwalletcode>/
 *   steamaccount/addfunds  steamaccount/addfundssubmit
 *   public/captcha.php
 *
 * .htaccess sends them here as ?path=...; index.php?area=cart etc. do too.
 * The work is done by cms/steam_users.php and cms/steam_store.php.
 */
require_once __DIR__ . '/../cms/template_engine.php';
require_once __DIR__ . '/../cms/steam_store.php';

$path = strtolower(trim((string)($_GET['path'] ?? $area ?? ''), '/'));
$theme = cms_get_current_theme();
$base = rtrim(cms_base_url(), '/');
if (!steam_store_enabled($theme) || (!steam_wallet_enabled($theme) && preg_match('~^steamaccount|walletcode~', $path))) {
    http_response_code(404);
    require __DIR__ . '/../error.php';
    exit;
}
header('Cache-Control: no-store, private');
steam_store_ensure_schema();

$post = ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
// The cookies are SameSite=Lax; this also stops other sites where a browser ignores that.
$origin = (string)($_SERVER['HTTP_ORIGIN'] ?? '');
if ($post && $origin !== '' && strcasecmp((string)preg_replace('~^https?://~', '', $origin), (string)($_SERVER['HTTP_HOST'] ?? '')) !== 0) {
    http_response_code(403);
    exit('Request from another site.');
}
$in = static fn(string $k): string => is_string($_REQUEST[$k] ?? null) ? trim($_REQUEST[$k]) : '';
$json = static function (array $data): never {
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data);
    exit;
};
$go = static function (string $to) use ($base): never {
    header('Location: ' . $base . '/' . $to, true, 303);
    exit;
};
/** Only addresses of this site; "//host" and the like go to the store. */
$local = static fn(string $url): string => preg_match('~^(?![a-z]+:)(?!/)[A-Za-z0-9_./?=&%-]*$~i', $url) ? $url : '';
$user = steam_user();
$needUser = static function () use (&$user, $path, $go): void {
    if (!$user) {
        $query = isset($_GET['purchasetype']) ? '?purchasetype=' . ($_GET['purchasetype'] === 'gift' ? 'gift' : 'self') : '';
        $go('login/?redir=' . rawurlencode($path . '/' . $query));
    }
};

$page = static function (string $template, string $title, array $vars = []) use ($theme, $base, &$user): never {
    // not cms_render_template(): it may cache what it renders, and these pages are personal
    $v4 = (cms_theme_era_rank($theme) ?? 0) < 20100;
    $rank = cms_theme_era_rank($theme) ?? 0;
    $dir = CMS_ROOT . "/themes/$theme/storefront/layout";
    cms_set_current_theme($theme);
    $vars += [
        'BASE' => $base, 'v4' => $v4, 'wallet_on' => steam_wallet_enabled($theme), 'user' => $user, 'page_title' => $title,
        'era' => $rank >= 20120 ? 2012 : ($rank >= 20110 ? 2011 : 2010),
        'THEME_URL' => "$base/themes/$theme/storefront", 'theme_subdir' => 'storefront', 'store_page' => $template,
        'recommended' => steam_store_recommended(),
    ];
    $vars['body'] = cms_twig_env(__DIR__ . '/steam')->render("$template.twig", $vars);
    $html = cms_twig_env($dir)->render('steam_store.twig', $vars);
    header('Content-Type: text/html; charset=utf-8');
    echo cms_finalize_public_html(cms_process_all_assets($html, $vars, $theme, $base), $theme);
    exit;
};

/** The first capsules of the store's home page that can be bought, for the "Recommended" box of the cart. */
function steam_store_recommended(): array
{
    $out = [];
    try {
        foreach (cms_sa_rows('SELECT DISTINCT appid FROM storefront_tab_games ORDER BY ord LIMIT 12') as $row) {
            $app = cms_store_app((int)$row['appid']);
            if ($app && count($out) < 3 && ($img = cms_app_capsule_url((int)$row['appid']))) {
                $out[] = ['appid' => (int)$row['appid'], 'title' => $app['title'], 'price' => $app['price_display'] ?? '', 'img' => $img];
            }
        }
    } catch (Throwable $e) {
        error_log('recommended: ' . $e->getMessage());
    }
    return $out;
}

try {
    switch ($path) {
        // ------------------------------------------------------------- cart
        case 'cart':
            $message = '';
            if ($post) {
                if ($in('action') === 'add_to_cart') {
                    $ids = $_POST['subid'] ?? [];
                    foreach (array_slice(is_array($ids) ? $ids : [$ids], 0, 50) as $id) {
                        $message = steam_cart_add((int)$id) ?: $message;
                    }
                    $message = $message ?: 'Your item has been added!';
                } elseif ($in('action') === 'remove_line_item') {
                    steam_cart_remove((int)$in('lineitem_gid'));
                    $message = 'Your item has been removed!';
                }
            }
            $page('cart', $theme === '2009' ? 'Welcome to Steam' : 'Shopping Cart', ['cart' => steam_cart(), 'message' => $message]);

        // ------------------------------------------------------------ login
        case 'login':
            $redir = $local($in('redir'));
            $error = '';
            if ($post) {        // without script
                [$ok, $error] = steam_store_login($in('username'), (string)($_POST['password'] ?? ''), $in('captchagid'), $in('captcha_text'), isset($_POST['remember_login']));
                if ($ok) {
                    $go($redir);
                }
            } elseif ($user) {
                $go($redir);
            }
            $page('login', 'Login', ['redir' => $redir, 'error' => $error, 'username' => $in('username'),
                'captcha' => steam_login_failures() >= STEAM_CAPTCHA_AFTER ? steam_captcha_new() : '']);

        case 'login/getrsakey':
            $key = steam_rsa_key();
            $json($key ? ['success' => true, 'publickey_mod' => $key['n'], 'publickey_exp' => $key['e'], 'timestamp' => (string)time()] : ['success' => false]);

        case 'login/dologin':
            if (!$post) {
                $go('login/');
            }
            [$ok, $error] = steam_store_login($in('username'), steam_form_password((string)($_POST['password'] ?? '')), $in('captchagid'), $in('captcha_text'), $in('remember_login') === 'true');
            $captcha = !$ok && steam_login_failures() >= STEAM_CAPTCHA_AFTER;
            $json(['success' => $ok, 'login_complete' => $ok, 'message' => $error, 'captcha_needed' => $captcha, 'captcha_gid' => $captcha ? steam_captcha_new() : -1]);

        case 'logout':
            if ($post || $in('t') === steam_store_token()) {
                steam_logout();
            }
            $go('');

        // ------------------------------------------------------------- join
        case 'join':
            if ($user) {
                $go('');
            }
            require_once __DIR__ . '/../cms/theme_config.php';
            $agreement = cms_get_custom_page('subscriber_agreement', $theme);
            $page('join', 'Create Your Account', ['captcha' => steam_captcha_new(), 'agreement' => steam_store_agreement($agreement['content'] ?? ''), 'redir' => $local($in('redir')),
                'questions' => ['What is the name of your school?', 'What is your favorite team?', "What is your mother's maiden name?", 'What is the name of your pet?',
                    'Who was your childhood hero?', 'What city were you born in?']]);

        case 'join/refreshcaptcha':
            $json(['gid' => steam_captcha_new()]);

        case 'join/verifycaptcha':
            $json(['bCaptchaMatches' => steam_captcha_check($in('captchagid'), $in('captcha_text'), false)]);

        case 'join/checkavail':
            $free = preg_match('/^[A-Za-z0-9_]{3,64}$/', $in('accountname')) && steam_name_available($in('accountname'));
            $json(['bAvailable' => (bool)$free, 'rgSuggestions' => $free ? [] : steam_name_suggestions($in('accountname'))]);

        case 'join/checkemailavail':
            $st = cms_get_db()->prepare('SELECT 1 FROM ' . steam_t('userregistry') . ' WHERE AccountEmailAddress = ?');
            $st->execute([$in('email')]);
            $json(['bAvailable' => !$st->fetchColumn()]);

        case 'join/createaccount':
            if (!$post) {
                $go('join/');
            }
            try {
                if ($in('i_agree') !== '1') {
                    throw new RuntimeException('You must agree to the Steam Subscriber Agreement to continue.');
                }
                if (!steam_captcha_check($in('captchagid'), $in('captcha_text'), true)) {
                    throw new RuntimeException('Please verify your humanity by re-entering the characters below.');
                }
                $id = steam_create_account($in('accountname'), steam_form_password((string)($_POST['password'] ?? '')), $in('email'), $in('challenge_question'), $in('secret_answer'));
                steam_login($id);
                $json(['bSuccess' => true, 'accountname' => $in('accountname')]);
            } catch (PDOException $e) {
                error_log('createaccount: ' . $e->getMessage());
                $json(['bSuccess' => false, 'message' => 'Your account creation request failed, please try again later.', 'gid' => steam_captcha_new()]);
            } catch (RuntimeException $e) {
                $json(['bSuccess' => false, 'message' => $e->getMessage(), 'gid' => steam_captcha_new()]);
            }

        case 'public/captcha.php':
        case 'public/captcha':
            steam_captcha_image($in('gid'));
            exit;

        // --------------------------------------------------------- checkout
        case 'checkout':
            $needUser();
            $order = null;
            if (preg_match('/^EC-[A-Z0-9]{17}$/', $in('paypal'))) {     // back from PayPal
                $st = cms_get_db()->prepare('SELECT id FROM store_orders WHERE paypal_token = ? AND account_id = ?');
                $st->execute([$in('paypal'), $user['id']]);
                $order = steam_order((int)$st->fetchColumn(), (int)$user['id']);
            }
            $cart = steam_cart();
            if (!$cart['items'] && !$order) {
                $go('cart/');
            }
            $month = (int)steam_store_today()->format('n');
            $year = (int)steam_store_today()->format('Y');
            $st = cms_get_db()->prepare('SELECT * FROM store_orders WHERE account_id = ? AND bill_address1 <> \'\' ORDER BY id DESC LIMIT 1');
            $st->execute([$user['id']]);
            $page('checkout', 'Checkout', [
                'cart' => $cart, 'gift' => ($in('purchasetype') === 'gift' || ($order['is_gift'] ?? 0)) && !$cart['wallet'],
                'order' => $order, 'order_view' => $order ? steam_store_order_view($order) : null,
                'balance' => steam_wallet_enabled($theme) ? steam_wallet_balance((int)$user['id']) : 0,
                'cards' => array_map(static fn($c) => $c[0], STEAM_CARDS), 'countries' => steam_countries(), 'states' => steam_us_states(),
                'years' => range($year, $year + 12), 'year_list' => array_combine(range($year, $year + 12), range($year, $year + 12)), 'month' => $month,
                'month_list' => array_combine($m = array_map(static fn($i) => sprintf('%02d', $i), range(1, 12)), $m), 'returned' => $in('status'), 'saved' => $st->fetch(PDO::FETCH_ASSOC) ?: null,
            ]);

        case 'checkout/inittransaction':
            if (!$post || !$user) {
                $json(['success' => false, 'message' => 'Please sign in again to continue.', 'login' => true]);
            }
            $gift = $in('is_gift') === '1' ? ['email' => $in('giftee_email'), 'name' => mb_substr($in('giftee_name'), 0, 255), 'message' => mb_substr($in('gift_message'), 0, 500),
                'sentiment' => mb_substr($in('gift_sentiment'), 0, 100), 'signature' => mb_substr($in('gift_signature'), 0, 255)] : null;
            $id = steam_order_create($user, $_POST, $gift);
            $order = steam_order($id, (int)$user['id']);
            $json(['success' => true, 'order' => steam_store_order_view($order)]);

        case 'checkout/finalizetransaction':
            if (!$post || !$user) {
                $json(['success' => false, 'message' => 'Please sign in again to continue.', 'login' => true]);
            }
            if ($in('accept_ssa') !== '1') {
                throw new SteamStoreError('You must agree to the terms of the Steam Subscriber Agreement to complete this transaction.');
            }
            $order = steam_order((int)$in('transid'), (int)$user['id']);
            if (!$order) {
                throw new SteamStoreError('This transaction does not exist.');
            }
            if ((int)$order['payment_method'] === STEAM_PAY_PAYPAL && $in('approved') !== '1') {
                $json(['success' => true, 'paypal' => $base . '/paypal/webscr?cmd=_express-checkout&token=' . $order['paypal_token']]);
            }
            $json(['success' => true, 'order' => steam_store_order_view(steam_order_complete((int)$order['id'], $user))]);

        // ---------------------------------------------------------- account
        case 'account':
            $needUser();
            $page('account', $user['name'] . "'s account", ['licenses' => steam_account_licenses((int)$user['id']), 'transactions' => steam_account_transactions((int)$user['id']),
                'balance' => steam_wallet_balance((int)$user['id'])]);

        case 'steamaccount':
        case 'steamaccount/addfunds':
            $needUser();
            $page('addfunds', 'Add funds to your account', ['amounts' => STEAM_WALLET_AMOUNTS, 'balance' => steam_wallet_balance((int)$user['id'])]);

        case 'steamaccount/addfundssubmit':
            $needUser();
            if ($post) {
                steam_cart_add_funds((int)$in('amount'));
                $go('checkout/?purchasetype=self');
            }
            $go('steamaccount/addfunds');

        case 'account/redeemwalletcode':
            $needUser();
            $page('redeemwalletcode', 'Redeem a Steam Wallet Code', ['balance' => steam_wallet_balance((int)$user['id'])]);

        case 'account/validatewalletcode':
        case 'account/confirmredeemwalletcode':
            if (!$post || !$user) {
                $json(['success' => false, 'message' => 'Please sign in again to continue.', 'login' => true]);
            }
            if (steam_login_failures() >= 20) {     // guessing codes
                throw new SteamStoreError('There have been too many attempts. Please try again later.');
            }
            $amount = steam_wallet_code_amount($in('wallet_code'));
            if ($amount === null) {
                steam_login_failed();
                throw new SteamStoreError('The code you have entered is not valid or has already been used.');
            }
            if ($path === 'account/confirmredeemwalletcode') {
                $amount = steam_wallet_redeem((int)$user['id'], $in('wallet_code'));
            }
            $json(['success' => true, 'amount' => steam_money($amount), 'balance' => steam_money(steam_wallet_balance((int)$user['id']))]);

        default:
            http_response_code(404);
            require __DIR__ . '/../error.php';
            exit;
    }
} catch (SteamStoreError $e) {
    if (preg_match('~^(checkout|account)/~', $path)) {
        $json(['success' => false, 'message' => $e->getMessage()]);
    }
    $page('message', 'Steam', ['message' => $e->getMessage()]);
} catch (Throwable $e) {
    error_log('store ' . $path . ': ' . $e);
    if ($post && strpos($path, '/')) {
        $json(['success' => false, 'message' => 'There was a problem with your request. Nothing has been charged. Please try again later.']);
    }
    $page('message', 'Steam', ['message' => 'The store is having a problem right now. Please try again later.']);
}

/** [signed in?, message] */
function steam_store_login(string $name, string $password, string $gid, string $text, bool $remember): array
{
    if (steam_login_failures() >= STEAM_CAPTCHA_AFTER && !steam_captcha_check($gid, $text, true)) {
        return [false, 'Please verify your humanity by re-entering the characters below.'];
    }
    $account = steam_find_account($name);
    // the same work and message whether or not the account exists
    $ok = steam_check_secret($password, $account['SaltedPassphraseDigest'] ?? str_repeat('0', 32), $account['PassphraseSalt'] ?? '0000000000000000') && $account;
    if (!$ok) {
        steam_login_failed();
        return [false, 'The account name or password that you have entered is incorrect.'];
    }
    if (!empty($account['Banned'])) {
        return [false, 'This account has been disabled. Please contact Steam Support.'];
    }
    steam_login_failed(true);
    steam_login((int)$account['UniqueID'], $remember);
    return [true, ''];
}

/** The agreement page without its scripts, for the box on the join page. */
function steam_store_agreement(string $html): string
{
    return preg_replace(['~<(script|style)\b.*?</\1>~is', '~\{[%{].*?[%}]\}~s'], '', $html);
}

/** An order for the review and receipt pages; everything is text except the address, which is escaped here. */
function steam_store_order_view(array $o): array
{
    $h = static fn($s) => htmlspecialchars((string)$s, ENT_QUOTES);
    $items = [];
    foreach ($o['items'] as $item) {
        $package = $item['subid'] ? steam_store_package((int)$item['subid']) : null;
        $items[] = ['title' => $item['title'], 'price' => steam_money($item['base'] - $item['discount']),
            'original' => $item['discount'] ? steam_money((int)$item['base']) : '', 'img' => $package['capsule_url'] ?? ''];
    }
    return [
        'id' => (int)$o['id'], 'status' => $o['status'], 'items' => $items, 'subtotal' => steam_money($o['subtotal']), 'tax' => steam_money($o['tax']), 'total' => steam_money($o['total']),
        'method' => $o['payment_label'], 'paypal' => (int)$o['payment_method'] === STEAM_PAY_PAYPAL, 'wallet' => $o['wallet'], 'code' => $o['code'],
        'gift' => $o['is_gift'] ? $o['gift_name'] . ' (' . $o['gift_email'] . ')' : '',
        'address' => implode('<br>', array_filter([$h($o['bill_name']), $h($o['bill_address1']), $h($o['bill_address2']),
            $h(trim($o['bill_city'] . ', ' . $o['bill_state'] . ' ' . $o['bill_postcode'], ', ')), $h(steam_countries()[$o['bill_country']] ?? '')])),
        'phone' => $o['bill_phone'],
    ];
}
