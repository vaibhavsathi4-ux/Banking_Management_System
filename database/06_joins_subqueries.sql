-- ============================================================
-- FILE: 06_joins_subqueries.sql
-- PROJECT: Banking Transaction Management System
-- DESCRIPTION: Demonstrates advanced relational algebra operations,
--              multi-table JOINs (INNER, LEFT, RIGHT), nested
--              subqueries, correlated subqueries, set operations (UNION),
--              and EXISTS/NOT EXISTS predicates.
-- ============================================================

USE Banking_Management_System;

-- ------------------------------------------------------------
-- 1. INNER JOIN: Customers and their Bank Accounts
-- Returns only customers who have at least one account.
-- ------------------------------------------------------------
SELECT 
    c.customer_id, 
    c.customer_name, 
    c.email, 
    a.account_number, 
    a.account_type, 
    a.balance
FROM Customers c
INNER JOIN Accounts a ON c.customer_id = a.customer_id
ORDER BY c.customer_id, a.account_number;

-- ------------------------------------------------------------
-- 2. THREE-TABLE INNER JOIN: Customer, Account, and Transactions
-- Connects the full banking audit trail from customer down to transaction.
-- ------------------------------------------------------------
SELECT 
    c.customer_name, 
    a.account_number, 
    t.transaction_id, 
    t.transaction_type, 
    t.amount, 
    t.balance_after, 
    t.transaction_date, 
    t.reference_number
FROM Customers c
INNER JOIN Accounts a ON c.customer_id = a.customer_id
INNER JOIN Transactions t ON a.account_id = t.account_id
WHERE c.customer_id = 1
ORDER BY t.transaction_date DESC;

-- ------------------------------------------------------------
-- 3. LEFT OUTER JOIN: Customers and their Beneficiaries
-- Returns all customers, including those who haven't saved any beneficiary.
-- ------------------------------------------------------------
SELECT 
    c.customer_id, 
    c.customer_name, 
    b.beneficiary_name, 
    b.beneficiary_account_number
FROM Customers c
LEFT JOIN Beneficiaries b ON c.customer_id = b.customer_id
ORDER BY c.customer_id;

-- ------------------------------------------------------------
-- 4. RIGHT OUTER JOIN: Accounts and Transactions
-- Ensures all transactions are listed even if an account query is framed reversely.
-- ------------------------------------------------------------
SELECT 
    a.account_number, 
    a.account_type, 
    t.transaction_type, 
    t.amount, 
    t.transaction_date
FROM Accounts a
RIGHT JOIN Transactions t ON a.account_id = t.account_id
ORDER BY t.transaction_date DESC
LIMIT 10;

-- ------------------------------------------------------------
-- 5. SELF-JOIN / THEORETICAL PAIRING:
-- Find accounts owned by the SAME customer (Customer holding multiple accounts)
-- ------------------------------------------------------------
SELECT 
    c.customer_name, 
    a1.account_number AS primary_account, 
    a1.account_type   AS primary_type, 
    a2.account_number AS secondary_account, 
    a2.account_type   AS secondary_type
FROM Accounts a1
INNER JOIN Accounts a2 
    ON a1.customer_id = a2.customer_id 
   AND a1.account_id < a2.account_id
INNER JOIN Customers c 
    ON a1.customer_id = c.customer_id;

-- ------------------------------------------------------------
-- 6. NESTED SUBQUERY (Scalar in WHERE):
-- Find all accounts with a balance greater than the bank-wide average balance
-- ------------------------------------------------------------
SELECT 
    account_number, 
    account_type, 
    balance
FROM Accounts
WHERE balance > (SELECT AVG(balance) FROM Accounts)
ORDER BY balance DESC;

-- ------------------------------------------------------------
-- 7. SUBQUERY WITH 'IN':
-- Find all customers who have made at least one 'Transfer_Debit' transaction
-- ------------------------------------------------------------
SELECT 
    customer_id, 
    customer_name, 
    email
FROM Customers
WHERE customer_id IN (
    SELECT DISTINCT a.customer_id
    FROM Accounts a
    INNER JOIN Transactions t ON a.account_id = t.account_id
    WHERE t.transaction_type = 'Transfer_Debit'
);

-- ------------------------------------------------------------
-- 8. SUBQUERY WITH 'NOT IN':
-- Find customers who do NOT have any Current account
-- ------------------------------------------------------------
SELECT 
    customer_id, 
    customer_name, 
    email
FROM Customers
WHERE customer_id NOT IN (
    SELECT customer_id
    FROM Accounts
    WHERE account_type = 'Current'
);

