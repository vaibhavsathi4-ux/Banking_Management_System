-- ============================================================
-- FILE: 01_create_database.sql
-- PROJECT: Banking Transaction Management System
-- DESCRIPTION: Creates the main database with proper charset
-- ============================================================

-- Drop existing database if present (clean slate for dev)
DROP DATABASE IF EXISTS Banking_Management_System;

-- Create database with utf8mb4 for full Unicode support (emojis, multilingual)
CREATE DATABASE Banking_Management_System
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

-- Switch to our new database
USE Banking_Management_System;

-- ============================================================
-- USER & PRIVILEGE SETUP (run as root / DBA)
-- Uncomment and execute these when setting up production:
-- ============================================================

-- CREATE USER 'bank_user'@'localhost' IDENTIFIED BY 'SecurePass123!';
-- GRANT SELECT, INSERT, UPDATE, DELETE ON Banking_Management_System.* TO 'bank_user'@'localhost';
-- FLUSH PRIVILEGES;

-- Verify creation
SELECT 'Database Banking_Management_System created successfully.' AS Status;
SHOW DATABASES LIKE 'Banking_Management_System';
