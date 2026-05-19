<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/cart.php';

requireLogin();
requireRole('customer');

$currentUser = getCurrentUser();
$message = '';

// Handle cart actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['update_quantity'])) {
        $cartId = (int) $_POST['cart_id'];
        $quantity = (int) $_POST['quantity'];
        if (updateCartQuantity($cartId, $currentUser['user_id'], $quantity)) {
            $message = "<div class='alert alert-success'>✅ Cart updated!</div>";
        }
    } elseif (isset($_POST['remove_item'])) {
        $cartId = (int) $_POST['cart_id'];
        if (removeFromCart($cartId, $currentUser['user_id'])) {
            $message = "<div class='alert alert-success'>✅ Item removed from cart</div>";
        }
    } elseif (isset($_POST['checkout'])) {
        // Process checkout - create orders for each supplier
        $cartItemsBySupplier = getCartItemsBySupplier($currentUser['user_id']);
        $successCount = 0;
        $failCount = 0;

        foreach ($cartItemsBySupplier as $supplier => $items) {
            foreach ($items as $item) {
                $wsdl = "http://localhost/RAKBooks/suppliers/" . strtolower($supplier) . "/service.wsdl";

                try {
                    $client = new SoapClient($wsdl, ['cache_wsdl' => WSDL_CACHE_NONE]);
                    $result = $client->proceedNewRequestBookWithStock(
                        $item['book']['book_id'],
                        $item['quantity'],
                        $currentUser['user_id'],
                        $_POST['card_number'],
                        $_POST['delivery_address']
                    );
                    $xml = simplexml_load_string($result);

                    if ($xml->status == 'success') {
                        $successCount++;
                        // Remove from cart
                        removeFromCart($item['cart_id'], $currentUser['user_id']);
                    } else {
                        $failCount++;
                        $errorMsg = (string) ($xml->message ?? 'Unknown error');
                        error_log("Checkout failed for book {$item['book']['book_id']}: $errorMsg");
                    }
                } catch (Exception $e) {
                    $failCount++;
                    error_log("Checkout error for book {$item['book']['book_id']}: " . $e->getMessage());
                }
            }
        }

        if ($successCount > 0) {
            $message = "<div class='alert alert-success'>✅ $successCount order(s) placed successfully!</div>";
        }
        if ($failCount > 0) {
            $message .= "<div class='alert alert-error'>❌ $failCount order(s) failed. Please check stock availability.</div>";
        }
    }
}

