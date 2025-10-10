<?php
// modules/master-data/skema.php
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
            $kegiatan_id = $_POST['kegiatan_id'];
            $nama = $_POST['nama'];
            $plafon = str_replace(['Rp', '.', ' '], '', $_POST['plafon']); // Clean currency input
            $deskripsi = $_POST['deskripsi'];
            $aturan = $_POST['aturan_keanggotaan'];
            
            $stmt = $pdo->prepare("INSERT INTO skema_hibah (kegiatan_id, nama_skema, plafon_anggaran, deskripsi, aturan_keanggotaan) VALUES (?, ?, ?, ?, ?)");
            $result = $stmt->execute([$kegiatan_id, $nama, $plafon, $deskripsi, $aturan]);
            
            if ($result) {
                $_SESSION['success'] = "Skema hibah berhasil ditambahkan";
            } else {
                $_SESSION['error'] = "Gagal menambahkan skema hibah";
            }
        } elseif ($_POST['action'] === 'update') {
            $id = $_POST['id'];
            $kegiatan_id = $_POST['kegiatan_id'];
            $nama = $_POST['nama'];
            $plafon = str_replace(['Rp', '.', ' '], '', $_POST['plafon']); // Clean currency input
            $deskripsi = $_POST['deskripsi'];
            $aturan = $_POST['aturan_keanggotaan'];
            
            $stmt = $pdo->prepare("UPDATE skema_hibah SET kegiatan_id = ?, nama_skema = ?, plafon_anggaran = ?, deskripsi = ?, aturan_keanggotaan = ? WHERE id = ?");
            $result = $stmt->execute([$kegiatan_id, $nama, $plafon, $deskripsi, $aturan, $id]);
            
            if ($result) {
                $_SESSION['success'] = "Skema hibah berhasil diperbarui";
            } else {
                $_SESSION['error'] = "Gagal memperbarui skema hibah";
            }
        } elseif ($_POST['action'] === 'delete') {
            $id = $_POST['id'];
            
            // Check if there are related proposals first
            $check_stmt = $pdo->prepare("SELECT COUNT(*) as count FROM proposal WHERE skema_hibah_id = ?");
            $check_stmt->execute([$id]);
            $related = $check_stmt->fetch();
            
            if ($related['count'] > 0) {
                $_SESSION['error'] = "Tidak dapat menghapus skema yang memiliki proposal terkait";
            } else {
                $stmt = $pdo->prepare("DELETE FROM skema_hibah WHERE id = ?");
                $result = $stmt->execute([$id]);
                
                if ($result) {
                    $_SESSION['success'] = "Skema hibah berhasil dihapus";
                } else {
                    $_SESSION['error'] = "Gagal menghapus skema hibah";
                }
            }
        }
        
        header('Location: ' . $_SERVER['PHP_SELF']);
        exit;
    } catch (PDOException $e) {
        error_log("Skema CRUD Error: " . $e->getMessage());
        $_SESSION['error'] = "Terjadi kesalahan sistem";
        header('Location: ' . $_SERVER['PHP_SELF']);
        exit;
    }
}

