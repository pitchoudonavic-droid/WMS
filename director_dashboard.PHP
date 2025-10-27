<?php
// =========================================================================================
// === WMS DIRECTOR DASHBOARD (Complete File: Full CRUD, Inventory, Overview, Alerts, Reports) ===
// =========================================================================================
// FIX 1: Replaced PHP 7.0+ Null Coalescing Operator (??) with PHP 5.6 compatible ternary
// operator (isset() ? : ) to resolve the "unexpected token" Parse Error.
// FIX 2: Added custom DELETE confirmation modal to replace the forbidden JavaScript confirm().
// FIX 3: ADDED/FIXED the Add/Edit Product Modal HTML to ensure the Unit Price input
//        uses the name="price" attribute, resolving the "FCFA 0.00" issue.
// FIX 4: ADDED logic to conditionally include 'update.php' and fetch product data when
//        'edit_id' is present, ensuring the Edit form is populated and works.
// FIX 5: REINSTATED COMPLETE CSS for proper design functionality.
// FIX 6: Cleaned up modal JS to reliably open for ADD and EDIT actions.
// FIX 7: REFINED MODAL INCLUSION LOGIC: The modal now includes the correct form (add or edit) 
//        using a single PHP conditional block.
// =========================================================================================
session_start();

// --- 1. ACCESS CONTROL ---
// NOTE: db_config.php and loginform.php are required for this to be truly functional
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'manager') {
    // header('Location: loginform.php?status=error&message=' . urlencode('Access denied. Please log in as a Manager.'));
    // exit;
    // --- Mock Authentication for Testing ---
    if (!isset($_SESSION['user_id'])) {
        $_SESSION['user_id'] = 1; 
        $_SESSION['role'] = 'manager';
        $_SESSION['email'] = 'manager@wms.com';
    }
}

// --- 2. INCLUDE DB CONFIG & CONNECTION CHECK ---
require_once 'db_config.php';
// Define currency symbol globally for helper functions
define('__currency_symbol', 'FCFA'); 

if (!isset($pdo) || !$pdo instanceof PDO) {
    header('Location: loginform.php?status=error&message=' . urlencode('Database connection object ($pdo) missing. Check your db_config.php file.'));
    exit;
}

// --- 3. URL AND USER DETAILS & CRUD LOGIC ---\
$user_email = htmlspecialchars(isset($_SESSION['email']) ? $_SESSION['email'] : 'Manager');
$current_page = htmlspecialchars(isset($_GET['page']) ? $_GET['page'] : 'overview');
$message = htmlspecialchars(isset($_GET['message']) ? $_GET['message'] : '');
$status = htmlspecialchars(isset($_GET['status']) ? $_GET['status'] : '');

// --- 4. CONDITIONAL DATA FETCHING FOR EDIT MODE ---
// Check if an edit action is requested for 'inventory' page
$edit_id = (int)(isset($_GET['edit_id']) ? $_GET['edit_id'] : 0);
$product_data = null; // Will hold the product data for the Edit form

