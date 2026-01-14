<?php
// Sidebar template for admin pages
?>
<aside class="dashboard-sidebar">
    <div class="sidebar-header">
        <div class="user-profile">
            <div class="user-avatar">
                <?php if (isset($_SESSION['avatar']) && $_SESSION['avatar'] !== 'default.png'): ?>
                    <img src="../assets/images/avatars/<?php echo escape($_SESSION['avatar']); ?>" alt="Avatar">
                <?php else: ?>
                    <i class="fas fa-user-shield"></i>
                <?php endif; ?>
            </div>
            <div class="user-info">
                <h3><?php echo escape($_SESSION['full_name']); ?></h3>
                <p>Admin Panel</p>
            </div>
        </div>
    </div>
    
    <nav class="sidebar-nav">
        <ul>
            <li>
                <a href="../dashboard.php">
                    <i class="fas fa-arrow-left"></i>
                    <span>Kembali ke User</span>
                </a>
            </li>
            <li>
                <a href="index.php" class="<?php echo basename($_SERVER['PHP_SELF']) === 'index.php' ? 'active' : ''; ?>">
                    <i class="fas fa-tachometer-alt"></i>
                    <span>Dashboard</span>
                </a>
            </li>
            <li>
                <a href="questions.php" class="<?php echo basename($_SERVER['PHP_SELF']) === 'questions.php' ? 'active' : ''; ?>">
                    <i class="fas fa-question-circle"></i>
                    <span>Kelola Soal</span>
                </a>
            </li>
            <li>
                <a href="users.php" class="<?php echo basename($_SERVER['PHP_SELF']) === 'users.php' ? 'active' : ''; ?>">
                    <i class="fas fa-users"></i>
                    <span>Kelola User</span>
                </a>
            </li>
            <li>
                <a href="reports.php" class="<?php echo basename($_SERVER['PHP_SELF']) === 'reports.php' ? 'active' : ''; ?>">
                    <i class="fas fa-chart-bar"></i>
                    <span>Laporan</span>
                </a>
            </li>
            <li>
                <a href="settings.php" class="<?php echo basename($_SERVER['PHP_SELF']) === 'settings.php' ? 'active' : ''; ?>">
                    <i class="fas fa-cog"></i>
                    <span>Pengaturan</span>
                </a>
            </li>
            <li>
                <a href="../logout.php">
                    <i class="fas fa-sign-out-alt"></i>
                    <span>Logout</span>
                </a>
            </li>
        </ul>
    </nav>
</aside>