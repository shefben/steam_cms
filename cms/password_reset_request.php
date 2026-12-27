<?php
/** "Forgot password?" of the admin login: mails a link to password_reset.php. */
require_once __DIR__ . '/password_reset.php';

try {
    if (!cms_mail_ready()) {
        cms_reset_page('Reset Password', '<p>This site cannot send mail yet, so it cannot send you a link.</p>'
            . '<p>Another administrator can give you a new password under Admin Users. To have links sent, fill in the mail server and the support email address under Settings.</p>');
        return;
    }
    $error = '';
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $email = is_string($_POST['email'] ?? null) ? trim($_POST['email']) : '';
        if (!is_string($_POST['csrf_token'] ?? null) || !cms_verify_csrf($_POST['csrf_token'])) {
            $error = 'This page is out of date. Please try again.';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = 'Please enter your email address.';
        } else {
            $mails = cms_reset_prepare($email);
            if ($mails === null) {
                http_response_code(429);
                $error = 'Too many requests. Please try again in an hour.';
            } else {
                // The same answer for every address, and before anything is sent: neither the
                // text nor the time it takes tells whether there is such an administrator.
                ignore_user_abort(true);
                session_write_close();
                while (ob_get_level()) ob_end_clean();
                ob_start();
                cms_reset_page('Reset Password', '<p>If an administrator has this address, a link is on its way. It works for an hour.</p>');
                header('Content-Encoding: none');
                header('Connection: close');
                header('Content-Length: ' . ob_get_length());
                ob_end_flush();
                flush();
                foreach ($mails as [$address, $text]) {
                    try {
                        cms_send_mail($address, 'New password for the admin panel', $text);
                    } catch (RuntimeException $e) {
                        cms_log_php_error('error', 'Password link not sent: ' . $e->getMessage(), __FILE__, __LINE__);
                    }
                }
                return;
            }
        }
    }
    cms_reset_page('Reset Password', ($error !== '' ? '<p class="error">' . htmlspecialchars($error) . '</p>' : '') . '<form method="post">
<input type="hidden" name="csrf_token" value="' . htmlspecialchars(cms_get_csrf_token()) . '">
<div><label for="email">Email</label><input type="email" name="email" id="email" autocomplete="email" required></div>
<div><button type="submit">Send Reset Link</button></div>
</form>');
} catch (PDOException $e) {
    error_log('password reset: ' . $e->getMessage());
    cms_database_unavailable(false);
}
