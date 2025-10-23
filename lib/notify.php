<?php
function notify_user(PDO $pdo, int $user_id, string $title, string $message, string $link = null): void
{
    $stmt = $pdo->prepare("INSERT INTO notification (user_id,title,message,link_url) VALUES (?,?,?,?)");
    $stmt->execute([$user_id, $title, $message, $link]);
}
function queue_email(PDO $pdo, string $to, string $subject, string $body): void
{
    $stmt = $pdo->prepare("INSERT INTO email_outbox (to_email, subject, body) VALUES (?,?,?)");
    $stmt->execute([$to, $subject, $body]);
}
