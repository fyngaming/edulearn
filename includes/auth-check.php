<?php
// File ini harus diinclude di setiap halaman yang membutuhkan auth
session_start();

// Cek apakah session timeout
if (isset($_SESSION['LAST_ACTIVITY']) && (time() - $_SESSION['LAST_ACTIVITY'] > 3600)) {
    // Last request was more than 1 hour ago
    session_unset();
    session_destroy();
    header("Location: login.php?error=Sesi telah berakhir. Silakan login kembali.");
    exit();
}
$_SESSION['LAST_ACTIVITY'] = time(); // Update last activity time stamp

// Cek apakah user sudah login
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php?error=Silakan login terlebih dahulu");
    exit();
}
?>