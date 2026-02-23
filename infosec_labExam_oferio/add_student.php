<?php
/**
 * Add Student Page
 * Secure form with CSRF protection and input validation
 */

require_once 'db.php';
require_once 'auth_check.php';
require_once 'csrf.php';

// Require login
requireLogin();

$error = '';
$success = '';
$username = getCurrentUsername();

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    
    // Validate CSRF token
    if (!validateCSRFToken($_POST['csrf_token'] ?? '')) {
        $error = 'Invalid request. Please try again.';
    } else {
        
        // Get and validate input
        $name = isset($_POST['name']) ? trim($_POST['name']) : '';
        $email = isset($_POST['email']) ? trim($_POST['email']) : '';
        $phone = isset($_POST['phone']) ? trim($_POST['phone']) : '';
        $address = isset($_POST['address']) ? trim($_POST['address']) : '';
        $user_id = getCurrentUserId();
        
        // Validate name
        if (empty($name)) {
            $error = 'Student name is required.';
        } elseif (strlen($name) < 2) {
            $error = 'Student name must be at least 2 characters.';
        } elseif (strlen($name) > 100) {
            $error = 'Student name must not exceed 100 characters.';
        } 
        // Validate email
        elseif (empty($email)) {
            $error = 'Email is required.';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = 'Invalid email format.';
        } elseif (strlen($email) > 100) {
            $error = 'Email must not exceed 100 characters.';
        }
        // Validate phone (optional but if provided, must be valid)
        elseif (!empty($phone) && !preg_match('/^[0-9\s\-\+\(\)]+$/', $phone)) {
            $error = 'Invalid phone number format.';
        } elseif (!empty($phone) && strlen($phone) > 20) {
            $error = 'Phone number must not exceed 20 characters.';
        }
        // Validate address
        elseif (!empty($address) && strlen($address) > 255) {
            $error = 'Address must not exceed 255 characters.';
        } else {
            // Prepare statement to prevent SQL injection
            $stmt = $conn->prepare('
                INSERT INTO students (name, email, phone, address, created_by) 
                VALUES (?, ?, ?, ?, ?)
            ');
            
            if ($stmt === false) {
                error_log('Database error: ' . $conn->error);
                $error = 'Database error. Please try again.';
            } else {
                // Bind parameters
                $stmt->bind_param('ssssi', $name, $email, $phone, $address, $user_id);
                
                // Execute statement
                if ($stmt->execute()) {
                    // Clear form data on success
                    $_POST = array();
                    $success = 'Student added successfully!';
                    
                    // Redirect after 2 seconds
                    header('Refresh: 2; URL=dashboard.php');
                } else {
                    error_log('Database error: ' . $stmt->error);
                    $error = 'Failed to add student. Please try again.';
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
    <title>Add Student - Student Management System</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="container">
        <header class="header">
            <div class="header-content">
                <h1>Student Management System</h1>
                <div class="user-info">
                    <span>Logged in as: <strong><?php echo htmlspecialchars($username, ENT_QUOTES, 'UTF-8'); ?></strong></span>
                    <a href="dashboard.php" class="btn btn-secondary">Back to Dashboard</a>
                    <a href="logout.php" class="btn btn-danger">Logout</a>
                </div>
            </div>
        </header>
        
        <main class="content">
            <div class="form-container">
                <h2>Add New Student</h2>
                
                <?php if (!empty($error)): ?>
                    <div class="alert alert-error">
                        <?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?>
                    </div>
                <?php endif; ?>
                
                <?php if (!empty($success)): ?>
                    <div class="alert alert-success">
                        <?php echo htmlspecialchars($success, ENT_QUOTES, 'UTF-8'); ?>
                    </div>
                <?php endif; ?>
                
                <?php if (empty($success)): ?>
                    <form method="POST" action="">
                        <?php echo getCSRFInput(); ?>
                        
                        <div class="form-group">
                            <label for="name">Student Name: <span class="required">*</span></label>
                            <input 
                                type="text" 
                                id="name" 
                                name="name" 
                                value="<?php echo isset($_POST['name']) ? htmlspecialchars($_POST['name'], ENT_QUOTES, 'UTF-8') : ''; ?>"
                                required 
                                autofocus
                                maxlength="100"
                            >
                        </div>
                        
                        <div class="form-group">
                            <label for="email">Email: <span class="required">*</span></label>
                            <input 
                                type="email" 
                                id="email" 
                                name="email" 
                                value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email'], ENT_QUOTES, 'UTF-8') : ''; ?>"
                                required
                                maxlength="100"
                            >
                        </div>
                        
                        <div class="form-group">
                            <label for="phone">Phone Number:</label>
                            <input 
                                type="tel" 
                                id="phone" 
                                name="phone" 
                                value="<?php echo isset($_POST['phone']) ? htmlspecialchars($_POST['phone'], ENT_QUOTES, 'UTF-8') : ''; ?>"
                                maxlength="20"
                            >
                        </div>
                        
                        <div class="form-group">
                            <label for="address">Address:</label>
                            <textarea 
                                id="address" 
                                name="address" 
                                maxlength="255"
                                rows="3"
                            ><?php echo isset($_POST['address']) ? htmlspecialchars($_POST['address'], ENT_QUOTES, 'UTF-8') : ''; ?></textarea>
                        </div>
                        
                        <div class="form-actions">
                            <button type="submit" class="btn btn-primary">Add Student</button>
                            <a href="dashboard.php" class="btn btn-secondary">Cancel</a>
                        </div>
                    </form>
                <?php endif; ?>
            </div>
        </main>
    </div>
</body>
</html>
