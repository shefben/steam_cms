<?php
// captcha_generator.php - CAPTCHA image generator class
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

class VisualMathCaptcha {
    private $width = 350;
    private $height = 145;
    private $glyphsDir = 'glyphs/';
    private $maxObjects = 12;
    private $minObjects = 1;
    private $maxTotal = 12; // Maximum total objects to ensure they fit
    
public function generate() {
    // 1) Choose an operator
    $ops = ['+', '-', '*', '/'];
    $op  = $ops[array_rand($ops)];

    // 2) Pick operands that satisfy constraints:
    //    - sum of displayed objects (num1 + num2) <= $this->maxTotal
    //    - subtraction never negative
    //    - division is exact (whole number), no division by zero
    //    - both operands within [minObjects, maxObjects]
    $attempts = 0;
    do {
        $attempts++;

        // keep the "display density" rule (limit total drawn objects)
        $num1 = rand($this->minObjects, min($this->maxObjects, $this->maxTotal - $this->minObjects));
        $num2 = rand($this->minObjects, min($this->maxObjects, $this->maxTotal - $num1));

        if ($op === '-') {
            if ($num1 < $num2) {
                // swap to avoid negative results
                $tmp = $num1; $num1 = $num2; $num2 = $tmp;
            }
        } elseif ($op === '/') {
    // Pick a divisor and a quotient that keep both operands within bounds
    // and ensure num1 (dividend) >= num2 (divisor), exact division, no zero.
    $ok = false;

    for ($k = 0; $k < 100; $k++) {
        // choose a nonzero divisor within bounds
        $num2 = rand(max(1, $this->minObjects), max(1, $this->maxObjects));
        if ($num2 === 0) { $num2 = 1; }

        // the quotient must be chosen so that dividend = num2 * quotient
        // stays within [minObjects, maxObjects]
        $maxQuotient = intdiv($this->maxObjects, $num2);
        if ($maxQuotient < $this->minObjects) {
            // this divisor can't produce a valid dividend within bounds
            continue;
        }

        $quotient = rand($this->minObjects, $maxQuotient);
        $candidateDividend = $num2 * $quotient;  // exact division guaranteed

        // enforce the display density rule
        if ($candidateDividend + $num2 > $this->maxTotal) {
            continue;
        }

        // success: larger on the left (dividend), smaller on the right (divisor)
        $num1 = $candidateDividend;  // left side, larger
        // $num2 already chosen as divisor (right side, smaller)
        $ok = true;
        break;
    }

    if (!$ok) {
        continue; // retry new operands
    }
}


        // still respect the drawn-object sum rule (keeps the canvas readable)
        if ($num1 + $num2 > $this->maxTotal) continue;

        // final validation
        if ($op === '/') {
            if ($num2 === 0) continue;
            if (($num1 % $num2) !== 0) continue;
        } elseif ($op === '-') {
            if ($num1 < $num2) continue;
        }

        break;
    } while ($attempts < 200);

    // 3) Compute the correct answer
    if ($op === '+') {
        $answer = $num1 + $num2;
    } elseif ($op === '-') {
        $answer = $num1 - $num2;
    } elseif ($op === '*') {
        $answer = $num1 * $num2;
    } else { // '/'
        // guaranteed whole-number division from above
        $answer = (int)($num1 / $num2);
    }

    // Store answer in session, but also return it at the end
    $_SESSION['captcha_answer'] = $answer;
    $_SESSION['captcha_time'] = time();

    // 4) Load a glyph (or create sample/fallback)
    $glyphPath = $this->getRandomGlyph();
    if (!$glyphPath) {
        $this->createSampleGlyphs();
        $glyphPath = $this->getRandomGlyph();
        if (!$glyphPath) {
            $this->createFallbackImage($num1, $num2);
            return $answer;
        }
    }

    $glyphInfo = getimagesize($glyphPath);
    if (!$glyphInfo) {
        $this->createFallbackImage($num1, $num2);
        return $answer;
    }

    $glyphType = $glyphInfo[2];
    if ($glyphType === IMAGETYPE_PNG) {
        $glyphImg = imagecreatefrompng($glyphPath);
    } elseif ($glyphType === IMAGETYPE_JPEG) {
        $glyphImg = imagecreatefromjpeg($glyphPath);
    } elseif ($glyphType === IMAGETYPE_GIF) {
        $glyphImg = imagecreatefromgif($glyphPath);
    } else {
        $this->createFallbackImage($num1, $num2);
        return $answer;
    }
    imagesavealpha($glyphImg, true);

    $origWidth  = imagesx($glyphImg);
    $origHeight = imagesy($glyphImg);

    // 5) Base optimal size, then scale to ~2.2x, then clamp to fit layout
    $totalObjects = $num1 + $num2;
    $optimalSize  = $this->calculateOptimalObjectSize($totalObjects, $origWidth, $origHeight);

    $scaleUp = 2.2;
    $optimalSize['width']  = (int)max(4, round($optimalSize['width']  * $scaleUp));
    $optimalSize['height'] = (int)max(4, round($optimalSize['height'] * $scaleUp));

    // 6) Sign layout and guard band to prevent overlap
    $signWidth = 30; // works fine for +, -, ×, ÷ drawn with thickness
    $signX = (int)(($this->width - $signWidth) / 2);
    $signGuard = 14;

    // Left/right placement areas that EXCLUDE the sign and guard band
    $leftAreaStart  = 10;
    $leftAreaEnd    = max($leftAreaStart, $signX - $signGuard);

    $rightAreaStart = min($this->width - 10, $signX + $signWidth + $signGuard);
    $rightAreaEnd   = $this->width - 10;

    // Clamp glyph size to fit both sides horizontally and within canvas height
    $leftAvail  = max(1, $leftAreaEnd - $leftAreaStart);
    $rightAvail = max(1, $rightAreaEnd - $rightAreaStart);
    $maxObjWBoth = max(8, min($leftAvail, $rightAvail) - 8);
    if ($optimalSize['width'] > $maxObjWBoth) {
        $scale = $maxObjWBoth / $optimalSize['width'];
        $optimalSize['width']  = (int)floor($optimalSize['width']  * $scale);
        $optimalSize['height'] = (int)floor($optimalSize['height'] * $scale);
    }
    if ($optimalSize['height'] > $this->height - 10) {
        $scale = ($this->height - 10) / $optimalSize['height'];
        $optimalSize['width']  = (int)floor($optimalSize['width']  * $scale);
        $optimalSize['height'] = (int)floor($optimalSize['height'] * $scale);
    }

    // 7) Resize glyph once
    $resizedGlyph = imagecreatetruecolor($optimalSize['width'], $optimalSize['height']);
    imagealphablending($resizedGlyph, false);
    imagesavealpha($resizedGlyph, true);
    $transparent = imagecolorallocatealpha($resizedGlyph, 255, 255, 255, 127);
    imagefilledrectangle($resizedGlyph, 0, 0, $optimalSize['width'], $optimalSize['height'], $transparent);
    imagealphablending($resizedGlyph, true);
    imagecopyresampled(
        $resizedGlyph, $glyphImg, 0, 0, 0, 0,
        $optimalSize['width'], $optimalSize['height'],
        $origWidth, $origHeight
    );

    // 8) Final canvas
    $finalImage = imagecreatetruecolor($this->width, $this->height);
    imagealphablending($finalImage, true);

    $bgColor   = imagecolorallocate($finalImage, rand(240,255), rand(240,255), rand(240,255));
    $signColor = imagecolorallocate($finalImage, rand(40,80),  rand(40,80),  rand(40,80));
    imagefilledrectangle($finalImage, 0, 0, $this->width, $this->height, $bgColor);

    // Light noise
    $noiseColors = [];
    for ($i = 0; $i < 5; $i++) {
        $noiseColors[] = imagecolorallocate($finalImage, rand(200,230), rand(200,230), rand(200,230));
    }
    $this->addNoise($finalImage, $noiseColors);

    // 9) Positioning helper: non-overlapping boxes within each side
    $optimalW = $optimalSize['width'];
    $optimalH = $optimalSize['height'];
    $makePositions = function ($count, $xStart, $xEnd) use ($optimalW, $optimalH) {
        $positions = [];
        if ($xEnd <= $xStart) return $positions;
        $maxTriesPerItem = 200;
        $pad = 2;

        for ($i = 0; $i < $count; $i++) {
            $tries = 0;
            while ($tries < $maxTriesPerItem) {
                $x = rand($xStart +rand(-20, 40), max($xStart, $xEnd - $optimalW));
                $y = rand(rand(-10,30), max(5, $this->height - $optimalH - 5));

                $ok = true;
                foreach ($positions as $p) {
                    if ($x < $p['x'] + $optimalW + $pad &&
                        $x + $optimalW + $pad > $p['x'] &&
                        $y < $p['y'] + $optimalH + $pad &&
                        $y + $optimalH + $pad > $p['y']) {
                        $ok = false;
                        break;
                    }
                }
                if ($ok) { $positions[] = ['x' => $x, 'y' => $y]; break; }
                $tries++;
            }
        }
        return $positions;
    };

    // 10) Compute positions and draw
    $leftPositions  = $makePositions($num1, $leftAreaStart,  $leftAreaEnd);
    $rightPositions = $makePositions($num2, $rightAreaStart, $rightAreaEnd);

    foreach ($leftPositions as $pos) {
        imagecopy($finalImage, $resizedGlyph, $pos['x'], $pos['y'], 0, 0, $optimalW, $optimalH);
    }

    // Draw operator in the middle
    $this->drawOperatorSign($finalImage, $signColor, $signX, $signX + $signWidth, $op);

    foreach ($rightPositions as $pos) {
        imagecopy($finalImage, $resizedGlyph, $pos['x'], $pos['y'], 0, 0, $optimalW, $optimalH);
    }

    // Distortion and output
    $this->addDistortion($finalImage, $noiseColors);

    imagedestroy($glyphImg);
    imagedestroy($resizedGlyph);

    header('Content-Type: image/png');
    header('Cache-Control: no-cache, no-store, must-revalidate');
    header('Pragma: no-cache');
    header('Expires: 0');
    imagepng($finalImage);
    imagedestroy($finalImage);

    // 11) Return the correct answer for external comparison
    return $answer;
}
    
