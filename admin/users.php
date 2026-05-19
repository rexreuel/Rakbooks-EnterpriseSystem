<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/db_central.php';
requireRole('admin');

$message = '';

// Handle block/unblock
if (isset($_GET['action']) && isset($_GET['id'])) {
    $user_id = (int) $_GET['id'];
    $action = $_GET['action'];

    if ($action === 'block') {
        $centralConn->query("UPDATE users SET status='blocked' WHERE user_id=$user_id");
        $message = "<div class='alert alert-success'>User blocked</div>";
    } elseif ($action === 'unblock') {
        $centralConn->query("UPDATE users SET status='active' WHERE user_id=$user_id");
        $message = "<div class='alert alert-success'>User unblocked</div>";
    }
}

// Get all users
$users = [];
$result = $centralConn->query("SELECT * FROM users ORDER BY created_at DESC");
while ($row = $result->fetch_assoc()) {
    $users[] = $row;
}
?>
<!DOCTYPE html>
<html>

<head>
    <title>Manage Users</title>
    <link rel="stylesheet" href="/RAKBooks/assets/css/global.css">
</head>

<body>
    <?php include __DIR__ . '/../includes/navbar.php'; ?>

    <div class="container">
        <div class="card">
            <h1>Manage Users</h1>
            <p>Total Users: <?= count($users) ?></p>
            <?= $message ?>

            <table>
                <tr>
                    <th>ID</th>
                    <th>Username</th>
                    <th>Email</th>
                    <th>Full Name</th>
                    <th>Role</th>
                    <th>Supplier</th>
                    <th>Status</th>
                    <th>Registered</th>
                    <th>Actions</th>
                </tr>
                <?php foreach ($users as $user): ?>
                    <tr>
                        <td><?= $user['user_id'] ?></td>
                        <td><?= htmlspecialchars($user['username']) ?></td>
                        <td><?= htmlspecialchars($user['email']) ?></td>
                        <td><?= htmlspecialchars($user['full_name']) ?></td>
                        <td><strong><?= $user['role'] ?></strong></td>
                        <td><?= $user['supplier_name'] ?: '-' ?></td>
                        <td><?= $user['status'] ?></td>
                        <td><?= $user['created_at'] ?></td>
                        <td>
                            <?php if ($user['status'] === 'active'): ?>
                                <a href="?action=block&id=<?= $user['user_id'] ?>" class="btn btn-danger"
                                    onclick="return confirm('Block this user?')">Block</a>
                            <?php else: ?>
                                <a href="?action=unblock&id=<?= $user['user_id'] ?>" class="btn btn-success">Unblock</a>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </table>
        </div>
    </div>
</body>

</html>