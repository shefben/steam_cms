<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Maintenance Mode - <?= htmlspecialchars(getSiteDisplayName()) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }

        .maintenance-card {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border: none;
            border-radius: 20px;
            box-shadow: 0 20px 40px rgba(0,0,0,0.1);
            max-width: 500px;
            width: 100%;
            margin: 2rem;
        }

        .maintenance-icon {
            font-size: 4rem;
            color: #667eea;
            margin-bottom: 1.5rem;
        }

        .maintenance-animation {
            animation: pulse 2s infinite;
        }

        @keyframes pulse {
            0% { transform: scale(1); }
            50% { transform: scale(1.05); }
            100% { transform: scale(1); }
        }

        .progress-bar {
            height: 8px;
            border-radius: 4px;
            background: linear-gradient(90deg, #667eea, #764ba2);
            animation: progress 3s infinite;
        }

        @keyframes progress {
            0% { width: 20%; }
            50% { width: 80%; }
            100% { width: 20%; }
        }

        .social-links a {
            color: #667eea;
            font-size: 1.5rem;
            margin: 0 0.5rem;
            transition: all 0.3s ease;
        }

        .social-links a:hover {
            color: #764ba2;
            transform: translateY(-2px);
        }
    </style>
</head>
<body>
    <div class="maintenance-card">
        <div class="card-body text-center p-5">
            <div class="maintenance-icon maintenance-animation">
                <i class="fas fa-tools"></i>
            </div>
            
            <h2 class="mb-3">Maintenance Mode</h2>
            <p class="lead text-muted mb-4">
                We're currently performing scheduled maintenance to improve your experience.
            </p>
            
            <div class="mb-4">
                <div class="progress" style="height: 8px;">
                    <div class="progress-bar" role="progressbar" style="width: 60%"></div>
                </div>
                <small class="text-muted d-block mt-2">Estimated completion: 60%</small>
            </div>
            
            <div class="row text-center mb-4">
                <div class="col-4">
                    <i class="fas fa-server fa-2x text-primary mb-2"></i>
                    <h6 class="text-muted">Server Updates</h6>
                </div>
                <div class="col-4">
                    <i class="fas fa-database fa-2x text-success mb-2"></i>
                    <h6 class="text-muted">Database Optimization</h6>
                </div>
                <div class="col-4">
                    <i class="fas fa-shield-alt fa-2x text-warning mb-2"></i>
                    <h6 class="text-muted">Security Enhancements</h6>
                </div>
            </div>
            
            <div class="alert alert-info" role="alert">
                <i class="fas fa-info-circle me-2"></i>
                <strong>What's being updated:</strong>
                <ul class="mb-0 mt-2 text-start">
                    <li>Enhanced DNS health monitoring</li>
                    <li>Improved user interface</li>
                    <li>New bulk operation features</li>
                    <li>Security improvements</li>
                </ul>
            </div>
            
            <p class="text-muted mb-4">
                We apologize for any inconvenience. The system will be back online shortly.
            </p>
            
            <div class="social-links mb-3">
                <a href="#" title="Follow us on Twitter">
                    <i class="fab fa-twitter"></i>
                </a>
                <a href="#" title="Join our Discord">
                    <i class="fab fa-discord"></i>
                </a>
                <a href="#" title="Email Support">
                    <i class="fas fa-envelope"></i>
                </a>
            </div>
            
            <small class="text-muted">
                <i class="fas fa-clock me-1"></i>
                Last updated: <?= date('M j, Y H:i') ?> UTC
            </small>
        </div>
    </div>

    <script>
        // Auto-refresh every 30 seconds
        setTimeout(function() {
            location.reload();
        }, 30000);

        // Add some interactivity
        document.addEventListener('DOMContentLoaded', function() {
            const progressBar = document.querySelector('.progress-bar');
            
            // Simulate progress updates
            setInterval(function() {
                const currentWidth = parseInt(progressBar.style.width);
                if (currentWidth < 95) {
                    progressBar.style.width = (currentWidth + Math.random() * 2) + '%';
                }
            }, 2000);
        });
    </script>
</body>
</html>
