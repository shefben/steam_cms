<?php
/**
 * DNS Provider management backed by Hurricane Electric and Porkbun clients.
 */

require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/HurricaneElectricDNS.php';
require_once __DIR__ . '/porkbunSdk.php';

/**
 * Adapter that normalizes DNS operations across supported providers.
 */
class DNSProviderAdapter
{
    private string $provider;
    private array $credentials;
    private string $domain;
    private ?int $domainId;
    private $client = null;
    private ?string $zoneId = null;
    private ?array $recordCache = null;

    public function __construct(string $provider, array $credentials, string $domain, ?int $domainId = null)
    {
        $this->provider = strtolower(trim($provider));
        $this->credentials = $credentials;
        $this->domain = rtrim(strtolower(trim($domain)), '.');
        $this->domainId = $domainId;

        if ($this->provider === 'hurricane_electric') {
            if (empty($this->credentials['username']) || empty($this->credentials['password'])) {
                throw new InvalidArgumentException('Hurricane Electric provider requires username and password credentials.');
            }
        } elseif ($this->provider === 'porkbun') {
            if (empty($this->credentials['api_key']) || empty($this->credentials['secret_key'])) {
                throw new InvalidArgumentException('Porkbun provider requires api_key and secret_key credentials.');
            }
        } else {
            throw new InvalidArgumentException('Unsupported DNS provider: ' . $this->provider);
        }
    }

    public function getProvider(): string
    {
        return $this->provider;
    }

    public function getDomain(): string
    {
        return $this->domain;
    }

    public function getDomainId(): ?int
    {
        return $this->domainId;
    }

    public function testConnection(): array
    {
        $request = ['domain' => $this->domain, 'provider' => $this->provider];
        $status = null;
        $start = microtime(true);

        try {
            $zoneId = $this->ensureZoneId();
            $this->clearCache();
            $count = count($this->fetchRecords());
            $duration = (microtime(true) - $start) * 1000;
            $response = ['zone_id' => $zoneId, 'record_count' => $count];

            $this->logOperation('test', $request, $response, 'success', null, $duration);

            return [
                'success' => true,
                'message' => 'Connection successful',
                'details' => $response,
            ];
        } catch (Throwable $e) {
            $duration = (microtime(true) - $start) * 1000;
            $this->logOperation('test', $request, ['status' => $status], 'error', $e->getMessage(), $duration);

            return [
                'success' => false,
                'message' => $e->getMessage(),
                'details' => ['exception' => get_class($e)],
            ];
        }
    }

    public function isHostnameAvailable(string $subdomain, bool $isWildcard = false): bool
    {
        $this->clearCache();
        $fqdn = $this->buildFqdn($subdomain, $isWildcard);
        $target = $this->normalizeFqdn($fqdn);

        foreach ($this->fetchRecords() as $record) {
            if ($this->normalizeFqdn($record['fqdn'] ?? '') === $target) {
                return false;
            }
        }

        return true;
    }

    public function createRecord(string $subdomain, string $type, string $value, int $ttl = 3600, bool $isWildcard = false): array
    {
        $request = [
            'domain' => $this->domain,
            'subdomain' => $subdomain,
            'type' => strtoupper($type),
            'content' => $value,
            'ttl' => $ttl,
            'wildcard' => $isWildcard,
        ];
        $status = null;
        $start = microtime(true);

        try {
            $zoneId = $this->ensureZoneId();
            $fqdn = $this->buildFqdn($subdomain, $isWildcard);
            $normalizedTtl = $this->normalizeTtl($ttl);

            $status = (string) $this->getClient()->addRecord(
                $zoneId,
                strtoupper($type),
                $fqdn,
                $value,
                $normalizedTtl
            );

            $duration = (microtime(true) - $start) * 1000;
            $this->clearCache();
            $record = $this->findRecord($fqdn, $type, $value);

            if (!$this->isStatusSuccess($status) || !$record) {
                throw new RuntimeException('Provider did not confirm record creation.');
            }

            $response = [
                'status' => $status,
                'record_id' => (string) ($record['id'] ?? ''),
            ];
            $this->logOperation('create', $request, $response, 'success', null, $duration);

            return [
                'success' => true,
                'record_id' => (string) ($record['id'] ?? ''),
                'status' => $status,
                'fqdn' => $fqdn,
            ];
        } catch (Throwable $e) {
            $duration = (microtime(true) - $start) * 1000;
            $this->logOperation('create', $request, ['status' => $status], 'error', $e->getMessage(), $duration);

            return [
                'success' => false,
                'status' => $status,
                'error' => $e->getMessage(),
            ];
        }
    }

