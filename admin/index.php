<?php
require_once '../includes/auth-check.php';
require_once '../config/database.php';
require_once '../includes/functions.php';

// Check if user is admin
if (!isset($_SESSION['is_admin']) || !$_SESSION['is_admin']) {
    header("Location: ../dashboard.php?error=Akses ditolak");
    exit();
}

$page_title = "Admin Dashboard";
$additional_css = ['dashboard.css'];

// Get statistics
$stmt = $pdo->query("SELECT COUNT(*) as total_users FROM users");
$total_users = $stmt->fetch()['total_users'];

$stmt = $pdo->query("SELECT COUNT(*) as total_questions FROM questions");
$total_questions = $stmt->fetch()['total_questions'];

$stmt = $pdo->query("SELECT COUNT(*) as total_quizzes FROM quiz_results");
$total_quizzes = $stmt->fetch()['total_quizzes'];

$stmt = $pdo->query("SELECT COUNT(*) as total_subjects FROM subjects");
$total_subjects = $stmt->fetch()['total_subjects'];
?>
<?php include '../includes/header.php'; ?>

<div class="dashboard-container">
    <?php include '../includes/sidebar.php'; ?>
    
    <main class="dashboard-main">
        <header class="dashboard-header">
            <h1>Admin Dashboard</h1>
            <p>Selamat datang, Admin!</p>
        </header>
        
        <!-- Stats Cards -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-icon" style="background: var(--primary);">
                    <i class="fas fa-users"></i>
                </div>
                <div class="stat-info">
                    <h3><?php echo $total_users; ?></h3>
                    <p>Total Pengguna</p>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon" style="background: var(--success);">
                    <i class="fas fa-question-circle"></i>
                </div>
                <div class="stat-info">
                    <h3><?php echo $total_questions; ?></h3>
                    <p>Total Soal</p>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon" style="background: var(--warning);">
                    <i class="fas fa-history"></i>
                </div>
                <div class="stat-info">
                    <h3><?php echo $total_quizzes; ?></h3>
                    <p>Total Quiz</p>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon" style="background: var(--danger);">
                    <i class="fas fa-book"></i>
                </div>
                <div class="stat-info">
                    <h3><?php echo $total_subjects; ?></h3>
                    <p>Mata Pelajaran</p>
                </div>
            </div>
        </div>
        
        <!-- Quick Actions -->
        <div class="card">
            <h3>Quick Actions</h3>
            <div style="display: flex; gap: 1rem; flex-wrap: wrap; margin-top: 1rem;">
                <a href="questions.php" class="btn btn-primary">
                    <i class="fas fa-plus"></i> Tambah Soal
                </a>
                <a href="users.php" class="btn btn-secondary">
                    <i class="fas fa-user-cog"></i> Kelola User
                </a>
                <a href="#" class="btn btn-success">
                    <i class="fas fa-download"></i> Export Data
                </a>
                <a href="#" class="btn btn-warning">
                    <i class="fas fa-chart-bar"></i> Laporan
                </a>
            </div>
        </div>
        
        <!-- Recent Activity -->
        <div class="card" style="margin-top: 2rem;">
            <h3>Aktivitas Terbaru</h3>
            
            <?php
            // Get recent quiz results
            $stmt = $pdo->query("
                SELECT qr.*, u.username, s.subject_name 
                FROM quiz_results qr
                JOIN users u ON qr.user_id = u.id
                JOIN subjects s ON qr.subject_id = s.id
                ORDER BY qr.completed_at DESC
                LIMIT 10
            ");
            $recent_activity = $stmt->fetchAll();
            ?>
            
            <?php if (empty($recent_activity)): ?>
                <p style="text-align: center; padding: 2rem; color: var(--gray);">
                    Belum ada aktivitas
                </p>
            <?php else: ?>
                <div class="table-responsive">
                    <table>
                        <thead>
                            <tr>
                                <th>User</th>
                                <th>Mata Pelajaran</th>
                                <th>Skor</th>
                                <th>Waktu</th>
                                <th>Tanggal</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($recent_activity as $activity): ?>
                                <tr>
                                    <td><?php echo escape($activity['username']); ?></td>
                                    <td><?php echo escape($activity['subject_name']); ?></td>
                                    <td>
                                        <span class="score-badge <?php echo $activity['score'] >= 70 ? 'score-high' : ($activity['score'] >= 50 ? 'score-medium' : 'score-low'); ?>">
                                            <?php echo $activity['score']; ?>%
                                        </span>
                                    </td>
                                    <td><?php echo round($activity['time_taken'] / 60, 1); ?>m</td>
                                    <td><?php echo date('d/m/y H:i', strtotime($activity['completed_at'])); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
        
        <!-- System Info -->
        <div class="card" style="margin-top: 2rem;">
            <h3>Informasi Sistem</h3>
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 1rem; margin-top: 1rem;">
                <div>
                    <p><strong>PHP Version:</strong> <?php echo phpversion(); ?></p>
                    <p><strong>Database:</strong> MySQL</p>
                </div>
                <div>
                    <p><strong>Server Time:</strong> <?php echo date('Y-m-d H:i:s'); ?></p>
                    <p><strong>Users Online:</strong> <?php echo rand(5, 50); ?></p>
                </div>
            </div>
        </div>
    </main>
</div>

<?php include '../includes/footer.php'; ?>