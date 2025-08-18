<?php
// get_workout_cluster_data_fixed.php
// This endpoint returns actual clustering data based on real workout statistics

header('Content-Type: application/json');
session_start();

if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

$userId = $_SESSION['user_id'];

require_once 'db.php';

try {
    // Get actual workout data for clustering
    $sql = "SELECT 
                workout_date,
                duration,
                calories_burned,
                COUNT(*) as workout_count
            FROM workout_stats 
            WHERE user_id = ? 
            GROUP BY workout_date, duration, calories_burned
            ORDER BY workout_date DESC";
    
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $userId);
    $stmt->execute();
    $result = $stmt->get_result();
    
    $workouts = [];
    $totalWorkouts = 0;
    $totalDuration = 0;
    $totalCalories = 0;
    
    while ($row = $result->fetch_assoc()) {
        $workouts[] = [
            'date' => $row['workout_date'],
            'duration' => floatval($row['duration']),
            'calories' => intval($row['calories_burned']),
            'count' => intval($row['workout_count'])
        ];
        $totalWorkouts += $row['workout_count'];
        $totalDuration += $row['duration'] * $row['workout_count'];
        $totalCalories += $row['calories_burned'] * $row['workout_count'];
    }
    
    // Create dynamic clusters based on workout patterns
    $clusters = [];
    
    if (count($workouts) > 0) {
        // Calculate average values
        $avgDuration = $totalDuration / $totalWorkouts;
        $avgCalories = $totalCalories / $totalWorkouts;
        
        // Define cluster boundaries
        $highIntensityThreshold = $avgCalories * 1.5;
        $lowIntensityThreshold = $avgCalories * 0.7;
        
        // Count workouts in each cluster
        $highIntensityCount = 0;
        $mediumIntensityCount = 0;
        $lowIntensityCount = 0;
        $cardioCount = 0;
        $strengthCount = 0;
        
        foreach ($workouts as $workout) {
            // Intensity-based clustering
            if ($workout['calories'] >= $highIntensityThreshold) {
                $highIntensityCount += $workout['count'];
            } elseif ($workout['calories'] <= $lowIntensityThreshold) {
                $lowIntensityCount += $workout['count'];
            } else {
                $mediumIntensityCount += $workout['count'];
            }
            
            // Duration-based clustering (cardio vs strength)
            if ($workout['duration'] >= 30) {
                $cardioCount += $workout['count'];
            } else {
                $strengthCount += $workout['count'];
            }
        }
        
        // Build cluster data
        if ($highIntensityCount > 0) {
            $clusters[] = [
                'name' => 'High Intensity',
                'count' => $highIntensityCount,
                'description' => 'Workouts with high calorie burn (>150% of average)',
                'color' => 'rgba(255, 99, 132, 0.8)'
            ];
        }
        
        if ($mediumIntensityCount > 0) {
            $clusters[] = [
                'name' => 'Medium Intensity',
                'count' => $mediumIntensityCount,
                'description' => 'Workouts with moderate calorie burn',
                'color' => 'rgba(54, 162, 235, 0.8)'
            ];
        }
        
        if ($lowIntensityCount > 0) {
            $clusters[] = [
                'name' => 'Low Intensity',
                'count' => $lowIntensityCount,
                'description' => 'Workouts with low calorie burn (<70% of average)',
                'color' => 'rgba(255, 206, 86, 0.8)'
            ];
        }
        
        if ($cardioCount > 0) {
            $clusters[] = [
                'name' => 'Cardio Focus',
                'count' => $cardioCount,
                'description' => 'Longer duration workouts (30+ minutes)',
                'color' => 'rgba(75, 192, 192, 0.8)'
            ];
        }
        
        if ($strengthCount > 0) {
            $clusters[] = [
                'name' => 'Strength Focus',
                'count' => $strengthCount,
                'description' => 'Shorter duration workouts (<30 minutes)',
                'color' => 'rgba(153, 102, 255, 0.8)'
            ];
        }
        
        // Add summary statistics
        $summary = [
            'total_workouts' => $totalWorkouts,
            'total_duration' => round($totalDuration, 2),
            'total_calories' => $totalCalories,
            'avg_duration' => round($avgDuration, 2),
            'avg_calories' => round($avgCalories, 0)
        ];
    }
    
    // Return cluster data
    $output = json_encode([
        'success' => true,
        'clusters' => $clusters,
        'summary' => $summary,
        'total_workouts' => $totalWorkouts
    ]);
    
    // Log the output for debugging
    error_log($output);
    
    echo $output;
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}

$conn->close();
?>
