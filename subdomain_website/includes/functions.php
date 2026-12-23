<?php
/**
 * Core Functions for Subdomain Management System
 * Author: MiniMax Agent
 */

$configPath = __DIR__ . '/../config.php';
if (file_exists($configPath)) {
    require_once $configPath;
}

$defaultConfig = [
    'SITE_NAME' => 'Subdomain Manager',
    'DOMAIN' => 'localhost',
    'DB_HOST' => '',
    'DB_PORT' => '3306',
    'DB_NAME' => '',
    'DB_USER' => '',
    'DB_PASS' => '',
];

foreach ($defaultConfig as $constant => $value) {
    if (!defined($constant)) {
        define($constant, $value);
    }
}

error_reporting(E_ALL);
ini_set('display_errors', '0');

initializeSystemErrorHandling();

function isInstallerPresent(): bool {
    static $cached = null;

    if ($cached !== null) {
        return $cached;
    }

    $cached = file_exists(__DIR__ . '/../install.php');
    return $cached;
}

function enforceInstallerRemovalForAdmin(): void
{
    if (!isInstallerPresent()) {
        return;
    }

    http_response_code(503);

    echo '<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8">';
    echo '<meta name="viewport" content="width=device-width, initial-scale=1.0">';
    echo '<title>Security Warning</title>';
    echo '<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">';
    echo '<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">';
    echo '</head><body class="bg-dark text-white">';
    echo '<div class="container py-5">';
    echo '<div class="alert alert-danger shadow-lg">';
    echo '<h2 class="mb-3"><i class="fas fa-exclamation-triangle"></i> Critical Security Warning</h2>';
    echo '<p class="lead">Access to the admin panel is blocked because <code>install.php</code> still exists on the server.</p>';
    echo '<hr class="border-light">';
    echo '<p class="mb-0">Please delete the installation script immediately to re-enable administrative access.</p>';
    echo '</div>';
    echo '</div>';
    echo '</body></html>';
    exit;
}

function isUserPanelLockedByInstaller(): bool
{
    return isInstallerPresent();
}

// Database connection
function getDB() {
    if (defined('INSTALLER_MODE') && INSTALLER_MODE) {
        throw new Exception('Database access is unavailable during installation.');
    }

    if (!defined('DB_HOST') || DB_HOST === '' || !defined('DB_NAME') || DB_NAME === '') {
        throw new Exception('Database configuration is missing.');
    }

    static $pdo = null;
    if ($pdo === null) {
        try {
            $dsn = 'mysql:host=' . DB_HOST . ';port=' . DB_PORT . ';dbname=' . DB_NAME;
            $pdo = new PDO($dsn, DB_USER, DB_PASS);
            $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        } catch (PDOException $e) {
            throw new Exception('Database connection failed: ' . $e->getMessage(), (int) $e->getCode(), $e);
        }
    }

    return $pdo;
}

// Session management
function startSession() {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
}

// Check if user is logged in
function isLoggedIn() {
    startSession();
    return isset($_SESSION['user_id']);
}

// Check if user is admin
function isAdmin() {
    startSession();
    return isset($_SESSION['is_admin']) && $_SESSION['is_admin'];
}

// Get current user
function getCurrentUser() {
    if (!isLoggedIn()) return null;
    
    $pdo = getDB();
    $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    return $stmt->fetch(PDO::FETCH_ASSOC);
}

function getEncryptionKey(): string
{
    $rawKey = defined('SECRET_KEY') ? (string) SECRET_KEY : '';
    if ($rawKey === '') {
        $rawKey = hash('sha256', __FILE__);
    }

    return hash('sha256', $rawKey, true);
}

function encryptSensitiveValue(?string $value): ?string
{
    if ($value === null || $value === '') {
        return null;
    }

    $key = getEncryptionKey();
    $iv = random_bytes(16);
    $encrypted = openssl_encrypt($value, 'AES-256-CBC', $key, OPENSSL_RAW_DATA, $iv);

    if ($encrypted === false) {
        return null;
    }

    return base64_encode($iv . $encrypted);
}

function decryptSensitiveValue(?string $value): ?string
{
    if ($value === null || $value === '') {
        return null;
    }

    $decoded = base64_decode($value, true);
    if ($decoded === false || strlen($decoded) < 17) {
        return null;
    }

    $iv = substr($decoded, 0, 16);
    $ciphertext = substr($decoded, 16);
    $key = getEncryptionKey();

    $decrypted = openssl_decrypt($ciphertext, 'AES-256-CBC', $key, OPENSSL_RAW_DATA, $iv);

    return $decrypted === false ? null : $decrypted;
}

function getSiteDisplayName(): string
{
    $name = getSystemSetting('site_display_name', SITE_NAME);
    $name = trim((string) $name);

    return $name !== '' ? $name : SITE_NAME;
}

function getSystemAssetBasePath(): string
{
    return __DIR__ . '/../uploads/system';
}

function getSystemAssetBaseUrl(): string
{
    return 'uploads/system';
}

function ensureSystemAssetDirectory(): void
{
    $basePath = getSystemAssetBasePath();
    if (!is_dir($basePath)) {
        mkdir($basePath, 0755, true);
    }
}

function buildSystemAssetUrl(?string $relativePath): ?string
{
    if ($relativePath === null || $relativePath === '') {
        return null;
    }

    $trimmed = ltrim($relativePath, '/');
    return $trimmed === '' ? null : $trimmed;
}

function getSiteLogoUrl(): ?string
{
    $stored = getSystemSetting('site_logo_path');
    $url = buildSystemAssetUrl($stored);

    return $url;
}

function getSiteFaviconUrl(): ?string
{
    $stored = getSystemSetting('site_favicon_path');
    $url = buildSystemAssetUrl($stored);

    return $url;
}

function getDefaultAllowedDnsRecordTypes(): array
{
    return ['A', 'AAAA', 'CNAME', 'REDIRECT'];
}

function getAllowedDnsRecordTypes(): array
{
    $raw = getSystemSetting('allowed_dns_record_types');

    if ($raw === null || $raw === '') {
        return getDefaultAllowedDnsRecordTypes();
    }

    $decoded = json_decode($raw, true);
    if (!is_array($decoded)) {
        return getDefaultAllowedDnsRecordTypes();
    }

    $types = [];
    foreach ($decoded as $entry) {
        $normalized = strtoupper(trim((string) $entry));
        if ($normalized !== '') {
            $types[] = $normalized;
        }
    }

    $types = array_values(array_unique($types));

    return !empty($types) ? $types : getDefaultAllowedDnsRecordTypes();
}

function isEmailVerificationRequired(): bool
{
    return getSystemSetting('force_email_verification', 'false') === 'true';
}

function isSmtpEnabled(): bool
{
    return getSystemSetting('smtp_enabled', 'false') === 'true';
}

function getSmtpSettings(): array
{
    $settings = [
        'host' => getSystemSetting('smtp_host'),
        'port' => (int) getSystemSetting('smtp_port', 587),
        'username' => getSystemSetting('smtp_username'),
        'password' => decryptSensitiveValue(getSystemSetting('smtp_password_encrypted')),
        'from_email' => getSystemSetting('smtp_from_email', 'noreply@' . DOMAIN),
        'from_name' => getSystemSetting('smtp_from_name', getSiteDisplayName() . ' Notifications'),
        'encryption' => strtolower(getSystemSetting('smtp_encryption', 'tls')),
        'timeout' => (int) getSystemSetting('smtp_timeout', 15),
    ];

    if (!in_array($settings['encryption'], ['ssl', 'tls', 'none'], true)) {
        $settings['encryption'] = 'tls';
    }

    return $settings;
}

function buildEmailHeaders(string $fromName, string $fromEmail, bool $isHtml, array $extra = []): string
{
    $headers = [];
    $headers[] = 'From: ' . sprintf('"%s" <%s>', addslashes($fromName), $fromEmail);
    $headers[] = 'Reply-To: ' . $fromEmail;
    $headers[] = 'X-Mailer: PHP/' . phpversion();
    $headers[] = 'Content-Type: ' . ($isHtml ? 'text/html' : 'text/plain') . '; charset=UTF-8';

    foreach ($extra as $header => $value) {
        $headers[] = $header . ': ' . $value;
    }

    return implode("\r\n", $headers);
}

function sendEmail(string $to, string $subject, string $message, array $options = []): bool
{
    $isHtml = !empty($options['is_html']);
    $fromEmail = $options['from_email'] ?? getSystemSetting('smtp_from_email', 'noreply@' . DOMAIN);
    $fromName = $options['from_name'] ?? getSystemSetting('smtp_from_name', getSiteDisplayName() . ' Notifications');

    if (!filter_var($fromEmail, FILTER_VALIDATE_EMAIL)) {
        $fromEmail = 'noreply@' . DOMAIN;
    }

    $headers = buildEmailHeaders($fromName, $fromEmail, $isHtml, $options['headers'] ?? []);

    if (isSmtpEnabled()) {
        return sendEmailViaSmtp($to, $subject, $message, $isHtml, $headers);
    }

    return mail($to, $subject, $message, $headers);
}

function sendEmailViaSmtp(string $to, string $subject, string $message, bool $isHtml, string $headers): bool
{
    $settings = getSmtpSettings();
    $host = $settings['host'];
    if (!$host) {
        return false;
    }

    $port = $settings['port'] ?: 587;
    $timeout = $settings['timeout'] ?: 15;
    $encryption = $settings['encryption'];
    $transport = $encryption === 'ssl' ? 'ssl://' . $host : $host;

    $connection = @stream_socket_client($transport . ':' . $port, $errno, $errstr, $timeout, STREAM_CLIENT_CONNECT);
    if (!$connection) {
        error_log('SMTP connection failed: ' . $errstr);
        return false;
    }

    stream_set_timeout($connection, $timeout);

    $read = static function ($stream) {
        $response = '';
        while (($line = fgets($stream, 515)) !== false) {
            $response .= $line;
            if (isset($line[3]) && $line[3] === ' ') {
                break;
            }
        }
        return $response;
    };

    $write = static function ($stream, $command) use ($read) {
        fwrite($stream, $command . "\r\n");
        return $read($stream);
    };

    $response = $read($connection);
    if (strpos($response, '220') !== 0) {
        fclose($connection);
        return false;
    }

    $ehloHost = DOMAIN ?: 'localhost';
    $response = $write($connection, 'EHLO ' . $ehloHost);
    if (strpos($response, '250') !== 0) {
        fclose($connection);
        return false;
    }

    if ($encryption === 'tls') {
        $write($connection, 'STARTTLS');
        if (!stream_socket_enable_crypto($connection, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) {
            fclose($connection);
            return false;
        }
        $response = $write($connection, 'EHLO ' . $ehloHost);
        if (strpos($response, '250') !== 0) {
            fclose($connection);
            return false;
        }
    }

    if (!empty($settings['username']) && !empty($settings['password'])) {
        $write($connection, 'AUTH LOGIN');
        $write($connection, base64_encode($settings['username']));
        $authResponse = $write($connection, base64_encode($settings['password']));
        if (strpos($authResponse, '235') !== 0) {
            fclose($connection);
            return false;
        }
    }

    $from = $settings['from_email'] ?: ('noreply@' . DOMAIN);
    $write($connection, 'MAIL FROM: <' . $from . '>');
    $response = $write($connection, 'RCPT TO: <' . $to . '>');
    if (strpos($response, '250') !== 0 && strpos($response, '251') !== 0) {
        fclose($connection);
        return false;
    }

    $write($connection, 'DATA');
    $payload = '';
    $payload .= 'To: <' . $to . ">\r\n";
    $payload .= 'Subject: ' . $subject . "\r\n";
    $payload .= $headers . "\r\n\r\n";
    $payload .= $message;
    $payload .= "\r\n.";
    fwrite($connection, $payload . "\r\n");
    $finalResponse = $read($connection);
    $write($connection, 'QUIT');
    fclose($connection);

    return strpos($finalResponse, '250') === 0;
}

// Utility functions
function generateResetToken() {
    return bin2hex(random_bytes(32));
}

function getClientIP() {
    $ipKeys = ['HTTP_CLIENT_IP', 'HTTP_X_FORWARDED_FOR', 'REMOTE_ADDR'];
    foreach ($ipKeys as $key) {
        if (array_key_exists($key, $_SERVER) === true) {
            foreach (explode(',', $_SERVER[$key]) as $ip) {
                $ip = trim($ip);
                if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) !== false) {
                    return $ip;
                }
            }
        }
    }
    return $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
}

function sanitizeInput($input) {
    return htmlspecialchars(trim($input), ENT_QUOTES, 'UTF-8');
}

function validateSubdomain($subdomain) {
    return preg_match('/^[a-zA-Z0-9]([a-zA-Z0-9\-]*[a-zA-Z0-9])?$/', $subdomain) && strlen($subdomain) <= 63;
}

function validateIP($ip) {
    return filter_var($ip, FILTER_VALIDATE_IP) !== false;
}

function validateDomain($domain) {
    return filter_var($domain, FILTER_VALIDATE_DOMAIN) !== false;
}

function buildFullDomainName(string $subdomain, string $rootDomain, bool $isWildcard = false): string {
    $rootDomain = rtrim($rootDomain, '.');
    $subdomain = trim($subdomain);

    if ($isWildcard) {
        $trimmed = ltrim($subdomain, '*.');
        $subdomain = '*';
        if ($trimmed !== '' && $trimmed !== '@') {
            $subdomain .= '.' . rtrim($trimmed, '.');
        }
    }

    if ($subdomain === '' || $subdomain === '@') {
        return $rootDomain;
    }

    $normalizedSubdomain = rtrim($subdomain, '.');
    $normalizedRoot = strtolower($rootDomain);
    $normalizedHost = strtolower($normalizedSubdomain);

    if ($normalizedHost === $normalizedRoot) {
        return $rootDomain;
    }

    if (substr($normalizedHost, -strlen('.' . $normalizedRoot)) === '.' . $normalizedRoot) {
        return $normalizedSubdomain;
    }

    return $normalizedSubdomain . '.' . $rootDomain;
}

function domainHasProviderApiAccess(array $domain): bool {
    $provider = strtolower((string)($domain['dns_provider'] ?? ''));
    if ($provider !== 'porkbun') {
        return true;
    }

    $credentials = $domain['provider_credentials'] ?? [];
    if (is_string($credentials) && $credentials !== '') {
        $decoded = json_decode($credentials, true);
        $credentials = is_array($decoded) ? $decoded : [];
    } elseif (!is_array($credentials)) {
        $credentials = [];
    }

    if (empty($credentials['api_key']) || empty($credentials['secret_key'])) {
        return false;
    }

    $errorMessage = strtolower((string)($domain['sync_error'] ?? ''));
    $status = strtolower((string)($domain['provider_status'] ?? ''));

    $apiDisabledPatterns = [
        'api access has not been enabled',
        'has not been enabled for the dns api',
        'has not been enabled for this service',
        'please enable the api',
        'enable api access for this domain',
        'enable the api for this domain',
        'api access is not enabled',
    ];

    foreach ($apiDisabledPatterns as $pattern) {
        if ($pattern !== '' && strpos($errorMessage, $pattern) !== false) {
            return false;
        }
    }

    if ($status === 'error' && strpos($errorMessage, 'api') !== false) {
        if (strpos($errorMessage, 'enable') !== false || strpos($errorMessage, 'enabled') !== false) {
            return false;
        }
    }

    $normalizedDomain = strtolower(rtrim((string)($domain['domain_name'] ?? ''), '.'));
    $allowListKeys = ['domains_with_api_access', 'allowed_domains', 'api_domains'];
    foreach ($allowListKeys as $key) {
        if (!array_key_exists($key, $credentials)) {
            continue;
        }

        $allowed = $credentials[$key];
        if (is_string($allowed) && $allowed !== '') {
            $decodedAllowed = json_decode($allowed, true);
            if (is_array($decodedAllowed)) {
                $allowed = $decodedAllowed;
            }
        }

        if (!is_array($allowed)) {
            continue;
        }

        $normalizedAllowed = array_map(static function ($value) {
            return strtolower(rtrim((string)$value, '.'));
        }, $allowed);

        if (!in_array($normalizedDomain, $normalizedAllowed, true)) {
            return false;
        }
    }

    return true;
}

