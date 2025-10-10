<?php
// modules/proposal/kontrak.php
require_once '../../includes/config.php';
require_once '../../includes/database.php';
require_once '../../includes/functions.php';

// Check authentication and role
checkAuth();
checkRole(['admin', 'koordinator']);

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
    
    // Get current contract info if exists
    $contract = null;
    $contract_stmt = $pdo->prepare("SELECT * FROM kontrak WHERE proposal_id = ?");
    $contract_stmt->execute([$proposal_id]);
    $contract = $contract_stmt->fetch();

} catch (PDOException $e) {
    error_log("Kontrak Proposal Error: " . $e->getMessage());
    header('Location: index.php');
    exit;
}

// Process form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $ttd_ketua = $_POST['ttd_ketua'] ?? null;
    $ttd_koordinator = $_POST['ttd_koordinator'] ?? null;
    $status = $_POST['status'] ?? 'draft';
    
    // File upload handling
    $file_kontrak = null;
    if (isset($_FILES['file_kontrak']) && $_FILES['file_kontrak']['error'] === UPLOAD_ERR_OK) {
        try {
            $file_kontrak = uploadFile($_FILES['file_kontrak']);
        } catch (Exception $e) {
            $_SESSION['error'] = $e->getMessage();
            header('Location: kontrak.php?id=' . $proposal_id);
            exit;
        }
    }

    try {
        if ($contract) {
            // Update existing contract
            $sql = "UPDATE kontrak SET status = ?";
            $params = [$status];
            
            if ($file_kontrak) {
                $sql .= ", file_kontrak = ?";
                $params[] = $file_kontrak;
            }
            
            if ($ttd_ketua) {
                $sql .= ", tanggal_ttd_ketua = ?";
                $params[] = $ttd_ketua;
            }
            
            if ($ttd_koordinator) {
                $sql .= ", tanggal_ttd_koordinator = ?";
                $params[] = $ttd_koordinator;
            }
            
            $sql .= " WHERE proposal_id = ?";
            $params[] = $proposal_id;
            
            $stmt = $pdo->prepare($sql);
            $result = $stmt->execute($params);
        } else {
            // Create new contract
            $stmt = $pdo->prepare("
                INSERT INTO kontrak (proposal_id, file_kontrak, tanggal_ttd_ketua, tanggal_ttd_koordinator, status)
                VALUES (?, ?, ?, ?, ?)
            ");
            
            $result = $stmt->execute([
                $proposal_id,
                $file_kontrak,
                $ttd_ketua,
                $ttd_koordinator,
                $status
            ]);
        }
        
        if ($result) {
            // If status is final, update proposal status to 'didanai'
            if ($status === 'final') {
                $update_proposal = $pdo->prepare("UPDATE proposal SET status = 'didanai' WHERE id = ?");
                $update_proposal->execute([$proposal_id]);
            }
            
            $_SESSION['success'] = "Kontrak berhasil disimpan";
        } else {
            $_SESSION['error'] = "Gagal menyimpan kontrak";
        }
        
        header('Location: kontrak.php?id=' . $proposal_id);
        exit;
    } catch (PDOException $e) {
        error_log("Save Kontrak Error: " . $e->getMessage());
        $_SESSION['error'] = "Terjadi kesalahan sistem";
    }
}

$title = "Kontrak Proposal - " . $proposal['kode_proposal'];
include '../../includes/header.php';
?>

<div class="container-fluid p-4">
    <div class="page-header">
        <h1>Kontrak Proposal</h1>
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

    <!-- Proposal Info -->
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
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="row justify-content-center">
        <div class="col-lg-10">
            <div class="card">
                <div class="card-header bg-white">
                    <h6 class="mb-0">Formulir Kontrak</h6>
                </div>
                <div class="card-body">
                    <form method="POST" action="kontrak.php?id=<?php echo $proposal['id']; ?>" enctype="multipart/form-data">
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="status" class="form-label">Status Kontrak</label>
                                    <select class="form-select" id="status" name="status" required>
                                        <option value="draft" <?php echo (!$contract || $contract['status'] === 'draft') ? 'selected' : ''; ?>>Draft</option>
                                        <option value="final" <?php echo ($contract && $contract['status'] === 'final') ? 'selected' : ''; ?>>Final</option>
                                    </select>
                                    <div class="form-text">Kontrak final akan mengubah status proposal menjadi didanai</div>
                                </div>
                                
                                <div class="mb-3">
                                    <label for="file_kontrak" class="form-label">File Kontrak</label>
                                    <input type="file" class="form-control" id="file_kontrak" name="file_kontrak" accept=".pdf,.doc,.docx">
                                    <div class="form-text">Format: PDF, DOC, DOCX. Maks 10MB.</div>
                                    <?php if ($contract && $contract['file_kontrak']): ?>
                                        <div class="mt-2">
                                            <small class="text-muted">File saat ini: 
                                                <a href="../../assets/uploads/<?php echo $contract['file_kontrak']; ?>" target="_blank">
                                                    <?php echo $contract['file_kontrak']; ?>
                                                </a>
                                            </small>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                            
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="ttd_ketua" class="form-label">Tanggal TTD Ketua</label>
                                    <input type="date" class="form-control" id="ttd_ketua" name="ttd_ketua" 
                                           value="<?php echo $contract ? $contract['tanggal_ttd_ketua'] : ''; ?>">
                                    <div class="form-text">Tanggal tanda tangan oleh ketua proposal</div>
                                </div>
                                
                                <div class="mb-3">
                                    <label for="ttd_koordinator" class="form-label">Tanggal TTD Koordinator</label>
                                    <input type="date" class="form-control" id="ttd_koordinator" name="ttd_koordinator" 
                                           value="<?php echo $contract ? $contract['tanggal_ttd_koordinator'] : ''; ?>">
                                    <div class="form-text">Tanggal tanda tangan oleh koordinator P3M</div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="d-flex justify-content-end gap-2">
                            <a href="../proposal/detail.php?id=<?php echo $proposal['id']; ?>" class="btn btn-secondary">Kembali</a>
                            <button type="submit" class="btn btn-primary">Simpan Kontrak</button>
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