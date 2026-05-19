<?php
require_once __DIR__ . '/../includes/auth.php';

requireLogin();
requireRole('supplier');

$currentUser = getCurrentUser();

// Map supplier usernames to database names
$supplierMap = [
    'banbury_supplier' => 'banbury',
    'cerebro_supplier' => 'cerebro',
    'plutonium_supplier' => 'plutonium',
    'banbury' => 'banbury',
    'cerebro' => 'cerebro',
    'plutonium' => 'plutonium',
    'Plutonium Manager' => 'plutonium',
    'Banbury Manager' => 'banbury',
    'Cerebro Manager' => 'cerebro'
];

$supplierName = $supplierMap[$currentUser['username']] ?? 'banbury'; // Default to banbury if not found
$message = '';

// Handle stock update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_stock'])) {
    $bookId = (int) $_POST['book_id'];
    $newStock = (int) $_POST['new_stock'];

    $wsdl = "http://localhost/RAKBooks/suppliers/" . $supplierName . "/service.wsdl";

    try {
        $client = new SoapClient($wsdl, ['cache_wsdl' => WSDL_CACHE_NONE]);
        $result = $client->updateStock($bookId, $newStock);
        $xml = simplexml_load_string($result);

        if ($xml->status == 'success') {
            $notified = (int) ($xml->notifications_sent ?? 0);
            $message = "<div class='alert alert-success'>✅ Stock updated! $notified customer(s) notified.</div>";
        } else {
            $message = "<div class='alert alert-error'>❌ " . htmlspecialchars((string) $xml->message) . "</div>";
        }
    } catch (Exception $e) {
        $message = "<div class='alert alert-error'>❌ Error: " . htmlspecialchars($e->getMessage()) . "</div>";
    }
}

