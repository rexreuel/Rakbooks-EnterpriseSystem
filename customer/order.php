<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/aggregator.php';

requireLogin();
requireRole('customer');

$message = '';
$book_id = $_GET['book_id'] ?? 0;
$supplier = $_GET['supplier'] ?? '';
$currentUser = getCurrentUser();

// Fetch book details for summary
$bookDetails = getBookDetailsFromSupplier($book_id, $supplier);
$book = $bookDetails['book'] ?? null;

if (!$book) {
    die("Book not found or unavailable.");
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $card = $_POST['card_number'] ?? '';
    $address = $_POST['delivery_address'] ?? '';

    // Use the stock-aware function if available, otherwise fall back
    // (We'll assume the standard one for now as per original code, but "WithStock" is safer)
    // Actually, originally it used proceedNewRequestBook.
    // Let's use proceedNewRequestBookWithStock for consistency with Cart, 
    // as it checks stock!
    $wsdl = "http://localhost/RAKBooks/suppliers/" . strtolower($supplier) . "/service.wsdl";

    try {
        $client = new SoapClient($wsdl, ['cache_wsdl' => WSDL_CACHE_NONE]);

        // Using WithStock variant for better safety
        $result = $client->proceedNewRequestBookWithStock(
            (int) $book_id,
            1,
            $currentUser['user_id'],
            $card,
            $address
        );
        $xml = simplexml_load_string($result);

        if ($xml->status == 'success') {
            $message = "<div class='alert alert-success'>✅ Order placed successfully! Order ID: {$xml->order_id}</div>";
            // Hide form on success
            $book = null;
        } else {
            $message = "<div class='alert alert-error'>❌ Order failed: {$xml->message}</div>";
        }
    } catch (Exception $e) {
        $message = "<div class='alert alert-error'>⚠️ Error: " . $e->getMessage() . "</div>";
    }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Checkout - <?= htmlspecialchars($book['title'] ?? 'Order') ?></title>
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

        /* Layout */
        .checkout-grid {
            display: grid;
            grid-template-columns: 1.5fr 1fr;
            gap: 30px;
            margin-top: 20px;
        }

        @media (max-width: 768px) {
            .checkout-grid {
                grid-template-columns: 1fr;
            }

            .order-summary {
                order: -1;
            }
        }

        /* Cards */
        .card {
            background: white;
            padding: 30px;
            border-radius: 12px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.05);
        }

        h1 {
            color: #2c3e50;
            margin-bottom: 20px;
            font-size: 1.8em;
        }

        h2 {
            color: #2c3e50;
            margin-bottom: 15px;
            font-size: 1.4em;
            border-bottom: 2px solid #f1f2f6;
            padding-bottom: 10px;
        }

        /* Form */
        .form-group {
            margin-bottom: 20px;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: #34495e;
        }

        .form-group input {
            width: 100%;
            padding: 12px;
            border: 2px solid #e1e8ed;
            border-radius: 8px;
            font-size: 1em;
            transition: border-color 0.3s;
        }

        .form-group input:focus {
            border-color: #3498db;
            outline: none;
        }

        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
        }

        /* Summary */
        .book-summary {
            display: flex;
            gap: 20px;
            margin-bottom: 20px;
        }

        .book-cover {
            width: 100px;
            height: 150px;
            object-fit: cover;
            border-radius: 8px;
            box-shadow: 0 2px 5px rgba(0, 0, 0, 0.1);
        }

        .book-info h3 {
            color: #2c3e50;
            margin-bottom: 5px;
        }

        .book-info p {
            color: #7f8c8d;
            font-size: 0.9em;
            margin-bottom: 5px;
        }

        .price-tag {
            font-size: 1.2em;
            color: #27ae60;
            font-weight: 700;
            margin-top: 10px;
        }

        .total-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-top: 20px;
            padding-top: 20px;
            border-top: 2px solid #f1f2f6;
            font-size: 1.2em;
            font-weight: 700;
            color: #2c3e50;
        }

        /* Buttons */
        .btn-pay {
            width: 100%;
            padding: 15px;
            background: linear-gradient(135deg, #2ecc71, #27ae60);
            color: white;
            border: none;
            border-radius: 8px;
            font-size: 1.1em;
            font-weight: 600;
            cursor: pointer;
            transition: transform 0.2s, box-shadow 0.2s;
            margin-top: 20px;
        }

        .btn-pay:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(39, 174, 96, 0.3);
        }

        .alert {
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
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

        .back-link {
            display: inline-block;
            margin-top: 20px;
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
        <?= $message ?>

        <?php if ($book): ?>
            <div class="checkout-grid">
                <!-- Left: Payment Form -->
                <div class="card">
                    <h1>Secure Checkout</h1>
                    <form method="POST" onsubmit="return validatePayment()">
                        <div class="form-group">
                            <label>Card Number</label>
                            <input type="text" name="card_number" id="card_number" required
                                placeholder="0000 0000 0000 0000" maxlength="19">
                        </div>

                        <div class="form-row">
                            <div class="form-group">
                                <label>Expiry (MM/YY)</label>
                                <input type="text" name="expiry_date" id="expiry_date" required placeholder="MM/YY"
                                    maxlength="5">
                            </div>
                            <div class="form-group">
                                <label>CVV</label>
                                <input type="text" name="cvv" id="cvv" required placeholder="123" maxlength="4">
                            </div>
                        </div>

                        <div class="form-group">
                            <label>Delivery Address</label>
                            <input type="text" name="delivery_address" required placeholder="Full delivery address">
                        </div>

                        <!-- Hidden field for book details linkage if needed, though simpler to use Query Params -->

                        <button type="submit" class="btn-pay">
                            Pay $<?= number_format($book['price'], 2) ?>
                        </button>

                        <div style="text-align: center; margin-top: 15px; color: #95a5a6; font-size: 0.9em;">
                            🔒 Encrypted Payment Processing
                        </div>
                    </form>
                </div>

                <!-- Right: Order Summary -->
                <div class="card order-summary">
                    <h2>Order Summary</h2>
                    <div class="book-summary">
                        <img src="<?= htmlspecialchars($book['image_url']) ?>" alt="Cover" class="book-cover">
                        <div class="book-info">
                            <h3><?= htmlspecialchars($book['title']) ?></h3>
                            <p>by <?= htmlspecialchars($book['author']) ?></p>
                            <p>Sold by: <strong><?= ucfirst($supplier) ?></strong></p>
                            <div class="price-tag">$<?= number_format($book['price'], 2) ?></div>
                        </div>
                    </div>

                    <div class="total-row">
                        <span>Total</span>
                        <span>$<?= number_format($book['price'], 2) ?></span>
                    </div>
                </div>
            </div>
        <?php else: ?>
            <div class="card" style="text-align: center; padding: 50px;">
                <?php if ($message): ?>
                    <!-- Message already shown -->
                    <a href="dashboard.php" class="back-link">← Go to My Orders</a>
                <?php else: ?>
                    <h2>Item Unavailable</h2>
                    <a href="/RAKBooks/public/index.php" class="back-link">← Return to Shop</a>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </div>

    <!-- Validation Script (Shared with Cart) -->
    <script>
        function validatePayment() {
            const cardNumber = document.getElementById('card_number').value.replace(/\s/g, '');
            const expiryDate = document.getElementById('expiry_date').value;
            const cvv = document.getElementById('cvv').value;

            // Luhn Check (Disabled for testing)
            // if (!luhnCheck(cardNumber)) {
            //    alert('❌ Invalid card number');
            //    return false;
            // }

            // Expiry Check
            const [month, year] = expiryDate.split('/');
            if (!month || !year) { alert('❌ Invalid date format'); return false; }

            const expiry = new Date(2000 + parseInt(year), parseInt(month) - 1);
            const now = new Date();
            // Go to end of month
            expiry.setMonth(expiry.getMonth() + 1);
            expiry.setDate(0);

            if (expiry < now) {
                alert('❌ Card has expired');
                return false;
            }

            if (parseInt(month) < 1 || parseInt(month) > 12) {
                alert('❌ Invalid month');
                return false;
            }

            // CVV Check
            if (cvv.length < 3 || cvv.length > 4) {
                alert('❌ Invalid CVV');
                return false;
            }

            return true;
        }

        function luhnCheck(cardNumber) {
            let sum = 0;
            let isEven = false;
            // Iterate from right to left
            for (let i = cardNumber.length - 1; i >= 0; i--) {
                let digit = parseInt(cardNumber[i]);
                if (isEven) {
                    digit *= 2;
                    if (digit > 9) digit -= 9;
                }
                sum += digit;
                isEven = !isEven;
            }
            return (sum % 10) === 0;
        }

        // Formatting
        document.getElementById('card_number').addEventListener('input', function (e) {
            let value = e.target.value.replace(/\D/g, '');
            let formattedValue = value.match(/.{1,4}/g)?.join(' ') || value;
            e.target.value = formattedValue;
        });

        document.getElementById('expiry_date').addEventListener('input', function (e) {
            let value = e.target.value.replace(/\D/g, '');
            if (value.length >= 2) {
                value = value.slice(0, 2) + '/' + value.slice(2, 4);
            }
            e.target.value = value;
        });
    </script>
</body>

</html>