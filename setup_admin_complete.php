<?php
// Complete setup script for admin user management
require_once 'backend/db.php';

echo "=== Admin User Management Setup ===\n\n";

// Create notifications table if it doesn't exist
$notificationsTable = "
CREATE TABLE IF NOT EXISTS notifications (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    title VARCHAR(255) NOT NULL,
    message TEXT NOT NULL,
    type ENUM('info', 'warning', 'error', 'success', 'admin') DEFAULT 'info',
    is_read TINYINT(1) DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users2(id) ON DELETE CASCADE
)";

if ($conn->query($notificationsTable)) {
    echo "✅ Notifications table created/verified\n";
} else {
    echo "❌ Error creating notifications table: " . $conn->error . "\n";
}

// Add missing columns to users2 table
$columnsToAdd = [
    'is_verified' => "ALTER TABLE users2 ADD COLUMN IF NOT EXISTS is_verified TINYINT(1) DEFAULT 0",
    'approved' => "ALTER TABLE users2 ADD COLUMN IF NOT EXISTS approved TINYINT(1) DEFAULT 0",
    'status' => "ALTER TABLE users2 ADD COLUMN IF NOT EXISTS status VARCHAR(20) DEFAULT 'pending'",
    'age' => "ALTER TABLE users2 ADD COLUMN IF NOT EXISTS age INT DEFAULT NULL",
    'weight' => "ALTER TABLE users2 ADD COLUMN IF NOT EXISTS weight DECIMAL(5,2) DEFAULT NULL",
    'gender' => "ALTER TABLE users2 ADD COLUMN IF NOT EXISTS gender VARCHAR(10) DEFAULT NULL",
    'created_at' => "ALTER TABLE users2 ADD COLUMN IF NOT EXISTS created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP"
];

foreach ($columnsToAdd as $column => $sql) {
    if ($conn->query($sql)) {
        echo "✅ Column '$column' added/verified\n";
    } else {
        echo "❌ Error adding column '$column': " . $conn->error . "\n";
    }
}

// Create admin user for testing (if not exists)
$adminCheck = $conn->query("SELECT id FROM users2 WHERE username = 'admin'");
if ($adminCheck->num_rows === 0) {
    $adminPass = password_hash('admin123', PASSWORD_DEFAULT);
    $stmt = $conn->prepare("INSERT INTO users2 (username, email, password, is_verified, approved, status) VALUES (?, ?, ?, 1, 1, 'active')");
    $adminEmail = 'admin@fitnesshub.com';
    $stmt->bind_param("sss", 'admin', $adminEmail, $adminPass);
    
    if ($stmt->execute()) {
        echo "✅ Admin user created (username: admin, password: admin123)\n";
    } else {
        echo "❌ Error creating admin user: " . $conn->error . "\n";
    }
} else {
    echo "ℹ️ Admin user already exists\n";
}

// Create sample users for testing
$sampleUsers = [
    ['john_doe', 'john@example.com', 'password123', 25, 70.5, 'male'],
    ['jane_smith', 'jane@example.com', 'password123', 28, 60.0, 'female'],
    ['mike_wilson', 'mike@example.com', 'password123', 32, 75.0, 'male']
];

foreach ($sampleUsers as $user) {
    $check = $conn->prepare("SELECT id FROM users2 WHERE username = ?");
    $check->bind_param("s", $user[0]);
    $check->execute();
    $result = $check->get_result();
    
    if ($result->num_rows === 0) {
        $hashedPass = password_hash($user[2], PASSWORD_DEFAULT);
        $stmt = $conn->prepare("INSERT INTO users2 (username, email, password, age, weight, gender, is_verified, approved, status) VALUES (?, ?, ?, ?, ?, ?, 0, 0, 'pending')");
        $stmt->bind_param("sssids", $user[0], $user[1], $hashedPass, $user[3], $user[4], $user[5]);
        
        if ($stmt->execute()) {
            echo "✅ Sample user '{$user[0]}' created\n";
        }
    }
}

echo "\n=== Setup Complete ===\n";
echo "You can now access the admin panel at: http://localhost/login/frontend/admin_panel.html\n";
echo "Test the user management functionality with the new endpoints.\n";

$conn->close();
?>
