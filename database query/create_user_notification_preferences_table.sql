CREATE TABLE IF NOT EXISTS user_notification_preferences (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    water_reminder_time TIME DEFAULT NULL,
    exercise_reminder_time TIME DEFAULT NULL
);
