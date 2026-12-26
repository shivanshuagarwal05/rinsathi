<?php
$host = "sql311.infinityfree.com";
$user = "if0_43776290";
$password = "Pass5001";
$database = "if0_43776290_rinsathi";

$conn = new mysqli($host, $user, $password, $database);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}
$conn->set_charset("utf8mb4");
?>