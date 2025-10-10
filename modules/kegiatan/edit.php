<?php
// modules/kegiatan/edit.php
require_once '../../includes/config.php';
require_once '../../includes/database.php';
require_once '../../includes/functions.php';

// Check authentication and role
checkAuth();
checkRole(['admin', 'koordinator']);

$kegiatan_id = $_GET['id'] ?? 0;
if (!$kegiatan_id) {
    header('Location: index.php');
    exit;
}

// Get kegiatan details
try {
    $pdo = $db->getConnection();
    $stmt = $pdo->prepare("SELECT * FROM kegiatan WHERE id = ?");
    $stmt->execute([$kegiatan_id]);
    $kegiatan = $stmt->fetch();
    
    if (!$kegiatan) {
        header('Location: index.php');
        exit;
    }
} catch (PDOException $e) {
    error_log("Get Kegiatan Error: " . $e->getMessage());
    header('Location: index.php');
    exit;
}

// Process form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama_kegiatan = $_POST['nama_kegiatan'];
    $tahun_anggaran = $_POST['tahun_anggaran'];
    $tanggal_buka = $_POST['tanggal_buka'];
    $tanggal_tutup = $_POST['tanggal_tutup'];
    $status = $_POST['status'];

    try {
        $pdo = $db->getConnection();
        
        // Update activity
        $stmt = $pdo->prepare("
            UPDATE kegiatan 
            SET nama_kegiatan = ?, tahun_anggaran = ?, tanggal_buka = ?, tanggal_tutup = ?, status = ?
            WHERE id = ?
        ");
        
        $result = $stmt->execute([
            $nama_kegiatan,
            $tahun_anggaran,
            $tanggal_buka,
            $tanggal_tutup,
            $status,
            $kegiatan_id
        ]);
        
        if ($result) {
            $_SESSION['success'] = "Kegiatan berhasil diperbarui";
            header('Location: index.php');
            exit;
        } else {
            $_SESSION['error'] = "Gagal memperbarui kegiatan";
        }
    } catch (PDOException $e) {
        error_log("Update Kegiatan Error: " . $e->getMessage());
        $_SESSION['error'] = "Terjadi kesalahan sistem";
    }
}

$title = "Edit Kegiatan - " . $kegiatan['nama_kegiatan'];
include '../../includes/header.php';
?>

<div class="container-fluid p-4">
    <div class="page-header">
        <h1>Edit Kegiatan</h1>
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
                    <h6 class="mb-0">Edit Kegiatan: <?php echo htmlspecialchars($kegiatan['nama_kegiatan']); ?></h6>
                </div>
                <div class="card-body">
                    <form method="POST" action="edit.php?id=<?php echo $kegiatan['id']; ?>">
                        <div class="mb-3">
                            <label for="nama_kegiatan" class="form-label">Nama Kegiatan</label>
                            <input type="text" class="form-control" id="nama_kegiatan" name="nama_kegiatan" 
                                   value="<?php echo htmlspecialchars($kegiatan['nama_kegiatan']); ?>" required>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="tahun_anggaran" class="form-label">Tahun Anggaran</label>
                                    <input type="number" class="form-control" id="tahun_anggaran" name="tahun_anggaran" 
                                           min="<?php echo date('Y')-5; ?>" max="<?php echo date('Y')+5; ?>" 
                                           value="<?php echo $kegiatan['tahun_anggaran']; ?>" required>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="status" class="form-label">Status</label>
                                    <select class="form-select" id="status" name="status" required>
                                        <option value="draft" <?php echo $kegiatan['status'] === 'draft' ? 'selected' : ''; ?>>Draft</option>
                                        <option value="active" <?php echo $kegiatan['status'] === 'active' ? 'selected' : ''; ?>>Aktif</option>
                                        <option value="closed" <?php echo $kegiatan['status'] === 'closed' ? 'selected' : ''; ?>>Tutup</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="tanggal_buka" class="form-label">Tanggal Buka</label>
                                    <input type="date" class="form-control" id="tanggal_buka" name="tanggal_buka" 
                                           value="<?php echo $kegiatan['tanggal_buka']; ?>" required>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="tanggal_tutup" class="form-label">Tanggal Tutup</label>
                                    <input type="date" class="form-control" id="tanggal_tutup" name="tanggal_tutup" 
                                           value="<?php echo $kegiatan['tanggal_tutup']; ?>" required>
                                </div>
                            </div>
                        </div>
                        
                        <div class="d-flex justify-content-end gap-2">
                            <a href="index.php" class="btn btn-secondary">Batal</a>
                            <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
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