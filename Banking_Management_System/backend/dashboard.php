<?php
/**
 * dashboard.php
 * Customer dashboard data provider & profile endpoint.
 */

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/auth.php';

/**
 * Returns customer summary: portfolio total, accounts count, and account list
 */
function get_customer_summary(int $customer_id): array
{
    $pdo = get_db();

    // Fetch customer details
    $c_stmt = $pdo->prepare(
        "SELECT customer_id, customer_name, email, phone, address, registration_date 
         FROM Customers 
         WHERE customer_id = :id"
    );
    $c_stmt->execute([':id' => $customer_id]);
    $customer = $c_stmt->fetch();

    if (!$customer) {
        return ['success' => false, 'message' => 'Customer record not found.'];
    }

    // Fetch accounts
    $a_stmt = $pdo->prepare(
        "SELECT account_id, account_number, account_type, balance, account_status, opening_date 
         FROM Accounts 
         WHERE customer_id = :id 
         ORDER BY account_id ASC"
    );
    $a_stmt->execute([':id' => $customer_id]);
    $accounts = $a_stmt->fetchAll();

    // Calculate totals
    $total_balance = 0.00;
    foreach ($accounts as $acc) {
        $total_balance += (float)$acc['balance'];
    }

    // Fetch recent 5 transactions across all customer accounts
    $t_stmt = $pdo->prepare(
        "SELECT t.transaction_id, t.account_id, a.account_number, t.transaction_type, 
                t.amount, t.balance_after, t.transaction_date, t.description, 
                t.reference_number, t.status 
         FROM Transactions t
         INNER JOIN Accounts a ON t.account_id = a.account_id
         WHERE a.customer_id = :id
         ORDER BY t.transaction_date DESC
         LIMIT 5"
    );
    $t_stmt->execute([':id' => $customer_id]);
    $recent_transactions = $t_stmt->fetchAll();

    return [
        'success'             => true,
        'customer'            => $customer,
        'total_accounts'      => count($accounts),
        'total_balance'       => $total_balance,
        'accounts'            => $accounts,
        'recent_transactions' => $recent_transactions,
    ];
}

// ── HTTP API Dispatcher ───────────────────────────────────────────────────
if (basename(__FILE__) === basename($_SERVER['SCRIPT_FILENAME'])) {
    require_login();
    $customer_id = (int)($_SESSION['customer_id'] ?? 0);

    if ($customer_id <= 0) {
        json_response(['success' => false, 'message' => 'Unauthorized customer session.'], 403);
    }

    $action = $_GET['action'] ?? ($_POST['action'] ?? 'summary');

    switch ($action) {
        case 'profile':
            $pdo = get_db();
            $stmt = $pdo->prepare("SELECT customer_id, customer_name, email, phone, address, registration_date FROM Customers WHERE customer_id = :id");
            $stmt->execute([':id' => $customer_id]);
            $profile = $stmt->fetch();
            json_response(['success' => true, 'profile' => $profile]);
            break;

        case 'summary':
        default:
            $summary = get_customer_summary($customer_id);
            json_response($summary);
            break;
    }
}
