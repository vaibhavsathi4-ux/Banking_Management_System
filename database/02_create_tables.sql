-- ============================================================
-- FILE: 02_create_tables.sql
-- PROJECT: Banking Transaction Management System
-- DESCRIPTION: Creates all 6 core tables with constraints,
--              foreign keys, indexes, and check constraints.
-- ENGINE: InnoDB (supports ACID, FK, row-level locking)
-- ============================================================

USE Banking_Management_System;

-- ============================================================
-- TABLE 1: Customers
-- Stores registered bank customers / account holders
-- ============================================================
CREATE TABLE Customers (
    customer_id       INT UNSIGNED     AUTO_INCREMENT PRIMARY KEY,
    customer_name     VARCHAR(100)     NOT NULL,
    email             VARCHAR(150)     NOT NULL,
    phone             VARCHAR(20)      NOT NULL,
    address           TEXT             NOT NULL,
    password_hash     VARCHAR(255)     NOT NULL,                   -- bcrypt / Argon2 hash stored here
    registration_date DATETIME         NOT NULL DEFAULT CURRENT_TIMESTAMP,

    -- Unique constraint: no two customers share the same email
    CONSTRAINT uq_customer_email UNIQUE (email),

    -- Check: phone must be 7-20 chars of digits, +, -, spaces
    CONSTRAINT chk_customer_phone CHECK (phone REGEXP '^[0-9+\\-\\s]{7,20}$')
) ENGINE=InnoDB COMMENT='Registered bank customers';

-- ============================================================
-- TABLE 2: Accounts
-- A customer can hold multiple bank accounts
-- ============================================================
CREATE TABLE Accounts (
    account_id      INT UNSIGNED     AUTO_INCREMENT PRIMARY KEY,
    customer_id     INT UNSIGNED     NOT NULL,
    account_number  VARCHAR(20)      NOT NULL,
    account_type    ENUM('Savings','Current','Fixed Deposit') NOT NULL DEFAULT 'Savings',
    balance         DECIMAL(15,2)    NOT NULL DEFAULT 0.00,
    account_status  ENUM('Active','Inactive','Frozen','Closed') NOT NULL DEFAULT 'Active',
    opening_date    DATETIME         NOT NULL DEFAULT CURRENT_TIMESTAMP,

    -- Unique account number across the bank
    CONSTRAINT uq_account_number UNIQUE (account_number),

    -- Referential integrity: account belongs to a valid customer
    CONSTRAINT fk_account_customer
        FOREIGN KEY (customer_id) REFERENCES Customers(customer_id)
        ON DELETE RESTRICT   -- prevent orphan accounts
        ON UPDATE CASCADE,

    -- Business rule: balance cannot be negative
    CONSTRAINT chk_balance CHECK (balance >= 0.00),

    -- Performance indexes
    INDEX idx_account_customer (customer_id),
    INDEX idx_account_number   (account_number)
) ENGINE=InnoDB COMMENT='Bank accounts belonging to customers';

-- ============================================================
-- TABLE 3: Transactions
-- Records every financial movement on an account
-- ============================================================
CREATE TABLE Transactions (
    transaction_id   INT UNSIGNED     AUTO_INCREMENT PRIMARY KEY,
    account_id       INT UNSIGNED     NOT NULL,
    transaction_type ENUM('Deposit','Withdrawal','Transfer_Debit','Transfer_Credit','Reversal') NOT NULL,
    amount           DECIMAL(15,2)    NOT NULL,
    balance_after    DECIMAL(15,2)    NOT NULL,                 -- snapshot of balance after this txn
    transaction_date DATETIME         NOT NULL DEFAULT CURRENT_TIMESTAMP,
    description      VARCHAR(255)     DEFAULT NULL,
    reference_number VARCHAR(50)      NOT NULL,                 -- unique reference for tracing
    status           ENUM('Success','Failed','Pending','Reversed') NOT NULL DEFAULT 'Success',

    -- FK to Accounts
    CONSTRAINT fk_txn_account
        FOREIGN KEY (account_id) REFERENCES Accounts(account_id)
        ON DELETE RESTRICT
        ON UPDATE CASCADE,

    -- Business rule: transaction amount must be positive
    CONSTRAINT chk_txn_amount CHECK (amount > 0),

    -- Each transaction reference is globally unique
    CONSTRAINT uq_reference_number UNIQUE (reference_number),

    -- Performance indexes
    INDEX idx_txn_account (account_id),
    INDEX idx_txn_date    (transaction_date),
    INDEX idx_txn_type    (transaction_type)
) ENGINE=InnoDB COMMENT='All financial transactions on accounts';

-- ============================================================
-- TABLE 4: Beneficiaries
-- Saved payees for quick fund transfers
-- ============================================================
CREATE TABLE Beneficiaries (
    beneficiary_id             INT UNSIGNED  AUTO_INCREMENT PRIMARY KEY,
    customer_id                INT UNSIGNED  NOT NULL,
    beneficiary_name           VARCHAR(100)  NOT NULL,
    beneficiary_account_number VARCHAR(20)   NOT NULL,
    added_date                 DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,

    -- FK: who saved this beneficiary
    CONSTRAINT fk_bene_customer
        FOREIGN KEY (customer_id) REFERENCES Customers(customer_id)
        ON DELETE CASCADE   -- if customer deleted, remove their saved beneficiaries
        ON UPDATE CASCADE,

    -- A customer cannot save the same account number twice
    CONSTRAINT uq_bene_per_customer UNIQUE (customer_id, beneficiary_account_number),

    INDEX idx_bene_customer (customer_id)
) ENGINE=InnoDB COMMENT='Saved beneficiary accounts per customer';

-- ============================================================
-- TABLE 5: Transaction_Logs
-- Audit trail for all operations (trigger-populated)
-- ============================================================
CREATE TABLE Transaction_Logs (
    log_id          INT UNSIGNED  AUTO_INCREMENT PRIMARY KEY,
    transaction_id  INT UNSIGNED  DEFAULT NULL,                -- nullable: some logs have no txn
    account_id      INT UNSIGNED  DEFAULT NULL,                -- nullable: e.g. registration event
    operation_type  ENUM('INSERT','UPDATE','DELETE','ROLLBACK','FAILED_ATTEMPT') NOT NULL,
    operation_date  DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    remarks         TEXT          DEFAULT NULL,
    performed_by    VARCHAR(100)  DEFAULT 'SYSTEM',            -- 'SYSTEM' for trigger-based logs

    -- NOTE: No FK on transaction_id/account_id intentionally
    --       so logs survive even if related records are removed
    INDEX idx_log_txn     (transaction_id),
    INDEX idx_log_account (account_id),
    INDEX idx_log_date    (operation_date)
) ENGINE=InnoDB COMMENT='Audit log for all database operations';

-- ============================================================
-- TABLE 6: Admin
-- System administrators with elevated privileges
-- ============================================================
CREATE TABLE Admin (
    admin_id      INT UNSIGNED  AUTO_INCREMENT PRIMARY KEY,
    username      VARCHAR(50)   NOT NULL,
    password_hash VARCHAR(255)  NOT NULL,
    full_name     VARCHAR(100)  NOT NULL DEFAULT 'Administrator',
    created_at    DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,

    CONSTRAINT uq_admin_username UNIQUE (username)
) ENGINE=InnoDB COMMENT='System administrator accounts';

-- ============================================================
-- Verification: list created tables
-- ============================================================
SHOW TABLES;
SELECT 'All 6 tables created successfully.' AS Status;
