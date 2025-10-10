<?php
// modules/master-data/prodi.php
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
            $jurusan_id = $_POST['jurusan_id'];
            
            $stmt = $pdo->prepare("INSERT INTO program_studi (kode_prodi, nama_prodi, jurusan_id, is_active) VALUES (?, ?, ?, TRUE)");
            $result = $stmt->execute([$kode, $nama, $jurusan_id]);
            
            if ($result) {
                $_SESSION['success'] = "Program studi berhasil ditambahkan";
            } else {
                $_SESSION['error'] = "Gagal menambahkan program studi";
            }
        } elseif ($_POST['action'] === 'update') {
            $id = $_POST['id'];
            $kode = $_POST['kode'];
            $nama = $_POST['nama'];
            $jurusan_id = $_POST['jurusan_id'];
            $is_active = isset($_POST['is_active']) ? 1 : 0;
            
            $stmt = $pdo->prepare("UPDATE program_studi SET kode_prodi = ?, nama_prodi = ?, jurusan_id = ?, is_active = ? WHERE id = ?");
            $result = $stmt->execute([$kode, $nama, $jurusan_id, $is_active, $id]);
            
            if ($result) {
                $_SESSION['success'] = "Program studi berhasil diperbarui";
            } else {
                $_SESSION['error'] = "Gagal memperbarui program studi";
            }
        } elseif ($_POST['action'] === 'delete') {
            $id = $_POST['id'];
            
            $stmt = $pdo->prepare("DELETE FROM program_studi WHERE id = ?");
            $result = $stmt->execute([$id]);
            
            if ($result) {
                $_SESSION['success'] = "Program studi berhasil dihapus";
            } else {
                $_SESSION['error'] = "Gagal menghapus program studi";
            }
        }
        
        header('Location: ' . $_SERVER['PHP_SELF']);
        exit;
    } catch (PDOException $e) {
        error_log("Prodi CRUD Error: " . $e->getMessage());
        $_SESSION['error'] = "Terjadi kesalahan sistem";
        header('Location: ' . $_SERVER['PHP_SELF']);
        exit;
    }
}

