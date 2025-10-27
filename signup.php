<?php
// ==========================================================
// === WMS USER REGISTRATION (signup.php) ===
// Handles: User input validation and insertion into the database,
// ensuring all new registrations are given the 'customer' role.
// ==========================================================
session_start();

// --- Include database connection and helper functions ---
if (!file_exists('db_config.php')) {
    // If config is missing, redirect with a fatal error
    die("<h1>System Configuration Error</h1><p>db_config.php missing. Cannot connect to database.</p>");
}
require_once 'db_config.php';

// Helper function to redirect with a status message
function redirect_with_message($status, $message, $mode = 'signup') {
    // We redirect to loginform.php to handle both login and signup display logic
    $encoded_message = urlencode($message);
    // Redirects to loginform.php, preserving status/message and forcing the signup tab to be active
    header("Location: loginform.php?status={$status}&message={$encoded_message}&mode={$mode}");
    exit;
}

// --- CHECK FOR ALREADY LOGGED-IN USER ---
if (isset($_SESSION['user_id'])) {
    // If they are already logged in, send them to their dashboard
    header('Location: director_dashboard.html'); 
    exit;
}

// --- PROCESS SIGNUP SUBMISSION ---
if (isset($_POST['action']) && $_POST['action'] === 'register') {
    global $pdo; // Use the connection from db_config.php

    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    $phone = trim($_POST['phone'] ?? ''); // Added phone handling
    
    // --- 1. Validation for User Feedback ---
    if (empty($email) || empty($password) || empty($confirm_password)) {
        redirect_with_message('error', 'Email and Password fields are required.');
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        redirect_with_message('error', 'Invalid email format.');
    }

    if ($password !== $confirm_password) {
        redirect_with_message('error', 'Password and confirmation password do not match.');
    }

    if (strlen($password) < 8) {
        redirect_with_message('error', 'Password must be at least 8 characters long.');
    }

    try {
        // --- 2. Check for existing email (Prevents duplicate entries and ensures uniqueness) ---
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM users WHERE email = ?");
        $stmt->execute([$email]);
        if ($stmt->fetchColumn() > 0) {
            redirect_with_message('error', 'This email address is already registered. Please login.');
        }

        // --- 3. Hash Password and Set Role ---
        $password_hash = password_hash($password, PASSWORD_DEFAULT);
        
        // **CRITICAL ENFORCEMENT:** Hardcode the role to 'customer' as required.
        $role = 'customer'; 

        // --- 4. Insert User into Database ---
        $sql = "INSERT INTO users (email, password_hash, role, phone) VALUES (?, ?, ?, ?)";
        $stmt = $pdo->prepare($sql);
        
        $success = $stmt->execute([
            $email, 
            $password_hash, 
            $role, 
            empty($phone) ? null : $phone // Insert null if phone is empty/not provided
        ]);

        if ($success) {
            // Success! Redirect to the login tab
            redirect_with_message('success', 'Registration successful! You can now log in.', 'login');
        } else {
            // Fallback for unexpected insert failure (e.g., integrity constraint)
            redirect_with_message('error', 'A system error occurred during registration. Please try again later. (DB Insert Failed)');
        }

    } catch (\PDOException $e) {
        // Log the detailed error for debugging (this prevents the generic error message you saw)
        error_log("User Registration PDO Error: " . $e->getMessage());
        // Redirect with the generic, safe error message to the user
        redirect_with_message('error', 'A system error occurred during registration. Please try again later. (Code: 500)');
    }
}


