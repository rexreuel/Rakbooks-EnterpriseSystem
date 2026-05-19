<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/aggregator.php';

// Allow both logged-in and guest users
if (isset($_SESSION['user_id'])) {
    $currentUser = getCurrentUser();
    $isLoggedIn = true;
} else {
    $isLoggedIn = false;
    $currentUser = null;
}

// Handle Add to Cart
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_to_cart']) && $isLoggedIn) {
    require_once __DIR__ . '/../includes/cart.php';
    $bookId = (int) $_POST['book_id'];
    $supplier = $_POST['supplier'];
    $quantity = (int) ($_POST['quantity'] ?? 1);

    if (addToCart($currentUser['user_id'], $bookId, $supplier, $quantity)) {
        $message = "<div class='alert alert-success'>✅ Added to cart successfully!</div>";
    } else {
        $message = "<div class='alert alert-error'>❌ Failed to add to cart</div>";
    }
}

// Get search parameters
$srchkey = $_GET['srchkey'] ?? '';
$category = $_GET['category'] ?? '';
$author = $_GET['author'] ?? '';
$minPrice = isset($_GET['minPrice']) && $_GET['minPrice'] !== '' ? (float) $_GET['minPrice'] : null;
$maxPrice = isset($_GET['maxPrice']) && $_GET['maxPrice'] !== '' ? (float) $_GET['maxPrice'] : null;

$allBooks = [];
$message = $message ?? '';

// AUTO-LOAD ALL BOOKS ON PAGE LOAD
try {
    $allBooks = searchBooksAcrossSuppliers($srchkey, $category, $author, $minPrice, $maxPrice);

    if (empty($allBooks) && ($srchkey !== '' || $category !== '' || $author !== '' || $minPrice !== null || $maxPrice !== null)) {
        $message = "<div class='alert alert-info'>ℹ️ No books found matching your search criteria.</div>";
    }
} catch (Exception $e) {
    $message = "<div class='alert alert-error'>❌ Search error: " . htmlspecialchars($e->getMessage()) . "</div>";
    error_log("Search error: " . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>📚 RAKBooks - Multi-Supplier Book Store</title>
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
            max-width: 1200px;
            margin: 0 auto;
            padding: 20px;
        }

        .search-section {
            background: white;
            padding: 25px;
            border-radius: 10px;
            margin-bottom: 30px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.08);
        }

        .search-section h2 {
            color: #2c3e50;
            margin-bottom: 20px;
        }

        .search-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
            margin-bottom: 20px;
        }

        .form-group {
            display: flex;
            flex-direction: column;
        }

        label {
            font-weight: 600;
            margin-bottom: 5px;
            color: #2c3e50;
            font-size: 0.9em;
        }

        input {
            padding: 10px;
            border: 2px solid #e1e8ed;
            border-radius: 6px;
            font-size: 1em;
            transition: border-color 0.3s;
        }

        input:focus {
            outline: none;
            border-color: #3498db;
        }

        .search-btn {
            background: linear-gradient(135deg, #3498db 0%, #2980b9 100%);
            color: white;
            padding: 12px 30px;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-size: 1em;
            font-weight: 600;
            transition: transform 0.2s;
        }

        .search-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(52, 152, 219, 0.3);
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
            border: 1px solid #c3e6cb;
        }

        .alert-error {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }

        .alert-info {
            background: #d1ecf1;
            color: #0c5460;
            border: 1px solid #bee5eb;
        }

        .results-section h3 {
            color: #2c3e50;
            margin-bottom: 20px;
            font-size: 1.5em;
        }

        .books-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(240px, 1fr));
            gap: 25px;
        }

        .book-card {
            background: white;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.08);
            overflow: hidden;
            transition: transform 0.3s ease, box-shadow 0.3s ease;
            display: flex;
            flex-direction: column;
            position: relative;
            text-decoration: none;
            color: inherit;
        }

        .book-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 5px 20px rgba(0, 0, 0, 0.12);
        }

        .book-link-wrapper {
            display: block;
            text-decoration: none;
            color: inherit;
            height: 100%;
        }

        .book-image {
            width: 100%;
            height: 280px;
            background: #f0f0f0;
            display: flex;
            align-items: center;
            justify-content: center;
            overflow: hidden;
            position: relative;
        }

        .book-image img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .stock-badge {
            position: absolute;
            top: 10px;
            right: 10px;
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 0.85em;
            font-weight: 600;
        }

        .stock-in {
            background: #2ecc71;
            color: white;
        }

        .stock-low {
            background: #f39c12;
            color: white;
        }

        .stock-out {
            background: #e74c3c;
            color: white;
        }

        .book-info {
            padding: 15px;
        }

        .book-title {
            font-weight: 700;
            color: #2c3e50;
            margin-bottom: 5px;
            font-size: 1.1em;
            min-height: 50px;
        }

        .book-author {
            color: #7f8c8d;
            font-size: 0.9em;
            margin-bottom: 8px;
        }

        .book-category {
            display: inline-block;
            background: #ecf0f1;
            color: #2c3e50;
            padding: 4px 10px;
            border-radius: 4px;
            font-size: 0.8em;
            margin-bottom: 10px;
        }

        .rating-stars {
            color: #f39c12;
            margin-bottom: 10px;
            font-size: 0.9em;
        }

        .rating-stars .count {
            color: #95a5a6;
            font-size: 0.85em;
            margin-left: 5px;
        }

        .book-footer {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-top: 10px;
            padding-top: 10px;
            border-top: 1px solid #ecf0f1;
        }

        .book-price {
            font-weight: 700;
            color: #27ae60;
            font-size: 1.3em;
        }

        .book-supplier {
            font-size: 0.8em;
            color: #7f8c8d;
        }

        .book-actions {
            margin-top: 10px;
        }

        .btn {
            padding: 10px 15px;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-size: 0.9em;
            font-weight: 600;
            transition: all 0.3s;
            text-decoration: none;
            display: inline-block;
            text-align: center;
        }

        .btn-cart {
            background: #3498db;
            color: white;
            width: 100%;
        }

        .btn-cart:hover {
            background: #2980b9;
        }

        .btn-reserve {
            background: #9b59b6;
            color: white;
            width: 100%;
        }

        .btn-reserve:hover {
            background: #8e44ad;
        }

        .btn-login {
            background: #95a5a6;
            color: white;
            width: 100%;
        }

        .btn-login:hover {
            background: #7f8c8d;
        }

        .qty-selector {
            display: flex;
            align-items: center;
            gap: 8px;
            margin-bottom: 8px;
        }

        .qty-selector label {
            margin: 0;
            font-size: 0.85em;
        }

        .qty-selector input {
            width: 60px;
            padding: 5px;
            text-align: center;
        }

        footer {
            background: #2c3e50;
            color: white;
            text-align: center;
            padding: 20px;
            margin-top: 40px;
        }
    </style>
