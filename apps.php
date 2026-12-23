<?php

ini_set('zlib.output_compression', '0');

header('Content-Type: text/plain');

// Validate the requested AppID.
if (!isset($_GET['id']) || !ctype_digit((string) $_GET['id'])) {
    http_response_code(400);
    exit('Invalid or missing App ID.');
}

$appID = (int) $_GET['id'];

// Default historical date and time.
$steam_date = '2008-05-01';
$steam_time = '01_00_01';

$file = '/TESTING/emulator.ini';

if (file_exists($file)) {
    if ($handle = fopen($file, 'r')) {
        while (($line = fgets($handle)) !== false) {
            $line = trim($line);

            if (strpos($line, 'steam_date=') === 0) {
                $steam_date = substr($line, strlen('steam_date='), 10);
            }

            if (strpos($line, 'steam_time=') === 0) {
                $steam_time = substr($line, strlen('steam_time='), 8);
            }
        }

        fclose($handle);
    }
}

// Convert emulator date/time formatting to SQL formatting.
$steam_date = str_replace('^', '-', $steam_date);
$steam_time = str_replace('_', ':', $steam_time);

$time_stamp = $steam_date . ' ' . $steam_time;

// Connect to the Product Information database, which is on the same MySQL
// server as the CMS: host, port and login come from cms/config.php.
require_once __DIR__ . '/cms/db.php';
$config = include __DIR__ . '/cms/config.php';

$db = mysqli_connect(
        cms_db_host($config['host'] ?? '127.0.0.1'),
        $config['user'],
        $config['pass'],
        'ProductInformationDB',
        (int) ($config['port'] ?? 3306)
) or die('Error connecting to MySQL server.');

mysqli_set_charset($db, 'utf8mb4');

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