    public function updateRecord(?string $recordId, string $subdomain, string $type, string $value, int $ttl = 3600, bool $isWildcard = false): array
    {
        $request = [
            'domain' => $this->domain,
            'record_id' => $recordId,
            'subdomain' => $subdomain,
            'type' => strtoupper($type),
            'content' => $value,
            'ttl' => $ttl,
            'wildcard' => $isWildcard,
        ];
        $status = null;
        $start = microtime(true);

        try {
            $zoneId = $this->ensureZoneId();
            $fqdn = $this->buildFqdn($subdomain, $isWildcard);
            $normalizedTtl = $this->normalizeTtl($ttl);

            if (!$recordId) {
                $existing = $this->findRecord($fqdn, $type);
                $recordId = $existing['id'] ?? null;
            }

            if (!$recordId) {
                throw new RuntimeException('DNS record could not be located for update.');
            }

            $status = (string) $this->getClient()->updateRecord(
                $zoneId,
                (string) $recordId,
                strtoupper($type),
                $fqdn,
                $value,
                $normalizedTtl
            );

            $duration = (microtime(true) - $start) * 1000;
            $this->clearCache();
            $updated = $this->findRecord($fqdn, $type, $value);

            if (!$this->isStatusSuccess($status) || !$updated) {
                throw new RuntimeException('Provider did not confirm record update.');
            }

            $response = [
                'status' => $status,
                'record_id' => (string) $recordId,
            ];
            $this->logOperation('update', $request, $response, 'success', null, $duration);

            return [
                'success' => true,
                'record_id' => (string) $recordId,
                'status' => $status,
                'fqdn' => $fqdn,
            ];
        } catch (Throwable $e) {
            $duration = (microtime(true) - $start) * 1000;
            $this->logOperation('update', $request, ['status' => $status], 'error', $e->getMessage(), $duration);

            return [
                'success' => false,
                'status' => $status,
                'error' => $e->getMessage(),
            ];
        }
    }

    public function deleteRecord(?string $recordId, ?string $fqdn = null, ?string $type = null): array
    {
        $request = [
            'domain' => $this->domain,
            'record_id' => $recordId,
            'fqdn' => $fqdn,
            'type' => $type ? strtoupper($type) : null,
        ];
        $status = null;
        $start = microtime(true);

        try {
            if (!$recordId) {
                if ($fqdn === null) {
                    throw new RuntimeException('Record identifier or hostname required for deletion.');
                }
                $candidate = $this->findRecord($fqdn, $type);
                $recordId = $candidate['id'] ?? null;
            }

            if (!$recordId) {
                throw new RuntimeException('DNS record could not be located for deletion.');
            }

            $client = $this->getClient();
            if (method_exists($client, 'delRecord')) {
                $status = (string) $client->delRecord($this->domain, (string) $recordId);
            } else {
                $status = (string) $client->deleteRecordRoot($this->ensureZoneId(), (string) $recordId);
            }

            $duration = (microtime(true) - $start) * 1000;
            $this->clearCache();

            $verificationFqdn = $fqdn;
            if ($verificationFqdn === null) {
                $record = $this->getRecordById((string) $recordId);
                $verificationFqdn = $record['fqdn'] ?? null;
                $type = $record['type'] ?? $type;
            }

            $stillExists = $verificationFqdn ? $this->findRecord($verificationFqdn, $type) : null;

            if (!$this->isStatusSuccess($status) || $stillExists) {
                throw new RuntimeException('Provider did not confirm record deletion.');
            }

            $response = ['status' => $status, 'record_id' => (string) $recordId];
            $this->logOperation('delete', $request, $response, 'success', null, $duration);

            return [
                'success' => true,
                'record_id' => (string) $recordId,
                'status' => $status,
            ];
        } catch (Throwable $e) {
            $duration = (microtime(true) - $start) * 1000;
            $this->logOperation('delete', $request, ['status' => $status], 'error', $e->getMessage(), $duration);

            return [
                'success' => false,
                'status' => $status,
                'error' => $e->getMessage(),
            ];
        }
    }

    public function listRecords(): array
    {
        return $this->fetchRecords();
    }

