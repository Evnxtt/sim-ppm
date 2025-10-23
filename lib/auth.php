<?php
// lib/auth.php
declare(strict_types=1);

require_once __DIR__ . '/../config/db.php';

function auth_find_user_by_email(PDO $pdo, string $email): ?array
{
    $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ? AND is_active = 1 LIMIT 1");
    $stmt->execute([$email]);
    $user = $stmt->fetch();
    return $user ?: null;
}

function auth_get_user_roles(PDO $pdo, int $userId): array
{
    $sql = "SELECT r.name
            FROM user_role ur
            JOIN roles r ON r.id = ur.role_id
            WHERE ur.user_id = ?";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$userId]);
    $roles = [];
    foreach ($stmt as $row) {
        $roles[] = $row['name'];
    }
    return $roles;
}

function auth_attempt(string $email, string $password): bool
{
    global $pdo; // from db.php
    $user = auth_find_user_by_email($pdo, $email);
    if (!$user) return false;

    // Pada seed demo, password_hash dummy. Untuk prototipe, gunakan password verify jika hash valid.
    // Misal: if (!password_verify($password, $user['password_hash'])) return false;
    // Untuk memudahkan demo: izinkan login jika password == 'admin' (JANGAN di produksi).
    if (!password_verify($password, $user['password_hash'])) {
        // fallback demo
        if ($password !== 'admin') return false;
    }

    $roles = auth_get_user_roles($pdo, (int)$user['id']);
    $_SESSION['user'] = [
        'id'    => (int)$user['id'],
        'email' => $user['email'],
        'name'  => $user['nama_lengkap'],
        'roles' => $roles,
    ];
    return true;
}

function auth_logout(): void
{
    unset($_SESSION['user']);
    session_regenerate_id(true);
}
