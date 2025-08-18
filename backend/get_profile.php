<?php
session_start();
include 'db.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_logged_in']) || $_SESSION['user_logged_in'] !== true) {
    echo json_encode(['error' => 'User not logged in']);
    exit;
}

$user_id = $_SESSION['user_id'];

$stmt = $conn->prepare("SELECT username, email, age, weight, gender, height, profile_image, bio, is_verified, approved, status FROM users2 WHERE id = ?");
if ($stmt === false) {
    error_log('Database prepare error in get_profile.php: ' . $conn->error);
    echo json_encode(['error' => 'Database error: ' . htmlspecialchars($conn->error)]);
    exit;
}

$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 1) {
    $profile = $result->fetch_assoc();

    // Use profile_image filename in uploads folder or default image
    if (empty($profile['profile_image'])) {
        $profile['profile_image'] = '';
    } else {
        $profile['profile_image'] = 'uploads/' . $profile['profile_image'];
    }

    // If bio is null, set default empty string
    if (!isset($profile['bio']) || $profile['bio'] === null) {
        $profile['bio'] = '';
    }

    // Ensure verification fields are properly set
    $profile['is_verified'] = intval($profile['is_verified'] ?? 0);
    $profile['approved'] = intval($profile['approved'] ?? 0);
    $profile['status'] = $profile['status'] ?? 'pending';

    echo json_encode(['profile' => $profile]);
} else {
    echo json_encode(['error' => 'Profile not found']);
}

$stmt->close();
$conn->close();
?>
