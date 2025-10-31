<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../lib/notify.php';

$now = new DateTimeImmutable('now');
$day = $now->format('D');
$hour = (int)$now->format('G');

// ambil user yang jadwal digest-nya sekarang
$q = $pdo->prepare("SELECT user_id FROM user_pref_notify WHERE digest_enabled=1 AND digest_day=? AND digest_hour=?");
$q->execute([$day, $hour]);
$users = $q->fetchAll(PDO::FETCH_COLUMN);

foreach ($users as $uid) {
    // kumpulkan notifikasi belum dibaca 7 hari terakhir
    $rows = $pdo->prepare("SELECT * FROM notifikasi WHERE user_id=? AND created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY) ORDER BY id DESC");
    $rows->execute([$uid]);
    $items = $rows->fetchAll();
    if (!$items) continue;

    $body = "Ringkasan notifikasi 7 hari terakhir:\n\n";
    foreach ($items as $n) {
        $body .= "- " . $n['judul'] . " | " . substr($n['created_at'], 0, 16) . "\n";
    }

    // Check if email_outbox table exists before trying to insert
    try {
        $pdo->prepare("INSERT INTO email_outbox (to_email,subject,body) SELECT email, '[PPM] Digest Mingguan', ? FROM users WHERE id=?")
            ->execute([$body, $uid]);
    } catch (PDOException $e) {
        error_log("Email digest error (email_outbox): " . $e->getMessage());
        // Continue processing without email if table doesn't exist
    }

    $pdo->prepare("INSERT INTO notification_digest (user_id, period_start, period_end, item_count, sent_at) VALUES (?,?,?,?,NOW())")
        ->execute([$uid, date('Y-m-d H:i:s', strtotime('-7 days')), date('Y-m-d H:i:s'), count($items)]);
}
echo "OK\n";
