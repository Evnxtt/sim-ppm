<?php
// modules/monev/buat.php
require_once '../../includes/config.php';
require_once '../../includes/database.php';
require_once '../../includes/functions.php';

// Check authentication
checkAuth();
checkRole(['dosen']);

// Process form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $proposal_id = $_POST['proposal_id'];
    $jenis_laporan = $_POST['jenis_laporan'];
    $deskripsi_kemajuan = $_POST['deskripsi_kemajuan'];
    
    // File upload handling
    $file_laporan = '';
    if (isset($_FILES['file_laporan']) && $_FILES['file_laporan']['error'] === UPLOAD_ERR_OK) {
        try {
            $file_laporan = uploadFile($_FILES['file_laporan']);
        } catch (Exception $e) {
            $_SESSION['error'] = $e->getMessage();
            header('Location: buat.php');
            exit;
        }
    }

    try {
        $pdo = $db->getConnection();
        
        // Verify the proposal belongs to the user
        $stmt = $pdo->prepare("
            SELECT id, judul_proposal
            FROM proposal
            WHERE id = ? AND dosen_ketua_id = ?
        ");
        $stmt->execute([$proposal_id, $_SESSION['user_id']]);
        $proposal = $stmt->fetch();
        
        if (!$proposal) {
            $_SESSION['error'] = "Proposal tidak ditemukan atau tidak berhak";
            header('Location: buat.php');
            exit;
        }
        
        // Check if a similar report already exists
        $check_stmt = $pdo->prepare("
            SELECT COUNT(*) as count
            FROM laporan_monev
            WHERE proposal_id = ? AND jenis_laporan = ?
        ");
        $check_stmt->execute([$proposal_id, $jenis_laporan]);
        $existing = $check_stmt->fetch();
        
        if ($existing['count'] > 0) {
            $_SESSION['error'] = "Laporan jenis ini untuk proposal ini sudah pernah dibuat";
            header('Location: buat.php');
            exit;
        }
        
        // Insert report
        $insert_stmt = $pdo->prepare("
            INSERT INTO laporan_monev (proposal_id, jenis_laporan, deskripsi_kemajuan, file_laporan, status)
            VALUES (?, ?, ?, ?, 'draft')
        ");
        
        $result = $insert_stmt->execute([
            $proposal_id,
            $jenis_laporan,
            $deskripsi_kemajuan,
            $file_laporan
        ]);
        
        if ($result) {
            $_SESSION['success'] = "Laporan monev berhasil dibuat";
            header('Location: index.php');
            exit;
        } else {
            $_SESSION['error'] = "Gagal menyimpan laporan";
        }
    } catch (PDOException $e) {
        error_log("Create Monev Report Error: " . $e->getMessage());
        $_SESSION['error'] = "Terjadi kesalahan sistem";
    }
}

// Get user's funded proposals
try {
    $pdo = $db->getConnection();
    $proposals = $pdo->prepare("
        SELECT p.id, p.kode_proposal, p.judul_proposal, p.status
        FROM proposal p
        WHERE p.dosen_ketua_id = ?
        AND p.status = 'didanai'
        ORDER BY p.created_at DESC
    ")->execute([$_SESSION['user_id']]);
    $proposals = $pdo->fetchAll();
} catch (PDOException $e) {
    error_log("Get Proposals for Monev Error: " . $e->getMessage());
    $proposals = [];
}

$title = "Buat Laporan Monev";
include '../../includes/header.php';
?>

<div class="container-fluid p-4">
    <div class="page-header">
        <h1>Buat Laporan Monev</h1>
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
                    <h6 class="mb-0">Formulir Laporan Monev</h6>
                </div>
                <div class="card-body">
                    <?php if (empty($proposals)): ?>
                        <div class="text-center py-4">
                            <i class="bi bi-inbox fs-1 text-muted"></i>
                            <p class="text-muted mt-2">Anda belum memiliki proposal yang didanai</p>
                            <a href="../proposal/" class="btn btn-primary">Lihat Proposal</a>
                        </div>
                    <?php else: ?>
                        <form method="POST" action="buat.php" enctype="multipart/form-data">
                            <div class="mb-3">
                                <label for="proposal_id" class="form-label">Proposal</label>
                                <select class="form-select" id="proposal_id" name="proposal_id" required>
                                    <option value="">Pilih Proposal</option>
                                    <?php foreach ($proposals as $proposal): ?>
                                        <option value="<?php echo $proposal['id']; ?>">
                                            <?php echo htmlspecialchars($proposal['kode_proposal']); ?> - <?php echo htmlspecialchars($proposal['judul_proposal']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            
                            <div class="mb-3">
                                <label for="jenis_laporan" class="form-label">Jenis Laporan</label>
                                <select class="form-select" id="jenis_laporan" name="jenis_laporan" required>
                                    <option value="">Pilih Jenis Laporan</option>
                                    <option value="progress_70">Laporan Progres 70%</option>
                                    <option value="final_100">Laporan Akhir 100%</option>
                                </select>
                            </div>
                            
                            <div class="mb-3">
                                <label for="deskripsi_kemajuan" class="form-label">Deskripsi Kemajuan</label>
                                <textarea class="form-control" id="deskripsi_kemajuan" name="deskripsi_kemajuan" rows="5" required></textarea>
                            </div>
                            
                            <div class="mb-3">
                                <label for="file_laporan" class="form-label">File Laporan</label>
                                <input type="file" class="form-control" id="file_laporan" name="file_laporan" accept=".pdf,.doc,.docx" required>
                                <div class="form-text">Format: PDF, DOC, DOCX. Maks 10MB</div>
                            </div>
                            
                            <div class="d-flex justify-content-end gap-2">
                                <a href="index.php" class="btn btn-secondary">Batal</a>
                                <button type="submit" class="btn btn-primary">Simpan Draft</button>
                            </div>
                        </form>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<?php
include '../../includes/footer.php';
?>