// Get all programs of study
try {
    $pdo = $db->getConnection();
    $prodi = $pdo->query("
        SELECT p.*, j.nama_jurusan
        FROM program_studi p
        LEFT JOIN jurusan j ON p.jurusan_id = j.id
        ORDER BY j.nama_jurusan, p.nama_prodi
    ")->fetchAll();
    
    // Get all departments for selection
    $jurusan = $pdo->query("SELECT id, nama_jurusan FROM jurusan WHERE is_active = 1 ORDER BY nama_jurusan")->fetchAll();
} catch (PDOException $e) {
    error_log("Get Prodi Error: " . $e->getMessage());
    $prodi = [];
    $jurusan = [];
}

$title = "Master Data - Program Studi";
include '../../includes/header.php';
?>

<div class="container-fluid p-4">
    <div class="page-header">
        <h1>Manajemen Program Studi</h1>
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
            <h6 class="mb-0">Daftar Program Studi</h6>
            <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addProdiModal">
                Tambah Program Studi
            </button>
        </div>
        <div class="card-body">
            <?php if (empty($prodi)): ?>
                <div class="text-center py-4">
                    <i class="bi bi-inbox fs-1 text-muted"></i>
                    <p class="text-muted mt-2">Belum ada program studi terdaftar</p>
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>Kode</th>
                                <th>Nama Program Studi</th>
                                <th>Jurusan</th>
                                <th>Status</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($prodi as $p): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($p['kode_prodi']); ?></td>
                                    <td><?php echo htmlspecialchars($p['nama_prodi']); ?></td>
                                    <td><?php echo htmlspecialchars($p['nama_jurusan'] ?? 'Tidak ada jurusan'); ?></td>
                                    <td>
                                        <span class="badge <?php echo $p['is_active'] ? 'bg-success' : 'bg-danger'; ?>">
                                            <?php echo $p['is_active'] ? 'Aktif' : 'Tidak Aktif'; ?>
                                        </span>
                                    </td>
                                    <td>
                                        <button type="button" class="btn btn-sm btn-outline-warning" 
                                                data-bs-toggle="modal" data-bs-target="#editProdiModal<?php echo $p['id']; ?>">
                                            Edit
                                        </button>
                                        <form method="POST" action="" class="d-inline" 
                                              onsubmit="return confirm('Apakah Anda yakin ingin menghapus program studi ini?')">
                                            <input type="hidden" name="action" value="delete">
                                            <input type="hidden" name="id" value="<?php echo $p['id']; ?>">
                                            <button type="submit" class="btn btn-sm btn-outline-danger">Hapus</button>
                                        </form>
                                    </td>
                                </tr>
                                
                                <!-- Edit Modal -->
                                <div class="modal fade" id="editProdiModal<?php echo $p['id']; ?>" tabindex="-1">
                                    <div class="modal-dialog">
                                        <form method="POST" action="">
                                            <input type="hidden" name="action" value="update">
                                            <input type="hidden" name="id" value="<?php echo $p['id']; ?>">
                                            <div class="modal-content">
                                                <div class="modal-header">
                                                    <h5 class="modal-title">Edit Program Studi</h5>
                                                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                                </div>
                                                <div class="modal-body">
                                                    <div class="mb-3">
                                                        <label for="edit_kode<?php echo $p['id']; ?>" class="form-label">Kode Program Studi</label>
                                                        <input type="text" class="form-control" id="edit_kode<?php echo $p['id']; ?>" 
                                                               name="kode" value="<?php echo htmlspecialchars($p['kode_prodi']); ?>" required>
                                                    </div>
                                                    <div class="mb-3">
                                                        <label for="edit_nama<?php echo $p['id']; ?>" class="form-label">Nama Program Studi</label>
                                                        <input type="text" class="form-control" id="edit_nama<?php echo $p['id']; ?>" 
                                                               name="nama" value="<?php echo htmlspecialchars($p['nama_prodi']); ?>" required>
                                                    </div>
                                                    <div class="mb-3">
                                                        <label for="edit_jurusan<?php echo $p['id']; ?>" class="form-label">Jurusan</label>
                                                        <select class="form-select" id="edit_jurusan<?php echo $p['id']; ?>" name="jurusan_id" required>
                                                            <option value="">Pilih Jurusan</option>
                                                            <?php foreach ($jurusan as $j): ?>
                                                                <option value="<?php echo $j['id']; ?>" 
                                                                        <?php echo $p['jurusan_id'] == $j['id'] ? 'selected' : ''; ?>>
                                                                    <?php echo htmlspecialchars($j['nama_jurusan']); ?>
                                                                </option>
                                                            <?php endforeach; ?>
                                                        </select>
                                                    </div>
                                                    <div class="form-check mb-3">
                                                        <input class="form-check-input" type="checkbox" id="edit_active<?php echo $p['id']; ?>" 
                                                               name="is_active" <?php echo $p['is_active'] ? 'checked' : ''; ?>>
                                                        <label class="form-check-label" for="edit_active<?php echo $p['id']; ?>">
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
<div class="modal fade" id="addProdiModal" tabindex="-1">
    <div class="modal-dialog">
        <form method="POST" action="">
            <input type="hidden" name="action" value="add">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Tambah Program Studi Baru</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="add_kode" class="form-label">Kode Program Studi</label>
                        <input type="text" class="form-control" id="add_kode" name="kode" required>
                    </div>
                    <div class="mb-3">
                        <label for="add_nama" class="form-label">Nama Program Studi</label>
                        <input type="text" class="form-control" id="add_nama" name="nama" required>
                    </div>
                    <div class="mb-3">
                        <label for="add_jurusan" class="form-label">Jurusan</label>
                        <select class="form-select" id="add_jurusan" name="jurusan_id" required>
                            <option value="">Pilih Jurusan</option>
                            <?php foreach ($jurusan as $j): ?>
                                <option value="<?php echo $j['id']; ?>">
                                    <?php echo htmlspecialchars($j['nama_jurusan']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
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