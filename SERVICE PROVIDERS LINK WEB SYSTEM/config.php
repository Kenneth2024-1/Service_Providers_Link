<?php
// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Database credentials
$host = 'localhost';
$db   = 'service_provider';
$user = 'root';
$pass = '';
$charset = 'utf8mb4';

// Admin registration code
define('ADMIN_REGISTRATION_CODE', 'ADMIN2026!');

// DSN (Data Source Name)
$dsn = "mysql:host=$host;dbname=$db;charset=$charset";

// PDO options for security and performance
$options = [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES => false,
    PDO::ATTR_PERSISTENT => false, // avoid stale connections
];

// Attempt reconnect wrapper
function getPDO() {
    global $dsn, $user, $pass, $options;
    try {
        return new PDO($dsn, $user, $pass, $options);
    } catch (PDOException $e) {
        // Include error to log and fail gracefully
        error_log("PDO connection failed: " . $e->getMessage());
        throw $e;
    }
}
try {
    $pdo = getPDO();
} catch (PDOException $e) {
    die('Database connection failed. Please try again later.');
}

try {
    // Create PDO instance
    $pdo = new PDO($dsn, $user, $pass, $options);
} catch (PDOException $e) {
    // Log the actual error for developers, but show generic message to users
    error_log("Database Connection Error: " . $e->getMessage());
    die("Database connection failed. Please try again later.");
}

// Base URL for your project
if (!defined('BASE_URL')) {
    // Use encoded path because your folder contains spaces
    define('BASE_URL', '/SERVICE%20PROVIDERS%20LINK%20WEB%20SYSTEM/');
}
?>