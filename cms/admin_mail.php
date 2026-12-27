<?php
/**
 * Plain text mail through the mail server of Admin > Settings (smtp_host, smtp_port,
 * smtp_user, smtp_pass). Port 465 is encrypted from the start; on the others the
 * connection is encrypted when the server offers it.
 */
require_once __DIR__ . '/db.php';

function cms_mail_ready(): bool
{
    return trim((string)cms_get_setting('smtp_host', '')) !== '' && cms_mail_sender() !== '';
}

/** The sender: the support address, else the user of the mail server if that is an address. */
function cms_mail_sender(): string
{
    foreach (['supportemail', 'smtp_user'] as $key) {
        $address = trim((string)cms_get_setting($key, ''));
        if (filter_var($address, FILTER_VALIDATE_EMAIL)) {
            return $address;
        }
    }
    return '';
}

/** Sends a mail or throws a RuntimeException that says what the mail server answered. */
function cms_send_mail(string $to, string $subject, string $text): void
{
    $from = cms_mail_sender();
    if (!cms_mail_ready() || !filter_var($to, FILTER_VALIDATE_EMAIL)) {
        throw new RuntimeException('No mail server is set, or the address is not valid.');
    }
    $host = trim((string)cms_get_setting('smtp_host', ''));
    $port = (int)cms_get_setting('smtp_port', '') ?: 25;
    $user = (string)cms_get_setting('smtp_user', '');
    $pass = (string)cms_get_setting('smtp_pass', '');

    $context = stream_context_create(['ssl' => ['peer_name' => $host, 'SNI_enabled' => true]]);
    $line = @stream_socket_client(($port === 465 ? 'ssl://' : 'tcp://') . "$host:$port", $code, $error, 10, STREAM_CLIENT_CONNECT, $context);
    if (!$line) {
        throw new RuntimeException("Mail server $host:$port cannot be reached: $error");
    }
    stream_set_timeout($line, 15);
    /** Sends a command and returns the answer, which has to begin with $expect. */
    $say = function (?string $command, string $expect, string $name) use ($line): string {
        if ($command !== null) {
            fwrite($line, $command . "\r\n");
        }
        $answer = '';
        do {
            $row = fgets($line, 2048);
            if ($row === false) {
                throw new RuntimeException("Mail server gave no answer to $name");
            }
            $answer .= $row;
        } while (($row[3] ?? '') === '-');
        if (!str_starts_with($answer, $expect)) {
            throw new RuntimeException("Mail server refused $name: " . trim($answer));
        }
        return $answer;
    };
    try {
        $me = preg_replace('/[^A-Za-z0-9.-]/', '', (string)gethostname()) ?: 'localhost';
        $say(null, '220', 'the connection');
        $offers = $say("EHLO $me", '250', 'EHLO');
        if ($port !== 465 && stripos($offers, 'STARTTLS') !== false) {
            $say('STARTTLS', '220', 'STARTTLS');
            if (!@stream_socket_enable_crypto($line, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) {
                throw new RuntimeException('The connection to the mail server could not be encrypted');
            }
            $offers = $say("EHLO $me", '250', 'EHLO');
        }
        if ($user !== '' && preg_match('/^250[ -]AUTH\b/mi', $offers)) {
            $say('AUTH LOGIN', '334', 'the login');
            $say(base64_encode($user), '334', 'the user name');
            $say(base64_encode($pass), '235', 'the password');
        }
        $say("MAIL FROM:<$from>", '250', 'the sender');
        $say("RCPT TO:<$to>", '25', 'the address');
        $say('DATA', '354', 'the text');
        $head = "From: <$from>\r\nTo: <$to>\r\nSubject: =?UTF-8?B?" . base64_encode($subject) . "?=\r\nDate: " . date('r')
            . "\r\nMessage-ID: <" . bin2hex(random_bytes(12)) . '@' . substr(strrchr($from, '@'), 1) . ">\r\n"
            . "MIME-Version: 1.0\r\nContent-Type: text/plain; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\nAuto-Submitted: auto-generated\r\n\r\n";
        $say($head . chunk_split(base64_encode($text)) . '.', '250', 'the mail');
        fwrite($line, "QUIT\r\n");
    } finally {
        fclose($line);
    }
}
