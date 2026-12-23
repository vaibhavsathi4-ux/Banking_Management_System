<?php
/**
 * dashboard.php
 * Main Application Shell — Responsive Banking Dashboard
 * Handles Customer Dashboard, Account Management, Deposit, Withdrawal,
 * Fund Transfer, Transaction History, Beneficiary Management, and Admin Monitoring.
 */

require_once __DIR__ . '/backend/config.php';
require_once __DIR__ . '/backend/auth.php';

require_login();

$pdo = get_db();
$role = $_SESSION['role'] ?? 'customer';
$customer_id = (int)($_SESSION['customer_id'] ?? 0);
$customer_name = $_SESSION['customer_name'] ?? 'User';
$email = $_SESSION['email'] ?? '';

// Preload Customer Portfolio from MySQL
$accounts = [];
$total_balance = 0.00;
$recent_transactions = [];
$beneficiaries = [];

if ($role === 'customer' && $customer_id > 0) {
    // 1. Fetch Accounts
    $stmt = $pdo->prepare("SELECT * FROM Accounts WHERE customer_id = :cid ORDER BY account_id ASC");
    $stmt->execute([':cid' => $customer_id]);
    $accounts = $stmt->fetchAll();

    foreach ($accounts as $acc) {
        $total_balance += (float)$acc['balance'];
    }

    // 2. Fetch Recent Transactions
    $t_stmt = $pdo->prepare(
        "SELECT t.*, a.account_number 
         FROM Transactions t 
         INNER JOIN Accounts a ON t.account_id = a.account_id 
         WHERE a.customer_id = :cid 
         ORDER BY t.transaction_date DESC 
         LIMIT 6"
    );
    $t_stmt->execute([':cid' => $customer_id]);
    $recent_transactions = $t_stmt->fetchAll();

    // 3. Fetch Beneficiaries
    $b_stmt = $pdo->prepare("SELECT * FROM Beneficiaries WHERE customer_id = :cid ORDER BY beneficiary_name ASC");
    $b_stmt->execute([':cid' => $customer_id]);
    $beneficiaries = $b_stmt->fetchAll();
}

// Preload Admin KPIs if admin
$kpis = [];
$admin_customers = [];
$admin_accounts = [];
$admin_transactions = [];
$admin_logs = [];

