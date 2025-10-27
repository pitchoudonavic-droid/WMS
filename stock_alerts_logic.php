<?php
// =========================================================
// === STOCK ALERTS LOGIC (REQUIRED BY overview.PHP) ===
// Calculates key WMS metrics, sales data, and fetches stock alerts.
// FIX: Added COALESCE to SQL aggregate functions to guarantee 0 instead of NULL,
//      addressing incorrect zero readings for certain KPIs.
// =========================================================

// Initialize structured metric variable to hold all KPIs, using the keys expected by overview.PHP
$alert_metrics = [
    'total_products' => 0,
    'total_qty_warehouse' => 0,
    'total_stock_value' => 0.0,
    'total_qty_sold' => 0,
    'total_orders_recorded' => 0,
    // Keys matched to overview.PHP
    'alert_list' => 0,   // This holds the total COUNT (integer) of products needing action
];
$low_stock_products = [];
$logic_error_message = null;

// Helper function for currency formatting (FCFA)
if (!function_exists('formatCurrency')) {
    function formatCurrency($amount) {
        // Ensure the amount is treated as a number
        if (!is_numeric($amount)) $amount = 0;
        return number_format($amount, 0, ',', ' ') . ' FCFA';
    }
}

try {
    // --- 1. Comprehensive Inventory and Stock Metrics Query ---
    $sql_metrics = "
        SELECT
            COUNT(product_id) AS total_products,
            COALESCE(SUM(quantity), 0) AS total_qty_warehouse,
            COALESCE(SUM(quantity * unit_price), 0) AS total_stock_value
        FROM products;
    ";
    $metrics_data = $pdo->query($sql_metrics)->fetch(PDO::FETCH_ASSOC);

    if ($metrics_data) {
        $alert_metrics['total_products'] = (int) $metrics_data['total_products'];
        $alert_metrics['total_qty_warehouse'] = (int) $metrics_data['total_qty_warehouse'];
        $alert_metrics['total_stock_value'] = (float) $metrics_data['total_stock_value'];
    }

    // --- 2. Sales Metrics Query ---
    $sql_sales = "
        SELECT
            COALESCE(SUM(oi.quantity), 0) AS total_qty_sold,
            COALESCE(COUNT(DISTINCT o.order_id), 0) AS total_orders_recorded
        FROM orders o
        JOIN order_items oi ON o.order_id = oi.order_id
        WHERE o.status != 'CANCELLED';
    ";
    $sales_data = $pdo->query($sql_sales)->fetch(PDO::FETCH_ASSOC);

    // Because we use aggregate functions without GROUP BY, fetch() will return exactly one row,
    // even if the counts/sums are zero.
    if ($sales_data) {
        $alert_metrics['total_qty_sold'] = (int) $sales_data['total_qty_sold']; // Guaranteed 0 or correct int
        $alert_metrics['total_orders_recorded'] = (int) $sales_data['total_orders_recorded']; // Guaranteed 0 or correct int
    }

    // --- 3. Fetch Products Requiring Action (Low Stock based on reorder_level) ---
    $sql_action_products = "
        SELECT
            product_id,
            sku,
            name,
            location,
            quantity,
            reorder_level,
            low_stock_threshold
        FROM products
        WHERE quantity <= reorder_level AND is_active = 1
        ORDER BY quantity ASC, reorder_level DESC;
    ";
    $stmt_action = $pdo->query($sql_action_products);
    $low_stock_products = $stmt_action->fetchAll(PDO::FETCH_ASSOC);

    // Store the count as an integer
    $alert_metrics['alert_list'] = count($low_stock_products);

} catch (PDOException $e) {
    // If a database error occurs (e.g., table not found, bad column name), we capture it.
    $logic_error_message = "Database Error (Metrics Calculation): Could not retrieve dashboard metrics. " . $e->getMessage();
}
?>
