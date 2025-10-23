<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../lib/flash.php';
require_once __DIR__ . '/../../lib/csrf.php';
require_once __DIR__ . '/../../lib/helpers.php';

require_login();

$pid = (int)($_GET['id'] ?? 0);
$prop = $pdo->prepare("SELECT id,kode,judul,status,dosen_ketua_id FROM proposal WHERE id=?");
$prop->execute([$pid]);
$p = $prop->fetch();
if (!$p) {
    flash_set('app', 'Proposal tidak ditemukan', 'warning');
    redirect('index.php?page=proposal_index');
}
$mine = (int)$p['dosen_ketua_id'] === (int)$_SESSION['user']['id'];
if (!has_role('admin', 'manajer_skema', 'verifikator') && !$mine) {
    require __DIR__ . '/../error/403.php';
    exit;
}
$writable = in_array($p['status'], ['draft', 'revisi', 'submitted'], true);

$files = $pdo->prepare("SELECT * FROM proposal_file WHERE proposal_id=? ORDER BY id DESC");
$files->execute([$pid]);
$rows = $files->fetchAll();

$errors = [];
if (is_post() && $writable) {
    if (!csrf_verify($_POST['csrf_token'] ?? '')) $errors[] = 'CSRF token tidak valid.';
    $jenis = $_POST['jenis'] ?? 'dokumen_lain';
    $ket   = trim($_POST['keterangan'] ?? '');
    $url   = trim($_POST['file_url'] ?? '');
    $path  = null;

    if (isset($_FILES['file']) && $_FILES['file']['error'] === UPLOAD_ERR_OK) {
        $tmp = $_FILES['file']['tmp_name'];
        $name = $_FILES['file']['name'];
        $size = $_FILES['file']['size'];
        $ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));
        global $ALLOWED_EXT;
        if ($size > MAX_UPLOAD_SIZE) $errors[] = 'File terlalu besar.';
        if (!in_array($ext, $ALLOWED_EXT ?? ['pdf', 'jpg', 'jpeg', 'png', 'doc', 'docx'], true)) $errors[] = 'Ekstensi tidak diizinkan.';
        if (!$errors) {
            if (!is_dir(UPLOAD_DIR)) @mkdir(UPLOAD_DIR, 0775, true);
            $fname = 'prop_' . $pid . '_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
            $dest = rtrim(UPLOAD_DIR, '/') . '/' . $fname;
            move_uploaded_file($tmp, $dest);
            $path = 'uploads/' . $fname; // path relatif untuk diakses
        }
    }

    if (!$url && !$path) $errors[] = 'Isi URL atau upload file.';
    if (!$errors) {
        $pdo->prepare("INSERT INTO proposal_file (proposal_id,jenis,file_url,file_path,keterangan,uploaded_by) VALUES (?,?,?,?,?,?)")
            ->execute([$pid, $jenis, $url ?: null, $path ?: null, $ket, $_SESSION['user']['id']]);
        flash_set('app', 'Lampiran ditambahkan', 'success');
        header('Location: ' . BASE_URL . '/index.php?page=proposal_files&id=' . $pid);
        exit;
    }
}

include __DIR__ . '/../../partials/header.php';
include __DIR__ . '/../../partials/navbar.php';
?>
<div class="card shadow-sm">
    <div class="card-header bg-white">
        <h6 class="mb-0">Lampiran — <?= e($p['kode']) ?></h6>
    </div>
    <div class="card-body">
        <?php if ($f = flash_get('app')): ?><div class="alert alert-<?= e($f['type']) ?>"><?= e($f['message']) ?></div><?php endif; ?>
        <?php if ($errors): ?><div class="alert alert-danger">
                <ul class="mb-0"><?php foreach ($errors as $e) echo '<li>' . e($e) . '</li>'; ?></ul>
            </div><?php endif; ?>

        <?php if ($writable): ?>
            <form class="row g-2 mb-3" method="post" enctype="multipart/form-data">
                <?= csrf_field() ?>
                <div class="col-md-3">
                    <label class="form-label">Jenis</label>
                    <select name="jenis" class="form-select">
                        <?php foreach (['surat_pernyataan', 'biodata', 'surat_mitra', 'dokumen_lain'] as $j) echo '<option value="' . $j . '">' . $j . '</option>'; ?>
                    </select>
                </div>
                <div class="col-md-5"><label class="form-label">URL (opsional)</label><input name="file_url" class="form-control" placeholder="tautan file"></div>
                <div class="col-md-4"><label class="form-label">Upload (opsional)</label><input type="file" name="file" class="form-control"></div>
                <div class="col-12"><label class="form-label">Keterangan</label><input name="keterangan" class="form-control"></div>
                <div class="col-12"><button class="btn btn-primary mt-2">Tambah</button></div>
            </form>
        <?php endif; ?>

        <div class="table-responsive">
            <table class="table table-striped align-middle">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Jenis</th>
                        <th>URL</th>
                        <th>File</th>
                        <th>Keterangan</th>
                        <th>Waktu</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($rows as $i => $r): ?>
                        <tr>
                            <td><?= $i + 1 ?></td>
                            <td><?= e($r['jenis']) ?></td>
                            <td><?= $r['file_url'] ? '<a target="_blank" href="' . e($r['file_url']) . '">Buka</a>' : '-' ?></td>
                            <td><?= $r['file_path'] ? '<a target="_blank" href="' . e(BASE_URL . '/' . $r['file_path']) . '">Unduh</a>' : '-' ?></td>
                            <td><?= e($r['keterangan'] ?? '') ?></td>
                            <td><?= e($r['uploaded_at']) ?></td>
                        </tr>
                    <?php endforeach;
                    if (!$rows): ?><tr>
                            <td colspan="6" class="text-muted">Belum ada lampiran</td>
                        </tr><?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?php include __DIR__ . '/../../partials/footer.php'; ?>