<?php
// admin_user_management.php - Handles admin user management operations (CRUD)
require_once 'db.php';

header('Content-Type: application/json');
session_start();

// Allow only admins
if (!$_SESSION['user_logged_in'] || $_SESSION['role'] !== 'admin') {
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? '';

try {
    switch ($method) {
        case 'GET':
            // Get all users
            if ($action === 'get_users') {
                $result = $conn->query("SELECT id, username, email, age, weight, gender, is_verified, approved, status, created_at FROM users2 ORDER BY id DESC");
                $users = $result->fetch_all(MYSQLI_ASSOC);
                echo json_encode(['success' => true, 'users' => $users]);
            }

            // Get single user
            if ($action === 'get_user') {
                $userId = intval($_GET['id'] ?? 0);
                $stmt = $conn->prepare("SELECT id, username, email, age, weight, gender, is_verified, approved, status, created_at FROM users2 WHERE id = ?");
                $stmt->bind_param("i", $userId);
                $stmt->execute();
                $result = $stmt->get_result();
                echo json_encode(['success' => true, 'user' => $result->fetch_assoc()]);
            }
            break;

        case 'POST':
            // Update user
            if ($action === 'update_user') {
                $userId   = intval($_POST['id']);
                $username = trim($_POST['username']);
                $email    = trim($_POST['email']);
                $age      = intval($_POST['age']);
                $weight   = floatval($_POST['weight']);
                $gender   = $_POST['gender'];

                $stmt = $conn->prepare("UPDATE users2 SET username=?, email=?, age=?, weight=?, gender=? WHERE id=?");
                $stmt->bind_param("ssidsi", $username, $email, $age, $weight, $gender, $userId);
                $stmt->execute();
                echo json_encode(['success' => true, 'message' => 'User updated']);
            }
            break;

        case 'DELETE':
            // Delete user
            if ($action === 'delete_user') {
                $userId = intval($_GET['id']);
                $stmt = $conn->prepare("DELETE FROM users2 WHERE id=?");
                $stmt->bind_param("i", $userId);
                $stmt->execute();
                echo json_encode(['success' => true, 'message' => 'User deleted']);
            }
            break;

        case 'PUT':
            // Parse input
            parse_str(file_get_contents("php://input"), $data);

            $userId = intval($data['id'] ?? 0);

            if ($action === 'verify_user') {
                $stmt = $conn->prepare("UPDATE users2 SET is_verified=1 WHERE id=?");
                $stmt->bind_param("i", $userId);
                $stmt->execute();
                echo json_encode(['success' => true, 'message' => 'User verified']);
            }

            if ($action === 'approve_user') {
                $stmt = $conn->prepare("UPDATE users2 SET approved=1 WHERE id=?");
                $stmt->bind_param("i", $userId);
                $stmt->execute();
                echo json_encode(['success' => true, 'message' => 'User approved']);
            }

            if ($action === 'activate_user') {
                $stmt = $conn->prepare("UPDATE users2 SET status='active' WHERE id=?");
                $stmt->bind_param("i", $userId);
                $stmt->execute();
                echo json_encode(['success' => true, 'message' => 'User activated']);
            }
            break;
    }
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}

$conn->close();
?>
