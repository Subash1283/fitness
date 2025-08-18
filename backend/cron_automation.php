<?php
// This script should be run via cron job every hour
require_once 'db.php';

// Include the automation functions
require_once 'automation_notifications.php';

// Log the execution
$logFile = 'automation_log.txt';
$timestamp = date('Y-m-d H:i:s');

// Send workout reminders
$workoutCount = sendWorkoutReminders();

// Send diet reminders
$dietCount = sendDietReminders();

// Send weekly progress summary (only on Sundays)
$weeklyCount = sendWeeklyProgressSummary();

// Log the results
$logMessage = "[$timestamp] Automation executed: $workoutCount workout reminders, $dietCount diet reminders, $weeklyCount weekly summaries\n";
file_put_contents($logFile, $logMessage, FILE_APPEND | LOCK_EX);

echo "Automation completed successfully\n";
?>
