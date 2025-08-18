<?php
session_start();
include 'db.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_logged_in']) || $_SESSION['user_logged_in'] !== true) {
    echo json_encode(['error' => 'User not logged in']);
    exit;
}

$user_id = $_SESSION['user_id'];

// Get today's date
$today = date('Y-m-d');

// Get workout stats for today
$workout_stmt = $conn->prepare("SELECT SUM(calories_burned) as total_calories, SUM(duration_minutes) as total_minutes 
                                FROM workout_stats 
                                WHERE user_id = ? AND DATE(workout_date) = ?");
$workout_stmt->bind_param("is", $user_id, $today);
$workout_stmt->execute();
$workout_result = $workout_stmt->get_result();
$workout_data = $workout_result->fetch_assoc();

// Get daily stats for today
$daily_stmt = $conn->prepare("SELECT steps, sleep_hours 
                              FROM user_daily_stats 
                              WHERE user_id = ? AND date = ?");
$daily_stmt->bind_param("is", $user_id, $today);
$daily_stmt->execute();
$daily_result = $daily_stmt->get_result();
$daily_data = $daily_result->fetch_assoc();

// Return combined data
$response = [
    'steps_today' => $daily_data['steps'] ?? 0,
    'calories_burned' => $workout_data['total_calories'] ?? 0,
    'workout_minutes' => $workout_data['total_minutes'] ?? 0,
    'sleep_hours' => $daily_data['sleep_hours'] ?? 0
];

echo json_encode($response);

$workout_stmt->close();
$daily_stmt->close();
$conn->close();
?>