$cartItems = getCartItemsBySupplier($currentUser['user_id']);
$cartTotal = getCartTotal($currentUser['user_id']);
$cartCount = getCartCount($currentUser['user_id']);
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Shopping Cart - RAKBooks</title>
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

        h1 {
            color: #2c3e50;
            margin-bottom: 20px;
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

        .cart-section {
            background: white;
            padding: 25px;
            border-radius: 10px;
            margin-bottom: 20px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.08);
        }

        .supplier-group {
            margin-bottom: 30px;
        }

        .supplier-header {
            background: #34495e;
            color: white;
            padding: 12px 20px;
            border-radius: 8px;
            margin-bottom: 15px;
            font-weight: 600;
        }

        .cart-item {
            display: grid;
            grid-template-columns: 100px 1fr auto auto;
            gap: 20px;
            padding: 15px;
            border-bottom: 1px solid #ecf0f1;
            align-items: center;
        }

        .cart-item:last-child {
            border-bottom: none;
        }

        .item-image img {
            width: 100px;
            height: 140px;
            object-fit: cover;
            border-radius: 8px;
        }

        .item-details h3 {
            color: #2c3e50;
            margin-bottom: 5px;
        }

        .item-details p {
            color: #7f8c8d;
            font-size: 0.9em;
            margin: 3px 0;
        }

        .item-price {
            font-weight: 700;
            color: #27ae60;
            font-size: 1.2em;
        }

        .item-quantity {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .item-quantity input {
            width: 60px;
            padding: 8px;
            text-align: center;
            border: 2px solid #e1e8ed;
            border-radius: 6px;
        }

        .item-quantity button {
            padding: 8px 15px;
            background: #3498db;
            color: white;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-size: 0.9em;
        }

        .item-quantity button:hover {
            background: #2980b9;
        }

        .item-actions button {
            padding: 8px 15px;
            background: #e74c3c;
            color: white;
            border: none;
            border-radius: 6px;
            cursor: pointer;
        }

        .item-actions button:hover {
            background: #c0392b;
        }

        .cart-summary {
            background: #ecf0f1;
            padding: 20px;
            border-radius: 8px;
        }

        .summary-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 10px;
            font-size: 1.1em;
        }

        .summary-total {
            font-weight: 700;
            font-size: 1.3em;
            color: #2c3e50;
            padding-top: 10px;
            border-top: 2px solid #bdc3c7;
        }

        .checkout-section {
            background: white;
            padding: 25px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.08);
        }

        .form-group {
            margin-bottom: 15px;
        }

        .form-group label {
            display: block;
            margin-bottom: 5px;
            font-weight: 600;
            color: #2c3e50;
        }

        .form-group input {
            width: 100%;
            padding: 12px;
            border: 2px solid #e1e8ed;
            border-radius: 6px;
            font-size: 1em;
        }

        .btn-checkout {
            width: 100%;
            padding: 15px;
            background: linear-gradient(135deg, #2ecc71 0%, #27ae60 100%);
            color: white;
            border: none;
            border-radius: 8px;
            font-size: 1.1em;
            font-weight: 600;
            cursor: pointer;
            transition: transform 0.2s;
        }

        .btn-checkout:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(46, 204, 113, 0.3);
        }

        .empty-cart {
            text-align: center;
            padding: 60px;
        }

        .empty-cart p {
            color: #7f8c8d;
            font-size: 1.2em;
            margin-bottom: 20px;
        }

        .empty-cart a {
            color: #3498db;
            text-decoration: none;
            font-weight: 600;
        }
    </style>
</head>

