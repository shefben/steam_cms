<?php
// captcha_test.php - Test and setup file for CAPTCHA system
session_start();

// Check PHP GD extension
$errors = [];
$warnings = [];
$success = [];

// Check GD Library
if (!extension_loaded('gd')) {
    $errors[] = "GD Library is not installed. This is required for image generation.";
} else {
    $success[] = "✓ GD Library is installed";
    $gd_info = gd_info();
    $success[] = "✓ GD Version: " . $gd_info['GD Version'];
}

// Check session
if (!isset($_SESSION)) {
    $errors[] = "Sessions are not working properly.";
} else {
    $success[] = "✓ Sessions are working";
}

// Check glyphs directory
$glyphsDir = 'glyphs/';
if (!is_dir($glyphsDir)) {
    $warnings[] = "Glyphs directory doesn't exist. Attempting to create it...";
    if (mkdir($glyphsDir, 0755, true)) {
        $success[] = "✓ Created glyphs directory";
    } else {
        $errors[] = "Failed to create glyphs directory. Check permissions.";
    }
} else {
    $success[] = "✓ Glyphs directory exists";
}

// Check for glyph images
$glyphFiles = glob($glyphsDir . '*.{png,jpg,jpeg,gif}', GLOB_BRACE);
if (empty($glyphFiles)) {
    $warnings[] = "No glyph images found. Creating sample glyphs...";
    
    // Create sample glyphs
    require_once 'captcha_generator.php';
    $captcha = new VisualMathCaptcha();
    $captcha->createSampleGlyphs();
    
    $glyphFiles = glob($glyphsDir . '*.{png,jpg,jpeg,gif}', GLOB_BRACE);
    if (!empty($glyphFiles)) {
        $success[] = "✓ Created " . count($glyphFiles) . " sample glyph(s)";
    } else {
        $errors[] = "Failed to create sample glyphs";
    }
} else {
    $success[] = "✓ Found " . count($glyphFiles) . " glyph file(s)";
}

