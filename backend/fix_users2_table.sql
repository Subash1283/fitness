-- Fix users2 table by adding missing columns
-- This script adds the is_verified and created_at columns to users2 table

ALTER TABLE users2 
ADD COLUMN is_verified TINYINT(1) DEFAULT 0 AFTER password,
ADD COLUMN created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP AFTER role_id;

-- Update existing records to have is_verified = 1 for backwards compatibility
UPDATE users2 SET is_verified = 1 WHERE id > 0;
