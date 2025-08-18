<?php
session_start();
include 'db.php';

function is_ajax_request() {
    return isset($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && is_ajax_request()) {
    $new_password = $_POST['new_password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    $email = $_SESSION['password_reset_email'] ?? ($_POST['email'] ?? null);

    if (!$email) {
        echo json_encode(['alertType' => 'danger', 'alertText' => 'Session expired or email missing. Please request a new OTP.']);
        exit;
    }

    if (empty($new_password) || empty($confirm_password)) {
        echo json_encode(['alertType' => 'danger', 'alertText' => 'Please fill all required fields.']);
        exit;
    }

    if ($new_password !== $confirm_password) {
        echo json_encode(['alertType' => 'danger', 'alertText' => 'Passwords do not match.']);
        exit;
    }

    $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);

    $stmt = $conn->prepare("UPDATE users2 SET password = ? WHERE email = ?");
    if ($stmt === false) {
        echo json_encode(['alertType' => 'danger', 'alertText' => 'Database error: ' . htmlspecialchars($conn->error)]);
        exit;
    }

    $stmt->bind_param("ss", $hashed_password, $email);
    if ($stmt->execute()) {
        // Delete OTP record after successful password reset
        $del_stmt = $conn->prepare("DELETE FROM password_resets WHERE email = ?");
        $del_stmt->bind_param("s", $email);
        $del_stmt->execute();
        $del_stmt->close();

        // Clear OTP email session variable
        unset($_SESSION['password_reset_email']);

        echo json_encode(['alertType' => 'success', 'alertText' => 'Password reset successful. You can now log in.']);
    } else {
        echo json_encode(['alertType' => 'danger', 'alertText' => 'Failed to update password.']);
    }
    $stmt->close();
} else {
    echo json_encode(['alertType' => 'danger', 'alertText' => 'Invalid request.']);
}
?>
