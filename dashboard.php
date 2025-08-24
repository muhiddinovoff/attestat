<?php
require_once 'includes/config.php';

// Require login
requireLogin();

$db = Database::getInstance();
$user_id = $_SESSION['user_id'];
$user_role = $_SESSION['user_role'];

// Get user's quizzes and attempts
$user_quizzes = [];
$user_attempts = [];

if ($user_role === 'creator') {
    // Get quizzes created by user
    $user_quizzes = $db->fetchAll(
        "SELECT q.*, COUNT(DISTINCT qa.id) as attempt_count, AVG(qa.score) as avg_score 
         FROM quizzes q 
         LEFT JOIN quiz_attempts qa ON q.id = qa.quiz_id 
         WHERE q.creator_id = ? 
         GROUP BY q.id 
         ORDER BY q.created_at DESC",
        [$user_id]
    );
} else {
    // Get quiz attempts by participant
    $user_attempts = $db->fetchAll(
        "SELECT qa.*, q.title, q.quiz_code, q.duration_minutes 
         FROM quiz_attempts qa 
         JOIN quizzes q ON qa.quiz_id = q.id 
         WHERE qa.participant_id = ? 
         ORDER BY qa.start_time DESC",
        [$user_id]
    );
}

// Get recent activity
$recent_activity = $db->fetchAll(
    "SELECT 'quiz_created' as type, q.title, q.created_at, q.quiz_code 
     FROM quizzes q 
     WHERE q.creator_id = ? 
     UNION ALL 
     SELECT 'quiz_taken' as type, q.title, qa.start_time as created_at, q.quiz_code 
     FROM quiz_attempts qa 
     JOIN quizzes q ON qa.quiz_id = q.id 
     WHERE qa.participant_id = ? 
     ORDER BY created_at DESC 
     LIMIT 10",
    [$user_id, $user_id]
);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - <?php echo APP_NAME; ?></title>
    <link rel="stylesheet" href="css/style.css">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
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
                    <a href="dashboard.php" class="active">Dashboard</a>
                    <?php if ($user_role === 'creator'): ?>
                        <a href="create-quiz.php">Create Quiz</a>
                    <?php endif; ?>
                    <a href="join-quiz.php">Join Quiz</a>
                    <a href="profile.php">Profile</a>
                    <a href="logout.php" class="btn btn-secondary">Logout</a>
                </div>
            </div>
        </div>
    </nav>

    <div class="container">
        <main class="dashboard">
            <div class="dashboard-header">
                <h1>Welcome back, <?php echo htmlspecialchars($_SESSION['username']); ?>!</h1>
                <p>Here's what's happening with your quizzes</p>
            </div>

            <?php if ($user_role === 'creator'): ?>
                <!-- Creator Dashboard -->
                <div class="dashboard-grid">
                    <div class="dashboard-card">
                        <h3><i class="fas fa-plus-circle"></i> Create New Quiz</h3>
                        <p>Start building a new quiz for your students</p>
                        <div class="dashboard-actions">
                            <a href="create-quiz.php" class="btn btn-primary">Create Quiz</a>
                        </div>
                    </div>

                    <div class="dashboard-card">
                        <h3><i class="fas fa-chart-bar"></i> Quiz Statistics</h3>
                        <p>Total Quizzes: <strong><?php echo count($user_quizzes); ?></strong></p>
                        <p>Total Attempts: <strong><?php echo array_sum(array_column($user_quizzes, 'attempt_count')); ?></strong></p>
                        <div class="dashboard-actions">
                            <a href="analytics.php" class="btn btn-secondary">View Analytics</a>
                        </div>
                    </div>

                    <div class="dashboard-card">
                        <h3><i class="fas fa-users"></i> Manage Participants</h3>
                        <p>View and manage quiz results and participant performance</p>
                        <div class="dashboard-actions">
                            <a href="participants.php" class="btn btn-secondary">View Participants</a>
                        </div>
                    </div>
                </div>

                <!-- Creator's Quizzes -->
                <?php if (!empty($user_quizzes)): ?>
                    <div class="dashboard-section">
                        <h2>Your Quizzes</h2>
                        <div class="quizzes-grid">
                            <?php foreach ($user_quizzes as $quiz): ?>
                                <div class="quiz-card">
                                    <div class="quiz-header">
                                        <h3><?php echo htmlspecialchars($quiz['title']); ?></h3>
                                        <span class="quiz-code"><?php echo $quiz['quiz_code']; ?></span>
                                    </div>
                                    <p class="quiz-description"><?php echo htmlspecialchars($quiz['description'] ?? ''); ?></p>
                                    <div class="quiz-stats">
                                        <span><i class="fas fa-clock"></i> <?php echo $quiz['duration_minutes']; ?> min</span>
                                        <span><i class="fas fa-users"></i> <?php echo $quiz['attempt_count']; ?> attempts</span>
                                        <?php if ($quiz['avg_score']): ?>
                                            <span><i class="fas fa-star"></i> <?php echo round($quiz['avg_score'], 1); ?> avg</span>
                                        <?php endif; ?>
                                    </div>
                                    <div class="quiz-actions">
                                        <a href="edit-quiz.php?id=<?php echo $quiz['id']; ?>" class="btn btn-secondary">Edit</a>
                                        <a href="quiz-results.php?quiz_id=<?php echo $quiz['id']; ?>" class="btn btn-primary">View Results</a>
                                        <button onclick="copyQuizCode('<?php echo $quiz['quiz_code']; ?>')" class="btn btn-secondary">Copy Code</button>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php else: ?>
                    <div class="dashboard-section text-center">
                        <h2>No Quizzes Yet</h2>
                        <p>Create your first quiz to get started!</p>
                        <a href="create-quiz.php" class="btn btn-primary">Create Your First Quiz</a>
                    </div>
                <?php endif; ?>

            <?php else: ?>
                <!-- Participant Dashboard -->
                <div class="dashboard-grid">
                    <div class="dashboard-card">
                        <h3><i class="fas fa-search"></i> Join Quiz</h3>
                        <p>Enter a quiz code to participate</p>
                        <div class="dashboard-actions">
                            <a href="join-quiz.php" class="btn btn-primary">Join Quiz</a>
                        </div>
                    </div>

                    <div class="dashboard-card">
                        <h3><i class="fas fa-history"></i> Quiz History</h3>
                        <p>Total Quizzes Taken: <strong><?php echo count($user_attempts); ?></strong></p>
                        <p>Average Score: <strong><?php echo count($user_attempts) > 0 ? round(array_sum(array_column($user_attempts, 'score')) / count($user_attempts), 1) : 0; ?></strong></p>
                        <div class="dashboard-actions">
                            <a href="quiz-history.php" class="btn btn-secondary">View History</a>
                        </div>
                    </div>

                    <div class="dashboard-card">
                        <h3><i class="fas fa-trophy"></i> Performance</h3>
                        <p>Track your progress and improve your scores</p>
                        <div class="dashboard-actions">
                            <a href="performance.php" class="btn btn-secondary">View Performance</a>
                        </div>
                    </div>
                </div>

                <!-- Participant's Quiz Attempts -->
                <?php if (!empty($user_attempts)): ?>
                    <div class="dashboard-section">
                        <h2>Recent Quiz Attempts</h2>
                        <div class="attempts-grid">
                            <?php foreach ($user_attempts as $attempt): ?>
                                <div class="attempt-card">
                                    <div class="attempt-header">
                                        <h3><?php echo htmlspecialchars($attempt['title']); ?></h3>
                                        <span class="attempt-status <?php echo $attempt['status']; ?>"><?php echo ucfirst($attempt['status']); ?></span>
                                    </div>
                                    <div class="attempt-info">
                                        <span><i class="fas fa-code"></i> <?php echo $attempt['quiz_code']; ?></span>
                                        <span><i class="fas fa-calendar"></i> <?php echo date('M j, Y', strtotime($attempt['start_time'])); ?></span>
                                        <?php if ($attempt['status'] === 'completed'): ?>
                                            <span><i class="fas fa-star"></i> Score: <?php echo $attempt['score']; ?>/<?php echo $attempt['total_points']; ?></span>
                                        <?php endif; ?>
                                    </div>
                                    <div class="attempt-actions">
                                        <?php if ($attempt['status'] === 'completed'): ?>
                                            <a href="quiz-results.php?attempt=<?php echo $attempt['id']; ?>" class="btn btn-primary">View Results</a>
                                        <?php else: ?>
                                            <a href="continue-quiz.php?attempt=<?php echo $attempt['id']; ?>" class="btn btn-secondary">Continue Quiz</a>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php else: ?>
                    <div class="dashboard-section text-center">
                        <h2>No Quiz Attempts Yet</h2>
                        <p>Join a quiz to get started!</p>
                        <a href="join-quiz.php" class="btn btn-primary">Join Your First Quiz</a>
                    </div>
                <?php endif; ?>
            <?php endif; ?>

            <!-- Recent Activity -->
            <?php if (!empty($recent_activity)): ?>
                <div class="dashboard-section">
                    <h2>Recent Activity</h2>
                    <div class="activity-list">
                        <?php foreach ($recent_activity as $activity): ?>
                            <div class="activity-item">
                                <div class="activity-icon">
                                    <?php if ($activity['type'] === 'quiz_created'): ?>
                                        <i class="fas fa-plus-circle text-success"></i>
                                    <?php else: ?>
                                        <i class="fas fa-play-circle text-primary"></i>
                                    <?php endif; ?>
                                </div>
                                <div class="activity-content">
                                    <p>
                                        <?php if ($activity['type'] === 'quiz_created'): ?>
                                            Created quiz "<strong><?php echo htmlspecialchars($activity['title']); ?></strong>"
                                        <?php else: ?>
                                            Took quiz "<strong><?php echo htmlspecialchars($activity['title']); ?></strong>"
                                        <?php endif; ?>
                                    </p>
                                    <small><?php echo date('M j, Y g:i A', strtotime($activity['created_at'])); ?></small>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>
        </main>

        <footer>
            <p>&copy; 2024 <?php echo APP_NAME; ?>. All rights reserved.</p>
        </footer>
    </div>

    <script src="js/main.js"></script>
    <script>
        function copyQuizCode(code) {
            copyToClipboard(code);
        }
    </script>
</body>
</html>
