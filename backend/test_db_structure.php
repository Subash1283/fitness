<?php
// Test database structure
require_once 'db.php';

header('Content-Type: text/plain');

echo "Testing database structure...\n\n";

// Check users2 table structure
$result = $conn->query("DESCRIBE users2");
if ($result) {
    echo "users2 table structure:\n";
    while ($row = $result->fetch_assoc()) {
        echo "- {$row['Field']} ({$row['Type']}) - {$row['Null']} - {$row['Key']} - {$row['Default']} - {$row['Extra']}\n";
    }
} else {
    echo "Error describing users2 table: " . $conn->error . "\n";
}

// Check if is_verified column exists
$check = $conn->query("SHOW COLUMNS FROM users2 LIKE 'is_verified'");
echo "\nis_verified column exists: " . ($check && $check->num_rows > 0 ? "YES" : "NO") . "\n";

// Check if created_at column exists
$check = $conn->query("SHOW COLUMNS FROM users2 LIKE 'created_at'");
echo "created_at column exists: " . ($check && $check->num_rows > 0 ? "YES" : "NO") . "\n";

// Check if status column exists
$check = $conn->query("SHOW COLUMNS FROM users2 LIKE 'status'");
echo "status column exists: " . ($check && $check->num_rows > 0 ? "YES" : "NO") . "\n";

// Check if approved column exists
$check = $conn->query("SHOW COLUMNS FROM users2 LIKE 'approved'");
echo "approved column exists: " . ($check && $check->num_rows > 0 ? "YES" : "NO") . "\n";

// Check current users
$result = $conn->query("SELECT id, username, email, is_verified FROM users2 LIMIT 5");
if ($result) {
    echo "\nFirst 5 users:\n";
    while ($row = $result->fetch_assoc()) {
        echo "- ID: {$row['id']}, Username: {$row['username']}, Email: {$row['email']}, Verified: {$row['is_verified']}\n";
    }
}

$conn->close();
?>
