-- Add profile_picture column to users table
-- Run this script to add profile picture functionality

USE bookease_db;

-- Add profile_picture column to users table
ALTER TABLE users ADD COLUMN profile_picture VARCHAR(255) DEFAULT NULL COMMENT 'Path to profile picture file';

-- Create uploads directory structure (this needs to be done manually on the server)
-- mkdir -p uploads/profile_pictures
-- chmod 755 uploads/profile_pictures
