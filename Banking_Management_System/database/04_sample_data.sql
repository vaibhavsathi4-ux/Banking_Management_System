-- ============================================================
-- FILE: 04_sample_data.sql
-- PROJECT: Banking Transaction Management System
-- DESCRIPTION: Inserts realistic sample data:
--              - 1 Admin
--              - 10 Customers
--              - 15 Accounts (Savings, Current, Fixed Deposit)
--              - 8 Beneficiaries
--              - 26 Transactions (with proper references and balances)
--              - 10 Transaction Audit Logs
-- ============================================================

USE Banking_Management_System;

-- Disable foreign key checks during batch data insertion for clean setup
SET FOREIGN_KEY_CHECKS = 0;

TRUNCATE TABLE Transaction_Logs;
TRUNCATE TABLE Beneficiaries;
TRUNCATE TABLE Transactions;
TRUNCATE TABLE Accounts;
TRUNCATE TABLE Customers;
TRUNCATE TABLE Admin;

SET FOREIGN_KEY_CHECKS = 1;

-- ------------------------------------------------------------
-- 1. INSERT ADMIN
-- Username: admin
-- Password: Admin@123 (bcrypt hash)
-- ------------------------------------------------------------
INSERT INTO Admin (admin_id, username, password_hash, full_name, created_at)
VALUES (
    1,
    'admin',
    '$2y$10$TKh8H1.PfQx37YgCzwiKb.KjNyWgaHb9cbcoQgdIVFlYg7B77UdFm',
    'System Administrator',
    '2024-01-01 09:00:00'
);

