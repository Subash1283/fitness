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

// Define weight categories
$weightCategory = '';
if ($weight < 50) {
    $weightCategory = 'underweight';
} elseif ($weight >= 50 && $weight < 70) {
    $weightCategory = 'normal';
} elseif ($weight >= 70 && $weight < 90) {
    $weightCategory = 'overweight';
} else {
    $weightCategory = 'obese';
}

// Define age categories
$ageCategory = '';
if ($age < 18) {
    $ageCategory = 'teen';
} elseif ($age >= 18 && $age < 40) {
    $ageCategory = 'adult';
} elseif ($age >= 40 && $age < 60) {
    $ageCategory = 'middle_age';
} else {
    $ageCategory = 'senior';
}

// Comprehensive food database with images and categories
$foodDatabase = [
    // High protein foods for muscle building
    'high_protein' => [
          ['name' => 'Greek Yogurt', 'calories' => 59, 'protein' => 10, 'fat' => 0.4, 'carbs' => 3.6, 'image' => '../images/yogurt.jpg', 'category' => 'dairy'],
        ['name' => 'Tofu', 'calories' => 76, 'protein' => 8, 'fat' => 4.8, 'carbs' => 1.9, 'image' => '../images/tofu.jpg', 'category' => 'protein'],
        ['name' => 'Grilled Chicken Breast', 'calories' => 165, 'protein' => 31, 'fat' => 3.6, 'carbs' => 0, 'image' => '../images/chicken.jpg', 'category' => 'protein'],
        ['name' => 'Salmon Fillet', 'calories' => 206, 'protein' => 22, 'fat' => 13, 'carbs' => 0, 'image' => '../images/salmon.jpeg', 'category' => 'protein'],
        ['name' => 'Eggs', 'calories' => 78, 'protein' => 6, 'fat' => 5, 'carbs' => 0.6, 'image' => '../images/egg.jpg', 'category' => 'protein'],

    ],
    
    // Weight loss foods
    'weight_loss' => [
        ['name' => 'Broccoli', 'calories' => 55, 'protein' => 4, 'fat' => 0.6, 'carbs' => 11, 'image' => '../images/brocaulli.jpeg', 'category' => 'vegetable'],
        ['name' => 'Spinach', 'calories' => 23, 'protein' => 3, 'fat' => 0.4, 'carbs' => 3.6, 'image' => '../images/spinach.jpeg', 'category' => 'vegetable'],
        ['name' => 'Cucumber', 'calories' => 16, 'protein' => 0.7, 'fat' => 0.1, 'carbs' => 3.6, 'image' => '../images/cucumber.jpg', 'category' => 'vegetable'],
        ['name' => 'Apple', 'calories' => 52, 'protein' => 0.3, 'fat' => 0.2, 'carbs' => 14, 'image' => '../images/apple.jpg', 'category' => 'fruit'],
        ['name' => 'Oatmeal', 'calories' => 68, 'protein' => 2.4, 'fat' => 1.4, 'carbs' => 12, 'image' => '../images/oatmeal.jpeg', 'category' => 'grain'],
    ],
    
    // Weight gain foods
    'weight_gain' => [
        ['name' => 'Avocado', 'calories' => 160, 'protein' => 2, 'fat' => 15, 'carbs' => 9, 'image' => '../images/aocardo.webp', 'category' => 'fruit'],
        ['name' => 'Nuts Mix', 'calories' => 607, 'protein' => 20, 'fat' => 54, 'carbs' => 21, 'image' => '../images/nuts.jpeg', 'category' => 'nuts'],
        ['name' => 'Whole Wheat Bread', 'calories' => 247, 'protein' => 13, 'fat' => 3.4, 'carbs' => 41, 'image' => '../images/wheat.jpg', 'category' => 'grain'],
        ['name' => 'Brown Rice', 'calories' => 215, 'protein' => 5, 'fat' => 1.6, 'carbs' => 45, 'image' => '../images/brown.jpg', 'category' => 'grain'],
        ['name' => 'Sweet Potato', 'calories' => 86, 'protein' => 1.6, 'fat' => 0.1, 'carbs' => 20, 'image' => '../images/sweet.jpeg', 'category' => 'vegetable'],
    ],
    
    // Senior-friendly foods
    'senior_friendly' => [
        ['name' => 'Yogurt', 'calories' => 59, 'protein' => 10, 'fat' => 0.4, 'carbs' => 3.6, 'image' => '../images/yogurt.jpg', 'category' => 'dairy'],
        ['name' => 'Cooked Vegetables', 'calories' => 35, 'protein' => 2, 'fat' => 0.2, 'carbs' => 7, 'image' => '../images/cooked.jpg', 'category' => 'vegetable'],
        ['name' => 'Soft Fruits', 'calories' => 60, 'protein' => 1, 'fat' => 0.3, 'carbs' => 15, 'image' => '../images/soft.jpg', 'category' => 'fruit'],
        ['name' => 'Fish', 'calories' => 206, 'protein' => 22, 'fat' => 13, 'carbs' => 0, 'image' => '../images/fish.jpeg', 'category' => 'protein'],
        ['name' => 'Eggs', 'calories' => 78, 'protein' => 6, 'fat' => 5, 'carbs' => 0.6, 'image' => '../images/egg.jpg', 'category' => 'protein'],
    ]
];

