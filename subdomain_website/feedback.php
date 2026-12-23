<?php
/**
 * User Feedback System
 * Author: MiniMax Agent
 */

// Explicitly load config first
if (!defined('DOMAIN')) {
    require_once 'config.php';
}

require_once 'includes/functions.php';
require_once 'includes/enhanced_functions.php';

startSession();

if (!isLoggedIn()) {
    redirect('index.php');
}

$user = getCurrentUser();

// Handle feedback submission
if ($_POST && isset($_POST['action']) && $_POST['action'] === 'submit_feedback') {
    $type = sanitizeInput($_POST['type']);
    $title = sanitizeInput($_POST['title']);
    $description = sanitizeInput($_POST['description']);
    
    $pdo = getDB();
    $stmt = $pdo->prepare("
        INSERT INTO user_feedback (user_id, type, title, description, ip_address) 
        VALUES (?, ?, ?, ?, ?)
    ");
    
    if ($stmt->execute([$user['id'], $type, $title, $description, getClientIP()])) {
        logAuditEvent('feedback_submitted', 'user_feedback', $pdo->lastInsertId(), null, [
            'type' => $type,
            'title' => $title
        ]);
        showMessage('Feedback submitted successfully! Thank you for your input.', 'success');
    } else {
        showMessage('Failed to submit feedback. Please try again.', 'error');
    }
}

// Get user's previous feedback
$pdo = getDB();
$stmt = $pdo->prepare("
    SELECT * FROM user_feedback 
    WHERE user_id = ? 
    ORDER BY created_at DESC 
    LIMIT 10
");
$stmt->execute([$user['id']]);
$user_feedback = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Submit feedback and feature requests">
    <meta name="theme-color" content="#667eea">
    <link rel="manifest" href="manifest.json">
    <title>Feedback - <?= htmlspecialchars(getSiteDisplayName()) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        .dashboard-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 30px 0;
        }
        .card {
            border: none;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
        }
        .feedback-card {
            transition: transform 0.3s ease;
        }
        .feedback-card:hover {
            transform: translateY(-2px);
        }
        .feedback-type-icon {
            font-size: 2rem;
            margin-bottom: 1rem;
        }
        .feedback-form {
            background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
            border-radius: 15px;
            padding: 30px;
        }
        .status-badge {
            font-size: 0.8em;
        }
    </style>
</head>
<body class="bg-light">
    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-primary">
        <div class="container">
            <a class="navbar-brand fw-bold" href="dashboard.php">
                <i class="fas fa-globe"></i> <?= htmlspecialchars(getSiteDisplayName()) ?>
            </a>
            <div class="navbar-nav ms-auto">
                <a class="nav-link" href="dashboard.php">
                    <i class="fas fa-tachometer-alt"></i> Dashboard
                </a>
                <a class="nav-link" href="bulk_operations.php">
                    <i class="fas fa-layer-group"></i> Bulk Operations
                </a>
                <a class="nav-link" href="backup_export.php">
                    <i class="fas fa-download"></i> Backup
                </a>
                <?php if (isAdmin()): ?>
                <a class="nav-link" href="admin/dashboard.php">
                    <i class="fas fa-shield-alt"></i> Admin Panel
                </a>
                <?php endif; ?>
                <span class="navbar-text me-3">
                    <i class="fas fa-user"></i> <?= htmlspecialchars($user['username']) ?>
                </span>
                <a class="nav-link" href="logout.php">
                    <i class="fas fa-sign-out-alt"></i> Logout
                </a>
            </div>
        </div>
    </nav>

    <!-- Header -->
    <div class="dashboard-header">
        <div class="container">
            <h1><i class="fas fa-comments"></i> User Feedback</h1>
            <p class="mb-0">Help us improve by sharing your thoughts and suggestions</p>
        </div>
    </div>

    <div class="container mt-4">
        <?php displayMessage(); ?>
        
        <div class="row">
            <!-- Feedback Types -->
            <div class="col-lg-4 mb-4">
                <div class="row g-3">
                    <div class="col-6">
                        <div class="card feedback-card text-center h-100">
                            <div class="card-body">
                                <i class="fas fa-bug text-danger feedback-type-icon"></i>
                                <h6>Bug Report</h6>
                                <p class="small text-muted">Report issues or problems</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-6">
                        <div class="card feedback-card text-center h-100">
                            <div class="card-body">
                                <i class="fas fa-lightbulb text-warning feedback-type-icon"></i>
                                <h6>Feature Request</h6>
                                <p class="small text-muted">Suggest new features</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-6">
                        <div class="card feedback-card text-center h-100">
                            <div class="card-body">
                                <i class="fas fa-chart-line text-success feedback-type-icon"></i>
                                <h6>Improvement</h6>
                                <p class="small text-muted">Suggest enhancements</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-6">
                        <div class="card feedback-card text-center h-100">
                            <div class="card-body">
                                <i class="fas fa-question-circle text-info feedback-type-icon"></i>
                                <h6>Question</h6>
                                <p class="small text-muted">Ask for help or clarification</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Feedback Form -->
            <div class="col-lg-8">
                <div class="feedback-form">
                    <h5><i class="fas fa-edit"></i> Submit Feedback</h5>
                    <form method="POST">
                        <input type="hidden" name="action" value="submit_feedback">
                        
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Feedback Type</label>
                                <select class="form-select" name="type" required>
                                    <option value="">Select type...</option>
                                    <option value="bug">🐛 Bug Report</option>
                                    <option value="feature">💡 Feature Request</option>
                                    <option value="improvement">📈 Improvement</option>
                                    <option value="question">❓ Question</option>
                                </select>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Priority</label>
                                <select class="form-select" name="priority">
                                    <option value="low">Low</option>
                                    <option value="medium" selected>Medium</option>
                                    <option value="high">High</option>
                                </select>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Title</label>
                            <input type="text" class="form-control" name="title" 
                                   placeholder="Brief description of your feedback" required>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Description</label>
                            <textarea class="form-control" name="description" rows="6" 
                                      placeholder="Please provide detailed information about your feedback. For bugs, include steps to reproduce. For features, describe what you'd like to see." required></textarea>
                        </div>
                        
                        <div class="alert alert-info">
                            <i class="fas fa-info-circle"></i>
                            <strong>Note:</strong> Your feedback helps us improve the platform. 
                            We review all submissions and may contact you for additional information.
                        </div>
                        
                        <button type="submit" class="btn btn-primary btn-lg">
                            <i class="fas fa-paper-plane"></i> Submit Feedback
                        </button>
                    </form>
                </div>
            </div>
        </div>
        
        <!-- Previous Feedback -->
        <?php if (!empty($user_feedback)): ?>
        <div class="card mt-4">
            <div class="card-header">
                <h5><i class="fas fa-history"></i> Your Previous Feedback</h5>
            </div>
            <div class="card-body">
                <div class="row g-3">
                    <?php foreach ($user_feedback as $feedback): ?>
                    <div class="col-md-6">
                        <div class="card">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-start mb-2">
                                    <h6 class="card-title"><?= htmlspecialchars($feedback['title']) ?></h6>
                                    <span class="badge bg-<?= 
                                        $feedback['status'] === 'resolved' ? 'success' : 
                                        ($feedback['status'] === 'in_progress' ? 'warning' : 'secondary') 
                                    ?> status-badge">
                                        <?= ucfirst($feedback['status']) ?>
                                    </span>
                                </div>
                                <p class="card-text small text-muted">
                                    <?= htmlspecialchars(substr($feedback['description'], 0, 100)) ?>
                                    <?= strlen($feedback['description']) > 100 ? '...' : '' ?>
                                </p>
                                <div class="d-flex justify-content-between align-items-center">
                                    <span class="badge bg-<?= 
                                        $feedback['type'] === 'bug' ? 'danger' : 
                                        ($feedback['type'] === 'feature' ? 'warning' : 
                                        ($feedback['type'] === 'improvement' ? 'success' : 'info')) 
                                    ?>">
                                        <?= ucfirst($feedback['type']) ?>
                                    </span>
                                    <small class="text-muted">
                                        <?= date('M d, Y', strtotime($feedback['created_at'])) ?>
                                    </small>
                                </div>
                                <?php if ($feedback['admin_response']): ?>
                                <div class="mt-2 p-2 bg-light rounded">
                                    <small class="text-success">
                                        <i class="fas fa-reply"></i> Admin Response:
                                    </small>
                                    <div class="small"><?= htmlspecialchars($feedback['admin_response']) ?></div>
                                </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
        <?php endif; ?>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Auto-select feedback type when clicking on cards
        document.querySelectorAll('.feedback-card').forEach(card => {
            card.addEventListener('click', function() {
                const icons = this.querySelector('i');
                let type = '';
                
                if (icons.classList.contains('fa-bug')) type = 'bug';
                else if (icons.classList.contains('fa-lightbulb')) type = 'feature';
                else if (icons.classList.contains('fa-chart-line')) type = 'improvement';
                else if (icons.classList.contains('fa-question-circle')) type = 'question';
                
                if (type) {
                    document.querySelector('select[name="type"]').value = type;
                    // Highlight selected card
                    document.querySelectorAll('.feedback-card').forEach(c => c.style.borderColor = '');
                    this.style.borderColor = '#007bff';
                    this.style.borderWidth = '2px';
                }
            });
        });
    </script>
</body>
</html>
