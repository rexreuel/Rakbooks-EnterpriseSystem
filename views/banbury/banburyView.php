<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);

// Initialize SOAP client
$wsdl = "http://localhost/RAKBooks/suppliers/banbury/service.wsdl";
$client = new SoapClient($wsdl, ['cache_wsdl' => WSDL_CACHE_NONE]);

$books = [];
$searchPerformed = false;
$orderMessage = '';
$debugInfo = '';

// Handle Search
if (isset($_POST['search'])) {
    $srchkey = $_POST['srchkey'] ?? '';
    $category = $_POST['category'] ?? '';
    $author = $_POST['author'] ?? '';
    $minPrice = $_POST['minPrice'] ?? '';
    $maxPrice = $_POST['maxPrice'] ?? '';
    
    // Convert empty strings to null for SOAP call
    $minPriceValue = ($minPrice === '') ? null : (float)$minPrice;
    $maxPriceValue = ($maxPrice === '') ? null : (float)$maxPrice;
    
    try {
        $result = $client->SearchAllBook($srchkey, $category, $author, $minPriceValue, $maxPriceValue);
        $xml = simplexml_load_string($result);
        
        if ($xml && $xml->book) {
            foreach ($xml->book as $book) {
                $books[] = $book;
            }
        }
    } catch (Exception $e) {
        $orderMessage = "<div class='error-msg'>❌ Search Error: " . $e->getMessage() . "</div>";
    }
    
    $searchPerformed = true;
}

// Handle Order
if (isset($_POST['order'])) {
    $bookid = (int)$_POST['bookid'];
    $customerid = (int)$_POST['customerid'];
    $cardNumber = $_POST['cardNumber'];
    $address = $_POST['address'];
    
    $result = $client->proceedNewRequestBook($bookid, 1, $customerid, $cardNumber, $address);
    $xml = simplexml_load_string($result);
    
    if ($xml->status == 'success') {
        $orderMessage = "<div class='success-msg'>✅ Reservation successful! Order ID: {$xml->order_id}</div>";
    } else {
        $orderMessage = "<div class='error-msg'>❌ Order failed: {$xml->message}</div>";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Banbury Books - RakBooks</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            padding: 20px;
        }
        
        .container {
            max-width: 1200px;
            margin: 0 auto;
        }
        
        .header {
            background: white;
            padding: 30px;
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.2);
            text-align: center;
            margin-bottom: 30px;
        }
        
        .header h1 {
            color: #667eea;
            font-size: 2.5em;
            margin-bottom: 10px;
        }
        
        .header p {
            color: #666;
            font-size: 1.1em;
        }
        
        .search-section {
            background: white;
            padding: 30px;
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.2);
            margin-bottom: 30px;
        }
        
        .search-section h2 {
            color: #333;
            margin-bottom: 20px;
            font-size: 1.8em;
        }
        
        .search-form {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
        }
        
        .form-group {
            display: flex;
            flex-direction: column;
        }
        
        .form-group label {
            color: #555;
            font-weight: 600;
            margin-bottom: 5px;
            font-size: 0.9em;
        }
        
        .form-group input {
            padding: 12px;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            font-size: 1em;
            transition: all 0.3s;
        }
        
        .form-group input:focus {
            outline: none;
            border-color: #667eea;
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
        }
        
        .search-btn {
            grid-column: 1 / -1;
            padding: 15px;
            background: #667eea;
            color: white;
            border: none;
            border-radius: 8px;
            font-size: 1.1em;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
            margin-top: 10px;
        }
        
        .search-btn:hover {
            background: #5568d3;
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(102, 126, 234, 0.4);
        }
        
        .results-section {
            margin-bottom: 30px;
        }
        
        .results-header {
            background: white;
            padding: 20px 30px;
            border-radius: 15px 15px 0 0;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }
        
        .results-header h2 {
            color: #333;
            font-size: 1.6em;
        }
        
        .books-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 25px;
            padding: 25px;
            background: white;
            border-radius: 0 0 15px 15px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.2);
        }
        
        .book-card {
            background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%);
            border-radius: 12px;
            padding: 25px;
            transition: all 0.3s;
            border: 2px solid transparent;
        }
        
        .book-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 25px rgba(0,0,0,0.15);
            border-color: #667eea;
        }
        
        .book-card h3 {
            color: #333;
            font-size: 1.4em;
            margin-bottom: 10px;
        }
        
        .book-info {
            color: #666;
            margin: 8px 0;
            font-size: 0.95em;
        }
        
        .book-info strong {
            color: #333;
        }
        
        .book-price {
            font-size: 1.8em;
            color: #667eea;
            font-weight: bold;
            margin: 15px 0;
        }
        
        .order-btn {
            width: 100%;
            padding: 12px;
            background: #667eea;
            color: white;
            border: none;
            border-radius: 8px;
            font-size: 1em;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
            margin-top: 10px;
        }
        
        .order-btn:hover {
            background: #5568d3;
        }
        
        .order-modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.6);
            z-index: 1000;
            align-items: center;
            justify-content: center;
        }
        
        .order-modal.active {
            display: flex;
        }
        
        .order-form-container {
            background: white;
            padding: 40px;
            border-radius: 15px;
            max-width: 500px;
            width: 90%;
            box-shadow: 0 20px 60px rgba(0,0,0,0.3);
        }
        
        .order-form-container h2 {
            color: #333;
            margin-bottom: 25px;
            font-size: 1.8em;
        }
        
        .order-form-container .form-group {
            margin-bottom: 20px;
        }
        
        .close-modal {
            float: right;
            font-size: 1.5em;
            cursor: pointer;
            color: #999;
            transition: color 0.3s;
        }
        
        .close-modal:hover {
            color: #333;
        }
        
        .success-msg, .error-msg {
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
            font-weight: 600;
        }
        
        .success-msg {
            background: #d4edda;
            color: #155724;
            border: 2px solid #c3e6cb;
        }
        
        .error-msg {
            background: #f8d7da;
            color: #721c24;
            border: 2px solid #f5c6cb;
        }
        
        .no-results {
            text-align: center;
            padding: 60px;
            color: #999;
            font-size: 1.2em;
        }
    </style>
