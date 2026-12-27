<?php
/**
 * Cyber café accounts: the local stand-in for Valve's C3 account service.
 *
 * The café site (cafe/) talked to a SOAP service, C3, for every account,
 * location, PC and usage figure. That service is gone, so the data lives here
 * instead, in three tables:
 *
 *   cafe_accounts  one row per café, plus one row per extra location
 *                  (parent_id points at the café). The café row is also its
 *                  own primary location, exactly as C3 modelled it.
 *   cafe_pcs       the PCs registered to a location.
 *   cafe_sessions  café-site logins. The browser holds a random token, never
 *                  the password; only its SHA-256 is stored.
 *   cafe_usage     minutes played per location per hour, for the usage pages.
 *   cafe_discounts the promotion codes of the café site's signup.
 *
 * Cafés and locations that want to be listed are also in cafe_directory, the one
 * list both sites show (cafe_directory_sync()). Admin > Cafe Management works on
 * all of these tables.
 *
 * Both signup forms -- the café site's own and the CMS cafe_signup.php -- file
 * the request in ccafe_registration (Admin > Cafe Signup Requests) and open an
 * account through cafe_account_register(), so either one gives a working café
 * login. A new account is Pending until an administrator accepts it, or Active
 * at once when the setting cafe_auto_approve is 1 (Admin > Cafe Signup Requests).
 * Every function takes the PDO handle so the café app, which opens its
 * own connection, and the CMS can both use them.
 */

/** dPasswordLastChanged value that makes the café site force a new password. */
const CAFE_PASSWORD_UNSET = '1900-01-01T00:00:00.0000000-08:00';

/** How long a café login lasts without activity, in seconds (C3 used 15 min). */
const CAFE_SESSION_TTL = 900;

/**
 * Wrong passwords within CAFE_LOGIN_MINUTES after which no more are looked at: from one
 * address, or for one café. Strangers can use up a café's number, so an address with
 * fewer than CAFE_LOGIN_OWN wrong ones of its own is still heard: the café gets in.
 */
const CAFE_LOGIN_FAILURES = 20;
const CAFE_LOGIN_MINUTES = 15;
const CAFE_LOGIN_OWN = 3;

/**
 * Create the tables once. A marker under cms/cache/schema/ keeps the DDL off
 * every request, the same way cms_ensure_table() does for the CMS.
 */
function cafe_accounts_ensure_schema(PDO $db): void
{
    static $done = false;
    if ($done) {
        return;
    }
    $marker = __DIR__ . '/cache/schema/cafe_accounts_v2.ok';
    if (is_file($marker)) {
        $done = true;
        return;
    }
    foreach (cafe_accounts_schema_sql() as $sql) {
        $db->exec($sql);
    }
    // The installer makes the directory with this column.
    $column = $db->query("SELECT COUNT(*), COALESCE(SUM(COLUMN_NAME = 'account_id'), 0) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'cafe_directory'")->fetch(PDO::FETCH_NUM);
    if ((int)$column[0] && !(int)$column[1]) {
        $db->exec('ALTER TABLE cafe_directory ADD COLUMN account_id INT NULL UNIQUE');
    }
    foreach ($db->query('SELECT id FROM cafe_accounts WHERE parent_id IS NULL')->fetchAll(PDO::FETCH_COLUMN) as $id) {
        cafe_directory_sync($db, (int)$id);
    }
    if (!is_dir(dirname($marker))) {
        @mkdir(dirname($marker), 0777, true);
    }
    @file_put_contents($marker, (string)time());
    $done = true;
}

