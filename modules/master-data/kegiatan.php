<?php
// modules/master-data/kegiatan.php
require_once '../../includes/config.php';
require_once '../../includes/database.php';
require_once '../../includes/functions.php';

// Check authentication
checkAuth();
checkRole(['admin', 'koordinator']);

// Process form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    try {
        $pdo = $db->getConnection();
        
        if ($_POST['action'] === 'add') {
            $nama = $_POST['nama'];
            $tahun = $_POST['tahun'];
            $buka = $_POST['tanggal_buka'];
            $tutup = $_POST['tanggal_tutup'];
            $status = $_POST['status'];
            
            $stmt = $pdo->prepare("INSERT INTO kegiatan (nama_kegiatan, tahun_anggaran, tanggal_buka, tanggal_tutup, status, created_by) VALUES (?, ?, ?, ?, ?, ?)");
            $result = $stmt->execute([$nama, $tahun, $buka, $tutup, $status, $_SESSION['user_id']]);
            
            if ($result) {
                $_SESSION['success'] = "Kegiatan berhasil ditambahkan";
            } else {
                $_SESSION['error'] = "Gagal menambahkan kegiatan";
            }
        } elseif ($_POST['action'] === 'update') {
            $id = $_POST['id'];
            $nama = $_POST['nama'];
            $tahun = $_POST['tahun'];
            $buka = $_POST['tanggal_buka'];
            $tutup = $_POST['tanggal_tutup'];
            $status = $_POST['status'];
            
            $stmt = $pdo->prepare("UPDATE kegiatan SET nama_kegiatan = ?, tahun_anggaran = ?, tanggal_buka = ?, tanggal_tutup = ?, status = ? WHERE id = ?");
            $result = $stmt->execute([$nama, $tahun, $buka, $tutup, $status, $id]);
            
            if ($result) {
                $_SESSION['success'] = "Kegiatan berhasil diperbarui";
            } else {
                $_SESSION['error'] = "Gagal memperbarui kegiatan";
            }
        } elseif ($_POST['action'] === 'delete') {
            $id = $_POST['id'];
            
            // Check if there are related schemes first
            $check_stmt = $pdo->prepare("SELECT COUNT(*) as count FROM skema_hibah WHERE kegiatan_id = ?");
            $check_stmt->execute([$id]);
            $related = $check_stmt->fetch();
            
            if ($related['count'] > 0) {
                $_SESSION['error'] = "Tidak dapat menghapus kegiatan yang memiliki skema hibah terkait";
            } else {
                $stmt = $pdo->prepare("DELETE FROM kegiatan WHERE id = ?");
                $result = $stmt->execute([$id]);
                
                if ($result) {
                    $_SESSION['success'] = "Kegiatan berhasil dihapus";
                } else {
                    $_SESSION['error'] = "Gagal menghapus kegiatan";
                }
            }
        }
        
        header('Location: ' . $_SERVER['PHP_SELF']);
        exit;
    } catch (PDOException $e) {
        error_log("Kegiatan CRUD Error: " . $e->getMessage());
        $_SESSION['error'] = "Terjadi kesalahan sistem";
        header('Location: ' . $_SERVER['PHP_SELF']);
        exit;
    }
}

