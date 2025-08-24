<?php
require_once 'includes/config.php';

$error = '';
$quiz = null;
$quiz_code = '';

// Handle quiz code input
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $quiz_code = strtoupper(trim($_POST['quiz_code']));
    
    if (empty($quiz_code)) {
        $error = 'Please enter a quiz code';
    } else {
        try {
            $db = Database::getInstance();
            $quiz = $db->fetch(
                "SELECT q.*, u.username as creator_name, COUNT(qu.id) as question_count 
                 FROM quizzes q 
                 JOIN users u ON q.creator_id = u.id 
                 LEFT JOIN questions qu ON q.id = qu.quiz_id 
                 WHERE q.quiz_code = ? AND q.is_active = 1 
                 GROUP BY q.id",
                [$quiz_code]
            );
            
            if (!$quiz) {
                $error = 'Quiz not found or inactive. Please check the code.';
            }
        } catch (Exception $e) {
            $error = 'An error occurred. Please try again.';
        }
    }
}

// Handle starting the quiz
if (isset($_POST['start_quiz']) && $quiz) {
    try {
        $db = Database::getInstance();
        
        // Check if user is logged in
        if (!isLoggedIn()) {
            // Create temporary session for anonymous users
            $_SESSION['temp_user_id'] = 'temp_' . uniqid();
            $_SESSION['temp_username'] = 'Anonymous_' . substr(uniqid(), -4);
        }
        
        $user_id = isLoggedIn() ? $_SESSION['user_id'] : $_SESSION['temp_user_id'];
        
        // Check if user already has an attempt for this quiz
        $existing_attempt = $db->fetch(
            "SELECT id, status FROM quiz_attempts WHERE quiz_id = ? AND participant_id = ?",
            [$quiz['id'], $user_id]
        );
        
        if ($existing_attempt) {
            if ($existing_attempt['status'] === 'completed') {
                $error = 'You have already completed this quiz.';
            } else {
                // Continue existing attempt
                redirect("take-quiz.php?attempt={$existing_attempt['id']}");
            }
        } else {
            // Create new attempt
            $db->query(
                "INSERT INTO quiz_attempts (quiz_id, participant_id, total_points) VALUES (?, ?, ?)",
                [$quiz['id'], $user_id, $quiz['question_count']]
            );
            
            $attempt_id = $db->lastInsertId();
            redirect("take-quiz.php?attempt={$attempt_id}");
        }
        
    } catch (Exception $e) {
        $error = 'An error occurred while starting the quiz. Please try again.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Join Quiz - <?php echo APP_NAME; ?></title>
    <link rel="stylesheet" href="css/style.css">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        .quiz-info {
            background: var(--bg-color);
            border-radius: 16px;
            padding: 40px;
            margin: 40px auto;
            max-width: 600px;
            box-shadow: var(--shadow);
            text-align: center;
        }
        
        .quiz-info h2 {
            color: var(--primary-color);
            margin-bottom: 20px;
            font-size: 2rem;
        }
        
        .quiz-details {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            gap: 20px;
            margin: 30px 0;
        }
        
        .quiz-detail {
            text-align: center;
            padding: 20px;
            background: var(--bg-light);
            border-radius: 12px;
        }
        
        .quiz-detail i {
            font-size: 2rem;
            color: var(--primary-color);
            margin-bottom: 10px;
        }
        
        .quiz-detail h4 {
            margin-bottom: 5px;
            color: var(--text-color);
        }
        
        .quiz-detail p {
            color: var(--text-light);
            font-size: 0.9rem;
        }
        
        .start-quiz-form {
            margin-top: 30px;
        }
        
        .anonymous-notice {
            background: var(--bg-light);
            border: 1px solid var(--border-color);
            border-radius: 8px;
            padding: 15px;
            margin: 20px 0;
            font-size: 0.9rem;
            color: var(--text-light);
        }
        
        .anonymous-notice i {
            color: var(--accent-color);
            margin-right: 8px;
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
                    <?php if (isLoggedIn()): ?>
                        <a href="dashboard.php">Dashboard</a>
                        <a href="join-quiz.php" class="active">Join Quiz</a>
                        <a href="profile.php">Profile</a>
                        <a href="logout.php" class="btn btn-secondary">Logout</a>
                    <?php else: ?>
                        <a href="login.php">Login</a>
                        <a href="register.php">Register</a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </nav>

    <div class="container">
        <main>
            <?php if (!$quiz): ?>
                <!-- Quiz Code Input Form -->
                <div class="form-container">
                    <h2><i class="fas fa-sign-in-alt"></i> Join a Quiz</h2>
                    
                    <?php if ($error): ?>
                        <div class="alert alert-error"><?php echo $error; ?></div>
                    <?php endif; ?>
                    
                    <form method="POST" action="join-quiz.php">
                        <div class="form-group">
                            <label for="quiz_code">Quiz Code</label>
                            <input type="text" id="quiz_code" name="quiz_code" required 
                                   value="<?php echo htmlspecialchars($quiz_code); ?>"
                                   placeholder="Enter the quiz code" maxlength="10" 
                                   pattern="[A-Z0-9]+" title="Quiz code should contain only uppercase letters and numbers">
                            <small>Enter the code provided by your teacher or quiz creator</small>
                        </div>
                        
                        <div class="form-actions">
                            <button type="submit" class="btn btn-primary">Find Quiz</button>
                        </div>
                    </form>
                    
                    <div class="form-footer text-center mt-30">
                        <p><a href="index.php">← Back to Home</a></p>
                    </div>
                </div>
                
            <?php else: ?>
                <!-- Quiz Information and Start Button -->
                <div class="quiz-info">
                    <h2><i class="fas fa-question-circle"></i> <?php echo htmlspecialchars($quiz['title']); ?></h2>
                    <p class="quiz-description"><?php echo htmlspecialchars($quiz['description']); ?></p>
                    
                    <div class="quiz-details">
                        <div class="quiz-detail">
                            <i class="fas fa-user"></i>
                            <h4>Created by</h4>
                            <p><?php echo htmlspecialchars($quiz['creator_name']); ?></p>
                        </div>
                        
                        <div class="quiz-detail">
                            <i class="fas fa-clock"></i>
                            <h4>Duration</h4>
                            <p><?php echo $quiz['duration_minutes']; ?> minutes</p>
                        </div>
                        
                        <div class="quiz-detail">
                            <i class="fas fa-list"></i>
                            <h4>Questions</h4>
                            <p><?php echo $quiz['question_count']; ?> questions</p>
                        </div>
                        
                        <div class="quiz-detail">
                            <i class="fas fa-code"></i>
                            <h4>Quiz Code</h4>
                            <p><?php echo $quiz['quiz_code']; ?></p>
                        </div>
                    </div>
                    
                    <?php if (!isLoggedIn()): ?>
                        <div class="anonymous-notice">
                            <i class="fas fa-info-circle"></i>
                            <strong>Note:</strong> You're taking this quiz as a guest. Your results will be saved but you won't be able to view them later unless you create an account.
                        </div>
                    <?php endif; ?>
                    
                    <form method="POST" action="join-quiz.php" class="start-quiz-form">
                        <input type="hidden" name="quiz_code" value="<?php echo htmlspecialchars($quiz['quiz_code']); ?>">
                        <button type="submit" name="start_quiz" class="btn btn-primary btn-lg">
                            <i class="fas fa-play"></i> Start Quiz
                        </button>
                    </form>
                    
                    <div class="quiz-actions mt-30">
                        <a href="join-quiz.php" class="btn btn-secondary">Join Different Quiz</a>
                        <a href="index.php" class="btn btn-secondary">Back to Home</a>
                    </div>
                </div>
            <?php endif; ?>
        </main>

        <footer>
            <p>&copy; 2024 <?php echo APP_NAME; ?>. All rights reserved.</p>
        </footer>
    </div>

    <script src="js/main.js"></script>
</body>
</html>
