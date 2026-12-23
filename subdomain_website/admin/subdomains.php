<?php
/**
 * Admin Subdomains Management
 * Author: MiniMax Agent
 */

// Explicitly load config first
if (!defined('DOMAIN')) {
    require_once '../config.php';
}

require_once '../includes/functions.php';
require_once '../includes/enhanced_functions.php';
require_once '../includes/dns_providers.php';
require_once __DIR__ . '/includes/admin_nav.php';

startSession();

if (!isLoggedIn() || !isAdmin()) {
    redirect('../index.php');
}

$pdo = getDB();
$adminId = (int) $_SESSION['user_id'];
$availableDomains = getActiveRootDomains();
$domainMap = [];
foreach ($availableDomains as $domain) {
    $key = $domain['id'] ?? '';
    $domainMap[$key === '' ? '' : (int) $key] = $domain;
}
$defaultDomainName = defined('DOMAIN') ? rtrim(DOMAIN, '.') : '';
$initialDomainName = $defaultDomainName;
if (!empty($availableDomains)) {
    $candidate = $availableDomains[0]['domain_name'] ?? $defaultDomainName;
    $initialDomainName = rtrim((string) $candidate, '.');
}
$initialProviderLabel = 'Hurricane Electric';
if (!empty($availableDomains)) {
    $provider = strtolower($availableDomains[0]['dns_provider'] ?? 'hurricane_electric');
    $initialProviderLabel = ucwords(str_replace('_', ' ', $provider));
}

