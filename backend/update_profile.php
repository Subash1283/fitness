<?php
error_reporting(0);
session_start();
include 'db.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_logged_in']) || $_SESSION['user_logged_in'] !== true) {
    echo json_encode(['error' => 'User not logged in']);
    exit;
}

$user_id = $_SESSION['user_id'];

// Get POST data
$age = isset($_POST['age']) ? intval($_POST['age']) : null;

if ($age !== null && ($age < 1 || $age > 120)) {
    echo json_encode(['error' => 'Age must be between 1 and 120']);
    exit;
}

$weight = isset($_POST['weight']) ? floatval($_POST['weight']) : null;
$gender = isset($_POST['gender']) ? $_POST['gender'] : null;
$bio = isset($_POST['bio']) ? trim($_POST['bio']) : null;
$height = isset($_POST['height']) ? trim($_POST['height']) : null;

// Handle profile image upload
$profile_image_filename = null;
if (isset($_FILES['profile_image']) && $_FILES['profile_image']['error'] === UPLOAD_ERR_OK) {
    $upload_dir = __DIR__ . '/../uploads/';
    if (!is_dir($upload_dir)) {
        mkdir($upload_dir, 0755, true);
    }
    $tmp_name = $_FILES['profile_image']['tmp_name'];
    $original_name = basename($_FILES['profile_image']['name']);
    $ext = pathinfo($original_name, PATHINFO_EXTENSION);
    $new_filename = 'profile_' . $user_id . '_' . time() . '.' . $ext;
    $destination = $upload_dir . $new_filename;

    if (move_uploaded_file($tmp_name, $destination)) {
        $profile_image_filename = $new_filename;
    } else {
        echo json_encode(['error' => 'Failed to upload profile image']);
        exit;
    }
}

$fields = [];
$params = [];
$types = '';

if ($age !== null) {
    $fields[] = 'age = ?';
    $params[] = $age;
    $types .= 'i';
}
if ($weight !== null) {
    $fields[] = 'weight = ?';
    $params[] = $weight;
    $types .= 'd';
}
if ($gender !== null) {
    $fields[] = 'gender = ?';
    $params[] = $gender;
    $types .= 's';
}
if ($bio !== null) {
    $fields[] = 'bio = ?';
    $params[] = $bio;
    $types .= 's';
}
if ($height !== null) {
    $fields[] = 'height = ?';
    $params[] = $height;
    $types .= 's';
}
if ($profile_image_filename !== null) {
    $fields[] = 'profile_image = ?';
    $params[] = $profile_image_filename;
    $types .= 's';
}

if (empty($fields)) {
    echo json_encode(['error' => 'No data to update']);
    exit;
}

$sql = "UPDATE users2 SET " . implode(', ', $fields) . " WHERE id = ?";
$params[] = $user_id;
$types .= 'i';

$stmt = $conn->prepare($sql);
if ($stmt === false) {
    error_log('Database prepare error in update_profile.php: ' . $conn->error);
    echo json_encode(['error' => 'Database error: ' . htmlspecialchars($conn->error)]);
    exit;
}

$bind_params = [];
$bind_params[] = & $types;
for ($i = 0; $i < count($params); $i++) {
    $bind_params[] = & $params[$i];
}
call_user_func_array([$stmt, 'bind_param'], $bind_params);

if ($stmt->execute()) {
    $response = ['success' => 'Profile updated successfully'];
    if ($profile_image_filename !== null) {
        $response['profile_image'] = 'uploads/' . $profile_image_filename;
    }
    echo json_encode($response);
} else {
    echo json_encode(['error' => 'Failed to update profile']);
}

$stmt->close();
$conn->close();
?>
