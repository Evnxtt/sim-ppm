<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../lib/scope.php';
require_login();
require_any_role(['admin', 'manajer_skema', 'pimpinan', 'verifikator']);

$year = (int)($_GET['year'] ?? 0);
$skema = (int)($_GET['skema_id'] ?? 0);
$prodi = (int)($_GET['prodi_id'] ?? 0);
$st   = ($_GET['status'] ?? '');

$sc = user_scope_clause($pdo, 'p');
$w = [$sc['clause']];
$pr = $sc['params'];
if ($year > 0) {
    $w[] = "ky.tahun_anggaran=:yr";
    $pr[':yr'] = $year;
}
if ($skema > 0) {
    $w[] = "sh.id=:sid";
    $pr[':sid'] = $skema;
}
if ($prodi > 0) {
    $w[] = "p.prodi_id=:pd";
    $pr[':pd'] = $prodi;
}
if ($st !== '') {
    $w[] = "p.status=:st";
    $pr[':st'] = $st;
}

$sql = "SELECT p.kode, p.judul, sh.nama_skema, ky.tahun_anggaran, IFNULL(j.nama,'-') jurusan, IFNULL(pr.nama,'-') prodi,
             p.status,
             COALESCE( (SELECT SUM(subtotal) FROM proposal_rab_item WHERE proposal_id=p.id), 0) AS total_rab,
             COALESCE( (SELECT SUM(nilai_kontrak) FROM kontrak WHERE proposal_id=p.id), 0) AS total_kontrak
      FROM proposal p
      JOIN skema_hibah sh ON sh.id=p.skema_hibah_id
      JOIN kegiatan ky ON ky.id=sh.kegiatan_id
      LEFT JOIN prodi pr ON pr.id=p.prodi_id
      LEFT JOIN jurusan j ON j.id=pr.jurusan_id
      WHERE " . implode(' AND ', $w) . "
      ORDER BY ky.tahun_anggaran DESC, sh.nama_skema, j.nama, pr.nama, p.id DESC";
$stm = $pdo->prepare($sql);
$stm->execute($pr);
$rows = $stm->fetchAll(PDO::FETCH_ASSOC);

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="rekap_ppm.csv"');
$out = fopen('php://output', 'w');
fputcsv($out, ['Kode', 'Judul', 'Skema', 'Tahun', 'Jurusan', 'Prodi', 'Status', 'Total RAB', 'Total Kontrak']);
foreach ($rows as $r) {
    fputcsv($out, [$r['kode'], $r['judul'], $r['nama_skema'], $r['tahun_anggaran'], $r['jurusan'], $r['prodi'], $r['status'], $r['total_rab'], $r['total_kontrak']]);
}
fclose($out);
exit;
