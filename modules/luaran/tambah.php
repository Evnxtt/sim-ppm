<?php
// modules/luaran/tambah.php
require_once '../../includes/config.php';
require_once '../../includes/database.php';
require_once '../../includes/functions.php';

// Check authentication and role
checkAuth();
checkRole(['dosen']);

// Get user's proposals
try {
    $pdo = $db->getConnection();
    
    $proposals = $pdo->prepare("
        SELECT p.id, p.kode_proposal, p.judul_proposal
        FROM proposal p
        WHERE p.dosen_ketua_id = ?
        AND p.status IN ('didanai', 'selesai')
        ORDER BY p.created_at DESC
    ")->execute([$_SESSION['user_id']]);
    $proposals = $pdo->fetchAll();
    
    // Get available output types
    $output_types = $pdo->query("
        SELECT id, nama_luaran, deskripsi
        FROM jenis_luaran
        WHERE is_active = 1
        ORDER BY nama_luaran
    ")->fetchAll();

} catch (PDOException $e) {
    error_log("Get Luaran Data Error: " . $e->getMessage());
    $proposals = [];
    $output_types = [];
}

// Process form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $proposal_id = $_POST['proposal_id'];
    $jenis_luaran_id = $_POST['jenis_luaran_id'];
    $deskripsi_luaran = $_POST['deskripsi_luaran'];
    
    // File upload handling
    $bukti_luaran = null;
    if (isset($_FILES['bukti_luaran']) && $_FILES['bukti_luaran']['error'] === UPLOAD_ERR_OK) {
        try {
            $bukti_luaran = uploadFile($_FILES['bukti_luaran']);
        } catch (Exception $e) {
            $_SESSION['error'] = $e->getMessage();
            header('Location: tambah.php');
            exit;
        }
    }

    try {
        $pdo = $db->getConnection();
        
        // Verify the proposal belongs to the user
        $stmt = $pdo->prepare("
            SELECT id
            FROM proposal
            WHERE id = ? AND dosen_ketua_id = ?
        ");
        $stmt->execute([$proposal_id, $_SESSION['user_id']]);
        $proposal = $stmt->fetch();
        
        if (!$proposal) {
            $_SESSION['error'] = "Proposal tidak ditemukan atau tidak berhak";
            header('Location: tambah.php');
            exit;
        }
        
        // Insert output
        $stmt = $pdo->prepare("
            INSERT INTO luaran_proposal (proposal_id, jenis_luaran_id, deskripsi_luaran, bukti_luaran)
            VALUES (?, ?, ?, ?)
        ");
        
        $result = $stmt->execute([
            $proposal_id,
            $jenis_luaran_id,
            $deskripsi_luaran,
            $bukti_luaran
        ]);
        
        if ($result) {
            $_SESSION['success'] = "Luaran berhasil ditambahkan";
            header('Location: index.php');
            exit;
        } else {
            $_SESSION['error'] = "Gagal menyimpan luaran";
        }
    } catch (PDOException $e) {
        error_log("Add Luaran Error: " . $e->getMessage());
        $_SESSION['error'] = "Terjadi kesalahan sistem";
    }
}

$title = "Tambah Luaran";
include '../../includes/header.php';
?>

<div class="container-fluid p-4">
    <div class="page-header">
        <h1>Tambah Luaran Baru</h1>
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
                    <h6 class="mb-0">Formulir Luaran</h6>
                </div>
                <div class="card-body">
                    <?php if (empty($proposals)): ?>
                        <div class="text-center py-4">
                            <i class="bi bi-inbox fs-1 text-muted"></i>
                            <p class="text-muted mt-2">Anda belum memiliki proposal yang dapat ditambahkan luarannya</p>
                            <a href="../proposal/" class="btn btn-primary">Lihat Proposal</a>
                        </div>
                    <?php else: ?>
                        <form method="POST" action="tambah.php" enctype="multipart/form-data">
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
                                <label for="jenis_luaran_id" class="form-label">Jenis Luaran</label>
                                <select class="form-select" id="jenis_luaran_id" name="jenis_luaran_id" required>
                                    <option value="">Pilih Jenis Luaran</option>
                                    <?php foreach ($output_types as $type): ?>
                                        <option value="<?php echo $type['id']; ?>">
                                            <?php echo htmlspecialchars($type['nama_luaran']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            
                            <div class="mb-3">
                                <label for="deskripsi_luaran" class="form-label">Deskripsi Luaran</label>
                                <textarea class="form-control" id="deskripsi_luaran" name="deskripsi_luaran" rows="3" required></textarea>
                            </div>
                            
                            <div class="mb-3">
                                <label for="bukti_luaran" class="form-label">Bukti Luaran (Opsional)</label>
                                <input type="file" class="form-control" id="bukti_luaran" name="bukti_luaran" accept=".pdf,.doc,.docx,.jpg,.jpeg,.png">
                                <div class="form-text">Format: PDF, DOC, DOCX, JPG, PNG. Maks 10MB</div>
                            </div>
                            
                            <div class="d-flex justify-content-end gap-2">
                                <a href="index.php" class="btn btn-secondary">Batal</a>
                                <button type="submit" class="btn btn-primary">Simpan Luaran</button>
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