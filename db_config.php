<?php
// ==========================================================
// === DATABASE CONFIGURATION (db_config.php) ===
// ==========================================================

// --- 1. Define Database Variables ---
$host = 'localhost';        // Or your database server IP/hostname
$db   = 'wms_db';          // Your database name (e.g., wms_db)
$user = 'root';             // Your database username (e.g., root for XAMPP)
$pass = '';                 // Your database password (e.g., empty for XAMPP)
$charset = 'utf8mb4';       // <-- Ensure this variable is defined

// --- 2. Build Data Source Name (DSN) ---
// This is likely where line 20 is, and where $charset was previously undefined.
$dsn = "mysql:host=$host;dbname=$db;charset=$charset";

// --- 3. PDO Options ---
$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
];

// --- 4. Create PDO Connection ---
try {
     $pdo = new PDO($dsn, $user, $pass, $options);
} catch (\PDOException $e) {
     // Log the error and stop execution gracefully
     error_log("Database Connection Error: " . $e->getMessage());
     // Display a user-friendly error message
     die("<h1>Database Connection Failed</h1><p>Please check your configuration in db_config.php.</p>");
}
// You can now use the $pdo object for database queries.
?>
