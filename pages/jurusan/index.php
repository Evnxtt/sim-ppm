<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../lib/helpers.php';
require_once __DIR__ . '/../../lib/flash.php';

require_login();
require_any_role(['admin', 'manajer_skema', 'verifikator']);

include __DIR__ . '/../../partials/header.php';
include __DIR__ . '/../../partials/navbar.php';

// Pencarian sederhana
$q = trim($_GET['q'] ?? '');
$params = [];
$sql = "SELECT id, kode, nama, created_at FROM jurusan";
if ($q !== '') {
    $sql .= " WHERE kode LIKE :kw OR nama LIKE :kw";
    $params[':kw'] = "%{$q}%";
}
$sql .= " ORDER BY id DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$rows = $stmt->fetchAll();
?>
<div class="card shadow-sm">
    <div class="card-header bg-white d-flex justify-content-between align-items-center">
        <h6 class="mb-0">Master Jurusan</h6>
        <div>
            <form class="d-inline-flex" method="get" action="<?= e(BASE_URL) ?>/index.php">
                <input type="hidden" name="page" value="jurusan_index">
                <input class="form-control form-control-sm me-2" type="search" name="q" placeholder="Cari..." value="<?= e($q) ?>">
                <button class="btn btn-sm btn-outline-secondary" type="submit">Cari</button>
            </form>
            <a class="btn btn-sm btn-primary ms-2" href="<?= e(BASE_URL) ?>/index.php?page=jurusan_create">+ Tambah</a>
        </div>
    </div>
    <div class="card-body">
        <?php if ($f = flash_get('app')): ?>
            <div class="alert alert-<?= e($f['type']) ?>"><?= e($f['message']) ?></div>
        <?php endif; ?>
        <div class="table-responsive">
            <table class="table table-striped table-hover align-middle">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Kode</th>
                        <th>Nama</th>
                        <th>Created</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($rows as $i => $r): ?>
                        <tr>
                            <td><?= $i + 1 ?></td>
                            <td><?= e($r['kode']) ?></td>
                            <td><?= e($r['nama']) ?></td>
                            <td><?= e($r['created_at']) ?></td>
                            <td>
                                <a class="btn btn-sm btn-outline-primary" href="<?= e(BASE_URL) ?>/index.php?page=jurusan_edit&id=<?= (int)$r['id'] ?>">Edit</a>
                                <a class="btn btn-sm btn-outline-danger" href="<?= e(BASE_URL) ?>/index.php?page=jurusan_delete&id=<?= (int)$r['id'] ?>"
                                    onclick="return confirm('Hapus jurusan ini?')">Hapus</a>
                            </td>
                        </tr>
                    <?php endforeach;
                    if (!$rows): ?>
                        <tr>
                            <td colspan="5" class="text-muted">Belum ada data</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?php include __DIR__ . '/../../partials/footer.php'; ?>