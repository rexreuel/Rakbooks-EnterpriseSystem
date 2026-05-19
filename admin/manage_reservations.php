<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/db_central.php';

requireLogin();
requireRole('admin');

// Fetch all reservations from all suppliers
$suppliers = ['banbury', 'cerebro', 'plutonium'];
$allReservations = [];

foreach ($suppliers as $supplier) {
    try {
        $conn = new mysqli("localhost", "root", "", $supplier);
        if ($conn->connect_error)
            continue;

        $result = $conn->query("
            SELECT r.reservation_id, r.book_id, r.customer_id, r.reservation_date, r.status, r.notified,
                   b.title, b.author, b.price, b.stock, b.supplier
            FROM reservations r
            JOIN books b ON r.book_id = b.book_id
            ORDER BY r.reservation_date DESC
        ");

        while ($row = $result->fetch_assoc()) {
            // Get customer name
            $custStmt = $centralConn->prepare("SELECT full_name, email FROM users WHERE user_id = ?");
            $custStmt->bind_param("i", $row['customer_id']);
            $custStmt->execute();
            $custResult = $custStmt->get_result();
            $customer = $custResult->fetch_assoc();

            $row['customer_name'] = $customer['full_name'] ?? 'Unknown';
            $row['customer_email'] = $customer['email'] ?? '';
            $allReservations[] = $row;
        }
        $conn->close();
    } catch (Exception $e) {
        error_log("Error fetching reservations from $supplier: " . $e->getMessage());
    }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reservations Management - Admin</title>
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
        }

        .stat-label {
            color: #7f8c8d;
            margin-top: 5px;
        }

        .reservations-table {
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

        .status-waiting {
            background: #fff3cd;
            color: #856404;
        }

        .status-fulfilled {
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

        .stock-badge {
            padding: 4px 10px;
            border-radius: 15px;
            font-size: 0.85em;
            font-weight: 600;
        }

        .stock-available {
            background: #d4edda;
            color: #155724;
        }

        .stock-out {
            background: #f8d7da;
            color: #721c24;
        }
    </style>
</head>

<body>
    <?php include __DIR__ . '/../includes/navbar.php'; ?>

    <div class="container">
        <h1>🔖 Reservations Management</h1>

        <?php
        $totalReservations = count($allReservations);
        $waitingReservations = count(array_filter($allReservations, fn($r) => $r['status'] === 'waiting'));
        $fulfilledReservations = count(array_filter($allReservations, fn($r) => $r['status'] === 'fulfilled'));
        $cancelledReservations = count(array_filter($allReservations, fn($r) => $r['status'] === 'cancelled'));
        ?>

        <div class="stats">
            <div class="stat-card">
                <div class="stat-value" style="color: #3498db;"><?= $totalReservations ?></div>
                <div class="stat-label">Total Reservations</div>
            </div>
            <div class="stat-card">
                <div class="stat-value" style="color: #f39c12;"><?= $waitingReservations ?></div>
                <div class="stat-label">Waiting</div>
            </div>
            <div class="stat-card">
                <div class="stat-value" style="color: #27ae60;"><?= $fulfilledReservations ?></div>
                <div class="stat-label">Fulfilled</div>
            </div>
            <div class="stat-card">
                <div class="stat-value" style="color: #e74c3c;"><?= $cancelledReservations ?></div>
                <div class="stat-label">Cancelled</div>
            </div>
        </div>

        <div class="reservations-table">
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Date</th>
                        <th>Customer</th>
                        <th>Book</th>
                        <th>Supplier</th>
                        <th>Stock</th>
                        <th>Status</th>
                        <th>Notified</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($allReservations)): ?>
                        <tr>
                            <td colspan="8" style="text-align: center; padding: 40px; color: #7f8c8d;">
                                No reservations found
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($allReservations as $reservation): ?>
                            <tr>
                                <td><strong>#<?= $reservation['reservation_id'] ?></strong></td>
                                <td><?= date('M d, Y', strtotime($reservation['reservation_date'])) ?></td>
                                <td>
                                    <div><?= htmlspecialchars($reservation['customer_name']) ?></div>
                                    <small
                                        style="color: #7f8c8d;"><?= htmlspecialchars($reservation['customer_email']) ?></small>
                                </td>
                                <td>
                                    <div><strong><?= htmlspecialchars($reservation['title']) ?></strong></div>
                                    <small style="color: #7f8c8d;">by <?= htmlspecialchars($reservation['author']) ?></small>
                                </td>
                                <td>
                                    <span class="supplier-badge supplier-<?= strtolower($reservation['supplier']) ?>">
                                        <?= htmlspecialchars($reservation['supplier']) ?>
                                    </span>
                                </td>
                                <td>
                                    <span
                                        class="stock-badge <?= $reservation['stock'] > 0 ? 'stock-available' : 'stock-out' ?>">
                                        <?= $reservation['stock'] > 0 ? "✅ {$reservation['stock']} available" : '❌ Out of stock' ?>
                                    </span>
                                </td>
                                <td>
                                    <span class="status-badge status-<?= strtolower($reservation['status']) ?>">
                                        <?= ucfirst($reservation['status']) ?>
                                    </span>
                                </td>
                                <td style="text-align: center;">
                                    <?= $reservation['notified'] ? '✅ Yes' : '❌ No' ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</body>

</html>