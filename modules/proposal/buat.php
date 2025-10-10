<?php
// modules/proposal/buat.php
require_once '../../includes/config.php';
require_once '../../includes/database.php';
require_once '../../includes/functions.php';

// Check authentication
checkAuth();
checkRole(['dosen']);

// Process form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $judul = $_POST['judul'];
    $abstrak = $_POST['abstrak'];
    $skema_hibah_id = $_POST['skema_hibah_id'];
    $anggaran_diajukan = $_POST['anggaran_diajukan'];
    
    // File upload handling
    $file_proposal = '';
    if (isset($_FILES['file_proposal']) && $_FILES['file_proposal']['error'] === UPLOAD_ERR_OK) {
        try {
            $file_proposal = uploadFile($_FILES['file_proposal']);
        } catch (Exception $e) {
            $_SESSION['error'] = $e->getMessage();
            header('Location: buat.php');
            exit;
        }
    }

    try {
        $pdo = $db->getConnection();
        
        // Generate proposal code
        $kode_proposal = generateKodeProposal($skema_hibah_id, $pdo);
        if (!$kode_proposal) {
            $_SESSION['error'] = "Gagal generate kode proposal";
            header('Location: buat.php');
            exit;
        }
        
        // Insert proposal
        $stmt = $pdo->prepare("
            INSERT INTO proposal (kode_proposal, judul_proposal, abstrak, skema_hibah_id, dosen_ketua_id, anggaran_diajukan, file_proposal, status)
            VALUES (?, ?, ?, ?, ?, ?, ?, 'draft')
        ");
        
        $result = $stmt->execute([
            $kode_proposal,
            $judul,
            $abstrak,
            $skema_hibah_id,
            $_SESSION['user_id'],
            str_replace(['Rp', '.', ' '], ['', '', ''], $anggaran_diajukan), // Clean currency input
            $file_proposal
        ]);
        
        if ($result) {
            $_SESSION['success'] = "Proposal berhasil dibuat";
            header('Location: index.php');
            exit;
        } else {
            $_SESSION['error'] = "Gagal menyimpan proposal";
        }
    } catch (PDOException $e) {
        error_log("Create Proposal Error: " . $e->getMessage());
        $_SESSION['error'] = "Terjadi kesalahan sistem";
    }
}

// Get available grant schemes
try {
    $pdo = $db->getConnection();
    $schemes = $pdo->query("
        SELECT s.*, k.nama_kegiatan
        FROM skema_hibah s
        JOIN kegiatan k ON s.kegiatan_id = k.id
        WHERE k.status = 'active'
    ")->fetchAll();
} catch (PDOException $e) {
    error_log("Get Schemes Error: " . $e->getMessage());
    $schemes = [];
}

$title = "Buat Proposal Baru";
include '../../includes/header.php';
?>

<div class="container-fluid p-4">
    <div class="page-header">
        <h1>Buat Proposal Baru</h1>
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
                    <h6 class="mb-0">Formulir Proposal</h6>
                </div>
                <div class="card-body">
                    <form method="POST" action="buat.php" enctype="multipart/form-data">
                        <div class="mb-3">
                            <label for="judul" class="form-label">Judul Proposal</label>
                            <input type="text" class="form-control" id="judul" name="judul" required>
                        </div>
                        
                        <div class="mb-3">
                            <label for="skema_hibah_id" class="form-label">Skema Hibah</label>
                            <select class="form-select" id="skema_hibah_id" name="skema_hibah_id" required>
                                <option value="">Pilih Skema</option>
                                <?php foreach ($schemes as $scheme): ?>
                                    <option value="<?php echo $scheme['id']; ?>">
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
                                       placeholder="0" required>
                            </div>
                            <div class="form-text">Maksimal sesuai plafon skema terpilih</div>
                        </div>
                        
                        <div class="mb-3">
                            <label for="abstrak" class="form-label">Abstrak</label>
                            <textarea class="form-control" id="abstrak" name="abstrak" rows="5" required></textarea>
                        </div>
                        
                        <div class="mb-3">
                            <label for="file_proposal" class="form-label">File Proposal</label>
                            <input type="file" class="form-control" id="file_proposal" name="file_proposal" accept=".pdf,.doc,.docx" required>
                            <div class="form-text">Format: PDF, DOC, DOCX. Maks 10MB</div>
                        </div>
                        
                        <div class="d-flex justify-content-end gap-2">
                            <a href="index.php" class="btn btn-secondary">Batal</a>
                            <button type="submit" class="btn btn-primary">Simpan Draft</button>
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