function getActiveRootDomains(): array {
    $pdo = getDB();
    $stmt = $pdo->query("SELECT id, domain_name, dns_provider, provider_status, sync_error, provider_credentials FROM available_domains WHERE is_active = 1 ORDER BY domain_name");
    $domains = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $domains = array_values(array_filter($domains, 'domainHasProviderApiAccess'));

    if (empty($domains) && defined('DOMAIN') && DOMAIN !== '') {
        $domains[] = [
            'id' => null,
            'domain_name' => rtrim(DOMAIN, '.'),
            'dns_provider' => 'hurricane_electric',
            'provider_status' => null,
            'sync_error' => null,
            'provider_credentials' => [],
        ];
    }

    foreach ($domains as &$domain) {
        $domain['domain_name'] = rtrim((string)($domain['domain_name'] ?? ''), '.');
        $domain['dns_provider'] = strtolower($domain['dns_provider'] ?? 'hurricane_electric');
        unset($domain['provider_credentials'], $domain['provider_status'], $domain['sync_error']);
    }
    unset($domain);

    return $domains;
}

function isUserBanned(int $userId): bool {
    try {
        $pdo = getDB();
        $stmt = $pdo->prepare('SELECT is_banned FROM users WHERE id = ? LIMIT 1');
        $stmt->execute([$userId]);
        $result = $stmt->fetchColumn();

        return (bool) $result;
    } catch (PDOException $e) {
        if (stripos($e->getMessage(), 'is_banned') !== false) {
            return false;
        }
        throw $e;
    }
}

function &userDomainRestrictionCacheStorage(): array {
    static $cache = [];
    return $cache;
}

function &userGroupCacheStorage(): array
{
    static $cache = [];
    return $cache;
}

function clearUserDomainRestrictionCache(?int $userId = null): void {
    $cache =& userDomainRestrictionCacheStorage();
    $groupCache =& userGroupCacheStorage();

    if ($userId === null) {
        $cache = [];
        $groupCache = [];
        return;
    }

    unset($cache[$userId]);
    unset($groupCache[$userId]);
}

function ensureGroupInfrastructure(): void
{
    static $ensured = false;

    if ($ensured) {
        return;
    }

    $pdo = getDB();

    $pdo->exec(
        "CREATE TABLE IF NOT EXISTS admin_groups (
            id INT AUTO_INCREMENT PRIMARY KEY,
            group_name VARCHAR(100) NOT NULL UNIQUE,
            description TEXT NULL,
            is_active BOOLEAN DEFAULT TRUE,
            created_by INT NULL,
            updated_by INT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL,
            FOREIGN KEY (updated_by) REFERENCES users(id) ON DELETE SET NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
    );

    $pdo->exec(
        "CREATE TABLE IF NOT EXISTS group_domain_rules (
            id INT AUTO_INCREMENT PRIMARY KEY,
            group_id INT NOT NULL,
            domain_id INT NOT NULL,
            rule_type ENUM('allow','deny') NOT NULL DEFAULT 'allow',
            created_by INT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            UNIQUE KEY unique_rule (group_id, domain_id, rule_type),
            FOREIGN KEY (group_id) REFERENCES admin_groups(id) ON DELETE CASCADE,
            FOREIGN KEY (domain_id) REFERENCES available_domains(id) ON DELETE CASCADE,
            FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
    );

    $pdo->exec(
        "CREATE TABLE IF NOT EXISTS group_dns_rules (
            id INT AUTO_INCREMENT PRIMARY KEY,
            group_id INT NOT NULL,
            dns_type VARCHAR(16) NOT NULL,
            rule_type ENUM('allow','deny') NOT NULL DEFAULT 'allow',
            created_by INT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            UNIQUE KEY unique_dns_rule (group_id, dns_type, rule_type),
            FOREIGN KEY (group_id) REFERENCES admin_groups(id) ON DELETE CASCADE,
            FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
    );

    $pdo->exec(
        "CREATE TABLE IF NOT EXISTS user_group_memberships (
            id INT AUTO_INCREMENT PRIMARY KEY,
            group_id INT NOT NULL,
            user_id INT NOT NULL,
            assigned_by INT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            UNIQUE KEY unique_membership (group_id, user_id),
            FOREIGN KEY (group_id) REFERENCES admin_groups(id) ON DELETE CASCADE,
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
            FOREIGN KEY (assigned_by) REFERENCES users(id) ON DELETE SET NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
    );

    $ensured = true;
}

function getUserGroupIds(int $userId): array
{
    ensureGroupInfrastructure();

    $groupCache =& userGroupCacheStorage();
    if (array_key_exists($userId, $groupCache)) {
        return $groupCache[$userId];
    }

    try {
        $pdo = getDB();
        $stmt = $pdo->prepare(
            'SELECT gm.group_id
             FROM user_group_memberships gm
             INNER JOIN admin_groups g ON gm.group_id = g.id
             WHERE gm.user_id = ? AND g.is_active = 1'
        );
        $stmt->execute([$userId]);
        $groupIds = array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN) ?: []);
    } catch (PDOException $e) {
        if (stripos($e->getMessage(), 'user_group_memberships') !== false) {
            $groupIds = [];
        } else {
            throw $e;
        }
    }

    $groupCache[$userId] = $groupIds;
    return $groupIds;
}

function getGroupDomainRules(array $groupIds): array
{
    if (empty($groupIds)) {
        return ['allow' => [], 'deny' => []];
    }

    ensureGroupInfrastructure();

    $placeholders = implode(',', array_fill(0, count($groupIds), '?'));
    $pdo = getDB();
    $stmt = $pdo->prepare(
        "SELECT domain_id, rule_type FROM group_domain_rules WHERE group_id IN ($placeholders)"
    );
    $stmt->execute($groupIds);

    $allow = [];
    $deny = [];
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        if ($row['domain_id'] === null) {
            continue;
        }
        $domainId = (int) $row['domain_id'];
        if ($row['rule_type'] === 'deny') {
            $deny[] = $domainId;
        } else {
            $allow[] = $domainId;
        }
    }

    return [
        'allow' => array_values(array_unique($allow)),
        'deny' => array_values(array_unique($deny)),
    ];
}

function getGroupDnsRules(array $groupIds): array
{
    if (empty($groupIds)) {
        return ['allow' => [], 'deny' => []];
    }

    ensureGroupInfrastructure();

    $placeholders = implode(',', array_fill(0, count($groupIds), '?'));
    $pdo = getDB();
    $stmt = $pdo->prepare(
        "SELECT dns_type, rule_type FROM group_dns_rules WHERE group_id IN ($placeholders)"
    );
    $stmt->execute($groupIds);

    $allow = [];
    $deny = [];
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $type = strtoupper(trim((string) $row['dns_type']));
        if ($type === '') {
            continue;
        }
        if ($row['rule_type'] === 'deny') {
            $deny[] = $type;
        } else {
            $allow[] = $type;
        }
    }

    return [
        'allow' => array_values(array_unique($allow)),
        'deny' => array_values(array_unique($deny)),
    ];
}

function getAdminGroupsSummary(): array
{
    ensureGroupInfrastructure();

    try {
        $pdo = getDB();
        $stmt = $pdo->query(
            "SELECT g.*,\n" .
            "       (SELECT COUNT(*) FROM user_group_memberships m WHERE m.group_id = g.id) AS member_count,\n" .
            "       (SELECT COUNT(*) FROM group_domain_rules d WHERE d.group_id = g.id AND d.rule_type = 'allow') AS allowed_domains,\n" .
            "       (SELECT COUNT(*) FROM group_domain_rules d WHERE d.group_id = g.id AND d.rule_type = 'deny') AS denied_domains\n" .
            "FROM admin_groups g\n" .
            "ORDER BY g.group_name"
        );
        $groups = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

        foreach ($groups as &$group) {
            $group['id'] = (int) $group['id'];
            $group['is_active'] = !empty($group['is_active']);
            $group['member_count'] = (int) ($group['member_count'] ?? 0);
            $group['allowed_domains'] = (int) ($group['allowed_domains'] ?? 0);
            $group['denied_domains'] = (int) ($group['denied_domains'] ?? 0);
        }
        unset($group);

        return $groups;
    } catch (PDOException $e) {
        if (stripos($e->getMessage(), 'admin_groups') !== false) {
            return [];
        }
        throw $e;
    }
}

function getAdminGroup(int $groupId): ?array
{
    ensureGroupInfrastructure();

    try {
        $pdo = getDB();
        $stmt = $pdo->prepare('SELECT * FROM admin_groups WHERE id = ? LIMIT 1');
        $stmt->execute([$groupId]);
        $group = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$group) {
            return null;
        }

        $group['id'] = (int) $group['id'];
        $group['is_active'] = !empty($group['is_active']);

        // Members
        $memberStmt = $pdo->prepare('SELECT user_id FROM user_group_memberships WHERE group_id = ?');
        $memberStmt->execute([$groupId]);
        $group['member_ids'] = array_map('intval', $memberStmt->fetchAll(PDO::FETCH_COLUMN) ?: []);

        // Domain rules
        $domainRules = getGroupDomainRules([$groupId]);
        $group['allow_domains'] = $domainRules['allow'];
        $group['deny_domains'] = $domainRules['deny'];

        // DNS rules
        $dnsRules = getGroupDnsRules([$groupId]);
        $group['allow_dns_types'] = $dnsRules['allow'];
        $group['deny_dns_types'] = $dnsRules['deny'];

        return $group;
    } catch (PDOException $e) {
        if (stripos($e->getMessage(), 'admin_groups') !== false) {
            return null;
        }
        throw $e;
    }
}

function createAdminGroup(string $name, ?string $description, bool $isActive, int $adminId): array
{
    ensureGroupInfrastructure();

    $name = trim($name);
    if ($name === '') {
        return ['success' => false, 'message' => 'Group name is required.'];
    }

    try {
        $pdo = getDB();
        $stmt = $pdo->prepare('INSERT INTO admin_groups (group_name, description, is_active, created_by, updated_by) VALUES (?, ?, ?, ?, ?)');
        $stmt->execute([$name, $description ?: null, $isActive ? 1 : 0, $adminId, $adminId]);
        $groupId = (int) $pdo->lastInsertId();

        logActivity($adminId, 'group_created', 'admin_groups', $groupId, null, ['group_name' => $name, 'is_active' => $isActive ? 1 : 0], $adminId);

        return ['success' => true, 'group_id' => $groupId, 'message' => 'Group created successfully.'];
    } catch (PDOException $e) {
        if (strpos($e->getMessage(), 'Duplicate') !== false) {
            return ['success' => false, 'message' => 'A group with this name already exists.'];
        }
        return ['success' => false, 'message' => 'Failed to create group: ' . $e->getMessage()];
    }
}

function updateAdminGroup(int $groupId, string $name, ?string $description, bool $isActive, int $adminId): array
{
    ensureGroupInfrastructure();

    $name = trim($name);
    if ($name === '') {
        return ['success' => false, 'message' => 'Group name is required.'];
    }

    try {
        $pdo = getDB();
        $stmt = $pdo->prepare('UPDATE admin_groups SET group_name = ?, description = ?, is_active = ?, updated_by = ?, updated_at = NOW() WHERE id = ?');
        $stmt->execute([$name, $description ?: null, $isActive ? 1 : 0, $adminId, $groupId]);

        if ($stmt->rowCount() === 0) {
            return ['success' => false, 'message' => 'Group not found or no changes detected.'];
        }

        logActivity($adminId, 'group_updated', 'admin_groups', $groupId, null, ['group_name' => $name, 'is_active' => $isActive ? 1 : 0], $adminId);

        return ['success' => true, 'message' => 'Group updated successfully.'];
    } catch (PDOException $e) {
        if (strpos($e->getMessage(), 'Duplicate') !== false) {
            return ['success' => false, 'message' => 'A group with this name already exists.'];
        }
        return ['success' => false, 'message' => 'Failed to update group: ' . $e->getMessage()];
    }
}

function deleteAdminGroup(int $groupId, int $adminId): array
{
    ensureGroupInfrastructure();

    try {
        $pdo = getDB();
        $pdo->beginTransaction();

        $stmt = $pdo->prepare('SELECT group_name FROM admin_groups WHERE id = ? FOR UPDATE');
        $stmt->execute([$groupId]);
        $group = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$group) {
            $pdo->rollBack();
            return ['success' => false, 'message' => 'Group not found.'];
        }

        $pdo->prepare('DELETE FROM admin_groups WHERE id = ?')->execute([$groupId]);

        $pdo->commit();
        clearUserDomainRestrictionCache();

        logActivity($adminId, 'group_deleted', 'admin_groups', $groupId, $group, null, $adminId);

        return ['success' => true, 'message' => 'Group deleted successfully.'];
    } catch (Exception $e) {
        if (isset($pdo) && $pdo instanceof PDO && $pdo->inTransaction()) {
            $pdo->rollBack();
        }
        return ['success' => false, 'message' => 'Failed to delete group: ' . $e->getMessage()];
    }
}

function syncGroupMembers(int $groupId, array $userIds, int $adminId): array
{
    ensureGroupInfrastructure();

    $userIds = array_values(array_unique(array_filter(array_map('intval', $userIds), static function ($id) {
        return $id > 0;
    })));

    try {
        $pdo = getDB();
        $pdo->beginTransaction();

        $stmt = $pdo->prepare('SELECT user_id FROM user_group_memberships WHERE group_id = ?');
        $stmt->execute([$groupId]);
        $existing = array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN) ?: []);

        $toAdd = array_diff($userIds, $existing);
        $toRemove = array_diff($existing, $userIds);

        if (!empty($toAdd)) {
            $insert = $pdo->prepare('INSERT INTO user_group_memberships (group_id, user_id, assigned_by) VALUES (?, ?, ?)');
            foreach ($toAdd as $userId) {
                $insert->execute([$groupId, $userId, $adminId]);
            }
        }

        if (!empty($toRemove)) {
            $placeholders = implode(',', array_fill(0, count($toRemove), '?'));
            $delete = $pdo->prepare("DELETE FROM user_group_memberships WHERE group_id = ? AND user_id IN ($placeholders)");
            $delete->execute(array_merge([$groupId], array_values($toRemove)));
        }

        $pdo->commit();

        foreach (array_unique(array_merge($toAdd, $toRemove)) as $affectedUser) {
            clearUserDomainRestrictionCache($affectedUser);
        }

        if (!empty($toAdd) || !empty($toRemove)) {
            logActivity($adminId, 'group_members_updated', 'user_group_memberships', $groupId, ['removed' => $toRemove], ['added' => $toAdd], $adminId);
        }

        return ['success' => true, 'message' => 'Group members updated.'];
    } catch (Exception $e) {
        if (isset($pdo) && $pdo instanceof PDO && $pdo->inTransaction()) {
            $pdo->rollBack();
        }
        return ['success' => false, 'message' => 'Failed to update members: ' . $e->getMessage()];
    }
}

