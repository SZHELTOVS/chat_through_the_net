<?php
session_start();
$conn = new mysqli('localhost', 'root', '', 'messenger_db');

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$current_user_id = '64'; // id админа

$receiver_id = (int)$_GET['id'];
//$receiver_id = 1; // id получателя

//$receiver_ids = $conn->query("SELECT id FROM users WHERE in_archive !='1'&& in_it = '1'");
$message_text = "Проверь СПФС!";

$stmt = $conn->prepare("INSERT INTO messages (sender_id, receiver_id, message) VALUES (?, ?, ?)");

$other_user_id_int = $receiver_id;
$stmt->bind_param("iis", $current_user_id, $other_user_id_int, $message_text);
$stmt->execute();



//http://localhost/chat/send_notification_check_spfs.php?id=1

exit();
?>