<?php
header('Content-Type: application/json');
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Allow only GET requests
if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed']);
    exit;
}

// Check for bodyPart parameter
$bodyPart = isset($_GET['bodyPart']) ? strtolower($_GET['bodyPart']) : null;
if (!$bodyPart) {
    http_response_code(400);
    echo json_encode(['error' => 'Missing bodyPart parameter']);
    exit;
}

$workoutsFile = __DIR__ . '/workouts_static_full.json';

if (!file_exists($workoutsFile)) {
    http_response_code(500);
    echo json_encode(['error' => 'Workouts data file not found']);
    exit;
}

$workoutsData = file_get_contents($workoutsFile);
$workouts = json_decode($workoutsData, true);

if ($workouts === null) {
    http_response_code(500);
    echo json_encode(['error' => 'Invalid workouts data JSON']);
    exit;
}

// Filter workouts by requested body part (target)
$filteredWorkouts = array_filter($workouts, function($w) use ($bodyPart) {
    return strtolower($w['target']) === $bodyPart;
});

// Return filtered workouts
echo json_encode(array_values($filteredWorkouts));
?>
