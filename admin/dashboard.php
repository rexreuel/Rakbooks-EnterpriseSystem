<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/db_central.php';
requireRole('admin');

// Get statistics
$totalUsers = $centralConn->query("SELECT COUNT(*) as count FROM users")->fetch_assoc()['count'];
$totalCustomers = $centralConn->query("SELECT COUNT(*) as count FROM users WHERE role='customer'")->fetch_assoc()['count'];
$totalSuppliers = $centralConn->query("SELECT COUNT(*) as count FROM users WHERE role='supplier'")->fetch_assoc()['count'];

// Get total orders from all suppliers
$totalOrders = 0;
$suppliers = ['banbury', 'cerebro', 'plutonium'];
foreach ($suppliers as $sup) {
    $conn = new mysqli("localhost", "root", "", $sup);
    $result = $conn->query("SELECT COUNT(*) as count FROM orders");
    $totalOrders += $result->fetch_assoc()['count'];
    $conn->close();
}

// Recent users
$recentUsers = [];
$result = $centralConn->query("SELECT user_id, username, email, role, created_at FROM users ORDER BY created_at DESC LIMIT 5");
while ($row = $result->fetch_assoc()) {
    $recentUsers[] = $row;
}
?>
<!DOCTYPE html>
<html>

<head>
    <title>Admin Dashboard</title>
    <link rel="stylesheet" href="/RAKBooks/assets/css/global.css">
</head>

<body>
    <?php include __DIR__ . '/../includes/navbar.php'; ?>

    <div class="container">
        <h1>System Overview</h1>

        <div
            style="display:grid; grid-template-columns:repeat(auto-fit,minmax(250px,1fr)); gap:20px; margin-bottom:30px;">
            <div class="card" style="background:#e0f2fe;">
                <h3>Total Users</h3>
                <p style="font-size:3em; margin:0;"><?= $totalUsers ?></p>
            </div>
            <div class="card" style="background:#dbeafe;">
                <h3>Customers</h3>
                <p style="font-size:3em; margin:0;"><?= $totalCustomers ?></p>
            </div>
            <div class="card" style="background:#e0e7ff;">
                <h3>Suppliers</h3>
                <p style="font-size:3em; margin:0;"><?= $totalSuppliers ?></p>
            </div>
            <div class="card" style="background:#ddd6fe;">
                <h3>Total Orders</h3>
                <p style="font-size:3em; margin:0;"><?= $totalOrders ?></p>
            </div>
        </div>

        <div class="card">
            <h2>Recent Users</h2>
            <table>
                <tr>
                    <th>ID</th>
                    <th>Username</th>
                    <th>Email</th>
                    <th>Role</th>
                    <th>Registered</th>
                    <th>Actions</th>
                </tr>
                <?php foreach ($recentUsers as $user): ?>
                    <tr>
                        <td><?= $user['user_id'] ?></td>
                        <td><?= htmlspecialchars($user['username']) ?></td>
                        <td><?= htmlspecialchars($user['email']) ?></td>
                        <td><?= $user['role'] ?></td>
                        <td><?= $user['created_at'] ?></td>
                        <td><a href="users.php?id=<?= $user['user_id'] ?>" class="btn btn-primary">View</a></td>
                    </tr>
                <?php endforeach; ?>
            </table>
        </div>

        <div class="card">
            <h2>Quick Links</h2>
            <a href="users.php" class="btn btn-primary">Manage All Users</a>
            <a href="orders.php" class="btn btn-primary">View All Orders</a>
        </div>
    </div>
</body>

</html>