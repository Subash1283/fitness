<?php
header('Content-Type: application/json');
require_once 'db.php';

// Check table columns
$columns = "username, email"; // Only fetching username and email
$checkCols = ["is_verified", "age", "weight", "gender", "status", "approved"];
foreach ($checkCols as $col) {
    $check = $conn->query("SHOW COLUMNS FROM users2 LIKE '$col'");
    if ($check && $check->num_rows > 0) {
        $columns .= ", $col";
    } else {
        $columns .= ", NULL as $col";
    }
}

$orderBy = "id ASC";
$checkCreatedAt = $conn->query("SHOW COLUMNS FROM users2 LIKE 'created_at'");
if ($checkCreatedAt && $checkCreatedAt->num_rows > 0) {
    $orderBy = "created_at ASC";
}

// Fetch users
$sql = "SELECT $columns FROM users2 ORDER BY $orderBy";
$result = $conn->query($sql);

if ($result) {
    $users = [];
    while ($row = $result->fetch_assoc()) {
        $row['is_verified'] = intval($row['is_verified'] ?? 0);
        $row['approved'] = intval($row['approved'] ?? 0);
        $users[] = $row;
    }
echo json_encode(["success" => true, "users" => $users], JSON_PRETTY_PRINT);
} else {
    http_response_code(500);
    echo json_encode(["success" => false, "error" => $conn->error]);
}

$conn->close();
?>
