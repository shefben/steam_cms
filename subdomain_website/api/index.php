<?php
/**
 * DNS Management API Endpoints
 * Author: MiniMax Agent
 */

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization, X-API-Key, X-API-Secret');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

require_once __DIR__ . '/../includes/api_functions.php';
require_once __DIR__ . '/../includes/enhanced_functions.php';

// Start time for performance monitoring
$startTime = microtime(true);

/**
 * Send JSON response
 */
function sendResponse($data, $statusCode = 200) {
    global $startTime;
    
    http_response_code($statusCode);
    $data['processing_time'] = round((microtime(true) - $startTime) * 1000, 2) . 'ms';
    echo json_encode($data, JSON_PRETTY_PRINT);
    exit;
}

/**
 * Authenticate API request
 */
function authenticateRequest() {
    $headers = getallheaders();
    $apiKey = $headers['X-API-Key'] ?? $headers['x-api-key'] ?? $_GET['api_key'] ?? null;
    $apiSecret = $headers['X-API-Secret'] ?? $headers['x-api-secret'] ?? null;

    if (!$apiKey) {
        sendResponse(['error' => 'API key required'], 401);
    }

    if (!$apiSecret) {
        sendResponse(['error' => 'API secret required'], 401);
    }

    $keyInfo = validateApiKey($apiKey, $apiSecret);
    if (!$keyInfo) {
        sendResponse(['error' => 'Invalid or expired API key'], 401);
    }

    return $keyInfo;
}

/**
 * Get request data
 */
function getRequestData() {
    $input = file_get_contents('php://input');
    return json_decode($input, true) ?: [];
}

/**
 * Validate required fields
 */
function validateRequiredFields($data, $required) {
    $missing = [];
    foreach ($required as $field) {
        if (!isset($data[$field]) || empty($data[$field])) {
            $missing[] = $field;
        }
    }
    
    if (!empty($missing)) {
        sendResponse(['error' => 'Missing required fields: ' . implode(', ', $missing)], 400);
    }
}

// Get request method and endpoint
$method = $_SERVER['REQUEST_METHOD'];
$requestUri = $_SERVER['REQUEST_URI'];
$path = parse_url($requestUri, PHP_URL_PATH);
$pathParts = explode('/', trim($path, '/'));

// Remove 'api' from path if present
if (isset($pathParts[0]) && $pathParts[0] === 'api') {
    array_shift($pathParts);
}

$endpoint = $pathParts[0] ?? '';
$resourceId = $pathParts[1] ?? null;

// Authenticate the request
$keyInfo = authenticateRequest();
$userId = $keyInfo['user_id'];

// Route the request
try {
    switch ($endpoint) {
        case 'subdomains':
            handleSubdomainsApi($method, $resourceId, $userId, $keyInfo);
            break;
            
        case 'domains':
            handleDomainsApi($method, $userId, $keyInfo);
            break;
            
        case 'health':
            handleHealthApi($method, $userId, $keyInfo);
            break;
            
        default:
            sendResponse(['error' => 'Endpoint not found'], 404);
    }
} catch (Exception $e) {
    logApiRequest($keyInfo, $endpoint, $method, getRequestData(), 500, $e->getMessage(), microtime(true) - $startTime);
    sendResponse(['error' => 'Internal server error'], 500);
}

/**
 * Handle subdomains API
 */
