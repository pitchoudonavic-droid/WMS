<?php
// ==========================================================
// === WMS AUTHENTICATION UI (loginform.php) ===
// Handles: Login form, UI switching, and displaying messages.
// Note: Login submission POSTs back to this file for handling.
// ==========================================================
session_start();

// --- Include database connection and helper functions ---
if (!file_exists('db_config.php')) {
    die("<h1>System Configuration Error</h1><p>db_config.php missing. Cannot connect to database.</p>");
}
require_once 'db_config.php';

// Helper function to redirect with a status message
function redirect_with_message($status, $message, $mode = 'login') {
    $encoded_message = urlencode($message);
    header("Location: loginform.php?status={$status}&message={$encoded_message}&mode={$mode}");
    exit;
}

// --- CHECK FOR ALREADY LOGGED-IN USER ---
// If the user is logged in, redirect them based on their role
if (isset($_SESSION['user_id'])) {
    // FIX: Check if 'role' is set before attempting to read it, preventing "Undefined array key" warning.
    if (isset($_SESSION['role'])) {
        if ($_SESSION['role'] === 'manager') {
            header('Location: director_dashboard.PHP');
            exit;
        } elseif ($_SESSION['role'] === 'customer') {
            // Redirect customers to their dedicated HTML dashboard
            header('Location: customer_dashboard.html');
            exit;
        }
    }
    
    // NEW FALLBACK: If user is logged in but role is missing or unknown,
    // force a logout to clear the bad session cookie and redirect with an error message.
    header('Location: logout.php?status=error&message=' . urlencode('Session error: Role information missing or invalid. Please log in again.'));
    exit;
}

// Determine the initial mode (login or signup) for the UI based on URL or default
$initial_mode = $_GET['mode'] ?? 'login';