    private function createFallbackImage($num1, $num2) {
        // Create a simple text-based captcha as fallback
        $img = imagecreatetruecolor($this->width, $this->height);
        $bg = imagecolorallocate($img, 245, 245, 245);
        $text = imagecolorallocate($img, 50, 50, 50);
        
        imagefilledrectangle($img, 0, 0, $this->width, $this->height, $bg);
        
        // Draw the equation
        $equation = $num1 . ' + ' . $num2 . ' = ?';
        imagestring($img, 5, 80, 30, $equation, $text);
        
        header('Content-Type: image/png');
        header('Cache-Control: no-cache, no-store, must-revalidate');
        imagepng($img);
        imagedestroy($img);
    }
    
    private function getRandomGlyph() {
        // Check if directory exists
        if (!is_dir($this->glyphsDir)) {
            mkdir($this->glyphsDir, 0755, true);
            return false;
        }
        
        // Get all PNG files from the directory
        $files = glob($this->glyphsDir . '*.png');
        
        if (empty($files)) {
            // Also try jpg and gif
            $files = glob($this->glyphsDir . '*.{png,jpg,jpeg,gif}', GLOB_BRACE);
        }
        
        if (empty($files)) {
            return false;
        }
        
        // Return random file
        return $files[array_rand($files)];
    }
    