function syncGroupDomainRules(int $groupId, array $allowDomainIds, array $denyDomainIds, int $adminId): array
{
    ensureGroupInfrastructure();

    $allowDomainIds = array_values(array_unique(array_filter(array_map('intval', $allowDomainIds), static function ($id) {
        return $id > 0;
    })));

    $denyDomainIds = array_values(array_unique(array_filter(array_map('intval', $denyDomainIds), static function ($id) {
        return $id > 0;
    })));

    try {
        $pdo = getDB();
        $pdo->beginTransaction();

        $pdo->prepare('DELETE FROM group_domain_rules WHERE group_id = ?')->execute([$groupId]);

        if (!empty($allowDomainIds)) {
            $insert = $pdo->prepare('INSERT INTO group_domain_rules (group_id, domain_id, rule_type, created_by) VALUES (?, ?, "allow", ?)');
            foreach ($allowDomainIds as $domainId) {
                $insert->execute([$groupId, $domainId, $adminId]);
            }
        }

        if (!empty($denyDomainIds)) {
            $insert = $pdo->prepare('INSERT INTO group_domain_rules (group_id, domain_id, rule_type, created_by) VALUES (?, ?, "deny", ?)');
            foreach ($denyDomainIds as $domainId) {
                $insert->execute([$groupId, $domainId, $adminId]);
            }
        }

        $pdo->commit();

        $memberStmt = $pdo->prepare('SELECT user_id FROM user_group_memberships WHERE group_id = ?');
        $memberStmt->execute([$groupId]);
        $members = array_map('intval', $memberStmt->fetchAll(PDO::FETCH_COLUMN) ?: []);
        foreach ($members as $memberId) {
            clearUserDomainRestrictionCache($memberId);
        }

        logActivity($adminId, 'group_domains_updated', 'group_domain_rules', $groupId, null, ['allow' => $allowDomainIds, 'deny' => $denyDomainIds], $adminId);

        return ['success' => true, 'message' => 'Domain rules updated.'];
    } catch (Exception $e) {
        if (isset($pdo) && $pdo instanceof PDO && $pdo->inTransaction()) {
            $pdo->rollBack();
        }
        return ['success' => false, 'message' => 'Failed to update domain rules: ' . $e->getMessage()];
    }
}

function syncGroupDnsRules(int $groupId, array $allowTypes, array $denyTypes, int $adminId): array
{
    ensureGroupInfrastructure();

    $allowTypes = array_values(array_unique(array_filter(array_map(static function ($type) {
        return strtoupper(trim((string) $type));
    }, $allowTypes), static function ($value) {
        return $value !== '';
    })));

    $denyTypes = array_values(array_unique(array_filter(array_map(static function ($type) {
        return strtoupper(trim((string) $type));
    }, $denyTypes), static function ($value) {
        return $value !== '';
    })));

    try {
        $pdo = getDB();
        $pdo->beginTransaction();

        $pdo->prepare('DELETE FROM group_dns_rules WHERE group_id = ?')->execute([$groupId]);

        if (!empty($allowTypes)) {
            $insert = $pdo->prepare('INSERT INTO group_dns_rules (group_id, dns_type, rule_type, created_by) VALUES (?, ?, "allow", ?)');
            foreach ($allowTypes as $type) {
                $insert->execute([$groupId, $type, $adminId]);
            }
        }

        if (!empty($denyTypes)) {
            $insert = $pdo->prepare('INSERT INTO group_dns_rules (group_id, dns_type, rule_type, created_by) VALUES (?, ?, "deny", ?)');
            foreach ($denyTypes as $type) {
                $insert->execute([$groupId, $type, $adminId]);
            }
        }

        $pdo->commit();

        $memberStmt = $pdo->prepare('SELECT user_id FROM user_group_memberships WHERE group_id = ?');
        $memberStmt->execute([$groupId]);
        $members = array_map('intval', $memberStmt->fetchAll(PDO::FETCH_COLUMN) ?: []);
        foreach ($members as $memberId) {
            clearUserDomainRestrictionCache($memberId);
        }

        logActivity($adminId, 'group_dns_rules_updated', 'group_dns_rules', $groupId, null, ['allow' => $allowTypes, 'deny' => $denyTypes], $adminId);

        return ['success' => true, 'message' => 'DNS record rules updated.'];
    } catch (Exception $e) {
        if (isset($pdo) && $pdo instanceof PDO && $pdo->inTransaction()) {
            $pdo->rollBack();
        }
        return ['success' => false, 'message' => 'Failed to update DNS rules: ' . $e->getMessage()];
    }
}

function getUserDomainPolicy(int $userId): array
{
    $cache =& userDomainRestrictionCacheStorage();
    if (isset($cache[$userId]['domains'])) {
        return $cache[$userId]['domains'];
    }

    $allowed = null;
    $denied = [];

    try {
        $pdo = getDB();
        $stmt = $pdo->prepare('SELECT domain_id, can_create FROM user_domain_restrictions WHERE user_id = ?');
        $stmt->execute([$userId]);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        if (stripos($e->getMessage(), 'user_domain_restrictions') !== false) {
            $rows = [];
        } else {
            throw $e;
        }
    }

    if ($rows) {
        $userAllowed = [];
        foreach ($rows as $row) {
            $domainId = isset($row['domain_id']) ? (int) $row['domain_id'] : null;
            if ($domainId === null) {
                continue;
            }

            if (!empty($row['can_create'])) {
                $userAllowed[] = $domainId;
            } else {
                $denied[] = $domainId;
            }
        }

        if (!empty($userAllowed)) {
            $allowed = array_values(array_unique($userAllowed));
        } else {
            $allowed = [];
        }
    }

    $groupIds = getUserGroupIds($userId);
    if (!empty($groupIds)) {
        $groupRules = getGroupDomainRules($groupIds);

        if (!empty($groupRules['deny'])) {
            $denied = array_merge($denied, $groupRules['deny']);
        }

        if (!empty($groupRules['allow'])) {
            if ($allowed === null) {
                $allowed = $groupRules['allow'];
            } elseif (!empty($allowed)) {
                $allowed = array_values(array_intersect($allowed, $groupRules['allow']));
            }
        }
    }

    $denied = array_values(array_unique(array_filter($denied, static function ($value) {
        return $value !== null;
    })));

    if (is_array($allowed)) {
        $allowed = array_values(array_diff($allowed, $denied));
    }

    $policy = [
        'allowed' => $allowed,
        'denied' => $denied,
    ];

    $cache[$userId]['domains'] = $policy;
    return $policy;
}

function getUserDnsTypePolicy(int $userId): array
{
    $cache =& userDomainRestrictionCacheStorage();
    if (isset($cache[$userId]['dns_types'])) {
        return $cache[$userId]['dns_types'];
    }

    $groupIds = getUserGroupIds($userId);
    if (empty($groupIds)) {
        $policy = ['allowed' => null, 'denied' => []];
        $cache[$userId]['dns_types'] = $policy;
        return $policy;
    }

    $rules = getGroupDnsRules($groupIds);
    $allowed = $rules['allow'] ?? [];
    $denied = $rules['deny'] ?? [];

    if (!empty($allowed)) {
        $allowed = array_values(array_diff($allowed, $denied));
    } else {
        $allowed = null; // No explicit allow list means all types unless denied
    }

    $policy = [
        'allowed' => $allowed,
        'denied' => array_values(array_unique($denied)),
    ];

    $cache[$userId]['dns_types'] = $policy;
    return $policy;
}

function getUserAllowedDomainIds(int $userId): ?array
{
    $policy = getUserDomainPolicy($userId);
    return $policy['allowed'];
}

function isDomainAllowedForUser(int $userId, ?int $domainId): bool
{
    $policy = getUserDomainPolicy($userId);

    if ($domainId === null) {
        return $policy['allowed'] === null && empty($policy['denied']);
    }

    $domainId = (int) $domainId;

    if (in_array($domainId, $policy['denied'], true)) {
        return false;
    }

    if ($policy['allowed'] === null) {
        return true;
    }

    return in_array($domainId, $policy['allowed'], true);
}

function isDnsTypeAllowedForUser(int $userId, string $dnsType): bool
{
    $dnsType = strtoupper(trim($dnsType));
    if ($dnsType === '') {
        return false;
    }

    $policy = getUserDnsTypePolicy($userId);

    if (in_array($dnsType, $policy['denied'], true)) {
        return false;
    }

    if ($policy['allowed'] === null) {
        return true;
    }

    return in_array($dnsType, $policy['allowed'], true);
}

function setUserBannedStatus(int $userId, bool $isBanned, ?int $adminId = null): array {
    try {
        $pdo = getDB();
        $stmt = $pdo->prepare('UPDATE users SET is_banned = ?, updated_at = NOW() WHERE id = ?');
        $stmt->execute([$isBanned ? 1 : 0, $userId]);

        if ($stmt->rowCount() === 0) {
            return ['success' => false, 'message' => 'User account not found.'];
        }

        if (function_exists('logAuditEvent')) {
            logAuditEvent(
                $isBanned ? 'user_banned' : 'user_unbanned',
                'users',
                $userId,
                null,
                ['is_banned' => $isBanned ? 1 : 0],
                $userId,
                $adminId
            );
        }

        return [
            'success' => true,
            'message' => $isBanned ? 'User account has been banned.' : 'User ban has been lifted.',
        ];
    } catch (Exception $e) {
        return ['success' => false, 'message' => 'Failed to update ban status: ' . $e->getMessage()];
    }
}

function getAllRootDomains(bool $includeInactive = true): array {
    try {
        $pdo = getDB();
        $sql = 'SELECT id, domain_name, dns_provider, is_active FROM available_domains';
        if (!$includeInactive) {
            $sql .= ' WHERE is_active = 1';
        }
        $sql .= ' ORDER BY domain_name';

        $stmt = $pdo->query($sql);
        $domains = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

        foreach ($domains as &$domain) {
            $domain['id'] = isset($domain['id']) ? (int) $domain['id'] : null;
            $domain['domain_name'] = rtrim((string) ($domain['domain_name'] ?? ''), '.');
            $domain['dns_provider'] = strtolower((string) ($domain['dns_provider'] ?? 'hurricane_electric'));
            $domain['is_active'] = !empty($domain['is_active']);
        }
        unset($domain);

        return $domains;
    } catch (PDOException $e) {
        if (stripos($e->getMessage(), 'available_domains') !== false) {
            return [];
        }
        throw $e;
    }
}

function getUserDomainRestrictionsDetails(array $userIds): array {
    $details = [];

    $userIds = array_values(array_filter(array_map('intval', $userIds), static function ($value) {
        return $value > 0;
    }));

    if (empty($userIds)) {
        return $details;
    }

    $placeholders = implode(',', array_fill(0, count($userIds), '?'));

    try {
        $pdo = getDB();
        $stmt = $pdo->prepare(
            "SELECT udr.user_id, udr.domain_id, udr.can_create, ad.domain_name\n" .
            "FROM user_domain_restrictions udr\n" .
            "LEFT JOIN available_domains ad ON udr.domain_id = ad.id\n" .
            "WHERE udr.user_id IN ($placeholders)\n" .
            "ORDER BY ad.domain_name"
        );
        $stmt->execute($userIds);

        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $userId = (int) $row['user_id'];
            if (!isset($details[$userId])) {
                $details[$userId] = [];
            }

            $details[$userId][] = [
                'domain_id' => (int) $row['domain_id'],
                'can_create' => !empty($row['can_create']),
                'domain_name' => rtrim((string) ($row['domain_name'] ?? ''), '.'),
            ];
        }
    } catch (PDOException $e) {
        if (stripos($e->getMessage(), 'user_domain_restrictions') !== false) {
            return [];
        }
        throw $e;
    }

    return $details;
}

function updateUserDomainRestrictions(int $userId, array $allowedDomainIds, int $adminId): array {
    $allowedDomainIds = array_values(array_unique(array_filter(array_map('intval', $allowedDomainIds), static function ($value) {
        return $value > 0;
    })));

    try {
        $pdo = getDB();
        $pdo->beginTransaction();

        $stmt = $pdo->prepare('SELECT id FROM users WHERE id = ? LIMIT 1');
        $stmt->execute([$userId]);
        if (!$stmt->fetchColumn()) {
            $pdo->rollBack();
            return ['success' => false, 'message' => 'User account not found.'];
        }

        if (!empty($allowedDomainIds)) {
            $placeholders = implode(',', array_fill(0, count($allowedDomainIds), '?'));
            $stmt = $pdo->prepare("SELECT id FROM available_domains WHERE id IN ($placeholders)");
            $stmt->execute($allowedDomainIds);
            $existing = $stmt->fetchAll(PDO::FETCH_COLUMN) ?: [];

            $missing = array_diff($allowedDomainIds, array_map('intval', $existing));
            if (!empty($missing)) {
                $pdo->rollBack();
                return ['success' => false, 'message' => 'One or more selected domains do not exist.'];
            }
        }

        if (empty($allowedDomainIds)) {
            $deleteStmt = $pdo->prepare('DELETE FROM user_domain_restrictions WHERE user_id = ?');
            $deleteStmt->execute([$userId]);
        } else {
            $placeholders = implode(',', array_fill(0, count($allowedDomainIds), '?'));
            $deleteStmt = $pdo->prepare(
                'DELETE FROM user_domain_restrictions WHERE user_id = ? AND domain_id NOT IN (' . $placeholders . ')'
            );
            $deleteParams = array_merge([$userId], $allowedDomainIds);
            $deleteStmt->execute($deleteParams);

            $insertSql = 'INSERT INTO user_domain_restrictions (user_id, domain_id, can_create, created_by) VALUES (?, ?, 1, ?)
                ON DUPLICATE KEY UPDATE can_create = VALUES(can_create)';
            $insertStmt = $pdo->prepare($insertSql);

            foreach ($allowedDomainIds as $domainId) {
                $insertStmt->execute([$userId, $domainId, $adminId]);
            }
        }

        $pdo->commit();
        clearUserDomainRestrictionCache($userId);

        if (function_exists('logAuditEvent')) {
            logAuditEvent(
                'user_domain_restrictions_updated',
                'user_domain_restrictions',
                $userId,
                null,
                ['allowed_domains' => $allowedDomainIds],
                $userId,
                $adminId
            );
        }

        return [
            'success' => true,
            'message' => empty($allowedDomainIds)
                ? 'User can access all root domains.'
                : 'Domain restrictions have been updated.',
        ];
    } catch (Exception $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        return ['success' => false, 'message' => 'Failed to update domain restrictions: ' . $e->getMessage()];
    }
}

function &blockedSubdomainPatternCacheStorage(): array {
    static $cache = ['global' => null];
    return $cache;
}

function ensureBlockedSubdomainSchema(): void
{
    static $ensured = false;
    if ($ensured) {
        return;
    }

    try {
        $pdo = getDB();
    } catch (Exception $e) {
        return;
    }

    try {
        $stmt = $pdo->query("SHOW COLUMNS FROM blocked_subdomains LIKE 'match_type'");
        $columnExists = (bool) $stmt->fetchColumn();
        if (!$columnExists) {
            $pdo->exec(
                "ALTER TABLE blocked_subdomains ADD COLUMN match_type ENUM('exact','wildcard','regex','contains') NOT NULL DEFAULT 'wildcard' AFTER pattern"
            );
        }
    } catch (PDOException $e) {
        if (stripos($e->getMessage(), 'blocked_subdomains') !== false) {
            // Table not available yet; installer will create it
        } else {
            throw $e;
        }
    }

    $ensured = true;
}

function ensureApiKeySchema(): void
{
    static $ensured = false;

    if ($ensured) {
        return;
    }

    try {
        $pdo = getDB();
    } catch (Exception $e) {
        return;
    }

    try {
        $stmt = $pdo->query("SHOW COLUMNS FROM user_api_keys LIKE 'secret_key_hash'");
        $hasSecretHash = (bool) $stmt->fetchColumn();
        if (!$hasSecretHash) {
            $pdo->exec("ALTER TABLE user_api_keys ADD COLUMN secret_key_hash VARCHAR(255) NULL AFTER api_key");
        }
    } catch (PDOException $e) {
        if (stripos($e->getMessage(), 'user_api_keys') === false) {
            throw $e;
        }
    }

    try {
        $stmt = $pdo->query("SHOW COLUMNS FROM user_api_keys LIKE 'secret_key_hint'");
        $hasHint = (bool) $stmt->fetchColumn();
        if (!$hasHint) {
            $pdo->exec("ALTER TABLE user_api_keys ADD COLUMN secret_key_hint VARCHAR(32) NULL AFTER secret_key_hash");
        }
    } catch (PDOException $e) {
        if (stripos($e->getMessage(), 'user_api_keys') === false) {
            throw $e;
        }
    }

    try {
        $stmt = $pdo->query("SHOW COLUMNS FROM user_api_keys LIKE 'secret_key_created_at'");
        $hasCreated = (bool) $stmt->fetchColumn();
        if (!$hasCreated) {
            $pdo->exec("ALTER TABLE user_api_keys ADD COLUMN secret_key_created_at TIMESTAMP NULL AFTER secret_key_hint");
        }
    } catch (PDOException $e) {
        if (stripos($e->getMessage(), 'user_api_keys') === false) {
            throw $e;
        }
    }

    $ensured = true;
}