    private function getClient()
    {
        if ($this->client !== null) {
            return $this->client;
        }

        if ($this->provider === 'hurricane_electric') {
            $cookieFile = tempnam(sys_get_temp_dir(), 'he_dns_');
            if ($cookieFile === false) {
                $cookieFile = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'he_dns_' . uniqid('', true);
            }
            $this->client = new HeDnsClient(
                $this->credentials['username'],
                $this->credentials['password'],
                $cookieFile
            );
        } elseif ($this->provider === 'porkbun') {
            $this->client = new PorkBunClient(
                $this->credentials['api_key'],
                $this->credentials['secret_key']
            );
        }

        return $this->client;
    }

    private function ensureZoneId(): string
    {
        if ($this->zoneId !== null) {
            return $this->zoneId;
        }

        $zoneId = $this->getClient()->getZoneIdByDomain($this->domain);
        if (!$zoneId) {
            throw new RuntimeException('Unable to resolve DNS zone for ' . $this->domain);
        }

        $this->zoneId = (string) $zoneId;
        return $this->zoneId;
    }

    private function clearCache(): void
    {
        $this->recordCache = null;
    }

    private function fetchRecords(): array
    {
        if ($this->recordCache !== null) {
            return $this->recordCache;
        }

        $zoneId = $this->ensureZoneId();
        $start = microtime(true);
        $records = $this->getClient()->listRecords($zoneId);
        $duration = (microtime(true) - $start) * 1000;

        if (!is_array($records)) {
            $records = [];
        }

        $normalized = [];
        foreach ($records as $record) {
            if (is_array($record)) {
                $normalized[] = $record;
            }
        }

        $this->recordCache = $normalized;
        $this->logOperation('list', ['domain' => $this->domain], ['count' => count($normalized)], 'success', null, $duration);

        return $this->recordCache;
    }

    private function findRecord(string $fqdn, ?string $type = null, ?string $value = null): ?array
    {
        $targetFqdn = $this->normalizeFqdn($fqdn);
        $targetType = $type ? strtoupper($type) : null;

        foreach ($this->fetchRecords() as $record) {
            $recordFqdn = $this->normalizeFqdn($record['fqdn'] ?? ($record['name'] ?? ''));
            if ($recordFqdn !== $targetFqdn) {
                continue;
            }

            if ($targetType && strtoupper($record['type'] ?? '') !== $targetType) {
                continue;
            }

            if ($value !== null && (string) ($record['content'] ?? '') !== (string) $value) {
                continue;
            }

            return $record;
        }

        return null;
    }

    private function getRecordById(string $recordId): ?array
    {
        foreach ($this->fetchRecords() as $record) {
            if ((string) ($record['id'] ?? '') === (string) $recordId) {
                return $record;
            }
        }

        return null;
    }

    private function buildFqdn(string $subdomain, bool $isWildcard = false): string
    {
        $host = trim($subdomain);
        if ($isWildcard && strpos($host, '*') !== 0) {
            $host = $host === '' ? '*' : ('*.' . ltrim($host, '*.'));
        }

        $normalizedDomain = $this->normalizeFqdn($this->domain);
        $normalizedHost = $this->normalizeFqdn($host);

        if ($host === '' || $host === '@') {
            return $this->domain;
        }

        if ($normalizedHost === $normalizedDomain) {
            return $this->domain;
        }

        if ($this->endsWith($normalizedHost, '.' . $normalizedDomain)) {
            return rtrim($host, '.');
        }

        if ($host[0] === '*' && $this->endsWith(substr($normalizedHost, 2), '.' . $normalizedDomain)) {
            return rtrim($host, '.');
        }

        return rtrim($host, '.') . '.' . $this->domain;
    }

    private function normalizeTtl(int $ttl): int
    {
        $ttl = max($ttl, 60);
        if ($this->provider === 'porkbun') {
            $ttl = max($ttl, 600);
        } else {
            $ttl = max($ttl, 300);
        }
        return $ttl;
    }

    private function isStatusSuccess(?string $status): bool
    {
        if ($status === null || $status === '') {
            return true;
        }

        $normalized = strtolower($status);
        return strpos($normalized, 'error') === false &&
            strpos($normalized, 'fail') === false &&
            strpos($normalized, 'invalid') === false;
    }

    private function normalizeFqdn(string $value): string
    {
        return rtrim(strtolower(trim($value)), '.');
    }

    private function endsWith(string $haystack, string $needle): bool
    {
        $length = strlen($needle);
        if ($length === 0) {
            return true;
        }
        return substr($haystack, -$length) === $needle;
    }

