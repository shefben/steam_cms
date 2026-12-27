<?php
/**
 * "Forgot password" of the admin panel: password_reset_request.php asks for the address and
 * mails a link to this page, which takes the new password. A link works once and for an hour;
 * the database only has its hash.
 */
if (session_status() !== PHP_SESSION_ACTIVE) session_start();
require_once __DIR__ . '/admin_mail.php';

const CMS_RESET_PER_ADMIN = 3;      // links an hour for one account
const CMS_RESET_PER_VISITOR = 10;   // requests an hour from one address
const CMS_RESET_PASSWORD_LENGTH = 8;

function cms_reset_table(PDO $db): void
{
    $db->exec("CREATE TABLE IF NOT EXISTS admin_password_resets (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NULL,
        token_hash CHAR(64) NULL UNIQUE,
        visitor CHAR(64) NOT NULL,
        created DATETIME NOT NULL,
        KEY visitor_created (visitor, created),
        FOREIGN KEY (user_id) REFERENCES admin_users(id) ON DELETE CASCADE
    )");
}

/**
 * Address of the CMS for the link. Never the Host line of the request: whoever asks
 * writes that, and could have the link of an administrator point at a site of their own.
 */
function cms_reset_site(): string
{
    $site = rtrim(trim((string)cms_get_setting('site_address', '')), '/');
    if (preg_match('#^https?://[^\s/?\#]+(/[^\s?\#]*)?$#i', $site)) {
        return $site;
    }
    $https = !empty($_SERVER['HTTPS']) && strtolower($_SERVER['HTTPS']) !== 'off';
    $ip = (string)($_SERVER['SERVER_ADDR'] ?? '127.0.0.1');
    $port = (int)($_SERVER['SERVER_PORT'] ?? 80);
    return ($https ? 'https://' : 'http://') . (str_contains($ip, ':') ? "[$ip]" : $ip) . ($port === ($https ? 443 : 80) ? '' : ":$port") . cms_root_path();
}

/** Counts the request. The mails to send as [address, text], none for an unknown address; null: too many requests. */
function cms_reset_prepare(string $email): ?array
{
    $db = cms_get_db();
    cms_reset_table($db);
    $db->exec('DELETE FROM admin_password_resets WHERE created < NOW() - INTERVAL 1 DAY');
    $visitor = hash('sha256', 'reset ' . ($_SERVER['REMOTE_ADDR'] ?? ''));
    $count = $db->prepare('SELECT COUNT(*) FROM admin_password_resets WHERE visitor=? AND created > NOW() - INTERVAL 1 HOUR');
    $count->execute([$visitor]);
    if ((int)$count->fetchColumn() >= CMS_RESET_PER_VISITOR) {
        return null;
    }
    $mails = [];
    $add = $db->prepare('INSERT INTO admin_password_resets(user_id, token_hash, visitor, created) VALUES(?,?,?,NOW())');
    $mine = $db->prepare('SELECT COUNT(*) FROM admin_password_resets WHERE user_id=? AND created > NOW() - INTERVAL 1 HOUR');
    $admins = $db->prepare('SELECT id, username, email FROM admin_users WHERE email=?');
    $admins->execute([$email]);
    foreach ($admins->fetchAll(PDO::FETCH_ASSOC) as $admin) {
        $mine->execute([$admin['id']]);
        $address = trim((string)$admin['email']);
        if ((int)$mine->fetchColumn() >= CMS_RESET_PER_ADMIN || !filter_var($address, FILTER_VALIDATE_EMAIL)) {
            continue;
        }
        $token = bin2hex(random_bytes(32));
        $add->execute([$admin['id'], hash('sha256', $token), $visitor]);
        $mails[] = [$address, "Somebody asked for a new password for the administrator \"{$admin['username']}\".\r\n\r\n"
            . "To choose one, open this link within an hour:\r\n" . cms_reset_site() . "/cms/password_reset.php?token=$token\r\n\r\n"
            . "If it was not you, you need not do anything. Your password stays as it is.\r\n"];
    }
    if (!$mails) {
        $add->execute([null, null, $visitor]);
    }
    return $mails;
}

