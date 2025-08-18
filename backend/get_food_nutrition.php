<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

// USDA FoodData Central API credentials
// You need to get your own API key from https://fdc.nal.usda.gov/api-key-signup.html
$apiKey = 'BZOIEPDRzNmphMnrGCQfZUnBQ2AquXDvdqbtkG95';

// Check if a food query was provided
if (!isset($_GET['query']) || empty(trim($_GET['query']))) {
    http_response_code(400);
    echo json_encode(['error' => 'Please provide a food name.']);
    exit;
}

$foodQuery = trim($_GET['query']);

// Search for food items using USDA FoodData Central API
$searchUrl = "https://api.nal.usda.gov/fdc/v1/foods/search?api_key=" . urlencode($apiKey) . "&query=" . urlencode($foodQuery) . "&pageSize=1";

$ch = curl_init();
curl_setopt($ch, CURLOPT_URL, $searchUrl);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_TIMEOUT, 10);
$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$curlError = curl_error($ch);
curl_close($ch);

if ($curlError) {
    http_response_code(500);
    echo json_encode(['error' => 'Curl error', 'details' => $curlError]);
    exit;
}

if ($httpCode !== 200) {
    http_response_code($httpCode);
    echo json_encode(['error' => 'API request failed.']);
    exit;
}

$data = json_decode($response, true);

if (empty($data['foods']) || count($data['foods']) === 0) {
    http_response_code(404);
    echo json_encode(['error' => "No food data found for '{$foodQuery}'."]);
    exit;
}

$foodItem = $data['foods'][0];

// Extract nutrition info (calories, protein, fat, carbs)
$nutrients = [
    'calories' => 0,
    'protein' => 0,
    'fat' => 0,
    'carbs' => 0
];

foreach ($foodItem['foodNutrients'] as $nutrient) {
    $name = strtolower($nutrient['nutrientName']);
    $value = $nutrient['value'] ?? 0;
    if (strpos($name, 'energy') !== false) {
        $nutrients['calories'] = round($value);
    } elseif (strpos($name, 'protein') !== false) {
        $nutrients['protein'] = round($value, 2);
    } elseif (strpos($name, 'total lipid') !== false || strpos($name, 'fat') !== false) {
        $nutrients['fat'] = round($value, 2);
    } elseif (strpos($name, 'carbohydrate') !== false) {
        $nutrients['carbs'] = round($value, 2);
    }
}

// Static mapping of food keywords to image URLs
$imageMap = [
    'apple' => '../images/apple.jpg',
    'banana' => '../images/banana.jpg',
    'cucumber' => '../images/cucumber.jpg',
    'meat' => '../images/meat.jpg',
    'oats' => '../images/oats.jpg',
    'peanut' => '../images/penuts.jpg',
    'penut' => '../images/penuts.jpg',
    'yogurt' => '../images/yogurt.jpg',
    'pho' => '../images/pho.jpg',
    'salmon' => '../images/sal.jpg',
    'sal' => '../images/sal.jpg',
    'fish' => '../images/fish.jpeg',
    'egg' => '../images/egg.jpg',
    'mutton' => '../images/mutton.jpg',
    'gram' => '../images/gram.jpg',
    'soyabean' => '../images/soyabeans.jpg',
     'rice' => '../images/rice.jpeg'
    
];

// Determine image URL based on food description keywords
$imageUrl = null;
$foodDescLower = strtolower($foodItem['description'] ?? '');
foreach ($imageMap as $keyword => $imgPath) {
    if (strpos($foodDescLower, $keyword) !== false) {
        $imageUrl = $imgPath;
        break;
    }
}

$result = [
    'food' => $foodItem['description'] ?? 'Unknown',
    'calories' => $nutrients['calories'],
    'protein' => $nutrients['protein'],
    'fat' => $nutrients['fat'],
    'carbs' => $nutrients['carbs'],
    'image' => $imageUrl
];

echo json_encode($result);
exit;
?>
