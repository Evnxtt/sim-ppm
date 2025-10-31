<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../lib/flash.php';
require_once __DIR__ . '/../../lib/helpers.php';
require_once __DIR__ . '/../../lib/csrf.php';
require_once __DIR__ . '/../../lib/audit.php';
require_once __DIR__ . '/../../lib/notify_tpl.php';

require_login();

$id = (int)($_GET['id'] ?? 0);
// Note: This query assumes the spj table has a kontrak_id field
// If getting 'Unknown column' error, the database schema needs to be updated to include this field
$sql = "SELECT s.*, k.nomor_kontrak, k.id AS kontrak_id, p.kode
      FROM spj s JOIN kontrak k ON k.id=s.kontrak_id JOIN proposal p ON p.id=k.proposal_id WHERE s.id=?";
$stmt = $pdo->prepare($sql);
$stmt->execute([$id]);
$spj = $stmt->fetch();
if (!$spj) {
    flash_set('app', 'SPJ tidak ditemukan', 'warning');
    redirect('index.php?page=spj_index');
}

// setelah hitung total $sum (total item saat ini + item baru)
$kon = $pdo->prepare("SELECT nilai_kontrak FROM kontrak WHERE id=?");
$kon->execute([$spj['kontrak_id']]);
$nilai_kontrak = (float)$kon->fetchColumn();
$agg = $pdo->prepare("SELECT total_spj FROM vw_keu_kontrak WHERE kontrak_id=?");
$agg->execute([$spj['kontrak_id']]);
$tercatat = (float)$agg->fetchColumn();

// Jika menambah item baru:
$calon_total = $tercatat + (float)($_POST['jumlah'] ?? 0) * (float)($_POST['harga_satuan'] ?? 0);
if ($calon_total > $nilai_kontrak + 1) {
    $errors[] = 'Total SPJ melebihi nilai kontrak.';
}

