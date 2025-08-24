<?php
require_once 'includes/config.php';

// Get attempt ID from URL
$attempt_id = $_GET['attempt'] ?? null;

if (!$attempt_id) {
    redirect('join-quiz.php');
}

try {
    $db = Database::getInstance();
    
    // Get attempt details
    $attempt = $db->fetch(
        "SELECT qa.*, q.title, q.description, q.duration_minutes, q.quiz_code 
         FROM quiz_attempts qa 
         JOIN quizzes q ON qa.quiz_id = q.id 
         WHERE qa.id = ?",
        [$attempt_id]
    );
    
    if (!$attempt) {
        redirect('join-quiz.php');
    }
    
    // Check if attempt is already completed
    if ($attempt['status'] === 'completed') {
        redirect("quiz-results.php?attempt={$attempt_id}");
    }
    
    // Get questions for this quiz
    $questions = $db->fetchAll(
        "SELECT q.*, GROUP_CONCAT(ao.id ORDER BY ao.id) as option_ids, 
                GROUP_CONCAT(ao.option_text ORDER BY ao.id) as option_texts
         FROM questions q 
         LEFT JOIN answer_options ao ON q.id = ao.question_id 
         WHERE q.quiz_id = ? 
         GROUP BY q.id 
         ORDER BY q.id",
        [$attempt['quiz_id']]
    );
    
    if (empty($questions)) {
        redirect('join-quiz.php');
    }
    
    // Get existing answers
    $existing_answers = $db->fetchAll(
        "SELECT question_id, selected_option_id FROM participant_answers WHERE attempt_id = ?",
        [$attempt_id]
    );
    
    $answered_questions = array_column($existing_answers, 'question_id');
    
} catch (Exception $e) {
    redirect('join-quiz.php');
}

// Handle answer submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $question_id = (int)$_POST['question_id'];
        $option_id = (int)$_POST['option_id'];
        
        // Check if answer already exists
        $existing_answer = $db->fetch(
            "SELECT id FROM participant_answers WHERE attempt_id = ? AND question_id = ?",
            [$attempt_id, $question_id]
        );
        
        if ($existing_answer) {
            // Update existing answer
            $db->query(
                "UPDATE participant_answers SET selected_option_id = ? WHERE attempt_id = ? AND question_id = ?",
                [$option_id, $attempt_id, $question_id]
            );
        } else {
            // Insert new answer
            $db->query(
                "INSERT INTO participant_answers (attempt_id, question_id, selected_option_id) VALUES (?, ?, ?)",
                [$attempt_id, $question_id, $option_id]
            );
        }
        
        // Return success response for AJAX
        if (isset($_POST['ajax'])) {
            header('Content-Type: application/json');
            echo json_encode(['success' => true]);
            exit;
        }
        
    } catch (Exception $e) {
        if (isset($_POST['ajax'])) {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'error' => 'Failed to save answer']);
            exit;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Taking Quiz - <?php echo htmlspecialchars($attempt['title']); ?></title>
    <link rel="stylesheet" href="css/style.css">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        .quiz-timer {
            position: fixed;
            top: 20px;
            right: 20px;
            background: var(--primary-color);
            color: white;
            padding: 15px 25px;
            border-radius: 25px;
            font-weight: 600;
            box-shadow: var(--shadow);
            z-index: 1000;
        }
        
        .quiz-progress {
            background: var(--bg-color);
            border-radius: 12px;
            padding: 20px;
            margin-bottom: 30px;
            box-shadow: var(--shadow);
        }
        
        .progress-bar {
            width: 100%;
            height: 10px;
            background: var(--border-color);
            border-radius: 5px;
            overflow: hidden;
        }
        
        .progress-fill {
            height: 100%;
            background: var(--secondary-color);
            transition: width 0.3s ease;
        }
        
        .question {
            display: none;
        }
        
        .question.active {
            display: block;
        }
        
        .quiz-navigation {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-top: 30px;
            padding-top: 20px;
            border-top: 2px solid var(--border-color);
        }
        
        .question-counter {
            color: var(--text-light);
            font-size: 0.9rem;
        }
        
        .nav-buttons {
            display: flex;
            gap: 15px;
        }
        
        .option {
            cursor: pointer;
            transition: all 0.3s ease;
        }
        
        .option:hover {
            border-color: var(--primary-color);
            background: #f8fafc;
        }
        
        .option.selected {
            border-color: var(--primary-color);
            background: #eef2ff;
        }
        
        .option input[type="radio"] {
            margin-right: 15px;
        }
        
        .warning {
            background: #fef3c7;
            border: 1px solid #f59e0b;
            color: #92400e;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
            text-align: center;
        }
    </style>
