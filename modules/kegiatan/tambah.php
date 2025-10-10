<?php
// modules/kegiatan/tambah.php
require_once '../../includes/config.php';
require_once '../../includes/database.php';
require_once '../../includes/functions.php';

// Check authentication and role
checkAuth();
checkRole(['admin', 'koordinator']);

// Process form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama_kegiatan = $_POST['nama_kegiatan'];
    $tahun_anggaran = $_POST['tahun_anggaran'];
    $tanggal_buka = $_POST['tanggal_buka'];
    $tanggal_tutup = $_POST['tanggal_tutup'];
    $status = $_POST['status'];

    try {
        $pdo = $db->getConnection();
        
        // Insert new activity
        $stmt = $pdo->prepare("
            INSERT INTO kegiatan (nama_kegiatan, tahun_anggaran, tanggal_buka, tanggal_tutup, status, created_by)
            VALUES (?, ?, ?, ?, ?, ?)
        ");
        
        $result = $stmt->execute([
            $nama_kegiatan,
            $tahun_anggaran,
            $tanggal_buka,
            $tanggal_tutup,
            $status,
            $_SESSION['user_id']
        ]);
        
        if ($result) {
            $_SESSION['success'] = "Kegiatan berhasil ditambahkan";
            header('Location: index.php');
            exit;
        } else {
            $_SESSION['error'] = "Gagal menambahkan kegiatan";
        }
    } catch (PDOException $e) {
        error_log("Add Kegiatan Error: " . $e->getMessage());
        $_SESSION['error'] = "Terjadi kesalahan sistem";
    }
}

$title = "Tambah Kegiatan";
include '../../includes/header.php';
?>

<div class="container-fluid p-4">
    <div class="page-header">
        <h1>Tambah Kegiatan Baru</h1>
    </div>

    <?php if (isset($_SESSION['error'])): ?>
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <?php echo $_SESSION['error']; ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
        <?php unset($_SESSION['error']); ?>
    <?php endif; ?>

    <div class="row justify-content-center">
        <div class="col-lg-8">
            <div class="card">
                <div class="card-header bg-white">
                    <h6 class="mb-0">Formulir Kegiatan</h6>
                </div>
                <div class="card-body">
                    <form method="POST" action="tambah.php">
                        <div class="mb-3">
                            <label for="nama_kegiatan" class="form-label">Nama Kegiatan</label>
                            <input type="text" class="form-control" id="nama_kegiatan" name="nama_kegiatan" required>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="tahun_anggaran" class="form-label">Tahun Anggaran</label>
                                    <input type="number" class="form-control" id="tahun_anggaran" name="tahun_anggaran" 
                                           min="<?php echo date('Y')-5; ?>" max="<?php echo date('Y')+5; ?>" 
                                           value="<?php echo date('Y'); ?>" required>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="status" class="form-label">Status</label>
                                    <select class="form-select" id="status" name="status" required>
                                        <option value="draft">Draft</option>
                                        <option value="active">Aktif</option>
                                        <option value="closed">Tutup</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="tanggal_buka" class="form-label">Tanggal Buka</label>
                                    <input type="date" class="form-control" id="tanggal_buka" name="tanggal_buka" required>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="tanggal_tutup" class="form-label">Tanggal Tutup</label>
                                    <input type="date" class="form-control" id="tanggal_tutup" name="tanggal_tutup" required>
                                </div>
                            </div>
                        </div>
                        
                        <div class="d-flex justify-content-end gap-2">
                            <a href="index.php" class="btn btn-secondary">Batal</a>
                            <button type="submit" class="btn btn-primary">Simpan Kegiatan</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<?php
include '../../includes/footer.php';
?>