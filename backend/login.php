 <?php
session_start();
error_reporting(0);
include 'db.php';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $email = trim($_POST['email']);
    $password = $_POST['password'];

    if (empty($email) || empty($password)) {
        echo json_encode(['alertType' => 'danger', 'alertText' => 'Please fill all required fields.']);
        exit;
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        echo json_encode(['alertType' => 'danger', 'alertText' => 'Invalid email format.']);
        exit;
    }

    $stmt = $conn->prepare("SELECT id, username, password, age, weight, gender, profile_image FROM users2 WHERE email = ?");
    if ($stmt === false) {
        echo json_encode(['alertType' => 'danger', 'alertText' => 'Database error: ' . htmlspecialchars($conn->error)]);
        exit;
    }
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $stmt->store_result();

    if ($stmt->num_rows == 1) {
        $stmt->bind_result($id, $username, $hashed_password, $age, $weight, $gender, $profile_image);
        $stmt->fetch();

        if (password_verify($password, $hashed_password)) {
            $_SESSION['user_logged_in'] = true; 
            $_SESSION['role'] = 'admin'; // Set the role to admin for successful login
            $_SESSION['user_id'] = $id;
            $_SESSION['user_name'] = $username;
            $_SESSION['email'] = $email;
            $_SESSION['age'] = $age;
            $_SESSION['weight'] = $weight;
            $_SESSION['gender'] = $gender;
            $_SESSION['profile_image'] = $profile_image;
            error_log("User logged in: ID = $id, Username = $username, Email = $email");
            error_log("Session Variables after login: " . print_r($_SESSION, true));
            echo json_encode(['alertType' => 'success', 'alertText' => 'Login successful. Redirecting...']);
            exit;
        } else {
            echo json_encode(['alertType' => 'danger', 'alertText' => 'Incorrect password.']);
            exit;
        }
    } else {
        echo json_encode(['alertType' => 'danger', 'alertText' => 'Email not found.']);
        exit;
    }

    $stmt->close();
    $conn->close();
} else {
    echo json_encode(['alertType' => 'danger', 'alertText' => 'Invalid request method.']);
    exit;
}
