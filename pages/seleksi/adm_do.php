<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../lib/flash.php';
require_once __DIR__ . '/../../lib/csrf.php';
require_once __DIR__ . '/../../lib/notify_tpl.php';
require_once __DIR__ . '/../../lib/audit.php';

require_login();
require_any_role(['admin', 'verifikator', 'manajer_skema']);

$id = (int)($_GET['id'] ?? 0);
$act = $_GET['act'] ?? 'lulus'; // lulus / tolak / perbaikan
$map = [
    'lulus'     => ['status' => 'adm_lulus', 'note' => 'Lulus verifikasi administrasi'],
    'tolak'     => ['status' => 'adm_tolak', 'note' => 'Tidak lulus administrasi'],
    'perbaikan' => ['status' => 'adm_perbaikan', 'note' => 'Perlu perbaikan dokumen']
];

if (!isset($map[$act])) {
    flash_set('app', 'Aksi tidak dikenal', 'warning');
    header('Location: ' . BASE_URL . '/index.php?page=proposal_index');
    exit;
}
if (!csrf_verify($_GET['csrf_token'] ?? '')) {
    flash_set('app', 'CSRF tidak valid', 'danger');
    header('Location: ' . BASE_URL . '/index.php?page=proposal_index');
    exit;
}

try {
    $pdo->beginTransaction();
    $stmt = $pdo->prepare("SELECT id,kode,judul,status,dosen_ketua_id FROM proposal WHERE id=?");
    $stmt->execute([$id]);
    $before = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$before) throw new RuntimeException('Proposal tidak ditemukan');

    $st = $pdo->prepare("UPDATE proposal SET status=?, updated_at=NOW(), updated_by=? WHERE id=?");
    $st->execute([$map[$act]['status'], $_SESSION['user']['id'], $id]);
    $pdo->prepare("INSERT INTO proposal_status_log (proposal_id,status,noted_by,reason) VALUES (?,?,?,?)")
        ->execute([$id, $map[$act]['status'], $_SESSION['user']['id'], $map[$act]['note']]);

    // AUDIT
    audit_log($pdo, 'proposal.update_status', 'proposal', $id, ['status' => $before['status']], ['status' => $map[$act]['status']]);

    // NOTIFY (ketua)
    $u = $pdo->prepare("SELECT u.id, u.email, u.nama_lengkap FROM proposal p JOIN users u ON u.id=p.dosen_ketua_id WHERE p.id=?");
    $u->execute([$id]);
    $ketua = $u->fetch();
    notify_using_template($pdo, (int)$ketua['id'], 'PROPOSAL_STATUS_CHANGED', [
        'kode' => $before['kode'],
        'status' => $map[$act]['status'],
        'petugas' => $_SESSION['user']['nama_lengkap'] ?? 'System'
    ], BASE_URL . "/index.php?page=proposal_view&id=" . $id);

    $pdo->commit();
    flash_set('app', 'Status administrasi diperbarui', 'success');
} catch (Throwable $e) {
    $pdo->rollBack();
    flash_set('app', 'Gagal: ' . $e->getMessage(), 'danger');
}
header('Location: ' . BASE_URL . '/index.php?page=proposal_view&id=' . $id);
