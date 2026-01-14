<?php
$page_title = "Platform Pembelajaran Interaktif";
$additional_css = ['auth.css'];
?>
<?php include 'includes/header.php'; ?>

<section class="hero">
    <div class="container">
        <h1>Belajar Lebih Menyenangkan dengan EduLearn</h1>
        <p>Platform pembelajaran online interaktif untuk siswa SD, SMP, dan SMA dengan ribuan soal latihan dan sistem evaluasi real-time.</p>
        
        <?php if (!isset($_SESSION['user_id'])): ?>
            <div class="cta-buttons">
                <a href="register.php" class="btn btn-primary">Mulai Belajar Gratis</a>
                <a href="login.php" class="btn btn-secondary">Masuk</a>
            </div>
        <?php else: ?>
            <div class="cta-buttons">
                <a href="dashboard.php" class="btn btn-primary">Lanjutkan Belajar</a>
                <a href="subjects.php" class="btn btn-secondary">Lihat Mata Pelajaran</a>
            </div>
        <?php endif; ?>
    </div>
</section>

<section id="features" class="features">
    <div class="container">
        <h2 class="text-center">Fitur Unggulan</h2>
        <div class="features-grid">
            <div class="feature-card">
                <div class="feature-icon">
                    <i class="fas fa-graduation-cap"></i>
                </div>
                <h3>Multi Tingkat</h3>
                <p>Materi disesuaikan untuk SD (kelas 1-6), SMP (kelas 7-9), dan SMA (kelas 10-12)</p>
            </div>
            
            <div class="feature-card">
                <div class="feature-icon">
                    <i class="fas fa-book-open"></i>
                </div>
                <h3>Mata Pelajaran Lengkap</h3>
                <p>Matematika, IPA, IPS, Bahasa, dan semua mata pelajaran sesuai kurikulum</p>
            </div>
            
            <div class="feature-card">
                <div class="feature-icon">
                    <i class="fas fa-chart-line"></i>
                </div>
                <h3>Analisis Hasil</h3>
                <p>Pantau perkembangan belajar dengan laporan dan statistik detail</p>
            </div>
            
            <div class="feature-card">
                <div class="feature-icon">
                    <i class="fas fa-history"></i>
                </div>
                <h3>Riwayat Belajar</h3>
                <p>Simpan dan review hasil latihan sebelumnya kapan saja</p>
            </div>
        </div>
    </div>
</section>

<section id="levels" class="levels">
    <div class="container">
        <h2 class="text-center">Pilih Tingkat Pendidikan</h2>
        <div class="levels-container">
            <!-- SD Card -->
            <div class="level-card level-sd">
                <div class="level-header">
                    <h3><i class="fas fa-school"></i> Sekolah Dasar</h3>
                    <p>Kelas 1 - 6</p>
                </div>
                <div class="level-content">
                    <h4>Mata Pelajaran:</h4>
                    <ul>
                        <li><i class="fas fa-check"></i> Matematika</li>
                        <li><i class="fas fa-check"></i> IPA</li>
                        <li><i class="fas fa-check"></i> IPS</li>
                        <li><i class="fas fa-check"></i> Bahasa Indonesia</li>
                        <li><i class="fas fa-check"></i> Bahasa Inggris</li>
                        <li><i class="fas fa-check"></i> PPKn</li>
                        <li><i class="fas fa-check"></i> Pendidikan Agama</li>
                    </ul>
                    <?php if (!isset($_SESSION['user_id'])): ?>
                        <a href="register.php?level=SD" class="btn btn-primary mt-2">Daftar sebagai Siswa SD</a>
                    <?php endif; ?>
                </div>
            </div>
            
            <!-- SMP Card -->
            <div class="level-card level-smp">
                <div class="level-header">
                    <h3><i class="fas fa-university"></i> SMP</h3>
                    <p>Kelas 7 - 9</p>
                </div>
                <div class="level-content">
                    <h4>Mata Pelajaran:</h4>
                    <ul>
                        <li><i class="fas fa-check"></i> Matematika</li>
                        <li><i class="fas fa-check"></i> IPA Terpadu</li>
                        <li><i class="fas fa-check"></i> IPS Terpadu</li>
                        <li><i class="fas fa-check"></i> Bahasa Indonesia</li>
                        <li><i class="fas fa-check"></i> Bahasa Inggris</li>
                        <li><i class="fas fa-check"></i> PPKn</li>
                        <li><i class="fas fa-check"></i> Seni Budaya</li>
                        <li><i class="fas fa-check"></i> PJOK</li>
                    </ul>
                    <?php if (!isset($_SESSION['user_id'])): ?>
                        <a href="register.php?level=SMP" class="btn btn-primary mt-2">Daftar sebagai Siswa SMP</a>
                    <?php endif; ?>
                </div>
            </div>
            
            <!-- SMA Card -->
            <div class="level-card level-sma">
                <div class="level-header">
                    <h3><i class="fas fa-user-graduate"></i> SMA</h3>
                    <p>Kelas 10 - 12</p>
                </div>
                <div class="level-content">
                    <h4>Mata Pelajaran:</h4>
                    <ul>
                        <li><i class="fas fa-check"></i> Matematika</li>
                        <li><i class="fas fa-check"></i> Fisika</li>
                        <li><i class="fas fa-check"></i> Kimia</li>
                        <li><i class="fas fa-check"></i> Biologi</li>
                        <li><i class="fas fa-check"></i> Sejarah</li>
                        <li><i class="fas fa-check"></i> Ekonomi</li>
                        <li><i class="fas fa-check"></i> Sosiologi</li>
                        <li><i class="fas fa-check"></i> Geografi</li>
                    </ul>
                    <?php if (!isset($_SESSION['user_id'])): ?>
                        <a href="register.php?level=SMA" class="btn btn-primary mt-2">Daftar sebagai Siswa SMA</a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</section>

<?php include 'includes/footer.php'; ?>