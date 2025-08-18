<?php
// Test file to verify admin user management setup
header('Content-Type: application/json');
require_once 'db.php';

echo "=== Admin User Management Test ===\n\n";

// Test 1: Check if users2 table exists
$result = $conn->query("SHOW TABLES LIKE 'users2'");
if ($result->num_rows > 0) {
    echo "✅ users2 table exists\n";
} else {
    echo "❌ users2 table does not exist\n";
}

// Test 2: Check required columns
$requiredColumns = ['id', 'username', 'email', 'age', 'weight', 'gender', 'is_verified', 'approved', 'status', 'created_at'];
foreach ($requiredColumns as $column) {
    $result = $conn->query("SHOW COLUMNS FROM users2 LIKE '$column'");
    if ($result->num_rows > 0) {
        echo "✅ Column '$column' exists\n";
    } else {
        echo "❌ Column '$column' missing - will be created automatically\n";
    }
}

// Test 3: Check if there are any users
$result = $conn->query("SELECT COUNT(*) as total FROM users2");
$row = $result->fetch_assoc();
echo "\n📊 Total users: " . $row['total'] . "\n";

// Test 4: Check notifications table
$result = $conn->query("SHOW TABLES LIKE 'notifications'");
if ($result->num_rows > 0) {
    echo "✅ notifications table exists\n";
} else {
    echo "❌ notifications table does not exist\n";
}

// Test 5: Test admin_fetch_users.php endpoint
echo "\n🧪 Testing admin_fetch_users.php endpoint...\n";
$ch = curl_init();
curl_setopt($ch, CURLOPT_URL, "http://localhost/login/backend/admin_fetch_users.php");
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
$response = curl_exec($ch);
curl_close($ch);

$data = json_decode($response, true);
if ($data && $data['success']) {
    echo "✅ admin_fetch_users.php working correctly\n";
    echo "📊 Users returned: " . count($data['users']) . "\n";
} else {
    echo "❌ admin_fetch_users.php has issues\n";
    echo "Error: " . ($data['error'] ?? 'Unknown error') . "\n";
}

echo "\n=== Test Complete ===\n";
?>
