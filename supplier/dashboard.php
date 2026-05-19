<?php
// RAKBooks/supplier/dashboard.php

ini_set('display_errors', 1);
error_reporting(E_ALL);

require_once __DIR__ . '/../includes/auth.php';
requireLogin();
requireRole('supplier');

$currentUser = getCurrentUser();
$supplierName = $currentUser['supplier_name'];

// --- Database Connection (Dynamic based on supplier) ---
$dbFileName = strtolower($supplierName);
require_once __DIR__ . "/../suppliers/{$dbFileName}/db.php"; 
// The connection variable (e.g., $banburyConn) is now available.

$connVarName = strtolower($supplierName) . 'Conn';
$conn = $$connVarName; // Dynamically get the connection object

// --- SOAP Client Setup ---
$wsdl = "http://localhost/RAKBooks/suppliers/" . strtolower($supplierName) . "/service.wsdl";
$client = null;
$confirmationMessage = '';
$supplierViewFile = strtolower($supplierName) . 'View.php';

try {
    $client = new SoapClient($wsdl, ['cache_wsdl' => WSDL_CACHE_NONE]);
} catch (Exception $e) {
    // This error will be displayed later if connection fails
    $confirmationMessage = "<div class='error-msg'>❌ SOAP Service Unavailable: " . htmlspecialchars($e->getMessage()) . "</div>";
}

// =========================================================================
// 🚀 NEW: ORDER CONFIRMATION LOGIC
// =========================================================================

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['confirm_order']) && $client) {
    $orderIdToConfirm = (int)$_POST['order_id'];
    
    try {
        // Call the new confirmOrder SOAP function
        $result = $client->confirmOrder($orderIdToConfirm, $supplierName);
        $xml = simplexml_load_string($result);
        
        if ($xml->status == 'success') {
            $confirmationMessage = "<div class='success-msg'>✅ " . htmlspecialchars((string)$xml->message) . "</div>";
        } else {
            $confirmationMessage = "<div class='error-msg'>❌ Confirmation Failed: " . htmlspecialchars((string)$xml->message) . "</div>";
        }
    } catch (SoapFault $e) {
        $confirmationMessage = "<div class='error-msg'>❌ SOAP Fault during Confirmation: " . htmlspecialchars($e->getMessage()) . "</div>";
    }
}

// =========================================================================
// EXISTING INVENTORY MANAGEMENT LOGIC (unchanged)
// =========================================================================

// --- Book Management (Add/Edit/Delete redirects) ---
if (isset($_GET['action'])) {
    $action = $_GET['action'];
    $bookId = $_GET['book_id'] ?? null;
    
    if ($action == 'add') { header("Location: add_book.php"); exit; }
    if ($action == 'edit' && $bookId) { header("Location: edit_book.php?book_id={$bookId}"); exit; }
    if ($action == 'delete' && $bookId) { header("Location: delete_book.php?book_id={$bookId}"); exit; }
}


// --- Fetch Inventory ---
$inventory = [];
$stmt = $conn->prepare("SELECT book_id, title, author, price, category FROM books WHERE supplier = ? ORDER BY title ASC");
$stmt->bind_param("s", $supplierName);
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $inventory[] = $row;
}

