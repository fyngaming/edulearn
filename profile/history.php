<?php
require_once '../includes/auth-check.php';
require_once '../config/database.php';
require_once '../includes/functions.php';

$page_title = "Riwayat Belajar";
$additional_css = ['dashboard.css'];

$user_id = $_SESSION['user_id'];

// Get filter parameters
$subject_filter = isset($_GET['subject']) ? intval($_GET['subject']) : 0;
$date_from = $_GET['date_from'] ?? '';
$date_to = $_GET['date_to'] ?? '';
$page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$limit = 10;
$offset = ($page - 1) * $limit;

// Build query
$query = "
    SELECT qr.*, s.subject_name 
    FROM quiz_results qr
    JOIN subjects s ON qr.subject_id = s.id
    WHERE qr.user_id = ?
";

$params = [$user_id];
$types = 'i';

if ($subject_filter > 0) {
    $query .= " AND qr.subject_id = ?";
    $params[] = $subject_filter;
    $types .= 'i';
}

if (!empty($date_from)) {
    $query .= " AND DATE(qr.completed_at) >= ?";
    $params[] = $date_from;
    $types .= 's';
}

if (!empty($date_to)) {
    $query .= " AND DATE(qr.completed_at) <= ?";
    $params[] = $date_to;
    $types .= 's';
}

// Get total count
$count_query = "SELECT COUNT(*) as total FROM ($query) as t";
$stmt = $pdo->prepare(str_replace('qr.*, s.subject_name', 'COUNT(*) as total', $query));
$stmt->execute($params);
$total_results = $stmt->fetch()['total'];
$total_pages = ceil($total_results / $limit);

// Add ordering and pagination
$query .= " ORDER BY qr.completed_at DESC LIMIT ? OFFSET ?";
$params[] = $limit;
$params[] = $offset;
$types .= 'ii';

// Execute query
$stmt = $pdo->prepare($query);
$stmt->execute($params);
$history = $stmt->fetchAll();

// Get subjects for filter dropdown
$stmt = $pdo->prepare("SELECT id, subject_name FROM subjects ORDER BY subject_name");
$stmt->execute();
$subjects = $stmt->fetchAll();
?>
<?php include '../includes/header.php'; ?>

