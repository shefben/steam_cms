<?php
/**
 * Pages behind the links in the emulator's mails that change something:
 *
 *   account/validateemail?stoken=<token>   verify an account's email address
 *   redirect/?ackfriendsinvite=<id>        accept a friend invitation
 *
 * They work in every theme, whatever the blob date, and are drawn in the theme's
 * default layout. A GET only shows a button, so mail scanners change nothing;
 * the button posts, with a CSRF token. The emulator's side is
 * utilities/web_links.py and, with the same rules for invitations,
 * accept_email_invite() in utilities/database/cmdb.py.
 *
 * Wording: "Email Verification", "Email Verified!", "Thank you for verifying ...",
 * "*You may safely close this window", "Unable to Verify Email Address!" and "There
 * was a problem ..." are Valve's, from archived captures of
 * store.steampowered.com/account/validateemail (2018, 2019; none older is known).
 * No capture of ackfriendsinvite is known: "invited you to join their list of
 * Friends on Steam" is from the mail, the rest was written for this site.
 */
require_once __DIR__ . '/template_engine.php';
require_once __DIR__ . '/steam_store.php';

const MAIL_INVITE_DAYS = 30;    // EMAIL_INVITE_DAYS in cmdb.py
const MAIL_BAD_LINKS = 20;      // per visitor in 15 minutes

function mail_h(string $text): string
{
    return htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
}

/** Show a page and stop. $body is trusted HTML. */
function mail_page(string $title, string $heading, string $body, int $status = 200): never
{
    $theme = cms_get_current_theme();
    http_response_code($status);
    header('Content-Type: text/html; charset=utf-8');
    header('Cache-Control: no-store, private');
    header('Referrer-Policy: no-referrer');     // the address holds the token
    header('X-Frame-Options: DENY');
    header('X-Robots-Tag: noindex');
    // The body goes in after rendering: the renderer runs its content through
    // Twig and may cache it, and this one has visitors' names and tokens in it.
    $mark = 'MAIL-LINK-PAGE-BODY';
    ob_start();
    cms_render_template(cms_theme_layout('default.twig', $theme), [
        'page_title' => $title, 'content' => "<div class=\"narrower\">$mark</div>", 'show_title' => false,
    ]);
    $tag = (cms_theme_era_rank($theme) ?? 0) >= 20060 ? 'h2' : 'h1';
    // the 2008 and 2009 stylesheets have no space between paragraphs
    $body = str_replace('<p>', '<p style="margin: 0px 0px 12px 0px;">', $body);
    echo str_replace($mark, "<$tag>" . mail_h($heading) . "</$tag>\n<br>\n" . $body, (string)ob_get_clean());
    exit;
}

/** Token for the forms: the browser must send back the cookie it was made from. */
function mail_csrf(): string
{
    $cookie = $_COOKIE['mailLink'] ?? '';
    if (!is_string($cookie) || !preg_match('/^[0-9a-f]{64}$/', $cookie)) {
        $cookie = bin2hex(random_bytes(32));
        steam_set_cookie('mailLink', $cookie, 0);
    }
    return hash('sha256', 'mail link form ' . $cookie);
}

/** A POST of our own form? Without the cookie or from another site it is not. */
function mail_posted(): bool
{
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
        return false;
    }
    $origin = (string)($_SERVER['HTTP_ORIGIN'] ?? '');
    $host = (string)preg_replace('~^https?://~', '', $origin);
    return isset($_COOKIE['mailLink']) && is_string($_POST['csrf'] ?? null) && hash_equals(mail_csrf(), $_POST['csrf'])
        // "null" is what browsers send under Referrer-Policy: no-referrer
        && ($origin === '' || $origin === 'null' || strcasecmp($host, (string)($_SERVER['HTTP_HOST'] ?? '')) === 0);
}

function mail_form(string $action, array $hidden, string $inside): string
{
    $html = '<form method="post" action="' . mail_h($action) . '">';
    foreach ($hidden + ['csrf' => mail_csrf()] as $name => $value) {
        $html .= '<input type="hidden" name="' . mail_h($name) . '" value="' . mail_h($value) . '">';
    }
    return $html . $inside . '</form>';
}

