 <?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

session_start();
require_once 'db.php';

try {
    $user_id = isset($_GET['user_id']) ? intval($_GET['user_id']) : null; 
    error_log("User ID: " . $user_id); // Log the user ID for debugging
    if (!$user_id && isset($_SESSION['user_id'])) {
        $user_id = intval($_SESSION['user_id']);
    }
    $interval = isset($_GET['interval']) ? $_GET['interval'] : null;
    $action = isset($_GET['action']) ? $_GET['action'] : null;

    if ($action === 'raw_for_clustering') {
        // Return raw workout data for clustering (duration and calories only)
        $sql = "SELECT 
                    workout_date,
                    duration,
                    calories_burned
                FROM workout_stats
                WHERE user_id = ?
                ORDER BY workout_date DESC";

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

        echo json_encode([
            'success' => true,
            'data' => $workoutData,
            'count' => count($workoutData),
        ]);
        $conn->close();
        exit;
    }

    if ($interval && in_array($interval, ['daily', 'weekly', 'monthly', 'yearly'])) {
        // Fetch from pre-aggregated table user_workout_aggregated_stats
        $sql = "SELECT 
                    user_id,
                    interval_start_date,
                    total_calories,
                    total_duration
                FROM user_workout_aggregated_stats
                WHERE interval_type = ?";

        if ($user_id) {
            $sql .= " AND user_id = ?";
        }

        $sql .= " ORDER BY interval_start_date DESC";

        $stmt = $conn->prepare($sql);

        if ($user_id) {
            $stmt->bind_param("si", $interval, $user_id);
        } else {
            $stmt->bind_param("s", $interval);
        }

        $stmt->execute();
        $result = $stmt->get_result();

        $workoutData = [];
        while ($row = $result->fetch_assoc()) {
            $workoutData[] = [
                'user_id' => $row['user_id'],
                'interval_start_date' => $row['interval_start_date'],
                'total_calories' => intval($row['total_calories']),
                'total_duration' => floatval($row['total_duration'])
            ];
        }

        error_log("get_workout_stats.php: Returning " . count($workoutData) . " records for interval $interval and user_id $user_id");
        echo json_encode([
            'success' => true,
            'data' => $workoutData,
            'count' => count($workoutData)
        ]);
    } else {
        // No interval, return raw data
        $sql = "SELECT 
                    ws.user_id,
                    ws.workout_date,
                    ws.duration,
                    ws.calories_burned,
                    u.username
                FROM workout_stats ws
                JOIN users2 u ON ws.user_id = u.id";

        if ($user_id) {
            $sql .= " WHERE ws.user_id = ?";
        }

        $sql .= " ORDER BY ws.workout_date DESC";

        $stmt = $conn->prepare($sql);

        if ($user_id) {
            $stmt->bind_param("i", $user_id);
        }

        $stmt->execute();
        $result = $stmt->get_result();

        $workoutData = [];
        while ($row = $result->fetch_assoc()) {
            $workoutData[] = [
                'user_id' => $row['user_id'],
                'username' => $row['username'],
                'workout_date' => $row['workout_date'],
                'duration' => floatval($row['duration']),
                'calories_burned' => intval($row['calories_burned'])
            ];
        }

        echo json_encode([
            'success' => true,
            'data' => $workoutData,
            'count' => count($workoutData)
        ]);
    }
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}

$conn->close();
?>
