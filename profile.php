<?php
require_once 'includes/config.php';

// Require login
requireLogin();

$db = Database::getInstance();
$user_id = $_SESSION['user_id'];
$error = '';
$success = '';

// Get user data
$user = $db->fetch(
    "SELECT id, username, email, role, created_at FROM users WHERE id = ?",
    [$user_id]
);

if (!$user) {
    redirect('logout.php');
}

// Handle profile update
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = sanitizeInput($_POST['username']);
    $email = sanitizeInput($_POST['email']);
    $current_password = $_POST['current_password'];
    $new_password = $_POST['new_password'];
    $confirm_password = $_POST['confirm_password'];
    
    // Validation
    if (empty($username) || empty($email)) {
        $error = 'Username and email are required.';
    } elseif (strlen($username) < 3) {
        $error = 'Username must be at least 3 characters long.';
    } else {
        try {
            // Check if username/email already exists (excluding current user)
            $existing_user = $db->fetch(
                "SELECT id FROM users WHERE (username = ? OR email = ?) AND id != ?",
                [$username, $email, $user_id]
            );
            
            if ($existing_user) {
                $error = 'Username or email already exists.';
            } else {
                // Update basic info
                $db->query(
                    "UPDATE users SET username = ?, email = ? WHERE id = ?",
                    [$username, $email, $user_id]
                );
                
                // Update password if provided
                if (!empty($current_password) && !empty($new_password)) {
                    // Verify current password
                    $current_user = $db->fetch(
                        "SELECT password_hash FROM users WHERE id = ?",
                        [$user_id]
                    );
                    
                    if (password_verify($current_password, $current_user['password_hash'])) {
                        if ($new_password === $confirm_password) {
                            if (strlen($new_password) >= 6) {
                                $new_password_hash = password_hash($new_password, PASSWORD_DEFAULT);
                                $db->query(
                                    "UPDATE users SET password_hash = ? WHERE id = ?",
                                    [$new_password_hash, $user_id]
                                );
                                $success = 'Profile and password updated successfully!';
                            } else {
                                $error = 'New password must be at least 6 characters long.';
                            }
                        } else {
                            $error = 'New passwords do not match.';
                        }
                    } else {
                        $error = 'Current password is incorrect.';
                    }
                } else {
                    $success = 'Profile updated successfully!';
                }
                
                // Update session data
                $_SESSION['username'] = $username;
                $_SESSION['email'] = $email;
                
                // Refresh user data
                $user = $db->fetch(
                    "SELECT id, username, email, role, created_at FROM users WHERE id = ?",
                    [$user_id]
                );
            }
        } catch (Exception $e) {
            $error = 'An error occurred while updating your profile. Please try again.';
        }
    }
}

// Get user statistics
$stats = [];
if ($user['role'] === 'creator') {
    $stats = $db->fetch(
        "SELECT COUNT(*) as total_quizzes, 
                SUM(CASE WHEN is_active = 1 THEN 1 ELSE 0 END) as active_quizzes
         FROM quizzes WHERE creator_id = ?",
        [$user_id]
    );
} else {
    $stats = $db->fetch(
        "SELECT COUNT(*) as total_attempts,
                AVG(score) as avg_score,
                SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) as completed_quizzes
         FROM quiz_attempts WHERE participant_id = ?",
        [$user_id]
    );
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profile - <?php echo APP_NAME; ?></title>
    <link rel="stylesheet" href="css/style.css">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        .profile-container {
            max-width: 800px;
            margin: 0 auto;
        }
        
        .profile-header {
            background: var(--bg-color);
            border-radius: 16px;
            padding: 30px;
            margin-bottom: 30px;
            box-shadow: var(--shadow);
            text-align: center;
        }
        
        .profile-avatar {
            width: 100px;
            height: 100px;
            background: var(--primary-color);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 20px;
            font-size: 2.5rem;
            color: white;
        }
        
        .profile-stats {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            gap: 20px;
            margin: 30px 0;
        }
        
        .stat-card {
            background: var(--bg-light);
            padding: 20px;
            border-radius: 12px;
            text-align: center;
        }
        
        .stat-number {
            font-size: 2rem;
            font-weight: 700;
            color: var(--primary-color);
            margin-bottom: 5px;
        }
        
        .stat-label {
            color: var(--text-light);
            font-size: 0.9rem;
        }
        
        .profile-form {
            background: var(--bg-color);
            border-radius: 16px;
            padding: 30px;
            box-shadow: var(--shadow);
        }
        
        .form-section {
            margin-bottom: 30px;
            padding-bottom: 20px;
            border-bottom: 1px solid var(--border-color);
        }
        
        .form-section:last-child {
            border-bottom: none;
            margin-bottom: 0;
            padding-bottom: 0;
        }
        
        .form-section h3 {
            color: var(--primary-color);
            margin-bottom: 20px;
            font-size: 1.25rem;
        }
        
        .password-fields {
            background: var(--bg-light);
            padding: 20px;
            border-radius: 12px;
            margin-top: 15px;
        }
    </style>
