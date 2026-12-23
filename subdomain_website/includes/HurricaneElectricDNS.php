<?php
declare(strict_types=1);

/**
 * HeDnsClient
 *
 * Minimal PHP client for Hurricane Electric Free DNS (dns.he.net) using
 * the same endpoints and form parameters as the Posh-ACME HurricaneElectric plugin
 * and mirroring deletion behavior from pyHurricaneDNS (index.cgi flow).
 *
 * Features:
 * - Login session (cookie) to dns.he.net
 * - List zones and list records for a zone
 * - Add, update, delete records (by ID), including bulk delete with filters
 * - Filter records by type
 * - Dynamic DNS updates for A/AAAA/TXT via https://dyn.dns.he.net/nic/update
 *
 * Notes:
 * - HE has no official CRUD API for Free DNS; this mirrors the web workflow.
 * - Endpoints/params are aligned with public scripts:
 *   * Login/Posts: https://dns.he.net/
 *   * Zone edit page: https://dns.he.net/?hosted_dns_zoneid=<ZONEID>&menu=edit_zone&hosted_dns_editzone
 *   * Delete via index.cgi (pyHurricaneDNS): POST hosted_dns_delrecord=1 etc. to https://dns.he.net/index.cgi
 *   * Dyn updates: https://dyn.dns.he.net/nic/update?hostname=...&password=...&myip=... or &txt=...
 */
final class HeDnsClient
{
    private const ROOT = 'https://dns.he.net/';
    private string $username;
    private string $password;
    /** @var resource|\CurlHandle|null */
    private $ch;
    private string $cookieFile;
    private bool $loggedIn = false;
    private int $timeout = 30;

