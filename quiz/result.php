<?php
require_once '../includes/auth-check.php';
require_once '../config/database.php';
require_once '../includes/functions.php';

$quiz_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($quiz_id <= 0) {
    header("Location: ../dashboard.php");
    exit();
}

// Get quiz result
$stmt = $pdo->prepare("
    SELECT qr.*, s.subject_name, u.full_name 
    FROM quiz_results qr
    JOIN subjects s ON qr.subject_id = s.id
    JOIN users u ON qr.user_id = u.id
    WHERE qr.id = ? AND qr.user_id = ?
");
$stmt->execute([$quiz_id, $_SESSION['user_id']]);
$quiz_result = $stmt->fetch();

if (!$quiz_result) {
    header("Location: ../dashboard.php?error=Hasil quiz tidak ditemukan");
    exit();
}

// Get user answers with questions
$stmt = $pdo->prepare("
    SELECT ua.*, q.question_text, q.option_a, q.option_b, q.option_c, q.option_d, 
           q.correct_answer, q.explanation, q.difficulty
    FROM user_answers ua
    JOIN questions q ON ua.question_id = q.id
    WHERE ua.quiz_result_id = ?
    ORDER BY ua.id
");
$stmt->execute([$quiz_id]);
$answers = $stmt->fetchAll();

// Calculate statistics
$correct_count = 0;
foreach ($answers as $answer) {
    if ($answer['is_correct']) {
        $correct_count++;
    }
}

$page_title = "Hasil Quiz";
$additional_css = ['quiz.css'];
?>
<?php include '../includes/header.php'; ?>

<div class="result-container">
    <div class="result-header">
        <h1><i class="fas fa-chart-line"></i> Hasil Quiz</h1>
        <a href="../dashboard.php" class="btn btn-secondary">
            <i class="fas fa-arrow-left"></i> Kembali ke Dashboard
        </a>
    </div>
    
    <!-- Summary -->
    <div class="card">
        <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 2rem;">
            <div>
                <h2><?php echo escape($quiz_result['subject_name']); ?></h2>
                <p>Nama: <?php echo escape($quiz_result['full_name']); ?></p>
                <p>Tanggal: <?php echo date('d/m/Y H:i', strtotime($quiz_result['completed_at'])); ?></p>
                <p>Waktu: <?php echo round($quiz_result['time_taken'] / 60, 1); ?> menit</p>
            </div>
            
            <div style="text-align: center;">
                <div style="position: relative; width: 150px; height: 150px; margin: 0 auto;">
                    <svg width="150" height="150" viewBox="0 0 150 150">
                        <circle cx="75" cy="75" r="65" fill="none" stroke="#f0f0f0" stroke-width="15"/>
                        <?php
                        $score_color = '#10b981'; // green
                        if ($quiz_result['score'] < 60) $score_color = '#ef4444'; // red
                        elseif ($quiz_result['score'] < 80) $score_color = '#f59e0b'; // yellow
                        
                        $circumference = 2 * M_PI * 65;
                        $offset = $circumference - (($quiz_result['score'] / 100) * $circumference);
                        ?>
                        <circle cx="75" cy="75" r="65" fill="none" 
                                stroke="<?php echo $score_color; ?>" 
                                stroke-width="15" 
                                stroke-dasharray="<?php echo $circumference; ?>"
                                stroke-dashoffset="<?php echo $offset; ?>"
                                stroke-linecap="round"
                                transform="rotate(-90 75 75)"/>
                    </svg>
                    <div style="position: absolute; top: 50%; left: 50%; transform: translate(-50%, -50%); text-align: center;">
                        <h1 style="font-size: 2.5rem; margin: 0; color: <?php echo $score_color; ?>;">
                            <?php echo $quiz_result['score']; ?>%
                        </h1>
                        <p style="margin: 0; color: var(--gray);">Nilai</p>
                    </div>
                </div>
            </div>
        </div>
        
        <div style="display: grid; grid-template-columns: repeat(3, 1fr); gap: 1rem; margin-top: 2rem;">
            <div class="detail-item correct" style="text-align: center;">
                <i class="fas fa-check-circle fa-2x"></i>
                <h3><?php echo $correct_count; ?></h3>
                <p>Benar</p>
            </div>
            
            <div class="detail-item wrong" style="text-align: center;">
                <i class="fas fa-times-circle fa-2x"></i>
                <h3><?php echo count($answers) - $correct_count; ?></h3>
                <p>Salah</p>
            </div>
            
            <div class="detail-item total" style="text-align: center;">
                <i class="fas fa-list-ol fa-2x"></i>
                <h3><?php echo count($answers); ?></h3>
                <p>Total Soal</p>
            </div>
        </div>
    </div>
    
    <!-- Action Buttons -->
    <div style="display: flex; gap: 1rem; margin: 2rem 0; flex-wrap: wrap;">
        <a href="start.php?subject=<?php echo $quiz_result['subject_id']; ?>" class="btn btn-primary">
            <i class="fas fa-redo"></i> Coba Lagi
        </a>
        <a href="../dashboard.php" class="btn btn-secondary">
            <i class="fas fa-home"></i> Dashboard
        </a>
        <button onclick="window.print()" class="btn btn-success">
            <i class="fas fa-print"></i> Cetak Hasil
        </button>
    </div>
    
    <!-- Review Answers -->
    <div class="card">
        <h3><i class="fas fa-clipboard-check"></i> Review Jawaban</h3>
        
        <?php foreach ($answers as $index => $answer): ?>
        <div class="review-question <?php echo $answer['is_correct'] ? 'correct' : 'incorrect'; ?>" 
             style="margin-bottom: 2rem; padding: 1.5rem; border-radius: 10px;">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1rem;">
                <h4 style="margin: 0;">Soal <?php echo $index + 1; ?></h4>
                <span class="difficulty-badge difficulty-<?php echo $answer['difficulty']; ?>" 
                      style="font-size: 0.8rem;">
                    <?php 
                    $difficulty_labels = [
                        'easy' => 'Mudah',
                        'medium' => 'Sedang',
                        'hard' => 'Sulit'
                    ];
                    echo $difficulty_labels[$answer['difficulty']];
                    ?>
                </span>
            </div>
            
            <p><?php echo nl2br(escape($answer['question_text'])); ?></p>
            
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem; margin-top: 1rem;">
                <div style="padding: 1rem; background: <?php echo $answer['is_correct'] ? '#d1fae5' : '#fee2e2'; ?>; 
                     border-radius: 8px;">
                    <h5 style="margin: 0 0 0.5rem 0;">Jawaban Anda:</h5>
                    <p style="margin: 0; font-weight: bold;">
                        <?php echo escape($answer['user_answer']); ?>. 
                        <?php 
                        $option_var = 'option_' . strtolower($answer['user_answer']);
                        echo escape($answer[$option_var] ?? '-');
                        ?>
                    </p>
                </div>
                
                <?php if (!$answer['is_correct']): ?>
                <div style="padding: 1rem; background: #d1fae5; border-radius: 8px;">
                    <h5 style="margin: 0 0 0.5rem 0;">Jawaban Benar:</h5>
                    <p style="margin: 0; font-weight: bold;">
                        <?php echo escape($answer['correct_answer']); ?>. 
                        <?php 
                        $option_var = 'option_' . strtolower($answer['correct_answer']);
                        echo escape($answer[$option_var] ?? '-');
                        ?>
                    </p>
                </div>
                <?php endif; ?>
            </div>
            
            <?php if (!empty($answer['explanation'])): ?>
            <div style="margin-top: 1rem; padding: 1rem; background: #f0f9ff; border-radius: 8px;">
                <h5 style="margin: 0 0 0.5rem 0; color: var(--primary);">
                    <i class="fas fa-lightbulb"></i> Penjelasan:
                </h5>
                <p style="margin: 0;"><?php echo nl2br(escape($answer['explanation'])); ?></p>
            </div>
            <?php endif; ?>
        </div>
        <?php endforeach; ?>
    </div>
    
    <!-- Recommendations -->
    <?php
    $recommendation = '';
    $button_class = 'btn-primary';
    
    if ($quiz_result['score'] >= 90) {
        $recommendation = 'Luar biasa! Pertahankan prestasimu. Coba tingkatkan ke soal dengan tingkat kesulitan lebih tinggi.';
        $button_class = 'btn-success';
    } elseif ($quiz_result['score'] >= 70) {
        $recommendation = 'Bagus! Pemahamanmu sudah cukup baik. Fokus pada area yang masih sering salah.';
        $button_class = 'btn-primary';
    } else {
        $recommendation = 'Perlu peningkatan. Disarankan untuk mempelajari kembali materi dan mencoba quiz lagi.';
        $button_class = 'btn-warning';
    }
    ?>
    
    <div class="card" style="background: linear-gradient(135deg, var(--primary), var(--secondary)); color: white;">
        <h3><i class="fas fa-star"></i> Rekomendasi Belajar</h3>
        <p style="font-size: 1.1rem;"><?php echo $recommendation; ?></p>
        <a href="start.php?subject=<?php echo $quiz_result['subject_id']; ?>" 
           class="btn <?php echo $button_class; ?>" 
           style="background: white; color: var(--primary);">
            <i class="fas fa-redo"></i> Latihan Lagi
        </a>
    </div>
</div>

<?php include '../includes/footer.php'; ?>