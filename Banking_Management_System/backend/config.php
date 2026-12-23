<?php
/**
 * config.php
 * Database configuration and core bootstrap for SecureBank
 */

// ── Application Constants ──────────────────────────────────────────────────
define('BASE_URL', '/Banking_Management_System');

define('DB_HOST', '127.0.0.1');
define('DB_NAME', 'Banking_Management_System');
define('DB_USER', 'root');
define('DB_PASS', '25BAI71008@cu');
define('DB_PORT', 3306);

// ── Session Bootstrap ──────────────────────────────────────────────────────
if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'secure'   => false,   // set true in production (HTTPS)
        'httponly' => true,
        'samesite' => 'Strict',
    ]);
    session_start();
}

// ── PDO Instance (singleton) ───────────────────────────────────────────────
function get_db(): PDO
{
    static $pdo = null;

    if ($pdo !== null) {
        return $pdo;
    }

    $dsn = sprintf(
        'mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4',
        DB_HOST,
        DB_PORT,
        DB_NAME
    );

    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,   // use native prepared statements
        PDO::ATTR_PERSISTENT         => false,
        PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci",
    ];

    try {
        $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
    } catch (PDOException $e) {
        // Never expose raw exception in production
        http_response_code(500);
        header('Content-Type: application/json');
        echo json_encode([
            'success' => false,
            'message' => 'Database connection failed. Please try again later.',
        ]);
        exit;
    }

    return $pdo;
}

// ── CSRF Token Helpers ─────────────────────────────────────────────────────
function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verify_csrf(string $token): bool
{
    return isset($_SESSION['csrf_token'])
        && hash_equals($_SESSION['csrf_token'], $token);
}

// ── Auto-parse JSON Request Body ───────────────────────────────────────────
$raw_input = file_get_contents('php://input');
if (!empty($raw_input)) {
    $parsed_json = json_decode($raw_input, true);
    if (is_array($parsed_json)) {
        $_POST = array_merge($_POST, $parsed_json);
        $_REQUEST = array_merge($_REQUEST, $parsed_json);
    }
}

// ── JSON response helper ───────────────────────────────────────────────────
function json_response(array $data, int $http_code = 200): void
{
    http_response_code($http_code);
    header('Content-Type: application/json');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}
