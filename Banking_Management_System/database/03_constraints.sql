-- ============================================================
-- FILE: 03_constraints.sql
-- PROJECT: Banking Transaction Management System
-- DESCRIPTION: Demonstrates adding constraints, unique keys,
--              foreign keys, check constraints, and indexes
--              via ALTER TABLE, plus user privilege management.
-- ============================================================

USE Banking_Management_System;

-- ------------------------------------------------------------
-- 1. ADDING PERFORMANCE INDEXES VIA ALTER TABLE
-- ------------------------------------------------------------

-- Add composite index on Transactions for account and transaction_date
-- Optimizes transaction history retrieval sorted by date
ALTER TABLE Transactions
    ADD INDEX idx_txn_acc_date (account_id, transaction_date DESC);

-- Add index on customer name for search operations in Admin portal
ALTER TABLE Customers
    ADD INDEX idx_customer_name (customer_name);

-- Add index on Beneficiaries beneficiary_account_number for lookup
ALTER TABLE Beneficiaries
    ADD INDEX idx_bene_acc_num (beneficiary_account_number);

-- ------------------------------------------------------------
-- 2. DEMONSTRATING CHECK CONSTRAINTS (MySQL 8.0+)
-- ------------------------------------------------------------

-- Ensure positive balances for Accounts
-- (Note: Also defined in create_tables, demonstrating ALTER syntax)
ALTER TABLE Accounts
    ADD CONSTRAINT chk_min_balance CHECK (balance >= 0.00);

-- Ensure transaction amount is strictly positive
ALTER TABLE Transactions
    ADD CONSTRAINT chk_positive_txn CHECK (amount > 0.00);

-- ------------------------------------------------------------
-- 3. DEMONSTRATING REFERENTIAL INTEGRITY ACTIONS
-- ------------------------------------------------------------
-- Customers -> Accounts : RESTRICT on DELETE (cannot delete customer with open accounts)
-- Customers -> Beneficiaries : CASCADE on DELETE (deleting customer removes saved beneficiaries)
-- Accounts -> Transactions : RESTRICT on DELETE (cannot delete account with audit transactions)

-- Verification query for table constraints
SELECT 
    CONSTRAINT_NAME, 
    TABLE_NAME, 
    CONSTRAINT_TYPE
FROM 
    information_schema.TABLE_CONSTRAINTS
WHERE 
    TABLE_SCHEMA = 'Banking_Management_System'
ORDER BY 
    TABLE_NAME, CONSTRAINT_TYPE;

-- ------------------------------------------------------------
-- 4. ROLE-BASED ACCESS CONTROL (GRANT / REVOKE DEMONSTRATION)
-- Run with DBA (root) privileges in MySQL Workbench
-- ------------------------------------------------------------

-- Create Application User with restricted DML privileges
-- CREATE USER IF NOT EXISTS 'bank_app_user'@'localhost' IDENTIFIED BY 'BankApp@Secure2024!';

-- Grant DML privileges on specific tables required for web application
-- GRANT SELECT, INSERT, UPDATE ON Banking_Management_System.Customers TO 'bank_app_user'@'localhost';
-- GRANT SELECT, INSERT, UPDATE ON Banking_Management_System.Accounts TO 'bank_app_user'@'localhost';
-- GRANT SELECT, INSERT ON Banking_Management_System.Transactions TO 'bank_app_user'@'localhost';
-- GRANT SELECT, INSERT, DELETE ON Banking_Management_System.Beneficiaries TO 'bank_app_user'@'localhost';
-- GRANT SELECT, INSERT ON Banking_Management_System.Transaction_Logs TO 'bank_app_user'@'localhost';
-- GRANT SELECT ON Banking_Management_System.Admin TO 'bank_app_user'@'localhost';

-- Grant execution privileges on stored procedures
-- GRANT EXECUTE ON PROCEDURE Banking_Management_System.sp_register_customer TO 'bank_app_user'@'localhost';
-- GRANT EXECUTE ON PROCEDURE Banking_Management_System.sp_create_account TO 'bank_app_user'@'localhost';
-- GRANT EXECUTE ON PROCEDURE Banking_Management_System.sp_deposit TO 'bank_app_user'@'localhost';
-- GRANT EXECUTE ON PROCEDURE Banking_Management_System.sp_withdraw TO 'bank_app_user'@'localhost';
-- GRANT EXECUTE ON PROCEDURE Banking_Management_System.sp_transfer_funds TO 'bank_app_user'@'localhost';
-- GRANT EXECUTE ON PROCEDURE Banking_Management_System.sp_get_balance TO 'bank_app_user'@'localhost';

-- Demonstrate REVOKE (prevent accidental customer deletion by application)
-- REVOKE DELETE ON Banking_Management_System.Customers FROM 'bank_app_user'@'localhost';
-- REVOKE DROP ON Banking_Management_System.* FROM 'bank_app_user'@'localhost';

-- FLUSH PRIVILEGES;

SELECT '03_constraints.sql executed successfully.' AS Status;
