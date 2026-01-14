<?php
session_start();
// Jika sudah login, redirect ke dashboard
if (isset($_SESSION['user_id'])) {
    header("Location: dashboard.php");
    exit();
}

$page_title = "Daftar - EduLearn";
$additional_css = ['auth.css'];
$hide_header = true;
$hide_footer = true;

// Get education level from URL if exists
$default_level = $_GET['level'] ?? 'SD';
?>
<?php include 'includes/header.php'; ?>

<div class="auth-container">
    <div class="auth-card">
        <div class="auth-header">
            <i class="fas fa-user-plus"></i>
            <h1>Daftar Akun Baru</h1>
            <p>Bergabung dengan ribuan siswa lainnya</p>
        </div>
        
        <?php if (isset($_GET['error'])): ?>
            <div class="alert alert-error">
                <i class="fas fa-exclamation-circle"></i>
                <?php echo htmlspecialchars($_GET['error']); ?>
            </div>
        <?php endif; ?>
        
        <form action="process-register.php" method="POST" class="auth-form">
            <div class="form-group">
                <label for="full_name">Nama Lengkap</label>
                <div class="input-group">
                    <i class="fas fa-user"></i>
                    <input type="text" id="full_name" name="full_name" placeholder="Masukkan nama lengkap" required>
                </div>
            </div>
            
            <div class="form-group">
                <label for="username">Username</label>
                <div class="input-group">
                    <i class="fas fa-at"></i>
                    <input type="text" id="username" name="username" placeholder="Pilih username" required>
                </div>
            </div>
            
            <div class="form-group">
                <label for="email">Email</label>
                <div class="input-group">
                    <i class="fas fa-envelope"></i>
                    <input type="email" id="email" name="email" placeholder="Masukkan email" required>
                </div>
            </div>
            
            <div class="form-group">
                <label for="password">Password</label>
                <div class="input-group">
                    <i class="fas fa-lock"></i>
                    <input type="password" id="password" name="password" placeholder="Buat password" required>
                    <button type="button" class="password-toggle" id="togglePassword">
                        <i class="fas fa-eye"></i>
                    </button>
                </div>
                <small>Minimal 8 karakter</small>
            </div>
            
            <div class="form-group">
                <label for="confirm_password">Konfirmasi Password</label>
                <div class="input-group">
                    <i class="fas fa-lock"></i>
                    <input type="password" id="confirm_password" name="confirm_password" placeholder="Ulangi password" required>
                    <button type="button" class="password-toggle" id="toggleConfirmPassword">
                        <i class="fas fa-eye"></i>
                    </button>
                </div>
            </div>
            
            <div class="form-group">
                <label for="education_level">Tingkat Pendidikan</label>
                <div class="input-group">
                    <i class="fas fa-graduation-cap"></i>
                    <select id="education_level" name="education_level" required>
                        <option value="SD" <?php echo $default_level === 'SD' ? 'selected' : ''; ?>>Sekolah Dasar (SD)</option>
                        <option value="SMP" <?php echo $default_level === 'SMP' ? 'selected' : ''; ?>>Sekolah Menengah Pertama (SMP)</option>
                        <option value="SMA" <?php echo $default_level === 'SMA' ? 'selected' : ''; ?>>Sekolah Menengah Atas (SMA)</option>
                    </select>
                </div>
            </div>
            
            <div class="form-group">
                <label for="grade">Kelas</label>
                <div class="input-group">
                    <i class="fas fa-chalkboard"></i>
                    <select id="grade" name="grade" required>
                        <!-- Options akan diisi oleh JavaScript -->
                    </select>
                </div>
            </div>
            
            <div class="form-group">
                <div class="checkbox">
                    <input type="checkbox" id="terms" name="terms" required>
                    <label for="terms">Saya menyetujui <a href="#">Syarat & Ketentuan</a> dan <a href="#">Kebijakan Privasi</a></label>
                </div>
            </div>
            
            <button type="submit" class="btn btn-primary btn-block">
                <i class="fas fa-user-plus"></i> Daftar Sekarang
            </button>
            
            <div class="auth-links">
                <p>Sudah punya akun? <a href="login.php">Masuk di sini</a></p>
                <a href="index.php" class="btn btn-secondary btn-block">
                    <i class="fas fa-arrow-left"></i> Kembali ke Beranda
                </a>
            </div>
        </form>
    </div>
</div>

<script>
// Update kelas berdasarkan tingkat pendidikan
const educationLevelSelect = document.getElementById('education_level');
const gradeSelect = document.getElementById('grade');

function updateGradeOptions() {
    const level = educationLevelSelect.value;
    let grades = [];
    
    if (level === 'SD') {
        grades = [1, 2, 3, 4, 5, 6];
    } else if (level === 'SMP') {
        grades = [7, 8, 9];
    } else if (level === 'SMA') {
        grades = [10, 11, 12];
    }
    
    // Clear existing options
    gradeSelect.innerHTML = '';
    
    // Add new options
    grades.forEach(grade => {
        const option = document.createElement('option');
        option.value = grade;
        option.textContent = `Kelas ${grade}`;
        gradeSelect.appendChild(option);
    });
}

// Initial update
updateGradeOptions();

// Update when education level changes
educationLevelSelect.addEventListener('change', updateGradeOptions);

// Toggle password visibility
document.getElementById('togglePassword').addEventListener('click', function() {
    const passwordInput = document.getElementById('password');
    const icon = this.querySelector('i');
    
    if (passwordInput.type === 'password') {
        passwordInput.type = 'text';
        icon.classList.remove('fa-eye');
        icon.classList.add('fa-eye-slash');
    } else {
        passwordInput.type = 'password';
        icon.classList.remove('fa-eye-slash');
        icon.classList.add('fa-eye');
    }
});

document.getElementById('toggleConfirmPassword').addEventListener('click', function() {
    const passwordInput = document.getElementById('confirm_password');
    const icon = this.querySelector('i');
    
    if (passwordInput.type === 'password') {
        passwordInput.type = 'text';
        icon.classList.remove('fa-eye');
        icon.classList.add('fa-eye-slash');
    } else {
        passwordInput.type = 'password';
        icon.classList.remove('fa-eye-slash');
        icon.classList.add('fa-eye');
    }
});

// Password validation
document.querySelector('form').addEventListener('submit', function(e) {
    const password = document.getElementById('password').value;
    const confirmPassword = document.getElementById('confirm_password').value;
    
    if (password !== confirmPassword) {
        e.preventDefault();
        alert('Password dan konfirmasi password tidak sama!');
        return false;
    }
    
    if (password.length < 8) {
        e.preventDefault();
        alert('Password harus minimal 8 karakter!');
        return false;
    }
    
    return true;
});
</script>

<?php include 'includes/footer.php'; ?>