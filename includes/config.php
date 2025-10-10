<?php
// config.php
class DatabaseConfig {
    const DB_HOST = 'localhost';
    const DB_NAME = 'sim_ppm';
    const DB_USER = 'root';
    const DB_PASS = '';
    const DB_CHARSET = 'utf8mb4';
}

class AppConfig {
    const APP_NAME = 'SIM-PPM';
    const APP_VERSION = '1.0';
    const UPLOAD_PATH = '../assets/uploads/';
    const MAX_FILE_SIZE = 10 * 1024 * 1024; // 10MB
}

// Session configuration
ini_set('session.cookie_httponly', 1);
ini_set('session.use_only_cookies', 1);
session_start();
?>