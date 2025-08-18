<?php
header('Content-Type: application/json');
require_once 'db.php';

session_start();
error_log("Session Variables: " . print_r($_SESSION, true)); // Log session variables

error_log("Session Variables in verify_user: " . print_r($_SESSION, true));
// Check if user is logged in and is admin
if (!isset($_SESSION['user_logged_in']) || $_SESSION['role'] !== 'admin') {
    http_response_code(401);
    echo json_encode(['success' => false, 'error' => 'Unauthorized']);
    exit;
}

try {
    $data = json_decode(file_get_contents('php://input'), true);
    $userId = intval($data['id'] ?? 0);
    
    if ($userId <= 0) {
        throw new Exception("Invalid user ID");
    }

    $stmt = $conn->prepare("UPDATE users2 SET is_verified = 1 WHERE id = ?");
    $stmt->bind_param("i", $userId);
    
    if ($stmt->execute()) {
        // Send notification to user
        $notificationStmt = $conn->prepare("INSERT INTO notifications (user_id, title, message, type, is_read, created_at) VALUES (?, ?, ?, 'admin', 0, NOW())");
        $title = "Account Verified";
        $message = "Your account has been verified by the admin.";
        $notificationStmt->bind_param("iss", $userId, $title, $message);
        $notificationStmt->execute();
        
        echo json_encode(['success' => true, 'message' => 'User verified successfully']);
    } else {
        throw new Exception("Failed to verify user");
    }
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
?>
