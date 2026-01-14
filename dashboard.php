<?php
require_once 'includes/auth-check.php';
require_once 'config/database.php';
require_once 'includes/functions.php';

$page_title = "Dashboard";
$additional_css = ['dashboard.css'];
$additional_js = ['dashboard.js'];

// Get user data
$user_id = $_SESSION['user_id'];
$user = getUserData($user_id, $pdo);

// Get user's quiz statistics
$stmt = $pdo->prepare("
    SELECT 
        COUNT(*) as total_quizzes,
        AVG(score) as average_score,
        SUM(time_taken) as total_time,
        MAX(score) as best_score,
        MIN(score) as worst_score
    FROM quiz_results 
    WHERE user_id = ?
");
$stmt->execute([$user_id]);
$stats = $stmt->fetch();

// Get recent quizzes
$stmt = $pdo->prepare("
    SELECT qr.*, s.subject_name 
    FROM quiz_results qr
    JOIN subjects s ON qr.subject_id = s.id
    WHERE qr.user_id = ?
    ORDER BY qr.completed_at DESC
    LIMIT 5
");
$stmt->execute([$user_id]);
$recent_quizzes = $stmt->fetchAll();

// Get user's subjects
$stmt = $pdo->prepare("
    SELECT * FROM subjects 
    WHERE education_level = ? 
    ORDER BY subject_name
");
$stmt->execute([$user['education_level']]);
$subjects = $stmt->fetchAll();
?>
<?php include 'includes/header.php'; ?>

<div class="dashboard-container">
    <aside class="dashboard-sidebar">
        <div class="sidebar-header">
            <div class="user-profile">
                <div class="user-avatar">
                    <?php if ($user['avatar'] && $user['avatar'] !== 'default.png'): ?>
                        <img src="assets/images/avatars/<?php echo escape($user['avatar']); ?>" alt="Avatar">
                    <?php else: ?>
                        <i class="fas fa-user"></i>
                    <?php endif; ?>
                </div>
                <div class="user-info">
                    <h3><?php echo escape($user['full_name']); ?></h3>
                    <p><?php echo getEducationLevelLabel($user['education_level']); ?> - Kelas <?php echo $user['grade']; ?></p>
                </div>
            </div>
        </div>
        
        <nav class="sidebar-nav">
            <ul>
                <li><a href="dashboard.php" class="active"><i class="fas fa-home"></i> <span>Dashboard</span></a></li>
                <li><a href="subjects.php"><i class="fas fa-book"></i> <span>Mata Pelajaran</span></a></li>
                <li><a href="quiz/start.php"><i class="fas fa-play-circle"></i> <span>Mulai Quiz</span></a></li>
                <li><a href="profile/history.php"><i class="fas fa-history"></i> <span>Riwayat</span></a></li>
                <li><a href="profile/index.php"><i class="fas fa-user-cog"></i> <span>Profil</span></a></li>
                <?php if ($_SESSION['is_admin']): ?>
                    <li><a href="admin/index.php"><i class="fas fa-cog"></i> <span>Admin</span></a></li>
                <?php endif; ?>
                <li><a href="logout.php"><i class="fas fa-sign-out-alt"></i> <span>Logout</span></a></li>
            </ul>
        </nav>
    </aside>
    
    <main class="dashboard-main">
        <header class="dashboard-header">
            <h1>Selamat Datang, <?php echo escape(explode(' ', $user['full_name'])[0]); ?>!</h1>
            <div class="header-actions">
                <div class="notification-bell">
                    <i class="fas fa-bell"></i>
                    <span class="notification-badge">3</span>
                </div>
                <a href="quiz/start.php" class="btn btn-primary">
                    <i class="fas fa-plus"></i> Quiz Baru
                </a>
            </div>
        </header>
        
        <!-- Stats Cards -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-icon" style="background: var(--primary);">
                    <i class="fas fa-tasks"></i>
                </div>
                <div class="stat-info">
                    <h3><?php echo $stats['total_quizzes'] ?? 0; ?></h3>
                    <p>Quiz Dikerjakan</p>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon" style="background: var(--success);">
                    <i class="fas fa-chart-line"></i>
                </div>
                <div class="stat-info">
                    <h3><?php echo round($stats['average_score'] ?? 0, 1); ?>%</h3>
                    <p>Rata-rata Nilai</p>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon" style="background: var(--warning);">
                    <i class="fas fa-clock"></i>
                </div>
                <div class="stat-info">
                    <h3><?php echo round(($stats['total_time'] ?? 0) / 60); ?>m</h3>
                    <p>Total Waktu</p>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon" style="background: var(--danger);">
                    <i class="fas fa-trophy"></i>
                </div>
                <div class="stat-info">
                    <h3><?php echo $stats['best_score'] ?? 0; ?>%</h3>
                    <p>Nilai Tertinggi</p>
                </div>
            </div>
        </div>
        
        <!-- Quick Actions -->
        <div class="card">
            <h2>Mulai Belajar</h2>
            <div class="subjects-grid">
                <?php foreach ($subjects as $subject): ?>
                    <a href="quiz/start.php?subject=<?php echo $subject['id']; ?>" class="subject-card">
                        <div class="subject-icon">
                            <i class="fas <?php echo $subject['icon'] ?? 'fa-book'; ?>"></i>
                        </div>
                        <h3><?php echo escape($subject['subject_name']); ?></h3>
                        <p>10 soal latihan</p>
                    </a>
                <?php endforeach; ?>
            </div>
        </div>
        
        <!-- Recent History -->
        <div class="card">
            <div class="table-header">
                <h3>Riwayat Terbaru</h3>
                <a href="profile/history.php" class="btn btn-secondary">Lihat Semua</a>
            </div>
            
            <?php if (empty($recent_quizzes)): ?>
                <div class="text-center" style="padding: 2rem;">
                    <i class="fas fa-history fa-3x mb-2" style="color: #ccc;"></i>
                    <p>Belum ada riwayat quiz</p>
                    <a href="quiz/start.php" class="btn btn-primary">Mulai Quiz Pertama</a>
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table>
                        <thead>
                            <tr>
                                <th>Mata Pelajaran</th>
                                <th>Tanggal</th>
                                <th>Skor</th>
                                <th>Waktu</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($recent_quizzes as $quiz): ?>
                                <?php
                                $score_class = 'score-high';
                                if ($quiz['score'] < 60) $score_class = 'score-low';
                                elseif ($quiz['score'] < 80) $score_class = 'score-medium';
                                ?>
                                <tr>
                                    <td><?php echo escape($quiz['subject_name']); ?></td>
                                    <td><?php echo date('d/m/Y H:i', strtotime($quiz['completed_at'])); ?></td>
                                    <td>
                                        <span class="score-badge <?php echo $score_class; ?>">
                                            <?php echo $quiz['score']; ?>%
                                        </span>
                                    </td>
                                    <td><?php echo round($quiz['time_taken'] / 60, 1); ?> menit</td>
                                    <td>
                                        <a href="quiz/result.php?id=<?php echo $quiz['id']; ?>" class="btn btn-secondary btn-sm">
                                            <i class="fas fa-eye"></i> Lihat
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </main>
</div>

<?php include 'includes/footer.php'; ?>