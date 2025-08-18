<?php
header('Content-Type: application/json');
ini_set('display_errors', 1);
error_reporting(E_ALL);

include 'db.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = $_POST['email'] ?? '';

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        echo json_encode([
            'alertType' => 'error',
            'alertText' => 'Invalid email address.'
        ]);
        exit;
    }

    // Gmail domain validation
    $email_domain = substr(strrchr($email, "@"), 1);
    if (strtolower($email_domain) !== 'gmail.com') {
        echo json_encode([
            'alertType' => 'error',
            'alertText' => 'Only Gmail addresses are allowed.'
        ]);
        exit;
    }

    // Generate OTP
    $otp = rand(100000, 999999);
    $expires_at = date('Y-m-d H:i:s', strtotime('+15 minutes'));

    // Insert or update OTP in password_resets table
    $stmt = $conn->prepare("INSERT INTO password_resets (email, otp, expires_at) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE otp = VALUES(otp), expires_at = VALUES(expires_at)");
    if ($stmt === false) {
        echo json_encode([
            'alertType' => 'error',
            'alertText' => 'Database error: ' . htmlspecialchars($conn->error)
        ]);
        exit;
    }

    $stmt->bind_param("sss", $email, $otp, $expires_at);
    if (!$stmt->execute()) {
        echo json_encode([
            'alertType' => 'error',
            'alertText' => 'Failed to store OTP. Please try again.'
        ]);
        exit;
    }
    $stmt->close();

    session_start();
    $_SESSION['password_reset_email'] = $email;

    // Simulate sending OTP (replace with actual PHPMailer or SMS logic)
    echo json_encode([
        'alertType' => 'success',
        'alertText' => 'OTP sent successfully.',
        'otp' => $otp // Only for testing, remove in production
    ]);
    exit;
}

echo json_encode([
    'alertType' => 'error',
    'alertText' => 'Invalid request.'
]);
