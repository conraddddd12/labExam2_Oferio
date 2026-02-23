<?php
/**
 * Secure Login Page
 * Implements secure password verification and session handling
 */

require_once 'db.php';
require_once 'auth_check.php';
require_once 'csrf.php';

// Redirect to dashboard if already logged in
if (isLoggedIn() && checkSessionTimeout()) {
    header('Location: dashboard.php');
    exit;
}

$error = '';
$success = '';

// Handle login form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    
    // Validate CSRF token
    if (!validateCSRFToken($_POST['csrf_token'] ?? '')) {
        $error = 'Invalid request. Please try again.';
    } else {
        
        // Get input and validate
        $username = isset($_POST['username']) ? trim($_POST['username']) : '';
        $password = isset($_POST['password']) ? $_POST['password'] : '';
        
        // Input validation
        if (empty($username)) {
            $error = 'Username is required.';
        } elseif (empty($password)) {
            $error = 'Password is required.';
        } elseif (strlen($username) > 50) {
            $error = 'Invalid username format.';
        } else {
            // Prepare statement to prevent SQL injection
            $stmt = $conn->prepare('SELECT id, username, password, role FROM users WHERE username = ? AND is_active = 1');
            
            if ($stmt === false) {
                error_log('Database error: ' . $conn->error);
                $error = 'Database error. Please try again.';
            } else {
                // Bind parameters
                $stmt->bind_param('s', $username);
                
                // Execute statement
                if ($stmt->execute()) {
                    $result = $stmt->get_result();
                    
                    // Check if user exists
                    if ($result->num_rows === 1) {
                        $user = $result->fetch_assoc();
                        
                        // Verify password using password_verify()
                        if (password_verify($password, $user['password'])) {
                            // Password is correct - regenerate session ID
                            session_regenerate_id(true);
                            
                            // Set session variables
                            $_SESSION['user_id'] = $user['id'];
                            $_SESSION['username'] = $user['username'];
                            $_SESSION['role'] = $user['role'];
                            $_SESSION['last_activity'] = time();
                            
                            // Update last login
                            $update_stmt = $conn->prepare('UPDATE users SET last_login = NOW() WHERE id = ?');
                            if ($update_stmt) {
                                $update_stmt->bind_param('i', $user['id']);
                                $update_stmt->execute();
                                $update_stmt->close();
                            }
                            
                            // Redirect to dashboard
                            header('Location: dashboard.php');
                            exit;
                        } else {
                            // Invalid password
                            $error = 'Invalid username or password.';
                        }
                    } else {
                        // User not found
                        $error = 'Invalid username or password.';
                    }
                } else {
                    error_log('Database error: ' . $stmt->error);
                    $error = 'Database error. Please try again.';
                }
                
                $stmt->close();
            }
        }
    }
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#1e40af">
    <title>Secure Login - Student Management System</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="login-container">
        <div class="login-box">
            <h1>Secure Student Management</h1>
            <h2>Login</h2>
            
            <?php if (!empty($error)): ?>
                <div class="alert alert-error">
                    <?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?>
                </div>
            <?php endif; ?>
            
            <form method="POST" action="">
                <?php echo getCSRFInput(); ?>
                
                <div class="form-group">
                    <label for="username">Username:</label>
                    <input 
                        type="text" 
                        id="username" 
                        name="username" 
                        value="<?php echo isset($_POST['username']) ? htmlspecialchars($_POST['username'], ENT_QUOTES, 'UTF-8') : ''; ?>"
                        required 
                        autofocus
                        maxlength="50"
                    >
                </div>
                
                <div class="form-group">
                    <label for="password">Password:</label>
                    <input 
                        type="password" 
                        id="password" 
                        name="password" 
                        required
                        maxlength="255"
                    >
                </div>
                
                <button type="submit" class="btn btn-primary">Login</button>
            </form>
            
            <p class="login-footer">
                Don't have an account? <a href="register.php">Create one here</a>
            </p>
        </div>
    </div>
</body>
</html>
