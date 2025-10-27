<?php
require_once 'db_config.php';

try {
    $stmt = $pdo->query("SELECT 1"); // Simple query to test the connection
    echo "Database connection is successful!";
} catch (PDOException $e) {
    echo "Database connection failed: " . $e->getMessage();
}
?>