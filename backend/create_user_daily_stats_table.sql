CREATE TABLE user_daily_stats (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    date DATE NOT NULL,
    calories_burned INT DEFAULT 0,
    steps INT DEFAULT 0,
    workout_duration INT DEFAULT 0,
    FOREIGN KEY (user_id) REFERENCES users2(id) ON DELETE CASCADE
);