// --- HTML VIEW FOR SIGNUP FORM ---
// The initial mode is set to 'signup' so the form shows up first when navigated directly
$initial_mode = 'signup'; 
// Note: Status and message display logic is handled by loginform.php via redirection.

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>WMS Customer Sign Up</title>
    <!-- Tailwind CSS CDN - All styling is based on this -->
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700;800&display=swap" rel="stylesheet">
    <style>
        /* ========================================================== */
        /* === CUSTOM CSS VARIABLES & AUTH PORTAL BASE STYLING (CSS) === */
        /* ========================================================== */
        :root {
            --green-primary: #127471; /* Deep Teal/Green for accents and text */
            --green-light: #52b1b0;  /* Lighter Teal/Green for background */
            --off-white: #f8f8f8;    /* Soft off-white for the main card */
            --text-color: #334155;
        }
        body {
            font-family: 'Inter', sans-serif;
            background-color: var(--green-light);
            color: var(--text-color);
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            justify-content: center; /* Center the content vertically */
        }
        .auth-header {
            /* Styles the large colored area at the top */
            color: white;
            padding: 2rem 1.5rem 6rem; 
            background-color: var(--green-primary);
            border-bottom-left-radius: 2.5rem;
            border-bottom-right-radius: 2.5rem;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
        }
        .auth-card {
            /* Styles the main login/signup box */
            background-color: var(--off-white);
            border-radius: 2rem;
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.1);
            margin-top: -6rem; /* Pull the card up over the header */
            padding: 2rem;
        }
        .auth-input {
            /* Styles the pill-shaped input fields */
            border: none;
            background-color: white;
            border-radius: 9999px; /* Pill shape */
            padding: 0.75rem 1.25rem;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.05);
        }
        .auth-input:focus {
            /* Focus effect for the inputs */
            outline: 2px solid var(--green-primary);
            box-shadow: 0 0 0 4px rgba(18, 116, 113, 0.2);
        }
        .auth-button {
            /* Styles the main button */
            background-color: var(--green-primary);
            border-radius: 9999px; /* Pill shape */
            transition: background-color 0.2s;
        }
        .auth-button:hover {
            background-color: #0d5f5c;
        }
    </style>
</head>
<body>
    
    <!-- AUTH PORTAL STRUCTURE -->
    <div id="auth-portal" class="min-h-screen flex flex-col items-center justify-center">
        
        <div class="auth-card w-full max-w-sm mx-auto my-12">
            <h1 class="text-3xl font-extrabold text-center mb-1 text-green-primary">WMS Customer Sign Up</h1>
            <p class="text-center text-gray-500 mb-8">Create your customer account to place reservations.</p>

            <?php 
            // Local display of messages if navigating directly to signup.php
            if (isset($_GET['status']) && isset($_GET['message'])): 
                $status = htmlspecialchars($_GET['status']);
                $message = htmlspecialchars(urldecode($_GET['message']));
                $class = ($status === 'error') ? 'bg-red-100 text-red-800 border-red-400' : 'bg-green-100 text-green-800 border-green-400';
                ?>
                <div class="text-sm font-semibold p-3 rounded-lg transition-all duration-300 mb-6 border-l-4 <?php echo $class; ?>">
                    <?php echo $message; ?>
                </div>
            <?php endif; ?>

            <!-- Sign Up Form (Fields match the 'users' table in the Canvas) -->
            <form id="signup-form" class="space-y-4" method="POST" action="signup.php">
                <input type="hidden" name="action" value="register"> 
                
                <input type="email" name="email" required class="auth-input w-full" placeholder="Email Address" value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>">
                <input type="password" name="password" required class="auth-input w-full" placeholder="Password (min 8 characters)">
                <input type="password" name="confirm_password" required class="auth-input w-full" placeholder="Confirm Password">
                <input type="tel" name="phone" class="auth-input w-full" placeholder="Phone (Optional)" value="<?php echo htmlspecialchars($_POST['phone'] ?? ''); ?>">
                
                <button type="submit" class="auth-button w-full flex justify-center py-3 px-4 text-white font-semibold shadow-lg mt-6">
                    Register Account
                </button>
                
                <p class="text-center mt-6">
                    <!-- Link back to the login page, setting the mode to 'login' -->
                    <a href="loginform.php?mode=login" class="text-sm text-green-primary font-semibold hover:underline">Already have an account? Log In</a>
                </p>
            </form>

        </div>
    </div>
</body>
</html>
