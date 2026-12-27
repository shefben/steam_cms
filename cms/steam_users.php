<?php
/**
 * Steam accounts on the website (2009+ themes): login, registration, sessions.
 *
 * The accounts are the emulator's own, stmserver.userregistry, so a name and
 * password work the same in the client and on the site. An account made here is
 * written exactly as the emulator writes one (utilities/database/authdb.py,
 * create_user). Forum and CMS admin accounts are separate from these.
 *
 * Website sessions, captchas and failed logins live in the CMS database.
 */
require_once __DIR__ . '/db.php';

const STEAM_COOKIE = 'steamLogin';
const STEAM_SESSION_DAYS = 30;
const STEAM_CAPTCHA_AFTER = 3;      // failed logins

/** Table of the emulator's database, in its stored spelling (it differs between Windows and Linux). */
function steam_t(string $table): string
{
    static $names = [];
    return $names[$table] ??= cms_table_name(cms_get_db(), $table, 'stmserver');
}

/** Selling through the website began with the 2009 store; before that the client did it. */
function steam_store_enabled(?string $theme = null): bool
{
    return (cms_theme_era_rank($theme ?? cms_get_current_theme()) ?? 0) >= 20090;
}

/** The Steam Wallet opened in autumn 2010. */
function steam_wallet_enabled(?string $theme = null): bool
{
    return (cms_theme_era_rank($theme ?? cms_get_current_theme()) ?? 0) >= 20100;
}

function steam_users_ensure_schema(): void
{
    foreach (steam_users_schema() as $table => $ddl) {
        cms_ensure_table($table, $ddl);
    }
}

function steam_users_schema(): array
{
    return [
        'store_sessions' => "CREATE TABLE IF NOT EXISTS store_sessions (
            token_hash CHAR(64) PRIMARY KEY,
            account_id INT NOT NULL,
            expires DATETIME NOT NULL,
            KEY idx_account (account_id), KEY idx_expires (expires)
        )",
        'store_captchas' => "CREATE TABLE IF NOT EXISTS store_captchas (
            gid BIGINT UNSIGNED PRIMARY KEY,
            answer VARCHAR(16) NOT NULL,
            created DATETIME NOT NULL,
            KEY idx_created (created)
        )",
        'store_login_failures' => "CREATE TABLE IF NOT EXISTS store_login_failures (
            id INT AUTO_INCREMENT PRIMARY KEY,
            visitor CHAR(64) NOT NULL,
            failed DATETIME NOT NULL,
            KEY idx_visitor (visitor, failed)
        )",
    ];
}

// ------------------------------------------------------------------ passwords

/** userregistry digest: the first 16 bytes of sha1(salt[0:4] + secret + salt[4:]) in hex, as the clients register it. */
function steam_digest(string $secret, string $saltHex): string
{
    $salt = (string)@hex2bin(trim($saltHex));
    return substr(sha1(substr($salt, 0, 4) . $secret . substr($salt, 4)), 0, 32);
}

/** Accounts whose password was changed store the whole sha1; the first 16 bytes count. */
function steam_check_secret(string $secret, string $storedHex, string $saltHex): bool
{
    $stored = strtolower(trim($storedHex));
    return strlen($stored) >= 32 && trim($saltHex) !== ''
        && hash_equals(substr($stored, 0, 32), steam_digest($secret, $saltHex));
}

// ------------------------------------------------------------------- accounts

