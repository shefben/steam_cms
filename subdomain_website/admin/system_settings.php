<?php
/**
 * System Settings Management - Admin Panel
 */

if (!defined('DOMAIN')) {
    require_once '../config.php';
}

require_once '../includes/functions.php';
require_once __DIR__ . '/includes/admin_nav.php';
require_once '../includes/enhanced_functions.php';

startSession();

if (!isLoggedIn() || !isAdmin()) {
    redirect('../index.php');
}

$adminId = (int) $_SESSION['user_id'];

$settings = [
    'maintenance_mode' => getSystemSetting('maintenance_mode', 'false'),
    'billing_enabled' => getSystemSetting('billing_enabled', 'false'),
    'api_key_default_expiry' => getSystemSetting('api_key_default_expiry', 'forever'),
    'site_display_name' => getSiteDisplayName(),
    'site_logo_path' => getSystemSetting('site_logo_path'),
    'site_favicon_path' => getSystemSetting('site_favicon_path'),
    'smtp_enabled' => getSystemSetting('smtp_enabled', 'false'),
    'smtp_host' => getSystemSetting('smtp_host'),
    'smtp_port' => getSystemSetting('smtp_port', '587'),
    'smtp_username' => getSystemSetting('smtp_username'),
    'smtp_from_email' => getSystemSetting('smtp_from_email', 'noreply@' . DOMAIN),
    'smtp_from_name' => getSystemSetting('smtp_from_name', getSiteDisplayName() . ' Notifications'),
    'smtp_encryption' => getSystemSetting('smtp_encryption', 'tls'),
    'smtp_timeout' => getSystemSetting('smtp_timeout', '15'),
    'force_email_verification' => getSystemSetting('force_email_verification', 'false'),
    'allowed_dns_record_types' => getAllowedDnsRecordTypes(),
    'dns_cache_ttl' => getSystemSetting('dns_cache_ttl', getDnsCacheTtlSeconds()),
];

$expiryOptions = [
    '1_day' => '1 Day',
    '1_month' => '1 Month',
    '6_months' => '6 Months',
    '1_year' => '1 Year',
    'forever' => 'Never Expires',
];

$recordTypeOptions = ['A', 'AAAA', 'CNAME', 'REDIRECT', 'TXT', 'MX', 'NS', 'SRV'];
$encryptionOptions = [
    'tls' => 'TLS',
    'ssl' => 'SSL',
    'none' => 'None',
];

function moveSystemAsset(array $file, string $prefix): ?string
{
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        return null;
    }

    $tmpName = $file['tmp_name'];
    if (!is_uploaded_file($tmpName)) {
        return null;
    }

    $maxSize = 1024 * 1024;
    if (($file['size'] ?? 0) > $maxSize) {
        return null;
    }

    $mime = mime_content_type($tmpName) ?: '';
    $allowed = [
        'image/png' => 'png',
        'image/jpeg' => 'jpg',
        'image/svg+xml' => 'svg',
        'image/x-icon' => 'ico',
        'image/vnd.microsoft.icon' => 'ico',
    ];

    if (!array_key_exists($mime, $allowed)) {
        return null;
    }

    ensureSystemAssetDirectory();
    $basePath = getSystemAssetBasePath();
    $brandingDir = $basePath . '/branding';
    if (!is_dir($brandingDir)) {
        mkdir($brandingDir, 0755, true);
    }

    $extension = $allowed[$mime];
    $filename = sprintf('%s_%s.%s', $prefix, bin2hex(random_bytes(4)), $extension);
    $destination = $brandingDir . '/' . $filename;

    if (!move_uploaded_file($tmpName, $destination)) {
        return null;
    }

    return getSystemAssetBaseUrl() . '/branding/' . $filename;
}

