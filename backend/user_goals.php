<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
session_start();

require_once 'db.php'; // Assuming db.php has database connection

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

$userId = $_SESSION['user_id'];
$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    // Fetch user goals
    $stmt = $conn->prepare("SELECT goal_type, goal_value FROM user_goals WHERE user_id = ?");
    $stmt->bind_param("i", $userId);
    $stmt->execute();
    $result = $stmt->get_result();
    $goals = [];
    while ($row = $result->fetch_assoc()) {
        $goals[] = $row;
    }
    echo json_encode(['goals' => $goals]);
    exit;
} elseif ($method === 'POST') {
    // Save or update user goal
    $input = json_decode(file_get_contents('php://input'), true);
    if (!isset($input['goal_type']) || !isset($input['goal_value'])) {
        http_response_code(400);
        echo json_encode(['error' => 'Missing goal_type or goal_value']);
        exit;
    }
    $goalType = $input['goal_type'];
    $goalValue = $input['goal_value'];

    // Check if goal exists
    $stmt = $conn->prepare("SELECT id FROM user_goals WHERE user_id = ? AND goal_type = ?");
    $stmt->bind_param("is", $userId, $goalType);
    $stmt->execute();
    $result = $stmt->get_result();
    $existing = $result->fetch_assoc();

    if ($existing) {
        // Update
        $stmt = $conn->prepare("UPDATE user_goals SET goal_value = ? WHERE id = ?");
        $stmt->bind_param("si", $goalValue, $existing['id']);
        $stmt->execute();
    } else {
        // Insert
        $stmt = $conn->prepare("INSERT INTO user_goals (user_id, goal_type, goal_value) VALUES (?, ?, ?)");
        $stmt->bind_param("iss", $userId, $goalType, $goalValue);
        $stmt->execute();
    }
    echo json_encode(['success' => true]);
    exit;
} elseif ($method === 'DELETE') {
    // Delete user goal
    $input = json_decode(file_get_contents('php://input'), true);
    if (!isset($input['goal_type'])) {
        http_response_code(400);
        echo json_encode(['error' => 'Missing goal_type']);
        exit;
    }
    $goalType = $input['goal_type'];

    $stmt = $conn->prepare("DELETE FROM user_goals WHERE user_id = ? AND goal_type = ?");
    $stmt->bind_param("is", $userId, $goalType);
    if ($stmt->execute()) {
        echo json_encode(['success' => true]);
    } else {
        http_response_code(500);
        echo json_encode(['error' => 'Failed to delete goal']);
    }
    exit;
} else {
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed']);
    exit;
}
?>