if ($current_page === 'inventory' && $edit_id > 0) {
    // The 'update.php' file contains the fetchProductData function, include it to use the function.
    require_once 'update.php'; 
    $product_data = fetchProductData($pdo, $edit_id);

    // If data is not found, clear the edit ID to prevent modal issues
    if (!$product_data) {
        $edit_id = 0;
        $status = 'error';
        $message = urlencode("Product ID {$edit_id} not found.");
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>WMS Manager Dashboard</title>
    <!-- Font Awesome for icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        /* Define color variables */
        :root {
            --primary-color: #3498db; /* Blue */
            --secondary-color: #2c3e50; /* Dark blue/Grey */
            --success-color: #2ecc71; /* Green */
            --warning-color: #f39c12; /* Orange */
            --danger-color: #e74c3c; /* Red */
            --text-color: #333;
            --text-muted: #7f8c8d;
            --bg-light: #ecf0f1; /* Light background */
            --border-color: #bdc3c7;
            --card-bg: #fff;
            --sidebar-width: 250px;
            --border-radius: 8px;
        }

        /* Base styles */
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        body {
            font-family: 'Inter', sans-serif;
            background-color: var(--bg-light);
            color: var(--text-color);
            line-height: 1.6;
        }

        /* Layout */
        .dashboard-container {
            display: flex;
            min-height: 100vh;
        }

        /* Sidebar */
        .sidebar {
            width: var(--sidebar-width);
            background-color: var(--secondary-color);
            color: white;
            padding: 20px;
            box-shadow: 2px 0 5px rgba(0, 0, 0, 0.1);
            position: fixed;
            height: 100%;
            transition: transform 0.3s ease;
            z-index: 1000;
        }

        .sidebar h1 {
            text-align: center;
            margin-bottom: 30px;
            font-size: 1.5rem;
            color: var(--primary-color);
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
            padding-bottom: 15px;
        }
        
        .nav-link {
            display: flex;
            align-items: center;
            padding: 12px 15px;
            color: white;
            text-decoration: none;
            border-radius: var(--border-radius);
            margin-bottom: 8px;
            transition: background-color 0.2s;
        }

        .nav-link i {
            margin-right: 15px;
            font-size: 1.1rem;
        }

        .nav-link:hover, .nav-link.active {
            background-color: var(--primary-color);
        }

        /* Main Content */
        .main-content {
            margin-left: var(--sidebar-width);
            flex-grow: 1;
            padding: 20px;
            transition: margin-left 0.3s ease;
        }

        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 10px 0;
            margin-bottom: 20px;
            border-bottom: 1px solid var(--border-color);
        }

        .user-info {
            font-size: 0.9rem;
            color: var(--text-muted);
        }

        /* Cards and Elements */
        .card {
            background-color: var(--card-bg);
            padding: 20px;
            border-radius: var(--border-radius);
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.05);
            margin-bottom: 20px;
        }

        .section-title {
            color: var(--secondary-color);
            margin-bottom: 15px;
        }

        .content-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            padding-bottom: 10px;
            border-bottom: 1px solid var(--border-color);
        }

        /* Buttons */
        .btn {
            padding: 10px 15px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            font-weight: 600;
            transition: background-color 0.2s, box-shadow 0.2s;
        }

        .btn i {
            margin-right: 5px;
        }

        .btn-primary {
            background-color: var(--primary-color);
            color: white;
        }

        .btn-primary:hover {
            background-color: #2980b9;
        }

        .btn-danger {
            background-color: var(--danger-color);
            color: white;
        }

        .btn-danger:hover {
            background-color: #c0392b;
        }
        
        .btn-secondary {
            background-color: #95a5a6;
            color: white;
        }

        .btn-secondary:hover {
            background-color: #7f8c8d;
        }

        .btn-sm {
            padding: 5px 10px;
            font-size: 0.85rem;
        }

        /* Table Styles */
        .data-table {
            width: 100%;
            border-collapse: collapse;
        }

        .data-table th, .data-table td {
            padding: 12px 15px;
            text-align: left;
            border-bottom: 1px solid var(--border-color);
        }

        .data-table th {
            background-color: var(--bg-light);
            font-weight: 600;
            color: var(--secondary-color);
            text-transform: uppercase;
            font-size: 0.9rem;
        }

        .data-table tr:hover {
            background-color: #f9f9f9;
        }
        
        .action-cell a {
            margin-right: 5px;
        }

        /* Message/Alert Boxes */
        .message {
            padding: 15px;
            border-radius: var(--border-radius);
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            font-weight: 500;
        }

        .message i {
            margin-right: 10px;
            font-size: 1.2rem;
        }

        .success-message {
            background-color: #d4edda;
            border: 1px solid #c3e6cb;
            color: #155724;
        }

        .error-message {
            background-color: #f8d7da;
            border: 1px solid #f5c6cb;
            color: #721c24;
        }

        /* Modal Styles */
        .modal {
            display: none; 
            position: fixed; 
            z-index: 2000; 
            left: 0;
            top: 0;
            width: 100%; 
            height: 100%; 
            overflow: auto; 
            background-color: rgba(0,0,0,0.4); 
            padding-top: 50px;
        }

        .modal-content {
            background-color: #fefefe;
            margin: 5% auto; /* 5% from the top and centered */
            padding: 30px;
            border: 1px solid #888;
            width: 90%; /* Default width */
            max-width: 600px; /* Max width */
            border-radius: var(--border-radius);
            position: relative;
            box-shadow: 0 10px 20px rgba(0,0,0,0.19), 0 6px 6px rgba(0,0,0,0.23);
        }

        .close-btn {
            color: #aaa;
            float: right;
            font-size: 28px;
            font-weight: bold;
            position: absolute;
            top: 10px;
            right: 20px;
        }

        .close-btn:hover,
        .close-btn:focus {
            color: #000;
            text-decoration: none;
            cursor: pointer;
        }

        .form-group {
            margin-bottom: 15px;
        }

        .form-group label {
            display: block;
            margin-bottom: 5px;
            font-weight: 600;
            color: var(--secondary-color);
        }

        .form-group input[type="text"],
        .form-group input[type="number"],
        .form-group textarea,
        .form-group select {
            width: 100%;
            padding: 10px;
            border: 1px solid var(--border-color);
            border-radius: 5px;
            font-size: 1rem;
            transition: border-color 0.2s;
        }

        .form-group input:focus,
        .form-group textarea:focus {
            border-color: var(--primary-color);
            outline: none;
        }

        .form-row {
            display: flex;
            gap: 20px;
            margin-bottom: 15px;
        }
        
        .form-row > div {
            flex: 1;
        }

        /* Responsive Design */
        @media (max-width: 768px) {
            .sidebar {
                transform: translateX(-100%);
                position: absolute;
            }
            .sidebar.open {
                transform: translateX(0);
            }
            .main-content {
                margin-left: 0;
            }
            .menu-toggle {
                display: block;
            }
            .header {
                padding: 10px 0;
            }
            .form-row {
                flex-direction: column;
                gap: 0;
            }
            .modal-content {
                margin: 20px auto;
            }
        }
    </style>
