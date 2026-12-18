<?php

date_default_timezone_set('Asia/Kolkata');

$host = "localhost";
$username = "root";
$password = "";
$database = "ai_face_attendance";

$conn = new mysqli(
    $host,
    $username,
    $password,
    $database
);

if ($conn->connect_error) {
    die("Database Connection Failed: " . $conn->connect_error);
}

$conn->set_charset("utf8mb4");

?>