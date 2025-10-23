<?php
// Database connection settings
$host     = "localhost";   // usually "localhost" if using XAMPP
$user     = "root";        // default XAMPP MySQL user
$pass     = "";            // default XAMPP MySQL password is empty
$dbname   = "mgmschool";   // change to your database name

// Create connection
$conn = new mysqli($host, $user, $pass, $dbname);

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}
?>