// Handle subdomain actions
if ($_POST) {
    $action = $_POST['action'] ?? '';
    
    switch ($action) {
        case 'create_subdomain':
            $user_id = intval($_POST['user_id']);
            $subdomain = strtolower(sanitizeInput($_POST['subdomain']));
            $dns_type = $_POST['dns_type'];
            $dns_value = sanitizeInput($_POST['dns_value']);
            $domainId = isset($_POST['domain_id']) && $_POST['domain_id'] !== '' ? intval($_POST['domain_id']) : null;
            $ttl = 3600;
            $errors = [];
            $domainConfig = null;

            if (isUserBanned($user_id)) {
                $errors[] = 'User account is banned from managing DNS records.';
            }

            if (!validateSubdomain($subdomain)) {
                $errors[] = 'Invalid subdomain format';
            }

            if (!validateDNSRecordType($dns_type)) {
                $errors[] = 'Invalid DNS record type';
            }

            if (!isDnsTypeAllowedForUser($user_id, $dns_type)) {
                $errors[] = 'User is not allowed to create this DNS record type.';
            }

            if ($dns_type === 'A' && !validateIP($dns_value)) {
                $errors[] = 'Invalid IPv4 address';
            } elseif ($dns_type === 'AAAA' && !filter_var($dns_value, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6)) {
                $errors[] = 'Invalid IPv6 address';
            } elseif ($dns_type === 'CNAME' && !validateDomain($dns_value)) {
                $errors[] = 'Invalid domain for CNAME';
            }

            try {
                $domainConfig = resolveDomainConfig($domainId);
            } catch (Exception $e) {
                $errors[] = $e->getMessage();
            }

            if ($domainConfig && !isDomainAllowedForUser($user_id, $domainConfig['id'] ?? null)) {
                $errors[] = 'User is not allowed to use the selected root domain.';
            }

            if ($domainConfig && empty($errors) && !isRecordTypeAllowedForUser($user_id, $dns_type)) {
                $errors[] = 'User is not allowed to create this DNS record type.';
            }

            if ($domainConfig && isSubdomainBlocked($subdomain, $domainConfig['id'] ?? null)) {
                $errors[] = 'The requested subdomain is blocked by an administrator policy.';
            }

            $user_count = getUserSubdomainCount($user_id);
            if ($user_count >= 3) {
                $errors[] = 'User has reached maximum subdomain limit (3)';
            }

            if (empty($errors)) {
                if (!empty($domainConfig['id'])) {
                    $stmt = $pdo->prepare("SELECT COUNT(*) FROM subdomains WHERE subdomain = ? AND domain_id = ?");
                    $stmt->execute([$subdomain, $domainConfig['id']]);
                } else {
                    $stmt = $pdo->prepare("SELECT COUNT(*) FROM subdomains WHERE subdomain = ? AND domain_id IS NULL");
                    $stmt->execute([$subdomain]);
                }

                if ($stmt->fetchColumn() > 0) {
                    $errors[] = 'Subdomain already exists for the selected domain';
                }
            }

            if (empty($errors)) {
                try {
                    $pdo->beginTransaction();

                    $adapter = createDnsProviderAdapter($domainConfig);
                    if (!$adapter->isHostnameAvailable($subdomain, false)) {
                        throw new Exception('Subdomain not available');
                    }

                    $result = $adapter->createRecord($subdomain, $dns_type, $dns_value, $ttl, false);
                    if (!$result['success']) {
                        $message = $result['error'] ?? 'DNS provider rejected the request';
                        throw new Exception($message);
                    }

                    $providerRecordId = $result['record_id'] ?? null;
                    $heRecordId = ($domainConfig['dns_provider'] ?? '') === 'hurricane_electric'
                        ? $providerRecordId
                        : null;

                    $stmt = $pdo->prepare("INSERT INTO subdomains (user_id, domain_id, subdomain, dns_type, dns_value, ttl, is_wildcard, provider_record_id, he_record_id) VALUES (?, ?, ?, ?, ?, ?, 0, ?, ?)");
                    $stmt->execute([
                        $user_id,
                        $domainConfig['id'] ?? null,
                        $subdomain,
                        $dns_type,
                        $dns_value,
                        $ttl,
                        $providerRecordId,
                        $heRecordId
                    ]);

                    $newSubdomainId = (int) $pdo->lastInsertId();
                    $pdo->commit();

                    if (!empty($domainConfig['id'])) {
                        $cacheDomainId = (int) $domainConfig['id'];
                        refreshDnsCacheForDomain($cacheDomainId, function () use ($adapter) {
                            return $adapter->listRecords();
                        });
                    }

                    $providerName = strtolower($domainConfig['dns_provider'] ?? 'hurricane_electric');
                    $providerLabel = ucwords(str_replace('_', ' ', $providerName));
                    logActivity($user_id, 'subdomain_created_admin', 'subdomains', $newSubdomainId, null, [
                        'subdomain' => $subdomain,
                        'domain_id' => $domainConfig['id'] ?? null,
                        'dns_type' => $dns_type,
                    ], $adminId);
                    showMessage('Subdomain created successfully via ' . $providerLabel . '.', 'success');
                } catch (Exception $e) {
                    if ($pdo->inTransaction()) {
                        $pdo->rollBack();
                    }
                    showMessage($e->getMessage(), 'error');
                }
            } else {
                foreach ($errors as $error) {
                    showMessage($error, 'error');
                }
            }
            break;
            
        case 'update_subdomain':
            $subdomain_id = intval($_POST['subdomain_id']);
            $subdomain_name = strtolower(sanitizeInput($_POST['subdomain_name']));
            $dns_type = $_POST['dns_type'];
            $dns_value = sanitizeInput($_POST['dns_value']);
            $domainId = isset($_POST['domain_id']) && $_POST['domain_id'] !== '' ? intval($_POST['domain_id']) : null;

            $errors = [];
            $targetDomainConfig = null;

            if (!validateSubdomain($subdomain_name)) {
                $errors[] = 'Invalid subdomain format';
            }

            if (!validateDNSRecordType($dns_type)) {
                $errors[] = 'Invalid DNS record type';
            }

            if ($dns_type === 'A' && !validateIP($dns_value)) {
                $errors[] = 'Invalid IPv4 address';
            } elseif ($dns_type === 'AAAA' && !filter_var($dns_value, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6)) {
                $errors[] = 'Invalid IPv6 address';
            } elseif ($dns_type === 'CNAME' && !validateDomain($dns_value)) {
                $errors[] = 'Invalid domain for CNAME';
            }

            $stmt = $pdo->prepare("
                SELECT s.*, ad.domain_name AS root_domain, ad.dns_provider AS root_dns_provider
                FROM subdomains s
                LEFT JOIN available_domains ad ON s.domain_id = ad.id
                WHERE s.id = ?
            ");
            $stmt->execute([$subdomain_id]);
            $current_subdomain = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$current_subdomain) {
                $errors[] = 'Subdomain not found';
            }

            if ($current_subdomain && !isDomainAllowedForUser((int) $current_subdomain['user_id'], $current_subdomain['domain_id'] ?? null)) {
                $errors[] = 'Target user is not allowed to use the selected domain.';
            }

            if ($current_subdomain && !isDnsTypeAllowedForUser((int) $current_subdomain['user_id'], $dns_type)) {
                $errors[] = 'Target user is not allowed to use this DNS record type.';
            }

            if ($current_subdomain && isSubdomainBlocked($current_subdomain['subdomain'], $current_subdomain['domain_id'] ?? null)) {
                $errors[] = 'This subdomain has been blocked by the administrator.';
            }

            if (empty($errors)) {
                try {
                    $targetDomainConfig = resolveDomainConfig($domainId);
                } catch (Exception $e) {
                    $errors[] = $e->getMessage();
                }
            }

            if ($current_subdomain && empty($errors)) {
                $targetUserId = isset($current_subdomain['user_id']) ? (int) $current_subdomain['user_id'] : null;

                if ($targetDomainConfig && $targetUserId !== null && !isDomainAllowedForUser($targetUserId, $targetDomainConfig['id'] ?? null)) {
                    $errors[] = 'Selected root domain is not permitted for this user.';
                }

                if ($targetUserId !== null && !isRecordTypeAllowedForUser($targetUserId, $dns_type)) {
                    $errors[] = 'Selected DNS record type is not permitted for this user.';
                }

                if ($targetDomainConfig && isSubdomainBlocked($subdomain_name, $targetDomainConfig['id'] ?? null)) {
                    $errors[] = 'The requested subdomain is blocked by an administrator policy.';
                }

            }

            if ($current_subdomain && empty($errors)) {
                $currentDomainId = isset($current_subdomain['domain_id']) && $current_subdomain['domain_id'] !== null
                    ? (int) $current_subdomain['domain_id']
                    : null;
                $targetDomainId = $targetDomainConfig['id'] ?? null;

                $domainChanged = $currentDomainId !== $targetDomainId;

                $oldValues = [
                    'subdomain' => $current_subdomain['subdomain'],
                    'dns_type' => $current_subdomain['dns_type'],
                    'dns_value' => $current_subdomain['dns_value'],
                    'domain_id' => $currentDomainId,
                ];
                $newValues = [
                    'subdomain' => $subdomain_name,
                    'dns_type' => $dns_type,
                    'dns_value' => $dns_value,
                    'domain_id' => $targetDomainId,
                ];

                if ($domainChanged || $subdomain_name !== $current_subdomain['subdomain']) {
                    if ($targetDomainId !== null) {
                        $stmt = $pdo->prepare("SELECT COUNT(*) FROM subdomains WHERE subdomain = ? AND domain_id = ? AND id != ?");
                        $stmt->execute([$subdomain_name, $targetDomainId, $subdomain_id]);
                    } else {
                        $stmt = $pdo->prepare("SELECT COUNT(*) FROM subdomains WHERE subdomain = ? AND domain_id IS NULL AND id != ?");
                        $stmt->execute([$subdomain_name, $subdomain_id]);
                    }

                    if ($stmt->fetchColumn() > 0) {
                        $errors[] = 'Subdomain name already exists for the selected domain';
                    }
                }
            }

            if (empty($errors)) {
                try {
                    $pdo->beginTransaction();

                    $domainName = rtrim((string) ($current_subdomain['root_domain'] ?? (defined('DOMAIN') ? DOMAIN : '')), '.');
                    if ($domainName === '') {
                        throw new Exception('Domain configuration missing for this subdomain');
                    }

                    $current_subdomain['domain_name'] = $domainName;
                    $current_subdomain['dns_provider'] = strtolower($current_subdomain['root_dns_provider'] ?? 'hurricane_electric');
                    $current_subdomain['provider_record_id'] = $current_subdomain['provider_record_id'] ?? ($current_subdomain['he_record_id'] ?? null);

                    $adapter = getDnsAdapterForSubdomain($current_subdomain);
                    $isWildcard = !empty($current_subdomain['is_wildcard']);
                    $currentTtl = (int) ($current_subdomain['ttl'] ?? 3600);

                    $currentDomainId = isset($current_subdomain['domain_id']) && $current_subdomain['domain_id'] !== null
                        ? (int) $current_subdomain['domain_id']
                        : null;
                    $targetDomainId = $targetDomainConfig['id'] ?? null;
                    $domainChanged = $currentDomainId !== $targetDomainId;
                    $cacheRefreshers = [];

                    if ($domainChanged) {
                        $newAdapter = createDnsProviderAdapter($targetDomainConfig);
                        if (!$newAdapter->isHostnameAvailable($subdomain_name, $isWildcard)) {
                            throw new Exception('Subdomain not available on the selected domain');
                        }

                        $newResult = $newAdapter->createRecord($subdomain_name, $dns_type, $dns_value, $currentTtl, $isWildcard);
                        if (!$newResult['success']) {
                            $message = $newResult['error'] ?? 'DNS provider rejected the create request for the new domain';
                            throw new Exception($message);
                        }

                        $newProviderRecordId = $newResult['record_id'] ?? null;
                        $newHeRecordId = ($targetDomainConfig['dns_provider'] ?? '') === 'hurricane_electric'
                            ? $newProviderRecordId
                            : null;

                        $currentFqdn = buildFullDomainName($current_subdomain['subdomain'], $domainName, $isWildcard);
                        $deleteResult = $adapter->deleteRecord(
                            $current_subdomain['provider_record_id'] ?? null,
                            $currentFqdn,
                            $current_subdomain['dns_type']
                        );

                        if (!$deleteResult['success']) {
                            $newFqdn = buildFullDomainName(
                                $subdomain_name,
                                rtrim($targetDomainConfig['domain_name'] ?? '', '.'),
                                $isWildcard
                            );
                            if (!empty($newProviderRecordId)) {
                                $newAdapter->deleteRecord($newProviderRecordId, $newFqdn, $dns_type);
                            }
                            $message = $deleteResult['error'] ?? 'DNS provider rejected the removal of the old record';
                            throw new Exception($message);
                        }

                        $updateStmt = $pdo->prepare("UPDATE subdomains SET subdomain = ?, dns_type = ?, dns_value = ?, ttl = ?, domain_id = ?, provider_record_id = ?, he_record_id = ?, updated_at = NOW() WHERE id = ?");
                        if (!$updateStmt->execute([
                            $subdomain_name,
                            $dns_type,
                            $dns_value,
                            $currentTtl,
                            $targetDomainId,
                            $newProviderRecordId,
                            $newHeRecordId,
                            $subdomain_id
                        ])) {
                            throw new Exception('Database update failed');
                        }

                        $providerName = strtolower($targetDomainConfig['dns_provider'] ?? 'hurricane_electric');
                        if ($currentDomainId !== null) {
                            $cacheRefreshers[] = [
                                'domain_id' => $currentDomainId,
                                'callback' => function () use ($adapter) {
                                    return $adapter->listRecords();
                                },
                            ];
                        }
                        if ($targetDomainId !== null) {
                            $cacheRefreshers[] = [
                                'domain_id' => (int) $targetDomainId,
                                'callback' => function () use ($newAdapter) {
                                    return $newAdapter->listRecords();
                                },
                            ];
                        }
                    } else {
                        $result = $adapter->updateRecord(
                            $current_subdomain['provider_record_id'],
                            $subdomain_name,
                            $dns_type,
                            $dns_value,
                            $currentTtl,
                            $isWildcard
                        );

                        if (!$result['success']) {
                            $message = $result['error'] ?? 'DNS provider rejected the update';
                            throw new Exception($message);
                        }

                        if (!empty($result['record_id'])) {
                            $current_subdomain['provider_record_id'] = $result['record_id'];
                        }

                        $heRecordId = $current_subdomain['dns_provider'] === 'hurricane_electric'
                            ? $current_subdomain['provider_record_id']
                            : ($current_subdomain['he_record_id'] ?? null);

                        $updateStmt = $pdo->prepare("UPDATE subdomains SET subdomain = ?, dns_type = ?, dns_value = ?, ttl = ?, provider_record_id = ?, he_record_id = ?, domain_id = ?, updated_at = NOW() WHERE id = ?");
                        if (!$updateStmt->execute([
                            $subdomain_name,
                            $dns_type,
                            $dns_value,
                            $currentTtl,
                            $current_subdomain['provider_record_id'],
                            $heRecordId,
                            $currentDomainId,
                            $subdomain_id
                        ])) {
                            throw new Exception('Database update failed');
                        }

                        $providerName = strtolower($current_subdomain['dns_provider'] ?? 'hurricane_electric');
                        if ($currentDomainId !== null) {
                            $cacheRefreshers[] = [
                                'domain_id' => $currentDomainId,
                                'callback' => function () use ($adapter) {
                                    return $adapter->listRecords();
                                },
                            ];
                        }
                    }

                    $pdo->commit();
                    foreach ($cacheRefreshers as $entry) {
                        $cacheDomainId = $entry['domain_id'] ?? null;
                        if ($cacheDomainId !== null && $cacheDomainId > 0) {
                            refreshDnsCacheForDomain((int) $cacheDomainId, $entry['callback']);
                        }
                    }
                    $providerLabel = ucwords(str_replace('_', ' ', $providerName));
                    logActivity($targetUserId ?? (int) $current_subdomain['user_id'], 'subdomain_updated_admin', 'subdomains', $subdomain_id, $oldValues, $newValues, $adminId);
                    showMessage('Subdomain updated successfully via ' . $providerLabel . '.', 'success');
                } catch (Exception $e) {
                    if ($pdo->inTransaction()) {
                        $pdo->rollBack();
                    }
                    showMessage($e->getMessage(), 'error');
                }
            } else {
                foreach ($errors as $error) {
                    showMessage($error, 'error');
                }
            }
            break;
            
        case 'delete_subdomain':
            $subdomain_id = intval($_POST['subdomain_id']);

            $stmt = $pdo->prepare("
                SELECT s.*, ad.domain_name AS root_domain, ad.dns_provider AS root_dns_provider
                FROM subdomains s
                LEFT JOIN available_domains ad ON s.domain_id = ad.id
                WHERE s.id = ?
            ");
            $stmt->execute([$subdomain_id]);
            $subdomain_record = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($subdomain_record) {
                try {
                    $pdo->beginTransaction();

                    $domainName = rtrim((string) ($subdomain_record['root_domain'] ?? (defined('DOMAIN') ? DOMAIN : '')), '.');
                    if ($domainName === '') {
                        throw new Exception('Domain configuration missing for this subdomain');
                    }

                    $subdomain_record['domain_name'] = $domainName;
                    $subdomain_record['dns_provider'] = strtolower($subdomain_record['root_dns_provider'] ?? 'hurricane_electric');
                    $subdomain_record['provider_record_id'] = $subdomain_record['provider_record_id'] ?? ($subdomain_record['he_record_id'] ?? null);

                    $adapter = getDnsAdapterForSubdomain($subdomain_record);
                    $fullDomain = buildFullDomainName($subdomain_record['subdomain'], $domainName, !empty($subdomain_record['is_wildcard']));
                    $result = $adapter->deleteRecord(
                        $subdomain_record['provider_record_id'] ?? null,
                        $fullDomain,
                        $subdomain_record['dns_type']
                    );

                    if (!$result['success']) {
                        $message = $result['error'] ?? 'DNS provider rejected the deletion';
                        throw new Exception($message);
                    }

                    $stmt = $pdo->prepare("DELETE FROM subdomains WHERE id = ?");
                    if (!$stmt->execute([$subdomain_id])) {
                        throw new Exception('Database deletion failed');
                    }

                    $pdo->commit();
                    $cacheDomainId = isset($subdomain_record['domain_id']) && $subdomain_record['domain_id'] !== null
                        ? (int) $subdomain_record['domain_id']
                        : 0;
                    if ($cacheDomainId > 0) {
                        refreshDnsCacheForDomain($cacheDomainId, function () use ($adapter) {
                            return $adapter->listRecords();
                        });
                    }
                    logActivity((int) $subdomain_record['user_id'], 'subdomain_deleted_admin', 'subdomains', $subdomain_id, [
                        'dns_type' => $subdomain_record['dns_type'],
                        'dns_value' => $subdomain_record['dns_value'],
                    ], null, $adminId);
                    $providerLabel = ucwords(str_replace('_', ' ', $subdomain_record['dns_provider']));
                    showMessage('Subdomain deleted successfully via ' . $providerLabel . '.', 'success');
                } catch (Exception $e) {
                    if ($pdo->inTransaction()) {
                        $pdo->rollBack();
                    }
                    showMessage($e->getMessage(), 'error');
                }
            } else {
                showMessage('Subdomain not found', 'error');
            }
            break;

        case 'add_blocked_pattern':
            $pattern = trim($_POST['pattern'] ?? '');
            $scope = $_POST['domain_scope'] ?? 'global';
            $reason = trim($_POST['reason'] ?? '');
            $domainId = null;
            if ($scope !== 'global') {
                $domainId = intval($scope);
            }

            $result = addBlockedSubdomainPattern($pattern, $domainId, $reason, intval($_SESSION['user_id'] ?? 0));
            showMessage($result['message'], $result['success'] ? 'success' : 'error');
            break;

        case 'toggle_blocked_pattern':
            $patternId = intval($_POST['pattern_id'] ?? 0);
            $isActive = isset($_POST['is_active']) && $_POST['is_active'] === '1';
            $result = setBlockedSubdomainPatternStatus($patternId, $isActive, intval($_SESSION['user_id'] ?? 0));
            showMessage($result['message'], $result['success'] ? 'success' : 'error');
            break;

        case 'delete_blocked_pattern':
            $patternId = intval($_POST['pattern_id'] ?? 0);
            $result = deleteBlockedSubdomainPattern($patternId, intval($_SESSION['user_id'] ?? 0));
            showMessage($result['message'], $result['success'] ? 'success' : 'error');
            break;

        case 'toggle_subdomain_status':
            $subdomainId = intval($_POST['subdomain_id'] ?? 0);
            $targetStatus = $_POST['target_status'] === 'active' ? 'active' : 'inactive';

            $stmt = $pdo->prepare("
                SELECT s.*, ad.domain_name AS root_domain, ad.dns_provider AS root_dns_provider
                FROM subdomains s
                LEFT JOIN available_domains ad ON s.domain_id = ad.id
                WHERE s.id = ?
            ");
            $stmt->execute([$subdomainId]);
            $record = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$record) {
                showMessage('Subdomain not found', 'error');
                break;
            }

            try {
                $pdo->beginTransaction();

                $domainName = rtrim((string) ($record['root_domain'] ?? $defaultDomainName), '.');
                if ($domainName === '') {
                    $domainName = $defaultDomainName;
                }

                $providerName = strtolower($record['root_dns_provider'] ?? $record['dns_provider'] ?? 'hurricane_electric');
                $record['domain_name'] = $domainName;
                $record['dns_provider'] = $providerName;
                $record['provider_record_id'] = $record['provider_record_id'] ?? ($record['he_record_id'] ?? null);

                $adapter = getDnsAdapterForSubdomain($record);
                $fullDomain = buildFullDomainName($record['subdomain'], $domainName, !empty($record['is_wildcard']));

                if ($targetStatus === 'inactive') {
                    $result = $adapter->deleteRecord($record['provider_record_id'] ?? null, $fullDomain, $record['dns_type']);
                    if (!$result['success']) {
                        $message = $result['error'] ?? 'DNS provider rejected the deletion request.';
                        throw new Exception($message);
                    }

                    $update = $pdo->prepare("UPDATE subdomains SET status = 'inactive', provider_record_id = NULL, he_record_id = NULL WHERE id = ?");
                    $update->execute([$subdomainId]);

                    $pdo->commit();
                    showMessage('Subdomain disabled and DNS record removed.', 'success');
                } else {
                    $domainScopeId = isset($record['domain_id']) ? (int) $record['domain_id'] : null;
                    if (isSubdomainBlocked($record['subdomain'], $domainScopeId)) {
                        throw new Exception('This subdomain is blocked by policy. Remove the block before enabling.');
                    }

                    $ttl = (int) ($record['ttl'] ?? 3600);
                    if ($ttl <= 0) {
                        $ttl = 3600;
                    }

                    $result = $adapter->createRecord(
                        $record['subdomain'],
                        $record['dns_type'],
                        $record['dns_value'],
                        $ttl,
                        !empty($record['is_wildcard'])
                    );

                    if (!$result['success']) {
                        $message = $result['error'] ?? 'DNS provider rejected the request.';
                        throw new Exception($message);
                    }

                    $providerRecordId = $result['record_id'] ?? null;
                    $heRecordId = $providerName === 'hurricane_electric' ? $providerRecordId : null;

                    $update = $pdo->prepare("UPDATE subdomains SET status = 'active', provider_record_id = ?, he_record_id = ? WHERE id = ?");
                    $update->execute([$providerRecordId, $heRecordId, $subdomainId]);

                    $pdo->commit();
                    showMessage('Subdomain re-enabled and DNS record created.', 'success');
                }
            } catch (Exception $e) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                showMessage($e->getMessage(), 'error');
            }
            break;
    }
}

