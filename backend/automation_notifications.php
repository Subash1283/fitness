<?php
header('Content-Type: application/json');
require_once 'db.php';

// Function to send automated notifications
function sendAutomatedNotification($userId, $type, $title, $message) {
    global $conn;
    
    $stmt = $conn->prepare("INSERT INTO notifications (user_id, title, message, type, is_read, created_at) VALUES (?, ?, ?, ?, 0, NOW())");
    $stmt->bind_param("isss", $userId, $title, $message, $type);
    return $stmt->execute();
}

// Function to get users with notification preferences
function getUsersWithPreferences() {
    global $conn;
    
    $result = $conn->query("SELECT u.id, u.username, u.email, n.workout_reminder_time, n.diet_reminder_time 
                           FROM users2 u 
                           LEFT JOIN user_notification_preferences n ON u.id = n.user_id 
                           WHERE u.approved = 1");
    
    return $result->fetch_all(MYSQLI_ASSOC);
}

// Function to send daily workout reminders
function sendWorkoutReminders() {
    global $conn;
    
    $currentTime = date('H:i');
    $users = getUsersWithPreferences();
    
    $count = 0;
    foreach ($users as $user) {
        if ($user['workout_reminder_time'] === $currentTime) {
            $title = "Workout Reminder";
            $message = "Time for your daily workout! Stay consistent with your fitness goals.";
            
            if (sendAutomatedNotification($user['id'], 'workout', $title, $message)) {
                $count++;
            }
        }
    }
    
    return $count;
}

// Function to send diet reminders
function sendDietReminders() {
    global $conn;
    
    $currentTime = date('H:i');
    $users = getUsersWithPreferences();
    
    $count = 0;
    foreach ($users as $user) {
        if ($user['diet_reminder_time'] === $currentTime) {
            $title = "Diet Reminder";
            $message = "Don't forget to log your meals and stay on track with your nutrition plan!";
            
            if (sendAutomatedNotification($user['id'], 'diet', $title, $message)) {
                $count++;
            }
        }
    }
    
    return $count;
}

// Function to send weekly progress summary
function sendWeeklyProgressSummary() {
    global $conn;
    
    $today = date('w'); // 0 = Sunday, 6 = Saturday
    if ($today == 0) { // Send on Sundays
        $users = getUsersWithPreferences();
        
        $count = 0;
        foreach ($users as $user) {
            // Get weekly stats
            $stmt = $conn->prepare("SELECT SUM(duration) as total_minutes, SUM(calories_burned) as total_calories 
                                  FROM workout_stats 
                                  WHERE user_id = ? AND workout_date >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)");
            $stmt->bind_param("i", $user['id']);
            $stmt->execute();
            $result = $stmt->get_result();
            $stats = $result->fetch_assoc();
            
            $title = "Weekly Progress Summary";
            $message = "Great job this week! You completed {$stats['total_minutes']} minutes of workouts and burned {$stats['total_calories']} calories.";
            
            if (sendAutomatedNotification($user['id'], 'system', $title, $message)) {
                $count++;
            }
        }
        
        return $count;
    }
    
    return 0;
}

// Handle API requests
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    switch ($action) {
        case 'send_workout_reminders':
            $count = sendWorkoutReminders();
            echo json_encode(['success' => true, 'message' => "Sent $count workout reminders"]);
            break;
            
        case 'send_diet_reminders':
            $count = sendDietReminders();
            echo json_encode(['success' => true, 'message' => "Sent $count diet reminders"]);
            break;
            
        case 'send_weekly_summary':
            $count = sendWeeklyProgressSummary();
            echo json_encode(['success' => true, 'message' => "Sent $count weekly summaries"]);
            break;
            
        default:
            echo json_encode(['success' => false, 'error' => 'Invalid action']);
    }
} else {
    echo json_encode(['success' => false, 'error' => 'Invalid request method']);
}

$conn->close();
?>