/** DDL for the café tables; install.php runs the same statements. */
function cafe_accounts_schema_sql(): array
{
    return [
        "CREATE TABLE IF NOT EXISTS cafe_accounts (
            id INT AUTO_INCREMENT PRIMARY KEY,
            parent_id INT NULL,
            registration_id INT NULL,
            cafe_account_id VARCHAR(32) NOT NULL,
            password_hash VARCHAR(255) NULL,
            password_changed DATETIME NULL,
            status VARCHAR(16) NOT NULL DEFAULT 'Active',
            name VARCHAR(255) NOT NULL DEFAULT '',
            owner VARCHAR(255) NOT NULL DEFAULT '',
            email VARCHAR(255) NOT NULL DEFAULT '',
            address1 VARCHAR(255) NOT NULL DEFAULT '',
            address2 VARCHAR(255) NOT NULL DEFAULT '',
            city VARCHAR(128) NOT NULL DEFAULT '',
            state VARCHAR(64) NOT NULL DEFAULT '',
            postal_code VARCHAR(32) NOT NULL DEFAULT '',
            country CHAR(2) NOT NULL DEFAULT '',
            phone VARCHAR(64) NOT NULL DEFAULT '',
            url VARCHAR(255) NOT NULL DEFAULT '',
            directory TINYINT(1) NOT NULL DEFAULT 0,
            contact_email VARCHAR(255) NOT NULL DEFAULT '',
            contact_phone VARCHAR(64) NOT NULL DEFAULT '',
            contact_alt_phone VARCHAR(64) NOT NULL DEFAULT '',
            contact_fax VARCHAR(64) NOT NULL DEFAULT '',
            tech_name VARCHAR(255) NOT NULL DEFAULT '',
            tech_email VARCHAR(255) NOT NULL DEFAULT '',
            tech_phone VARCHAR(64) NOT NULL DEFAULT '',
            tech_alt_phone VARCHAR(64) NOT NULL DEFAULT '',
            tech_fax VARCHAR(64) NOT NULL DEFAULT '',
            bill_name VARCHAR(255) NOT NULL DEFAULT '',
            bill_address1 VARCHAR(255) NOT NULL DEFAULT '',
            bill_address2 VARCHAR(255) NOT NULL DEFAULT '',
            bill_city VARCHAR(128) NOT NULL DEFAULT '',
            bill_state VARCHAR(64) NOT NULL DEFAULT '',
            bill_postal_code VARCHAR(32) NOT NULL DEFAULT '',
            bill_country CHAR(2) NOT NULL DEFAULT '',
            bill_phone VARCHAR(64) NOT NULL DEFAULT '',
            bill_fax VARCHAR(64) NOT NULL DEFAULT '',
            bill_type TINYINT NOT NULL DEFAULT 2,
            seats INT NOT NULL DEFAULT 0,
            remaining_minutes INT NOT NULL DEFAULT 0,
            recurring_frequency VARCHAR(4) NOT NULL DEFAULT '',
            recurring_amount DECIMAL(10,2) NOT NULL DEFAULT 0,
            next_payment VARCHAR(16) NOT NULL DEFAULT '',
            expiration DATE NULL,
            license_version VARCHAR(16) NOT NULL DEFAULT '1.0',
            created DATETIME NOT NULL,
            closed DATETIME NULL,
            UNIQUE KEY uq_cafe_account_id (cafe_account_id),
            KEY idx_parent (parent_id)
        )",
        "CREATE TABLE IF NOT EXISTS cafe_pcs (
            id INT AUTO_INCREMENT PRIMARY KEY,
            location_id INT NOT NULL,
            name VARCHAR(64) NOT NULL DEFAULT '',
            ip_address VARCHAR(45) NOT NULL DEFAULT '',
            mac_address VARCHAR(32) NOT NULL DEFAULT '',
            has_cert TINYINT(1) NOT NULL DEFAULT 0,
            enabled TINYINT(1) NOT NULL DEFAULT 1,
            created DATETIME NOT NULL,
            KEY idx_location (location_id)
        )",
        "CREATE TABLE IF NOT EXISTS cafe_sessions (
            token_hash CHAR(64) PRIMARY KEY,
            account_id INT NOT NULL,
            expires DATETIME NOT NULL,
            KEY idx_account (account_id)
        )",
        "CREATE TABLE IF NOT EXISTS cafe_usage (
            location_id INT NOT NULL,
            hour_start DATETIME NOT NULL,
            minutes INT NOT NULL DEFAULT 0,
            PRIMARY KEY (location_id, hour_start)
        )",
        "CREATE TABLE IF NOT EXISTS cafe_discounts (
            code VARCHAR(64) PRIMARY KEY,
            percent TINYINT UNSIGNED NOT NULL,
            active TINYINT(1) NOT NULL DEFAULT 1,
            created DATETIME NOT NULL
        )",
        // The codes the café site came with, only into a new table.
        "INSERT INTO cafe_discounts (code, percent, active, created)
            SELECT * FROM (SELECT 'igames' AS code, 10 AS percent, 1 AS active, NOW() AS created UNION ALL SELECT 'iguk', 10, 1, NOW()
                UNION ALL SELECT 'nel', 10, 1, NOW() UNION ALL SELECT 'max25', 25, 1, NOW()) AS codes
            WHERE NOT EXISTS (SELECT 1 FROM cafe_discounts)",
    ];
}