// Determine recommendation strategy based on weight and age
$recommendedFoods = [];

if ($weightCategory === 'underweight') {
    // Underweight: Focus on calorie-dense, nutrient-rich foods
    $recommendedFoods = array_merge(
        $foodDatabase['weight_gain'],
        $foodDatabase['high_protein']
    );
} elseif ($weightCategory === 'normal') {
    // Normal weight: Balanced diet with focus on maintenance
    $recommendedFoods = array_merge(
        array_slice($foodDatabase['high_protein'], 0, 2),
        array_slice($foodDatabase['weight_loss'], 0, 2),
        array_slice($foodDatabase['weight_gain'], 0, 2)
    );
} elseif ($weightCategory === 'overweight') {
    // Overweight: Focus on weight loss with high protein
    $recommendedFoods = array_merge(
        $foodDatabase['weight_loss'],
        array_slice($foodDatabase['high_protein'], 0, 3)
    );
} else {
    // Obese: Strict weight loss focus
    $recommendedFoods = $foodDatabase['weight_loss'];
}

// Adjust for age-specific needs
if ($ageCategory === 'teen') {
    // Teens need more calories and protein for growth
    $recommendedFoods = array_merge(
        $foodDatabase['high_protein'],
        $foodDatabase['weight_gain']
    );
} elseif ($ageCategory === 'senior') {
    // Seniors need softer, nutrient-dense foods
    $recommendedFoods = $foodDatabase['senior_friendly'];
}

// Shuffle and select 6 unique recommendations
$uniqueFoods = [];
$usedNames = [];
foreach ($recommendedFoods as $food) {
    if (!in_array($food['name'], $usedNames)) {
        $uniqueFoods[] = $food;
        $usedNames[] = $food['name'];
        if (count($uniqueFoods) >= 6) break;
    }
}

// If we don't have enough unique foods, add some from other categories
if (count($uniqueFoods) < 6) {
    $allFoods = array_merge(
        $foodDatabase['high_protein'],
        $foodDatabase['weight_loss'],
        $foodDatabase['weight_gain'],
        $foodDatabase['senior_friendly']
    );
    
    foreach ($allFoods as $food) {
        if (!in_array($food['name'], $usedNames)) {
            $uniqueFoods[] = $food;
            $usedNames[] = $food['name'];
            if (count($uniqueFoods) >= 6) break;
        }
    }
}

// Return personalized recommendations with analysis
echo json_encode([
    'recommendedFoods' => $uniqueFoods,
    'analysis' => [
        'weight_category' => $weightCategory,
        'age_category' => $ageCategory,
        'recommendation_strategy' => $weightCategory === 'underweight' ? 'Weight gain focus' : 
                                   ($weightCategory === 'normal' ? 'Maintenance focus' : 'Weight loss focus'),
        'total_recommendations' => count($uniqueFoods)
    ]
]);
exit;
?>
