    </main>
    
    <?php if (!isset($hide_footer) || !$hide_footer): ?>
    <footer class="main-footer">
        <div class="container">
            <div class="footer-content">
                <div class="footer-section">
                    <h3>EduLearn</h3>
                    <p>Platform pembelajaran interaktif untuk siswa SD, SMP, dan SMA di Indonesia.</p>
                    <p><i class="fas fa-envelope"></i> info@edulearn.id</p>
                    <p><i class="fas fa-phone"></i> +62 812 3456 7890</p>
                </div>
                
                <div class="footer-section">
                    <h3>Link Cepat</h3>
                    <ul>
                        <li><a href="index.php">Beranda</a></li>
                        <li><a href="dashboard.php">Dashboard</a></li>
                        <li><a href="subjects.php">Mata Pelajaran</a></li>
                        <li><a href="profile/history.php">Riwayat Belajar</a></li>
                    </ul>
                </div>
                
                <div class="footer-section">
                    <h3>Ikuti Kami</h3>
                    <div class="social-links">
                        <a href="#"><i class="fab fa-facebook"></i></a>
                        <a href="#"><i class="fab fa-instagram"></i></a>
                        <a href="#"><i class="fab fa-twitter"></i></a>
                        <a href="#"><i class="fab fa-youtube"></i></a>
                    </div>
                </div>
            </div>
            
            <div class="footer-bottom">
                <p>&copy; <?php echo date('Y'); ?> EduLearn. Semua hak dilindungi.</p>
            </div>
        </div>
    </footer>
    <?php endif; ?>
    
    <script src="assets/js/main.js"></script>
    <?php if (isset($additional_js)): ?>
        <?php foreach ($additional_js as $js): ?>
            <script src="assets/js/<?php echo $js; ?>"></script>
        <?php endforeach; ?>
    <?php endif; ?>
    <?php if (isset($inline_js)): ?>
        <script><?php echo $inline_js; ?></script>
    <?php endif; ?>
</body>
</html>