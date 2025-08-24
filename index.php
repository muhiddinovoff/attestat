<?php
require_once 'includes/config.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo APP_NAME; ?> - Easy Quiz Creation & Participation</title>
    <link rel="stylesheet" href="css/style.css">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
</head>
<body>
    <div class="container">
        <header class="hero">
            <div class="hero-content">
                <h1><i class="fas fa-question-circle"></i> <?php echo APP_NAME; ?></h1>
                <p class="hero-subtitle">Create, share, and take quizzes in minutes!</p>
                <div class="hero-buttons">
                    <a href="login.php" class="btn btn-primary">Login</a>
                    <a href="register.php" class="btn btn-secondary">Register</a>
                </div>
            </div>
        </header>

        <main>
            <section class="join-quiz">
                <div class="join-quiz-content">
                    <h2>Join a Quiz</h2>
                    <p>Enter the quiz code to participate</p>
                    <form action="join-quiz.php" method="POST" class="join-form">
                        <div class="input-group">
                            <input type="text" name="quiz_code" placeholder="Enter Quiz Code" required maxlength="10" pattern="[A-Z0-9]+" title="Quiz code should contain only uppercase letters and numbers">
                            <button type="submit" class="btn btn-primary">Join Quiz</button>
                        </div>
                    </form>
                </div>
            </section>

            <section class="features">
                <h2>Why Choose Easy Quizzy?</h2>
                <div class="features-grid">
                    <div class="feature-card">
                        <i class="fas fa-rocket"></i>
                        <h3>Quick Setup</h3>
                        <p>Create quizzes in minutes with our intuitive interface</p>
                    </div>
                    <div class="feature-card">
                        <i class="fas fa-users"></i>
                        <h3>Easy Sharing</h3>
                        <p>Share quizzes with a simple code or link</p>
                    </div>
                    <div class="feature-card">
                        <i class="fas fa-chart-bar"></i>
                        <h3>Instant Results</h3>
                        <p>Get immediate feedback and scoring</p>
                    </div>
                    <div class="feature-card">
                        <i class="fas fa-mobile-alt"></i>
                        <h3>Mobile Friendly</h3>
                        <p>Works perfectly on all devices</p>
                    </div>
                </div>
            </section>

            <section class="how-it-works">
                <h2>How It Works</h2>
                <div class="steps">
                    <div class="step">
                        <div class="step-number">1</div>
                        <h3>Create Quiz</h3>
                        <p>Teachers create quizzes with multiple choice questions</p>
                    </div>
                    <div class="step">
                        <div class="step-number">2</div>
                        <h3>Share Code</h3>
                        <p>Get a unique code to share with students</p>
                    </div>
                    <div class="step">
                        <div class="step-number">3</div>
                        <h3>Take Quiz</h3>
                        <p>Students enter the code and take the quiz</p>
                    </div>
                    <div class="step">
                        <div class="step-number">4</div>
                        <h3>Get Results</h3>
                        <p>Instant scoring and feedback for everyone</p>
                    </div>
                </div>
            </section>
        </main>

        <footer>
            <p>&copy; 2024 <?php echo APP_NAME; ?>. All rights reserved.</p>
        </footer>
    </div>

    <script src="js/main.js"></script>
</body>
</html>
