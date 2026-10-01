<?php
session_start();
$conn = new mysqli('localhost', 'root', '', 'messenger_db');

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Проверяем, есть ли текущий пользователь
if (!isset($_SESSION['user'])) {
    http_response_code(403);
    echo json_encode(['error' => 'Unauthorized']);
    exit();
}

$current_user = $_SESSION['user'];

// Проверяем параметры
if (!isset($_POST['status'])) {
    http_response_code(400);
    echo json_encode(['error' => 'No status provided']);
    exit();
}

$status = $_POST['status'];
$_SESSION['status'] = $status;

/*$allowed_statuses = ['Без статуса', 'Занят', 'Нет на месте', 'В отпуске'];

// Валидация статуса
if (!in_array($status, $allowed_statuses)) {
    http_response_code(400);
    echo json_encode(['error' => 'Invalid status']);
    exit();
}*/

// Обновляем статус пользователя в таблице users
$stmt = $conn->prepare("UPDATE users SET status=? WHERE name=?");
$stmt->bind_param("ss", $status, $current_user);
$stmt->execute();
$stmt->close();

echo json_encode(['success' => true]);
?>
