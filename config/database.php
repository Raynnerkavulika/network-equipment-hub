<?php
// ============================================================
// config/database.php - Database Configuration
// ============================================================

// Prevent direct access
if (!defined('ABSPATH') && basename($_SERVER['PHP_SELF']) == 'database.php') {
    die('Direct access not allowed.');
}

// ============================================================
// Database Credentials - EDIT THESE TO MATCH YOUR SETUP
// ============================================================

define('DB_HOST', 'localhost');          // Usually 'localhost' or '127.0.0.1'
define('DB_NAME', 'nethub_marketplace'); // The database name you created
define('DB_USER', 'root');               // Your database username
define('DB_PASS', '');                   // Your database password
define('DB_CHARSET', 'utf8mb4');         // Character set

// ============================================================
// PDO Connection Options
// ============================================================

$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
    PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES " . DB_CHARSET,
];

// ============================================================
// Create PDO Instance
// ============================================================

try {
    $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;
    $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
} catch (PDOException $e) {
    // Log error (in production, use error_log() instead of echo)
    error_log("Database Connection Error: " . $e->getMessage());
    die('Database connection failed. Please check your configuration and try again.');
}

// ============================================================
// Optional: Helper function to get PDO instance
// ============================================================

function getDbConnection() {
    global $pdo;
    return $pdo;
}

// Uncomment the line below to test your connection
// echo "Connected successfully!";

?>