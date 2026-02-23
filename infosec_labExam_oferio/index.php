<?php
/**
 * Index Page - Redirects to appropriate location
 */

require_once 'auth_check.php';

// If logged in, go to dashboard
if (isLoggedIn() && checkSessionTimeout()) {
    header('Location: dashboard.php');
} else {
    // Otherwise, go to login
    header('Location: login.php');
}
exit;

?>