/**
 * Two-letter country code for whatever a signup form sent: the café form
 * posts ISO codes, the 2004 CMS form a free-text country name.
 */
function cafe_country_code(PDO $db, string $country): string
{
    $country = trim($country);
    if (preg_match('/^[A-Za-z]{2}$/', $country)) {
        return strtoupper($country);
    }
    if ($country === '') {
        return 'US';
    }
    $aliases = ['usa' => 'US', 'united states of america' => 'US', 'uk' => 'GB',
                'united kingdom' => 'GB', 'england' => 'GB', 'korea' => 'KR',
                'south korea' => 'KR', 'russia' => 'RU'];
    if (isset($aliases[strtolower($country)])) {
        return $aliases[strtolower($country)];
    }
    foreach (cafe_country_list($db) as $code => $name) {
        if (strcasecmp($name, $country) === 0) {
            return $code;
        }
    }
    return 'US';
}

/**
 * Country code => name. The emulator's own country table when this database
 * user can see it, otherwise the names the café directory was seeded with.
 */
function cafe_country_list(PDO $db): array
{
    static $list = null;
    if ($list !== null) {
        return $list;
    }
    $list = [];
    try {
        foreach ($db->query('SELECT iso2, name FROM stmserver.countries ORDER BY name') as $r) {
            if ($r['iso2'] !== null && $r['iso2'] !== '') {
                $list[strtoupper($r['iso2'])] = $r['name'];
            }
        }
    } catch (Throwable $e) {
        $list = [];
    }
    if (!$list) {
        try {
            $rows = $db->query("SELECT country_code, name FROM cafe_directory_names WHERE type = 'country' ORDER BY name");
            foreach ($rows as $r) {
                $list[strtoupper($r['country_code'])] = $r['name'];
            }
        } catch (Throwable $e) {
        }
    }
    if (!$list) {
        $list = ['US' => 'United States'];
    }
    return $list;
}

/**
 * A password that satisfies the café site's own rule (passwordchange.php):
 * eight or more characters with upper case, lower case and a digit.
 */
function cafe_generate_password(): string
{
    $upper = 'ABCDEFGHJKLMNPQRSTUVWXYZ';
    $lower = 'abcdefghijkmnpqrstuvwxyz';
    $digit = '23456789';
    $all   = $upper . $lower . $digit;
    $chars = [
        $upper[random_int(0, strlen($upper) - 1)],
        $lower[random_int(0, strlen($lower) - 1)],
        $digit[random_int(0, strlen($digit) - 1)],
    ];
    while (count($chars) < 10) {
        $chars[] = $all[random_int(0, strlen($all) - 1)];
    }
    for ($i = count($chars) - 1; $i > 0; $i--) {
        $j = random_int(0, $i);
        [$chars[$i], $chars[$j]] = [$chars[$j], $chars[$i]];
    }
    return implode('', $chars);
}

/** The café site's password rule, shared so signup cannot set a weaker one. */
function cafe_password_is_valid(string $password): bool
{
    return strlen($password) >= 8
        && preg_match('/[A-Z]/', $password)
        && preg_match('/[a-z]/', $password)
        && preg_match('/[0-9]/', $password);
}