// Get all schemes with related activity
try {
    $pdo = $db->getConnection();
    $skema = $pdo->query("
        SELECT s.*, k.nama_kegiatan, k.tahun_anggaran
        FROM skema_hibah s
        JOIN kegiatan k ON s.kegiatan_id = k.id
        ORDER BY k.tahun_anggaran DESC, s.nama_skema
    ")->fetchAll();
    
    // Get all activities for selection
    $kegiatan = $pdo->query("SELECT id, nama_kegiatan, tahun_anggaran FROM kegiatan ORDER BY tahun_anggaran DESC")->fetchAll();
} catch (PDOException $e) {
    error_log("Get Skema Error: " . $e->getMessage());
    $skema = [];
    $kegiatan = [];
}

$title = "Master Data - Skema Hibah";
include '../../includes/header.php';
?>

<div class="container-fluid p-4">
    <div class="page-header">
        <h1>Manajemen Skema Hibah</h1>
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
            <h6 class="mb-0">Daftar Skema Hibah</h6>
            <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addSkemaModal">
                Tambah Skema
            </button>
        </div>
        <div class="card-body">
            <?php if (empty($skema)): ?>
                <div class="text-center py-4">
                    <i class="bi bi-inbox fs-1 text-muted"></i>
                    <p class="text-muted mt-2">Belum ada skema hibah terdaftar</p>
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>Nama Skema</th>
                                <th>Kegiatan</th>
                                <th>Plafon Anggaran</th>
                                <th>Dibuat</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($skema as $s): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($s['nama_skema']); ?></td>
                                    <td><?php echo htmlspecialchars($s['nama_kegiatan']); ?> (<?php echo $s['tahun_anggaran']; ?>)</td>
                                    <td class="currency-format"><?php echo $s['plafon_anggaran']; ?></td>
                                    <td><?php echo date('d M Y', strtotime($s['created_at'])); ?></td>
                                    <td>
                                        <button type="button" class="btn btn-sm btn-outline-warning" 
                                                data-bs-toggle="modal" data-bs-target="#editSkemaModal<?php echo $s['id']; ?>">
                                            Edit
                                        </button>
                                        <form method="POST" action="" class="d-inline" 
                                              onsubmit="return confirm('Apakah Anda yakin ingin menghapus skema ini?')">
                                            <input type="hidden" name="action" value="delete">
                                            <input type="hidden" name="id" value="<?php echo $s['id']; ?>">
                                            <button type="submit" class="btn btn-sm btn-outline-danger">Hapus</button>
                                        </form>
                                    </td>
                                </tr>
                                
                                <!-- Edit Modal -->
                                <div class="modal fade" id="editSkemaModal<?php echo $s['id']; ?>" tabindex="-1">
                                    <div class="modal-dialog modal-lg">
                                        <form method="POST" action="">
                                            <input type="hidden" name="action" value="update">
                                            <input type="hidden" name="id" value="<?php echo $s['id']; ?>">
                                            <div class="modal-content">
                                                <div class="modal-header">
                                                    <h5 class="modal-title">Edit Skema Hibah</h5>
                                                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                                </div>
                                                <div class="modal-body">
                                                    <div class="mb-3">
                                                        <label for="edit_kegiatan<?php echo $s['id']; ?>" class="form-label">Kegiatan</label>
                                                        <select class="form-select" id="edit_kegiatan<?php echo $s['id']; ?>" name="kegiatan_id" required>
                                                            <option value="">Pilih Kegiatan</option>
                                                            <?php foreach ($kegiatan as $k): ?>
                                                                <option value="<?php echo $k['id']; ?>" 
                                                                        <?php echo $s['kegiatan_id'] == $k['id'] ? 'selected' : ''; ?>>
                                                                    <?php echo htmlspecialchars($k['nama_kegiatan']); ?> (<?php echo $k['tahun_anggaran']; ?>)
                                                                </option>
                                                            <?php endforeach; ?>
                                                        </select>
                                                    </div>
                                                    <div class="mb-3">
                                                        <label for="edit_nama<?php echo $s['id']; ?>" class="form-label">Nama Skema</label>
                                                        <input type="text" class="form-control" id="edit_nama<?php echo $s['id']; ?>" 
                                                               name="nama" value="<?php echo htmlspecialchars($s['nama_skema']); ?>" required>
                                                    </div>
                                                    <div class="mb-3">
                                                        <label for="edit_plafon<?php echo $s['id']; ?>" class="form-label">Plafon Anggaran</label>
                                                        <div class="input-group">
                                                            <span class="input-group-text">Rp</span>
                                                            <input type="text" class="form-control currency-input" id="edit_plafon<?php echo $s['id']; ?>" 
                                                                   name="plafon" value="<?php echo number_format($s['plafon_anggaran'], 0, '', '.'); ?>" required>
                                                        </div>
                                                    </div>
                                                    <div class="mb-3">
                                                        <label for="edit_deskripsi<?php echo $s['id']; ?>" class="form-label">Deskripsi</label>
                                                        <textarea class="form-control" id="edit_deskripsi<?php echo $s['id']; ?>" 
                                                                  name="deskripsi" rows="3"><?php echo htmlspecialchars($s['deskripsi']); ?></textarea>
                                                    </div>
                                                    <div class="mb-3">
                                                        <label for="edit_aturan<?php echo $s['id']; ?>" class="form-label">Aturan Keanggotaan</label>
                                                        <textarea class="form-control" id="edit_aturan<?php echo $s['id']; ?>" 
                                                                  name="aturan_keanggotaan" rows="3"><?php echo htmlspecialchars($s['aturan_keanggotaan']); ?></textarea>
                                                        <div class="form-text">Contoh: Maksimal 3 orang tim, ketua tidak boleh pernah mendapatkan hibah sebelumnya</div>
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
<div class="modal fade" id="addSkemaModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <form method="POST" action="">
            <input type="hidden" name="action" value="add">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Tambah Skema Hibah Baru</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="add_kegiatan" class="form-label">Kegiatan</label>
                        <select class="form-select" id="add_kegiatan" name="kegiatan_id" required>
                            <option value="">Pilih Kegiatan</option>
                            <?php foreach ($kegiatan as $k): ?>
                                <option value="<?php echo $k['id']; ?>">
                                    <?php echo htmlspecialchars($k['nama_kegiatan']); ?> (<?php echo $k['tahun_anggaran']; ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label for="add_nama" class="form-label">Nama Skema</label>
                        <input type="text" class="form-control" id="add_nama" name="nama" required>
                    </div>
                    <div class="mb-3">
                        <label for="add_plafon" class="form-label">Plafon Anggaran</label>
                        <div class="input-group">
                            <span class="input-group-text">Rp</span>
                            <input type="text" class="form-control currency-input" id="add_plafon" name="plafon" required>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label for="add_deskripsi" class="form-label">Deskripsi</label>
                        <textarea class="form-control" id="add_deskripsi" name="deskripsi" rows="3"></textarea>
                    </div>
                    <div class="mb-3">
                        <label for="add_aturan" class="form-label">Aturan Keanggotaan</label>
                        <textarea class="form-control" id="add_aturan" name="aturan_keanggotaan" rows="3"></textarea>
                        <div class="form-text">Contoh: Maksimal 3 orang tim, ketua tidak boleh pernah mendapatkan hibah sebelumnya</div>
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
// Format currency input
document.addEventListener('DOMContentLoaded', function() {
    const currencyInputs = document.querySelectorAll('.currency-input');
    currencyInputs.forEach(function(input) {
        input.addEventListener('input', function(e) {
            let value = e.target.value.replace(/\D/g, '');
            e.target.value = new Intl.NumberFormat('id-ID').format(value);
        });
    });
});
</script>

<?php
include '../../includes/footer.php';
?>