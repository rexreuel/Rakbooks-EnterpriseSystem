<?php
require_once __DIR__ . '/functions.php';

$params = [
    'bookid' => 1,
    'bookQuantity' => 1,
    'customerid' => 101,
    'cardNumber' => "123456789",
    'address' => "Testing Address"
];

echo proceedNewRequestBook($params);
