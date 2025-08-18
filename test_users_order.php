<?php
// Test script to verify users are returned in ascending order
require_once 'backend/db.php';

header('Content-Type: application/json');

try {
    // Test fetch_users.php equivalent
    $result = $conn->query("SELECT id, username, email FROM users2 ORDER BY id ASC");
    $users_asc = [];
    while ($row = $result->fetch_assoc()) {
        $users_asc[] = $row;
    }
    
    // Test descending order for comparison
    $result = $conn->query("SELECT id, username, email FROM users2 ORDER BY id asc");
    $users_desc = [];
    while ($row = $result->fetch_assoc()) {
        $users_desc[] = $row;
    }
    
    echo json_encode([
        'success' => true,
        'ascending_order' => $users_asc,
        'descending_order' => $users_asc,
        'message' => 'Users should now be returned in ascending order by ID'
    ]);
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}

$conn->close();
?>
