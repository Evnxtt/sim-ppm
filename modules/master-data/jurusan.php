<?php
// modules/master-data/jurusan.php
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
            $kode = $_POST['kode'];
            $nama = $_POST['nama'];
            
            $stmt = $pdo->prepare("INSERT INTO jurusan (kode_jurusan, nama_jurusan, is_active) VALUES (?, ?, TRUE)");
            $result = $stmt->execute([$kode, $nama]);
            
            if ($result) {
                $_SESSION['success'] = "Jurusan berhasil ditambahkan";
            } else {
                $_SESSION['error'] = "Gagal menambahkan jurusan";
            }
        } elseif ($_POST['action'] === 'update') {
            $id = $_POST['id'];
            $kode = $_POST['kode'];
            $nama = $_POST['nama'];
            $is_active = isset($_POST['is_active']) ? 1 : 0;
            
            $stmt = $pdo->prepare("UPDATE jurusan SET kode_jurusan = ?, nama_jurusan = ?, is_active = ? WHERE id = ?");
            $result = $stmt->execute([$kode, $nama, $is_active, $id]);
            
            if ($result) {
                $_SESSION['success'] = "Jurusan berhasil diperbarui";
            } else {
                $_SESSION['error'] = "Gagal memperbarui jurusan";
            }
        } elseif ($_POST['action'] === 'delete') {
            $id = $_POST['id'];
            
            $stmt = $pdo->prepare("DELETE FROM jurusan WHERE id = ?");
            $result = $stmt->execute([$id]);
            
            if ($result) {
                $_SESSION['success'] = "Jurusan berhasil dihapus";
            } else {
                $_SESSION['error'] = "Gagal menghapus jurusan";
            }
        }
        
        header('Location: ' . $_SERVER['PHP_SELF']);
        exit;
    } catch (PDOException $e) {
        error_log("Jurusan CRUD Error: " . $e->getMessage());
        $_SESSION['error'] = "Terjadi kesalahan sistem";
        header('Location: ' . $_SERVER['PHP_SELF']);
        exit;
    }
}

// Get all departments
try {
    $pdo = $db->getConnection();
    $jurusan = $pdo->query("SELECT * FROM jurusan ORDER BY nama_jurusan")->fetchAll();
} catch (PDOException $e) {
    error_log("Get Jurusan Error: " . $e->getMessage());
    $jurusan = [];
}

$title = "Master Data - Jurusan";
include '../../includes/header.php';
?>

<div class="container-fluid p-4">
    <div class="page-header">
        <h1>Manajemen Jurusan</h1>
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
            <h6 class="mb-0">Daftar Jurusan</h6>
            <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addJurusanModal">
                Tambah Jurusan
            </button>
        </div>
        <div class="card-body">
            <?php if (empty($jurusan)): ?>
                <div class="text-center py-4">
                    <i class="bi bi-inbox fs-1 text-muted"></i>
                    <p class="text-muted mt-2">Belum ada jurusan terdaftar</p>
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>Kode</th>
                                <th>Nama Jurusan</th>
                                <th>Status</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($jurusan as $j): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($j['kode_jurusan']); ?></td>
                                    <td><?php echo htmlspecialchars($j['nama_jurusan']); ?></td>
                                    <td>
                                        <span class="badge <?php echo $j['is_active'] ? 'bg-success' : 'bg-danger'; ?>">
                                            <?php echo $j['is_active'] ? 'Aktif' : 'Tidak Aktif'; ?>
                                        </span>
                                    </td>
                                    <td>
                                        <button type="button" class="btn btn-sm btn-outline-warning" 
                                                data-bs-toggle="modal" data-bs-target="#editJurusanModal<?php echo $j['id']; ?>">
                                            Edit
                                        </button>
                                        <form method="POST" action="" class="d-inline" 
                                              onsubmit="return confirm('Apakah Anda yakin ingin menghapus jurusan ini?')">
                                            <input type="hidden" name="action" value="delete">
                                            <input type="hidden" name="id" value="<?php echo $j['id']; ?>">
                                            <button type="submit" class="btn btn-sm btn-outline-danger">Hapus</button>
                                        </form>
                                    </td>
                                </tr>
                                
                                <!-- Edit Modal -->
                                <div class="modal fade" id="editJurusanModal<?php echo $j['id']; ?>" tabindex="-1">
                                    <div class="modal-dialog">
                                        <form method="POST" action="">
                                            <input type="hidden" name="action" value="update">
                                            <input type="hidden" name="id" value="<?php echo $j['id']; ?>">
                                            <div class="modal-content">
                                                <div class="modal-header">
                                                    <h5 class="modal-title">Edit Jurusan</h5>
                                                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                                </div>
                                                <div class="modal-body">
                                                    <div class="mb-3">
                                                        <label for="edit_kode<?php echo $j['id']; ?>" class="form-label">Kode Jurusan</label>
                                                        <input type="text" class="form-control" id="edit_kode<?php echo $j['id']; ?>" 
                                                               name="kode" value="<?php echo htmlspecialchars($j['kode_jurusan']); ?>" required>
                                                    </div>
                                                    <div class="mb-3">
                                                        <label for="edit_nama<?php echo $j['id']; ?>" class="form-label">Nama Jurusan</label>
                                                        <input type="text" class="form-control" id="edit_nama<?php echo $j['id']; ?>" 
                                                               name="nama" value="<?php echo htmlspecialchars($j['nama_jurusan']); ?>" required>
                                                    </div>
                                                    <div class="form-check mb-3">
                                                        <input class="form-check-input" type="checkbox" id="edit_active<?php echo $j['id']; ?>" 
                                                               name="is_active" <?php echo $j['is_active'] ? 'checked' : ''; ?>>
                                                        <label class="form-check-label" for="edit_active<?php echo $j['id']; ?>">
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
<div class="modal fade" id="addJurusanModal" tabindex="-1">
    <div class="modal-dialog">
        <form method="POST" action="">
            <input type="hidden" name="action" value="add">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Tambah Jurusan Baru</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="add_kode" class="form-label">Kode Jurusan</label>
                        <input type="text" class="form-control" id="add_kode" name="kode" required>
                    </div>
                    <div class="mb-3">
                        <label for="add_nama" class="form-label">Nama Jurusan</label>
                        <input type="text" class="form-control" id="add_nama" name="nama" required>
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