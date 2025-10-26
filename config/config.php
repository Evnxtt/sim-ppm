<?php
// config/config.php
declare(strict_types=1);

define('APP_NAME', 'SIM-PPM Prototype');
define('BASE_URL', 'http://localhost/sim-ppm'); // sesuaikan dengan environment Anda
define('APP_ENV', 'local'); // local|production
define('SSO_ENABLED', true);
define('SSO_FAKE_SHARED_SECRET', 'dev-shared-secret'); // ganti di produksi


// Session
ini_set('session.cookie_httponly', '1');
ini_set('session.use_strict_mode', '1');
if (APP_ENV === 'production') {
    ini_set('session.cookie_secure', '1');
}
session_name('simppm_sess');
session_start();

define('UPLOAD_DIR', __DIR__ . '/../uploads');     // pastikan folder tersedia & writable
define('MAX_UPLOAD_SIZE', 5 * 1024 * 1024);      // 5 MB
$ALLOWED_EXT = ['pdf', 'jpg', 'jpeg', 'png', 'doc', 'docx'];
