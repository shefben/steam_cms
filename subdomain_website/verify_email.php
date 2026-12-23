<?php
if (!defined('DOMAIN')) {
    require_once 'config.php';
}

require_once 'includes/functions.php';

startSession();
ensureUserEmailVerificationSchema();

$status = null;
$message = null;

$token = $_GET['token'] ?? '';
$email = $_GET['email'] ?? '';

if ($token !== '' && $email !== '') {
    $user = getUserByEmailVerificationToken($email, $token);
    if ($user) {
        if (!empty($user['email_verified'])) {
            $status = 'info';
            $message = 'Your email address has already been verified.';
        } elseif (markEmailVerified((int) $user['id'])) {
            $status = 'success';
            $message = 'Email verification complete! You can now log in with your credentials.';
        } else {
            $status = 'error';
            $message = 'We could not verify your email at this time. Please try again.';
        }
    } else {
        $status = 'error';
        $message = 'This verification link is invalid or has expired.';
    }
} else {
    $status = 'error';
    $message = 'Missing verification token or email address.';
}

if ($status && $message) {
    showMessage($message, $status);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Email Verification - <?= htmlspecialchars(getSiteDisplayName()) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
    <div class="container py-5">
        <div class="row justify-content-center">
            <div class="col-lg-6">
                <div class="card shadow-sm border-0">
                    <div class="card-body p-4">
                        <h1 class="h4 mb-3 text-center"><i class="fas fa-envelope-open-text text-primary"></i> Email Verification</h1>
                        <?php displayMessage(); ?>
                        <p class="text-center mb-4">Return to the <a href="index.php">login page</a> to continue.</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/js/all.min.js" defer></script>
</body>
</html>

