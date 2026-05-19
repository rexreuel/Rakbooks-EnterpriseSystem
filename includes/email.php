<?php
/**
 * Email notification system for RAKBooks
 * Sends notifications for reservation fulfillment
 */

function sendReservationNotification($customerEmail, $customerName, $bookTitle, $supplier)
{
    $subject = "📚 Your Reserved Book is Now Available!";

    $message = "
    <html>
    <head>
        <style>
            body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
            .container { max-width: 600px; margin: 0 auto; padding: 20px; }
            .header { background: #2c3e50; color: white; padding: 20px; text-align: center; }
            .content { background: #f9f9f9; padding: 20px; border: 1px solid #ddd; }
            .book-info { background: white; padding: 15px; margin: 15px 0; border-left: 4px solid #3498db; }
            .button { display: inline-block; background: #2ecc71; color: white; padding: 12px 30px; text-decoration: none; border-radius: 5px; margin-top: 15px; }
            .footer { text-align: center; color: #7f8c8d; font-size: 12px; margin-top: 20px; }
        </style>
    </head>
    <body>
        <div class='container'>
            <div class='header'>
                <h1>📚 RAKBooks</h1>
            </div>
            <div class='content'>
                <h2>Great News, " . htmlspecialchars($customerName) . "!</h2>
                <p>The book you reserved is now back in stock and ready to order.</p>
                
                <div class='book-info'>
                    <strong>Book:</strong> " . htmlspecialchars($bookTitle) . "<br>
                    <strong>Supplier:</strong> " . htmlspecialchars($supplier) . "
                </div>
                
                <p>Don't wait too long - stock is limited!</p>
                
                <a href='http://localhost/RAKBooks/public/index.php' class='button'>Browse Books Now</a>
            </div>
            <div class='footer'>
                <p>&copy; 2025 RAKBooks - Multi-Supplier Book Distribution System</p>
                <p>Banbury • Cerebro • Plutonium</p>
            </div>
        </div>
    </body>
    </html>
    ";

    $headers = "MIME-Version: 1.0" . "\r\n";
    $headers .= "Content-type:text/html;charset=UTF-8" . "\r\n";
    $headers .= "From: RAKBooks <noreply@rakbooks.com>" . "\r\n";

    // In development, log instead of sending
    if (function_exists('mail')) {
        return mail($customerEmail, $subject, $message, $headers);
    } else {
        error_log("EMAIL NOTIFICATION: To: $customerEmail, Subject: $subject");
        error_log("Book: $bookTitle from $supplier is now available for $customerName");
        return true; // Simulate success in development
    }
}

function notifyReservationCustomers($bookId, $supplier, $conn)
{
    // Get customer details for all waiting reservations
    $stmt = $conn->prepare("
        SELECT r.reservation_id, r.customer_id 
        FROM reservations r 
        WHERE r.book_id = ? AND r.status = 'waiting' AND r.notified = FALSE
    ");
    $stmt->bind_param("i", $bookId);
    $stmt->execute();
    $result = $stmt->get_result();

    $notifiedCount = 0;

    while ($row = $result->fetch_assoc()) {
        // Get customer info from central database
        require_once __DIR__ . '/db_central.php';
        global $centralConn;

        $userStmt = $centralConn->prepare("
            SELECT email, full_name, email_notifications 
            FROM users 
            WHERE user_id = ?
        ");
        $userStmt->bind_param("i", $row['customer_id']);
        $userStmt->execute();
        $userResult = $userStmt->get_result();

        if ($user = $userResult->fetch_assoc()) {
            if ($user['email_notifications']) {
                // Get book title
                $bookStmt = $conn->prepare("SELECT title FROM books WHERE book_id = ?");
                $bookStmt->bind_param("i", $bookId);
                $bookStmt->execute();
                $bookResult = $bookStmt->get_result();
                $book = $bookResult->fetch_assoc();

                // Send notification
                if (
                    sendReservationNotification(
                        $user['email'],
                        $user['full_name'],
                        $book['title'],
                        $supplier
                    )
                ) {
                    // Mark as notified
                    $updateStmt = $conn->prepare("
                        UPDATE reservations 
                        SET notified = TRUE 
                        WHERE reservation_id = ?
                    ");
                    $updateStmt->bind_param("i", $row['reservation_id']);
                    $updateStmt->execute();
                    $notifiedCount++;
                }
            }
        }
    }

    return $notifiedCount;
}
?>