// Get all activities
try {
    $pdo = $db->getConnection();
    $kegiatan = $pdo->query("
        SELECT k.*, u.nama_lengkap as created_by_name
        FROM kegiatan k
        JOIN users u ON k.created_by = u.id
        ORDER BY k.tahun_anggaran DESC, k.tanggal_buka DESC
    ")->fetchAll();
} catch (PDOException $e) {
    error_log("Get Kegiatan Error: " . $e->getMessage());
    $kegiatan = [];
}

$title = "Master Data - Kegiatan";
include '../../includes/header.php';
?>

<div class="container-fluid p-4">
    <div class="page-header">
        <h1>Manajemen Kegiatan</h1>
    </div>

    <?php if (isset($_SESSION['error'])): ?>
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <?php echo $_SESSION['error']; ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
        <?php unset($_SESSION['error']); ?>
    <?php endif; ?>

    <?php if (isset($_SESSION['success'])): ?>
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <?php echo $_SESSION['success']; ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
        <?php unset($_SESSION['success']); ?>
    <?php endif; ?>

    <div class="card">
        <div class="card-header bg-white d-flex justify-content-between align-items-center">
            <h6 class="mb-0">Daftar Kegiatan</h6>
            <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addKegiatanModal">
                Tambah Kegiatan
            </button>
        </div>
        <div class="card-body">
            <?php if (empty($kegiatan)): ?>
                <div class="text-center py-4">
                    <i class="bi bi-inbox fs-1 text-muted"></i>
                    <p class="text-muted mt-2">Belum ada kegiatan terdaftar</p>
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>Nama Kegiatan</th>
                                <th>Tahun</th>
                                <th>Tanggal Buka</th>
                                <th>Tanggal Tutup</th>
                                <th>Status</th>
                                <th>Dibuat Oleh</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($kegiatan as $k): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($k['nama_kegiatan']); ?></td>
                                    <td><?php echo $k['tahun_anggaran']; ?></td>
                                    <td><?php echo date('d M Y', strtotime($k['tanggal_buka'])); ?></td>
                                    <td><?php echo date('d M Y', strtotime($k['tanggal_tutup'])); ?></td>
                                    <td>
                                        <span class="badge <?php echo $k['status'] === 'active' ? 'bg-success' : ($k['status'] === 'closed' ? 'bg-secondary' : 'bg-warning'); ?>">
                                            <?php echo ucfirst($k['status']); ?>
                                        </span>
                                    </td>
                                    <td><?php echo htmlspecialchars($k['created_by_name']); ?></td>
                                    <td>
                                        <button type="button" class="btn btn-sm btn-outline-warning" 
                                                data-bs-toggle="modal" data-bs-target="#editKegiatanModal<?php echo $k['id']; ?>">
                                            Edit
                                        </button>
                                        <form method="POST" action="" class="d-inline" 
                                              onsubmit="return confirm('Apakah Anda yakin ingin menghapus kegiatan ini?')">
                                            <input type="hidden" name="action" value="delete">
                                            <input type="hidden" name="id" value="<?php echo $k['id']; ?>">
                                            <button type="submit" class="btn btn-sm btn-outline-danger">Hapus</button>
                                        </form>
                                    </td>
                                </tr>
                                
                                <!-- Edit Modal -->
                                <div class="modal fade" id="editKegiatanModal<?php echo $k['id']; ?>" tabindex="-1">
                                    <div class="modal-dialog">
                                        <form method="POST" action="">
                                            <input type="hidden" name="action" value="update">
                                            <input type="hidden" name="id" value="<?php echo $k['id']; ?>">
                                            <div class="modal-content">
                                                <div class="modal-header">
                                                    <h5 class="modal-title">Edit Kegiatan</h5>
                                                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                                </div>
                                                <div class="modal-body">
                                                    <div class="mb-3">
                                                        <label for="edit_nama<?php echo $k['id']; ?>" class="form-label">Nama Kegiatan</label>
                                                        <input type="text" class="form-control" id="edit_nama<?php echo $k['id']; ?>" 
                                                               name="nama" value="<?php echo htmlspecialchars($k['nama_kegiatan']); ?>" required>
                                                    </div>
                                                    <div class="row">
                                                        <div class="col-md-6">
                                                            <div class="mb-3">
                                                                <label for="edit_tahun<?php echo $k['id']; ?>" class="form-label">Tahun Anggaran</label>
                                                                <input type="number" class="form-control" id="edit_tahun<?php echo $k['id']; ?>" 
                                                                       name="tahun" min="<?php echo date('Y')-5; ?>" max="<?php echo date('Y')+5; ?>" 
                                                                       value="<?php echo $k['tahun_anggaran']; ?>" required>
                                                            </div>
                                                        </div>
                                                        <div class="col-md-6">
                                                            <div class="mb-3">
                                                                <label for="edit_status<?php echo $k['id']; ?>" class="form-label">Status</label>
                                                                <select class="form-select" id="edit_status<?php echo $k['id']; ?>" name="status" required>
                                                                    <option value="draft" <?php echo $k['status'] === 'draft' ? 'selected' : ''; ?>>Draft</option>
                                                                    <option value="active" <?php echo $k['status'] === 'active' ? 'selected' : ''; ?>>Aktif</option>
                                                                    <option value="closed" <?php echo $k['status'] === 'closed' ? 'selected' : ''; ?>>Tutup</option>
                                                                </select>
                                                            </div>
                                                        </div>
                                                    </div>
                                                    <div class="row">
                                                        <div class="col-md-6">
                                                            <div class="mb-3">
                                                                <label for="edit_buka<?php echo $k['id']; ?>" class="form-label">Tanggal Buka</label>
                                                                <input type="date" class="form-control" id="edit_buka<?php echo $k['id']; ?>" 
                                                                       name="tanggal_buka" value="<?php echo $k['tanggal_buka']; ?>" required>
                                                            </div>
                                                        </div>
                                                        <div class="col-md-6">
                                                            <div class="mb-3">
                                                                <label for="edit_tutup<?php echo $k['id']; ?>" class="form-label">Tanggal Tutup</label>
                                                                <input type="date" class="form-control" id="edit_tutup<?php echo $k['id']; ?>" 
                                                                       name="tanggal_tutup" value="<?php echo $k['tanggal_tutup']; ?>" required>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>
                                                <div class="modal-footer">
                                                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                                                    <button type="submit" class="btn btn-primary">Simpan</button>
                                                </div>
                                            </div>
                                        </form>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Add Modal -->
<div class="modal fade" id="addKegiatanModal" tabindex="-1">
    <div class="modal-dialog">
        <form method="POST" action="">
            <input type="hidden" name="action" value="add">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Tambah Kegiatan Baru</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="add_nama" class="form-label">Nama Kegiatan</label>
                        <input type="text" class="form-control" id="add_nama" name="nama" required>
                    </div>
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="add_tahun" class="form-label">Tahun Anggaran</label>
                                <input type="number" class="form-control" id="add_tahun" name="tahun" 
                                       min="<?php echo date('Y')-5; ?>" max="<?php echo date('Y')+5; ?>" 
                                       value="<?php echo date('Y'); ?>" required>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="add_status" class="form-label">Status</label>
                                <select class="form-select" id="add_status" name="status" required>
                                    <option value="draft">Draft</option>
                                    <option value="active" selected>Aktif</option>
                                    <option value="closed">Tutup</option>
                                </select>
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="add_buka" class="form-label">Tanggal Buka</label>
                                <input type="date" class="form-control" id="add_buka" name="tanggal_buka" required>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="add_tutup" class="form-label">Tanggal Tutup</label>
                                <input type="date" class="form-control" id="add_tutup" name="tanggal_tutup" required>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary">Tambah</button>
                </div>
            </div>
        </form>
    </div>
</div>

<script>
// Set default dates
document.addEventListener('DOMContentLoaded', function() {
    const today = new Date().toISOString().split('T')[0];
    document.getElementById('add_buka').value = today;
    
    // Set default close date to 6 months later
    const closeDate = new Date();
    closeDate.setMonth(closeDate.getMonth() + 6);
    document.getElementById('add_tutup').value = closeDate.toISOString().split('T')[0];
});
</script>

<?php
include '../../includes/footer.php';
?>