-- ------------------------------------------------------------
-- 2. INSERT 10 CUSTOMERS
-- Passwords: Password123 (bcrypt hash)
-- ------------------------------------------------------------
INSERT INTO Customers (customer_id, customer_name, email, phone, address, password_hash, registration_date)
VALUES
(1,  'Rahul Sharma',   'rahul.sharma@email.com',   '+91-9876543210', '42 MG Road, Bangalore, Karnataka',         '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '2024-01-10 10:30:00'),
(2,  'Priya Patel',    'priya.patel@email.com',    '+91-9876543211', '15 SG Highway, Ahmedabad, Gujarat',        '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '2024-01-12 11:15:00'),
(3,  'Amit Kumar',     'amit.kumar@email.com',     '+91-9876543212', '78 Park Street, Kolkata, West Bengal',     '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '2024-01-15 14:20:00'),
(4,  'Sunita Singh',   'sunita.singh@email.com',   '+91-9876543213', '102 Civil Lines, Lucknow, UP',            '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '2024-01-20 09:45:00'),
(5,  'Vikram Mehta',   'vikram.mehta@email.com',   '+91-9876543214', '88 Bandra West, Mumbai, Maharashtra',      '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '2024-02-01 16:00:00'),
(6,  'Deepa Nair',     'deepa.nair@email.com',     '+91-9876543215', '23 Marine Drive, Kochi, Kerala',          '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '2024-02-05 12:10:00'),
(7,  'Rohit Joshi',    'rohit.joshi@email.com',    '+91-9876543216', '54 FC Road, Pune, Maharashtra',            '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '2024-02-10 15:30:00'),
(8,  'Anjali Gupta',   'anjali.gupta@email.com',   '+91-9876543217', '19 Connaught Place, New Delhi',           '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '2024-02-18 10:05:00'),
(9,  'Suresh Reddy',   'suresh.reddy@email.com',   '+91-9876543218', '7 Jubliee Hills, Hyderabad, Telangana',   '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '2024-02-25 13:40:00'),
(10, 'Meena Iyer',     'meena.iyer@email.com',     '+91-9876543219', '31 Anna Nagar, Chennai, Tamil Nadu',       '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '2024-03-01 11:55:00');

-- ------------------------------------------------------------
-- 3. INSERT 15 ACCOUNTS
-- Mix of Savings, Current, Fixed Deposit
-- Several customers have multiple accounts
-- ------------------------------------------------------------
INSERT INTO Accounts (account_id, customer_id, account_number, account_type, balance, account_status, opening_date)
VALUES
(1,  1,  'ACC1000000001', 'Savings',       75000.00, 'Active', '2024-01-10 10:35:00'),
(2,  1,  'ACC1000000002', 'Current',       45000.00, 'Active', '2024-01-15 11:00:00'),
(3,  2,  'ACC1000000003', 'Savings',       92500.00, 'Active', '2024-01-12 11:20:00'),
(4,  3,  'ACC1000000004', 'Savings',       34000.00, 'Active', '2024-01-15 14:30:00'),
(5,  3,  'ACC1000000005', 'Fixed Deposit', 150000.00, 'Active', '2024-01-18 09:15:00'),
(6,  4,  'ACC1000000006', 'Savings',       28500.00, 'Active', '2024-01-20 10:00:00'),
(7,  5,  'ACC1000000007', 'Current',       120000.00, 'Active', '2024-02-01 16:10:00'),
(8,  5,  'ACC1000000008', 'Savings',       56000.00, 'Active', '2024-02-03 14:00:00'),
(9,  6,  'ACC1000000009', 'Savings',       41200.00, 'Active', '2024-02-05 12:15:00'),
(10, 7,  'ACC1000000010', 'Savings',       18000.00, 'Active', '2024-02-10 15:45:00'),
(11, 7,  'ACC1000000011', 'Fixed Deposit', 80000.00, 'Active', '2024-02-12 10:20:00'),
(12, 8,  'ACC1000000012', 'Savings',       63500.00, 'Active', '2024-02-18 10:15:00'),
(13, 9,  'ACC1000000013', 'Current',       95000.00, 'Active', '2024-02-25 13:50:00'),
(14, 10, 'ACC1000000014', 'Savings',       52000.00, 'Active', '2024-03-01 12:00:00'),
(15, 2,  'ACC1000000015', 'Current',       35000.00, 'Active', '2024-03-05 09:30:00');

-- ------------------------------------------------------------
-- 4. INSERT 8 BENEFICIARIES
-- ------------------------------------------------------------
INSERT INTO Beneficiaries (beneficiary_id, customer_id, beneficiary_name, beneficiary_account_number, added_date)
VALUES
(1, 1, 'Priya Patel (Savings)',   'ACC1000000003', '2024-01-20 11:00:00'),
(2, 1, 'Amit Kumar (Savings)',    'ACC1000000004', '2024-01-22 14:30:00'),
(3, 2, 'Rahul Sharma (Current)',  'ACC1000000002', '2024-01-25 16:15:00'),
(4, 3, 'Sunita Singh (Savings)',  'ACC1000000006', '2024-02-01 10:00:00'),
(5, 5, 'Rahul Sharma (Savings)',  'ACC1000000001', '2024-02-10 12:45:00'),
(6, 6, 'Deepa Personal Current',  'ACC1000000007', '2024-02-15 09:30:00'),
(7, 7, 'Anjali Gupta (Savings)',  'ACC1000000012', '2024-02-20 15:20:00'),
(8, 8, 'Meena Iyer (Savings)',    'ACC1000000014', '2024-03-02 11:10:00');

-- ------------------------------------------------------------
-- 5. INSERT 26 TRANSACTIONS
-- Realistic mix: Deposits, Withdrawals, Transfers (Debit/Credit)
-- Each transfer pairs a Transfer_Debit and a Transfer_Credit with the same reference
-- ------------------------------------------------------------
INSERT INTO Transactions (transaction_id, account_id, transaction_type, amount, balance_after, transaction_date, description, reference_number, status)
VALUES
-- Initial deposits
(1,  1, 'Deposit',         50000.00,  50000.00, '2024-01-10 10:40:00', 'Initial account opening deposit',      'TXN20240110001', 'Success'),
(2,  1, 'Deposit',         35000.00,  85000.00, '2024-01-15 11:30:00', 'Salary deposit January',              'TXN20240115002', 'Success'),
(3,  1, 'Withdrawal',      10000.00,  75000.00, '2024-01-18 15:20:00', 'ATM Cash withdrawal',                 'TXN20240118003', 'Success'),

(4,  2, 'Deposit',         60000.00,  60000.00, '2024-01-15 11:10:00', 'Business capital deposit',            'TXN20240115004', 'Success'),
(5,  2, 'Withdrawal',      15000.00,  45000.00, '2024-01-28 17:00:00', 'Vendor payment via cheque',           'TXN20240128005', 'Success'),

(6,  3, 'Deposit',        100000.00, 100000.00, '2024-01-12 11:25:00', 'Opening balance deposit',             'TXN20240112006', 'Success'),
(7,  3, 'Withdrawal',       7500.00,  92500.00, '2024-01-25 14:10:00', 'Utility bill payments',               'TXN20240125007', 'Success'),

(8,  4, 'Deposit',         40000.00,  40000.00, '2024-01-20 10:10:00', 'Cash deposit branch',                 'TXN20240120008', 'Success'),
(9,  4, 'Withdrawal',       6000.00,  34000.00, '2024-02-02 11:45:00', 'Personal expense withdrawal',         'TXN20240202009', 'Success'),

(10, 5, 'Deposit',        150000.00, 150000.00, '2024-01-18 09:20:00', 'Fixed deposit term creation',         'TXN20240118010', 'Success'),

(11, 6, 'Deposit',         30000.00,  30000.00, '2024-01-20 10:15:00', 'Initial deposit',                     'TXN20240120011', 'Success'),
(12, 6, 'Withdrawal',       1500.00,  28500.00, '2024-02-05 13:00:00', 'Online shopping payment',             'TXN20240205012', 'Success'),

-- Transfer 1: Account 1 (Rahul) -> Account 3 (Priya) for 5000
(13, 1, 'Transfer_Debit',   5000.00,  70000.00, '2024-02-01 10:00:00', 'Transfer to ACC1000000003',           'TXNTRF2024020101', 'Success'),
(14, 3, 'Transfer_Credit',  5000.00,  97500.00, '2024-02-01 10:00:00', 'Transfer received from ACC1000000001', 'TXNTRF2024020101', 'Success'),

-- Transfer 2: Account 3 (Priya) -> Account 4 (Amit) for 5000
(15, 3, 'Transfer_Debit',   5000.00,  92500.00, '2024-02-05 16:30:00', 'Transfer to ACC1000000004',           'TXNTRF2024020502', 'Success'),
(16, 4, 'Transfer_Credit',  5000.00,  39000.00, '2024-02-05 16:30:00', 'Transfer received from ACC1000000003', 'TXNTRF2024020502', 'Success'),

(17, 7, 'Deposit',        130000.00, 130000.00, '2024-02-01 16:15:00', 'Business account opening deposit',     'TXN20240201013', 'Success'),
(18, 7, 'Withdrawal',      10000.00, 120000.00, '2024-02-15 11:20:00', 'Office rent payment',                 'TXN20240215014', 'Success'),

(19, 8, 'Deposit',         60000.00,  60000.00, '2024-02-03 14:10:00', 'Personal savings deposit',            'TXN20240203015', 'Success'),
(20, 8, 'Withdrawal',       4000.00,  56000.00, '2024-02-18 16:45:00', 'Hospital medical expense',            'TXN20240218016', 'Success'),

(21, 9, 'Deposit',         45000.00,  45000.00, '2024-02-05 12:20:00', 'Initial deposit',                     'TXN20240205017', 'Success'),
(22, 9, 'Withdrawal',       3800.00,  41200.00, '2024-02-22 09:30:00', 'Insurance premium payment',           'TXN20240222018', 'Success'),

(23, 10, 'Deposit',        20000.00,  20000.00, '2024-02-10 15:50:00', 'Initial deposit',                     'TXN20240210019', 'Success'),
(24, 10, 'Withdrawal',      2000.00,  18000.00, '2024-02-25 14:15:00', 'ATM cash withdrawal',                 'TXN20240225020', 'Success'),

-- Transfer 3: Account 1 (Rahul) receives refund deposit
(25, 1, 'Deposit',         10000.00,  80000.00, '2024-03-01 09:15:00', 'Tax refund credit',                   'TXN20240301021', 'Success'),
(26, 1, 'Withdrawal',       5000.00,  75000.00, '2024-03-05 17:30:00', 'Electricity & Internet bills',        'TXN20240305022', 'Success');

-- ------------------------------------------------------------
-- 6. INSERT 10 TRANSACTION AUDIT LOGS
-- ------------------------------------------------------------
INSERT INTO Transaction_Logs (log_id, transaction_id, account_id, operation_type, operation_date, remarks, performed_by)
VALUES
(1,  1,  1, 'INSERT', '2024-01-10 10:40:00', 'Account opening cash deposit recorded',           'TELLER_01'),
(2,  2,  1, 'INSERT', '2024-01-15 11:30:00', 'Direct deposit electronic transfer credited',      'SYSTEM_BATCH'),
(3,  3,  1, 'INSERT', '2024-01-18 15:20:00', 'ATM Cash withdrawal transaction approved',         'ATM_TERM_42'),
(4,  13, 1, 'INSERT', '2024-02-01 10:00:00', 'Fund transfer debit initiated to ACC1000000003',  'CUSTOMER_ONLINE'),
(5,  14, 3, 'INSERT', '2024-02-01 10:00:00', 'Fund transfer credit completed from ACC1000000001','SYSTEM'),
(6,  15, 3, 'INSERT', '2024-02-05 16:30:00', 'Fund transfer debit initiated to ACC1000000004',  'CUSTOMER_ONLINE'),
(7,  16, 4, 'INSERT', '2024-02-05 16:30:00', 'Fund transfer credit completed from ACC1000000003','SYSTEM'),
(8,  NULL, 10, 'UPDATE', '2024-02-11 10:00:00', 'Account status verified and activated',       'ADMIN_USER'),
(9,  NULL, NULL, 'FAILED_ATTEMPT', '2024-02-12 18:00:00', 'Failed withdrawal attempt: Insufficient balance on ACC1000000010', 'ATM_TERM_11'),
(10, 26, 1, 'INSERT', '2024-03-05 17:30:00', 'Utility bill withdrawal recorded successfully',    'CUSTOMER_ONLINE');

SELECT '04_sample_data.sql executed successfully.' AS Status;
SELECT COUNT(*) AS total_customers FROM Customers;
SELECT COUNT(*) AS total_accounts FROM Accounts;
SELECT COUNT(*) AS total_transactions FROM Transactions;
