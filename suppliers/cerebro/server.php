<?php
ini_set("soap.wsdl_cache_enabled", "0");
ini_set('display_errors', 1);
error_reporting(E_ALL);

require_once __DIR__ . '/functions.php';

$wsdl = __DIR__ . "/service.wsdl";
$server = new SoapServer($wsdl);

// Register all functions
$server->addFunction([
    // Original functions
    "SearchAllBook",
    "getBookDetails",
    "proceedNewRequestBook",
    "cancelReservation",
    "confirmOrder",

    // Stock management
    "getBookStock",
    "updateStock",
    "proceedNewRequestBookWithStock",

    // Reservations
    "createReservation",
    "cancelReservationByCustomer",
    "getCustomerReservations",

    // Ratings
    "addRating",
    "getBookRatings",
    "getAverageRating"
]);

$server->handle();
?>