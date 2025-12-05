<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

// Check if age and weight are provided
if (!isset($_POST['age']) || !isset($_POST['weight'])) {
    http_response_code(400);
    echo json_encode(['error' => 'Please provide age and weight.']);
    exit;
}

$age = intval($_POST['age']);
$weight = floatval($_POST['weight']);

// Calculate BMR using Mifflin-St Jeor equation
// Assuming gender is male for this example; you can modify this to include gender input
$gender = 'male'; // Placeholder, modify as needed
$height = 175; // Placeholder height in cm, modify as needed

if ($gender === 'male') {
    $bmr = 10 * $weight + 6.25 * $height - 5 * $age + 5;
} else {
    $bmr = 10 * $weight + 6.25 * $height - 5 * $age - 161;
}

// Assuming a sedentary activity level for simplicity
$tdee = $bmr * 1.2;

// Fetch food recommendations based on TDEE
// This is a placeholder; you would implement logic to fetch foods that fit within the TDEE
$recommendedFoods = [
    ['name' => 'Chicken Breast', 'calories' => 165, 'protein' => 31, 'fat' => 3.6, 'carbs' => 0],
    ['name' => 'Broccoli', 'calories' => 55, 'protein' => 4, 'fat' => 0.6, 'carbs' => 11],
    ['name' => 'Brown Rice', 'calories' => 215, 'protein' => 5, 'fat' => 1.6, 'carbs' => 45],
    // Add more food items as needed
];

// Return the recommended foods
echo json_encode(['recommendedFoods' => $recommendedFoods]);
exit;
?>
