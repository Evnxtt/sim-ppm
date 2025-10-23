<?php
function audit_log(PDO $pdo, string $action, string $table = null, $id = null, $before = null, $after = null): void
{
    $stmt = $pdo->prepare("INSERT INTO audit_log (user_id, action, target_table, target_id, before_data, after_data, ip_addr, ua)
    VALUES (?,?,?,?,?,?,?,?)");
    $stmt->execute([
        $_SESSION['user']['id'] ?? null,
        $action,
        $table,
        $id,
        $before ? json_encode($before, JSON_UNESCAPED_UNICODE) : null,
        $after  ? json_encode($after, JSON_UNESCAPED_UNICODE)  : null,
        $_SERVER['REMOTE_ADDR'] ?? null,
        substr($_SERVER['HTTP_USER_AGENT'] ?? '', 0, 255)
    ]);
}
