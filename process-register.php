<?php
session_start();
require_once 'config/database.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: register.php");
    exit();
}

// Get form data
$full_name = trim($_POST['full_name'] ?? '');
$username = trim($_POST['username'] ?? '');
$email = trim($_POST['email'] ?? '');
$password = $_POST['password'] ?? '';
$confirm_password = $_POST['confirm_password'] ?? '';
$education_level = $_POST['education_level'] ?? 'SD';
$grade = intval($_POST['grade'] ?? 1);
$terms = isset($_POST['terms']);

// Validation
$errors = [];

if (empty($full_name)) $errors[] = "Nama lengkap harus diisi";
if (empty($username)) $errors[] = "Username harus diisi";
if (empty($email)) $errors[] = "Email harus diisi";
if (empty($password)) $errors[] = "Password harus diisi";
if ($password !== $confirm_password) $errors[] = "Password tidak sama";
if (strlen($password) < 8) $errors[] = "Password minimal 8 karakter";
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = "Email tidak valid";
if (!$terms) $errors[] = "Anda harus menyetujui syarat dan ketentuan";

// Validate grade based on education level
$valid_grades = [
    'SD' => range(1, 6),
    'SMP' => range(7, 9),
    'SMA' => range(10, 12)
];

if (!in_array($grade, $valid_grades[$education_level])) {
    $errors[] = "Kelas tidak valid untuk tingkat pendidikan yang dipilih";
}

if (!empty($errors)) {
    header("Location: register.php?error=" . urlencode(implode(", ", $errors)));
    exit();
}

try {
    // Check if username exists
    $stmt = $pdo->prepare("SELECT id FROM users WHERE username = ?");
    $stmt->execute([$username]);
    if ($stmt->fetch()) {
        header("Location: register.php?error=Username sudah digunakan");
        exit();
    }
    
    // Check if email exists
    $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
    $stmt->execute([$email]);
    if ($stmt->fetch()) {
        header("Location: register.php?error=Email sudah terdaftar");
        exit();
    }
    
    // Hash password
    $hashed_password = password_hash($password, PASSWORD_DEFAULT);
    
    // Insert user
    $stmt = $pdo->prepare("
        INSERT INTO users (username, email, password, full_name, education_level, grade, created_at) 
        VALUES (?, ?, ?, ?, ?, ?, NOW())
    ");
    
    $stmt->execute([
        $username,
        $email,
        $hashed_password,
        $full_name,
        $education_level,
        $grade
    ]);
    
    // Get the new user ID
    $user_id = $pdo->lastInsertId();
    
    // Auto login after registration
    $_SESSION['user_id'] = $user_id;
    $_SESSION['username'] = $username;
    $_SESSION['email'] = $email;
    $_SESSION['full_name'] = $full_name;
    $_SESSION['education_level'] = $education_level;
    $_SESSION['grade'] = $grade;
    $_SESSION['avatar'] = 'default.png';
    $_SESSION['is_admin'] = false;
    
    header("Location: dashboard.php?success=Registrasi berhasil! Selamat belajar di EduLearn");
    exit();
    
} catch (PDOException $e) {
    error_log("Registration error: " . $e->getMessage());
    header("Location: register.php?error=Terjadi kesalahan sistem. Silakan coba lagi.");
    exit();
}
?>