</head>
<body>
    <!-- Quiz Timer -->
    <div class="quiz-timer" data-time-limit="<?php echo $attempt['duration_minutes']; ?>">
        <i class="fas fa-clock"></i> <span id="timer">--:--</span>
    </div>

    <div class="container">
        <main>
            <div class="quiz-container">
                <div class="quiz-header">
                    <h1 class="quiz-title"><?php echo htmlspecialchars($attempt['title']); ?></h1>
                    <p class="quiz-info"><?php echo htmlspecialchars($attempt['description']); ?></p>
                    <p class="quiz-info">Quiz Code: <strong><?php echo $attempt['quiz_code']; ?></strong></p>
                </div>

                <!-- Quiz Progress -->
                <div class="quiz-progress">
                    <h3>Progress</h3>
                    <div class="progress-bar">
                        <div class="progress-fill" id="progressBar" style="width: 0%"></div>
                    </div>
                    <p class="question-counter">
                        Question <span id="currentQuestion">1</span> of <?php echo count($questions); ?>
                    </p>
                </div>

                <!-- Questions -->
                <?php foreach ($questions as $index => $question): ?>
                    <div class="question <?php echo $index === 0 ? 'active' : ''; ?>" 
                         data-question="<?php echo $index; ?>" 
                         data-question-id="<?php echo $question['id']; ?>">
                        
                        <div class="question-text">
                            <h3>Question <?php echo $index + 1; ?></h3>
                            <p><?php echo htmlspecialchars($question['question_text']); ?></p>
                        </div>
                        
                        <div class="options">
                            <?php 
                            $option_ids = explode(',', $question['option_ids']);
                            $option_texts = explode(',', $question['option_texts']);
                            
                            foreach ($option_ids as $opt_index => $option_id):
                                $option_text = $option_texts[$opt_index];
                                $is_answered = in_array($question['id'], $answered_questions);
                                $is_selected = false;
                                
                                if ($is_answered) {
                                    foreach ($existing_answers as $answer) {
                                        if ($answer['question_id'] == $question['id'] && $answer['selected_option_id'] == $option_id) {
                                            $is_selected = true;
                                            break;
                                        }
                                    }
                                }
                            ?>
                                <label class="option <?php echo $is_selected ? 'selected' : ''; ?>">
                                    <input type="radio" name="question_<?php echo $question['id']; ?>" 
                                           value="<?php echo $option_id; ?>" 
                                           <?php echo $is_selected ? 'checked' : ''; ?>
                                           data-question-id="<?php echo $question['id']; ?>">
                                    <?php echo htmlspecialchars($option_text); ?>
                                </label>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endforeach; ?>

                <!-- Quiz Navigation -->
                <div class="quiz-navigation">
                    <div class="nav-buttons">
                        <button type="button" class="btn btn-secondary quiz-nav-prev" style="display: none;">
                            <i class="fas fa-arrow-left"></i> Previous
                        </button>
                        
                        <button type="button" class="btn btn-primary quiz-nav-next">
                            Next <i class="fas fa-arrow-right"></i>
                        </button>
                        
                        <button type="button" class="btn btn-success quiz-submit" style="display: none;">
                            <i class="fas fa-check"></i> Submit Quiz
                        </button>
                    </div>
                </div>

                <!-- Warning about leaving page -->
                <div class="warning">
                    <i class="fas fa-exclamation-triangle"></i>
                    <strong>Warning:</strong> Do not refresh or leave this page while taking the quiz. Your progress will be saved automatically.
                </div>
            </div>
        </main>
    </div>

    <script src="js/main.js"></script>
    <script>
        // Initialize quiz functionality
        document.addEventListener('DOMContentLoaded', function() {
            initQuiz();
            updateProgress();
        });
        
        // Handle option selection
        document.querySelectorAll('.option input[type="radio"]').forEach(radio => {
            radio.addEventListener('change', function() {
                const questionEl = this.closest('.question');
                const questionId = this.dataset.questionId;
                const optionId = this.value;
                
                // Update visual selection
                questionEl.querySelectorAll('.option').forEach(opt => opt.classList.remove('selected'));
                this.closest('.option').classList.add('selected');
                
                // Save answer via AJAX
                saveAnswer(questionId, optionId);
                
                // Update progress
                updateProgress();
            });
        });
        
        // Save answer to server
        async function saveAnswer(questionId, optionId) {
            try {
                const formData = new FormData();
                formData.append('question_id', questionId);
                formData.append('option_id', optionId);
                formData.append('ajax', '1');
                
                const response = await fetch('take-quiz.php?attempt=<?php echo $attempt_id; ?>', {
                    method: 'POST',
                    body: formData
                });
                
                const result = await response.json();
                if (!result.success) {
                    console.error('Failed to save answer:', result.error);
                }
            } catch (error) {
                console.error('Error saving answer:', error);
            }
        }
        
        // Update progress bar
        function updateProgress() {
            const totalQuestions = <?php echo count($questions); ?>;
            const answeredQuestions = document.querySelectorAll('input[type="radio"]:checked').length;
            const progress = (answeredQuestions / totalQuestions) * 100;
            
            document.getElementById('progressBar').style.width = progress + '%';
        }
        
        // Initialize quiz timer
        function initQuiz() {
            const timerElement = document.querySelector('.quiz-timer');
            const timeLimit = parseInt(timerElement.dataset.timeLimit) || 30;
            let timeLeft = timeLimit * 60; // Convert to seconds
            
            function updateTimer() {
                const minutes = Math.floor(timeLeft / 60);
                const seconds = timeLeft % 60;
                
                timerElement.querySelector('#timer').textContent = 
                    `${minutes.toString().padStart(2, '0')}:${seconds.toString().padStart(2, '0')}`;
                
                if (timeLeft <= 0) {
                    // Time's up - auto-submit quiz
                    submitQuiz();
                    return;
                }
                
                timeLeft--;
                setTimeout(updateTimer, 1000);
            }
            
            updateTimer();
        }
        
        // Submit quiz
        function submitQuiz() {
            if (confirm('Are you sure you want to submit your quiz? You cannot change your answers after submission.')) {
                // Create a form to submit all answers
                const form = document.createElement('form');
                form.method = 'POST';
                form.action = 'submit-quiz.php';
                
                const attemptInput = document.createElement('input');
                attemptInput.type = 'hidden';
                attemptInput.name = 'attempt_id';
                attemptInput.value = '<?php echo $attempt_id; ?>';
                
                form.appendChild(attemptInput);
                document.body.appendChild(form);
                form.submit();
            }
        }
        
        // Prevent page refresh/leave
        window.addEventListener('beforeunload', function(e) {
            e.preventDefault();
            e.returnValue = 'Are you sure you want to leave? Your quiz progress may be lost.';
        });
        
        // Allow leaving when submitting
        document.querySelector('.quiz-submit').addEventListener('click', function() {
            window.removeEventListener('beforeunload', function(){});
        });
    </script>
</body>
</html>