/** Columns an account or location row may be written with. */
function cafe_account_columns(): array
{
    return ['name', 'owner', 'email', 'address1', 'address2', 'city', 'state', 'postal_code',
            'country', 'phone', 'url', 'directory', 'contact_email', 'contact_phone',
            'contact_alt_phone', 'contact_fax', 'tech_name', 'tech_email', 'tech_phone',
            'tech_alt_phone', 'tech_fax', 'bill_name', 'bill_address1', 'bill_address2',
            'bill_city', 'bill_state', 'bill_postal_code', 'bill_country', 'bill_phone',
            'bill_fax', 'bill_type', 'seats', 'remaining_minutes', 'recurring_frequency',
            'recurring_amount', 'next_payment', 'expiration', 'status', 'license_version'];
}

/**
 * Insert an account (parent_id null) or a location (parent_id set).
 *
 * The café ID follows C3's pattern of country code then a number, which the
 * usage graphs also rely on (they file data under graphing/data/<CC>/).
 * Returns the new row id.
 */
function cafe_account_insert(PDO $db, array $fields, ?int $parent_id = null,
                             ?string $password = null, ?int $registration_id = null,
                             bool $force_password_change = false): int
{
    cafe_accounts_ensure_schema($db);
    $cols = array_values(array_intersect(cafe_account_columns(), array_keys($fields)));
    $country = cafe_country_code($db, (string)($fields['country'] ?? ''));
    $fields['country'] = $country;
    if (!in_array('country', $cols, true)) {
        $cols[] = 'country';
    }
    // A unique placeholder until the row id is known.
    $tmp_id = 'TMP' . bin2hex(random_bytes(8));
    $sql_cols = array_merge($cols, ['parent_id', 'registration_id', 'cafe_account_id',
                                    'password_hash', 'password_changed', 'created']);
    $values = [];
    foreach ($cols as $c) {
        $values[] = $fields[$c];
    }
    $values[] = $parent_id;
    $values[] = $registration_id;
    $values[] = $tmp_id;
    $values[] = $password !== null ? password_hash($password, PASSWORD_DEFAULT) : null;
    $values[] = ($password !== null && !$force_password_change) ? date('Y-m-d H:i:s') : null;
    $values[] = date('Y-m-d H:i:s');
    $stmt = $db->prepare('INSERT INTO cafe_accounts (' . implode(',', $sql_cols) . ') VALUES ('
        . rtrim(str_repeat('?,', count($sql_cols)), ',') . ')');
    $stmt->execute($values);
    $id = (int)$db->lastInsertId();
    $cafe_id = $country . str_pad((string)$id, 6, '0', STR_PAD_LEFT);
    $db->prepare('UPDATE cafe_accounts SET cafe_account_id = ? WHERE id = ?')->execute([$cafe_id, $id]);
    cafe_directory_sync($db, $id);
    return $id;
}

/**
 * File a signup and open its café account.
 *
 * $reg holds ccafe_registration columns (company, address1, ..., email);
 * $account holds extra cafe_accounts columns (contacts, billing, plan).
 * With no password one is generated and the café site makes the owner change
 * it at first login. Returns registration_id, account_id, cafe_account_id,
 * status (Active, or Pending while it waits for an administrator) and the
 * plain password when one was generated, so it can be shown once.
 */
