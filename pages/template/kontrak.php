<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/db.php';
require_login();
require_any_role(['admin', 'manajer_skema', 'keuangan', 'pimpinan']);
$id = (int)($_GET['id'] ?? 0);
$sql = "SELECT k.*, p.kode, p.judul, u.nama_lengkap ketua, u.nidn, s.nama_skema, ky.tahun_anggaran
      FROM kontrak k
      JOIN proposal p ON p.id=k.proposal_id
      JOIN users u ON u.id=p.dosen_ketua_id
      JOIN skema_hibah s ON s.id=p.skema_hibah_id
      JOIN kegiatan ky ON ky.id=s.kegiatan_id
      WHERE k.id=?";
$stmt = $pdo->prepare($sql);
$stmt->execute([$id]);
$r = $stmt->fetch();
if (!$r) {
    die('Kontrak tidak ditemukan');
}
?>
<!doctype html>
<html>

<head>
    <meta charset="utf-8">
    <title>Kontrak - <?= e($r['nomor_kontrak']) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body {
            font-size: 12pt;
        }

        .judul {
            font-weight: 700;
            font-size: 14pt;
            text-align: center;
            text-transform: uppercase;
            margin: 20px 0;
        }

        .ttd {
            margin-top: 60px;
        }
    </style>
</head>

<body class="container my-4">
    <div class="judul">Kontrak Penelitian/Pengabdian — <?= e($r['nama_skema']) ?> (TA <?= e((string)$r['tahun_anggaran']) ?>)</div>
    <p><strong>Nomor:</strong> <?= e($r['nomor_kontrak']) ?><br>
        <strong>Tanggal:</strong> <?= e($r['tanggal_kontrak']) ?>
    </p>
    <p><strong>Judul:</strong> <?= e($r['kode']) ?> — <?= e($r['judul']) ?><br>
        <strong>Ketua:</strong> <?= e($r['ketua']) ?> (NIDN: <?= e($r['nidn'] ?? '-') ?>)
    </p>
    <p><strong>Nilai Kontrak:</strong> Rp <?= currency_idr((float)$r['nilai_kontrak']) ?></p>
    <hr>
    <ol>
        <li>Pihak Pertama (Politeknik) memberikan pendanaan sesuai nilai di atas.</li>
        <li>Pihak Kedua melaksanakan kegiatan sesuai proposal dan ketentuan skema.</li>
        <li>Termin pencairan sesuai jadwal yang ditetapkan oleh P3M/Keuangan.</li>
        <li>Pelaporan kemajuan dan akhir wajib diserahkan tepat waktu.</li>
        <li>Luaran sesuai target: publikasi/HKI/produk/prototype dsb.</li>
        <li>Hal-hal lain mengikuti panduan skema dan peraturan yang berlaku.</li>
    </ol>
    <div class="row ttd">
        <div class="col-6 text-center">
            <div>Pihak Pertama</div><br><br><br>
            <div>(____________________)</div>
        </div>
        <div class="col-6 text-center">
            <div>Pihak Kedua</div><br><br><br>
            <div>(<?= e($r['ketua']) ?>)</div>
        </div>
    </div>
    <script>
        window.print()
    </script>
</body>

</html>