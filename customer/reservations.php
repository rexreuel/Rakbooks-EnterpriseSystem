<?php
require_once __DIR__ . '/../includes/auth.php';

requireLogin();
requireRole('customer');

$currentUser = getCurrentUser();
$message = '';

// Handle reservation actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['cancel_reservation'])) {
        $reservationId = (int) $_POST['reservation_id'];
        $supplier = $_POST['supplier'];

        $wsdl = "http://localhost/RAKBooks/suppliers/" . strtolower($supplier) . "/service.wsdl";

        try {
            $client = new SoapClient($wsdl, ['cache_wsdl' => WSDL_CACHE_NONE]);
            $result = $client->cancelReservationByCustomer($reservationId, $currentUser['user_id']);
            $xml = simplexml_load_string($result);

            if ($xml->status == 'success') {
                $message = "<div class='alert alert-success'>✅ " . htmlspecialchars((string) $xml->message) . "</div>";
            } else {
                $message = "<div class='alert alert-error'>❌ " . htmlspecialchars((string) $xml->message) . "</div>";
            }
        } catch (Exception $e) {
            $message = "<div class='alert alert-error'>❌ Error: " . htmlspecialchars($e->getMessage()) . "</div>";
        }
    } elseif (isset($_POST['create_reservation'])) {
        $bookId = (int) $_POST['book_id'];
        $supplier = $_POST['supplier'];

        $wsdl = "http://localhost/RAKBooks/suppliers/" . strtolower($supplier) . "/service.wsdl";

        try {
            $client = new SoapClient($wsdl, ['cache_wsdl' => WSDL_CACHE_NONE]);
            $result = $client->createReservation($bookId, $currentUser['user_id']);
            $xml = simplexml_load_string($result);

            if ($xml->status == 'success') {
                $message = "<div class='alert alert-success'>✅ " . htmlspecialchars((string) $xml->message) . "</div>";
            } else {
                $message = "<div class='alert alert-error'>❌ " . htmlspecialchars((string) $xml->message) . "</div>";
            }
        } catch (Exception $e) {
            $message = "<div class='alert alert-error'>❌ Error: " . htmlspecialchars($e->getMessage()) . "</div>";
        }
    }
}

// Fetch reservations from all suppliers
$suppliers = ['banbury', 'cerebro', 'plutonium'];
$allReservations = [];

foreach ($suppliers as $supplier) {
    try {
        $wsdl = "http://localhost/RAKBooks/suppliers/" . $supplier . "/service.wsdl";
        $client = new SoapClient($wsdl, ['cache_wsdl' => WSDL_CACHE_NONE]);
        $result = $client->getCustomerReservations($currentUser['user_id']);
        $xml = simplexml_load_string($result);

        if ($xml && $xml->reservation) {
            foreach ($xml->reservation as $res) {
                $allReservations[] = [
                    'reservation_id' => (int) $res->reservation_id,
                    'book_id' => (int) $res->book_id,
                    'title' => (string) $res->title,
                    'author' => (string) $res->author,
                    'price' => (float) $res->price,
                    'stock' => (int) $res->stock,
                    'image_url' => (string) $res->image_url,
                    'reservation_date' => (string) $res->reservation_date,
                    'status' => (string) $res->status,
                    'notified' => (string) $res->notified === '1',
                    'supplier' => (string) $res->supplier
                ];
            }
        }
    } catch (Exception $e) {
        error_log("Error fetching reservations from $supplier: " . $e->getMessage());
    }
}

// Sort by date (most recent first)
usort($allReservations, function ($a, $b) {
    return strtotime($b['reservation_date']) - strtotime($a['reservation_date']);
});

// Handle quick reservation from URL
$quickBookId = $_GET['book_id'] ?? null;
$quickSupplier = $_GET['supplier'] ?? null;
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Reservations - RAKBooks</title>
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

        .alert-info {
            background: #d1ecf1;
            color: #0c5460;
            border: 1px solid #bee5eb;
        }

        .quick-reserve {
            background: white;
            padding: 25px;
            border-radius: 10px;
            margin-bottom: 20px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.08);
        }

        .reservations-grid {
            display: grid;
            gap: 20px;
        }

        .reservation-card {
            background: white;
            border-radius: 10px;
            padding: 20px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.08);
            display: grid;
            grid-template-columns: 120px 1fr auto;
            gap: 20px;
            align-items: center;
        }

        .res-image img {
            width: 120px;
            height: 160px;
            object-fit: cover;
            border-radius: 8px;
        }

        .res-details h3 {
            color: #2c3e50;
            margin-bottom: 8px;
        }

        .res-details p {
            color: #7f8c8d;
            margin: 4px 0;
            font-size: 0.95em;
        }

        .res-price {
            font-weight: 700;
            color: #27ae60;
            font-size: 1.2em;
        }

        .status-badge {
            display: inline-block;
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 0.85em;
            font-weight: 600;
            margin-top: 8px;
        }

        .status-waiting {
            background: #f39c12;
            color: white;
        }

        .status-fulfilled {
            background: #2ecc71;
            color: white;
        }

        .status-cancelled {
            background: #95a5a6;
            color: white;
        }

        .stock-status {
            padding: 8px 15px;
            border-radius: 6px;
            margin-top: 10px;
            font-weight: 600;
        }

        .stock-available {
            background: #d4edda;
            color: #155724;
        }

        .stock-unavailable {
            background: #f8d7da;
            color: #721c24;
        }

        .notified-badge {
            background: #3498db;
            color: white;
            padding: 4px 10px;
            border-radius: 15px;
            font-size: 0.8em;
            margin-left: 10px;
        }

        .res-actions {
            display: flex;
            flex-direction: column;
            gap: 10px;
        }

        .btn {
            padding: 10px 20px;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-weight: 600;
            text-decoration: none;
            text-align: center;
            transition: all 0.3s;
        }

        .btn-order {
            background: #2ecc71;
            color: white;
        }

        .btn-order:hover {
            background: #27ae60;
        }

        .btn-cancel {
            background: #e74c3c;
            color: white;
        }

        .btn-cancel:hover {
            background: #c0392b;
        }

        .btn-primary {
            background: #3498db;
            color: white;
        }

        .btn-primary:hover {
            background: #2980b9;
        }

        .empty-state {
            text-align: center;
            padding: 60px;
            background: white;
            border-radius: 10px;
        }

        .empty-state p {
            color: #7f8c8d;
            font-size: 1.2em;
            margin-bottom: 20px;
        }

        .empty-state a {
            color: #3498db;
            text-decoration: none;
            font-weight: 600;
        }

        .info-box {
            background: #e8f4f8;
            border-left: 4px solid #3498db;
            padding: 15px;
            border-radius: 6px;
            margin-bottom: 20px;
        }

        .info-box p {
            color: #2c3e50;
            margin: 5px 0;
        }
    </style>