// Search functionality
$search = $_GET['search'] ?? '';
$page = max(1, intval($_GET['page'] ?? 1));
$limit = 20;
$offset = ($page - 1) * $limit;

$where_clause = '';
$params = [];

if ($search) {
    $where_clause = "WHERE s.subdomain LIKE ? OR u.username LIKE ? OR s.dns_value LIKE ?";
    $params = ["%$search%", "%$search%", "%$search%"];
}

// Get total count
$count_sql = "SELECT COUNT(*) FROM subdomains s JOIN users u ON s.user_id = u.id LEFT JOIN available_domains ad ON s.domain_id = ad.id $where_clause";
$total_subdomains = $pdo->prepare($count_sql);
$total_subdomains->execute($params);
$total_count = $total_subdomains->fetchColumn();
$total_pages = ceil($total_count / $limit);

// Get subdomains with user info
$sql = "SELECT s.*, u.username, u.email, ad.domain_name, ad.dns_provider
        FROM subdomains s
        JOIN users u ON s.user_id = u.id
        LEFT JOIN available_domains ad ON s.domain_id = ad.id
        $where_clause
        ORDER BY s.created_at DESC
        LIMIT $limit OFFSET $offset";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$subdomains = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get all users for create form
$users = $pdo->query("SELECT id, username, email FROM users ORDER BY username")->fetchAll(PDO::FETCH_ASSOC);
$blockedPatterns = getBlockedSubdomainPatternsForAdmin();
$allDomains = getAllRootDomains(true);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Subdomains - <?= htmlspecialchars(getSiteDisplayName()) ?></title>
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
    </style>
