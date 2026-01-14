<?php
require_once '../../includes/auth-check.php';
require_once '../../config/database.php';

// Check if user is admin
if (!isset($_SESSION['is_admin']) || !$_SESSION['is_admin']) {
    header('HTTP/1.0 403 Forbidden');
    exit('Akses ditolak');
}

// Get filter parameters
$search = $_GET['search'] ?? '';
$education_level = $_GET['education_level'] ?? '';
$is_active = $_GET['is_active'] ?? '';
$is_admin = $_GET['is_admin'] ?? '';

// Build query
$query = "SELECT * FROM users WHERE 1=1";
$params = [];
$types = '';

if (!empty($search)) {
    $query .= " AND (username LIKE ? OR email LIKE ? OR full_name LIKE ?)";
    $search_term = "%$search%";
    $params[] = $search_term;
    $params[] = $search_term;
    $params[] = $search_term;
    $types .= 'sss';
}

if (!empty($education_level)) {
    $query .= " AND education_level = ?";
    $params[] = $education_level;
    $types .= 's';
}

if ($is_active !== '') {
    $query .= " AND is_active = ?";
    $params[] = intval($is_active);
    $types .= 'i';
}

if ($is_admin !== '') {
    $query .= " AND is_admin = ?";
    $params[] = intval($is_admin);
    $types .= 'i';
}

$query .= " ORDER BY created_at DESC";

// Execute query
$stmt = $pdo->prepare($query);
$stmt->execute($params);
$users = $stmt->fetchAll();

// Set headers for CSV download
header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename=users_' . date('Y-m-d') . '.csv');

// Create output stream
$output = fopen('php://output', 'w');

// Add BOM for UTF-8
fputs($output, "\xEF\xBB\xBF");

// Write headers
fputcsv($output, [
    'ID', 'Username', 'Email', 'Nama Lengkap', 'Tingkat Pendidikan', 
    'Kelas', 'Status', 'Role', 'Tanggal Daftar'
]);

// Write data
foreach ($users as $user) {
    fputcsv($output, [
        $user['id'],
        $user['username'],
        $user['email'],
        $user['full_name'],
        $user['education_level'],
        $user['grade'],
        $user['is_active'] ? 'Aktif' : 'Nonaktif',
        $user['is_admin'] ? 'Admin' : 'User',
        $user['created_at']
    ]);
}

fclose($output);
?>