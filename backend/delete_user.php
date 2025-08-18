<?php
header('Content-Type: application/json');
require_once 'db.php';

session_start();

// Check if user is logged in and is an admin
if (!isset($_SESSION['user_logged_in']) || $_SESSION['role'] !== 'admin') {
    http_response_code(401);
    echo json_encode(['success' => false, 'error' => 'Unauthorized']);
    exit;
}

try {
    $input = json_decode(file_get_contents('php://input'), true);
    $userId = intval($input['id'] ?? 0);

    if ($userId <= 0) {
        throw new Exception("Invalid user ID provided.");
    }

    // Prevent an admin from deleting their own account
    if ($userId == $_SESSION['user_id']) {
        http_response_code(400); // Bad Request
        echo json_encode(['success' => false, 'error' => 'You cannot delete active account.']);
        exit;
    }

    // Start a transaction
    $conn->begin_transaction();

    try {
        // Delete the user
        $stmt = $conn->prepare("DELETE FROM users2 WHERE id = ?");
        $stmt->bind_param("i", $userId);

        if ($stmt->execute()) {
            // If the deletion is successful, commit the transaction
            $conn->commit();
            echo json_encode(['success' => true, 'message' => 'User deleted successfully.']);
        } else {
            // If deletion fails, throw an exception to trigger a rollback
            throw new Exception("Failed to delete user.");
        }

        $stmt->close();

    } catch (Exception $e) {
        // If anything goes wrong, roll back the transaction
        $conn->rollback();
        // Log the detailed error for debugging
        error_log("User deletion transaction failed: " . $e->getMessage());
        throw new Exception("Database operation failed during user deletion.");
    }

} catch (Exception $e) {
    http_response_code(500);
    // Provide a generic error to the client, but the specific error is logged
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}

$conn->close();
?>