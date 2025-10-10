<?php
// modules/kegiatan/hapus.php
require_once '../../includes/config.php';
require_once '../../includes/database.php';
require_once '../../includes/functions.php';

// Check authentication and role
checkAuth();
checkRole(['admin', 'koordinator']);

$kegiatan_id = $_GET['id'] ?? 0;
if (!$kegiatan_id) {
    $_SESSION['error'] = "Kegiatan tidak ditemukan";
    header('Location: index.php');
    exit;
}

try {
    $pdo = $db->getConnection();
    
    // Check if kegiatan exists and has no related data that would prevent deletion
    $stmt = $pdo->prepare("
        SELECT COUNT(*) as count
        FROM skema_hibah
        WHERE kegiatan_id = ?
    ");
    $stmt->execute([$kegiatan_id]);
    $related_schemes = $stmt->fetch();
    
    if ($related_schemes['count'] > 0) {
        $_SESSION['error'] = "Tidak dapat menghapus kegiatan yang sudah memiliki skema hibah";
        header('Location: index.php');
        exit;
    }
    
    // Delete the kegiatan
    $stmt = $pdo->prepare("DELETE FROM kegiatan WHERE id = ?");
    $result = $stmt->execute([$kegiatan_id]);
    
    if ($result) {
        $_SESSION['success'] = "Kegiatan berhasil dihapus";
    } else {
        $_SESSION['error'] = "Gagal menghapus kegiatan";
    }
} catch (PDOException $e) {
    error_log("Delete Kegiatan Error: " . $e->getMessage());
    $_SESSION['error'] = "Terjadi kesalahan sistem";
}

header('Location: index.php');
exit;
?>