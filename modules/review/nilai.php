<?php
// modules/review/nilai.php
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
    
    // Get evaluation criteria
    $criteria = $pdo->query("
        SELECT *
        FROM kriteria_penilaian
        WHERE is_active = 1
        ORDER BY id
    ")->fetchAll();
    
    // Get current user's review for this proposal (if exists)
    $current_review = [];
    if ($_SESSION['role'] === 'reviewer') {
        $review_stmt = $pdo->prepare("
            SELECT ptr.id as penugasan_id, pp.kriteria_penilaian_id, pp.skor, pp.catatan
            FROM penugasan_reviewer ptr
            LEFT JOIN penilaian_proposal pp ON ptr.id = pp.penugasan_reviewer_id
            WHERE ptr.proposal_id = ? AND ptr.reviewer_id = ?
        ");
        $review_stmt->execute([$proposal_id, $_SESSION['user_id']]);
        $current_review = $review_stmt->fetchAll(PDO::FETCH_GROUP|PDO::FETCH_ASSOC);
    }

} catch (PDOException $e) {
    error_log("Review Form Error: " . $e->getMessage());
    header('Location: index.php');
    exit;
}

// Process form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $_SESSION['role'] === 'reviewer') {
    try {
        // Get or create assignment ID
        $assignment_stmt = $pdo->prepare("
            SELECT id 
            FROM penugasan_reviewer 
            WHERE proposal_id = ? AND reviewer_id = ?
        ");
        $assignment_stmt->execute([$proposal_id, $_SESSION['user_id']]);
        $assignment = $assignment_stmt->fetch();
        
        if (!$assignment) {
            $_SESSION['error'] = "Anda tidak ditugaskan untuk menilai proposal ini";
            header('Location: index.php');
            exit;
        }
        
        $assignment_id = $assignment['id'];
        
        // Delete existing ratings for this assignment
        $delete_stmt = $pdo->prepare("DELETE FROM penilaian_proposal WHERE penugasan_reviewer_id = ?");
        $delete_stmt->execute([$assignment_id]);
        
        // Process each criterion
        foreach ($criteria as $criterion) {
            $skor = $_POST['skor_' . $criterion['id']] ?? 0;
            $catatan = $_POST['catatan_' . $criterion['id']] ?? '';
            
            // Validate score (0-100)
            $skor = max(0, min(100, (int)$skor));
            
            // Insert rating
            $insert_stmt = $pdo->prepare("
                INSERT INTO penilaian_proposal (penugasan_reviewer_id, kriteria_penilaian_id, skor, catatan)
                VALUES (?, ?, ?, ?)
            ");
            $insert_stmt->execute([$assignment_id, $criterion['id'], $skor, $catatan]);
        }
        
        $_SESSION['success'] = "Penilaian berhasil disimpan";
        header('Location: detail.php?id=' . $proposal_id);
        exit;
        
    } catch (PDOException $e) {
        error_log("Save Review Error: " . $e->getMessage());
        $_SESSION['error'] = "Terjadi kesalahan saat menyimpan penilaian";
    }
}

$title = "Nilai Proposal - " . $proposal['kode_proposal'];
include '../../includes/header.php';
?>

<div class="container-fluid p-4">
    <div class="page-header">
        <h1>Penilaian Proposal</h1>
    </div>

    <?php if (isset($_SESSION['error'])): ?>
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <?php echo $_SESSION['error']; ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
        <?php unset($_SESSION['error']); ?>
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

    <!-- Evaluation Form -->
    <?php if ($_SESSION['role'] === 'reviewer'): ?>
        <div class="card">
            <div class="card-header bg-white">
                <h6 class="mb-0">Form Penilaian</h6>
            </div>
            <div class="card-body">
                <form method="POST" action="nilai.php?id=<?php echo $proposal['id']; ?>">
                    <div class="table-responsive">
                        <table class="table table-bordered">
                            <thead class="table-light">
                                <tr>
                                    <th>Kriteria Penilaian</th>
                                    <th>Bobot</th>
                                    <th>Deskripsi</th>
                                    <th>Skor (0-100)</th>
                                    <th>Catatan</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($criteria as $criterion): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($criterion['nama_kriteria']); ?></td>
                                        <td><?php echo $criterion['bobot']; ?>%</td>
                                        <td><?php echo htmlspecialchars($criterion['deskripsi']); ?></td>
                                        <td>
                                            <input type="number" 
                                                   class="form-control" 
                                                   name="skor_<?php echo $criterion['id']; ?>" 
                                                   min="0" 
                                                   max="100" 
                                                   value="<?php 
                                                        $current = $current_review[$criterion['id']] ?? [];
                                                        echo !empty($current) ? $current[0]['skor'] : '';
                                                   ?>" 
                                                   required>
                                        </td>
                                        <td>
                                            <textarea class="form-control" 
                                                      name="catatan_<?php echo $criterion['id']; ?>" 
                                                      rows="2"><?php 
                                                        $current = $current_review[$criterion['id']] ?? [];
                                                        echo !empty($current) ? htmlspecialchars($current[0]['catatan']) : '';
                                                   ?></textarea>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <div class="d-flex justify-content-end gap-2 mt-3">
                        <a href="index.php" class="btn btn-secondary">Batal</a>
                        <button type="submit" class="btn btn-primary">Simpan Penilaian</button>
                    </div>
                </form>
            </div>
        </div>
    <?php else: ?>
        <!-- For other roles, show the proposal details and ratings -->
        <div class="card">
            <div class="card-header bg-white">
                <h6 class="mb-0">Ringkasan Penilaian</h6>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-bordered">
                        <thead class="table-light">
                            <tr>
                                <th>Kriteria Penilaian</th>
                                <th>Bobot</th>
                                <th>Deskripsi</th>
                                <th>Skor Rata-rata</th>
                                <th>Jumlah Reviewer</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($criteria as $criterion): ?>
                                <?php
                                // Get average score for this criterion
                                $avg_stmt = $pdo->prepare("
                                    SELECT AVG(pp.skor) as avg_skor, COUNT(pp.skor) as reviewer_count
                                    FROM penilaian_proposal pp
                                    JOIN penugasan_reviewer ptr ON pp.penugasan_reviewer_id = ptr.id
                                    WHERE pp.kriteria_penilaian_id = ? AND ptr.proposal_id = ?
                                ");
                                $avg_stmt->execute([$criterion['id'], $proposal_id]);
                                $avg_data = $avg_stmt->fetch();
                                ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($criterion['nama_kriteria']); ?></td>
                                    <td><?php echo $criterion['bobot']; ?>%</td>
                                    <td><?php echo htmlspecialchars($criterion['deskripsi']); ?></td>
                                    <td><?php echo $avg_data['avg_skor'] ? number_format($avg_data['avg_skor'], 2) : '-'; ?></td>
                                    <td><?php echo $avg_data['reviewer_count']; ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                
                <div class="mt-3">
                    <a href="../proposal/detail.php?id=<?php echo $proposal['id']; ?>" class="btn btn-primary">Lihat Detail Proposal</a>
                </div>
            </div>
        </div>
    <?php endif; ?>
</div>

<?php
include '../../includes/footer.php';
?>