function cafe_account_register(PDO $db, array $reg, array $account = [], ?string $password = null): array
{
    cafe_accounts_ensure_schema($db);
    $reg_cols = ['company', 'address1', 'address2', 'city', 'state', 'zip', 'country', 'firstname',
                 'lastname', 'email', 'phone', 'fax', 'locations', 'seats', 'prepaid_hours',
                 'ship_name', 'ship_address1', 'ship_address2', 'ship_city', 'ship_state',
                 'ship_zip', 'ship_country', 'directory', 'contact_email', 'ship_phone',
                 'wire_transfer'];
    $data = [];
    foreach ($reg_cols as $c) {
        if (array_key_exists($c, $reg)) {
            $data[$c] = $reg[$c];
        }
    }
    foreach (['locations', 'seats'] as $c) {
        if (array_key_exists($c, $data)) {
            $data[$c] = (int)$data[$c];
        }
    }
    $generated = null;
    if ($password === null || $password === '') {
        $password = $generated = cafe_generate_password();
    }

    $db->beginTransaction();
    try {
        $cols  = implode(',', array_keys($data));
        $place = rtrim(str_repeat('?,', count($data)), ',');
        $db->prepare("INSERT INTO ccafe_registration(created,$cols) VALUES (NOW(),$place)")
           ->execute(array_values($data));
        $reg_id = (int)$db->lastInsertId();

        $owner = trim(($reg['firstname'] ?? '') . ' ' . ($reg['lastname'] ?? ''));
        $seats = (int)($reg['seats'] ?? 0);
        $hours = (float)($reg['prepaid_hours'] ?? 0);
        $fields = array_merge([
            'name'          => (string)($reg['company'] ?? ''),
            'owner'         => $owner,
            'email'         => (string)($reg['email'] ?? ''),
            'address1'      => (string)($reg['address1'] ?? ''),
            'address2'      => (string)($reg['address2'] ?? ''),
            'city'          => (string)($reg['city'] ?? ''),
            'state'         => (string)($reg['state'] ?? ''),
            'postal_code'   => (string)($reg['zip'] ?? ''),
            'country'       => (string)($reg['country'] ?? ''),
            'phone'         => (string)($reg['phone'] ?? ''),
            'directory'     => in_array(strtolower((string)($reg['directory'] ?? '')), ['1', 'yes', 'on', 'true'], true) ? 1 : 0,
            'contact_email' => (string)($reg['email'] ?? ''),
            'contact_phone' => (string)($reg['phone'] ?? ''),
            'contact_fax'   => (string)($reg['fax'] ?? ''),
            'tech_email'    => (string)($reg['contact_email'] ?? ''),
            'bill_name'     => (string)($reg['ship_name'] ?? ''),
            'bill_address1' => (string)($reg['ship_address1'] ?? ''),
            'bill_address2' => (string)($reg['ship_address2'] ?? ''),
            'bill_city'     => (string)($reg['ship_city'] ?? ''),
            'bill_state'    => (string)($reg['ship_state'] ?? ''),
            'bill_postal_code' => (string)($reg['ship_zip'] ?? ''),
            'bill_phone'    => (string)($reg['ship_phone'] ?? ''),
            'seats'         => $seats,
            'remaining_minutes' => (int)round($hours * 60),
            // C3 bill types: 1 prepaid time, 2 subscription seats, 6 both.
            'bill_type'     => $seats > 0 && $hours > 0 ? 6 : ($hours > 0 ? 1 : 2),
        ], $account);
        if (($fields['bill_country'] ?? '') === '' && ($reg['ship_country'] ?? '') !== '') {
            $fields['bill_country'] = cafe_country_code($db, (string)$reg['ship_country']);
        } elseif (($fields['bill_country'] ?? '') !== '') {
            $fields['bill_country'] = cafe_country_code($db, (string)$fields['bill_country']);
        }

        $fields['status'] = cafe_auto_approve($db) ? 'Active' : 'Pending';
        $id = cafe_account_insert($db, $fields, null, $password, $reg_id, $generated !== null);
        $db->commit();
    } catch (Throwable $e) {
        $db->rollBack();
        throw $e;
    }
    $cafe_id = (string)$db->query('SELECT cafe_account_id FROM cafe_accounts WHERE id = ' . (int)$id)->fetchColumn();
    return [
        'registration_id' => $reg_id,
        'account_id'      => $id,
        'cafe_account_id' => $cafe_id,
        'password'        => $generated,
        'status'          => $fields['status'],
    ];
}

/** Are new signups accepted without an administrator? Off unless switched on. */
function cafe_auto_approve(PDO $db): bool
{
    return $db->query("SELECT value FROM settings WHERE `key` = 'cafe_auto_approve'")->fetchColumn() === '1';
}

/** Accept (Active) or deny / close (Closed) a café and all its locations. */
function cafe_account_set_status(PDO $db, int $account_id, string $status): void
{
    $closed = $status === 'Closed';
    $db->prepare('UPDATE cafe_accounts SET status = ?, closed = ? WHERE id = ? OR parent_id = ?')
       ->execute([$status, $closed ? date('Y-m-d H:i:s') : null, $account_id, $account_id]);
    if ($closed) {
        $db->prepare('DELETE FROM cafe_sessions WHERE account_id = ?')->execute([$account_id]);
    }
    cafe_directory_sync($db, $account_id);
}

