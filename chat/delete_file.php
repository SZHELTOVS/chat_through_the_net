<?php
session_start();
$conn = new mysqli('localhost', 'root', '', 'messenger_db');

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Проверка авторизации
if (!isset($_SESSION['user'])) {
    die("Доступ запрещен");
}

// Получение ID файла
if (!isset($_GET['file_id'])) {
    die("Файл не указан");
}
$file_id = (int) $_GET['file_id'];

// Получение информации о файле
$result = $conn->query("SELECT * FROM files WHERE id=$file_id");
if ($result->num_rows === 0) {
    die("Файл не найден");
}
$file = $result->fetch_assoc();

// Получение текущего пользователя ID
$current_user_result = $conn->query("SELECT * FROM users WHERE name='" . $conn->real_escape_string($_SESSION['user']) . "'");
$current_user = $current_user_result->fetch_assoc();
$current_user_id = $current_user['id'];

// Проверка прав
if ($file['sender_id'] != $current_user_id && $file['receiver_id'] != $current_user_id) {
    die("Нет прав на удаление этого файла");
}

// Удаление файла с диска
$file_path = $file['filepath'];
if (file_exists($file_path)) {
    unlink($file_path);
}

// Удаление записи из БД
$conn->query("DELETE FROM files WHERE id=$file_id");

// Перенаправление обратно в чат
header("Location: chat.php?user_id=" . $file['receiver_id']);
exit();
?>
