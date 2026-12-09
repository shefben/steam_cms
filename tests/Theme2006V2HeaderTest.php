<?php
declare(strict_types=1);

$root = dirname(__DIR__);
$navbar = file_get_contents($root . '/themes/2006_v2/css/navbar.css');
$installer = file_get_contents($root . '/install.php');
$databaseHelpers = file_get_contents($root . '/cms/db.php');

if ($navbar === false || $installer === false || $databaseHelpers === false) {
    throw new RuntimeException('Unable to read the 2006_v2 header sources.');
}

if (!str_contains($databaseHelpers, 'height="38" width="165" style="height:38px;width:165px;"')) {
    throw new RuntimeException('The rendered 2006_v2 logo does not preserve its native dimensions.');
}

$checks = [
    '/\.globalHeadBar\s*\{[^}]*width:\s*80%[^}]*float:\s*left/s',
    '/\.globalHeadBar_logo\s*\{[^}]*width:\s*20%[^}]*float:\s*left/s',
    '/\.globalHeadBar_logo img\s*\{[^}]*width:\s*165px[^}]*height:\s*38px/s',
];

foreach ($checks as $check) {
    if (preg_match($check, $navbar) !== 1) {
        throw new RuntimeException('The 2006_v2 compact header layout is incomplete.');
    }
}

foreach (['HOME', 'NEWS', 'GET STEAM NOW', 'CYBER CAFÉS', 'SUPPORT', 'FORUMS', 'STATUS'] as $label) {
    if (!str_contains($installer, "'text' => '" . $label . "'")) {
        throw new RuntimeException('Missing archived 2006_v2 navigation label: ' . $label);
    }
}

echo "2006_v2 native 165x38 header logo and fresh-install navigation seed passed.\n";
