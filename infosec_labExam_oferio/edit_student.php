<?php
/**
 * Edit Student Page
 * Secure form with CSRF protection, ID validation, and ownership check
 */

require_once 'db.php';
require_once 'auth_check.php';
require_once 'csrf.php';

// Require login
requireLogin();

$error = '';
$success = '';
$username = getCurrentUsername();
$user_id = getCurrentUserId();
$student = null;

// Validate and sanitize student ID from URL
$student_id = isset($_GET['id']) ? filter_var($_GET['id'], FILTER_VALIDATE_INT) : null;

if (!$student_id || $student_id <= 0) {
    $error = 'Invalid student ID.';
} else {
    // Fetch student data with ownership validation
    if (isAdmin()) {
        // Admin can edit any student
        $stmt = $conn->prepare('SELECT id, name, email, phone, address, created_by FROM students WHERE id = ?');
    } else {
        // Regular users can only edit their own students
        $stmt = $conn->prepare('SELECT id, name, email, phone, address, created_by FROM students WHERE id = ? AND created_by = ?');
    }
    
    if ($stmt === false) {
        error_log('Database error: ' . $conn->error);
        $error = 'Database error. Please try again.';
    } else {
        if (isAdmin()) {
            $stmt->bind_param('i', $student_id);
        } else {
            $stmt->bind_param('ii', $student_id, $user_id);
        }
        
        if ($stmt->execute()) {
            $result = $stmt->get_result();
            
            if ($result->num_rows === 1) {
                $student = $result->fetch_assoc();
            } else {
                $error = 'Student not found or you do not have permission to edit this student.';
            }
        } else {
            error_log('Database error: ' . $stmt->error);
            $error = 'Database error. Please try again.';
        }
        
        $stmt->close();
    }
}

// Handle form submission
if ($student && $_SERVER['REQUEST_METHOD'] === 'POST') {
    
    // Validate CSRF token
    if (!validateCSRFToken($_POST['csrf_token'] ?? '')) {
        $error = 'Invalid request. Please try again.';
    } else {
        
        // Get and validate input
        $name = isset($_POST['name']) ? trim($_POST['name']) : '';
        $email = isset($_POST['email']) ? trim($_POST['email']) : '';
        $phone = isset($_POST['phone']) ? trim($_POST['phone']) : '';
        $address = isset($_POST['address']) ? trim($_POST['address']) : '';
        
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
        // Validate phone
        elseif (!empty($phone) && !preg_match('/^[0-9\s\-\+\(\)]+$/', $phone)) {
            $error = 'Invalid phone number format.';
        } elseif (!empty($phone) && strlen($phone) > 20) {
            $error = 'Phone number must not exceed 20 characters.';
        }
        // Validate address
        elseif (!empty($address) && strlen($address) > 255) {
            $error = 'Address must not exceed 255 characters.';
        } else {
            // Prepare statement to update student
            $stmt = $conn->prepare('
                UPDATE students 
                SET name = ?, email = ?, phone = ?, address = ? 
                WHERE id = ?
            ');
            
            if ($stmt === false) {
                error_log('Database error: ' . $conn->error);
                $error = 'Database error. Please try again.';
            } else {
                // Bind parameters
                $stmt->bind_param('ssssi', $name, $email, $phone, $address, $student_id);
                
                // Execute statement
                if ($stmt->execute()) {
                    $success = 'Student updated successfully!';
                    
                    // Update local student array
                    $student['name'] = $name;
                    $student['email'] = $email;
                    $student['phone'] = $phone;
                    $student['address'] = $address;
                    
                    // Redirect after 2 seconds
                    header('Refresh: 2; URL=dashboard.php');
                } else {
                    error_log('Database error: ' . $stmt->error);
                    $error = 'Failed to update student. Please try again.';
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
    <title>Edit Student - Student Management System</title>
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
                <h2>Edit Student</h2>
                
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
                
                <?php if ($student && empty($success)): ?>
                    <form method="POST" action="">
                        <?php echo getCSRFInput(); ?>
                        
                        <div class="form-group">
                            <label for="name">Student Name: <span class="required">*</span></label>
                            <input 
                                type="text" 
                                id="name" 
                                name="name" 
                                value="<?php echo htmlspecialchars($student['name'], ENT_QUOTES, 'UTF-8'); ?>"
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
                                value="<?php echo htmlspecialchars($student['email'], ENT_QUOTES, 'UTF-8'); ?>"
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
                                value="<?php echo htmlspecialchars($student['phone'] ?? '', ENT_QUOTES, 'UTF-8'); ?>"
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
                            ><?php echo htmlspecialchars($student['address'] ?? '', ENT_QUOTES, 'UTF-8'); ?></textarea>
                        </div>
                        
                        <div class="form-actions">
                            <button type="submit" class="btn btn-primary">Update Student</button>
                            <a href="dashboard.php" class="btn btn-secondary">Cancel</a>
                        </div>
                    </form>
                <?php elseif (!$student && empty($success)): ?>
                    <p>Cannot load student. Please try again.</p>
                    <a href="dashboard.php" class="btn btn-secondary">Back to Dashboard</a>
                <?php endif; ?>
            </div>
        </main>
    </div>
</body>
</html>
