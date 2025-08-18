-- Create daily_tasks table to store daily to-do items for users
CREATE TABLE IF NOT EXISTS daily_tasks (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    task_description VARCHAR(255) NOT NULL,
    is_completed BOOLEAN DEFAULT FALSE,
    task_date DATE NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users2(id) ON DELETE CASCADE,
    UNIQUE KEY unique_user_task_date (user_id, task_description, task_date)
);