// --- PROCESS LOGIN SUBMISSION (POSTs to itself) ---
if (isset($_POST['action']) && $_POST['action'] === 'login') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if (empty($email) || empty($password)) {
        redirect_with_message('error', 'Please enter both email and password.', 'login');
    }

    // 1. Prepare SQL statement to fetch user by email
    $sql = "SELECT user_id, password_hash, role FROM users WHERE email = :email";
    $stmt = $pdo->prepare($sql);
    
    try {
        $stmt->execute([':email' => $email]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password_hash'])) {
            // 2. SUCCESS: Session setup
            $_SESSION['user_id'] = $user['user_id'];
            $_SESSION['email'] = $email;
            $_SESSION['role'] = $user['role']; // Store the role in the session

            // 3. SUCCESS: Role-based redirection 
            if ($user['role'] === 'manager') {
                header('Location: director_dashboard.PHP');
                exit;
            } elseif ($user['role'] === 'customer') {
                // Redirect customers to their dedicated HTML dashboard
                header('Location: customer_dashboard.php');
                exit;
            } else {
                // Failsafe for unknown roles (e.g., 'guest' or null)
                redirect_with_message('error', 'Login successful, but an unknown user role was found. Contact support.', 'login');
            }
        } else {
            // FAILURE: Invalid credentials
            redirect_with_message('error', 'Invalid email or password.', 'login');
        }

    } catch (PDOException $e) {
        // Database error
        error_log("Login PDO Error: " . $e->getMessage());
        redirect_with_message('error', 'A database error occurred during login. Please try again later.', 'login');
    }
}
// --- END PROCESS LOGIN SUBMISSION ---

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>WMS Portal Authentication</title>
    <!-- Tailwind CSS CDN -->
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
            padding: 20px;
        }
        
        /* AUTH PORTAL STYLES */
        #auth-portal {
            /* Sets the background for the entire screen */
            background-color: var(--green-light); 
            transition: background-color 0.5s;
        }
        .auth-header {
            /* Styles the large colored area at the top */
            color: white;
            padding: 2rem 1.5rem 6rem; 
            background-color: var(--green-primary);
            border-bottom-left-radius: 2.5rem;
            border-bottom-right-radius: 2.5rem;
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
<body class="flex-grow">
    
    <!-- ========================================================== -->
    <!-- === AUTH PORTAL HTML STRUCTURE === -->
    <!-- ========================================================== -->
    <div id="auth-portal" class="w-full flex flex-col items-center">
        <div class="auth-header w-full flex-shrink-0 relative">
            <div class="max-w-sm mx-auto">
                <h2 class="text-4xl font-extrabold mb-1">Hello!</h2>
                <p class="text-white text-opacity-80 text-lg">Welcome to the WMS Portal</p>
                <!-- Decorative Plant SVG (Embedded HTML for the graphic) -->
                <svg class="absolute right-8 bottom-0 transform translate-y-1/2 w-20 h-20" viewBox="0 0 100 100" fill="none" xmlns="http://www.w3.org/2000/svg">
                    <rect x="40" y="80" width="20" height="20" rx="3" fill="#e5e7eb"/>
                    <path d="M50 80 L35 40 L65 40 L50 80 Z" fill="#4ade80"/>
                    <path d="M40 80 L20 60 L40 60 L40 80 Z" fill="#4ade80"/>
                    <path d="M60 80 L80 60 L60 60 L60 80 Z" fill="#4ade80"/>
                    <path d="M50 40 L45 20 L55 20 L50 40 Z" fill="#4ade80"/>
                </svg>
            </div>
        </div>

        <div class="flex-grow flex justify-center w-full z-10 p-4 sm:p-8">
            <div class="auth-card w-full max-w-sm">
                
                <!-- Tab Controls -->
                <div class="flex justify-between items-center mb-6">
                    <button id="show-login" onclick="showAuthMode('login')" class="text-3xl font-bold border-b-2 border-green-primary text-green-primary transition duration-150 py-1">Login</button>
                    <!-- Link to signup.php for the signup tab -->
                    <a href="signup.php" id="show-signup" class="text-3xl font-bold border-b-2 border-transparent text-gray-400 hover:text-green-primary transition duration-150 py-1">Sign Up</a>
                </div>

                <div id="auth-message" class="text-sm text-center font-semibold p-2 rounded-md transition-all duration-300 mb-6 hidden"></div>

                <!-- Login Form -->
                <form id="login-form" class="space-y-4" method="POST" action="loginform.php">
                    <input type="hidden" name="action" value="login">
                    <input type="email" name="email" id="login-email" required class="auth-input w-full" placeholder="Email Address">
                    <input type="password" name="password" id="login-password" required class="auth-input w-full" placeholder="Password">
                    <a href="#" class="block text-right text-xs text-gray-500 hover:text-green-primary">Forgot Password?</a>
                    <button type="submit" class="auth-button w-full flex justify-center py-3 px-4 text-white font-semibold shadow-lg mt-6">
                        Login
                    </button>
                </form>

            </div>
        </div>
    </div>
    
    <!-- ==================================================== -->
    <!-- === JAVASCRIPT FOR UI/MESSAGE HANDLING (CLIENT) === -->
    <!-- ==================================================== -->
    <script>
        /**
         * Switches the active form for the UI. (Simplified since signup is now signup.php)
         */
        function showAuthMode(mode) {
            const loginBtn = document.getElementById('show-login');
            const signupLink = document.getElementById('show-signup');

            if (mode === 'login') {
                loginBtn.classList.add('border-green-primary', 'text-green-primary');
                signupLink.classList.remove('border-green-primary', 'text-green-primary');
                signupLink.classList.add('border-transparent', 'text-gray-400');
            } else {
                // Since this page is loginform.php, if we detect 'signup' mode, we just ensure the login button is styled correctly.
                // The PHP redirect should handle the actual transition to signup.php
                loginBtn.classList.remove('border-green-primary', 'text-green-primary');
                loginBtn.classList.add('border-transparent', 'text-gray-400');
                signupLink.classList.add('border-green-primary', 'text-green-primary');
                signupLink.classList.remove('border-transparent', 'text-gray-400');
            }
        }

        // Initialize the view state on load based on URL parameters
        document.addEventListener('DOMContentLoaded', () => {
            // This is where you would look for PHP status messages in the URL (e.g., ?status=error&message=...)
            const params = new URLSearchParams(window.location.search);
            const status = params.get('status');
            const message = params.get('message');
            const msgBox = document.getElementById('auth-message');
            const mode = params.get('mode') || 'login';

            // Set the correct tab style based on the URL mode
            showAuthMode(mode); 

            if (status && message) {
                msgBox.textContent = decodeURIComponent(message);
                msgBox.classList.remove('hidden');
                
                if (status === 'error') {
                    msgBox.classList.add('bg-red-100', 'text-red-800', 'border', 'border-red-400', 'border-l-4');
                } else if (status === 'success') {
                    msgBox.classList.add('bg-green-100', 'text-green-800');
                }
            }
        });
        
    </script>
</body>
</html>
