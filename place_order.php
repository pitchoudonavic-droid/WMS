<?php
session_start();

// ✅ Direct database connection (no external include)
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "wms_db";

// Create connection
$conn = new mysqli($servername, $username, $password, $dbname);

// Check connection
if ($conn->connect_error) {
    die("<p style='color:red;'>❌ Database connection failed: " . $conn->connect_error . "</p>");
}

// ✅ Handle order submission
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_SESSION['user_id'])) {
    $customer_id = $_SESSION['user_id'];
    $product_id = intval($_POST['product_id']);
    $quantity = intval($_POST['quantity']);

    // --- Get product info ---
    $stmt = $conn->prepare("SELECT unit_price, quantity FROM products WHERE product_id = ?");
    $stmt->bind_param("i", $product_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $product = $result->fetch_assoc();
    $stmt->close();

    if (!$product) {
        echo "<script>alert('❌ Product not found!'); window.history.back();</script>";
        exit;
    }

    $available_qty = $product['quantity'];
    $unit_price = $product['unit_price'];

    // --- Stock validation ---
    if ($available_qty < $quantity) {
        echo "<script>alert('❌ Not enough stock available!'); window.history.back();</script>";
        exit;
    }

    // --- Calculate total ---
    $total_amount = $unit_price * $quantity;

    // --- Insert order ---
    $stmt = $conn->prepare("INSERT INTO orders (customer_id, total_amount, status) VALUES (?, ?, 'Pending')");
    $stmt->bind_param("id", $customer_id, $total_amount);
    $stmt->execute();
    $order_id = $stmt->insert_id;
    $stmt->close();

    // --- Insert order item ---
    $stmt = $conn->prepare("INSERT INTO order_items (order_id, product_id, quantity, unit_price) VALUES (?, ?, ?, ?)");
    $stmt->bind_param("iiid", $order_id, $product_id, $quantity, $unit_price);
    $stmt->execute();
    $stmt->close();

    // --- Reduce stock ---
    $stmt = $conn->prepare("UPDATE products SET quantity = quantity - ? WHERE product_id = ?");
    $stmt->bind_param("ii", $quantity, $product_id);
    $stmt->execute();
    $stmt->close();

    // ✅ Success message and redirect
    echo "<script>
        alert('✅ Order placed successfully!');
        window.location.href='customer_dashboard.PHP';
    </script>";

} else {
    echo "<script>
        alert('❌ Invalid request or not logged in.');
        window.location.href='loginform.php';
    </script>";
}

// Close connection
$conn->close();
?>
