<?php
require_once __DIR__ . '/../includes/auth.php';

requireLogin();
requireRole('admin');

$currentUser = getCurrentUser();
$message = '';

// Fetch inventory from all suppliers
$suppliers = ['banbury', 'cerebro', 'plutonium'];
$allInventory = [];
$stats = [
    'total_books' => 0,
    'total_stock' => 0,
    'in_stock' => 0,
    'low_stock' => 0,
    'out_of_stock' => 0
];

foreach ($suppliers as $supplier) {
    try {
        $conn = new mysqli("localhost", "root", "", $supplier);
        if ($conn->connect_error) {
            continue;
        }

        $result = $conn->query("SELECT book_id, title, author, price, stock, category, supplier FROM books ORDER BY title");
        while ($row = $result->fetch_assoc()) {
            $allInventory[] = $row;
            $stats['total_books']++;
            $stats['total_stock'] += $row['stock'];

            if ($row['stock'] > 5)
                $stats['in_stock']++;
            elseif ($row['stock'] > 0)
                $stats['low_stock']++;
            else
                $stats['out_of_stock']++;
        }
        $conn->close();
    } catch (Exception $e) {
        error_log("Error loading inventory from $supplier: " . $e->getMessage());
    }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin - Inventory Overview</title>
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
            text-align: center;
        }

        .stat-value {
            font-size: 2.5em;
            font-weight: 700;
            color: #2c3e50;
        }

        .stat-label {
            color: #7f8c8d;
            margin-top: 5px;
            font-size: 0.9em;
        }

        .filters {
            background: white;
            padding: 20px;
            border-radius: 10px;
            margin-bottom: 20px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.08);
        }

        .filter-group {
            display: flex;
            gap: 15px;
            align-items: center;
            flex-wrap: wrap;
        }

        .filter-group input,
        .filter-group select {
            padding: 10px;
            border: 2px solid #e1e8ed;
            border-radius: 6px;
        }

        .filter-group input {
            flex: 1;
            min-width: 250px;
        }

        .filter-group select {
            min-width: 150px;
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
            position: sticky;
            top: 0;
        }

        th,
        td {
            padding: 12px;
            text-align: left;
        }

        th {
            font-weight: 600;
            font-size: 0.9em;
        }

        tbody tr {
            border-bottom: 1px solid #ecf0f1;
        }

        tbody tr:hover {
            background: #f8f9fa;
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
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 0.85em;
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

        .stock-value {
            font-weight: 700;
            font-size: 1.1em;
            text-align: center;
        }

        .export-btn {
            background: #27ae60;
            color: white;
            padding: 10px 20px;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-weight: 600;
        }

        .export-btn:hover {
            background: #229954;
        }
    </style>
</head>

<body>
    <?php include __DIR__ . '/../includes/navbar.php'; ?>

    <div class="container">
        <h1>📊 Inventory Overview - All Suppliers</h1>
        <p class="subtitle">Real-time inventory monitoring across Banbury, Cerebro, and Plutonium</p>

        <div class="stats">
            <div class="stat-card">
                <div class="stat-value"><?= $stats['total_books'] ?></div>
                <div class="stat-label">Total Books</div>
            </div>
            <div class="stat-card">
                <div class="stat-value"><?= number_format($stats['total_stock']) ?></div>
                <div class="stat-label">Total Stock Units</div>
            </div>
            <div class="stat-card">
                <div class="stat-value" style="color: #27ae60;"><?= $stats['in_stock'] ?></div>
                <div class="stat-label">In Stock (>5)</div>
            </div>
            <div class="stat-card">
                <div class="stat-value" style="color: #f39c12;"><?= $stats['low_stock'] ?></div>
                <div class="stat-label">Low Stock (1-5)</div>
            </div>
            <div class="stat-card">
                <div class="stat-value" style="color: #e74c3c;"><?= $stats['out_of_stock'] ?></div>
                <div class="stat-label">Out of Stock</div>
            </div>
        </div>

        <div class="filters">
            <div class="filter-group">
                <input type="text" id="searchInput" placeholder="🔍 Search by title or author..."
                    onkeyup="filterTable()">
                <select id="supplierFilter" onchange="filterTable()">
                    <option value="">All Suppliers</option>
                    <option value="Banbury">Banbury</option>
                    <option value="Cerebro">Cerebro</option>
                    <option value="Plutonium">Plutonium</option>
                </select>
                <select id="stockFilter" onchange="filterTable()">
                    <option value="">All Stock Levels</option>
                    <option value="high">In Stock (>5)</option>
                    <option value="low">Low Stock (1-5)</option>
                    <option value="out">Out of Stock</option>
                </select>
            </div>
        </div>

        <div class="inventory-table">
            <table id="inventoryTable">
                <thead>
                    <tr>
                        <th>Supplier</th>
                        <th>Book ID</th>
                        <th>Title</th>
                        <th>Author</th>
                        <th>Category</th>
                        <th>Price</th>
                        <th>Stock</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($allInventory as $book): ?>
                        <tr data-supplier="<?= $book['supplier'] ?>" data-stock="<?= $book['stock'] ?>">
                            <td>
                                <span class="supplier-badge supplier-<?= strtolower($book['supplier']) ?>">
                                    <?= htmlspecialchars($book['supplier']) ?>
                                </span>
                            </td>
                            <td><?= $book['book_id'] ?></td>
                            <td><strong><?= htmlspecialchars($book['title']) ?></strong></td>
                            <td><?= htmlspecialchars($book['author']) ?></td>
                            <td><?= htmlspecialchars($book['category']) ?></td>
                            <td>$<?= number_format($book['price'], 2) ?></td>
                            <td class="stock-value"><?= $book['stock'] ?></td>
                            <td>
                                <?php if ($book['stock'] > 5): ?>
                                    <span class="stock-badge stock-high">✅ In Stock</span>
                                <?php elseif ($book['stock'] > 0): ?>
                                    <span class="stock-badge stock-medium">⚠️ Low</span>
                                <?php else: ?>
                                    <span class="stock-badge stock-low">❌ Out</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <script>
        function filterTable() {
            const searchInput = document.getElementById('searchInput').value.toLowerCase();
            const supplierFilter = document.getElementById('supplierFilter').value;
            const stockFilter = document.getElementById('stockFilter').value;
            const table = document.getElementById('inventoryTable');
            const rows = table.getElementsByTagName('tr');

            for (let i = 1; i < rows.length; i++) {
                const row = rows[i];
                const supplier = row.getAttribute('data-supplier');
                const stock = parseInt(row.getAttribute('data-stock'));
                const title = row.getElementsByTagName('td')[2].textContent.toLowerCase();
                const author = row.getElementsByTagName('td')[3].textContent.toLowerCase();

                let showRow = true;

                // Search filter
                if (searchInput && !title.includes(searchInput) && !author.includes(searchInput)) {
                    showRow = false;
                }

                // Supplier filter
                if (supplierFilter && supplier !== supplierFilter) {
                    showRow = false;
                }

                // Stock filter
                if (stockFilter === 'high' && stock <= 5) showRow = false;
                if (stockFilter === 'low' && (stock === 0 || stock > 5)) showRow = false;
                if (stockFilter === 'out' && stock > 0) showRow = false;

                row.style.display = showRow ? '' : 'none';
            }
        }
    </script>
</body>

</html>