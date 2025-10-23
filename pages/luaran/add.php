<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../lib/flash.php';
require_once __DIR__ . '/../../lib/helpers.php';
require_once __DIR__ . '/../../lib/csrf.php';

require_login();

$ops = [];
if (has_role('admin', 'manajer_skema', 'verifikator')) {
    $ops = $pdo->query("SELECT id,kode FROM proposal ORDER BY id DESC")->fetchAll();
} else {
    $q = $pdo->prepare("SELECT id,kode FROM proposal WHERE dosen_ketua_id=? ORDER BY id DESC");
    $q->execute([$_SESSION['user']['id']]);
    $ops = $q->fetchAll();
}

$errors = [];
if (is_post()) {
    if (!csrf_verify($_POST['csrf_token'] ?? '')) $errors[] = 'CSRF token tidak valid.';
    $pid = (int)($_POST['proposal_id'] ?? 0);
    $jenis = $_POST['jenis'] ?? 'lainnya';
    $judul = trim($_POST['judul'] ?? '');
    $tahun = (int)($_POST['tahun'] ?? date('Y'));
    $url = trim($_POST['url'] ?? '');
    $nodok = trim($_POST['no_dokumen'] ?? '');
    $ket = trim($_POST['keterangan'] ?? '');
    if ($pid <= 0) $errors[] = 'Pilih proposal.';
    if (!in_array($jenis, ['artikel_jurnal', 'prosiding', 'hki', 'paten', 'produk', 'prototipe', 'buku', 'modul', 'hak_cipta', 'model', 'teknologi_tepat_guna', 'lainnya'], true)) $errors[] = 'Jenis tidak valid.';
    if ($judul === '') $errors[] = 'Judul wajib.';
    if (!$errors) {
        $pdo->prepare("INSERT INTO luaran (proposal_id,jenis,judul,tahun,url,no_dokumen,keterangan,created_by) VALUES (?,?,?,?,?,?,?,?)")
            ->execute([$pid, $jenis, $judul, $tahun, $url, $nodok, $ket, $_SESSION['user']['id']]);
        flash_set('app', 'Luaran ditambahkan (status: draft). Ajukan ke P3M dengan mengubah status di halaman verifikasi.', 'success');
        redirect('index.php?page=luaran_index');
    }
}

include __DIR__ . '/../../partials/header.php';
include __DIR__ . '/../../partials/navbar.php';
?>
<div class="card shadow-sm">
    <div class="card-header bg-white">
        <h6 class="mb-0">Tambah Luaran</h6>
    </div>
    <div class="card-body">
        <?php if ($errors): ?><div class="alert alert-danger">
                <ul class="mb-0"><?php foreach ($errors as $e) echo '<li>' . e($e) . '</li>'; ?></ul>
            </div><?php endif; ?>
        <form method="post">
            <?= csrf_field() ?>
            <div class="row g-3">
                <div class="col-md-4"><label class="form-label">Proposal</label>
                    <select name="proposal_id" class="form-select" required>
                        <option value="">-- pilih --</option>
                        <?php foreach ($ops as $o): ?><option value="<?= (int)$o['id'] ?>"><?= e($o['kode']) ?></option><?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-4"><label class="form-label">Jenis</label>
                    <select name="jenis" class="form-select">
                        <?php foreach (['artikel_jurnal', 'prosiding', 'hki', 'paten', 'produk', 'prototipe', 'buku', 'modul', 'hak_cipta', 'model', 'teknologi_tepat_guna', 'lainnya'] as $j): ?>
                            <option value="<?= e($j) ?>"><?= e(str_replace('_', ' ', ucfirst($j))) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-4"><label class="form-label">Tahun</label><input name="tahun" type="number" min="2000" max="2100" class="form-control" value="<?= e(date('Y')) ?>"></div>
                <div class="col-12"><label class="form-label">Judul</label><input name="judul" class="form-control" required></div>
                <div class="col-md-6"><label class="form-label">URL</label><input name="url" class="form-control" placeholder="tautan publik/jurnal/dll"></div>
                <div class="col-md-6"><label class="form-label">No. Dokumen</label><input name="no_dokumen" class="form-control" placeholder="DOI/No. pencatatan/ISBN/dll"></div>
                <div class="col-12"><label class="form-label">Keterangan</label><textarea name="keterangan" class="form-control" rows="3"></textarea></div>
            </div>
            <div class="d-flex gap-2 mt-3">
                <button class="btn btn-primary">Simpan</button>
                <a class="btn btn-secondary" href="<?= e(BASE_URL) ?>/index.php?page=luaran_index">Batal</a>
            </div>
        </form>
    </div>
</div>
<?php include __DIR__ . '/../../partials/footer.php'; ?>