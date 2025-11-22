-- =====================================================
-- Add Instructor Fields to Users Table
-- =====================================================

-- USE online_teach;

-- Add expertise column to users table (bio already exists)
ALTER TABLE users 
ADD COLUMN expertise VARCHAR(255) DEFAULT NULL AFTER bio;

-- Verify the migration
SELECT 'Instructor fields added to users table successfully!' as Status;

-- Show updated table structure
DESCRIBE users;