/**
 * Puts a café and its locations into the café directory, or takes them out: listed is
 * what is active and wants to be (directory = 1). Entries without an account_id were
 * made by hand or come from Valve's list, and are not touched.
 */
function cafe_directory_sync(PDO $db, int $account_id): void
{
    $stmt = $db->prepare('SELECT * FROM cafe_accounts WHERE id = ? OR parent_id = ?');
    $stmt->execute([$account_id, $account_id]);
    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
        if (!$row['directory'] || $row['status'] !== 'Active' || $row['name'] === '' || $row['country'] === '') {
            $db->prepare('DELETE FROM cafe_directory WHERE account_id = ?')->execute([$row['id']]);
            continue;
        }
        // The directory of 2004 calls the United Kingdom UK.
        $row['country'] = $row['country'] === 'GB' ? 'UK' : $row['country'];
        // The directory has pages for the states of some countries, by code; signups may send the name.
        $names = $db->prepare("SELECT state_code FROM cafe_directory_names WHERE country_code = ? AND type = 'state' AND (state_code = ? OR name = ?) LIMIT 1");
        $names->execute([$row['country'], $row['state'], $row['state']]);
        $state = $names->fetchColumn() ?: null;
        $country = $db->prepare("SELECT 1 FROM cafe_directory_names WHERE country_code = ? AND type = 'country'");
        $country->execute([$row['country']]);
        if (!$country->fetchColumn()) {
            $db->prepare("INSERT INTO cafe_directory_names (country_code, state_code, name, type) VALUES (?, NULL, ?, 'country')")
                ->execute([$row['country'], cafe_country_list($db)[$row['country'] === 'UK' ? 'GB' : $row['country']] ?? $row['country']]);
        }
        $entry = [$row['url'], $row['name'], $row['phone'], implode(' - ', array_filter([$row['address1'], $row['address2']], 'strlen')),
            implode(', ', array_filter([$row['city'], $state ?? $row['state']], 'strlen')), $row['postal_code'], $row['country'], $state];
        $found = $db->prepare('SELECT id FROM cafe_directory WHERE account_id = ?');
        $found->execute([$row['id']]);
        if ($id = $found->fetchColumn()) {
            $db->prepare('UPDATE cafe_directory SET url = ?, name = ?, phone = ?, address = ?, city_state = ?, zip = ?, country = ?, state = ? WHERE id = ?')->execute([...$entry, $id]);
        } else {
            $last = $db->prepare('SELECT COALESCE(MAX(ord), 0) + 1 FROM cafe_directory WHERE country = ? AND state <=> ?');
            $last->execute([$row['country'], $state]);
            $db->prepare('INSERT INTO cafe_directory (url, name, phone, address, city_state, zip, country, state, ord, account_id) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)')
                ->execute([...$entry, (int)$last->fetchColumn(), $row['id']]);
        }
    }
}

/** Changes columns of an account or a location, for the café site and the admin panel. */
function cafe_account_update(PDO $db, int $account_id, array $fields): void
{
    $fields = array_intersect_key($fields, array_flip(cafe_account_columns()));
    if (!$fields) {
        return;
    }
    if (isset($fields['country'])) {
        $fields['country'] = cafe_country_code($db, (string)$fields['country']);
    }
    $db->prepare('UPDATE cafe_accounts SET ' . implode(' = ?, ', array_keys($fields)) . ' = ? WHERE id = ?')->execute([...array_values($fields), $account_id]);
    cafe_directory_sync($db, $account_id);
}

/** Deletes a location, or a café with its locations, PCs, usage and logins. The signup request stays. */
function cafe_account_delete(PDO $db, int $account_id): void
{
    $stmt = $db->prepare('SELECT id FROM cafe_accounts WHERE id = ? OR parent_id = ?');
    $stmt->execute([$account_id, $account_id]);
    foreach ($stmt->fetchAll(PDO::FETCH_COLUMN) as $id) {
        foreach (['cafe_pcs' => 'location_id', 'cafe_usage' => 'location_id', 'cafe_sessions' => 'account_id', 'cafe_directory' => 'account_id', 'cafe_accounts' => 'id'] as $table => $column) {
            $db->prepare("DELETE FROM $table WHERE $column = ?")->execute([$id]);
        }
    }
}

