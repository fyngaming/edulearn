<?php
// Konfigurasi umum
define('SITE_NAME', 'EduLearn Interactive');
define('SITE_URL', 'http://localhost/interactive-learning');
define('SITE_PATH', __DIR__ . '/../');

// Konfigurasi Google OAuth (optional)
define('GOOGLE_CLIENT_ID', 'your-google-client-id');
define('GOOGLE_CLIENT_SECRET', 'your-google-client-secret');
define('GOOGLE_REDIRECT_URI', SITE_URL . '/google-auth.php');

// Konfigurasi lainnya
define('MAX_LOGIN_ATTEMPTS', 5);
define('SESSION_TIMEOUT', 3600); // 1 jam
?>