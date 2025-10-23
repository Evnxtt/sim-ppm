<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../lib/helpers.php';
require_once __DIR__ . '/../../lib/flash.php';

require_login();
require_any_role(['admin', 'manajer_skema', 'verifikator']);

$id = (int)($_GET['id'] ?? 0);
try {
    // Hapus akan ditolak jika ada referensi (skema_kuota, proposal, dsb.) sesuai FK
    $stmt = $pdo->prepare("DELETE FROM prodi WHERE id=?");
    $stmt->execute([$id]);
    if ($stmt->rowCount() > 0) {
        flash_set('app', 'Prodi dihapus', 'success');
    } else {
        flash_set('app', 'Data tidak ditemukan / tidak dapat dihapus', 'warning');
    }
} catch (Throwable $e) {
    flash_set('app', 'Gagal menghapus: ' . $e->getMessage(), 'danger');
}
redirect('index.php?page=prodi_index');
