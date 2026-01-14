<?php
require_once '../includes/auth-check.php';
require_once '../config/database.php';
require_once '../includes/functions.php';

$page_title = "Profil Pengguna";
$additional_css = ['dashboard.css'];

// Get user data
$user_id = $_SESSION['user_id'];
$user = getUserData($user_id, $pdo);

// Update profile if form submitted
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $full_name = trim($_POST['full_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $education_level = $_POST['education_level'] ?? '';
    $grade = intval($_POST['grade'] ?? 1);
    
    // Validation
    if (empty($full_name) || empty($email)) {
        $_SESSION['error'] = "Nama lengkap dan email harus diisi";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $_SESSION['error'] = "Email tidak valid";
    } else {
        try {
            // Check if email already exists (excluding current user)
            $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ? AND id != ?");
            $stmt->execute([$email, $user_id]);
            if ($stmt->fetch()) {
                $_SESSION['error'] = "Email sudah digunakan oleh pengguna lain";
            } else {
                // Update user
                $stmt = $pdo->prepare("
                    UPDATE users 
                    SET full_name = ?, email = ?, education_level = ?, grade = ?, updated_at = NOW()
                    WHERE id = ?
                ");
                $stmt->execute([$full_name, $email, $education_level, $grade, $user_id]);
                
                // Update session
                $_SESSION['full_name'] = $full_name;
                $_SESSION['email'] = $email;
                $_SESSION['education_level'] = $education_level;
                $_SESSION['grade'] = $grade;
                
                $_SESSION['success'] = "Profil berhasil diperbarui";
                header("Location: index.php");
                exit();
            }
        } catch (PDOException $e) {
            $_SESSION['error'] = "Terjadi kesalahan saat memperbarui profil";
        }
    }
}
?>
<?php include '../includes/header.php'; ?>

<div class="dashboard-container">
    <?php include '../includes/sidebar.php'; ?>
    
    <main class="dashboard-main">
        <header class="dashboard-header">
            <h1>Profil Pengguna</h1>
        </header>
        
        <div class="card">
            <form method="POST" action="">
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 2rem;">
                    <div>
                        <div class="form-group">
                            <label for="full_name">Nama Lengkap</label>
                            <input type="text" id="full_name" name="full_name" 
                                   value="<?php echo escape($user['full_name']); ?>" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="username">Username</label>
                            <input type="text" id="username" value="<?php echo escape($user['username']); ?>" disabled>
                            <small>Username tidak dapat diubah</small>
                        </div>
                        
                        <div class="form-group">
                            <label for="email">Email</label>
                            <input type="email" id="email" name="email" 
                                   value="<?php echo escape($user['email']); ?>" required>
                        </div>
                    </div>
                    
                    <div>
                        <div class="form-group">
                            <label for="education_level">Tingkat Pendidikan</label>
                            <select id="education_level" name="education_level" required>
                                <option value="SD" <?php echo $user['education_level'] === 'SD' ? 'selected' : ''; ?>>SD</option>
                                <option value="SMP" <?php echo $user['education_level'] === 'SMP' ? 'selected' : ''; ?>>SMP</option>
                                <option value="SMA" <?php echo $user['education_level'] === 'SMA' ? 'selected' : ''; ?>>SMA</option>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label for="grade">Kelas</label>
                            <select id="grade" name="grade" required>
                                <?php
                                $grades = [
                                    'SD' => range(1, 6),
                                    'SMP' => range(7, 9),
                                    'SMA' => range(10, 12)
                                ];
                                
                                $current_level = $user['education_level'];
                                foreach ($grades[$current_level] as $g): ?>
                                    <option value="<?php echo $g; ?>" 
                                        <?php echo $user['grade'] == $g ? 'selected' : ''; ?>>
                                        Kelas <?php echo $g; ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label>Tanggal Bergabung</label>
                            <input type="text" value="<?php echo date('d/m/Y', strtotime($user['created_at'])); ?>" disabled>
                        </div>
                    </div>
                </div>
                
                <div style="margin-top: 2rem;">
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save"></i> Simpan Perubahan
                    </button>
                    <a href="../dashboard.php" class="btn btn-secondary">
                        <i class="fas fa-times"></i> Batal
                    </a>
                </div>
            </form>
        </div>
        
        <!-- Account Stats -->
        <div class="card" style="margin-top: 2rem;">
            <h3>Statistik Akun</h3>
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 1rem;">
                <?php
                // Get total quizzes
                $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM quiz_results WHERE user_id = ?");
                $stmt->execute([$user_id]);
                $total_quizzes = $stmt->fetch()['count'];
                
                // Get average score
                $stmt = $pdo->prepare("SELECT AVG(score) as avg_score FROM quiz_results WHERE user_id = ?");
                $stmt->execute([$user_id]);
                $avg_score = round($stmt->fetch()['avg_score'] ?? 0, 1);
                
                // Get total time
                $stmt = $pdo->prepare("SELECT SUM(time_taken) as total_time FROM quiz_results WHERE user_id = ?");
                $stmt->execute([$user_id]);
                $total_time = $stmt->fetch()['total_time'] ?? 0;
                $total_hours = floor($total_time / 3600);
                $total_minutes = floor(($total_time % 3600) / 60);
                ?>
                
                <div class="stat-card" style="background: #f8f9fa; padding: 1rem; border-radius: 8px;">
                    <h4><?php echo $total_quizzes; ?></h4>
                    <p>Total Quiz</p>
                </div>
                
                <div class="stat-card" style="background: #f8f9fa; padding: 1rem; border-radius: 8px;">
                    <h4><?php echo $avg_score; ?>%</h4>
                    <p>Rata-rata Nilai</p>
                </div>
                
                <div class="stat-card" style="background: #f8f9fa; padding: 1rem; border-radius: 8px;">
                    <h4><?php echo $total_hours; ?>j <?php echo $total_minutes; ?>m</h4>
                    <p>Total Waktu Belajar</p>
                </div>
            </div>
        </div>
        
        <!-- Danger Zone -->
        <div class="card" style="margin-top: 2rem; border: 2px solid var(--danger);">
            <h3 style="color: var(--danger);"><i class="fas fa-exclamation-triangle"></i> Zona Bahaya</h3>
            <p>Hati-hati dengan tindakan berikut. Tindakan ini tidak dapat dibatalkan.</p>
            
            <div style="margin-top: 1rem;">
                <a href="reset-progress.php" class="btn btn-warning" 
                   onclick="return confirm('Yakin ingin menghapus semua riwayat belajar?')">
                    <i class="fas fa-trash"></i> Hapus Riwayat Belajar
                </a>
                
                <a href="../logout.php" class="btn btn-danger">
                    <i class="fas fa-sign-out-alt"></i> Logout
                </a>
            </div>
        </div>
    </main>
</div>

<script>
// Update grade options when education level changes
document.getElementById('education_level').addEventListener('change', function() {
    const level = this.value;
    const gradeSelect = document.getElementById('grade');
    
    let grades = [];
    if (level === 'SD') grades = [1, 2, 3, 4, 5, 6];
    else if (level === 'SMP') grades = [7, 8, 9];
    else if (level === 'SMA') grades = [10, 11, 12];
    
    // Clear and repopulate
    gradeSelect.innerHTML = '';
    grades.forEach(grade => {
        const option = document.createElement('option');
        option.value = grade;
        option.textContent = `Kelas ${grade}`;
        gradeSelect.appendChild(option);
    });
});
</script>

<?php include '../includes/footer.php'; ?>