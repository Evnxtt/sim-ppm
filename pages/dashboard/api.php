<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../lib/helpers.php';

require_login();
require_any_role(['admin', 'manajer_skema', 'pimpinan']);
header('Content-Type: application/json; charset=utf-8');

// Tahun aktif (opsional dari GET)
$year = (int)($_GET['year'] ?? date('Y'));

// Kartu ringkas
$cards = $pdo->query("
  SELECT
    (SELECT COUNT(*) FROM proposal) AS total_proposal,
    (SELECT COUNT(*) FROM proposal WHERE status='diterima') AS diterima,
    (SELECT COUNT(*) FROM proposal WHERE status='ditolak') AS ditolak,
    (SELECT COUNT(*) FROM proposal WHERE status IN ('dikontrak','berjalan','monev')) AS berjalan
")->fetch();

// Dana kontrak & serapan SPJ (per tahun kegiatan)
$aggKeu = $pdo->prepare("
  SELECT ky.tahun_anggaran AS tahun,
         COALESCE(SUM(k.nilai_kontrak),0) AS total_kontrak,
         COALESCE((
            SELECT SUM(si.subtotal) FROM spj s
            JOIN spj_item si ON si.spj_id=s.id
            WHERE s.kontrak_id IN (SELECT id FROM kontrak WHERE proposal_id IN (
              SELECT p.id FROM proposal p JOIN skema_hibah sh ON sh.id=p.skema_hibah_id JOIN kegiatan k2 ON k2.id=sh.kegiatan_id WHERE k2.tahun_anggaran=ky.tahun_anggaran
            )) AND s.status IN ('diajukan','valid')
         ),0) AS total_spj
  FROM kegiatan ky
  LEFT JOIN skema_hibah sh ON sh.kegiatan_id=ky.id
  LEFT JOIN proposal p ON p.skema_hibah_id=sh.id
  LEFT JOIN kontrak k ON k.proposal_id=p.id
  GROUP BY ky.tahun_anggaran
  ORDER BY ky.tahun_anggaran
");
$aggKeu->execute();
$keu = $aggKeu->fetchAll();

// Status proposal (pie)
$pie = $pdo->query("
  SELECT status, COUNT(*) cnt FROM proposal GROUP BY status ORDER BY status
")->fetchAll();

// Luaran per jenis (bar) untuk tahun pilihan
$luaran = $pdo->prepare("
  SELECT jenis, COUNT(*) cnt
  FROM luaran WHERE (tahun = :yr OR :yr = 0)
  GROUP BY jenis ORDER BY jenis
");
$luaran->execute([':yr' => $year]);
$lu = $luaran->fetchAll();

// Top 10 dosen (jumlah proposal didanai)
$top = $pdo->query("
  SELECT u.nama_lengkap, COUNT(*) jml
  FROM proposal p JOIN users u ON u.id=p.dosen_ketua_id
  WHERE p.status IN ('diterima','dikontrak','berjalan','monev','selesai')
  GROUP BY u.id ORDER BY jml DESC, u.nama_lengkap ASC LIMIT 10
")->fetchAll();

echo json_encode([
    'cards' => $cards,
    'keuangan' => $keu,
    'pie_status' => $pie,
    'luaran' => $lu,
    'top_dosen' => $top,
    'year' => $year
], JSON_UNESCAPED_UNICODE);
