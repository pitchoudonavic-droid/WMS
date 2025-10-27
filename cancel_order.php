<?php
session_start();
require_once 'db_config.php';

if (!isset($_SESSION['customer_id'])) {
    die("Unauthorized access.");
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['order_id'])) {
    $order_id = intval($_POST['order_id']);
    $customer_id = $_SESSION['customer_id'];

    // Validate that this order belongs to the current customer
    $check_order = $conn->prepare("SELECT status FROM orders WHERE order_id = ? AND customer_id = ?");
    $check_order->bind_param("ii", $order_id, $customer_id);
    $check_order->execute();
    $order = $check_order->get_result()->fetch_assoc();

    if (!$order) {
        die("Order not found or unauthorized access.");
    }

    if (!in_array($order['status'], ['Pending', 'Processing'])) {
        die("You can only cancel orders that are still pending or processing.");
    }

    // Get items to restock
    $sql_items = "SELECT product_id, quantity FROM order_items WHERE order_id = ?";
    $stmt_items = $conn->prepare($sql_items);
    $stmt_items->bind_param("i", $order_id);
    $stmt_items->execute();
    $items = $stmt_items->get_result();

    // Restore each product's stock
    while ($item = $items->fetch_assoc()) {
        $restore = $conn->prepare("UPDATE products SET quantity = quantity + ? WHERE product_id = ?");
        $restore->bind_param("ii", $item['quantity'], $item['product_id']);
        $restore->execute();
    }

    // Update order status to Cancelled
    $update_status = $conn->prepare("UPDATE orders SET status = 'Cancelled' WHERE order_id = ?");
    $update_status->bind_param("i", $order_id);
    $update_status->execute();

    echo "<script>alert('Your order has been cancelled successfully.'); window.location.href='my_orders.PHP';</script>";
    exit;
} else {
    die("Invalid request.");
}
?>
