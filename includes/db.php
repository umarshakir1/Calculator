<?php
$host = 'localhost';
$dbname = 'cal_db';
$username = 'root';
$password = 'Admin123!!!';

$conn = new mysqli($host, $username, $password, $dbname);

if ($conn->connect_error) {
    die("Database connection failed: " . $conn->connect_error);
}
?>
    