/** Account by user name or email address. */
function steam_find_account(string $login): ?array
{
    foreach (['UniqueUserName', 'AccountEmailAddress'] as $column) {
        $st = cms_get_db()->prepare('SELECT UniqueID, UniqueUserName, AccountEmailAddress, SaltedPassphraseDigest, PassphraseSalt, Banned
            FROM ' . steam_t('userregistry') . " WHERE $column = ? ORDER BY UniqueID LIMIT 1");
        $st->execute([$login]);
        if ($login !== '' && ($row = $st->fetch(PDO::FETCH_ASSOC))) {
            return $row;
        }
    }
    return null;
}

function steam_account(int $id): ?array
{
    $st = cms_get_db()->prepare('SELECT UniqueID AS id, UniqueUserName AS name, AccountEmailAddress AS email, Banned AS banned
        FROM ' . steam_t('userregistry') . ' WHERE UniqueID = ?');
    $st->execute([$id]);
    return $st->fetch(PDO::FETCH_ASSOC) ?: null;
}

function steam_name_available(string $name): bool
{
    $st = cms_get_db()->prepare('SELECT 1 FROM ' . steam_t('userregistry') . ' WHERE UniqueUserName = ?');
    $st->execute([$name]);
    return !$st->fetchColumn();
}

function steam_name_suggestions(string $name): array
{
    $out = [];
    $name = substr(preg_replace('/[^A-Za-z0-9_]/', '', $name), 0, 58);
    for ($i = 0; $name !== '' && count($out) < 3 && $i < 20; $i++) {
        $try = $name . random_int(10, 9999);
        if (!in_array($try, $out, true) && steam_name_available($try)) {
            $out[] = $try;
        }
    }
    return $out;
}

/** Create an account the way the emulator does. Returns its id, or throws RuntimeException with a message for the visitor. */
function steam_create_account(string $name, string $password, string $email, string $question, string $answer): int
{
    if (!preg_match('/^[A-Za-z0-9_]{3,64}$/', $name)) {
        throw new RuntimeException('Please enter an account name that is at least 3 characters long and uses only a-z, A-Z, 0-9 or _ characters.');
    }
    // the client takes passwords as Latin-1 / ASCII
    if (!preg_match('/^[\x20-\x7E]{5,64}$/', $password)) {
        throw new RuntimeException('Please enter a password of 5 to 64 characters without accents.');
    }
    if (strlen($email) > 255 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        throw new RuntimeException('Please enter a valid email address.');
    }
    if ($question === '' || $answer === '' || strlen($question) > 255 || strlen($answer) > 255) {
        throw new RuntimeException('Please select a challenge question and enter a secret answer.');
    }
    $db = cms_get_db();
    $now = $db->query("SELECT DATE_FORMAT(NOW(), '%m/%d/%Y %H:%i:%s')")->fetchColumn();
    $salt = bin2hex(random_bytes(8));
    $answerSalt = bin2hex(random_bytes(8));
    $db->beginTransaction();
    try {
        $st = $db->prepare('INSERT INTO ' . steam_t('userregistry') . " (UniqueUserName, AccountCreationTime, UserType,
                SaltedAnswerToQuestionDigest, PassphraseSalt, AnswerToQuestionSalt, PersonalQuestion, SaltedPassphraseDigest,
                LastRecalcDerivedSubscribedAppsTime, CellID, AccountEmailAddress, Banned, AccountLastModifiedTime,
                DerivedSubscribedAppsRecord, email_verified, email_verificationcode)
            VALUES (?, ?, 1, ?, ?, ?, ?, ?, ?, 1, ?, 0, ?, ?, 0, '')");
        $st->execute([$name, $now, steam_digest($answer, $answerSalt), $salt, $answerSalt, $question, steam_digest($password, $salt),
            $now, $email, $now, steam_derived_apps()]);
        $id = (int)$db->lastInsertId();

        $db->prepare('INSERT INTO ' . steam_t('friends_registry') . ' (accountID, nickname, status) VALUES (?, ?, 0)')->execute([$id, $name]);
        $db->prepare('INSERT INTO ' . steam_t('Community_Profile') . ' (friendRegistryID, profile_visibility, comment_permissions, welcome) VALUES (?, 0, 1, 0)')->execute([$id]);

        // subscription 0, which every account has
        $db->prepare('INSERT INTO ' . steam_t('accountsubscriptionsrecord') . " (UserRegistry_UniqueID, SubscriptionID, SubscribedDate, UnsubscribedDate,
                SubscriptionStatus, StatusChangeFlag, PreviousSubscriptionState)
            VALUES (?, 0, ?, DATE_FORMAT(NOW() + INTERVAL 36500 DAY, '%m/%d/%Y %H:%i:%s'), 31, 1, 0)")->execute([$id, $now]);
        $db->prepare('INSERT INTO ' . steam_t('accountsubscriptionsbillinginforecord') . ' (UserRegistry_UniqueID, SubscriptionID, AccountPaymentType) VALUES (?, 0, 7)')->execute([$id]);
        $db->commit();
        return $id;
    } catch (PDOException $e) {
        $db->rollBack();
        if ($e->getCode() === '23000' && !steam_name_available($name)) {
            throw new RuntimeException('That account name is already taken.');
        }
        throw $e;
    }
}

/** DerivedSubscribedAppsRecord of a new account (the emulator's utils.get_derived_appids()). */
function steam_derived_apps(): string
{
    return implode(',', array_merge(range(1, 5), range(11, 25), range(30, 35), range(40, 45), [50, 51, 56], range(60, 65), [70],
        range(72, 79), range(81, 89), [92], range(104, 111), [204, 205], range(242, 253), [0, 260, 80, 95, 100, 101, 102, 103, 200, 210, 241]));
}

// ------------------------------------------------------------------- sessions

/** The signed-in Steam user: ['id', 'name', 'email', 'banned'] or null. */
function steam_user(bool $reset = false): ?array
{
    static $user = false;
    if ($user !== false && !$reset) {
        return $user;
    }
    $user = null;
    $token = $_COOKIE[STEAM_COOKIE] ?? '';
    if (is_string($token) && preg_match('/^[0-9a-f]{64}$/', $token)) {
        steam_users_ensure_schema();
        $st = cms_get_db()->prepare('SELECT account_id FROM store_sessions WHERE token_hash = ? AND expires > NOW()');
        $st->execute([hash('sha256', $token)]);
        $id = (int)$st->fetchColumn();
        $account = $id ? steam_account($id) : null;
        $user = $account && empty($account['banned']) ? $account : null;
    }
    return $user;
}

function steam_set_cookie(string $name, string $value, int $expires): void
{
    setcookie($name, $value, [
        'expires' => $expires, 'path' => (cms_root_path() ?: '') . '/', 'httponly' => true, 'samesite' => 'Lax',
        'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
    ]);
    $_COOKIE[$name] = $value;
}

function steam_login(int $accountId, bool $remember = false): void
{
    steam_users_ensure_schema();
    $token = bin2hex(random_bytes(32));
    $db = cms_get_db();
    $db->exec('DELETE FROM store_sessions WHERE expires < NOW()');
    $db->prepare('INSERT INTO store_sessions (token_hash, account_id, expires) VALUES (?, ?, NOW() + INTERVAL ' . ($remember ? STEAM_SESSION_DAYS : 1) . ' DAY)')
        ->execute([hash('sha256', $token), $accountId]);
    steam_set_cookie(STEAM_COOKIE, $token, $remember ? time() + STEAM_SESSION_DAYS * 86400 : 0);
    steam_user(true);
}

function steam_logout(): void
{
    $token = (string)($_COOKIE[STEAM_COOKIE] ?? '');
    if ($token !== '') {
        steam_users_ensure_schema();
        cms_get_db()->prepare('DELETE FROM store_sessions WHERE token_hash = ?')->execute([hash('sha256', $token)]);
    }
    steam_set_cookie(STEAM_COOKIE, '', 1);
    unset($_COOKIE[STEAM_COOKIE]);
    steam_user(true);
}

/** Token of the "logout" link. */
function steam_store_token(): string
{
    return substr(hash('sha256', 'logout' . ($_COOKIE[STEAM_COOKIE] ?? '')), 0, 20);
}

// ------------------------------------------------------------- failed logins

function steam_visitor(): string
{
    return hash('sha256', (string)($_SERVER['REMOTE_ADDR'] ?? ''));
}

function steam_login_failures(): int
{
    steam_users_ensure_schema();
    $st = cms_get_db()->prepare('SELECT COUNT(*) FROM store_login_failures WHERE visitor = ? AND failed > NOW() - INTERVAL 15 MINUTE');
    $st->execute([steam_visitor()]);
    return (int)$st->fetchColumn();
}

function steam_login_failed(bool $clear = false): void
{
    steam_users_ensure_schema();
    $db = cms_get_db();
    $db->exec('DELETE FROM store_login_failures WHERE failed < NOW() - INTERVAL 1 DAY');
    $db->prepare($clear ? 'DELETE FROM store_login_failures WHERE visitor = ?' : 'INSERT INTO store_login_failures (visitor, failed) VALUES (?, NOW())')
        ->execute([steam_visitor()]);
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

// ------------------------------------------------------------------- captcha

function steam_captcha_new(): string
{
    steam_users_ensure_schema();
    $db = cms_get_db();
    $db->exec('DELETE FROM store_captchas WHERE created < NOW() - INTERVAL 1 HOUR');
    $answer = '';
    for ($i = 0; $i < 6; $i++) {
        $answer .= '2346789ABCDEFGHJKLMNPRTUVWXYZ'[random_int(0, 28)];
    }
    $gid = (string)random_int(100000000000000000, 999999999999999999);
    $db->prepare('INSERT INTO store_captchas VALUES (?, ?, NOW())')->execute([$gid, $answer]);
    return $gid;
}

/** $use: the captcha is spent, right or wrong. */
function steam_captcha_check(string $gid, string $text, bool $use): bool
{
    if (!ctype_digit($gid)) {
        return false;
    }
    steam_users_ensure_schema();
    $st = cms_get_db()->prepare('SELECT answer FROM store_captchas WHERE gid = ? AND created > NOW() - INTERVAL 1 HOUR');
    $st->execute([$gid]);
    $answer = (string)$st->fetchColumn();
    $ok = $answer !== '' && hash_equals($answer, strtoupper(trim($text)));
    if ($use || !$ok) {
        // a wrong guess spends it too: no trying again on the same picture
        cms_get_db()->prepare('DELETE FROM store_captchas WHERE gid = ?')->execute([$gid]);
    }
    return $ok;
}

/** public/captcha.php?gid=N */
function steam_captcha_image(string $gid): void
{
    steam_users_ensure_schema();
    $st = cms_get_db()->prepare('SELECT answer FROM store_captchas WHERE gid = ?');
    $st->execute([ctype_digit($gid) ? $gid : '0']);
    $text = (string)$st->fetchColumn();
    header('Cache-Control: no-store');
    if (!function_exists('imagecreatetruecolor')) {
        header('Content-Type: image/svg+xml');
        echo '<svg xmlns="http://www.w3.org/2000/svg" width="206" height="40"><rect width="206" height="40" fill="#282828"/>'
            . '<text x="20" y="28" font-family="monospace" font-size="26" letter-spacing="8" fill="#c5c3c0">' . $text . '</text></svg>';
        return;
    }
    $im = imagecreatetruecolor(206, 40);
    imagefill($im, 0, 0, imagecolorallocate($im, 40, 40, 40));
    for ($i = 0; $i < 60; $i++) {
        $c = random_int(50, 95);
        imageline($im, random_int(0, 206), random_int(0, 40), random_int(0, 206), random_int(0, 40), imagecolorallocate($im, $c, $c, $c));
    }
    foreach (str_split($text) as $i => $char) {
        if ($char === '') { continue; }
        $glyph = imagecreatetruecolor(9, 15);
        imagefill($glyph, 0, 0, imagecolorallocate($glyph, 40, 40, 40));
        $c = random_int(170, 230);
        imagestring($glyph, 5, 0, 0, $char, imagecolorallocate($glyph, $c, $c, $c));
        $turned = imagerotate($glyph, random_int(-14, 14), imagecolorallocate($glyph, 40, 40, 40));
        $size = random_int(26, 32);
        imagecopyresized($im, $turned, 12 + $i * 31, random_int(2, 6), 0, 0, (int)($size * 0.8), $size, imagesx($turned), imagesy($turned));
    }
    header('Content-Type: image/png');
    imagepng($im);
}

// ------------------------------------------------------------ RSA for logins
//
// As in 2010 the login script fetches a public key and sends the password
// encrypted, since these pages usually run without https. The key pair is made
// once and kept in the settings. Without GMP the form posts it as it is.

function steam_rsa_key(): ?array
{
    if (!extension_loaded('gmp')) {
        return null;
    }
    $n = (string)cms_get_setting('store_rsa_n', '');
    $d = (string)cms_get_setting('store_rsa_d', '');
    if ($n === '' || $d === '') {
        $prime = static function () {
            do {
                $p = gmp_nextprime(gmp_import((random_bytes(64) | "\xC0" . str_repeat("\0", 63))));
            } while (gmp_cmp(gmp_gcd(gmp_sub($p, 1), 65537), 1) !== 0);
            return $p;
        };
        $p = $prime();
        $q = $prime();
        $n = gmp_strval(gmp_mul($p, $q), 16);
        $d = gmp_strval(gmp_invert(65537, gmp_mul(gmp_sub($p, 1), gmp_sub($q, 1))), 16);
        cms_set_setting('store_rsa_n', $n);
        cms_set_setting('store_rsa_d', $d);
    }
    return ['n' => $n, 'd' => $d, 'e' => '010001'];
}

/** Password from a login form: "rsa:<hex>" when the script encrypted it. */
function steam_form_password(string $value): string
{
    if (!preg_match('/^rsa:([0-9a-f]+)$/i', $value, $m) || !($key = steam_rsa_key())) {
        return $value;
    }
    $plain = gmp_strval(gmp_powm(gmp_init($m[1], 16), gmp_init($key['d'], 16), gmp_init($key['n'], 16)), 16);
    $plain = hex2bin(strlen($plain) % 2 ? "0$plain" : $plain);
    // PKCS#1 v1.5: (00) 02 <random, no zeros> 00 <text>
    $end = strpos($plain, "\0");
    return ($plain[0] ?? '') === "\x02" && $end !== false && $end >= 9 ? substr($plain, $end + 1) : '';
}
