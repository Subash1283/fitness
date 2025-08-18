-- Create workout_stats table to store user workout data
CREATE TABLE IF NOT EXISTS workout_stats (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    workout_date DATE NOT NULL,
    duration FLOAT NOT NULL, -- in minutes
    calories_burned INT NOT NULL,
    FOREIGN KEY (user_id) REFERENCES users2(id) ON DELETE CASCADE,
    UNIQUE KEY unique_user_workout_date (user_id, workout_date)
);

-- Insert sample workout data for demonstration
INSERT INTO workout_stats (user_id, workout_date, duration, calories_burned) VALUES
(1, '2025-01-15', 30, 250),
(1, '2025-01-16', 45, 380),
(2, '2025-01-15', 20, 150),
(2, '2025-01-16', 25, 180),
(3, '2025-01-15', 60, 500),
(3, '2025-01-16', 75, 620),
(4, '2025-01-15', 15, 120),
(4, '2025-01-16', 20, 160),
(5, '2025-01-15', 90, 750),
(5, '2025-01-16', 120, 900);
