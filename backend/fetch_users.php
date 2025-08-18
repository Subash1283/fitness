<?php
// fetch_users.php
// This script fetches users from the users2 table

require_once 'db.php';

header('Content-Type: application/json');

try {
    // Check if required columns exist
    $checkColumnsQuery = "SHOW COLUMNS FROM users2 LIKE 'is_verified'";
    $checkResult = $conn->query($checkColumnsQuery);
    
    // Build the SQL query based on available columns
$columns = "username, email"; // Only fetching username and email
    
    if ($checkResult && $checkResult->num_rows > 0) {
        $columns .= ", is_verified";
    } else {
        $columns .= ", 0 as is_verified";
    }
    
    // Check if created_at column exists
    $checkCreatedAt = $conn->query("SHOW COLUMNS FROM users2 LIKE 'created_at'");
    if ($checkCreatedAt && $checkCreatedAt->num_rows > 0) {
        $columns .= ", created_at";
    }
    
    $sql = "SELECT $columns FROM users2 ORDER BY id ASC";
    $result = $conn->query($sql);

    $users = [];
    while ($row = $result->fetch_assoc()) {
        $users[] = $row;
    }

echo json_encode(['success' => true, 'users' => $users], JSON_PRETTY_PRINT);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}

$conn->close();
?>
