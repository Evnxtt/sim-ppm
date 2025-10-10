<?php
// modules/master-data/rab.php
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
            $kategori = $_POST['kategori'];
            $deskripsi = $_POST['deskripsi'];
            
            $stmt = $pdo->prepare("INSERT INTO komponen_rab (nama_komponen, kategori, deskripsi, is_active) VALUES (?, ?, ?, TRUE)");
            $result = $stmt->execute([$nama, $kategori, $deskripsi]);
            
            if ($result) {
                $_SESSION['success'] = "Komponen RAB berhasil ditambahkan";
            } else {
                $_SESSION['error'] = "Gagal menambahkan komponen RAB";
            }
        } elseif ($_POST['action'] === 'update') {
            $id = $_POST['id'];
            $nama = $_POST['nama'];
            $kategori = $_POST['kategori'];
            $deskripsi = $_POST['deskripsi'];
            $is_active = isset($_POST['is_active']) ? 1 : 0;
            
            $stmt = $pdo->prepare("UPDATE komponen_rab SET nama_komponen = ?, kategori = ?, deskripsi = ?, is_active = ? WHERE id = ?");
            $result = $stmt->execute([$nama, $kategori, $deskripsi, $is_active, $id]);
            
            if ($result) {
                $_SESSION['success'] = "Komponen RAB berhasil diperbarui";
            } else {
                $_SESSION['error'] = "Gagal memperbarui komponen RAB";
            }
        } elseif ($_POST['action'] === 'delete') {
            $id = $_POST['id'];
            
            // Check if there are related RAB items first
            $check_stmt = $pdo->prepare("SELECT COUNT(*) as count FROM rab_proposal WHERE komponen_rab_id = ?");
            $check_stmt->execute([$id]);
            $related = $check_stmt->fetch();
            
            if ($related['count'] > 0) {
                $_SESSION['error'] = "Tidak dapat menghapus komponen yang digunakan dalam proposal";
            } else {
                $stmt = $pdo->prepare("DELETE FROM komponen_rab WHERE id = ?");
                $result = $stmt->execute([$id]);
                
                if ($result) {
                    $_SESSION['success'] = "Komponen RAB berhasil dihapus";
                } else {
                    $_SESSION['error'] = "Gagal menghapus komponen RAB";
                }
            }
        }
        
        header('Location: ' . $_SERVER['PHP_SELF']);
        exit;
    } catch (PDOException $e) {
        error_log("RAB CRUD Error: " . $e->getMessage());
        $_SESSION['error'] = "Terjadi kesalahan sistem";
        header('Location: ' . $_SERVER['PHP_SELF']);
        exit;
    }
}

// Get all RAB components
try {
    $pdo = $db->getConnection();
    $rab = $pdo->query("SELECT * FROM komponen_rab ORDER BY kategori, nama_komponen")->fetchAll();
} catch (PDOException $e) {
    error_log("Get RAB Components Error: " . $e->getMessage());
    $rab = [];
}

$title = "Master Data - Komponen RAB";
include '../../includes/header.php';
?>