    private function calculateOptimalObjectSize($totalObjects, $origWidth, $origHeight) {
        // Calculate aspect ratio
        $aspectRatio = $origWidth / $origHeight;
        
        // Define minimum spacing between objects
        $spacing = 2;
        
        // Start with a reasonable size and adjust
        $maxWidth = 50;
        $maxHeight = 50;
        
        // Adjust based on total number of objects
        if ($totalObjects <= 6) {
            $targetWidth = min($maxWidth, 30);
        } elseif ($totalObjects <= 10) {
            $targetWidth = min($maxWidth, 25);
        } elseif ($totalObjects <= 15) {
            $targetWidth = min($maxWidth, 20);
        } else {
            $targetWidth = min($maxWidth, 16);
        }
        
        // Calculate height based on aspect ratio
        $targetHeight = $targetWidth / $aspectRatio;
        
        // Ensure it fits within the captcha height
        if ($targetHeight > $this->height - 15) {
            $targetHeight = $this->height - 15;
            $targetWidth = $targetHeight * $aspectRatio;
        }
        
        return [
            'width' => (int)$targetWidth,
            'height' => (int)$targetHeight
        ];
    }
    
    private function calculateObjectPositions($count, $xStart, $xEnd, $objWidth, $objHeight) {
        $positions = [];
        $availableWidth = $xEnd - $xStart;
        $spacing = 2;
        
        // Calculate grid layout
        $maxPerRow = max(1, floor($availableWidth / ($objWidth + $spacing)));
        $rows = ceil($count / $maxPerRow);
        
        // Adjust items per row if needed
        if ($rows > 3) {
            // If too many rows, try to fit more per row
            $maxPerRow = ceil($count / 3);
        }
        
        // Recalculate rows with adjusted maxPerRow
        $rows = ceil($count / $maxPerRow);
        
        // Calculate vertical centering
        $totalHeight = $rows * $objHeight + ($rows - 1) * $spacing;
        $yStart = max(5, ($this->height - $totalHeight) / 2);
        
        $placed = 0;
        for ($row = 0; $row < $rows && $placed < $count; $row++) {
            $itemsInRow = min($maxPerRow, $count - $placed);
            
            // Calculate horizontal centering for this row
            $rowWidth = $itemsInRow * $objWidth + ($itemsInRow - 1) * $spacing;
            $xRowStart = $xStart + ($availableWidth - $rowWidth) / 2;
            
            for ($col = 0; $col < $itemsInRow; $col++) {
                $x = $xRowStart + $col * ($objWidth + $spacing);
                $y = $yStart + $row * ($objHeight + $spacing);
                
                // Add slight randomization for anti-OCR (1-2 pixels)
                $x += rand(-30, 3);
                $y += rand(-4, 40);
                
                // Ensure within bounds
                $x = max($xStart, min($x, $xEnd - $objWidth));
                $y = max(2, min($y, $this->height - $objHeight - 2));
                
                $positions[] = ['x' => (int)$x, 'y' => (int)$y];
                $placed++;
            }
        }
        
        return $positions;
    }
    
private function drawOperatorSign($img, $color, $xStart, $xEnd, $op) {
    $cx = (int)(($xStart + $xEnd) / 2);
    $cy = (int)($this->height / 2);
    $size = 16;
    $thickness = 4;

    if ($op === '+') {
        // horizontal
        for ($i = -$thickness/2; $i <= $thickness/2; $i++) {
            imageline($img, $cx - $size, $cy + (int)$i, $cx + $size, $cy + (int)$i, $color);
        }
        // vertical
        for ($i = -$thickness/2; $i <= $thickness/2; $i++) {
            imageline($img, $cx + (int)$i, $cy - $size, $cx + (int)$i, $cy + $size, $color);
        }
        return;
    }

    if ($op === '-') {
        for ($i = -$thickness/2; $i <= $thickness/2; $i++) {
            imageline($img, $cx - $size, $cy + (int)$i, $cx + $size, $cy + (int)$i, $color);
        }
        return;
    }

    if ($op === '*') {
        // draw a thicker '×' using two diagonals
        for ($i = -$thickness/2; $i <= $thickness/2; $i++) {
            imageline($img, $cx - $size, $cy - $size + (int)$i, $cx + $size, $cy + $size + (int)$i, $color);
            imageline($img, $cx - $size, $cy + $size + (int)$i, $cx + $size, $cy - $size + (int)$i, $color);
        }
        return;
    }

    // division '÷' (two dots and a horizontal bar)
    $dotR = 4;
    // top dot
    imagefilledellipse($img, $cx, $cy - ($size - 3), $dotR * 2, $dotR * 2, $color);
    // bar
    for ($i = -$thickness/2; $i <= $thickness/2; $i++) {
        imageline($img, $cx - $size, $cy + (int)$i, $cx + $size, $cy + (int)$i, $color);
    }
    // bottom dot
    imagefilledellipse($img, $cx, $cy + ($size - 3), $dotR * 2, $dotR * 2, $color);
}

