<?php
// modules/proposal/submit.php
require_once '../../includes/config.php';
require_once '../../includes/database.php';
require_once '../../includes/functions.php';

// Check authentication
checkAuth();
checkRole(['dosen']);

$proposal_id = $_GET['id'] ?? 0;
if (!$proposal_id) {
    header('Location: index.php');
    exit;
}

try {
    $pdo = $db->getConnection();
    
    // Verify user owns the proposal
    $stmt = $pdo->prepare("
        SELECT id, status
        FROM proposal
        WHERE id = ? AND dosen_ketua_id = ?
    ");
    $stmt->execute([$_GET['id'], $_SESSION['user_id']]);
    $proposal = $stmt->fetch();
    
    if (!$proposal || $proposal['status'] !== 'draft') {
        $_SESSION['error'] = "Proposal tidak ditemukan atau sudah diajukan";
        header('Location: index.php');
        exit;
    }
    
    // Update status to 'diajukan'
    $update_stmt = $pdo->prepare("UPDATE proposal SET status = 'diajukan', updated_at = NOW() WHERE id = ?");
    $result = $update_stmt->execute([$_GET['id']]);
    
    if ($result) {
        $_SESSION['success'] = "Proposal berhasil diajukan";
    } else {
        $_SESSION['error'] = "Gagal mengajukan proposal";
    }
    
    header('Location: detail.php?id=' . $_GET['id']);
    exit;
    
} catch (PDOException $e) {
    error_log("Submit Proposal Error: " . $e->getMessage());
    $_SESSION['error'] = "Terjadi kesalahan sistem";
    header('Location: detail.php?id=' . $_GET['id']);
    exit;
}
?>