    public function __construct(string $username, string $password, ?string $cookieFile = null)
    {
        $this->username = $username;
        $this->password = $password;
        $this->cookieFile = $cookieFile ?: sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'he_dns_' . bin2hex(random_bytes(10)) . '.cookie';

        $this->ch = curl_init();
        if ($this->ch === false) {
            throw new \RuntimeException('Failed to init cURL');
        }
        curl_setopt_array($this->ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_MAXREDIRS      => 5,
            CURLOPT_CONNECTTIMEOUT => $this->timeout,
            CURLOPT_TIMEOUT        => $this->timeout,
            CURLOPT_USERAGENT      => 'HE-PHP/1.1 (+https://dns.he.net/)',
            CURLOPT_COOKIEFILE     => $this->cookieFile,
            CURLOPT_COOKIEJAR      => $this->cookieFile,
            CURLOPT_HTTPHEADER     => ['Accept: text/html,application/xhtml+xml,application/xml;q=0.9,*/*;q=0.8'],
        ]);
    }

    public function __destruct()
    {
        if (is_resource($this->ch)) {
            curl_close($this->ch);
        } elseif ($this->ch instanceof \CurlHandle) {
            curl_close($this->ch);
        }
        // leave cookie file behind only if caller passed custom path
        if (is_file($this->cookieFile) && strpos($this->cookieFile, sys_get_temp_dir()) === 0) {
            @unlink($this->cookieFile);
        }
    }

    /**
     * Ensure we have an authenticated session.
     */
    private function ensureLogin(): void
    {
        if ($this->loggedIn) {
            return;
        }
        // initial GET to set session cookie
        $this->request('GET', self::ROOT);

        // POST login with email/pass
        $post = http_build_query([
            'email' => $this->username,
            'pass'  => $this->password,
        ], '', '&');

        $html = $this->request('POST', self::ROOT, $post);

        // crude check
        if (stripos($html, 'Incorrect') !== false) {
            throw new \RuntimeException('Invalid he.net login credentials.');
        }
        $this->loggedIn = true;
    }

    /**
     * List zones for the account: [ [domain, id], ... ]
     */
    public function listZones(): array
    {
        $this->ensureLogin();
        $html = $this->request('GET', self::ROOT);

        // Example snippet:
        // <input type="button" alt="delete" onclick="delete_dom(this);" name="example.com" value="123456789">
        $re = '/onclick="delete_dom\\(this\\);"\\s+name="(?<domain>[-_.a-z0-9]+)"\\s+value="(?<id>\\d+)"/i';
        preg_match_all($re, $html, $m, PREG_SET_ORDER);
        if (!$m) {
            throw new \RuntimeException('Unable to find any domains (markup may have changed).');
        }

        $zones = [];
        foreach ($m as $row) {
            $zones[] = [
                'domain' => $row['domain'],
                'id'     => $row['id'],
            ];
        }
        return $zones;
    }

    /**
     * Convenience: get zone ID by exact domain.
     */
    public function getZoneIdByDomain(string $domain): ?string
    {
        foreach ($this->listZones() as $z) {
            if (strcasecmp($z['domain'], $domain) === 0) {
                return $z['id'];
            }
        }
        return null;
    }

    /**
     * Pull and parse all records from a zone’s Edit page.
     *
     * Returns array of records with best-effort details:
     * [
     *   [
     *     'id'      => '123456789',
     *     'fqdn'    => 'www.example.com',
     *     'type'    => 'A' | 'AAAA' | 'CNAME' | 'TXT' | ...,
     *     'content' => '1.2.3.4' (or TXT string, etc),
     *     'ttl'     => 300|null,
     *     'priority'=> 10|null
     *   ],
     *   ...
     * ]
     */
    public function listRecords(string $zoneId): array
    {
        $this->ensureLogin();
        $url = self::ROOT . '?hosted_dns_zoneid=' . rawurlencode($zoneId) . '&menu=edit_zone&hosted_dns_editzone';
        $html = $this->request('GET', $url);

        $lines = preg_split('/\\r?\\n/', $html);
        if (!$lines) {
            return [];
        }

        $records = [];
        for ($i = 0; $i < count($lines); $i++) {
            if (preg_match('/rrlabel\\s+([A-Z0-9]+)/', $lines[$i], $mt)) {
                $type = $mt[1];

                $content = null;
                if (isset($lines[$i+1]) && preg_match('/data="&quot;(?<val>[^&]+)&quot;/', $lines[$i+1], $mv)) {
                    $content = html_entity_decode($mv['val'], ENT_QUOTES | ENT_HTML5);
                }

                $id = null;
                $fqdn = null;
                if (isset($lines[$i+2]) && preg_match("/deleteRecord\\('(?<id>\\d+)','(?<fqdn>[-_.a-z0-9]+)'/i", $lines[$i+2], $mn)) {
                    $id = $mn['id'];
                    $fqdn = $mn['fqdn'];
                }

                $ttl = null;
                $priority = null;
                for ($j = $i; $j <= $i + 6 && $j < count($lines); $j++) {
                    if ($ttl === null && preg_match('/name="TTL"[^>]*value="(\\d+)"/i', $lines[$j], $mtl)) {
                        $ttl = (int)$mtl[1];
                    }
                    if ($priority === null && preg_match('/name="Priority"[^>]*value="(\\d+)"/i', $lines[$j], $mpr)) {
                        $priority = (int)$mpr[1];
                    }
                }

                if ($id && $fqdn) {
                    $records[] = [
                        'id'       => $id,
                        'fqdn'     => $fqdn,
                        'type'     => $type,
                        'content'  => $content,
                        'ttl'      => $ttl,
                        'priority' => $priority,
                    ];
                }
                $i += 2;
            }
        }
        return $records;
    }

    /**
     * Filter records by type (case-insensitive).
     */
    public function findRecordsByType(string $zoneId, string $type): array
    {
        $type = strtoupper($type);
        return array_values(array_filter($this->listRecords($zoneId), function ($r) use ($type) {
            return strtoupper($r['type'] ?? '') === $type;
        }));
    }

    /**
     * Add a record.
     * $name may be FQDN. $priority for MX/SRV, and use $extras for type-specific fields:
     * e.g. SRV: ['Weight'=>10,'Port'=>5222], CAA: ['Flag'=>0,'Tag'=>'issue','Value'=>'letsencrypt.org']
     */
    public function addRecord(string $zoneId, string $type, string $name, string $content, int $ttl = 300, ?int $priority = null, ?array $extras = null): string
    {
        $this->ensureLogin();

        $base = [
            'account'               => '',
            'menu'                  => 'edit_zone',
            'Type'                  => strtoupper($type),
            'hosted_dns_zoneid'     => $zoneId,
            'hosted_dns_recordid'   => '',
            'hosted_dns_editzone'   => 1,
            'Priority'              => $priority ?? '',
            'Name'                  => $name,
            'Content'               => $content,
            'TTL'                   => $ttl,
            'hosted_dns_editrecord' => 'Submit',
        ];
        $body = $this->mergeExtras($base, $extras);

        $html = $this->request('POST', self::ROOT, http_build_query($body, '', '&'));
        $status = $this->extractStatus($html);
        return $status ?? 'OK';
    }

    /**
     * Edit/update a record by ID. Supports $extras for type-specific fields like SRV/CAA.
     */
    public function updateRecord(string $zoneId, string $recordId, string $type, string $name, string $content, int $ttl = 300, ?int $priority = null, ?array $extras = null): string
    {
        $this->ensureLogin();

        $base = [
            'account'               => '',
            'menu'                  => 'edit_zone',
            'Type'                  => strtoupper($type),
            'hosted_dns_zoneid'     => $zoneId,
            'hosted_dns_recordid'   => $recordId,
            'hosted_dns_editzone'   => 1,
            'Priority'              => $priority ?? '',
            'Name'                  => $name,
            'Content'               => $content,
            'TTL'                   => $ttl,
            'hosted_dns_editrecord' => 'Submit',
        ];
        $body = $this->mergeExtras($base, $extras);

        $html = $this->request('POST', self::ROOT, http_build_query($body, '', '&'));
        $status = $this->extractStatus($html);
        return $status ?? 'OK';
    }

    /**
     * Legacy delete by ID using root POST (left for compatibility).
     */
    public function deleteRecordRoot(string $zoneId, string $recordId): string
    {
        $this->ensureLogin();

        $body = [
            'menu'                   => 'edit_zone',
            'hosted_dns_zoneid'      => $zoneId,
            'hosted_dns_recordid'    => $recordId,
            'hosted_dns_editzone'    => 1,
            'hosted_dns_delrecord'   => 1,
            'hosted_dns_delconfirm'  => 'delete',
        ];

        $html = $this->request('POST', self::ROOT, http_build_query($body, '', '&'));
        $status = $this->extractStatus($html);
        return $status ?? 'OK';
    }

    /**
     * Delete a record by ID using the index.cgi flow (pyHurricaneDNS compatible).
     */
    public function delRecord(string $domain, string $recordId): string
    {
        $zoneId = $this->getZoneIdByDomain($domain);
        if (!$zoneId) {
            throw new \RuntimeException("Zone $domain not found");
        }
        $html = $this->postIndexCgi([
            'hosted_dns_zoneid'     => $zoneId,
            'hosted_dns_recordid'   => $recordId,
            'menu'                  => 'edit_zone',
            'hosted_dns_delconfirm' => 'delete',
            'hosted_dns_editzone'   => 1,
            'hosted_dns_delrecord'  => 1,
        ]);
        return $this->extractStatus($html) ?? 'OK';
    }

    /**
     * Delete records matching criteria using the index.cgi flow.
     * Any non-null filter is applied: host (FQDN), rtype, value, mx(priority), ttl.
     */
    public function delRecords(
        string $domain,
        string $host,
        ?string $rtype = null,
        ?string $value = null,
        ?int $mx = null,
        ?int $ttl = null
    ): array {
        $zoneId = $this->getZoneIdByDomain($domain);
        if (!$zoneId) {
            throw new \RuntimeException("Zone $domain not found");
        }
        $deleted = [];
        foreach ($this->listRecords($zoneId) as $r) {
            if (strcasecmp($r['fqdn'] ?? '', $host) !== 0) continue;
            if ($rtype && strtoupper($r['type'] ?? '') !== strtoupper($rtype)) continue;
            if ($value !== null && (string)($r['content'] ?? '') != (string)$value) continue;
            if ($mx !== null && (int)($r['priority'] ?? 0) != (int)$mx) continue;
            if ($ttl !== null && (int)($r['ttl'] ?? 0) != (int)$ttl) continue;

            $status = $this->delRecord($domain, (string)$r['id']);
            $deleted[] = [
                'id'     => (string)$r['id'],
                'fqdn'   => (string)$r['fqdn'],
                'type'   => (string)$r['type'],
                'status' => $status,
            ];
        }
        return $deleted;
    }

    /**
     * Dynamic DNS update for A (IPv4). Requires per-record DDNS password.
     * If $ip is null, HE will detect the caller's IP.
     * Returns HE's raw response like 'good 203.0.113.10' or 'nochg 203.0.113.10'.
     */
    public function updateDynA(string $hostname, string $password, ?string $ip = null): string
    {
        $params = ['hostname' => $hostname, 'password' => $password];
        if ($ip !== null) $params['myip'] = $ip;
        return $this->dynUpdate($params);
    }

    /**
     * Dynamic DNS update for AAAA (IPv6). If $ip6 is null, HE will use the source address.
     */
    public function updateDynAAAA(string $hostname, string $password, ?string $ip6 = null): string
    {
        $params = ['hostname' => $hostname, 'password' => $password];
        if ($ip6 !== null) $params['myip'] = $ip6;
        return $this->dynUpdate($params);
    }

    /**
     * Dynamic DNS update for TXT using 'txt=' param.
     * The TXT record must already exist with DDNS enabled and a password set.
     */
    public function updateDynTXT(string $hostname, string $password, string $txt): string
    {
        $params = ['hostname' => $hostname, 'password' => $password, 'txt' => $txt];
        return $this->dynUpdate($params);
    }

    /**
     * Internal: call https://dyn.dns.he.net/nic/update with provided params.
     */
    private function dynUpdate(array $params): string
    {
        $url = 'https://dyn.dns.he.net/nic/update?' . http_build_query($params, '', '&', PHP_QUERY_RFC3986);
        $ch = curl_init($url);
        if ($ch === false) {
            throw new \RuntimeException('Failed to init cURL for DynDNS');
        }
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_MAXREDIRS      => 5,
            CURLOPT_CONNECTTIMEOUT => 30,
            CURLOPT_TIMEOUT        => 30,
            CURLOPT_USERAGENT      => 'HE-PHP/1.1 (+https://dns.he.net/)',
            CURLOPT_HTTPHEADER     => ['Accept: text/plain'],
        ]);
        $resp = curl_exec($ch);
        if ($resp === false) {
            $err = curl_error($ch);
            curl_close($ch);
            throw new \RuntimeException("DynDNS HTTP error: $err");
        }
        $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        if ($code >= 400) {
            throw new \RuntimeException("DynDNS HTTP $code");
        }
        return trim($resp);
    }

    /**
     * Helper: merge type-specific extras (SRV/CAA/etc) into POST body.
     */
    private function mergeExtras(array $base, ?array $extras): array
    {
        if (!$extras) return $base;
        foreach ($extras as $k => $v) {
            if (is_string($k) && (is_scalar($v) || $v === null)) {
                $base[$k] = $v === null ? '' : $v;
            }
        }
        return $base;
    }

    /**
     * Extract the status banner HE shows: <div id="dns_status">...</div>
     */
    private function extractStatus(string $html): ?string
    {
        if (preg_match('/"dns_status"[^>]*>(?<status>[^<]+)</i', $html, $m)) {
            return trim($m['status']);
        }
        return null;
    }

    /**
     * POST to https://dns.he.net/index.cgi with the current session.
     */
    private function postIndexCgi(array $data): string
    {
        $this->ensureLogin();
        $url = self::ROOT . 'index.cgi';
        return $this->request('POST', $url, http_build_query($data, '', '&'));
    }

    /**
     * Basic HTTP helper with session cookies.
     */
    private function request(string $method, string $url, ?string $postFields = null): string
    {
        curl_setopt_array($this->ch, [
            CURLOPT_URL           => $url,
            CURLOPT_CUSTOMREQUEST => $method,
        ]);

        if ($method === 'POST') {
            curl_setopt($this->ch, CURLOPT_POST, true);
            curl_setopt($this->ch, CURLOPT_POSTFIELDS, $postFields ?? '');
            curl_setopt($this->ch, CURLOPT_HTTPHEADER, ['Content-Type: application/x-www-form-urlencoded']);
        } else {
            curl_setopt($this->ch, CURLOPT_HTTPGET, true);
            curl_setopt($this->ch, CURLOPT_POSTFIELDS, null);
        }

        $resp = curl_exec($this->ch);
        if ($resp === false) {
            $err = curl_error($this->ch);
            throw new \RuntimeException("HTTP error: $err");
        }
        $code = (int)curl_getinfo($this->ch, CURLINFO_HTTP_CODE);
        if ($code >= 400) {
            throw new \RuntimeException("HTTP $code for $url");
        }
        return $resp;
    }
}