</head>
<body>
    <div class="container-fluid">
        <div class="row">
            <!-- Sidebar -->
            <div class="col-md-3 col-lg-2 admin-sidebar p-0">
                <?= renderAdminSidebar('subdomains'); ?>
            </div>

            <!-- Main Content -->
            <div class="col-md-9 col-lg-10 admin-content">
                <div class="p-4">
                    <div class="d-flex justify-content-between align-items-center mb-4">
                        <h1><i class="fas fa-sitemap"></i> Manage Subdomains</h1>
                        <button class="btn btn-success" data-bs-toggle="modal" data-bs-target="#createSubdomainModal">
                            <i class="fas fa-plus"></i> Create Subdomain
                        </button>
                    </div>

                    <?php displayMessage(); ?>

                    <div class="card shadow-sm border-0 mb-4">
                        <div class="card-header bg-white border-0 pb-0">
                            <div class="d-flex justify-content-between align-items-center">
                                <h5 class="mb-0 text-primary">
                                    <i class="fas fa-shield-alt"></i> Blocked Subdomain Patterns
                                </h5>
                            </div>
                        </div>
                        <div class="card-body">
                            <form method="POST" class="row g-3 align-items-end mb-4">
                                <input type="hidden" name="action" value="add_blocked_pattern">
                                <div class="col-md-4">
                                    <label class="form-label">Pattern <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control" name="pattern" placeholder="admin*" required>
                                    <div class="form-text">Use * as a wildcard. Example: admin*, *@example</div>
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label">Scope</label>
                                    <select class="form-select" name="domain_scope">
                                        <option value="global">All domains</option>
                                        <?php foreach ($allDomains as $domain): ?>
                                            <option value="<?= $domain['id'] ?>">
                                                <?= htmlspecialchars($domain['domain_name']) ?>
                                                (<?= htmlspecialchars(str_replace('_', ' ', $domain['dns_provider'])) ?>)
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label">Reason</label>
                                    <input type="text" class="form-control" name="reason" placeholder="Optional note">
                                </div>
                                <div class="col-md-2 text-end">
                                    <button type="submit" class="btn btn-primary w-100">
                                        <i class="fas fa-ban"></i> Add Block
                                    </button>
                                </div>
                            </form>

                            <?php if (empty($blockedPatterns)): ?>
                                <p class="text-muted mb-0">No blocked patterns configured.</p>
                            <?php else: ?>
                                <div class="table-responsive">
                                    <table class="table table-striped align-middle">
                                        <thead class="table-light">
                                            <tr>
                                                <th>Pattern</th>
                                                <th>Scope</th>
                                                <th>Reason</th>
                                                <th>Status</th>
                                                <th class="text-end">Actions</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($blockedPatterns as $pattern): ?>
                                                <tr>
                                                    <td><code><?= htmlspecialchars($pattern['pattern']) ?></code></td>
                                                    <td>
                                                        <?php if ($pattern['domain_id'] === null): ?>
                                                            <span class="badge bg-info">Global</span>
                                                        <?php else: ?>
                                                            <span class="badge bg-secondary">
                                                                <?= htmlspecialchars($pattern['domain_name'] ?? ('Domain #' . $pattern['domain_id'])) ?>
                                                            </span>
                                                        <?php endif; ?>
                                                    </td>
                                                    <td><?= $pattern['reason'] ? htmlspecialchars($pattern['reason']) : '<span class="text-muted">—</span>' ?></td>
                                                    <td>
                                                        <?php if ($pattern['is_active']): ?>
                                                            <span class="badge bg-success">Active</span>
                                                        <?php else: ?>
                                                            <span class="badge bg-danger">Disabled</span>
                                                        <?php endif; ?>
                                                    </td>
                                                    <td class="text-end">
                                                        <form method="POST" class="d-inline">
                                                            <input type="hidden" name="action" value="toggle_blocked_pattern">
                                                            <input type="hidden" name="pattern_id" value="<?= $pattern['id'] ?>">
                                                            <input type="hidden" name="is_active" value="<?= $pattern['is_active'] ? '0' : '1' ?>">
                                                            <button type="submit" class="btn btn-sm <?= $pattern['is_active'] ? 'btn-outline-warning' : 'btn-outline-success' ?>">
                                                                <?php if ($pattern['is_active']): ?>
                                                                    <i class="fas fa-pause-circle"></i> Disable
                                                                <?php else: ?>
                                                                    <i class="fas fa-play-circle"></i> Enable
                                                                <?php endif; ?>
                                                            </button>
                                                        </form>
                                                        <form method="POST" class="d-inline" onsubmit="return confirm('Remove this blocked pattern?');">
                                                            <input type="hidden" name="action" value="delete_blocked_pattern">
                                                            <input type="hidden" name="pattern_id" value="<?= $pattern['id'] ?>">
                                                            <button type="submit" class="btn btn-sm btn-outline-danger">
                                                                <i class="fas fa-trash"></i>
                                                            </button>
                                                        </form>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- Search and Stats -->
                    <div class="row mb-4">
                        <div class="col-md-6">
                            <form method="GET" class="input-group">
                                <input type="text" class="form-control" name="search" placeholder="Search subdomains..." value="<?= htmlspecialchars($search) ?>">
                                <button class="btn btn-outline-primary" type="submit">
                                    <i class="fas fa-search"></i>
                                </button>
                                <?php if ($search): ?>
                                    <a href="subdomains.php" class="btn btn-outline-secondary">
                                        <i class="fas fa-times"></i>
                                    </a>
                                <?php endif; ?>
                            </form>
                        </div>
                        <div class="col-md-6 text-end">
                            <span class="text-muted">
                                Showing <?= count($subdomains) ?> of <?= $total_count ?> subdomains
                            </span>
                        </div>
                    </div>

                    <!-- Subdomains Table -->
                    <div class="card">
                        <div class="card-body">
                            <?php if (empty($subdomains)): ?>
                                <div class="text-center py-4">
                                    <i class="fas fa-sitemap fa-3x text-muted mb-3"></i>
                                    <h5 class="text-muted">No subdomains found</h5>
                                    <?php if ($search): ?>
                                        <p>Try adjusting your search criteria</p>
                                    <?php endif; ?>
                                </div>
                            <?php else: ?>
                                <div class="table-responsive">
                                    <table class="table table-hover">
                                        <thead class="table-dark">
                                            <tr>
                                                <th>ID</th>
                                                <th>Subdomain</th>
                                                <th>User</th>
                                                <th>Type</th>
                                                <th>Value</th>
                                                <th>Created</th>
                                                <th>Actions</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($subdomains as $subdomain): ?>
                                                <tr>
                                                    <td><?= $subdomain['id'] ?></td>
                                                    <td>
                                                        <?php
                                                            $rootDomain = $subdomain['domain_name'] ?? $defaultDomainName;
                                                            if ($rootDomain === null || $rootDomain === '') {
                                                                $rootDomain = $defaultDomainName;
                                                            }
                                                            $rootDomain = rtrim((string) $rootDomain, '.');
                                                            $fullDomain = buildFullDomainName($subdomain['subdomain'], $rootDomain, !empty($subdomain['is_wildcard']));
                                                            $providerName = strtolower($subdomain['dns_provider'] ?? 'hurricane_electric');
                                                            $providerLabel = ucwords(str_replace('_', ' ', $providerName));
                                                        ?>
                                                        <?php $rowInactive = ($subdomain['status'] ?? 'active') === 'inactive'; ?>
                                                        <strong><?= htmlspecialchars($fullDomain) ?></strong>
                                                        <?php if ($rowInactive): ?>
                                                            <span class="badge bg-danger ms-2">Disabled</span>
                                                        <?php endif; ?>
                                                        <br>
                                                        <small class="text-muted d-block">
                                                            Root: <?= htmlspecialchars($rootDomain ?: $defaultDomainName) ?>
                                                            &bull;
                                                            Provider: <?= htmlspecialchars($providerLabel) ?>
                                                        </small>
                                                        <small class="text-muted">
                                                            <a href="http://<?= htmlspecialchars($fullDomain) ?>" target="_blank" class="text-decoration-none">
                                                                <i class="fas fa-external-link-alt"></i> Visit
                                                            </a>
                                                        </small>
                                                    </td>
                                                    <td>
                                                        <strong><?= htmlspecialchars($subdomain['username']) ?></strong>
                                                        <br>
                                                        <small class="text-muted"><?= htmlspecialchars($subdomain['email']) ?></small>
                                                    </td>
                                                    <td>
                                                        <span class="badge bg-secondary"><?= $subdomain['dns_type'] ?></span>
                                                    </td>
                                                    <td>
                                                        <code><?= htmlspecialchars($subdomain['dns_value']) ?></code>
                                                    </td>
                                                    <td><?= date('M d, Y H:i', strtotime($subdomain['created_at'])) ?></td>
                                                    <td>
                                                        <div class="d-flex align-items-center gap-2">
                                                            <?php $isInactive = ($subdomain['status'] ?? 'active') === 'inactive'; ?>
                                                            <form method="POST" class="d-inline">
                                                                <input type="hidden" name="action" value="toggle_subdomain_status">
                                                                <input type="hidden" name="subdomain_id" value="<?= $subdomain['id'] ?>">
                                                                <input type="hidden" name="target_status" value="<?= $isInactive ? 'active' : 'inactive' ?>">
                                                                <button type="submit" class="btn btn-sm <?= $isInactive ? 'btn-outline-success' : 'btn-outline-warning' ?>">
                                                                    <?php if ($isInactive): ?>
                                                                        <i class="fas fa-play"></i> Enable
                                                                    <?php else: ?>
                                                                        <i class="fas fa-pause"></i> Disable
                                                                    <?php endif; ?>
                                                                </button>
                                                            </form>
                                                            <div class="btn-group btn-group-sm">
                                                                <button class="btn btn-outline-primary" data-bs-toggle="modal" data-bs-target="#editSubdomainModal<?= $subdomain['id'] ?>">
                                                                    <i class="fas fa-edit"></i>
                                                                </button>
                                                                <button class="btn btn-outline-danger" data-bs-toggle="modal" data-bs-target="#deleteSubdomainModal<?= $subdomain['id'] ?>">
                                                                    <i class="fas fa-trash"></i>
                                                                </button>
                                                            </div>
                                                        </div>
                                                    </td>
                                                </tr>

                                                <!-- Edit Subdomain Modal -->
                                                <div class="modal fade" id="editSubdomainModal<?= $subdomain['id'] ?>" tabindex="-1">
                                                    <div class="modal-dialog">
                                                        <div class="modal-content">
                                                            <div class="modal-header">
                                                                <h5 class="modal-title">Edit Subdomain</h5>
                                                                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                                            </div>
                                                            <form method="POST">
                                                                <div class="modal-body">
                                                                    <?php
                                                                        $currentDomainId = isset($subdomain['domain_id']) && $subdomain['domain_id'] !== null
                                                                            ? (int) $subdomain['domain_id']
                                                                            : '';
                                                                        $domainKey = $currentDomainId === '' ? '' : $currentDomainId;
                                                                        $domainDetails = $domainMap[$domainKey] ?? null;
                                                                        $currentRootDomain = $domainDetails['domain_name'] ?? $subdomain['domain_name'] ?? $defaultDomainName;
                                                                        $currentRootDomain = rtrim((string) $currentRootDomain, '.');
                                                                        if ($currentRootDomain === '') {
                                                                            $currentRootDomain = $defaultDomainName;
                                                                        }
                                                                        $currentProvider = strtolower($domainDetails['dns_provider'] ?? $subdomain['dns_provider'] ?? 'hurricane_electric');
                                                                        $currentProviderLabel = ucwords(str_replace('_', ' ', $currentProvider));
                                                                    ?>
                                                                    <input type="hidden" name="action" value="update_subdomain">
                                                                    <input type="hidden" name="subdomain_id" value="<?= $subdomain['id'] ?>">
                                                                    <div class="mb-3">
                                                                        <label class="form-label">Root Domain</label>
                                                                        <select class="form-select domain-selector" name="domain_id" data-preview="#edit-domain-preview-<?= $subdomain['id'] ?>" data-provider="#edit-provider-badge-<?= $subdomain['id'] ?>" data-default-domain="<?= htmlspecialchars($defaultDomainName) ?>" required>
                                                                            <?php foreach ($availableDomains as $domainOption):
                                                                                $optionId = $domainOption['id'] ?? null;
                                                                                $optionValue = $optionId === null ? '' : (int) $optionId;
                                                                                $optionDomain = rtrim((string) ($domainOption['domain_name'] ?? $defaultDomainName), '.');
                                                                                $optionProvider = strtolower($domainOption['dns_provider'] ?? 'hurricane_electric');
                                                                                $optionLabel = ucwords(str_replace('_', ' ', $optionProvider));
                                                                                $isSelected = ($optionId === null && $currentDomainId === '') || ($optionId !== null && $currentDomainId === (int) $optionId);
                                                                            ?>
                                                                                <option value="<?= $optionValue ?>" data-domain="<?= htmlspecialchars($optionDomain) ?>" data-provider-label="<?= htmlspecialchars($optionLabel) ?>" <?= $isSelected ? 'selected' : '' ?>>
                                                                                    <?= htmlspecialchars($optionDomain) ?> (<?= htmlspecialchars($optionLabel) ?>)
                                                                                </option>
                                                                            <?php endforeach; ?>
                                                                        </select>
                                                                    </div>
                                                                    <div class="mb-3">
                                                                        <label class="form-label">Subdomain Name</label>
                                                                        <div class="input-group">
                                                                            <input type="text" class="form-control" name="subdomain_name" value="<?= htmlspecialchars($subdomain['subdomain']) ?>" required>
                                                                            <span class="input-group-text domain-preview" id="edit-domain-preview-<?= $subdomain['id'] ?>">.<?= htmlspecialchars($currentRootDomain) ?></span>
                                                                        </div>
                                                                    </div>
                                                                    <div class="mb-3">
                                                                        <label class="form-label">DNS Type</label>
                                                                        <select class="form-select" name="dns_type" required>
                                                                            <option value="A" <?= $subdomain['dns_type'] === 'A' ? 'selected' : '' ?>>A (IPv4)</option>
                                                                            <option value="AAAA" <?= $subdomain['dns_type'] === 'AAAA' ? 'selected' : '' ?>>AAAA (IPv6)</option>
                                                                            <option value="CNAME" <?= $subdomain['dns_type'] === 'CNAME' ? 'selected' : '' ?>>CNAME (Redirect)</option>
                                                                        </select>
                                                                    </div>
                                                                    <div class="mb-3">
                                                                        <label class="form-label">DNS Value</label>
                                                                        <input type="text" class="form-control" name="dns_value" value="<?= htmlspecialchars($subdomain['dns_value']) ?>" required>
                                                                    </div>
                                                                    <div class="mb-3">
                                                                        <small class="text-muted">DNS Provider: <span class="badge bg-info text-dark" id="edit-provider-badge-<?= $subdomain['id'] ?>"><?= htmlspecialchars($currentProviderLabel) ?></span></small>
                                                                    </div>
                                                                    <div class="alert alert-info">
                                                                        <small><i class="fas fa-info-circle"></i> Changing subdomain name will delete and recreate the DNS record.</small>
                                                                    </div>
                                                                </div>
                                                                <div class="modal-footer">
                                                                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                                                                    <button type="submit" class="btn btn-primary">Update</button>
                                                                </div>
                                                            </form>
                                                        </div>
                                                    </div>
                                                </div>

                                                <!-- Delete Subdomain Modal -->
                                                <div class="modal fade" id="deleteSubdomainModal<?= $subdomain['id'] ?>" tabindex="-1">
                                                    <div class="modal-dialog">
                                                        <div class="modal-content">
                                                            <div class="modal-header">
                                                                <h5 class="modal-title">Delete Subdomain</h5>
                                                                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                                            </div>
                                                            <div class="modal-body">
                                                                <?php
                                                                    $deleteDomainId = isset($subdomain['domain_id']) && $subdomain['domain_id'] !== null
                                                                        ? (int) $subdomain['domain_id']
                                                                        : '';
                                                                    $deleteDomainKey = $deleteDomainId === '' ? '' : $deleteDomainId;
                                                                    $deleteDomainDetails = $domainMap[$deleteDomainKey] ?? null;
                                                                    $deleteDomainName = $deleteDomainDetails['domain_name'] ?? $subdomain['domain_name'] ?? $defaultDomainName;
                                                                    $deleteDomainName = rtrim((string) $deleteDomainName, '.');
                                                                    if ($deleteDomainName === '') {
                                                                        $deleteDomainName = $defaultDomainName;
                                                                    }
                                                                    $deleteFullDomain = buildFullDomainName($subdomain['subdomain'], $deleteDomainName, !empty($subdomain['is_wildcard']));
                                                                ?>
                                                                <p>Are you sure you want to delete subdomain <strong><?= htmlspecialchars($deleteFullDomain) ?></strong>?</p>
                                                                <div class="alert alert-danger">
                                                                    <i class="fas fa-exclamation-triangle"></i>
                                                                    This action cannot be undone!
                                                                </div>
                                                            </div>
                                                            <div class="modal-footer">
                                                                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                                                                <form method="POST" class="d-inline">
                                                                    <input type="hidden" name="action" value="delete_subdomain">
                                                                    <input type="hidden" name="subdomain_id" value="<?= $subdomain['id'] ?>">
                                                                    <button type="submit" class="btn btn-danger">Delete</button>
                                                                </form>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>

                                <!-- Pagination -->
                                <?php if ($total_pages > 1): ?>
                                    <nav class="mt-3">
                                        <ul class="pagination justify-content-center">
                                            <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                                                <li class="page-item <?= $i == $page ? 'active' : '' ?>">
                                                    <a class="page-link" href="?page=<?= $i ?><?= $search ? '&search=' . urlencode($search) : '' ?>"><?= $i ?></a>
                                                </li>
                                            <?php endfor; ?>
                                        </ul>
                                    </nav>
                                <?php endif; ?>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Create Subdomain Modal -->
    <div class="modal fade" id="createSubdomainModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Create Subdomain</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <input type="hidden" name="action" value="create_subdomain">
                        <div class="mb-3">
                            <label class="form-label">User</label>
                            <select class="form-select" name="user_id" required>
                                <option value="">Select User</option>
                                <?php foreach ($users as $user): ?>
                                    <option value="<?= $user['id'] ?>">
                                        <?= htmlspecialchars($user['username']) ?> (<?= htmlspecialchars($user['email']) ?>)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Root Domain</label>
                            <select class="form-select domain-selector" name="domain_id" data-preview="#create-domain-preview" data-provider="#create-provider-badge" data-default-domain="<?= htmlspecialchars($defaultDomainName) ?>" required>
                                <?php foreach ($availableDomains as $domainOption):
                                    $optionId = $domainOption['id'] ?? null;
                                    $optionValue = $optionId === null ? '' : (int) $optionId;
                                    $optionDomain = rtrim((string) ($domainOption['domain_name'] ?? $defaultDomainName), '.');
                                    $optionProvider = strtolower($domainOption['dns_provider'] ?? 'hurricane_electric');
                                    $optionLabel = ucwords(str_replace('_', ' ', $optionProvider));
                                    $isSelected = $optionDomain === $initialDomainName;
                                ?>
                                    <option value="<?= $optionValue ?>" data-domain="<?= htmlspecialchars($optionDomain) ?>" data-provider-label="<?= htmlspecialchars($optionLabel) ?>" <?= $isSelected ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($optionDomain) ?> (<?= htmlspecialchars($optionLabel) ?>)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <small class="form-text text-muted">Select the root domain and DNS provider for this subdomain.</small>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Subdomain</label>
                            <div class="input-group">
                                <input type="text" class="form-control" name="subdomain" placeholder="mysite" required>
                                <span class="input-group-text domain-preview" id="create-domain-preview">.<?= htmlspecialchars($initialDomainName) ?></span>
                            </div>
                            <small class="text-muted">DNS Provider: <span class="badge bg-info text-dark" id="create-provider-badge"><?= htmlspecialchars($initialProviderLabel) ?></span></small>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">DNS Type</label>
                            <select class="form-select" name="dns_type" required>
                                <option value="A">A (IPv4)</option>
                                <option value="AAAA">AAAA (IPv6)</option>
                                <option value="CNAME">CNAME (Redirect)</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">DNS Value</label>
                            <input type="text" class="form-control" name="dns_value" placeholder="192.168.1.1 or example.com" required>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-success">Create Subdomain</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script>
        (function () {
            function updateDomainPreview(select) {
                var defaultDomain = select.getAttribute('data-default-domain') || '';
                var option = select.options[select.selectedIndex];
                var domain = option ? option.getAttribute('data-domain') || defaultDomain : defaultDomain;
                var providerLabel = option ? option.getAttribute('data-provider-label') || '' : '';
                var normalizedDomain = domain || defaultDomain;
                var previewSelector = select.getAttribute('data-preview');
                if (previewSelector) {
                    var previewEl = document.querySelector(previewSelector);
                    if (previewEl) {
                        previewEl.textContent = normalizedDomain ? '.' + normalizedDomain : '';
                    }
                }

                var providerSelector = select.getAttribute('data-provider');
                if (providerSelector) {
                    var providerEl = document.querySelector(providerSelector);
                    if (providerEl) {
                        var label = providerLabel || 'Hurricane Electric';
                        providerEl.textContent = label;
                    }
                }
            }

            document.querySelectorAll('.domain-selector').forEach(function (select) {
                updateDomainPreview(select);
                select.addEventListener('change', function () {
                    updateDomainPreview(select);
                });
            });
        })();
    </script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
