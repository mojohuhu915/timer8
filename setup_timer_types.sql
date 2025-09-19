-- SQL script to add timer_type and multiplier columns to existing timers table
-- Run this script if you have an existing timer8 installation

-- Check if timer_type column exists, if not add it
SET @col_exists = 0;
SELECT COUNT(*) INTO @col_exists 
FROM INFORMATION_SCHEMA.COLUMNS 
WHERE TABLE_SCHEMA = DATABASE() 
AND TABLE_NAME = 'timers' 
AND COLUMN_NAME = 'timer_type';

SET @sql = IF(@col_exists = 0, 
    'ALTER TABLE timers ADD COLUMN timer_type ENUM(''earning'',''consuming'') NOT NULL DEFAULT ''earning'' AFTER categories',
    'SELECT "timer_type column already exists" as message');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Check if multiplier column exists, if not add it
SET @col_exists = 0;
SELECT COUNT(*) INTO @col_exists 
FROM INFORMATION_SCHEMA.COLUMNS 
WHERE TABLE_SCHEMA = DATABASE() 
AND TABLE_NAME = 'timers' 
AND COLUMN_NAME = 'multiplier';

SET @sql = IF(@col_exists = 0, 
    'ALTER TABLE timers ADD COLUMN multiplier DECIMAL(4,2) NOT NULL DEFAULT ''1.00'' AFTER timer_type',
    'SELECT "multiplier column already exists" as message');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Update any existing timers to have proper default values
UPDATE timers 
SET timer_type = 'earning', multiplier = 1.00 
WHERE timer_type IS NULL OR multiplier IS NULL;

-- Show the updated table structure
DESCRIBE timers;