</head>

<body>
    <?php include __DIR__ . '/../includes/navbar.php'; ?>

    <div class="container">
        <h1>🔖 My Reservations</h1>

        <?php if ($quickBookId && $quickSupplier): ?>
            <div class="quick-reserve">
                <h2>Create Reservation</h2>
                <p style="color: #7f8c8d; margin: 10px 0;">This book is currently out of stock. Create a reservation to be
                    notified when it becomes available.</p>
                <form method="POST">
                    <input type="hidden" name="book_id" value="<?= htmlspecialchars($quickBookId) ?>">
                    <input type="hidden" name="supplier" value="<?= htmlspecialchars($quickSupplier) ?>">
                    <button type="submit" name="create_reservation" class="btn btn-primary">
                        🔖 Reserve This Book
                    </button>
                </form>
            </div>
        <?php endif; ?>

        <?= $message ?>

        <div class="info-box">
            <p><strong>📧 Email Notifications:</strong> You will receive an email when your reserved books become
                available.</p>
            <p><strong>⏰ Auto-Reserve:</strong> Reservations are created automatically when you try to order
                out-of-stock books.</p>
        </div>

        <?php if (empty($allReservations)): ?>
            <div class="empty-state">
                <p>🔖 You have no reservations</p>
                <p style="font-size: 0.95em; color: #95a5a6;">Reservations are created when you try to order books that are
                    out of stock.</p>
                <a href="/RAKBooks/public/index.php">← Browse Books</a>
            </div>
        <?php else: ?>
            <div class="reservations-grid">
                <?php foreach ($allReservations as $res): ?>
                    <div class="reservation-card">
                        <div class="res-image">
                            <img src="<?= htmlspecialchars($res['image_url']) ?>" alt="<?= htmlspecialchars($res['title']) ?>">
                        </div>

                        <div class="res-details">
                            <h3><?= htmlspecialchars($res['title']) ?></h3>
                            <p>by <?= htmlspecialchars($res['author']) ?></p>
                            <p class="res-price">$<?= number_format($res['price'], 2) ?></p>
                            <p><strong>Supplier:</strong> <?= htmlspecialchars($res['supplier']) ?></p>
                            <p><strong>Reserved:</strong> <?= date('M d, Y', strtotime($res['reservation_date'])) ?></p>

                            <span class="status-badge status-<?= $res['status'] ?>">
                                <?= ucfirst($res['status']) ?>
                                <?php if ($res['notified']): ?>
                                    <span class="notified-badge">📧 Notified</span>
                                <?php endif; ?>
                            </span>

                            <?php if ($res['status'] === 'waiting'): ?>
                                <div class="stock-status <?= $res['stock'] > 0 ? 'stock-available' : 'stock-unavailable' ?>">
                                    <?php if ($res['stock'] > 0): ?>
                                        ✅ Now Available! Stock: <?= $res['stock'] ?>
                                    <?php else: ?>
                                        ⏳ Still Out of Stock
                                    <?php endif; ?>
                                </div>
                            <?php endif; ?>
                        </div>

                        <div class="res-actions">
                            <?php if ($res['status'] === 'waiting' && $res['stock'] > 0): ?>
                                <a href="/RAKBooks/public/index.php" class="btn btn-order">
                                    🛒 Order Now
                                </a>
                            <?php endif; ?>

                            <?php if ($res['status'] === 'waiting'): ?>
                                <form method="POST" style="margin: 0;">
                                    <input type="hidden" name="reservation_id" value="<?= $res['reservation_id'] ?>">
                                    <input type="hidden" name="supplier" value="<?= $res['supplier'] ?>">
                                    <button type="submit" name="cancel_reservation" class="btn btn-cancel"
                                        onclick="return confirm('Cancel this reservation?')">
                                        ❌ Cancel
                                    </button>
                                </form>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</body>

</html>