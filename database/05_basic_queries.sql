-- ============================================================
-- FILE: 05_basic_queries.sql
-- PROJECT: Banking Transaction Management System
-- DESCRIPTION: 15+ Core SELECT queries demonstrating foundational
--              SQL concepts: projection, selection, sorting,
--              pattern matching, range queries, and NULL handling.
-- ============================================================

USE Banking_Management_System;

-- ------------------------------------------------------------
-- Query 1: Retrieve all registered customers with registration details
-- Concept: Projection and selection without filtering
-- ------------------------------------------------------------
SELECT 
    customer_id, 
    customer_name, 
    email, 
    phone, 
    registration_date
FROM Customers
ORDER BY registration_date DESC;

-- ------------------------------------------------------------
-- Query 2: Retrieve all active bank accounts
-- Concept: WHERE clause with equality predicate
-- ------------------------------------------------------------
SELECT 
    account_id, 
    customer_id, 
    account_number, 
    account_type, 
    balance
FROM Accounts
WHERE account_status = 'Active';

-- ------------------------------------------------------------
-- Query 3: Find high-balance accounts (balance >= 50,000)
-- Concept: Numerical comparison operator
-- ------------------------------------------------------------
SELECT 
    account_number, 
    account_type, 
    balance
FROM Accounts
WHERE balance >= 50000.00
ORDER BY balance DESC;

-- ------------------------------------------------------------
-- Query 4: Search customers by name pattern (contains 'Sharma' or 'Patel')
-- Concept: Pattern matching using LIKE and OR operator
-- ------------------------------------------------------------
SELECT 
    customer_id, 
    customer_name, 
    email, 
    phone
FROM Customers
WHERE customer_name LIKE '%Sharma%' 
   OR customer_name LIKE '%Patel%';

-- ------------------------------------------------------------
-- Query 5: Find all Savings accounts with balance between 20,000 and 80,000
-- Concept: Compound condition with AND and BETWEEN
-- ------------------------------------------------------------
SELECT 
    account_number, 
    account_type, 
    balance
FROM Accounts
WHERE account_type = 'Savings'
  AND balance BETWEEN 20000.00 AND 80000.00;

-- ------------------------------------------------------------
-- Query 6: Retrieve distinct account types available in the bank
-- Concept: DISTINCT keyword to eliminate duplicates
-- ------------------------------------------------------------
SELECT DISTINCT 
    account_type
FROM Accounts;

-- ------------------------------------------------------------
-- Query 7: List the 5 most recent transactions system-wide
-- Concept: ORDER BY with DESC and LIMIT clause
-- ------------------------------------------------------------
SELECT 
    transaction_id, 
    account_id, 
    transaction_type, 
    amount, 
    transaction_date, 
    reference_number
FROM Transactions
ORDER BY transaction_date DESC
LIMIT 5;

-- ------------------------------------------------------------
-- Query 8: Retrieve all deposit transactions sorted by amount descending
-- Concept: WHERE filter on ENUM column with descending sort
-- ------------------------------------------------------------
SELECT 
    transaction_id, 
    account_id, 
    amount, 
    balance_after, 
    reference_number, 
    description
FROM Transactions
WHERE transaction_type = 'Deposit'
ORDER BY amount DESC;

-- ------------------------------------------------------------
-- Query 9: Find transactions made in February 2024
-- Concept: Date range filtering using comparison operators
-- ------------------------------------------------------------
SELECT 
    transaction_id, 
    account_id, 
    transaction_type, 
    amount, 
    transaction_date
FROM Transactions
WHERE transaction_date >= '2024-02-01 00:00:00'
  AND transaction_date <  '2024-03-01 00:00:00'
ORDER BY transaction_date ASC;

-- ------------------------------------------------------------
-- Query 10: Find accounts that belong to specific customers (IDs: 1, 2, 5)
-- Concept: IN operator for set membership testing
-- ------------------------------------------------------------
SELECT 
    account_id, 
    customer_id, 
    account_number, 
    account_type, 
    balance
FROM Accounts
WHERE customer_id IN (1, 2, 5);

-- ------------------------------------------------------------
-- Query 11: Find transaction logs with non-null remarks
-- Concept: IS NOT NULL comparison for handling optional fields
-- ------------------------------------------------------------
SELECT 
    log_id, 
    operation_type, 
    operation_date, 
    remarks, 
    performed_by
FROM Transaction_Logs
WHERE remarks IS NOT NULL
ORDER BY operation_date DESC;

-- ------------------------------------------------------------
-- Query 12: Calculate projected annual interest (4% for Savings)
-- Concept: Arithmetic expression in SELECT projection
-- ------------------------------------------------------------
SELECT 
    account_number, 
    account_type, 
    balance, 
    ROUND(balance * 0.04, 2) AS projected_annual_interest
FROM Accounts
WHERE account_type = 'Savings'
ORDER BY projected_annual_interest DESC;

-- ------------------------------------------------------------
-- Query 13: Search transactions by reference number prefix
-- Concept: Prefix matching on VARCHAR codes
-- ------------------------------------------------------------
SELECT 
    transaction_id, 
    reference_number, 
    transaction_type, 
    amount, 
    status
FROM Transactions
WHERE reference_number LIKE 'TXNTRF%';

-- ------------------------------------------------------------
-- Query 14: Count total active customers
-- Concept: COUNT aggregate on primary key
-- ------------------------------------------------------------
SELECT 
    COUNT(customer_id) AS total_customers
FROM Customers;

-- ------------------------------------------------------------
-- Query 15: Find all beneficiaries saved by Customer 1
-- Concept: Single-table foreign key lookup
-- ------------------------------------------------------------
SELECT 
    beneficiary_id, 
    beneficiary_name, 
    beneficiary_account_number, 
    added_date
FROM Beneficiaries
WHERE customer_id = 1
ORDER BY beneficiary_name ASC;

SELECT '05_basic_queries.sql executed successfully.' AS Status;
