<?php
$servername = "localhost";
$username = "root";   // default MySQL user
$password = "";       // leave empty if you set no password
$database = "login_project";
$port = 3307;         // since your MySQL runs on 3307

// Create connection
$conn = new mysqli($servername, $username, $password, $database, $port);

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}
?>
