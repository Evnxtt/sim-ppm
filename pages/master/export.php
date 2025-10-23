<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/db.php';
require_login();
require_any_role(['admin']);

$type = $_GET['type'] ?? 'jurusan';
header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="' . $type . '.csv"');
$out = fopen('php://output', 'w');

if ($type === 'jurusan') {
    fputcsv($out, ['nama']);
    foreach ($pdo->query("SELECT nama FROM jurusan ORDER BY nama") as $r) fputcsv($out, [$r['nama']]);
} elseif ($type === 'prodi') {
    fputcsv($out, ['jurusan', 'nama']);
    $sql = "SELECT j.nama jurusan, p.nama FROM prodi p JOIN jurusan j ON j.id=p.jurusan_id ORDER BY j.nama,p.nama";
    foreach ($pdo->query($sql) as $r) fputcsv($out, [$r['jurusan'], $r['nama']]);
} else { // skema
    fputcsv($out, ['nama_skema', 'tahun_anggaran', 'pendana']);
    $sql = "SELECT sh.nama_skema, ky.tahun_anggaran, sh.pendana FROM skema_hibah sh JOIN kegiatan ky ON ky.id=sh.kegiatan_id ORDER BY ky.tahun_anggaran DESC, sh.nama_skema";
    foreach ($pdo->query($sql) as $r) fputcsv($out, [$r['nama_skema'], $r['tahun_anggaran'], $r['pendana']]);
}
fclose($out);
exit;
