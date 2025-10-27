<?php
// inventory_crud_logic.php
// Handles add, update, and delete actions
// Works with either $conn, $con, or $pdo without modifying db_config.php

require_once __DIR__ . '/db_config.php';

// Detect connection variable
$db = null;
if (isset($conn)) {
    $db = $conn;
} elseif (isset($con)) {
    $db = $con;
} elseif (isset($pdo)) {
    $db = $pdo;
}

if (!$db) {
    die("❌ Database connection failed: No valid connection variable found (\$conn, \$con, or \$pdo).");
}

// Enable error reporting (development only)
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Helper to sanitize POST data
function clean($data) {
    return htmlspecialchars(trim($data));
}

// Handle different actions
$action = $_POST['action'] ?? '';

try {
    if ($action === 'add_product') {
        // Collect and validate data
        $sku = clean($_POST['sku'] ?? '');
        $name = clean($_POST['name'] ?? '');
        $description = clean($_POST['description'] ?? '');
        $unit_price = floatval($_POST['unit_price'] ?? 0);
        $quantity = intval($_POST['quantity'] ?? 0);
        $location = clean($_POST['location'] ?? '');
        $reorder_level = intval($_POST['reorder_level'] ?? 0);

        if (empty($name) || empty($sku)) {
            die("Product name and SKU are required.");
        }

        // Insert using the correct connection
        if ($db instanceof mysqli) {
            $stmt = $db->prepare("INSERT INTO products (sku, name, description, unit_price, quantity, location, reorder_level) VALUES (?, ?, ?, ?, ?, ?, ?)");
            $stmt->bind_param("sssdisi", $sku, $name, $description, $unit_price, $quantity, $location, $reorder_level);
            $stmt->execute();
            echo "success";
        } elseif ($db instanceof PDO) {
            $stmt = $db->prepare("INSERT INTO products (sku, name, description, unit_price, quantity, location, reorder_level) VALUES (?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute([$sku, $name, $description, $unit_price, $quantity, $location, $reorder_level]);
            echo "success";
        } else {
            die("Unsupported DB connection type.");
        }

    } elseif ($action === 'update_product') {
        // Update product
        $product_id = intval($_POST['product_id'] ?? 0);
        $sku = clean($_POST['sku'] ?? '');
        $name = clean($_POST['name'] ?? '');
        $description = clean($_POST['description'] ?? '');
        $unit_price = floatval($_POST['unit_price'] ?? 0);
        $quantity = intval($_POST['quantity'] ?? 0);
        $location = clean($_POST['location'] ?? '');
        $reorder_level = intval($_POST['reorder_level'] ?? 0);

        if ($product_id <= 0) die("Invalid product ID.");

        if ($db instanceof mysqli) {
            $stmt = $db->prepare("UPDATE products SET sku=?, name=?, description=?, unit_price=?, quantity=?, location=?, reorder_level=? WHERE product_id=?");
            $stmt->bind_param("sssdisii", $sku, $name, $description, $unit_price, $quantity, $location, $reorder_level, $product_id);
            $stmt->execute();
            echo "success";
        } elseif ($db instanceof PDO) {
            $stmt = $db->prepare("UPDATE products SET sku=?, name=?, description=?, unit_price=?, quantity=?, location=?, reorder_level=? WHERE product_id=?");
            $stmt->execute([$sku, $name, $description, $unit_price, $quantity, $location, $reorder_level, $product_id]);
            echo "success";
        } else {
            die("Unsupported DB connection type.");
        }

    } elseif ($action === 'delete_product') {
        // Delete product
        $product_id = intval($_POST['product_id'] ?? 0);
        if ($product_id <= 0) die("Invalid product ID.");

        if ($db instanceof mysqli) {
            $stmt = $db->prepare("DELETE FROM products WHERE product_id = ?");
            $stmt->bind_param("i", $product_id);
            $stmt->execute();
            echo "success";
        } elseif ($db instanceof PDO) {
            $stmt = $db->prepare("DELETE FROM products WHERE product_id = ?");
            $stmt->execute([$product_id]);
            echo "success";
        } else {
            die("Unsupported DB connection type.");
        }

    } else {
        echo "Invalid action.";
    }

} catch (Exception $e) {
    echo "❌ Error: " . $e->getMessage();
}
