<?php
/**
 * beneficiaries.php
 * Beneficiary Management API — handles viewing, adding, and removing
 * saved payees for quick fund transfers.
 */

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/auth.php';

require_login();

$pdo = get_db();
$customer_id = (int)($_SESSION['customer_id'] ?? 0);
$method = $_SERVER['REQUEST_METHOD'];

// Handle DELETE method or POST with action=delete
$is_delete = ($method === 'DELETE') || (isset($_POST['action']) && $_POST['action'] === 'delete');

// ── GET: View saved beneficiaries ─────────────────────────────────────────
if ($method === 'GET' && !$is_delete) {
    $stmt = $pdo->prepare(
        "SELECT 
            b.beneficiary_id,
            b.customer_id,
            b.beneficiary_name,
            b.beneficiary_account_number,
            b.added_date,
            a.account_type,
            a.account_status,
            c.customer_name AS registered_owner_name
         FROM Beneficiaries b
         LEFT JOIN Accounts a ON b.beneficiary_account_number = a.account_number
         LEFT JOIN Customers c ON a.customer_id = c.customer_id
         WHERE b.customer_id = :cid
         ORDER BY b.beneficiary_name ASC"
    );
    $stmt->execute([':cid' => $customer_id]);
    $beneficiaries = $stmt->fetchAll();

    json_response([
        'success'       => true,
        'beneficiaries' => $beneficiaries,
        'count'         => count($beneficiaries),
    ]);
}

// ── DELETE: Remove saved beneficiary ──────────────────────────────────────
if ($is_delete) {
    // Determine beneficiary_id
    $bene_id = (int)($_GET['id'] ?? ($_POST['beneficiary_id'] ?? 0));

    // Also handle URL path e.g. /beneficiaries/5
    if ($bene_id <= 0 && !empty($_SERVER['REQUEST_URI'])) {
        if (preg_match('/beneficiaries(?:\\.php)?\/(\d+)/', $_SERVER['REQUEST_URI'], $m)) {
            $bene_id = (int)$m[1];
        }
    }

    if ($bene_id <= 0) {
        json_response(['success' => false, 'message' => 'Valid Beneficiary ID is required.'], 400);
    }

    // Ownership check
    $del = $pdo->prepare("DELETE FROM Beneficiaries WHERE beneficiary_id = :id AND customer_id = :cid");
    $del->execute([':id' => $bene_id, ':cid' => $customer_id]);

    if ($del->rowCount() > 0) {
        json_response(['success' => true, 'message' => 'Beneficiary deleted successfully.']);
    } else {
        json_response(['success' => false, 'message' => 'Beneficiary not found or unauthorized.'], 404);
    }
}

// ── POST: Add a new beneficiary ───────────────────────────────────────────
if ($method === 'POST') {
    $name    = trim($_POST['beneficiary_name'] ?? ($_POST['name'] ?? ''));
    $acc_num = trim($_POST['beneficiary_account_number'] ?? ($_POST['account_number'] ?? ''));

    if (empty($name) || empty($acc_num)) {
        json_response(['success' => false, 'message' => 'Beneficiary name and account number are required.'], 400);
    }

    // Call stored procedure sp_add_beneficiary
    try {
        $sp = $pdo->prepare("CALL sp_add_beneficiary(:cid, :name, :acc_num, @msg)");
        $sp->execute([
            ':cid'     => $customer_id,
            ':name'    => $name,
            ':acc_num' => $acc_num,
        ]);
        $sp->closeCursor();

        $res = $pdo->query("SELECT @msg AS message")->fetch();
        $msg = $res['message'] ?? '';

        if (stripos($msg, 'success') !== false) {
            json_response([
                'success' => true,
                'message' => $msg,
            ]);
        } else {
            json_response([
                'success' => false,
                'message' => $msg,
            ], 400);
        }
    } catch (PDOException $e) {
        json_response(['success' => false, 'message' => 'Database error: ' . $e->getMessage()], 500);
    }
}
