<?php
// modules/luaran/edit.php
require_once '../../includes/config.php';
require_once '../../includes/database.php';
require_once '../../includes/functions.php';

// Check authentication and role
checkAuth();
checkRole(['dosen']);

$luaran_id = $_GET['id'] ?? 0;
if (!$luaran_id) {
    header('Location: index.php');
    exit;
}

try {
    $pdo = $db->getConnection();
    
    // Get luaran details
    $stmt = $pdo->prepare("
        SELECT lp.*, p.judul_proposal, jl.nama_luaran
        FROM luaran_proposal lp
        JOIN proposal p ON lp.proposal_id = p.id
        JOIN jenis_luaran jl ON lp.jenis_luaran_id = jl.id
        WHERE lp.id = ? AND p.dosen_ketua_id = ?
    ");
    $stmt->execute([$luaran_id, $_SESSION['user_id']]);
    $luaran = $stmt->fetch();
    
    if (!$luaran) {
        header('Location: index.php');
        exit;
    }
    
    // Get user's proposals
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
    error_log("Get Luaran Error: " . $e->getMessage());
    header('Location: index.php');
    exit;
}

// Process form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $proposal_id = $_POST['proposal_id'];
    $jenis_luaran_id = $_POST['jenis_luaran_id'];
    $deskripsi_luaran = $_POST['deskripsi_luaran'];
    
    // File upload handling
    $bukti_luaran = $luaran['bukti_luaran'];
    if (isset($_FILES['bukti_luaran']) && $_FILES['bukti_luaran']['error'] === UPLOAD_ERR_OK) {
        try {
            // Delete old file if exists
            if ($luaran['bukti_luaran'] && file_exists('../../assets/uploads/' . $luaran['bukti_luaran'])) {
                unlink('../../assets/uploads/' . $luaran['bukti_luaran']);
            }
            
            $bukti_luaran = uploadFile($_FILES['bukti_luaran']);
        } catch (Exception $e) {
            $_SESSION['error'] = $e->getMessage();
            header('Location: edit.php?id=' . $luaran_id);
            exit;
        }
    }

    try {
        $pdo = $db->getConnection();
        
        // Verify the proposal belongs to the user
        $stmt = $pdo->prepare("
            SELECT p.id
            FROM proposal p
            JOIN luaran_proposal lp ON lp.proposal_id = p.id
            WHERE lp.id = ? AND p.dosen_ketua_id = ?
        ");
        $stmt->execute([$luaran_id, $_SESSION['user_id']]);
        $proposal = $stmt->fetch();
        
        if (!$proposal) {
            $_SESSION['error'] = "Luaran tidak ditemukan atau tidak berhak";
            header('Location: index.php');
            exit;
        }
        
        // Update output
        $stmt = $pdo->prepare("
            UPDATE luaran_proposal 
            SET proposal_id = ?, jenis_luaran_id = ?, deskripsi_luaran = ?, bukti_luaran = ?
            WHERE id = ?
        ");
        
        $result = $stmt->execute([
            $proposal_id,
            $jenis_luaran_id,
            $deskripsi_luaran,
            $bukti_luaran,
            $luaran_id
        ]);
        
        if ($result) {
            $_SESSION['success'] = "Luaran berhasil diperbarui";
            header('Location: index.php');
            exit;
        } else {
            $_SESSION['error'] = "Gagal memperbarui luaran";
        }
    } catch (PDOException $e) {
        error_log("Update Luaran Error: " . $e->getMessage());
        $_SESSION['error'] = "Terjadi kesalahan sistem";
    }
}

$title = "Edit Luaran - " . $luaran['nama_luaran'];
include '../../includes/header.php';
?>

<div class="container-fluid p-4">
    <div class="page-header">
        <h1>Edit Luaran</h1>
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
                    <h6 class="mb-0">Edit Luaran: <?php echo htmlspecialchars($luaran['nama_luaran']); ?></h6>
                </div>
                <div class="card-body">
                    <form method="POST" action="edit.php?id=<?php echo $luaran['id']; ?>" enctype="multipart/form-data">
                        <div class="mb-3">
                            <label for="proposal_id" class="form-label">Proposal</label>
                            <select class="form-select" id="proposal_id" name="proposal_id" required>
                                <option value="">Pilih Proposal</option>
                                <?php foreach ($proposals as $proposal): ?>
                                    <option value="<?php echo $proposal['id']; ?>" 
                                            <?php echo $luaran['proposal_id'] == $proposal['id'] ? 'selected' : ''; ?>>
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
                                    <option value="<?php echo $type['id']; ?>" 
                                            <?php echo $luaran['jenis_luaran_id'] == $type['id'] ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($type['nama_luaran']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div class="mb-3">
                            <label for="deskripsi_luaran" class="form-label">Deskripsi Luaran</label>
                            <textarea class="form-control" id="deskripsi_luaran" name="deskripsi_luaran" rows="3" required><?php echo htmlspecialchars($luaran['deskripsi_luaran']); ?></textarea>
                        </div>
                        
                        <div class="mb-3">
                            <label for="bukti_luaran" class="form-label">Bukti Luaran (Opsional)</label>
                            <input type="file" class="form-control" id="bukti_luaran" name="bukti_luaran" accept=".pdf,.doc,.docx,.jpg,.jpeg,.png">
                            <div class="form-text">Format: PDF, DOC, DOCX, JPG, PNG. Maks 10MB. Biarkan kosong jika tidak ingin mengganti file.</div>
                            <?php if ($luaran['bukti_luaran']): ?>
                                <div class="mt-2">
                                    <small class="text-muted">File saat ini: 
                                        <a href="../../assets/uploads/<?php echo $luaran['bukti_luaran']; ?>" target="_blank">
                                            <?php echo $luaran['bukti_luaran']; ?>
                                        </a>
                                    </small>
                                </div>
                            <?php endif; ?>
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

<?php
include '../../includes/footer.php';
?>