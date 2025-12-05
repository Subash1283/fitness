<?php
require_once 'db.php';
require_once 'notification_service.php';

// Define the message to send
$message = "Time to workout, meet your diet plan! Your account has been verified.";

try {
    $conn->begin_transaction();
    $service = new NotificationService($conn);
    
    // Send to all users using the notification service with duplicate prevention
    $successCount = $service->sendNotificationToAll('Admin Message', $message, 'admin');
    
    $conn->commit();
    echo json_encode(['success' => true, 'message' => "Notification sent to $successCount users"]);
    
} catch (Exception $e) {
    $conn->rollback();
    error_log("Automated notification error: " . $e->getMessage());
    echo json_encode(['success' => false, 'error' => 'Failed to send notifications: ' . $e->getMessage()]);
}

$conn->close();
?>
