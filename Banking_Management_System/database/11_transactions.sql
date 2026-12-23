-- ============================================================
-- FILE: 11_transactions.sql
-- PROJECT: Banking Transaction Management System
-- DESCRIPTION: Demonstrates transaction processing, ACID properties,
--              isolation levels, row-level locking (SELECT FOR UPDATE),
--              SAVEPOINTs, COMMIT, ROLLBACK, and deadlock awareness.
-- ============================================================

USE Banking_Management_System;

-- ------------------------------------------------------------
-- SECTION 1: THE FOUR ACID PROPERTIES IN PRACTICE
-- ------------------------------------------------------------

-- [A] ATOMICITY DEMONSTRATION: All-or-Nothing Fund Transfer
-- Either both sender debit and receiver credit succeed, or neither takes effect.

START TRANSACTION;

-- Step 1: Deduct from Account 1 (Rahul)
UPDATE Accounts 
SET balance = balance - 2000.00 
WHERE account_id = 1;

-- Step 2: Simulate failure condition or manual decision to abort
-- Rolling back restores Account 1's balance completely
ROLLBACK;

-- Verify Account 1 balance remains intact (Atomicity preserved)
SELECT account_id, balance FROM Accounts WHERE account_id = 1;


-- [B] CONSISTENCY DEMONSTRATION: Enforcing Integrity Constraints
-- Attempting to set balance negative violates chk_balance constraint.
-- InnoDB aborts the statement, maintaining database consistency.

START TRANSACTION;
-- This will fail and reject if balance < 9999999:
-- UPDATE Accounts SET balance = balance - 9999999.00 WHERE account_id = 1;
ROLLBACK;


-- [C] ISOLATION DEMONSTRATION: Transaction Isolation Levels & Locking
-- Set isolation level to READ COMMITTED to prevent dirty reads.
SET TRANSACTION ISOLATION LEVEL READ COMMITTED;

START TRANSACTION;

-- Acquire exclusive row-level lock on Account 1
-- Prevents concurrent modifications until this transaction commits or rolls back
SELECT account_id, balance 
FROM Accounts 
WHERE account_id = 1 
FOR UPDATE;

-- Simulate business logic with locked row
UPDATE Accounts 
SET balance = balance + 500.00 
WHERE account_id = 1;

COMMIT;


-- [D] DURABILITY DEMONSTRATION: Committed Data Persists
-- Once COMMIT is executed, the transaction log is flushed to disk (Redo log).
START TRANSACTION;

INSERT INTO Transactions (account_id, transaction_type, amount, balance_after, transaction_date, description, reference_number, status)
VALUES (1, 'Deposit', 1000.00, 76500.00, NOW(), 'Durability Demonstration Deposit', 'TXNDUR2024001', 'Success');

UPDATE Accounts 
SET balance = balance + 1000.00 
WHERE account_id = 1;

COMMIT; -- Changes are now permanently durable in the database


-- ------------------------------------------------------------
-- SECTION 2: SAVEPOINT AND PARTIAL ROLLBACK DEMONSTRATION
-- ------------------------------------------------------------
START TRANSACTION;

-- Operation 1: Apply monthly maintenance fee deduction
UPDATE Accounts 
SET balance = balance - 50.00 
WHERE account_id = 1;

-- Establish a checkpoint
SAVEPOINT fee_applied;

-- Operation 2: Attempt an invalid or provisional charge
UPDATE Accounts 
SET balance = balance - 500.00 
WHERE account_id = 1;

-- Revert ONLY Operation 2, keeping Operation 1 intact
ROLLBACK TO SAVEPOINT fee_applied;

-- Finalize Operation 1
COMMIT;


-- ------------------------------------------------------------
-- SECTION 3: FULL ACID FUND TRANSFER WORKFLOW SCRIPT
-- Complete procedural demonstration of atomic transfer with locking
-- ------------------------------------------------------------
DELIMITER $$

DROP PROCEDURE IF EXISTS sp_demo_acid_transfer$$
CREATE PROCEDURE sp_demo_acid_transfer(
    IN  p_sender_id   INT UNSIGNED,
    IN  p_receiver_id INT UNSIGNED,
    IN  p_amount      DECIMAL(15,2)
)
proc_block: BEGIN
    DECLARE v_sender_bal   DECIMAL(15,2);
    DECLARE v_receiver_bal DECIMAL(15,2);

    -- Handler to roll back on any SQL exception
    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        ROLLBACK;
        SELECT 'ACID FAILURE: Exception occurred during transfer. Full rollback executed.' AS Result;
    END;

    -- 1. Begin atomic transaction
    START TRANSACTION;

    -- 2. Lock rows in consistent primary key order to prevent deadlocks
    IF p_sender_id < p_receiver_id THEN
        SELECT balance INTO v_sender_bal   FROM Accounts WHERE account_id = p_sender_id FOR UPDATE;
        SELECT balance INTO v_receiver_bal FROM Accounts WHERE account_id = p_receiver_id FOR UPDATE;
    ELSE
        SELECT balance INTO v_receiver_bal FROM Accounts WHERE account_id = p_receiver_id FOR UPDATE;
        SELECT balance INTO v_sender_bal   FROM Accounts WHERE account_id = p_sender_id FOR UPDATE;
    END IF;

    -- 3. Business rule verification
    IF v_sender_bal < p_amount THEN
        ROLLBACK;
        SELECT 'ACID ABORT: Insufficient balance. No changes made.' AS Result;
        LEAVE proc_block;
    END IF;

    -- 4. Apply changes
    UPDATE Accounts SET balance = balance - p_amount WHERE account_id = p_sender_id;
    UPDATE Accounts SET balance = balance + p_amount WHERE account_id = p_receiver_id;

    -- 5. Commit atomically
    COMMIT;

    SELECT 'ACID SUCCESS: Atomic transfer committed. Consistency guaranteed.' AS Result;
END proc_block$$

DELIMITER ;

-- Test the ACID demonstration procedure
CALL sp_demo_acid_transfer(1, 2, 500.00);

-- Clean up demonstration procedure
DROP PROCEDURE IF EXISTS sp_demo_acid_transfer;

SELECT '11_transactions.sql executed successfully.' AS Status;
