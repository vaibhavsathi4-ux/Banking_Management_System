<?php
/**
 * transactions.php
 * Transaction History API — provides searchable, filterable, sortable,
 * and paginated transaction records for customer and admin dashboards.
 */

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/auth.php';

require_login();

$pdo = get_db();
$customer_id = (int)($_SESSION['customer_id'] ?? 0);
$role = $_SESSION['role'] ?? 'customer';

// Query Parameters
$account_number = trim($_GET['account'] ?? ($_GET['account_number'] ?? ''));
$type           = trim($_GET['type'] ?? '');
$date_from      = trim($_GET['dateFrom'] ?? ($_GET['date_from'] ?? ''));
$date_to        = trim($_GET['dateTo'] ?? ($_GET['date_to'] ?? ''));
$search         = trim($_GET['search'] ?? '');
$sort_col       = trim($_GET['sortCol'] ?? ($_GET['sort'] ?? 'transaction_date'));
$sort_dir       = strtolower($_GET['sortDir'] ?? ($_GET['order'] ?? 'desc')) === 'asc' ? 'ASC' : 'DESC';
$page           = max(1, (int)($_GET['page'] ?? 1));
$limit          = min(100, max(1, (int)($_GET['limit'] ?? 10)));
$offset         = ($page - 1) * $limit;
$is_admin_req   = isset($_GET['admin']) && $_GET['admin'] === 'true';

// Construct dynamic WHERE clause with prepared statement parameters
$conditions = [];
$params = [];

if ($is_admin_req) {
    require_admin();
    // Admin can view across all customer accounts
} else {
    // Normal customer: restrict strictly to accounts owned by this customer
    $conditions[] = "a.customer_id = :customer_id";
    $params[':customer_id'] = $customer_id;
}

if (!empty($account_number)) {
    $conditions[] = "a.account_number = :account_number";
    $params[':account_number'] = $account_number;
}

if (!empty($type)) {
    $conditions[] = "t.transaction_type = :type";
    $params[':type'] = $type;
}

if (!empty($date_from)) {
    $conditions[] = "t.transaction_date >= :date_from";
    $params[':date_from'] = $date_from . ' 00:00:00';
}

if (!empty($date_to)) {
    $conditions[] = "t.transaction_date <= :date_to";
    $params[':date_to'] = $date_to . ' 23:59:59';
}

if (!empty($search)) {
    $conditions[] = "(t.reference_number LIKE :search OR t.description LIKE :search OR a.account_number LIKE :search)";
    $params[':search'] = '%' . $search . '%';
}

$where_clause = !empty($conditions) ? 'WHERE ' . implode(' AND ', $conditions) : '';

// Allowed sort columns to prevent SQL injection in ORDER BY
$allowed_sorts = [
    'transaction_date' => 't.transaction_date',
    'amount'           => 't.amount',
    'transaction_id'   => 't.transaction_id',
    'transaction_type' => 't.transaction_type',
    'account_number'   => 'a.account_number',
    'reference_number' => 't.reference_number',
];
$order_by = $allowed_sorts[$sort_col] ?? 't.transaction_date';

// 1. Get total record count for pagination
$count_sql = "SELECT COUNT(t.transaction_id) 
              FROM Transactions t 
              INNER JOIN Accounts a ON t.account_id = a.account_id 
              $where_clause";
$count_stmt = $pdo->prepare($count_sql);
$count_stmt->execute($params);
$total_records = (int)$count_stmt->fetchColumn();
$total_pages = ceil($total_records / $limit);

// 2. Retrieve page data
$data_sql = "SELECT 
                t.transaction_id,
                t.account_id,
                a.account_number,
                a.account_type,
                t.transaction_type,
                t.amount,
                t.balance_after,
                t.transaction_date,
                t.description,
                t.reference_number,
                t.status
             FROM Transactions t
             INNER JOIN Accounts a ON t.account_id = a.account_id
             $where_clause
             ORDER BY $order_by $sort_dir
             LIMIT :limit OFFSET :offset";

$data_stmt = $pdo->prepare($data_sql);
foreach ($params as $k => $v) {
    $data_stmt->bindValue($k, $v);
}
$data_stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
$data_stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$data_stmt->execute();
$transactions = $data_stmt->fetchAll();

json_response([
    'success'       => true,
    'transactions'  => $transactions,
    'page'          => $page,
    'limit'         => $limit,
    'total_records' => $total_records,
    'total_pages'   => $total_pages,
]);
