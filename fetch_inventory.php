<?php
// This file is designed to be included by inventory.PHP to fetch product data.
// We assume $pdo is available from the including scope (director_dashboard.PHP).

$products = []; // Initialize to ensure it's always defined
$error_message = ''; // Initialize error message

try {
    // Fetch all products, including inactive ones, so the manager can see them
    $sql_products = 'SELECT 
                        product_id AS id, 
                        sku, 
                        name, 
                        description, 
                        quantity, 
                        unit_price, 
                        location, 
                        reorder_level AS alert_threshold,
                        low_stock_threshold,
                        is_active
                     FROM products 
                     ORDER BY name ASC';
                     
    $stmt_products = $pdo->query($sql_products);
    $products = $stmt_products->fetchAll(PDO::FETCH_ASSOC);

    // Low stock logic (for the alert banner)
    $low_stock_products = array_filter($products, function($p) {
        // Only include active products in the alert list
        if ((int)($p['is_active'] ?? 0) === 0) {
            return false;
        }
        $threshold = isset($p['alert_threshold']) ? (int)$p['alert_threshold'] : 5;
        $quantity = isset($p['quantity']) ? (int)$p['quantity'] : 0;
        // Check if quantity is at or below the reorder level
        return $quantity <= $threshold;
    });

} catch (PDOException $e) {
    error_log("Main Data Fetch Error: " . $e->getMessage());
    $error_message = 'Database Error: Could not load product data.';
}
?>
