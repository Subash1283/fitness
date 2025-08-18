-- Query to insert or update user fitness goals

-- Insert a new goal
INSERT INTO user_goals (user_id, goal_type, goal_value)
VALUES (?, ?, ?);

-- Update an existing goal for a user and goal_type
UPDATE user_goals
SET goal_value = ?
WHERE user_id = ? AND goal_type = ?;

-- Query to get all goals for a user
SELECT goal_type, goal_value
FROM user_goals
WHERE user_id = ?;
