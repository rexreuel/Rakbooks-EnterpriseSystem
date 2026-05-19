<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/db_central.php';

requireLogin();
requireRole('admin');

// Handle date filtering
$dateFrom = $_GET['date_from'] ?? '';
$dateTo = $_GET['date_to'] ?? '';
$supplierFilter = $_GET['supplier'] ?? '';

// Fetch orders from all suppliers
$suppliers = ['banbury', 'cerebro', 'plutonium'];
$allOrders = [];

foreach ($suppliers as $supplier) {
    if ($supplierFilter && $supplierFilter !== $supplier) {
        continue;
    }

    try {
        $conn = new mysqli("localhost", "root", "", $supplier);
        if ($conn->connect_error)
            continue;

        $sql = "SELECT o.oid, o.book_id, o.customer_id, o.order_date, o.status, o.delivery_address,
                       b.title, b.author, b.price, b.supplier
                FROM orders o
                JOIN books b ON o.book_id = b.book_id
                WHERE 1=1";

        if ($dateFrom) {
            $sql .= " AND DATE(o.order_date) >= '" . $conn->real_escape_string($dateFrom) . "'";
        }
        if ($dateTo) {
            $sql .= " AND DATE(o.order_date) <= '" . $conn->real_escape_string($dateTo) . "'";
        }

        $sql .= " ORDER BY o.order_date DESC";

        $result = $conn->query($sql);
        while ($row = $result->fetch_assoc()) {
            // Get customer name
            $custStmt = $centralConn->prepare("SELECT full_name, email FROM users WHERE user_id = ?");
            $custStmt->bind_param("i", $row['customer_id']);
            $custStmt->execute();
            $custResult = $custStmt->get_result();
            $customer = $custResult->fetch_assoc();

            $row['customer_name'] = $customer['full_name'] ?? 'Unknown';
            $row['customer_email'] = $customer['email'] ?? '';
            $allOrders[] = $row;
        }
        $conn->close();
    } catch (Exception $e) {
        error_log("Error fetching orders from $supplier: " . $e->getMessage());
    }
}

// Sort by date
usort($allOrders, function ($a, $b) {
    return strtotime($b['order_date']) - strtotime($a['order_date']);
});
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Orders Management - Admin</title>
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
            max-width: 1600px;
            margin: 0 auto;
            padding: 20px;
        }

        h1 {
            color: #2c3e50;
            margin-bottom: 20px;
        }

        .filters {
            background: white;
            padding: 20px;
            border-radius: 10px;
            margin-bottom: 20px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.08);
        }

        .filter-row {
            display: flex;
            gap: 15px;
            align-items: end;
            flex-wrap: wrap;
        }

        .filter-group {
            flex: 1;
            min-width: 200px;
        }

        .filter-group label {
            display: block;
            margin-bottom: 5px;
            font-weight: 600;
            color: #2c3e50;
        }

        .filter-group input,
        .filter-group select {
            width: 100%;
            padding: 10px;
            border: 2px solid #e1e8ed;
            border-radius: 6px;
        }

        .btn {
            padding: 10px 20px;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-weight: 600;
            transition: all 0.3s;
            text-decoration: none;
            display: inline-block;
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

        .stats {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
            margin-bottom: 20px;
        }

        .stat-card {
            background: white;
            padding: 20px;
            border-radius: 10px;
            text-align: center;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.08);
        }

        .stat-value {
            font-size: 2.5em;
            font-weight: 700;
            color: #3498db;
        }

        .stat-label {
            color: #7f8c8d;
            margin-top: 5px;
        }

        .orders-table {
            background: white;
            border-radius: 10px;
            overflow: hidden;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.08);
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        thead {
            background: #34495e;
            color: white;
        }

        th,
        td {
            padding: 12px;
            text-align: left;
        }

        tbody tr {
            border-bottom: 1px solid #ecf0f1;
        }

        tbody tr:hover {
            background: #f8f9fa;
        }

        .status-badge {
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 0.85em;
            font-weight: 600;
        }

        .status-pending {
            background: #fff3cd;
            color: #856404;
        }

        .status-confirmed {
            background: #d4edda;
            color: #155724;
        }

        .status-cancelled {
            background: #f8d7da;
            color: #721c24;
        }

        .supplier-badge {
            padding: 4px 10px;
            border-radius: 15px;
            font-size: 0.85em;
            font-weight: 600;
        }

        .supplier-banbury {
            background: #e3f2fd;
            color: #1976d2;
        }

        .supplier-cerebro {
            background: #f3e5f5;
            color: #7b1fa2;
        }

        .supplier-plutonium {
            background: #fff3e0;
            color: #e65100;
        }
    </style>
