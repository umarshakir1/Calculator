<?php
// $hashedPassword = password_hash('Admin12348765', PASSWORD_BCRYPT);
//  echo $hashedPassword; die();
require 'includes/auth.php';
require 'vendor/autoload.php';
header("Location: views/dashboard.php");
exit();
?>