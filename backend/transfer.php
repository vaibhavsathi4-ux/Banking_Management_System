<?php
/**
 * transfer.php
 * Fund Transfer API — processes inter-account transfers as one atomic ACID transaction.
 * Calls `sp_transfer_funds` stored procedure with row-level locking (SELECT FOR UPDATE).
 */

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/auth.php';

require_login();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response(['success' => false, 'message' => 'Method not allowed.'], 405);
}

$pdo = get_db();
$customer_id = (int)($_SESSION['customer_id'] ?? 0);

// Parameters (accepts from_account_id or from_account_number)
$from_account_id     = (int)($_POST['from_account_id'] ?? 0);
$from_account_number = trim($_POST['from_account_number'] ?? '');
$to_account_number   = trim($_POST['to_account_number'] ?? '');
$amount              = (float)($_POST['amount'] ?? 0.0);
$description         = trim($_POST['description'] ?? 'Online Inter-Account Transfer');

// 1. Validate inputs
if (empty($to_account_number)) {
    json_response(['success' => false, 'message' => 'Receiver account number is required.'], 400);
}

if ($amount <= 0) {
    json_response(['success' => false, 'message' => 'Transfer amount must be strictly greater than zero.'], 400);
}

// 2. Resolve sender account
if ($from_account_id <= 0 && !empty($from_account_number)) {
    $stmt = $pdo->prepare("SELECT account_id FROM Accounts WHERE account_number = :acc_num AND customer_id = :cid");
    $stmt->execute([':acc_num' => $from_account_number, ':cid' => $customer_id]);
    $from_account_id = (int)$stmt->fetchColumn();
}

// 3. Validate sender ownership
$chk_sender = $pdo->prepare("SELECT account_id, account_number, balance, account_status FROM Accounts WHERE account_id = :id AND customer_id = :cid");
$chk_sender->execute([':id' => $from_account_id, ':cid' => $customer_id]);
$sender_acc = $chk_sender->fetch();

if (!$sender_acc) {
    json_response(['success' => false, 'message' => 'Invalid sender account selected or unauthorized access.'], 403);
}

if ($sender_acc['account_status'] !== 'Active') {
    json_response(['success' => false, 'message' => 'Sender account is ' . $sender_acc['account_status'] . '. Transfers are blocked.'], 400);
}

// 4. Validate receiver account
if ($sender_acc['account_number'] === $to_account_number) {
    json_response(['success' => false, 'message' => 'Cannot transfer to the same account. Sender and receiver must differ.'], 400);
}

$chk_receiver = $pdo->prepare(
    "SELECT a.account_id, a.account_status, c.customer_name 
     FROM Accounts a 
     INNER JOIN Customers c ON a.customer_id = c.customer_id 
     WHERE a.account_number = :acc_num"
);
$chk_receiver->execute([':acc_num' => $to_account_number]);
$receiver_acc = $chk_receiver->fetch();

if (!$receiver_acc) {
    json_response(['success' => false, 'message' => 'Receiver account number does not exist.'], 404);
}

if ($receiver_acc['account_status'] !== 'Active') {
    json_response(['success' => false, 'message' => 'Receiver account is currently ' . $receiver_acc['account_status'] . ' and cannot receive funds.'], 400);
}

// 5. Pre-check sender balance
if ((float)$sender_acc['balance'] < $amount) {
    json_response([
        'success'           => false, 
        'message'           => 'Insufficient balance. Available funds: ₹' . number_format((float)$sender_acc['balance'], 2),
        'available_balance' => (float)$sender_acc['balance'],
    ], 400);
}

// 6. Execute atomic fund transfer via stored procedure
try {
    $sp = $pdo->prepare("CALL sp_transfer_funds(:from_id, :to_num, :amt, :desc, @ref, @msg)");
    $sp->execute([
        ':from_id' => $from_account_id,
        ':to_num'  => $to_account_number,
        ':amt'     => $amount,
        ':desc'    => $description,
    ]);
    $sp->closeCursor();

    $result = $pdo->query("SELECT @ref AS reference, @msg AS message")->fetch();

    if (empty($result['reference'])) {
        json_response(['success' => false, 'message' => $result['message'] ?? 'Transfer aborted.'], 400);
    }

    // Retrieve sender's new balance
    $new_bal_stmt = $pdo->prepare("SELECT balance FROM Accounts WHERE account_id = :id");
    $new_bal_stmt->execute([':id' => $from_account_id]);
    $sender_new_balance = (float)$new_bal_stmt->fetchColumn();

    json_response([
        'success'             => true,
        'message'             => $result['message'],
        'reference_number'    => $result['reference'],
        'amount_transferred'  => $amount,
        'from_account_number' => $sender_acc['account_number'],
        'to_account_number'   => $to_account_number,
        'recipient_name'      => $receiver_acc['customer_name'],
        'sender_new_balance'  => $sender_new_balance,
        'timestamp'           => date('Y-m-d H:i:s'),
    ]);
} catch (PDOException $e) {
    json_response(['success' => false, 'message' => 'Transfer transaction error: ' . $e->getMessage()], 500);
}
