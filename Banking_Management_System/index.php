<?php
/**
 * index.php
 * SecureBank — Login & Registration Portal
 */

require_once __DIR__ . '/backend/config.php';
require_once __DIR__ . '/backend/auth.php';

// Redirect if already logged in
if (!empty($_SESSION['role'])) {
    header('Location: dashboard.php');
    exit;
}

$error_msg   = '';
$success_msg = '';

// Handle standard form POST submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? 'login_customer';

    if ($action === 'login_customer') {
        $email    = trim($_POST['email'] ?? '');
        $password = trim($_POST['password'] ?? '');
        if (login_customer($email, $password)) {
            header('Location: dashboard.php');
            exit;
        } else {
            $error_msg = 'Invalid email or password. Please try again.';
        }
    } elseif ($action === 'login_admin') {
        $username = trim($_POST['username'] ?? '');
        $password = trim($_POST['password'] ?? '');
        if (login_admin($username, $password)) {
            header('Location: dashboard.php?tab=admin');
            exit;
        } else {
            $error_msg = 'Invalid administrator credentials.';
        }
    } elseif ($action === 'register') {
        $name     = trim($_POST['name'] ?? '');
        $email    = trim($_POST['email'] ?? '');
        $phone    = trim($_POST['phone'] ?? '');
        $address  = trim($_POST['address'] ?? '');
        $password = trim($_POST['password'] ?? '');

        $res = register_customer($name, $email, $phone, $address, $password);
        if ($res['success']) {
            $success_msg = $res['message'] . ' You can now log in below.';
        } else {
            $error_msg = $res['message'];
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SecureBank — Login & Registration</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="frontend/css/style.css">
    <style>
        .auth-container {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            background: linear-gradient(135deg, #0a1628 0%, #1e3a5f 100%);
            padding: 24px;
        }
        .auth-card {
            background: #ffffff;
            border-radius: 16px;
            box-shadow: 0 20px 40px rgba(0,0,0,0.25);
            width: 100%;
            max-width: 520px;
            overflow: hidden;
        }
        .auth-header {
            background: #0d2137;
            color: #ffffff;
            padding: 32px 32px 24px 32px;
            text-align: center;
        }
        .bank-badge {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            font-size: 24px;
            font-weight: 700;
            color: #f0a500;
            letter-spacing: -0.5px;
            margin-bottom: 8px;
        }
        .auth-tabs {
            display: flex;
            background: #f4f7fc;
            border-bottom: 1px solid #e2e8f0;
        }
        .auth-tab-btn {
            flex: 1;
            padding: 14px 10px;
            text-align: center;
            background: transparent;
            border: none;
            font-size: 14px;
            font-weight: 600;
            color: #64748b;
            cursor: pointer;
            transition: all 0.2s ease;
            border-bottom: 3px solid transparent;
        }
        .auth-tab-btn.active {
            color: #0d2137;
            background: #ffffff;
            border-bottom: 3px solid #f0a500;
        }
        .auth-body {
            padding: 32px;
        }
        .form-group {
            margin-bottom: 20px;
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
            padding: 12px 14px;
            border: 1px solid #cbd5e1;
            border-radius: 8px;
            font-size: 14px;
            font-family: inherit;
            transition: border-color 0.2s, box-shadow 0.2s;
            box-sizing: border-box;
        }
        .form-control:focus {
            outline: none;
            border-color: #1e3a5f;
            box-shadow: 0 0 0 3px rgba(30,58,95,0.15);
        }
        .btn-submit {
            width: 100%;
            padding: 14px;
            background: #0d2137;
            color: #ffffff;
            border: none;
            border-radius: 8px;
            font-size: 15px;
            font-weight: 600;
            cursor: pointer;
            transition: background 0.2s ease;
        }
        .btn-submit:hover {
            background: #1e3a5f;
        }
        .alert-box {
            padding: 12px 16px;
            border-radius: 8px;
            margin-bottom: 20px;
            font-size: 14px;
        }
        .alert-danger {
            background: #fee2e2;
            color: #991b1b;
            border: 1px solid #fca5a5;
        }
        .alert-success {
            background: #dcfce7;
            color: #166534;
            border: 1px solid #86efac;
        }
        .demo-credentials {
            margin-top: 24px;
            padding: 14px;
            background: #f8fafc;
            border-radius: 8px;
            border: 1px dashed #cbd5e1;
            font-size: 12px;
            color: #475569;
        }
        .demo-credentials strong {
            color: #0f172a;
        }
        .quick-fill-btn {
            background: #e2e8f0;
            border: none;
            padding: 4px 8px;
            border-radius: 4px;
            font-size: 11px;
            cursor: pointer;
            font-weight: 600;
            margin-top: 4px;
        }
        .quick-fill-btn:hover {
            background: #cbd5e1;
        }
    </style>
</head>
<body>
    <div class="auth-container">
        <div class="auth-card">
            <div class="auth-header">
                <div class="bank-badge">
                    <span>🏛️</span>
                    <span>SecureBank</span>
                </div>
                <p style="margin: 0; color: #94a3b8; font-size: 13px;">Enterprise Banking Transaction Management System</p>
            </div>

            <div class="auth-tabs">
                <button class="auth-tab-btn active" id="tabCustomerBtn" onclick="switchTab('customer')">Customer Login</button>
                <button class="auth-tab-btn" id="tabRegisterBtn" onclick="switchTab('register')">New Customer</button>
                <button class="auth-tab-btn" id="tabAdminBtn" onclick="switchTab('admin')">Admin Portal</button>
            </div>

            <div class="auth-body">
                <?php if (!empty($error_msg)): ?>
                    <div class="alert-box alert-danger">⚠️ <?php echo htmlspecialchars($error_msg); ?></div>
                <?php endif; ?>

                <?php if (!empty($success_msg)): ?>
                    <div class="alert-box alert-success">✅ <?php echo htmlspecialchars($success_msg); ?></div>
                <?php endif; ?>

                <!-- 1. CUSTOMER LOGIN FORM -->
                <form id="customerLoginForm" method="POST" action="index.php">
                    <input type="hidden" name="action" value="login_customer">
                    <div class="form-group">
                        <label class="form-label" for="loginEmail">Email Address</label>
                        <input type="email" class="form-control" id="loginEmail" name="email" placeholder="name@email.com" required value="rahul.sharma@email.com">
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="loginPassword">Password</label>
                        <input type="password" class="form-control" id="loginPassword" name="password" placeholder="••••••••" required value="Password123">
                    </div>
                    <button type="submit" class="btn-submit">Login to Account</button>

                    <div class="demo-credentials">
                        <strong>Demo Customer Credentials:</strong><br>
                        Email: <code>rahul.sharma@email.com</code> | Password: <code>Password123</code>
                        <div>
                            <button type="button" class="quick-fill-btn" onclick="fillCustomer('rahul.sharma@email.com')">Fill Rahul</button>
                            <button type="button" class="quick-fill-btn" onclick="fillCustomer('priya.patel@email.com')">Fill Priya</button>
                            <button type="button" class="quick-fill-btn" onclick="fillCustomer('amit.kumar@email.com')">Fill Amit</button>
                        </div>
                    </div>
                </form>

                <!-- 2. NEW CUSTOMER REGISTRATION FORM -->
                <form id="registerForm" method="POST" action="index.php" style="display: none;">
                    <input type="hidden" name="action" value="register">
                    <div class="form-group">
                        <label class="form-label" for="regName">Full Legal Name</label>
                        <input type="text" class="form-control" id="regName" name="name" placeholder="John Doe" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="regEmail">Email Address</label>
                        <input type="email" class="form-control" id="regEmail" name="email" placeholder="john@example.com" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="regPhone">Mobile Phone</label>
                        <input type="text" class="form-control" id="regPhone" name="phone" placeholder="+91-9876543210" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="regAddress">Residential Address</label>
                        <textarea class="form-control" id="regAddress" name="address" rows="2" placeholder="Street, City, State" required></textarea>
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="regPassword">Account Password</label>
                        <input type="password" class="form-control" id="regPassword" name="password" placeholder="Minimum 8 characters" minlength="8" required>
                    </div>
                    <button type="submit" class="btn-submit">Open Bank Account</button>
                </form>

                <!-- 3. ADMIN LOGIN FORM -->
                <form id="adminLoginForm" method="POST" action="index.php" style="display: none;">
                    <input type="hidden" name="action" value="login_admin">
                    <div class="form-group">
                        <label class="form-label" for="adminUsername">Administrator Username</label>
                        <input type="text" class="form-control" id="adminUsername" name="username" placeholder="admin" required value="admin">
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="adminPassword">Master Password</label>
                        <input type="password" class="form-control" id="adminPassword" name="password" placeholder="••••••••" required value="Admin@123">
                    </div>
                    <button type="submit" class="btn-submit" style="background: #b45309;">Authenticate as Administrator</button>

                    <div class="demo-credentials">
                        <strong>Demo Administrator Credentials:</strong><br>
                        Username: <code>admin</code> | Password: <code>Admin@123</code>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script>
        function switchTab(tab) {
            const customerForm = document.getElementById('customerLoginForm');
            const registerForm = document.getElementById('registerForm');
            const adminForm    = document.getElementById('adminLoginForm');
            
            const tabCustomer = document.getElementById('tabCustomerBtn');
            const tabRegister = document.getElementById('tabRegisterBtn');
            const tabAdmin    = document.getElementById('tabAdminBtn');

            customerForm.style.display = 'none';
            registerForm.style.display = 'none';
            adminForm.style.display    = 'none';

            tabCustomer.classList.remove('active');
            tabRegister.classList.remove('active');
            tabAdmin.classList.remove('active');

            if (tab === 'customer') {
                customerForm.style.display = 'block';
                tabCustomer.classList.add('active');
            } else if (tab === 'register') {
                registerForm.style.display = 'block';
                tabRegister.classList.add('active');
            } else if (tab === 'admin') {
                adminForm.style.display = 'block';
                tabAdmin.classList.add('active');
            }
        }

        function fillCustomer(email) {
            document.getElementById('loginEmail').value = email;
            document.getElementById('loginPassword').value = 'Password123';
        }

        // Check URL parameters (e.g. ?tab=register)
        const urlParams = new URLSearchParams(window.location.search);
        if (urlParams.get('tab') === 'register') {
            switchTab('register');
        } else if (urlParams.get('tab') === 'admin') {
            switchTab('admin');
        }
    </script>
</body>
</html>
