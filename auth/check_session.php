<?php
// auth/check_session.php
session_start();

// Check if user is logged in
if (!isset($_SESSION['user_id']) || !isset($_SESSION['session_token'])) {
    header('Location: ../index.php');
    exit;
}

// Verify the session token (additional security)
// In a real implementation, you might want to store the token in the database
// and verify it here
?>