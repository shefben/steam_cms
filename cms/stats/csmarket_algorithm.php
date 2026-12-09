<?php
/**
 * Data handler for the CS:S Weapons Market "Pricing Algorithm" page
 * (stats/csmarket/algorithm.html, ?area=csmarket_algorithm).
 */
require_once __DIR__ . '/../db.php';

$launch = null;
try {
    $launch = cms_get_db()->query('SELECT launch_date FROM csmarket_settings WHERE id = 1')->fetchColumn() ?: null;
} catch (Throwable $e) {
    error_log('csmarket_algorithm: ' . $e->getMessage());
}

return [
    // e.g. "October 11th"
    'csmarket_launch' => $launch ? (new DateTimeImmutable($launch, new DateTimeZone('UTC')))->format('F jS') : '',
];
