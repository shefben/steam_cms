<?php
// captcha_simple.php - Simplified standalone CAPTCHA generator
// This file generates the image directly without complex class structure

// Prevent any output before image
error_reporting(0);
ini_set('display_errors', 0);

// Clear any existing output buffers
while (ob_get_level()) {
    ob_end_clean();
}

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Function to generate the CAPTCHA
function generateCaptcha() {
    // Set dimensions
    $width = 250;
    $height = 75;
    
    // Generate random numbers
    $num1 = rand(1, 9);
    $num2 = rand(1, 9);
    $answer = $num1 + $num2;
    
    // Store in session
    $_SESSION['captcha_answer'] = $answer;
    $_SESSION['captcha_time'] = time();
    
    // Create image
    $img = imagecreatetruecolor($width, $height);
    
    // Allocate colors
    $bg = imagecolorallocate($img, rand(240, 255), rand(240, 255), rand(240, 255));
    $objectColor = imagecolorallocate($img, rand(30, 60), rand(30, 60), rand(30, 60));
    $plusColor = imagecolorallocate($img, 0, 0, 0);
    
    // Fill background
    imagefilledrectangle($img, 0, 0, $width, $height, $bg);
    
    // Add some noise
    for ($i = 0; $i < 50; $i++) {
        $noiseColor = imagecolorallocate($img, rand(200, 230), rand(200, 230), rand(200, 230));
        imagesetpixel($img, rand(0, $width), rand(0, $height), $noiseColor);
    }
    
    // Check if we have glyph images
    $glyphsDir = __DIR__ . '/glyphs/';
    $useGlyphs = false;
    $glyphImage = null;
    
    if (is_dir($glyphsDir)) {
        $files = glob($glyphsDir . '*.png');
        if (!empty($files)) {
            $selectedFile = $files[array_rand($files)];
            $glyphImage = @imagecreatefrompng($selectedFile);
            if ($glyphImage) {
                $useGlyphs = true;
                imagesavealpha($glyphImage, true);
            }
        }
    }
    
    // Calculate layout
    $centerX = $width / 2;
    $plusX = $centerX - 15;
    $plusWidth = 30;
    
    // Left area: 10 to (plusX - 10)
    $leftStart = 10;
    $leftEnd = $plusX - 10;
    $leftWidth = $leftEnd - $leftStart;
    
    // Right area: (plusX + plusWidth + 10) to (width - 10)
    $rightStart = $plusX + $plusWidth + 10;
    $rightEnd = $width - 10;
    $rightWidth = $rightEnd - $rightStart;
    
    // Draw objects on left side
    if ($useGlyphs && $glyphImage) {
        // Use glyph image
        $glyphWidth = imagesx($glyphImage);
        $glyphHeight = imagesy($glyphImage);
        
        // Calculate scaled size
        $scaledHeight = 20;
        $scaledWidth = ($glyphWidth / $glyphHeight) * $scaledHeight;
        
        // Draw left side objects
        $spacing = 5;
        $totalWidthNeeded = $num1 * $scaledWidth + ($num1 - 1) * $spacing;
        $startX = $leftStart + ($leftWidth - $totalWidthNeeded) / 2;
        $y = ($height - $scaledHeight) / 2;
        
        for ($i = 0; $i < $num1; $i++) {
            $x = $startX + $i * ($scaledWidth + $spacing);
            imagecopyresampled($img, $glyphImage, $x, $y, 0, 0, 
                              $scaledWidth, $scaledHeight, 
                              $glyphWidth, $glyphHeight);
        }
        
        // Draw right side objects
        $totalWidthNeeded = $num2 * $scaledWidth + ($num2 - 1) * $spacing;
        $startX = $rightStart + ($rightWidth - $totalWidthNeeded) / 2;
        
        for ($i = 0; $i < $num2; $i++) {
            $x = $startX + $i * ($scaledWidth + $spacing);
            imagecopyresampled($img, $glyphImage, $x, $y, 0, 0, 
                              $scaledWidth, $scaledHeight, 
                              $glyphWidth, $glyphHeight);
        }
        
        imagedestroy($glyphImage);
    } else {
        // Fallback to simple circles
        $radius = 8;
        $spacing = 5;
        
        // Draw left side circles
        $totalWidthNeeded = $num1 * ($radius * 2) + ($num1 - 1) * $spacing;
        $startX = $leftStart + ($leftWidth - $totalWidthNeeded) / 2;
        $y = $height / 2;
        
        for ($i = 0; $i < $num1; $i++) {
            $x = $startX + $radius + $i * ($radius * 2 + $spacing);
            imagefilledellipse($img, $x, $y, $radius * 2, $radius * 2, $objectColor);
        }
        
        // Draw right side circles
        $totalWidthNeeded = $num2 * ($radius * 2) + ($num2 - 1) * $spacing;
        $startX = $rightStart + ($rightWidth - $totalWidthNeeded) / 2;
        
        for ($i = 0; $i < $num2; $i++) {
            $x = $startX + $radius + $i * ($radius * 2 + $spacing);
            imagefilledellipse($img, $x, $y, $radius * 2, $radius * 2, $objectColor);
        }
    }
    
    // Draw plus sign
    $plusY = $height / 2;
    imagesetthickness($img, 3);
    // Horizontal line
    imageline($img, $plusX + 5, $plusY, $plusX + 25, $plusY, $plusColor);
    // Vertical line
    imageline($img, $plusX + 15, $plusY - 10, $plusX + 15, $plusY + 10, $plusColor);
    imagesetthickness($img, 1);
    
    // Add a wavy distortion line
    for ($x = 0; $x < $width; $x++) {
        $y = $height / 2 + sin($x / 10) * 3;
        imagesetpixel($img, $x, $y, imagecolorallocate($img, rand(200, 230), rand(200, 230), rand(200, 230)));
    }
    
    // Output image
    header('Content-Type: image/png');
    header('Cache-Control: no-cache, no-store, must-revalidate');
    header('Pragma: no-cache');
    header('Expires: 0');
    
    imagepng($img);
    imagedestroy($img);
    exit();
}

// Generate the CAPTCHA
generateCaptcha();
?>