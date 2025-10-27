<?php
session_start();
require_once 'db_config.php';

if (!isset($_SESSION['customer_id'])) {
    die("You must be logged in to view this page.");
}

$customer_id = $_SESSION['customer_id'];

// Fetch all orders for this customer
$sql_orders = "SELECT * FROM orders WHERE customer_id = ? ORDER BY order_date DESC";
$stmt = $conn->prepare($sql_orders);
$stmt->bind_param("i", $customer_id);
$stmt->execute();
$orders = $stmt->get_result();
?>
<!DOCTYPE html>
<html>
<head>
    <title>My Orders</title>
    <style>
        body {font-family: Arial; background:#f4f4f4; margin:0; padding:20px;}
        h2 {text-align:center; color:#333;}
        .order-card {background:white; border:1px solid #ddd; border-radius:8px; padding:15px; margin:20px auto; width:90%; box-shadow:0 2px 5px rgba(0,0,0,0.1);}
        .order-header {display:flex; justify-content:space-between; align-items:center;}
        .status {padding:4px 8px; border-radius:5px; color:white; font-size:13px;}
        .status.Pending {background:#f39c12;}
        .status.Processing {background:#3498db;}
        .status['Ready for Pickup'] {background:#2ecc71;}
        .status.Completed {background:#27ae60;}
        .status.Cancelled {background:#e74c3c;}
        table {width:100%; border-collapse:collapse; margin-top:10px;}
        th, td {border:1px solid #ddd; padding:8px; text-align:center;}
        th {background:#f9f9f9;}
        .cancel-btn {background:#e74c3c; color:white; border:none; padding:6px 10px; border-radius:5px; cursor:pointer;}
        .cancel-btn:disabled {background:#ccc; cursor:not-allowed;}
    </style>
</head>
<body>
    <h2>My Orders</h2>

    <?php if ($orders->num_rows > 0): ?>
        <?php while ($order = $orders->fetch_assoc()): ?>
            <div class="order-card">
                <div class="order-header">
                    <h3>Order #<?php echo $order['order_id']; ?></h3>
                    <span class="status <?php echo str_replace(' ', '_', $order['status']); ?>">
                        <?php echo htmlspecialchars($order['status']); ?>
                    </span>
                </div>
                <p><strong>Date:</strong> <?php echo $order['order_date']; ?></p>
                <p><strong>Total:</strong> ₦<?php echo number_format($order['total_amount'],2); ?></p>

                <?php
                // Get the items for this order
                $sql_items = "SELECT oi.*, p.name 
                              FROM order_items oi 
                              JOIN products p ON oi.product_id = p.product_id 
                              WHERE oi.order_id = ?";
                $item_stmt = $conn->prepare($sql_items);
                $item_stmt->bind_param("i", $order['order_id']);
                $item_stmt->execute();
                $items = $item_stmt->get_result();
                ?>

                <table>
                    <tr><th>Product</th><th>Quantity</th><th>Unit Price</th><th>Subtotal</th></tr>
                    <?php while ($item = $items->fetch_assoc()): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($item['name']); ?></td>
                            <td><?php echo $item['quantity']; ?></td>
                            <td>₦<?php echo number_format($item['unit_price'],2); ?></td>
                            <td>₦<?php echo number_format($item['quantity'] * $item['unit_price'],2); ?></td>
                        </tr>
                    <?php endwhile; ?>
                </table>

                <?php if (in_array($order['status'], ['Pending','Processing'])): ?>
                    <form method="POST" action="cancel_order.php" onsubmit="return confirm('Cancel this order?');">
                        <input type="hidden" name="order_id" value="<?php echo $order['order_id']; ?>">
                        <button type="submit" class="cancel-btn">Cancel Order</button>
                    </form>
                <?php endif; ?>
            </div>
        <?php endwhile; ?>
    <?php else: ?>
        <p style="text-align:center;">You have no orders yet.</p>
    <?php endif; ?>

</body>
</html>
