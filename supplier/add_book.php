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

$message = '';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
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
        $stmt = $conn->prepare("INSERT INTO books (title, author, price, category, supplier, image_url) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("ssdsss", $title, $author, $price, $category, $supplierName, $image_url);
        
        if ($stmt->execute()) {
            $message = "<div class='alert alert-success'>✅ Book added successfully! Book ID: " . $stmt->insert_id . "</div>";
            // Clear form
            $title = $author = $price = $category = $image_url = '';
        } else {
            $message = "<div class='alert alert-error'>❌ Error adding book: " . htmlspecialchars($stmt->error) . "</div>";
        }
    }
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Add Book</title>
    <link rel="stylesheet" href="../assets/css/global.css">
    <style>
        .form-container { max-width: 600px; margin: 30px auto; background: white; padding: 30px; border-radius: 8px; box-shadow: 0 4px 8px rgba(0,0,0,0.1); }
        .form-group { margin-bottom: 20px; }
        label { display: block; margin-bottom: 5px; font-weight: bold; color: #2c3e50; }
        input, textarea { width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 5px; font-size: 1em; box-sizing: border-box; }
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
        small { display: block; margin-top: 5px; color: #7f8c8d; font-size: 0.9em; }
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
        <h1>➕ Add New Book</h1>
        <?= $message ?>
        
        <form method="POST">
            <div class="form-group">
                <label for="title">Book Title *</label>
                <input type="text" id="title" name="title" value="<?= htmlspecialchars($title ?? '') ?>" required>
                <small>Enter the full title of the book</small>
            </div>
            
            <div class="form-group">
                <label for="author">Author *</label>
                <input type="text" id="author" name="author" value="<?= htmlspecialchars($author ?? '') ?>" required>
                <small>Enter author's full name</small>
            </div>
            
            <div class="form-group">
                <label for="price">Price ($) *</label>
                <input type="number" id="price" name="price" step="0.01" min="0.01" value="<?= $price ?? '' ?>" required>
                <small>Price must be greater than $0.00</small>
            </div>
            
            <div class="form-group">
                <label for="category">Category *</label>
                <input type="text" id="category" name="category" value="<?= htmlspecialchars($category ?? '') ?>" required>
                <small>e.g., Fiction, Science, History, Technology</small>
            </div>
            
            <div class="form-group">
                <label for="image_url">Image URL</label>
                <input type="text" id="image_url" name="image_url" value="<?= htmlspecialchars($image_url ?? '') ?>" placeholder="https://example.com/book-cover.jpg">
                <small>Enter complete URL to book cover image. Leave blank for placeholder.</small>
            </div>
            
            <div class="btn-group">
                <button type="submit" class="btn btn-primary">✅ Add Book</button>
                <a href="dashboard.php" class="btn btn-secondary">❌ Cancel</a>
            </div>
        </form>
    </div>
</body>
</html>