function handleSubdomainsApi($method, $resourceId, $userId, $keyInfo) {
    global $startTime;
    
    switch ($method) {
        case 'GET':
            if ($resourceId) {
                // Get specific subdomain
                $subdomain = getSubdomainById($resourceId, $userId);
                if (!$subdomain) {
                    logApiRequest($keyInfo, 'subdomains/' . $resourceId, $method, null, 404, 'Subdomain not found', microtime(true) - $startTime);
                    sendResponse(['error' => 'Subdomain not found'], 404);
                }
                
                logApiRequest($keyInfo, 'subdomains/' . $resourceId, $method, null, 200, 'Subdomain retrieved', microtime(true) - $startTime);
                sendResponse(['subdomain' => $subdomain]);
            } else {
                // Get all user subdomains
                $subdomains = getUserSubdomainsForApi($userId);
                logApiRequest($keyInfo, 'subdomains', $method, null, 200, 'Subdomains listed', microtime(true) - $startTime);
                sendResponse(['subdomains' => $subdomains]);
            }
            break;
            
        case 'POST':
            // Create new subdomain
            $data = getRequestData();
            validateRequiredFields($data, ['subdomain', 'dns_type', 'dns_value', 'domain_id']);
            
            $result = createSubdomainViaApi($userId, $data);
            $statusCode = $result['success'] ? 201 : 400;
            
            logApiRequest($keyInfo, 'subdomains', $method, $data, $statusCode, $result['message'], microtime(true) - $startTime);
            sendResponse($result, $statusCode);
            break;
            
        case 'PUT':
            // Update subdomain
            if (!$resourceId) {
                sendResponse(['error' => 'Subdomain ID required'], 400);
            }
            
            $data = getRequestData();
            $result = updateSubdomainViaApi($resourceId, $userId, $data);
            $statusCode = $result['success'] ? 200 : 400;
            
            logApiRequest($keyInfo, 'subdomains/' . $resourceId, $method, $data, $statusCode, $result['message'], microtime(true) - $startTime);
            sendResponse($result, $statusCode);
            break;
            
        case 'DELETE':
            // Delete subdomain
            if (!$resourceId) {
                sendResponse(['error' => 'Subdomain ID required'], 400);
            }
            
            $result = deleteSubdomainViaApi($resourceId, $userId);
            $statusCode = $result['success'] ? 200 : 400;
            
            logApiRequest($keyInfo, 'subdomains/' . $resourceId, $method, null, $statusCode, $result['message'], microtime(true) - $startTime);
            sendResponse($result, $statusCode);
            break;
            
        default:
            sendResponse(['error' => 'Method not allowed'], 405);
    }
}

/**
 * Handle domains API
 */
function handleDomainsApi($method, $userId, $keyInfo) {
    global $startTime;
    
    if ($method === 'GET') {
        $domains = getAvailableDomains();
        logApiRequest($keyInfo, 'domains', $method, null, 200, 'Domains listed', microtime(true) - $startTime);
        sendResponse(['domains' => $domains]);
    } else {
        sendResponse(['error' => 'Method not allowed'], 405);
    }
}

/**
 * Handle health API
 */
function handleHealthApi($method, $userId, $keyInfo) {
    global $startTime;
    
    if ($method === 'GET') {
        $health = [
            'status' => 'healthy',
            'timestamp' => date('c'),
            'user_id' => $userId,
            'api_version' => '1.0'
        ];
        
        logApiRequest($keyInfo, 'health', $method, null, 200, 'Health check', microtime(true) - $startTime);
        sendResponse($health);
    } else {
        sendResponse(['error' => 'Method not allowed'], 405);
    }
}

/**
 * Get subdomain by ID for specific user
 */
