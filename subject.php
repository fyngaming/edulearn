<?php
require_once 'includes/auth-check.php';
require_once 'config/database.php';
require_once 'includes/functions.php';

$page_title = "Mata Pelajaran";
$additional_css = ['dashboard.css'];

// Get user's education level
$education_level = $_SESSION['education_level'];

// Get subjects for user's education level
$stmt = $pdo->prepare("
    SELECT * FROM subjects 
    WHERE education_level = ? 
    ORDER BY subject_name
");
$stmt->execute([$education_level]);
$subjects = $stmt->fetchAll();

// Get quiz counts for each subject
$quiz_counts = [];
foreach ($subjects as $subject) {
    $stmt = $pdo->prepare("
        SELECT COUNT(*) as count FROM quiz_results 
        WHERE user_id = ? AND subject_id = ?
    ");
    $stmt->execute([$_SESSION['user_id'], $subject['id']]);
    $result = $stmt->fetch();
    $quiz_counts[$subject['id']] = $result['count'];
}
?>
<?php include 'includes/header.php'; ?>

<div class="dashboard-container">
    <?php include 'includes/sidebar.php'; ?>
    
    <main class="dashboard-main">
        <header class="dashboard-header">
            <h1>Mata Pelajaran</h1>
            <p><?php echo getEducationLevelLabel($education_level); ?> - Kelas <?php echo $_SESSION['grade']; ?></p>
        </header>
        
        <div class="subjects-grid" style="margin-top: 2rem;">
            <?php foreach ($subjects as $subject): ?>
                <div class="subject-card" style="text-align: left; padding: 1.5rem;">
                    <div style="display: flex; align-items: center; gap: 15px; margin-bottom: 1rem;">
                        <div class="subject-icon" style="width: 50px; height: 50px; font-size: 1.2rem;">
                            <i class="fas <?php echo $subject['icon'] ?? 'fa-book'; ?>"></i>
                        </div>
                        <div>
                            <h3 style="margin: 0;"><?php echo escape($subject['subject_name']); ?></h3>
                            <small style="color: var(--gray);"><?php echo getEducationLevelLabel($subject['education_level']); ?></small>
                        </div>
                    </div>
                    
                    <?php if (!empty($subject['description'])): ?>
                        <p style="color: var(--gray); font-size: 0.9rem; margin-bottom: 1rem;">
                            <?php echo escape($subject['description']); ?>
                        </p>
                    <?php endif; ?>
                    
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-top: 1rem;">
                        <span style="font-size: 0.9rem; color: var(--gray);">
                            <i class="fas fa-history"></i> 
                            <?php echo $quiz_counts[$subject['id']] ?? 0; ?> quiz dikerjakan
                        </span>
                        <a href="quiz/start.php?subject=<?php echo $subject['id']; ?>" class="btn btn-primary btn-sm">
                            Mulai Belajar
                        </a>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
        
        <?php if (empty($subjects)): ?>
            <div class="card text-center" style="padding: 3rem;">
                <i class="fas fa-book fa-3x mb-2" style="color: #ccc;"></i>
                <h3>Belum ada mata pelajaran</h3>
                <p>Mata pelajaran untuk tingkat pendidikan Anda akan segera tersedia.</p>
            </div>
        <?php endif; ?>
    </main>
</div>

<?php include 'includes/footer.php'; ?>