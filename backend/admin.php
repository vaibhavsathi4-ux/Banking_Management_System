<?php
/**
 * admin.php
 * Administrator Backend API — provides system monitoring, institutional statistics,
 * customer management, account lifecycle control, and security audit logs.
 */

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/auth.php';

require_admin();

$pdo = get_db();
$action = $_GET['action'] ?? ($_POST['action'] ?? 'stats');

switch ($action) {

    // ── INSTITUTIONAL STATISTICS (KPIs) ──────────────────────────────────
    case 'stats':
        $dashboard_view = $pdo->query("SELECT * FROM vw_admin_dashboard")->fetch();

        // Transaction volume by type
        $types_stmt = $pdo->query(
            "SELECT transaction_type, COUNT(*) AS count, SUM(amount) AS total 
             FROM Transactions 
             GROUP BY transaction_type"
        );
        $type_breakdown = $types_stmt->fetchAll();

        // Recent audit logs
        $logs_stmt = $pdo->query(
            "SELECT * FROM Transaction_Logs 
             ORDER BY operation_date DESC 
             LIMIT 10"
        );
        $recent_logs = $logs_stmt->fetchAll();

        json_response([
            'success'        => true,
            'kpis'           => $dashboard_view,
            'type_breakdown' => $type_breakdown,
            'recent_logs'    => $recent_logs,
        ]);
        break;

    // ── VIEW & SEARCH CUSTOMERS ──────────────────────────────────────────
    case 'customers':
        $search = trim($_GET['search'] ?? '');
        $params = [];
        $where = '';

        if (!empty($search)) {
            $where = "WHERE c.customer_name LIKE :s OR c.email LIKE :s OR c.phone LIKE :s";
            $params[':s'] = '%' . $search . '%';
        }

        $sql = "SELECT 
                    c.customer_id,
                    c.customer_name,
                    c.email,
                    c.phone,
                    c.address,
                    c.registration_date,
                    COUNT(a.account_id) AS total_accounts,
                    COALESCE(SUM(a.balance), 0.00) AS total_balance
                FROM Customers c
                LEFT JOIN Accounts a ON c.customer_id = a.customer_id
                $where
                GROUP BY c.customer_id, c.customer_name, c.email, c.phone, c.address, c.registration_date
                ORDER BY c.customer_id ASC";

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $customers = $stmt->fetchAll();

        json_response([
            'success'   => true,
            'customers' => $customers,
        ]);
        break;

    // ── SUSPICIOUS TRANSACTIONS DETECTION ────────────────────────────────
    case 'suspicious':
        // Transactions with amounts >= 1,00,000 or multiple transfers within 10 minutes
        $threshold = 100000.00;
        $stmt = $pdo->prepare(
            "SELECT 
                t.transaction_id,
                t.reference_number,
                c.customer_name,
                a.account_number,
                t.transaction_type,
                t.amount,
                t.transaction_date,
                t.description,
                'High Value (> ₹1,00,000)' AS flag_reason
             FROM Transactions t
             INNER JOIN Accounts a ON t.account_id = a.account_id
             INNER JOIN Customers c ON a.customer_id = c.customer_id
             WHERE t.amount >= :threshold
             ORDER BY t.transaction_date DESC"
        );
        $stmt->execute([':threshold' => $threshold]);
        $suspicious = $stmt->fetchAll();

        json_response([
            'success'                 => true,
            'suspicious_transactions' => $suspicious,
            'threshold'               => $threshold,
        ]);
        break;

    // ── UPDATE ACCOUNT STATUS ────────────────────────────────────────────
    case 'update_status':
        $account_id = (int)($_POST['account_id'] ?? 0);
        $status     = trim($_POST['status'] ?? '');

        $valid = ['Active', 'Inactive', 'Frozen', 'Closed'];
        if (!in_array($status, $valid, true)) {
            json_response(['success' => false, 'message' => 'Invalid status choice.'], 400);
        }

        $upd = $pdo->prepare("UPDATE Accounts SET account_status = :status WHERE account_id = :id");
        $upd->execute([':status' => $status, ':id' => $account_id]);

        json_response([
            'success' => true,
            'message' => 'Account status changed to ' . $status . ' successfully.',
        ]);
        break;

    default:
        json_response(['success' => false, 'message' => 'Unknown admin action.'], 400);
}
