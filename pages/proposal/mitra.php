<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../lib/helpers.php';
require_once __DIR__ . '/../../lib/flash.php';
require_once __DIR__ . '/../../lib/csrf.php';

require_login();

$pid = (int)($_GET['id'] ?? 0);
$stmt = $pdo->prepare("SELECT p.*, s.nama_skema FROM proposal p JOIN skema_hibah s ON s.id=p.skema_hibah_id WHERE p.id=?");
$stmt->execute([$pid]);
$p = $stmt->fetch();
if (!$p) {
    flash_set('app', 'Proposal tidak ditemukan', 'warning');
    redirect('index.php?page=proposal_index');
}
if (!can_manage_proposal($p)) {
    require __DIR__ . '/../error/403.php';
    exit;
}

// mitra existing
$rows = $pdo->prepare("SELECT pm.id, m.nama, m.jenis, pm.bentuk_kerjasama, pm.surat_pernyataan_doc
                       FROM proposal_mitra pm JOIN mitra m ON m.id=pm.mitra_id WHERE pm.proposal_id=? ORDER BY pm.id");
$rows->execute([$pid]);
$mitra_rows = $rows->fetchAll();

// daftar mitra untuk pilih cepat
$mitra = $pdo->query("SELECT id, nama, jenis FROM mitra ORDER BY nama")->fetchAll();

$errors = [];
if (is_post()) {
    if (!csrf_verify($_POST['csrf_token'] ?? '')) $errors[] = 'CSRF token tidak valid.';
    $action = $_POST['action'] ?? '';

    if ($action === 'add_existing' && !$errors) {
        $mid = (int)($_POST['mitra_id'] ?? 0);
        $bentuk = trim($_POST['bentuk_kerjasama'] ?? '');
        if ($mid <= 0) $errors[] = 'Pilih mitra.';
        if (!$errors) {
            try {
                $pdo->prepare("INSERT INTO proposal_mitra (proposal_id, mitra_id, bentuk_kerjasama) VALUES (?,?,?)")
                    ->execute([$pid, $mid, $bentuk]);
                flash_set('app', 'Mitra ditambahkan', 'success');
                redirect('index.php?page=proposal_mitra&id=' . $pid);
            } catch (Throwable $e) {
                $errors[] = 'Gagal menambah mitra: ' . $e->getMessage();
            }
        }
    }

    if ($action === 'create_new' && !$errors) {
        $nama = trim($_POST['nama'] ?? '');
        $jenis = $_POST['jenis'] ?? 'industri';
        $kontak = trim($_POST['kontak'] ?? '');
        $alamat = trim($_POST['alamat'] ?? '');
        $bentuk = trim($_POST['bentuk_kerjasama'] ?? '');
        if ($nama === '') $errors[] = 'Nama mitra wajib.';
        if (!in_array($jenis, ['industri', 'masyarakat', 'pemerintah', 'asosiasi', 'lainnya'], true)) $errors[] = 'Jenis tidak valid.';
        if (!$errors) {
            $pdo->prepare("INSERT INTO mitra (nama,jenis,kontak,alamat) VALUES (?,?,?,?)")
                ->execute([$nama, $jenis, $kontak, $alamat]);
            $mid = (int)$pdo->lastInsertId();
            $pdo->prepare("INSERT INTO proposal_mitra (proposal_id, mitra_id, bentuk_kerjasama) VALUES (?,?,?)")
                ->execute([$pid, $mid, $bentuk]);
            flash_set('app', 'Mitra baru dibuat & ditautkan', 'success');
            redirect('index.php?page=proposal_mitra&id=' . $pid);
        }
    }

    if ($action === 'del' && !$errors) {
        $id = (int)($_POST['id'] ?? 0);
        $pdo->prepare("DELETE FROM proposal_mitra WHERE id=? AND proposal_id=?")->execute([$id, $pid]);
        flash_set('app', 'Mitra dihapus', 'success');
        redirect('index.php?page=proposal_mitra&id=' . $pid);
    }
}

include __DIR__ . '/../../partials/header.php';
include __DIR__ . '/../../partials/navbar.php';
?>
<div class="card shadow-sm">
    <div class="card-header bg-white">
        <h6 class="mb-0">Step 3 — Mitra (Skema: <?= e($p['nama_skema']) ?>)</h6>
    </div>
    <div class="card-body">
        <?php if ($f = flash_get('app')): ?><div class="alert alert-<?= e($f['type']) ?>"><?= e($f['message']) ?></div><?php endif; ?>
        <?php if ($errors): ?><div class="alert alert-danger">
                <ul class="mb-0"><?php foreach ($errors as $e) echo '<li>' . e($e) . '</li>'; ?></ul>
            </div><?php endif; ?>

        <h6 class="mt-0">Tambah dari Mitra Terdaftar</h6>
        <form class="row g-3 align-items-end mb-3" method="post">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="add_existing">
            <div class="col-md-6">
                <label class="form-label">Mitra</label>
                <select name="mitra_id" class="form-select">
                    <option value="">-- Pilih --</option>
                    <?php foreach ($mitra as $m): ?>
                        <option value="<?= (int)$m['id'] ?>"><?= e($m['nama'] . ' — ' . $m['jenis']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label">Bentuk Kerjasama</label>
                <input name="bentuk_kerjasama" class="form-control" placeholder="Validasi, uji coba, dsb.">
            </div>
            <div class="col-md-2">
                <button class="btn btn-primary w-100">Tambah</button>
            </div>
        </form>

        <h6 class="mt-4">Atau Buat Mitra Baru</h6>
        <form class="row g-3 align-items-end mb-3" method="post">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="create_new">
            <div class="col-md-4">
                <label class="form-label">Nama Mitra</label>
                <input name="nama" class="form-control" required>
            </div>
            <div class="col-md-3">
                <label class="form-label">Jenis</label>
                <select name="jenis" class="form-select">
                    <?php foreach (['industri', 'masyarakat', 'pemerintah', 'asosiasi', 'lainnya'] as $j): ?>
                        <option value="<?= e($j) ?>"><?= e(ucfirst($j)) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label">Kontak</label>
                <input name="kontak" class="form-control">
            </div>
            <div class="col-md-3">
                <label class="form-label">Alamat</label>
                <input name="alamat" class="form-control">
            </div>
            <div class="col-md-6">
                <label class="form-label">Bentuk Kerjasama</label>
                <input name="bentuk_kerjasama" class="form-control">
            </div>
            <div class="col-md-2">
                <button class="btn btn-success w-100">Simpan</button>
            </div>
        </form>

        <h6 class="mt-4">Daftar Mitra Proposal</h6>
        <div class="table-responsive">
            <table class="table table-striped align-middle">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Nama</th>
                        <th>Jenis</th>
                        <th>Kerjasama</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($mitra_rows as $i => $r): ?>
                        <tr>
                            <td><?= $i + 1 ?></td>
                            <td><?= e($r['nama']) ?></td>
                            <td><?= e($r['jenis']) ?></td>
                            <td><?= e($r['bentuk_kerjasama']) ?></td>
                            <td>
                                <form method="post" class="d-inline" onsubmit="return confirm('Hapus mitra ini?')">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="del">
                                    <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
                                    <button class="btn btn-sm btn-outline-danger">Hapus</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach;
                    if (!$mitra_rows): ?>
                        <tr>
                            <td colspan="5" class="text-muted">Belum ada mitra</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <div class="d-flex gap-2 mt-3">
            <a class="btn btn-outline-secondary" href="<?= e(BASE_URL) ?>/index.php?page=proposal_members&id=<?= $pid ?>">Kembali</a>
            <a class="btn btn-outline-dark" href="<?= e(BASE_URL) ?>/index.php?page=proposal_rab&id=<?= $pid ?>">Lanjut — Step 4 (RAB)</a>
        </div>
    </div>
</div>
<?php include __DIR__ . '/../../partials/footer.php'; ?>