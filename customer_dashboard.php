<?php
session_start();

// ✅ Direct database connection (no db_config include)
$servername = "localhost";
$username = "root";
$password = ""; // default XAMPP password is empty
$database = "wms_db"; // your confirmed database name

$conn = new mysqli($servername, $username, $password, $database);

// Check connection
if ($conn->connect_error) {
    die("❌ Database connection failed: " . $conn->connect_error);
}

// ✅ Ensure user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: loginform.php?error=Please log in to continue.");
    exit;
}
$customer_id = $_SESSION['user_id'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Customer Dashboard</title>
<style>
.dashboard-container{font-family:Arial,sans-serif;background:#f7f9fc;padding:15px;}
.tab-menu{display:flex;gap:10px;justify-content:center;margin-bottom:15px;}
.tab-menu button{background:#34495e;color:#fff;border:none;padding:10px 20px;cursor:pointer;border-radius:5px;}
.tab-menu button.active{background:#1abc9c;}
.tab-content{display:none;background:#fff;padding:20px;border-radius:8px;box-shadow:0 0 6px rgba(0,0,0,0.1);}
.tab-content.active{display:block;}
table{width:100%;border-collapse:collapse;margin-top:10px;}
th,td{border:1px solid #ccc;padding:8px;text-align:center;}
th{background:#ecf0f1;}
.low-stock{background:#f8d7da;color:#721c24;}
.warning-stock{background:#fff3cd;color:#856404;}
.good-stock{background:#e8f5e9;color:#2e7d32;}
button.order-btn{background:#1abc9c;color:#fff;border:none;padding:6px 10px;border-radius:5px;cursor:pointer;}
button.order-btn:disabled{background:#ccc;}
</style>
</head>
<body>

<div class="dashboard-container">
  <div class="tab-menu">
    <button class="tab-btn active" data-tab="home">🏠 Home</button>
    <button class="tab-btn" data-tab="products">🛒 Products</button>
    <button class="tab-btn" data-tab="orders">📦 My Orders</button>
    <button class="tab-btn" onclick="window.location.href='logout.php'">🚪 Logout</button>
  </div>

  <div id="home" class="tab-content active">
    <h2>Welcome to Your Dashboard</h2>
    <p>Browse available products, place new orders, or check your existing ones.</p>
  </div>

  <div id="products" class="tab-content">
    <h2>Available Products</h2>
    <table>
      <tr><th>SKU</th><th>Name</th><th>Description</th><th>Unit Price (FCFA)</th><th>Stock</th><th>Action</th></tr>
      <?php
      $query = "SELECT * FROM products WHERE is_active = 1";
      $result = $conn->query($query);

      if ($result && $result->num_rows > 0) {
          while ($row = $result->fetch_assoc()) {
              $stockClass = "";
              $canOrder = true;
              if ($row['quantity'] < 10) {
                  $stockClass = "low-stock";
                  $canOrder = false;
              } elseif ($row['quantity'] < 50) {
                  $stockClass = "warning-stock";
              } else {
                  $stockClass = "good-stock";
              }

              echo "<tr class='{$stockClass}'>
                      <td>{$row['sku']}</td>
                      <td>{$row['name']}</td>
                      <td>{$row['description']}</td>
                      <td>" . number_format($row['unit_price'], 2) . " FCFA</td>
                      <td>{$row['quantity']}</td>
                      <td>
                        <form method='POST' action='place_order.php' style='display:inline;'>
                          <input type='hidden' name='product_id' value='{$row['product_id']}'>
                          <input type='number' name='quantity' value='1' min='1' max='{$row['quantity']}' required>
                          <button type='submit' class='order-btn' " . ($canOrder ? "" : "disabled") . ">Order</button>
                        </form>
                      </td>
                    </tr>";
          }
      } else {
          echo "<tr><td colspan='6'>No products found.</td></tr>";
      }
      ?>
    </table>
  </div>

  <div id="orders" class="tab-content">
    <h2>My Orders</h2>
    <table>
      <tr><th>Order ID</th><th>Date</th><th>Status</th><th>Total Amount (FCFA)</th></tr>
      <?php
      $orders = $conn->query("SELECT * FROM orders WHERE customer_id = $customer_id ORDER BY order_date DESC");
      if ($orders && $orders->num_rows > 0) {
          while ($order = $orders->fetch_assoc()) {
              echo "<tr>
                      <td>{$order['order_id']}</td>
                      <td>{$order['order_date']}</td>
                      <td>{$order['status']}</td>
                      <td>" . number_format($order['total_amount'], 2) . " FCFA</td>
                    </tr>";
          }
      } else {
          echo "<tr><td colspan='4'>No orders found.</td></tr>";
      }
      ?>
    </table>
  </div>
</div>

<script>
// Handle tab switching
document.querySelectorAll('.tab-btn').forEach(button => {
  button.addEventListener('click', () => {
    document.querySelectorAll('.tab-btn').forEach(btn => btn.classList.remove('active'));
    document.querySelectorAll('.tab-content').forEach(tab => tab.classList.remove('active'));
    button.classList.add('active');
    document.getElementById(button.dataset.tab).classList.add('active');
  });
});
</script>
</body>
</html>
