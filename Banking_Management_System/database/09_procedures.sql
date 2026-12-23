-- ============================================================
-- FILE: 09_procedures.sql
-- PROJECT: Banking Transaction Management System
-- DESCRIPTION: Stored procedures with IN, OUT, and INOUT parameters,
--              explicit transaction handling (START TRANSACTION,
--              COMMIT, ROLLBACK), row locking (FOR UPDATE), and
--              error signal handlers.
-- ============================================================

USE Banking_Management_System;

DELIMITER $$

-- ------------------------------------------------------------
-- PROCEDURE 1: sp_register_customer
-- Registers a new customer and checks for duplicate email.
-- ------------------------------------------------------------
DROP PROCEDURE IF EXISTS sp_register_customer$$
CREATE PROCEDURE sp_register_customer(
    IN  p_name          VARCHAR(100),
    IN  p_email         VARCHAR(150),
    IN  p_phone         VARCHAR(20),
    IN  p_address       TEXT,
    IN  p_password_hash VARCHAR(255),
    OUT p_customer_id   INT UNSIGNED,
    OUT p_message       VARCHAR(255)
)
proc_label: BEGIN
    DECLARE v_count INT DEFAULT 0;

    -- Error handler for SQL exceptions
    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        SET p_customer_id = 0;
        SET p_message = 'Registration failed due to a database error.';
    END;

    -- Check if email already exists
    SELECT COUNT(*) INTO v_count FROM Customers WHERE email = p_email;
    IF v_count > 0 THEN
        SET p_customer_id = 0;
        SET p_message = 'Email is already registered in the system.';
        LEAVE proc_label;
    END IF;

    -- Insert new customer record
    INSERT INTO Customers (customer_name, email, phone, address, password_hash, registration_date)
    VALUES (p_name, p_email, p_phone, p_address, p_password_hash, NOW());

    SET p_customer_id = LAST_INSERT_ID();
    SET p_message = 'Customer registered successfully.';
END proc_label$$

-- ------------------------------------------------------------
-- PROCEDURE 2: sp_create_account
-- Generates an account with a unique 13-character account number.
-- ------------------------------------------------------------
DROP PROCEDURE IF EXISTS sp_create_account$$
CREATE PROCEDURE sp_create_account(
    IN  p_customer_id    INT UNSIGNED,
    IN  p_account_type   VARCHAR(20),
    OUT p_account_id     INT UNSIGNED,
    OUT p_account_number VARCHAR(20),
    OUT p_message        VARCHAR(255)
)
proc_label: BEGIN
    DECLARE v_cust_exists INT DEFAULT 0;
    DECLARE v_next_num    INT UNSIGNED;
    DECLARE v_acc_num     VARCHAR(20);

    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        SET p_account_id = 0;
        SET p_account_number = NULL;
        SET p_message = 'Account creation failed due to database error.';
    END;

    -- Validate customer existence
    SELECT COUNT(*) INTO v_cust_exists FROM Customers WHERE customer_id = p_customer_id;
    IF v_cust_exists = 0 THEN
        SET p_account_id = 0;
        SET p_account_number = NULL;
        SET p_message = 'Customer ID does not exist.';
        LEAVE proc_label;
    END IF;

    -- Generate a sequential unique account number (ACC + 10 digits)
    SELECT COALESCE(MAX(account_id), 0) + 1 INTO v_next_num FROM Accounts;
    SET v_acc_num = CONCAT('ACC', LPAD(v_next_num, 10, '0'));

    INSERT INTO Accounts (customer_id, account_number, account_type, balance, account_status, opening_date)
    VALUES (p_customer_id, v_acc_num, p_account_type, 0.00, 'Active', NOW());

    SET p_account_id = LAST_INSERT_ID();
    SET p_account_number = v_acc_num;
    SET p_message = 'Account created successfully.';
END proc_label$$

