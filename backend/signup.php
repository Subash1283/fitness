<?php
ob_start();
error_reporting(E_ALL);
ini_set('display_errors', 0); // Disable display errors to avoid corrupting JSON output
ini_set('log_errors', 1);
ini_set('error_log', __DIR__ . '/php-error.log');

include 'db.php';

header('Content-Type: application/json');

set_error_handler(function ($severity, $message, $file, $line) {
    error_log("PHP Error: $message in $file on line $line");
    throw new ErrorException($message, 0, $severity, $file, $line);
});

try {
    if ($_SERVER["REQUEST_METHOD"] === "POST") {
        error_log("POST data: " . json_encode($_POST));
        $username = trim($_POST['username']);
        $email = trim($_POST['email']);
        $age = isset($_POST['age']) ? $_POST['age'] : null;
        $weight = isset($_POST['weight']) ? floatval($_POST['weight']) : null;
        $gender = isset($_POST['gender']) ? trim($_POST['gender']) : null;
        error_log("Validation fields - username: $username, email: $email, age: $age, weight: $weight, gender: $gender");
        
        // Validate age is provided and is a whole number
        if ($age === null || $age === '') {
            ob_clean();
            echo json_encode(['alertText' => 'Please fill all required fields including age, weight, and gender.']);
            exit;
        }
        
        // Check if age is numeric
        if (!is_numeric($age)) {
            ob_clean();
            echo json_encode(['alertText' => 'Age must be a valid number.']);
            exit;
        }
        
        // Check if age is a whole number (no decimals)
        if (floor($age) != $age) {
            ob_clean();
            echo json_encode(['alertText' => 'Age must be a whole number. Decimal values are not allowed.']);
            exit;
        }
        
        // Convert age to integer after validation
        $age = intval($age);
        
        // Check age range
        if ($age < 1 || $age > 120) {
            ob_clean();
            echo json_encode(['alertText' => 'Age must be between 1 and 120.']);
            exit;
        }
        
        if (empty($gender) || !in_array($gender, ['male', 'female', 'other'])) {
            ob_clean();
            echo json_encode(['alertText' => 'Invalid gender value.']);
            exit;
        }
        $password = $_POST['password'];
        $confirm_password = $_POST['confirm_password'];

        if (empty($username) || empty($email) || empty($password) || empty($confirm_password) || $age === null || $weight === null || empty($gender)) {
            ob_clean();
            echo json_encode(['alertText' => 'Please fill all required fields including age, weight, and gender.']);
            exit;
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || !preg_match('/@gmail\.com$/', $email)) {
            ob_clean();
            echo json_encode(['alertText' => 'Email must be a valid Gmail address ending with @gmail.com.']);
            exit;
        }

        if ($password !== $confirm_password) {
            ob_clean();
            echo json_encode(['alertText' => 'Passwords do not match.']);
            exit;
        }

        // Upload profile image
        $profile_image_name = null;
        if (isset($_FILES['profile_image']) && $_FILES['profile_image']['error'] === UPLOAD_ERR_OK) {
            $fileTmpPath = $_FILES['profile_image']['tmp_name'];
            $fileName = $_FILES['profile_image']['name'];
            $fileNameCmps = explode(".", $fileName);
            $fileExtension = strtolower(end($fileNameCmps));
            $allowedfileExtensions = ['jpg', 'jpeg', 'png', 'gif'];

            if (in_array($fileExtension, $allowedfileExtensions)) {
                $newFileName = md5(time() . $fileName) . '.' . $fileExtension;
                $uploadFileDir = __DIR__ . '/../uploads/';
                if (!is_dir($uploadFileDir)) {
                    mkdir($uploadFileDir, 0755, true);
                }
                $dest_path = $uploadFileDir . $newFileName;

                if (move_uploaded_file($fileTmpPath, $dest_path)) {
                    $profile_image_name = $newFileName;
                } else {
                    ob_clean();
                    echo json_encode(['alertText' => 'Error moving the uploaded file.']);
                    exit;
                }
            } else {
                ob_clean();
                echo json_encode(['alertText' => 'Upload failed. Allowed file types: ' . implode(', ', $allowedfileExtensions)]);
                exit;
            }
        }

        $hashed_password = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $conn->prepare("INSERT INTO users2 (username, email, age, weight, gender, password, profile_image) VALUES (?, ?, ?, ?, ?, ?, ?)");
        if (!$stmt) {
            ob_clean();
            echo json_encode(['alertText' => 'Prepare failed: ' . htmlspecialchars($conn->error)]);
            exit;
        }

        error_log("Gender value before bind_param: " . var_export($gender, true));
     $stmt->bind_param("ssissss", $username, $email, $age, $weight, $gender, $hashed_password, $profile_image_name);

        if ($stmt->execute()) {
            ob_clean();
            $response = ['alertType' => 'success', 'alertText' => 'Signup successful. You can now log in.'];
            error_log("Signup response: " . json_encode($response));
            echo json_encode($response);
            exit;
        }
        ob_clean();
        if ($conn->errno === 1062) {
            $response = ['alertType' => 'warning', 'alertText' => 'This email is already registered.'];
            error_log("Signup response: " . json_encode($response));
            echo json_encode($response);
            exit;
        } else {
            $response = ['alertText' => 'Error: ' . htmlspecialchars($conn->error)];
            error_log("Signup response: " . json_encode($response));
            echo json_encode($response);
            exit;
        }

        $stmt->close();
        $conn->close();
    } else {
        ob_clean();
        echo json_encode(['alertText' => 'Invalid request method.']);
        exit;
    }
} catch (Throwable $e) {
    ob_clean();
    http_response_code(500);
    echo json_encode(['alertText' => 'Server error: ' . $e->getMessage()]);
    exit;
}