/** Counts wrong links like failed logins, under a name of their own. */
function mail_bad_link(bool $count): bool
{
    steam_users_ensure_schema();
    $db = cms_get_db();
    $visitor = hash('sha256', 'mail link ' . ($_SERVER['REMOTE_ADDR'] ?? ''));
    if ($count) {
        $db->exec('DELETE FROM store_login_failures WHERE failed < NOW() - INTERVAL 1 DAY');
        $db->prepare('INSERT INTO store_login_failures (visitor, failed) VALUES (?, NOW())')->execute([$visitor]);
    }
    $st = $db->prepare('SELECT COUNT(*) FROM store_login_failures WHERE visitor = ? AND failed > NOW() - INTERVAL 15 MINUTE');
    $st->execute([$visitor]);
    return (int)$st->fetchColumn() >= MAIL_BAD_LINKS;
}

function mail_check_rate(string $title): void
{
    if (mail_bad_link(false)) {
        header('Retry-After: 900');
        mail_page($title, $title, '<p>Too many attempts. Please try again later.</p>', 429);
    }
}

/** Has the emulator tell the account's client, if it is logged on. */
function mail_notify(int ...$accounts): void
{
    try {
        foreach ($accounts as $id) {
            steam_notify_emulator($id, null);
        }
    } catch (PDOException $e) {
        error_log('mail links: emulator not told: ' . $e->getMessage());    // it sees the change at the next logon
    }
}

// ---------------------------------------------------- verify an email address

/** The link's row while it may still be used: not used, not expired, and the account still has that address. */
function mail_verify_row(string $token, bool $lock): ?array
{
    if (!preg_match('/^[0-9a-f]{64}$/', $token)) {
        return null;
    }
    $hash = hash('sha256', $token);
    $st = cms_get_db()->prepare('SELECT UniqueID, TokenHash, AccountID, EmailAddress FROM ' . steam_t('web_link_tokens')
        . " WHERE TokenHash = ? AND Purpose = 'verifyemail' AND DateUsed IS NULL AND DateExpires > ?" . ($lock ? ' FOR UPDATE' : ''));
    $st->execute([$hash, time()]);
    $row = $st->fetch(PDO::FETCH_ASSOC);
    if (!$row || !hash_equals((string)$row['TokenHash'], $hash)) {
        return null;
    }
    $account = steam_account((int)$row['AccountID']);
    return $account && empty($account['banned']) && strcasecmp((string)$account['email'], (string)$row['EmailAddress']) === 0 ? $row : null;
}

/** Uses up the link and marks the address as verified. */
function mail_verify_use(string $token): bool
{
    $db = cms_get_db();
    $db->beginTransaction();
    try {
        $row = mail_verify_row($token, true);
        if ($row) {
            $db->prepare('UPDATE ' . steam_t('web_link_tokens') . ' SET DateUsed = ? WHERE UniqueID = ?')->execute([time(), $row['UniqueID']]);
            $db->prepare('UPDATE ' . steam_t('userregistry') . ' SET email_verified = 1 WHERE UniqueID = ? AND AccountEmailAddress = ?')
                ->execute([$row['AccountID'], $row['EmailAddress']]);
        }
        $db->commit();
    } catch (Throwable $e) {
        $db->rollBack();
        throw $e;
    }
    if ($row) {
        mail_notify((int)$row['AccountID']);
    }
    return (bool)$row;
}

function mail_verify_email_page(string $token): never
{
    $title = 'Email Verification';
    mail_check_rate($title);
    try {
        if (mail_posted()) {
            if (mail_verify_use($token)) {
                mail_page($title, 'Email Verified!', '<p>Thank you for verifying your email address with Steam.</p><p>*You may safely close this window</p>');
            }
        } elseif ($row = mail_verify_row($token, false)) {
            mail_page($title, $title, '<p>Please confirm that this email address belongs to your Steam account <b>'
                . mail_h((string)steam_account((int)$row['AccountID'])['name']) . '</b>. If that is not your account, close this page.</p>'
                . mail_form(cms_root_path() . '/account/validateemail', ['stoken' => $token], '<p><input type="submit" value="Verify my email address"></p>'));
        }
    } catch (PDOException $e) {
        error_log('mail links: ' . $e->getMessage());     // such as no table yet: the emulator makes it
    }
    mail_bad_link(true);
    mail_page($title, 'Unable to Verify Email Address!', '<p>There was a problem verifying your email address.</p>'
        . '<p>The link may have expired or may have been used already. You can request a new one in Steam.</p>', 404);
}