if ((int)$spj['termin_id'] > 0) {
    $ter = $pdo->prepare("SELECT nilai FROM kontrak_termin WHERE id=?");
    $ter->execute([$spj['termin_id']]);
    $nilai_termin = (float)$ter->fetchColumn();

    $sumTermin = $pdo->prepare("
    SELECT COALESCE(SUM(si.total),0)
    FROM spj s JOIN spj_item si ON si.spj_id=s.id
    WHERE s.kontrak_id=? AND s.termin_id=? AND s.id<>?
  ");
    $sumTermin->execute([$spj['kontrak_id'], $spj['termin_id'], $spj['id']]);
    $existingTermin = (float)$sumTermin->fetchColumn();

    $calonTermin = $existingTermin + (float)($_POST['jumlah'] ?? 0) * (float)($_POST['harga_satuan'] ?? 0);
    if ($calonTermin > $nilai_termin + 1) {
        $errors[] = 'Total SPJ pada termin ini melebihi nilai termin.';
    }
}

// items
$it = $pdo->prepare("SELECT * FROM spj_item WHERE spj_id=? ORDER BY id");
$it->execute([$id]);
$items = $it->fetchAll();

$errors = [];
if (is_post()) {
    if (!csrf_verify($_POST['csrf_token'] ?? '')) $errors[] = 'CSRF token tidak valid.';
    $action = $_POST['action'] ?? '';

    if ($action === 'add_item' && !$errors) {
        $tgl = $_POST['tanggal'] ?? date('Y-m-d');
        $desk = trim($_POST['deskripsi'] ?? '');
        $jml = (int)($_POST['jumlah'] ?? 1);
        $harga = (float)($_POST['harga_satuan'] ?? 0);
        $url = trim($_POST['bukti_url'] ?? '');
        if ($desk === '') $errors[] = 'Deskripsi wajib.';
        if ($jml <= 0 || $harga < 0) $errors[] = 'Jumlah/Harga tidak valid.';
        if (!$errors) {
            $pdo->prepare("INSERT INTO spj_item (spj_id, tanggal, deskripsi, jumlah, harga_satuan, bukti_url) VALUES (?,?,?,?,?,?)")
                ->execute([$id, $tgl, $desk, $jml, $harga, $url]);
            flash_set('app', 'Item ditambahkan', 'success');
            redirect('index.php?page=spj_detail&id=' . $id);
        }
    }

    if ($action === 'submit_spj' && !$errors) {
        $pdo->prepare("UPDATE spj SET status_verifikasi='submitted' WHERE id=? AND status_verifikasi='draft'")->execute([$id]);
        flash_set('app', 'SPJ diajukan ke Keuangan', 'success');
        redirect('index.php?page=spj_detail&id=' . $id);
    }
}

include __DIR__ . '/../../partials/header.php';
include __DIR__ . '/../../partials/navbar.php';
?>
<div class="card shadow-sm">
    <div class="card-header bg-white d-flex justify-content-between">
        <h6 class="mb-0">SPJ — #<?= (int)$spj['id'] ?> (Kontrak: <?= e($spj['nomor_kontrak']) ?> / <?= e($spj['kode']) ?>)</h6>
        <div>
            <a class="btn btn-sm btn-secondary" href="<?= e(BASE_URL) ?>/index.php?page=spj_index&kontrak_id=<?= (int)$spj['kontrak_id'] ?>">Kembali</a>
        </div>
    </div>
    <div class="card-body">
        <?php if ($f = flash_get('app')): ?><div class="alert alert-<?= e($f['type']) ?>"><?= e($f['message']) ?></div><?php endif; ?>
        <?php if ($errors): ?><div class="alert alert-danger">
                <ul class="mb-0"><?php foreach ($errors as $e) echo '<li>' . e($e) . '</li>'; ?></ul>
            </div><?php endif; ?>

        <div class="mb-2"><strong>Status:</strong> <span class="badge text-bg-secondary"><?= e($spj['status_verifikasi']) ?></span></div>

        <?php if ($spj['status_verifikasi'] === 'draft'): ?>
            <form class="row g-3 align-items-end mb-3" method="post">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="add_item">
                <div class="col-md-2">
                    <label class="form-label">Tanggal</label>
                    <input type="date" name="tanggal" class="form-control" value="<?= e(date('Y-m-d')) ?>">
                </div>
                <div class="col-md-4">
                    <label class="form-label">Deskripsi</label>
                    <input name="deskripsi" class="form-control" required>
                </div>
                <div class="col-md-2">
                    <label class="form-label">Jumlah</label>
                    <input name="jumlah" type="number" min="1" class="form-control" value="1">
                </div>
                <div class="col-md-2">
                    <label class="form-label">Harga Satuan</label>
                    <input name="harga_satuan" type="number" min="0" step="1000" class="form-control" value="0">
                </div>
                <div class="col-md-2">
                    <label class="form-label">Bukti URL</label>
                    <input name="bukti_url" class="form-control" placeholder="link drive/dokumen">
                </div>
                <div class="col-12">
                    <button class="btn btn-primary">Tambah Item</button>
                    <button class="btn btn-success ms-2" name="action" value="submit_spj">Ajukan SPJ</button>
                </div>
            </form>
        <?php endif; ?>

        <div class="table-responsive">
            <table class="table table-striped align-middle">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Tanggal</th>
                        <th>Deskripsi</th>
                        <th>Jumlah</th>
                        <th>Harga</th>
                        <th>Subtotal</th>
                        <th>Bukti</th>
                    </tr>
                </thead>
                <tbody>
                    <?php $sum = 0;
                    foreach ($items as $i => $it) {
                        $sum += (float)$it['total']; ?>
                        <tr>
                            <td><?= $i + 1 ?></td>
                            <td><?= e($it['tanggal']) ?></td>
                            <td><?= e($it['deskripsi']) ?></td>
                            <td><?= (int)$it['jumlah'] ?></td>
                            <td><?= currency_idr((float)$it['harga_satuan']) ?></td>
                            <td class="fw-semibold"><?= currency_idr((float)$it['total']) ?></td>
                            <td><?= $it['bukti_url'] ? '<a target="_blank" href="' . e($it['bukti_url']) . '">Lihat</a>' : '-' ?></td>
                        </tr>
                    <?php }
                    if (!$items): ?>
                        <tr>
                            <td colspan="7" class="text-muted">Belum ada item</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
                <tfoot>
                    <tr>
                        <th colspan="5" class="text-end">Total</th>
                        <th><?= currency_idr($sum) ?></th>
                        <th></th>
                    </tr>
                </tfoot>
            </table>
        </div>
        <a class="btn btn-outline-secondary" target="_blank" href="<?= e(BASE_URL) ?>/index.php?page=tpl_spj&id=<?= (int)$spj['id'] ?>">Cetak Ringkasan</a>
    </div>
</div>
<?php include __DIR__ . '/../../partials/footer.php'; ?>