<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/db_central.php';

requireLogin();
requireRole('admin');

$message = '';

// Handle supplier updates
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['update_supplier'])) {
        $supplierId = (int) $_POST['supplier_id'];
        $contactEmail = $_POST['contact_email'];

        $stmt = $centralConn->prepare("UPDATE users SET email = ? WHERE user_id = ? AND role = 'supplier'");
        $stmt->bind_param("si", $contactEmail, $supplierId);

        if ($stmt->execute()) {
            $message = "<div class='alert alert-success'>✅ Supplier updated successfully!</div>";
        } else {
            $message = "<div class='alert alert-error'>❌ Error updating supplier</div>";
        }
    } elseif (isset($_POST['change_password'])) {
        $supplierId = (int) $_POST['supplier_id'];
        $newPassword = $_POST['new_password'];
        $hashedPassword = password_hash($newPassword, PASSWORD_DEFAULT);

        $stmt = $centralConn->prepare("UPDATE users SET password = ? WHERE user_id = ? AND role = 'supplier'");
        $stmt->bind_param("si", $hashedPassword, $supplierId);

        if ($stmt->execute()) {
            $message = "<div class='alert alert-success'>✅ Password changed successfully!</div>";
        } else {
            $message = "<div class='alert alert-error'>❌ Error changing password</div>";
        }
    }
}

// Fetch all suppliers
$suppliers = [];
$result = $centralConn->query("SELECT user_id, username, full_name, email, created_at FROM users WHERE role = 'supplier' ORDER BY username");
if ($result) {
    while ($row = $result->fetch_assoc()) {
        // Get supplier stats - map username to database name
        $supplierMap = [
            'banbury_supplier' => 'banbury',
            'cerebro_supplier' => 'cerebro',
            'plutonium_supplier' => 'plutonium',
            'Plutonium Manager' => 'plutonium',
            'Banbury Manager' => 'banbury',
            'Cerebro Manager' => 'cerebro',
            'plutonium' => 'plutonium',
            'banbury' => 'banbury',
            'cerebro' => 'cerebro'
        ];

        $supplierName = $supplierMap[$row['username']] ?? strtolower($row['username']);

        // Handle special cases where map lookup failed or direct fallback is wrong
        if ($row['username'] === 'banbury_supplier')
            $supplierName = 'banbury';
        if ($row['username'] === 'cerebro_supplier')
            $supplierName = 'cerebro';
        if ($row['username'] === 'plutonium_supplier')
            $supplierName = 'plutonium';

        $stats = ['books' => 0, 'orders' => 0, 'reservations' => 0];
        try {
            $conn = new mysqli("localhost", "root", "", $supplierName);
            if (!$conn->connect_error) {
                $booksResult = $conn->query("SELECT COUNT(*) as count FROM books");
                $ordersResult = $conn->query("SELECT COUNT(*) as count FROM orders");
                $reservationsResult = $conn->query("SELECT COUNT(*) as count FROM reservations WHERE status = 'waiting'");

                if ($booksResult)
                    $stats['books'] = $booksResult->fetch_assoc()['count'];
                if ($ordersResult)
                    $stats['orders'] = $ordersResult->fetch_assoc()['count'];
                if ($reservationsResult)
                    $stats['reservations'] = $reservationsResult->fetch_assoc()['count'];

                $conn->close();
            }
        } catch (Exception $e) {
            // Ignore errors - stats will remain 0
        }

        $row['stats'] = $stats;
        $suppliers[] = $row;
    }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Suppliers - Admin</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: #f5f6fa;
        }

        .container {
            max-width: 1400px;
            margin: 0 auto;
            padding: 20px;
        }

        h1 {
            color: #2c3e50;
            margin-bottom: 30px;
        }

        .alert {
            padding: 15px;
            margin-bottom: 20px;
            border-radius: 8px;
            font-weight: 500;
        }

        .alert-success {
            background: #d4edda;
            color: #155724;
        }

        .alert-error {
            background: #f8d7da;
            color: #721c24;
        }

        .suppliers-grid {
            display: grid;
            gap: 20px;
        }

        .supplier-card {
            background: white;
            border-radius: 10px;
            padding: 25px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.08);
        }

        .supplier-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            padding-bottom: 15px;
            border-bottom: 2px solid #ecf0f1;
        }

        .supplier-name {
            font-size: 1.5em;
            font-weight: 700;
            color: #2c3e50;
        }

        .status-badge {
            padding: 6px 15px;
            border-radius: 20px;
            font-size: 0.9em;
            font-weight: 600;
        }

        .status-active {
            background: #d4edda;
            color: #155724;
        }

        .status-inactive {
            background: #f8d7da;
            color: #721c24;
        }

        .supplier-stats {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 15px;
            margin-bottom: 20px;
        }

        .stat-box {
            background: #f8f9fa;
            padding: 15px;
            border-radius: 8px;
            text-align: center;
        }

        .stat-value {
            font-size: 2em;
            font-weight: 700;
            color: #3498db;
        }

        .stat-label {
            color: #7f8c8d;
            font-size: 0.9em;
            margin-top: 5px;
        }

        .supplier-details {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
            margin-bottom: 20px;
        }

        .detail-group {}

        .detail-label {
            font-weight: 600;
            color: #7f8c8d;
            font-size: 0.9em;
            margin-bottom: 5px;
        }

        .detail-value {
            color: #2c3e50;
        }

        .form-group {
            margin-bottom: 15px;
        }

        .form-group label {
            display: block;
            margin-bottom: 5px;
            font-weight: 600;
            color: #2c3e50;
        }

        .form-group input {
            width: 100%;
            padding: 10px;
            border: 2px solid #e1e8ed;
            border-radius: 6px;
        }

        .form-group input[type="checkbox"] {
            width: auto;
        }

        .btn {
            padding: 10px 20px;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-weight: 600;
            transition: all 0.3s;
        }

        .btn-primary {
            background: #3498db;
            color: white;
        }

        .btn-primary:hover {
            background: #2980b9;
        }

        .btn-success {
            background: #27ae60;
            color: white;
        }

        .btn-success:hover {
            background: #229954;
        }

        .btn-danger {
            background: #e74c3c;
            color: white;
        }

        .btn-danger:hover {
            background: #c0392b;
        }

        .actions {
            display: flex;
            gap: 10px;
            margin-top: 20px;
        }

        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.5);
            z-index: 1000;
        }

        .modal-content {
            background: white;
            max-width: 500px;
            margin: 100px auto;
            padding: 30px;
            border-radius: 10px;
        }

        .modal-header {
            font-size: 1.3em;
            font-weight: 700;
            margin-bottom: 20px;
            color: #2c3e50;
        }

        .modal-close {
            float: right;
            font-size: 1.5em;
            cursor: pointer;
            color: #7f8c8d;
        }
    </style>
