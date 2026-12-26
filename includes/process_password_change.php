<?php
require_once 'config.php';
header('Content-Type: application/json; charset=utf-8');

// Check if user is logged in
if (!isset($_SESSION['user_id']) || !isset($_SESSION['logged_in'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Please log in to change your password.']);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    header('Allow: POST');
    echo json_encode(['success' => false, 'message' => 'Method not allowed.']);
    exit();
}
require_csrf_token();

$user_id = (int) $_SESSION['user_id'];
$current_password = (string) ($_POST['current_password'] ?? '');
$new_password = (string) ($_POST['new_password'] ?? '');
$confirm_password = (string) ($_POST['confirm_password'] ?? '');
    
    // Validate inputs
if (empty($current_password) || empty($new_password) || empty($confirm_password)) {
    http_response_code(422);
    echo json_encode(['success' => false, 'message' => 'All fields are required.']);
    exit();
}
    
    // Check if new passwords match
if ($new_password !== $confirm_password) {
    http_response_code(422);
    echo json_encode(['success' => false, 'message' => 'New passwords do not match.']);
    exit();
}
if (strlen($new_password) < 8) {
    http_response_code(422);
    echo json_encode(['success' => false, 'message' => 'New password must be at least 8 characters long.']);
    exit();
}
    
    // Verify current password
$stmt = $conn->prepare('SELECT password FROM users WHERE id = ?');
$stmt->bind_param('i', $user_id);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();
    
$stmt->close();
if (!$user || !password_verify($current_password, $user['password'])) {
    http_response_code(422);
    echo json_encode(['success' => false, 'message' => 'Current password is incorrect.']);
    exit();
}
    
    // Update password
$hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
$update_stmt = $conn->prepare('UPDATE users SET password = ? WHERE id = ?');
$update_stmt->bind_param('si', $hashed_password, $user_id);
    
if ($update_stmt->execute()) {
    session_regenerate_id(true);
    echo json_encode(['success' => true, 'message' => 'Password updated successfully.']);
} else {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Error updating password. Please try again.']);
}

$update_stmt->close();
exit();
?> 