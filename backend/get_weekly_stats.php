<?php
session_start();
include 'db.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_logged_in']) || $_SESSION['user_logged_in'] !== true) {
    echo json_encode(['error' => 'User not logged in']);
    exit;
}

$user_id = $_SESSION['user_id'];

// Get the start of the current week (Monday)
$startOfWeek = date('Y-m-d', strtotime('monday this week'));

// Get weekly workout stats
$workout_stmt = $conn->prepare("
    SELECT
        DATE(workout_date) as date,
        SUM(calories_burned) as calories_burned,
        SUM(duration_minutes) as workout_minutes
    FROM workout_stats
    WHERE user_id = ? AND workout_date >= ?
    GROUP BY DATE(workout_date)
    ORDER BY DATE(workout_date)
");
$workout_stmt->bind_param("is", $user_id, $startOfWeek);
$workout_stmt->execute();
$workout_result = $workout_stmt->get_result();
$workout_data = $workout_result->fetch_all(MYSQLI_ASSOC);

// Get weekly water intake stats
$water_stmt = $conn->prepare("
    SELECT
        DATE(date) as date,
        SUM(water_intake) as water_intake
    FROM user_daily_stats
    WHERE user_id = ? AND date >= ?
    GROUP BY DATE(date)
    ORDER BY DATE(date)
");
$water_stmt->bind_param("is", $user_id, $startOfWeek);
$water_stmt->execute();
$water_result = $water_stmt->get_result();
$water_data = $water_result->fetch_all(MYSQLI_ASSOC);

// Create arrays for the last 7 days
$dates = [];
$calories_data = [];
$workout_minutes_data = [];
$water_intake_data = [];

for ($i = 0; $i < 7; $i++) {
    $date = date('Y-m-d', strtotime($startOfWeek . " +{$i} days"));
    $dates[] = date('D', strtotime($date)); // Day name (Mon, Tue, etc.)

    // Find data for this date
    $calories = 0;
    $workout_minutes = 0;
    $water_intake = 0;

    foreach ($workout_data as $workout) {
        if ($workout['date'] === $date) {
            $calories = (int)$workout['calories_burned'];
            $workout_minutes = (int)$workout['workout_minutes'];
            break;
        }
    }

    foreach ($water_data as $water) {
        if ($water['date'] === $date) {
            $water_intake = (int)$water['water_intake'];
            break;
        }
    }

    $calories_data[] = $calories;
    $workout_minutes_data[] = $workout_minutes;
    $water_intake_data[] = $water_intake;
}

$response = [
    'dates' => $dates,
    'calories_burned' => $calories_data,
    'workout_minutes' => $workout_minutes_data,
    'water_intake' => $water_intake_data
];

echo json_encode($response);

$workout_stmt->close();
$water_stmt->close();
$conn->close();
?>