</head>

<body>
    <?php include __DIR__ . '/../includes/navbar.php'; ?>

    <div class="container">
        <h1>🏢 Manage Suppliers</h1>

        <?= $message ?>

        <div class="suppliers-grid">
            <?php foreach ($suppliers as $supplier): ?>
                <div class="supplier-card">
                    <div class="supplier-header">
                        <div class="supplier-name"><?= htmlspecialchars($supplier['full_name']) ?></div>
                    </div>

                    <div class="supplier-stats">
                        <div class="stat-box">
                            <div class="stat-value"><?= $supplier['stats']['books'] ?></div>
                            <div class="stat-label">Books</div>
                        </div>
                        <div class="stat-box">
                            <div class="stat-value"><?= $supplier['stats']['orders'] ?></div>
                            <div class="stat-label">Orders</div>
                        </div>
                        <div class="stat-box">
                            <div class="stat-value"><?= $supplier['stats']['reservations'] ?></div>
                            <div class="stat-label">Reservations</div>
                        </div>
                    </div>

                    <div class="supplier-details">
                        <div class="detail-group">
                            <div class="detail-label">Username</div>
                            <div class="detail-value"><?= htmlspecialchars($supplier['username']) ?></div>
                        </div>
                        <div class="detail-group">
                            <div class="detail-label">Email</div>
                            <div class="detail-value"><?= htmlspecialchars($supplier['email']) ?></div>
                        </div>
                        <div class="detail-group">
                            <div class="detail-label">Member Since</div>
                            <div class="detail-value"><?= date('M d, Y', strtotime($supplier['created_at'])) ?></div>
                        </div>
                    </div>

                    <div class="actions">
                        <button class="btn btn-primary"
                            onclick="editSupplier(<?= $supplier['user_id'] ?>, '<?= htmlspecialchars($supplier['email']) ?>')">
                            ✏️ Edit Details
                        </button>
                        <button class="btn btn-success"
                            onclick="changePassword(<?= $supplier['user_id'] ?>, '<?= htmlspecialchars($supplier['username']) ?>')">
                            🔑 Change Password
                        </button>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- Edit Modal -->
    <div id="editModal" class="modal">
        <div class="modal-content">
            <span class="modal-close" onclick="closeModal('editModal')">&times;</span>
            <div class="modal-header">Edit Supplier Details</div>
            <form method="POST">
                <input type="hidden" name="supplier_id" id="edit_supplier_id">
                <div class="form-group">
                    <label>Contact Email</label>
                    <input type="email" name="contact_email" id="edit_email" required>
                </div>
                <button type="submit" name="update_supplier" class="btn btn-primary">Update Supplier</button>
            </form>
        </div>
    </div>

    <!-- Password Modal -->
    <div id="passwordModal" class="modal">
        <div class="modal-content">
            <span class="modal-close" onclick="closeModal('passwordModal')">&times;</span>
            <div class="modal-header">Change Password</div>
            <form method="POST">
                <input type="hidden" name="supplier_id" id="pass_supplier_id">
                <p style="margin-bottom: 15px; color: #7f8c8d;">Changing password for: <strong
                        id="pass_username"></strong></p>
                <div class="form-group">
                    <label>New Password</label>
                    <input type="password" name="new_password" required minlength="6">
                </div>
                <button type="submit" name="change_password" class="btn btn-success">Change Password</button>
            </form>
        </div>
    </div>

    <script>
        function editSupplier(id, email) {
            document.getElementById('edit_supplier_id').value = id;
            document.getElementById('edit_email').value = email;
            document.getElementById('editModal').style.display = 'block';
        }

        function changePassword(id, username) {
            document.getElementById('pass_supplier_id').value = id;
            document.getElementById('pass_username').textContent = username;
            document.getElementById('passwordModal').style.display = 'block';
        }

        function closeModal(modalId) {
            document.getElementById(modalId).style.display = 'none';
        }

        window.onclick = function (event) {
            if (event.target.classList.contains('modal')) {
                event.target.style.display = 'none';
            }
        }
    </script>
</body>

</html>