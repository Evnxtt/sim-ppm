<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../lib/helpers.php';
require_once __DIR__ . '/../../lib/flash.php';

require_login();

$id = (int)($_GET['id'] ?? 0);
if ($id > 0) {
    // Mark notification as read
    $stmt = $pdo->prepare("UPDATE notifikasi SET read_at=NOW() WHERE id=? AND user_id=?");
    $stmt->execute([$id, $_SESSION['user']['id']]);
}

// Redirect back to where user came from or to notifications page
$referer = $_SERVER['HTTP_REFERER'] ?? '';
$baseUrl = BASE_URL;

// Only allow redirects to the same domain to prevent open redirect vulnerability
if ($referer && strpos($referer, $baseUrl) === 0) {
    $redirect = $referer;
} else {
    $redirect = BASE_URL . '/index.php?page=notif_all';
}

header("Location: $redirect");
exit;