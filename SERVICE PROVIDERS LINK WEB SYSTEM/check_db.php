<?php
require_once 'config.php';
try {
    $stmt = $pdo->query('SHOW TABLES');
    $tables = $stmt->fetchAll(PDO::FETCH_COLUMN);
    echo 'Database tables:' . PHP_EOL;
    foreach ($tables as $table) {
        echo '- ' . $table . PHP_EOL;
    }

    // Check if admin_codes table exists
    if (in_array('admin_codes', $tables)) {
        echo PHP_EOL . 'admin_codes table exists. Contents:' . PHP_EOL;
        $stmt2 = $pdo->query('SELECT * FROM admin_codes');
        $codes = $stmt2->fetchAll(PDO::FETCH_ASSOC);
        foreach ($codes as $code) {
            echo 'Code: ' . $code['code'] . ', Active: ' . $code['active'] . PHP_EOL;
        }
    } else {
        echo PHP_EOL . 'No admin_codes table found.' . PHP_EOL;
    }
} catch (Exception $e) {
    echo 'Error: ' . $e->getMessage() . PHP_EOL;
}
?>