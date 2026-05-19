<?php // views/banbury/search.php
// expects $books array (SimpleXMLElement items)
?>
<!doctype html>
<html>
<head><meta charset="utf-8"><title>Banbury — Search</title></head>
<body>
  <h2>Banbury — Available Books</h2>
  <a href="/RAKBooks/views/banbury/order.php">Place Order</a>  <!-- or route to controller -->
  <ul>
    <?php if (empty($books)): ?>
      <li>No books available</li>
    <?php else: foreach ($books as $b): ?>
      <li>
        <strong><?=htmlspecialchars($b->title)?></strong>
         — <?=htmlspecialchars($b->author)?>
         — $<?=htmlspecialchars($b->price)?>
         (ID: <?=htmlspecialchars($b->book_id)?>)
      </li>
    <?php endforeach; endif; ?>
  </ul>
  <p><a href="/RAKBooks/index.php">Back</a></p>
</body>
</html>
