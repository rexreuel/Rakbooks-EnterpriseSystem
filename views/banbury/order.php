<?php // views/banbury/order.php
// expects $response (SimpleXMLElement or null)
?>
<!doctype html>
<html>
<head><meta charset="utf-8"><title>Banbury — Order</title></head>
<body>
  <h2>Place Order (Banbury)</h2>

  <?php if (!empty($response)): ?>
    <div>
      <p>Status: <?=htmlspecialchars($response->status)?></p>
      <p>Message: <?=htmlspecialchars($response->message)?></p>
      <?php if (!empty($response->order_id)): ?>
        <p>Order ID: <?=htmlspecialchars($response->order_id)?></p>
      <?php endif; ?>
    </div>
  <?php endif; ?>

  <form method="post" action="">
    <label>Book ID</label><br>
    <input type="number" name="bookid" required><br><br>

    <label>Quantity</label><br>
    <input type="number" name="qty" value="1" required><br><br>

    <label>Customer ID</label><br>
    <input type="number" name="customerid" value="10" required><br><br>

    <label>Card Number</label><br>
    <input type="text" name="card" required><br><br>

    <label>Address</label><br>
    <input type="text" name="address" required><br><br>

    <button type="submit">Place Order</button>
  </form>

  <p><a href="/RAKBooks/index.php">Back</a></p>
</body>
</html>
