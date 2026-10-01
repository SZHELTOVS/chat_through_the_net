<?php
session_start();
$conn = new mysqli('localhost', 'root', '', 'messenger_db');

if ($conn->connect_error) {
    http_response_code(500);
    echo json_encode(['status' => 'error', 'message' => 'Database connection failed']);
    exit();
}

// Проверка авторизации
if (!isset($_SESSION['user'])) {
    http_response_code(403);
    echo json_encode(['status' => 'error', 'message' => 'Unauthorized']);
    exit();
}

if (!isset($_GET['file_id'])) {
    http_response_code(400);
    echo json_encode(['status' => 'error', 'message' => 'File ID not provided']);
    exit();
}

$file_id = (int) $_GET['file_id'];

// Получение файла по ID
$result = $conn->query("SELECT * FROM files WHERE id=$file_id");
if ($result->num_rows === 0) {
    echo json_encode(['status' => 'not_found']);
    exit();
}

$file = $result->fetch_assoc();

// Проверка существования файла на сервере
if (!file_exists($file['filepath'])) {
    echo json_encode(['status' => 'not_found']);
    exit();
} else {
    echo json_encode(['status' => 'exists']);
}
?>
