<?php
header('Content-Type: application/json');
session_start();
require_once 'db.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

$userId = $_SESSION['user_id'];

// Only accept POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed']);
    exit;
}

// Get POST data
$input = json_decode(file_get_contents('php://input'), true);
if (!$input) {
    http_response_code(400);
    echo json_encode(['error' => 'Invalid JSON']);
    exit;
}

$duration = isset($input['duration']) ? floatval($input['duration']) : null; // in minutes
$calories = isset($input['calories']) ? floatval($input['calories']) : null;

if ($duration === null || $calories === null) {
    http_response_code(400);
    echo json_encode(['error' => 'Duration and calories are required']);
    exit;
}

// Check if record exists for today
$today = date('Y-m-d');
$stmt = $conn->prepare("SELECT id FROM workout_stats WHERE user_id = ? AND workout_date = ?");
$stmt->bind_param("is", $userId, $today);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows > 0) {
    // Update existing record
    $row = $result->fetch_assoc();
    $statId = $row['id'];
    $stmtUpdate = $conn->prepare("UPDATE workout_stats SET duration = ?, calories_burned = ? WHERE id = ?");
    $stmtUpdate->bind_param("dii", $duration, $calories, $statId);
    if ($stmtUpdate->execute()) {
        echo json_encode(['success' => true, 'message' => 'Workout stats updated']);
    } else {
        http_response_code(500);
            error_log("Failed to update workout stats: " . $stmtUpdate->error);
            echo json_encode(['error' => 'Failed to update workout stats']);
    }
    $stmtUpdate->close();
} else {
    // Insert new record
    $stmtInsert = $conn->prepare("INSERT INTO workout_stats (user_id, workout_date, duration, calories_burned) VALUES (?, ?, ?, ?)");
    $stmtInsert->bind_param("isdd", $userId, $today, $duration, $calories);
    if ($stmtInsert->execute()) {
        echo json_encode(['success' => true, 'message' => 'Workout stats saved']);
    } else {
        http_response_code(500);
        echo json_encode(['error' => 'Failed to save workout stats']);
    }
    $stmtInsert->close();
}

$stmt->close();
$conn->close();
?>
