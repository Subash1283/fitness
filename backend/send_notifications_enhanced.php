<?php
// header('Content-Type: application/json');
// header('Cache-Control: no-cache, no-store, must-revalidate');
// header('Pragma: no-cache');
// header('Expires: 0');
// require_once 'db.php';
// require_once 'notification_service.php';

session_start();

// Check if user is admin
if (!isset($_SESSION['user_logged_in']) || $_SESSION['user_logged_in'] !== true || !isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    http_response_code(401);
    echo json_encode(['success' => false, 'error' => 'Unauthorized']);
    exit;
}

try {
    // Get JSON input
    $input = json_decode(file_get_contents('php://input'), true);
    
    $target = $input['target'] ?? '';
    $userId = $input['user_id'] ?? '';
    $type = $input['type'] ?? 'admin';
    $title = $input['title'] ?? 'Admin Message';
    $message = $input['message'] ?? '';

    if (empty($title) || empty($message)) {
        throw new Exception("Title and message cannot be empty");
    }

    $conn->begin_transaction();
    $service = new NotificationService($conn);

    if ($target === 'all') {
        // Send to all users using the service
    error_log("Sending notification: title='$title', message='$message', type='$type'");
    $successCount = $service->sendNotificationToAll($title, $message, $type);
        
        $conn->commit();
        echo json_encode(['success' => true, 'message' => "Notification sent to $successCount users"]);
        
    } elseif ($target === 'specific' && !empty($userId)) {
        // Send to specific user using the service
        $userId = intval($userId);
        
        if ($service->sendNotificationToUser($userId, $title, $message, $type)) {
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
