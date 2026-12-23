-- ============================================================
-- FILE: 07_aggregate_functions.sql
-- PROJECT: Banking Transaction Management System
-- DESCRIPTION: Demonstrates advanced aggregate functions:
--              COUNT, SUM, AVG, MIN, MAX, GROUP BY, HAVING,
--              conditional aggregation, and statistical summaries.
-- ============================================================

USE Banking_Management_System;

-- ------------------------------------------------------------
-- 1. OVERALL BANK STATISTICAL SUMMARY
-- Calculates aggregate metrics across all active bank accounts.
-- ------------------------------------------------------------
SELECT 
    COUNT(account_id)       AS total_accounts,
    SUM(balance)             AS total_bank_deposits,
    ROUND(AVG(balance), 2)   AS average_account_balance,
    MIN(balance)             AS minimum_balance,
    MAX(balance)             AS maximum_balance
FROM Accounts;

-- ------------------------------------------------------------
-- 2. BREAKDOWN BY ACCOUNT TYPE
-- Analyzes total balance, account count, and average balance per product tier.
-- ------------------------------------------------------------
SELECT 
    account_type,
    COUNT(account_id)       AS num_accounts,
    SUM(balance)             AS total_holdings,
    ROUND(AVG(balance), 2)   AS average_balance,
    ROUND(MIN(balance), 2)   AS min_balance,
    ROUND(MAX(balance), 2)   AS max_balance
FROM Accounts
GROUP BY account_type
ORDER BY total_holdings DESC;

-- ------------------------------------------------------------
-- 3. CUSTOMER-LEVEL ACCOUNT HOLDINGS WITH 'HAVING' CLAUSE
-- Find customers holding more than 1 bank account.
-- ------------------------------------------------------------
SELECT 
    c.customer_id,
    c.customer_name,
    COUNT(a.account_id)     AS total_accounts_held,
    SUM(a.balance)           AS cumulative_balance
FROM Customers c
INNER JOIN Accounts a ON c.customer_id = a.customer_id
GROUP BY c.customer_id, c.customer_name
HAVING COUNT(a.account_id) > 1
ORDER BY cumulative_balance DESC;

-- ------------------------------------------------------------
-- 4. CONDITIONAL AGGREGATION: TRANSACTION VOLUME BY TYPE
-- Count transactions and total amounts grouped by financial movement type.
-- ------------------------------------------------------------
SELECT 
    transaction_type,
    COUNT(transaction_id)   AS transaction_count,
    SUM(amount)              AS total_volume,
    ROUND(AVG(amount), 2)    AS average_amount,
    MAX(amount)              AS largest_transaction
FROM Transactions
GROUP BY transaction_type
ORDER BY total_volume DESC;

-- ------------------------------------------------------------
-- 5. CASH INFLOW VS OUTFLOW MATRIX PER ACCOUNT
-- Uses conditional aggregation (SUM with CASE) to display inflow/outflow side-by-side.
-- ------------------------------------------------------------
SELECT 
    a.account_number,
    c.customer_name,
    a.balance AS current_balance,
    SUM(CASE WHEN t.transaction_type IN ('Deposit', 'Transfer_Credit') THEN t.amount ELSE 0 END) AS total_inflow,
    SUM(CASE WHEN t.transaction_type IN ('Withdrawal', 'Transfer_Debit') THEN t.amount ELSE 0 END) AS total_outflow,
    COUNT(t.transaction_id) AS total_activity_count
FROM Accounts a
INNER JOIN Customers c ON a.customer_id = c.customer_id
LEFT JOIN Transactions t ON a.account_id = t.account_id
GROUP BY a.account_id, a.account_number, c.customer_name, a.balance
ORDER BY a.account_id;

-- ------------------------------------------------------------
-- 6. MONTHLY TRANSACTION AGGREGATION
-- Analyzes transaction volume and value progression across months.
-- ------------------------------------------------------------
SELECT 
    DATE_FORMAT(transaction_date, '%Y-%m') AS transaction_month,
    COUNT(transaction_id)                 AS monthly_txn_count,
    SUM(amount)                            AS monthly_total_volume,
    ROUND(AVG(amount), 2)                  AS monthly_average_amount
FROM Transactions
GROUP BY DATE_FORMAT(transaction_date, '%Y-%m')
ORDER BY transaction_month ASC;

-- ------------------------------------------------------------
-- 7. HIGH-ACTIVITY ACCOUNTS IDENTIFICATION (HAVING with SUM)
-- Accounts with more than 3 transactions and total volume exceeding 20,000
-- ------------------------------------------------------------
SELECT 
    t.account_id,
    a.account_number,
    COUNT(t.transaction_id) AS transaction_count,
    SUM(t.amount)            AS total_transacted_volume
FROM Transactions t
INNER JOIN Accounts a ON t.account_id = a.account_id
GROUP BY t.account_id, a.account_number
HAVING COUNT(t.transaction_id) >= 3 
   AND SUM(t.amount) > 20000.00
ORDER BY total_transacted_volume DESC;

-- ------------------------------------------------------------
-- 8. PERCENTAGE SHARE OF TOTAL BANK DEPOSITS BY ACCOUNT TYPE
-- Demonstrates scalar subquery within aggregate calculation
-- ------------------------------------------------------------
SELECT 
    account_type,
    SUM(balance) AS total_type_balance,
    ROUND(
        (SUM(balance) / (SELECT SUM(balance) FROM Accounts)) * 100, 
        2
    ) AS percentage_of_total_deposits
FROM Accounts
GROUP BY account_type;

-- ------------------------------------------------------------
-- 9. AUDIT LOG AGGREGATION
-- Summary of security operations recorded in transaction logs
-- ------------------------------------------------------------
SELECT 
    operation_type,
    performed_by,
    COUNT(log_id) AS event_count
FROM Transaction_Logs
GROUP BY operation_type, performed_by
ORDER BY event_count DESC;

-- ------------------------------------------------------------
-- 10. TOP 3 CUSTOMERS BY HIGHEST SINGLE ACCOUNT BALANCE
-- Demonstrates aggregation with ordering and limit
-- ------------------------------------------------------------
SELECT 
    c.customer_name,
    a.account_number,
    a.account_type,
    a.balance
FROM Customers c
INNER JOIN Accounts a ON c.customer_id = a.customer_id
ORDER BY a.balance DESC
LIMIT 3;

SELECT '07_aggregate_functions.sql executed successfully.' AS Status;
