<?php
// captcha_form.php - Form page with CAPTCHA
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once 'captcha_generator.php';

// Initialize message variable
$message = '';
$messageClass = '';

// Create sample glyphs if directory is empty (for testing)
if (!is_dir('glyphs/') || count(glob('glyphs/*.png')) == 0) {
    $captcha = new VisualMathCaptcha();
    $captcha->createSampleGlyphs();
}

// Process form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['captcha_answer'])) {
        if (VisualMathCaptcha::verify($_POST['captcha_answer'])) {
            $message = '✓ Correct! You are human.';
            $messageClass = 'success';
        } else {
            $message = '✗ Incorrect. Please try again.';
            $messageClass = 'error';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Visual Math CAPTCHA</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 20px;
        }
        
        .captcha-container {
            background: white;
            border-radius: 12px;
            padding: 30px;
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.2);
            max-width: 400px;
            width: 100%;
        }
        
        h2 {
            color: #333;
            margin-bottom: 20px;
            text-align: center;
        }
        
        .message {
            padding: 10px;
            border-radius: 6px;
            margin-bottom: 15px;
            text-align: center;
            font-weight: 500;
        }
        
        .message.success {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
        
        .message.error {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
        
        .instruction {
            font-size: 14px;
            color: #666;
            margin-bottom: 12px;
            text-align: center;
        }
        
        .captcha-wrapper {
            background: #f8f9fa;
            border-radius: 8px;
            padding: 15px;
            margin-bottom: 15px;
            text-align: center;
        }
        
        .captcha-image {
            border: 2px solid #dee2e6;
            border-radius: 6px;
            background: white;
            display: inline-block;
            margin-bottom: 10px;
        }
        
        .refresh-btn {
            background: #007bff;
            color: white;
            border: none;
            padding: 8px 16px;
            border-radius: 6px;
            cursor: pointer;
            font-size: 14px;
            transition: background 0.3s ease;
        }
        
        .refresh-btn:hover {
            background: #0056b3;
        }
        
        input[type="text"] {
            width: 100%;
            padding: 12px;
            border: 2px solid #dee2e6;
            border-radius: 6px;
            font-size: 16px;
            transition: border-color 0.3s ease;
            margin-bottom: 15px;
        }
        
        input[type="text"]:focus {
            outline: none;
            border-color: #007bff;
        }
        
        input[type="submit"] {
            width: 100%;
            padding: 12px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            border-radius: 6px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: transform 0.2s ease;
        }
        
        input[type="submit"]:hover {
            transform: translateY(-2px);
        }
        
        .info-box {
            margin-top: 20px;
            padding: 12px;
            background: #f0f0f0;
            border-radius: 6px;
            font-size: 12px;
            color: #666;
            text-align: center;
        }
        
        .info-box code {
            background: #fff;
            padding: 2px 6px;
            border-radius: 3px;
            font-family: 'Courier New', monospace;
        }
        
        @keyframes rotate {
            from { transform: rotate(0deg); }
            to { transform: rotate(360deg); }
        }
        
        .loading {
            animation: rotate 1s linear infinite;
        }
    </style>
</head>
<body>
    <div class="captcha-container">
        <h2>🔒 Security Verification</h2>
        
        <?php if (!empty($message)): ?>
            <div class="message <?php echo htmlspecialchars($messageClass); ?>">
                <?php echo htmlspecialchars($message); ?>
            </div>
        <?php endif; ?>
        
        <form method="POST" action="">
            <div class="instruction">
                Count all the objects and enter the total:
            </div>
            
            <div class="captcha-wrapper">
                <img src="captcha_simple.php?<?php echo time(); ?>" 
                     alt="CAPTCHA Challenge" 
                     class="captcha-image" 
                     id="captcha-img"
                     width="250"
                     height="75">
                <br>
                <button type="button" class="refresh-btn" onclick="refreshCaptcha()">
                    ↻ New Challenge
                </button>
            </div>
            
            <input type="text" 
                   name="captcha_answer" 
                   placeholder="Enter the total count" 
                   required 
                   autocomplete="off"
                   pattern="[0-9]+"
                   maxlength="2"
                   autofocus>
            
            <input type="submit" value="Verify Answer">
        </form>
        
        <div class="info-box">
            💡 <strong>Tip:</strong> Add your custom PNG images to <code>/glyphs/</code> directory
            <br>
            <small>Currently using: <code>captcha_simple.php</code> (change to <code>captcha_generator.php</code> for full version)</small>
        </div>
    </div>
    
    <script>
        function refreshCaptcha() {
            var img = document.getElementById('captcha-img');
            var btn = document.querySelector('.refresh-btn');
            
            // Add loading indicator
            btn.classList.add('loading');
            btn.disabled = true;
            
            // Update image source (using simple version)
            img.src = 'captcha_simple.php?' + Math.random();
            
            // Remove loading indicator after image loads
            img.onload = function() {
                btn.classList.remove('loading');
                btn.disabled = false;
            };
            
            // Clear the input field
            document.querySelector('input[name="captcha_answer"]').value = '';
        }
        
        // Auto-refresh on error
        <?php if ($messageClass === 'error'): ?>
        setTimeout(function() {
            refreshCaptcha();
        }, 500);
        <?php endif; ?>
    </script>
</body>
</html>