</head>

<body>
    <?php include __DIR__ . '/../includes/navbar.php'; ?>

    <div class="container">
        <h1>📋 Orders Management</h1>

        <div class="filters">
            <form method="GET">
                <div class="filter-row">
                    <div class="filter-group">
                        <label>From Date</label>
                        <input type="date" name="date_from" value="<?= htmlspecialchars($dateFrom) ?>">
                    </div>
                    <div class="filter-group">
                        <label>To Date</label>
                        <input type="date" name="date_to" value="<?= htmlspecialchars($dateTo) ?>">
                    </div>
                    <div class="filter-group">
                        <label>Supplier</label>
                        <select name="supplier">
                            <option value="">All Suppliers</option>
                            <option value="banbury" <?= $supplierFilter === 'banbury' ? 'selected' : '' ?>>Banbury</option>
                            <option value="cerebro" <?= $supplierFilter === 'cerebro' ? 'selected' : '' ?>>Cerebro</option>
                            <option value="plutonium" <?= $supplierFilter === 'plutonium' ? 'selected' : '' ?>>Plutonium
                            </option>
                        </select>
                    </div>
                    <div class="filter-group">
                        <button type="submit" class="btn btn-primary">🔍 Filter</button>
                        <a href="orders.php" class="btn btn-success">🔄 Reset</a>
                    </div>
                </div>
            </form>
        </div>

        <?php
        $totalOrders = count($allOrders);
        $pendingOrders = count(array_filter($allOrders, fn($o) => $o['status'] === 'pending'));
        $confirmedOrders = count(array_filter($allOrders, fn($o) => $o['status'] === 'confirmed'));
        $totalRevenue = array_sum(array_map(fn($o) => $o['price'], $allOrders));
        ?>

        <div class="stats">
            <div class="stat-card">
                <div class="stat-value"><?= $totalOrders ?></div>
                <div class="stat-label">Total Orders</div>
            </div>
            <div class="stat-card">
                <div class="stat-value"><?= $pendingOrders ?></div>
                <div class="stat-label">Pending</div>
            </div>
            <div class="stat-card">
                <div class="stat-value"><?= $confirmedOrders ?></div>
                <div class="stat-label">Confirmed</div>
            </div>
            <div class="stat-card">
                <div class="stat-value">$<?= number_format($totalRevenue, 2) ?></div>
                <div class="stat-label">Total Revenue</div>
            </div>
        </div>

        <div class="orders-table">
            <table>
                <thead>
                    <tr>
                        <th>Order ID</th>
                        <th>Date</th>
                        <th>Customer</th>
                        <th>Book</th>
                        <th>Supplier</th>
                        <th>Price</th>
                        <th>Status</th>
                        <th>Delivery Address</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($allOrders)): ?>
                        <tr>
                            <td colspan="8" style="text-align: center; padding: 40px; color: #7f8c8d;">
                                No orders found for the selected criteria
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($allOrders as $order): ?>
                            <tr>
                                <td><strong>#<?= $order['oid'] ?></strong></td>
                                <td><?= date('M d, Y H:i', strtotime($order['order_date'])) ?></td>
                                <td>
                                    <div><?= htmlspecialchars($order['customer_name']) ?></div>
                                    <small style="color: #7f8c8d;"><?= htmlspecialchars($order['customer_email']) ?></small>
                                </td>
                                <td>
                                    <div><strong><?= htmlspecialchars($order['title']) ?></strong></div>
                                    <small style="color: #7f8c8d;">by <?= htmlspecialchars($order['author']) ?></small>
                                </td>
                                <td>
                                    <span class="supplier-badge supplier-<?= strtolower($order['supplier']) ?>">
                                        <?= htmlspecialchars($order['supplier']) ?>
                                    </span>
                                </td>
                                <td><strong>$<?= number_format($order['price'], 2) ?></strong></td>
                                <td>
                                    <span class="status-badge status-<?= strtolower($order['status']) ?>">
                                        <?= ucfirst($order['status']) ?>
                                    </span>
                                </td>
                                <td><?= htmlspecialchars($order['delivery_address']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</body>

</html>