    private function addNoise($img, $colors) {
        // Add random dots for texture
        for ($i = 0; $i < 30; $i++) {
            $color = $colors[array_rand($colors)];
            imagesetpixel($img, 
                rand(0, $this->width), 
                rand(0, $this->height), 
                $color
            );
        }
        
        // Add subtle lines
        for ($i = 0; $i < 2; $i++) {
            $color = $colors[array_rand($colors)];
            imageline($img,
                rand(0, $this->width/2), rand(0, $this->height),
                rand($this->width/2, $this->width), rand(0, $this->height),
                $color
            );
        }
    }
    
    private function addDistortion($img, $colors) {
        // Add wavy lines for distortion
        $color = $colors[array_rand($colors)];
        $amplitude = rand(2, 3);
        $period = rand(15, 25);
        $phase = rand(0, 10);
        
        for ($x = 0; $x < $this->width; $x += 2) {
            $y = $this->height/2 + sin(($x + $phase) / $period) * $amplitude;
            if ($y > 0 && $y < $this->height) {
                imagesetpixel($img, $x, $y, $color);
            }
        }
    }
    
    public static function verify($userAnswer) {
        if (!isset($_SESSION['captcha_answer']) || !isset($_SESSION['captcha_time'])) {
            return false;
        }
        
        // Check if captcha is not too old (5 minutes)
        if (time() - $_SESSION['captcha_time'] > 300) {
            unset($_SESSION['captcha_answer']);
            unset($_SESSION['captcha_time']);
            return false;
        }
        
        $correct = (int)$userAnswer === (int)$_SESSION['captcha_answer'];
        
        // Clear captcha after verification attempt
        unset($_SESSION['captcha_answer']);
        unset($_SESSION['captcha_time']);
        
        return $correct;
    }
    
