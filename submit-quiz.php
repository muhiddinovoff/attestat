<?php
require_once 'includes/config.php';

// Handle quiz submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $attempt_id = $_POST['attempt_id'] ?? null;
    
    if (!$attempt_id) {
        redirect('join-quiz.php');
    }
    
    try {
        $db = Database::getInstance();
        
        // Get attempt details
        $attempt = $db->fetch(
            "SELECT qa.*, q.title FROM quiz_attempts qa 
             JOIN quizzes q ON qa.quiz_id = q.id 
             WHERE qa.id = ?",
            [$attempt_id]
        );
        
        if (!$attempt || $attempt['status'] === 'completed') {
            redirect('join-quiz.php');
        }
        
        // Get all answers for this attempt
        $answers = $db->fetchAll(
            "SELECT pa.question_id, pa.selected_option_id, ao.is_correct 
             FROM participant_answers pa 
             JOIN answer_options ao ON pa.selected_option_id = ao.id 
             WHERE pa.attempt_id = ?",
            [$attempt_id]
        );
        
        // Calculate score
        $score = 0;
        $total_points = count($answers);
        
        foreach ($answers as $answer) {
            if ($answer['is_correct']) {
                $score++;
            }
        }
        
        // Update attempt with results
        $db->query(
            "UPDATE quiz_attempts SET 
             status = 'completed', 
             end_time = NOW(), 
             score = ?, 
             total_points = ? 
             WHERE id = ?",
            [$score, $total_points, $attempt_id]
        );
        
        // Update participant answers with correctness
        foreach ($answers as $answer) {
            $db->query(
                "UPDATE participant_answers SET 
                 is_correct = ?, 
                 points_earned = ? 
                 WHERE attempt_id = ? AND question_id = ?",
                [$answer['is_correct'], $answer['is_correct'] ? 1 : 0, $attempt_id, $answer['question_id']]
            );
        }
        
        // Redirect to results page
        redirect("quiz-results.php?attempt={$attempt_id}");
        
    } catch (Exception $e) {
        // Log error and redirect
        error_log("Quiz submission error: " . $e->getMessage());
        redirect('join-quiz.php');
    }
} else {
    // Not a POST request, redirect
    redirect('join-quiz.php');
}
?>