/** The percentage of a promotion code, or null when there is no such code or it is switched off. */
function cafe_discount(PDO $db, string $code): ?int
{
    cafe_accounts_ensure_schema($db);
    $stmt = $db->prepare('SELECT percent FROM cafe_discounts WHERE code = ? AND active = 1');
    $stmt->execute([mb_strtolower(trim($code))]);
    $percent = $stmt->fetchColumn();
    return $percent === false ? null : (int)$percent;
}

/** True for the right password of an account still waiting for approval. */
function cafe_account_is_pending(PDO $db, string $cafe_account_id, string $password): bool
{
    $acct = cafe_account_by_login($db, $cafe_account_id);
    return $acct && $acct['status'] === 'Pending' && cafe_password_ok($db, $cafe_account_id, $acct, $password);
}

/**
 * Whether $password is the café's, counting wrong ones in store_login_failures (the
 * table of the store's login) under names of our own. False also when too many were
 * wrong; the caller cannot tell, nor whether there is such a café ($acct null).
 */
function cafe_password_ok(PDO $db, string $cafe_account_id, ?array $acct, string $password): bool
{
    static $known = [];     // one login asks more than once
    // Under the account's own ID: the database also finds it by other spellings (an accent,
    // a full-width digit, an invisible character), which must not get numbers of their own.
    $id = strtoupper(trim((string)($acct['cafe_account_id'] ?? $cafe_account_id)));
    $memo = hash('sha256', $id . "\0" . $password);
    if (isset($known[$memo])) {
        return $known[$memo];
    }
    $address = (string)($_SERVER['REMOTE_ADDR'] ?? '');
    $bytes = (string)@inet_pton($address);
    if (strlen($bytes) === 16 && !str_starts_with($bytes, str_repeat("\0", 10) . "\xff\xff")) {
        $address = bin2hex(substr($bytes, 0, 8));   // one IPv6 visitor has a whole /64
    }
    $cafe = hash('sha256', 'cafe login for ' . $id);
    $from = hash('sha256', 'cafe login from ' . $address);

    $db->exec("CREATE TABLE IF NOT EXISTS store_login_failures (id INT AUTO_INCREMENT PRIMARY KEY, visitor CHAR(64) NOT NULL,
        failed DATETIME NOT NULL, KEY idx_visitor (visitor, failed))");
    // Counted as wrong before looking, so that many at once cannot slip through.
    // One lock for each database; without it nothing is looked at.
    if ((int)$db->query("SELECT GET_LOCK(LEFT(CONCAT('cafe_login ', DATABASE()), 64), 5)")->fetchColumn() !== 1) {
        return $known[$memo] = false;
    }
    try {
        $db->exec('DELETE FROM store_login_failures WHERE failed < NOW() - INTERVAL 1 DAY');
        $count = $db->prepare('SELECT COUNT(*) FROM store_login_failures WHERE visitor = ? AND failed > NOW() - INTERVAL ' . CAFE_LOGIN_MINUTES . ' MINUTE');
        $count->execute([$cafe]);
        $forCafe = (int)$count->fetchColumn();
        $count->execute([$from]);
        $own = (int)$count->fetchColumn();
        if ($own >= CAFE_LOGIN_FAILURES || ($forCafe >= CAFE_LOGIN_FAILURES && $own >= CAFE_LOGIN_OWN)) {
            return $known[$memo] = false;       // not counted: waiting always helps
        }
        $add = $db->prepare('INSERT INTO store_login_failures (visitor, failed) VALUES (?, NOW())');
        $add->execute([$cafe]);
        $add->execute([$from]);
        $mine = (int)$db->lastInsertId();
    } finally {
        $db->query("SELECT RELEASE_LOCK(LEFT(CONCAT('cafe_login ', DATABASE()), 64))")->fetchAll();
    }
    // The same work for a café that does not exist.
    $hash = $acct['password_hash'] ?? null;
    $ok = password_verify($password, $hash ?? '$2y$10$vJpk2N/Eyo9YQBQeXiNvx.jombDQgTgIJES2l7P16KBtbdFFrmfgO') && $hash !== null;
    if ($ok) {
        $db->prepare('DELETE FROM store_login_failures WHERE visitor = ? OR id = ?')->execute([$cafe, $mine]);
    }
    return $known[$memo] = $ok;
}