function removeSystemAsset(?string $relativePath): void
{
    if ($relativePath === null || $relativePath === '') {
        return;
    }

    $normalized = ltrim($relativePath, '/');
    if (strpos($normalized, 'uploads/system/') !== 0) {
        return;
    }

    $fullPath = __DIR__ . '/../' . $normalized;
    if (file_exists($fullPath) && is_file($fullPath)) {
        @unlink($fullPath);
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    switch ($action) {
        case 'update_operations':
            $maintenance = isset($_POST['maintenance_mode']) && $_POST['maintenance_mode'] === '1' ? 'true' : 'false';
            $billing = isset($_POST['billing_enabled']) && $_POST['billing_enabled'] === '1' ? 'true' : 'false';

            setSystemSetting('maintenance_mode', $maintenance, $adminId);
            setSystemSetting('billing_enabled', $billing, $adminId);

            clearUserDomainRestrictionCache();

            $settings['maintenance_mode'] = $maintenance;
            $settings['billing_enabled'] = $billing;

            logActivity($adminId, 'settings_operations_updated', 'system_settings', null, null, [
                'maintenance_mode' => $maintenance,
                'billing_enabled' => $billing,
            ], $adminId);

            showMessage('Operational settings updated successfully.', 'success');
            break;

        case 'update_api':
            $expiry = $_POST['api_key_default_expiry'] ?? 'forever';
            if (!array_key_exists($expiry, $expiryOptions)) {
                $expiry = 'forever';
            }

            setSystemSetting('api_key_default_expiry', $expiry, $adminId);
            $settings['api_key_default_expiry'] = $expiry;

            logActivity($adminId, 'settings_api_updated', 'system_settings', null, null, [
                'api_key_default_expiry' => $expiry,
            ], $adminId);

            showMessage('API key policy updated.', 'success');
            break;

        case 'update_branding':
            $displayName = trim($_POST['site_display_name'] ?? '');
            if ($displayName === '') {
                $displayName = SITE_NAME;
            }

            setSystemSetting('site_display_name', $displayName, $adminId);
            $settings['site_display_name'] = $displayName;

            if (!empty($_POST['remove_logo'])) {
                removeSystemAsset($settings['site_logo_path']);
                setSystemSetting('site_logo_path', null, $adminId);
                $settings['site_logo_path'] = null;
            }

            if (!empty($_POST['remove_favicon'])) {
                removeSystemAsset($settings['site_favicon_path']);
                setSystemSetting('site_favicon_path', null, $adminId);
                $settings['site_favicon_path'] = null;
            }

            if (!empty($_FILES['site_logo']['name'])) {
                $newLogo = moveSystemAsset($_FILES['site_logo'], 'logo');
                if ($newLogo) {
                    removeSystemAsset($settings['site_logo_path']);
                    setSystemSetting('site_logo_path', $newLogo, $adminId);
                    $settings['site_logo_path'] = $newLogo;
                } else {
                    showMessage('Logo upload failed. Please ensure the file is a PNG, JPG, or SVG under 1MB.', 'error');
                }
            }

            if (!empty($_FILES['site_favicon']['name'])) {
                $newFavicon = moveSystemAsset($_FILES['site_favicon'], 'favicon');
                if ($newFavicon) {
                    removeSystemAsset($settings['site_favicon_path']);
                    setSystemSetting('site_favicon_path', $newFavicon, $adminId);
                    $settings['site_favicon_path'] = $newFavicon;
                } else {
                    showMessage('Favicon upload failed. Please ensure the file is an ICO, PNG, or SVG under 1MB.', 'error');
                }
            }

            showMessage('Branding settings saved.', 'success');
            break;

        case 'update_email_settings':
            $smtpEnabled = isset($_POST['smtp_enabled']) && $_POST['smtp_enabled'] === '1' ? 'true' : 'false';
            $forceVerification = isset($_POST['force_email_verification']) && $_POST['force_email_verification'] === '1' ? 'true' : 'false';

            $smtpHost = trim($_POST['smtp_host'] ?? '');
            $smtpPort = (int) ($_POST['smtp_port'] ?? 587);
            $smtpUsername = trim($_POST['smtp_username'] ?? '');
            $smtpFromEmail = trim($_POST['smtp_from_email'] ?? '');
            $smtpFromName = trim($_POST['smtp_from_name'] ?? '');
            $smtpEncryption = strtolower(trim($_POST['smtp_encryption'] ?? 'tls'));
            if (!array_key_exists($smtpEncryption, $encryptionOptions)) {
                $smtpEncryption = 'tls';
            }
            $smtpTimeout = (int) ($_POST['smtp_timeout'] ?? 15);
            if ($smtpTimeout <= 0) {
                $smtpTimeout = 15;
            }

            setSystemSetting('smtp_enabled', $smtpEnabled, $adminId);
            setSystemSetting('smtp_host', $smtpHost, $adminId);
            setSystemSetting('smtp_port', $smtpPort, $adminId);
            setSystemSetting('smtp_username', $smtpUsername, $adminId);
            if (filter_var($smtpFromEmail, FILTER_VALIDATE_EMAIL)) {
                setSystemSetting('smtp_from_email', $smtpFromEmail, $adminId);
            }
            if ($smtpFromName !== '') {
                setSystemSetting('smtp_from_name', $smtpFromName, $adminId);
            }
            setSystemSetting('smtp_encryption', $smtpEncryption, $adminId);
            setSystemSetting('smtp_timeout', $smtpTimeout, $adminId);
            setSystemSetting('force_email_verification', $forceVerification, $adminId);

            $settings['smtp_enabled'] = $smtpEnabled;
            $settings['smtp_host'] = $smtpHost;
            $settings['smtp_port'] = (string) $smtpPort;
            $settings['smtp_username'] = $smtpUsername;
            $settings['smtp_from_email'] = $smtpFromEmail;
            $settings['smtp_from_name'] = $smtpFromName;
            $settings['smtp_encryption'] = $smtpEncryption;
            $settings['smtp_timeout'] = (string) $smtpTimeout;
            $settings['force_email_verification'] = $forceVerification;

            $password = $_POST['smtp_password'] ?? '';
            if ($password !== '') {
                $encrypted = encryptSensitiveValue($password);
                if ($encrypted) {
                    setSystemSetting('smtp_password_encrypted', $encrypted, $adminId);
                }
            }

            showMessage('Email delivery settings updated.', 'success');
            break;

        case 'update_dns_settings':
            $selectedTypes = $_POST['allowed_record_types'] ?? [];
            $normalized = [];
            foreach ($selectedTypes as $type) {
                $upper = strtoupper(trim($type));
                if (in_array($upper, $recordTypeOptions, true)) {
                    $normalized[] = $upper;
                }
            }
            if (empty($normalized)) {
                $normalized = getDefaultAllowedDnsRecordTypes();
            }
            setSystemSetting('allowed_dns_record_types', json_encode(array_values(array_unique($normalized))), $adminId);
            $settings['allowed_dns_record_types'] = $normalized;

            $ttl = (int) ($_POST['dns_cache_ttl'] ?? getDnsCacheTtlSeconds());
            if ($ttl < 60) {
                $ttl = 60;
            }
            if ($ttl > 86400) {
                $ttl = 86400;
            }
            setSystemSetting('dns_cache_ttl', $ttl, $adminId);
            $settings['dns_cache_ttl'] = $ttl;

            showMessage('DNS settings saved successfully.', 'success');
            break;
    }
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>System Settings - <?= htmlspecialchars(getSiteDisplayName()) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        .admin-sidebar {
            min-height: 100vh;
            background: linear-gradient(180deg, #2c3e50 0%, #34495e 100%);
        }
        .admin-content {
            background: #f8f9fa;
            min-height: 100vh;
        }
        .nav-link {
            color: rgba(255,255,255,0.8) !important;
            transition: all 0.3s ease;
        }
        .nav-link:hover {
            color: white !important;
            background: rgba(255,255,255,0.1);
            border-radius: 5px;
        }
        .nav-link.active {
            color: white !important;
            background: rgba(255,255,255,0.2);
            border-radius: 5px;
        }
        .settings-card {
            border: none;
            box-shadow: 0 4px 15px rgba(0,0,0,0.08);
            border-radius: 12px;
        }
    </style>
</head>
<body>
    <div class="container-fluid">
        <div class="row">
            <div class="col-md-3 col-lg-2 admin-sidebar p-0">
                <?= renderAdminSidebar('system_settings'); ?>
            </div>
            <div class="col-md-9 col-lg-10 admin-content">
                <div class="p-4">
                    <div class="d-flex justify-content-between align-items-center mb-4">
                        <h1><i class="fas fa-sliders-h"></i> System Settings</h1>
                        <div class="text-muted">
                            <i class="fas fa-clock"></i> <?= date('Y-m-d H:i') ?>
                        </div>
                    </div>

                    <?php displayMessage(); ?>

                    <div class="row g-4">
                        <div class="col-lg-6">
                            <div class="card settings-card">
                                <div class="card-header bg-primary text-white">
                                    <h5 class="mb-0"><i class="fas fa-cogs"></i> Operational Controls</h5>
                                </div>
                                <div class="card-body">
                                    <form method="POST">
                                        <input type="hidden" name="action" value="update_operations">

                                        <div class="form-check form-switch mb-3">
                                            <input class="form-check-input" type="checkbox" id="maintenanceMode" name="maintenance_mode" value="1" <?= $settings['maintenance_mode'] === 'true' ? 'checked' : '' ?>>
                                            <label class="form-check-label" for="maintenanceMode">
                                                Enable maintenance mode
                                            </label>
                                            <div class="form-text">When enabled, end users will see the maintenance notice.</div>
                                        </div>

                                        <div class="form-check form-switch mb-4">
                                            <input class="form-check-input" type="checkbox" id="billingEnabled" name="billing_enabled" value="1" <?= $settings['billing_enabled'] === 'true' ? 'checked' : '' ?>>
                                            <label class="form-check-label" for="billingEnabled">
                                                Enable billing features
                                            </label>
                                            <div class="form-text">Controls whether billing limits are enforced for users.</div>
                                        </div>

                                        <button type="submit" class="btn btn-primary">
                                            <i class="fas fa-save"></i> Save Operational Settings
                                        </button>
                                    </form>
                                </div>
                            </div>
                        </div>

                        <div class="col-lg-6">
                            <div class="card settings-card">
                                <div class="card-header bg-dark text-white">
                                    <h5 class="mb-0"><i class="fas fa-key"></i> API Security</h5>
                                </div>
                                <div class="card-body">
                                    <form method="POST">
                                        <input type="hidden" name="action" value="update_api">

                                        <div class="mb-3">
                                            <label class="form-label">Default API key expiration</label>
                                            <select class="form-select" name="api_key_default_expiry">
                                                <?php foreach ($expiryOptions as $value => $label): ?>
                                                    <option value="<?= $value ?>" <?= $settings['api_key_default_expiry'] === $value ? 'selected' : '' ?>>
                                                        <?= $label ?>
                                                    </option>
                                                <?php endforeach; ?>
                                            </select>
                                            <div class="form-text">Admins can override per key during creation.</div>
                                        </div>

                                        <button type="submit" class="btn btn-dark">
                                            <i class="fas fa-save"></i> Update API Policy
                                        </button>
                                    </form>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="row g-4 mt-1">
                        <div class="col-xl-4 col-lg-6">
                            <div class="card settings-card h-100">
                                <div class="card-header bg-white">
                                    <h5 class="mb-0 text-primary"><i class="fas fa-paint-brush"></i> Branding & Identity</h5>
                                </div>
                                <div class="card-body">
                                    <form method="POST" enctype="multipart/form-data">
                                        <input type="hidden" name="action" value="update_branding">

                                        <div class="mb-3">
                                            <label class="form-label">Display name</label>
                                            <input type="text" class="form-control" name="site_display_name" value="<?= htmlspecialchars($settings['site_display_name']) ?>" maxlength="80">
                                            <div class="form-text">Shown across the public and administrative interfaces.</div>
                                        </div>

                                        <div class="mb-3">
                                            <label class="form-label">Logo</label>
                                            <input class="form-control" type="file" name="site_logo" accept="image/png,image/jpeg,image/svg+xml">
                                            <div class="form-text">PNG, JPG, or SVG up to 1MB.</div>
                                            <?php if (!empty($settings['site_logo_path'])): ?>
                                                <div class="mt-2">
                                                    <img src="<?= htmlspecialchars('/' . $settings['site_logo_path']) ?>" alt="Current logo" class="img-fluid" style="max-height: 60px;">
                                                    <div class="form-check mt-2">
                                                        <input class="form-check-input" type="checkbox" name="remove_logo" id="removeLogo" value="1">
                                                        <label class="form-check-label" for="removeLogo">Remove logo</label>
                                                    </div>
                                                </div>
                                            <?php endif; ?>
                                        </div>

                                        <div class="mb-3">
                                            <label class="form-label">Favicon</label>
                                            <input class="form-control" type="file" name="site_favicon" accept="image/png,image/x-icon,image/vnd.microsoft.icon,image/svg+xml">
                                            <div class="form-text">ICO, PNG, or SVG up to 1MB.</div>
                                            <?php if (!empty($settings['site_favicon_path'])): ?>
                                                <div class="mt-2 d-flex align-items-center gap-2">
                                                    <img src="<?= htmlspecialchars('/' . $settings['site_favicon_path']) ?>" alt="Current favicon" style="width:32px;height:32px;">
                                                    <div class="form-check">
                                                        <input class="form-check-input" type="checkbox" name="remove_favicon" id="removeFavicon" value="1">
                                                        <label class="form-check-label" for="removeFavicon">Remove favicon</label>
                                                    </div>
                                                </div>
                                            <?php endif; ?>
                                        </div>

                                        <button type="submit" class="btn btn-primary">
                                            <i class="fas fa-save"></i> Save Branding
                                        </button>
                                    </form>
                                </div>
                            </div>
                        </div>

                        <div class="col-xl-4 col-lg-6">
                            <div class="card settings-card h-100">
                                <div class="card-header bg-white">
                                    <h5 class="mb-0 text-primary"><i class="fas fa-envelope"></i> Email Delivery & Verification</h5>
                                </div>
                                <div class="card-body">
                                    <form method="POST">
                                        <input type="hidden" name="action" value="update_email_settings">

                                        <div class="form-check form-switch mb-3">
                                            <input class="form-check-input" type="checkbox" id="smtpEnabled" name="smtp_enabled" value="1" <?= $settings['smtp_enabled'] === 'true' ? 'checked' : '' ?>>
                                            <label class="form-check-label" for="smtpEnabled">Use custom SMTP server</label>
                                        </div>

                                        <div class="row g-2">
                                            <div class="col-8">
                                                <label class="form-label">SMTP host</label>
                                                <input type="text" name="smtp_host" class="form-control" value="<?= htmlspecialchars($settings['smtp_host'] ?? '') ?>">
                                            </div>
                                            <div class="col-4">
                                                <label class="form-label">Port</label>
                                                <input type="number" name="smtp_port" class="form-control" value="<?= htmlspecialchars($settings['smtp_port'] ?? '587') ?>">
                                            </div>
                                        </div>

                                        <div class="row g-2 mt-2">
                                            <div class="col-6">
                                                <label class="form-label">Username</label>
                                                <input type="text" name="smtp_username" class="form-control" value="<?= htmlspecialchars($settings['smtp_username'] ?? '') ?>">
                                            </div>
                                            <div class="col-6">
                                                <label class="form-label">Password</label>
                                                <input type="password" name="smtp_password" class="form-control" autocomplete="new-password" placeholder="Leave blank to keep current">
                                            </div>
                                        </div>

                                        <div class="row g-2 mt-2">
                                            <div class="col-6">
                                                <label class="form-label">Encryption</label>
                                                <select name="smtp_encryption" class="form-select">
                                                    <?php foreach ($encryptionOptions as $value => $label): ?>
                                                        <option value="<?= $value ?>" <?= $settings['smtp_encryption'] === $value ? 'selected' : '' ?>><?= $label ?></option>
                                                    <?php endforeach; ?>
                                                </select>
                                            </div>
                                            <div class="col-6">
                                                <label class="form-label">Timeout (s)</label>
                                                <input type="number" name="smtp_timeout" class="form-control" value="<?= htmlspecialchars($settings['smtp_timeout'] ?? '15') ?>">
                                            </div>
                                        </div>

                                        <div class="mt-3">
                                            <label class="form-label">From email</label>
                                            <input type="email" name="smtp_from_email" class="form-control" value="<?= htmlspecialchars($settings['smtp_from_email'] ?? '') ?>">
                                        </div>

                                        <div class="mt-3">
                                            <label class="form-label">From name</label>
                                            <input type="text" name="smtp_from_name" class="form-control" value="<?= htmlspecialchars($settings['smtp_from_name'] ?? '') ?>">
                                        </div>

                                        <div class="form-check form-switch mt-4 mb-3">
                                            <input class="form-check-input" type="checkbox" id="forceEmailVerification" name="force_email_verification" value="1" <?= $settings['force_email_verification'] === 'true' ? 'checked' : '' ?>>
                                            <label class="form-check-label" for="forceEmailVerification">Require email verification for new accounts</label>
                                            <div class="form-text">Users must confirm their email before logging in for the first time.</div>
                                        </div>

                                        <button type="submit" class="btn btn-primary">
                                            <i class="fas fa-save"></i> Save Email Settings
                                        </button>
                                    </form>
                                </div>
                            </div>
                        </div>

                        <div class="col-xl-4 col-lg-12">
                            <div class="card settings-card h-100">
                                <div class="card-header bg-white">
                                    <h5 class="mb-0 text-primary"><i class="fas fa-globe"></i> DNS Controls</h5>
                                </div>
                                <div class="card-body">
                                    <form method="POST">
                                        <input type="hidden" name="action" value="update_dns_settings">

                                        <div class="mb-3">
                                            <label class="form-label">Allowed record types</label>
                                            <div class="row">
                                                <?php foreach ($recordTypeOptions as $type): ?>
                                                    <div class="col-6">
                                                        <div class="form-check">
                                                            <input class="form-check-input" type="checkbox" name="allowed_record_types[]" id="type<?= $type ?>" value="<?= $type ?>" <?= in_array($type, $settings['allowed_dns_record_types'], true) ? 'checked' : '' ?>>
                                                            <label class="form-check-label" for="type<?= $type ?>"><?= $type ?></label>
                                                        </div>
                                                    </div>
                                                <?php endforeach; ?>
                                            </div>
                                            <div class="form-text">Applies to user-facing record creation and API operations.</div>
                                        </div>

                                        <div class="mb-3">
                                            <label class="form-label">DNS cache refresh interval (seconds)</label>
                                            <input type="number" class="form-control" name="dns_cache_ttl" value="<?= htmlspecialchars($settings['dns_cache_ttl']) ?>" min="60" max="86400">
                                            <div class="form-text">Caching reduces provider load. Cache is cleared when domains or records change.</div>
                                        </div>

                                        <button type="submit" class="btn btn-primary">
                                            <i class="fas fa-save"></i> Save DNS Settings
                                        </button>
                                    </form>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="row mt-4">
                        <div class="col-12">
                            <div class="alert alert-info">
                                <i class="fas fa-info-circle"></i> Changes are applied immediately and recorded in the audit log for transparency.
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
