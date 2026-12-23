# 🏦 Banking Transaction Management System

> A complete academic DBMS project demonstrating real-world banking workflows through a functional PHP/MySQL web application.

---

## 📋 Table of Contents

1. [Project Overview](#project-overview)
2. [Technology Stack](#technology-stack)
3. [Prerequisites](#prerequisites)
4. [Setup Instructions](#setup-instructions)
5. [Project Structure](#project-structure)
6. [Database Design](#database-design)
7. [Features](#features)
8. [Default Credentials](#default-credentials)
9. [SQL Files Guide](#sql-files-guide)
10. [Academic Concepts Demonstrated](#academic-concepts-demonstrated)

---

## Project Overview

The **Banking Transaction Management System** is a full-stack web application simulating core banking operations including:

- Customer registration and authentication
- Multi-account management (Savings, Current, Fixed Deposit)
- Deposits, Withdrawals, Fund Transfers
- Transaction history with filtering
- Beneficiary management
- Admin monitoring dashboard

---

## Technology Stack

| Layer    | Technology              |
|----------|------------------------|
| Database | MySQL 8.0 (InnoDB)     |
| Backend  | PHP 8.x (PDO)          |
| Frontend | HTML5, CSS3, JavaScript |
| Tools    | MySQL Workbench, XAMPP  |

---

## Prerequisites

- **XAMPP** (Apache + PHP 8.x + MySQL 8.0) — [Download](https://www.apachefriends.org/)
- **MySQL Workbench** — [Download](https://dev.mysql.com/downloads/workbench/)
- **Web Browser** (Chrome/Firefox recommended)

---

## Setup Instructions

### Step 1: Install XAMPP

1. Download and install XAMPP.
2. Start **Apache** and **MySQL** from the XAMPP Control Panel.

### Step 2: Set Up the Database

Open **MySQL Workbench** and connect to `localhost:3306` (root / no password by default).

Execute the SQL files **in order**:

```
1. database/01_create_database.sql   → Create the database
2. database/02_create_tables.sql     → Create all tables
3. database/03_constraints.sql       → Additional constraints & indexes
4. database/04_sample_data.sql       → Insert sample records
5. database/08_views.sql             → Create views
6. database/09_procedures.sql        → Create stored procedures
7. database/10_triggers.sql          → Create triggers
```

> **Tip:** Select all content in each file and press `Ctrl+Shift+Enter` in MySQL Workbench to execute.

### Step 3: Deploy the Application

1. Copy the entire `Banking_Management_System/` folder to:
   - **Windows:** `C:\xampp\htdocs\Banking_Management_System\`
2. If your MySQL root password is not `root`, update it in `backend/config.php`:
   ```php
   define('DB_PASS', 'your_password_here');
   ```

### Step 4: Access the Application

Open your browser and navigate to:
```
http://localhost/Banking_Management_System/
```

---

## Project Structure

```
Banking_Management_System/
│
├── database/
│   ├── 01_create_database.sql      # Database creation
│   ├── 02_create_tables.sql        # Table definitions with constraints
│   ├── 03_constraints.sql          # Additional constraints, GRANT/REVOKE
│   ├── 04_sample_data.sql          # 10 customers, 15 accounts, 25+ transactions
│   ├── 05_basic_queries.sql        # Basic SELECT queries (educational)
│   ├── 06_joins_subqueries.sql     # JOINs and subqueries (educational)
│   ├── 07_aggregate_functions.sql  # Aggregate functions (educational)
│   ├── 08_views.sql                # SQL Views
│   ├── 09_procedures.sql           # Stored Procedures
│   ├── 10_triggers.sql             # Triggers
│   ├── 11_transactions.sql         # ACID transaction demonstrations
│   ├── 12_security.sql             # Security SQL (GRANT, REVOKE, etc.)
│   └── 13_test_cases.sql           # Test case SQL scripts
│
├── frontend/
│   ├── css/
│   │   └── style.css               # Complete UI stylesheet
│   ├── js/
│   │   └── script.js               # All frontend JavaScript
│   └── images/                     # Static image assets
│
├── backend/
│   ├── config.php                  # DB connection & constants
│   ├── auth.php                    # Login, registration, session management
│   ├── dashboard.php               # Dashboard data API
│   ├── account.php                 # Account management API
│   ├── deposit.php                 # Deposit processing API
│   ├── withdraw.php                # Withdrawal processing API
│   ├── transfer.php                # Fund transfer API
│   ├── transactions.php            # Transaction history API
│   ├── beneficiaries.php           # Beneficiary management API
│   ├── admin.php                   # Admin dashboard API
│   └── logout.php                  # Session termination
│
├── index.php                       # Login / Registration page
├── register.php                    # Registration redirect
├── dashboard.php                   # Main application page (SPA shell)
└── README.md                       # This file
```

---

## Database Design

### Entity-Relationship Summary

```
Customers (1) ──< Accounts (1) ──< Transactions
Customers (1) ──< Beneficiaries
Transactions (1) ──< Transaction_Logs
Admin (standalone)
```

### Tables

| Table             | Purpose                              | Key Constraints                  |
|-------------------|--------------------------------------|----------------------------------|
| `Customers`       | Registered bank customers            | PK, UNIQUE email                 |
| `Accounts`        | Bank accounts per customer           | PK, FK→Customers, UNIQUE accno  |
| `Transactions`    | All financial transactions           | PK, FK→Accounts, UNIQUE ref      |
| `Beneficiaries`   | Saved payees per customer            | PK, FK→Customers, UNIQUE per cust|
| `Transaction_Logs`| Audit log (populated by triggers)   | PK, non-FK log entries           |
| `Admin`           | Administrator accounts               | PK, UNIQUE username              |

### Normalization

- **1NF:** All attributes are atomic; no repeating groups.
- **2NF:** All non-key attributes are fully dependent on the primary key.
- **3NF:** No transitive dependencies; customer info is in Customers table, not duplicated in Accounts.
- **BCNF:** Every determinant is a candidate key.

---

## Features

### Customer Features
| Feature               | Description                                  |
|-----------------------|----------------------------------------------|
| Registration          | Create account with email/password            |
| Login / Logout        | Session-based secure authentication          |
| Dashboard             | Balance overview, recent transactions         |
| Account Management    | View all accounts and details                |
| Deposit               | Add money to any account                     |
| Withdrawal            | Withdraw with balance validation             |
| Fund Transfer         | Atomic transfer between any accounts         |
| Transaction History   | Searchable, filterable, paginated history    |
| Beneficiary Mgmt      | Save and manage payees                       |

### Admin Features
| Feature               | Description                                  |
|-----------------------|----------------------------------------------|
| Customer Overview     | View all registered customers                |
| Account Monitoring    | View and manage all accounts                 |
| Transaction Monitor   | View all transactions system-wide            |
| Account Status Mgmt   | Freeze/activate accounts                     |
| Statistics Dashboard  | Totals, volumes, summaries                   |

---

## Default Credentials

### Admin Login
| Field    | Value         |
|----------|---------------|
| Username | `admin`       |
| Password | `Admin@123`   |

### Sample Customer Logins
| Email                        | Password      |
|------------------------------|---------------|
| rahul.sharma@email.com       | `Password123` |
| priya.patel@email.com        | `Password123` |
| amit.kumar@email.com         | `Password123` |

> All 10 sample customers use `Password123` as their password.

---

## SQL Files Guide

### For MySQL Workbench Execution

| File                       | Purpose                          | Run in Workbench? |
|----------------------------|----------------------------------|-------------------|
| `01_create_database.sql`   | Create DB and select it          | ✅ First           |
| `02_create_tables.sql`     | All 6 tables                     | ✅ Second          |
| `03_constraints.sql`       | Extra indexes, GRANT examples    | ✅ Third           |
| `04_sample_data.sql`       | Insert sample records            | ✅ Fourth          |
| `05_basic_queries.sql`     | Demo queries (educational)       | ✅ View results    |
| `06_joins_subqueries.sql`  | JOINs & subqueries               | ✅ View results    |
| `07_aggregate_functions.sql` | Aggregate demos                | ✅ View results    |
| `08_views.sql`             | Create all views                 | ✅ Required        |
| `09_procedures.sql`        | Create stored procedures         | ✅ Required        |
| `10_triggers.sql`          | Create triggers                  | ✅ Required        |
| `11_transactions.sql`      | ACID demos                       | ✅ Educational     |
| `12_security.sql`          | Security SQL                     | ✅ Educational     |
| `13_test_cases.sql`        | Test all scenarios               | ✅ Testing         |

---

## Academic Concepts Demonstrated

### Database Theory
- ✅ Relational Database Design (1NF, 2NF, 3NF, BCNF)
- ✅ Functional Dependencies
- ✅ Entity and Referential Integrity
- ✅ Candidate Keys, Primary Keys, Foreign Keys
- ✅ NULL handling and CHECK constraints

### SQL Implementation
- ✅ DDL: CREATE, ALTER, DROP, TRUNCATE
- ✅ DML: INSERT, UPDATE, DELETE, SELECT
- ✅ INNER JOIN, LEFT JOIN, RIGHT JOIN
- ✅ Subqueries (nested, correlated, EXISTS)
- ✅ Aggregate functions (COUNT, SUM, AVG, MAX, MIN)
- ✅ GROUP BY, HAVING, ORDER BY
- ✅ UNION operations
- ✅ Views, Stored Procedures, Triggers, Cursors

### Transaction Management (ACID)
- ✅ Atomicity: Fund transfer rolls back entirely on failure
- ✅ Consistency: Balance constraints enforced at DB level
- ✅ Isolation: SELECT ... FOR UPDATE row locking
- ✅ Durability: InnoDB engine with COMMIT

### Security
- ✅ Password hashing (BCrypt via PHP)
- ✅ Prepared statements (PDO)
- ✅ SQL injection prevention
- ✅ Session-based authentication
- ✅ Role-based access control (Customer / Admin)
- ✅ GRANT / REVOKE demonstrations

---

*Banking Transaction Management System — Academic DBMS Project*
