<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../lib/helpers.php';
require_login();

$uid = $_SESSION['user']['id'];
$stmt = $pdo->prepare("SELECT * FROM notification WHERE user_id=? ORDER BY id DESC LIMIT 200");
$stmt->execute([$uid]);
$rows = $stmt->fetchAll();

include __DIR__ . '/../../partials/header.php';
include __DIR__ . '/../../partials/navbar.php';
?>
<div class="card shadow-sm">
    <div class="card-header bg-white d-flex justify-content-between">
        <h6 class="mb-0">Notifikasi</h6>
        <a class="btn btn-sm btn-outline-secondary" href="<?= e(BASE_URL) ?>/index.php?page=notif_all&mark=all">Tandai sudah dibaca</a>
    </div>
    <div class="card-body">
        <ul class="list-group">
            <?php foreach ($rows as $r): ?>
                <li class="list-group-item">
                    <div class="d-flex justify-content-between">
                        <strong><?= e($r['title']) ?></strong>
                        <span class="badge <?= $r['is_read'] ? 'text-bg-light' : 'text-bg-primary' ?>"><?= $r['is_read'] ? 'read' : 'new' ?></span>
                    </div>
                    <div class="small"><?= nl2br(e($r['message'])) ?></div>
                    <?php if ($r['link_url']): ?><a href="<?= e($r['link_url']) ?>" class="small">Buka</a><?php endif; ?>
                </li>
            <?php endforeach;
            if (!$rows): ?>
                <li class="list-group-item text-muted">Tidak ada notifikasi</li>
            <?php endif; ?>
        </ul>
    </div>
</div>
<?php
if (($_GET['mark'] ?? '') === 'all') {
    $pdo->prepare("UPDATE notification SET is_read=1 WHERE user_id=?")->execute([$uid]);
    header('Location: ' . BASE_URL . '/index.php?page=notif_all');
    exit;
}
include __DIR__ . '/../../partials/footer.php';
