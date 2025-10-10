<?php
// modules/skema/hapus.php
require_once '../../includes/config.php';
require_once '../../includes/database.php';
require_once '../../includes/functions.php';

// Check authentication and role
checkAuth();
checkRole(['admin', 'koordinator']);

$skema_id = $_GET['id'] ?? 0;
if (!$skema_id) {
    $_SESSION['error'] = "Skema tidak ditemukan";
    header('Location: index.php');
    exit;
}

try {
    $pdo = $db->getConnection();
    
    // Check if skema has related proposals
    $stmt = $pdo->prepare("
        SELECT COUNT(*) as count
        FROM proposal
        WHERE skema_hibah_id = ?
    ");
    $stmt->execute([$skema_id]);
    $related_proposals = $stmt->fetch();
    
    if ($related_proposals['count'] > 0) {
        $_SESSION['error'] = "Tidak dapat menghapus skema yang sudah memiliki proposal terkait";
        header('Location: index.php');
        exit;
    }
    
    // Delete the skema
    $stmt = $pdo->prepare("DELETE FROM skema_hibah WHERE id = ?");
    $result = $stmt->execute([$skema_id]);
    
    if ($result) {
        $_SESSION['success'] = "Skema hibah berhasil dihapus";
    } else {
        $_SESSION['error'] = "Gagal menghapus skema hibah";
    }
} catch (PDOException $e) {
    error_log("Delete Skema Error: " . $e->getMessage());
    $_SESSION['error'] = "Terjadi kesalahan sistem";
}

header('Location: index.php');
exit;
?>