<?php
// modules/proposal/revisi.php
require_once '../../includes/config.php';
require_once '../../includes/database.php';
require_once '../../includes/functions.php';

// Check authentication
checkAuth();

$proposal_id = $_GET['id'] ?? 0;
if (!$proposal_id) {
    header('Location: index.php');
    exit;
}

try {
    $pdo = $db->getConnection();
    
    // Get proposal details
    $stmt = $pdo->prepare("
        SELECT p.*, s.nama_skema, k.nama_kegiatan, u.nama_lengkap as dosen_nama
        FROM proposal p
        JOIN skema_hibah s ON p.skema_hibah_id = s.id
        JOIN kegiatan k ON s.kegiatan_id = k.id
        JOIN users u ON p.dosen_ketua_id = u.id
        WHERE p.id = ?
    ");
    $stmt->execute([$proposal_id]);
    $proposal = $stmt->fetch();
    
    if (!$proposal) {
        header('Location: index.php');
        exit;
    }
    
    // Check if user has permission to revise this proposal
    if ($_SESSION['user_id'] != $proposal['dosen_ketua_id'] && !in_array($_SESSION['role'], ['admin', 'koordinator'])) {
        $_SESSION['error'] = "Anda tidak berhak mengakses halaman ini";
        header('Location: index.php');
        exit;
    }
    
    // Check if proposal is eligible for revision
    if (!in_array($proposal['status'], ['revisi_diperlukan', 'diajukan'])) {
        $_SESSION['error'] = "Proposal tidak dapat direvisi";
        header('Location: detail.php?id=' . $proposal['id']);
        exit;
    }

} catch (PDOException $e) {
    error_log("Revisi Proposal Error: " . $e->getMessage());
    header('Location: index.php');
    exit;
}

// Process form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $judul = $_POST['judul'];
    $abstrak = $_POST['abstrak'];
    $anggaran_diajukan = $_POST['anggaran_diajukan'];
    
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
            header('Location: revisi.php?id=' . $proposal_id);
            exit;
        }
    }

    try {
        // Update proposal with new data (for revision)
        $stmt = $pdo->prepare("
            UPDATE proposal 
            SET judul_proposal = ?, abstrak = ?, anggaran_diajukan = ?, file_proposal = ?, 
                status = 'diajukan', updated_at = NOW()
            WHERE id = ?
        ");
        
        $result = $stmt->execute([
            $judul,
            $abstrak,
            str_replace(['Rp', '.', ' '], ['', '', ''], $anggaran_diajukan), // Clean currency input
            $file_proposal,
            $proposal_id
        ]);
        
        if ($result) {
            $_SESSION['success'] = "Proposal berhasil direvisi dan diajukan kembali";
            header('Location: detail.php?id=' . $proposal_id);
            exit;
        } else {
            $_SESSION['error'] = "Gagal menyimpan revisi";
        }
    } catch (PDOException $e) {
        error_log("Update Proposal Revisi Error: " . $e->getMessage());
        $_SESSION['error'] = "Terjadi kesalahan sistem";
    }
}

$title = "Revisi Proposal - " . $proposal['kode_proposal'];
include '../../includes/header.php';
?>

<div class="container-fluid p-4">
    <div class="page-header">
        <h1>Revisi Proposal</h1>
    </div>

    <?php if (isset($_SESSION['error'])): ?>
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <?php echo $_SESSION['error']; ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
        <?php unset($_SESSION['error']); ?>
    <?php endif; ?>

    <div class="card mb-4">
        <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center">
            <h5 class="mb-0"><?php echo htmlspecialchars($proposal['kode_proposal']); ?></h5>
            <span class="badge bg-light text-dark fs-6"><?php echo getStatusBadge($proposal['status']); ?></span>
        </div>
        <div class="card-body">
            <div class="row">
                <div class="col-md-8">
                    <h5><?php echo htmlspecialchars($proposal['judul_proposal']); ?></h5>
                    <p class="text-muted"><?php echo htmlspecialchars($proposal['dosen_nama']); ?></p>
                    <p><?php echo htmlspecialchars($proposal['nama_kegiatan']); ?> - <?php echo htmlspecialchars($proposal['nama_skema']); ?></p>
                </div>
                <div class="col-md-4">
                    <div class="text-end">
                        <h5 class="text-primary"><?php echo formatRupiah($proposal['anggaran_diajukan']); ?></h5>
                        <p class="text-muted">Dibuat: <?php echo date('d M Y', strtotime($proposal['created_at'])); ?></p>
                        <?php if ($proposal['status'] === 'revisi_diperlukan'): ?>
                            <div class="alert alert-warning mt-2">
                                <small>Proposal ini memerlukan revisi sesuai catatan reviewer</small>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="row justify-content-center">
        <div class="col-lg-8">
            <div class="card">
                <div class="card-header bg-white">
                    <h6 class="mb-0">Formulir Revisi Proposal</h6>
                </div>
                <div class="card-body">
                    <form method="POST" action="revisi.php?id=<?php echo $proposal['id']; ?>" enctype="multipart/form-data">
                        <div class="mb-3">
                            <label for="judul" class="form-label">Judul Proposal</label>
                            <input type="text" class="form-control" id="judul" name="judul" 
                                   value="<?php echo htmlspecialchars($proposal['judul_proposal']); ?>" required>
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
                            <label for="file_proposal" class="form-label">File Proposal Revisi</label>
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
                            <button type="submit" class="btn btn-primary">Ajukan Revisi</button>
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