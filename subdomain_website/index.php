<?php
/**
 * Main Index Page - Subdomain Management System
 * Author: MiniMax Agent
 */

// Explicitly load config first
if (!defined('DOMAIN')) {
    require_once 'config.php';
}

require_once 'includes/functions.php';
require_once 'includes/captcha_generator.php';

startSession();

ensureUserEmailVerificationSchema();

$installLock = isUserPanelLockedByInstaller();

if ($installLock) {
    include 'maintenance.php';
    exit;
}

// Redirect if already logged in
if (isLoggedIn()) {
    redirect(isAdmin() ? 'admin/dashboard.php' : 'dashboard.php');
}

// Handle login
if ($_POST && isset($_POST['action']) && $_POST['action'] === 'login') {
    $username = sanitizeInput($_POST['username']);
    $password = $_POST['password'];
    
    $pdo = getDB();
    $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ? OR email = ?");
    $stmt->execute([$username, $username]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($user && password_verify($password, $user['password_hash'])) {
        if (isEmailVerificationRequired() && empty($user['email_verified'])) {
            sendEmailVerificationMessage($user);
            showMessage('Validate Email Before Logging in for the first time.', 'error');
        } else {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['is_admin'] = $user['is_admin'];

            logAuditEvent('login_success', 'users', $user['id'], null, [
                'username' => $user['username'],
                'is_admin' => $user['is_admin']
            ], $user['id']);

            redirect($user['is_admin'] ? 'admin/dashboard.php' : 'dashboard.php');
        }
    } else {
        // Log failed login attempt
        logAuditEvent('login_failed', null, null, null, [
            'attempted_username' => $username
        ]);
        
        showMessage('Invalid username or password', 'error');
    }
}

// Handle registration
$registrationData = ['username' => '', 'email' => ''];
if ($_POST && isset($_POST['action']) && $_POST['action'] === 'register') {
    $username = sanitizeInput($_POST['username']);
    $email = sanitizeInput($_POST['email']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    $ip_address = getClientIP();
    $captchaAnswer = trim($_POST['captcha_answer'] ?? '');

    $registrationData['username'] = $username;
    $registrationData['email'] = $email;

    $errors = [];

    if (strlen($username) < 3 || strlen($username) > 50) {
        $errors[] = 'Username must be 3-50 characters long';
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Invalid email address';
    }

    if (strlen($password) < 6) {
        $errors[] = 'Password must be at least 6 characters long';
    }

    if ($password !== $confirm_password) {
        $errors[] = 'Passwords do not match';
    }

    if ($captchaAnswer === '') {
        $errors[] = 'Please solve the visual math challenge.';
    } elseif (!VisualMathCaptcha::verify($captchaAnswer)) {
        $errors[] = 'Incorrect answer to the visual math challenge. Please try again.';
    }

    if (empty($errors)) {
        $pdo = getDB();

        $stmt = $pdo->prepare('SELECT id FROM users WHERE email = ? LIMIT 1');
        $stmt->execute([$email]);
        if ($stmt->fetch()) {
            $errors[] = 'Email address already registered.';
        }

        $stmt = $pdo->prepare('SELECT id FROM users WHERE username = ? LIMIT 1');
        $stmt->execute([$username]);
        if ($stmt->fetch()) {
            $errors[] = 'Username already taken.';
        }

        $stmt = $pdo->prepare('SELECT COUNT(*) FROM users WHERE ip_address = ?');
        $stmt->execute([$ip_address]);
        if ($stmt->fetchColumn() > 0) {
            $errors[] = 'An account has already been registered from this IP address.';
        }
    }

    if (empty($errors)) {
        $password_hash = password_hash($password, PASSWORD_DEFAULT);
        $pdo = getDB();
        $stmt = $pdo->prepare('INSERT INTO users (username, email, password_hash, ip_address) VALUES (?, ?, ?, ?)');

        if ($stmt->execute([$username, $email, $password_hash, $ip_address])) {
            $user_id = (int) $pdo->lastInsertId();

            logAuditEvent('user_registered', 'users', $user_id, null, [
                'username' => $username,
                'email' => $email
            ], $user_id);

            $newUser = [
                'id' => $user_id,
                'email' => $email,
                'username' => $username,
            ];
            sendEmailVerificationMessage($newUser);

            if (isEmailVerificationRequired()) {
                showMessage('Registration successful! Check your email to verify before logging in.', 'success');
            } else {
                showMessage('Registration successful! Please log in.', 'success');
            }
        } else {
            $errors[] = 'Registration failed. Please try again.';
        }
    }

    foreach ($errors as $error) {
        showMessage($error, 'error');
    }
}

$registrationCaptcha = [
    'image' => generateCaptchaImageUrl(),
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars(getSiteDisplayName()) ?> - Subdomain Management</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        .hero-section {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 80px 0;
        }
        .feature-card {
            transition: transform 0.3s ease;
            border: none;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
        }
        .feature-card:hover {
            transform: translateY(-5px);
        }
        .form-section {
            background: #f8f9fa;
            padding: 40px 0;
        }
        .nav-tabs .nav-link {
            color: #667eea;
            border: none;
            background: transparent;
        }
        .nav-tabs .nav-link.active {
            background: #667eea;
            color: white;
        }
    </style>
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg navbar-light bg-white shadow-sm">
        <div class="container">
            <a class="navbar-brand fw-bold text-primary" href="#">
                <i class="fas fa-globe"></i> <?= htmlspecialchars(getSiteDisplayName()) ?>
            </a>
            <div class="navbar-nav ms-auto">
                <a class="nav-link" href="#features">Features</a>
                <a class="nav-link" href="#login">Login</a>
            </div>
        </div>
    </nav>

    <!-- Hero Section -->
    <section class="hero-section text-center">
        <div class="container">
            <h1 class="display-4 fw-bold mb-4">Manage Your Subdomains</h1>
            <p class="lead mb-5">Create and manage up to 3 subdomains for <?= DOMAIN ?> with our easy-to-use platform</p>
            <a href="#login" class="btn btn-light btn-lg px-5">
                <i class="fas fa-rocket"></i> Get Started
            </a>
        </div>
    </section>

    <!-- Features Section -->
    <section id="features" class="py-5">
        <div class="container">
            <div class="row text-center mb-5">
                <div class="col-lg-12">
                    <h2 class="fw-bold">Why Choose Our Platform?</h2>
                    <p class="text-muted">Professional subdomain management made simple</p>
                </div>
            </div>
            <div class="row g-4">
                <div class="col-md-4">
                    <div class="card feature-card h-100 text-center p-4">
                        <div class="mb-3">
                            <i class="fas fa-tachometer-alt fa-3x text-primary"></i>
                        </div>
                        <h5>Fast Setup</h5>
                        <p class="text-muted">Create subdomains instantly with our Hurricane Electric DNS integration</p>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="card feature-card h-100 text-center p-4">
                        <div class="mb-3">
                            <i class="fas fa-shield-alt fa-3x text-success"></i>
                        </div>
                        <h5>Secure</h5>
                        <p class="text-muted">One account per IP/email with secure password protection</p>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="card feature-card h-100 text-center p-4">
                        <div class="mb-3">
                            <i class="fas fa-cogs fa-3x text-warning"></i>
                        </div>
                        <h5>Full Control</h5>
                        <p class="text-muted">Manage A, AAAA, and CNAME records with ease</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Login/Register Section -->
    <section id="login" class="form-section">
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-lg-8">
                    <div class="card shadow border-0">
                        <div class="card-body p-5">
                            <?php displayMessage(); ?>
                            
                            <ul class="nav nav-tabs mb-4" role="tablist">
                                <li class="nav-item" role="presentation">
                                    <button class="nav-link active" id="login-tab" data-bs-toggle="tab" data-bs-target="#login-form" type="button" role="tab">
                                        <i class="fas fa-sign-in-alt"></i> Login
                                    </button>
                                </li>
                                <li class="nav-item" role="presentation">
                                    <button class="nav-link" id="register-tab" data-bs-toggle="tab" data-bs-target="#register-form" type="button" role="tab">
                                        <i class="fas fa-user-plus"></i> Register
                                    </button>
                                </li>
                            </ul>
                            
                            <div class="tab-content">
                                <!-- Login Form -->
                                <div class="tab-pane fade show active" id="login-form" role="tabpanel">
                                    <form method="POST">
                                        <input type="hidden" name="action" value="login">
                                        <div class="mb-3">
                                            <label class="form-label">Username or Email</label>
                                            <div class="input-group">
                                                <span class="input-group-text"><i class="fas fa-user"></i></span>
                                                <input type="text" class="form-control" name="username" required>
                                            </div>
                                        </div>
                                        <div class="mb-3">
                                            <label class="form-label">Password</label>
                                            <div class="input-group">
                                                <span class="input-group-text"><i class="fas fa-lock"></i></span>
                                                <input type="password" class="form-control" name="password" required>
                                            </div>
                                        </div>
                                        <button type="submit" class="btn btn-primary w-100">
                                            <i class="fas fa-sign-in-alt"></i> Login
                                        </button>
                                    </form>
                                </div>
                                
                                <!-- Register Form -->
                                <div class="tab-pane fade" id="register-form" role="tabpanel">
                                    <form method="POST">
                                        <input type="hidden" name="action" value="register">
                                        <div class="mb-3">
                                            <label class="form-label">Username</label>
                                            <div class="input-group">
                                                <span class="input-group-text"><i class="fas fa-user"></i></span>
                                                <input type="text" class="form-control" name="username" value="<?= htmlspecialchars($registrationData['username']) ?>" required>
                                            </div>
                                        </div>
                                        <div class="mb-3">
                                            <label class="form-label">Email</label>
                                            <div class="input-group">
                                                <span class="input-group-text"><i class="fas fa-envelope"></i></span>
                                                <input type="email" class="form-control" name="email" value="<?= htmlspecialchars($registrationData['email']) ?>" required>
                                            </div>
                                        </div>
                                        <div class="mb-3">
                                            <label class="form-label">Password</label>
                                            <div class="input-group">
                                                <span class="input-group-text"><i class="fas fa-lock"></i></span>
                                                <input type="password" class="form-control" name="password" required>
                                            </div>
                                        </div>
                                        <div class="mb-3">
                                            <label class="form-label">Confirm Password</label>
                                            <div class="input-group">
                                                <span class="input-group-text"><i class="fas fa-lock"></i></span>
                                                <input type="password" class="form-control" name="confirm_password" required>
                                            </div>
                                        </div>
                                        <div class="mb-3">
                                            <label class="form-label">Solve the visual math challenge</label>
                                            <div class="d-flex align-items-center gap-3 flex-wrap">
                                                <img id="captchaImage" src="<?= htmlspecialchars($registrationCaptcha['image']) ?>" alt="Visual math captcha" class="rounded border" style="max-height: 90px;">
                                                <button type="button" class="btn btn-outline-secondary btn-sm" id="refreshCaptcha">
                                                    <i class="fas fa-sync-alt"></i> Refresh
                                                </button>
                                            </div>
                                            <input type="number" class="form-control mt-2" name="captcha_answer" placeholder="Enter the result" min="0" required>
                                            <div class="form-text">Solve the equation shown using the visual clues.</div>
                                        </div>
                                        <div class="alert alert-info">
                                            <small><i class="fas fa-info-circle"></i> One account per email. Email verification may be required before your first login.</small>
                                        </div>
                                        <button type="submit" class="btn btn-success w-100">
                                            <i class="fas fa-user-plus"></i> Register
                                        </button>
                                    </form>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <footer class="bg-dark text-white py-4 mt-5">
        <div class="container text-center">
            <p>&copy; <?= date('Y') ?> <?= htmlspecialchars(getSiteDisplayName()) ?>. All rights reserved.</p>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        (function () {
            const refreshButton = document.getElementById('refreshCaptcha');
            if (!refreshButton) {
                return;
            }

            refreshButton.addEventListener('click', function () {
                refreshButton.disabled = true;
                fetch('ajax/captcha.php', {cache: 'no-store'})
                    .then(response => response.json())
                    .then(data => {
                        if (data && data.success && data.imageUrl) {
                            const image = document.getElementById('captchaImage');
                            if (image) {
                                image.src = data.imageUrl;
                            }

                            const answerInput = document.querySelector('input[name="captcha_answer"]');
                            if (answerInput) {
                                answerInput.value = '';
                            }
                        }
                    })
                    .catch(() => {
                        const image = document.getElementById('captchaImage');
                        if (image) {
                            image.src = 'includes/captcha_generator.php?fallback=' + Date.now();
                        }
                    })
                    .finally(() => {
                        refreshButton.disabled = false;
                    });
            });
        })();
    </script>
</body>
</html>
