<?php
// update.php — universal database connection detection

require_once __DIR__ . '/db_config.php';

// Detect DB connection variable (without modifying db_config.php)
$db = null;
if (isset($conn)) {
    $db = $conn;
} elseif (isset($con)) {
    $db = $con;
} elseif (isset($pdo)) {
    $db = $pdo;
}

if (!$db) {
    die("❌ No valid database connection variable found. Please ensure db_config.php defines \$conn, \$con, or \$pdo.");
}

$product = null;

if (isset($_GET['id']) && is_numeric($_GET['id'])) {
    $product_id = intval($_GET['id']);

    try {
        if ($db instanceof mysqli) {
            $stmt = $db->prepare("SELECT * FROM products WHERE product_id = ?");
            $stmt->bind_param("i", $product_id);
            $stmt->execute();
            $result = $stmt->get_result();
            $product = $result->fetch_assoc();
            $stmt->close();
        } elseif ($db instanceof PDO) {
            $stmt = $db->prepare("SELECT * FROM products WHERE product_id = ?");
            $stmt->execute([$product_id]);
            $product = $stmt->fetch(PDO::FETCH_ASSOC);
        } else {
            // Fallback generic
            $query = mysqli_query($conn ?? $con, "SELECT * FROM products WHERE product_id = " . intval($product_id));
            $product = mysqli_fetch_assoc($query);
        }
    } catch (Exception $e) {
        die("❌ Query failed: " . htmlspecialchars($e->getMessage()));
    }
}

if (!$product) {
    die("❌ Product not found or invalid ID.");
}
?>

<!-- Edit Product Form -->
<form id="editProductForm" action="inventory_crud_logic.php" method="POST" onsubmit="submitProductForm(event)">
    <input type="hidden" name="action" value="update_product">
    <input type="hidden" name="product_id" value="<?= htmlspecialchars($product['product_id']) ?>">

    <div class="form-group">
        <label>SKU</label>
        <input type="text" name="sku" class="form-control" value="<?= htmlspecialchars($product['sku']) ?>" required>
    </div>

    <div class="form-group">
        <label>Product Name</label>
        <input type="text" name="name" class="form-control" value="<?= htmlspecialchars($product['name']) ?>" required>
    </div>

    <div class="form-group">
        <label>Description</label>
        <textarea name="description" class="form-control" required><?= htmlspecialchars($product['description']) ?></textarea>
    </div>

    <div class="form-group">
        <label>Unit Price</label>
        <input type="number" step="0.01" name="unit_price" class="form-control" value="<?= htmlspecialchars($product['unit_price']) ?>" required>
    </div>

    <div class="form-group">
        <label>Quantity</label>
        <input type="number" name="quantity" class="form-control" value="<?= htmlspecialchars($product['quantity']) ?>" required>
    </div>

    <div class="form-group">
        <label>Location</label>
        <input type="text" name="location" class="form-control" value="<?= htmlspecialchars($product['location']) ?>" required>
    </div>

    <div class="form-group">
        <label>Reorder Level</label>
        <input type="number" name="reorder_level" class="form-control" value="<?= htmlspecialchars($product['reorder_level']) ?>" required>
    </div>

    <div style="margin-top:15px; text-align:right;">
        <button type="submit" class="btn btn-primary">Update Product</button>
    </div>
</form>

<style>
    .form-group { margin-bottom: 10px; }
    .form-control { width: 100%; padding: 8px; border: 1px solid #ccc; border-radius: 5px; }
    .btn-primary { background-color: #007bff; color: #fff; padding: 8px 14px; border: none; border-radius: 5px; cursor: pointer; }
    .btn-primary:hover { background-color: #0056b3; }
</style>
