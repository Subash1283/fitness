<?php
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "mydatabase";

$conn = new mysqli($servername, $username, $password, $dbname);
if ($conn->connect_error) {
    header('Content-Type: application/json');
    echo json_encode(['alertType' => 'danger', 'alertText' => 'Connection failed: ' . $conn->connect_error]);
    exit;
}
