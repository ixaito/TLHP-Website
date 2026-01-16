<?php
//$host = "sql111.infinityfree.com";
//$dbname = "if0_40802877_lthp_passport";
//$username = "if0_40802877";      
//$password = "ngzvghRKWjkUMw";

$host = "localhost";
$dbname = "lthp_passport";
$username = "root";      
$password = "";

$conn = new mysqli($host, $username, $password, $dbname);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}
?>