<div class="dashboard-container">
    <?php include '../includes/sidebar.php'; ?>
    
    <main class="dashboard-main">
        <header class="dashboard-header">
            <h1>Riwayat Belajar</h1>
            <p>Total <?php echo $total_results; ?> quiz dikerjakan</p>
        </header>
        
        <!-- Filter -->
        <div class="card">
            <h3>Filter Riwayat</h3>
            <form method="GET" action="">
                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 1rem;">
                    <div>
                        <label for="subject">Mata Pelajaran</label>
                        <select id="subject" name="subject" class="form-control">
                            <option value="">Semua Mata Pelajaran</option>
                            <?php foreach ($subjects as $subject): ?>
                                <option value="<?php echo $subject['id']; ?>" 
                                    <?php echo $subject_filter == $subject['id'] ? 'selected' : ''; ?>>
                                    <?php echo escape($subject['subject_name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div>
                        <label for="date_from">Dari Tanggal</label>
                        <input type="date" id="date_from" name="date_from" 
                               value="<?php echo escape($date_from); ?>" class="form-control">
                    </div>
                    
                    <div>
                        <label for="date_to">Sampai Tanggal</label>
                        <input type="date" id="date_to" name="date_to" 
                               value="<?php echo escape($date_to); ?>" class="form-control">
                    </div>
                </div>
                
                <div style="margin-top: 1rem; display: flex; gap: 1rem;">
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-filter"></i> Terapkan Filter
                    </button>
                    <a href="history.php" class="btn btn-secondary">
                        <i class="fas fa-times"></i> Reset
                    </a>
                </div>
            </form>
        </div>
        
        <!-- History Table -->
        <div class="card" style="margin-top: 2rem;">
            <?php if (empty($history)): ?>
                <div class="text-center" style="padding: 3rem;">
                    <i class="fas fa-history fa-3x mb-2" style="color: #ccc;"></i>
                    <h3>Tidak ada riwayat</h3>
                    <p>Belum ada quiz yang dikerjakan.</p>
                    <a href="../quiz/start.php" class="btn btn-primary">Mulai Quiz Pertama</a>
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table>
                        <thead>
                            <tr>
                                <th>Mata Pelajaran</th>
                                <th>Tanggal</th>
                                <th>Skor</th>
                                <th>Soal</th>
                                <th>Waktu</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($history as $quiz): ?>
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
                                    <td><?php echo $quiz['total_questions']; ?> soal</td>
                                    <td><?php echo round($quiz['time_taken'] / 60, 1); ?>m</td>
                                    <td>
                                        <a href="../quiz/result.php?id=<?php echo $quiz['id']; ?>" 
                                           class="btn btn-secondary btn-sm">
                                            <i class="fas fa-eye"></i> Detail
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                
                <!-- Pagination -->
                <?php if ($total_pages > 1): ?>
                <div style="margin-top: 2rem; display: flex; justify-content: center;">
                    <nav>
                        <ul style="display: flex; list-style: none; gap: 0.5rem; padding: 0;">
                            <?php if ($page > 1): ?>
                                <li>
                                    <a href="?page=<?php echo $page - 1; ?><?php 
                                        echo $subject_filter ? '&subject=' . $subject_filter : '';
                                        echo $date_from ? '&date_from=' . urlencode($date_from) : '';
                                        echo $date_to ? '&date_to=' . urlencode($date_to) : '';
                                    ?>" class="btn btn-sm">
                                        &laquo; Sebelumnya
                                    </a>
                                </li>
                            <?php endif; ?>
                            
                            <?php 
                            $start_page = max(1, $page - 2);
                            $end_page = min($total_pages, $page + 2);
                            
                            for ($i = $start_page; $i <= $end_page; $i++): 
                            ?>
                                <li>
                                    <a href="?page=<?php echo $i; ?><?php 
                                        echo $subject_filter ? '&subject=' . $subject_filter : '';
                                        echo $date_from ? '&date_from=' . urlencode($date_from) : '';
                                        echo $date_to ? '&date_to=' . urlencode($date_to) : '';
                                    ?>" 
                                    class="btn btn-sm <?php echo $i == $page ? 'btn-primary' : 'btn-secondary'; ?>">
                                        <?php echo $i; ?>
                                    </a>
                                </li>
                            <?php endfor; ?>
                            
                            <?php if ($page < $total_pages): ?>
                                <li>
                                    <a href="?page=<?php echo $page + 1; ?><?php 
                                        echo $subject_filter ? '&subject=' . $subject_filter : '';
                                        echo $date_from ? '&date_from=' . urlencode($date_from) : '';
                                        echo $date_to ? '&date_to=' . urlencode($date_to) : '';
                                    ?>" class="btn btn-sm">
                                        Selanjutnya &raquo;
                                    </a>
                                </li>
                            <?php endif; ?>
                        </ul>
                    </nav>
                </div>
                <?php endif; ?>
            <?php endif; ?>
        </div>
        
        <!-- Statistics -->
        <div class="card" style="margin-top: 2rem;">
            <h3>Statistik Belajar</h3>
            
            <?php
            // Get overall statistics
            $stmt = $pdo->prepare("
                SELECT 
                    COUNT(*) as total_quizzes,
                    AVG(score) as avg_score,
                    MAX(score) as best_score,
                    MIN(score) as worst_score,
                    SUM(time_taken) as total_time
                FROM quiz_results 
                WHERE user_id = ?
            ");
            $stmt->execute([$user_id]);
            $stats = $stmt->fetch();
            
            // Get subject-wise statistics
            $stmt = $pdo->prepare("
                SELECT s.subject_name, 
                       COUNT(qr.id) as quiz_count,
                       AVG(qr.score) as avg_score
                FROM quiz_results qr
                JOIN subjects s ON qr.subject_id = s.id
                WHERE qr.user_id = ?
                GROUP BY s.id, s.subject_name
                ORDER BY quiz_count DESC
                LIMIT 5
            ");
            $stmt->execute([$user_id]);
            $subject_stats = $stmt->fetchAll();
            ?>
            
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 1rem; margin-bottom: 2rem;">
                <div class="stat-card">
                    <h4><?php echo $stats['total_quizzes']; ?></h4>
                    <p>Total Quiz</p>
                </div>
                
                <div class="stat-card">
                    <h4><?php echo round($stats['avg_score'], 1); ?>%</h4>
                    <p>Rata-rata Nilai</p>
                </div>
                
                <div class="stat-card">
                    <h4><?php echo $stats['best_score']; ?>%</h4>
                    <p>Nilai Tertinggi</p>
                </div>
                
                <div class="stat-card">
                    <h4><?php echo round($stats['total_time'] / 3600, 1); ?> jam</h4>
                    <p>Total Waktu Belajar</p>
                </div>
            </div>
            
            <?php if (!empty($subject_stats)): ?>
            <div>
                <h4>Top 5 Mata Pelajaran</h4>
                <div class="table-responsive">
                    <table>
                        <thead>
                            <tr>
                                <th>Mata Pelajaran</th>
                                <th>Jumlah Quiz</th>
                                <th>Rata-rata Nilai</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($subject_stats as $stat): ?>
                            <tr>
                                <td><?php echo escape($stat['subject_name']); ?></td>
                                <td><?php echo $stat['quiz_count']; ?></td>
                                <td><?php echo round($stat['avg_score'], 1); ?>%</td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
            <?php endif; ?>
        </div>
    </main>
</div>

<?php include '../includes/footer.php'; ?>