</head>
<body>
    <div class="container">
        <!-- Header -->
        <div class="header">
            <h1>📚 Banbury Books</h1>
            <p>Premium African Region Book Supplier</p>
        </div>

        <!-- Search Section -->
        <div class="search-section">
            <h2>🔍 Search Books</h2>
            <form method="POST" class="search-form">
                <div class="form-group">
                    <label>Search Keyword</label>
                    <input type="text" name="srchkey" placeholder="Title or Author" 
                           value="<?= htmlspecialchars($_POST['srchkey'] ?? '') ?>">
                </div>
                
                <div class="form-group">
                    <label>Category</label>
                    <input type="text" name="category" placeholder="e.g., Programming" 
                           value="<?= htmlspecialchars($_POST['category'] ?? '') ?>">
                </div>
                
                <div class="form-group">
                    <label>Author</label>
                    <input type="text" name="author" placeholder="Author name" 
                           value="<?= htmlspecialchars($_POST['author'] ?? '') ?>">
                </div>
                
                <div class="form-group">
                    <label>Min Price ($)</label>
                    <input type="number" name="minPrice" step="0.01" placeholder="0.00" 
                           value="<?= htmlspecialchars($_POST['minPrice'] ?? '') ?>">
                </div>
                
                <div class="form-group">
                    <label>Max Price ($)</label>
                    <input type="number" name="maxPrice" step="0.01" placeholder="100.00" 
                           value="<?= htmlspecialchars($_POST['maxPrice'] ?? '') ?>">
                </div>
                
                <button type="submit" name="search" class="search-btn">Search Books</button>
            </form>
        </div>

        <!-- Order Message -->
        <?= $orderMessage ?>

        <!-- Results Section -->
        <?php if ($searchPerformed): ?>
        <div class="results-section">
            <div class="results-header">
                <h2>📖 Search Results (<?= count($books) ?> books found)</h2>
            </div>
            
            <?php if (count($books) > 0): ?>
            <div class="books-grid">
                <?php foreach ($books as $book): ?>
                <div class="book-card">
                    <h3><?= htmlspecialchars($book->title) ?></h3>
                    <div class="book-info"><strong>Author:</strong> <?= htmlspecialchars($book->author) ?></div>
                    <div class="book-info"><strong>Category:</strong> <?= htmlspecialchars($book->category) ?></div>
                    <div class="book-info"><strong>Supplier:</strong> <?= htmlspecialchars($book->supplier) ?></div>
                    <div class="book-price">$<?= number_format((float)$book->price, 2) ?></div>
                    <button class="order-btn" onclick="openOrderModal(<?= $book->book_id ?>, '<?= htmlspecialchars($book->title) ?>', <?= (float)$book->price ?>)">
                        Reserve This Book
                    </button>
                </div>
                <?php endforeach; ?>
            </div>
            <?php else: ?>
            <div class="books-grid">
                <div class="no-results">
                    No books found matching your criteria. Try adjusting your search filters.
                </div>
            </div>
            <?php endif; ?>
        </div>
        <?php endif; ?>
    </div>

    <!-- Order Modal -->
    <div id="orderModal" class="order-modal">
        <div class="order-form-container">
            <span class="close-modal" onclick="closeOrderModal()">&times;</span>
            <h2>📝 Book Reservation</h2>
            <form method="POST">
                <input type="hidden" name="bookid" id="orderBookId">
                
                <div class="form-group">
                    <label>Book Title</label>
                    <input type="text" id="orderBookTitle" readonly style="background:#f5f5f5;">
                </div>
                
                <div class="form-group">
                    <label>Price</label>
                    <input type="text" id="orderBookPrice" readonly style="background:#f5f5f5;">
                </div>
                
                <div class="form-group">
                    <label>Customer ID</label>
                    <input type="number" name="customerid" required placeholder="Enter your customer ID">
                </div>
                
                <div class="form-group">
                    <label>Card Number</label>
                    <input type="text" name="cardNumber" required placeholder="1234 5678 9012 3456" maxlength="19">
                </div>
                
                <div class="form-group">
                    <label>Delivery Address</label>
                    <input type="text" name="address" required placeholder="Enter delivery address">
                </div>
                
                <button type="submit" name="order" class="search-btn">Confirm Reservation</button>
            </form>
        </div>
    </div>

    <script>
        function openOrderModal(bookId, title, price) {
            document.getElementById('orderBookId').value = bookId;
            document.getElementById('orderBookTitle').value = title;
            document.getElementById('orderBookPrice').value = '$' + price;
            document.getElementById('orderModal').classList.add('active');
        }

        function closeOrderModal() {
            document.getElementById('orderModal').classList.remove('active');
        }

        // Close modal on outside click
        window.onclick = function(event) {
            const modal = document.getElementById('orderModal');
            if (event.target == modal) {
                closeOrderModal();
            }
        }
    </script>
</body>
</html>