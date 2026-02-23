<?php
/**
 * Secure Database Connection
 * Uses mysqli with prepared statements
 */

// Database credentials
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'infosec_lab2');
define('DB_PORT', 3306);

// Error reporting - do NOT display errors to users in production
ini_set('display_errors', 0);
ini_set('log_errors', 1);
error_reporting(E_ALL);

// Connect to database using mysqli
$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME, DB_PORT);

// Check connection
if ($conn->connect_error) {
    error_log('Database connection failed: ' . $conn->connect_error);
    die('Connection failed. Please try again later.');
}

// Set charset to prevent injection attacks
$conn->set_charset('utf8mb4');

// Set SQL mode for strict security
$conn->query("SET SESSION sql_mode = 'STRICT_TRANS_TABLES,NO_ZERO_DATE,NO_ZERO_IN_DATE,ERROR_FOR_DIVISION_BY_ZERO'");

?>
