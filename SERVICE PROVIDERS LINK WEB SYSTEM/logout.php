<?php
// logout.php - Place this file in your project root (or same level as config.php)
// It will work correctly no matter which page the logout button was clicked on.

require_once __DIR__ . '/config.php';  // Adjust path if needed (e.g., '../config.php')

// Ensure session is started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Clear all session variables
$_SESSION = [];

// If a session cookie exists, destroy it
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(
        session_name(),
        '',
        time() - 42000,
        $params["path"],
        $params["domain"],
        $params["secure"],
        $params["httponly"]
    );
}

// Finally, destroy the session
session_destroy();

// Redirect to the home page (or login page) using BASE_URL constant
// BASE_URL should be defined in config.php (e.g., '/serveconnect/' or '/')
header("Location: " . BASE_URL);
exit;
?>