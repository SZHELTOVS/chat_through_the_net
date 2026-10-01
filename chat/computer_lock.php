<?php
session_start();
$conn = new mysqli('localhost', 'root', '', 'messenger_db');

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

if (isset($_SESSION['user'])) {
	$username = $_SESSION['user'];

	$stmt = $conn->prepare("UPDATE users SET status='Нет на месте' WHERE name='$username'");
	$stmt->execute();

	$stmt->close();
}

//http://192.168.1.170/chat/send_system_message.php

exit();
?>