    private function logOperation(string $operation, array $request, array $response, string $status, ?string $error = null, float $processingTime = 0.0): void
    {
        if (defined('INSTALLER_MODE') && INSTALLER_MODE) {
            return;
        }

        try {
            $pdo = getDB();
            if (!$pdo instanceof PDO) {
                return;
            }

            $stmt = $pdo->prepare(
                'INSERT INTO dns_sync_logs (domain_id, operation, provider_request, provider_response, status, error_message, processing_time)
                 VALUES (?, ?, ?, ?, ?, ?, ?)'
            );

            $stmt->execute([
                $this->domainId,
                $operation,
                json_encode($request),
                json_encode($response),
                $status,
                $error,
                $processingTime,
            ]);
        } catch (Throwable $e) {
            error_log('Failed to log DNS operation: ' . $e->getMessage());
        }
    }
}

/**
 * Backwards-compatible factory for legacy callers expecting DNSProviderFactory.
 */
class DNSProviderFactory
{
    /**
     * Create an adapter using either a raw provider tuple or a domain config array.
     */
    public static function create($providerOrConfig, $credentials = [], $domainName = '', $domainId = null): DNSProviderAdapter
    {
        if (is_array($providerOrConfig) && array_key_exists('dns_provider', $providerOrConfig)) {
            $config = normalizeDomainConfig($providerOrConfig);
        } else {
            $config = normalizeDomainConfig([
                'id' => $domainId,
                'domain_name' => $domainName,
                'dns_provider' => is_string($providerOrConfig) ? $providerOrConfig : '',
                'provider_credentials' => $credentials,
                'is_active' => 1,
            ]);
        }

        return createDnsProviderAdapter($config);
    }
}

/**
 * Normalize domain configuration rows from the database or config fallback.
 */
function normalizeDomainConfig(array $domain): array
{
    $domain['domain_name'] = isset($domain['domain_name'])
        ? rtrim(trim((string) $domain['domain_name']), '.')
        : '';

    $domain['dns_provider'] = strtolower($domain['dns_provider'] ?? 'hurricane_electric');

    $credentials = $domain['provider_credentials'] ?? [];
    if (is_string($credentials) && $credentials !== '') {
        $decoded = json_decode($credentials, true);
        $credentials = is_array($decoded) ? $decoded : [];
    }
    if (!is_array($credentials)) {
        $credentials = [];
    }
    $domain['provider_credentials'] = $credentials;

    if (array_key_exists('id', $domain) && $domain['id'] !== null) {
        $domain['id'] = (int) $domain['id'];
    } else {
        $domain['id'] = $domain['id'] ?? null;
    }

    return $domain;
}

function fetchDomainConfigById(?int $domainId, bool $onlyActive = true): ?array
{
    if ($domainId === null) {
        return null;
    }

    $pdo = getDB();
    $sql = 'SELECT * FROM available_domains WHERE id = ?';
    if ($onlyActive) {
        $sql .= ' AND is_active = 1';
    }
    $sql .= ' LIMIT 1';

    $stmt = $pdo->prepare($sql);
    $stmt->execute([$domainId]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);

    return $row ? normalizeDomainConfig($row) : null;
}

function fetchDomainConfigByName(string $domainName, bool $onlyActive = true): ?array
{
    $pdo = getDB();
    $sql = 'SELECT * FROM available_domains WHERE LOWER(domain_name) = LOWER(?)';
    if ($onlyActive) {
        $sql .= ' AND is_active = 1';
    }
    $sql .= ' LIMIT 1';

    $stmt = $pdo->prepare($sql);
    $stmt->execute([$domainName]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);

    return $row ? normalizeDomainConfig($row) : null;
}

function fetchFirstActiveDomainConfig(): ?array
{
    $pdo = getDB();
    $stmt = $pdo->query('SELECT * FROM available_domains WHERE is_active = 1 ORDER BY domain_name LIMIT 1');
    $row = $stmt->fetch(PDO::FETCH_ASSOC);

    return $row ? normalizeDomainConfig($row) : null;
}

function getConfigFallbackDomain(): ?array
{
    if (!defined('DOMAIN') || trim((string) DOMAIN) === '') {
        return null;
    }

    $domain = [
        'id' => null,
        'domain_name' => rtrim(trim((string) DOMAIN), '.'),
        'dns_provider' => 'hurricane_electric',
        'provider_credentials' => [],
        'is_active' => 1,
    ];

    if (defined('HE_USERNAME') && HE_USERNAME !== '' && defined('HE_PASSWORD') && HE_PASSWORD !== '') {
        $domain['provider_credentials'] = [
            'username' => HE_USERNAME,
            'password' => HE_PASSWORD,
        ];
    }

    return normalizeDomainConfig($domain);
}