// ------------------------------------------------- accept a friend invitation

/** The invitation while it is open: not accepted, not too old, and the inviter's account is in order. */
function mail_invite_row(string $id, bool $lock): ?array
{
    // Friends_Email_Invites.InviteGID, 63 random bits as 16 hex digits
    if (!preg_match('/^[0-7][0-9a-f]{15}$/', $id)) {
        return null;
    }
    $st = cms_get_db()->prepare('SELECT UniqueID, InviteGID, InviterAccountID, ToEmailAddress FROM ' . steam_t('friends_email_invites')
        . ' WHERE InviteGID = ? AND COALESCE(AcceptedByAccountID, 0) = 0 AND DateSent > NOW() - INTERVAL ' . MAIL_INVITE_DAYS . ' DAY'
        . ($lock ? ' FOR UPDATE' : ''));
    $st->execute([intval($id, 16)]);
    $row = $st->fetch(PDO::FETCH_ASSOC);
    if (!$row || !hash_equals(sprintf('%016x', (int)$row['InviteGID']), $id)) {
        return null;
    }
    $inviter = steam_account((int)$row['InviterAccountID']);
    if (!$inviter || !empty($inviter['banned'])) {
        return null;
    }
    $st = cms_get_db()->prepare('SELECT nickname FROM ' . steam_t('friends_registry') . ' WHERE accountID = ?');
    $st->execute([$inviter['id']]);
    return $row + ['name' => (string)($st->fetchColumn() ?: $inviter['name'])];
}

/** Only the person the mail went to: their account has that address. */
function mail_invite_is_for(array $invite, array $user): bool
{
    return trim((string)$invite['ToEmailAddress']) !== '' && (int)$user['id'] !== (int)$invite['InviterAccountID']
        && strcasecmp(trim((string)$user['email']), trim((string)$invite['ToEmailAddress'])) === 0;
}

