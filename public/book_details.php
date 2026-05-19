<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/aggregator.php';

$bookId = $_GET['book_id'] ?? 0;
$supplier = $_GET['supplier'] ?? '';

if (!$bookId || !$supplier) {
    header("Location: index.php");
    exit;
}

$isLoggedIn = isset($_SESSION['user_id']);
$currentUser = $isLoggedIn ? getCurrentUser() : null;
$message = '';

// Handle rating submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_rating']) && $isLoggedIn) {
    $rating = (int) $_POST['rating'];
    $review = $_POST['review'] ?? '';

    $wsdl = "http://localhost/RAKBooks/suppliers/" . strtolower($supplier) . "/service.wsdl";

    try {
        $client = new SoapClient($wsdl, ['cache_wsdl' => WSDL_CACHE_NONE]);
        $result = $client->addRating($bookId, $currentUser['user_id'], $rating, $review);
        $xml = simplexml_load_string($result);

        if ($xml->status == 'success') {
            $message = "<div class='alert alert-success'>✅ Thank you for your rating!</div>";
        } else {
            $message = "<div class='alert alert-error'>❌ " . htmlspecialchars((string) $xml->message) . "</div>";
        }
    } catch (Exception $e) {
        $message = "<div class='alert alert-error'>❌ Error: " . htmlspecialchars($e->getMessage()) . "</div>";
    }
}

// Handle add to cart
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_to_cart']) && $isLoggedIn) {
    require_once __DIR__ . '/../includes/cart.php';
    $quantity = (int) ($_POST['quantity'] ?? 1);

    if (addToCart($currentUser['user_id'], $bookId, $supplier, $quantity)) {
        $message = "<div class='alert alert-success'>✅ Added to cart!</div>";
    }
}

// Get book details
$bookDetails = getBookDetailsFromSupplier($bookId, $supplier);

if ($bookDetails['status'] !== 'success') {
    header("Location: index.php");
    exit;
}

$book = $bookDetails['book'];

// Get ratings
$wsdl = "http://localhost/RAKBooks/suppliers/" . strtolower($supplier) . "/service.wsdl";
$ratings = [];
$avgRating = 0;
$ratingCount = 0;

