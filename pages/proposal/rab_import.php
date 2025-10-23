<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../lib/helpers.php';
require_once __DIR__ . '/../../lib/flash.php';
require_once __DIR__ . '/../../lib/csrf.php';
require_once __DIR__ . '/../../lib/scope.php';
require_login();

$pid = (int)($_GET['id'] ?? 0);
$sc = user_scope_clause($pdo, 'p');
$st = $pdo->prepare("SELECT p.id,p.status FROM proposal p WHERE p.id=:id AND (" . $sc['clause'] . ")");
$pr = array_merge([':id' => $pid], $sc['params']);
$st->execute($pr);
$prop = $st->fetch();
if (!$prop) {
    require __DIR__ . '/../error/403.php';
    exit;
}
$writable = in_array($prop['status'], ['draft', 'revisi', 'submitted'], true);

if (!is_post() || !$writable || !csrf_verify($_POST['csrf_token'] ?? '')) {
    flash_set('app', 'Akses tidak valid', 'danger');
    redirect('index.php?page=proposal_rab_bulk&id=' . $pid);
}

if (!isset($_FILES['file']) || $_FILES['file']['error'] !== UPLOAD_ERR_OK) {
    flash_set('app', 'File tidak valid', 'danger');
    redirect('index.php?page=proposal_rab_bulk&id=' . $pid);
}
$csv = file($_FILES['file']['tmp_name'], FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
$ins = 0;
$err = 0;

$pdo->beginTransaction();
try {
    foreach ($csv as $row) {
        $cols = str_getcsv($row); // tangani delimiter koma dan quote
        $kat = strtolower(trim($cols[0] ?? 'lainnya'));
        $ura = trim($cols[1] ?? '');
        $jml = (int)trim($cols[2] ?? '1');
        $hrg = (float)trim($cols[3] ?? '0');
        if ($ura === '') {
            $err++;
            continue;
        }
        if (!in_array($kat, ['honor', 'bahan', 'perjalanan', 'jasa', 'lainnya'], true)) $kat = 'lainnya';
        $pdo->prepare("INSERT INTO proposal_rab_item (proposal_id,kategori,uraian,jumlah,harga_satuan) VALUES (?,?,?,?,?)")
            ->execute([$pid, $kat, $ura, $jml, $hrg]);
        $ins++;
    }
    $pdo->commit();
    flash_set('app', "Impor CSV selesai. Sukses: $ins, dilewati: $err", 'success');
} catch (Throwable $e) {
    $pdo->rollBack();
    flash_set('app', 'Gagal impor: ' . $e->getMessage(), 'danger');
}
redirect('index.php?page=proposal_rab_bulk&id=' . $pid);
