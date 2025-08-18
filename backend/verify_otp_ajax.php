<?php
session_start();
include 'db.php';

function is_ajax_request() {
    return isset($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && is_ajax_request()) {
    $otp = trim($_POST['otp']);
    $email = isset($_SESSION['password_reset_email']) ? $_SESSION['password_reset_email'] : null;

    if (!$email) {
        echo json_encode(['alertType' => 'danger', 'alertText' => 'Session expired. Please request a new OTP.']);
        exit;
    }

    if (empty($otp)) {
        echo json_encode(['alertType' => 'danger', 'alertText' => 'Please enter the OTP.']);
        exit;
    }

    $stmt = $conn->prepare("SELECT expires_at FROM password_resets WHERE email = ? AND otp = ?");
    if ($stmt === false) {
        echo json_encode(['alertType' => 'danger', 'alertText' => 'Database error: ' . htmlspecialchars($conn->error)]);
        exit;
    }

    $stmt->bind_param("ss", $email, $otp);
    $stmt->execute();
    $stmt->store_result();

    if ($stmt->num_rows === 1) {
        $stmt->bind_result($expires_at);
        $stmt->fetch();
        $current_time = date('Y-m-d H:i:s');
        if ($current_time > $expires_at) {
            echo json_encode(['alertType' => 'danger', 'alertText' => 'OTP expired. Please request a new OTP.']);
        } else {
            // Delete OTP after successful verification to prevent reuse
            $del_stmt = $conn->prepare("DELETE FROM password_resets WHERE email = ? AND otp = ?");
            if ($del_stmt) {
                $del_stmt->bind_param("ss", $email, $otp);
                $del_stmt->execute();
                $del_stmt->close();
            }
            // Set session variable for password reset email
            $_SESSION['password_reset_email'] = $email;
            echo json_encode(['alertType' => 'success', 'alertText' => 'OTP verified successfully.']);
        }
    } else {
        echo json_encode(['alertType' => 'danger', 'alertText' => 'Invalid OTP. Please try again.']);
    }
    $stmt->close();
} else {
    echo json_encode(['alertType' => 'danger', 'alertText' => 'Invalid request.']);
}
?>
