<?php
// Central database connection for RakBooks
$DB_HOST = "localhost";
$DB_USER = "root";
$DB_PASS = "";
$DB_NAME = "rakbooks_central";

$centralConn = new mysqli($DB_HOST, $DB_USER, $DB_PASS, $DB_NAME);

if ($centralConn->connect_error) {
    die("Central DB connection failed: " . $centralConn->connect_error);
}

$centralConn->set_charset("utf8");
?>