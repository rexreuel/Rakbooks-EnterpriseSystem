<?php
$DB_HOST = "localhost";
$DB_USER = "root";
$DB_PASS = "";
$DB_NAME = "plutonium";

$plutoniumConn = new mysqli($DB_HOST, $DB_USER, $DB_PASS, $DB_NAME);

if ($plutoniumConn->connect_error) {
    die("DB connection failed: " . $plutoniumConn->connect_error);
}
$plutoniumConn->set_charset("utf8");
?>