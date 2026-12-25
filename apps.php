<?php

ini_set('zlib.output_compression', '0');

header('Content-Type: text/plain');

// Validate the requested AppID.
if (!isset($_GET['id']) || !ctype_digit((string) $_GET['id'])) {
    http_response_code(400);
    exit('Invalid or missing App ID.');
}

$appID = (int) $_GET['id'];

/**
 * Date and time (UTC, "Y-m-d H:i:s") of the blob the emulator is serving: its
 * top-level key 3, the last change to the content description record.
 */
function apps_blob_time(string $file): ?string
{
    $blob = is_file($file) ? (string) file_get_contents($file) : '';
    if (strncmp($blob, "\x01\x43", 2) === 0) {
        $blob = (string) @gzuncompress(substr($blob, 20)); // compressed blob
    }
    if (strlen($blob) < 10 || strncmp($blob, "\x01\x50", 2) !== 0) {
        return null;
    }
    $end = min(strlen($blob), unpack('V', $blob, 2)[1]);
    for ($pos = 10; $pos + 6 <= $end; $pos += 6 + $len['key'] + $len['data']) {
        $len = unpack('vkey/Vdata', $blob, $pos);
        if ($len['data'] === 8 && $pos + 14 + $len['key'] <= $end
            && substr($blob, $pos + 6, $len['key']) === "\x03\0\0\0") {
            // Steam time: microseconds since the year 1.
            $time = unpack('P', $blob, $pos + 6 + $len['key'])[1];
            return gmdate('Y-m-d H:i:s', intdiv($time, 1000000) - 62135596800);
        }
    }
    return null;
}

/** steam_date / steam_time of emulator.ini (UTC); null when they are not set. */
function apps_ini_time(string $file): ?string
{
    $ini = is_file($file) ? (string) file_get_contents($file) : '';
    if (!preg_match('/^steam_date=(\d{4})[-\/_.^](\d{2})[-\/_.^](\d{2})/m', $ini, $d)
        || !preg_match('/^steam_time=(\d{2})[:_](\d{2})[:_](\d{2})/m', $ini, $t)) {
        return null;
    }
    return "$d[1]-$d[2]-$d[3] $t[1]:$t[2]:$t[3]";
}

/**
 * The nearest directory above this one, at most $levels up, that holds one of
 * the files; '' when there is none.
 */
function apps_find_above(array $files, int $levels): string
{
    for ($up = 1; $up <= $levels; $up++) {
        $dir = dirname(__DIR__, $up);
        foreach ($files as $file) {
            if (is_file($dir . '/' . $file)) {
                return $dir;
            }
        }
    }
    return '';
}

/** The blob date STMServer last gave the CMS (no time, so the end of that day). */
function apps_cms_time(): ?string
{
    $date = DateTime::createFromFormat('!m/d/Y', trim((string) cms_get_setting('CDRDATE', '')));
    return $date ? $date->format('Y-m-d') . ' 23:59:59' : null;
}

require_once __DIR__ . '/cms/db.php';

$cache = apps_find_above(['cache/secondblob_lan.bin', 'cache/secondblob_wan.bin'], 2);
$ini = apps_find_above(['emulator.ini'], 3);
$time_stamp = apps_blob_time($cache . '/cache/secondblob_lan.bin')
    ?? apps_blob_time($cache . '/cache/secondblob_wan.bin')
    ?? apps_ini_time($ini . '/emulator.ini')
    ?? apps_cms_time()
    ?? '2008-05-01 01:00:01';

// Connect to the Product Information database, which is on the same MySQL
// server as the CMS: host, port and login come from cms/config.php.
$config = include __DIR__ . '/cms/config.php';

$db = mysqli_connect(
        cms_db_host($config['host'] ?? '127.0.0.1'),
        $config['user'],
        $config['pass'],
        'ProductInformationDB',
        (int) ($config['port'] ?? 3306)
) or die('Error connecting to MySQL server.');

mysqli_set_charset($db, 'utf8mb4');
mysqli_query($db, "SET time_zone = '+00:00'"); // blob times are UTC

// Retrieve the application as it existed at the configured date.
$query = "
    SELECT DISTINCT
        appid,
        name,
        metascore,
        metaurl,
        ico,
        tga
    FROM applications
    FOR SYSTEM_TIME AS OF TIMESTAMP ?
    WHERE appid = ?
";

$stmt = mysqli_prepare($db, $query)
    or die('Error preparing database query.');

mysqli_stmt_bind_param($stmt, 'si', $time_stamp, $appID);

mysqli_stmt_execute($stmt)
    or die('Error querying database.');

$result = mysqli_stmt_get_result($stmt);

$body = '';

if (mysqli_num_rows($result) > 1) {
    error_log('Multiple PKV records found for AppID ' . $appID);
    http_response_code(500);
} elseif ($row = mysqli_fetch_assoc($result))
	$body =
		'"Name" "' . ($row['name'] ?? '') . '"' .
		'"AppID" "' . $row['appid'] . '"' .
		'"Metascore" "' . ($row['metascore'] ?? '') . '"' .
		'"MetaURL" "' . ($row['metaurl'] ?? '') . '"' .
		'"ico" "' . ($row['ico'] ?? '') . '"' .
		'"tga" "' . ($row['tga'] ?? '') . '"';

	header('Content-Length: ' . strlen($body));

	echo $body;

mysqli_stmt_close($stmt);
mysqli_close($db);