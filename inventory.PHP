<?php
// inventory.PHP
// - Loads your existing db_config.php (untouched)
// - Detects the connection variable ($conn, $con, $pdo)
// - Displays products table
// - Provides a dynamic modal loader for add/edit and a delete action

// 1) Include db_config.php from same directory (do not modify db_config.php)
$rootPath = __DIR__ . '/db_config.php';
if (file_exists($rootPath)) {
    require_once $rootPath;
} else {
    die("❌ Database configuration file not found at: " . htmlspecialchars($rootPath));
}

// 2) Detect DB connection variable without modifying your db_config.php
$db = null;
if (isset($conn)) {
    $db = $conn;
} elseif (isset($con)) {
    $db = $con;
} elseif (isset($pdo)) {
    $db = $pdo;
}

// 3) Basic check
if (!$db) {
    die("❌ No valid database connection variable found. Please ensure db_config.php defines \$conn, \$con, or \$pdo.");
}

// 4) Enable errors during development (remove in production)
error_reporting(E_ALL);
ini_set('display_errors', 1);

// 5) Fetch products depending on connection type
$products = []; // will be array for both mysqli and PDO for easy rendering
try {
    if ($db instanceof mysqli) {
        $q = "SELECT * FROM products ORDER BY product_id DESC";
        $res = $db->query($q);
        if ($res) {
            while ($r = $res->fetch_assoc()) {
                $products[] = $r;
            }
            $res->free();
        }
    } elseif ($db instanceof PDO) {
        $q = "SELECT * FROM products ORDER BY product_id DESC";
        $stmt = $db->query($q);
        if ($stmt) {
            $products = $stmt->fetchAll(PDO::FETCH_ASSOC);
        }
    } else {
        // Unknown connection object type — try generic mysqli function names if possible
        if (function_exists('mysqli_query') && isset($conn)) {
            $res = mysqli_query($conn, "SELECT * FROM products ORDER BY product_id DESC");
            if ($res) {
                while ($r = mysqli_fetch_assoc($res)) $products[] = $r;
            }
        } else {
            throw new Exception("Unsupported DB connection type.");
        }
    }
} catch (Exception $e) {
    die("❌ Database query failed: " . $e->getMessage());
}
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <title>Inventory</title>
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
  <style>
    /* Minimal styling — will not override your project styles */
    .inventory-container { background-color: #fff; border-radius: 8px; padding: 20px; }
    .table { width:100%; border-collapse:collapse; margin-top:12px; }
    .table th, .table td { padding:10px; border:1px solid #ddd; text-align:center; }
    .table thead { background:#f5f5f5; }
    .btn { padding:6px 10px; border:none; border-radius:5px; cursor:pointer; }
    .btn-primary{ background:#007bff; color:#fff; }
    .btn-warning{ background:#f0ad4e; color:#fff; }
    .btn-danger{ background:#d9534f; color:#fff; }
    .modal { display:none; position:fixed; z-index:9999; left:0; top:0; width:100%; height:100%; background:rgba(0,0,0,0.6); align-items:center; justify-content:center; }
    .modal-content { background:#fff; padding:22px; border-radius:8px; width:720px; max-width:95%; position:relative; }
    .close-btn { position:absolute; right:12px; top:8px; font-size:22px; cursor:pointer; color:#666; }
  </style>
</head>
<body>

<div class="main-content">
    <h2>Welcome Back, Manager!</h2>
    <hr>

    <div class="inventory-container">
        <div style="display:flex; justify-content:space-between; align-items:center;">
            <h3 style="margin:0">Warehouse Inventory Management</h3>
            <div>
                <button class="btn btn-primary" onclick="openProductModal()">+ Add New Product</button>
            </div>
        </div>

        <table class="table" aria-describedby="inventory-table">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>SKU</th>
                    <th>Name</th>
                    <th>Stock</th>
                    <th>Price</th>
                    <th>Location</th>
                    <th>Reorder Level</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
            <?php if (!empty($products)): ?>
                <?php foreach ($products as $row): ?>
                    <tr>
                        <td><?= htmlspecialchars($row['product_id'] ?? '') ?></td>
                        <td><?= htmlspecialchars($row['sku'] ?? '') ?></td>
                        <td><?= htmlspecialchars($row['name'] ?? '') ?></td>
                        <td><?= htmlspecialchars($row['quantity'] ?? '0') ?></td>
                        <td>FCFA <?= number_format((float)($row['unit_price'] ?? 0), 2) ?></td>
                        <td><?= htmlspecialchars($row['location'] ?? '') ?></td>
                        <td><?= htmlspecialchars($row['reorder_level'] ?? '') ?></td>
                        <td>
                            <button class="btn btn-warning" onclick="openEditModal(<?= (int)($row['product_id'] ?? 0) ?>)"><i class="fas fa-edit"></i> Edit</button>
                            <button class="btn btn-danger" onclick="deleteProduct(<?= (int)($row['product_id'] ?? 0) ?>)"><i class="fas fa-trash"></i> Delete</button>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php else: ?>
                <tr><td colspan="8">No products found.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Unified modal for Add/Edit -->
<div id="productModal" class="modal" role="dialog" aria-modal="true" aria-hidden="true">
    <div class="modal-content" role="document">
        <span class="close-btn" onclick="closeModal()">&times;</span>
        <h3 id="modalTitle" style="color:var(--primary-color); margin-bottom:16px;"></h3>
        <div id="modalFormContainer"></div>
    </div>
</div>

<script>
/* Modal + dynamic loader + ajax submit for add/edit + delete */
const modal = document.getElementById('productModal');
const modalContainer = document.getElementById('modalFormContainer');
const modalTitle = document.getElementById('modalTitle');

function openProductModal() {
    modalTitle.textContent = "Add Product";
    fetch('add_product.php', {cache: "no-store"})
        .then(r => r.text())
        .then(html => {
            modalContainer.innerHTML = html;
            // If the loaded form has a JS submit handler name 'submitProductForm', ensure it exists
            attachFormSubmit();
            modal.style.display = 'flex';
            modal.setAttribute('aria-hidden', 'false');
        })
        .catch(err => {
            alert('Error loading Add form: ' + err);
        });
}

function openEditModal(id) {
    modalTitle.textContent = "Edit Product";
    fetch('update.php?id=' + encodeURIComponent(id), {cache: "no-store"})
        .then(r => r.text())
        .then(html => {
            modalContainer.innerHTML = html;
            attachFormSubmit();
            modal.style.display = 'flex';
            modal.setAttribute('aria-hidden', 'false');
        })
        .catch(err => {
            alert('Error loading Edit form: ' + err);
        });
}

function closeModal() {
    modal.style.display = 'none';
    modal.setAttribute('aria-hidden', 'true');
    modalContainer.innerHTML = '';
}

// close when clicking outside content
window.addEventListener('click', function(e){
    if (e.target === modal) closeModal();
});

// Attach submit handler to any form loaded into modal.
// The add_product.php and update.php should include a form with attribute: onsubmit="submitProductForm(event)"
function attachFormSubmit() {
    const form = modalContainer.querySelector('form');
    if (!form) return;
    // Remove previous listener by cloning form (safe)
    const newForm = form.cloneNode(true);
    form.parentNode.replaceChild(newForm, form);
    newForm.addEventListener('submit', submitProductForm);
}

// Generic AJAX submit used for both add and update forms
function submitProductForm(event) {
    event.preventDefault();
    const form = event.target;
    const actionUrl = form.getAttribute('action') || 'inventory_crud_logic.php';
    const formData = new FormData(form);

    fetch(actionUrl, {
        method: 'POST',
        body: formData,
    })
    .then(r => r.text())
    .then(text => {
        const resp = text.trim();
        if (resp === 'success') {
            // success response from inventory_crud_logic.php
            closeModal();
            // reload to show changes (could be optimized to update DOM instead)
            location.reload();
        } else {
            // show server response (error or other)
            alert(resp);
        }
    })
    .catch(err => {
        alert('Error submitting form: ' + err);
    });
}

// Delete action (confirm + POST)
function deleteProduct(id) {
    if (!confirm('Are you sure you want to delete this product?')) return;
    const fd = new FormData();
    fd.append('action', 'delete_product');
    fd.append('product_id', id);

    fetch('inventory_crud_logic.php', {
        method: 'POST',
        body: fd
    })
    .then(r => r.text())
    .then(text => {
        const resp = text.trim();
        if (resp === 'success') {
            location.reload();
        } else {
            alert(resp);
        }
    })
    .catch(err => alert('Error deleting product: ' + err));
}
</script>

</body>
</html>