// Fetch all books with stock info
$books = [];
try {
    $conn = new mysqli("localhost", "root", "", $supplierName);
    if ($conn->connect_error) {
        throw new Exception("Database connection failed");
    }

    $result = $conn->query("SELECT book_id, title, author, price, stock, category FROM books ORDER BY title");
    while ($row = $result->fetch_assoc()) {
        $books[] = $row;
    }
    $conn->close();
} catch (Exception $e) {
    $message = "<div class='alert alert-error'>❌ Error loading inventory: " . htmlspecialchars($e->getMessage()) . "</div>";
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Inventory Management - <?= ucfirst($supplierName) ?></title>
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
            margin-bottom: 10px;
        }

        .subtitle {
            color: #7f8c8d;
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

        .stats {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .stat-card {
            background: white;
            padding: 20px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.08);
        }

        .stat-value {
            font-size: 2em;
            font-weight: 700;
            color: #2c3e50;
        }

        .stat-label {
            color: #7f8c8d;
            margin-top: 5px;
        }

        .inventory-table {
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
            padding: 15px;
            text-align: left;
        }

        th {
            font-weight: 600;
        }

        tbody tr {
            border-bottom: 1px solid #ecf0f1;
        }

        tbody tr:hover {
            background: #f8f9fa;
        }

        .stock-badge {
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 0.9em;
            font-weight: 600;
        }

        .stock-high {
            background: #d4edda;
            color: #155724;
        }

        .stock-medium {
            background: #fff3cd;
            color: #856404;
        }

        .stock-low {
            background: #f8d7da;
            color: #721c24;
        }

        .stock-input {
            width: 80px;
            padding: 8px;
            border: 2px solid #e1e8ed;
            border-radius: 6px;
            text-align: center;
        }

        .btn {
            padding: 8px 15px;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-weight: 600;
            transition: all 0.3s;
        }

        .btn-update {
            background: #3498db;
            color: white;
        }

        .btn-update:hover {
            background: #2980b9;
        }

        .search-box {
            margin-bottom: 20px;
        }

        .search-box input {
            width: 100%;
            max-width: 400px;
            padding: 12px;
            border: 2px solid #e1e8ed;
            border-radius: 8px;
            font-size: 1em;
        }
    </style>
</head>

<body>
    <?php include __DIR__ . '/../includes/navbar.php'; ?>

    <div class="container">
        <h1>📦 Inventory Management</h1>
        <p class="subtitle">Supplier: <?= ucfirst($supplierName) ?></p>

        <?= $message ?>

        <?php
        $totalBooks = count($books);
        $inStock = count(array_filter($books, fn($b) => $b['stock'] > 5));
        $lowStock = count(array_filter($books, fn($b) => $b['stock'] > 0 && $b['stock'] <= 5));
        $outOfStock = count(array_filter($books, fn($b) => $b['stock'] == 0));
        ?>

        <div class="stats">
            <div class="stat-card">
                <div class="stat-value"><?= $totalBooks ?></div>
                <div class="stat-label">Total Books</div>
            </div>
            <div class="stat-card">
                <div class="stat-value" style="color: #27ae60;"><?= $inStock ?></div>
                <div class="stat-label">In Stock</div>
            </div>
            <div class="stat-card">
                <div class="stat-value" style="color: #f39c12;"><?= $lowStock ?></div>
                <div class="stat-label">Low Stock</div>
            </div>
            <div class="stat-card">
                <div class="stat-value" style="color: #e74c3c;"><?= $outOfStock ?></div>
                <div class="stat-label">Out of Stock</div>
            </div>
        </div>

        <div class="search-box">
            <input type="text" id="searchInput" placeholder="🔍 Search books by title or author..."
                onkeyup="filterTable()">
        </div>

        <div class="inventory-table">
            <table id="inventoryTable">
                <thead>
                    <tr>
                        <th>Book ID</th>
                        <th>Title</th>
                        <th>Author</th>
                        <th>Category</th>
                        <th>Price</th>
                        <th>Stock Status</th>
                        <th>Current Stock</th>
                        <th>Update Stock</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($books as $book): ?>
                        <tr>
                            <td><?= $book['book_id'] ?></td>
                            <td><strong><?= htmlspecialchars($book['title']) ?></strong></td>
                            <td><?= htmlspecialchars($book['author']) ?></td>
                            <td><?= htmlspecialchars($book['category']) ?></td>
                            <td>$<?= number_format($book['price'], 2) ?></td>
                            <td>
                                <?php if ($book['stock'] > 5): ?>
                                    <span class="stock-badge stock-high">✅ In Stock</span>
                                <?php elseif ($book['stock'] > 0): ?>
                                    <span class="stock-badge stock-medium">⚠️ Low Stock</span>
                                <?php else: ?>
                                    <span class="stock-badge stock-low">❌ Out of Stock</span>
                                <?php endif; ?>
                            </td>
                            <td style="text-align: center; font-weight: 700; font-size: 1.2em;">
                                <?= $book['stock'] ?>
                            </td>
                            <td>
                                <form method="POST" style="display: flex; gap: 10px; align-items: center;">
                                    <input type="hidden" name="book_id" value="<?= $book['book_id'] ?>">
                                    <input type="number" name="new_stock" class="stock-input" value="<?= $book['stock'] ?>"
                                        min="0" max="9999">
                                    <button type="submit" name="update_stock" class="btn btn-update">Update</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <script>
        function filterTable() {
            const input = document.getElementById('searchInput');
            const filter = input.value.toLowerCase();
            const table = document.getElementById('inventoryTable');
            const rows = table.getElementsByTagName('tr');

            for (let i = 1; i < rows.length; i++) {
                const title = rows[i].getElementsByTagName('td')[1];
                const author = rows[i].getElementsByTagName('td')[2];

                if (title && author) {
                    const titleText = title.textContent || title.innerText;
                    const authorText = author.textContent || author.innerText;

                    if (titleText.toLowerCase().indexOf(filter) > -1 || authorText.toLowerCase().indexOf(filter) > -1) {
                        rows[i].style.display = '';
                    } else {
                        rows[i].style.display = 'none';
                    }
                }
            }
        }
    </script>
</body>

</html>