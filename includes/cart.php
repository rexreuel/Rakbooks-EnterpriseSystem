<?php
/**
 * Shopping Cart Management for RAKBooks
 * Handles cart operations in the central database
 */

require_once __DIR__ . '/db_central.php';

function addToCart($userId, $bookId, $supplier, $quantity = 1)
{
    global $centralConn;

    $uid = (int) $userId;
    $bid = (int) $bookId;
    $sup = $centralConn->real_escape_string($supplier);
    $qty = (int) $quantity;

    // Check if item already in cart
    $checkStmt = $centralConn->prepare("SELECT cart_id, quantity FROM cart WHERE user_id = ? AND book_id = ? AND supplier = ?");
    $checkStmt->bind_param("iis", $uid, $bid, $sup);
    $checkStmt->execute();
    $result = $checkStmt->get_result();

    if ($row = $result->fetch_assoc()) {
        // Update quantity
        $newQty = $row['quantity'] + $qty;
        $updateStmt = $centralConn->prepare("UPDATE cart SET quantity = ? WHERE cart_id = ?");
        $updateStmt->bind_param("ii", $newQty, $row['cart_id']);
        return $updateStmt->execute();
    } else {
        // Insert new item
        $insertStmt = $centralConn->prepare("INSERT INTO cart (user_id, book_id, supplier, quantity) VALUES (?, ?, ?, ?)");
        $insertStmt->bind_param("iisi", $uid, $bid, $sup, $qty);
        return $insertStmt->execute();
    }
}

function removeFromCart($cartId, $userId)
{
    global $centralConn;

    $cid = (int) $cartId;
    $uid = (int) $userId;

    $stmt = $centralConn->prepare("DELETE FROM cart WHERE cart_id = ? AND user_id = ?");
    $stmt->bind_param("ii", $cid, $uid);
    return $stmt->execute();
}

function updateCartQuantity($cartId, $userId, $quantity)
{
    global $centralConn;

    $cid = (int) $cartId;
    $uid = (int) $userId;
    $qty = (int) $quantity;

    if ($qty <= 0) {
        return removeFromCart($cid, $uid);
    }

    $stmt = $centralConn->prepare("UPDATE cart SET quantity = ? WHERE cart_id = ? AND user_id = ?");
    $stmt->bind_param("iii", $qty, $cid, $uid);
    return $stmt->execute();
}

function getCartItems($userId)
{
    global $centralConn;

    $uid = (int) $userId;

    $stmt = $centralConn->prepare("
        SELECT cart_id, book_id, supplier, quantity, added_at
        FROM cart
        WHERE user_id = ?
        ORDER BY added_at DESC
    ");
    $stmt->bind_param("i", $uid);
    $stmt->execute();
    $result = $stmt->get_result();

    $cartItems = [];

    while ($row = $result->fetch_assoc()) {
        // Get book details from supplier
        require_once __DIR__ . '/aggregator.php';
        $bookDetails = getBookDetailsFromSupplier($row['book_id'], $row['supplier']);

        if ($bookDetails['status'] === 'success') {
            $cartItems[] = [
                'cart_id' => $row['cart_id'],
                'quantity' => $row['quantity'],
                'added_at' => $row['added_at'],
                'book' => $bookDetails['book']
            ];
        } else {
            // Handle unavailable books (e.g. deleted from supplier or connection error)
            // This prevents "ghost items" that exist in DB but don't show in UI
            $cartItems[] = [
                'cart_id' => $row['cart_id'],
                'quantity' => $row['quantity'],
                'added_at' => $row['added_at'],
                'book' => [
                    'book_id' => $row['book_id'],
                    'title' => 'Unavailable Item (ID: ' . $row['book_id'] . ')',
                    'author' => 'Unknown',
                    'price' => 0.00,
                    'stock' => 0,
                    'category' => 'Unknown',
                    'supplier' => $row['supplier'],
                    'image_url' => 'https://via.placeholder.com/200x300?text=Unavailable',
                    'description' => 'This item is no longer available from the supplier.'
                ]
            ];
        }
    }

    return $cartItems;
}

function clearCart($userId)
{
    global $centralConn;

    $uid = (int) $userId;

    $stmt = $centralConn->prepare("DELETE FROM cart WHERE user_id = ?");
    $stmt->bind_param("i", $uid);
    return $stmt->execute();
}

function getCartCount($userId)
{
    global $centralConn;

    $uid = (int) $userId;

    $stmt = $centralConn->prepare("SELECT SUM(quantity) as total FROM cart WHERE user_id = ?");
    $stmt->bind_param("i", $uid);
    $stmt->execute();
    $result = $stmt->get_result();
    $row = $result->fetch_assoc();

    return (int) ($row['total'] ?? 0);
}

function getCartTotal($userId)
{
    $cartItems = getCartItems($userId);
    $total = 0;

    foreach ($cartItems as $item) {
        $total += $item['book']['price'] * $item['quantity'];
    }

    return $total;
}

function getCartItemsBySupplier($userId)
{
    $cartItems = getCartItems($userId);
    $grouped = [];

    foreach ($cartItems as $item) {
        $supplier = $item['book']['supplier'];
        if (!isset($grouped[$supplier])) {
            $grouped[$supplier] = [];
        }
        $grouped[$supplier][] = $item;
    }

    return $grouped;
}
?>