-- ------------------------------------------------------------
-- PROCEDURE 3: sp_deposit
-- Processes a deposit atomically: locks row, updates balance, creates transaction.
-- ------------------------------------------------------------
DROP PROCEDURE IF EXISTS sp_deposit$$
CREATE PROCEDURE sp_deposit(
    IN  p_account_id   INT UNSIGNED,
    IN  p_amount       DECIMAL(15,2),
    IN  p_description  VARCHAR(255),
    OUT p_reference    VARCHAR(50),
    OUT p_message      VARCHAR(255)
)
proc_label: BEGIN
    DECLARE v_status      VARCHAR(20);
    DECLARE v_current_bal DECIMAL(15,2);
    DECLARE v_new_bal     DECIMAL(15,2);
    DECLARE v_ref         VARCHAR(50);

    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        ROLLBACK;
        SET p_reference = NULL;
        SET p_message = 'Deposit failed due to internal error. Transaction rolled back.';
    END;

    -- Validation
    IF p_amount <= 0 THEN
        SET p_reference = NULL;
        SET p_message = 'Deposit amount must be strictly greater than zero.';
        LEAVE proc_label;
    END IF;

    START TRANSACTION;

    -- Lock row for update
    SELECT balance, account_status INTO v_current_bal, v_status
    FROM Accounts
    WHERE account_id = p_account_id
    FOR UPDATE;

    IF v_status IS NULL THEN
        ROLLBACK;
        SET p_reference = NULL;
        SET p_message = 'Account not found.';
        LEAVE proc_label;
    END IF;

    IF v_status != 'Active' THEN
        ROLLBACK;
        SET p_reference = NULL;
        SET p_message = CONCAT('Cannot deposit: Account is currently ', v_status, '.');
        LEAVE proc_label;
    END IF;

    SET v_new_bal = v_current_bal + p_amount;
    SET v_ref = CONCAT('TXNDEP', DATE_FORMAT(NOW(), '%Y%m%d%H%i%s'), LPAD(FLOOR(RAND() * 9999), 4, '0'));

    -- Update balance
    UPDATE Accounts
    SET balance = v_new_bal
    WHERE account_id = p_account_id;

    -- Record transaction
    INSERT INTO Transactions (account_id, transaction_type, amount, balance_after, transaction_date, description, reference_number, status)
    VALUES (p_account_id, 'Deposit', p_amount, v_new_bal, NOW(), COALESCE(p_description, 'Cash/Cheque Deposit'), v_ref, 'Success');

    COMMIT;

    SET p_reference = v_ref;
    SET p_message = 'Deposit processed successfully.';
END proc_label$$

-- ------------------------------------------------------------
-- PROCEDURE 4: sp_withdraw
-- Withdraws funds atomically with balance check and row-level locking.
-- ------------------------------------------------------------
DROP PROCEDURE IF EXISTS sp_withdraw$$
CREATE PROCEDURE sp_withdraw(
    IN  p_account_id   INT UNSIGNED,
    IN  p_amount       DECIMAL(15,2),
    IN  p_description  VARCHAR(255),
    OUT p_reference    VARCHAR(50),
    OUT p_message      VARCHAR(255)
)
proc_label: BEGIN
    DECLARE v_status      VARCHAR(20);
    DECLARE v_current_bal DECIMAL(15,2);
    DECLARE v_new_bal     DECIMAL(15,2);
    DECLARE v_ref         VARCHAR(50);

    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        ROLLBACK;
        SET p_reference = NULL;
        SET p_message = 'Withdrawal failed due to database error. Rolled back.';
    END;

    IF p_amount <= 0 THEN
        SET p_reference = NULL;
        SET p_message = 'Withdrawal amount must be strictly greater than zero.';
        LEAVE proc_label;
    END IF;

    START TRANSACTION;

    SELECT balance, account_status INTO v_current_bal, v_status
    FROM Accounts
    WHERE account_id = p_account_id
    FOR UPDATE;

    IF v_status IS NULL THEN
        ROLLBACK;
        SET p_reference = NULL;
        SET p_message = 'Account not found.';
        LEAVE proc_label;
    END IF;

    IF v_status != 'Active' THEN
        ROLLBACK;
        SET p_reference = NULL;
        SET p_message = CONCAT('Cannot withdraw: Account is currently ', v_status, '.');
        LEAVE proc_label;
    END IF;

    IF v_current_bal < p_amount THEN
        ROLLBACK;
        SET p_reference = NULL;
        SET p_message = CONCAT('Insufficient balance. Available: ₹', FORMAT(v_current_bal, 2));
        LEAVE proc_label;
    END IF;

    SET v_new_bal = v_current_bal - p_amount;
    SET v_ref = CONCAT('TXNWTH', DATE_FORMAT(NOW(), '%Y%m%d%H%i%s'), LPAD(FLOOR(RAND() * 9999), 4, '0'));

    UPDATE Accounts
    SET balance = v_new_bal
    WHERE account_id = p_account_id;

    INSERT INTO Transactions (account_id, transaction_type, amount, balance_after, transaction_date, description, reference_number, status)
    VALUES (p_account_id, 'Withdrawal', p_amount, v_new_bal, NOW(), COALESCE(p_description, 'Cash Withdrawal'), v_ref, 'Success');

    COMMIT;

    SET p_reference = v_ref;
    SET p_message = 'Withdrawal processed successfully.';
