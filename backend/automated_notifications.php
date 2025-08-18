<?php
require_once 'db.php';

// Define the message to send
$message = "Time to workout, meet your diet plan! Your account has been verified.";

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

$conn->close();
?>
