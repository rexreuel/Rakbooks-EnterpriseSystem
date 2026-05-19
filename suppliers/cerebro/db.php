<?php
$DB_HOST = "localhost";
$DB_USER = "root";
$DB_PASS = "";
$DB_NAME = "cerebro";

$cerebroConn = new mysqli($DB_HOST, $DB_USER, $DB_PASS, $DB_NAME);

if ($cerebroConn->connect_error) {
    die("DB connection failed: " . $cerebroConn->connect_error);
}

$cerebroConn->set_charset("utf8");
?>