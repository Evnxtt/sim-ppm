<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../lib/helpers.php';
require_once __DIR__ . '/../../lib/flash.php';
require_once __DIR__ . '/../../lib/csrf.php';

require_login();

if (!is_post()) {
    redirect('index.php?page=proposal_index');
}

if (!csrf_verify($_POST['csrf_token'] ?? '')) {
    flash_set('app', 'Token CSRF tidak valid', 'danger');
    redirect('index.php?page=proposal_index');
}

$output_id = (int)($_POST['id'] ?? 0);
$proposal_id = (int)($_POST['proposal_id'] ?? 0);

if ($output_id <= 0 || $proposal_id <= 0) {
    flash_set('app', 'Parameter tidak valid', 'danger');
    redirect('index.php?page=proposal_index');
}

// Verify user can manage this proposal
$stmt = $pdo->prepare("SELECT * FROM proposal WHERE id=?");
$stmt->execute([$proposal_id]);
$prop = $stmt->fetch();

if (!$prop || !can_manage_proposal($prop)) {
    require __DIR__ . '/../error/403.php';
    exit;
}

try {
    $pdo->prepare("DELETE FROM luaran_proposal WHERE id=? AND proposal_id=?")
        ->execute([$output_id, $proposal_id]);
    flash_set('app', 'Output rencana berhasil dihapus', 'success');
} catch (Exception $e) {
    flash_set('app', 'Gagal menghapus output: ' . $e->getMessage(), 'danger');
}

redirect('index.php?page=proposal_output_planned&id=' . $proposal_id);