function resolveDomainConfig(?int $domainId = null, ?string $domainName = null): array
{
    if ($domainId !== null) {
        $domain = fetchDomainConfigById($domainId);
        if ($domain === null) {
            throw new Exception('Domain not found or inactive (ID: ' . $domainId . ')');
        }
        return $domain;
    }

    if ($domainName !== null) {
        $domain = fetchDomainConfigByName($domainName);
        if ($domain !== null) {
            return $domain;
        }
        $fallback = getConfigFallbackDomain();
        if ($fallback !== null && strcasecmp($fallback['domain_name'], rtrim($domainName, '.')) === 0) {
            return $fallback;
        }
    }

    $domain = fetchFirstActiveDomainConfig();
    if ($domain !== null) {
        return $domain;
    }

    $fallback = getConfigFallbackDomain();
    if ($fallback !== null) {
        return $fallback;
    }

    throw new Exception('No DNS domains are configured. Please add a root domain in the admin panel.');
}

function createDnsProviderAdapter(array $domainConfig): DNSProviderAdapter
{
    return new DNSProviderAdapter(
        $domainConfig['dns_provider'] ?? 'hurricane_electric',
        $domainConfig['provider_credentials'] ?? [],
        $domainConfig['domain_name'] ?? '',
        $domainConfig['id'] ?? null
    );
}

function getDnsAdapterForDomainId(?int $domainId): DNSProviderAdapter
{
    $config = resolveDomainConfig($domainId);
    return createDnsProviderAdapter($config);
}

function getDnsAdapterForSubdomain(array $subdomain): DNSProviderAdapter
{
    $domainId = isset($subdomain['domain_id']) && $subdomain['domain_id'] !== null
        ? (int) $subdomain['domain_id']
        : null;
    $domainName = $subdomain['domain_name'] ?? null;
    $config = resolveDomainConfig($domainId, $domainName);

    return createDnsProviderAdapter($config);
}

function getDnsDomainConfigById(?int $domainId): ?array
{
    return fetchDomainConfigById($domainId);
}

function getDnsDomainConfigByName(string $domainName): ?array
{
    return fetchDomainConfigByName($domainName);
}

function getDNSProviderTemplates()
{
    $pdo = getDB();
    $stmt = $pdo->prepare('SELECT * FROM dns_provider_templates WHERE is_active = 1 ORDER BY display_name');
    $stmt->execute();
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function testDNSProviderCredentials($provider, $credentials, $domain)
{
    $normalizedProvider = is_string($provider) ? strtolower(trim($provider)) : '';
    $normalizedDomain = is_string($domain) ? trim($domain) : '';
    $details = [
        'provider' => $normalizedProvider ?: (is_string($provider) ? $provider : ''),
        'domain' => $normalizedDomain ?: (is_string($domain) ? $domain : ''),
    ];

    if ($normalizedProvider === '') {
        return [
            'success' => false,
            'message' => 'Provider name is required',
            'details' => $details,
        ];
    }

    if ($normalizedDomain === '') {
        return [
            'success' => false,
            'message' => 'Domain name is required',
            'details' => $details,
        ];
    }

    if (!filter_var($normalizedDomain, FILTER_VALIDATE_DOMAIN, FILTER_FLAG_HOSTNAME)) {
        return [
            'success' => false,
            'message' => 'Domain name is invalid',
            'details' => $details,
        ];
    }

    if (!is_array($credentials) || empty($credentials)) {
        return [
            'success' => false,
            'message' => 'Valid credentials array is required',
            'details' => $details,
        ];
    }

    try {
        $domainConfig = normalizeDomainConfig([
            'id' => null,
            'domain_name' => $normalizedDomain,
            'dns_provider' => $normalizedProvider,
            'provider_credentials' => $credentials,
            'is_active' => 1,
        ]);

        $adapter = createDnsProviderAdapter($domainConfig);
        $result = $adapter->testConnection();

        $resultDetails = $result['details'] ?? [];
        if (!is_array($resultDetails)) {
            $resultDetails = [];
        }
        $resultDetails['provider'] = $normalizedProvider;
        $resultDetails['domain'] = $normalizedDomain;

        return [
            'success' => (bool) ($result['success'] ?? false),
            'message' => $result['message'] ?? (($result['success'] ?? false) ? 'Connection successful' : 'Connection failed'),
            'details' => $resultDetails,
        ];
    } catch (Throwable $e) {
        $details['exception'] = get_class($e);
        return [
            'success' => false,
            'message' => $e->getMessage(),
            'details' => $details,
        ];
    }
}