/** Makes the two friends, as handle_AckMessageByGID does, and closes the invitation. */
function mail_invite_accept(string $id, array $user): bool
{
    $db = cms_get_db();
    $db->beginTransaction();
    try {
        $invite = mail_invite_row($id, true);
        if (!$invite || !mail_invite_is_for($invite, $user)) {
            $db->rollBack();
            return false;
        }
        $me = (int)$user['id'];
        $other = (int)$invite['InviterAccountID'];
        $list = steam_t('friends_friendslist');
        $get = $db->prepare("SELECT relationship FROM $list WHERE friendRegistryID = ? AND friendsaccountID = ? FOR UPDATE");
        foreach ([[$me, $other], [$other, $me]] as $pair) {
            $get->execute($pair);
            if (in_array((int)$get->fetchColumn(), [1, 5, 6], true)) {     // one has blocked or ignored the other
                $db->rollBack();
                return false;
            }
        }
        $registry = steam_t('friends_registry');
        $known = $db->prepare("SELECT 1 FROM $registry WHERE accountID = ?");
        $set = $db->prepare("INSERT INTO $list (friendRegistryID, friendsaccountID, relationship, friend_date) VALUES (?, ?, 3, NOW())
            ON DUPLICATE KEY UPDATE friend_date = IF(relationship = 3, friend_date, NOW()), relationship = 3");
        foreach ([$me, $other] as $account) {
            $known->execute([$account]);
            if (!$known->fetchColumn()) {       // never logged on to Friends
                $db->prepare("INSERT INTO $registry (accountID, nickname, status) VALUES (?, ?, 0)")->execute([$account, steam_account($account)['name']]);
            }
        }
        $set->execute([$me, $other]);
        $set->execute([$other, $me]);
        $db->prepare('UPDATE ' . steam_t('friends_email_invites') . ' SET AcceptedByAccountID = ?, DateAccepted = NOW() WHERE UniqueID = ?')
            ->execute([$me, $invite['UniqueID']]);
        $db->commit();
    } catch (Throwable $e) {
        if ($db->inTransaction()) {
            $db->rollBack();
        }
        throw $e;
    }
    mail_notify($me, $other);
    return true;
}

function mail_friend_invite_page(string $id): never
{
    $title = 'Steam Friends';
    // The captcha of the sign-in form; public/captcha.php exists in 2009+ themes only.
    if (isset($_GET['captcha'])) {
        steam_captcha_image(is_string($_GET['captcha']) ? $_GET['captcha'] : '');
        exit;
    }
    mail_check_rate($title);
    $id = strtolower($id);
    $self = cms_root_path() . '/redirect/?ackfriendsinvite=' . rawurlencode($id);
    try {
        $invite = mail_invite_row($id, false);
        if ($invite) {
            $user = steam_user();
            $error = '';
            $post = mail_posted();
            $do = $post && is_string($_POST['do'] ?? null) ? $_POST['do'] : '';
            $field = static fn(string $k): string => is_string($_POST[$k] ?? null) ? $_POST[$k] : '';
            if ($do === 'signin') {
                [$ok, $error] = steam_store_login(trim($field('username')), $field('password'), $field('captchagid'), $field('captcha_text'), false);
                if ($ok) {
                    header('Location: ' . $self, true, 303);
                    exit;
                }
                $user = null;
            } elseif ($do === 'signout') {
                steam_logout();
                $user = null;
            } elseif ($do === 'accept' && $user && mail_invite_is_for($invite, $user)) {
                if (mail_invite_accept($id, $user)) {
                    mail_page($title, 'Invitation accepted', '<p>' . mail_h($invite['name']) . ' is now on your list of Friends on Steam.</p>'
                        . '<p>*You may safely close this window</p>');
                }
                mail_page($title, 'Steam Friends', '<p>This invitation could not be accepted.</p>', 409);
            }
            $intro = '<p><b>' . mail_h($invite['name']) . '</b> has invited you to join their list of Friends on Steam.</p>';
            if ($user && mail_invite_is_for($invite, $user)) {
                mail_page($title, 'Friend invitation', $intro . '<p>You are signed in as <b>' . mail_h($user['name']) . '</b>.</p>'
                    . mail_form($self, ['do' => 'accept'], '<p><input type="submit" value="Accept invitation"></p>'));
            }
            if ($user) {
                mail_page($title, 'Friend invitation', $intro . '<p>You are signed in as <b>' . mail_h($user['name'])
                    . '</b>, but the invitation was sent to an email address that this account does not have. Please sign in with the account that has it.</p>'
                    . mail_form($self, ['do' => 'signout'], '<p><input type="submit" value="Use another account"></p>'));
            }
            $captcha = '';
            if (steam_login_failures() >= STEAM_CAPTCHA_AFTER) {
                $gid = steam_captcha_new();
                $captcha = '<tr><td></td><td><img src="' . mail_h($self . '&captcha=' . $gid) . '" width="206" height="40" alt=""></td></tr>'
                    . '<tr><td>Characters above:</td><td><input type="text" name="captcha_text" size="24" autocomplete="off">'
                    . '<input type="hidden" name="captchagid" value="' . $gid . '"></td></tr>';
            }
            mail_page($title, 'Friend invitation', $intro
                . '<p>To accept, sign in with the Steam account that uses the email address this invitation was sent to.</p>'
                . ($error !== '' ? '<p><b>' . mail_h($error) . '</b></p>' : '')
                . mail_form($self, ['do' => 'signin'], '<table border="0" cellspacing="0" cellpadding="3">'
                    . '<tr><td>Account name:</td><td><input type="text" name="username" size="24" maxlength="64" value="' . mail_h($field('username')) . '"></td></tr>'
                    . '<tr><td>Password:</td><td><input type="password" name="password" size="24" maxlength="64" autocomplete="off"></td></tr>' . $captcha
                    . '<tr><td></td><td><input type="submit" value="Sign in"></td></tr></table>')
                . '<p>No Steam account yet? <a href="' . mail_h(cms_root_path()) . '/index.php?area=getsteamnow">Get Steam</a>, create an account with that email address, and open the link in the mail again.</p>');
        }
    } catch (PDOException $e) {
        error_log('mail links: ' . $e->getMessage());
    }
    mail_bad_link(true);
    mail_page($title, 'Friend invitation', '<p>This invitation is no longer valid.</p>'
        . '<p>It may have expired or may have been accepted already.</p>', 404);
}
