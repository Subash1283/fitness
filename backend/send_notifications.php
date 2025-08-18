<?php
header('Content-Type: application/json');
require_once 'db.php';

session_start(); // Ensure session is started

// Check if user is admin
if (!isset($_SESSION['user_logged_in']) || $_SESSION['user_logged_in'] !== true || !isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    http_response_code(401);
    echo json_encode(['success' => false, 'error' => 'Unauthorized']);
    exit;
}

try {
    $target = $_POST['target'] ?? '';
    $userId = $_POST['user_id'] ?? '';
    $message = $_POST['message'] ?? '';

    if (empty($message)) {
        throw new Exception("Message cannot be empty");
    }

    $conn->begin_transaction();

    if ($target === 'all') {
        // Send to all users
        $result = $conn->query("SELECT id FROM users2");
        $successCount = 0;
        
        while ($row = $result->fetch_assoc()) {
            $stmt = $conn->prepare("INSERT INTO notifications (user_id, title, message, type, is_read, created_at) VALUES (?, 'Admin Message', ?, 'admin', 0, NOW())");
            $stmt->bind_param("is", $row['id'], $message);
            if ($stmt->execute()) {
                $successCount++;
            }
        }
        
        $conn->commit();
        echo json_encode(['success' => true, 'message' => "Notification sent to $successCount users"]);
        
    } elseif ($target === 'specific' && !empty($userId)) {
        // Send to specific user
        $userId = intval($userId);
        
        // Check if user exists
        $check = $conn->prepare("SELECT id FROM users2 WHERE id = ?");
        $check->bind_param("i", $userId);
        $check->execute();
        $result = $check->get_result();
        
        if ($result->num_rows === 0) {
            throw new Exception("User not found");
        }
        
        $stmt = $conn->prepare("INSERT INTO notifications (user_id, title, message, type, is_read, created_at) VALUES (?, 'Admin Message', ?, 'admin', 0, NOW())");
        $stmt->bind_param("is", $userId, $message);
        
        if ($stmt->execute()) {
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
