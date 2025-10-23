<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/db.php';
require_login();

$id = (int)($_GET['id'] ?? 0);
// Note: This query assumes the spj table has a kontrak_id field
// If getting 'Unknown column' error, the database schema needs to be updated to include this field
$h = $pdo->prepare("SELECT s.*, k.nomor_kontrak, p.kode, p.judul FROM spj s JOIN kontrak k ON k.id=s.kontrak_id JOIN proposal p ON p.id=k.proposal_id WHERE s.id=?");
$h->execute([$id]);
$spj = $h->fetch();
if (!$spj) {
    die('SPJ tidak ditemukan');
}

$it = $pdo->prepare("SELECT * FROM spj_item WHERE spj_id=? ORDER BY tanggal");
$it->execute([$id]);
$items = $it->fetchAll();
$sum = 0;
foreach ($items as $x) $sum += (float)$x['subtotal'];
?>
<!doctype html>
<html>

<head>
    <meta charset="utf-8">
    <title>Ringkasan SPJ #<?= (int)$spj['id'] ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body {
            font-size: 11pt;
        }

        table {
            font-size: 10pt;
        }
    </style>
</head>

<body class="container my-4">
    <h5>Ringkasan SPJ — #<?= (int)$spj['id'] ?></h5>
    <div><strong>Kontrak:</strong> <?= e($spj['nomor_kontrak']) ?> / <strong>Proposal:</strong> <?= e($spj['kode']) ?> — <?= e($spj['judul']) ?></div>
    <div><strong>Status:</strong> <?= e($spj['status']) ?> | <strong>Tanggal:</strong> <?= e(substr($spj['created_at'], 0, 10)) ?></div>
    <hr>
    <table class="table table-bordered">
        <thead class="table-light">
            <tr>
                <th>#</th>
                <th>Tanggal</th>
                <th>Deskripsi</th>
                <th>Jumlah</th>
                <th>Harga</th>
                <th>Subtotal</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($items as $i => $r): ?>
                <tr>
                    <td><?= $i + 1 ?></td>
                    <td><?= e($r['tanggal']) ?></td>
                    <td><?= e($r['deskripsi']) ?></td>
                    <td><?= (int)$r['jumlah'] ?></td>
                    <td><?= currency_idr((float)$r['harga_satuan']) ?></td>
                    <td><?= currency_idr((float)$r['subtotal']) ?></td>
                </tr>
            <?php endforeach;
            if (!$items): ?>
                <tr>
                    <td colspan="6" class="text-center text-muted">Tidak ada item</td>
                </tr>
            <?php endif; ?>
        </tbody>
        <tfoot>
            <tr>
                <th colspan="5" class="text-end">TOTAL</th>
                <th><?= currency_idr($sum) ?></th>
            </tr>
        </tfoot>
    </table>
    <script>
        window.print()
    </script>
</body>

</html>