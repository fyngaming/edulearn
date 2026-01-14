<?php
// Koneksi database
$host = 'localhost';
$dbname = 'interactive_learning';
$username = 'root';
$password = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false
    ]);
} catch (PDOException $e) {
    die("Koneksi database gagal: " . $e->getMessage());
}

// Fungsi untuk mendapatkan koneksi
function getDB() {
    global $pdo;
    return $pdo;
}

// Fungsi escape input
function escape($data) {
    global $pdo;
    return $pdo->quote($data);
}

// Start session jika belum
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}
?>