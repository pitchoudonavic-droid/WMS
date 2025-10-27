<?php
// ==========================================================
// === LOGOUT HANDLER (logout.php) ===
// Handles: Destroying the current PHP session and redirecting.
// ==========================================================

// Start the session (required to access session data and destroy it)
session_start();

// 1. Unset all session variables
// This clears data like user_id, email, and role from the current session.
$_SESSION = array();

// 2. Destroy the session cookie (if it exists)
// This step ensures the session ID cookie is explicitly deleted from the browser.
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params["path"], $params["domain"],
        $params["secure"], $params["httponly"]
    );
}

// 3. Finally, destroy the session on the server side
session_destroy();

// 4. Redirect to the login page with a success message
header('Location: loginform.php?status=success&message=' . urlencode('You have been successfully logged out.'));
exit;
?>