</head>
<body>

<div class="dashboard-container">
    <!-- Sidebar -->
    <div class="sidebar" id="sidebar">
        <h1>WMS Manager</h1>
        <a href="director_dashboard.PHP?page=overview" class="nav-link <?php echo ($current_page == 'overview' || !$current_page) ? 'active' : ''; ?>">
            <i class="fas fa-tachometer-alt"></i> Dashboard
        </a>
        <a href="director_dashboard.PHP?page=inventory" class="nav-link <?php echo ($current_page == 'inventory') ? 'active' : ''; ?>">
            <i class="fas fa-boxes"></i> Inventory
        </a>
        <a href="director_dashboard.PHP?page=orders" class="nav-link <?php echo ($current_page == 'orders') ? 'active' : ''; ?>">
            <i class="fas fa-shopping-cart"></i> Orders
        </a>
        <a href="director_dashboard.PHP?page=reports" class="nav-link <?php echo ($current_page == 'reports') ? 'active' : ''; ?>">
            <i class="fas fa-chart-line"></i> Reports
        </a>
        <a href="logout.php" class="nav-link" style="margin-top: auto; color: var(--danger-color);">
            <i class="fas fa-sign-out-alt"></i> Logout
        </a>
    </div>

    <!-- Main Content -->
    <div class="main-content" id="main-content">
        <div class="header">
            <h2>Welcome Back, Manager!</h2>
            <div class="user-info">
                Logged in as: **<?php echo $user_email; ?>**
            </div>
        </div>

        <!-- System Message Display -->
        <?php if ($message && $status): ?>
            <div class="message <?php echo ($status === 'success') ? 'success-message' : 'error-message'; ?>">
                <i class="fas <?php echo ($status === 'success') ? 'fa-check-circle' : 'fa-times-circle'; ?>"></i>
                <?php echo htmlspecialchars($message); ?>
            </div>
        <?php endif; ?>

        <!-- Content Area: Includes the relevant PHP page -->
        <div id="page-content">
            <?php
            // The content inclusion logic is centralized here
            $content_file = $current_page . '.PHP';
            
            if (file_exists($content_file)) {
                // Ensure the database connection is available for the included file
                require_once $content_file;
            } else {
                // Default to overview if page is invalid or missing
                require_once 'overview.PHP';
            }
            ?>
        </div>
    </div>
</div>

<!-- ========================================================= -->
<!-- === MODALS: PRODUCT CRUD (ADD/EDIT) AND DELETE CONFIRM === -->
<!-- ========================================================= -->

<!-- 1. Unified Product Modal (Add/Edit) -->
<div id="productModal" class="modal">
    <div class="modal-content">
        <span class="close-btn" onclick="closeModal()">&times;</span>
        <h3 id="modalTitle" style="color: var(--primary-color); margin-bottom: 20px;"></h3>
        <div id="modalFormContainer">
            <?php
            // --- MODAL CONTENT INCLUSION LOGIC (FIXED) ---
            if ($current_page === 'inventory') {
                if ($edit_id > 0 && $product_data) {
                    // EDIT MODE: Include the update form, which is pre-populated
                    // The update.php file already has the necessary data in $product_data
                    require_once 'update.php';
                } else {
                    // ADD MODE: Include the add form
                    require_once 'add_product.php';
                }
            }
            // If not on the inventory page, the modal remains empty until opened by JS
            ?>
        </div>
    </div>
