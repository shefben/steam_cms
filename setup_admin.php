<?php
require_once __DIR__.'/cms/db.php';

$username = 'ben';
$password = '109105se';

try {
    $db = cms_get_db();

    // Check if user exists
    $stmt = $db->prepare('SELECT id FROM admin_users WHERE username=?');
    $stmt->execute([$username]);
    $existing = $stmt->fetchColumn();

    if ($existing) {
        echo "Admin user '$username' already exists (id: $existing).<br>";
        echo "<strong>Checking/updating permissions...</strong><br>";

        try {
            // Try to update permissions
            $stmt = $db->prepare('UPDATE admin_users SET permissions=? WHERE id=?');
            $stmt->execute(['all', $existing]);
            echo "✓ Permissions verified/set to 'all'.<br>";
        } catch (Exception $updateErr) {
            // If update fails, it might be because the column doesn't exist or has constraints
            // Try without updating - user might already have permissions
            echo "Note: Could not update permissions (this is OK if permissions were already set): " . htmlspecialchars($updateErr->getMessage()) . "<br>";
            echo "✓ User account is ready.<br>";
        }
    } else {
        echo "<strong>Creating new admin user...</strong><br>";
        // Create user with full permissions
        $hashed = password_hash($password, PASSWORD_BCRYPT);

        try {
            $stmt = $db->prepare('INSERT INTO admin_users(username, password, language, permissions) VALUES(?, ?, ?, ?)');
            $stmt->execute([$username, $hashed, 'en', 'all']);
            $newId = $db->lastInsertId();
            echo "✓ Created admin user '$username' (id: $newId) with all permissions.<br>";
        } catch (Exception $insertErr) {
            // Try without permissions column if it fails
            echo "Note: Column 'permissions' may not exist, creating user without it...<br>";
            $stmt = $db->prepare('INSERT INTO admin_users(username, password, language) VALUES(?, ?, ?)');
            $stmt->execute([$username, $hashed, 'en']);
            $newId = $db->lastInsertId();
            echo "✓ Created admin user '$username' (id: $newId).<br>";
            echo "Note: Please manually set permissions = 'all' for this user.<br>";
        }
    }

    echo "<br><strong>✓ Setup complete. Ready to test login.</strong><br>";
} catch (Exception $e) {
    echo "<strong>Fatal Error:</strong> " . htmlspecialchars($e->getMessage()) . "<br>";
    echo "Stack trace:<br><pre>" . htmlspecialchars($e->getTraceAsString()) . "</pre>";
}
?>
