<?php
header('Content-Type: application/json');
require_once 'db.php';
session_start();
error_log("Session Variables: " . print_r($_SESSION, true)); // Log session variables

error_log("Session Variables in admin_user_api: " . print_r($_SESSION, true));
// Check if user is logged in and has admin role
if (!isset($_SESSION['user_logged_in']) || $_SESSION['user_logged_in'] !== true) {
    http_response_code(401);
    echo json_encode(['success' => false, 'error' => 'Not logged in']);
    exit;
}

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    http_response_code(403);
    echo json_encode(['success' => false, 'error' => 'Admin access required']);
    exit;
}

$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? '';

try {
    if ($method === 'GET') {
        if ($action === 'get_users') {
            $query = "SELECT id, username, email, COALESCE(age,0) as age,
                      COALESCE(weight,0) as weight, COALESCE(gender,'N/A') as gender,
                      COALESCE(is_verified,0) as is_verified, COALESCE(approved,0) as approved,
                      COALESCE(status,'pending') as status, COALESCE(created_at,NOW()) as created_at
                      FROM users2 ORDER BY id DESC";
            $result = $conn->query($query);
            $users = [];
            while($row = $result->fetch_assoc()){
                $row['id'] = intval($row['id']);
                $row['age'] = intval($row['age']);
                $row['weight'] = floatval($row['weight']);
                $row['is_verified'] = intval($row['is_verified']);
                $row['approved'] = intval($row['approved']);
                $users[] = $row;
            }
            echo json_encode(['success'=>true,'users'=>$users]);
            exit;
        }
    }

    if ($method === 'POST') {
        $data = json_decode(file_get_contents('php://input'), true);
        $userId = intval($data['id'] ?? 0);
        if($userId <= 0) throw new Exception("Invalid user ID");

        switch($action) {
            case 'update_user':
                $username = trim($data['username']);
                $email = trim($data['email']);
                $age = intval($data['age']);
                $weight = floatval($data['weight']);
                $gender = $data['gender'];
                $stmt = $conn->prepare("UPDATE users2 SET username=?, email=?, age=?, weight=?, gender=? WHERE id=?");
                $stmt->bind_param("ssidsi", $username,$email,$age,$weight,$gender,$userId);
                $stmt->execute();
                echo json_encode(['success'=>true,'message'=>'User updated successfully']); exit;

            case 'verify_user':
                $stmt = $conn->prepare("UPDATE users2 SET is_verified=1 WHERE id=?");
                $stmt->bind_param("i",$userId); 
                if (!$stmt->execute()) {
                    error_log("SQL Error: " . $stmt->error);
                    throw new Exception("Failed to approve user");
                }
                sendNotification($userId,'Account Verified','Your account has been verified by admin.');
                echo json_encode(['success'=>true,'message'=>'User verified successfully']); exit;

            case 'approve_user':
                $stmt = $conn->prepare("UPDATE users2 SET approved=1, status='active' WHERE id=?");
                $stmt->bind_param("i",$userId); 
                if (!$stmt->execute()) {
                    error_log("SQL Error: " . $stmt->error);
                    throw new Exception("Failed to approve user");
                }
                sendNotification($userId,'Account Approved','Your account has been approved by admin.');
                echo json_encode(['success'=>true,'message'=>'User approved successfully']); exit;

            case 'activate_user':
                $stmt = $conn->prepare("UPDATE users2 SET status='active' WHERE id=?");
                $stmt->bind_param("i",$userId); 
                if (!$stmt->execute()) {
                    throw new Exception("SQL Error: " . $stmt->error);
                }
                sendNotification($userId,'Account Activated','Your account has been activated by admin.');
                echo json_encode(['success'=>true,'message'=>'User activated successfully']); exit;
        }
    }

    if($method === 'DELETE'){
        $userId = intval($_GET['id'] ?? 0);
        if($userId <= 0) throw new Exception("Invalid user ID");
        $stmt = $conn->prepare("DELETE FROM users2 WHERE id=?");
        $stmt->bind_param("i",$userId); 
        if (!$stmt->execute()) {
            throw new Exception("SQL Error: " . $stmt->error);
        }
        echo json_encode(['success'=>true,'message'=>'User deleted successfully']); exit;
    }

} catch(Exception $e){
    http_response_code(500);
    echo json_encode(['success'=>false,'error'=>$e->getMessage()]);
}

// Send notification
function sendNotification($userId,$title,$message){
    global $conn;
    $stmt = $conn->prepare("INSERT INTO notifications (user_id,title,message,type,is_read,created_at) VALUES (?,?,?, 'admin',0,NOW())");
    $stmt->bind_param("iss",$userId,$title,$message);
    $stmt->execute();
}
?>
