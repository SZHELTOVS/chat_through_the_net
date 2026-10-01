<?php
session_start();
$conn = new mysqli('localhost', 'root', '', 'messenger_db');

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$current_user = $_SESSION['user'];

// Получение ID текущего пользователя
$result_current = $conn->query("SELECT * FROM users WHERE name='" . $conn->real_escape_string($current_user) . "'");
$current_user_row = $result_current->fetch_assoc();

if (!$current_user_row) {
    die("Пользователь не найден");
}

$current_user_id = (int) $current_user_row['id'];
$other_user_id = (int) $_GET['user_id'];

// Обновляем статус 'read_status' для входящих сообщений, которые ещё не прочитаны
$current_time = date('Y-m-d H:i:s');
$conn->query("UPDATE messages SET read_status=1 WHERE receiver_id=$current_user_id AND sender_id=$other_user_id AND read_status=0 AND timestamp <= NOW() - INTERVAL 5 MINUTE");

header('Location: index.php');
exit();
?>