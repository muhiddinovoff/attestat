<?php
require_once 'includes/config.php';

// Require creator role
requireCreator();

$error = '';
$success = '';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = sanitizeInput($_POST['title']);
    $description = sanitizeInput($_POST['description']);
    $duration = (int)$_POST['duration'];
    
    if (empty($title) || empty($description) || $duration <= 0) {
        $error = 'Please fill in all fields correctly';
    } else {
        try {
            $db = Database::getInstance();
            
            // Generate unique quiz code
            do {
                $quiz_code = generateQuizCode();
                $existing = $db->fetch("SELECT id FROM quizzes WHERE quiz_code = ?", [$quiz_code]);
            } while ($existing);
            
            // Create quiz
            $db->query(
                "INSERT INTO quizzes (creator_id, title, description, duration_minutes, quiz_code) VALUES (?, ?, ?, ?, ?)",
                [$_SESSION['user_id'], $title, $description, $duration, $quiz_code]
            );
            
            $quiz_id = $db->lastInsertId();
            
            // Process questions
            $questions = $_POST['questions'] ?? [];
            $correct_answers = $_POST['correct_answers'] ?? [];
            
            foreach ($questions as $index => $question_text) {
                if (empty($question_text)) continue;
                
                $question_type = $_POST['question_types'][$index] ?? 'multiple_choice';
                
                // Insert question
                $db->query(
                    "INSERT INTO questions (quiz_id, question_text, question_type) VALUES (?, ?, ?)",
                    [$quiz_id, $question_text, $question_type]
                );
                
                $question_id = $db->lastInsertId();
                
                if ($question_type === 'multiple_choice') {
                    // Insert multiple choice options
                    $options = $_POST['options'][$index] ?? [];
                    $correct_answer = $correct_answers[$index] ?? 0;
                    
                    foreach ($options as $opt_index => $option_text) {
                        if (empty($option_text)) continue;
                        
                        $is_correct = ($opt_index == $correct_answer);
                        $db->query(
                            "INSERT INTO answer_options (question_id, option_text, is_correct) VALUES (?, ?, ?)",
                            [$question_id, $option_text, $is_correct]
                        );
                    }
                } else if ($question_type === 'true_false') {
                    // Insert true/false options
                    $correct_answer = $correct_answers[$index] ?? 'true';
                    
                    $db->query(
                        "INSERT INTO answer_options (question_id, option_text, is_correct) VALUES (?, ?, ?)",
                        [$question_id, 'True', $correct_answer === 'true']
                    );
                    
                    $db->query(
                        "INSERT INTO answer_options (question_id, option_text, is_correct) VALUES (?, ?, ?)",
                        [$question_id, 'False', $correct_answer === 'false']
                    );
                }
            }
            
            $success = "Quiz created successfully! Quiz code: <strong>{$quiz_code}</strong>";
            
        } catch (Exception $e) {
            $error = 'An error occurred while creating the quiz. Please try again.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Create Quiz - <?php echo APP_NAME; ?></title>
    <link rel="stylesheet" href="css/style.css">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        .question-group {
            background: var(--bg-light);
            border: 2px solid var(--border-color);
            border-radius: 12px;
            padding: 25px;
            margin-bottom: 25px;
            position: relative;
        }
        
        .question-group:hover {
            border-color: var(--primary-color);
        }
        
        .question-number {
            position: absolute;
            top: -15px;
            left: 20px;
            background: var(--primary-color);
            color: white;
            width: 30px;
            height: 30px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 700;
            font-size: 0.9rem;
        }
        
        .options-container {
            display: grid;
            gap: 15px;
        }
        
        .option-row {
            display: flex;
            align-items: center;
            gap: 15px;
        }
        
        .option-row input[type="text"] {
            flex: 1;
        }
        
        .option-row input[type="radio"] {
            margin: 0;
        }
        
        .option-row label {
            margin: 0;
            font-weight: 500;
            color: var(--text-color);
        }
        
        .remove-question {
            position: absolute;
            top: 15px;
            right: 15px;
            background: #ef4444;
            color: white;
            border: none;
            border-radius: 50%;
            width: 30px;
            height: 30px;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1rem;
        }
        
        .remove-question:hover {
            background: #dc2626;
        }
        
        .quiz-preview {
            background: var(--bg-color);
            border-radius: 12px;
            padding: 25px;
            margin-top: 30px;
            border: 2px solid var(--border-color);
        }
        
        .quiz-preview h3 {
            color: var(--primary-color);
            margin-bottom: 20px;
        }
        
        .preview-question {
            background: var(--bg-light);
            border-radius: 8px;
            padding: 20px;
            margin-bottom: 15px;
        }
        
        .preview-options {
            margin-top: 15px;
        }
        
        .preview-option {
            padding: 10px 15px;
            margin: 5px 0;
            background: var(--bg-color);
            border-radius: 6px;
            border: 1px solid var(--border-color);
        }
        
        .preview-option.correct {
            border-color: var(--secondary-color);
            background: #d1fae5;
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
                    <a href="create-quiz.php" class="active">Create Quiz</a>
                    <a href="join-quiz.php">Join Quiz</a>
                    <a href="profile.php">Profile</a>
                    <a href="logout.php" class="btn btn-secondary">Logout</a>
                </div>
            </div>
        </div>
    </nav>

    <div class="container">
        <main>
            <div class="form-container" style="max-width: 800px;">
                <h2><i class="fas fa-plus-circle"></i> Create New Quiz</h2>
                
                <?php if ($error): ?>
                    <div class="alert alert-error"><?php echo $error; ?></div>
                <?php endif; ?>
                
                <?php if ($success): ?>
                    <div class="alert alert-success"><?php echo $success; ?></div>
                <?php endif; ?>
                
                <form method="POST" action="create-quiz.php" id="createQuizForm">
                    <div class="form-group">
                        <label for="title">Quiz Title</label>
                        <input type="text" id="title" name="title" required 
                               value="<?php echo isset($_POST['title']) ? htmlspecialchars($_POST['title']) : ''; ?>"
                               placeholder="Enter quiz title">
                    </div>
                    
                    <div class="form-group">
                        <label for="description">Quiz Description</label>
                        <textarea id="description" name="description" required 
                                  placeholder="Describe what this quiz is about"><?php echo isset($_POST['description']) ? htmlspecialchars($_POST['description']) : ''; ?></textarea>
                    </div>
                    
                    <div class="form-group">
                        <label for="duration">Duration (minutes)</label>
                        <input type="number" id="duration" name="duration" required min="1" max="180"
                               value="<?php echo isset($_POST['duration']) ? $_POST['duration'] : 30; ?>"
                               placeholder="30">
                    </div>
                    
                    <div class="form-group">
                        <label>Questions</label>
                        <div id="questionsContainer">
                            <!-- Questions will be added here dynamically -->
                        </div>
                        <button type="button" id="addQuestionBtn" class="btn btn-secondary">
                            <i class="fas fa-plus"></i> Add Question
                        </button>
                    </div>
                    
                    <div class="form-actions">
                        <button type="submit" class="btn btn-primary">Create Quiz</button>
                        <a href="dashboard.php" class="btn btn-secondary">Cancel</a>
                    </div>
                </form>
                
                <!-- Quiz Preview -->
                <div class="quiz-preview" id="quizPreview" style="display: none;">
                    <h3><i class="fas fa-eye"></i> Quiz Preview</h3>
                    <div id="previewContent"></div>
                </div>
            </div>
        </main>

        <footer>
            <p>&copy; 2024 <?php echo APP_NAME; ?>. All rights reserved.</p>
        </footer>
    </div>

    <script src="js/main.js"></script>
    <script>
        // Initialize with one question
        document.addEventListener('DOMContentLoaded', function() {
            addQuestionField();
            updatePreview();
        });
        
        // Update preview when form changes
        document.getElementById('createQuizForm').addEventListener('input', updatePreview);
        document.getElementById('createQuizForm').addEventListener('change', updatePreview);
        
        function updatePreview() {
            const title = document.getElementById('title').value;
            const description = document.getElementById('description').value;
            const duration = document.getElementById('duration').value;
            
            if (title || description) {
                document.getElementById('quizPreview').style.display = 'block';
                
                let previewHTML = `
                    <div class="preview-question">
                        <h4>${title || 'Quiz Title'}</h4>
                        <p>${description || 'Quiz Description'}</p>
                        <small><i class="fas fa-clock"></i> Duration: ${duration || 30} minutes</small>
                    </div>
                `;
                
                // Add questions preview
                const questions = document.querySelectorAll('.question-group');
                questions.forEach((question, index) => {
                    const questionText = question.querySelector('.question-text').value;
                    const questionType = question.querySelector('.question-type').value;
                    
                    if (questionText) {
                        let optionsHTML = '';
                        
                        if (questionType === 'multiple_choice') {
                            const options = question.querySelectorAll('.option-input');
                            options.forEach((option, optIndex) => {
                                if (option.value) {
                                    const isCorrect = question.querySelector(`input[name="correct_${index}"]:checked`)?.value == optIndex;
                                    optionsHTML += `
                                        <div class="preview-option ${isCorrect ? 'correct' : ''}">
                                            ${option.value} ${isCorrect ? '✓' : ''}
                                        </div>
                                    `;
                                }
                            });
                        } else if (questionType === 'true_false') {
                            const correctAnswer = question.querySelector(`input[name="correct_${index}"]:checked`)?.value;
                            optionsHTML = `
                                <div class="preview-option ${correctAnswer === 'true' ? 'correct' : ''}">True ${correctAnswer === 'true' ? '✓' : ''}</div>
                                <div class="preview-option ${correctAnswer === 'false' ? 'correct' : ''}">False ${correctAnswer === 'false' ? '✓' : ''}</div>
                            `;
                        }
                        
                        previewHTML += `
                            <div class="preview-question">
                                <h5>Question ${index + 1}: ${questionText}</h5>
                                <div class="preview-options">
                                    ${optionsHTML}
                                </div>
                            </div>
                        `;
                    }
                });
                
                document.getElementById('previewContent').innerHTML = previewHTML;
            } else {
                document.getElementById('quizPreview').style.display = 'none';
            }
        }
    </script>
</body>
</html>
