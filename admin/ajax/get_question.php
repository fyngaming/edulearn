<?php
require_once '../../includes/auth-check.php';
require_once '../../config/database.php';

// Check if user is admin
if (!isset($_SESSION['is_admin']) || !$_SESSION['is_admin']) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Akses ditolak']);
    exit();
}

$question_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($question_id <= 0) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'ID soal tidak valid']);
    exit();
}

try {
    $stmt = $pdo->prepare("
        SELECT q.*, s.subject_name 
        FROM questions q
        JOIN subjects s ON q.subject_id = s.id
        WHERE q.id = ?
    ");
    $stmt->execute([$question_id]);
    $question = $stmt->fetch();
    
    if ($question) {
        header('Content-Type: application/json');
        echo json_encode([
            'success' => true,
            'question' => $question
        ]);
    } else {
        header('Content-Type: application/json');
        echo json_encode([
            'success' => false,
            'message' => 'Soal tidak ditemukan'
        ]);
    }
} catch (PDOException $e) {
    header('Content-Type: application/json');
    echo json_encode([
        'success' => false,
        'message' => 'Database error: ' . $e->getMessage()
    ]);
}
?>