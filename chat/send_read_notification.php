<?php
session_start();
$conn = new mysqli('localhost', 'root', '', 'messenger_db');

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

if (!isset($_SESSION['user'])) {
    header("Location: index.php");
    exit();
}

$current_user = $_SESSION['user'];

// Получение ID другого пользователя
if (!isset($_GET['user_id'])) {
    die("Пользователь не выбран");
}

$other_user_id = (int) $_GET['user_id'];

// Получение имени другого пользователя
$result_user = $conn->query("SELECT * FROM users WHERE id=$other_user_id");
if ($result_user->num_rows === 0) {
    die("Пользователь не найден");
}
$other_user = $result_user->fetch_assoc();

// Получение ID текущего пользователя
$result_current = $conn->query("SELECT * FROM users WHERE name='$current_user'");
$current_user_data = $result_current->fetch_assoc();
$current_user_id = $current_user_data['id'];

// Обновляем активность
$conn->query("UPDATE users SET last_active=NOW() WHERE id=$current_user_id");

// Отправляем сообщение "Сообщение прочитано" текущему пользователю
$message_text = "Сообщение прочитано";

$stmt = $conn->prepare("INSERT INTO messages (sender_id, receiver_id, message) VALUES (?, ?, ?)");
$stmt->bind_param("iis", $current_user_id, $other_user_id, $message_text);
$stmt->execute();
$stmt->close();

// Перенаправление назад на предыдущую страницу
/*if (isset($_SERVER['HTTP_REFERER'])) {
    header("Location: " . $_SERVER['HTTP_REFERER']);
} else {
    // Если HTTP_REFERER не установлен, перенаправляем на главную или другую страницу
    header("Location: index.php");
}*/

header("Location: index.php");

//http://localhost/ chat_dev/send_read_notification.php?user_id=105

exit();
?>