<?php
/**
 * Password Reset Handler
 * Author: MiniMax Agent
 */

// Explicitly load config first
if (!defined('DOMAIN')) {
    require_once 'config.php';
}

require_once 'includes/functions.php';

startSession();

$pdo = getDB();
$message = '';
$error = '';

// Handle password reset request
if ($_POST && isset($_POST['action']) && $_POST['action'] === 'request_reset') {
    $email = sanitizeInput($_POST['email']);
    
    if (filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $stmt = $pdo->prepare("SELECT id, username FROM users WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($user) {
            $reset_token = generateResetToken();
            $reset_expires = date('Y-m-d H:i:s', strtotime('+1 hour'));
            
            $stmt = $pdo->prepare("UPDATE users SET reset_token = ?, reset_expires = ? WHERE id = ?");
            
            if ($stmt->execute([$reset_token, $reset_expires, $user['id']])) {
                $reset_link = "http://" . $_SERVER['HTTP_HOST'] . "/reset_password.php?token=$reset_token";
                
                $siteNameEscaped = htmlspecialchars(getSiteDisplayName(), ENT_QUOTES, 'UTF-8');
                $email_subject = getSiteDisplayName() . " - Password Reset";
                $email_body = "
                <html>
                <body>
                    <h2>Password Reset Request</h2>
                    <p>Hello {$user['username']},</p>
                    <p>You have requested a password reset for your account at {$siteNameEscaped}.</p>
                    <p>Click the link below to reset your password:</p>
                    <p><a href='$reset_link'>Reset Password</a></p>
                    <p>This link will expire in 1 hour.</p>
                    <p>If you did not request this reset, please ignore this email.</p>
                    <p>Best regards,<br>{$siteNameEscaped} Team</p>
                </body>
                </html>
                ";
                
                if (sendEmail($email, $email_subject, $email_body)) {
                    $message = 'Password reset email sent! Please check your inbox.';
                } else {
                    $error = 'Failed to send reset email. Please try again.';
                }
            } else {
                $error = 'Failed to process reset request. Please try again.';
            }
        } else {
            // Don't reveal if email exists or not
            $message = 'If an account with that email exists, a reset link has been sent.';
        }
    } else {
        $error = 'Please enter a valid email address.';
    }
}

// Handle password reset with token
if ($_POST && isset($_POST['action']) && $_POST['action'] === 'reset_password') {
    $token = $_POST['token'];
    $new_password = $_POST['new_password'];
    $confirm_password = $_POST['confirm_password'];
    
    if (strlen($new_password) < 6) {
        $error = 'Password must be at least 6 characters long.';
    } elseif ($new_password !== $confirm_password) {
        $error = 'Passwords do not match.';
    } else {
        $stmt = $pdo->prepare("SELECT id FROM users WHERE reset_token = ? AND reset_expires > NOW()");
        $stmt->execute([$token]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($user) {
            $password_hash = password_hash($new_password, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("UPDATE users SET password_hash = ?, reset_token = NULL, reset_expires = NULL WHERE id = ?");
            
            if ($stmt->execute([$password_hash, $user['id']])) {
                $message = 'Password reset successfully! You can now log in with your new password.';
            } else {
                $error = 'Failed to reset password. Please try again.';
            }
        } else {
            $error = 'Invalid or expired reset token.';
        }
    }
}

// Check if token is valid for reset form
$token = $_GET['token'] ?? $_POST['token'] ?? '';
$valid_token = false;

if ($token) {
    $stmt = $pdo->prepare("SELECT id FROM users WHERE reset_token = ? AND reset_expires > NOW()");
    $stmt->execute([$token]);
    $valid_token = $stmt->fetch(PDO::FETCH_ASSOC) !== false;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Password Reset - <?= htmlspecialchars(getSiteDisplayName()) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        .reset-section {
            background: #f8f9fa;
            min-height: 100vh;
            display: flex;
            align-items: center;
        }
        .card {
            border: none;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
        }
    </style>
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg navbar-light bg-white shadow-sm">
        <div class="container">
            <a class="navbar-brand fw-bold text-primary" href="index.php">
                <i class="fas fa-globe"></i> <?= htmlspecialchars(getSiteDisplayName()) ?>
            </a>
            <div class="navbar-nav ms-auto">
                <a class="nav-link" href="index.php">Back to Login</a>
            </div>
        </div>
    </nav>

    <section class="reset-section">
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-md-6 col-lg-4">
                    <div class="card">
                        <div class="card-body p-4">
                            <div class="text-center mb-4">
                                <i class="fas fa-key fa-3x text-primary mb-3"></i>
                                <h3>Password Reset</h3>
                            </div>
                            
                            <?php if ($message): ?>
                                <div class="alert alert-success">
                                    <i class="fas fa-check-circle"></i> <?= htmlspecialchars($message) ?>
                                </div>
                                <?php if (!$token): ?>
                                    <div class="text-center">
                                        <a href="index.php" class="btn btn-primary">
                                            <i class="fas fa-sign-in-alt"></i> Back to Login
                                        </a>
                                    </div>
                                <?php endif; ?>
                            <?php elseif ($error): ?>
                                <div class="alert alert-danger">
                                    <i class="fas fa-exclamation-triangle"></i> <?= htmlspecialchars($error) ?>
                                </div>
                            <?php endif; ?>
                            
                            <?php if (!$message): ?>
                                <?php if ($token && $valid_token): ?>
                                    <!-- Reset Password Form -->
                                    <form method="POST">
                                        <input type="hidden" name="action" value="reset_password">
                                        <input type="hidden" name="token" value="<?= htmlspecialchars($token) ?>">
                                        <div class="mb-3">
                                            <label class="form-label">New Password</label>
                                            <div class="input-group">
                                                <span class="input-group-text"><i class="fas fa-lock"></i></span>
                                                <input type="password" class="form-control" name="new_password" required>
                                            </div>
                                        </div>
                                        <div class="mb-3">
                                            <label class="form-label">Confirm Password</label>
                                            <div class="input-group">
                                                <span class="input-group-text"><i class="fas fa-lock"></i></span>
                                                <input type="password" class="form-control" name="confirm_password" required>
                                            </div>
                                        </div>
                                        <button type="submit" class="btn btn-primary w-100">
                                            <i class="fas fa-save"></i> Reset Password
                                        </button>
                                    </form>
                                <?php elseif ($token && !$valid_token): ?>
                                    <div class="alert alert-danger">
                                        <i class="fas fa-clock"></i> This reset link has expired or is invalid.
                                    </div>
                                    <div class="text-center">
                                        <a href="reset_password.php" class="btn btn-primary">
                                            <i class="fas fa-redo"></i> Request New Reset
                                        </a>
                                    </div>
                                <?php else: ?>
                                    <!-- Request Reset Form -->
                                    <form method="POST">
                                        <input type="hidden" name="action" value="request_reset">
                                        <div class="mb-3">
                                            <label class="form-label">Email Address</label>
                                            <div class="input-group">
                                                <span class="input-group-text"><i class="fas fa-envelope"></i></span>
                                                <input type="email" class="form-control" name="email" placeholder="Enter your email" required>
                                            </div>
                                        </div>
                                        <button type="submit" class="btn btn-primary w-100">
                                            <i class="fas fa-paper-plane"></i> Send Reset Link
                                        </button>
                                    </form>
                                    <div class="text-center mt-3">
                                        <small class="text-muted">
                                            Remember your password? <a href="index.php">Back to Login</a>
                                        </small>
                                    </div>
                                <?php endif; ?>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>