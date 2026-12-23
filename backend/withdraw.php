<?php
/**
 * withdraw.php
 * Withdraw Money API — handles cash withdrawals from customer bank accounts.
 * Executes atomically via the `sp_withdraw` stored procedure with row locking.
 */

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/auth.php';

require_login();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response(['success' => false, 'message' => 'Method not allowed.'], 405);
}

$pdo = get_db();
$customer_id = (int)($_SESSION['customer_id'] ?? 0);

$account_id     = (int)($_POST['account_id'] ?? 0);
$account_number = trim($_POST['account_number'] ?? '');
$amount         = (float)($_POST['amount'] ?? 0.0);
$description    = trim($_POST['description'] ?? 'ATM / Counter Cash Withdrawal');

if ($amount <= 0) {
    json_response(['success' => false, 'message' => 'Withdrawal amount must be strictly greater than zero.'], 400);
}

// Resolve account_id if account_number was passed
if ($account_id <= 0 && !empty($account_number)) {
    $stmt = $pdo->prepare("SELECT account_id FROM Accounts WHERE account_number = :acc_num AND customer_id = :cid");
    $stmt->execute([':acc_num' => $account_number, ':cid' => $customer_id]);
    $account_id = (int)$stmt->fetchColumn();
}

// Ownership and balance check
$chk = $pdo->prepare("SELECT account_id, balance, account_status FROM Accounts WHERE account_id = :id AND customer_id = :cid");
$chk->execute([':id' => $account_id, ':cid' => $customer_id]);
$acc = $chk->fetch();

if (!$acc) {
    json_response(['success' => false, 'message' => 'Invalid account selected or access denied.'], 403);
}

if ($acc['account_status'] !== 'Active') {
    json_response(['success' => false, 'message' => 'Account is ' . $acc['account_status'] . '. Withdrawals are disabled.'], 400);
}

if ((float)$acc['balance'] < $amount) {
    json_response([
        'success'           => false, 
        'message'           => 'Insufficient funds. Available balance is ₹' . number_format((float)$acc['balance'], 2),
        'available_balance' => (float)$acc['balance'],
    ], 400);
}

try {
    // Invoke stored procedure
    $sp = $pdo->prepare("CALL sp_withdraw(:acc_id, :amt, :desc, @ref, @msg)");
    $sp->execute([
        ':acc_id' => $account_id,
        ':amt'    => $amount,
        ':desc'   => $description,
    ]);
    $sp->closeCursor();

    $result = $pdo->query("SELECT @ref AS reference, @msg AS message")->fetch();

    if (empty($result['reference'])) {
        json_response(['success' => false, 'message' => $result['message'] ?? 'Withdrawal could not be completed.'], 400);
    }

    // Fetch updated balance
    $bal_stmt = $pdo->prepare("SELECT balance FROM Accounts WHERE account_id = :id");
    $bal_stmt->execute([':id' => $account_id]);
    $new_balance = (float)$bal_stmt->fetchColumn();

    json_response([
        'success'           => true,
        'message'           => $result['message'],
        'reference_number'  => $result['reference'],
        'new_balance'       => $new_balance,
        'amount_withdrawn'  => $amount,
    ]);
} catch (PDOException $e) {
    json_response(['success' => false, 'message' => 'Database error: ' . $e->getMessage()], 500);
}
