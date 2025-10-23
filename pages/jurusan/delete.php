<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../lib/helpers.php';
require_once __DIR__ . '/../../lib/flash.php';

require_login();
require_any_role(['admin', 'manajer_skema', 'verifikator']);

$id = (int)($_GET['id'] ?? 0);
try {
    // RESTRICT: jika ada prodi terkait, akan gagal karena FK
    $stmt = $pdo->prepare("DELETE FROM jurusan WHERE id = ?");
    $stmt->execute([$id]);
    if ($stmt->rowCount() > 0) {
        flash_set('app', 'Jurusan dihapus', 'success');
    } else {
        flash_set('app', 'Data tidak ditemukan / tidak dapat dihapus', 'warning');
    }
} catch (Throwable $e) {
    flash_set('app', 'Gagal menghapus: ' . $e->getMessage(), 'danger');
}
redirect('index.php?page=jurusan_index');
