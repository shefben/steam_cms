<?php
require_once __DIR__ . '/../includes/functions.php';

header('Content-Type: application/json');

try {
    echo json_encode([
        'success' => true,
        'imageUrl' => generateCaptchaImageUrl(),
    ]);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => 'Unable to generate captcha.',
    ]);
}

