<?php
/**
 * Logout Page
 * Securely destroys session and redirects to login
 */

require_once 'auth_check.php';

// Destroy session securely
destroySession();

// Redirect to login page
header('Location: login.php');
exit;

?>
