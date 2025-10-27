<?php
// =========================================================================================
// === WMS DIRECTOR DASHBOARD OVERVIEW (With Metrics & Low Stock Summary) ===
// FIX: Corrected stock column to 'quantity'.
// UPDATE 1: Changed currency display to FCFA.
// UPDATE 2: Added 'location' field to database operations and forms.
// FIX 3: ADDED 'price' to all CRUD operations and forms.
// FIX 4: ADDED DATA FETCHING FOR OVERVIEW PAGE METRICS (via stock_alerts_logic.php).
// =========================================================================================

// --- 1. ACCESS CONTROL ---
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'manager') {
    return;
}

// Ensure database connection is available (provided by director_dashboard.PHP)
if (!isset($pdo) || !$pdo instanceof PDO) {
    echo "<div class='alert alert-danger' style='padding: 20px;'><strong>Fatal Error:</strong> Database connection object (\$pdo) is missing.</div>";
    return;
}

// --- 2. URL AND USER DETAILS ---
$user_email = htmlspecialchars($_SESSION['email'] ?? 'Manager');

// --- 3. CONFIGURATION & DATA FETCHING ---
// This file relies on stock_alerts_logic.php to calculate all metrics
require_once 'stock_alerts_logic.php';

// The variables $alert_metrics and $low_stock_products are now available
$logic_error_message = $logic_error_message ?? null;
?>

<div class="content-header">
    <h2 class="section-title">Welcome Back, <?php echo $user_email; ?></h2>
</div>

<?php if ($logic_error_message): ?>
    <div class="message error-message">
        <i class="fas fa-times-circle"></i> <strong>Error:</strong> <?php echo htmlspecialchars($logic_error_message); ?>
    </div>
<?php endif; ?>

<!-- 1. Key Metrics Summary -->
<div class="summary-cards">
    
    <!-- Total Products -->
    <div class="card summary-card bg-primary-light">
        <i class="fas fa-boxes fa-2x text-primary" style="opacity:0.7;"></i>
        <div class="card-title">Total Products</div>
        <div class="card-value"><?php echo number_format($alert_metrics['total_products']); ?></div>
    </div>
    
    <!-- Total Stock Value -->
    <div class="card summary-card bg-success-light">
        <i class="fas fa-sack-dollar fa-2x text-success" style="opacity:0.7;"></i>
        <div class="card-title">Total Stock Value</div>
        <div class="card-value"><?php echo formatCurrency($alert_metrics['total_stock_value']); ?></div>
    </div>
    
    <!-- Low Stock Items Count -->
    <div class="card summary-card bg-warning-light">
        <i class="fas fa-exclamation-triangle fa-2x text-warning" style="opacity:0.7;"></i>
        <div class="card-title">Items to Reorder</div>
        <div class="card-value text-danger"><?php echo number_format($alert_metrics['alert_list']); ?></div>
    </div>

    <!-- Total Items Sold -->
    <div class="card summary-card bg-info-light">
        <i class="fas fa-chart-line fa-2x text-info" style="opacity:0.7;"></i>
        <div class="card-title">Total Qty Sold (All Time)</div>
        <div class="card-value"><?php echo number_format($alert_metrics['total_qty_sold']); ?></div>
    </div>

</div>

<!-- 2. Low Stock Details Table -->
<div class="card" style="margin-top: 20px;">
    <h3><i class="fas fa-sort-amount-down-alt text-warning"></i> Urgent Stock Issues (Quantity <= Reorder Level)</h3>
    <div class="table-responsive">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Product Name</th>
                    <th>SKU</th>
                    <th>Location</th>
                    <th>Current Stock</th>
                    <th>Reorder Level</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!empty($low_stock_products)): ?>
                    <?php foreach ($low_stock_products as $p): ?>
                        <tr class="low-stock-row">
                            <td data-label="Product Name"><?php echo htmlspecialchars($p['name']); ?></td>
                            <td data-label="SKU"><?php echo htmlspecialchars($p['sku'] ?? 'N/A'); ?></td>
                            <td data-label="Location"><?php echo htmlspecialchars($p['location'] ?? 'N/A'); ?></td>
                            <td data-label="Current Stock" class="text-danger">
                                <?php echo number_format($p['quantity']); ?>
                            </td>
                            <td data-label="Reorder Level">
                                <?php echo number_format($p['reorder_level']); ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="5" style="text-align: center; color: var(--success-color);">
                            <i class="fas fa-check-circle"></i> All active stock levels are currently above their reorder points.
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<style>
/* --- Overview Specific Styles --- */
.summary-cards {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 20px;
    margin-bottom: 20px;
}

.summary-card {
    display: flex;
    flex-direction: column;
    justify-content: space-between;
    height: 120px;
}

.summary-card i {
    align-self: flex-end;
}

.card-title {
    font-size: 0.9rem;
    color: #555;
    text-transform: uppercase;
    font-weight: 600;
}

.card-value {
    font-size: 2rem;
    font-weight: 700;
    margin-top: 5px;
    color: #222;
}

/* Low Stock Table Row Styling */
.low-stock-row td {
    color: var(--text-color, #333); /* Default text color */
}
.low-stock-row .text-danger {
    font-weight: bold;
    color: var(--danger-color, #dc3545) !important;
}

.text-primary { color: var(--primary-color); }
.text-success { color: var(--success-color); }
.text-warning { color: var(--warning-color); }
.text-info { color: var(--info-color); }
.text-danger { color: var(--danger-color); }

@media (max-width: 600px) {
    .summary-cards {
        grid-template-columns: 1fr;
    }
}
</style>
