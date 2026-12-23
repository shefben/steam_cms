<?php
// captcha_debug.php - Debug script to identify image generation issues
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Start session safely
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Test 1: Direct image generation without including the class
function testDirectImageGeneration() {
    echo "<h3>Test 1: Direct Image Generation</h3>";
    
    try {
        // Create a simple test image
        $img = imagecreatetruecolor(250, 75);
        $bg = imagecolorallocate($img, 255, 255, 255);
        $text = imagecolorallocate($img, 0, 0, 0);
        imagefilledrectangle($img, 0, 0, 250, 75, $bg);
        imagestring($img, 5, 75, 30, "TEST IMAGE", $text);
        
        // Save to file to check
        $testFile = 'test_captcha.png';
        if (imagepng($img, $testFile)) {
            echo "✓ Test image created successfully<br>";
            echo "✓ Test image saved to: $testFile<br>";
            echo '<img src="'.$testFile.'?'.time().'" style="border:1px solid #000"><br>';
            unlink($testFile); // Clean up
        } else {
            echo "✗ Failed to save test image<br>";
        }
        
        imagedestroy($img);
        
    } catch (Exception $e) {
        echo "✗ Error: " . $e->getMessage() . "<br>";
    }
}

// Test 2: Check captcha_generator.php for errors
function testCaptchaGenerator() {
    echo "<h3>Test 2: CAPTCHA Generator Syntax Check</h3>";
    
    $file = 'captcha_generator.php';
    if (!file_exists($file)) {
        echo "✗ captcha_generator.php not found<br>";
        return;
    }
    
    // Check PHP syntax
    $output = shell_exec('php -l ' . escapeshellarg($file) . ' 2>&1');
    if (strpos($output, 'No syntax errors') !== false) {
        echo "✓ No syntax errors in captcha_generator.php<br>";
    } else {
        echo "✗ Syntax error found:<br><pre>$output</pre>";
    }
    
    // Try to include and check for errors
    ob_start();
    $error = '';
    try {
        require_once 'captcha_generator.php';
        echo "✓ Successfully included captcha_generator.php<br>";
    } catch (Exception $e) {
        $error = $e->getMessage();
        echo "✗ Error including file: $error<br>";
    }
    $output = ob_get_clean();
    if (!empty($output)) {
        echo "Output from include:<br><pre>$output</pre>";
    }
}

// Test 3: Test CAPTCHA generation with error capture
function testCaptchaGeneration() {
    echo "<h3>Test 3: CAPTCHA Generation Test</h3>";
    
    if (!class_exists('VisualMathCaptcha')) {
        echo "✗ VisualMathCaptcha class not found<br>";
        return;
    }
    
    try {
        $captcha = new VisualMathCaptcha();
        echo "✓ VisualMathCaptcha instantiated<br>";
        
        // Check glyphs
        $glyphsDir = 'glyphs/';
        if (!is_dir($glyphsDir)) {
            echo "✗ Glyphs directory not found<br>";
            echo "Creating glyphs directory...<br>";
            mkdir($glyphsDir, 0755, true);
            $captcha->createSampleGlyphs();
        } else {
            $files = glob($glyphsDir . '*.{png,jpg,jpeg,gif}', GLOB_BRACE);
            echo "✓ Found " . count($files) . " glyph files<br>";
            
            if (count($files) > 0) {
                echo "Glyph files:<br>";
                foreach (array_slice($files, 0, 5) as $file) {
                    $size = getimagesize($file);
                    echo " - " . basename($file) . " ({$size[0]}x{$size[1]})<br>";
                }
            }
        }
        
        // Capture CAPTCHA generation output
        ob_start();
        $errorOccurred = false;
        
        // Set custom error handler
        set_error_handler(function($severity, $message, $file, $line) use (&$errorOccurred) {
            echo "<span style='color:red'>Error: $message in $file on line $line</span><br>";
            $errorOccurred = true;
            return true;
        });
        
        // Try to generate CAPTCHA (but we'll capture output instead of sending as image)
        $_SESSION['captcha_answer'] = 10;
        $_SESSION['captcha_time'] = time();
        
        // We need to modify the approach - let's test the components
        echo "✓ Session variables set<br>";
        
        restore_error_handler();
        ob_end_clean();
        
        if (!$errorOccurred) {
            echo "✓ No errors during setup<br>";
        }
        
    } catch (Exception $e) {
        echo "✗ Exception: " . $e->getMessage() . "<br>";
        echo "<pre>" . $e->getTraceAsString() . "</pre>";
    }
}

