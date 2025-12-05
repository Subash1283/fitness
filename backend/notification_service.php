<?php
require_once 'db.php';

class NotificationService {
    private $conn;
    
    public function __construct($connection) {
        $this->conn = $connection;
    }
    
    /**
     * Send a notification with duplicate prevention
     * Checks if an identical notification was sent within the last 5 minutes
     */
    public function sendNotification($userId, $title, $message, $type = 'admin') {
        // Check for duplicate notification within the last 5 minutes
        if ($this->isDuplicateNotification($userId, $title, $message, $type)) {
            error_log("Duplicate notification prevented: user_id=$userId, title='$title', message='$message', type='$type'");
            return false;
        }
        
        $stmt = $this->conn->prepare("INSERT INTO notifications (user_id, title, message, type, is_read, created_at) VALUES (?, ?, ?, ?, 0, UTC_TIMESTAMP())");
        $stmt->bind_param("isss", $userId, $title, $message, $type);
        
        if ($stmt->execute()) {
            error_log("Notification sent successfully: user_id=$userId, title='$title', type='$type'");
            return true;
        } else {
            error_log("Failed to send notification: user_id=$userId, title='$title', error=" . $stmt->error);
            return false;
        }
    }
    
    /**
     * Check if an identical notification was sent recently
     * Prevents duplicate notifications within 5 minutes
     * Uses UTC time to avoid timezone issues
     */
    private function isDuplicateNotification($userId, $title, $message, $type) {
        $stmt = $this->conn->prepare("
            SELECT COUNT(*) as count 
            FROM notifications 
            WHERE user_id = ? 
            AND title = ? 
            AND message = ? 
            AND type = ? 
            AND created_at >= UTC_TIMESTAMP() - INTERVAL 5 MINUTE
        ");
        $stmt->bind_param("isss", $userId, $title, $message, $type);
        $stmt->execute();
        $result = $stmt->get_result();
        $row = $result->fetch_assoc();
        
        $isDuplicate = $row['count'] > 0;
        
        if ($isDuplicate) {
            error_log("Duplicate detected: user_id=$userId, title='$title', message='$message', type='$type'");
        }
        
        return $isDuplicate;
    }
    
    /**
     * Send notification to all users with duplicate prevention
     */
    public function sendNotificationToAll($title, $message, $type = 'admin') {
        $result = $this->conn->query("SELECT id FROM users2");
        $successCount = 0;
        
        while ($row = $result->fetch_assoc()) {
            if ($this->sendNotification($row['id'], $title, $message, $type)) {
                $successCount++;
            }
        }
        
        return $successCount;
    }
    
    /**
     * Send notification to specific user with duplicate prevention
     */
    public function sendNotificationToUser($userId, $title, $message, $type = 'admin') {
        // Validate user exists
        $check = $this->conn->prepare("SELECT id FROM users2 WHERE id = ?");
        $check->bind_param("i", $userId);
        $check->execute();
        $result = $check->get_result();
        
        if ($result->num_rows === 0) {
            throw new Exception("User not found");
        }
        
        return $this->sendNotification($userId, $title, $message, $type);
    }
}

// Global function for easy access
function sendNotification($userId, $title, $message, $type = 'admin') {
    global $conn;
    $service = new NotificationService($conn);
    return $service->sendNotification($userId, $title, $message, $type);
}

function sendNotificationToAll($title, $message, $type = 'admin') {
    global $conn;
    $service = new NotificationService($conn);
    $result = $this->conn->query("SELECT DISTINCT id FROM users2");
    $successCount = 0;
    return $service->sendNotificationToAll($title, $message, $type);
}

function sendNotificationToUser($userId, $title, $message, $type = 'admin') {
    global $conn;
    $service = new NotificationService($conn);
    return $service->sendNotificationToUser($userId, $title, $message, $type);
}
?>
