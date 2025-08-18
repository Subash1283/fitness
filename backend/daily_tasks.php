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
    // Fetch user daily tasks for today
    $today = date('Y-m-d');
    $stmt = $conn->prepare("SELECT id, task_description, is_completed FROM daily_tasks WHERE user_id = ? AND task_date = ?");
    $stmt->bind_param("is", $userId, $today);
    $stmt->execute();
    $result = $stmt->get_result();
    $tasks = [];
    while ($row = $result->fetch_assoc()) {
        $tasks[] = $row;
    }
    echo json_encode(['tasks' => $tasks]);
    exit;
} elseif ($method === 'POST') {
    // Add a new daily task
    $input = json_decode(file_get_contents('php://input'), true);
    if (!isset($input['task_description']) || empty($input['task_description'])) {
        http_response_code(400);
        echo json_encode(['error' => 'Task description is required']);
        exit;
    }
    
    $taskDescription = trim($input['task_description']);
    $today = date('Y-m-d');
    
    // Check if task already exists for today
    $stmt = $conn->prepare("SELECT id FROM daily_tasks WHERE user_id = ? AND task_description = ? AND task_date = ?");
    $stmt->bind_param("iss", $userId, $taskDescription, $today);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        http_response_code(400);
        echo json_encode(['error' => 'Task already exists for today']);
        exit;
    }
    
    // Insert new task
    $stmt = $conn->prepare("INSERT INTO daily_tasks (user_id, task_description, task_date) VALUES (?, ?, ?)");
    $stmt->bind_param("iss", $userId, $taskDescription, $today);
    
    if ($stmt->execute()) {
        echo json_encode([
            'success' => true,
            'task_id' => $stmt->insert_id,
            'message' => 'Task added successfully'
        ]);
    } else {
        http_response_code(500);
        echo json_encode(['error' => 'Failed to add task']);
    }
    exit;
} elseif ($method === 'PUT') {
    // Update task completion status
    $input = json_decode(file_get_contents('php://input'), true);
    if (!isset($input['task_id']) || !isset($input['is_completed'])) {
        http_response_code(400);
        echo json_encode(['error' => 'Task ID and completion status are required']);
        exit;
    }
    
    $taskId = $input['task_id'];
    $isCompleted = $input['is_completed'] ? 1 : 0;
    $today = date('Y-m-d');
    
    // Update task completion status
    $stmt = $conn->prepare("UPDATE daily_tasks SET is_completed = ? WHERE id = ? AND user_id = ? AND task_date = ?");
    $stmt->bind_param("iiis", $isCompleted, $taskId, $userId, $today);
    
    if ($stmt->execute()) {
        if ($stmt->affected_rows > 0) {
            echo json_encode([
                'success' => true,
                'message' => 'Task updated successfully'
            ]);
        } else {
            http_response_code(404);
            echo json_encode(['error' => 'Task not found']);
        }
    } else {
        http_response_code(500);
        echo json_encode(['error' => 'Failed to update task']);
    }
    exit;
} elseif ($method === 'DELETE') {
    // Delete a task
    $input = json_decode(file_get_contents('php://input'), true);
    if (!isset($input['task_id'])) {
        http_response_code(400);
        echo json_encode(['error' => 'Task ID is required']);
        exit;
    }
    
    $taskId = $input['task_id'];
    $today = date('Y-m-d');
    
    // Delete task
    $stmt = $conn->prepare("DELETE FROM daily_tasks WHERE id = ? AND user_id = ? AND task_date = ?");
    $stmt->bind_param("iis", $taskId, $userId, $today);
    
    if ($stmt->execute()) {
        if ($stmt->affected_rows > 0) {
            echo json_encode([
                'success' => true,
                'message' => 'Task deleted successfully'
            ]);
        } else {
            http_response_code(404);
            echo json_encode(['error' => 'Task not found']);
        }
    } else {
        http_response_code(500);
        echo json_encode(['error' => 'Failed to delete task']);
    }
    exit;
} else {
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed']);
    exit;
}
?>
