<?php
session_start();
require_once 'config/database.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: login.php");
    exit();
}

$username = trim($_POST['username'] ?? '');
$password = $_POST['password'] ?? '';
$remember = isset($_POST['remember']);

// Validasi input
if (empty($username) || empty($password)) {
    header("Location: login.php?error=Username dan password harus diisi");
    exit();
}

try {
    // Cari user berdasarkan username atau email
    $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ? OR email = ?");
    $stmt->execute([$username, $username]);
    $user = $stmt->fetch();
    
    if (!$user) {
        header("Location: login.php?error=Username atau email tidak ditemukan");
        exit();
    }
    
    // Verifikasi password
    if (!password_verify($password, $user['password'])) {
        header("Location: login.php?error=Password salah");
        exit();
    }
    
    // Set session
    $_SESSION['user_id'] = $user['id'];
    $_SESSION['username'] = $user['username'];
    $_SESSION['email'] = $user['email'];
    $_SESSION['full_name'] = $user['full_name'];
    $_SESSION['education_level'] = $user['education_level'];
    $_SESSION['grade'] = $user['grade'];
    $_SESSION['avatar'] = $user['avatar'];
    $_SESSION['is_admin'] = ($user['username'] === 'admin');
    
    // Set remember me cookie (30 hari)
    if ($remember) {
        $token = bin2hex(random_bytes(32));
        setcookie('remember_token', $token, time() + (30 * 24 * 60 * 60), '/');
        
        // Simpan token di database (opsional)
        $stmt = $pdo->prepare("UPDATE users SET remember_token = ? WHERE id = ?");
        $stmt->execute([$token, $user['id']]);
    }
    
    // Redirect ke dashboard
    header("Location: dashboard.php");
    exit();
    
} catch (PDOException $e) {
    error_log("Login error: " . $e->getMessage());
    header("Location: login.php?error=Terjadi kesalahan sistem. Silakan coba lagi.");
    exit();
}
?>