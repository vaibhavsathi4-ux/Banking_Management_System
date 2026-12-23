<?php
/**
 * account.php
 * Account Management API — handles listing accounts, creating new accounts,
 * looking up destination accounts for transfers, and status updates.
 */

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/auth.php';

require_login();

$method = $_SERVER['REQUEST_METHOD'];
$pdo = get_db();
$customer_id = (int)($_SESSION['customer_id'] ?? 0);
$role = $_SESSION['role'] ?? 'customer';

// ── GET REQUESTS: List accounts or lookup destination account ─────────────
if ($method === 'GET') {
    $action = $_GET['action'] ?? '';
    $acc_num = $_GET['account_number'] ?? '';

    // Destination account lookup for fund transfer verification
    if ($action === 'lookup' || !empty($acc_num)) {
        if (empty($acc_num)) {
            json_response(['success' => false, 'message' => 'Account number is required.'], 400);
        }

        $stmt = $pdo->prepare(
            "SELECT a.account_number, a.account_type, a.account_status, c.customer_name 
             FROM Accounts a 
             INNER JOIN Customers c ON a.customer_id = c.customer_id 
             WHERE a.account_number = :acc_num 
             LIMIT 1"
        );
        $stmt->execute([':acc_num' => trim($acc_num)]);
        $target = $stmt->fetch();

        if (!$target) {
            json_response(['success' => false, 'message' => 'Account number not found.'], 404);
        }

        if ($target['account_status'] !== 'Active') {
            json_response([
                'success' => false, 
                'message' => 'Account is ' . $target['account_status'] . ' and cannot accept transfers.'
            ], 400);
        }

        json_response([
            'success'        => true,
            'account_number' => $target['account_number'],
            'account_type'   => $target['account_type'],
            'customer_name'  => $target['customer_name'],
            'account_status' => $target['account_status'],
        ]);
    }

    // Admin requesting all accounts
    if (isset($_GET['admin']) && $_GET['admin'] === 'true') {
        require_admin();
        $stmt = $pdo->query(
            "SELECT a.account_id, a.customer_id, c.customer_name, c.email,
                    a.account_number, a.account_type, a.balance, a.account_status, a.opening_date 
             FROM Accounts a 
             INNER JOIN Customers c ON a.customer_id = c.customer_id 
             ORDER BY a.account_id ASC"
        );
        $all_accounts = $stmt->fetchAll();
        json_response(['success' => true, 'accounts' => $all_accounts]);
    }

    // Default: List logged-in customer's accounts
    $stmt = $pdo->prepare(
        "SELECT account_id, account_number, account_type, balance, account_status, opening_date 
         FROM Accounts 
         WHERE customer_id = :cid 
         ORDER BY account_id ASC"
    );
    $stmt->execute([':cid' => $customer_id]);
    $accounts = $stmt->fetchAll();

    json_response(['success' => true, 'accounts' => $accounts]);
}

// ── POST REQUESTS: Create new account or Update status ─────────────────────
if ($method === 'POST') {
    $action = $_POST['action'] ?? 'create';

    // Update account status (Admin only)
    if ($action === 'update_status') {
        require_admin();
        $account_id = (int)($_POST['account_id'] ?? 0);
        $new_status = $_POST['status'] ?? '';

        $allowed_statuses = ['Active', 'Inactive', 'Frozen', 'Closed'];
        if (!in_array($new_status, $allowed_statuses, true)) {
            json_response(['success' => false, 'message' => 'Invalid account status.'], 400);
        }

        $stmt = $pdo->prepare("UPDATE Accounts SET account_status = :status WHERE account_id = :id");
        $stmt->execute([':status' => $new_status, ':id' => $account_id]);

        json_response(['success' => true, 'message' => 'Account status updated to ' . $new_status]);
    }

    // Create a new account for customer
    $account_type = $_POST['account_type'] ?? 'Savings';
    $allowed_types = ['Savings', 'Current', 'Fixed Deposit'];

    if (!in_array($account_type, $allowed_types, true)) {
        json_response(['success' => false, 'message' => 'Invalid account type specified.'], 400);
    }

    try {
        $sp = $pdo->prepare("CALL sp_create_account(:cid, :type, @acc_id, @acc_num, @msg)");
        $sp->execute([
            ':cid'  => $customer_id,
            ':type' => $account_type,
        ]);
        $sp->closeCursor();

        $res = $pdo->query("SELECT @acc_id AS account_id, @acc_num AS account_number, @msg AS message")->fetch();

        if (empty($res['account_id']) || (int)$res['account_id'] === 0) {
            json_response(['success' => false, 'message' => $res['message'] ?? 'Failed to create account.'], 400);
        }

        json_response([
            'success'        => true,
            'message'        => $res['message'],
            'account_id'     => (int)$res['account_id'],
            'account_number' => $res['account_number'],
            'account_type'   => $account_type,
            'balance'        => 0.00,
        ]);
    } catch (PDOException $e) {
        json_response(['success' => false, 'message' => 'Error: ' . $e->getMessage()], 500);
    }
}

// ── PATCH REQUESTS: Status update via REST ────────────────────────────────
if ($method === 'PATCH') {
    require_admin();
    $account_id = (int)($_POST['account_id'] ?? ($_REQUEST['account_id'] ?? 0));
    $new_status = $_POST['status'] ?? ($_REQUEST['status'] ?? '');

    $stmt = $pdo->prepare("UPDATE Accounts SET account_status = :status WHERE account_id = :id");
    $stmt->execute([':status' => $new_status, ':id' => $account_id]);
    json_response(['success' => true, 'message' => 'Status updated successfully.']);
}