<div class="container-fluid p-4">
    <div class="page-header">
        <h1>Manajemen Komponen RAB</h1>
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
            <h6 class="mb-0">Daftar Komponen RAB</h6>
            <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addRabModal">
                Tambah Komponen
            </button>
        </div>
        <div class="card-body">
            <?php if (empty($rab)): ?>
                <div class="text-center py-4">
                    <i class="bi bi-inbox fs-1 text-muted"></i>
                    <p class="text-muted mt-2">Belum ada komponen RAB terdaftar</p>
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>Nama Komponen</th>
                                <th>Kategori</th>
                                <th>Deskripsi</th>
                                <th>Status</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($rab as $r): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($r['nama_komponen']); ?></td>
                                    <td>
                                        <span class="badge bg-<?php echo $r['kategori'] === 'personil' ? 'primary' : 
                                            ($r['kategori'] === 'alat' ? 'success' : 
                                            ($r['kategori'] === 'bahan' ? 'warning' : 
                                            ($r['kategori'] === 'perjalanan' ? 'info' : 'secondary'))); ?>">
                                            <?php echo ucfirst($r['kategori']); ?>
                                        </span>
                                    </td>
                                    <td><?php echo htmlspecialchars(substr($r['deskripsi'], 0, 50)) . (strlen($r['deskripsi']) > 50 ? '...' : ''); ?></td>
                                    <td>
                                        <span class="badge <?php echo $r['is_active'] ? 'bg-success' : 'bg-danger'; ?>">
                                            <?php echo $r['is_active'] ? 'Aktif' : 'Tidak Aktif'; ?>
                                        </span>
                                    </td>
                                    <td>
                                        <button type="button" class="btn btn-sm btn-outline-warning" 
                                                data-bs-toggle="modal" data-bs-target="#editRabModal<?php echo $r['id']; ?>">
                                            Edit
                                        </button>
                                        <form method="POST" action="" class="d-inline" 
                                              onsubmit="return confirm('Apakah Anda yakin ingin menghapus komponen ini?')">
                                            <input type="hidden" name="action" value="delete">
                                            <input type="hidden" name="id" value="<?php echo $r['id']; ?>">
                                            <button type="submit" class="btn btn-sm btn-outline-danger">Hapus</button>
                                        </form>
                                    </td>
                                </tr>
                                
                                <!-- Edit Modal -->
                                <div class="modal fade" id="editRabModal<?php echo $r['id']; ?>" tabindex="-1">
                                    <div class="modal-dialog">
                                        <form method="POST" action="">
                                            <input type="hidden" name="action" value="update">
                                            <input type="hidden" name="id" value="<?php echo $r['id']; ?>">
                                            <div class="modal-content">
                                                <div class="modal-header">
                                                    <h5 class="modal-title">Edit Komponen RAB</h5>
                                                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                                </div>
                                                <div class="modal-body">
                                                    <div class="mb-3">
                                                        <label for="edit_nama<?php echo $r['id']; ?>" class="form-label">Nama Komponen</label>
                                                        <input type="text" class="form-control" id="edit_nama<?php echo $r['id']; ?>" 
                                                               name="nama" value="<?php echo htmlspecialchars($r['nama_komponen']); ?>" required>
                                                    </div>
                                                    <div class="mb-3">
                                                        <label for="edit_kategori<?php echo $r['id']; ?>" class="form-label">Kategori</label>
                                                        <select class="form-select" id="edit_kategori<?php echo $r['id']; ?>" name="kategori" required>
                                                            <option value="personil" <?php echo $r['kategori'] === 'personil' ? 'selected' : ''; ?>>Personil</option>
                                                            <option value="alat" <?php echo $r['kategori'] === 'alat' ? 'selected' : ''; ?>>Alat</option>
                                                            <option value="bahan" <?php echo $r['kategori'] === 'bahan' ? 'selected' : ''; ?>>Bahan</option>
                                                            <option value="perjalanan" <?php echo $r['kategori'] === 'perjalanan' ? 'selected' : ''; ?>>Perjalanan</option>
                                                            <option value="lainnya" <?php echo $r['kategori'] === 'lainnya' ? 'selected' : ''; ?>>Lainnya</option>
                                                        </select>
                                                    </div>
                                                    <div class="mb-3">
                                                        <label for="edit_deskripsi<?php echo $r['id']; ?>" class="form-label">Deskripsi</label>
                                                        <textarea class="form-control" id="edit_deskripsi<?php echo $r['id']; ?>" 
                                                                  name="deskripsi" rows="3"><?php echo htmlspecialchars($r['deskripsi']); ?></textarea>
                                                    </div>
                                                    <div class="form-check mb-3">
                                                        <input class="form-check-input" type="checkbox" id="edit_active<?php echo $r['id']; ?>" 
                                                               name="is_active" <?php echo $r['is_active'] ? 'checked' : ''; ?>>
                                                        <label class="form-check-label" for="edit_active<?php echo $r['id']; ?>">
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
<div class="modal fade" id="addRabModal" tabindex="-1">
    <div class="modal-dialog">
        <form method="POST" action="">
            <input type="hidden" name="action" value="add">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Tambah Komponen RAB Baru</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="add_nama" class="form-label">Nama Komponen</label>
                        <input type="text" class="form-control" id="add_nama" name="nama" required>
                    </div>
                    <div class="mb-3">
                        <label for="add_kategori" class="form-label">Kategori</label>
                        <select class="form-select" id="add_kategori" name="kategori" required>
                            <option value="">Pilih Kategori</option>
                            <option value="personil">Personil</option>
                            <option value="alat">Alat</option>
                            <option value="bahan">Bahan</option>
                            <option value="perjalanan">Perjalanan</option>
                            <option value="lainnya">Lainnya</option>
                        </select>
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