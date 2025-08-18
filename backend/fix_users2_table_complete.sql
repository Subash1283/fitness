-- Complete fix for users2 table to support admin user management
-- This script adds missing columns and ensures proper structure

USE fitness_hub;

-- Check if is_verified column exists, if not add it
ALTER TABLE users2 
ADD COLUMN IF NOT EXISTS is_verified TINYINT(1) DEFAULT 0 COMMENT '0=pending, 1=verified';

-- Check if approved column exists, if not add it
ALTER TABLE users2 
ADD COLUMN IF NOT EXISTS approved TINYINT(1) DEFAULT 0 COMMENT '0=pending, 1=approved';

-- Check if status column exists, if not add it
ALTER TABLE users2 
ADD COLUMN IF NOT EXISTS status ENUM('active', 'inactive', 'suspended') DEFAULT 'active';

-- Check if created_at column exists, if not add it
ALTER TABLE users2 
ADD COLUMN IF NOT EXISTS created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP;

-- Check if updated_at column exists, if not add it
ALTER TABLE users2 
ADD COLUMN IF NOT EXISTS updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP;

-- Ensure existing data is properly updated
UPDATE users2 SET is_verified = 1 WHERE is_verified IS NULL;
UPDATE users2 SET approved = 1 WHERE approved IS NULL;
UPDATE users2 SET status = 'active' WHERE status IS NULL;

-- Create indexes for better performance
CREATE INDEX IF NOT EXISTS idx_is_verified ON users2(is_verified);
CREATE INDEX IF NOT EXISTS idx_approved ON users2(approved);
CREATE INDEX IF NOT EXISTS idx_status ON users2(status);

-- Verify the structure
DESCRIBE users2;
