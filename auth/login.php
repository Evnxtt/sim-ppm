<?php
// auth/login.php
require_once '../includes/database.php';
require_once '../includes/functions.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username']);
    $password = $_POST['password'];

    // Input validation
    if (empty($username) || empty($password)) {
        $_SESSION['error'] = "Username dan password harus diisi";
        header('Location: ../index.php');
        exit;
    }

    try {
        $pdo = $db->getConnection();

        // Get user data
        $stmt = $pdo->prepare("
            SELECT u.*, j.nama_jurusan
            FROM users u
            LEFT JOIN jurusan j ON u.homebase_jurusan_id = j.id
            WHERE u.username = ? AND u.is_active = 1
        ");
        $stmt->execute([$username]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password'])) {
            // Create session
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['role'] = $user['role'];
            $_SESSION['nama_lengkap'] = $user['nama_lengkap'];
            $_SESSION['homebase'] = $user['nama_jurusan'];

            // Generate session token for security
            $_SESSION['session_token'] = bin2hex(random_bytes(32));

            // Log user activity
            logAktivitas($_SESSION['user_id'], 'Login ke sistem');

            // Redirect based on role
            switch ($user['role']) {
                case 'dosen':
                    header('Location: ../dashboard/dosen.php');
                    break;
                case 'koordinator':
                    header('Location: ../dashboard/koordinator.php');
                    break;
                case 'admin':
                    header('Location: ../dashboard/admin.php');
                    break;
                case 'wadir':
                    header('Location: ../dashboard/wadir.php');
                    break;
                case 'reviewer':
                    header('Location: ../dashboard/reviewer.php');
                    break;
                case 'auditor':
                    header('Location: ../dashboard/auditor.php');
                    break;
                default:
                    header('Location: ../dashboard/dosen.php');
            }
            exit;
        } else {
            $_SESSION['error'] = "Username atau password salah";
            header('Location: ../index.php');
            exit;
        }
    } catch (PDOException $e) {
        error_log("Login Error: " . $e->getMessage());
        $_SESSION['error'] = "Terjadi kesalahan sistem. Silakan coba lagi.";
        header('Location: ../index.php');
        exit;
    }
} else {
    header('Location: ../index.php');
    exit;
}
?>