END proc_label$$

-- ------------------------------------------------------------
-- PROCEDURE 5: sp_transfer_funds
-- Comprehensive atomic fund transfer between two accounts with ACID isolation.
-- ------------------------------------------------------------
DROP PROCEDURE IF EXISTS sp_transfer_funds$$
CREATE PROCEDURE sp_transfer_funds(
    IN  p_from_account_id   INT UNSIGNED,
    IN  p_to_account_number VARCHAR(20),
    IN  p_amount            DECIMAL(15,2),
    IN  p_description       VARCHAR(255),
    OUT p_reference         VARCHAR(50),
    OUT p_message           VARCHAR(255)
)
proc_label: BEGIN
    DECLARE v_to_account_id INT UNSIGNED;
    DECLARE v_from_bal      DECIMAL(15,2);
    DECLARE v_to_bal        DECIMAL(15,2);
    DECLARE v_from_status   VARCHAR(20);
    DECLARE v_to_status     VARCHAR(20);
    DECLARE v_new_from_bal  DECIMAL(15,2);
    DECLARE v_new_to_bal    DECIMAL(15,2);
    DECLARE v_ref           VARCHAR(50);

    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        ROLLBACK;
        SET p_reference = NULL;
        SET p_message = 'Transfer failed due to a system error. Transaction rolled back.';
    END;

    -- Validate amount
    IF p_amount <= 0 THEN
        SET p_reference = NULL;
        SET p_message = 'Transfer amount must be strictly greater than zero.';
        LEAVE proc_label;
    END IF;

    -- Begin ACID Transaction
    START TRANSACTION;

    -- Lock sender account
    SELECT balance, account_status INTO v_from_bal, v_from_status
    FROM Accounts
    WHERE account_id = p_from_account_id
    FOR UPDATE;

    IF v_from_status IS NULL THEN
        ROLLBACK;
        SET p_reference = NULL;
        SET p_message = 'Sender account not found.';
        LEAVE proc_label;
    END IF;

    IF v_from_status != 'Active' THEN
        ROLLBACK;
        SET p_reference = NULL;
        SET p_message = CONCAT('Sender account is ', v_from_status, '.');
        LEAVE proc_label;
    END IF;

    -- Find and lock receiver account
    SELECT account_id, balance, account_status INTO v_to_account_id, v_to_bal, v_to_status
    FROM Accounts
    WHERE account_number = p_to_account_number
    FOR UPDATE;

    IF v_to_account_id IS NULL THEN
        ROLLBACK;
        SET p_reference = NULL;
        SET p_message = 'Receiver account number does not exist.';
        LEAVE proc_label;
    END IF;

    -- Prevent self-transfer to same account
    IF p_from_account_id = v_to_account_id THEN
        ROLLBACK;
        SET p_reference = NULL;
        SET p_message = 'Sender and receiver accounts cannot be identical.';
        LEAVE proc_label;
    END IF;

    IF v_to_status != 'Active' THEN
        ROLLBACK;
        SET p_reference = NULL;
        SET p_message = CONCAT('Receiver account is ', v_to_status, ' and cannot accept funds.');
        LEAVE proc_label;
    END IF;

    -- Balance check
    IF v_from_bal < p_amount THEN
        ROLLBACK;
        SET p_reference = NULL;
        SET p_message = CONCAT('Insufficient funds. Available balance: ₹', FORMAT(v_from_bal, 2));
        LEAVE proc_label;
    END IF;

    -- Calculate balances
    SET v_new_from_bal = v_from_bal - p_amount;
    SET v_new_to_bal   = v_to_bal   + p_amount;
    SET v_ref          = CONCAT('TXNTRF', DATE_FORMAT(NOW(), '%Y%m%d%H%i%s'), LPAD(FLOOR(RAND() * 9999), 4, '0'));

    -- Deduct from sender
    UPDATE Accounts
    SET balance = v_new_from_bal
    WHERE account_id = p_from_account_id;

    -- Add to receiver
    UPDATE Accounts
    SET balance = v_new_to_bal
    WHERE account_id = v_to_account_id;

    -- Transaction debit entry
    INSERT INTO Transactions (account_id, transaction_type, amount, balance_after, transaction_date, description, reference_number, status)
    VALUES (p_from_account_id, 'Transfer_Debit', p_amount, v_new_from_bal, NOW(), 
            CONCAT('Transfer to ', p_to_account_number, ': ', COALESCE(p_description, 'Fund Transfer')), v_ref, 'Success');

    -- Transaction credit entry
    INSERT INTO Transactions (account_id, transaction_type, amount, balance_after, transaction_date, description, reference_number, status)
    VALUES (v_to_account_id, 'Transfer_Credit', p_amount, v_new_to_bal, NOW(), 
            CONCAT('Transfer received from Account #', p_from_account_id, ': ', COALESCE(p_description, 'Fund Transfer')), v_ref, 'Success');

    -- Commit transaction atomically
    COMMIT;

    SET p_reference = v_ref;
    SET p_message   = 'Fund transfer completed successfully.';
