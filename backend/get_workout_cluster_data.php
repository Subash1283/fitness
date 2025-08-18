<?php
// get_workout_cluster_data.php
// This endpoint returns clustering data for workouts in JSON format

header('Content-Type: application/json');
session_start();

if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

$userId = $_SESSION['user_id'];

// TODO: Replace this with actual clustering logic or data retrieval from your database or service
// For now, returning sample static clustering data

$clusterData = [
    'clusters' => [
        [
            'name' => 'Cardio Focus',
            'count' => 12,
            'description' => 'Workouts focused on cardiovascular endurance',
            'color' => 'rgba(255, 99, 132, 0.6)'
        ],
        [
            'name' => 'Strength Training',
            'count' => 8,
            'description' => 'Workouts focused on muscle strength and hypertrophy',
            'color' => 'rgba(54, 162, 235, 0.6)'
        ],
        [
            'name' => 'Flexibility & Mobility',
            'count' => 5,
            'description' => 'Workouts focused on improving flexibility and joint mobility',
            'color' => 'rgba(255, 206, 86, 0.6)'
        ]
    ]
];

echo json_encode($clusterData);
?>
