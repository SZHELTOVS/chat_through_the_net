<?php
session_start();
$conn = new mysqli('localhost', 'root', '', 'messenger_db');

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$current_user_id = '64'; // id админа
//$receiver_ids = [1, 2, 3, 17]; // id получателей
$receiver_ids = $conn->query("SELECT id FROM users WHERE in_archive !='1'&& in_it = '1'");
$message_text = "Поступила информация из СФР о судебном ограничении";

$stmt = $conn->prepare("INSERT INTO messages (sender_id, receiver_id, message) VALUES (?, ?, ?)");

foreach ($receiver_ids as $other_user_id) {
	$other_user_id_int = (int)$other_user_id['id'];
    $stmt->bind_param("iis", $current_user_id, $other_user_id_int, $message_text);
    $stmt->execute();
}

$stmt->close();


//http://192.168.1.170/chat/send_system_message.php

exit();
?>