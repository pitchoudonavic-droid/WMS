<?php
session_start();
require_once 'db_config.php';
header('Content-Type: application/json');

if (!isset($_SESSION['customer_id'])) {
    echo json_encode(["success" => false, "message" => "Not logged in."]);
    exit;
}

$customer_id = $_SESSION['customer_id'];
$product_id  = intval($_POST['product_id'] ?? 0);
$quantity    = intval($_POST['quantity'] ?? 0);

if ($product_id <= 0 || $quantity <= 0) {
    echo json_encode(["success" => false, "message" => "Invalid product or quantity."]);
    exit;
}

// Get product details
$sql = "SELECT * FROM products WHERE product_id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $product_id);
$stmt->execute();
$product = $stmt->get_result()->fetch_assoc();

if (!$product) {
    echo json_encode(["success" => false, "message" => "Product not found."]);
    exit;
}

$available_stock = (int)$product['quantity'];
$unit_price = (float)$product['unit_price'];

// Stock validation
if ($available_stock < 10) {
    echo json_encode(["success" => false, "message" => "This product is out of stock."]);
    exit;
}
if ($available_stock < 50 && $quantity >= 50) {
    echo json_encode(["success" => false, "message" => "Cannot order 50 or more of a limited stock product."]);
    exit;
}
if ($quantity > $available_stock) {
    echo json_encode(["success" => false, "message" => "Quantity exceeds available stock."]);
    exit;
}

// Calculate total
$total_amount = $unit_price * $quantity;

// Start transaction
$conn->begin_transaction();
try {
    // Insert into orders
    $order_sql = "INSERT INTO orders (customer_id, total_amount, status, order_date)
                  VALUES (?, ?, 'Pending', NOW())";
    $order_stmt = $conn->prepare($order_sql);
    $order_stmt->bind_param("id", $customer_id, $total_amount);
    $order_stmt->execute();
    $order_id = $conn->insert_id;

    // Insert into order_items
    $item_sql = "INSERT INTO order_items (order_id, product_id, quantity, unit_price)
                 VALUES (?, ?, ?, ?)";
    $item_stmt = $conn->prepare($item_sql);
    $item_stmt->bind_param("iiid", $order_id, $product_id, $quantity, $unit_price);
    $item_stmt->execute();

    // Update stock
    $new_stock = $available_stock - $quantity;
    $update_sql = "UPDATE products SET quantity = ? WHERE product_id = ?";
    $update_stmt = $conn->prepare($update_sql);
    $update_stmt->bind_param("ii", $new_stock, $product_id);
    $update_stmt->execute();

    $conn->commit();

    echo json_encode(["success" => true, "message" => "Order placed successfully!"]);
} catch (Exception $e) {
    $conn->rollback();
    echo json_encode(["success" => false, "message" => "Failed to place order: " . $e->getMessage()]);
}
?>
