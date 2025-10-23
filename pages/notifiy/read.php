<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/db.php';
require_login();
$id = (int)($_GET['id'] ?? 0);
$stmt = $pdo->prepare("SELECT * FROM notification WHERE id=? AND user_id=?");
$stmt->execute([$id, $_SESSION['user']['id']]);
$n = $stmt->fetch();
if ($n) {
    $pdo->prepare("UPDATE notification SET is_read=1 WHERE id=?")->execute([$id]);
    if ($n['link_url']) {
        header('Location: ' . $n['link_url']);
        exit;
    }
}
header('Location: ' . BASE_URL . '/index.php?page=notif_all');
