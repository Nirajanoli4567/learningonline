<?php
// db.php

$DB_HOST = 'localhost';
$DB_USER = 'root';
$DB_PASS = '';   // your DB password
$DB_NAME = 'online_teach';
$DB_PORT = 3306; // default MySQL port

$conn = new mysqli($DB_HOST, $DB_USER, $DB_PASS, $DB_NAME, $DB_PORT);

if ($conn->connect_error) {
    die('Database connection error: ' . $conn->connect_error);
}

// set charset to handle unicode properly
$conn->set_charset('utf8mb4');
?>
