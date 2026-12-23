<?php
if (!defined('DOMAIN')) {
    require_once 'config.php';
}

require_once 'includes/functions.php';

startSession();
ensureUserEmailVerificationSchema();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = sanitizeInput($_POST['email'] ?? '');
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        showMessage('Enter a valid email address.', 'error');
    } else {
        $user = getUserByEmail($email);
        if ($user && empty($user['email_verified'])) {
            if (sendEmailVerificationMessage($user)) {
                showMessage('Verification email resent. Check your inbox.', 'success');
            } else {
                showMessage('Unable to resend verification email. Try again later.', 'error');
            }
        } else {
            showMessage('If the address exists and requires verification, an email will be sent shortly.', 'info');
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Resend Verification - <?= htmlspecialchars(getSiteDisplayName()) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
    <div class="container py-5">
        <div class="row justify-content-center">
            <div class="col-lg-5">
                <div class="card border-0 shadow-sm">
                    <div class="card-body p-4">
                        <h1 class="h4 mb-3 text-center"><i class="fas fa-paper-plane text-primary"></i> Resend Verification Email</h1>
                        <?php displayMessage(); ?>
                        <form method="POST" class="mt-3">
                            <div class="mb-3">
                                <label class="form-label">Email address</label>
                                <input type="email" name="email" class="form-control" required>
                            </div>
                            <button type="submit" class="btn btn-primary w-100">
                                <i class="fas fa-paper-plane"></i> Send Verification Link
                            </button>
                        </form>
                        <p class="text-center mt-3"><a href="index.php">Back to login</a></p>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/js/all.min.js" defer></script>
</body>
</html>

