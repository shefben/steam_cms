<?php
/**
 * account/validateemail?stoken=<token>: the link in the "verify your email
 * address" mail, at the address Valve's store used for it. .htaccess sends it here.
 */
require_once __DIR__ . '/cms/mail_links.php';

$token = $_POST['stoken'] ?? $_GET['stoken'] ?? '';
mail_verify_email_page(is_string($token) ? $token : '');
