<?php
header('Content-Type: application/json');
require_once 'db.php';

// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

try {
    // Check if required columns exist and create them if they don't
    $requiredColumns = [
        'is_verified' => "ALTER TABLE users2 ADD COLUMN is_verified TINYINT(1) DEFAULT 0",
        'approved' => "ALTER TABLE users2 ADD COLUMN approved TINYINT(1) DEFAULT 0",
        'status' => "ALTER TABLE users2 ADD COLUMN status VARCHAR(20) DEFAULT 'pending'",
        'age' => "ALTER TABLE users2 ADD COLUMN age INT DEFAULT NULL",
        'weight' => "ALTER TABLE users2 ADD COLUMN weight DECIMAL(5,2) DEFAULT NULL",
        'gender' => "ALTER TABLE users2 ADD COLUMN gender VARCHAR(10) DEFAULT NULL",
        'created_at' => "ALTER TABLE users2 ADD COLUMN created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP"
    ];

    foreach ($requiredColumns as $column => $sql) {
        $check = $conn->query("SHOW COLUMNS FROM users2 LIKE '$column'");
        if (!$check || $check->num_rows == 0) {
            $conn->query($sql);
        }
    }

    // Build the query with all required fields
    $query = "
        SELECT 
            id,
            username,
            email,
            COALESCE(age, 0) as age,
            COALESCE(weight, 0) as weight,
            COALESCE(gender, 'N/A') as gender,
            COALESCE(is_verified, 0) as is_verified,
            COALESCE(approved, 0) as approved,
            COALESCE(status, 'pending') as status,
            COALESCE(created_at, NOW()) as created_at
        FROM users2 
        ORDER BY id asc
    ";

    $result = $conn->query($query);

    if (!$result) {
        throw new Exception("Query failed: " . $conn->error);
    }

    $users = [];
    while ($row = $result->fetch_assoc()) {
        // Ensure all fields have proper types
        $row['id'] = intval($row['id']);
        $row['age'] = intval($row['age']);
        $row['weight'] = floatval($row['weight']);
        $row['is_verified'] = intval($row['is_verified']);
        $row['approved'] = intval($row['approved']);
        $users[] = $row;
    }

    echo json_encode([
        "success" => true,
        "users" => $users,
        "total" => count($users)
    ]);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        "success" => false,
        "error" => $e->getMessage(),
        "users" => []
    ]);
}

$conn->close();
?>
