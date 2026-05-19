<?php
require_once __DIR__ . '/../includes/auth.php';
requireLogin();
requireRole('supplier');

$currentUser = getCurrentUser();
$supplierName = $currentUser['supplier_name'];

// Database Connection (Dynamic based on supplier)
$dbFileName = strtolower($supplierName);
require_once __DIR__ . "/../suppliers/{$dbFileName}/db.php";
$connVarName = strtolower($supplierName) . 'Conn';
$conn = $$connVarName;

$book_id = (int)($_GET['book_id'] ?? 0);
$message = '';
$book = null;

// Fetch book to delete
$stmt = $conn->prepare("SELECT book_id, title, author, price FROM books WHERE book_id = ? AND supplier = ?");
$stmt->bind_param("is", $book_id, $supplierName);
$stmt->execute();
$result = $stmt->get_result();
$book = $result->fetch_assoc();

if (!$book) {
    $message = "<div class='alert alert-error'>❌ Book not found or you don't have permission to delete it.</div>";
}

// Handle confirmation
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $book && isset($_POST['confirm_delete'])) {
    $confirm = $_POST['confirm_delete'] ?? '';
    
    if ($confirm === 'yes') {
        // Use prepared statement
        $stmt = $conn->prepare("DELETE FROM books WHERE book_id = ? AND supplier = ?");
        $stmt->bind_param("is", $book_id, $supplierName);
        
        if ($stmt->execute()) {
            $message = "<div class='alert alert-success'>✅ Book deleted successfully!</div>";
            $book = null;
            // Redirect after 2 seconds
            echo "<script>setTimeout(function() { window.location.href = 'dashboard.php'; }, 2000);</script>";
        } else {
            $message = "<div class='alert alert-error'>❌ Error deleting book: " . htmlspecialchars($stmt->error) . "</div>";
        }
    } else {
        $message = "<div class='alert alert-info'>❌ Deletion cancelled. Redirecting...</div>";
        echo "<script>setTimeout(function() { window.location.href = 'dashboard.php'; }, 2000);</script>";
    }
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Delete Book</title>
    <link rel="stylesheet" href="../assets/css/global.css">
    <style>
        .container-center { max-width: 600px; margin: 50px auto; background: white; padding: 30px; border-radius: 8px; box-shadow: 0 4px 8px rgba(0,0,0,0.1); }
        .alert { padding: 15px; margin-bottom: 20px; border-radius: 5px; font-weight: bold; }
        .alert-success { background: #d4edda; color: #155724; border: 1px solid #c3e6cb; }
        .alert-error { background: #f8d7da; color: #721c24; border: 1px solid #f5c6cb; }
        .alert-info { background: #d1ecf1; color: #0c5460; border: 1px solid #bee5eb; }
        .book-details { background: #f7f7f7; padding: 15px; border-radius: 5px; margin-bottom: 20px; }
        .book-details p { margin: 10px 0; }
        .btn-group { display: flex; gap: 10px; margin-top: 20px; }
        .btn { padding: 10px 20px; border: none; border-radius: 5px; cursor: pointer; font-size: 1em; transition: 0.3s; }
        .btn-danger { background: #e74c3c; color: white; }
        .btn-danger:hover { background: #c0392b; }
        .btn-secondary { background: #95a5a6; color: white; }
        .btn-secondary:hover { background: #7f8c8d; }
        .warning { color: #e74c3c; font-weight: bold; font-size: 1.1em; }
    </style>
</head>
<body>
    <nav class="nav">
        <div class="container">
            <h2>📚 RakBooks</h2>
            <ul class="nav-links">
                <li><a href="dashboard.php">Supplier Dashboard</a></li>
                <li><a href="../public/logout.php">Logout</a></li>
            </ul>
        </div>
    </nav>

    <div class="container-center">
        <h1>🗑️ Delete Book</h1>
        <?= $message ?>
        
        <?php if ($book): ?>
            <div class="warning">⚠️ Are you sure you want to delete this book? This action cannot be undone!</div>
            
            <div class="book-details">
                <h3>Book Information</h3>
                <p><strong>ID:</strong> <?= $book['book_id'] ?></p>
                <p><strong>Title:</strong> <?= htmlspecialchars($book['title']) ?></p>
                <p><strong>Author:</strong> <?= htmlspecialchars($book['author']) ?></p>
                <p><strong>Price:</strong> $<?= number_format($book['price'], 2) ?></p>
            </div>
            
            <form method="POST">
                <div class="btn-group">
                    <button type="submit" name="confirm_delete" value="yes" class="btn btn-danger">🗑️ Yes, Delete This Book</button>
                    <button type="submit" name="confirm_delete" value="no" class="btn btn-secondary">❌ No, Cancel</button>
                </div>
            </form>
        <?php else: ?>
            <p>Book not found or already deleted. <a href="dashboard.php">Go back to dashboard</a></p>
        <?php endif; ?>
    </div>
</body>
</html>