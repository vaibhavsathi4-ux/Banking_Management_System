-- ============================================================
-- FILE: 10_triggers.sql
-- PROJECT: Banking Transaction Management System
-- DESCRIPTION: Implements database triggers for automated audit logging,
--              balance integrity checks, and event-driven logging.
--              Maintains procedures as the single source of truth for
--              balance arithmetic to prevent duplicate balance updates.
-- ============================================================

USE Banking_Management_System;

DELIMITER $$

-- ------------------------------------------------------------
-- TRIGGER 1: trg_after_transaction_insert
-- Automatically records every financial transaction into Transaction_Logs
-- for forensic auditability and compliance.
-- ------------------------------------------------------------
DROP TRIGGER IF EXISTS trg_after_transaction_insert$$
CREATE TRIGGER trg_after_transaction_insert
AFTER INSERT ON Transactions
FOR EACH ROW
BEGIN
    INSERT INTO Transaction_Logs (
        transaction_id, 
        account_id, 
        operation_type, 
        operation_date, 
        remarks, 
        performed_by
    )
    VALUES (
        NEW.transaction_id,
        NEW.account_id,
        'INSERT',
        NOW(),
        CONCAT('Audit: ', NEW.transaction_type, ' of ₹', FORMAT(NEW.amount, 2), ' recorded. Ref: ', NEW.reference_number),
        'TRIGGER_AUDIT'
    );
END$$

-- ------------------------------------------------------------
-- TRIGGER 2: trg_before_transaction_check
-- Defensive validation to ensure no transaction with non-positive amount
-- or negative resultant balance can ever be committed to the database.
-- ------------------------------------------------------------
DROP TRIGGER IF EXISTS trg_before_transaction_check$$
CREATE TRIGGER trg_before_transaction_check
BEFORE INSERT ON Transactions
FOR EACH ROW
BEGIN
    -- Validate amount
    IF NEW.amount <= 0 THEN
        SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'Integrity Violation: Transaction amount must be strictly greater than zero.';
    END IF;

    -- Validate that balance_after is non-negative
    IF NEW.balance_after < 0 THEN
        SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'Integrity Violation: Resultant account balance cannot be negative.';
    END IF;
END$$

-- ------------------------------------------------------------
-- TRIGGER 3: trg_after_account_status_update
-- Logs whenever an account status changes (e.g. Active -> Frozen or Closed)
-- ------------------------------------------------------------
DROP TRIGGER IF EXISTS trg_after_account_status_update$$
CREATE TRIGGER trg_after_account_status_update
AFTER UPDATE ON Accounts
FOR EACH ROW
BEGIN
    IF OLD.account_status != NEW.account_status THEN
        INSERT INTO Transaction_Logs (
            transaction_id,
            account_id,
            operation_type,
            operation_date,
            remarks,
            performed_by
        )
        VALUES (
            NULL,
            NEW.account_id,
            'UPDATE',
            NOW(),
            CONCAT('Account #', NEW.account_number, ' status changed: "', OLD.account_status, '" -> "', NEW.account_status, '".'),
            'ADMIN_ACTION'
        );
    END IF;
END$$

-- ------------------------------------------------------------
-- TRIGGER 4: trg_before_delete_account
-- Prevents deletion of any bank account holding a non-zero balance.
-- ------------------------------------------------------------
DROP TRIGGER IF EXISTS trg_before_delete_account$$
CREATE TRIGGER trg_before_delete_account
BEFORE DELETE ON Accounts
FOR EACH ROW
BEGIN
    IF OLD.balance > 0 THEN
        SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'Security Violation: Cannot delete an account with an active positive balance. Liquidate or transfer funds first.';
    END IF;
END$$

-- ------------------------------------------------------------
-- TRIGGER 5: trg_after_customer_insert
-- Logs new customer registrations to audit trail.
-- ------------------------------------------------------------
DROP TRIGGER IF EXISTS trg_after_customer_insert$$
CREATE TRIGGER trg_after_customer_insert
AFTER INSERT ON Customers
FOR EACH ROW
BEGIN
    INSERT INTO Transaction_Logs (
        transaction_id,
        account_id,
        operation_type,
        operation_date,
        remarks,
        performed_by
    )
    VALUES (
        NULL,
        NULL,
        'INSERT',
        NOW(),
        CONCAT('Customer registered: ', NEW.customer_name, ' (ID: ', NEW.customer_id, ', Email: ', NEW.email, ')'),
        'SYSTEM_REGISTRATION'
    );
END$$

DELIMITER ;

-- Show all created triggers
SHOW TRIGGERS FROM Banking_Management_System;

SELECT '10_triggers.sql executed successfully.' AS Status;
