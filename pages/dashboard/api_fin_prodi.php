<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/db.php';
require_login();
require_any_role(['admin', 'manajer_skema', 'pimpinan']);

header('Content-Type: application/json; charset=utf-8');
$year = (int)($_GET['year'] ?? 0);

if ($year > 0) {
    $sql = "
    SELECT pr.id prodi_id, pr.nama prodi, j.nama jurusan,
           COALESCE(SUM(k.nilai_kontrak),0) AS total_kontrak,
           COALESCE(SUM(CASE WHEN t.status='dicairkan' THEN t.nilai ELSE 0 END),0) AS total_cair,
           COALESCE((
             SELECT SUM(si.subtotal) FROM spj s
             JOIN spj_item si ON si.spj_id=s.id
             JOIN kontrak kk ON kk.id=s.kontrak_id
             JOIN proposal pp ON pp.id=kk.proposal_id
             WHERE pp.prodi_id=pr.id AND EXISTS (SELECT 1 FROM skema_hibah sh JOIN kegiatan ky ON ky.id=sh.kegiatan_id WHERE sh.id=pp.skema_hibah_id AND ky.tahun_anggaran=:year)
           ),0) AS total_spj
    FROM prodi pr
    JOIN jurusan j ON j.id=pr.jurusan_id
    LEFT JOIN proposal p ON p.prodi_id=pr.id
    LEFT JOIN kontrak k ON k.proposal_id=p.id
    LEFT JOIN kontrak_termin t ON t.kontrak_id=k.id
    WHERE EXISTS (SELECT 1 FROM skema_hibah sh JOIN kegiatan ky ON ky.id=sh.kegiatan_id WHERE sh.id=p.skema_hibah_id AND ky.tahun_anggaran=:year2)
    GROUP BY pr.id
    ORDER BY j.nama, pr.nama";
    $stmt = $pdo->prepare($sql);
    $stmt->execute(['year' => $year, 'year2' => $year]);
} else {
    $sql = "
    SELECT pr.id prodi_id, pr.nama prodi, j.nama jurusan,
           COALESCE(SUM(k.nilai_kontrak),0) AS total_kontrak,
           COALESCE(SUM(CASE WHEN t.status='dicairkan' THEN t.nilai ELSE 0 END),0) AS total_cair,
           COALESCE((
             SELECT SUM(si.subtotal) FROM spj s
             JOIN spj_item si ON si.spj_id=s.id
             JOIN kontrak kk ON kk.id=s.kontrak_id
             JOIN proposal pp ON pp.id=kk.proposal_id
             WHERE pp.prodi_id=pr.id
           ),0) AS total_spj
    FROM prodi pr
    JOIN jurusan j ON j.id=pr.jurusan_id
    LEFT JOIN proposal p ON p.prodi_id=pr.id
    LEFT JOIN kontrak k ON k.proposal_id=p.id
    LEFT JOIN kontrak_termin t ON t.kontrak_id=k.id
    GROUP BY pr.id
    ORDER BY j.nama, pr.nama";
    $stmt = $pdo->prepare($sql);
    $stmt->execute();
}
$rows = $stmt->fetchAll();
echo json_encode(['data' => $rows, 'year' => $year], JSON_UNESCAPED_UNICODE);
