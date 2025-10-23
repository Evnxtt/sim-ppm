<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/db.php';
require_login();
require_any_role(['admin', 'manajer_skema', 'pimpinan']);

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="proposal.csv"');
$out = fopen('php://output', 'w');
fputcsv($out, ['ID', 'Kode', 'Judul', 'Skema', 'Tahun', 'Status']);
$sql = "SELECT p.id,p.kode,p.judul,s.nama_skema,k.tahun_anggaran,p.status
      FROM proposal p JOIN skema_hibah s ON s.id=p.skema_hibah_id JOIN kegiatan k ON k.id=s.kegiatan_id ORDER BY p.id DESC";
foreach ($pdo->query($sql) as $r) {
    fputcsv($out, [$r['id'], $r['kode'], $r['judul'], $r['nama_skema'], $r['tahun_anggaran'], $r['status']]);
}
fclose($out);
exit;
