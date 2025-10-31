<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../lib/helpers.php';
require_once __DIR__ . '/../../lib/flash.php';

require_login();

$id = (int)($_GET['id'] ?? 0);
$sql = "SELECT k.*, k.nomor AS nomor_kontrak, k.tanggal AS tanggal_kontrak, k.nilai_disetujui AS nilai_kontrak, p.kode, p.judul, s.nama_skema, ky.tahun_anggaran
      FROM kontrak k
      JOIN proposal p ON p.id=k.proposal_id
      JOIN skema_hibah s ON s.id=p.skema_hibah_id
      JOIN kegiatan ky ON ky.id=s.kegiatan_id
      WHERE k.id=?";
$stmt = $pdo->prepare($sql);
$stmt->execute([$id]);
$k = $stmt->fetch();
if (!$k) {
    flash_set('app', 'Kontrak tidak ditemukan', 'warning');
    redirect('index.php?page=kontrak_index');
}

// termin
$t = $pdo->prepare("SELECT * FROM kontrak_termin WHERE kontrak_id=? ORDER BY termin_no");
$t->execute([$id]);
$termin = $t->fetchAll();

// total spj
// Note: This query assumes the spj table has a kontrak_id field
// If getting 'Unknown column' error, the database schema needs to be updated to include this field
$tot = $pdo->prepare("SELECT COALESCE(SUM(si.total),0) FROM spj s JOIN spj_item si ON si.spj_id=s.id WHERE s.kontrak_id=? AND s.status_verifikasi IN ('submitted','verified')");
$tot->execute([$id]);
$total_spj = (float)$tot->fetchColumn();

include __DIR__ . '/../../partials/header.php';
include __DIR__ . '/../../partials/navbar.php';
?>
<div class="card shadow-sm">
    <div class="card-header bg-white d-flex justify-content-between">
        <h6 class="mb-0">Kontrak — <?= e($k['nomor_kontrak']) ?></h6>
        <div>
            <a class="btn btn-sm btn-outline-secondary" href="<?= e(BASE_URL) ?>/index.php?page=kontrak_index">Kembali</a>
        </div>
    </div>
    <div class="card-body">
        <?php if ($f = flash_get('app')): ?><div class="alert alert-<?= e($f['type']) ?>"><?= e($f['message']) ?></div><?php endif; ?>

        <div class="row g-3">
            <div class="col-lg-7">
                <div><strong>Proposal:</strong> <?= e($k['kode']) ?> — <?= e($k['judul']) ?></div>
                <div><strong>Skema/TA:</strong> <?= e($k['nama_skema']) ?> (<?= e((string)$k['tahun_anggaran']) ?>)</div>
                <div><strong>Tanggal:</strong> <?= e($k['tanggal_kontrak']) ?></div>
                <div><strong>Nilai Kontrak:</strong> Rp <?= currency_idr((float)$k['nilai_kontrak']) ?></div>
                <!-- Status kontrak ditentukan dari status proposal atau termin -->

                <?php
                // Rekonsiliasi: Kontrak = nilai_kontrak, Termin cair = sum of cair termin, SPJ = sum of SPJ items
                $vk = [
                    'nilai_kontrak' => (float)$k['nilai_kontrak'],
                    'total_dicairkan' => 0,
                    'total_spj' => $total_spj
                ];
                
                // Calculate total dicairkan from termin
                $termcair = $pdo->prepare("SELECT COALESCE(SUM(nilai),0) as total_cair FROM kontrak_termin WHERE kontrak_id=? AND status='dicairkan'");
                $termcair->execute([$k['id']]);
                $vk['total_dicairkan'] = (float)$termcair->fetchColumn();
                ?>
                <div class="alert alert-light border">
                    <div>Rekonsiliasi: Kontrak = <strong>Rp <?= currency_idr((float)$vk['nilai_kontrak']) ?></strong>,
                        Termin cair = <strong>Rp <?= currency_idr((float)$vk['total_dicairkan']) ?></strong>,
                        SPJ = <strong>Rp <?= currency_idr((float)$vk['total_spj']) ?></strong></div>
                </div>
            </div>
            <div class="col-lg-5">
                <div class="card border-0 bg-light">
                    <div class="card-body">
                        <h6 class="mb-3">Dokumen Kontrak</h6>
                        <?php if ($k['dokumen_kontrak']): ?>
                            <a class="btn btn-sm btn-outline-primary" href="<?= e($k['dokumen_kontrak']) ?>" target="_blank">Unduh Kontrak</a>
                        <?php else: ?>
                            <div class="text-muted">Dokumen belum diunggah</div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>

        <hr>
        <h6>Termin Pembayaran</h6>
        <div class="table-responsive mb-3">
            <table class="table table-striped align-middle">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>%</th>
                        <th>Nilai</th>
                        <th>Target Tanggal</th>
                        <th>Status</th>
                        <th>Cair</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($termin as $i => $t): ?>
                        <tr>
                            <td><?= $i + 1 ?></td>
                            <td><?= (float)$t['persentase'] ?>%</td>
                            <td>Rp <?= currency_idr((float)$t['nilai']) ?></td>
                            <td><?= e($t['target_tanggal']) ?></td>
                            <td><span class="badge text-bg-secondary"><?= e($t['status']) ?></span></td>
                            <td>
                                <?php if ($t['status'] !== 'dicairkan' && has_role('admin', 'manajer_skema', 'keuangan')): ?>
                                    <a class="btn btn-sm btn-success" href="<?= e(BASE_URL) ?>/index.php?page=termin_cair&id=<?= (int)$t['id'] ?>">Cairkan</a>
                                <?php else: ?>
                                    <?= $t['dicairkan_pada'] ? e($t['dicairkan_pada']) : '-' ?>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if (has_role('keuangan', 'admin', 'manajer_skema')): ?>
                                    <a class="btn btn-sm btn-outline-primary" href="<?= e(BASE_URL) ?>/index.php?page=spj_index&kontrak_id=<?= (int)$k['id'] ?>">SPJ</a>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (!$termin): ?>
                        <tr>
                            <td colspan="7" class="text-muted">Belum ada termin</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <div class="d-flex gap-2">
            <a class="btn btn-outline-primary" href="<?= e(BASE_URL) ?>/index.php?page=spj_index&kontrak_id=<?= (int)$k['id'] ?>">Kelola SPJ</a>
            <?php if (has_role('admin', 'manajer_skema', 'keuangan')): ?>
                <a class="btn btn-outline-success" href="<?= e(BASE_URL) ?>/index.php?page=termin_cair&id=<?= (int)$k['id'] ?>&act=create">Tambah Termin</a>
            <?php endif; ?>
        </div>
    </div>
</div>
<?php include __DIR__ . '/../../partials/footer.php'; ?>