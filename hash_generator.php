<?php
// ==========================================================
// === PASSWORD HASH GENERATOR (hash_generator.php) ===
// Run this once in your browser to get the secure hashes.
// ==========================================================

$password_mib = '789456123';
$password_ishida = 'ishida_pass'; 

// Function to generate and display the hash
function generate_hash($password) {
    $hash = password_hash($password, PASSWORD_DEFAULT);
    echo "Password: **{$password}**<br>";
    echo "Hash: `<span style='color: green; font-weight: bold;'>{$hash}</span>`\n\n";
    return $hash;
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Hash Generator</title>
</head>
<body>
    <h1>Password Hashes for SQL Insertion</h1>
    <p>Copy the green values below and paste them into your SQL statements.</p>
    <pre>
        <?php 
            echo "--- MIB Manager (mib@gmail.com) ---\n";
            generate_hash($password_mib);
            
            echo "\n--- Ishida Manager (ishida@gmail.com) ---\n";
            generate_hash($password_ishida);
        ?>
    </pre>
</body>
</html>
