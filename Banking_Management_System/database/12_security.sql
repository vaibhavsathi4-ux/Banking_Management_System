-- ============================================================
-- FILE: 12_security.sql
-- PROJECT: Banking Transaction Management System
-- DESCRIPTION: Database security scripts covering Principle of Least
--              Privilege, SQL Injection Prevention via Prepared Statements,
--              Data Masking Views, Account Locking & Audit Policies.
-- ============================================================

USE Banking_Management_System;

-- ------------------------------------------------------------
-- 1. DATABASE USER CREATION & ROLE-BASED ACCESS CONTROL (RBAC)
-- Demonstrating three tiers of database users:
-- Tier A: Bank Application Service User (CRUD on transactional tables only)
-- Tier B: Financial Auditor User (Read-Only on views & transaction logs)
-- Tier C: Database Administrator (Full privileges)
-- ------------------------------------------------------------

-- Tier A: Application user
-- CREATE USER IF NOT EXISTS 'bank_web_app'@'localhost' IDENTIFIED BY 'WebApp$SecurePass2024';

-- Grant required operational privileges
-- GRANT SELECT, INSERT, UPDATE ON Banking_Management_System.Customers TO 'bank_web_app'@'localhost';
-- GRANT SELECT, INSERT, UPDATE ON Banking_Management_System.Accounts TO 'bank_web_app'@'localhost';
-- GRANT SELECT, INSERT ON Banking_Management_System.Transactions TO 'bank_web_app'@'localhost';
-- GRANT SELECT, INSERT, DELETE ON Banking_Management_System.Beneficiaries TO 'bank_web_app'@'localhost';
-- GRANT SELECT, INSERT ON Banking_Management_System.Transaction_Logs TO 'bank_web_app'@'localhost';
-- GRANT SELECT ON Banking_Management_System.Admin TO 'bank_web_app'@'localhost';

-- Application user must NOT have DROP, ALTER, TRUNCATE, or GRANT privileges
-- REVOKE DROP, ALTER, TRUNCATE, GRANT OPTION ON Banking_Management_System.* FROM 'bank_web_app'@'localhost';

-- Tier B: Auditor user (Strictly Read-Only)
-- CREATE USER IF NOT EXISTS 'bank_auditor'@'localhost' IDENTIFIED BY 'Auditor#AuditPass2024';
-- GRANT SELECT ON Banking_Management_System.vw_admin_dashboard TO 'bank_auditor'@'localhost';
-- GRANT SELECT ON Banking_Management_System.vw_recent_transactions TO 'bank_auditor'@'localhost';
-- GRANT SELECT ON Banking_Management_System.vw_transaction_summary TO 'bank_auditor'@'localhost';
-- GRANT SELECT ON Banking_Management_System.Transaction_Logs TO 'bank_auditor'@'localhost';

-- FLUSH PRIVILEGES;


-- ------------------------------------------------------------
-- 2. SQL INJECTION PREVENTION VIA NATIVE PREPARED STATEMENTS
-- Prepared statements separate code from data, completely neutralizing injection.
-- ------------------------------------------------------------

-- Vulnerable pattern (NEVER DO THIS):
-- SELECT * FROM Customers WHERE email = 'user@email.com' OR '1'='1';

-- Secure Prepared Statement pattern in SQL:
PREPARE stmt_secure_customer FROM 
    'SELECT customer_id, customer_name, email, phone FROM Customers WHERE email = ?';

SET @param_email = 'rahul.sharma@email.com';
EXECUTE stmt_secure_customer USING @param_email;
DEALLOCATE PREPARE stmt_secure_customer;


-- ------------------------------------------------------------
-- 3. SENSITIVE DATA MASKING VIEW
-- Prevents unauthorized disclosure of customer PII (Personally Identifiable Information)
-- ------------------------------------------------------------
DROP VIEW IF EXISTS vw_masked_customer_pii;
CREATE VIEW vw_masked_customer_pii AS
SELECT 
    customer_id,
    customer_name,
    -- Mask email: show first 2 letters, then '***@domain.com'
    CONCAT(
        LEFT(email, 2), 
        '***@', 
        SUBSTRING_INDEX(email, '@', -1)
    ) AS masked_email,
    -- Mask phone: show last 4 digits only
    CONCAT('+91-XXXXXX', RIGHT(phone, 4)) AS masked_phone,
    registration_date
FROM Customers;

SELECT * FROM vw_masked_customer_pii LIMIT 5;


-- ------------------------------------------------------------
-- 4. FAILED LOGIN / SUSPICIOUS TRANSACTION AUDIT PROCEDURE
-- Allows backend to log security events such as brute-force or unauthorized probes
-- ------------------------------------------------------------
DELIMITER $$

DROP PROCEDURE IF EXISTS sp_log_security_event$$
CREATE PROCEDURE sp_log_security_event(
    IN p_operation_type VARCHAR(20),
    IN p_remarks        TEXT,
    IN p_ip_address     VARCHAR(50)
)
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
        p_operation_type,
        NOW(),
        CONCAT(p_remarks, ' [Source IP: ', p_ip_address, ']'),
        'SECURITY_MONITOR'
    );
END$$

DELIMITER ;

-- Test logging a security event
CALL sp_log_security_event('FAILED_ATTEMPT', 'Invalid login attempt for username: admin_intruder', '192.168.1.105');

SELECT '12_security.sql executed successfully.' AS Status;
