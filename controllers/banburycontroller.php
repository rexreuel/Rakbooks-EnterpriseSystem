<?php
// controllers/banburyController.php
require_once __DIR__ . '/../suppliers/banbury/functions.php'; // has SearchAllBook and proceedNewRequestBook

// Show search page
function banbury_search() {
    // call SearchAllBook via local function (not SOAP client) — faster and simpler
    $xml = SearchAllBook(['srchkey'=>'', 'cuisine'=>'', 'author'=>'']);
    $books = [];
    $sx = simplexml_load_string($xml);
    if ($sx && isset($sx->book)) {
        foreach ($sx->book as $b) $books[] = $b;
    }
    // load view
    require __DIR__ . '/../views/banbury/search.php';
}

// Handle order submission and show order page
function banbury_order() {
    $response = null;
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $params = [
            'bookid' => (int)($_POST['bookid'] ?? 0),
            'bookQuantity' => (int)($_POST['qty'] ?? 1),
            'customerid' => (int)($_POST['customerid'] ?? 0),
            'cardNumber' => $_POST['card'] ?? '',
            'address' => $_POST['address'] ?? ''
        ];
        $respXml = proceedNewRequestBook($params); // local function in suppliers/banbury/functions.php
        $response = simplexml_load_string($respXml);
    }
    require __DIR__ . '/../views/banbury/order.php';
}
