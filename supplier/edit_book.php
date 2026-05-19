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

// Fetch existing book
$stmt = $conn->prepare("SELECT book_id, title, author, price, category, image_url FROM books WHERE book_id = ? AND supplier = ?");
$stmt->bind_param("is", $book_id, $supplierName);
$stmt->execute();
$result = $stmt->get_result();
$book = $result->fetch_assoc();

if (!$book) {
    $message = "<div class='alert alert-error'>❌ Book not found or you don't have permission to edit it.</div>";
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $book) {
    $title = $_POST['title'] ?? '';
    $author = $_POST['author'] ?? '';
    $price = (float)($_POST['price'] ?? 0);
    $category = $_POST['category'] ?? '';
    $image_url = $_POST['image_url'] ?? '';
    
    // Validation
    if (!$title || !$author || $price <= 0 || !$category) {
        $message = "<div class='alert alert-error'>❌ All fields are required and price must be greater than 0.</div>";
    } else {
        // Use prepared statement to prevent SQL injection
        $stmt = $conn->prepare("UPDATE books SET title = ?, author = ?, price = ?, category = ?, image_url = ? WHERE book_id = ? AND supplier = ?");
        $stmt->bind_param("ssdssis", $title, $author, $price, $category, $image_url, $book_id, $supplierName);
        
        if ($stmt->execute()) {
            $message = "<div class='alert alert-success'>✅ Book updated successfully!</div>";
            // Refresh book data
            $stmt = $conn->prepare("SELECT book_id, title, author, price, category, image_url FROM books WHERE book_id = ? AND supplier = ?");
            $stmt->bind_param("is", $book_id, $supplierName);
            $stmt->execute();
            $result = $stmt->get_result();
            $book = $result->fetch_assoc();
        } else {
            $message = "<div class='alert alert-error'>❌ Error updating book: " . htmlspecialchars($stmt->error) . "</div>";
        }
    }
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Edit Book</title>
    <link rel="stylesheet" href="../assets/css/global.css">
    <style>
        .form-container { max-width: 600px; margin: 30px auto; background: white; padding: 30px; border-radius: 8px; box-shadow: 0 4px 8px rgba(0,0,0,0.1); }
        .form-group { margin-bottom: 20px; }
        label { display: block; margin-bottom: 5px; font-weight: bold; color: #2c3e50; }
        input, textarea { width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 5px; font-size: 1em; }
        textarea { resize: vertical; min-height: 80px; }
        .btn-group { display: flex; gap: 10px; margin-top: 20px; }
        .btn { padding: 10px 20px; border: none; border-radius: 5px; cursor: pointer; font-size: 1em; transition: 0.3s; }
        .btn-primary { background: #3498db; color: white; }
        .btn-primary:hover { background: #2980b9; }
        .btn-secondary { background: #95a5a6; color: white; }
        .btn-secondary:hover { background: #7f8c8d; }
        .alert { padding: 15px; margin-bottom: 20px; border-radius: 5px; font-weight: bold; }
        .alert-success { background: #d4edda; color: #155724; border: 1px solid #c3e6cb; }
        .alert-error { background: #f8d7da; color: #721c24; border: 1px solid #f5c6cb; }
        .image-preview { margin-top: 15px; text-align: center; }
        .image-preview img { max-width: 200px; max-height: 250px; border-radius: 5px; }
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

    <div class="form-container">
        <h1>Edit Book</h1>
        <?= $message ?>
        
        <?php if ($book): ?>
            <form method="POST">
                <div class="form-group">
                    <label for="title">Book Title *</label>
                    <input type="text" id="title" name="title" value="<?= htmlspecialchars($book['title']) ?>" required>
                </div>
                
                <div class="form-group">
                    <label for="author">Author *</label>
                    <input type="text" id="author" name="author" value="<?= htmlspecialchars($book['author']) ?>" required>
                </div>
                
                <div class="form-group">
                    <label for="price">Price ($) *</label>
                    <input type="number" id="price" name="price" step="0.01" min="0.01" value="<?= $book['price'] ?>" required>
                </div>
                
                <div class="form-group">
                    <label for="category">Category *</label>
                    <input type="text" id="category" name="category" value="<?= htmlspecialchars($book['category']) ?>" required>
                </div>
                
                <div class="form-group">
                    <label for="image_url">Image URL</label>
                    <input type="text" id="image_url" name="image_url" value="<?= htmlspecialchars($book['image_url'] ?? '') ?>" placeholder="https://example.com/book.jpg">
                    <small style="color: #7f8c8d;">Enter full URL of book cover image</small>
                </div>
                
                <?php if ($book['image_url']): ?>
                    <div class="image-preview">
                        <p><strong>Current Image Preview:</strong></p>
                        <img src="<?= htmlspecialchars($book['image_url']) ?>" alt="Book Cover" onerror="this.src='https://via.placeholder.com/200x300?text=Invalid+Image'">
                    </div>
                <?php endif; ?>
                
                <div class="btn-group">
                    <button type="submit" class="btn btn-primary">💾 Update Book</button>
                    <a href="dashboard.php" class="btn btn-secondary">❌ Cancel</a>
                </div>
            </form>
        <?php else: ?>
            <p>Unable to load book for editing. <a href="dashboard.php">Go back to dashboard</a></p>
        <?php endif; ?>
    </div>
</body>
</html>