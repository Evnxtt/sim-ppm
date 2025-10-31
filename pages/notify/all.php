<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../lib/helpers.php';

require_login();

// Get all notifications for the user
$notifs = $pdo->prepare("SELECT * FROM notifikasi WHERE user_id=? ORDER BY id DESC LIMIT 50");
$notifs->execute([$_SESSION['user']['id']]);
$notifications = $notifs->fetchAll();

require __DIR__ . '/../../partials/header.php';
require __DIR__ . '/../../partials/navbar.php';
?>

<div class="container">
    <h3>Daftar Notifikasi</h3>
    <?php if (empty($notifications)): ?>
        <div class="alert alert-info">Tidak ada notifikasi</div>
    <?php else: ?>
        <div class="list-group">
            <?php foreach ($notifications as $n): ?>
                <div class="list-group-item <?= $n['read_at'] ? '' : 'bg-light' ?>">
                    <div class="d-flex w-100 justify-content-between">
                        <h6 class="mb-1"><?= e($n['judul']) ?></h6>
                        <small><?= e($n['created_at']) ?></small>
                    </div>
                    <p class="mb-1"><?= e($n['pesan']) ?></p>
                    <?php if (!$n['read_at']): ?>
                        <span class="badge bg-primary">Baru</span>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<?php
require __DIR__ . '/../../partials/footer.php';