END proc_label$$

-- ------------------------------------------------------------
-- PROCEDURE 6: sp_get_balance
-- Returns balance and account number for a specific account
-- ------------------------------------------------------------
DROP PROCEDURE IF EXISTS sp_get_balance$$
CREATE PROCEDURE sp_get_balance(
    IN  p_account_id     INT UNSIGNED,
    OUT p_balance        DECIMAL(15,2),
    OUT p_account_number VARCHAR(20)
)
BEGIN
    SELECT balance, account_number 
    INTO p_balance, p_account_number
    FROM Accounts
    WHERE account_id = p_account_id;
END$$

-- ------------------------------------------------------------
-- PROCEDURE 7: sp_get_transaction_history
-- Returns recent transactions using a cursor pattern or query
-- ------------------------------------------------------------
DROP PROCEDURE IF EXISTS sp_get_transaction_history$$
CREATE PROCEDURE sp_get_transaction_history(
    IN p_account_id INT UNSIGNED,
    IN p_limit      INT
)
BEGIN
    SELECT 
        transaction_id,
        transaction_type,
        amount,
        balance_after,
        transaction_date,
        description,
        reference_number,
        status
    FROM Transactions
    WHERE account_id = p_account_id
    ORDER BY transaction_date DESC
    LIMIT p_limit;
END$$

-- ------------------------------------------------------------
-- PROCEDURE 8: sp_add_beneficiary
-- Adds a beneficiary with verification that the target account exists
-- ------------------------------------------------------------
DROP PROCEDURE IF EXISTS sp_add_beneficiary$$
CREATE PROCEDURE sp_add_beneficiary(
    IN  p_customer_id   INT UNSIGNED,
    IN  p_bene_name     VARCHAR(100),
    IN  p_bene_account  VARCHAR(20),
    OUT p_message       VARCHAR(255)
)
proc_label: BEGIN
    DECLARE v_acc_exists  INT DEFAULT 0;
    DECLARE v_already_saved INT DEFAULT 0;

    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        SET p_message = 'Failed to add beneficiary due to database error.';
    END;

    -- Verify target account exists
    SELECT COUNT(*) INTO v_acc_exists FROM Accounts WHERE account_number = p_bene_account;
    IF v_acc_exists = 0 THEN
        SET p_message = 'Invalid account number: Target account does not exist in bank records.';
        LEAVE proc_label;
    END IF;

    -- Check if already added
    SELECT COUNT(*) INTO v_already_saved 
    FROM Beneficiaries 
    WHERE customer_id = p_customer_id AND beneficiary_account_number = p_bene_account;

    IF v_already_saved > 0 THEN
        SET p_message = 'Beneficiary account is already saved in your list.';
        LEAVE proc_label;
    END IF;

    INSERT INTO Beneficiaries (customer_id, beneficiary_name, beneficiary_account_number, added_date)
    VALUES (p_customer_id, p_bene_name, p_bene_account, NOW());

    SET p_message = 'Beneficiary added successfully.';
END proc_label$$

DELIMITER ;

-- ------------------------------------------------------------
-- TEST INVOCATIONS / DEMONSTRATION OF PROCEDURES
-- ------------------------------------------------------------
CALL sp_get_balance(1, @bal, @acc_num);
SELECT @bal AS Account_Balance, @acc_num AS Account_Number;

CALL sp_get_transaction_history(1, 3);

SELECT '09_procedures.sql executed successfully.' AS Status;