function getSubdomainById($subdomainId, $userId) {
    $pdo = getDB();
    $stmt = $pdo->prepare("
        SELECT s.*, ad.domain_name
        FROM subdomains s
        LEFT JOIN available_domains ad ON s.domain_id = ad.id
        WHERE s.id = ? AND s.user_id = ?
    ");
    $stmt->execute([$subdomainId, $userId]);
    return $stmt->fetch(PDO::FETCH_ASSOC);
}

/**
 * Create subdomain via API
 */
function createSubdomainViaApi($userId, $data) {
    $domainId = isset($data['domain_id']) && $data['domain_id'] !== '' ? intval($data['domain_id']) : null;
    $subdomain = strtolower(trim($data['subdomain'] ?? ''));
    $dnsType = strtoupper(trim($data['dns_type'] ?? ''));
    $dnsValue = trim($data['dns_value'] ?? '');
    $ttl = isset($data['ttl']) ? intval($data['ttl']) : 3600;

    if (isUserBanned($userId)) {
        return ['success' => false, 'message' => 'Account is banned from managing DNS records.'];
    }

    if (!canCreateSubdomain($userId)) {
        return ['success' => false, 'message' => 'Maximum subdomain limit reached (3 per account)'];
    }

    if (!canAddDnsRecord($userId, $domainId)) {
        return ['success' => false, 'message' => 'Maximum DNS records limit reached for this domain (3 per domain)'];
    }

    if (!validateDNSRecordType($dnsType)) {
        return ['success' => false, 'message' => 'Invalid DNS type. Allowed: ' . implode(', ', getAllowedDnsRecordTypes())];
    }

    if (!isDnsTypeAllowedForUser($userId, $dnsType)) {
        return ['success' => false, 'message' => 'This DNS record type is not allowed for your account.'];
    }

    if (!validateSubdomain($subdomain)) {
        return ['success' => false, 'message' => 'Invalid subdomain format'];
    }

    if (!validateTTL($ttl)) {
        return ['success' => false, 'message' => 'TTL must be between 60 and 86400 seconds'];
    }

    switch ($dnsType) {
        case 'A':
            if (!validateIP($dnsValue)) {
                return ['success' => false, 'message' => 'Invalid IP address for A record'];
            }
            break;
        case 'AAAA':
            if (!filter_var($dnsValue, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6)) {
                return ['success' => false, 'message' => 'Invalid IPv6 address for AAAA record'];
            }
            break;
        case 'CNAME':
            if (!validateDomain($dnsValue)) {
                return ['success' => false, 'message' => 'Invalid domain for CNAME record'];
            }
            break;
        case 'REDIRECT':
            if (!filter_var($dnsValue, FILTER_VALIDATE_URL)) {
                return ['success' => false, 'message' => 'Invalid URL for redirect record'];
            }
            break;
    }

    try {
        $domainConfig = resolveDomainConfig($domainId);
    } catch (Exception $e) {
        return ['success' => false, 'message' => $e->getMessage()];
    }

    if (!isDomainAllowedForUser($userId, $domainConfig['id'] ?? null)) {
        return ['success' => false, 'message' => 'You are not allowed to manage records for the selected root domain.'];
    }

    if (isSubdomainBlocked($subdomain, $domainConfig['id'] ?? null)) {
        return ['success' => false, 'message' => 'This subdomain name is blocked by the administrator.'];
    }

    $pdo = getDB();

    try {
        if (!empty($domainConfig['id'])) {
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM subdomains WHERE subdomain = ? AND domain_id = ?");
            $stmt->execute([$subdomain, $domainConfig['id']]);
        } else {
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM subdomains WHERE subdomain = ? AND domain_id IS NULL");
            $stmt->execute([$subdomain]);
        }

        if ($stmt->fetchColumn() > 0) {
            return ['success' => false, 'message' => 'Subdomain already exists for the selected domain'];
        }

        $pdo->beginTransaction();

        $adapter = createDnsProviderAdapter($domainConfig);

        if (!$adapter->isHostnameAvailable($subdomain, false)) {
            throw new Exception('Subdomain not available');
        }

        $result = $adapter->createRecord($subdomain, $dnsType, $dnsValue, $ttl, false);
        if (!$result['success']) {
            $message = $result['error'] ?? 'DNS provider rejected the request';
            throw new Exception($message);
        }

        $providerRecordId = $result['record_id'] ?? null;
        $heRecordId = ($domainConfig['dns_provider'] ?? '') === 'hurricane_electric'
            ? $providerRecordId
            : null;

        $stmt = $pdo->prepare("
            INSERT INTO subdomains (user_id, domain_id, subdomain, dns_type, dns_value, ttl, is_wildcard, provider_record_id, he_record_id, status)
            VALUES (?, ?, ?, ?, ?, ?, 0, ?, ?, 'active')
        ");

        $stmt->execute([
            $userId,
            $domainConfig['id'] ?? null,
            $subdomain,
            $dnsType,
            $dnsValue,
            $ttl,
            $providerRecordId,
            $heRecordId
        ]);

        $subdomainId = $pdo->lastInsertId();

        addDnsHistory($subdomainId, $userId, 'create', null, null, null, $dnsType, $dnsValue, $ttl);
        logActivity($userId, 'subdomain_created_api', 'subdomains', $subdomainId, null, $data);

        $pdo->commit();

        if (!empty($domainConfig['id'])) {
            refreshDnsCacheForDomain((int) $domainConfig['id'], function () use ($adapter) {
                return $adapter->listRecords();
            });
        }

        $rootDomain = rtrim((string) ($domainConfig['domain_name'] ?? (defined('DOMAIN') ? DOMAIN : '')), '.');
        if ($rootDomain === '') {
            $rootDomain = rtrim((string) (defined('DOMAIN') ? DOMAIN : ''), '.');
        }
        $fullDomain = buildFullDomainName($subdomain, $rootDomain, false);

        return [
            'success' => true,
            'message' => 'Subdomain created successfully',
            'subdomain_id' => (int) $subdomainId,
            'full_domain' => $fullDomain,
            'provider_status' => $result['status'] ?? 'success'
        ];
    } catch (Exception $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        return ['success' => false, 'message' => 'Error creating subdomain: ' . $e->getMessage()];
    }
}

/**
 * Update subdomain via API
 */
function updateSubdomainViaApi($subdomainId, $userId, $data) {
    $pdo = getDB();

    try {
        if (isUserBanned($userId)) {
            return ['success' => false, 'message' => 'Account is banned from managing DNS records.'];
        }

        $stmt = $pdo->prepare("
            SELECT s.*, ad.domain_name, ad.dns_provider
            FROM subdomains s
            LEFT JOIN available_domains ad ON s.domain_id = ad.id
            WHERE s.id = ? AND s.user_id = ?
        ");
        $stmt->execute([$subdomainId, $userId]);
        $currentData = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$currentData) {
            return ['success' => false, 'message' => 'Subdomain not found'];
        }

        if (!isDomainAllowedForUser($userId, $currentData['domain_id'] ?? null)) {
            return ['success' => false, 'message' => 'You are not allowed to manage this root domain.'];
        }

        if (isSubdomainBlocked($currentData['subdomain'], $currentData['domain_id'] ?? null)) {
            return ['success' => false, 'message' => 'This subdomain has been blocked by the administrator.'];
        }

        $newDnsType = isset($data['dns_type']) ? strtoupper(trim($data['dns_type'])) : $currentData['dns_type'];
        $newDnsValue = isset($data['dns_value']) ? trim($data['dns_value']) : $currentData['dns_value'];
        $newTtl = isset($data['ttl']) ? intval($data['ttl']) : (int) $currentData['ttl'];

        if (!validateDNSRecordType($newDnsType)) {
            return ['success' => false, 'message' => 'Invalid DNS type. Allowed: ' . implode(', ', getAllowedDnsRecordTypes())];
        }

        if (!isDnsTypeAllowedForUser($userId, $newDnsType)) {
            return ['success' => false, 'message' => 'This DNS record type is not allowed for your account.'];
        }

        if (!validateTTL($newTtl)) {
            return ['success' => false, 'message' => 'TTL must be between 60 and 86400 seconds'];
        }

        switch ($newDnsType) {
            case 'A':
                if (!validateIP($newDnsValue)) {
                    return ['success' => false, 'message' => 'Invalid IP address for A record'];
                }
                break;
            case 'AAAA':
                if (!filter_var($newDnsValue, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6)) {
                    return ['success' => false, 'message' => 'Invalid IPv6 address for AAAA record'];
                }
                break;
            case 'CNAME':
                if (!validateDomain($newDnsValue)) {
                    return ['success' => false, 'message' => 'Invalid domain for CNAME record'];
                }
                break;
            case 'REDIRECT':
                if (!filter_var($newDnsValue, FILTER_VALIDATE_URL)) {
                    return ['success' => false, 'message' => 'Invalid URL for redirect record'];
                }
                break;
        }

        $pdo->beginTransaction();

        $domainName = rtrim((string) ($currentData['domain_name'] ?? (defined('DOMAIN') ? DOMAIN : '')), '.');
        if ($domainName === '') {
            throw new Exception('Domain configuration missing for this subdomain');
        }

        $currentData['domain_name'] = $domainName;
        $currentData['dns_provider'] = strtolower($currentData['dns_provider'] ?? 'hurricane_electric');
        $currentData['provider_record_id'] = $currentData['provider_record_id'] ?? ($currentData['he_record_id'] ?? null);

        $adapter = getDnsAdapterForSubdomain($currentData);
        $result = $adapter->updateRecord(
            $currentData['provider_record_id'],
            $currentData['subdomain'],
            $newDnsType,
            $newDnsValue,
            $newTtl,
            !empty($currentData['is_wildcard'])
        );

        if (!$result['success']) {
            $message = $result['error'] ?? 'DNS provider rejected the update';
            throw new Exception($message);
        }

        if (!empty($result['record_id'])) {
            $currentData['provider_record_id'] = $result['record_id'];
        }

        $heRecordId = $currentData['dns_provider'] === 'hurricane_electric'
            ? $currentData['provider_record_id']
            : ($currentData['he_record_id'] ?? null);

        $updateStmt = $pdo->prepare("
            UPDATE subdomains
            SET dns_type = ?, dns_value = ?, ttl = ?, provider_record_id = ?, he_record_id = ?, updated_at = NOW()
            WHERE id = ? AND user_id = ?
        ");

        if (!$updateStmt->execute([
            $newDnsType,
            $newDnsValue,
            $newTtl,
            $currentData['provider_record_id'],
            $heRecordId,
            $subdomainId,
            $userId
        ])) {
            throw new Exception('Failed to update subdomain');
        }

        addDnsHistory(
            $subdomainId,
            $userId,
            'update',
            $currentData['dns_type'],
            $currentData['dns_value'],
            $currentData['ttl'],
            $newDnsType,
            $newDnsValue,
            $newTtl
        );

        logActivity($userId, 'subdomain_updated_api', 'subdomains', $subdomainId, $currentData, $data);

        $pdo->commit();

        if (!empty($currentData['domain_id'])) {
            refreshDnsCacheForDomain((int) $currentData['domain_id'], function () use ($adapter) {
                return $adapter->listRecords();
            });
        }

        return [
            'success' => true,
            'message' => 'Subdomain updated successfully',
            'provider_status' => $result['status'] ?? 'success'
        ];
    } catch (Exception $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        return ['success' => false, 'message' => 'Error updating subdomain: ' . $e->getMessage()];
    }
}

/**
 * Delete subdomain via API
 */
function deleteSubdomainViaApi($subdomainId, $userId) {
    $pdo = getDB();

    try {
        if (isUserBanned($userId)) {
            return ['success' => false, 'message' => 'Account is banned from managing DNS records.'];
        }

        $stmt = $pdo->prepare("
            SELECT s.*, ad.domain_name, ad.dns_provider
            FROM subdomains s
            LEFT JOIN available_domains ad ON s.domain_id = ad.id
            WHERE s.id = ? AND s.user_id = ?
        ");
        $stmt->execute([$subdomainId, $userId]);
        $subdomainData = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$subdomainData) {
            return ['success' => false, 'message' => 'Subdomain not found'];
        }

        $pdo->beginTransaction();

        $domainName = rtrim((string) ($subdomainData['domain_name'] ?? (defined('DOMAIN') ? DOMAIN : '')), '.');
        if ($domainName === '') {
            throw new Exception('Domain configuration missing for this subdomain');
        }

        $subdomainData['domain_name'] = $domainName;
        $subdomainData['dns_provider'] = strtolower($subdomainData['dns_provider'] ?? 'hurricane_electric');
        $subdomainData['provider_record_id'] = $subdomainData['provider_record_id'] ?? ($subdomainData['he_record_id'] ?? null);

        $adapter = getDnsAdapterForSubdomain($subdomainData);
        $fullDomain = buildFullDomainName($subdomainData['subdomain'], $domainName, !empty($subdomainData['is_wildcard']));
        $result = $adapter->deleteRecord(
            $subdomainData['provider_record_id'] ?? null,
            $fullDomain,
            $subdomainData['dns_type']
        );

        if (!$result['success']) {
            $message = $result['error'] ?? 'DNS provider rejected the deletion';
            throw new Exception($message);
        }

        addDnsHistory(
            $subdomainId,
            $userId,
            'delete',
            $subdomainData['dns_type'],
            $subdomainData['dns_value'],
            $subdomainData['ttl'],
            null,
            null,
            null
        );

        $stmt = $pdo->prepare("DELETE FROM subdomains WHERE id = ? AND user_id = ?");
        if (!$stmt->execute([$subdomainId, $userId]) || $stmt->rowCount() === 0) {
            throw new Exception('Failed to delete subdomain');
        }

        logActivity($userId, 'subdomain_deleted_api', 'subdomains', $subdomainId, $subdomainData);

        $pdo->commit();

        if (!empty($subdomainData['domain_id'])) {
            refreshDnsCacheForDomain((int) $subdomainData['domain_id'], function () use ($adapter) {
                return $adapter->listRecords();
            });
        }

        return [
            'success' => true,
            'message' => 'Subdomain deleted successfully',
            'provider_status' => $result['status'] ?? 'success'
        ];
    } catch (Exception $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        return ['success' => false, 'message' => 'Error deleting subdomain: ' . $e->getMessage()];
    }
}

/**
 * Add DNS history record
 */
function addDnsHistory($subdomainId, $userId, $action, $oldType, $oldValue, $oldTtl, $newType, $newValue, $newTtl) {
    $pdo = getDB();
    
    try {
        $stmt = $pdo->prepare("
            INSERT INTO dns_history 
            (subdomain_id, user_id, old_dns_type, old_dns_value, old_ttl, new_dns_type, new_dns_value, new_ttl, action)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");
        
        $stmt->execute([
            $subdomainId,
            $userId,
            $oldType,
            $oldValue,
            $oldTtl,
            $newType,
            $newValue,
            $newTtl,
            $action
        ]);
    } catch (Exception $e) {
        // Log error but don't fail the main operation
        error_log("Failed to add DNS history: " . $e->getMessage());
    }
}

?>