// Test image generation
$testPassed = false;
if (empty($errors)) {
    try {
        // Try to create a test image
        $testImg = imagecreatetruecolor(100, 50);
        if ($testImg) {
            $success[] = "✓ Image creation test passed";
            imagedestroy($testImg);
            $testPassed = true;
        }
    } catch (Exception $e) {
        $errors[] = "Image creation failed: " . $e->getMessage();
    }
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CAPTCHA System Test</title>
    <style>
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            max-width: 800px;
            margin: 40px auto;
            padding: 20px;
            background: #f5f5f5;
        }
        
        .container {
            background: white;
            border-radius: 8px;
            padding: 30px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        
        h1 {
            color: #333;
            border-bottom: 2px solid #007bff;
            padding-bottom: 10px;
            margin-bottom: 20px;
        }
        
        .status-section {
            margin-bottom: 20px;
        }
        
        .error, .warning, .success {
            padding: 10px 15px;
            margin: 5px 0;
            border-radius: 4px;
        }
        
        .error {
            background: #f8d7da;
            color: #721c24;
            border-left: 4px solid #dc3545;
        }
        
        .warning {
            background: #fff3cd;
            color: #856404;
            border-left: 4px solid #ffc107;
        }
        
        .success {
            background: #d4edda;
            color: #155724;
            border-left: 4px solid #28a745;
        }
        
        .test-section {
            margin-top: 30px;
            padding: 20px;
            background: #f8f9fa;
            border-radius: 6px;
        }
        
        .test-captcha {
            text-align: center;
            margin: 20px 0;
        }
        
        .test-captcha img {
            border: 2px solid #dee2e6;
            border-radius: 4px;
            background: white;
            padding: 5px;
        }
        
        .btn {
            display: inline-block;
            padding: 10px 20px;
            background: #007bff;
            color: white;
            text-decoration: none;
            border-radius: 5px;
            margin: 10px 5px;
        }
        
        .btn:hover {
            background: #0056b3;
        }
        
        .btn-success {
            background: #28a745;
        }
        
        .btn-success:hover {
            background: #218838;
        }
        
        code {
            background: #f4f4f4;
            padding: 2px 6px;
            border-radius: 3px;
            font-family: 'Courier New', monospace;
        }
        
        .file-list {
            background: #f8f9fa;
            padding: 10px;
            border-radius: 4px;
            margin-top: 10px;
        }
        
        .file-list ul {
            margin: 10px 0;
            padding-left: 20px;
        }
        
        .php-info {
            margin-top: 20px;
            padding: 15px;
            background: #e9ecef;
            border-radius: 4px;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>🔍 CAPTCHA System Diagnostic</h1>
        
        <div class="status-section">
            <h2>System Status</h2>
            
            <?php if (!empty($errors)): ?>
                <h3 style="color: #dc3545;">❌ Errors:</h3>
                <?php foreach ($errors as $error): ?>
                    <div class="error"><?php echo htmlspecialchars($error); ?></div>
                <?php endforeach; ?>
            <?php endif; ?>
            
            <?php if (!empty($warnings)): ?>
                <h3 style="color: #ffc107;">⚠️ Warnings:</h3>
                <?php foreach ($warnings as $warning): ?>
                    <div class="warning"><?php echo htmlspecialchars($warning); ?></div>
                <?php endforeach; ?>
            <?php endif; ?>
            
            <?php if (!empty($success)): ?>
                <h3 style="color: #28a745;">✅ Working:</h3>
                <?php foreach ($success as $item): ?>
                    <div class="success"><?php echo htmlspecialchars($item); ?></div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
        
        <?php if ($testPassed): ?>
        <div class="test-section">
            <h2>Live CAPTCHA Test</h2>
            <div class="test-captcha">
                <p>Testing both CAPTCHA versions:</p>
                
                <h3>Simple Version (captcha_simple.php):</h3>
                <img src="captcha_simple.php?<?php echo time(); ?>" 
                     alt="Simple CAPTCHA" 
                     width="250" 
                     height="75"
                     style="border: 2px solid #28a745; margin: 10px 0;"
                     onerror="this.src='data:image/svg+xml,%3Csvg xmlns=%22http://www.w3.org/2000/svg%22 width=%22250%22 height=%2275%22%3E%3Crect width=%22250%22 height=%2275%22 fill=%22%23f8d7da%22/%3E%3Ctext x=%2250%25%22 y=%2250%25%22 text-anchor=%22middle%22 dy=%22.3em%22 fill=%22%23721c24%22%3ESimple Version Error%3C/text%3E%3C/svg%3E'">
                
                <h3>Full Version (captcha_generator.php):</h3>
                <img src="captcha_generator.php?<?php echo time(); ?>" 
                     alt="Full CAPTCHA" 
                     width="250" 
                     height="75"
                     style="border: 2px solid #007bff; margin: 10px 0;"
                     onerror="this.src='data:image/svg+xml,%3Csvg xmlns=%22http://www.w3.org/2000/svg%22 width=%22250%22 height=%2275%22%3E%3Crect width=%22250%22 height=%2275%22 fill=%22%23f8d7da%22/%3E%3Ctext x=%2250%25%22 y=%2250%25%22 text-anchor=%22middle%22 dy=%22.3em%22 fill=%22%23721c24%22%3EFull Version Error%3C/text%3E%3C/svg%3E'">
                
                <br><br>
                <button onclick="location.reload()">↻ Refresh Page</button>
                <p><small>If one version fails, use the other in your implementation.</small></p>
            </div>
        </div>
        <?php endif; ?>
        
        <div class="test-section">
            <h2>Available Files</h2>
            <div class="file-list">
                <strong>Required Files:</strong>
                <ul>
                    <li><code>captcha_generator.php</code> - <?php echo file_exists('captcha_generator.php') ? '✓ Found' : '❌ Missing'; ?></li>
                    <li><code>captcha_simple.php</code> - <?php echo file_exists('captcha_simple.php') ? '✓ Found' : '❌ Missing'; ?></li>
                    <li><code>captcha_form.php</code> - <?php echo file_exists('captcha_form.php') ? '✓ Found' : '❌ Missing'; ?></li>
                    <li><code>captcha_debug.php</code> - <?php echo file_exists('captcha_debug.php') ? '✓ Found' : '❌ Missing'; ?></li>
                    <li><code>glyphs/</code> directory - <?php echo is_dir('glyphs/') ? '✓ Found' : '❌ Missing'; ?></li>
                </ul>
                
                <?php if (!empty($glyphFiles)): ?>
                <strong>Glyph Images in <code>/glyphs/</code>:</strong>
                <ul>
                    <?php foreach ($glyphFiles as $file): ?>
                        <li><?php echo basename($file); ?></li>
                    <?php endforeach; ?>
                </ul>
                <?php endif; ?>
            </div>
        </div>
        
        <div class="test-section">
            <h2>Quick Links</h2>
            <a href="captcha_form.php" class="btn btn-success">Go to CAPTCHA Form →</a>
            <a href="captcha_simple.php" class="btn">View Simple CAPTCHA</a>
            <a href="captcha_generator.php" class="btn">View Full CAPTCHA</a>
            <a href="captcha_debug.php" class="btn">Run Debug Tool</a>
        </div>
        
        <div class="php-info">
            <strong>PHP Version:</strong> <?php echo phpversion(); ?><br>
            <strong>Server Software:</strong> <?php echo $_SERVER['SERVER_SOFTWARE'] ?? 'Unknown'; ?><br>
            <strong>Document Root:</strong> <code><?php echo $_SERVER['DOCUMENT_ROOT'] ?? 'Unknown'; ?></code>
        </div>
    </div>
</body>
</html>