// Test 4: Direct URL test
function testDirectUrl() {
    echo "<h3>Test 4: Direct Image URL Test</h3>";
    $url = 'captcha_generator.php?' . time();
    echo "Testing direct access to: $url<br>";
    echo '<img src="'.$url.'" style="border:2px solid #000; background:#f0f0f0;" onerror="this.style.border=\'2px solid red\'; this.alt=\'Failed to load\';" onload="this.style.border=\'2px solid green\';" alt="Loading..." width="250" height="75"><br>';
    echo '<small>Green border = loaded successfully, Red border = failed to load</small><br>';
}

// Test 5: Create a minimal working CAPTCHA
function createMinimalCaptcha() {
    echo "<h3>Test 5: Minimal CAPTCHA Generation</h3>";
    
    $testFile = 'test_minimal_captcha.php';
    $code = '<?php
error_reporting(0);
session_start();

// Generate simple CAPTCHA
$width = 250;
$height = 75;
$num1 = rand(1, 5);
$num2 = rand(1, 5);

$_SESSION["test_answer"] = $num1 + $num2;

$img = imagecreatetruecolor($width, $height);
$bg = imagecolorallocate($img, 245, 245, 245);
$color = imagecolorallocate($img, 0, 0, 0);

imagefilledrectangle($img, 0, 0, $width, $height, $bg);

// Draw simple dots for counting
for ($i = 0; $i < $num1; $i++) {
    $x = 20 + $i * 15;
    $y = 35;
    imagefilledellipse($img, $x, $y, 10, 10, $color);
}

// Plus sign
imagestring($img, 5, 110, 30, "+", $color);

// Right side dots
for ($i = 0; $i < $num2; $i++) {
    $x = 140 + $i * 15;
    $y = 35;
    imagefilledellipse($img, $x, $y, 10, 10, $color);
}

header("Content-Type: image/png");
header("Cache-Control: no-cache");
imagepng($img);
imagedestroy($img);
?>';
    
    file_put_contents($testFile, $code);
    echo "✓ Created minimal test file: $testFile<br>";
    echo '<img src="'.$testFile.'?'.time().'" style="border:1px solid #000"><br>';
    echo "If you see dots above, basic image generation is working.<br>";
}

?>
<!DOCTYPE html>
<html>
<head>
    <title>CAPTCHA Debug</title>
    <style>
        body { font-family: monospace; padding: 20px; background: #f5f5f5; }
        h3 { color: #333; border-bottom: 1px solid #ccc; padding-bottom: 5px; }
        img { margin: 10px 0; display: block; }
        pre { background: #fff; padding: 10px; border: 1px solid #ddd; overflow-x: auto; }
    </style>
</head>
<body>
    <h1>CAPTCHA System Debug</h1>
    
    <?php
    testDirectImageGeneration();
    testCaptchaGenerator();
    testCaptchaGeneration();
    testDirectUrl();
    createMinimalCaptcha();
    ?>
    
    <h3>PHP Configuration</h3>
    <pre>
PHP Version: <?php echo phpversion(); ?>

GD Support: <?php echo extension_loaded('gd') ? 'Yes' : 'No'; ?>

Memory Limit: <?php echo ini_get('memory_limit'); ?>

Max Execution Time: <?php echo ini_get('max_execution_time'); ?>

Display Errors: <?php echo ini_get('display_errors'); ?>

Error Reporting: <?php echo error_reporting(); ?>

Session Save Path: <?php echo session_save_path(); ?>

Session Status: <?php echo session_status(); ?>
    </pre>
    
    <h3>Troubleshooting Steps</h3>
    <ol>
        <li>If Test 1 fails: GD library issue</li>
        <li>If Test 2 fails: Syntax error in captcha_generator.php</li>
        <li>If Test 3 fails: Class or glyphs issue</li>
        <li>If Test 4 fails: Headers or output issue</li>
        <li>If Test 5 works but others don't: Complex code issue</li>
    </ol>
    
    <h3>Next Steps</h3>
    <p>Check your PHP error log for more details. Common location:</p>
    <ul>
        <li>Windows: <code>C:\xampp\apache\logs\error.log</code></li>
        <li>Linux: <code>/var/log/apache2/error.log</code></li>
        <li>Or check phpinfo() for error_log location</li>
    </ul>
</body>
</html>