try {
    $client = new SoapClient($wsdl, ['cache_wsdl' => WSDL_CACHE_NONE]);

    // Get average rating
    $avgResult = $client->getAverageRating($bookId);
    $avgXml = simplexml_load_string($avgResult);
    $avgRating = (float) $avgXml->average_rating;
    $ratingCount = (int) $avgXml->rating_count;

    // Get all ratings
    $ratingsResult = $client->getBookRatings($bookId);
    $ratingsXml = simplexml_load_string($ratingsResult);

    if ($ratingsXml && $ratingsXml->rating) {
        foreach ($ratingsXml->rating as $r) {
            $ratings[] = [
                'rating' => (int) $r->rating,
                'review' => (string) $r->review,
                'customer_name' => (string) $r->customer_name,
                'created_at' => (string) $r->created_at
            ];
        }
    }
} catch (Exception $e) {
    error_log("Error fetching ratings: " . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($book['title']) ?> - RAKBooks</title>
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

        .book-main {
            display: grid;
            grid-template-columns: 300px 1fr;
            gap: 40px;
            background: white;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
            margin-bottom: 30px;
        }

        .book-cover {
            width: 300px;
        }

        .book-cover img {
            width: 100%;
            height: auto;
            border-radius: 8px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.2);
        }

        .book-info-section {
            flex: 1;
        }

        .book-detail {
            background: white;
            border-radius: 10px;
            padding: 30px;
            margin-bottom: 30px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.08);
        }

        .book-main {
            display: grid;
            grid-template-columns: 300px 1fr;
            gap: 40px;
            margin-bottom: 30px;
        }

        .book-image img {
            width: 100%;
            border-radius: 10px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
        }

        .book-info h1 {
            color: #2c3e50;
            margin-bottom: 10px;
            font-size: 2em;
        }

        .book-author {
            color: #7f8c8d;
            font-size: 1.2em;
            margin-bottom: 15px;
        }

        .book-category {
            display: inline-block;
            background: #ecf0f1;
            padding: 6px 15px;
            border-radius: 20px;
            margin-bottom: 15px;
        }

        .rating-summary {
            margin: 20px 0;
            padding: 20px;
            background: #f8f9fa;
            border-radius: 8px;
        }

        .rating-stars {
            color: #f39c12;
            font-size: 1.5em;
            margin-bottom: 10px;
        }

        .rating-text {
            color: #2c3e50;
            font-size: 1.1em;
        }

        .book-price {
            font-size: 2.5em;
            color: #27ae60;
            font-weight: 700;
            margin: 20px 0;
        }

        .stock-info {
            padding: 15px;
            border-radius: 8px;
            margin: 20px 0;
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

        .supplier-info {
            color: #7f8c8d;
            margin: 10px 0;
        }

        .action-section {
            margin-top: 30px;
        }

        .qty-selector {
            display: flex;
            align-items: center;
            gap: 15px;
            margin-bottom: 15px;
        }

        .qty-selector label {
            font-weight: 600;
        }

        .qty-selector input {
            width: 80px;
            padding: 10px;
            border: 2px solid #e1e8ed;
            border-radius: 6px;
            text-align: center;
            font-size: 1.1em;
        }

        .btn {
            padding: 15px 30px;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-size: 1.1em;
            font-weight: 600;
            transition: all 0.3s;
            text-decoration: none;
            display: inline-block;
        }

        .btn-cart {
            background: #3498db;
            color: white;
            width: 100%;
        }

        .btn-cart:hover {
            background: #2980b9;
            transform: translateY(-2px);
        }

        .btn-reserve {
            background: #9b59b6;
            color: white;
            width: 100%;
        }

        .btn-reserve:hover {
            background: #8e44ad;
        }

        .reviews-section {
            background: white;
            border-radius: 10px;
            padding: 30px;
            margin-bottom: 30px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.08);
        }

        .reviews-section h2 {
            color: #2c3e50;
            margin-bottom: 20px;
        }

        .rating-form {
            background: #f8f9fa;
            padding: 25px;
            border-radius: 8px;
            margin-bottom: 30px;
        }

        .rating-form h3 {
            color: #2c3e50;
            margin-bottom: 15px;
        }

        .star-rating {
            display: flex;
            gap: 10px;
            margin: 15px 0;
        }

        .star-rating input {
            display: none;
        }

        .star-rating label {
            font-size: 2em;
            cursor: pointer;
            color: #ddd;
            transition: color 0.2s;
        }

        .star-rating input:checked~label,
        .star-rating label:hover,
        .star-rating label:hover~label {
            color: #f39c12;
        }

        .star-rating {
            flex-direction: row-reverse;
            justify-content: flex-end;
        }

        .form-group {
            margin-bottom: 15px;
        }

        .form-group label {
            display: block;
            margin-bottom: 5px;
            font-weight: 600;
        }

        .form-group textarea {
            width: 100%;
            padding: 12px;
            border: 2px solid #e1e8ed;
            border-radius: 6px;
            font-family: inherit;
            resize: vertical;
        }

        .review-card {
            background: white;
            border: 1px solid #e1e8ed;
            border-radius: 8px;
            padding: 20px;
            margin-bottom: 15px;
        }

        .review-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 10px;
        }

        .review-author {
            font-weight: 600;
            color: #2c3e50;
        }

        .review-date {
            color: #95a5a6;
            font-size: 0.9em;
        }

        .review-stars {
            color: #f39c12;
            margin-bottom: 10px;
        }

        .review-text {
            color: #555;
            line-height: 1.6;
        }

        .no-reviews {
            text-align: center;
            padding: 40px;
            color: #7f8c8d;
        }

        .back-link {
            display: inline-block;
            margin-bottom: 20px;
            color: #3498db;
            text-decoration: none;
            font-weight: 600;
        }

        .back-link:hover {
            text-decoration: underline;
        }
    </style>
</head>