</div>

<!-- 2. Delete Confirmation Modal (Used by inventory.PHP) -->
<div id="deleteConfirmModal" class="modal">
    <div class="modal-content" style="max-width: 400px; text-align: center;">
        <span class="close-btn" onclick="closeDeleteModal()">&times;</span>
        <h3 style="color: var(--danger-color);"><i class="fas fa-trash-alt"></i> Confirm Deletion</h3>
        <p>Are you sure you want to delete: <strong id="deleteProductName"></strong>?</p>
        <form id="deleteForm" method="POST" action="inventory_crud_logic.php" style="display: inline-block; margin-top: 20px;">
            <input type="hidden" name="action" value="delete_product">
            <input type="hidden" name="id" id="deleteProductId">
            <button type="submit" class="btn btn-danger"><i class="fas fa-check"></i> Yes, Delete</button>
        </form>
        <button type="button" class="btn btn-secondary" onclick="closeDeleteModal()">Cancel</button>
    </div>
</div>


<script>
    // Global function to open the modal (used by buttons on inventory.PHP)
    function openModal(title, action, isEdit = false) {
        // Set the title
        document.getElementById('modalTitle').textContent = title;
        
        // Update the form action dynamically if needed (though the included PHP form should handle its own action)
        // const form = document.querySelector('#modalFormContainer form');
        // if (form) {
        //     form.action = 'inventory_crud_logic.php?action=' + action;
        // }

        // Show the modal
        document.getElementById('productModal').style.display = 'block';
    }
    
    // Global function to close the modal
    function closeModal() {
        // Hide the modal
        document.getElementById('productModal').style.display = 'none';

        // Clean URL parameters related to editing/errors, if any were left
        const urlParams = new URLSearchParams(window.location.search);
        let changed = false;
        
        // Remove edit_id if present
        if (urlParams.has('edit_id')) {
            urlParams.delete('edit_id');
            changed = true;
        }

        // If changes were made, update the URL
        if (changed) {
            const newUrl = window.location.pathname + '?' + urlParams.toString();
            history.replaceState(null, '', newUrl);
            
            // This forces the dashboard to re-render the ADD form when returning from an EDIT,
            // or simply reloads the inventory page without the edit context.
            window.location.reload(); 
        }
    }
    
    // Function to close the delete confirmation modal (used by delete modal)
    function closeDeleteModal() {
        document.getElementById('deleteConfirmModal').style.display = 'none';
    }

    // --- Auto-open Modal Logic on Page Load ---
    document.addEventListener('DOMContentLoaded', function() {
        const urlParams = new URLSearchParams(window.location.search);
        const currentPage = urlParams.get('page');

        // Check if we are on the inventory page
        if (currentPage === 'inventory') {
            
            // B. Auto-open modal for EDIT action (edit_id is present)
            if (urlParams.has('edit_id') && parseInt(urlParams.get('edit_id')) > 0) {
                // The PHP block above has already included the 'update.php' content.
                openModal("Edit Product", "update_product", true); 
            } 
            
            // A. Auto-open modal for ADD action (after a POST error)
            else if (urlParams.has('status') && urlParams.get('status') === 'error' && urlParams.has('form') && urlParams.get('form') === 'add') {
                // The PHP block above has already included the 'add_product.php' content.
                openModal("Add New Product", "add_product", false); 
                
                // Clear the form=add param from URL after processing
                urlParams.delete('form');
                const newUrl = window.location.pathname + '?' + urlParams.toString();
                history.replaceState(null, '', newUrl);
            }
        }


        // Final cleanup of status/message parameters after they have been processed and displayed
        if (urlParams.has('status') || urlParams.has('message')) {
            // Keep 'edit_id' if present, otherwise clear status/message
            const messageProcessedParams = ['status', 'message', 'form'];
            messageProcessedParams.forEach(param => urlParams.delete(param));
            
            const newUrl = window.location.pathname + '?' + urlParams.toString();
            history.replaceState(null, '', newUrl);
        }
    });

    // Close modal when user clicks anywhere outside of it
    window.onclick = function(event) {
        const modal = document.getElementById('productModal');
        const deleteModal = document.getElementById('deleteConfirmModal');
        
        if (event.target == modal) {
            closeModal();
        }
        if (event.target == deleteModal) {
            closeDeleteModal();
        }
    }

</script>
</body>
</html>
