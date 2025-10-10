<?php
// modules/proposal/edit.php
require_once '../../includes/config.php';
require_once '../../includes/database.php';
require_once '../../includes/functions.php';

// Check authentication
checkAuth();
checkRole(['dosen']);

$proposal_id = $_GET['id'] ?? 0;
if (!$proposal_id) {
    header('Location: index.php');
    exit;
}

// Get proposal details
try {
    $pdo = $db->getConnection();
    
    $stmt = $pdo->prepare("
        SELECT p.*, s.nama_skema, s.plafon_anggaran, k.nama_kegiatan
        FROM proposal p
        JOIN skema_hibah s ON p.skema_hibah_id = s.id
        JOIN kegiatan k ON s.kegiatan_id = k.id
        WHERE p.id = ? AND p.dosen_ketua_id = ?
    ");
    $stmt->execute([$proposal_id, $_SESSION['user_id']]);
    $proposal = $stmt->fetch();
    
    if (!$proposal || $proposal['status'] !== 'draft') {
        $_SESSION['error'] = "Proposal tidak ditemukan atau sudah diajukan";
        header('Location: index.php');
        exit;
    }
    
    // Get available grant schemes
    $schemes = $pdo->query("
        SELECT s.*, k.nama_kegiatan
        FROM skema_hibah s
        JOIN kegiatan k ON s.kegiatan_id = k.id
        WHERE k.status = 'active'
    ")->fetchAll();
    
} catch (PDOException $e) {
    error_log("Edit Proposal Error: " . $e->getMessage());
    header('Location: index.php');
    exit;
}

// Process form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $judul = $_POST['judul'];
    $abstrak = $_POST['abstrak'];
    $skema_hibah_id = $_POST['skema_hibah_id'];
    $anggaran_diajukan = str_replace(['Rp', '.', ' '], ['', '', ''], $_POST['anggaran_diajukan']); // Clean currency input
    
    // File upload handling
    $file_proposal = $proposal['file_proposal'];
    if (isset($_FILES['file_proposal']) && $_FILES['file_proposal']['error'] === UPLOAD_ERR_OK) {
        try {
            // Delete old file if exists
            if ($proposal['file_proposal'] && file_exists('../../assets/uploads/' . $proposal['file_proposal'])) {
                unlink('../../assets/uploads/' . $proposal['file_proposal']);
            }
            
            $file_proposal = uploadFile($_FILES['file_proposal']);
        } catch (Exception $e) {
            $_SESSION['error'] = $e->getMessage();
            header('Location: edit.php?id=' . $proposal_id);
            exit;
        }
    }

    try {
        // Update proposal
        $stmt = $pdo->prepare("
            UPDATE proposal 
            SET judul_proposal = ?, abstrak = ?, skema_hibah_id = ?, anggaran_diajukan = ?, file_proposal = ?, updated_at = NOW()
            WHERE id = ? AND dosen_ketua_id = ?
        ");
        
        $result = $stmt->execute([
            $judul,
            $abstrak,
            $skema_hibah_id,
            $anggaran_diajukan,
            $file_proposal,
            $proposal_id,
            $_SESSION['user_id']
        ]);
        
        if ($result) {
            $_SESSION['success'] = "Proposal berhasil diperbarui";
            header('Location: detail.php?id=' . $proposal_id);
            exit;
        } else {
            $_SESSION['error'] = "Gagal menyimpan perubahan";
        }
    } catch (PDOException $e) {
        error_log("Update Proposal Error: " . $e->getMessage());
        $_SESSION['error'] = "Terjadi kesalahan sistem";
    }
}

$title = "Edit Proposal - " . $proposal['kode_proposal'];
include '../../includes/header.php';
?>

<div class="container-fluid p-4">
    <div class="page-header">
        <h1>Edit Proposal</h1>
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
                    <h6 class="mb-0">Edit Proposal: <?php echo htmlspecialchars($proposal['kode_proposal']); ?></h6>
                </div>
                <div class="card-body">
                    <form method="POST" action="edit.php?id=<?php echo $proposal['id']; ?>" enctype="multipart/form-data">
                        <div class="mb-3">
                            <label for="judul" class="form-label">Judul Proposal</label>
                            <input type="text" class="form-control" id="judul" name="judul" 
                                   value="<?php echo htmlspecialchars($proposal['judul_proposal']); ?>" required>
                        </div>
                        
                        <div class="mb-3">
                            <label for="skema_hibah_id" class="form-label">Skema Hibah</label>
                            <select class="form-select" id="skema_hibah_id" name="skema_hibah_id" required>
                                <option value="">Pilih Skema</option>
                                <?php foreach ($schemes as $scheme): ?>
                                    <option value="<?php echo $scheme['id']; ?>" 
                                            <?php echo $proposal['skema_hibah_id'] == $scheme['id'] ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($scheme['nama_skema']); ?> - <?php echo htmlspecialchars($scheme['nama_kegiatan']); ?> (Maks: <?php echo formatRupiah($scheme['plafon_anggaran']); ?>)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div class="mb-3">
                            <label for="anggaran_diajukan" class="form-label">Anggaran Diajukan</label>
                            <div class="input-group">
                                <span class="input-group-text">Rp</span>
                                <input type="text" class="form-control" id="anggaran_diajukan" name="anggaran_diajukan" 
                                       value="<?php echo number_format($proposal['anggaran_diajukan'], 0, '', '.'); ?>" required>
                            </div>
                            <div class="form-text">Maksimal sesuai plafon skema terpilih</div>
                        </div>
                        
                        <div class="mb-3">
                            <label for="abstrak" class="form-label">Abstrak</label>
                            <textarea class="form-control" id="abstrak" name="abstrak" rows="5" required><?php echo htmlspecialchars($proposal['abstrak']); ?></textarea>
                        </div>
                        
                        <div class="mb-3">
                            <label for="file_proposal" class="form-label">File Proposal</label>
                            <input type="file" class="form-control" id="file_proposal" name="file_proposal" accept=".pdf,.doc,.docx">
                            <div class="form-text">Format: PDF, DOC, DOCX. Maks 10MB. Biarkan kosong jika tidak ingin mengganti file.</div>
                            <?php if ($proposal['file_proposal']): ?>
                                <div class="mt-2">
                                    <small class="text-muted">File saat ini: 
                                        <a href="../../assets/uploads/<?php echo $proposal['file_proposal']; ?>" target="_blank">
                                            <?php echo $proposal['file_proposal']; ?>
                                        </a>
                                    </small>
                                </div>
                            <?php endif; ?>
                        </div>
                        
                        <div class="d-flex justify-content-end gap-2">
                            <a href="detail.php?id=<?php echo $proposal['id']; ?>" class="btn btn-secondary">Batal</a>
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
document.getElementById('anggaran_diajukan').addEventListener('input', function(e) {
    let value = e.target.value.replace(/\D/g, '');
    e.target.value = new Intl.NumberFormat('id-ID').format(value);
});
</script>

<?php
include '../../includes/footer.php';
?>