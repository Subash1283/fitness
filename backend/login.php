<?php
session_start();
error_reporting(E_ALL);
include 'db.php';

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    echo json_encode(['alertType' => 'danger', 'alertText' => 'Invalid request method.']);
    exit;
}

$email = trim($_POST['email'] ?? '');
$password = $_POST['password'] ?? '';

error_log("LOGIN ATTEMPT: email submitted = '$email'");

if (empty($email) || empty($password)) {
    echo json_encode(['alertType' => 'danger', 'alertText' => 'Please fill all required fields.']);
    exit;
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    echo json_encode(['alertType' => 'danger', 'alertText' => 'Invalid email format.']);
    exit;
}

// Prepare query
$stmt = $conn->prepare("SELECT id, username, password, age, weight, gender, profile_image FROM users2 WHERE email = ?");
if ($stmt === false) {
    error_log("SQL PREPARE ERROR: " . $conn->error);
    echo json_encode(['alertType' => 'danger', 'alertText' => 'Database prepare error.']);
    exit;
}

$stmt->bind_param("s", $email);
$stmt->execute();
$stmt->store_result();

error_log("ROWS FOUND FOR EMAIL '$email': " . $stmt->num_rows);

if ($stmt->num_rows !== 1) {
    error_log("EMAIL NOT FOUND IN DATABASE");
    echo json_encode(['alertType' => 'danger', 'alertText' => 'Email not found.']);
    exit;
}

// Bind result
$stmt->bind_result($id, $username, $hashed_password, $age, $weight, $gender, $profile_image);
$stmt->fetch();

// Verify password
if (!password_verify($password, $hashed_password)) {
    error_log("PASSWORD INCORRECT FOR EMAIL '$email'");
    echo json_encode(['alertType' => 'danger', 'alertText' => 'Incorrect password.']);
    exit;
}

// SUCCESS → Set session
$_SESSION['user_logged_in'] = true;
$_SESSION['role'] = 'admin'; 
$_SESSION['user_id'] = $id;
$_SESSION['user_name'] = $username;
$_SESSION['email'] = $email;
$_SESSION['age'] = $age;
$_SESSION['weight'] = $weight;
$_SESSION['gender'] = $gender;
$_SESSION['profile_image'] = $profile_image;

error_log("LOGIN SUCCESS: User ID = $id, Email = $email");
error_log("SESSION DATA: " . print_r($_SESSION, true));

echo json_encode(['alertType' => 'success', 'alertText' => 'Login successful. Redirecting...']);
exit;
?>
