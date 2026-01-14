<?php
require_once '../includes/auth-check.php';
require_once '../config/database.php';
require_once '../includes/functions.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: ../dashboard.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$subject_id = isset($_POST['subject_id']) ? intval($_POST['subject_id']) : 0;
$answers = $_POST['answers'] ?? [];
$time_taken = isset($_POST['time_taken']) ? intval($_POST['time_taken']) : 600;

// Validate subject
if ($subject_id <= 0) {
    header("Location: ../dashboard.php?error=Data tidak valid");
    exit();
}

try {
    // Begin transaction
    $pdo->beginTransaction();
    
    // Get all question IDs from answers
    $question_ids = array_keys($answers);
    if (empty($question_ids)) {
        header("Location: ../dashboard.php?error=Tidak ada jawaban yang dikirim");
        exit();
    }
    
    // Get questions and correct answers
    $placeholders = str_repeat('?,', count($question_ids) - 1) . '?';
    $stmt = $pdo->prepare("
        SELECT id, correct_answer 
        FROM questions 
        WHERE id IN ($placeholders)
    ");
    $stmt->execute($question_ids);
    $questions = $stmt->fetchAll(PDO::FETCH_KEY_PAIR); // id => correct_answer
    
    // Calculate score
    $correct_count = 0;
    $total_questions = count($questions);
    $user_answers_data = [];
    
    foreach ($answers as $question_id => $user_answer) {
        $question_id = intval($question_id);
        $is_correct = isset($questions[$question_id]) && 
                      strtoupper(trim($user_answer)) === strtoupper(trim($questions[$question_id]));
        
        if ($is_correct) {
            $correct_count++;
        }
        
        $user_answers_data[] = [
            'question_id' => $question_id,
            'user_answer' => strtoupper(trim($user_answer)),
            'is_correct' => $is_correct
        ];
    }
    
    // Calculate percentage score
    $score = $total_questions > 0 ? round(($correct_count / $total_questions) * 100) : 0;
    
    // Save quiz result
    $stmt = $pdo->prepare("
        INSERT INTO quiz_results 
        (user_id, subject_id, education_level, grade, score, total_questions, time_taken, completed_at) 
        VALUES (?, ?, ?, ?, ?, ?, ?, NOW())
    ");
    
    $stmt->execute([
        $user_id,
        $subject_id,
        $_SESSION['education_level'],
        $_SESSION['grade'],
        $score,
        $total_questions,
        $time_taken
    ]);
    
    $quiz_result_id = $pdo->lastInsertId();
    
    // Save user answers
    $stmt = $pdo->prepare("
        INSERT INTO user_answers 
        (quiz_result_id, question_id, user_answer, is_correct) 
        VALUES (?, ?, ?, ?)
    ");
    
    foreach ($user_answers_data as $answer) {
        $stmt->execute([
            $quiz_result_id,
            $answer['question_id'],
            $answer['user_answer'],
            $answer['is_correct'] ? 1 : 0
        ]);
    }
    
    // Commit transaction
    $pdo->commit();
    
    // Redirect to result page
    header("Location: result.php?id=" . $quiz_result_id);
    exit();
    
} catch (Exception $e) {
    // Rollback on error
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    
    error_log("Quiz process error: " . $e->getMessage());
    header("Location: ../dashboard.php?error=Terjadi kesalahan saat memproses quiz");
    exit();
}
?>