    // Helper function to create sample glyphs if none exist
    public function createSampleGlyphs() {
        $dir = $this->glyphsDir;
        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }
        
        $samples = ['star', 'heart', 'diamond', 'circle', 'triangle'];
        
        foreach ($samples as $shape) {
            $img = imagecreatetruecolor(40, 40);
            imagealphablending($img, false);
            imagesavealpha($img, true);
            
            // Transparent background
            $transparent = imagecolorallocatealpha($img, 255, 255, 255, 127);
            imagefilledrectangle($img, 0, 0, 40, 40, $transparent);
            
            // Shape color
            $black = imagecolorallocate($img, 0, 0, 0);
            imagealphablending($img, true);
            
            switch ($shape) {
                case 'star':
                    // Draw a star
                    $points = [];
                    for ($i = 0; $i < 10; $i++) {
                        $angle = ($i * 36 - 90) * M_PI / 180;
                        $radius = ($i % 2 == 0) ? 18 : 8;
                        $points[] = 20 + cos($angle) * $radius;
                        $points[] = 20 + sin($angle) * $radius;
                    }
                    imagefilledpolygon($img, $points, 10, $black);
                    break;
                    
                case 'heart':
                    // Simple heart
                    imagefilledellipse($img, 13, 13, 16, 16, $black);
                    imagefilledellipse($img, 27, 13, 16, 16, $black);
                    $points = [20, 35, 5, 20, 20, 8, 35, 20];
                    imagefilledpolygon($img, $points, 4, $black);
                    break;
                    
                case 'diamond':
                    $points = [20, 5, 35, 20, 20, 35, 5, 20];
                    imagefilledpolygon($img, $points, 4, $black);
                    break;
                    
                case 'circle':
                    imagefilledellipse($img, 20, 20, 30, 30, $black);
                    break;
                    
                case 'triangle':
                    $points = [20, 5, 35, 35, 5, 35];
                    imagefilledpolygon($img, $points, 3, $black);
                    break;
            }
            
            imagepng($img, $dir . $shape . '.png');
            imagedestroy($img);
        }
    }
}

// If this file is accessed directly, generate the image
if (basename($_SERVER['PHP_SELF']) == 'captcha_generator.php') {
    // Suppress any potential warnings/errors that could corrupt image output
    error_reporting(0);
    ini_set('display_errors', 0);
    
    // Clear any previous output
    while (ob_get_level()) {
        ob_end_clean();
    }
    
    $captcha = new VisualMathCaptcha();
    $captcha->generate();
}
?>