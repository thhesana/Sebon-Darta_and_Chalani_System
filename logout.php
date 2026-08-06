<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Only destroy the DC_SYSTEM namespace — leaves other apps' sessions untouched
unset($_SESSION['DC_SYSTEM']);
unset($_SESSION['user_id']);
unset($_SESSION['user_name']);

// If no other session data remains, destroy the session entirely
if (empty($_SESSION)) {
    session_destroy();
}

header("Location: index.php");
exit();
?>
