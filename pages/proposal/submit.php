<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../lib/helpers.php';
require_once __DIR__ . '/../../lib/flash.php';

require_login();

$pid = (int)($_GET['id'] ?? 0);
$stmt = $pdo->prepare("SELECT * FROM proposal WHERE id=?");
$stmt->execute([$pid]);
$p = $stmt->fetch();
if (!$p) {
    flash_set('app', 'Proposal tidak ditemukan', 'warning');
    redirect('index.php?page=proposal_index');
}
if (!can_manage_proposal($p)) {
    require __DIR__ . '/../error/403.php';
    exit;
}

try {
    // panggil stored procedure
    $stmt = $pdo->prepare("CALL sp_proposal_submit(?,?,?)");
    $reason = 'Submit via prototipe';
    $stmt->execute([$pid, $_SESSION['user']['id'], $reason]);
    // MySQL multi-resultset cleanup
    do {
        $stmt->fetch();
    } while ($stmt->nextRowset());
    flash_set('app', 'Proposal berhasil disubmit. Menunggu verifikasi administrasi.', 'success');
    redirect('index.php?page=proposal_view&id=' . $pid);
} catch (Throwable $e) {
    flash_set('app', 'Gagal submit: ' . $e->getMessage(), 'danger');
    redirect('index.php?page=proposal_rab&id=' . $pid);
}
