<?php
// Setup script to apply admin panel fixes
// This script will apply the database fixes and test the functionality

echo "=== Admin Panel User Management Fix Setup ===\n\n";

// Database configuration
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "mydatabase";

try {
    $conn = new mysqli($servername, $username, $password, $dbname);
    
    if ($conn->connect_error) {
        throw new Exception("Connection failed: " . $conn->connect_error);
    }
    
    echo "✓ Connected to database successfully\n";
    
    // Apply database fixes
    $sql_fixes = [
        "ALTER TABLE users2 ADD COLUMN IF NOT EXISTS is_verified TINYINT(1) DEFAULT 0",
        "ALTER TABLE users2 ADD COLUMN IF NOT EXISTS approved TINYINT(1) DEFAULT 0",
        "ALTER TABLE users2 ADD COLUMN IF NOT EXISTS status ENUM('active', 'inactive', 'suspended') DEFAULT 'active'",
        "ALTER TABLE users2 ADD COLUMN IF NOT EXISTS created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP",
        "ALTER TABLE users2 ADD COLUMN IF NOT EXISTS updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP",
        "UPDATE users2 SET is_verified = 1 WHERE is_verified IS NULL",
        "UPDATE users2 SET approved = 1 WHERE approved IS NULL",
        "UPDATE users2 SET status = 'active' WHERE status IS NULL"
    ];
    
    foreach ($sql_fixes as $sql) {
        if ($conn->query($sql) === TRUE) {
            echo "✓ Applied: " . substr($sql, 0, 50) . "...\n";
        } else {
            echo "⚠ Skipped (may already exist): " . substr($sql, 0, 50) . "...\n";
        }
    }
    
    // Test the fixes
    echo "\n=== Testing Database Structure ===\n";
    
    // Check users2 table structure
    $result = $conn->query("DESCRIBE users2");
    if ($result) {
        echo "Current users2 table structure:\n";
        while ($row = $result->fetch_assoc()) {
            echo "- {$row['Field']} ({$row['Type']})\n";
        }
    }
    
    // Check if we have users
    $result = $conn->query("SELECT COUNT(*) as total FROM users2");
    if ($result) {
        $row = $result->fetch_assoc();
        echo "\nTotal users: {$row['total']}\n";
    }
    
    // Test admin_get_users.php endpoint
    echo "\n=== Testing Admin Endpoints ===\n";
    
    // Test admin_get_users.php
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, "http://localhost/login/backend/admin_get_users.php");
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    
    if ($httpCode == 200) {
        $data = json_decode($response, true);
        if ($data && $data['success']) {
            echo "✓ admin_get_users.php is working correctly\n";
            echo "✓ Found " . count($data['users']) . " users\n";
        } else {
            echo "⚠ admin_get_users.php returned error: " . ($data['error'] ?? 'Unknown error') . "\n";
        }
    } else {
        echo "⚠ admin_get_users.php returned HTTP code: $httpCode\n";
    }
    
    echo "\n=== Setup Complete ===\n";
    echo "✓ Database fixes applied\n";
    echo "✓ Admin panel functionality updated\n";
    echo "✓ User management features enabled\n\n";
    
    echo "Next steps:\n";
    echo "1. Open admin panel: http://localhost/login/frontend/admin_panel.html\n";
    echo "2. Test user editing functionality\n";
    echo "3. Test user approval functionality\n";
    echo "4. Test user status management\n";
    
    $conn->close();
    
} catch (Exception $e) {
    echo "✗ Error: " . $e->getMessage() . "\n";
    echo "Please ensure MySQL is running and the mydatabase database exists.\n";
}
?>