function ensureUserEmailVerificationSchema(): void
{
    static $ensured = false;

    if ($ensured) {
        return;
    }

    try {
        $pdo = getDB();
    } catch (Exception $e) {
        return;
    }

    $columns = [
        'email_verified' => "ALTER TABLE users ADD COLUMN email_verified TINYINT(1) NOT NULL DEFAULT 0 AFTER is_banned",
        'email_verification_token' => "ALTER TABLE users ADD COLUMN email_verification_token VARCHAR(128) NULL AFTER reset_expires",
        'email_verified_at' => "ALTER TABLE users ADD COLUMN email_verified_at TIMESTAMP NULL AFTER email_verification_token",
        'email_verification_sent_at' => "ALTER TABLE users ADD COLUMN email_verification_sent_at TIMESTAMP NULL AFTER email_verified_at",
    ];

    foreach ($columns as $column => $sql) {
        try {
            $stmt = $pdo->query("SHOW COLUMNS FROM users LIKE '" . $column . "'");
            $exists = (bool) $stmt->fetchColumn();
            if (!$exists) {
                $pdo->exec($sql);
            }
        } catch (PDOException $e) {
            if (stripos($e->getMessage(), 'users') === false) {
                throw $e;
            }
        }
    }

    try {
        $pdo->exec("CREATE INDEX idx_email_verified ON users (email_verified)");
    } catch (PDOException $e) {
        // ignore duplicates
    }

    $ensured = true;
}

