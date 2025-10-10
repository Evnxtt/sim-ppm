<?php
// modules/users/hapus.php
require_once '../../includes/config.php';
require_once '../../includes/database.php';
require_once '../../includes/functions.php';

// Check authentication and role
checkAuth();
checkRole(['admin']);

$user_id = $_GET['id'] ?? 0;
if (!$user_id || $user_id == $_SESSION['user_id']) {
    $_SESSION['error'] = "Tidak dapat menghapus pengguna";
    header('Location: index.php');
    exit;
}

try {
    $pdo = $db->getConnection();
    
    // Delete user
    $stmt = $pdo->prepare("DELETE FROM users WHERE id = ?");
    $result = $stmt->execute([$user_id]);
    
    if ($result) {
        $_SESSION['success'] = "Pengguna berhasil dihapus";
    } else {
        $_SESSION['error'] = "Gagal menghapus pengguna";
    }
} catch (PDOException $e) {
    error_log("Delete User Error: " . $e->getMessage());
    $_SESSION['error'] = "Terjadi kesalahan sistem";
}

header('Location: index.php');
exit;
?>