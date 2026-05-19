<?php
require_once __DIR__ . '/db.php';

function SearchAllBook($srchkey, $cuisine, $author, $minPrice = null, $maxPrice = null)
{
    global $plutoniumConn;
    $srchkey = $plutoniumConn->real_escape_string($srchkey ?? '');
    $cuisine = $plutoniumConn->real_escape_string($cuisine ?? '');
    $author = $plutoniumConn->real_escape_string($author ?? '');
    $sql = "SELECT * FROM books WHERE 1=1";
    if ($srchkey !== "")
        $sql .= " AND (title LIKE '%$srchkey%' OR author LIKE '%$srchkey%')";
    if ($cuisine !== "")
        $sql .= " AND category LIKE '%$cuisine%'";
    if ($author !== "")
        $sql .= " AND author LIKE '%$author%'";
    if ($minPrice !== null)
        $sql .= " AND price >= " . (float) $minPrice;
    if ($maxPrice !== null)
        $sql .= " AND price <= " . (float) $maxPrice;
    $res = $plutoniumConn->query($sql);
    $xml = new SimpleXMLElement("<books/>");
    while ($row = $res->fetch_assoc()) {
        // Get average rating
        $ratingStmt = $plutoniumConn->prepare("SELECT AVG(rating) as avg_rating, COUNT(*) as rating_count FROM ratings WHERE book_id = ?");
        $ratingStmt->bind_param("i", $row['book_id']);
        $ratingStmt->execute();
        $ratingResult = $ratingStmt->get_result();
        $ratingData = $ratingResult->fetch_assoc();

        $b = $xml->addChild("book");
        $b->addChild("book_id", $row["book_id"]);
        $b->addChild("title", htmlspecialchars($row["title"]));
        $b->addChild("author", htmlspecialchars($row["author"]));
        $b->addChild("price", $row["price"]);
        $b->addChild("stock", $row["stock"] ?? 0);
        $b->addChild("category", htmlspecialchars($row["category"]));
        $b->addChild("supplier", htmlspecialchars($row["supplier"]));
        $b->addChild("image_url", htmlspecialchars($row["image_url"] ?? 'https://via.placeholder.com/200x300?text=No+Image'));
        $b->addChild("avg_rating", round($ratingData['avg_rating'] ?? 0, 1));
        $b->addChild("rating_count", $ratingData['rating_count'] ?? 0);
    }
    return $xml->asXML();
}

function getBookDetails($bookId)
{
    global $plutoniumConn;
    $bid = (int) $bookId;
    $stmt = $plutoniumConn->prepare("SELECT book_id, title, author, price, stock, category, supplier, image_url FROM books WHERE book_id = ?");
    $stmt->bind_param("i", $bid);
    $stmt->execute();
    $result = $stmt->get_result();
    $xml = new SimpleXMLElement("<book_details/>");
    if ($row = $result->fetch_assoc()) {
        $xml->addChild("status", "success");
        $xml->addChild("book_id", $row["book_id"]);
        $xml->addChild("title", htmlspecialchars($row["title"]));
        $xml->addChild("author", htmlspecialchars($row["author"]));
        $xml->addChild("price", $row["price"]);
        $xml->addChild("stock", $row["stock"] ?? 0);
        $xml->addChild("category", htmlspecialchars($row["category"]));
        $xml->addChild("supplier", htmlspecialchars($row["supplier"]));
        $xml->addChild("image_url", htmlspecialchars($row["image_url"] ?? 'https://via.placeholder.com/200x300?text=No+Image'));
    } else {
        $xml->addChild("status", "failure");
        $xml->addChild("message", "Book not found.");
    }
    return $xml->asXML();
}

