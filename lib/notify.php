<?php
function notify_user(PDO $pdo, int $user_id, string $title, string $message, string $link = null): void
{
    // Determine notification type based on context, defaulting to 'system'
    $jenis = 'system'; // could be expanded to detect type based on other parameters
    $stmt = $pdo->prepare("INSERT INTO notifikasi (user_id,jenis,judul,pesan,read_at) VALUES (?,?,?,?,NULL)");
    $stmt->execute([$user_id, $jenis, $title, $message]);
}
function queue_email(PDO $pdo, string $to, string $subject, string $body): void
{
    // Check if email_outbox table exists before attempting to insert
    try {
        $stmt = $pdo->prepare("INSERT INTO email_outbox (to_email, subject, body) VALUES (?,?,?)");
        $stmt->execute([$to, $subject, $body]);
    } catch (PDOException $e) {
        // Log the error or handle gracefully if table doesn't exist
        error_log("Email queue error: " . $e->getMessage());
        // Optionally, you could create the table if it doesn't exist
        // For now, we just log the error and continue
    }
}
