<?php
// modules/notif/index.php
require_once '../../includes/config.php';
require_once '../../includes/database.php';
require_once '../../includes/functions.php';

// Check authentication
checkAuth();

$user_id = $_SESSION['user_id'];

try {
    $pdo = $db->getConnection();
    
    // Get all notifications for user
    $notifications = $pdo->prepare("
        SELECT * FROM notifikasi
        WHERE user_id = ?
        ORDER BY created_at DESC
    ");
    $notifications->execute([$user_id]);
    $notifications = $notifications->fetchAll();

    // Mark all as read
    $mark_read = $pdo->prepare("UPDATE notifikasi SET status_baca = 'sudah' WHERE user_id = ? AND status_baca = 'belum'");
    $mark_read->execute([$user_id]);

} catch (PDOException $e) {
    error_log("Notifications Error: " . $e->getMessage());
    $notifications = [];
}

$title = "Notifikasi";
include '../../includes/header.php';
?>

<div class="container-fluid p-4">
    <div class="page-header">
        <h1>Daftar Notifikasi</h1>
    </div>

    <div class="card">
        <div class="card-header bg-white d-flex justify-content-between align-items-center">
            <h6 class="mb-0">Notifikasi Saya</h6>
            <a href="javascript:location.reload()" class="btn btn-sm btn-outline-primary">Refresh</a>
        </div>
        <div class="card-body">
            <?php if (empty($notifications)): ?>
                <div class="text-center py-4">
                    <i class="bi bi-bell fs-1 text-muted"></i>
                    <p class="text-muted mt-2">Tidak ada notifikasi</p>
                </div>
            <?php else: ?>
                <div class="list-group list-group-flush">
                    <?php foreach ($notifications as $notif): ?>
                        <div class="list-group-item d-flex justify-content-between align-items-start <?php echo $notif['status_baca'] === 'belum' ? 'bg-light' : ''; ?>">
                            <div class="ms-2 me-auto">
                                <div class="fw-bold"><?php echo htmlspecialchars($notif['pesan']); ?></div>
                                <?php if ($notif['link'] !== '#'): ?>
                                    <a href="<?php echo $notif['link']; ?>" class="small">Lihat detail</a>
                                <?php endif; ?>
                            </div>
                            <div class="d-flex flex-column align-items-end">
                                <small class="text-muted"><?php echo date('d M Y H:i', strtotime($notif['created_at'])); ?></small>
                                <span class="badge <?php echo $notif['status_baca'] === 'belum' ? 'bg-warning' : 'bg-success'; ?> mt-1">
                                    <?php echo $notif['status_baca'] === 'belum' ? 'Baru' : 'Dibaca'; ?>
                                </span>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php
include '../../includes/footer.php';
?>