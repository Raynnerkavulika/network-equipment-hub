<?php
// ============================================================
// logout.php - Shared Logout for Buyers & Sellers
// ============================================================

session_start();

// Unset all session variables
$_SESSION = array();

// Destroy the session cookie
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params["path"], $params["domain"],
        $params["secure"], $params["httponly"]
    );
}

// Destroy the session
session_destroy();

// Clear "remember me" cookie if used
if (isset($_COOKIE['nethub_remember'])) {
    setcookie('nethub_remember', '', time() - 86400, '/', '', false, true);
}

// Redirect to login with a logout parameter
header('Location: login.php?logout=1');
exit();
?>