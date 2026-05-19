<?php
require_once __DIR__ . '/../includes/auth.php';

// Redirect if already logged in
if (isLoggedIn()) {
    $user = getCurrentUser();
    switch ($user['role']) {
        case 'admin':
            header("Location: /RAKBooks/admin/dashboard.php");
            break;
        case 'supplier':
            header("Location: /RAKBooks/supplier/dashboard.php");
            break;
        default:
            header("Location: index.php");
    }
    exit;
}

$error = '';
$success = '';
$mode = $_GET['mode'] ?? 'login'; // 'login' or 'register'

// Handle login
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['login'])) {
    $username = $_POST['username'] ?? '';
    $password = $_POST['password'] ?? '';

    $result = loginUser($username, $password);

    if ($result['success']) {
        switch ($_SESSION['role']) {
            case 'admin':
                header("Location: /RAKBooks/admin/dashboard.php");
                break;
            case 'supplier':
                header("Location: /RAKBooks/supplier/dashboard.php");
                break;
            default:
                header("Location: index.php");
        }
        exit;
    } else {
        $error = $result['message'];
        $mode = 'login';
    }
}

// Handle registration
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['register'])) {
    $username = $_POST['reg_username'] ?? '';
    $email = $_POST['reg_email'] ?? '';
    $password = $_POST['reg_password'] ?? '';
    $confirmPassword = $_POST['reg_confirm_password'] ?? '';
    $fullName = $_POST['reg_full_name'] ?? '';

    if ($password !== $confirmPassword) {
        $error = "Passwords do not match";
        $mode = 'register';
    } else {
        $result = registerUser($username, $email, $password, $fullName, 'customer');

        if ($result['success']) {
            $success = "Registration successful! Please login.";
            $mode = 'login';
        } else {
            $error = $result['message'];
            $mode = 'register';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $mode === 'login' ? 'Login' : 'Register' ?> - RAKBooks</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }

        .auth-container {
            background: white;
            border-radius: 15px;
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.2);
            overflow: hidden;
            max-width: 450px;
            width: 100%;
        }

        .auth-header {
            background: linear-gradient(135deg, #2c3e50 0%, #34495e 100%);
            color: white;
            padding: 30px;
            text-align: center;
        }

        .auth-header h1 {
            font-size: 2em;
            margin-bottom: 10px;
        }

        .auth-header p {
            opacity: 0.9;
        }

        .auth-tabs {
            display: flex;
            border-bottom: 2px solid #ecf0f1;
        }

        .auth-tab {
            flex: 1;
            padding: 15px;
            text-align: center;
            cursor: pointer;
            background: #f8f9fa;
            border: none;
            font-size: 1.1em;
            font-weight: 600;
            color: #7f8c8d;
            transition: all 0.3s;
        }

        .auth-tab.active {
            background: white;
            color: #2c3e50;
            border-bottom: 3px solid #3498db;
        }

        .auth-tab:hover {
            background: #ecf0f1;
        }

        .auth-body {
            padding: 30px;
        }

        .auth-form {
            display: none;
        }

        .auth-form.active {
            display: block;
            animation: fadeIn 0.3s;
        }

        @keyframes fadeIn {
            from {
                opacity: 0;
                transform: translateY(10px);
            }

            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .form-group {
            margin-bottom: 20px;
        }

        label {
            display: block;
            margin-bottom: 5px;
            font-weight: 600;
            color: #2c3e50;
        }

        input {
            width: 100%;
            padding: 12px;
            border: 2px solid #ecf0f1;
            border-radius: 8px;
            font-size: 1em;
            transition: border-color 0.3s;
        }

        input:focus {
            outline: none;
            border-color: #3498db;
        }

        .btn {
            width: 100%;
            padding: 12px;
            background: linear-gradient(135deg, #3498db 0%, #2980b9 100%);
            color: white;
            border: none;
            border-radius: 8px;
            font-size: 1.1em;
            font-weight: 600;
            cursor: pointer;
            transition: transform 0.2s;
        }

        .btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(52, 152, 219, 0.3);
        }

        .alert {
            padding: 12px;
            border-radius: 8px;
            margin-bottom: 20px;
            font-weight: 500;
        }

        .alert-error {
            background: #fee;
            color: #c33;
            border: 1px solid #fcc;
        }

        .alert-success {
            background: #efe;
            color: #3c3;
            border: 1px solid #cfc;
        }

        .test-accounts {
            margin-top: 20px;
            padding: 15px;
            background: #f8f9fa;
            border-radius: 8px;
            font-size: 0.85em;
            color: #6c757d;
        }

        .test-accounts strong {
            color: #2c3e50;
        }

        .back-home {
            text-align: center;
            margin-top: 20px;
        }

        .back-home a {
            color: #3498db;
            text-decoration: none;
            font-weight: 600;
        }

        .back-home a:hover {
            text-decoration: underline;
        }
    </style>
</head>

<body>
    <div class="auth-container">
        <div class="auth-header">
            <h1>📚 RAKBooks</h1>
            <p>Multi-Supplier Book Distribution System</p>
        </div>

        <div class="auth-tabs">
            <button class="auth-tab <?= $mode === 'login' ? 'active' : '' ?>" onclick="switchMode('login')">
                Login
            </button>
            <button class="auth-tab <?= $mode === 'register' ? 'active' : '' ?>" onclick="switchMode('register')">
                Register
            </button>
        </div>

        <div class="auth-body">
            <?php if ($error): ?>
                <div class="alert alert-error"><?= htmlspecialchars($error) ?></div>
            <?php endif; ?>

            <?php if ($success): ?>
                <div class="alert alert-success"><?= htmlspecialchars($success) ?></div>
            <?php endif; ?>

            <!-- Login Form -->
            <form method="POST" class="auth-form <?= $mode === 'login' ? 'active' : '' ?>" id="loginForm">
                <div class="form-group">
                    <label>Username or Email</label>
                    <input type="text" name="username" required autocomplete="username">
                </div>

                <div class="form-group">
                    <label>Password</label>
                    <input type="password" name="password" required autocomplete="current-password">
                </div>

                <button type="submit" name="login" class="btn">🔑 Login</button>

                <div class="test-accounts">
                    <strong>Test Accounts:</strong><br>
                    Customer: john_doe / admin123<br>
                    Admin: admin / admin123
                </div>
            </form>

            <!-- Register Form -->
            <form method="POST" class="auth-form <?= $mode === 'register' ? 'active' : '' ?>" id="registerForm">
                <div class="form-group">
                    <label>Full Name</label>
                    <input type="text" name="reg_full_name" required autocomplete="name">
                </div>

                <div class="form-group">
                    <label>Username</label>
                    <input type="text" name="reg_username" required autocomplete="username">
                </div>

                <div class="form-group">
                    <label>Email</label>
                    <input type="email" name="reg_email" required autocomplete="email">
                </div>

                <div class="form-group">
                    <label>Password</label>
                    <input type="password" name="reg_password" required autocomplete="new-password">
                </div>

                <div class="form-group">
                    <label>Confirm Password</label>
                    <input type="password" name="reg_confirm_password" required autocomplete="new-password">
                </div>

                <button type="submit" name="register" class="btn">📝 Create Account</button>
            </form>

            <div class="back-home">
                <a href="index.php">← Back to Home</a>
            </div>
        </div>
    </div>

    <script>
        function switchMode(mode) {
            // Update URL without reload
            const url = new URL(window.location);
            url.searchParams.set('mode', mode);
            window.history.pushState({}, '', url);

            // Update tabs
            document.querySelectorAll('.auth-tab').forEach(tab => {
                tab.classList.remove('active');
            });
            event.target.classList.add('active');

            // Update forms
            document.querySelectorAll('.auth-form').forEach(form => {
                form.classList.remove('active');
            });
            document.getElementById(mode + 'Form').classList.add('active');
        }
    </script>
</body>

</html>