<?php
session_start();
$conn = new mysqli('localhost', 'root', '', 'messenger_db');

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

if (!isset($_SESSION['user'])) {
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(array('error' => 'Unauthorized'));
    exit();
}

$current_user = $_SESSION['user'];

// Обновляем время последней активности
$conn->query("UPDATE users SET last_active=NOW() WHERE name='$current_user'");

// Оптимизированный запрос: получаем всех пользователей и количество непрочитанных для текущего пользователя за один раз
$current_user_escaped = $conn->real_escape_string($current_user);
$query = "
    SELECT u.id, u.name, u.last_active, u.status, u.in_archive,
           COUNT(m.id) AS unread
    FROM users u
    LEFT JOIN messages m ON m.sender_id = u.id 
                         AND m.receiver_id = (SELECT id FROM users WHERE name = '$current_user_escaped')
                         AND m.read_status = 0
    GROUP BY u.id
    ORDER BY u.name ASC
";
$result_users = $conn->query($query);

$users_data = [];
if ($result_users) {
    while ($user = $result_users->fetch_assoc()) {
        $users_data[] = [
            'id' => (int)$user['id'],
            'name' => $user['name'],
            'unread' => (int)$user['unread'],
            'last_active' => $user['last_active'],
            'status' => $user['status'],
            'in_archive' => $user['in_archive']
        ];
    }
    $result_users->free();
}

header('Content-Type: application/json; charset=utf-8');
echo json_encode($users_data);
?>