<?php
$servername = "sql211.infinityfree.com";
$username   = "if0_39150941";
$password   = "c5SHMaHJYDXOwrR";
$dbname     = "if0_39150941_masjidalala";

// Create connection
$conn = new mysqli($servername, $username, $password, $dbname);

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}
?>