function proceedNewRequestBook($a = null, $b = null, $c = null, $d = null, $e = null)
{
    global $plutoniumConn;

    if (is_array($a)) {
        $bookid = (int) ($a['bookid'] ?? 0);
        $customerid = (int) ($a['customerid'] ?? 0);
        $cardNumber = $plutoniumConn->real_escape_string($a['cardNumber'] ?? '');
        $address = $plutoniumConn->real_escape_string($a['address'] ?? '');
    } else {
        $bookid = (int) $a;
        $customerid = (int) $c;
        $cardNumber = $plutoniumConn->real_escape_string($d ?? '');
        $address = $plutoniumConn->real_escape_string($e ?? '');
    }
    $order_date = date('Y-m-d H:i:s');
    $status = 'pending';

    $stmt = $plutoniumConn->prepare("INSERT INTO orders (book_id, customer_id, card_number, delivery_address, order_date, status) VALUES (?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("iissss", $bookid, $customerid, $cardNumber, $address, $order_date, $status);

    $xml = new SimpleXMLElement('<result/>');

    if ($stmt->execute()) {
        $xml->addChild('status', 'success');
        $xml->addChild('message', 'Reservation received at Banbury (Africa)');
        $xml->addChild('order_id', $stmt->insert_id);
    } else {
        $xml->addChild('status', 'failure');
        $xml->addChild('message', $stmt->error);
    }
    return $xml->asXML();
}

function cancelReservation($orderId, $customerId)
{
    global $plutoniumConn;
    $conn = $plutoniumConn;
    $oid = (int) $orderId;
    $cid = (int) $customerId;
    $stmt = $conn->prepare("UPDATE orders SET status = 'cancelled' WHERE oid = ? AND customer_id = ? AND status = 'pending'");
    $stmt->bind_param("ii", $oid, $cid);

    $xml = new SimpleXMLElement('<result/>');

    if ($stmt->execute()) {
        if ($stmt->affected_rows > 0) {
            $xml->addChild('status', 'success');
            $xml->addChild('message', "Order $oid cancelled successfully at Banbury.");
        } else {
            $xml->addChild('status', 'failure');
            $xml->addChild('message', "Order $oid not found, or status is not pending/already cancelled.");
        }
    } else {
        $xml->addChild('status', 'failure');
        $xml->addChild('message', $stmt->error);
    }
    return $xml->asXML();
}

function confirmOrder($orderId, $supplierName)
{
    global $plutoniumConn;
    $conn = $plutoniumConn;
    $oid = (int) $orderId;
    $stmt = $conn->prepare("UPDATE orders SET status = 'confirmed' WHERE oid = ? AND status = 'pending'");
    $stmt->bind_param("i", $oid);

    $xml = new SimpleXMLElement('<result/>');

    if ($stmt->execute()) {
        if ($stmt->affected_rows > 0) {
            $xml->addChild('status', 'success');
            $xml->addChild('message', "Order $oid confirmed by $supplierName.");
        } else {
            $xml->addChild('status', 'failure');
            $xml->addChild('message', "Order $oid not found, or status is not pending.");
        }
    } else {
        $xml->addChild('status', 'failure');
        $xml->addChild('message', $stmt->error);
    }
    return $xml->asXML();
}

// =====================================================================
// STOCK MANAGEMENT FUNCTIONS
// =====================================================================

function getBookStock($bookId)
{
    global $plutoniumConn;
    $bid = (int) $bookId;
    $stmt = $plutoniumConn->prepare("SELECT stock FROM books WHERE book_id = ?");
    $stmt->bind_param("i", $bid);
    $stmt->execute();
    $result = $stmt->get_result();

    $xml = new SimpleXMLElement('<stock_info/>');
    if ($row = $result->fetch_assoc()) {
        $xml->addChild('status', 'success');
        $xml->addChild('book_id', $bid);
        $xml->addChild('stock', $row['stock']);
    } else {
        $xml->addChild('status', 'failure');
        $xml->addChild('message', 'Book not found');
    }
    return $xml->asXML();
}

function updateStock($bookId, $newStock)
{
    global $plutoniumConn;
    $bid = (int) $bookId;
    $stock = (int) $newStock;

    $stmt = $plutoniumConn->prepare("UPDATE books SET stock = ? WHERE book_id = ?");
    $stmt->bind_param("ii", $stock, $bid);

    $xml = new SimpleXMLElement('<result/>');
    if ($stmt->execute()) {
        $xml->addChild('status', 'success');
        $xml->addChild('message', 'Stock updated successfully');

        // If stock is now available, notify reservation customers
        if ($stock > 0) {
            require_once __DIR__ . '/../../includes/email.php';
            $notified = notifyReservationCustomers($bid, 'Plutonium', $plutoniumConn);
            $xml->addChild('notifications_sent', $notified);
        }
    } else {
        $xml->addChild('status', 'failure');
        $xml->addChild('message', $stmt->error);
    }
    return $xml->asXML();
}

// =====================================================================
// RESERVATION FUNCTIONS
// =====================================================================

function createReservation($bookId, $customerId)
{
    global $plutoniumConn;
    $bid = (int) $bookId;
    $cid = (int) $customerId;

    // Check if book is actually out of stock
    $stockStmt = $plutoniumConn->prepare("SELECT stock FROM books WHERE book_id = ?");
    $stockStmt->bind_param("i", $bid);
    $stockStmt->execute();
    $stockResult = $stockStmt->get_result();
    $stockData = $stockResult->fetch_assoc();

    $xml = new SimpleXMLElement('<result/>');

    if ($stockData && $stockData['stock'] > 0) {
        $xml->addChild('status', 'failure');
        $xml->addChild('message', 'Book is in stock. Please order directly.');
        return $xml->asXML();
    }

    // Check if reservation already exists
    $checkStmt = $plutoniumConn->prepare("SELECT reservation_id FROM reservations WHERE book_id = ? AND customer_id = ? AND status = 'waiting'");
    $checkStmt->bind_param("ii", $bid, $cid);
    $checkStmt->execute();
    $checkResult = $checkStmt->get_result();

    if ($checkResult->num_rows > 0) {
        $xml->addChild('status', 'failure');
        $xml->addChild('message', 'You already have an active reservation for this book.');
        return $xml->asXML();
    }

    // Create reservation
    $stmt = $plutoniumConn->prepare("INSERT INTO reservations (book_id, customer_id, status) VALUES (?, ?, 'waiting')");
    $stmt->bind_param("ii", $bid, $cid);

    if ($stmt->execute()) {
        $xml->addChild('status', 'success');
        $xml->addChild('message', 'Reservation created successfully. You will be notified when the book is available.');
        $xml->addChild('reservation_id', $stmt->insert_id);
    } else {
        $xml->addChild('status', 'failure');
        $xml->addChild('message', $stmt->error);
    }
    return $xml->asXML();
}

function cancelReservationByCustomer($reservationId, $customerId)
{
    global $plutoniumConn;
    $rid = (int) $reservationId;
    $cid = (int) $customerId;

    $stmt = $plutoniumConn->prepare("UPDATE reservations SET status = 'cancelled' WHERE reservation_id = ? AND customer_id = ? AND status = 'waiting'");
    $stmt->bind_param("ii", $rid, $cid);

    $xml = new SimpleXMLElement('<result/>');
    if ($stmt->execute()) {
        if ($stmt->affected_rows > 0) {
            $xml->addChild('status', 'success');
            $xml->addChild('message', 'Reservation cancelled successfully.');
        } else {
            $xml->addChild('status', 'failure');
            $xml->addChild('message', 'Reservation not found or already cancelled.');
        }
    } else {
        $xml->addChild('status', 'failure');
        $xml->addChild('message', $stmt->error);
    }
    return $xml->asXML();
}

function getCustomerReservations($customerId)
{
    global $plutoniumConn;
    $cid = (int) $customerId;

    $stmt = $plutoniumConn->prepare("
        SELECT r.reservation_id, r.book_id, r.reservation_date, r.status, r.notified,
               b.title, b.author, b.price, b.stock, b.image_url
        FROM reservations r
        JOIN books b ON r.book_id = b.book_id
        WHERE r.customer_id = ?
        ORDER BY r.reservation_date DESC
    ");
    $stmt->bind_param("i", $cid);
    $stmt->execute();
    $result = $stmt->get_result();

    $xml = new SimpleXMLElement('<reservations/>');
    while ($row = $result->fetch_assoc()) {
        $res = $xml->addChild('reservation');
        $res->addChild('reservation_id', $row['reservation_id']);
        $res->addChild('book_id', $row['book_id']);
        $res->addChild('title', htmlspecialchars($row['title']));
        $res->addChild('author', htmlspecialchars($row['author']));
        $res->addChild('price', $row['price']);
        $res->addChild('stock', $row['stock']);
        $res->addChild('image_url', htmlspecialchars($row['image_url']));
        $res->addChild('reservation_date', $row['reservation_date']);
        $res->addChild('status', $row['status']);
        $res->addChild('notified', $row['notified']);
        $res->addChild('supplier', 'Plutonium');
    }
    return $xml->asXML();
}

// =====================================================================
// RATING FUNCTIONS
// =====================================================================

function addRating($bookId, $customerId, $rating, $review = '')
{
    global $plutoniumConn;
    $bid = (int) $bookId;
    $cid = (int) $customerId;
    $rat = (int) $rating;
    $rev = $plutoniumConn->real_escape_string($review);

    // Validate rating
    if ($rat < 1 || $rat > 5) {
        $xml = new SimpleXMLElement('<result/>');
        $xml->addChild('status', 'failure');
        $xml->addChild('message', 'Rating must be between 1 and 5');
        return $xml->asXML();
    }

    // Insert or update rating (removed purchase requirement - anyone logged in can rate)
    $stmt = $plutoniumConn->prepare("
        INSERT INTO ratings (book_id, customer_id, rating, review) 
        VALUES (?, ?, ?, ?)
        ON DUPLICATE KEY UPDATE rating = ?, review = ?
    ");
    $stmt->bind_param("iiisis", $bid, $cid, $rat, $rev, $rat, $rev);

    $xml = new SimpleXMLElement('<result/>');
    if ($stmt->execute()) {
        $xml->addChild('status', 'success');
        $xml->addChild('message', 'Rating submitted successfully');
    } else {
        $xml->addChild('status', 'failure');
        $xml->addChild('message', $stmt->error);
    }
    return $xml->asXML();
}

function getBookRatings($bookId)
{
    global $plutoniumConn;
    $bid = (int) $bookId;

    // Explicitly create central DB connection to avoid compilation/scope issues
    global $centralConn;
    if (!$centralConn) {
        $centralConn = new mysqli("localhost", "root", "", "rakbooks_central");
        if ($centralConn->connect_error) {
            error_log("ERROR: Manual central DB connection failed (Plutonium): " . $centralConn->connect_error);
            return '<ratings/>';
        }
        $centralConn->set_charset("utf8");
    }

    $stmt = $plutoniumConn->prepare("
        SELECT r.rating_id, r.rating, r.review, r.created_at, r.customer_id
        FROM ratings r
        WHERE r.book_id = ?
        ORDER BY r.created_at DESC
    ");
    $stmt->bind_param("i", $bid);
    $stmt->execute();
    $result = $stmt->get_result();

    $xml = new SimpleXMLElement('<ratings/>');
    while ($row = $result->fetch_assoc()) {
        // Get customer name from central DB
        $userStmt = $centralConn->prepare("SELECT full_name FROM users WHERE user_id = ?");
        $userStmt->bind_param("i", $row['customer_id']);
        $userStmt->execute();
        $userResult = $userStmt->get_result();
        $userData = $userResult->fetch_assoc();

        $rat = $xml->addChild('rating');
        $rat->addChild('rating_id', $row['rating_id']);
        $rat->addChild('rating', $row['rating']);
        $rat->addChild('review', htmlspecialchars($row['review']));
        $rat->addChild('customer_name', htmlspecialchars($userData['full_name'] ?? 'Anonymous'));
        $rat->addChild('created_at', $row['created_at']);
    }
    return $xml->asXML();
}

function getAverageRating($bookId)
{
    global $plutoniumConn;
    $bid = (int) $bookId;

    $stmt = $plutoniumConn->prepare("SELECT AVG(rating) as avg_rating, COUNT(*) as count FROM ratings WHERE book_id = ?");
    $stmt->bind_param("i", $bid);
    $stmt->execute();
    $result = $stmt->get_result();
    $data = $result->fetch_assoc();

    $xml = new SimpleXMLElement('<rating_info/>');
    $xml->addChild('book_id', $bid);
    $xml->addChild('average_rating', round($data['avg_rating'] ?? 0, 1));
    $xml->addChild('rating_count', $data['count'] ?? 0);
    return $xml->asXML();
}

// =====================================================================
// UPDATED ORDER FUNCTION WITH STOCK MANAGEMENT
// =====================================================================

function proceedNewRequestBookWithStock($bookid, $quantity, $customerid, $cardNumber, $address)
{
    global $plutoniumConn;

    $bid = (int) $bookid;
    $qty = (int) $quantity;
    $cid = (int) $customerid;
    $card = $plutoniumConn->real_escape_string($cardNumber);
    $addr = $plutoniumConn->real_escape_string($address);

    $xml = new SimpleXMLElement('<result/>');

    // Check stock
    $stockStmt = $plutoniumConn->prepare("SELECT stock FROM books WHERE book_id = ?");
    $stockStmt->bind_param("i", $bid);
    $stockStmt->execute();
    $stockResult = $stockStmt->get_result();
    $stockData = $stockResult->fetch_assoc();

    if (!$stockData) {
        $xml->addChild('status', 'failure');
        $xml->addChild('message', 'Book not found');
        return $xml->asXML();
    }

    if ($stockData['stock'] < $qty) {
        $xml->addChild('status', 'failure');
        $xml->addChild('message', 'Insufficient stock. Available: ' . $stockData['stock']);
        $xml->addChild('available_stock', $stockData['stock']);
        return $xml->asXML();
    }

    // Create order
    $order_date = date('Y-m-d H:i:s');
    $status = 'pending';

    $stmt = $plutoniumConn->prepare("INSERT INTO orders (book_id, customer_id, card_number, delivery_address, order_date, status) VALUES (?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("iissss", $bid, $cid, $card, $addr, $order_date, $status);

    if ($stmt->execute()) {
        // Decrease stock
        $updateStock = $plutoniumConn->prepare("UPDATE books SET stock = stock - ? WHERE book_id = ?");
        $updateStock->bind_param("ii", $qty, $bid);
        $updateStock->execute();

        $xml->addChild('status', 'success');
        $xml->addChild('message', 'Order placed successfully at Plutonium');
        $xml->addChild('order_id', $stmt->insert_id);
        $xml->addChild('remaining_stock', $stockData['stock'] - $qty);
    } else {
        $xml->addChild('status', 'failure');
        $xml->addChild('message', $stmt->error);
    }
    return $xml->asXML();
}
?>