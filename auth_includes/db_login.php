<?php

$hn = 'localhost:8889'; 
$db = 'public_library'; 
$un = 'root';          
$pw = 'root';          

$conn = new mysqli($hn, $un, $pw, $db);

if ($conn->connect_error) {
    error_log("Failed to connect to MySQL: " . $conn->connect_error);
    die("Connection to the database failed. Please try again later.");
}
$conn->set_charset("utf8mb4");

?>