function ensureSupportTicketSchema(): void
{
    static $ensured = false;

    if ($ensured) {
        return;
    }

    try {
        $pdo = getDB();
    } catch (Exception $e) {
        return;
    }

    $pdo->exec(
        "CREATE TABLE IF NOT EXISTS support_tickets (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT NOT NULL,
            subject VARCHAR(255) NOT NULL,
            status ENUM('open','in_progress','resolved','closed') NOT NULL DEFAULT 'open',
            priority ENUM('low','normal','high') NOT NULL DEFAULT 'normal',
            assigned_to INT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            closed_by INT NULL,
            closed_at TIMESTAMP NULL,
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
            FOREIGN KEY (assigned_to) REFERENCES users(id) ON DELETE SET NULL,
            FOREIGN KEY (closed_by) REFERENCES users(id) ON DELETE SET NULL,
            INDEX idx_ticket_status (status),
            INDEX idx_ticket_user (user_id),
            INDEX idx_ticket_assigned (assigned_to)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
    );

    $pdo->exec(
        "CREATE TABLE IF NOT EXISTS support_messages (
            id INT AUTO_INCREMENT PRIMARY KEY,
            ticket_id INT NOT NULL,
            author_id INT NULL,
            author_type ENUM('user','admin','system') NOT NULL DEFAULT 'user',
            message TEXT NOT NULL,
            is_internal BOOLEAN NOT NULL DEFAULT FALSE,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (ticket_id) REFERENCES support_tickets(id) ON DELETE CASCADE,
            FOREIGN KEY (author_id) REFERENCES users(id) ON DELETE SET NULL,
            INDEX idx_ticket_messages (ticket_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
    );

    $ensured = true;
}

function ensureEmailCampaignSchema(): void
{
    static $ensured = false;

    if ($ensured) {
        return;
    }

    try {
        $pdo = getDB();
    } catch (Exception $e) {
        return;
    }

    $pdo->exec(
        "CREATE TABLE IF NOT EXISTS email_campaigns (
            id INT AUTO_INCREMENT PRIMARY KEY,
            subject VARCHAR(255) NOT NULL,
            body_html MEDIUMTEXT NULL,
            body_text MEDIUMTEXT NULL,
            is_html BOOLEAN NOT NULL DEFAULT TRUE,
            target_type ENUM('all','group') NOT NULL DEFAULT 'all',
            target_groups JSON NULL,
            status ENUM('draft','sending','sent','failed') NOT NULL DEFAULT 'draft',
            created_by INT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            sent_at TIMESTAMP NULL,
            total_recipients INT NULL,
            success_count INT NULL,
            failure_count INT NULL,
            FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL,
            INDEX idx_campaign_status (status),
            INDEX idx_campaign_created (created_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
    );

    $ensured = true;
}

function ensureDnsCacheSchema(): void
{
    static $ensured = false;

    if ($ensured) {
        return;
    }

    try {
        $pdo = getDB();
    } catch (Exception $e) {
        return;
    }

    $pdo->exec(
        "CREATE TABLE IF NOT EXISTS dns_record_cache (
            domain_id INT PRIMARY KEY,
            records_json LONGTEXT NOT NULL,
            cached_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            last_refreshed TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (domain_id) REFERENCES available_domains(id) ON DELETE CASCADE,
            INDEX idx_dns_cache_cached_at (cached_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
    );

    $ensured = true;
}

function clearBlockedSubdomainPatternCache(?int $domainId = null): void {
    $cache =& blockedSubdomainPatternCacheStorage();

    if ($domainId === null) {
        $cache = ['global' => null];
        return;
    }

    unset($cache['domain_' . $domainId]);
}

function mapBlockedPatternRow(array $row): ?array
{
    $pattern = (string) ($row['pattern'] ?? '');
    $matchType = (string) ($row['match_type'] ?? 'wildcard');
    $normalized = normalizeBlockedPattern($pattern, $matchType);

    if ($normalized === '') {
        return null;
    }

    return [
        'pattern' => $normalized,
        'match_type' => $matchType,
    ];
}

function getBlockedSubdomainPatterns(?int $domainId = null): array {
    ensureBlockedSubdomainSchema();

    $cache =& blockedSubdomainPatternCacheStorage();
    $patterns = [];

    if ($cache['global'] === null) {
        try {
            $pdo = getDB();
            $stmt = $pdo->query('SELECT pattern, match_type FROM blocked_subdomains WHERE is_active = 1 AND domain_id IS NULL');
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        } catch (PDOException $e) {
            if (stripos($e->getMessage(), 'blocked_subdomains') !== false) {
                $rows = [];
            } else {
                throw $e;
            }
        }

        $cache['global'] = array_values(array_filter(array_map('mapBlockedPatternRow', $rows))); 
    }

    $patterns = $cache['global'];

    if ($domainId !== null) {
        $key = 'domain_' . $domainId;
        if (!array_key_exists($key, $cache)) {
            try {
                $pdo = getDB();
                $stmt = $pdo->prepare('SELECT pattern, match_type FROM blocked_subdomains WHERE is_active = 1 AND domain_id = ?');
                $stmt->execute([$domainId]);
                $rows = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
            } catch (PDOException $e) {
                if (stripos($e->getMessage(), 'blocked_subdomains') !== false) {
                    $rows = [];
                } else {
                    throw $e;
                }
            }

            $cache[$key] = array_values(array_filter(array_map('mapBlockedPatternRow', $rows)));
        }

        $patterns = array_merge($patterns, $cache[$key]);
    }

    return $patterns;
}

function getBlockedSubdomainPatternsForAdmin(): array {
    ensureBlockedSubdomainSchema();

    try {
        $pdo = getDB();
        $stmt = $pdo->query(
            "SELECT bs.*, ad.domain_name\n" .
            "FROM blocked_subdomains bs\n" .
            "LEFT JOIN available_domains ad ON bs.domain_id = ad.id\n" .
            "ORDER BY (bs.domain_id IS NULL) DESC, ad.domain_name, bs.pattern"
        );
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

        foreach ($rows as &$row) {
            $row['id'] = (int) $row['id'];
            $row['domain_id'] = isset($row['domain_id']) ? (int) $row['domain_id'] : null;
            $row['pattern'] = (string) ($row['pattern'] ?? '');
            $row['match_type'] = $row['match_type'] ?? 'wildcard';
            $row['normalized_pattern'] = normalizeBlockedPattern($row['pattern'], $row['match_type']);
            $row['is_active'] = !empty($row['is_active']);
            $row['domain_name'] = $row['domain_name'] ? rtrim((string) $row['domain_name'], '.') : null;
        }
        unset($row);

        return $rows;
    } catch (PDOException $e) {
        if (stripos($e->getMessage(), 'blocked_subdomains') !== false) {
            return [];
        }
        throw $e;
    }
}

function normalizeBlockedPattern(string $pattern, string $matchType): string {
    $pattern = trim($pattern);

    switch ($matchType) {
        case 'regex':
            return $pattern;
        case 'contains':
        case 'exact':
            return strtolower($pattern);
        case 'wildcard':
        default:
            $pattern = strtolower($pattern);
            return preg_replace('/\s+/', '', $pattern);
    }
}

function validateBlockedPattern(string $pattern, string $matchType): bool {
    $pattern = trim($pattern);
    if ($pattern === '') {
        return false;
    }

    switch ($matchType) {
        case 'regex':
            set_error_handler(static function () {
            });
            $result = @preg_match('/' . str_replace('/', '\/', $pattern) . '/i', 'test');
            restore_error_handler();
            return $result !== false;
        case 'contains':
            return (bool) preg_match('/^[a-z0-9 ._-]+$/i', $pattern);
        case 'exact':
            return (bool) preg_match('/^[a-z0-9.-]+$/i', $pattern);
        case 'wildcard':
        default:
            return (bool) preg_match('/^[a-z0-9.*-]+$/i', $pattern);
    }
}

function addBlockedSubdomainPattern(string $pattern, ?int $domainId, ?string $reason, int $adminId, string $matchType = 'wildcard'): array {
    ensureBlockedSubdomainSchema();

    $matchType = in_array($matchType, ['wildcard', 'regex', 'contains', 'exact'], true) ? $matchType : 'wildcard';

    if (!validateBlockedPattern($pattern, $matchType)) {
        return ['success' => false, 'message' => 'Pattern is not valid for the selected match type.'];
    }

    $normalized = normalizeBlockedPattern($pattern, $matchType);

    try {
        $pdo = getDB();

        if ($domainId !== null) {
            $stmt = $pdo->prepare('SELECT COUNT(*) FROM available_domains WHERE id = ?');
            $stmt->execute([$domainId]);
            if (!$stmt->fetchColumn()) {
                return ['success' => false, 'message' => 'Selected root domain was not found.'];
            }
        }

        $stmt = $pdo->prepare(
            'INSERT INTO blocked_subdomains (pattern, match_type, domain_id, reason, created_by, is_active) VALUES (?, ?, ?, ?, ?, 1)'
        );
        $stmt->execute([$normalized, $matchType, $domainId, $reason ?: null, $adminId]);

        clearBlockedSubdomainPatternCache($domainId);

        if (function_exists('logAuditEvent')) {
            logAuditEvent(
                'blocked_subdomain_added',
                'blocked_subdomains',
                (int) $pdo->lastInsertId(),
                null,
                ['pattern' => $normalized, 'domain_id' => $domainId, 'reason' => $reason, 'match_type' => $matchType],
                null,
                $adminId
            );
        }

        return ['success' => true, 'message' => 'Block pattern added successfully.'];
    } catch (PDOException $e) {
        if (strpos($e->getMessage(), 'Duplicate entry') !== false) {
            return ['success' => false, 'message' => 'This pattern is already blocked for the selected scope.'];
        }
        return ['success' => false, 'message' => 'Failed to add block pattern: ' . $e->getMessage()];
    }
}

function updateBlockedSubdomainPattern(int $patternId, string $pattern, string $matchType, ?int $domainId, ?string $reason, int $adminId): array
{
    ensureBlockedSubdomainSchema();

    $matchType = in_array($matchType, ['wildcard', 'regex', 'contains', 'exact'], true) ? $matchType : 'wildcard';

    if (!validateBlockedPattern($pattern, $matchType)) {
        return ['success' => false, 'message' => 'Pattern is not valid for the selected match type.'];
    }

    $normalized = normalizeBlockedPattern($pattern, $matchType);

    try {
        $pdo = getDB();
        $pdo->beginTransaction();

        $stmt = $pdo->prepare('SELECT domain_id FROM blocked_subdomains WHERE id = ? FOR UPDATE');
        $stmt->execute([$patternId]);
        $existing = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$existing) {
            $pdo->rollBack();
            return ['success' => false, 'message' => 'Block pattern not found.'];
        }

        if ($domainId !== null) {
            $domainCheck = $pdo->prepare('SELECT COUNT(*) FROM available_domains WHERE id = ?');
            $domainCheck->execute([$domainId]);
            if (!$domainCheck->fetchColumn()) {
                $pdo->rollBack();
                return ['success' => false, 'message' => 'Selected root domain was not found.'];
            }
        }

        $update = $pdo->prepare('UPDATE blocked_subdomains SET pattern = ?, match_type = ?, domain_id = ?, reason = ?, updated_at = NOW() WHERE id = ?');
        $update->execute([$normalized, $matchType, $domainId, $reason ?: null, $patternId]);

        $pdo->commit();

        clearBlockedSubdomainPatternCache($existing['domain_id'] !== null ? (int) $existing['domain_id'] : null);
        clearBlockedSubdomainPatternCache($domainId);

        if (function_exists('logAuditEvent')) {
            logAuditEvent(
                'blocked_subdomain_updated',
                'blocked_subdomains',
                $patternId,
                $existing,
                ['pattern' => $normalized, 'match_type' => $matchType, 'domain_id' => $domainId, 'reason' => $reason],
                null,
                $adminId
            );
        }

        return ['success' => true, 'message' => 'Block pattern updated.'];
    } catch (Exception $e) {
        if (isset($pdo) && $pdo instanceof PDO && $pdo->inTransaction()) {
            $pdo->rollBack();
        }
        return ['success' => false, 'message' => 'Failed to update block pattern: ' . $e->getMessage()];
    }
}

function setBlockedSubdomainPatternStatus(int $patternId, bool $isActive, int $adminId): array {
    ensureBlockedSubdomainSchema();

    try {
        $pdo = getDB();
        $stmt = $pdo->prepare('SELECT id, domain_id FROM blocked_subdomains WHERE id = ? LIMIT 1');
        $stmt->execute([$patternId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$row) {
            return ['success' => false, 'message' => 'Block pattern not found.'];
        }

        $update = $pdo->prepare('UPDATE blocked_subdomains SET is_active = ?, updated_at = NOW() WHERE id = ?');
        $update->execute([$isActive ? 1 : 0, $patternId]);

        clearBlockedSubdomainPatternCache($row['domain_id'] !== null ? (int) $row['domain_id'] : null);

        if (function_exists('logAuditEvent')) {
            logAuditEvent(
                $isActive ? 'blocked_subdomain_enabled' : 'blocked_subdomain_disabled',
                'blocked_subdomains',
                $patternId,
                null,
                ['is_active' => $isActive ? 1 : 0],
                null,
                $adminId
            );
        }

        return [
            'success' => true,
            'message' => $isActive ? 'Block pattern re-enabled.' : 'Block pattern disabled.',
        ];
    } catch (Exception $e) {
        return ['success' => false, 'message' => 'Failed to update block pattern: ' . $e->getMessage()];
    }
}

function deleteBlockedSubdomainPattern(int $patternId, int $adminId): array {
    ensureBlockedSubdomainSchema();

    try {
        $pdo = getDB();
        $stmt = $pdo->prepare('SELECT id, domain_id FROM blocked_subdomains WHERE id = ? LIMIT 1');
        $stmt->execute([$patternId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$row) {
            return ['success' => false, 'message' => 'Block pattern not found.'];
        }

        $delete = $pdo->prepare('DELETE FROM blocked_subdomains WHERE id = ?');
        $delete->execute([$patternId]);

        clearBlockedSubdomainPatternCache($row['domain_id'] !== null ? (int) $row['domain_id'] : null);

        if (function_exists('logAuditEvent')) {
            logAuditEvent(
                'blocked_subdomain_deleted',
                'blocked_subdomains',
                $patternId,
                $row,
                null,
                null,
                $adminId
            );
        }

        return ['success' => true, 'message' => 'Block pattern removed.'];
    } catch (Exception $e) {
        return ['success' => false, 'message' => 'Failed to remove block pattern: ' . $e->getMessage()];
    }
}

function isSubdomainBlocked(string $subdomain, ?int $domainId = null): bool {
    $normalizedSubdomain = strtolower(trim($subdomain));

    if ($normalizedSubdomain === '') {
        $normalizedSubdomain = '@';
    }

    $patterns = getBlockedSubdomainPatterns($domainId);

    foreach ($patterns as $entry) {
        $pattern = $entry['pattern'];
        $matchType = $entry['match_type'] ?? 'wildcard';

        switch ($matchType) {
            case 'regex':
                $delimited = '/' . str_replace('/', '\/', $pattern) . '/i';
                if (@preg_match($delimited, $normalizedSubdomain)) {
                    return true;
                }
                break;
            case 'contains':
                if (stripos($normalizedSubdomain, strtolower($pattern)) !== false) {
                    return true;
                }
                break;
            case 'exact':
                if (strcasecmp($normalizedSubdomain, strtolower($pattern)) === 0) {
                    return true;
                }
                break;
            case 'wildcard':
            default:
                if (wildcardMatch($pattern, $normalizedSubdomain)) {
                    return true;
                }
        }
    }

    return false;
}

function wildcardMatch(string $pattern, string $value): bool {
    if ($pattern === '*') {
        return true;
    }

    $escaped = preg_quote($pattern, '/');
    $regex = '/^' . str_replace('\*', '.*', $escaped) . '$/i';

    return (bool) preg_match($regex, $value);
}

function logActivity(?int $userId, string $action, ?string $tableName = null, $recordId = null, $oldValues = null, $newValues = null, ?int $adminId = null): void
{
    if (function_exists('logAuditEvent')) {
        try {
            logAuditEvent($action, $tableName, $recordId, $oldValues, $newValues, $userId, $adminId);
        } catch (Exception $e) {
            error_log('Failed to write audit log entry: ' . $e->getMessage());
        }
    }

    try {
        $pdo = getDB();
        $stmt = $pdo->prepare(
            'INSERT INTO user_analytics (user_id, action, resource_type, resource_id, ip_address, user_agent) VALUES (?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            $userId,
            $action,
            $tableName,
            $recordId,
            getClientIP(),
            $_SERVER['HTTP_USER_AGENT'] ?? null,
        ]);
    } catch (PDOException $e) {
        if (stripos($e->getMessage(), 'user_analytics') !== false) {
            return;
        }
        error_log('Failed to record user analytics entry: ' . $e->getMessage());
    }
}

function &systemSettingsCacheStorage()
{
    static $settings = null;
    return $settings;
}

function invalidateSystemSettingsCache(): void
{
    $settings =& systemSettingsCacheStorage();
    $settings = null;
}

function getSystemSetting($key, $default = null)
{
    $settings =& systemSettingsCacheStorage();

    if ($settings === null) {
        $settings = [];

        try {
            $pdo = getDB();
            $stmt = $pdo->query("SELECT setting_key, setting_value FROM system_settings");
            while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                $settings[$row['setting_key']] = $row['setting_value'];
            }
        } catch (Exception $e) {
            return $default;
        }
    }

    return $settings[$key] ?? $default;
}

function setSystemSetting($key, $value, $updated_by = null)
{
    $pdo = getDB();
    $stmt = $pdo->prepare(
        "INSERT INTO system_settings (setting_key, setting_value, updated_by)
         VALUES (?, ?, ?)
         ON DUPLICATE KEY UPDATE
         setting_value = VALUES(setting_value),
         updated_by = VALUES(updated_by),
         updated_at = NOW()"
    );

    $result = $stmt->execute([$key, $value, $updated_by]);

    if ($result) {
        $settings =& systemSettingsCacheStorage();
        if ($settings !== null) {
            $settings[$key] = $value;
        }
    }

    return $result;
}

function isMaintenanceMode(): bool
{
    return getSystemSetting('maintenance_mode', 'false') === 'true';
}

function isBillingEnabled(): bool
{
    return getSystemSetting('billing_enabled', 'false') === 'true';
}

function validateDNSRecordType($type): bool
{
    $types = getAllowedDnsRecordTypes();
    $normalized = strtoupper(trim((string) $type));

    return in_array($normalized, $types, true);
}

function validateTTL($ttl): bool
{
    return is_numeric($ttl) && $ttl >= 60 && $ttl <= 86400;
}

// User management functions
function getUserSubdomains($userId) {
    $pdo = getDB();
    $stmt = $pdo->prepare("
        SELECT s.*, ad.domain_name AS root_domain, ad.dns_provider AS root_dns_provider
        FROM subdomains s
        LEFT JOIN available_domains ad ON s.domain_id = ad.id
        WHERE s.user_id = ?
        ORDER BY s.created_at DESC
    ");
    $stmt->execute([$userId]);
    $subdomains = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $defaultDomain = defined('DOMAIN') ? rtrim(DOMAIN, '.') : '';

    foreach ($subdomains as &$subdomain) {
        $rootDomain = $subdomain['root_domain'] ?? '';
        if ($rootDomain === null || $rootDomain === '') {
            $rootDomain = $defaultDomain;
        }
        $subdomain['domain_name'] = rtrim((string) $rootDomain, '.');
        $subdomain['dns_provider'] = strtolower($subdomain['root_dns_provider'] ?? 'hurricane_electric');
        $subdomain['provider_record_id'] = $subdomain['provider_record_id'] ?? ($subdomain['he_record_id'] ?? null);
        $subdomain['full_domain'] = buildFullDomainName(
            $subdomain['subdomain'],
            $subdomain['domain_name'],
            !empty($subdomain['is_wildcard'])
        );
    }
    unset($subdomain);

    return $subdomains;
}

function getUserSubdomainCount($userId) {
    $pdo = getDB();
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM subdomains WHERE user_id = ?");
    $stmt->execute([$userId]);
    return $stmt->fetchColumn();
}

function redirect($url) {
    header("Location: $url");
    exit;
}

function showMessage($message, $type = 'info') {
    startSession();
    $_SESSION['message'] = $message;
    $_SESSION['message_type'] = $type;
}

function displayMessage() {
    startSession();
    if (isset($_SESSION['message'])) {
        $message = $_SESSION['message'];
        $type = $_SESSION['message_type'] ?? 'info';
        unset($_SESSION['message'], $_SESSION['message_type']);

        $alertClass = [
            'success' => 'alert-success',
            'error' => 'alert-danger',
            'warning' => 'alert-warning',
            'info' => 'alert-info'
        ][$type] ?? 'alert-info';

        echo "<div class='alert $alertClass alert-dismissible fade show' role='alert'>";
        echo htmlspecialchars($message);
        echo "<button type='button' class='btn-close' data-bs-dismiss='alert'></button>";
        echo "</div>";
    }
}

function &announcementCacheStorage(): array {
    static $cache = ['settings' => null, 'active' => null];
    return $cache;
}

function clearAnnouncementCache(): void {
    $cache =& announcementCacheStorage();
    $cache = ['settings' => null, 'active' => null];
}

function sanitizeAnnouncementHtml(string $html): string {
    if ($html === '') {
        return '';
    }

    $html = preg_replace('#<script\b[^>]*>(.*?)</script>#is', '', $html);
    $html = preg_replace('#<style\b[^>]*>(.*?)</style>#is', '', $html);

    $allowedTags = '<p><br><strong><em><u><ul><ol><li><a><h1><h2><h3><h4><blockquote><code><pre><span><div><table><thead><tbody><tr><th><td><hr><img>';
    $clean = strip_tags($html, $allowedTags);

    $clean = preg_replace('/\son[a-z]+\s*=\s*("[^"]*"|\'[^\']*\'|[^\s>]+)/i', '', $clean);
    $clean = preg_replace('/\sstyle\s*=\s*("[^"]*"|\'[^\']*\')/i', '', $clean);

    $clean = preg_replace_callback('/(href|src)=("|\')(.*?)\2/i', static function (array $matches) {
        $attr = strtolower($matches[1]);
        $quote = $matches[2];
        $value = trim($matches[3]);

        if ($value === '') {
            return $attr . '=' . $quote . $quote;
        }

        if (stripos($value, 'javascript:') === 0 || stripos($value, 'data:') === 0) {
            $value = '#';
        }

        return $attr . '=' . $quote . htmlspecialchars($value, ENT_QUOTES, 'UTF-8') . $quote;
    }, $clean);

    return $clean;
}

function saveAnnouncement(string $rawContent, string $htmlContent, string $format, bool $isActive, int $adminId): array {
    $allowedFormats = ['html', 'markdown', 'text'];
    if (!in_array($format, $allowedFormats, true)) {
        $format = 'html';
    }

    $rawContent = trim($rawContent);
    $htmlContent = trim($htmlContent);

    if ($format === 'html' && $htmlContent === '' && $rawContent !== '') {
        $htmlContent = $rawContent;
    }

    if ($htmlContent === '' && $rawContent !== '') {
        $htmlContent = nl2br(htmlspecialchars($rawContent, ENT_QUOTES, 'UTF-8'));
    }

    $sanitizedHtml = sanitizeAnnouncementHtml($htmlContent);

    try {
        $pdo = getDB();
        $pdo->beginTransaction();

        $stmt = $pdo->query('SELECT id FROM announcements ORDER BY id ASC LIMIT 1');
        $existingId = $stmt->fetchColumn();

        if ($existingId) {
            $update = $pdo->prepare('UPDATE announcements SET content_raw = ?, content_html = ?, content_format = ?, is_active = ?, updated_by = ?, updated_at = NOW() WHERE id = ?');
            $update->execute([$rawContent, $sanitizedHtml, $format, $isActive ? 1 : 0, $adminId, $existingId]);
            $announcementId = (int) $existingId;
        } else {
            $insert = $pdo->prepare('INSERT INTO announcements (content_raw, content_html, content_format, is_active, updated_by) VALUES (?, ?, ?, ?, ?)');
            $insert->execute([$rawContent, $sanitizedHtml, $format, $isActive ? 1 : 0, $adminId]);
            $announcementId = (int) $pdo->lastInsertId();
        }

        $pdo->commit();
        clearAnnouncementCache();

        if (function_exists('logAuditEvent')) {
            logAuditEvent(
                'announcement_saved',
                'announcements',
                $announcementId,
                null,
                [
                    'is_active' => $isActive ? 1 : 0,
                    'content_format' => $format,
                ],
                null,
                $adminId
            );
        }

        return [
            'success' => true,
            'message' => $isActive ? 'Announcement saved and enabled.' : 'Announcement saved.',
        ];
    } catch (Exception $e) {
        if (isset($pdo) && $pdo instanceof PDO && $pdo->inTransaction()) {
            $pdo->rollBack();
        }
        return ['success' => false, 'message' => 'Failed to save announcement: ' . $e->getMessage()];
    }
}

function getAnnouncementSettings(): ?array {
    $cache =& announcementCacheStorage();
    if ($cache['settings'] !== null) {
        return $cache['settings'];
    }

    try {
        $pdo = getDB();
        $stmt = $pdo->query('SELECT * FROM announcements ORDER BY updated_at DESC LIMIT 1');
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        if (stripos($e->getMessage(), 'announcements') !== false) {
            $cache['settings'] = null;
            return null;
        }
        throw $e;
    }

    if (!$row) {
        $cache['settings'] = null;
        return null;
    }

    $row['id'] = (int) $row['id'];
    $row['is_active'] = !empty($row['is_active']);
    $row['content_html'] = sanitizeAnnouncementHtml($row['content_html'] ?? '');

    $cache['settings'] = $row;
    return $row;
}

function getActiveAnnouncement(): ?array {
    $cache =& announcementCacheStorage();
    if (array_key_exists('active', $cache) && $cache['active'] !== null) {
        return $cache['active'];
    }

    try {
        $pdo = getDB();
        $stmt = $pdo->query('SELECT * FROM announcements WHERE is_active = 1 ORDER BY updated_at DESC LIMIT 1');
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        if (stripos($e->getMessage(), 'announcements') !== false) {
            $cache['active'] = null;
            return null;
        }
        throw $e;
    }

    if (!$row) {
        $cache['active'] = null;
        return null;
    }

    $announcement = [
        'id' => (int) $row['id'],
        'content_html' => sanitizeAnnouncementHtml($row['content_html'] ?? ''),
        'content_raw' => $row['content_raw'] ?? '',
        'content_format' => $row['content_format'] ?? 'html',
        'updated_at' => $row['updated_at'] ?? null,
        'is_active' => !empty($row['is_active']),
    ];

    $cache['active'] = $announcement;
    return $announcement;
}

function getBaseUrl(): string
{
    if (!empty($_SERVER['HTTP_HOST'])) {
        $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https://' : 'http://';
        return $scheme . $_SERVER['HTTP_HOST'];
    }

    $domain = defined('DOMAIN') ? DOMAIN : 'localhost';
    return 'https://' . $domain;
}

function buildAbsoluteUrl(string $path): string
{
    $base = rtrim(getBaseUrl(), '/');
    $relative = '/' . ltrim($path, '/');

    return $base . $relative;
}

function isUserEmailVerified(array $user): bool
{
    ensureUserEmailVerificationSchema();
    return !empty($user['email_verified']);
}

function createEmailVerificationToken(int $userId): ?string
{
    ensureUserEmailVerificationSchema();

    try {
        $pdo = getDB();
    } catch (Exception $e) {
        return null;
    }

    try {
        $token = bin2hex(random_bytes(32));
    } catch (Exception $e) {
        return null;
    }

    $hash = hash('sha256', $token);

    $stmt = $pdo->prepare(
        "UPDATE users
         SET email_verification_token = ?,
             email_verified = 0,
             email_verification_sent_at = NOW()
         WHERE id = ?"
    );

    if ($stmt->execute([$hash, $userId])) {
        return $token;
    }

    return null;
}

function getUserByEmail(string $email): ?array
{
    $email = trim($email);
    if ($email === '') {
        return null;
    }

    try {
        $pdo = getDB();
        $stmt = $pdo->prepare('SELECT * FROM users WHERE email = ? LIMIT 1');
        $stmt->execute([$email]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
    } catch (Exception $e) {
        return null;
    }

    return $user ?: null;
}

function getUserByEmailVerificationToken(string $email, string $token): ?array
{
    ensureUserEmailVerificationSchema();

    $user = getUserByEmail($email);
    if (!$user) {
        return null;
    }

    $stored = $user['email_verification_token'] ?? '';
    if ($stored === '') {
        return null;
    }

    $hash = hash('sha256', $token);
    if (!hash_equals($stored, $hash)) {
        return null;
    }

    return $user;
}

function sendEmailVerificationMessage(array $user): bool
{
    ensureUserEmailVerificationSchema();

    if (!empty($user['email_verified'])) {
        return true;
    }

    $userId = (int) ($user['id'] ?? 0);
    $email = $user['email'] ?? '';

    if ($userId <= 0 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        return false;
    }

    $token = createEmailVerificationToken($userId);
    if ($token === null) {
        return false;
    }

    $verifyUrl = buildAbsoluteUrl('verify_email.php?token=' . urlencode($token) . '&email=' . urlencode($email));
    $subject = getSiteDisplayName() . ' - Verify Your Email';
    $username = $user['username'] ?? 'there';

    $html = '<p>Hello ' . htmlspecialchars($username) . ',</p>';
    $html .= '<p>Please verify your email address to activate your account.</p>';
    $html .= '<p><a href="' . htmlspecialchars($verifyUrl) . '">Verify your email address</a></p>';
    $html .= '<p>If the button does not work, copy and paste this link into your browser:<br>' . htmlspecialchars($verifyUrl) . '</p>';
    $html .= '<p>Thank you,<br>' . htmlspecialchars(getSiteDisplayName()) . ' Team</p>';

    $result = sendEmail($email, $subject, $html, ['is_html' => true]);

    return $result;
}

function markEmailVerified(int $userId): bool
{
    ensureUserEmailVerificationSchema();

    try {
        $pdo = getDB();
        $stmt = $pdo->prepare(
            'UPDATE users
             SET email_verified = 1,
                 email_verified_at = NOW(),
                 email_verification_token = NULL
             WHERE id = ?'
        );
        return $stmt->execute([$userId]);
    } catch (Exception $e) {
        return false;
    }
}

function getDnsCacheTtlSeconds(): int
{
    $ttl = (int) getSystemSetting('dns_cache_ttl', 300);
    if ($ttl <= 0) {
        $ttl = 300;
    }

    return $ttl;
}

function fetchDnsRecordCacheEntry(int $domainId): ?array
{
    ensureDnsCacheSchema();

    try {
        $pdo = getDB();
        $stmt = $pdo->prepare('SELECT records_json, cached_at, last_refreshed FROM dns_record_cache WHERE domain_id = ?');
        $stmt->execute([$domainId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
    } catch (Exception $e) {
        return null;
    }

    if (!$row) {
        return null;
    }

    $records = json_decode($row['records_json'] ?? '[]', true);
    if (!is_array($records)) {
        $records = [];
    }

    return [
        'records' => $records,
        'cached_at' => $row['cached_at'] ?? null,
        'last_refreshed' => $row['last_refreshed'] ?? null,
    ];
}

function storeDnsRecordCacheEntry(int $domainId, array $records): void
{
    ensureDnsCacheSchema();

    try {
        $pdo = getDB();
        $payload = json_encode(array_values($records));
        if ($payload === false) {
            $payload = '[]';
        }

        $stmt = $pdo->prepare(
            "INSERT INTO dns_record_cache (domain_id, records_json, cached_at, last_refreshed)
             VALUES (?, ?, NOW(), NOW())
             ON DUPLICATE KEY UPDATE
                records_json = VALUES(records_json),
                cached_at = NOW(),
                last_refreshed = NOW()"
        );
        $stmt->execute([$domainId, $payload]);
    } catch (Exception $e) {
        // Ignore caching failures
    }
}

function syncDnsRecordCache(int $domainId, callable $callback): void
{
    if ($domainId <= 0) {
        return;
    }

    try {
        refreshDnsRecordCache($domainId, $callback);
    } catch (Throwable $e) {
        invalidateDnsRecordCache($domainId);
        error_log('Failed to refresh DNS cache for domain ' . $domainId . ': ' . $e->getMessage());
    }
}

function refreshDnsCacheForDomain(int $domainId, ?callable $recordsFetcher = null): void
{
    if ($domainId <= 0) {
        return;
    }

    if ($recordsFetcher !== null) {
        syncDnsRecordCache($domainId, $recordsFetcher);
        return;
    }

    try {
        $pdo = getDB();
        $stmt = $pdo->prepare('SELECT domain_name, dns_provider, provider_credentials FROM available_domains WHERE id = ?');
        $stmt->execute([$domainId]);
        $domain = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$domain) {
            invalidateDnsRecordCache($domainId);
            return;
        }

        if (!class_exists('DNSProviderFactory')) {
            require_once __DIR__ . '/dns_providers.php';
        }

        $credentials = json_decode($domain['provider_credentials'] ?? '[]', true) ?? [];
        $provider = DNSProviderFactory::create(
            $domain['dns_provider'],
            $credentials,
            $domain['domain_name'],
            $domainId
        );

        syncDnsRecordCache($domainId, function () use ($provider) {
            return $provider->listRecords();
        });
    } catch (Throwable $e) {
        invalidateDnsRecordCache($domainId);
        error_log('Unable to rebuild DNS cache for domain ' . $domainId . ': ' . $e->getMessage());
    }
}

function invalidateDnsRecordCache(?int $domainId = null): void
{
    ensureDnsCacheSchema();

    try {
        $pdo = getDB();
        if ($domainId === null) {
            $pdo->exec('DELETE FROM dns_record_cache');
        } else {
            $stmt = $pdo->prepare('DELETE FROM dns_record_cache WHERE domain_id = ?');
            $stmt->execute([$domainId]);
        }
    } catch (Exception $e) {
        // ignore
    }
}

function fetchDnsRecordsWithCache(
    int $domainId,
    callable $callback,
    ?int $ttlSeconds = null,
    ?bool &$servedFromCache = null,
    bool $preferCachedCopy = false
): array
{
    if ($servedFromCache !== null) {
        $servedFromCache = false;
    }

    $ttl = $ttlSeconds ?? getDnsCacheTtlSeconds();
    $cache = fetchDnsRecordCacheEntry($domainId);

    if ($cache) {
        if ($preferCachedCopy) {
            if ($servedFromCache !== null) {
                $servedFromCache = true;
            }

            return $cache['records'];
        }

        if ($ttl > 0) {
            $reference = $cache['last_refreshed'] ?? $cache['cached_at'];
            if ($reference) {
                $timestamp = strtotime($reference);
                if ($timestamp && (time() - $timestamp) < $ttl) {
                    if ($servedFromCache !== null) {
                        $servedFromCache = true;
                    }

                    return $cache['records'];
                }
            }
        }
    }

    try {
        $records = $callback();
    } catch (Exception $e) {
        if ($cache) {
            if ($servedFromCache !== null) {
                $servedFromCache = true;
            }

            return $cache['records'];
        }
        throw $e;
    }

    if (!is_array($records)) {
        $records = [];
    }

    storeDnsRecordCacheEntry($domainId, $records);

    return $records;
}

function refreshDnsRecordCache(int $domainId, callable $callback): array
{
    ensureDnsCacheSchema();

    $records = $callback();
    if (!is_array($records)) {
        $records = [];
    }

    storeDnsRecordCacheEntry($domainId, $records);

    return $records;
}

function normalizeSupportTicketStatus(string $status): string
{
    $allowed = ['open', 'in_progress', 'resolved', 'closed'];
    $status = strtolower(trim($status));

    return in_array($status, $allowed, true) ? $status : 'open';
}

function normalizeSupportTicketPriority(string $priority): string
{
    $allowed = ['low', 'normal', 'high'];
    $priority = strtolower(trim($priority));

    return in_array($priority, $allowed, true) ? $priority : 'normal';
}

function createSupportTicket(int $userId, string $subject, string $message, string $priority = 'normal'): array
{
    ensureSupportTicketSchema();

    $subject = trim($subject);
    $message = trim($message);
    $priority = normalizeSupportTicketPriority($priority);

    if ($subject === '' || $message === '') {
        return ['success' => false, 'message' => 'Subject and message are required.'];
    }

    try {
        $pdo = getDB();
        $pdo->beginTransaction();

        $stmt = $pdo->prepare(
            'INSERT INTO support_tickets (user_id, subject, priority)
             VALUES (?, ?, ?)'
        );
        $stmt->execute([$userId, $subject, $priority]);
        $ticketId = (int) $pdo->lastInsertId();

        $messageResult = addSupportTicketMessage($ticketId, $userId, 'user', $message);
        if (!$messageResult['success']) {
            $pdo->rollBack();
            return $messageResult;
        }

        $pdo->commit();

        if (function_exists('logActivity')) {
            logActivity($userId, 'support_ticket_created', 'support_tickets', $ticketId, null, [
                'subject' => $subject,
                'priority' => $priority,
            ]);
        }

        if (function_exists('logAuditEvent')) {
            logAuditEvent('support_ticket_created', 'support_tickets', $ticketId, null, [
                'subject' => $subject,
                'priority' => $priority,
            ], $ticketId, $userId);
        }

        return ['success' => true, 'ticket_id' => $ticketId];
    } catch (Exception $e) {
        if (isset($pdo) && $pdo->inTransaction()) {
            $pdo->rollBack();
        }
        return ['success' => false, 'message' => 'Failed to create support ticket: ' . $e->getMessage()];
    }
}

function addSupportTicketMessage(int $ticketId, ?int $authorId, string $authorType, string $message, bool $isInternal = false): array
{
    ensureSupportTicketSchema();

    $message = trim($message);
    $authorType = in_array($authorType, ['user', 'admin', 'system'], true) ? $authorType : 'user';

    if ($message === '') {
        return ['success' => false, 'message' => 'Message cannot be empty.'];
    }

    try {
        $pdo = getDB();
        $stmt = $pdo->prepare(
            'INSERT INTO support_messages (ticket_id, author_id, author_type, message, is_internal)
             VALUES (?, ?, ?, ?, ?)'
        );
        $stmt->execute([$ticketId, $authorId, $authorType, $message, $isInternal ? 1 : 0]);

        $pdo->prepare('UPDATE support_tickets SET updated_at = NOW() WHERE id = ?')->execute([$ticketId]);

        return ['success' => true];
    } catch (Exception $e) {
        return ['success' => false, 'message' => 'Failed to add ticket message: ' . $e->getMessage()];
    }
}

function mapSupportTicketRow(array $row): array
{
    return [
        'id' => (int) ($row['id'] ?? 0),
        'user_id' => (int) ($row['user_id'] ?? 0),
        'subject' => $row['subject'] ?? '',
        'status' => $row['status'] ?? 'open',
        'priority' => $row['priority'] ?? 'normal',
        'assigned_to' => isset($row['assigned_to']) ? (int) $row['assigned_to'] : null,
        'created_at' => $row['created_at'] ?? null,
        'updated_at' => $row['updated_at'] ?? null,
        'closed_by' => isset($row['closed_by']) ? (int) $row['closed_by'] : null,
        'closed_at' => $row['closed_at'] ?? null,
        'user_name' => $row['user_name'] ?? null,
        'user_email' => $row['user_email'] ?? null,
        'assigned_username' => $row['assigned_username'] ?? null,
        'closed_username' => $row['closed_username'] ?? null,
    ];
}

function getSupportTicketById(int $ticketId): ?array
{
    ensureSupportTicketSchema();

    try {
        $pdo = getDB();
        $stmt = $pdo->prepare(
            'SELECT st.*, u.username AS user_name, u.email AS user_email,
                    au.username AS assigned_username, cu.username AS closed_username
             FROM support_tickets st
             LEFT JOIN users u ON st.user_id = u.id
             LEFT JOIN users au ON st.assigned_to = au.id
             LEFT JOIN users cu ON st.closed_by = cu.id
             WHERE st.id = ? LIMIT 1'
        );
        $stmt->execute([$ticketId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
    } catch (Exception $e) {
        return null;
    }

    if (!$row) {
        return null;
    }

    return mapSupportTicketRow($row);
}

function getSupportTicketMessages(int $ticketId): array
{
    ensureSupportTicketSchema();

    try {
        $pdo = getDB();
        $stmt = $pdo->prepare(
            'SELECT sm.*, u.username, u.is_admin
             FROM support_messages sm
             LEFT JOIN users u ON sm.author_id = u.id
             WHERE sm.ticket_id = ?
             ORDER BY sm.created_at ASC'
        );
        $stmt->execute([$ticketId]);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    } catch (Exception $e) {
        return [];
    }

    foreach ($rows as &$row) {
        $row['id'] = (int) ($row['id'] ?? 0);
        $row['ticket_id'] = (int) ($row['ticket_id'] ?? 0);
        $row['author_id'] = isset($row['author_id']) ? (int) $row['author_id'] : null;
        $row['is_internal'] = !empty($row['is_internal']);
        $row['author_type'] = $row['author_type'] ?? 'user';
        $row['created_at'] = $row['created_at'] ?? null;
    }
    unset($row);

    return $rows;
}

function getUserSupportTickets(int $userId): array
{
    ensureSupportTicketSchema();

    try {
        $pdo = getDB();
        $stmt = $pdo->prepare('SELECT * FROM support_tickets WHERE user_id = ? ORDER BY updated_at DESC');
        $stmt->execute([$userId]);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    } catch (Exception $e) {
        return [];
    }

    return array_map('mapSupportTicketRow', $rows);
}

function getAllSupportTickets(?string $status = null, ?int $assignedTo = null, ?int $limit = null, int $offset = 0, bool $onlyUnassigned = false): array
{
    ensureSupportTicketSchema();

    $conditions = [];
    $params = [];

    if ($status !== null && $status !== '') {
        $conditions[] = 'st.status = ?';
        $params[] = normalizeSupportTicketStatus($status);
    }

    if ($assignedTo !== null) {
        $conditions[] = 'st.assigned_to = ?';
        $params[] = $assignedTo;
    }

    if ($onlyUnassigned) {
        $conditions[] = 'st.assigned_to IS NULL';
    }

    $where = '';
    if (!empty($conditions)) {
        $where = 'WHERE ' . implode(' AND ', $conditions);
    }

    try {
        $pdo = getDB();
        $sql = 'SELECT st.*, u.username AS user_name, u.email AS user_email,
                       au.username AS assigned_username, cu.username AS closed_username
                FROM support_tickets st
                LEFT JOIN users u ON st.user_id = u.id
                LEFT JOIN users au ON st.assigned_to = au.id
                LEFT JOIN users cu ON st.closed_by = cu.id
                ' . $where . '
                ORDER BY st.updated_at DESC';

        if ($limit !== null) {
            $limit = max(0, (int) $limit);
            $offset = max(0, (int) $offset);
            $sql .= ' LIMIT ? OFFSET ?';
            $params[] = $limit;
            $params[] = $offset;
        }

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    } catch (Exception $e) {
        return [];
    }

    return array_map('mapSupportTicketRow', $rows);
}

function countSupportTickets(?string $status = null, ?int $assignedTo = null, bool $onlyUnassigned = false): int
{
    ensureSupportTicketSchema();

    $conditions = [];
    $params = [];

    if ($status !== null && $status !== '') {
        $conditions[] = 'st.status = ?';
        $params[] = normalizeSupportTicketStatus($status);
    }

    if ($assignedTo !== null) {
        $conditions[] = 'st.assigned_to = ?';
        $params[] = $assignedTo;
    }

    if ($onlyUnassigned) {
        $conditions[] = 'st.assigned_to IS NULL';
    }

    $where = '';
    if (!empty($conditions)) {
        $where = 'WHERE ' . implode(' AND ', $conditions);
    }

    try {
        $pdo = getDB();
        $stmt = $pdo->prepare('SELECT COUNT(*) FROM support_tickets st ' . $where);
        $stmt->execute($params);

        return (int) $stmt->fetchColumn();
    } catch (Exception $e) {
        return 0;
    }
}

function assignSupportTicket(int $ticketId, ?int $adminId, int $actorId): array
{
    ensureSupportTicketSchema();

    try {
        $pdo = getDB();
        $stmt = $pdo->prepare('UPDATE support_tickets SET assigned_to = ?, updated_at = NOW() WHERE id = ?');
        $stmt->execute([$adminId, $ticketId]);

        if (function_exists('logAuditEvent')) {
            logAuditEvent('support_ticket_assigned', 'support_tickets', $ticketId, null, [
                'assigned_to' => $adminId,
            ], $ticketId, $actorId);
        }

        return ['success' => true];
    } catch (Exception $e) {
        return ['success' => false, 'message' => 'Failed to assign ticket: ' . $e->getMessage()];
    }
}

function updateSupportTicketStatus(int $ticketId, string $status, int $actorId): array
{
    ensureSupportTicketSchema();

    $status = normalizeSupportTicketStatus($status);

    try {
        $pdo = getDB();

        $closedBy = null;
        $closedAt = null;

        if ($status === 'closed') {
            $closedBy = $actorId;
            $closedAt = date('Y-m-d H:i:s');
        }

        $stmt = $pdo->prepare(
            'UPDATE support_tickets
             SET status = ?,
                 closed_by = ?,
                 closed_at = ?,
                 updated_at = NOW()
             WHERE id = ?'
        );
        $stmt->execute([$status, $closedBy, $closedAt, $ticketId]);

        if (function_exists('logAuditEvent')) {
            logAuditEvent('support_ticket_status_updated', 'support_tickets', $ticketId, null, [
                'status' => $status,
            ], $ticketId, $actorId);
        }

        return ['success' => true];
    } catch (Exception $e) {
        return ['success' => false, 'message' => 'Failed to update ticket status: ' . $e->getMessage()];
    }
}

function getSupportTicketStatistics(): array
{
    ensureSupportTicketSchema();

    try {
        $pdo = getDB();
        $stmt = $pdo->query(
            "SELECT
                SUM(CASE WHEN status = 'open' THEN 1 ELSE 0 END) AS open_total,
                SUM(CASE WHEN status = 'in_progress' THEN 1 ELSE 0 END) AS in_progress_total,
                SUM(CASE WHEN status = 'resolved' THEN 1 ELSE 0 END) AS resolved_total,
                SUM(CASE WHEN status = 'closed' THEN 1 ELSE 0 END) AS closed_total,
                SUM(CASE WHEN assigned_to IS NULL THEN 1 ELSE 0 END) AS unassigned_total,
                COUNT(*) AS total
            FROM support_tickets"
        );

        $row = $stmt->fetch(PDO::FETCH_ASSOC) ?: [];
    } catch (Exception $e) {
        $row = [];
    }

    return [
        'total' => (int) ($row['total'] ?? 0),
        'open' => (int) ($row['open_total'] ?? 0),
        'in_progress' => (int) ($row['in_progress_total'] ?? 0),
        'resolved' => (int) ($row['resolved_total'] ?? 0),
        'closed' => (int) ($row['closed_total'] ?? 0),
        'unassigned' => (int) ($row['unassigned_total'] ?? 0),
    ];
}

function closeSupportTicketByUser(int $ticketId, int $userId): array
{
    $ticket = getSupportTicketById($ticketId);
    if (!$ticket || $ticket['user_id'] !== $userId) {
        return ['success' => false, 'message' => 'Ticket not found.'];
    }

    return updateSupportTicketStatus($ticketId, 'closed', $userId);
}

function dispatchEmailCampaign(string $subject, string $bodyHtml, ?string $bodyText, bool $isHtml, string $targetType, array $groupIds, int $adminId): array
{
    ensureEmailCampaignSchema();
    ensureGroupInfrastructure();
    ensureUserEmailVerificationSchema();

    $subject = trim($subject);
    if ($subject === '') {
        return ['success' => false, 'message' => 'Subject is required.'];
    }

    $targetType = $targetType === 'group' ? 'group' : 'all';
    $groupIds = array_values(array_unique(array_map('intval', $groupIds)));

    try {
        $pdo = getDB();

        if ($targetType === 'group' && empty($groupIds)) {
            return ['success' => false, 'message' => 'Please choose at least one group.'];
        }

        if ($targetType === 'group') {
            $placeholders = implode(',', array_fill(0, count($groupIds), '?'));
            $stmt = $pdo->prepare(
                "SELECT DISTINCT u.id, u.email, u.username, u.email_verified
                 FROM users u
                 INNER JOIN user_group_memberships gm ON gm.user_id = u.id
                 INNER JOIN admin_groups g ON gm.group_id = g.id AND g.is_active = 1
                 WHERE gm.group_id IN ($placeholders) AND u.is_banned = 0"
            );
            $stmt->execute($groupIds);
        } else {
            $stmt = $pdo->query(
                "SELECT id, email, username, email_verified
                 FROM users
                 WHERE is_banned = 0"
            );
        }

        $recipients = [];
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $email = trim($row['email'] ?? '');
            if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                continue;
            }

            if (isEmailVerificationRequired() && empty($row['email_verified'])) {
                continue;
            }

            $recipients[] = [
                'id' => (int) $row['id'],
                'email' => $email,
                'username' => $row['username'] ?? '',
            ];
        }

        if (empty($recipients)) {
            return ['success' => false, 'message' => 'No recipients matched the selected criteria.'];
        }

        $stmt = $pdo->prepare(
            "INSERT INTO email_campaigns (
                subject,
                body_html,
                body_text,
                is_html,
                target_type,
                target_groups,
                status,
                created_by,
                created_at
            ) VALUES (?, ?, ?, ?, ?, ?, 'sending', ?, NOW())"
        );
        $targetGroupsJson = $targetType === 'group' ? json_encode($groupIds) : null;
        $stmt->execute([
            $subject,
            $bodyHtml,
            $bodyText,
            $isHtml ? 1 : 0,
            $targetType,
            $targetGroupsJson,
            $adminId,
        ]);

        $campaignId = (int) $pdo->lastInsertId();

        $successCount = 0;
        $failureCount = 0;

        foreach ($recipients as $recipient) {
            $content = $isHtml && $bodyHtml !== '' ? $bodyHtml : ($bodyText ?? strip_tags($bodyHtml));
            $content = str_replace(['{{username}}', '{{email}}'], [$recipient['username'], $recipient['email']], $content);

            $sent = sendEmail(
                $recipient['email'],
                $subject,
                $content,
                [
                    'is_html' => $isHtml,
                    'headers' => ['X-Campaign-ID' => (string) $campaignId],
                ]
            );

            if ($sent) {
                $successCount++;
            } else {
                $failureCount++;
            }
        }

        $status = $successCount > 0 ? 'sent' : 'failed';
        $update = $pdo->prepare(
            'UPDATE email_campaigns
             SET status = ?,
                 sent_at = NOW(),
                 total_recipients = ?,
                 success_count = ?,
                 failure_count = ?
             WHERE id = ?'
        );
        $update->execute([$status, count($recipients), $successCount, $failureCount, $campaignId]);

        if (function_exists('logAuditEvent')) {
            logAuditEvent('email_campaign_sent', 'email_campaigns', $campaignId, null, [
                'status' => $status,
                'total_recipients' => count($recipients),
            ], $campaignId, $adminId);
        }

        $message = $status === 'sent'
            ? sprintf('Campaign sent to %d recipients with %d failures.', $successCount, $failureCount)
            : 'Failed to send campaign emails.';

        return ['success' => $status === 'sent', 'message' => $message, 'campaign_id' => $campaignId];
    } catch (Exception $e) {
        return ['success' => false, 'message' => 'Failed to send campaign: ' . $e->getMessage()];
    }
}

function getEmailCampaigns(int $limit = 20): array
{
    ensureEmailCampaignSchema();

    $limit = max(1, min(100, $limit));

    try {
        $pdo = getDB();
        $stmt = $pdo->query(
            'SELECT ec.*, u.username AS created_by_username
             FROM email_campaigns ec
             LEFT JOIN users u ON ec.created_by = u.id
             ORDER BY ec.created_at DESC
             LIMIT ' . (int) $limit
        );
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    } catch (Exception $e) {
        return [];
    }

    foreach ($rows as &$row) {
        $row['id'] = (int) ($row['id'] ?? 0);
        $row['is_html'] = !empty($row['is_html']);
        $row['total_recipients'] = isset($row['total_recipients']) ? (int) $row['total_recipients'] : null;
        $row['success_count'] = isset($row['success_count']) ? (int) $row['success_count'] : null;
        $row['failure_count'] = isset($row['failure_count']) ? (int) $row['failure_count'] : null;
        $row['target_groups'] = isset($row['target_groups']) ? json_decode((string) $row['target_groups'], true) : null;
    }
    unset($row);

    return $rows;
}

function shouldBypassCustomErrorHandling(): bool
{
    if (defined('SKIP_CUSTOM_ERROR_HANDLING') && SKIP_CUSTOM_ERROR_HANDLING) {
        return true;
    }

    return PHP_SAPI === 'cli';
}

function initializeSystemErrorHandling(): void
{
    static $initialized = false;

    if ($initialized || shouldBypassCustomErrorHandling()) {
        return;
    }

    set_error_handler('handlePhpError');
    set_exception_handler('handleUncaughtException');
    register_shutdown_function('handleFatalShutdown');

    $initialized = true;
}

function getSafeSiteDisplayNameForErrors(): string
{
    $fallback = defined('SITE_NAME') ? (string) SITE_NAME : 'Subdomain Manager';

    try {
        if (function_exists('getSystemSetting')) {
            $configured = getSystemSetting('site_display_name', $fallback);
            if (is_string($configured)) {
                $trimmed = trim($configured);
                if ($trimmed !== '') {
                    return $trimmed;
                }
            }
        }
    } catch (Throwable $e) {
        return $fallback;
    }

    return $fallback;
}

function isFatalErrorSeverity(int $severity): bool
{
    $fatalTypes = [
        E_ERROR,
        E_PARSE,
        E_CORE_ERROR,
        E_COMPILE_ERROR,
        E_USER_ERROR,
        E_RECOVERABLE_ERROR,
    ];

    return in_array($severity, $fatalTypes, true);
}

function getPhpErrorSeverityLabel(int $severity): string
{
    $map = [
        E_ERROR => 'Fatal Error',
        E_WARNING => 'Warning',
        E_PARSE => 'Parse Error',
        E_NOTICE => 'Notice',
        E_CORE_ERROR => 'Core Error',
        E_CORE_WARNING => 'Core Warning',
        E_COMPILE_ERROR => 'Compile Error',
        E_COMPILE_WARNING => 'Compile Warning',
        E_USER_ERROR => 'User Error',
        E_USER_WARNING => 'User Warning',
        E_USER_NOTICE => 'User Notice',
        E_STRICT => 'Runtime Notice',
        E_RECOVERABLE_ERROR => 'Recoverable Error',
        E_DEPRECATED => 'Deprecated Notice',
        E_USER_DEPRECATED => 'User Deprecated Notice',
    ];

    return $map[$severity] ?? 'Error';
}

function maskSensitiveLoggingData($value, ?string $key = null)
{
    if (is_object($value)) {
        $value = (array) $value;
    }

    if (!is_array($value)) {
        return $value;
    }

    $masked = [];
    foreach ($value as $subKey => $subValue) {
        $candidateKey = $key === null ? (string) $subKey : $key . '.' . $subKey;
        if (preg_match('/(password|pass|secret|token|key|authorization|cookie)/i', (string) $subKey)) {
            $masked[$subKey] = '***redacted***';
            continue;
        }

        if (is_array($subValue) || is_object($subValue)) {
            $masked[$subKey] = maskSensitiveLoggingData($subValue, $candidateKey);
        } else {
            $masked[$subKey] = $subValue;
        }
    }

    return $masked;
}

function collectRequestSnapshotForErrorLogging(): array
{
    $snapshot = [
        'method' => $_SERVER['REQUEST_METHOD'] ?? null,
        'uri' => $_SERVER['REQUEST_URI'] ?? null,
        'query' => maskSensitiveLoggingData($_GET ?? []),
        'body' => maskSensitiveLoggingData($_POST ?? []),
    ];

    if (!empty($_SERVER['HTTP_REFERER'])) {
        $snapshot['referer'] = $_SERVER['HTTP_REFERER'];
    }

    if (!empty($_SERVER['CONTENT_TYPE'])) {
        $snapshot['content_type'] = $_SERVER['CONTENT_TYPE'];
    }

    return $snapshot;
}

function stringifyStackTrace(array $trace): string
{
    if (empty($trace)) {
        return '';
    }

    $lines = [];
    foreach ($trace as $index => $frame) {
        $file = $frame['file'] ?? '[internal function]';
        $line = isset($frame['line']) ? (string) $frame['line'] : '?';
        $class = $frame['class'] ?? '';
        $type = $frame['type'] ?? '';
        $function = $frame['function'] ?? 'unknown';
        $lines[] = sprintf('#%d %s%s%s at %s:%s', $index, $class, $type, $function, $file, $line);
    }

    return implode(PHP_EOL, $lines);
}

function generateSystemErrorReferenceCode(): string
{
    try {
        $random = strtoupper(bin2hex(random_bytes(4)));
    } catch (Throwable $e) {
        $random = strtoupper(substr(md5((string) microtime(true)), 0, 8));
    }

    return 'ERR-' . date('YmdHis') . '-' . substr($random, 0, 8);
}

function logSystemErrorEvent(string $type, string $message, ?string $file = null, ?int $line = null, array $context = []): ?string
{
    static $isLogging = false;

    if ($isLogging) {
        return null;
    }

    $isLogging = true;
    $referenceCode = generateSystemErrorReferenceCode();

    try {
        $pdo = getDB();
        ensureSystemErrorLogSchema();

        $snapshot = collectRequestSnapshotForErrorLogging();
        $stackTrace = $context['stack_trace'] ?? null;
        if (isset($context['stack_trace'])) {
            unset($context['stack_trace']);
        }

        $ipAddress = $_SERVER['REMOTE_ADDR'] ?? null;
        if (function_exists('getClientIP')) {
            try {
                $ipAddress = getClientIP();
            } catch (Throwable $ignored) {
                $ipAddress = $_SERVER['REMOTE_ADDR'] ?? null;
            }
        }

        $sessionUserId = null;
        if (isset($_SESSION['user_id']) && is_numeric($_SESSION['user_id'])) {
            $sessionUserId = (int) $_SESSION['user_id'];
        }

        $severityLabel = $context['severity_label'] ?? null;

        if (!isset($context['ip_address']) && $ipAddress) {
            $context['ip_address'] = $ipAddress;
        }
        if (!isset($context['user_agent']) && isset($_SERVER['HTTP_USER_AGENT'])) {
            $context['user_agent'] = $_SERVER['HTTP_USER_AGENT'];
        }

        $requestData = json_encode($snapshot, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_PARTIAL_OUTPUT_ON_ERROR);
        if ($requestData !== null && strlen($requestData) > 65535) {
            $requestData = substr($requestData, 0, 65535);
        }
        $contextJson = !empty($context)
            ? json_encode($context, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_PARTIAL_OUTPUT_ON_ERROR)
            : null;
        if ($contextJson !== null && strlen($contextJson) > 65535) {
            $contextJson = substr($contextJson, 0, 65535);
        }

        $messageForStorage = $message;
        if (function_exists('mb_substr')) {
            $messageForStorage = mb_substr($messageForStorage, 0, 65000);
        } elseif (strlen($messageForStorage) > 65000) {
            $messageForStorage = substr($messageForStorage, 0, 65000);
        }

        $stmt = $pdo->prepare(
            'INSERT INTO system_error_logs (
                error_type,
                error_severity,
                error_message,
                error_file,
                error_line,
                stack_trace,
                request_uri,
                request_method,
                request_data,
                context_json,
                session_user_id,
                ip_address,
                user_agent,
                reference_code
            ) VALUES (
                :error_type,
                :error_severity,
                :error_message,
                :error_file,
                :error_line,
                :stack_trace,
                :request_uri,
                :request_method,
                :request_data,
                :context_json,
                :session_user_id,
                :ip_address,
                :user_agent,
                :reference_code
            )'
        );

        $stmt->execute([
            ':error_type' => substr($type, 0, 50),
            ':error_severity' => $severityLabel ? substr($severityLabel, 0, 100) : null,
            ':error_message' => $messageForStorage,
            ':error_file' => $file ? substr($file, 0, 255) : null,
            ':error_line' => $line,
            ':stack_trace' => $stackTrace,
            ':request_uri' => $snapshot['uri'] ?? null,
            ':request_method' => $snapshot['method'] ?? null,
            ':request_data' => $requestData,
            ':context_json' => $contextJson,
            ':session_user_id' => $sessionUserId,
            ':ip_address' => $ipAddress ? substr($ipAddress, 0, 45) : null,
            ':user_agent' => isset($_SERVER['HTTP_USER_AGENT']) ? substr((string) $_SERVER['HTTP_USER_AGENT'], 0, 1000) : null,
            ':reference_code' => $referenceCode,
        ]);
    } catch (Throwable $e) {
        error_log('[system-error-log] Failed to persist error log (' . $referenceCode . '): ' . $e->getMessage());
    } finally {
        $isLogging = false;
    }

    return $referenceCode;
}

function shouldReturnJsonErrorResponse(): bool
{
    if (PHP_SAPI === 'cli') {
        return false;
    }

    $script = $_SERVER['SCRIPT_NAME'] ?? '';
    if (strpos($script, '/api/') !== false || strpos($script, '/ajax/') !== false) {
        return true;
    }

    if (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') {
        return true;
    }

    $accept = $_SERVER['HTTP_ACCEPT'] ?? '';
    if ($accept !== '' && stripos($accept, 'application/json') !== false && stripos($accept, 'text/html') === false) {
        return true;
    }

    $contentType = $_SERVER['CONTENT_TYPE'] ?? '';
    if ($contentType !== '' && stripos($contentType, 'application/json') !== false) {
        return true;
    }

    return false;
}

function renderFriendlyErrorResponse(?string $referenceCode = null, int $statusCode = 500): void
{
    static $rendered = false;

    if ($rendered || shouldBypassCustomErrorHandling()) {
        return;
    }

    $rendered = true;

    while (ob_get_level() > 0) {
        ob_end_clean();
    }

    http_response_code($statusCode);

    $timestamp = date('Y-m-d H:i:s T');
    $siteName = getSafeSiteDisplayNameForErrors();
    $currentUrl = $_SERVER['REQUEST_URI'] ?? ($_SERVER['PHP_SELF'] ?? '');

    if (shouldReturnJsonErrorResponse()) {
        header('Content-Type: application/json; charset=UTF-8', true, $statusCode);

        $payload = [
            'status' => 'error',
            'message' => 'An unexpected error occurred. Please report this issue to the administrators with the steps you were taking, the URL, and the date/time shown.',
            'reference' => $referenceCode,
            'timestamp' => $timestamp,
            'url' => $currentUrl,
        ];

        echo json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_PARTIAL_OUTPUT_ON_ERROR);
        return;
    }

    if (!headers_sent()) {
        header('Content-Type: text/html; charset=UTF-8', true, $statusCode);
    }

    $referenceHtml = $referenceCode ? '<p class="lead mb-1">Reference code: <strong>' . htmlspecialchars($referenceCode, ENT_QUOTES, 'UTF-8') . '</strong></p>' : '';
    $urlHtml = $currentUrl ? '<p class="mb-0 text-muted">URL: <code>' . htmlspecialchars($currentUrl, ENT_QUOTES, 'UTF-8') . '</code></p>' : '';

    echo '<!DOCTYPE html>';
    echo '<html lang="en">';
    echo '<head>';
    echo '<meta charset="UTF-8">';
    echo '<meta name="viewport" content="width=device-width, initial-scale=1.0">';
    echo '<title>' . htmlspecialchars($siteName, ENT_QUOTES, 'UTF-8') . ' - Unexpected Error</title>';
    echo '<style>';
    echo 'body{margin:0;font-family:"Segoe UI",Roboto,sans-serif;background:linear-gradient(135deg,#1f3c88,#142850);color:#f5f6fa;display:flex;align-items:center;justify-content:center;min-height:100vh;padding:20px;}';
    echo '.error-card{background:#1b1b2f;border-radius:16px;max-width:640px;width:100%;padding:40px;box-shadow:0 25px 60px rgba(15,32,39,0.4);}';
    echo '.error-card h1{font-size:2rem;margin-bottom:10px;color:#f9ca24;}';
    echo '.error-card p{line-height:1.6;}';
    echo '.error-card .meta{margin-top:20px;padding:15px;border-radius:12px;background:rgba(255,255,255,0.05);font-size:0.95rem;}';
    echo '.error-card .meta strong{color:#f9ca24;}';
    echo '.error-card .actions{margin-top:30px;display:flex;flex-wrap:wrap;gap:10px;}';
    echo '.error-card .actions a{padding:10px 18px;border-radius:50px;text-decoration:none;font-weight:600;background:#f9ca24;color:#1b1b2f;transition:all 0.2s ease;}';
    echo '.error-card .actions a.secondary{background:transparent;border:1px solid rgba(249,202,36,0.5);color:#f5f6fa;}';
    echo '.error-card .actions a:hover{transform:translateY(-2px);box-shadow:0 10px 20px rgba(249,202,36,0.2);}';
    echo '@media(max-width:600px){.error-card{padding:30px;border-radius:14px;}}';
    echo '</style>';
    echo '</head>';
    echo '<body>';
    echo '<div class="error-card">';
    echo '<h1>We hit a snag.</h1>';
    echo '<p class="lead">An unexpected error occurred while processing your request. Our engineering team has been notified.</p>';
    echo '<p>Please report this issue to the administrators and include a short summary of what you were doing, the page URL, and the date/time shown below.</p>';
    echo '<div class="meta">';
    echo '<p class="mb-1"><strong>Timestamp:</strong> ' . htmlspecialchars($timestamp, ENT_QUOTES, 'UTF-8') . '</p>';
    echo $referenceHtml;
    echo $urlHtml;
    echo '</div>';
    echo '<div class="actions">';
    echo '<a href="/">Return to Home</a>';
    echo '<a href="mailto:' . htmlspecialchars('support@' . (defined('DOMAIN') ? DOMAIN : 'example.com'), ENT_QUOTES, 'UTF-8') . '" class="secondary">Contact Support</a>';
    echo '</div>';
    echo '</div>';
    echo '</body>';
    echo '</html>';
}

function handlePhpError(int $severity, string $message, string $file, int $line): bool
{
    if (!(error_reporting() & $severity)) {
        return false;
    }

    $context = [
        'severity_code' => $severity,
        'severity_label' => getPhpErrorSeverityLabel($severity),
    ];

    if (!in_array($severity, [E_NOTICE, E_USER_NOTICE, E_STRICT, E_DEPRECATED, E_USER_DEPRECATED], true)) {
        $context['stack_trace'] = stringifyStackTrace(debug_backtrace(DEBUG_BACKTRACE_IGNORE_ARGS));
    }

    $reference = logSystemErrorEvent('php_error', $message, $file, $line, $context);

    if (isFatalErrorSeverity($severity)) {
        renderFriendlyErrorResponse($reference);
        exit;
    }

    return true;
}

function handleUncaughtException(Throwable $throwable): void
{
    $type = $throwable instanceof PDOException ? 'database_exception' : 'uncaught_exception';

    $context = [
        'severity_label' => get_class($throwable),
        'severity_code' => $throwable->getCode(),
        'stack_trace' => $throwable->getTraceAsString(),
    ];

    $reference = logSystemErrorEvent($type, $throwable->getMessage(), $throwable->getFile(), (int) $throwable->getLine(), $context);

    renderFriendlyErrorResponse($reference);
    exit;
}

function handleFatalShutdown(): void
{
    if (shouldBypassCustomErrorHandling()) {
        return;
    }

    $error = error_get_last();
    if (!$error) {
        return;
    }

    if (!isFatalErrorSeverity((int) $error['type'])) {
        return;
    }

    $context = [
        'severity_code' => $error['type'],
        'severity_label' => getPhpErrorSeverityLabel((int) $error['type']),
    ];

    $reference = logSystemErrorEvent('fatal_error', $error['message'] ?? 'Fatal error', $error['file'] ?? null, $error['line'] ?? null, $context);

    renderFriendlyErrorResponse($reference);
    exit;
}

function ensureSystemErrorLogSchema(): void
{
    static $ensured = false;

    if ($ensured) {
        return;
    }

    try {
        $pdo = getDB();
        $pdo->exec(
            'CREATE TABLE IF NOT EXISTS system_error_logs (
                id BIGINT AUTO_INCREMENT PRIMARY KEY,
                error_type VARCHAR(50) NOT NULL,
                error_severity VARCHAR(100) DEFAULT NULL,
                error_message TEXT NOT NULL,
                error_file VARCHAR(255) DEFAULT NULL,
                error_line INT DEFAULT NULL,
                stack_trace MEDIUMTEXT DEFAULT NULL,
                request_uri TEXT DEFAULT NULL,
                request_method VARCHAR(16) DEFAULT NULL,
                request_data MEDIUMTEXT DEFAULT NULL,
                context_json MEDIUMTEXT DEFAULT NULL,
                session_user_id INT DEFAULT NULL,
                ip_address VARCHAR(45) DEFAULT NULL,
                user_agent TEXT DEFAULT NULL,
                reference_code VARCHAR(36) DEFAULT NULL,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                INDEX idx_error_type (error_type),
                INDEX idx_error_created (created_at),
                INDEX idx_error_reference (reference_code)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4'
        );

        $ensured = true;
    } catch (Throwable $e) {
        error_log('Failed to ensure system_error_logs table: ' . $e->getMessage());
    }
}

function getSystemErrorLogTypes(): array
{
    return [
        'php_error' => 'PHP Error',
        'fatal_error' => 'Fatal Error',
        'uncaught_exception' => 'Uncaught Exception',
        'database_exception' => 'Database Exception',
    ];
}

function normalizeSystemErrorFilters(array $filters): array
{
    $normalized = [
        'type' => null,
        'search' => null,
        'date_from' => null,
        'date_to' => null,
    ];

    if (!empty($filters['type'])) {
        $candidate = strtolower(trim((string) $filters['type']));
        $types = array_keys(getSystemErrorLogTypes());
        if (in_array($candidate, $types, true)) {
            $normalized['type'] = $candidate;
        }
    }

    if (!empty($filters['search'])) {
        $normalized['search'] = trim((string) $filters['search']);
    }

    if (!empty($filters['date_from'])) {
        $normalized['date_from'] = $filters['date_from'];
    }

    if (!empty($filters['date_to'])) {
        $normalized['date_to'] = $filters['date_to'];
    }

    return $normalized;
}

function fetchSystemErrorLogs(int $limit = 25, int $offset = 0, array $filters = []): array
{
    try {
        ensureSystemErrorLogSchema();
        $pdo = getDB();
    } catch (Throwable $e) {
        return [];
    }

    $limit = max(1, min($limit, 100));
    $offset = max(0, $offset);

    $filters = normalizeSystemErrorFilters($filters);
    $conditions = [];
    $params = [];

    if ($filters['type']) {
        $conditions[] = 'error_type = :type';
        $params[':type'] = $filters['type'];
    }

    if ($filters['search']) {
        $conditions[] = '(error_message LIKE :search OR reference_code LIKE :search)';
        $params[':search'] = '%' . $filters['search'] . '%';
    }

    if ($filters['date_from']) {
        $conditions[] = 'created_at >= :date_from';
        $params[':date_from'] = $filters['date_from'] . ' 00:00:00';
    }

    if ($filters['date_to']) {
        $conditions[] = 'created_at <= :date_to';
        $params[':date_to'] = $filters['date_to'] . ' 23:59:59';
    }

    $sql = 'SELECT * FROM system_error_logs';
    if (!empty($conditions)) {
        $sql .= ' WHERE ' . implode(' AND ', $conditions);
    }
    $sql .= ' ORDER BY created_at DESC LIMIT :limit OFFSET :offset';

    $stmt = $pdo->prepare($sql);
    foreach ($params as $name => $value) {
        $stmt->bindValue($name, $value);
    }
    $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);

    if (!$stmt->execute()) {
        return [];
    }

    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

    foreach ($rows as &$row) {
        $row['id'] = isset($row['id']) ? (int) $row['id'] : null;
        if (isset($row['session_user_id'])) {
            $row['session_user_id'] = $row['session_user_id'] !== null ? (int) $row['session_user_id'] : null;
            if ($row['session_user_id'] === 0) {
                $row['session_user_id'] = null;
            }
        } else {
            $row['session_user_id'] = null;
        }
        $row['request_snapshot'] = null;
        if (!empty($row['request_data'])) {
            $row['request_snapshot'] = json_decode((string) $row['request_data'], true);
        }
        $row['context_details'] = null;
        if (!empty($row['context_json'])) {
            $row['context_details'] = json_decode((string) $row['context_json'], true);
        }
        $row['created_at'] = $row['created_at'] ?? null;
    }
    unset($row);

    return $rows;
}

function countSystemErrorLogs(array $filters = []): int
{
    try {
        ensureSystemErrorLogSchema();
        $pdo = getDB();
    } catch (Throwable $e) {
        return 0;
    }

    $filters = normalizeSystemErrorFilters($filters);
    $conditions = [];
    $params = [];

    if ($filters['type']) {
        $conditions[] = 'error_type = :type';
        $params[':type'] = $filters['type'];
    }

    if ($filters['search']) {
        $conditions[] = '(error_message LIKE :search OR reference_code LIKE :search)';
        $params[':search'] = '%' . $filters['search'] . '%';
    }

    if ($filters['date_from']) {
        $conditions[] = 'created_at >= :date_from';
        $params[':date_from'] = $filters['date_from'] . ' 00:00:00';
    }

    if ($filters['date_to']) {
        $conditions[] = 'created_at <= :date_to';
        $params[':date_to'] = $filters['date_to'] . ' 23:59:59';
    }

    $sql = 'SELECT COUNT(*) FROM system_error_logs';
    if (!empty($conditions)) {
        $sql .= ' WHERE ' . implode(' AND ', $conditions);
    }

    $stmt = $pdo->prepare($sql);
    foreach ($params as $name => $value) {
        $stmt->bindValue($name, $value);
    }

    $stmt->execute();

    return (int) $stmt->fetchColumn();
}

function purgeSystemErrorLogs(?int $olderThanDays = null): bool
{
    try {
        ensureSystemErrorLogSchema();
        $pdo = getDB();
    } catch (Throwable $e) {
        return false;
    }

    if ($olderThanDays === null) {
        $pdo->exec('TRUNCATE TABLE system_error_logs');
        return true;
    }

    $olderThanDays = max(1, $olderThanDays);

    $stmt = $pdo->prepare('DELETE FROM system_error_logs WHERE created_at < (NOW() - INTERVAL :days DAY)');
    $stmt->bindValue(':days', $olderThanDays, PDO::PARAM_INT);

    return $stmt->execute();
}

function getSystemErrorLogById(int $id): ?array
{
    try {
        ensureSystemErrorLogSchema();
        $pdo = getDB();
    } catch (Throwable $e) {
        return null;
    }

    $stmt = $pdo->prepare('SELECT * FROM system_error_logs WHERE id = :id LIMIT 1');
    $stmt->bindValue(':id', $id, PDO::PARAM_INT);
    $stmt->execute();

    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$row) {
        return null;
    }

    $row['id'] = (int) $row['id'];
    $row['session_user_id'] = isset($row['session_user_id']) ? (int) $row['session_user_id'] : null;
    if ($row['session_user_id'] === 0) {
        $row['session_user_id'] = null;
    }
    $row['request_snapshot'] = !empty($row['request_data']) ? json_decode((string) $row['request_data'], true) : null;
    $row['context_details'] = !empty($row['context_json']) ? json_decode((string) $row['context_json'], true) : null;

    return $row;
}

function generateCaptchaImageUrl(): string
{
    try {
        $token = bin2hex(random_bytes(16));
    } catch (Throwable $e) {
        $token = (string) mt_rand(100000, 999999);
    }

    $timestamp = str_replace('.', '', (string) microtime(true));

    return 'includes/captcha_generator.php?refresh=' . rawurlencode($token)
        . '&t=' . rawurlencode($timestamp);
}
?>
