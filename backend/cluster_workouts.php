<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

session_start();
require_once 'db.php';

class KMeansClustering {
    private $k;
    private $maxIterations;
    
    public function __construct($k = 3, $maxIterations = 100) {
        $this->k = $k;
        $this->maxIterations = $maxIterations;
    }
    
    public function fit($data) {
        if (empty($data)) return [];
        
        // Initialize centroids randomly
        $centroids = $this->initializeCentroids($data);
        $clusters = [];
        
        for ($iteration = 0; $iteration < $this->maxIterations; $iteration++) {
            // Assign points to nearest centroid
            $clusters = $this->assignClusters($data, $centroids);
            
            // Update centroids
            $newCentroids = $this->updateCentroids($clusters);
            
            // Check for convergence
            if ($this->hasConverged($centroids, $newCentroids)) {
                break;
            }
            
            $centroids = $newCentroids;
        }
        
        return [
            'clusters' => $clusters,
            'centroids' => $centroids,
            'iterations' => $iteration + 1
        ];
    }
    
    private function initializeCentroids($data) {
        $minDuration = min(array_column($data, 'duration'));
        $maxDuration = max(array_column($data, 'duration'));
        $minCalories = min(array_column($data, 'calories_burned'));
        $maxCalories = max(array_column($data, 'calories_burned'));
        
        $centroids = [];
        for ($i = 0; $i < $this->k; $i++) {
            $centroids[] = [
                'duration' => $minDuration + ($maxDuration - $minDuration) * (mt_rand() / mt_getrandmax()),
                'calories_burned' => $minCalories + ($maxCalories - $minCalories) * (mt_rand() / mt_getrandmax())
            ];
        }
        return $centroids;
    }
    
    private function assignClusters($data, $centroids) {
        $clusters = array_fill(0, $this->k, []);
        
        foreach ($data as $point) {
            $minDistance = PHP_FLOAT_MAX;
            $closestCentroid = 0;
            
            foreach ($centroids as $i => $centroid) {
                $distance = $this->euclideanDistance($point, $centroid);
                if ($distance < $minDistance) {
                    $minDistance = $distance;
                    $closestCentroid = $i;
                }
            }
            
            $clusters[$closestCentroid][] = $point;
        }
        
        return $clusters;
    }
    
    private function updateCentroids($clusters) {
        $centroids = [];
        
        foreach ($clusters as $cluster) {
            if (empty($cluster)) {
                $centroids[] = ['duration' => 0, 'calories_burned' => 0];
                continue;
            }
            
            $sumDuration = 0;
            $sumCalories = 0;
            
            foreach ($cluster as $point) {
                $sumDuration += $point['duration'];
                $sumCalories += $point['calories_burned'];
            }
            
            $centroids[] = [
                'duration' => $sumDuration / count($cluster),
                'calories_burned' => $sumCalories / count($cluster)
            ];
        }
        
        return $centroids;
    }
    
    private function hasConverged($oldCentroids, $newCentroids) {
        $threshold = 0.001;
        
        foreach ($oldCentroids as $i => $old) {
            $distance = $this->euclideanDistance($old, $newCentroids[$i]);
            if ($distance > $threshold) {
                return false;
            }
        }
        
        return true;
    }
    
    private function euclideanDistance($point1, $point2) {
        $dx = $point1['duration'] - $point2['duration'];
        $dy = $point1['calories_burned'] - $point2['calories_burned'];
        return sqrt($dx * $dx + $dy * $dy);
    }
}

try {
    $user_id = isset($_GET['user_id']) ? intval($_GET['user_id']) : null;
    if (!$user_id && isset($_SESSION['user_id'])) {
        $user_id = intval($_SESSION['user_id']);
    }
    
    if (!$user_id) {
        throw new Exception('User ID required');
    }
    
    $k = isset($_GET['k']) ? intval($_GET['k']) : 3;
    $k = max(2, min(5, $k)); // Limit k between 2-5
    
    // Fetch workout data
    $sql = "SELECT 
                workout_date,
                duration,
                calories_burned
            FROM workout_stats
            WHERE user_id = ?
            ORDER BY workout_date DESC
            LIMIT 50";
    
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    $workoutData = [];
    while ($row = $result->fetch_assoc()) {
        $workoutData[] = [
            'workout_date' => $row['workout_date'],
            'duration' => floatval($row['duration']),
            'calories_burned' => intval($row['calories_burned'])
        ];
    }
    
    if (empty($workoutData)) {
        echo json_encode([
            'success' => true,
            'clusters' => [],
            'message' => 'No workout data available for clustering'
        ]);
        exit;
    }
    
    // Perform K-means clustering
    $kmeans = new KMeansClustering($k);
    $result = $kmeans->fit($workoutData);
    
    // Add cluster labels and insights
    $clusterInsights = [];
    foreach ($result['clusters'] as $i => $cluster) {
        if (!empty($cluster)) {
            $avgDuration = array_sum(array_column($cluster, 'duration')) / count($cluster);
            $avgCalories = array_sum(array_column($cluster, 'calories_burned')) / count($cluster);
            
            $clusterInsights[] = [
                'cluster_id' => $i,
                'count' => count($cluster),
                'avg_duration' => round($avgDuration, 1),
                'avg_calories' => round($avgCalories, 0),
                'intensity_level' => $this->getIntensityLevel($avgDuration, $avgCalories),
                'workouts' => $cluster
            ];
        }
    }
    
    echo json_encode([
        'success' => true,
        'clusters' => $clusterInsights,
        'total_workouts' => count($workoutData),
        'k_value' => $k
    ]);
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}

function getIntensityLevel($duration, $calories) {
    $intensity = $calories / max($duration, 1);
    
    if ($intensity < 5) return 'Low Intensity';
    if ($intensity < 10) return 'Medium Intensity';
    return 'High Intensity';
}

function getDietRecommendations($intensityLevel) {
    switch ($intensityLevel) {
        case 'Low Intensity':
            return 'Focus on balanced meals with moderate carbs and proteins. Include fruits and vegetables.';
        case 'Medium Intensity':
            return 'Incorporate lean proteins, whole grains, and healthy fats. Stay hydrated.';
        case 'High Intensity':
            return 'Increase protein intake and consider complex carbs for energy. Include recovery foods post-workout.';
        default:
            return 'Consult a nutritionist for personalized advice.';
    }
}

$conn->close();
?>
