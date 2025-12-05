<?php
header('Content-Type: application/json');
require_once 'db.php';

session_start();

try {
    $data = json_decode(file_get_contents('php://input'), true);
    $username = trim($data['username'] ?? '');
    $password = trim($data['password'] ?? '');

    if (empty($username) || empty($password)) {
        throw new Exception("Username and password are required");
    }

    // For now, use hardcoded admin credentials
    // In production, this should be stored securely in database
    $admin_username = 'admin';
    $admin_password = 'password'; // Use password_hash() in production

    if ($username === $admin_username && $password === $admin_password) {
        // Set admin session
        $_SESSION['user_logged_in'] = true;
        $_SESSION['role'] = 'admin';
        $_SESSION['username'] = $username;

        echo json_encode(['success' => true, 'message' => 'Login successful']);
    } else {
        throw new Exception("Invalid username or password");
    }

} catch (Exception $e) {
    http_response_code(401);
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
?>
