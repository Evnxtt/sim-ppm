<?php
// includes/security.php

/**
 * Security functions for SIM-PPM
 */

function generateCSRFToken() {
    if (session_status() == PHP_SESSION_NONE) {
        session_start();
    }
    
    if (!isset($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    
    return $_SESSION['csrf_token'];
}

function validateCSRFToken($token) {
    if (session_status() == PHP_SESSION_NONE) {
        session_start();
    }
    
    if (!isset($_SESSION['csrf_token']) || $token !== $_SESSION['csrf_token']) {
        return false;
    }
    
    return true;
}

function checkAccessPermission($required_roles = []) {
    if (session_status() == PHP_SESSION_NONE) {
        session_start();
    }
    
    if (!isset($_SESSION['user_id']) || !isset($_SESSION['role'])) {
        return false;
    }
    
    if (!empty($required_roles) && !in_array($_SESSION['role'], $required_roles)) {
        return false;
    }
    
    return true;
}

function sanitizeOutput($data) {
    return htmlspecialchars($data, ENT_QUOTES, 'UTF-8');
}

function validateFileType($file, $allowed_types = ['pdf', 'doc', 'docx', 'jpg', 'jpeg', 'png']) {
    $file_extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    return in_array($file_extension, $allowed_types);
}

function logUserActivity($user_id, $action, $details = '') {
    global $db;
    
    try {
        $pdo = $db->getConnection();
        $stmt = $pdo->prepare("
            INSERT INTO log_aktivitas (user_id, aksi, waktu, ip_address)
            VALUES (?, ?, NOW(), ?)
        ");
        $stmt->execute([
            $user_id,
            $action . ($details ? ' - ' . $details : ''),
            $_SERVER['REMOTE_ADDR']
        ]);
    } catch (PDOException $e) {
        error_log("Log Aktivitas Error: " . $e->getMessage());
    }
}
?>