<?php
// RAKBooks/customer/dashboard.php
ini_set('display_errors', 1);
error_reporting(E_ALL);
require_once __DIR__ . '/../includes/auth.php';

requireLogin();
requireRole('customer');

$currentUser = getCurrentUser();

// =====================================================================
// Function to fetch all customer orders from all 3 suppliers
// =====================================================================
function fetchAllCustomerOrders($customer_id)
{
    $suppliers = ['banbury', 'cerebro', 'plutonium'];
    $allOrders = [];

    foreach ($suppliers as $supplier) {
        try {
            // Create connection to each supplier database
            $conn = new mysqli("localhost", "root", "", $supplier);

            // Check connection
            if ($conn->connect_error) {
                error_log("Failed to connect to $supplier database: " . $conn->connect_error);
                continue;
            }

            // Prepare query to get orders for this customer
            $stmt = $conn->prepare("
                SELECT 
                    o.oid, 
                    o.book_id, 
                    o.order_date, 
                    o.status, 
                    o.delivery_address,
                    o.card_number,
                    b.title, 
                    b.author, 
                    b.price, 
                    b.supplier 
                FROM orders o 
                JOIN books b ON o.book_id = b.book_id 
                WHERE o.customer_id = ? 
                ORDER BY o.order_date DESC
            ");

            if (!$stmt) {
                error_log("Prepare failed for $supplier: " . $conn->error);
                $conn->close();
                continue;
            }

            $stmt->bind_param("i", $customer_id);

            if (!$stmt->execute()) {
                error_log("Execute failed for $supplier: " . $stmt->error);
                $stmt->close();
                $conn->close();
                continue;
            }

            $result = $stmt->get_result();

            while ($row = $result->fetch_assoc()) {
                $allOrders[] = $row;
            }

            $stmt->close();
            $conn->close();
        } catch (Exception $e) {
            error_log("Exception while fetching orders from $supplier: " . $e->getMessage());
            continue;
        }
    }

    // Sort all orders by date (most recent first)
    usort($allOrders, function ($a, $b) {
        return strtotime($b['order_date']) - strtotime($a['order_date']);
    });

    return $allOrders;
}

// =====================================================================
// Fetch orders
// =====================================================================
$allOrders = fetchAllCustomerOrders($currentUser['user_id']);
$cancelMessage = '';

// =========================================================================
// CANCELLATION LOGIC
// =========================================================================
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['cancel_order'])) {
    $orderIdToCancel = (int) $_POST['order_id'];
    $supplierName = $_POST['supplier_name'];

    $wsdl = "http://localhost/RAKBooks/suppliers/" . strtolower($supplierName) . "/service.wsdl";

    try {
        $client = new SoapClient($wsdl, ['cache_wsdl' => WSDL_CACHE_NONE]);

        // Call the SOAP cancelReservation function
        $result = $client->cancelReservation($orderIdToCancel, $currentUser['user_id']);
        $xml = simplexml_load_string($result);

        if ($xml->status == 'success') {
            $cancelMessage = "<div class='success-msg'>✅ " . htmlspecialchars((string) $xml->message) . "</div>";
            // Re-fetch orders to update table immediately
            $allOrders = fetchAllCustomerOrders($currentUser['user_id']);
        } else {
            $cancelMessage = "<div class='error-msg'>❌ Cancellation Failed: " . htmlspecialchars((string) $xml->message) . "</div>";
        }
    } catch (Exception $e) {
        $cancelMessage = "<div class='error-msg'>❌ SOAP Error during cancellation: " . htmlspecialchars($e->getMessage()) . "</div>";
    }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Customer Dashboard</title>
    <link rel="stylesheet" href="../assets/css/global.css">
    <style>
        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 20px;
        }

        h1 {
            color: #2c3e50;
            border-bottom: 2px solid #eee;
            padding-bottom: 10px;
            margin-bottom: 20px;
        }

        .header-info {
            margin-bottom: 20px;
        }

        .header-info p {
            color: #7f8c8d;
            margin: 5px 0;
        }

        .header-info a {
            color: #3498db;
            text-decoration: none;
            margin-right: 15px;
        }

        .header-info a:hover {
            text-decoration: underline;
        }

        .table-container {
            background: white;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
            overflow-x: auto;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        th,
        td {
            padding: 12px 15px;
            text-align: left;
            border-bottom: 1px solid #ddd;
        }

        th {
            background-color: #f7f7f7;
            font-weight: 600;
            color: #2c3e50;
        }

        td {
            color: #333;
        }

        .status-pending {
            color: #f39c12;
            font-weight: bold;
        }

        .status-confirmed {
            color: #2ecc71;
            font-weight: bold;
        }

        .status-cancelled {
            color: #e74c3c;
            font-weight: bold;
        }

        .btn-danger {
            background-color: #e74c3c;
            color: white;
            border: none;
            padding: 8px 15px;
            border-radius: 5px;
            cursor: pointer;
            text-decoration: none;
            font-size: 0.9em;
            transition: background 0.3s;
        }

        .btn-danger:hover {
            background-color: #c0392b;
        }

        .btn-danger:disabled {
            background-color: #bdc3c7;
            cursor: not-allowed;
        }

        .error-msg,
        .success-msg {
            padding: 15px;
            margin-bottom: 20px;
            border-radius: 5px;
            font-weight: bold;
        }

        .error-msg {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }

        .success-msg {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }

        .no-orders {
            background: #ecf0f1;
            padding: 30px;
            text-align: center;
            border-radius: 5px;
            color: #7f8c8d;
        }

        .no-orders a {
            color: #3498db;
        }

        tr:hover {
            background-color: #f9f9f9;
        }
    </style>
</head>

<body>
    <?php include __DIR__ . '/../includes/navbar.php'; ?>

    <div class="container">
        <h1>📦 My Order History</h1>
        
        <?= $cancelMessage ?>

        <?= $cancelMessage ?>

        <h2>🛒 My Order History (<?= count($allOrders) ?> Total)</h2>

        <div class="table-container">
            <?php if (empty($allOrders)): ?>
                <div class="no-orders">
                    <p>You have no orders yet.</p>
                    <p><a href="../public/index.php">📚 Start browsing and place your first order</a></p>
                </div>
            <?php else: ?>
                <table>
                    <thead>
                        <tr>
                            <th>Order ID</th>
                            <th>Date & Time</th>
                            <th>Book Title</th>
                            <th>Author</th>
                            <th>Price</th>
                            <th>Supplier</th>
                            <th>Delivery Address</th>
                            <th>Status</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($allOrders as $order): ?>
                            <tr>
                                <td><strong>#<?= $order['oid'] ?></strong></td>
                                <td><?= htmlspecialchars(date('M d, Y H:i', strtotime($order['order_date']))) ?></td>
                                <td><?= htmlspecialchars($order['title'] ?? 'N/A') ?></td>
                                <td><?= htmlspecialchars($order['author'] ?? 'N/A') ?></td>
                                <td>$<?= number_format($order['price'] ?? 0, 2) ?></td>
                                <td><?= htmlspecialchars($order['supplier'] ?? 'N/A') ?></td>
                                <td><?= htmlspecialchars($order['delivery_address'] ?? 'N/A') ?></td>
                                <td class="status-<?= strtolower($order['status'] ?? '') ?>">
                                    <?php
                                    $status = $order['status'] ?? 'Unknown';
                                    echo ucfirst($status);
                                    if ($status === 'pending')
                                        echo ' ⏳';
                                    elseif ($status === 'confirmed')
                                        echo ' ✅';
                                    elseif ($status === 'cancelled')
                                        echo ' ❌';
                                    ?>
                                </td>
                                <td>
                                    <?php if (isset($order['status']) && strtolower($order['status']) == 'pending'): ?>
                                        <form method="POST" style="display:inline;">
                                            <input type="hidden" name="order_id" value="<?= $order['oid'] ?>">
                                            <input type="hidden" name="supplier_name" value="<?= $order['supplier'] ?>">
                                            <button type="submit" name="cancel_order" class="btn btn-danger"
                                                onclick="return confirm('Are you sure you want to cancel Order #<?= $order['oid'] ?>? This action cannot be undone.');">
                                                Cancel Order
                                            </button>
                                        </form>
                                    <?php elseif (isset($order['status']) && strtolower($order['status']) == 'confirmed'): ?>
                                        <a href="../public/book_details.php?book_id=<?= $order['book_id'] ?>&supplier=<?= urlencode($order['supplier']) ?>#reviews"
                                            style="color: #3498db; text-decoration: none; font-weight: 600;">
                                            ⭐ Rate Book
                                        </a>
                                    <?php else: ?>
                                        <span style="color: #95a5a6;">---</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>
    </div>
</body>

</html>