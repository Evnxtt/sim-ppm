<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../lib/flash.php';
require_once __DIR__ . '/../../lib/audit.php';
require_once __DIR__ . '/../../lib/notify_tpl.php';

require_login();
require_any_role(['admin', 'manajer_skema', 'keuangan']);

$id = (int)($_GET['id'] ?? 0);

$cek = $pdo->prepare("SELECT kontrak_id, termin_no FROM kontrak_termin WHERE id=?");
$cek->execute([$id]);
$row = $cek->fetch();
$prev = $pdo->prepare("SELECT COUNT(*) FROM kontrak_termin WHERE kontrak_id=? AND termin_no < ? AND status <> 'dicairkan'");
$prev->execute([$row['kontrak_id'], $row['termin_no']]);
$belum = (int)$prev->fetchColumn();
if ($belum > 0) {
    flash_set('app', 'Termin sebelumnya belum dicairkan.', 'warning');
    redirect('index.php?page=kontrak_view&id=' . (int)$row['kontrak_id']);
    exit;
}

try {
    $stmt = $pdo->prepare("CALL sp_cair_termin(?, ?, ?)");
    $stmt->execute([$id, $_SESSION['user']['id'], 'Pencairan termin via prototipe']);
    do {
        $stmt->fetch();
    } while ($stmt->nextRowset());
    // ambil kontrak id untuk redirect
    $k = $pdo->prepare("SELECT kontrak_id FROM kontrak_termin WHERE id=?");
    $k->execute([$id]);
    $kid = (int)$k->fetchColumn();
    flash_set('app', 'Termin dicairkan', 'success');
    redirect('index.php?page=kontrak_view&id=' . $kid);
} catch (Throwable $e) {
    flash_set('app', 'Gagal mencairkan termin: ' . $e->getMessage(), 'danger');
    // fallback redirect
    $k = $pdo->prepare("SELECT kontrak_id FROM kontrak_termin WHERE id=?");
    $k->execute([$id]);
    $kid = (int)$k->fetchColumn();
    redirect('index.php?page=kontrak_view&id=' . $kid);
}
