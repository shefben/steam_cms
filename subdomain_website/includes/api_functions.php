<?php
/**
 * API Key Management Functions
 * Author: MiniMax Agent
 */

require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/dns_providers.php';

/**
 * Generate a secure API key
 */
function generateApiKey() {
    return 'sdm_' . bin2hex(random_bytes(32));
}

function generateApiSecret(): string
{
    return 'sk_' . bin2hex(random_bytes(32));
}

function resolveApiKeyExpiry(?string $option): ?string
{
    $option = $option ?: 'forever';

    switch ($option) {
        case '1_day':
            $interval = 'P1D';
            break;
        case '1_month':
            $interval = 'P1M';
            break;
        case '6_months':
            $interval = 'P6M';
            break;
        case '1_year':
            $interval = 'P1Y';
            break;
        case 'forever':
        default:
            return null;
    }

    try {
        $now = new DateTimeImmutable('now');
        $expiry = $now->add(new DateInterval($interval));
        return $expiry->format('Y-m-d H:i:s');
    } catch (Exception $e) {
        return null;
    }
}

/**
 * Create a new API key for a user
 */
function createApiKey($userId, $keyName, ?string $expiryOption = null) {
    ensureApiKeySchema();
    $pdo = getDB();
    $apiKey = generateApiKey();
    $secretKey = generateApiSecret();
    $secretHash = password_hash($secretKey, PASSWORD_DEFAULT);
    $secretHint = substr($secretKey, -4);
    $expiresAt = resolveApiKeyExpiry($expiryOption ?: getSystemSetting('api_key_default_expiry', 'forever'));

    try {
        // Check if user already has an active API key
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM user_api_keys WHERE user_id = ? AND is_active = 1 AND (expires_at IS NULL OR expires_at > NOW())");
        $stmt->execute([$userId]);
        $activeKeyCount = $stmt->fetchColumn();

        if ($activeKeyCount > 0) {
            return ['success' => false, 'message' => 'You already have an active API key. Please revoke it first.'];
        }

        $stmt = $pdo->prepare("INSERT INTO user_api_keys (user_id, api_key, secret_key_hash, secret_key_hint, secret_key_created_at, key_name, expires_at) VALUES (?, ?, ?, ?, NOW(), ?, ?)");
        $result = $stmt->execute([$userId, $apiKey, $secretHash, $secretHint, $keyName, $expiresAt]);

        if ($result) {
            // Log the action
            logActivity($userId, 'api_key_created', 'user_api_keys', $pdo->lastInsertId(), null, [
                'key_name' => $keyName,
                'expires_at' => $expiresAt,
            ]);

            return [
                'success' => true,
                'api_key' => $apiKey,
                'secret_key' => $secretKey,
                'secret_hint' => $secretHint,
                'expires_at' => $expiresAt,
                'message' => 'API key created successfully. Please save this key securely - you will not be able to see it again!'
            ];
        }
        
        return ['success' => false, 'message' => 'Failed to create API key'];
        
    } catch (Exception $e) {
        return ['success' => false, 'message' => 'Error creating API key: ' . $e->getMessage()];
    }
}

/**
 * Revoke an API key
 */
function revokeApiKey($userId, $keyId) {
    ensureApiKeySchema();
    $pdo = getDB();

    try {
        $stmt = $pdo->prepare("UPDATE user_api_keys SET is_active = 0 WHERE id = ? AND user_id = ?");
        $result = $stmt->execute([$keyId, $userId]);
        
        if ($result && $stmt->rowCount() > 0) {
            // Log the action
            logActivity($userId, 'api_key_revoked', 'user_api_keys', $keyId);

            return ['success' => true, 'message' => 'API key revoked successfully'];
        }
        
        return ['success' => false, 'message' => 'API key not found or already revoked'];
        
    } catch (Exception $e) {
        return ['success' => false, 'message' => 'Error revoking API key: ' . $e->getMessage()];
    }
}

/**
 * Get user's API keys
 */
