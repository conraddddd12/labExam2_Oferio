<?php
/**
 * Delete Student Page
 * Requires POST method, CSRF token, ID validation, and ownership check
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

// Validate and sanitize student ID
$student_id = isset($_GET['id']) ? filter_var($_GET['id'], FILTER_VALIDATE_INT) : null;

if (!$student_id || $student_id <= 0) {
    $error = 'Invalid student ID.';
} else {
    // Fetch student data with ownership validation
    if (isAdmin()) {
        // Admin can delete any student
        $stmt = $conn->prepare('SELECT id, name, email, created_by FROM students WHERE id = ?');
    } else {
        // Regular users can only delete their own students
        $stmt = $conn->prepare('SELECT id, name, email, created_by FROM students WHERE id = ? AND created_by = ?');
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
                $error = 'Student not found or you do not have permission to delete this student.';
            }
        } else {
            error_log('Database error: ' . $stmt->error);
            $error = 'Database error. Please try again.';
        }
        
        $stmt->close();
    }
}

// Handle delete confirmation (POST method only)
if ($student && $_SERVER['REQUEST_METHOD'] === 'POST') {
    
    // Validate CSRF token
    if (!validateCSRFToken($_POST['csrf_token'] ?? '')) {
        $error = 'Invalid request. Please try again.';
    } 
    // Validate confirmation checkbox
    elseif (empty($_POST['confirm_delete'])) {
        $error = 'You must confirm the deletion.';
    } else {
        // Prepare statement to delete student
        $stmt = $conn->prepare('DELETE FROM students WHERE id = ?');
        
        if ($stmt === false) {
            error_log('Database error: ' . $conn->error);
            $error = 'Database error. Please try again.';
        } else {
            // Bind parameters
            $stmt->bind_param('i', $student_id);
            
            // Execute statement
            if ($stmt->execute()) {
                $success = 'Student deleted successfully! Redirecting to dashboard...';
                
                // Redirect after 2 seconds
                header('Refresh: 2; URL=dashboard.php');
            } else {
                error_log('Database error: ' . $stmt->error);
                $error = 'Failed to delete student. Please try again.';
            }
            
            $stmt->close();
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
    <title>Delete Student - Student Management System</title>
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
                <h2>Delete Student</h2>
                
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
                    <div class="warning-box">
                        <p>Are you sure you want to delete the following student?</p>
                        <ul>
                            <li><strong>Name:</strong> <?php echo htmlspecialchars($student['name'], ENT_QUOTES, 'UTF-8'); ?></li>
                            <li><strong>Email:</strong> <?php echo htmlspecialchars($student['email'], ENT_QUOTES, 'UTF-8'); ?></li>
                        </ul>
                        <p class="warning-text">This action cannot be undone.</p>
                    </div>
                    
                    <form method="POST" action="">
                        <?php echo getCSRFInput(); ?>
                        
                        <div class="form-group">
                            <label>
                                <input type="checkbox" name="confirm_delete" value="1" required>
                                I confirm I want to permanently delete this student
                            </label>
                        </div>
                        
                        <div class="form-actions">
                            <button type="submit" class="btn btn-danger">Delete Student</button>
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