if ($role === 'admin') {
    $kpis = $pdo->query("SELECT * FROM vw_admin_dashboard")->fetch() ?: [];
    $admin_customers = $pdo->query("SELECT * FROM Customers ORDER BY customer_id ASC LIMIT 10")->fetchAll();
    $admin_accounts = $pdo->query("SELECT a.*, c.customer_name FROM Accounts a INNER JOIN Customers c ON a.customer_id = c.customer_id ORDER BY a.account_id ASC LIMIT 15")->fetchAll();
    $admin_transactions = $pdo->query("SELECT t.*, a.account_number FROM Transactions t INNER JOIN Accounts a ON t.account_id = a.account_id ORDER BY t.transaction_date DESC LIMIT 20")->fetchAll();
    $admin_logs = $pdo->query("SELECT * FROM Transaction_Logs ORDER BY operation_date DESC LIMIT 15")->fetchAll();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SecureBank — Core Banking Management System</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="frontend/css/style.css">
    <style>
        :root {
            --primary-navy: #0a1628;
            --secondary-navy: #1e3a5f;
            --accent-gold: #f0a500;
            --bg-light: #f4f7fc;
            --text-dark: #1e293b;
            --text-muted: #64748b;
            --success-green: #10b981;
            --danger-red: #ef4444;
            --border-color: #e2e8f0;
        }
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
            background: var(--bg-light);
            color: var(--text-dark);
            min-height: 100vh;
            display: flex;
        }

        /* ── SIDEBAR ─────────────────────────────────────── */
        .sidebar {
            width: 260px;
            background: var(--primary-navy);
            color: #ffffff;
            display: flex;
            flex-direction: column;
            position: fixed;
            height: 100vh;
            z-index: 100;
            transition: all 0.3s ease;
        }
        .sidebar-brand {
            padding: 24px 20px;
            display: flex;
            align-items: center;
            gap: 12px;
            font-size: 20px;
            font-weight: 700;
            color: var(--accent-gold);
            border-bottom: 1px solid rgba(255,255,255,0.08);
        }
        .sidebar-nav {
            list-style: none;
            padding: 20px 0;
            flex: 1;
            overflow-y: auto;
        }
        .nav-item {
            padding: 2px 16px;
        }
        .nav-link {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 12px 14px;
            color: #94a3b8;
            text-decoration: none;
            border-radius: 8px;
            font-size: 14px;
            font-weight: 500;
            transition: all 0.2s ease;
            cursor: pointer;
        }
        .nav-link:hover, .nav-link.active {
            color: #ffffff;
            background: var(--secondary-navy);
        }
        .nav-link.active {
            border-left: 4px solid var(--accent-gold);
            color: #ffffff;
        }
        .sidebar-footer {
            padding: 20px;
            border-top: 1px solid rgba(255,255,255,0.08);
            background: rgba(0,0,0,0.15);
        }
        .user-pill {
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .user-avatar {
            width: 36px;
            height: 36px;
            border-radius: 50%;
            background: var(--accent-gold);
            color: var(--primary-navy);
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 700;
            font-size: 14px;
        }

        /* ── MAIN CONTENT ─────────────────────────────────── */
        .main-wrapper {
            margin-left: 260px;
            flex: 1;
            display: flex;
            flex-direction: column;
            min-height: 100vh;
        }
        .topbar {
            background: #ffffff;
            height: 70px;
            border-bottom: 1px solid var(--border-color);
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 0 32px;
            position: sticky;
            top: 0;
            z-index: 90;
        }
        .page-title {
            font-size: 18px;
            font-weight: 600;
            color: var(--primary-navy);
        }
        .topbar-right {
            display: flex;
            align-items: center;
            gap: 16px;
        }
        .badge-role {
            background: #e0f2fe;
            color: #0369a1;
            padding: 4px 10px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
            text-transform: uppercase;
        }
        .badge-role.admin {
            background: #fef3c7;
            color: #b45309;
        }
        .btn-logout {
            background: #f1f5f9;
            color: #475569;
            border: 1px solid var(--border-color);
            padding: 8px 14px;
            border-radius: 6px;
            font-size: 13px;
            font-weight: 600;
            text-decoration: none;
            transition: all 0.2s;
        }
        .btn-logout:hover {
            background: #fee2e2;
            color: #dc2626;
            border-color: #fca5a5;
        }

        .content-area {
            padding: 32px;
            flex: 1;
        }

        /* ── SECTION PANELS (SPA) ────────────────────────── */
        .section-panel {
            display: none;
            animation: fadeIn 0.25s ease;
        }
        .section-panel.active {
            display: block;
        }
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(6px); }
            to { opacity: 1; transform: translateY(0); }
        }

        /* ── STATS CARDS ──────────────────────────────────── */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        .stat-card {
            background: #ffffff;
            border-radius: 12px;
            padding: 24px;
            border: 1px solid var(--border-color);
            box-shadow: 0 2px 4px rgba(0,0,0,0.02);
            position: relative;
            overflow: hidden;
        }
        .stat-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 4px;
            height: 100%;
            background: var(--secondary-navy);
        }
        .stat-card.gold::before { background: var(--accent-gold); }
        .stat-card.green::before { background: var(--success-green); }
        .stat-card.red::before { background: var(--danger-red); }
        .stat-label {
            font-size: 13px;
            color: var(--text-muted);
            font-weight: 500;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-bottom: 8px;
        }
        .stat-value {
            font-size: 26px;
            font-weight: 700;
            color: var(--text-dark);
        }

        /* ── FORMS & CARDS ────────────────────────────────── */
        .card {
            background: #ffffff;
            border-radius: 12px;
            border: 1px solid var(--border-color);
            box-shadow: 0 2px 4px rgba(0,0,0,0.02);
            margin-bottom: 24px;
        }
        .card-header {
            padding: 20px 24px;
            border-bottom: 1px solid var(--border-color);
            display: flex;
            align-items: center;
            justify-content: space-between;
        }
        .card-title {
            font-size: 16px;
            font-weight: 600;
            color: var(--primary-navy);
        }
        .card-body {
            padding: 24px;
        }

        /* ── TABLES ───────────────────────────────────────── */
        .table-responsive {
            width: 100%;
            overflow-x: auto;
        }
        table.data-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 14px;
        }
        table.data-table th {
            background: #f8fafc;
            color: var(--text-muted);
            font-weight: 600;
            text-align: left;
            padding: 12px 16px;
            border-bottom: 1px solid var(--border-color);
            font-size: 12px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        table.data-table td {
            padding: 14px 16px;
            border-bottom: 1px solid var(--border-color);
            color: var(--text-dark);
        }
        table.data-table tr:hover td {
            background: #f8fafc;
        }

        /* ── STATUS BADGES ────────────────────────────────── */
        .badge {
            display: inline-block;
            padding: 4px 10px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 600;
            text-transform: uppercase;
        }
        .badge-success { background: #dcfce7; color: #166534; }
        .badge-danger  { background: #fee2e2; color: #991b1b; }
        .badge-warning { background: #fef3c7; color: #92400e; }
        .badge-info    { background: #e0f2fe; color: #075985; }

        /* ── FORM ELEMENTS ────────────────────────────────── */
        .form-row {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 16px;
            margin-bottom: 16px;
        }
        .form-group {
            margin-bottom: 16px;
        }
        .form-label {
            display: block;
            margin-bottom: 6px;
            font-size: 13px;
            font-weight: 600;
            color: #334155;
        }
        .form-control {
            width: 100%;
            padding: 10px 14px;
            border: 1px solid #cbd5e1;
            border-radius: 8px;
            font-size: 14px;
            font-family: inherit;
        }
        .form-control:focus {
            outline: none;
            border-color: var(--secondary-navy);
            box-shadow: 0 0 0 3px rgba(30,58,95,0.12);
        }
        .btn-action {
            background: var(--primary-navy);
            color: #ffffff;
            padding: 10px 20px;
            border: none;
            border-radius: 8px;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.2s;
        }
        .btn-action:hover {
            background: var(--secondary-navy);
        }
        .btn-action.success { background: var(--success-green); }
        .btn-action.danger  { background: var(--danger-red); }

        /* ── FLASH TOASTS ─────────────────────────────────── */
        .toast-container {
            position: fixed;
            bottom: 24px;
            right: 24px;
            z-index: 9999;
            display: flex;
            flex-direction: column;
            gap: 10px;
        }
        .toast {
            background: #ffffff;
            border-radius: 8px;
            padding: 14px 20px;
            box-shadow: 0 10px 25px rgba(0,0,0,0.15);
            font-size: 14px;
            display: flex;
            align-items: center;
            gap: 12px;
            border-left: 5px solid var(--secondary-navy);
            animation: slideIn 0.3s ease;
        }
        .toast.success { border-left-color: var(--success-green); }
        .toast.error   { border-left-color: var(--danger-red); }
        @keyframes slideIn {
            from { transform: translateX(100%); }
            to { transform: translateX(0); }
        }

        /* ── RESPONSIVE ───────────────────────────────────── */
        @media (max-width: 900px) {
            .sidebar { width: 70px; }
            .sidebar-brand span, .nav-link span, .sidebar-footer .user-details { display: none; }
            .main-wrapper { margin-left: 70px; }
        }
    </style>
</head>
<body>

    <!-- ── SIDEBAR NAVIGATION ─────────────────────────────── -->
    <aside class="sidebar">
        <div class="sidebar-brand">
            <span style="font-size: 24px;">🏛️</span>
            <span>SecureBank</span>
        </div>
        <ul class="sidebar-nav">
            <?php if ($role === 'customer'): ?>
                <li class="nav-item">
                    <a class="nav-link active" onclick="showSection('dashboard')">
                        <span>📊</span><span>Dashboard</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" onclick="showSection('accounts')">
                        <span>💳</span><span>Accounts</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" onclick="showSection('deposit')">
                        <span>📥</span><span>Deposit Money</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" onclick="showSection('withdraw')">
                        <span>📤</span><span>Withdraw Money</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" onclick="showSection('transfer')">
                        <span>🔄</span><span>Fund Transfer</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" onclick="showSection('history')">
                        <span>📜</span><span>Transaction History</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" onclick="showSection('beneficiaries')">
                        <span>👥</span><span>Beneficiaries</span>
                    </a>
                </li>
            <?php else: ?>
                <li class="nav-item">
                    <a class="nav-link active" onclick="showSection('admin_overview')">
                        <span>🛡️</span><span>Admin Overview</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" onclick="showSection('admin_customers')">
                        <span>👥</span><span>All Customers</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" onclick="showSection('admin_accounts')">
                        <span>💳</span><span>All Accounts</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" onclick="showSection('admin_transactions')">
                        <span>📑</span><span>All Transactions</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" onclick="showSection('admin_logs')">
                        <span>🔍</span><span>Audit Logs</span>
                    </a>
                </li>
            <?php endif; ?>
        </ul>
        <div class="sidebar-footer">
            <div class="user-pill">
                <div class="user-avatar"><?php echo strtoupper(substr($customer_name, 0, 1)); ?></div>
                <div class="user-details">
                    <div style="font-size: 13px; font-weight: 600;"><?php echo htmlspecialchars($customer_name); ?></div>
                    <div style="font-size: 11px; color: #94a3b8;"><?php echo ucfirst($role); ?> Portal</div>
                </div>
            </div>
        </div>
    </aside>

    <!-- ── MAIN WRAPPER ───────────────────────────────────── -->
    <div class="main-wrapper">
        <header class="topbar">
            <div class="page-title" id="pageTitle">
                <?php echo $role === 'admin' ? 'Institutional Administrator Dashboard' : 'Customer Banking Dashboard'; ?>
            </div>
            <div class="topbar-right">
                <span class="badge-role <?php echo $role; ?>"><?php echo $role; ?></span>
                <a href="backend/logout.php" class="btn-logout">Sign Out ⎋</a>
            </div>
        </header>

        <main class="content-area">

            <!-- ========================================================= -->
            <!-- SECTION 1: CUSTOMER DASHBOARD (PAGE 2)                    -->
            <!-- ========================================================= -->
            <?php if ($role === 'customer'): ?>
            <div id="section-dashboard" class="section-panel active">
                <div class="stats-grid">
                    <div class="stat-card gold">
                        <div class="stat-label">Total Portfolio Balance</div>
                        <div class="stat-value" id="kpiTotalBalance">₹<?php echo number_format($total_balance, 2); ?></div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-label">Active Bank Accounts</div>
                        <div class="stat-value" id="kpiTotalAccounts"><?php echo count($accounts); ?></div>
                    </div>
                    <div class="stat-card green">
                        <div class="stat-label">Customer Profile</div>
                        <div class="stat-value" style="font-size: 18px;"><?php echo htmlspecialchars($customer_name); ?></div>
                    </div>
                    <div class="stat-card red">
                        <div class="stat-label">Saved Beneficiaries</div>
                        <div class="stat-value"><?php echo count($beneficiaries); ?></div>
                    </div>
                </div>

                <!-- Quick Action Buttons -->
                <div class="card">
                    <div class="card-header">
                        <span class="card-title">⚡ Quick Banking Actions</span>
                    </div>
                    <div class="card-body" style="display: flex; gap: 12px; flex-wrap: wrap;">
                        <button class="btn-action" onclick="showSection('deposit')">📥 Deposit Money</button>
                        <button class="btn-action" onclick="showSection('withdraw')">📤 Withdraw Money</button>
                        <button class="btn-action" onclick="showSection('transfer')">🔄 Transfer Funds</button>
                        <button class="btn-action" onclick="showSection('history')">📜 View Statements</button>
                    </div>
                </div>

                <!-- Accounts Summary -->
                <div class="card">
                    <div class="card-header">
                        <span class="card-title">💳 My Bank Accounts</span>
                        <button class="btn-action" style="padding: 6px 14px; font-size: 12px;" onclick="showSection('accounts')">+ Open Account</button>
                    </div>
                    <div class="card-body" style="padding: 0;">
                        <div class="table-responsive">
                            <table class="data-table">
                                <thead>
                                    <tr>
                                        <th>Account Number</th>
                                        <th>Type</th>
                                        <th>Balance</th>
                                        <th>Status</th>
                                        <th>Opening Date</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (empty($accounts)): ?>
                                        <tr><td colspan="5" style="text-align:center;">No accounts found.</td></tr>
                                    <?php else: ?>
                                        <?php foreach ($accounts as $a): ?>
                                            <tr>
                                                <td><strong><?php echo htmlspecialchars($a['account_number']); ?></strong></td>
                                                <td><?php echo htmlspecialchars($a['account_type']); ?></td>
                                                <td><strong style="color: #047857;">₹<?php echo number_format((float)$a['balance'], 2); ?></strong></td>
                                                <td><span class="badge badge-success"><?php echo htmlspecialchars($a['account_status']); ?></span></td>
                                                <td><?php echo date('d-M-Y', strtotime($a['opening_date'])); ?></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <!-- Recent Transactions -->
                <div class="card">
                    <div class="card-header">
                        <span class="card-title">🕒 Recent Account Activity</span>
                        <a href="javascript:void(0)" onclick="showSection('history')" style="font-size: 13px; font-weight:600; color:var(--secondary-navy); text-decoration:none;">View All →</a>
                    </div>
                    <div class="card-body" style="padding: 0;">
                        <div class="table-responsive">
                            <table class="data-table">
                                <thead>
                                    <tr>
                                        <th>Date</th>
                                        <th>Account</th>
                                        <th>Type</th>
                                        <th>Amount</th>
                                        <th>Balance After</th>
                                        <th>Reference</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (empty($recent_transactions)): ?>
                                        <tr><td colspan="6" style="text-align:center;">No transactions recorded yet.</td></tr>
                                    <?php else: ?>
                                        <?php foreach ($recent_transactions as $t): ?>
                                            <tr>
                                                <td><?php echo date('d-M-Y H:i', strtotime($t['transaction_date'])); ?></td>
                                                <td><?php echo htmlspecialchars($t['account_number']); ?></td>
                                                <td>
                                                    <span class="badge <?php echo in_array($t['transaction_type'], ['Deposit','Transfer_Credit']) ? 'badge-success' : 'badge-danger'; ?>">
                                                        <?php echo htmlspecialchars($t['transaction_type']); ?>
                                                    </span>
                                                </td>
                                                <td><strong>₹<?php echo number_format((float)$t['amount'], 2); ?></strong></td>
                                                <td>₹<?php echo number_format((float)$t['balance_after'], 2); ?></td>
                                                <td><code><?php echo htmlspecialchars($t['reference_number']); ?></code></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>

            <!-- ========================================================= -->
            <!-- SECTION 2: ACCOUNT MANAGEMENT (PAGE 3)                    -->
            <!-- ========================================================= -->
            <div id="section-accounts" class="section-panel">
                <div class="card">
                    <div class="card-header">
                        <span class="card-title">💳 All Registered Bank Accounts</span>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="data-table" id="accountsTable">
                                <thead>
                                    <tr>
                                        <th>Account Number</th>
                                        <th>Type</th>
                                        <th>Current Balance</th>
                                        <th>Status</th>
                                        <th>Opening Date</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($accounts as $a): ?>
                                        <tr>
                                            <td><strong><?php echo htmlspecialchars($a['account_number']); ?></strong></td>
                                            <td><?php echo htmlspecialchars($a['account_type']); ?></td>
                                            <td><strong>₹<?php echo number_format((float)$a['balance'], 2); ?></strong></td>
                                            <td><span class="badge badge-success"><?php echo htmlspecialchars($a['account_status']); ?></span></td>
                                            <td><?php echo date('d-M-Y H:i', strtotime($a['opening_date'])); ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <!-- Create Additional Account Form -->
                <div class="card">
                    <div class="card-header">
                        <span class="card-title">➕ Open a New Bank Account</span>
                    </div>
                    <div class="card-body">
                        <form id="createAccountForm" onsubmit="handleCreateAccount(event)">
                            <div class="form-row">
                                <div class="form-group">
                                    <label class="form-label" for="newAccountType">Account Type</label>
                                    <select class="form-control" id="newAccountType" required>
                                        <option value="Savings">Savings Account</option>
                                        <option value="Current">Current Account</option>
                                        <option value="Fixed Deposit">Fixed Deposit</option>
                                    </select>
                                </div>
                            </div>
                            <button type="submit" class="btn-action">Open Account Now</button>
                        </form>
                    </div>
                </div>
            </div>

            <!-- ========================================================= -->
            <!-- SECTION 3: DEPOSIT MONEY (PAGE 4)                         -->
            <!-- ========================================================= -->
            <div id="section-deposit" class="section-panel">
                <div class="card" style="max-width: 600px; margin: 0 auto;">
                    <div class="card-header">
                        <span class="card-title">📥 Deposit Money into Account</span>
                    </div>
                    <div class="card-body">
                        <form id="depositForm" onsubmit="handleDeposit(event)">
                            <div class="form-group">
                                <label class="form-label" for="depositAccount">Target Bank Account</label>
                                <select class="form-control" id="depositAccount" required>
                                    <?php foreach ($accounts as $a): ?>
                                        <option value="<?php echo $a['account_id']; ?>">
                                            <?php echo htmlspecialchars($a['account_number']); ?> (<?php echo $a['account_type']; ?>) — Available: ₹<?php echo number_format((float)$a['balance'], 2); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="form-group">
                                <label class="form-label" for="depositAmount">Deposit Amount (₹)</label>
                                <input type="number" step="0.01" min="1" class="form-control" id="depositAmount" placeholder="5000.00" required>
                            </div>
                            <div class="form-group">
                                <label class="form-label" for="depositDesc">Transaction Description / Remarks</label>
                                <input type="text" class="form-control" id="depositDesc" placeholder="Salary, cash deposit, etc.">
                            </div>
                            <button type="submit" class="btn-action success" style="width: 100%;">Confirm & Deposit Funds</button>
                        </form>
                    </div>
                </div>
            </div>

            <!-- ========================================================= -->
            <!-- SECTION 4: WITHDRAW MONEY (PAGE 5)                        -->
            <!-- ========================================================= -->
            <div id="section-withdraw" class="section-panel">
                <div class="card" style="max-width: 600px; margin: 0 auto;">
                    <div class="card-header">
                        <span class="card-title">📤 Withdraw Money from Account</span>
                    </div>
                    <div class="card-body">
                        <form id="withdrawForm" onsubmit="handleWithdraw(event)">
                            <div class="form-group">
                                <label class="form-label" for="withdrawAccount">Source Bank Account</label>
                                <select class="form-control" id="withdrawAccount" required>
                                    <?php foreach ($accounts as $a): ?>
                                        <option value="<?php echo $a['account_id']; ?>">
                                            <?php echo htmlspecialchars($a['account_number']); ?> (<?php echo $a['account_type']; ?>) — Available: ₹<?php echo number_format((float)$a['balance'], 2); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="form-group">
                                <label class="form-label" for="withdrawAmount">Withdrawal Amount (₹)</label>
                                <input type="number" step="0.01" min="1" class="form-control" id="withdrawAmount" placeholder="2000.00" required>
                            </div>
                            <div class="form-group">
                                <label class="form-label" for="withdrawDesc">Description</label>
                                <input type="text" class="form-control" id="withdrawDesc" placeholder="ATM cash withdrawal">
                            </div>
                            <button type="submit" class="btn-action danger" style="width: 100%;">Confirm & Withdraw Funds</button>
                        </form>
                    </div>
                </div>
            </div>

            <!-- ========================================================= -->
            <!-- SECTION 5: FUND TRANSFER (PAGE 6 - CORE FEATURE)          -->
            <!-- ========================================================= -->
            <div id="section-transfer" class="section-panel">
                <div class="card" style="max-width: 650px; margin: 0 auto;">
                    <div class="card-header">
                        <span class="card-title">🔄 Inter-Account Fund Transfer (Atomic ACID Transaction)</span>
                    </div>
                    <div class="card-body">
                        <form id="transferForm" onsubmit="handleTransfer(event)">
                            <div class="form-group">
                                <label class="form-label" for="transferSenderAccount">Sender Account</label>
                                <select class="form-control" id="transferSenderAccount" required>
                                    <?php foreach ($accounts as $a): ?>
                                        <option value="<?php echo $a['account_id']; ?>">
                                            <?php echo htmlspecialchars($a['account_number']); ?> (<?php echo $a['account_type']; ?>) — Balance: ₹<?php echo number_format((float)$a['balance'], 2); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="form-group">
                                <label class="form-label" for="transferReceiverAccNum">Receiver Account Number</label>
                                <div style="display: flex; gap: 8px;">
                                    <input type="text" class="form-control" id="transferReceiverAccNum" placeholder="ACC1000000003" required onblur="lookupRecipient(this.value)">
                                    <button type="button" class="btn-action" style="white-space: nowrap;" onclick="lookupRecipient(document.getElementById('transferReceiverAccNum').value)">Verify</button>
                                </div>
                                <div id="recipientFeedback" style="font-size: 12px; margin-top: 6px; font-weight: 500;"></div>
                            </div>

                            <div class="form-group">
                                <label class="form-label" for="transferAmount">Transfer Amount (₹)</label>
                                <input type="number" step="0.01" min="1" class="form-control" id="transferAmount" placeholder="1000.00" required>
                            </div>

                            <div class="form-group">
                                <label class="form-label" for="transferDesc">Payment Purpose / Remarks</label>
                                <input type="text" class="form-control" id="transferDesc" placeholder="Invoice clearance, personal transfer, etc.">
                            </div>

                            <div style="background: #f8fafc; padding: 14px; border-radius: 8px; margin-bottom: 16px; font-size: 12px; color: #64748b; border: 1px dashed #cbd5e1;">
                                🔒 <strong>ACID Guarantee:</strong> Transfer is executed as a single atomic database transaction with row-level locks. If either debit or credit fails, the entire transaction is rolled back immediately.
                            </div>

                            <button type="submit" class="btn-action" style="width: 100%; background: #0369a1;">Authorize & Send Funds</button>
                        </form>
                    </div>
                </div>
            </div>

            <!-- ========================================================= -->
            <!-- SECTION 6: TRANSACTION HISTORY (PAGE 7)                   -->
            <!-- ========================================================= -->
            <div id="section-history" class="section-panel">
                <div class="card">
                    <div class="card-header">
                        <span class="card-title">📜 Filter & Search Transaction History</span>
                    </div>
                    <div class="card-body">
                        <!-- Filters -->
                        <div class="form-row">
                            <div class="form-group">
                                <label class="form-label">Filter by Type</label>
                                <select class="form-control" id="histFilterType" onchange="fetchTransactions()">
                                    <option value="">All Transaction Types</option>
                                    <option value="Deposit">Deposit</option>
                                    <option value="Withdrawal">Withdrawal</option>
                                    <option value="Transfer_Debit">Transfer (Debit)</option>
                                    <option value="Transfer_Credit">Transfer (Credit)</option>
                                </select>
                            </div>
                            <div class="form-group">
                                <label class="form-label">Search Keyword / Ref #</label>
                                <input type="text" class="form-control" id="histFilterSearch" placeholder="Search reference or description..." oninput="debounceFetchTransactions()">
                            </div>
                            <div class="form-group">
                                <label class="form-label">From Date</label>
                                <input type="date" class="form-control" id="histDateFrom" onchange="fetchTransactions()">
                            </div>
                            <div class="form-group">
                                <label class="form-label">To Date</label>
                                <input type="date" class="form-control" id="histDateTo" onchange="fetchTransactions()">
                            </div>
                        </div>

                        <!-- Results Table -->
                        <div class="table-responsive">
                            <table class="data-table" id="historyTable">
                                <thead>
                                    <tr>
                                        <th>Date & Time</th>
                                        <th>Account #</th>
                                        <th>Type</th>
                                        <th>Amount</th>
                                        <th>Balance After</th>
                                        <th>Reference #</th>
                                        <th>Description</th>
                                        <th>Status</th>
                                    </tr>
                                </thead>
                                <tbody id="historyTableBody">
                                    <?php foreach ($recent_transactions as $t): ?>
                                        <tr>
                                            <td><?php echo date('d-M-Y H:i', strtotime($t['transaction_date'])); ?></td>
                                            <td><?php echo htmlspecialchars($t['account_number']); ?></td>
                                            <td>
                                                <span class="badge <?php echo in_array($t['transaction_type'], ['Deposit','Transfer_Credit']) ? 'badge-success' : 'badge-danger'; ?>">
                                                    <?php echo htmlspecialchars($t['transaction_type']); ?>
                                                </span>
                                            </td>
                                            <td><strong>₹<?php echo number_format((float)$t['amount'], 2); ?></strong></td>
                                            <td>₹<?php echo number_format((float)$t['balance_after'], 2); ?></td>
                                            <td><code><?php echo htmlspecialchars($t['reference_number']); ?></code></td>
                                            <td><?php echo htmlspecialchars($t['description'] ?? '—'); ?></td>
                                            <td><span class="badge badge-success"><?php echo htmlspecialchars($t['status']); ?></span></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>

            <!-- ========================================================= -->
            <!-- SECTION 7: BENEFICIARY MANAGEMENT (PAGE 8)                -->
            <!-- ========================================================= -->
            <div id="section-beneficiaries" class="section-panel">
                <div class="card">
                    <div class="card-header">
                        <span class="card-title">👥 Saved Payees & Beneficiaries</span>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="data-table" id="beneficiaryTable">
                                <thead>
                                    <tr>
                                        <th>Payee Name</th>
                                        <th>Account Number</th>
                                        <th>Added Date</th>
                                        <th>Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (empty($beneficiaries)): ?>
                                        <tr><td colspan="4" style="text-align:center;">No saved beneficiaries yet.</td></tr>
                                    <?php else: ?>
                                        <?php foreach ($beneficiaries as $b): ?>
                                            <tr id="bene-row-<?php echo $b['beneficiary_id']; ?>">
                                                <td><strong><?php echo htmlspecialchars($b['beneficiary_name']); ?></strong></td>
                                                <td><code><?php echo htmlspecialchars($b['beneficiary_account_number']); ?></code></td>
                                                <td><?php echo date('d-M-Y', strtotime($b['added_date'])); ?></td>
                                                <td>
                                                    <button class="btn-action danger" style="padding: 4px 10px; font-size: 11px;" onclick="deleteBeneficiary(<?php echo $b['beneficiary_id']; ?>)">Remove</button>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <!-- Add Beneficiary Form -->
                <div class="card" style="max-width: 600px;">
                    <div class="card-header">
                        <span class="card-title">➕ Add New Beneficiary</span>
                    </div>
                    <div class="card-body">
                        <form id="addBeneficiaryForm" onsubmit="handleAddBeneficiary(event)">
                            <div class="form-group">
                                <label class="form-label" for="beneName">Beneficiary Full Name</label>
                                <input type="text" class="form-control" id="beneName" placeholder="Priya Patel" required>
                            </div>
                            <div class="form-group">
                                <label class="form-label" for="beneAccNum">Beneficiary Account Number</label>
                                <input type="text" class="form-control" id="beneAccNum" placeholder="ACC1000000003" required>
                            </div>
                            <button type="submit" class="btn-action">Save Beneficiary</button>
                        </form>
                    </div>
                </div>
            </div>
            <?php endif; ?>

            <!-- ========================================================= -->
            <!-- SECTION 8: ADMIN DASHBOARD (PAGE 9)                       -->
            <!-- ========================================================= -->
            <?php if ($role === 'admin'): ?>
            <div id="section-admin_overview" class="section-panel active">
                <div class="stats-grid">
                    <div class="stat-card gold">
                        <div class="stat-label">Total Bank Reserves</div>
                        <div class="stat-value">₹<?php echo number_format((float)($kpis['total_bank_reserves'] ?? 0), 2); ?></div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-label">Registered Customers</div>
                        <div class="stat-value"><?php echo $kpis['total_registered_customers'] ?? 0; ?></div>
                    </div>
                    <div class="stat-card green">
                        <div class="stat-label">Total Open Accounts</div>
                        <div class="stat-value"><?php echo $kpis['total_open_accounts'] ?? 0; ?></div>
                    </div>
                    <div class="stat-card red">
                        <div class="stat-label">Gross Txn Volume</div>
                        <div class="stat-value">₹<?php echo number_format((float)($kpis['gross_transaction_volume'] ?? 0), 2); ?></div>
                    </div>
                </div>

                <div class="card">
                    <div class="card-header">
                        <span class="card-title">🛡️ System Administration Quick Access</span>
                    </div>
                    <div class="card-body" style="display: flex; gap: 12px; flex-wrap: wrap;">
                        <button class="btn-action" onclick="showSection('admin_customers')">👥 Manage Customers</button>
                        <button class="btn-action" onclick="showSection('admin_accounts')">💳 Monitor Accounts</button>
                        <button class="btn-action" onclick="showSection('admin_transactions')">📑 View Global Transactions</button>
                        <button class="btn-action" onclick="showSection('admin_logs')">🔍 Inspect Audit Logs</button>
                    </div>
                </div>
            </div>

            <!-- ADMIN: CUSTOMERS VIEW -->
            <div id="section-admin_customers" class="section-panel">
                <div class="card">
                    <div class="card-header">
                        <span class="card-title">👥 All Registered Bank Customers</span>
                    </div>
                    <div class="card-body" style="padding: 0;">
                        <div class="table-responsive">
                            <table class="data-table">
                                <thead>
                                    <tr>
                                        <th>ID</th>
                                        <th>Full Name</th>
                                        <th>Email</th>
                                        <th>Phone</th>
                                        <th>Address</th>
                                        <th>Registered Date</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($admin_customers as $c): ?>
                                        <tr>
                                            <td><?php echo $c['customer_id']; ?></td>
                                            <td><strong><?php echo htmlspecialchars($c['customer_name']); ?></strong></td>
                                            <td><?php echo htmlspecialchars($c['email']); ?></td>
                                            <td><?php echo htmlspecialchars($c['phone']); ?></td>
                                            <td><?php echo htmlspecialchars($c['address']); ?></td>
                                            <td><?php echo date('d-M-Y', strtotime($c['registration_date'])); ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>

            <!-- ADMIN: ACCOUNTS VIEW -->
            <div id="section-admin_accounts" class="section-panel">
                <div class="card">
                    <div class="card-header">
                        <span class="card-title">💳 All Bank Accounts (Lifecycle Management)</span>
                    </div>
                    <div class="card-body" style="padding: 0;">
                        <div class="table-responsive">
                            <table class="data-table">
                                <thead>
                                    <tr>
                                        <th>Account #</th>
                                        <th>Customer</th>
                                        <th>Type</th>
                                        <th>Balance</th>
                                        <th>Status</th>
                                        <th>Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($admin_accounts as $a): ?>
                                        <tr>
                                            <td><strong><?php echo htmlspecialchars($a['account_number']); ?></strong></td>
                                            <td><?php echo htmlspecialchars($a['customer_name']); ?></td>
                                            <td><?php echo htmlspecialchars($a['account_type']); ?></td>
                                            <td><strong>₹<?php echo number_format((float)$a['balance'], 2); ?></strong></td>
                                            <td>
                                                <span class="badge <?php echo $a['account_status'] === 'Active' ? 'badge-success' : 'badge-warning'; ?>">
                                                    <?php echo htmlspecialchars($a['account_status']); ?>
                                                </span>
                                            </td>
                                            <td>
                                                <select onchange="changeAccountStatus(<?php echo $a['account_id']; ?>, this.value)" style="padding: 4px; border-radius: 4px; font-size: 12px;">
                                                    <option value="Active" <?php echo $a['account_status'] === 'Active' ? 'selected' : ''; ?>>Active</option>
                                                    <option value="Frozen" <?php echo $a['account_status'] === 'Frozen' ? 'selected' : ''; ?>>Frozen</option>
                                                    <option value="Inactive" <?php echo $a['account_status'] === 'Inactive' ? 'selected' : ''; ?>>Inactive</option>
                                                    <option value="Closed" <?php echo $a['account_status'] === 'Closed' ? 'selected' : ''; ?>>Closed</option>
                                                </select>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>

            <!-- ADMIN: TRANSACTIONS VIEW -->
            <div id="section-admin_transactions" class="section-panel">
                <div class="card">
                    <div class="card-header">
                        <span class="card-title">📑 Institutional Transaction Master Log</span>
                    </div>
                    <div class="card-body" style="padding: 0;">
                        <div class="table-responsive">
                            <table class="data-table">
                                <thead>
                                    <tr>
                                        <th>Date</th>
                                        <th>Account</th>
                                        <th>Type</th>
                                        <th>Amount</th>
                                        <th>Balance After</th>
                                        <th>Reference</th>
                                        <th>Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($admin_transactions as $t): ?>
                                        <tr>
                                            <td><?php echo date('d-M-Y H:i', strtotime($t['transaction_date'])); ?></td>
                                            <td><?php echo htmlspecialchars($t['account_number']); ?></td>
                                            <td><?php echo htmlspecialchars($t['transaction_type']); ?></td>
                                            <td><strong>₹<?php echo number_format((float)$t['amount'], 2); ?></strong></td>
                                            <td>₹<?php echo number_format((float)$t['balance_after'], 2); ?></td>
                                            <td><code><?php echo htmlspecialchars($t['reference_number']); ?></code></td>
                                            <td><span class="badge badge-success"><?php echo htmlspecialchars($t['status']); ?></span></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>

            <!-- ADMIN: AUDIT LOGS VIEW -->
            <div id="section-admin_logs" class="section-panel">
                <div class="card">
                    <div class="card-header">
                        <span class="card-title">🔍 Forensic Audit Logs (Trigger & Procedure Events)</span>
                    </div>
                    <div class="card-body" style="padding: 0;">
                        <div class="table-responsive">
                            <table class="data-table">
                                <thead>
                                    <tr>
                                        <th>Log ID</th>
                                        <th>Operation</th>
                                        <th>Timestamp</th>
                                        <th>Performed By</th>
                                        <th>Remarks</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($admin_logs as $l): ?>
                                        <tr>
                                            <td>#<?php echo $l['log_id']; ?></td>
                                            <td><span class="badge badge-info"><?php echo htmlspecialchars($l['operation_type']); ?></span></td>
                                            <td><?php echo date('d-M-Y H:i:s', strtotime($l['operation_date'])); ?></td>
                                            <td><code><?php echo htmlspecialchars($l['performed_by']); ?></code></td>
                                            <td><?php echo htmlspecialchars($l['remarks']); ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
            <?php endif; ?>

        </main>
    </div>

    <!-- Notification Toast Container -->
    <div class="toast-container" id="toastContainer"></div>

    <!-- ── INTERACTIVE JAVASCRIPT LOGIC ─────────────────── -->
    <script>
        // SPA Section Switcher
        function showSection(sectionId) {
            document.querySelectorAll('.section-panel').forEach(p => p.classList.remove('active'));
            const target = document.getElementById('section-' + sectionId);
            if (target) {
                target.classList.add('active');
            }

            document.querySelectorAll('.sidebar-nav .nav-link').forEach(link => {
                link.classList.remove('active');
            });
            event?.currentTarget?.classList?.add('active');

            const titleMap = {
                'dashboard': 'Customer Banking Dashboard',
                'accounts': 'Account Management & Openings',
                'deposit': 'Deposit Cash or Cheque',
                'withdraw': 'Withdraw Funds',
                'transfer': 'Inter-Account Fund Transfer',
                'history': 'Searchable Transaction Statements',
                'beneficiaries': 'Saved Payees & Beneficiaries',
                'admin_overview': 'Executive Institutional Dashboard',
                'admin_customers': 'Registered Customers Directory',
                'admin_accounts': 'All Bank Accounts Audit',
                'admin_transactions': 'Master Transaction Audit',
                'admin_logs': 'Trigger Forensic Audit Trail'
            };
            const titleEl = document.getElementById('pageTitle');
            if (titleEl && titleMap[sectionId]) {
                titleEl.textContent = titleMap[sectionId];
            }
        }

        // Toast Notifications
        function showToast(message, type = 'success') {
            const container = document.getElementById('toastContainer');
            const toast = document.createElement('div');
            toast.className = `toast ${type}`;
            toast.innerHTML = `<span>${type === 'success' ? '✅' : '⚠️'}</span><span>${message}</span>`;
            container.appendChild(toast);
            setTimeout(() => toast.remove(), 4000);
        }

        // Recipient Account Lookup (Fund Transfer)
        async function lookupRecipient(accNum) {
            const feedback = document.getElementById('recipientFeedback');
            if (!accNum || accNum.trim().length < 5) {
                feedback.textContent = '';
                return;
            }
            try {
                const res = await fetch(`backend/account.php?action=lookup&account_number=${encodeURIComponent(accNum.trim())}`);
                const data = await res.json();
                if (data.success) {
                    feedback.style.color = '#10b981';
                    feedback.textContent = `Verified: ${data.customer_name} (${data.account_type} - ${data.account_status})`;
                } else {
                    feedback.style.color = '#ef4444';
                    feedback.textContent = `Invalid: ${data.message}`;
                }
            } catch (e) {
                feedback.textContent = '';
            }
        }

        // Handle Deposit
        async function handleDeposit(e) {
            e.preventDefault();
            const account_id = document.getElementById('depositAccount').value;
            const amount = document.getElementById('depositAmount').value;
            const description = document.getElementById('depositDesc').value;

            try {
                const res = await fetch('backend/deposit.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ account_id, amount, description })
                });
                const data = await res.json();
                if (data.success) {
                    showToast(`Deposit Successful! Ref: ${data.reference_number}. New balance: ₹${data.new_balance.toFixed(2)}`, 'success');
                    setTimeout(() => location.reload(), 1500);
                } else {
                    showToast(data.message, 'error');
                }
            } catch (err) {
                showToast('Failed to process deposit: ' + err.message, 'error');
            }
        }

        // Handle Withdrawal
        async function handleWithdraw(e) {
            e.preventDefault();
            const account_id = document.getElementById('withdrawAccount').value;
            const amount = document.getElementById('withdrawAmount').value;
            const description = document.getElementById('withdrawDesc').value;

            try {
                const res = await fetch('backend/withdraw.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ account_id, amount, description })
                });
                const data = await res.json();
                if (data.success) {
                    showToast(`Withdrawal Approved! Ref: ${data.reference_number}. New balance: ₹${data.new_balance.toFixed(2)}`, 'success');
                    setTimeout(() => location.reload(), 1500);
                } else {
                    showToast(data.message, 'error');
                }
            } catch (err) {
                showToast('Failed to process withdrawal: ' + err.message, 'error');
            }
        }

        // Handle Fund Transfer (Atomic ACID)
        async function handleTransfer(e) {
            e.preventDefault();
            const from_account_id = document.getElementById('transferSenderAccount').value;
            const to_account_number = document.getElementById('transferReceiverAccNum').value.trim();
            const amount = document.getElementById('transferAmount').value;
            const description = document.getElementById('transferDesc').value;

            try {
                const res = await fetch('backend/transfer.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ from_account_id, to_account_number, amount, description })
                });
                const data = await res.json();
                if (data.success) {
                    showToast(`Transfer Completed! Sent ₹${data.amount_transferred.toFixed(2)} to ${data.recipient_name}. Ref: ${data.reference_number}`, 'success');
                    setTimeout(() => location.reload(), 1800);
                } else {
                    showToast(data.message, 'error');
                }
            } catch (err) {
                showToast('Transfer failed: ' + err.message, 'error');
            }
        }

        // Handle Open New Account
        async function handleCreateAccount(e) {
            e.preventDefault();
            const account_type = document.getElementById('newAccountType').value;
            try {
                const res = await fetch('backend/account.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ action: 'create', account_type })
                });
                const data = await res.json();
                if (data.success) {
                    showToast(`Account Created! Your account number is ${data.account_number}`, 'success');
                    setTimeout(() => location.reload(), 1500);
                } else {
                    showToast(data.message, 'error');
                }
            } catch (err) {
                showToast('Account creation failed: ' + err.message, 'error');
            }
        }

        // Handle Add Beneficiary
        async function handleAddBeneficiary(e) {
            e.preventDefault();
            const name = document.getElementById('beneName').value.trim();
            const account_number = document.getElementById('beneAccNum').value.trim();

            try {
                const res = await fetch('backend/beneficiaries.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ beneficiary_name: name, beneficiary_account_number: account_number })
                });
                const data = await res.json();
                if (data.success) {
                    showToast('Beneficiary saved successfully!', 'success');
                    setTimeout(() => location.reload(), 1200);
                } else {
                    showToast(data.message, 'error');
                }
            } catch (err) {
                showToast('Failed to add beneficiary: ' + err.message, 'error');
            }
        }

        // Delete Beneficiary
        async function deleteBeneficiary(id) {
            if (!confirm('Are you sure you want to remove this saved beneficiary?')) return;
            try {
                const res = await fetch(`backend/beneficiaries.php?action=delete&id=${id}`, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ action: 'delete', beneficiary_id: id })
                });
                const data = await res.json();
                if (data.success) {
                    showToast('Beneficiary removed.', 'success');
                    document.getElementById('bene-row-' + id)?.remove();
                } else {
                    showToast(data.message, 'error');
                }
            } catch (err) {
                showToast('Could not delete beneficiary.', 'error');
            }
        }

        // Fetch & Filter Transactions Dynamically
        let debounceTimer;
        function debounceFetchTransactions() {
            clearTimeout(debounceTimer);
            debounceTimer = setTimeout(fetchTransactions, 350);
        }

        async function fetchTransactions() {
            const type = document.getElementById('histFilterType').value;
            const search = document.getElementById('histFilterSearch').value;
            const dateFrom = document.getElementById('histDateFrom').value;
            const dateTo = document.getElementById('histDateTo').value;

            const params = new URLSearchParams();
            if (type) params.append('type', type);
            if (search) params.append('search', search);
            if (dateFrom) params.append('dateFrom', dateFrom);
            if (dateTo) params.append('dateTo', dateTo);

            try {
                const res = await fetch(`backend/transactions.php?${params.toString()}`);
                const data = await res.json();
                if (data.success) {
                    renderTransactionsTable(data.transactions);
                }
            } catch (e) {
                console.error('Failed to filter transactions:', e);
            }
        }

        function renderTransactionsTable(txns) {
            const tbody = document.getElementById('historyTableBody');
            if (!txns || txns.length === 0) {
                tbody.innerHTML = '<tr><td colspan="8" style="text-align:center;">No matching transactions found.</td></tr>';
                return;
            }
            tbody.innerHTML = txns.map(t => `
                <tr>
                    <td>${t.transaction_date}</td>
                    <td>${t.account_number}</td>
                    <td><span class="badge ${['Deposit','Transfer_Credit'].includes(t.transaction_type) ? 'badge-success' : 'badge-danger'}">${t.transaction_type}</span></td>
                    <td><strong>₹${parseFloat(t.amount).toFixed(2)}</strong></td>
                    <td>₹${parseFloat(t.balance_after).toFixed(2)}</td>
                    <td><code>${t.reference_number}</code></td>
                    <td>${t.description || '—'}</td>
                    <td><span class="badge badge-success">${t.status}</span></td>
                </tr>
            `).join('');
        }

        // Admin: Change Account Status
        async function changeAccountStatus(accountId, newStatus) {
            try {
                const res = await fetch('backend/admin.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ action: 'update_status', account_id: accountId, status: newStatus })
                });
                const data = await res.json();
                if (data.success) {
                    showToast(data.message, 'success');
                } else {
                    showToast(data.message, 'error');
                }
            } catch (e) {
                showToast('Failed to update status: ' + e.message, 'error');
            }
        }
    </script>
</body>
</html>
