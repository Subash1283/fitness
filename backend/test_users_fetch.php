<?php
// Simple test script to verify user fetching works
require_once 'db.php';

header('Content-Type: application/json');

try {
    // Test database connection
    if ($conn->connect_error) {
        throw new Exception("Database connection failed: " . $conn->connect_error);
    }
    
    // Test if users2 table exists
    $tableCheck = $conn->query("SHOW TABLES LIKE 'users2'");
    if (!$tableCheck || $tableCheck->num_rows == 0) {
        throw new Exception("users2 table does not exist");
    }
    
    // Get table structure
    $structure = $conn->query("DESCRIBE users2");
    $columns = [];
    while ($col = $structure->fetch_assoc()) {
        $columns[] = $col['Field'];
    }
    
    // Check for required columns
    $hasIsVerified = in_array('is_verified', $columns);
    $hasCreatedAt = in_array('created_at', $columns);
    
    // Build query based on available columns
    $selectColumns = "id, username, email";
    if ($hasIsVerified) $selectColumns .= ", is_verified";
    if ($hasCreatedAt) $selectColumns .= ", created_at";
    
    // Fetch users
    $result = $conn->query("SELECT $selectColumns FROM users2 ORDER BY id ASC LIMIT 10");
    
    $users = [];
    while ($row = $result->fetch_assoc()) {
        $users[] = $row;
    }
    
    echo json_encode([
        'success' => true,
        'table_exists' => true,
        'columns' => $columns,
        'has_is_verified' => $hasIsVerified,
        'has_created_at' => $hasCreatedAt,
        'user_count' => count($users),
        'users' => $users
    ]);
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}

$conn->close();
?>