/** The administrator a link belongs to, or null. $lock: until the transaction ends. */
function cms_reset_admin(mixed $token, bool $lock = false): ?array
{
    if (!is_string($token) || !preg_match('/^[0-9a-f]{64}$/D', $token)) {
        return null;
    }
    $st = cms_get_db()->prepare('SELECT a.id, a.username FROM admin_password_resets r JOIN admin_users a ON a.id = r.user_id
        WHERE r.token_hash=? AND r.created > NOW() - INTERVAL 1 HOUR' . ($lock ? ' FOR UPDATE' : ''));
    $st->execute([hash('sha256', $token)]);
    return $st->fetch(PDO::FETCH_ASSOC) ?: null;
}

/** Stores the new password and ends every login and every other link of the account. */
function cms_reset_use(mixed $token, mixed $password, mixed $again): void
{
    if (!is_string($password) || str_contains($password, "\0") || mb_strlen($password, 'UTF-8') < CMS_RESET_PASSWORD_LENGTH) {
        throw new DomainException('The password needs at least ' . CMS_RESET_PASSWORD_LENGTH . ' characters.');
    }
    if ($password !== $again) {
        throw new DomainException('The two passwords are not the same.');
    }
    $hash = password_hash($password, PASSWORD_DEFAULT);
    $db = cms_get_db();
    $db->beginTransaction();
    try {
        $admin = cms_reset_admin($token, true);
        if (!$admin) {
            throw new DomainException('This link is no longer valid. Please ask for a new one.');
        }
        $db->prepare('UPDATE admin_users SET password=? WHERE id=?')->execute([$hash, $admin['id']]);
        $db->prepare('DELETE FROM admin_tokens WHERE user_id=?')->execute([$admin['id']]);
        $db->prepare('UPDATE admin_password_resets SET token_hash=NULL WHERE user_id=?')->execute([$admin['id']]);
        $db->commit();
    } catch (Throwable $e) {
        if ($db->inTransaction()) $db->rollBack();
        throw $e;
    }
    cms_admin_log('Password of admin user ' . $admin['id'] . ' set by a link from a mail');
}

/** A page in the look of the login page. */
function cms_reset_page(string $title, string $body): void
{
    header('Cache-Control: no-store');
    header('Referrer-Policy: no-referrer');
    $theme = (string)cms_get_setting('admin_theme', 'v2');
    if (!preg_match('/^\w+$/', $theme) || !is_dir(dirname(__DIR__) . "/themes/{$theme}_admin")) $theme = 'default';
    $url = htmlspecialchars(cms_base_url() . "/themes/{$theme}_admin");
    $title = htmlspecialchars(cms_admin_translate($title));
    echo "<!DOCTYPE html>\n<html lang=\"en\">\n<head>\n<meta charset=\"utf-8\">\n<title>$title</title>\n"
        . "<link rel=\"stylesheet\" href=\"$url/style.css\">\n<link rel=\"stylesheet\" href=\"$url/login.css\">\n</head>\n"
        . "<body class=\"login-page\">\n<div class=\"login-container\">\n<h2>$title</h2>\n$body\n<p><a href=\"login.php\">Back to login</a></p>\n</div>\n</body>\n</html>";
}

if (basename((string)($_SERVER['SCRIPT_FILENAME'] ?? '')) !== basename(__FILE__) || PHP_SAPI === 'cli') {
    return;     // loaded by password_reset_request.php or a test
}
try {
    cms_reset_table(cms_get_db());    // here: creating a table would end the transaction below
    $token = $_POST['token'] ?? $_GET['token'] ?? '';
    $error = '';
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        try {
            if (!is_string($_POST['csrf_token'] ?? null) || !cms_verify_csrf($_POST['csrf_token'])) {
                throw new DomainException('This page is out of date. Please try again.');
            }
            cms_reset_use($token, $_POST['password'] ?? '', $_POST['confirm'] ?? '');
            cms_reset_page('Reset Password', '<p>Your new password is set. You can log in with it now.</p>');
            return;
        } catch (DomainException $e) {
            $error = '<p class="error">' . htmlspecialchars($e->getMessage()) . '</p>';
        }
    }
    $admin = cms_reset_admin($token);
    if (!$admin) {
        http_response_code(404);
        cms_reset_page('Reset Password', '<p>This link is not valid, or no longer. A link works once and for an hour.</p><p><a href="password_reset_request.php">Ask for a new link</a></p>');
        return;
    }
    cms_reset_page('Reset Password', $error . '<form method="post" action="password_reset.php">
<input type="hidden" name="csrf_token" value="' . htmlspecialchars(cms_get_csrf_token()) . '">
<input type="hidden" name="token" value="' . htmlspecialchars($token) . '">
<div><label for="username">Username</label><input type="text" id="username" value="' . htmlspecialchars((string)$admin['username']) . '" autocomplete="username" readonly></div>
<div><label for="password">New password</label><input type="password" name="password" id="password" autocomplete="new-password" required minlength="' . CMS_RESET_PASSWORD_LENGTH . '"></div>
<div><label for="confirm">New password again</label><input type="password" name="confirm" id="confirm" autocomplete="new-password" required></div>
<div><button type="submit">Set password</button></div>
</form>');
} catch (PDOException $e) {
    error_log('password reset: ' . $e->getMessage());
    cms_database_unavailable(false);
}
