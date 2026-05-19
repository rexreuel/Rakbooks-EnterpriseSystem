<?php
$DB_HOST = "localhost";
$DB_USER = "root";
$DB_PASS = "";
$DB_NAME = "banbury";

$banburyConn = new mysqli($DB_HOST, $DB_USER, $DB_PASS, $DB_NAME);

if ($banburyConn->connect_error) {
    die("DB connection failed: " . $banburyConn->connect_error);
}

$banburyConn->set_charset("utf8");
?>
