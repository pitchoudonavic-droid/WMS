<?php
session_start();

// Simple connection — replace with your DB credentials
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "wms_db";

$conn = new mysqli($servername, $username, $password, $dbname);
if ($conn->connect_error) {
    die("❌ Connection failed: " . $conn->connect_error);
}

// Handle status update (AJAX)
if (isset($_POST['update_status'])) {
    $order_id = $_POST['order_id'];
    $status = $_POST['status'];
    $conn->query("UPDATE orders SET status='$status' WHERE order_id=$order_id");
    echo "✅ Status updated successfully!";
    exit;
}

// Get all orders with customer info
$query = "
    SELECT o.order_id, o.order_date, o.status, o.total_amount, u.email
    FROM orders o
    JOIN users u ON o.customer_id = u.user_id
    ORDER BY o.order_date DESC
";
$result = $conn->query($query);
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Manage Orders</title>
<style>
body {
    font-family: Arial, sans-serif;
    background: #f4f6f9;
    margin: 20px;
}
h2 {
    text-align: center;
    color: #2c3e50;
}
table {
    width: 100%;
    border-collapse: collapse;
    background: #fff;
    border-radius: 8px;
    overflow: hidden;
    box-shadow: 0 0 5px rgba(0,0,0,0.1);
}
th, td {
    padding: 10px;
    text-align: center;
    border-bottom: 1px solid #ddd;
}
th {
    background: #1abc9c;
    color: #fff;
}
.status-pending { color: #f39c12; font-weight: bold; }
.status-processing { color: #3498db; font-weight: bold; }
.status-ready { color: #27ae60; font-weight: bold; }
.status-cancelled { color: #e74c3c; font-weight: bold; }

select {
    padding: 5px;
    border-radius: 5px;
}
button {
    padding: 6px 10px;
    background: #1abc9c;
    color: white;
    border: none;
    border-radius: 5px;
    cursor: pointer;
}
button:hover {
    background: #16a085;
}
</style>
</head>
<body>

<h2>📦 Orders Management</h2>

<table>
    <tr>
        <th>Order ID</th>
        <th>Customer Email</th>
        <th>Date</th>
        <th>Status</th>
        <th>Total (FCFA)</th>
        <th>Action</th>
    </tr>

<?php if ($result && $result->num_rows > 0): ?>
    <?php while ($row = $result->fetch_assoc()): ?>
        <tr>
            <td><?php echo $row['order_id']; ?></td>
            <td><?php echo htmlspecialchars($row['email']); ?></td>
            <td><?php echo $row['order_date']; ?></td>
            <td>
                <span class="status-<?php echo strtolower(str_replace(' ', '', $row['status'])); ?>">
                    <?php echo $row['status']; ?>
                </span>
                <br>
                <select class="status-select" data-id="<?php echo $row['order_id']; ?>">
                    <option value="Pending" <?php if($row['status']=='Pending') echo 'selected'; ?>>Pending</option>
                    <option value="Processing" <?php if($row['status']=='Processing') echo 'selected'; ?>>Processing</option>
                    <option value="Ready for Pickup" <?php if($row['status']=='Ready for Pickup') echo 'selected'; ?>>Ready for Pickup</option>
                    <option value="Completed" <?php if($row['status']=='Completed') echo 'selected'; ?>>Completed</option>
                    <option value="Cancelled" <?php if($row['status']=='Cancelled') echo 'selected'; ?>>Cancelled</option>
                </select>
            </td>
            <td><?php echo number_format($row['total_amount'], 0, ',', ' '); ?> FCFA</td>
            <td>
                <a href="generate_receipt.php?order_id=<?php echo $row['order_id']; ?>" 
                   target="_blank" 
                   style="text-decoration:none; background:#2ecc71; padding:6px 10px; color:white; border-radius:5px;">
                   🧾 Download Receipt
                </a>
            </td>
        </tr>
    <?php endwhile; ?>
<?php else: ?>
    <tr><td colspan="6">No orders found.</td></tr>
<?php endif; ?>
</table>

<script>
// AJAX update order status
document.querySelectorAll('.status-select').forEach(sel => {
    sel.addEventListener('change', function() {
        const order_id = this.getAttribute('data-id');
        const status = this.value;
        const xhr = new XMLHttpRequest();
        const formData = new FormData();
        formData.append('update_status', true);
        formData.append('order_id', order_id);
        formData.append('status', status);

        xhr.open('POST', 'orders.PHP', true);
        xhr.onload = function() {
            if (xhr.status === 200) {
                alert('✅ Order status updated successfully!');
                location.reload();
            }
        };
        xhr.send(formData);
    });
});
</script>

</body>
</html>

<?php $conn->close(); ?>
