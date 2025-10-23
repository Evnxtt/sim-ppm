<?php
// config/db.php
declare(strict_types=1);

$DB_HOST = '127.0.0.1';
$DB_NAME = 'sim_ppm';
$DB_USER = 'root';         // sesuaikan dengan XAMPP Anda
$DB_PASS = '';             // sesuaikan
$DB_DSN  = "mysql:host={$DB_HOST};dbname={$DB_NAME};charset=utf8mb4";

try {
    $pdo = new PDO($DB_DSN, $DB_USER, $DB_PASS, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
} catch (Throwable $e) {
    http_response_code(500);
    die('DB connection error: ' . htmlspecialchars($e->getMessage()));
}
