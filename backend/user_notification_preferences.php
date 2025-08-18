<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
session_start();

require_once 'db.php'; // Database connection

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

$userId = $_SESSION['user_id'];
$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    // Fetch user notification preferences
    $stmt = $conn->prepare("SELECT water_reminder_time, exercise_reminder_time FROM user_notification_preferences WHERE user_id = ?");
    $stmt->bind_param("i", $userId);
    $stmt->execute();
    $result = $stmt->get_result();
    $prefs = $result->fetch_assoc();

    if ($prefs) {
        echo json_encode(['preferences' => $prefs]);
    } else {
        // No preferences set yet
        echo json_encode(['preferences' => null]);
    }
    exit;
} elseif ($method === 'POST') {
    // Save or update user notification preferences
    $input = json_decode(file_get_contents('php://input'), true);
    if (!isset($input['water_reminder_time']) || !isset($input['exercise_reminder_time'])) {
        http_response_code(400);
        echo json_encode(['error' => 'Missing water_reminder_time or exercise_reminder_time']);
        exit;
    }
    $waterTime = $input['water_reminder_time'];
    $exerciseTime = $input['exercise_reminder_time'];

    // Check if preferences exist
    $stmt = $conn->prepare("SELECT id FROM user_notification_preferences WHERE user_id = ?");
    $stmt->bind_param("i", $userId);
    $stmt->execute();
    $result = $stmt->get_result();
    $existing = $result->fetch_assoc();

    if ($existing) {
        // Update
        $stmt = $conn->prepare("UPDATE user_notification_preferences SET water_reminder_time = ?, exercise_reminder_time = ? WHERE id = ?");
        $stmt->bind_param("ssi", $waterTime, $exerciseTime, $existing['id']);
        $stmt->execute();
    } else {
        // Insert
        $stmt = $conn->prepare("INSERT INTO user_notification_preferences (user_id, water_reminder_time, exercise_reminder_time) VALUES (?, ?, ?)");
        $stmt->bind_param("iss", $userId, $waterTime, $exerciseTime);
        $stmt->execute();
    }
    echo json_encode(['success' => true]);
    exit;
} else {
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed']);
    exit;
}
?>
