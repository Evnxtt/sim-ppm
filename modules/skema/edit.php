<?php
// modules/skema/edit.php
require_once '../../includes/config.php';
require_once '../../includes/database.php';
require_once '../../includes/functions.php';

// Check authentication and role
checkAuth();
checkRole(['admin', 'koordinator']);

$skema_id = $_GET['id'] ?? 0;
if (!$skema_id) {
    header('Location: index.php');
    exit;
}

// Get skema details
try {
    $pdo = $db->getConnection();
    $stmt = $pdo->prepare("
        SELECT s.*, k.nama_kegiatan
        FROM skema_hibah s
        JOIN kegiatan k ON s.kegiatan_id = k.id
        WHERE s.id = ?
    ");
    $stmt->execute([$skema_id]);
    $skema = $stmt->fetch();
    
    if (!$skema) {
        header('Location: index.php');
        exit;
    }
    
    // Get all activities
    $activities = $pdo->query("
        SELECT id, nama_kegiatan, tahun_anggaran
        FROM kegiatan
        ORDER BY tahun_anggaran DESC
    ")->fetchAll();
} catch (PDOException $e) {
    error_log("Get Skema Error: " . $e->getMessage());
    header('Location: index.php');
    exit;
}

// Process form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama_skema = $_POST['nama_skema'];
    $kegiatan_id = $_POST['kegiatan_id'];
    $plafon_anggaran = $_POST['plafon_anggaran'];
    $deskripsi = $_POST['deskripsi'];
    $aturan_keanggotaan = $_POST['aturan_keanggotaan'];

    try {
        $pdo = $db->getConnection();
        
        // Update scheme
        $stmt = $pdo->prepare("
            UPDATE skema_hibah 
            SET kegiatan_id = ?, nama_skema = ?, plafon_anggaran = ?, deskripsi = ?, aturan_keanggotaan = ?
            WHERE id = ?
        ");
        
        $result = $stmt->execute([
            $kegiatan_id,
            $nama_skema,
            $plafon_anggaran,
            $deskripsi,
            $aturan_keanggotaan,
            $skema_id
        ]);
        
        if ($result) {
            $_SESSION['success'] = "Skema hibah berhasil diperbarui";
            header('Location: index.php');
            exit;
        } else {
            $_SESSION['error'] = "Gagal memperbarui skema hibah";
        }
    } catch (PDOException $e) {
        error_log("Update Skema Error: " . $e->getMessage());
        $_SESSION['error'] = "Terjadi kesalahan sistem";
    }
}

$title = "Edit Skema Hibah - " . $skema['nama_skema'];
include '../../includes/header.php';
?>

<div class="container-fluid p-4">
    <div class="page-header">
        <h1>Edit Skema Hibah</h1>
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
                    <h6 class="mb-0">Edit Skema: <?php echo htmlspecialchars($skema['nama_skema']); ?></h6>
                </div>
                <div class="card-body">
                    <form method="POST" action="edit.php?id=<?php echo $skema['id']; ?>">
                        <div class="mb-3">
                            <label for="kegiatan_id" class="form-label">Kegiatan</label>
                            <select class="form-select" id="kegiatan_id" name="kegiatan_id" required>
                                <option value="">Pilih Kegiatan</option>
                                <?php foreach ($activities as $activity): ?>
                                    <option value="<?php echo $activity['id']; ?>" 
                                            <?php echo $skema['kegiatan_id'] == $activity['id'] ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($activity['nama_kegiatan']); ?> (<?php echo $activity['tahun_anggaran']; ?>)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div class="mb-3">
                            <label for="nama_skema" class="form-label">Nama Skema</label>
                            <input type="text" class="form-control" id="nama_skema" name="nama_skema" 
                                   value="<?php echo htmlspecialchars($skema['nama_skema']); ?>" required>
                        </div>
                        
                        <div class="mb-3">
                            <label for="plafon_anggaran" class="form-label">Plafon Anggaran</label>
                            <div class="input-group">
                                <span class="input-group-text">Rp</span>
                                <input type="text" class="form-control" id="plafon_anggaran" name="plafon_anggaran" 
                                       value="<?php echo number_format($skema['plafon_anggaran'], 0, '', '.'); ?>" required>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label for="deskripsi" class="form-label">Deskripsi</label>
                            <textarea class="form-control" id="deskripsi" name="deskripsi" rows="3"><?php echo htmlspecialchars($skema['deskripsi']); ?></textarea>
                        </div>
                        
                        <div class="mb-3">
                            <label for="aturan_keanggotaan" class="form-label">Aturan Keanggotaan</label>
                            <textarea class="form-control" id="aturan_keanggotaan" name="aturan_keanggotaan" rows="3"><?php echo htmlspecialchars($skema['aturan_keanggotaan']); ?></textarea>
                            <div class="form-text">Contoh: Maksimal 3 orang tim, ketua tidak boleh pernah mendapatkan hibah sebelumnya</div>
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

<script>
// Format currency input
document.getElementById('plafon_anggaran').addEventListener('input', function(e) {
    let value = e.target.value.replace(/\D/g, '');
    e.target.value = new Intl.NumberFormat('id-ID').format(value);
});
</script>

<?php
include '../../includes/footer.php';
?>