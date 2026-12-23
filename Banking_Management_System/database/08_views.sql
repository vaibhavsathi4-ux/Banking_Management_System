-- ============================================================
-- FILE: 08_views.sql
-- PROJECT: Banking Transaction Management System
-- DESCRIPTION: Creates 6 production-grade SQL views providing
--              abstraction, security filtering, and simplified reporting
--              for customer portals and admin management dashboards.
-- ============================================================

USE Banking_Management_System;

-- ------------------------------------------------------------
-- VIEW 1: vw_customer_account_summary
-- Provides consolidated customer and account portfolio overview
-- ------------------------------------------------------------
DROP VIEW IF EXISTS vw_customer_account_summary;
CREATE VIEW vw_customer_account_summary AS
SELECT 
    c.customer_id,
    c.customer_name,
    c.email,
    c.phone,
    a.account_id,
    a.account_number,
    a.account_type,
    a.balance,
    a.account_status,
    a.opening_date
FROM Customers c
INNER JOIN Accounts a ON c.customer_id = a.customer_id;

-- ------------------------------------------------------------
-- VIEW 2: vw_recent_transactions
-- Displays detailed transaction records enriched with customer and account info
-- ------------------------------------------------------------
DROP VIEW IF EXISTS vw_recent_transactions;
CREATE VIEW vw_recent_transactions AS
SELECT 
    t.transaction_id,
    t.reference_number,
    c.customer_id,
    c.customer_name,
    a.account_id,
    a.account_number,
    t.transaction_type,
    t.amount,
    t.balance_after,
    t.status,
    t.transaction_date,
    t.description
FROM Transactions t
INNER JOIN Accounts a ON t.account_id = a.account_id
INNER JOIN Customers c ON a.customer_id = c.customer_id;

-- ------------------------------------------------------------
-- VIEW 3: vw_account_balances
-- Security view masking sensitive info while presenting balance health
-- ------------------------------------------------------------
DROP VIEW IF EXISTS vw_account_balances;
CREATE VIEW vw_account_balances AS
SELECT 
    a.account_id,
    a.account_number,
    CONCAT(LEFT(c.customer_name, 1), '*** ', SUBSTRING_INDEX(c.customer_name, ' ', -1)) AS masked_owner,
    a.account_type,
    a.balance,
    a.account_status,
    a.opening_date
FROM Accounts a
INNER JOIN Customers c ON a.customer_id = c.customer_id;

-- ------------------------------------------------------------
-- VIEW 4: vw_transaction_summary
-- Aggregated financial volume (total in, total out) per account
-- ------------------------------------------------------------
DROP VIEW IF EXISTS vw_transaction_summary;
CREATE VIEW vw_transaction_summary AS
SELECT 
    a.account_id,
    a.account_number,
    a.account_type,
    a.balance AS current_balance,
    COALESCE(SUM(CASE WHEN t.transaction_type IN ('Deposit', 'Transfer_Credit') THEN t.amount ELSE 0 END), 0.00) AS total_deposited,
    COALESCE(SUM(CASE WHEN t.transaction_type IN ('Withdrawal', 'Transfer_Debit') THEN t.amount ELSE 0 END), 0.00) AS total_withdrawn,
    COUNT(t.transaction_id) AS total_transactions
FROM Accounts a
LEFT JOIN Transactions t ON a.account_id = t.account_id
GROUP BY a.account_id, a.account_number, a.account_type, a.balance;

-- ------------------------------------------------------------
-- VIEW 5: vw_admin_dashboard
-- High-level institutional KPI summary for bank executives
-- ------------------------------------------------------------
DROP VIEW IF EXISTS vw_admin_dashboard;
CREATE VIEW vw_admin_dashboard AS
SELECT 
    (SELECT COUNT(*) FROM Customers)               AS total_registered_customers,
    (SELECT COUNT(*) FROM Accounts)                AS total_open_accounts,
    (SELECT COALESCE(SUM(balance), 0.00) FROM Accounts) AS total_bank_reserves,
    (SELECT COUNT(*) FROM Transactions)            AS total_transactions_recorded,
    (SELECT COALESCE(SUM(amount), 0.00) FROM Transactions) AS gross_transaction_volume,
    (SELECT COUNT(*) FROM Accounts WHERE account_status = 'Active') AS active_accounts,
    (SELECT COUNT(*) FROM Accounts WHERE account_status = 'Frozen') AS frozen_accounts;

-- ------------------------------------------------------------
-- VIEW 6: vw_active_accounts
-- Read-only view of only active accounts for operational transactions
-- ------------------------------------------------------------
DROP VIEW IF EXISTS vw_active_accounts;
CREATE VIEW vw_active_accounts AS
SELECT 
    a.account_id,
    a.customer_id,
    c.customer_name,
    c.email,
    a.account_number,
    a.account_type,
    a.balance,
    a.opening_date
FROM Accounts a
INNER JOIN Customers c ON a.customer_id = c.customer_id
WHERE a.account_status = 'Active';

-- ------------------------------------------------------------
-- VERIFICATION QUERIES USING THE VIEWS
-- ------------------------------------------------------------
SELECT * FROM vw_admin_dashboard;
SELECT * FROM vw_customer_account_summary WHERE customer_id = 1;
SELECT * FROM vw_transaction_summary LIMIT 5;
SELECT * FROM vw_recent_transactions LIMIT 5;

SELECT '08_views.sql executed successfully.' AS Status;