/** A café (top-level) account by its login ID, or null. */
function cafe_account_by_login(PDO $db, string $cafe_account_id): ?array
{
    cafe_accounts_ensure_schema($db);
    $stmt = $db->prepare('SELECT * FROM cafe_accounts WHERE cafe_account_id = ? AND parent_id IS NULL');
    $stmt->execute([strtoupper(trim($cafe_account_id))]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    return $row ?: null;
}

/** The account opened for a signup request, if any. */
function cafe_account_for_registration(PDO $db, int $registration_id): ?array
{
    cafe_accounts_ensure_schema($db);
    $stmt = $db->prepare('SELECT * FROM cafe_accounts WHERE registration_id = ? AND parent_id IS NULL');
    $stmt->execute([$registration_id]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    return $row ?: null;
}

/**
 * Set a new password. $force_change makes the café site ask for a new one
 * at the next login (used when an administrator resets it).
 */
function cafe_account_set_password(PDO $db, int $account_id, string $password, bool $force_change = false): void
{
    $db->prepare('UPDATE cafe_accounts SET password_hash = ?, password_changed = ? WHERE id = ?')
       ->execute([password_hash($password, PASSWORD_DEFAULT),
                  $force_change ? null : date('Y-m-d H:i:s'), $account_id]);
    if ($force_change) {
        // Anyone logged in with the old password is signed out.
        $db->prepare('DELETE FROM cafe_sessions WHERE account_id = ?')->execute([$account_id]);
    }
}

/**
 * Check a café login. $secret is either the password or a session token
 * issued earlier; returns [account row, token] or null. A password login
 * issues a new token, a token login extends its expiry.
 */
function cafe_account_authenticate(PDO $db, string $cafe_account_id, string $secret): ?array
{
    if ($cafe_account_id === '' || $secret === '') {
        return null;
    }
    $acct = cafe_account_by_login($db, $cafe_account_id);
    $open = $acct && !in_array(strtolower($acct['status']), ['closed', 'pending'], true);
    // What a login cookie holds is no guess at a password: it may only have run out.
    $isToken = (bool)preg_match('/^[0-9a-f]{48}$/D', $secret);
    if (!$isToken && (!cafe_password_ok($db, $cafe_account_id, $acct, $secret) || !$open)) {
        return null;
    }
    if (!$open) {
        return null;
    }
    $hash = hash('sha256', $secret);
    $db->exec('DELETE FROM cafe_sessions WHERE expires < NOW()');
    $stmt = $db->prepare('SELECT token_hash FROM cafe_sessions WHERE token_hash = ? AND account_id = ? AND expires >= NOW()');
    $stmt->execute([$hash, $acct['id']]);
    if ($stmt->fetchColumn()) {
        $db->prepare('UPDATE cafe_sessions SET expires = DATE_ADD(NOW(), INTERVAL ? SECOND) WHERE token_hash = ?')
           ->execute([CAFE_SESSION_TTL, $hash]);
        return [$acct, $secret];
    }
    if ($isToken) {
        return null;
    }
    $token = bin2hex(random_bytes(24));
    $db->prepare('INSERT INTO cafe_sessions (token_hash, account_id, expires) VALUES (?, ?, DATE_ADD(NOW(), INTERVAL ? SECOND))')
       ->execute([hash('sha256', $token), $acct['id'], CAFE_SESSION_TTL]);
    return [$acct, $token];
}

/** End a café login. */
function cafe_account_logout(PDO $db, string $token): void
{
    if ($token !== '') {
        $db->prepare('DELETE FROM cafe_sessions WHERE token_hash = ?')->execute([hash('sha256', $token)]);
    }
}