</head>

<body>
    <?php include __DIR__ . '/../includes/navbar.php'; ?>

    <div class="container">
        <div class="search-section">
            <h2>🔍 Search & Filter Books</h2>
            <form method="GET" action="index.php">
                <div class="search-grid">
                    <div class="form-group">
                        <label for="srchkey">Keyword</label>
                        <input type="text" id="srchkey" name="srchkey" value="<?= htmlspecialchars($srchkey) ?>"
                            placeholder="Title or Author...">
                    </div>

                    <div class="form-group">
                        <label for="category">Category</label>
                        <input type="text" id="category" name="category" value="<?= htmlspecialchars($category) ?>"
                            placeholder="e.g., Fiction, Science...">
                    </div>

                    <div class="form-group">
                        <label for="author">Author</label>
                        <input type="text" id="author" name="author" value="<?= htmlspecialchars($author) ?>"
                            placeholder="Author name...">
                    </div>

                    <div class="form-group">
                        <label for="minPrice">Min Price ($)</label>
                        <input type="number" id="minPrice" name="minPrice" step="0.01" min="0"
                            value="<?= $minPrice ?? '' ?>" placeholder="0.00">
                    </div>

                    <div class="form-group">
                        <label for="maxPrice">Max Price ($)</label>
                        <input type="number" id="maxPrice" name="maxPrice" step="0.01" min="0"
                            value="<?= $maxPrice ?? '' ?>" placeholder="1000.00">
                    </div>
                </div>

                <button type="submit" name="search" class="search-btn">🔍 Search Books</button>
            </form>
        </div>

        <?= $message ?>

        <div class="results-section">
            <h3>📚 Available Books (<?= count($allBooks) ?> found)</h3>

            <?php if (empty($allBooks)): ?>
                <div style="text-align: center; padding: 60px; background: white; border-radius: 10px;">
                    <p style="color: #7f8c8d; font-size: 1.2em;">No books available at the moment.</p>
                </div>
            <?php else: ?>
                <div class="books-grid">
                    <?php foreach ($allBooks as $book): ?>
                        <div class="book-card">
                            <!-- Clickable Image -->
                            <a href="book_details.php?book_id=<?= $book['book_id'] ?>&supplier=<?= urlencode($book['supplier']) ?>"
                                class="book-link-wrapper" style="display: block; text-decoration: none; color: inherit;">
                                <div class="book-image">
                                    <img src="<?= htmlspecialchars($book['image_url'] ?? 'https://via.placeholder.com/200x300?text=' . urlencode(substr($book['title'], 0, 20))) ?>"
                                        alt="<?= htmlspecialchars($book['title']) ?>"
                                        onerror="this.src='https://via.placeholder.com/200x300?text=No+Image'">
                                    <?php if ($book['stock'] > 10): ?>
                                        <span class="stock-badge stock-in">In Stock</span>
                                    <?php elseif ($book['stock'] > 0): ?>
                                        <span class="stock-badge stock-low">Only <?= $book['stock'] ?> left</span>
                                    <?php else: ?>
                                        <span class="stock-badge stock-out">Out of Stock</span>
                                    <?php endif; ?>
                                </div>
                            </a>

                            <div class="book-info">
                                <!-- Clickable Title -->
                                <div class="book-title" title="<?= htmlspecialchars($book['title']) ?>">
                                    <a href="book_details.php?book_id=<?= $book['book_id'] ?>&supplier=<?= urlencode($book['supplier']) ?>"
                                        style="color: #2c3e50; text-decoration: none;">
                                        <?= htmlspecialchars($book['title']) ?>
                                    </a>
                                </div>

                                <div class="book-author">
                                    by <?= htmlspecialchars($book['author']) ?>
                                </div>

                                <div class="book-category">
                                    <?= htmlspecialchars($book['category']) ?>
                                </div>

                                <div class="rating-stars">
                                    <?php
                                    $rating = $book['avg_rating'];
                                    for ($i = 1; $i <= 5; $i++) {
                                        echo $i <= $rating ? '⭐' : '☆';
                                    }
                                    ?>
                                    <span class="count">(<?= $book['rating_count'] ?>)</span>
                                </div>

                                <div class="book-footer">
                                    <div class="book-price">
                                        $<?= number_format($book['price'], 2) ?>
                                    </div>
                                    <div class="book-supplier">
                                        <?= htmlspecialchars($book['supplier']) ?>
                                    </div>
                                </div>

                                <div class="book-actions">
                                    <?php if ($isLoggedIn && $currentUser['role'] === 'customer'): ?>
                                        <?php if ($book['stock'] > 0): ?>
                                            <form method="POST" style="margin: 0;">
                                                <input type="hidden" name="book_id" value="<?= $book['book_id'] ?>">
                                                <input type="hidden" name="supplier" value="<?= $book['supplier'] ?>">
                                                <div class="qty-selector" style="visibility: hidden; height: 0; margin: 0; padding: 0;">
                                                    <input type="number" name="quantity" value="1">
                                                </div>
                                                <div style="display: flex; gap: 8px;">
                                                    <button type="submit" name="add_to_cart" class="btn btn-cart"
                                                        style="flex: 1; padding: 10px; font-size: 0.9em;">
                                                        🛒 Add to Cart
                                                    </button>
                                                    <a href="book_details.php?book_id=<?= $book['book_id'] ?>&supplier=<?= urlencode($book['supplier']) ?>"
                                                        class="btn btn-buy"
                                                        style="flex: 1; background: #2ecc71; text-decoration: none; display: flex; align-items: center; justify-content: center; padding: 10px; font-size: 0.9em; color: white; border-radius: 8px;">
                                                        ⚡ Buy Now
                                                    </a>
                                                </div>
                                            </form>
                                        <?php else: ?>
                                            <a href="../customer/reservations.php?book_id=<?= $book['book_id'] ?>&supplier=<?= urlencode($book['supplier']) ?>"
                                                class="btn btn-reserve">
                                                🔖 Reserve Book
                                            </a>
                                        <?php endif; ?>
                                    <?php elseif (!$isLoggedIn): ?>
                                        <a href="auth.php" class="btn btn-login">
                                            🔐 Login to Order
                                        </a>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <footer>
        <p>&copy; 2025 RAKBooks - Multi-Supplier Book Distribution System | Banbury • Cerebro • Plutonium</p>
    </footer>
</body>

</html>