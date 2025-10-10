<?php
// modules/master-data/luaran.php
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
            
            $stmt = $pdo->prepare("INSERT INTO jenis_luaran (nama_luaran, deskripsi, is_active) VALUES (?, ?, TRUE)");
            $result = $stmt->execute([$nama, $deskripsi]);
            
            if ($result) {
                $_SESSION['success'] = "Jenis luaran berhasil ditambahkan";
            } else {
                $_SESSION['error'] = "Gagal menambahkan jenis luaran";
            }
        } elseif ($_POST['action'] === 'update') {
            $id = $_POST['id'];
            $nama = $_POST['nama'];
            $deskripsi = $_POST['deskripsi'];
            $is_active = isset($_POST['is_active']) ? 1 : 0;
            
            $stmt = $pdo->prepare("UPDATE jenis_luaran SET nama_luaran = ?, deskripsi = ?, is_active = ? WHERE id = ?");
            $result = $stmt->execute([$nama, $deskripsi, $is_active, $id]);
            
            if ($result) {
                $_SESSION['success'] = "Jenis luaran berhasil diperbarui";
            } else {
                $_SESSION['error'] = "Gagal memperbarui jenis luaran";
            }
        } elseif ($_POST['action'] === 'delete') {
            $id = $_POST['id'];
            
            $stmt = $pdo->prepare("DELETE FROM jenis_luaran WHERE id = ?");
            $result = $stmt->execute([$id]);
            
            if ($result) {
                $_SESSION['success'] = "Jenis luaran berhasil dihapus";
            } else {
                $_SESSION['error'] = "Gagal menghapus jenis luaran";
            }
        }
        
        header('Location: ' . $_SERVER['PHP_SELF']);
        exit;
    } catch (PDOException $e) {
        error_log("Luaran CRUD Error: " . $e->getMessage());
        $_SESSION['error'] = "Terjadi kesalahan sistem";
        header('Location: ' . $_SERVER['PHP_SELF']);
        exit;
    }
}

// Get all output types
try {
    $pdo = $db->getConnection();
    $luaran = $pdo->query("SELECT * FROM jenis_luaran ORDER BY nama_luaran")->fetchAll();
} catch (PDOException $e) {
    error_log("Get Luaran Error: " . $e->getMessage());
    $luaran = [];
}

$title = "Master Data - Jenis Luaran";
include '../../includes/header.php';
?>

<div class="container-fluid p-4">
    <div class="page-header">
        <h1>Manajemen Jenis Luaran</h1>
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
            <h6 class="mb-0">Daftar Jenis Luaran</h6>
            <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addLuaranModal">
                Tambah Jenis Luaran
            </button>
        </div>
        <div class="card-body">
            <?php if (empty($luaran)): ?>
                <div class="text-center py-4">
                    <i class="bi bi-inbox fs-1 text-muted"></i>
                    <p class="text-muted mt-2">Belum ada jenis luaran terdaftar</p>
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>Nama Luaran</th>
                                <th>Deskripsi</th>
                                <th>Status</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($luaran as $l): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($l['nama_luaran']); ?></td>
                                    <td><?php echo htmlspecialchars(substr($l['deskripsi'], 0, 50)) . (strlen($l['deskripsi']) > 50 ? '...' : ''); ?></td>
                                    <td>
                                        <span class="badge <?php echo $l['is_active'] ? 'bg-success' : 'bg-danger'; ?>">
                                            <?php echo $l['is_active'] ? 'Aktif' : 'Tidak Aktif'; ?>
                                        </span>
                                    </td>
                                    <td>
                                        <button type="button" class="btn btn-sm btn-outline-warning" 
                                                data-bs-toggle="modal" data-bs-target="#editLuaranModal<?php echo $l['id']; ?>">
                                            Edit
                                        </button>
                                        <form method="POST" action="" class="d-inline" 
                                              onsubmit="return confirm('Apakah Anda yakin ingin menghapus jenis luaran ini?')">
                                            <input type="hidden" name="action" value="delete">
                                            <input type="hidden" name="id" value="<?php echo $l['id']; ?>">
                                            <button type="submit" class="btn btn-sm btn-outline-danger">Hapus</button>
                                        </form>
                                    </td>
                                </tr>
                                
                                <!-- Edit Modal -->
                                <div class="modal fade" id="editLuaranModal<?php echo $l['id']; ?>" tabindex="-1">
                                    <div class="modal-dialog">
                                        <form method="POST" action="">
                                            <input type="hidden" name="action" value="update">
                                            <input type="hidden" name="id" value="<?php echo $l['id']; ?>">
                                            <div class="modal-content">
                                                <div class="modal-header">
                                                    <h5 class="modal-title">Edit Jenis Luaran</h5>
                                                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                                </div>
                                                <div class="modal-body">
                                                    <div class="mb-3">
                                                        <label for="edit_nama<?php echo $l['id']; ?>" class="form-label">Nama Luaran</label>
                                                        <input type="text" class="form-control" id="edit_nama<?php echo $l['id']; ?>" 
                                                               name="nama" value="<?php echo htmlspecialchars($l['nama_luaran']); ?>" required>
                                                    </div>
                                                    <div class="mb-3">
                                                        <label for="edit_deskripsi<?php echo $l['id']; ?>" class="form-label">Deskripsi</label>
                                                        <textarea class="form-control" id="edit_deskripsi<?php echo $l['id']; ?>" 
                                                                  name="deskripsi" rows="3"><?php echo htmlspecialchars($l['deskripsi']); ?></textarea>
                                                    </div>
                                                    <div class="form-check mb-3">
                                                        <input class="form-check-input" type="checkbox" id="edit_active<?php echo $l['id']; ?>" 
                                                               name="is_active" <?php echo $l['is_active'] ? 'checked' : ''; ?>>
                                                        <label class="form-check-label" for="edit_active<?php echo $l['id']; ?>">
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
<div class="modal fade" id="addLuaranModal" tabindex="-1">
    <div class="modal-dialog">
        <form method="POST" action="">
            <input type="hidden" name="action" value="add">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Tambah Jenis Luaran Baru</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="add_nama" class="form-label">Nama Luaran</label>
                        <input type="text" class="form-control" id="add_nama" name="nama" required>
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