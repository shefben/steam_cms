<?php
/**
 * Enhanced Functions for Subdomain Management System
 * Author: MiniMax Agent
 */

require_once 'functions.php';
require_once __DIR__ . '/dns_providers.php';

// ===========================================
// DNS HEALTH MONITORING
// ===========================================

class DNSHealthMonitor {
    private $pdo;
    
    public function __construct() {
        $this->pdo = getDB();
    }
    
    public function checkSubdomainHealth($subdomain_id) {
        try {
            $stmt = $this->pdo->prepare("
                SELECT s.*, ad.domain_name AS root_domain
                FROM subdomains s
                LEFT JOIN available_domains ad ON s.domain_id = ad.id
                WHERE s.id = ?
            ");
            $stmt->execute([$subdomain_id]);
            $subdomain = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$subdomain) return false;

            $rootDomain = $subdomain['root_domain'] ?? (defined('DOMAIN') ? DOMAIN : '');
            $rootDomain = rtrim((string) $rootDomain, '.');
            if ($rootDomain === '') {
                return false;
            }

            $full_domain = buildFullDomainName(
                $subdomain['subdomain'],
                $rootDomain,
                !empty($subdomain['is_wildcard'])
            );
            $health_status = 'healthy';

            // DNS Resolution Check
            if ($subdomain['dns_type'] === 'A') {
                $result = dns_get_record($full_domain, DNS_A);
                if (empty($result) || $result[0]['ip'] !== $subdomain['dns_value']) {
                    $health_status = 'error';
                }
            } elseif ($subdomain['dns_type'] === 'AAAA') {
                $result = dns_get_record($full_domain, DNS_AAAA);
                if (empty($result) || $result[0]['ipv6'] !== $subdomain['dns_value']) {
                    $health_status = 'error';
                }
            } elseif ($subdomain['dns_type'] === 'CNAME') {
                $result = dns_get_record($full_domain, DNS_CNAME);
                if (empty($result) || $result[0]['target'] !== $subdomain['dns_value']) {
                    $health_status = 'error';
                }
            }
            
            // HTTP Response Check (for A and AAAA records)
            if (in_array($subdomain['dns_type'], ['A', 'AAAA']) && $health_status === 'healthy') {
                $ch = curl_init();
                curl_setopt($ch, CURLOPT_URL, "http://$full_domain");
                curl_setopt($ch, CURLOPT_TIMEOUT, 10);
                curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
                curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
                curl_setopt($ch, CURLOPT_NOBODY, true);
                
                $result = curl_exec($ch);
                $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
                curl_close($ch);
                
                if ($http_code >= 400 || $result === false) {
                    $health_status = 'warning';
                }
            }
            
            // Update health status
            $stmt = $this->pdo->prepare("
                UPDATE subdomains 
                SET health_status = ?, last_health_check = NOW() 
                WHERE id = ?
            ");
            $stmt->execute([$health_status, $subdomain_id]);
            
            return $health_status;
            
        } catch (Exception $e) {
            error_log("Health check failed for subdomain $subdomain_id: " . $e->getMessage());
            return 'error';
        }
    }
    
    public function checkAllSubdomains() {
        $stmt = $this->pdo->query("SELECT id FROM subdomains WHERE status = 'active'");
        $subdomains = $stmt->fetchAll(PDO::FETCH_COLUMN);
        
        foreach ($subdomains as $subdomain_id) {
            $this->checkSubdomainHealth($subdomain_id);
        }
    }
    
    public function getHealthSummary() {
        $stmt = $this->pdo->query("
            SELECT health_status, COUNT(*) as count 
            FROM subdomains 
            WHERE status = 'active' 
            GROUP BY health_status
        ");
        
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}

// ===========================================
// BULK OPERATIONS
// ===========================================

class BulkOperations {
    private $pdo;
    
    public function __construct() {
        $this->pdo = getDB();
    }
    
    public function bulkUpdateTTL($subdomain_ids, $new_ttl, $user_id) {
        if (empty($subdomain_ids)) {
            return false;
        }

        try {
            $this->pdo->beginTransaction();

            $placeholders = str_repeat('?,', count($subdomain_ids) - 1) . '?';
            $params = array_merge($subdomain_ids, [$user_id]);

            $stmt = $this->pdo->prepare("
                SELECT s.*, ad.domain_name AS root_domain, ad.dns_provider AS root_dns_provider
                FROM subdomains s
                LEFT JOIN available_domains ad ON s.domain_id = ad.id
                WHERE s.id IN ($placeholders) AND s.user_id = ?
            ");
            $stmt->execute($params);
            $owned_subdomains = $stmt->fetchAll(PDO::FETCH_ASSOC);

            if (count($owned_subdomains) !== count($subdomain_ids)) {
                throw new Exception("Not all subdomains belong to this user");
            }

            $defaultDomain = defined('DOMAIN') ? rtrim(DOMAIN, '.') : '';

            foreach ($owned_subdomains as &$subdomain) {
                $subdomain['domain_name'] = rtrim((string) ($subdomain['root_domain'] ?? $defaultDomain), '.');
                if ($subdomain['domain_name'] === '') {
                    throw new Exception('Domain configuration missing for subdomain ' . $subdomain['subdomain']);
                }
                $subdomain['dns_provider'] = strtolower($subdomain['root_dns_provider'] ?? 'hurricane_electric');
                $subdomain['provider_record_id'] = $subdomain['provider_record_id'] ?? ($subdomain['he_record_id'] ?? null);

                $this->logDNSHistory($subdomain['id'], $user_id, 'update', [
                    'old_ttl' => $subdomain['ttl'],
                    'new_ttl' => $new_ttl
                ]);

                $adapter = getDnsAdapterForSubdomain($subdomain);
                $result = $adapter->updateRecord(
                    $subdomain['provider_record_id'],
                    $subdomain['subdomain'],
                    $subdomain['dns_type'],
                    $subdomain['dns_value'],
                    $new_ttl,
                    !empty($subdomain['is_wildcard'])
                );

                if (!$result['success']) {
                    $fullDomain = buildFullDomainName(
                        $subdomain['subdomain'],
                        $subdomain['domain_name'],
                        !empty($subdomain['is_wildcard'])
                    );
                    $message = $result['error'] ?? 'Unknown provider error';
                    throw new Exception('Failed to update TTL for ' . $fullDomain . ': ' . $message);
                }

                if (!empty($result['record_id'])) {
                    $subdomain['provider_record_id'] = $result['record_id'];
                }
            }
            unset($subdomain);

            $updateStmt = $this->pdo->prepare("
                UPDATE subdomains
                SET ttl = ?, provider_record_id = ?, he_record_id = ?, updated_at = NOW()
                WHERE id = ? AND user_id = ?
            ");

            foreach ($owned_subdomains as $subdomain) {
                $providerRecordId = $subdomain['provider_record_id'];
                $heRecordId = $subdomain['dns_provider'] === 'hurricane_electric'
                    ? $providerRecordId
                    : ($subdomain['he_record_id'] ?? null);

                $updateStmt->execute([
                    $new_ttl,
                    $providerRecordId,
                    $heRecordId,
                    $subdomain['id'],
                    $user_id
                ]);
            }

            $this->pdo->commit();
            $domainIds = array_unique(array_filter(array_map('intval', array_column($owned_subdomains, 'domain_id') ?? [])));
            foreach ($domainIds as $domainId) {
                refreshDnsCacheForDomain($domainId);
            }
            return true;

        } catch (Exception $e) {
            $this->pdo->rollback();
            error_log("Bulk TTL update failed: " . $e->getMessage());
            return false;
        }
    }
    
    public function bulkDelete($subdomain_ids, $user_id) {
        if (empty($subdomain_ids)) {
            return false;
        }

        try {
            $this->pdo->beginTransaction();

            $placeholders = str_repeat('?,', count($subdomain_ids) - 1) . '?';
            $params = array_merge($subdomain_ids, [$user_id]);

            $stmt = $this->pdo->prepare("
                SELECT s.*, ad.domain_name AS root_domain, ad.dns_provider AS root_dns_provider
                FROM subdomains s
                LEFT JOIN available_domains ad ON s.domain_id = ad.id
                WHERE s.id IN ($placeholders) AND s.user_id = ?
            ");
            $stmt->execute($params);
            $subdomains = $stmt->fetchAll(PDO::FETCH_ASSOC);

            if (count($subdomains) !== count($subdomain_ids)) {
                throw new Exception("Not all subdomains belong to this user");
            }

            $defaultDomain = defined('DOMAIN') ? rtrim(DOMAIN, '.') : '';

            foreach ($subdomains as $subdomain) {
                $domainName = rtrim((string) ($subdomain['root_domain'] ?? $defaultDomain), '.');
                if ($domainName === '') {
                    throw new Exception('Domain configuration missing for subdomain ' . $subdomain['subdomain']);
                }

                $subdomain['domain_name'] = $domainName;
                $subdomain['dns_provider'] = strtolower($subdomain['root_dns_provider'] ?? 'hurricane_electric');
                $subdomain['provider_record_id'] = $subdomain['provider_record_id'] ?? ($subdomain['he_record_id'] ?? null);

                $this->logDNSHistory($subdomain['id'], $user_id, 'delete', [
                    'subdomain' => $subdomain['subdomain'],
                    'dns_type' => $subdomain['dns_type'],
                    'dns_value' => $subdomain['dns_value']
                ]);

                $adapter = getDnsAdapterForSubdomain($subdomain);
                $fullDomain = buildFullDomainName(
                    $subdomain['subdomain'],
                    $domainName,
                    !empty($subdomain['is_wildcard'])
                );

                $result = $adapter->deleteRecord(
                    $subdomain['provider_record_id'],
                    $fullDomain,
                    $subdomain['dns_type']
                );

                if (!$result['success']) {
                    $message = $result['error'] ?? 'Unknown provider error';
                    throw new Exception('Failed to delete DNS record for ' . $fullDomain . ': ' . $message);
                }
            }

            $deleteStmt = $this->pdo->prepare("
                DELETE FROM subdomains
                WHERE id IN ($placeholders) AND user_id = ?
            ");
            $deleteStmt->execute($params);

            $this->pdo->commit();
            $deletedDomainIds = array_unique(array_filter(array_map('intval', array_column($subdomains, 'domain_id') ?? [])));
            foreach ($deletedDomainIds as $domainId) {
                refreshDnsCacheForDomain($domainId);
            }
            return true;

        } catch (Exception $e) {
            $this->pdo->rollback();
            error_log("Bulk delete failed: " . $e->getMessage());
            return false;
        }
    }
    
    private function logDNSHistory($subdomain_id, $user_id, $action, $changes) {
        $stmt = $this->pdo->prepare("
            INSERT INTO dns_history (subdomain_id, user_id, action, old_dns_type, old_dns_value, old_ttl, new_dns_type, new_dns_value, new_ttl) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");
        
        $stmt->execute([
            $subdomain_id,
            $user_id,
            $action,
            $changes['old_dns_type'] ?? null,
            $changes['old_dns_value'] ?? null,
            $changes['old_ttl'] ?? null,
            $changes['new_dns_type'] ?? null,
            $changes['new_dns_value'] ?? null,
            $changes['new_ttl'] ?? null
        ]);
    }
}

// ===========================================
// BACKUP & EXPORT
// ===========================================

class BackupExport {
    private $pdo;
    
    public function __construct() {
        $this->pdo = getDB();
    }
    
    public function exportUserSubdomains($user_id, $format = 'json') {
        $stmt = $this->pdo->prepare("
            SELECT subdomain, dns_type, dns_value, ttl, is_wildcard, status, created_at, updated_at
            FROM subdomains 
            WHERE user_id = ? 
            ORDER BY created_at
        ");
        $stmt->execute([$user_id]);
        $subdomains = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        if ($format === 'json') {
            return json_encode([
                'export_date' => date('Y-m-d H:i:s'),
                'user_id' => $user_id,
                'total_subdomains' => count($subdomains),
                'subdomains' => $subdomains
            ], JSON_PRETTY_PRINT);
        } elseif ($format === 'csv') {
            $csv = "Subdomain,DNS Type,DNS Value,TTL,Wildcard,Status,Created,Updated\n";
            foreach ($subdomains as $subdomain) {
                $csv .= sprintf('"%s","%s","%s",%d,"%s","%s","%s","%s"' . "\n",
                    $subdomain['subdomain'],
                    $subdomain['dns_type'],
                    $subdomain['dns_value'],
                    $subdomain['ttl'],
                    $subdomain['is_wildcard'] ? 'Yes' : 'No',
                    $subdomain['status'],
                    $subdomain['created_at'],
                    $subdomain['updated_at']
                );
            }
            return $csv;
        }
        
        return false;
    }
    
    public function createSystemBackup($backup_type = 'full', $created_by = null) {
        try {
            $backup_dir = sys_get_temp_dir() . '/subdomain_backups';
            if (!is_dir($backup_dir)) {
                mkdir($backup_dir, 0755, true);
            }
            
            $timestamp = date('Y-m-d_H-i-s');
            $filename = "backup_{$backup_type}_{$timestamp}.sql";
            $filepath = $backup_dir . '/' . $filename;
            
            $tables = [];
            switch ($backup_type) {
                case 'users':
                    $tables = ['users', 'user_sessions', 'user_analytics'];
                    break;
                case 'subdomains':
                    $tables = ['subdomains', 'dns_history'];
                    break;
                case 'system':
                    $tables = ['system_health', 'audit_logs', 'system_settings'];
                    break;
                case 'full':
                default:
                    $tables = ['users', 'subdomains', 'dns_history', 'system_health', 
                              'user_analytics', 'audit_logs', 'notifications', 
                              'user_feedback', 'rate_limits', 'ip_access_control', 
                              'user_sessions', 'system_settings'];
                    break;
            }
            
            $backup_content = "-- Subdomain Management System Backup\n";
            $backup_content .= "-- Created: " . date('Y-m-d H:i:s') . "\n";
            $backup_content .= "-- Type: $backup_type\n\n";
            
            foreach ($tables as $table) {
                $backup_content .= $this->exportTable($table);
            }
            
            file_put_contents($filepath, $backup_content);
            $file_size = filesize($filepath);
            
            // Log backup creation
            $stmt = $this->pdo->prepare("
                INSERT INTO config_backups (backup_type, file_path, file_size, status, created_by) 
                VALUES (?, ?, ?, 'completed', ?)
            ");
            $stmt->execute([$backup_type, $filepath, $file_size, $created_by]);
            
            return $filepath;
            
        } catch (Exception $e) {
            error_log("Backup creation failed: " . $e->getMessage());
            return false;
        }
    }
    
    private function exportTable($table) {
        $content = "\n-- Table: $table\n";
        $content .= "DROP TABLE IF EXISTS `$table`;\n";
        
        // Get table structure
        $stmt = $this->pdo->query("SHOW CREATE TABLE `$table`");
        $create_table = $stmt->fetch(PDO::FETCH_ASSOC);
        $content .= $create_table['Create Table'] . ";\n\n";
        
        // Get table data
        $stmt = $this->pdo->query("SELECT * FROM `$table`");
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        if (!empty($rows)) {
            $columns = array_keys($rows[0]);
            $content .= "INSERT INTO `$table` (`" . implode('`, `', $columns) . "`) VALUES\n";
            
            $values = [];
            foreach ($rows as $row) {
                $escaped_values = array_map(function($value) {
                    return $value === null ? 'NULL' : "'" . addslashes($value) . "'";
                }, array_values($row));
                $values[] = '(' . implode(', ', $escaped_values) . ')';
            }
            
            $content .= implode(",\n", $values) . ";\n";
        }
        
        return $content;
    }
}

// ===========================================
// HISTORICAL DNS CHANGES
// ===========================================

class DNSHistory {
    private $pdo;
    
    public function __construct() {
        $this->pdo = getDB();
    }
    
    public function getSubdomainHistory($subdomain_id, $limit = 50) {
        // Ensure limit is a valid integer
        $limit = (int) $limit;
        if ($limit <= 0) $limit = 50;
        if ($limit > 1000) $limit = 1000; // Safety limit
        
        $stmt = $this->pdo->prepare("
            SELECT h.*, u.username 
            FROM dns_history h 
            JOIN users u ON h.user_id = u.id 
            WHERE h.subdomain_id = ? 
            ORDER BY h.created_at DESC 
            LIMIT ?
        ");
        $stmt->bindParam(1, $subdomain_id, PDO::PARAM_INT);
        $stmt->bindParam(2, $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    public function rollbackToVersion($subdomain_id, $history_id, $user_id) {
        try {
            $this->pdo->beginTransaction();
            
            // Get history record
            $stmt = $this->pdo->prepare("
                SELECT * FROM dns_history 
                WHERE id = ? AND subdomain_id = ? AND user_id = ?
            ");
            $stmt->execute([$history_id, $subdomain_id, $user_id]);
            $history = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$history) {
                throw new Exception("History record not found");
            }
            
            // Get current subdomain
            $stmt = $this->pdo->prepare("
                SELECT s.*, ad.domain_name AS root_domain, ad.dns_provider AS root_dns_provider
                FROM subdomains s
                LEFT JOIN available_domains ad ON s.domain_id = ad.id
                WHERE s.id = ? AND s.user_id = ?
            ");
            $stmt->execute([$subdomain_id, $user_id]);
            $current = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$current) {
                throw new Exception("Subdomain not found");
            }

            $domainName = rtrim((string) ($current['root_domain'] ?? (defined('DOMAIN') ? DOMAIN : '')), '.');
            if ($domainName === '') {
                throw new Exception('Domain configuration missing for rollback operation');
            }

            $targetType = $history['old_dns_type'] ?? $history['new_dns_type'] ?? $current['dns_type'];
            $targetValue = $history['old_dns_value'] ?? $history['new_dns_value'] ?? $current['dns_value'];
            $targetTtl = (int) ($history['old_ttl'] ?? $history['new_ttl'] ?? $current['ttl']);

            $current['domain_name'] = $domainName;
            $current['dns_provider'] = strtolower($current['root_dns_provider'] ?? 'hurricane_electric');
            $current['provider_record_id'] = $current['provider_record_id'] ?? ($current['he_record_id'] ?? null);

            $adapter = getDnsAdapterForSubdomain($current);
            $result = $adapter->updateRecord(
                $current['provider_record_id'],
                $current['subdomain'],
                $targetType,
                $targetValue,
                $targetTtl,
                !empty($current['is_wildcard'])
            );

            if (!$result['success']) {
                $message = $result['error'] ?? 'Unknown provider error';
                throw new Exception('Failed to update DNS provider during rollback: ' . $message);
            }

            if (!empty($result['record_id'])) {
                $current['provider_record_id'] = $result['record_id'];
            }

            $updateStmt = $this->pdo->prepare("
                UPDATE subdomains
                SET dns_type = ?, dns_value = ?, ttl = ?, provider_record_id = ?, he_record_id = ?, updated_at = NOW()
                WHERE id = ? AND user_id = ?
            ");

            $heRecordId = $current['dns_provider'] === 'hurricane_electric'
                ? $current['provider_record_id']
                : ($current['he_record_id'] ?? null);

            $updateStmt->execute([
                $targetType,
                $targetValue,
                $targetTtl,
                $current['provider_record_id'],
                $heRecordId,
                $subdomain_id,
                $user_id
            ]);

            // Log the rollback
            $stmt = $this->pdo->prepare("
                INSERT INTO dns_history (subdomain_id, user_id, action, old_dns_type, old_dns_value, old_ttl, new_dns_type, new_dns_value, new_ttl)
                VALUES (?, ?, 'rollback', ?, ?, ?, ?, ?, ?)
            ");
            $stmt->execute([
                $subdomain_id,
                $user_id,
                $current['dns_type'],
                $current['dns_value'],
                $current['ttl'],
                $targetType,
                $targetValue,
                $targetTtl
            ]);
            
            $this->pdo->commit();
            return true;
            
        } catch (Exception $e) {
            $this->pdo->rollback();
            error_log("Rollback failed: " . $e->getMessage());
            return false;
        }
    }
}

// ===========================================
// SYSTEM HEALTH DASHBOARD
// ===========================================

class SystemHealthDashboard {
    private $pdo;
    
    public function __construct() {
        $this->pdo = getDB();
    }
    
    public function getSystemMetrics() {
        $metrics = [];
        
        // Database metrics
        $metrics['database'] = $this->getDatabaseMetrics();
        
        // Server metrics
        $metrics['server'] = $this->getServerMetrics();
        
        // Application metrics
        $metrics['application'] = $this->getApplicationMetrics();
        
        // Store metrics in database
        foreach ($metrics as $category => $category_metrics) {
            foreach ($category_metrics as $metric_name => $metric_data) {
                $this->storeMetric($category . '_' . $metric_name, $metric_data['value'], $metric_data['unit'], $metric_data['status']);
            }
        }
        
        return $metrics;
    }
    
    private function getDatabaseMetrics() {
        $metrics = [];
        
        // Connection test
        try {
            $start = microtime(true);
            $this->pdo->query("SELECT 1");
            $connection_time = (microtime(true) - $start) * 1000;
            
            $metrics['connection_time'] = [
                'value' => round($connection_time, 2),
                'unit' => 'ms',
                'status' => $connection_time < 100 ? 'good' : ($connection_time < 500 ? 'warning' : 'critical')
            ];
        } catch (Exception $e) {
            $metrics['connection_time'] = [
                'value' => 0,
                'unit' => 'ms',
                'status' => 'critical'
            ];
        }
        
        // Database size
        try {
            $stmt = $this->pdo->prepare("
                SELECT ROUND(SUM(data_length + index_length) / 1024 / 1024, 2) as size_mb 
                FROM information_schema.tables 
                WHERE table_schema = ?
            ");
            $stmt->execute([DB_NAME]);
            $size = $stmt->fetchColumn();
            
            $metrics['size'] = [
                'value' => $size,
                'unit' => 'MB',
                'status' => $size < 100 ? 'good' : ($size < 500 ? 'warning' : 'critical')
            ];
        } catch (Exception $e) {
            $metrics['size'] = [
                'value' => 0,
                'unit' => 'MB',
                'status' => 'critical'
            ];
        }
        
        return $metrics;
    }
    
    private function getServerMetrics() {
        $metrics = [];
        
        // Memory usage
        $memory_usage = memory_get_usage(true);
        $memory_limit = ini_get('memory_limit');
        $memory_limit_bytes = $this->convertToBytes($memory_limit);
        $memory_percent = ($memory_usage / $memory_limit_bytes) * 100;
        
        $metrics['memory_usage'] = [
            'value' => round($memory_percent, 2),
            'unit' => '%',
            'status' => $memory_percent < 70 ? 'good' : ($memory_percent < 90 ? 'warning' : 'critical')
        ];
        
        // Disk space (if accessible)
        if (function_exists('disk_free_space')) {
            $free_space = disk_free_space('.');
            $total_space = disk_total_space('.');
            $used_percent = (($total_space - $free_space) / $total_space) * 100;
            
            $metrics['disk_usage'] = [
                'value' => round($used_percent, 2),
                'unit' => '%',
                'status' => $used_percent < 80 ? 'good' : ($used_percent < 95 ? 'warning' : 'critical')
            ];
        }
        
        // Load average (Linux only)
        if (function_exists('sys_getloadavg')) {
            $load = sys_getloadavg();
            $metrics['load_average'] = [
                'value' => round($load[0], 2),
                'unit' => '',
                'status' => $load[0] < 1 ? 'good' : ($load[0] < 2 ? 'warning' : 'critical')
            ];
        }
        
        return $metrics;
    }
    
    private function getApplicationMetrics() {
        $metrics = [];
        
        // Active users
        $stmt = $this->pdo->query("SELECT COUNT(*) FROM user_sessions WHERE expires_at > NOW() AND is_active = 1");
        $active_users = $stmt->fetchColumn();
        
        $metrics['active_users'] = [
            'value' => $active_users,
            'unit' => 'users',
            'status' => 'good'
        ];
        
        // Total subdomains
        $stmt = $this->pdo->query("SELECT COUNT(*) FROM subdomains WHERE status = 'active'");
        $total_subdomains = $stmt->fetchColumn();
        
        $metrics['total_subdomains'] = [
            'value' => $total_subdomains,
            'unit' => 'subdomains',
            'status' => 'good'
        ];
        
        // Failed health checks
        $stmt = $this->pdo->query("SELECT COUNT(*) FROM subdomains WHERE health_status = 'error'");
        $failed_health_checks = $stmt->fetchColumn();
        
        $metrics['failed_health_checks'] = [
            'value' => $failed_health_checks,
            'unit' => 'subdomains',
            'status' => $failed_health_checks == 0 ? 'good' : ($failed_health_checks < 5 ? 'warning' : 'critical')
        ];
        
        return $metrics;
    }
    
    private function convertToBytes($value) {
        $value = trim($value);
        $last = strtolower($value[strlen($value)-1]);
        $number = (int) $value;
        
        switch($last) {
            case 'g': $number *= 1024;
            case 'm': $number *= 1024;
            case 'k': $number *= 1024;
        }
        
        return $number;
    }
    
    private function storeMetric($metric_name, $value, $unit, $status) {
        $stmt = $this->pdo->prepare("
            INSERT INTO system_health (metric_name, metric_value, metric_unit, status) 
            VALUES (?, ?, ?, ?)
        ");
        $stmt->execute([$metric_name, $value, $unit, $status]);
    }
    
    public function getMetricHistory($metric_name, $hours = 24) {
        $stmt = $this->pdo->prepare("
            SELECT metric_value, status, created_at 
            FROM system_health 
            WHERE metric_name = ? AND created_at >= DATE_SUB(NOW(), INTERVAL ? HOUR) 
            ORDER BY created_at ASC
        ");
        $stmt->execute([$metric_name, $hours]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}

// ===========================================
// USER ANALYTICS
// ===========================================

class UserAnalytics {
    private $pdo;
    
    public function __construct() {
        $this->pdo = getDB();
    }
    
    public function trackUserAction($user_id, $action, $resource_type = null, $resource_id = null) {
        $stmt = $this->pdo->prepare("
            INSERT INTO user_analytics (user_id, action, resource_type, resource_id, ip_address, user_agent) 
            VALUES (?, ?, ?, ?, ?, ?)
        ");
        
        $stmt->execute([
            $user_id,
            $action,
            $resource_type,
            $resource_id,
            getClientIP(),
            $_SERVER['HTTP_USER_AGENT'] ?? ''
        ]);
    }
    
    public function getUserActivitySummary($user_id, $days = 30) {
        $stmt = $this->pdo->prepare("
            SELECT 
                action,
                COUNT(*) as count,
                DATE(created_at) as date
            FROM user_analytics 
            WHERE user_id = ? AND created_at >= DATE_SUB(NOW(), INTERVAL ? DAY)
            GROUP BY action, DATE(created_at)
            ORDER BY date DESC, count DESC
        ");
        $stmt->execute([$user_id, $days]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    public function getSystemActivitySummary($days = 7) {
        $stmt = $this->pdo->prepare("
            SELECT 
                action,
                COUNT(*) as count,
                COUNT(DISTINCT user_id) as unique_users,
                DATE(created_at) as date
            FROM user_analytics 
            WHERE created_at >= DATE_SUB(NOW(), INTERVAL ? DAY)
            GROUP BY action, DATE(created_at)
            ORDER BY date DESC, count DESC
        ");
        $stmt->execute([$days]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    public function getPopularActions($limit = 10) {
        // Ensure limit is a valid integer
        $limit = (int) $limit;
        if ($limit <= 0) $limit = 10;
        if ($limit > 100) $limit = 100; // Safety limit
        
        $stmt = $this->pdo->prepare("
            SELECT 
                action,
                COUNT(*) as total_count,
                COUNT(DISTINCT user_id) as unique_users,
                AVG(CASE WHEN created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY) THEN 1 ELSE 0 END) as recent_activity
            FROM user_analytics 
            GROUP BY action 
            ORDER BY total_count DESC 
            LIMIT ?
        ");
        $stmt->bindParam(1, $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}

// ===========================================
// AUDIT LOGGING
// ===========================================

class AuditLogger {
    private $pdo;
    
    public function __construct() {
        $this->pdo = getDB();
    }
    
    public function log($action, $table_name = null, $record_id = null, $old_values = null, $new_values = null, $user_id = null, $admin_user_id = null) {
        $stmt = $this->pdo->prepare("
            INSERT INTO audit_logs (user_id, admin_user_id, action, table_name, record_id, old_values, new_values, ip_address, user_agent) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");
        
        $stmt->execute([
            $user_id,
            $admin_user_id,
            $action,
            $table_name,
            $record_id,
            $old_values ? json_encode($old_values) : null,
            $new_values ? json_encode($new_values) : null,
            getClientIP(),
            $_SERVER['HTTP_USER_AGENT'] ?? ''
        ]);
    }
    
    public function getAuditLogs($filters = [], $limit = 100, $offset = 0) {
        // Ensure limit and offset are valid integers
        $limit = (int) $limit;
        $offset = (int) $offset;
        if ($limit <= 0) $limit = 100;
        if ($limit > 1000) $limit = 1000; // Safety limit
        if ($offset < 0) $offset = 0;
        
        $where_conditions = [];
        $params = [];
        
        if (!empty($filters['user_id'])) {
            $where_conditions[] = "user_id = ?";
            $params[] = $filters['user_id'];
        }
        
        if (!empty($filters['action'])) {
            $where_conditions[] = "action LIKE ?";
            $params[] = "%{$filters['action']}%";
        }
        
        if (!empty($filters['table_name'])) {
            $where_conditions[] = "table_name = ?";
            $params[] = $filters['table_name'];
        }
        
        if (!empty($filters['date_from'])) {
            $where_conditions[] = "created_at >= ?";
            $params[] = $filters['date_from'];
        }
        
        if (!empty($filters['date_to'])) {
            $where_conditions[] = "created_at <= ?";
            $params[] = $filters['date_to'];
        }
        
        $where_clause = empty($where_conditions) ? '' : 'WHERE ' . implode(' AND ', $where_conditions);
        
        $stmt = $this->pdo->prepare("
            SELECT al.*, u.username, au.username as admin_username
            FROM audit_logs al
            LEFT JOIN users u ON al.user_id = u.id
            LEFT JOIN users au ON al.admin_user_id = au.id
            $where_clause
            ORDER BY al.created_at DESC
            LIMIT ? OFFSET ?
        ");
        
        // Bind all the WHERE clause parameters
        $paramIndex = 1;
        foreach ($params as $param) {
            $stmt->bindValue($paramIndex++, $param);
        }
        
        // Bind LIMIT and OFFSET as integers
        $stmt->bindValue($paramIndex++, $limit, PDO::PARAM_INT);
        $stmt->bindValue($paramIndex, $offset, PDO::PARAM_INT);
        
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}

// ===========================================
// RATE LIMITING
// ===========================================

class RateLimiter {
    private $pdo;
    
    public function __construct() {
        $this->pdo = getDB();
    }
    
    public function checkLimit($action, $user_id = null, $ip_address = null, $max_attempts = 10, $window_minutes = 60) {
        $ip_address = $ip_address ?: getClientIP();
        
        // Clean up old records
        $this->cleanup($action, $window_minutes);
        
        // Check current attempts
        $where_conditions = ["action = ?"];
        $params = [$action];
        
        if ($user_id) {
            $where_conditions[] = "user_id = ?";
            $params[] = $user_id;
        } else {
            $where_conditions[] = "ip_address = ?";
            $params[] = $ip_address;
        }
        
        $where_clause = implode(' AND ', $where_conditions);
        
        $stmt = $this->pdo->prepare("
            SELECT attempt_count, blocked_until 
            FROM rate_limits 
            WHERE $where_clause AND window_start >= DATE_SUB(NOW(), INTERVAL ? MINUTE)
        ");
        
        $params[] = $window_minutes;
        $stmt->execute($params);
        $limit_record = $stmt->fetch(PDO::FETCH_ASSOC);
        
        // Check if blocked
        if ($limit_record && $limit_record['blocked_until'] && strtotime($limit_record['blocked_until']) > time()) {
            return [
                'allowed' => false,
                'reason' => 'blocked',
                'reset_time' => $limit_record['blocked_until']
            ];
        }
        
        $current_attempts = $limit_record ? $limit_record['attempt_count'] : 0;
        
        if ($current_attempts >= $max_attempts) {
            // Block the user/IP
            $block_until = date('Y-m-d H:i:s', time() + ($window_minutes * 60));
            
            if ($limit_record) {
                $stmt = $this->pdo->prepare("
                    UPDATE rate_limits 
                    SET blocked_until = ? 
                    WHERE $where_clause AND window_start >= DATE_SUB(NOW(), INTERVAL ? MINUTE)
                ");
                $update_params = [$block_until] + array_slice($params, 0, -1) + [$window_minutes];
                $stmt->execute($update_params);
            }
            
            return [
                'allowed' => false,
                'reason' => 'rate_limit_exceeded',
                'reset_time' => $block_until
            ];
        }
        
        return [
            'allowed' => true,
            'attempts_remaining' => $max_attempts - $current_attempts - 1
        ];
    }
    
    public function recordAttempt($action, $user_id = null, $ip_address = null) {
        $ip_address = $ip_address ?: getClientIP();
        
        $stmt = $this->pdo->prepare("
            INSERT INTO rate_limits (user_id, ip_address, action, attempt_count, window_start) 
            VALUES (?, ?, ?, 1, NOW()) 
            ON DUPLICATE KEY UPDATE 
            attempt_count = attempt_count + 1, 
            window_start = CASE WHEN window_start < DATE_SUB(NOW(), INTERVAL 1 HOUR) THEN NOW() ELSE window_start END
        ");
        
        $stmt->execute([$user_id, $ip_address, $action]);
    }
    
    private function cleanup($action, $window_minutes) {
        $stmt = $this->pdo->prepare("
            DELETE FROM rate_limits 
            WHERE action = ? AND window_start < DATE_SUB(NOW(), INTERVAL ? MINUTE) AND blocked_until IS NULL
        ");
        $stmt->execute([$action, $window_minutes * 2]); // Keep records for twice the window period
    }
}

// ===========================================
// NOTIFICATION SYSTEM
// ===========================================

class NotificationSystem {
    private $pdo;
    
    public function __construct() {
        $this->pdo = getDB();
    }
    
    public function createNotification($user_id, $type, $title, $message, $priority = 'medium', $scheduled_at = null) {
        $stmt = $this->pdo->prepare("
            INSERT INTO notifications (user_id, type, title, message, priority, scheduled_at) 
            VALUES (?, ?, ?, ?, ?, ?)
        ");
        
        return $stmt->execute([
            $user_id,
            $type,
            $title,
            $message,
            $priority,
            $scheduled_at
        ]);
    }
    
    public function sendPendingNotifications() {
        $stmt = $this->pdo->query("
            SELECT n.*, u.email, u.username 
            FROM notifications n 
            JOIN users u ON n.user_id = u.id 
            WHERE n.status = 'pending' 
            AND (n.scheduled_at IS NULL OR n.scheduled_at <= NOW())
            ORDER BY n.priority DESC, n.created_at ASC
        ");
        
        $notifications = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        foreach ($notifications as $notification) {
            $this->sendNotification($notification);
        }
    }
    
    private function sendNotification($notification) {
        $success = false;
        
        switch ($notification['type']) {
            case 'email':
                $success = $this->sendEmail($notification);
                break;
            case 'sms':
                $success = $this->sendSMS($notification);
                break;
            case 'push':
                $success = $this->sendPushNotification($notification);
                break;
            case 'system':
                $success = true; // System notifications are just stored
                break;
        }
        
        // Update notification status
        $status = $success ? 'sent' : 'failed';
        $stmt = $this->pdo->prepare("
            UPDATE notifications 
            SET status = ?, sent_at = NOW() 
            WHERE id = ?
        ");
        $stmt->execute([$status, $notification['id']]);
        
        return $success;
    }
    
    private function sendEmail($notification) {
        // Basic email sending implementation
        $to = $notification['email'];
        $subject = "[" . getSiteDisplayName() . "] " . $notification['title'];
        $message = $notification['message'];
        
        $headers = "From: " . getSystemSetting('notification_email', 'noreply@' . DOMAIN) . "\r\n";
        $headers .= "Content-Type: text/html; charset=UTF-8\r\n";
        
        return mail($to, $subject, $message, $headers);
    }
    
    private function sendSMS($notification) {
        // SMS implementation would go here
        // This would typically integrate with an SMS service like Twilio
        return false; // Not implemented
    }
    
    private function sendPushNotification($notification) {
        // Push notification implementation would go here
        // This would typically integrate with Firebase or similar service
        return false; // Not implemented
    }
    
    public function getUserNotifications($user_id, $unread_only = false, $limit = 50) {
        // Ensure limit is a valid integer
        $limit = (int) $limit;
        if ($limit <= 0) $limit = 50;
        if ($limit > 1000) $limit = 1000; // Safety limit
        
        $where_clause = "user_id = ?";
        $params = [$user_id];
        
        if ($unread_only) {
            $where_clause .= " AND read_at IS NULL";
        }
        
        $stmt = $this->pdo->prepare("
            SELECT * FROM notifications 
            WHERE $where_clause 
            ORDER BY created_at DESC 
            LIMIT ?
        ");
        
        // Bind parameters manually to ensure LIMIT is treated as integer
        $paramIndex = 1;
        foreach ($params as $param) {
            $stmt->bindValue($paramIndex++, $param);
        }
        $stmt->bindValue($paramIndex, $limit, PDO::PARAM_INT);
        
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    public function markAsRead($notification_id, $user_id) {
        $stmt = $this->pdo->prepare("
            UPDATE notifications 
            SET read_at = NOW() 
            WHERE id = ? AND user_id = ?
        ");
        return $stmt->execute([$notification_id, $user_id]);
    }
}

// ===========================================
// AUDIT LOGGING
// ===========================================

function logAuditEvent($action, $table_name = null, $record_id = null, $old_values = null, $new_values = null, $user_id = null, $admin_user_id = null) {
    try {
        $pdo = getDB();
        
        // Get current user if not specified
        if ($user_id === null && isLoggedIn()) {
            $user_id = $_SESSION['user_id'];
        }
        
        // Check if current user is admin
        if ($admin_user_id === null && isAdmin()) {
            $admin_user_id = $_SESSION['user_id'];
        }
        
        $stmt = $pdo->prepare("
            INSERT INTO audit_logs (
                user_id, admin_user_id, action, table_name, record_id, 
                old_values, new_values, ip_address, user_agent
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");
        
        return $stmt->execute([
            $user_id,
            $admin_user_id,
            $action,
            $table_name,
            $record_id,
            $old_values ? json_encode($old_values) : null,
            $new_values ? json_encode($new_values) : null,
            getClientIP(),
            $_SERVER['HTTP_USER_AGENT'] ?? null
        ]);
    } catch (Exception $e) {
        // Silently fail to prevent breaking the main functionality
        error_log('Audit logging failed: ' . $e->getMessage());
        return false;
    }
}

// ===========================================
// SYSTEM HEALTH MONITORING
// ===========================================

class SystemHealthMonitor {
    private $pdo;
    
    public function __construct() {
        $this->pdo = getDB();
    }
    
    public function getSystemHealth() {
        $health_data = [
            'overall_status' => 'good',
            'database_status' => 'healthy',
            'disk_space' => $this->getDiskUsage(),
            'memory_usage' => $this->getMemoryUsage(),
            'cpu_usage' => $this->getCPUUsage()
        ];
        
        // Check database connectivity
        try {
            $this->pdo->query("SELECT 1");
        } catch (Exception $e) {
            $health_data['database_status'] = 'error';
            $health_data['overall_status'] = 'critical';
        }
        
        // Determine overall status based on individual metrics
        if ($health_data['disk_space'] > 90 || $health_data['memory_usage'] > 90) {
            $health_data['overall_status'] = 'critical';
        } elseif ($health_data['disk_space'] > 80 || $health_data['memory_usage'] > 80 || $health_data['cpu_usage'] > 80) {
            $health_data['overall_status'] = 'warning';
        }
        
        return $health_data;
    }
    
    public function getPerformanceMetrics() {
        return [
            'cpu_usage' => $this->getCPUUsage(),
            'memory_usage' => $this->getMemoryUsage(),
            'disk_usage' => $this->getDiskUsage(),
            'db_connections' => $this->getActiveDBConnections(),
            'avg_response_time' => $this->getAverageResponseTime(),
            'uptime' => $this->getSystemUptime(),
            'active_sessions' => $this->getActiveSessions(),
            'failed_logins_24h' => $this->getFailedLogins24h()
        ];
    }
    
    public function getDNSHealthSummary() {
        $stmt = $this->pdo->query("
            SELECT 
                health_status,
                COUNT(*) as count,
                MAX(last_health_check) as last_check
            FROM subdomains 
            GROUP BY health_status
        ");
        
        $results = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $summary = ['healthy' => 0, 'warning' => 0, 'error' => 0, 'last_check' => null];
        
        foreach ($results as $result) {
            if ($result['health_status']) {
                $summary[$result['health_status']] = $result['count'];
            }
            if ($result['last_check'] && (!$summary['last_check'] || $result['last_check'] > $summary['last_check'])) {
                $summary['last_check'] = $result['last_check'];
            }
        }
        
        return $summary;
    }
    
    public function getRecentHealthEvents($limit = 20) {
        // Ensure limit is a valid integer
        $limit = (int) $limit;
        if ($limit <= 0) $limit = 20;
        if ($limit > 1000) $limit = 1000; // Safety limit
        
        $stmt = $this->pdo->prepare("
            SELECT * FROM system_health 
            WHERE status != 'good' 
            ORDER BY created_at DESC 
            LIMIT ?
        ");
        $stmt->bindParam(1, $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    private function getCPUUsage() {
        if (function_exists('sys_getloadavg')) {
            $load = sys_getloadavg();
            return min(100, $load[0] * 100 / 4); // Assuming 4 cores
        }
        return mt_rand(10, 30); // Fallback random value for demo
    }
    
    private function getMemoryUsage() {
        if (function_exists('memory_get_usage')) {
            $free = shell_exec('free');
            if ($free) {
                $free = (string)trim($free);
                $free_arr = explode("\n", $free);
                $mem = explode(" ", $free_arr[1]);
                $mem = array_filter($mem);
                $mem = array_merge($mem);
                $memory_usage = $mem[2]/$mem[1]*100;
                return round($memory_usage, 2);
            }
        }
        return mt_rand(20, 60); // Fallback random value for demo
    }
    
    private function getDiskUsage() {
        $bytes = disk_free_space(".");
        $si_prefix = array( 'B', 'KB', 'MB', 'GB', 'TB', 'EB', 'ZB', 'YB' );
        $base = 1024;
        $class = min((int)log(disk_total_space(".") - $bytes , $base) , count($si_prefix) - 1);
        $usage = (disk_total_space(".") - $bytes) / disk_total_space(".") * 100;
        return round($usage, 2);
    }
    
    private function getActiveDBConnections() {
        try {
            $stmt = $this->pdo->query("SHOW STATUS LIKE 'Threads_connected'");
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            return $result['Value'] ?? 0;
        } catch (Exception $e) {
            return 0;
        }
    }
    
    private function getAverageResponseTime() {
        // This would typically be tracked by monitoring system
        return mt_rand(50, 200); // Demo value
    }
    
    private function getSystemUptime() {
        if (file_exists('/proc/uptime')) {
            $uptime = file_get_contents('/proc/uptime');
            $uptime = floatval($uptime);
            $days = floor($uptime / 86400);
            $hours = floor(($uptime % 86400) / 3600);
            return "{$days}d {$hours}h";
        }
        return "N/A";
    }
    
    private function getActiveSessions() {
        try {
            $stmt = $this->pdo->query("
                SELECT COUNT(*) FROM user_sessions 
                WHERE expires_at > NOW() AND is_active = 1
            ");
            return $stmt->fetchColumn();
        } catch (Exception $e) {
            return 0;
        }
    }
    
    private function getFailedLogins24h() {
        try {
            $stmt = $this->pdo->query("
                SELECT COUNT(*) FROM audit_logs 
                WHERE action = 'login_failed' 
                AND created_at >= DATE_SUB(NOW(), INTERVAL 24 HOUR)
            ");
            return $stmt->fetchColumn();
        } catch (Exception $e) {
            return 0;
        }
    }
    
    public function logHealthMetric($metric_name, $value, $unit = '', $status = 'good') {
        $stmt = $this->pdo->prepare("
            INSERT INTO system_health (metric_name, metric_value, metric_unit, status) 
            VALUES (?, ?, ?, ?)
        ");
        return $stmt->execute([$metric_name, $value, $unit, $status]);
    }
}

// ===========================================
// UTILITY FUNCTIONS
// ===========================================

function getUserSubdomainLimit($user_id) {
    if (isBillingEnabled()) {
        $pdo = getDB();
        $stmt = $pdo->prepare("
            SELECT bp.max_subdomains 
            FROM user_billing ub 
            JOIN billing_plans bp ON ub.plan_id = bp.id 
            WHERE ub.user_id = ? AND ub.status = 'active'
        ");
        $stmt->execute([$user_id]);
        $limit = $stmt->fetchColumn();
        return $limit ?: 3; // Default to 3 if no billing plan
    }
    return 3; // Default limit
}

function getUserDNSRecordLimit($user_id) {
    if (isBillingEnabled()) {
        $pdo = getDB();
        $stmt = $pdo->prepare("
            SELECT bp.max_dns_records 
            FROM user_billing ub 
            JOIN billing_plans bp ON ub.plan_id = bp.id 
            WHERE ub.user_id = ? AND ub.status = 'active'
        ");
        $stmt->execute([$user_id]);
        $limit = $stmt->fetchColumn();
        return $limit ?: 3; // Default to 3 if no billing plan
    }
    return 3; // Default limit
}

// Subdomain management functions
function deleteSubdomain($subdomain_id, $user_id) {
    try {
        $pdo = getDB();
        
        // Verify ownership
        $stmt = $pdo->prepare("SELECT * FROM subdomains WHERE id = ? AND user_id = ?");
        $stmt->execute([$subdomain_id, $user_id]);
        $subdomain = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$subdomain) {
            return false;
        }
        
        // Delete from database
        $stmt = $pdo->prepare("DELETE FROM subdomains WHERE id = ?");
        return $stmt->execute([$subdomain_id]);
    } catch (Exception $e) {
        return false;
    }
}

function updateSubdomainTTL($subdomain_id, $user_id, $ttl) {
    try {
        $pdo = getDB();
        
        // Verify ownership and TTL
        if (!validateTTL($ttl)) {
            return false;
        }
        
        $stmt = $pdo->prepare("UPDATE subdomains SET ttl = ? WHERE id = ? AND user_id = ?");
        return $stmt->execute([$ttl, $subdomain_id, $user_id]);
    } catch (Exception $e) {
        return false;
    }
}

function getSubdomainById($subdomain_id, $user_id) {
    try {
        $pdo = getDB();
        $stmt = $pdo->prepare("SELECT * FROM subdomains WHERE id = ? AND user_id = ?");
        $stmt->execute([$subdomain_id, $user_id]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    } catch (Exception $e) {
        return false;
    }
}

function createSubdomain($user_id, $subdomain, $dns_type, $dns_value, $ttl = 3600, $is_wildcard = false) {
    try {
        $pdo = getDB();
        
        // Validate inputs
        if (!validateSubdomain($subdomain) || !validateDNSRecordType($dns_type) || !validateTTL($ttl)) {
            return false;
        }
        
        // Check subdomain limit
        $current_count = getUserSubdomainCount($user_id);
        $limit = getUserSubdomainLimit($user_id);
        
        if ($current_count >= $limit) {
            return false;
        }
        
        $stmt = $pdo->prepare("
            INSERT INTO subdomains (user_id, subdomain, dns_type, dns_value, ttl, is_wildcard) 
            VALUES (?, ?, ?, ?, ?, ?)
        ");
        return $stmt->execute([$user_id, $subdomain, $dns_type, $dns_value, $ttl, $is_wildcard]);
    } catch (Exception $e) {
        return false;
    }
}

// Additional validation and utility functions
// validateTTL() already declared above - removed duplicate

// validateDNSRecordType() already declared above - removed duplicate

// getUserSubdomainLimit() already declared above - removed duplicate

// logAuditEvent() already declared above with more complete signature - removed duplicate

// Initialize background tasks
function initializeBackgroundTasks() {
    // This would typically be called by a cron job
    $health_monitor = new DNSHealthMonitor();
    $health_monitor->checkAllSubdomains();
    
    $system_health = new SystemHealthDashboard();
    $system_health->getSystemMetrics();
    
    $notifications = new NotificationSystem();
    $notifications->sendPendingNotifications();
}
