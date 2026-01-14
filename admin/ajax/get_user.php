<?php
require_once '../../includes/auth-check.php';
require_once '../../config/database.php';

// Check if user is admin
if (!isset($_SESSION['is_admin']) || !$_SESSION['is_admin']) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Akses ditolak']);
    exit();
}

$user_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($user_id <= 0) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'ID pengguna tidak valid']);
    exit();
}

try {
    // Get user data
    $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->execute([$user_id]);
    $user = $stmt->fetch();
    
    if ($user) {
        // Get user statistics
        $stats_stmt = $pdo->prepare("
            SELECT 
                COUNT(*) as total_quizzes,
                AVG(score) as avg_score,
                SUM(time_taken) as total_time
            FROM quiz_results 
            WHERE user_id = ?
        ");
        $stats_stmt->execute([$user_id]);
        $stats = $stats_stmt->fetch();
        
        header('Content-Type: application/json');
        echo json_encode([
            'success' => true,
            'user' => $user,
            'stats' => $stats
        ]);
    } else {
        header('Content-Type: application/json');
        echo json_encode([
            'success' => false,
            'message' => 'Pengguna tidak ditemukan'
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