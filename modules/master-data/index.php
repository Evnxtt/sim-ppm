<?php
// modules/master-data/index.php
require_once '../../includes/config.php';
require_once '../../includes/database.php';
require_once '../../includes/functions.php';

// Check authentication
checkAuth();
checkRole(['admin', 'koordinator']);

$user_role = $_SESSION['role'];

$title = "Master Data";
include '../../includes/header.php';
?>

<div class="container-fluid p-4">
    <div class="page-header">
        <h1>Master Data</h1>
    </div>

    <div class="row">
        <div class="col-md-4 mb-4">
            <div class="card">
                <div class="card-body text-center">
                    <div class="mb-3">
                        <i class="bi bi-building fs-1 text-primary"></i>
                    </div>
                    <h5 class="card-title">Jurusan</h5>
                    <p class="card-text">Manajemen data jurusan</p>
                    <a href="jurusan.php" class="btn btn-primary">Kelola</a>
                </div>
            </div>
        </div>
        
        <div class="col-md-4 mb-4">
            <div class="card">
                <div class="card-body text-center">
                    <div class="mb-3">
                        <i class="bi bi-people fs-1 text-success"></i>
                    </div>
                    <h5 class="card-title">Program Studi</h5>
                    <p class="card-text">Manajemen data program studi</p>
                    <a href="prodi.php" class="btn btn-primary">Kelola</a>
                </div>
            </div>
        </div>
        
        <div class="col-md-4 mb-4">
            <div class="card">
                <div class="card-body text-center">
                    <div class="mb-3">
                        <i class="bi bi-calendar-event fs-1 text-info"></i>
                    </div>
                    <h5 class="card-title">Kegiatan</h5>
                    <p class="card-text">Manajemen kegiatan hibah</p>
                    <a href="kegiatan.php" class="btn btn-primary">Kelola</a>
                </div>
            </div>
        </div>
        
        <div class="col-md-4 mb-4">
            <div class="card">
                <div class="card-body text-center">
                    <div class="mb-3">
                        <i class="bi bi-tags fs-1 text-warning"></i>
                    </div>
                    <h5 class="card-title">Skema Hibah</h5>
                    <p class="card-text">Manajemen skema hibah</p>
                    <a href="skema.php" class="btn btn-primary">Kelola</a>
                </div>
            </div>
        </div>
        
        <div class="col-md-4 mb-4">
            <div class="card">
                <div class="card-body text-center">
                    <div class="mb-3">
                        <i class="bi bi-percent fs-1 text-danger"></i>
                    </div>
                    <h5 class="card-title">Kriteria Penilaian</h5>
                    <p class="card-text">Manajemen kriteria penilaian</p>
                    <a href="kriteria.php" class="btn btn-primary">Kelola</a>
                </div>
            </div>
        </div>
        
        <div class="col-md-4 mb-4">
            <div class="card">
                <div class="card-body text-center">
                    <div class="mb-3">
                        <i class="bi bi-gem fs-1 text-secondary"></i>
                    </div>
                    <h5 class="card-title">Jenis Luaran</h5>
                    <p class="card-text">Manajemen jenis luaran</p>
                    <a href="luaran.php" class="btn btn-primary">Kelola</a>
                </div>
            </div>
        </div>
        
        <div class="col-md-4 mb-4">
            <div class="card">
                <div class="card-body text-center">
                    <div class="mb-3">
                        <i class="bi bi-calculator fs-1 text-info"></i>
                    </div>
                    <h5 class="card-title">Komponen RAB</h5>
                    <p class="card-text">Manajemen komponen RAB</p>
                    <a href="rab.php" class="btn btn-primary">Kelola</a>
                </div>
            </div>
        </div>
    </div>
</div>

<?php
include '../../includes/footer.php';
?>