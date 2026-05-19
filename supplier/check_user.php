<?php
// Quick diagnostic page to check supplier username
require_once __DIR__ . '/../includes/auth.php';

requireLogin();

$currentUser = getCurrentUser();
?>
<!DOCTYPE html>
<html>

<head>
    <title>User Info</title>
    <style>
        body {
            font-family: Arial;
            padding: 40px;
            background: #f5f6fa;
        }

        .info-box {
            background: white;
            padding: 20px;
            border-radius: 10px;
            max-width: 600px;
            margin: 0 auto;
        }

        h2 {
            color: #2c3e50;
        }

        .info-row {
            padding: 10px;
            border-bottom: 1px solid #ecf0f1;
        }

        .label {
            font-weight: 600;
            color: #7f8c8d;
        }

        .value {
            color: #2c3e50;
            font-family: monospace;
        }
    </style>
</head>

<body>
    <div class="info-box">
        <h2>Current User Information</h2>
        <div class="info-row">
            <span class="label">User ID:</span>
            <span class="value"><?= $currentUser['user_id'] ?></span>
        </div>
        <div class="info-row">
            <span class="label">Username:</span>
            <span class="value"><?= $currentUser['username'] ?></span>
        </div>
        <div class="info-row">
            <span class="label">Full Name:</span>
            <span class="value"><?= $currentUser['full_name'] ?></span>
        </div>
        <div class="info-row">
            <span class="label">Email:</span>
            <span class="value"><?= $currentUser['email'] ?></span>
        </div>
        <div class="info-row">
            <span class="label">Role:</span>
            <span class="value"><?= $currentUser['role'] ?></span>
        </div>
        <p style="margin-top: 20px; color: #7f8c8d; font-size: 0.9em;">
            If you're a supplier, your username should match one of: banbury, cerebro, plutonium<br>
            Or it should be: banbury_supplier, cerebro_supplier, plutonium_supplier
        </p>
        <p style="margin-top: 10px;">
            <a href="/RAKBooks/supplier/inventory.php">← Back to Inventory</a>
        </p>
    </div>
</body>

</html>