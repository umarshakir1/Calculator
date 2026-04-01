<?php
session_start();
require 'db.php';

// Redirect if user is not logged in
function checkAuth() {
    if (!isset($_SESSION['user_id'])) {
        header("Location: ../views/login.php");
        exit();
    }
}
if (!isset($_SESSION['user_id'])) {
    header("Location: views/login.php");
    exit();
}

// Logout function
if (isset($_GET['logout'])) {
    session_destroy();
    header("Location: ../views/login.php");
    exit();
}
?>