<body>
    <?php include __DIR__ . '/../includes/navbar.php'; ?>

    <div class="container">
        <a href="index.php" class="back-link">← Back to Books</a>

        <?= $message ?>

        <div class="book-detail">
            <div class="book-main">
                <!-- Book Cover Image -->
                <div class="book-cover">
                    <img src="<?= htmlspecialchars($book['image_url'] ?? 'https://via.placeholder.com/300x450?text=' . urlencode($book['title'])) ?>"
                        alt="<?= htmlspecialchars($book['title']) ?>"
                        onerror="this.src='https://via.placeholder.com/300x450?text=No+Image'">
                </div>

                <div class="book-info-section">
                    <div class="book-info">
                        <h1><?= htmlspecialchars($book['title']) ?></h1>
                        <div class="book-author">by <?= htmlspecialchars($book['author']) ?></div>
                        <div class="book-category"><?= htmlspecialchars($book['category']) ?></div>

                        <div class="rating-summary">
                            <div class="rating-stars">
                                <?php for ($i = 1; $i <= 5; $i++): ?>
                                    <?= $i <= $avgRating ? '⭐' : '☆' ?>
                                <?php endfor; ?>
                            </div>
                            <div class="rating-text">
                                <?= number_format($avgRating, 1) ?> out of 5 (<?= $ratingCount ?>
                                <?= $ratingCount === 1 ? 'review' : 'reviews' ?>)
                            </div>
                        </div>

                        <div class="book-price">$<?= number_format($book['price'], 2) ?></div>

                        <div class="stock-info <?= $book['stock'] > 0 ? 'stock-available' : 'stock-out' ?>">
                            <?php if ($book['stock'] > 0): ?>
                                ✅ In Stock (<?= $book['stock'] ?> available)
                            <?php else: ?>
                                ❌ Out of Stock
                            <?php endif; ?>
                        </div>

                        <div class="supplier-info">
                            <strong>Supplier:</strong> <?= htmlspecialchars($book['supplier']) ?>
                        </div>

                        <div class="action-section">
                            <?php if ($isLoggedIn && $currentUser['role'] === 'customer'): ?>
                                <?php if ($book['stock'] > 0): ?>
                                    <form method="POST">
                                        <div class="qty-selector">
                                            <label>Quantity:</label>
                                            <input type="number" name="quantity" value="1" min="1" max="<?= $book['stock'] ?>">
                                        </div>
                                        <div style="display: flex; gap: 10px; margin-top: 15px;">
                                            <button type="submit" name="add_to_cart" class="btn btn-cart" style="flex: 1;">
                                                🛒 Add to Cart
                                            </button>
                                            <a href="../customer/order.php?book_id=<?= $bookId ?>&supplier=<?= urlencode($supplier) ?>"
                                                class="btn btn-buy"
                                                style="flex: 1; background: #2ecc71; color: white; text-decoration: none; display: flex; align-items: center; justify-content: center;">
                                                ⚡ Buy Now
                                            </a>
                                        </div>
                                    </form>
                                <?php else: ?>
                                    <a href="../customer/reservations.php?book_id=<?= $bookId ?>&supplier=<?= urlencode($supplier) ?>"
                                        class="btn btn-reserve">
                                        🔖 Reserve This Book
                                    </a>
                                <?php endif; ?>
                            <?php else: ?>
                                <a href="auth.php" class="btn btn-cart">
                                    🔐 Login to Order
                                </a>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>

            <div class="reviews-section">
                <h2>📝 Customer Reviews</h2>

                <?php if ($isLoggedIn && $currentUser['role'] === 'customer'): ?>
                    <div class="rating-form">
                        <h3>Write a Review</h3>
                        <form method="POST">
                            <div class="form-group">
                                <label>Your Rating</label>
                                <div class="star-rating">
                                    <input type="radio" name="rating" value="5" id="star5" required>
                                    <label for="star5">⭐</label>
                                    <input type="radio" name="rating" value="4" id="star4">
                                    <label for="star4">⭐</label>
                                    <input type="radio" name="rating" value="3" id="star3">
                                    <label for="star3">⭐</label>
                                    <input type="radio" name="rating" value="2" id="star2">
                                    <label for="star2">⭐</label>
                                    <input type="radio" name="rating" value="1" id="star1">
                                    <label for="star1">⭐</label>
                                </div>
                            </div>

                            <div class="form-group">
                                <label>Your Review (Optional)</label>
                                <textarea name="review" rows="4"
                                    placeholder="Share your thoughts about this book..."></textarea>
                            </div>

                            <button type="submit" name="submit_rating" class="btn btn-cart">
                                Submit Review
                            </button>
                        </form>
                    </div>
                <?php endif; ?>

                <?php if (empty($ratings)): ?>
                    <div class="no-reviews">
                        <p>No reviews yet. Be the first to review this book!</p>
                    </div>
                <?php else: ?>
                    <?php foreach ($ratings as $review): ?>
                        <div class="review-card">
                            <div class="review-header">
                                <div class="review-author"><?= htmlspecialchars($review['customer_name']) ?></div>
                                <div class="review-date"><?= date('M d, Y', strtotime($review['created_at'])) ?></div>
                            </div>
                            <div class="review-stars">
                                <?php for ($i = 1; $i <= 5; $i++): ?>
                                    <?= $i <= $review['rating'] ? '⭐' : '☆' ?>
                                <?php endfor; ?>
                            </div>
                            <?php if ($review['review']): ?>
                                <div class="review-text"><?= nl2br(htmlspecialchars($review['review'])) ?></div>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
</body>

</html>