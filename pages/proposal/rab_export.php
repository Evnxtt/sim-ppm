<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../lib/scope.php';
require_login();

$pid = (int)($_GET['id'] ?? 0);
$sc = user_scope_clause($pdo, 'p');
$st = $pdo->prepare("SELECT p.id,p.kode FROM proposal p WHERE p.id=:id AND (" . $sc['clause'] . ")");
$pr = array_merge([':id' => $pid], $sc['params']);
$st->execute($pr);
$p = $st->fetch();
if (!$p) {
    http_response_code(403);
    exit('Forbidden');
}

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="RAB_' . $p['kode'] . '.csv"');
$out = fopen('php://output', 'w');
fputcsv($out, ['kategori', 'uraian', 'jumlah', 'harga_satuan']);
$q = $pdo->prepare("SELECT kategori,uraian,jumlah,harga_satuan FROM proposal_rab_item WHERE proposal_id=? ORDER BY id");
$q->execute([$pid]);
while ($r = $q->fetch(PDO::FETCH_ASSOC)) {
    fputcsv($out, [$r['kategori'], $r['uraian'], $r['jumlah'], $r['harga_satuan']]);
}
fclose($out);
exit;
