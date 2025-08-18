-- Query to get user emails for sending notifications
SELECT email FROM users2 WHERE id = ?;

-- Alternatively, to get emails of all users (for bulk notifications)
-- SELECT email FROM users2 WHERE email IS NOT NULL;

-- This query can be used in backend/send_notifications.php or any notification sending script
