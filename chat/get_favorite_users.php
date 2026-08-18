<?php
session_start();
$conn = new mysqli('localhost', 'root', '', 'messenger_db');
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$current_user = $_SESSION['user'];

$result = $conn->query("SELECT favorite_users FROM users WHERE name='$current_user'"); // замените условие по необходимости

$row = $result->fetch_assoc();

echo json_encode(['favorite_users' => $row['favorite_users']]);
$conn->close();
?>