</head>
<body>
    <!-- Navigation -->
    <nav class="nav">
        <div class="container">
            <div class="nav-container">
                <a href="index.php" class="nav-logo">
                    <i class="fas fa-question-circle"></i> <?php echo APP_NAME; ?>
                </a>
                <div class="nav-menu">
                    <a href="dashboard.php">Dashboard</a>
                    <?php if ($user['role'] === 'creator'): ?>
                        <a href="create-quiz.php">Create Quiz</a>
                    <?php endif; ?>
                    <a href="join-quiz.php">Join Quiz</a>
                    <a href="profile.php" class="active">Profile</a>
                    <a href="logout.php" class="btn btn-secondary">Logout</a>
                </div>
            </div>
        </div>
    </nav>

    <div class="container">
        <main class="profile-container">
            <div class="profile-header">
                <div class="profile-avatar">
                    <i class="fas fa-user"></i>
                </div>
                <h1><?php echo htmlspecialchars($user['username']); ?></h1>
                <p class="text-light"><?php echo ucfirst($user['role']); ?> • Member since <?php echo date('M Y', strtotime($user['created_at'])); ?></p>
            </div>

            <!-- User Statistics -->
            <div class="profile-stats">
                <?php if ($user['role'] === 'creator'): ?>
                    <div class="stat-card">
                        <div class="stat-number"><?php echo $stats['total_quizzes'] ?? 0; ?></div>
                        <div class="stat-label">Total Quizzes</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-number"><?php echo $stats['active_quizzes'] ?? 0; ?></div>
                        <div class="stat-label">Active Quizzes</div>
                    </div>
                <?php else: ?>
                    <div class="stat-card">
                        <div class="stat-number"><?php echo $stats['total_attempts'] ?? 0; ?></div>
                        <div class="stat-label">Quiz Attempts</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-number"><?php echo $stats['completed_quizzes'] ?? 0; ?></div>
                        <div class="stat-label">Completed</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-number"><?php echo $stats['avg_score'] ? round($stats['avg_score'], 1) : 0; ?></div>
                        <div class="stat-label">Avg Score</div>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Profile Form -->
            <div class="profile-form">
                <h2><i class="fas fa-user-edit"></i> Edit Profile</h2>
                
                <?php if ($error): ?>
                    <div class="alert alert-error"><?php echo $error; ?></div>
                <?php endif; ?>
                
                <?php if ($success): ?>
                    <div class="alert alert-success"><?php echo $success; ?></div>
                <?php endif; ?>
                
                <form method="POST" action="profile.php">
                    <!-- Basic Information -->
                    <div class="form-section">
                        <h3>Basic Information</h3>
                        
                        <div class="form-group">
                            <label for="username">Username</label>
                            <input type="text" id="username" name="username" 
                                   value="<?php echo htmlspecialchars($user['username']); ?>" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="email">Email Address</label>
                            <input type="email" id="email" name="email" 
                                   value="<?php echo htmlspecialchars($user['email']); ?>" required>
                        </div>
                    </div>
                    
                    <!-- Change Password -->
                    <div class="form-section">
                        <h3>Change Password</h3>
                        <p class="text-light">Leave blank if you don't want to change your password.</p>
                        
                        <div class="password-fields">
                            <div class="form-group">
                                <label for="current_password">Current Password</label>
                                <input type="password" id="current_password" name="current_password" 
                                       placeholder="Enter your current password">
                            </div>
                            
                            <div class="form-group">
                                <label for="new_password">New Password</label>
                                <input type="password" id="new_password" name="new_password" 
                                       placeholder="Enter new password (min 6 characters)">
                            </div>
                            
                            <div class="form-group">
                                <label for="confirm_password">Confirm New Password</label>
                                <input type="password" id="confirm_password" name="confirm_password" 
                                       placeholder="Confirm your new password">
                            </div>
                        </div>
                    </div>
                    
                    <!-- Account Information -->
                    <div class="form-section">
                        <h3>Account Information</h3>
                        
                        <div class="form-group">
                            <label>Account Type</label>
                            <input type="text" value="<?php echo ucfirst($user['role']); ?>" readonly 
                                   style="background: var(--bg-light); cursor: not-allowed;">
                            <small>Account type cannot be changed. Contact support if needed.</small>
                        </div>
                        
                        <div class="form-group">
                            <label>Member Since</label>
                            <input type="text" value="<?php echo date('F j, Y', strtotime($user['created_at'])); ?>" readonly 
                                   style="background: var(--bg-light); cursor: not-allowed;">
                        </div>
                    </div>
                    
                    <div class="form-actions">
                        <button type="submit" class="btn btn-primary">Update Profile</button>
                        <a href="dashboard.php" class="btn btn-secondary">Cancel</a>
                    </div>
                </form>
            </div>
        </main>

        <footer>
            <p>&copy; 2024 <?php echo APP_NAME; ?>. All rights reserved.</p>
        </footer>
    </div>

    <script src="js/main.js"></script>
</body>
</html>
