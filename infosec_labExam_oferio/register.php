<?php
/**
 * Secure Registration Page
 * Implements secure password hashing and input validation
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

// Handle registration form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    
    // Validate CSRF token
    if (!validateCSRFToken($_POST['csrf_token'] ?? '')) {
        $error = 'Invalid request. Please try again.';
    } else {
        
        // Get input and validate
        $username = isset($_POST['username']) ? trim($_POST['username']) : '';
        $password = isset($_POST['password']) ? $_POST['password'] : '';
        $password_confirm = isset($_POST['password_confirm']) ? $_POST['password_confirm'] : '';
        
        // Input validation
        if (empty($username)) {
            $error = 'Username is required.';
        } elseif (strlen($username) < 3) {
            $error = 'Username must be at least 3 characters.';
        } elseif (strlen($username) > 50) {
            $error = 'Username must not exceed 50 characters.';
        } elseif (!preg_match('/^[a-zA-Z0-9_-]+$/', $username)) {
            $error = 'Username can only contain letters, numbers, underscores, and hyphens.';
        } elseif (empty($password)) {
            $error = 'Password is required.';
        } elseif (strlen($password) < 8) {
            $error = 'Password must be at least 8 characters.';
        } elseif ($password !== $password_confirm) {
            $error = 'Passwords do not match.';
        } else {
            // Check if username already exists
            $check_stmt = $conn->prepare('SELECT id FROM users WHERE username = ?');
            
            if ($check_stmt === false) {
                error_log('Database error: ' . $conn->error);
                $error = 'Database error. Please try again.';
            } else {
                $check_stmt->bind_param('s', $username);
                $check_stmt->execute();
                $check_result = $check_stmt->get_result();
                
                if ($check_result->num_rows > 0) {
                    $error = 'Username already exists. Please choose another.';
                } else {
                    // Hash password securely using password_hash()
                    $hashed_password = password_hash($password, PASSWORD_BCRYPT);
                    
                    // Insert new user
                    $insert_stmt = $conn->prepare('INSERT INTO users (username, password, role) VALUES (?, ?, ?)');
                    
                    if ($insert_stmt === false) {
                        error_log('Database error: ' . $conn->error);
                        $error = 'Database error. Please try again.';
                    } else {
                        $role = 'user';
                        $insert_stmt->bind_param('sss', $username, $hashed_password, $role);
                        
                        if ($insert_stmt->execute()) {
                            $success = 'Registration successful! <a href="login.php">Click here to login</a>.';
                        } else {
                            error_log('Database error: ' . $insert_stmt->error);
                            $error = 'Registration failed. Please try again.';
                        }
                        
                        $insert_stmt->close();
                    }
                }
                
                $check_stmt->close();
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
    <title>Register - Student Management System</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="login-container">
        <div class="login-box">
            <h1>Secure Student Management</h1>
            <h2>Register</h2>
            
            <?php if (!empty($error)): ?>
                <div class="alert alert-error">
                    <?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?>
                </div>
            <?php endif; ?>
            
            <?php if (!empty($success)): ?>
                <div class="alert alert-success">
                    <?php echo $success; ?>
                </div>
            <?php endif; ?>
            
            <?php if (empty($success)): ?>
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
                            pattern="[a-zA-Z0-9_-]+"
                        >
                        <small>3-50 characters, letters, numbers, underscores, hyphens only</small>
                    </div>
                    
                    <div class="form-group">
                        <label for="password">Password:</label>
                        <input 
                            type="password" 
                            id="password" 
                            name="password" 
                            required
                            minlength="8"
                            maxlength="255"
                        >
                        <small>Minimum 8 characters</small>
                    </div>
                    
                    <div class="form-group">
                        <label for="password_confirm">Confirm Password:</label>
                        <input 
                            type="password" 
                            id="password_confirm" 
                            name="password_confirm" 
                            required
                            minlength="8"
                            maxlength="255"
                        >
                    </div>
                    
                    <button type="submit" class="btn btn-primary">Register</button>
                </form>
                
                <p class="login-footer">
                    Already have an account? <a href="login.php">Login here</a>
                </p>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>
