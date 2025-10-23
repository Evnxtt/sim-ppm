<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/db.php';

$BATCH = (int)($_GET['batch'] ?? 50);
$rows = $pdo->prepare("SELECT * FROM email_outbox WHERE status IN ('queued','failed') ORDER BY id LIMIT ?");
$rows->execute([$BATCH]);
$rows = $rows->fetchAll();

foreach ($rows as $r) {
    try {
        // simulasi kirim (tulis file log)
        if (!is_dir(__DIR__ . '/../runtime')) @mkdir(__DIR__ . '/../runtime', 0775, true);
        $file = __DIR__ . "/../runtime/EMAIL_" . $r['id'] . ".txt";
        @file_put_contents($file, "TO: {$r['to_email']}\nSUBJECT: {$r['subject']}\n\n{$r['body']}");

        $pdo->prepare("UPDATE email_outbox SET status='sent', sent_at=NOW(), error=NULL WHERE id=?")->execute([$r['id']]);
    } catch (Throwable $e) {
        $pdo->prepare("UPDATE email_outbox SET status='failed', error=? WHERE id=?")->execute([substr($e->getMessage(), 0, 240), $r['id']]);
    }
}
echo "Processed: " . count($rows) . "\n";
