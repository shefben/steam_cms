<?php
require_once __DIR__ . '/cms/bootstrap.php';
$pdo = cms_get_db();

// Check if form was submitted
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: troubleshooter.php');
    exit;
}

// Get form data
$language = in_array($_POST['language'] ?? '', ['en', 'fr', 'de', 'it', 'es'], true) ? $_POST['language'] : 'en';
$email = $_POST['f_2'] ?? '';
$account_name = $_POST['f_1'] ?? '';
$problem_description = $_POST['f_4'] ?? '';
$page = preg_replace('/[^a-zA-Z0-9_-]/', '', (string)($_POST['f_page'] ?? ''));

// Basic validation
$errors = [];

if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $errors[] = 'Valid email address is required';
}

if (empty($problem_description)) {
    $errors[] = 'Problem description is required';
}

// If no errors, save to database
if (empty($errors)) {
    try {
        $stmt = $pdo->prepare('
            INSERT INTO support_requests
            (language, page, f1, f2, f4, created)
            VALUES (?, ?, ?, ?, ?, NOW())
        ');

        $stmt->execute([
            $language,
            $page,
            $account_name, // f1
            $email,        // f2
            $problem_description // f4
        ]);

        // Redirect to success page
        header('Location: ' . cms_root_path() . "/troubleshooter.php?lang={$language}&page=submitted", true, 303);
        exit;

    } catch (PDOException $e) {
        $errors[] = 'Database error occurred. Please try again.';
        error_log('Troubleshooter form error: ' . $e->getMessage());
    }
}

// If there are errors, redirect back with error message
if (!empty($errors)) {
    $error_message = urlencode(implode('. ', $errors));
    header('Location: ' . cms_root_path() . "/troubleshooter.php?lang={$language}&page={$page}&error=" . $error_message);
    exit;
}
?>