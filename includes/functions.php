<?php
// Fungsi helper yang sering digunakan

// Redirect dengan pesan
function redirect($url, $type = null, $message = null) {
    if ($type && $message) {
        $_SESSION[$type] = $message;
    }
    header("Location: $url");
    exit();
}

// Tampilkan pesan flash
function displayFlashMessage() {
    if (isset($_SESSION['success'])) {
        echo '<div class="alert alert-success">' . $_SESSION['success'] . '</div>';
        unset($_SESSION['success']);
    }
    if (isset($_SESSION['error'])) {
        echo '<div class="alert alert-error">' . $_SESSION['error'] . '</div>';
        unset($_SESSION['error']);
    }
    if (isset($_SESSION['warning'])) {
        echo '<div class="alert alert-warning">' . $_SESSION['warning'] . '</div>';
        unset($_SESSION['warning']);
    }
}

// Cek apakah user sudah login
function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

// Cek apakah user adalah admin
function isAdmin() {
    return isset($_SESSION['is_admin']) && $_SESSION['is_admin'] === true;
}

// Escape output untuk mencegah XSS
function escape($string) {
    return htmlspecialchars($string, ENT_QUOTES, 'UTF-8');
}

// Format tanggal Indonesia
function indonesianDate($date) {
    $months = [
        'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
        'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'
    ];
    
    $day = date('d', strtotime($date));
    $month = $months[date('n', strtotime($date)) - 1];
    $year = date('Y', strtotime($date));
    $time = date('H:i', strtotime($date));
    
    return "$day $month $year $time";
}

// Get user data
function getUserData($user_id, $pdo) {
    $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->execute([$user_id]);
    return $stmt->fetch();
}

// Get education level label
function getEducationLevelLabel($level) {
    $levels = [
        'SD' => 'Sekolah Dasar',
        'SMP' => 'Sekolah Menengah Pertama',
        'SMA' => 'Sekolah Menengah Atas'
    ];
    return $levels[$level] ?? $level;
}

// Generate random questions
function getRandomQuestions($subject_id, $education_level, $grade, $limit = 10, $pdo) {
    $stmt = $pdo->prepare("
        SELECT * FROM questions 
        WHERE subject_id = ? 
        AND education_level = ? 
        AND grade = ?
        ORDER BY RAND()
        LIMIT ?
    ");
    $stmt->execute([$subject_id, $education_level, $grade, $limit]);
    return $stmt->fetchAll();
}

// Get subject name by ID
function getSubjectName($subject_id, $pdo) {
    $stmt = $pdo->prepare("SELECT subject_name FROM subjects WHERE id = ?");
    $stmt->execute([$subject_id]);
    $result = $stmt->fetch();
    return $result ? $result['subject_name'] : 'Unknown Subject';
}
?>