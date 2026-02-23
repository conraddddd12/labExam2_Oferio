<?php
/**
 * Dashboard
 * Shows logged-in user information and list of students
 */

require_once 'db.php';
require_once 'auth_check.php';
require_once 'csrf.php';

// Require login
requireLogin();

$username = getCurrentUsername();
$role = getCurrentUserRole();
$user_id = getCurrentUserId();
$students = array();

// Fetch students based on role
if (isAdmin()) {
    // Admins can see all students
    $stmt = $conn->prepare('
        SELECT s.id, s.name, s.email, s.phone, s.created_by, u.username as created_by_username, s.created_at 
        FROM students s 
        JOIN users u ON s.created_by = u.id 
        ORDER BY s.created_at DESC
    ');
} else {
    // Regular users can only see their own students
    $stmt = $conn->prepare('
        SELECT s.id, s.name, s.email, s.phone, s.created_by, u.username as created_by_username, s.created_at 
        FROM students s 
        JOIN users u ON s.created_by = u.id 
        WHERE s.created_by = ? 
        ORDER BY s.created_at DESC
    ');
    $stmt->bind_param('i', $user_id);
}

if ($stmt && $stmt->execute()) {
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $students[] = $row;
    }
    $stmt->close();
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#1e40af">
    <title>Dashboard - Student Management System</title>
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
                    <span>Role: <strong><?php echo htmlspecialchars($role, ENT_QUOTES, 'UTF-8'); ?></strong></span>
                    <a href="logout.php" class="btn btn-danger">Logout</a>
                </div>
            </div>
        </header>
        
        <main class="content">
            <div class="action-bar">
                <h2>Students</h2>
                <a href="add_student.php" class="btn btn-success">Add New Student</a>
            </div>
            
            <?php if (count($students) > 0): ?>
                <table class="table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Name</th>
                            <th>Email</th>
                            <th>Phone</th>
                            <th>Added By</th>
                            <th>Date Added</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($students as $student): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($student['id'], ENT_QUOTES, 'UTF-8'); ?></td>
                                <td><?php echo htmlspecialchars($student['name'], ENT_QUOTES, 'UTF-8'); ?></td>
                                <td><?php echo htmlspecialchars($student['email'], ENT_QUOTES, 'UTF-8'); ?></td>
                                <td><?php echo htmlspecialchars($student['phone'] ?? 'N/A', ENT_QUOTES, 'UTF-8'); ?></td>
                                <td><?php echo htmlspecialchars($student['created_by_username'], ENT_QUOTES, 'UTF-8'); ?></td>
                                <td><?php echo htmlspecialchars(date('Y-m-d H:i', strtotime($student['created_at'])), ENT_QUOTES, 'UTF-8'); ?></td>
                                <td>
                                    <a href="edit_student.php?id=<?php echo htmlspecialchars($student['id'], ENT_QUOTES, 'UTF-8'); ?>" class="btn btn-small btn-primary">Edit</a>
                                    <a href="delete_student.php?id=<?php echo htmlspecialchars($student['id'], ENT_QUOTES, 'UTF-8'); ?>" class="btn btn-small btn-danger">Delete</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <div class="alert alert-info">
                    No students found. <a href="add_student.php">Add your first student</a>.
                </div>
            <?php endif; ?>
        </main>
    </div>
</body>
</html>
