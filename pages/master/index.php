<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/db.php';
require_login();
require_any_role(['admin']);

include __DIR__ . '/../../partials/header.php';
include __DIR__ . '/../../partials/navbar.php';
?>
<div class="card shadow-sm">
    <div class="card-header bg-white d-flex justify-content-between align-items-center">
        <h6 class="mb-0">Data Master</h6>
        <div>
            <a class="btn btn-sm btn-outline-secondary" href="<?= e(BASE_URL) ?>/index.php?page=master_export&type=jurusan">Export Jurusan</a>
            <a class="btn btn-sm btn-outline-secondary" href="<?= e(BASE_URL) ?>/index.php?page=master_export&type=prodi">Export Prodi</a>
            <a class="btn btn-sm btn-outline-secondary" href="<?= e(BASE_URL) ?>/index.php?page=master_export&type=skema">Export Skema</a>
        </div>
    </div>
    <div class="card-body">
        <form class="row g-2" method="post" action="<?= e(BASE_URL) ?>/index.php?page=master_import" enctype="multipart/form-data">
            <div class="col-md-3">
                <select name="type" class="form-select" required>
                    <option value="jurusan">Jurusan</option>
                    <option value="prodi">Prodi</option>
                    <option value="skema">Skema Hibah</option>
                </select>
            </div>
            <div class="col-md-5"><input type="file" name="file" class="form-control" accept=".csv" required></div>
            <div class="col-md-2"><button class="btn btn-primary">Impor CSV</button></div>
        </form>
        <p class="small text-muted mt-3">Format CSV: <br>Jurusan: <code>nama</code><br>Prodi: <code>jurusan,nama</code><br>Skema: <code>nama_skema, tahun_anggaran (opsional tampung di kegiatan), pendana</code></p>
    </div>
</div>
<?php include __DIR__ . '/../../partials/footer.php'; ?>