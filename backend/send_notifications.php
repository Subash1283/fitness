<?php
header('Content-Type: application/json');
require_once 'db.php';
require_once 'notification_service.php';

session_start(); // Ensure session is started

// Log session variables for debugging
error_log("Session Variables: " . print_r($_SESSION, true));

// Check if user is admin
if (!isset($_SESSION['user_logged_in']) || $_SESSION['user_logged_in'] !== true || !isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    http_response_code(401);
    echo json_encode(['success' => false, 'error' => 'Unauthorized']);
    exit;
}

try {
    $target = $_POST['target'] ?? ''; 
    error_log("Notification target: $target"); // Log the target
    $userId = $_POST['user_id'] ?? '';
    $message = $_POST['message'] ?? '';

    if (empty($message)) {
        throw new Exception("Message cannot be empty");
    }

    $conn->begin_transaction();
    $service = new NotificationService($conn);

    if ($target === 'all') {
        // Send to all users using the service
        $successCount = $service->sendNotificationToAll('Admin Message', $message, 'admin');
        
        $conn->commit();
        echo json_encode(['success' => true, 'message' => "Notification sent to $successCount users"]);
        
    } elseif ($target === 'specific' && !empty($userId)) {
        // Send to specific user using the service
        $userId = intval($userId);
        
        if ($service->sendNotificationToUser($userId, 'Admin Message', $message, 'admin')) {
            $conn->commit();
            echo json_encode(['success' => true, 'message' => 'Notification sent successfully']);
        } else {
            throw new Exception("Failed to send notification");
        }
    } else {
        throw new Exception("Invalid target or missing user ID");
    }

} catch (Exception $e) {
    $conn->rollback();
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}

$conn->close();
?>