<body>
    <?php include __DIR__ . '/../includes/navbar.php'; ?>

    <div class="container">
        <h1>🛒 Shopping Cart (<?= $cartCount ?> items)</h1>

        <?= $message ?>

        <?php if (empty($cartItems)): ?>
            <div class="cart-section">
                <div class="empty-cart">
                    <p>🛒 Your cart is empty</p>
                    <a href="/RAKBooks/public/index.php">← Continue Shopping</a>
                </div>
            </div>
        <?php else: ?>
            <div class="cart-section">
                <?php foreach ($cartItems as $supplier => $items): ?>
                    <div class="supplier-group">
                        <div class="supplier-header">
                            📦 <?= htmlspecialchars($supplier) ?> (<?= count($items) ?> items)
                        </div>

                        <?php foreach ($items as $item): ?>
                            <div class="cart-item">
                                <div class="item-image">
                                    <img src="<?= htmlspecialchars($item['book']['image_url']) ?>"
                                        alt="<?= htmlspecialchars($item['book']['title']) ?>">
                                </div>

                                <div class="item-details">
                                    <h3><?= htmlspecialchars($item['book']['title']) ?></h3>
                                    <p>by <?= htmlspecialchars($item['book']['author']) ?></p>
                                    <p class="item-price">$<?= number_format($item['book']['price'], 2) ?> each</p>
                                    <p>Subtotal: $<?= number_format($item['book']['price'] * $item['quantity'], 2) ?></p>
                                </div>

                                <div class="item-quantity">
                                    <form method="POST" style="display: flex; gap: 10px; align-items: center;">
                                        <input type="hidden" name="cart_id" value="<?= $item['cart_id'] ?>">
                                        <input type="number" name="quantity" value="<?= $item['quantity'] ?>" min="1"
                                            max="<?= $item['book']['stock'] ?>">
                                        <button type="submit" name="update_quantity">Update</button>
                                    </form>
                                </div>

                                <div class="item-actions">
                                    <form method="POST">
                                        <input type="hidden" name="cart_id" value="<?= $item['cart_id'] ?>">
                                        <button type="submit" name="remove_item"
                                            onclick="return confirm('Remove this item from cart?')">Remove</button>
                                    </form>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endforeach; ?>

                <div class="cart-summary">
                    <div class="summary-row summary-total">
                        <span>Total:</span>
                        <span>$<?= number_format($cartTotal, 2) ?></span>
                    </div>
                </div>
            </div>

            <div class="checkout-section">
                <h2>💳 Checkout</h2>
                <form method="POST" onsubmit="return validatePayment()">
                    <div class="form-group">
                        <label>Card Number</label>
                        <input type="text" name="card_number" id="card_number" required placeholder="1234 5678 9012 3456"
                            maxlength="19" pattern="[0-9\s]{13,19}">
                    </div>

                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px;">
                        <div class="form-group">
                            <label>Expiry Date (MM/YY)</label>
                            <input type="text" name="expiry_date" id="expiry_date" required placeholder="MM/YY"
                                maxlength="5" pattern="[0-9]{2}/[0-9]{2}">
                        </div>
                        <div class="form-group">
                            <label>CVV</label>
                            <input type="text" name="cvv" id="cvv" required placeholder="123" maxlength="4"
                                pattern="[0-9]{3,4}">
                        </div>
                    </div>

                    <div class="form-group">
                        <label>Delivery Address</label>
                        <input type="text" name="delivery_address" required placeholder="123 Main St, City, Country">
                    </div>

                    <button type="submit" name="checkout" class="btn-checkout">
                        🛍️ Place Order ($<?= number_format($cartTotal, 2) ?>)
                    </button>
                </form>
            </div>

            <script>
                function validatePayment() {
                    const cardNumber = document.getElementById('card_number').value.replace(/\s/g, '');
                    const expiryDate = document.getElementById('expiry_date').value;
                    const cvv = document.getElementById('cvv').value;

                    // Validate card number (basic Luhn algorithm) - Disabled for testing
                    // if (!luhnCheck(cardNumber)) {
                    //    alert('❌ Invalid card number');
                    //    return false;
                    // }

                    // Validate expiry date
                    const [month, year] = expiryDate.split('/');
                    const expiry = new Date(2000 + parseInt(year), parseInt(month) - 1);
                    const now = new Date();

                    if (expiry < now) {
                        alert('❌ Card has expired');
                        return false;
                    }

                    if (parseInt(month) < 1 || parseInt(month) > 12) {
                        alert('❌ Invalid month');
                        return false;
                    }

                    // Validate CVV
                    if (cvv.length < 3 || cvv.length > 4) {
                        alert('❌ Invalid CVV');
                        return false;
                    }

                    return true;
                }

                function luhnCheck(cardNumber) {
                    let sum = 0;
                    let isEven = false;

                    for (let i = cardNumber.length - 1; i >= 0; i--) {
                        let digit = parseInt(cardNumber[i]);

                        if (isEven) {
                            digit *= 2;
                            if (digit > 9) digit -= 9;
                        }

                        sum += digit;
                        isEven = !isEven;
                    }

                    return sum % 10 === 0;
                }

                // Format card number as user types
                document.getElementById('card_number').addEventListener('input', function (e) {
                    let value = e.target.value.replace(/\s/g, '');
                    let formattedValue = value.match(/.{1,4}/g)?.join(' ') || value;
                    e.target.value = formattedValue;
                });

                // Format expiry date
                document.getElementById('expiry_date').addEventListener('input', function (e) {
                    let value = e.target.value.replace(/\D/g, '');
                    if (value.length >= 2) {
                        value = value.slice(0, 2) + '/' + value.slice(2, 4);
                    }
                    e.target.value = value;
                });
            </script>
        <?php endif; ?>
    </div>
</body>

</html>