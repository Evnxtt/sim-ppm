<?php
// modules/master-data/kriteria.php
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
            $deskripsi = $_POST['deskripsi'];
            $bobot = $_POST['bobot'];
            
            $stmt = $pdo->prepare("INSERT INTO kriteria_penilaian (nama_kriteria, deskripsi, bobot, is_active) VALUES (?, ?, ?, TRUE)");
            $result = $stmt->execute([$nama, $deskripsi, $bobot]);
            
            if ($result) {
                $_SESSION['success'] = "Kriteria penilaian berhasil ditambahkan";
            } else {
                $_SESSION['error'] = "Gagal menambahkan kriteria penilaian";
            }
        } elseif ($_POST['action'] === 'update') {
            $id = $_POST['id'];
            $nama = $_POST['nama'];
            $deskripsi = $_POST['deskripsi'];
            $bobot = $_POST['bobot'];
            $is_active = isset($_POST['is_active']) ? 1 : 0;
            
            $stmt = $pdo->prepare("UPDATE kriteria_penilaian SET nama_kriteria = ?, deskripsi = ?, bobot = ?, is_active = ? WHERE id = ?");
            $result = $stmt->execute([$nama, $deskripsi, $bobot, $is_active, $id]);
            
            if ($result) {
                $_SESSION['success'] = "Kriteria penilaian berhasil diperbarui";
            } else {
                $_SESSION['error'] = "Gagal memperbarui kriteria penilaian";
            }
        } elseif ($_POST['action'] === 'delete') {
            $id = $_POST['id'];
            
            $stmt = $pdo->prepare("DELETE FROM kriteria_penilaian WHERE id = ?");
            $result = $stmt->execute([$id]);
            
            if ($result) {
                $_SESSION['success'] = "Kriteria penilaian berhasil dihapus";
            } else {
                $_SESSION['error'] = "Gagal menghapus kriteria penilaian";
            }
        }
        
        header('Location: ' . $_SERVER['PHP_SELF']);
        exit;
    } catch (PDOException $e) {
        error_log("Kriteria CRUD Error: " . $e->getMessage());
        $_SESSION['error'] = "Terjadi kesalahan sistem";
        header('Location: ' . $_SERVER['PHP_SELF']);
        exit;
    }
}

// Get all criteria
try {
    $pdo = $db->getConnection();
    $kriteria = $pdo->query("SELECT * FROM kriteria_penilaian ORDER BY bobot DESC, nama_kriteria")->fetchAll();
} catch (PDOException $e) {
    error_log("Get Kriteria Error: " . $e->getMessage());
    $kriteria = [];
}

$title = "Master Data - Kriteria Penilaian";
include '../../includes/header.php';
?>

<div class="container-fluid p-4">
    <div class="page-header">
        <h1>Manajemen Kriteria Penilaian</h1>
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
            <h6 class="mb-0">Daftar Kriteria Penilaian</h6>
            <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addKriteriaModal">
                Tambah Kriteria
            </button>
        </div>
        <div class="card-body">
            <?php if (empty($kriteria)): ?>
                <div class="text-center py-4">
                    <i class="bi bi-inbox fs-1 text-muted"></i>
                    <p class="text-muted mt-2">Belum ada kriteria penilaian terdaftar</p>
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>Nama Kriteria</th>
                                <th>Bobot (%)</th>
                                <th>Deskripsi</th>
                                <th>Status</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($kriteria as $k): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($k['nama_kriteria']); ?></td>
                                    <td><?php echo $k['bobot']; ?>%</td>
                                    <td><?php echo htmlspecialchars(substr($k['deskripsi'], 0, 50)) . (strlen($k['deskripsi']) > 50 ? '...' : ''); ?></td>
                                    <td>
                                        <span class="badge <?php echo $k['is_active'] ? 'bg-success' : 'bg-danger'; ?>">
                                            <?php echo $k['is_active'] ? 'Aktif' : 'Tidak Aktif'; ?>
                                        </span>
                                    </td>
                                    <td>
                                        <button type="button" class="btn btn-sm btn-outline-warning" 
                                                data-bs-toggle="modal" data-bs-target="#editKriteriaModal<?php echo $k['id']; ?>">
                                            Edit
                                        </button>
                                        <form method="POST" action="" class="d-inline" 
                                              onsubmit="return confirm('Apakah Anda yakin ingin menghapus kriteria ini?')">
                                            <input type="hidden" name="action" value="delete">
                                            <input type="hidden" name="id" value="<?php echo $k['id']; ?>">
                                            <button type="submit" class="btn btn-sm btn-outline-danger">Hapus</button>
                                        </form>
                                    </td>
                                </tr>
                                
                                <!-- Edit Modal -->
                                <div class="modal fade" id="editKriteriaModal<?php echo $k['id']; ?>" tabindex="-1">
                                    <div class="modal-dialog">
                                        <form method="POST" action="">
                                            <input type="hidden" name="action" value="update">
                                            <input type="hidden" name="id" value="<?php echo $k['id']; ?>">
                                            <div class="modal-content">
                                                <div class="modal-header">
                                                    <h5 class="modal-title">Edit Kriteria Penilaian</h5>
                                                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                                </div>
                                                <div class="modal-body">
                                                    <div class="mb-3">
                                                        <label for="edit_nama<?php echo $k['id']; ?>" class="form-label">Nama Kriteria</label>
                                                        <input type="text" class="form-control" id="edit_nama<?php echo $k['id']; ?>" 
                                                               name="nama" value="<?php echo htmlspecialchars($k['nama_kriteria']); ?>" required>
                                                    </div>
                                                    <div class="mb-3">
                                                        <label for="edit_bobot<?php echo $k['id']; ?>" class="form-label">Bobot (%)</label>
                                                        <input type="number" class="form-control" id="edit_bobot<?php echo $k['id']; ?>" 
                                                               name="bobot" min="1" max="100" value="<?php echo $k['bobot']; ?>" required>
                                                    </div>
                                                    <div class="mb-3">
                                                        <label for="edit_deskripsi<?php echo $k['id']; ?>" class="form-label">Deskripsi</label>
                                                        <textarea class="form-control" id="edit_deskripsi<?php echo $k['id']; ?>" 
                                                                  name="deskripsi" rows="3"><?php echo htmlspecialchars($k['deskripsi']); ?></textarea>
                                                    </div>
                                                    <div class="form-check mb-3">
                                                        <input class="form-check-input" type="checkbox" id="edit_active<?php echo $k['id']; ?>" 
                                                               name="is_active" <?php echo $k['is_active'] ? 'checked' : ''; ?>>
                                                        <label class="form-check-label" for="edit_active<?php echo $k['id']; ?>">
                                                            Aktif
                                                        </label>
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
<div class="modal fade" id="addKriteriaModal" tabindex="-1">
    <div class="modal-dialog">
        <form method="POST" action="">
            <input type="hidden" name="action" value="add">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Tambah Kriteria Penilaian Baru</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="add_nama" class="form-label">Nama Kriteria</label>
                        <input type="text" class="form-control" id="add_nama" name="nama" required>
                    </div>
                    <div class="mb-3">
                        <label for="add_bobot" class="form-label">Bobot (%)</label>
                        <input type="number" class="form-control" id="add_bobot" name="bobot" min="1" max="100" required>
                    </div>
                    <div class="mb-3">
                        <label for="add_deskripsi" class="form-label">Deskripsi</label>
                        <textarea class="form-control" id="add_deskripsi" name="deskripsi" rows="3"></textarea>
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

<?php
include '../../includes/footer.php';
?>