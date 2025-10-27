<?php
// ✅ Safe session start
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// ✅ Direct Database Connection
$conn = new mysqli("localhost", "root", "", "wms_db");
if ($conn->connect_error) {
    die("<p style='color:red;'>❌ Database connection failed: " . $conn->connect_error . "</p>");
}

// ✅ Fetch all products for chart
$query = "SELECT name, quantity, unit_price, (quantity * unit_price) AS total_value FROM products";
$result = $conn->query($query);

$products = [];
$quantities = [];
$values = [];

if ($result && $result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $products[] = $row['name'];
        $quantities[] = (int)$row['quantity'];
        $values[] = (float)$row['total_value'];
    }
}

// ✅ 1. Get Top Selling Product
$salesQuery = "
    SELECT p.name, SUM(oi.quantity) AS total_sold
    FROM order_items oi
    JOIN products p ON oi.product_id = p.product_id
    GROUP BY oi.product_id
    ORDER BY total_sold DESC
    LIMIT 1
";
$topSale = $conn->query($salesQuery);
$topSold = $topSale && $topSale->num_rows > 0 ? $topSale->fetch_assoc() : null;

// ✅ 2. Get Most Refilled Product (highest quantity)
$refillQuery = "SELECT name, quantity FROM products ORDER BY quantity DESC LIMIT 1";
$topRefill = $conn->query($refillQuery);
$mostRefilled = $topRefill && $topRefill->num_rows > 0 ? $topRefill->fetch_assoc() : null;

$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Warehouse Reports</title>
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<style>
body {
    font-family: Arial, sans-serif;
    background: #f5f7fa;
    padding: 20px;
    color: #2c3e50;
}
h2 {
    text-align: center;
    color: #2c3e50;
}
.stats {
    display: flex;
    justify-content: center;
    gap: 50px;
    margin: 20px 0;
}
.stat-card {
    background: white;
    padding: 15px 25px;
    border-radius: 10px;
    box-shadow: 0 3px 8px rgba(0,0,0,0.1);
    text-align: center;
    min-width: 220px;
}
.stat-card h3 {
    color: #16a085;
    margin-bottom: 5px;
}
.chart-container {
    display: flex;
    justify-content: center;
    flex-wrap: wrap;
    gap: 30px;
    margin-top: 20px;
}
canvas {
    background: #fff;
    padding: 20px;
    border-radius: 10px;
    box-shadow: 0 2px 6px rgba(0,0,0,0.1);
}
</style>
</head>
<body>

<h2>📊 Warehouse Live Reports</h2>

<div class="stats">
    <div class="stat-card">
        <h3>🔥 Top Selling Product</h3>
        <p><strong><?= $topSold ? htmlspecialchars($topSold['name']) : 'No sales yet'; ?></strong></p>
        <p><?= $topSold ? $topSold['total_sold'] . ' sold' : ''; ?></p>
    </div>

    <div class="stat-card">
        <h3>📦 Most Refilled Product</h3>
        <p><strong><?= $mostRefilled ? htmlspecialchars($mostRefilled['name']) : 'No refills yet'; ?></strong></p>
        <p><?= $mostRefilled ? $mostRefilled['quantity'] . ' in stock' : ''; ?></p>
    </div>
</div>

<div class="chart-container">
  <canvas id="pieChart" width="400" height="300"></canvas>
  <canvas id="lineChart" width="600" height="300"></canvas>
</div>

<script>
// ✅ Chart Data from PHP
const productNames = <?php echo json_encode($products); ?>;
const quantities = <?php echo json_encode($quantities); ?>;
const values = <?php echo json_encode($values); ?>;

// ✅ Highlight Top Selling and Most Refilled Products
const topSoldName = "<?= $topSold ? addslashes($topSold['name']) : ''; ?>";
const topRefilledName = "<?= $mostRefilled ? addslashes($mostRefilled['name']) : ''; ?>";

const colors = productNames.map(name => {
  if (name === topSoldName) return '#e74c3c'; // red for top sold
  if (name === topRefilledName) return '#27ae60'; // green for top refilled
  return '#3498db'; // default blue
});

// ✅ PIE CHART: Stock Quantities
const pieCtx = document.getElementById('pieChart').getContext('2d');
const pieChart = new Chart(pieCtx, {
  type: 'pie',
  data: {
    labels: productNames,
    datasets: [{
      label: 'Stock Quantity',
      data: quantities,
      backgroundColor: colors
    }]
  },
  options: {
    plugins: {
      title: { display: true, text: '📦 Product Stock Distribution' },
      legend: { position: 'bottom' }
    }
  }
});

// ✅ LINE CHART: Total Value (FCFA)
const lineCtx = document.getElementById('lineChart').getContext('2d');
const lineChart = new Chart(lineCtx, {
  type: 'line',
  data: {
    labels: productNames,
    datasets: [{
      label: '💰 Total Value (FCFA)',
      data: values,
      borderColor: '#16a085',
      backgroundColor: '#16a08533',
      fill: true,
      tension: 0.3,
      pointBackgroundColor: colors,
      pointRadius: 6
    }]
  },
  options: {
    responsive: true,
    plugins: {
      title: { display: true, text: '💹 Product Value Trends' },
      legend: { display: false }
    },
    scales: { y: { beginAtZero: true } }
  }
});

// ✅ Auto Refresh Every 30 Seconds
setInterval(() => location.reload(), 30000);
</script>

</body>
</html>