// --- Fetch Recent Orders ---
$orders = [];
$stmt = $conn->prepare("SELECT o.oid, o.book_id, o.customer_id, o.order_date, o.status, b.title, b.price
                        FROM orders o
                        JOIN books b ON o.book_id = b.book_id
                        ORDER BY o.order_date DESC
                        LIMIT 20");
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $orders[] = $row;
}

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $supplierName ?> Supplier Dashboard</title>
    <link rel="stylesheet" href="../assets/css/global.css">
    <style>
        .container { max-width: 1300px; }
        .dashboard-header { background: #34495e; color: white; padding: 20px; border-radius: 8px 8px 0 0; }
        .dashboard-header h1 { margin: 0; }
        .stats-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 20px; margin-bottom: 30px; }
        .stat-card { background: white; padding: 20px; border-radius: 8px; box-shadow: 0 4px 8px rgba(0,0,0,0.1); }
        .stat-card h3 { color: #2c3e50; font-size: 1.5em; margin-bottom: 5px; }
        .stat-card p { font-size: 1.2em; color: #7f8c8d; }
        .section-header { margin-top: 30px; margin-bottom: 15px; border-bottom: 2px solid #eee; padding-bottom: 5px; display: flex; justify-content: space-between; align-items: center; }
        .btn-success { background-color: #2ecc71; color: white; border: none; padding: 8px 15px; border-radius: 5px; cursor: pointer; text-decoration: none; font-size: 0.9em; transition: background 0.3s; }
        .btn-success:hover { background-color: #27ae60; }
        .btn-primary { background-color: #3498db; color: white; border: none; padding: 8px 15px; border-radius: 5px; cursor: pointer; text-decoration: none; font-size: 0.9em; transition: background 0.3s; }
        .btn-primary:hover { background-color: #2980b9; }
        .table-container { background: white; padding: 20px; border-radius: 0 0 8px 8px; box-shadow: 0 4px 8px rgba(0,0,0,0.1); overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 12px 15px; text-align: left; border-bottom: 1px solid #ddd; }
        th { background-color: #f2f2f2; font-weight: 600; }
        .status-pending { color: #f39c12; font-weight: bold; }
        .status-confirmed { color: #2ecc71; font-weight: bold; }
        .status-cancelled { color: #e74c3c; font-weight: bold; }
        .error-msg, .success-msg { padding: 15px; margin-bottom: 20px; border-radius: 5px; font-weight: bold; }
        .error-msg { background: #f8d7da; color: #721c24; border: 1px solid #f5c6cb; }
        .success-msg { background: #d4edda; color: #155724; border: 1px solid #c3e6cb; }
    </style>
</head>
<body>
    <div class="container">
        <div class="dashboard-header">
            <h1><?= $supplierName ?> Supplier Dashboard</h1>
            <p>Welcome, <?= htmlspecialchars($currentUser['full_name']) ?> | 
               <a href="inventory.php" style="color: #3498db; font-weight: 600;">📦 Manage Inventory</a> | 
               <a href="../public/logout.php" style="color: #ccc;">Logout</a>
            </p>
        </div>

        <?= $confirmationMessage ?>

        <div class="section-header">
            <h2>📦 Inventory (<?= count($inventory) ?> Books)</h2>
            <form method="get" style="display:inline;">
                <button type="submit" name="action" value="add" class="btn btn-primary">➕ Add New Book</button>
            </form>
        </div>
        <div class="table-container">
            <?php if (empty($inventory)): ?>
                <p>Your inventory is currently empty.</p>
            <?php else: ?>
                <table>
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Title</th>
                            <th>Author</th>
                            <th>Category</th>
                            <th>Price ($)</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($inventory as $book): ?>
                            <tr>
                                <td><?= $book['book_id'] ?></td>
                                <td><?= htmlspecialchars($book['title']) ?></td>
                                <td><?= htmlspecialchars($book['author']) ?></td>
                                <td><?= htmlspecialchars($book['category']) ?></td>
                                <td><?= number_format($book['price'], 2) ?></td>
                                <td>
                                    <form method="get" style="display:inline;">
                                        <input type="hidden" name="book_id" value="<?= $book['book_id'] ?>">
                                        <button type="submit" name="action" value="edit" class="btn btn-primary" style="background:#f39c12;">Edit</button>
                                        <button type="submit" name="action" value="delete" class="btn btn-primary" style="background:#e74c3c;" onclick="return confirm('Are you sure you want to delete this book?');">Delete</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>
        
        <div class="section-header">
            <h2>🛒 Recent Orders (Last 20)</h2>
        </div>
        <div class="table-container">
            <?php if (empty($orders)): ?>
                <p>You have no recent orders.</p>
            <?php else: ?>
                <table>
                    <thead>
                        <tr>
                            <th>Order ID</th>
                            <th>Date</th>
                            <th>Customer ID</th>
                            <th>Book Title</th>
                            <th>Price</th>
                            <th>Status</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($orders as $order): ?>
                            <tr>
                                <td><?= $order['oid'] ?></td>
                                <td><?= $order['order_date'] ?></td>
                                <td><?= $order['customer_id'] ?></td>
                                <td><?= htmlspecialchars($order['title']) ?></td>
                                <td>$<?= number_format($order['price'], 2) ?></td>
                                <td class="status-<?= strtolower($order['status']) ?>">
                                    <?= ucfirst($order['status']) ?>
                                </td>
                                <td>
                                    <?php if ($order['status'] == 'pending'): ?>
                                        <form method="POST" style="display:inline;">
                                            <input type="hidden" name="order_id" value="<?= $order['oid'] ?>">
                                            <button type="submit" name="confirm_order" class="btn btn-success">Confirm Order</button>
                                        </form>
                                    <?php else: ?>
                                        ---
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