-- ------------------------------------------------------------
-- 9. CORRELATED SUBQUERY:
-- Retrieve the latest transaction for EACH account
-- ------------------------------------------------------------
SELECT 
    t1.account_id, 
    a.account_number, 
    t1.transaction_id, 
    t1.transaction_type, 
    t1.amount, 
    t1.transaction_date
FROM Transactions t1
INNER JOIN Accounts a ON t1.account_id = a.account_id
WHERE t1.transaction_date = (
    SELECT MAX(t2.transaction_date)
    FROM Transactions t2
    WHERE t2.account_id = t1.account_id
)
ORDER BY t1.account_id;

-- ------------------------------------------------------------
-- 10. SUBQUERY WITH 'EXISTS':
-- Find customers who have at least one saved beneficiary
-- ------------------------------------------------------------
SELECT 
    c.customer_id, 
    c.customer_name, 
    c.phone
FROM Customers c
WHERE EXISTS (
    SELECT 1 
    FROM Beneficiaries b 
    WHERE b.customer_id = c.customer_id
);

-- ------------------------------------------------------------
-- 11. SUBQUERY WITH 'NOT EXISTS':
-- Find accounts that have never had a Withdrawal transaction
-- ------------------------------------------------------------
SELECT 
    a.account_id, 
    a.account_number, 
    a.account_type, 
    a.balance
FROM Accounts a
WHERE NOT EXISTS (
    SELECT 1 
    FROM Transactions t 
    WHERE t.account_id = a.account_id 
      AND t.transaction_type = 'Withdrawal'
);

-- ------------------------------------------------------------
-- 12. DERIVED TABLE (Subquery in FROM clause):
-- Calculate total customer portfolio and filter those above 100,000
-- ------------------------------------------------------------
SELECT 
    portfolio.customer_name, 
    portfolio.email, 
    portfolio.total_portfolio_balance, 
    portfolio.num_accounts
FROM (
    SELECT 
        c.customer_name, 
        c.email, 
        SUM(a.balance) AS total_portfolio_balance, 
        COUNT(a.account_id) AS num_accounts
    FROM Customers c
    INNER JOIN Accounts a ON c.customer_id = a.customer_id
    GROUP BY c.customer_id, c.customer_name, c.email
) AS portfolio
WHERE portfolio.total_portfolio_balance > 100000.00
ORDER BY portfolio.total_portfolio_balance DESC;

-- ------------------------------------------------------------
-- 13. SET OPERATION: UNION ALL
-- Combine incoming funds (Deposits & Transfer_Credits) into a unified credit stream
-- ------------------------------------------------------------
SELECT 
    account_id, 
    amount, 
    transaction_date, 
    'Deposit' AS cashflow_direction, 
    reference_number
FROM Transactions
WHERE transaction_type = 'Deposit'
UNION ALL
SELECT 
    account_id, 
    amount, 
    transaction_date, 
    'Transfer In' AS cashflow_direction, 
    reference_number
FROM Transactions
WHERE transaction_type = 'Transfer_Credit'
ORDER BY transaction_date DESC
LIMIT 10;

-- ------------------------------------------------------------
-- 14. MATCH BENEFICIARY WITH ACTUAL SYSTEM ACCOUNTS:
-- Verify which saved beneficiaries exist as internal accounts within the bank
-- ------------------------------------------------------------
SELECT 
    b.beneficiary_id, 
    c.customer_name AS saved_by_customer, 
    b.beneficiary_name, 
    b.beneficiary_account_number,
    CASE 
        WHEN target_acc.account_id IS NOT NULL THEN 'Internal (Verified)'
        ELSE 'External / Unknown'
    END AS account_verification_status
FROM Beneficiaries b
INNER JOIN Customers c ON b.customer_id = c.customer_id
LEFT JOIN Accounts target_acc ON b.beneficiary_account_number = target_acc.account_number;

-- ------------------------------------------------------------
-- 15. COMPLEX JOIN: Full Customer Banking Dossier
-- Combines Customer, Accounts, Transaction Aggregates
-- ------------------------------------------------------------
SELECT 
    c.customer_id, 
    c.customer_name, 
    COUNT(DISTINCT a.account_id) AS total_accounts, 
    COALESCE(SUM(a.balance), 0.00) AS net_worth, 
    COUNT(t.transaction_id) AS lifetime_transactions
FROM Customers c
LEFT JOIN Accounts a ON c.customer_id = a.customer_id
LEFT JOIN Transactions t ON a.account_id = t.account_id
GROUP BY c.customer_id, c.customer_name
ORDER BY net_worth DESC;

SELECT '06_joins_subqueries.sql executed successfully.' AS Status;