function getUserApiKeys($userId) {
    ensureApiKeySchema();
    $pdo = getDB();
    $stmt = $pdo->prepare("
        SELECT id, key_name, last_used, created_at, expires_at, is_active, usage_count, secret_key_hint,
               (expires_at IS NOT NULL AND expires_at <= NOW()) AS is_expired
        FROM user_api_keys
        WHERE user_id = ?
        ORDER BY created_at DESC
    ");
    $stmt->execute([$userId]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

/**
 * Validate API key and return user information
 */
function validateApiKey(string $apiKey, ?string $providedSecret = null)
{
    ensureApiKeySchema();
    $pdo = getDB();
    $stmt = $pdo->prepare("
        SELECT ak.id as key_id, ak.user_id, ak.expires_at, ak.secret_key_hash, ak.secret_key_hint,
               u.username, u.email, u.is_admin
        FROM user_api_keys ak
        JOIN users u ON ak.user_id = u.id
        WHERE ak.api_key = ? AND ak.is_active = 1
    ");
    $stmt->execute([$apiKey]);
    $keyInfo = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$keyInfo) {
        return false;
    }

    if (empty($keyInfo['secret_key_hash'])) {
        return false;
    }

    if ($providedSecret === null || !password_verify($providedSecret, $keyInfo['secret_key_hash'])) {
        return false;
    }

    // Check if key has expired
    if ($keyInfo['expires_at'] && strtotime($keyInfo['expires_at']) < time()) {
        return false;
    }
    
    // Update last used timestamp and usage count
    $updateStmt = $pdo->prepare("
        UPDATE user_api_keys
        SET last_used = NOW(), usage_count = usage_count + 1
        WHERE id = ?
    ");
    $updateStmt->execute([$keyInfo['key_id']]);

    unset($keyInfo['secret_key_hash']);

    return $keyInfo;
}

/**
 * Log API request for monitoring
 */
function logApiRequest($keyInfo, $endpoint, $method, $requestData = null, $responseStatus = 200, $responseMessage = '', $processingTime = 0) {
    ensureApiKeySchema();
    $pdo = getDB();

    try {
        $stmt = $pdo->prepare("
            INSERT INTO api_request_logs 
            (user_id, api_key_id, endpoint, method, request_data, response_status, response_message, ip_address, user_agent, processing_time)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");
        
        $stmt->execute([
            $keyInfo['user_id'] ?? null,
            $keyInfo['key_id'] ?? null,
            $endpoint,
            $method,
            $requestData ? json_encode($requestData) : null,
            $responseStatus,
            $responseMessage,
            getClientIP(),
            $_SERVER['HTTP_USER_AGENT'] ?? '',
            $processingTime
        ]);
    } catch (Exception $e) {
        // Fail silently for logging errors to not disrupt API functionality
        error_log("Failed to log API request: " . $e->getMessage());
    }
}

/**
 * Get available domains for user selection
 */
function getAvailableDomains() {
    $pdo = getDB();
    $stmt = $pdo->prepare("SELECT id, domain_name, description, dns_provider, provider_status, sync_error, provider_credentials FROM available_domains WHERE is_active = 1 ORDER BY domain_name");
    $stmt->execute();
    $domains = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $domains = array_values(array_filter($domains, 'domainHasProviderApiAccess'));

    foreach ($domains as &$domain) {
        unset($domain['provider_credentials'], $domain['provider_status'], $domain['sync_error']);
    }
    unset($domain);

    return $domains;
}

/**
 * Retrieve the most recently updated credentials stored for a DNS provider
 */
function getStoredProviderCredentials($dnsProvider) {
    $provider = is_string($dnsProvider) ? trim($dnsProvider) : '';
    if ($provider === '') {
        return [];
    }

    $pdo = getDB();
    $stmt = $pdo->prepare("SELECT provider_credentials FROM available_domains WHERE dns_provider = ? AND provider_credentials IS NOT NULL ORDER BY updated_at DESC, created_at DESC LIMIT 1");
    $stmt->execute([$provider]);
    $credentialsJson = $stmt->fetchColumn();

    if (!$credentialsJson) {
        return [];
    }

    $decoded = json_decode($credentialsJson, true);
    return is_array($decoded) ? $decoded : [];
}

/**
 * Add a new available domain with DNS provider
 */
function addDomainWithProvider($domainName, $dnsProvider, $credentials, $adminUserId, $description = '') {
    $pdo = getDB();

    try {
        // Validate credentials by testing connection
        $testResult = testDNSProviderCredentials($dnsProvider, $credentials, $domainName);
        $success = is_array($testResult) ? ($testResult['success'] ?? false) : (bool) $testResult;
        if (!$success) {
            $message = is_array($testResult) && isset($testResult['message'])
                ? $testResult['message']
                : 'DNS provider credentials test failed. Please check your credentials.';
            $response = ['success' => false, 'message' => $message];
            if (is_array($testResult) && !empty($testResult['details'])) {
                $response['details'] = $testResult['details'];
            }
            return $response;
        }
        
        $stmt = $pdo->prepare("
            INSERT INTO available_domains (domain_name, dns_provider, provider_credentials, description, created_by, provider_status) 
            VALUES (?, ?, ?, ?, ?, 'active')
        ");
        $result = $stmt->execute([
            $domainName, 
            $dnsProvider, 
            json_encode($credentials), 
            $description, 
            $adminUserId
        ]);
        
        if ($result) {
            $newDomainId = (int) $pdo->lastInsertId();
            try {
                $providerInstance = DNSProviderFactory::create(
                    $dnsProvider,
                    $credentials,
                    $domainName,
                    $newDomainId
                );
                refreshDnsCacheForDomain($newDomainId, function () use ($providerInstance) {
                    return $providerInstance->listRecords();
                });
            } catch (Throwable $cacheError) {
                refreshDnsCacheForDomain($newDomainId);
            }
            // Log the action
            logActivity($adminUserId, 'domain_added', 'available_domains', $newDomainId, null, [
                'domain_name' => $domainName,
                'dns_provider' => $dnsProvider,
                'description' => $description
            ]);

            return [
                'success' => true,
                'message' => 'Domain added successfully with DNS provider configuration',
                'domain_id' => $newDomainId,
            ];
        }
        
        return ['success' => false, 'message' => 'Failed to add domain'];
        
    } catch (Exception $e) {
        if (strpos($e->getMessage(), 'Duplicate entry') !== false) {
            return ['success' => false, 'message' => 'Domain already exists'];
        }
        return ['success' => false, 'message' => 'Error adding domain: ' . $e->getMessage()];
    }
}

/**
 * Enable or disable a domain for end users.
 */
function updateDomainStatus($domainId, $isActive, $adminUserId) {
    $pdo = getDB();
    $targetState = $isActive ? 1 : 0;

    try {
        $pdo->beginTransaction();

        $stmt = $pdo->prepare('SELECT id, domain_name, is_active FROM available_domains WHERE id = ?');
        $stmt->execute([$domainId]);
        $domain = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$domain) {
            $pdo->rollBack();
            return ['success' => false, 'message' => 'Domain not found.'];
        }

        if ((int) $domain['is_active'] === $targetState) {
            $pdo->rollBack();
            return ['success' => true, 'message' => $isActive ? 'Domain is already enabled.' : 'Domain is already disabled.'];
        }

        $update = $pdo->prepare('UPDATE available_domains SET is_active = ?, updated_at = NOW() WHERE id = ?');
        $update->execute([$targetState, $domainId]);

        if (!$isActive) {
            $deactivate = $pdo->prepare("UPDATE subdomains SET status = 'inactive' WHERE domain_id = ? AND status != 'inactive'");
            $deactivate->execute([$domainId]);
        }

        $pdo->commit();

        refreshDnsCacheForDomain($domainId);

        if (function_exists('logAuditEvent')) {
            logAuditEvent(
                $isActive ? 'domain_enabled' : 'domain_disabled',
                'available_domains',
                $domainId,
                ['is_active' => (int) $domain['is_active']],
                ['is_active' => $targetState],
                null,
                $adminUserId
            );
        }

        return ['success' => true, 'message' => $isActive ? 'Domain enabled successfully.' : 'Domain disabled successfully.'];
    } catch (Exception $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }

        return ['success' => false, 'message' => 'Failed to update domain status: ' . $e->getMessage()];
    }
}

/**
 * Update domain credentials
 */
function updateDomainCredentials($domainId, $description, $credentials, $adminUserId) {
    $pdo = getDB();

    try {
        // Get current domain info
        $stmt = $pdo->prepare("SELECT * FROM available_domains WHERE id = ?");
        $stmt->execute([$domainId]);
        $domain = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$domain) {
            return ['success' => false, 'message' => 'Domain not found'];
        }
        
        // Merge with existing credentials (only update non-empty values)
        $currentCredentials = json_decode($domain['provider_credentials'], true) ?: [];
        $updatedCredentials = $currentCredentials;
        
        foreach ($credentials as $key => $value) {
            if (!empty($value)) {
                $updatedCredentials[$key] = $value;
            }
        }
        
        // Test new credentials if any were updated
        if (!empty($credentials)) {
            $testResult = testDNSProviderCredentials($domain['dns_provider'], $updatedCredentials, $domain['domain_name']);
            $success = is_array($testResult) ? ($testResult['success'] ?? false) : (bool) $testResult;
            if (!$success) {
                $message = is_array($testResult) && isset($testResult['message'])
                    ? $testResult['message']
                    : 'DNS provider credentials test failed. Please check your credentials.';
                $response = ['success' => false, 'message' => $message];
                if (is_array($testResult) && !empty($testResult['details'])) {
                    $response['details'] = $testResult['details'];
                }
                return $response;
            }
        }
        
        $stmt = $pdo->prepare("
            UPDATE available_domains 
            SET provider_credentials = ?, description = ?, provider_status = 'active', last_sync = NOW()
            WHERE id = ?
        ");
        $result = $stmt->execute([
            json_encode($updatedCredentials),
            $description,
            $domainId
        ]);

        if ($result && $stmt->rowCount() > 0) {
            try {
                $providerInstance = DNSProviderFactory::create(
                    $domain['dns_provider'],
                    $updatedCredentials,
                    $domain['domain_name'],
                    (int) $domain['id']
                );
                refreshDnsCacheForDomain($domainId, function () use ($providerInstance) {
                    return $providerInstance->listRecords();
                });
            } catch (Throwable $cacheError) {
                refreshDnsCacheForDomain($domainId);
            }
            // Log the action
            logActivity($adminUserId, 'domain_credentials_updated', 'available_domains', $domainId, null, [
                'description' => $description
            ]);

            return ['success' => true, 'message' => 'Domain credentials updated successfully'];
        }
        
        return ['success' => false, 'message' => 'No changes made'];
        
    } catch (Exception $e) {
        return ['success' => false, 'message' => 'Error updating domain: ' . $e->getMessage()];
    }
}

/**
 * Delete domain and disable associated subdomains
 */
function deleteDomain($domainId, $adminUserId) {
    $pdo = getDB();
    
    try {
        $pdo->beginTransaction();
        
        // Get domain info
        $stmt = $pdo->prepare("SELECT domain_name FROM available_domains WHERE id = ?");
        $stmt->execute([$domainId]);
        $domain = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$domain) {
            $pdo->rollback();
            return ['success' => false, 'message' => 'Domain not found'];
        }
        
        // Update associated subdomains to disabled status
        $stmt = $pdo->prepare("UPDATE subdomains SET status = 'inactive' WHERE domain_id = ?");
        $stmt->execute([$domainId]);
        $affectedSubdomains = $stmt->rowCount();
        
        // Delete the domain
        $stmt = $pdo->prepare("DELETE FROM available_domains WHERE id = ?");
        $result = $stmt->execute([$domainId]);

        if ($result && $stmt->rowCount() > 0) {
            $pdo->commit();
            refreshDnsCacheForDomain($domainId);

            // Log the action
            logActivity($adminUserId, 'domain_deleted', 'available_domains', $domainId, $domain, [
                'affected_subdomains' => $affectedSubdomains
            ]);
            
            return [
                'success' => true, 
                'message' => "Domain deleted successfully. {$affectedSubdomains} subdomain(s) were disabled."
            ];
        }
        
        $pdo->rollback();
        return ['success' => false, 'message' => 'Failed to delete domain'];
        
    } catch (Exception $e) {
        $pdo->rollback();
        return ['success' => false, 'message' => 'Error deleting domain: ' . $e->getMessage()];
    }
}

/**
 * Test domain credentials
 */
function testDomainCredentials($domainId) {
    $pdo = getDB();
    
    try {
        $stmt = $pdo->prepare("SELECT * FROM available_domains WHERE id = ?");
        $stmt->execute([$domainId]);
        $domain = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$domain) {
            return ['success' => false, 'message' => 'Domain not found'];
        }
        
        $credentials = json_decode($domain['provider_credentials'], true);
        $result = testDNSProviderCredentials($domain['dns_provider'], $credentials, $domain['domain_name']);

        $success = is_array($result) ? ($result['success'] ?? false) : (bool) $result;
        $message = is_array($result) && isset($result['message'])
            ? $result['message']
            : ($success ? 'Connection test successful' : 'Connection test failed');
        $details = is_array($result) ? ($result['details'] ?? []) : [];

        // Update domain status based on test result
        $status = $success ? 'active' : 'error';
        $errorMessage = $success ? null : $message;
        
        $stmt = $pdo->prepare("
            UPDATE available_domains 
            SET provider_status = ?, sync_error = ?, last_sync = NOW() 
            WHERE id = ?
        ");
        $stmt->execute([$status, $errorMessage, $domainId]);
        
        $response = [
            'success' => $success,
            'message' => $message
        ];

        if (!empty($details)) {
            $response['details'] = $details;
        }

        return $response;
        
    } catch (Exception $e) {
        return ['success' => false, 'message' => 'Error testing credentials: ' . $e->getMessage()];
    }
}

/**
 * Get all domains with provider information
 */
function getAllDomainsWithProvider() {
    $pdo = getDB();
    $stmt = $pdo->prepare("
        SELECT ad.*, u.username as created_by_username,
               COUNT(s.id) as subdomain_count
        FROM available_domains ad
        LEFT JOIN users u ON ad.created_by = u.id
        LEFT JOIN subdomains s ON ad.id = s.domain_id AND s.status != 'inactive'
        GROUP BY ad.id
        ORDER BY ad.created_at DESC
    ");
    $stmt->execute();
    $domains = $stmt->fetchAll(PDO::FETCH_ASSOC);

    return array_values(array_filter($domains, 'domainHasProviderApiAccess'));
}

/**
 * Check if user can create more subdomains
 */
function canCreateSubdomain($userId) {
    $pdo = getDB();
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM subdomains WHERE user_id = ?");
    $stmt->execute([$userId]);
    $count = $stmt->fetchColumn();
    
    // Check against user's plan limit (default 3)
    $maxSubdomains = 3; // Could be fetched from user's billing plan
    
    return $count < $maxSubdomains;
}

/**
 * Check if user can add more DNS records to a domain
 */
function canAddDnsRecord($userId, $domainId) {
    $pdo = getDB();
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM subdomains WHERE user_id = ? AND domain_id = ?");
    $stmt->execute([$userId, $domainId]);
    $count = $stmt->fetchColumn();
    
    // Check against limit (3 records per domain)
    $maxRecords = 3;
    
    return $count < $maxRecords;
}

/**
 * Get user subdomains with domain information
 */
function getUserSubdomainsWithDomains($userId) {
    $pdo = getDB();
    $stmt = $pdo->prepare("
        SELECT s.*, ad.domain_name, ad.is_active as domain_active, ad.provider_status,
               ad.dns_provider, s.status as subdomain_status
        FROM subdomains s
        LEFT JOIN available_domains ad ON s.domain_id = ad.id
        WHERE s.user_id = ?
        ORDER BY s.created_at DESC
    ");
    $stmt->execute([$userId]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

/**
 * Get user's subdomains for API
 */
function getUserSubdomainsForApi($userId) {
    $pdo = getDB();
    $stmt = $pdo->prepare("
        SELECT s.*, ad.domain_name
        FROM subdomains s
        LEFT JOIN available_domains ad ON s.domain_id = ad.id
        WHERE s.user_id = ?
        ORDER BY s.created_at DESC
    ");
    $stmt->execute([$userId]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

?>
