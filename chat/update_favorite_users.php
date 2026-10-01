<?php
session_start();
// Подключение к базе данных
$mysqli = new mysqli('localhost', 'root', '', 'messenger_db');

if ($mysqli->connect_error) {
    http_response_code(500);
    die('Ошибка подключения: (' . $mysqli->connect_errno . ') ' . $mysqli->connect_error);
}

// Получение данных POST
$username = isset($_SESSION['user']) ? $_SESSION['user'] : '';
$favorite_users = isset($_POST['favorite_users']) ? trim($_POST['favorite_users']) : '';

if (!$username) {
    http_response_code(400);
    echo 'Параметр username обязателен';
    exit;
}

// Обновление favorite_users у пользователя
$stmt = $mysqli->prepare("UPDATE users SET favorite_users = ? WHERE name = ?");
if (!$stmt) {
    http_response_code(500);
    echo 'Ошибка подготовки запроса: ' . $mysqli->error;
    exit;
}

$stmt->bind_param('ss', $favorite_users, $username);

if ($stmt->execute()) {
    echo 'Обновлено успешно';
} else {
    http_response_code(500);
    echo 'Ошибка при обновлении: ' . $stmt->error;
}

$stmt->close();
$mysqli->close();
?>