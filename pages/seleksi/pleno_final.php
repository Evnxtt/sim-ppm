<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../lib/flash.php';
require_once __DIR__ . '/../../lib/csrf.php';
require_once __DIR__ . '/../../lib/notify_tpl.php';
require_once __DIR__ . '/../../lib/audit.php';

require_login();
require_any_role(['admin', 'manajer_skema', 'pimpinan']);

$pid = (int)($_GET['id'] ?? 0);
if (is_post()) {
    if (!csrf_verify($_POST['csrf_token'] ?? '')) {
        flash_set('app', 'CSRF tidak valid', 'danger');
        redirect('index.php?page=proposal_view&id=' . $pid);
    }
    $dec = $_POST['keputusan'] ?? 'diterima'; // diterima/ditolak/revisi
    $alasan = trim($_POST['alasan'] ?? '');
    try {
        $pdo->beginTransaction();
        $stmt = $pdo->prepare("SELECT id,kode,judul,status,dosen_ketua_id FROM proposal WHERE id=?");
        $stmt->execute([$pid]);
        $before = $stmt->fetch(PDO::FETCH_ASSOC);
        $pdo->prepare("UPDATE proposal SET status=?, updated_by=?, updated_at=NOW() WHERE id=?")
            ->execute([$dec, $_SESSION['user']['id'], $pid]);
        $pdo->prepare("INSERT INTO proposal_status_log (proposal_id,status,noted_by,reason) VALUES (?,?,?,?)")
            ->execute([$pid, $dec, $_SESSION['user']['id'], $alasan]);

        audit_log($pdo, 'proposal.final_decision', 'proposal', $pid, ['status' => $before['status']], ['status' => $dec]);

        notify_using_template($pdo, (int)$before['dosen_ketua_id'], 'PROPOSAL_STATUS_CHANGED', [
            'kode' => $before['kode'],
            'status' => $dec,
            'petugas' => $_SESSION['user']['nama_lengkap'] ?? 'System'
        ], BASE_URL . "/index.php?page=proposal_view&id=" . $pid);

        $pdo->commit();
        flash_set('app', 'Keputusan pleno disimpan', 'success');
    } catch (Throwable $e) {
        $pdo->rollBack();
        flash_set('app', 'Gagal: ' . $e->getMessage(), 'danger');
    }
    redirect('index.php?page=proposal_view&id=' . $pid);
}
