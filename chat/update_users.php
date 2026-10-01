<?php
session_start();
$conn = new mysqli('p:127.0.0.1', 'root', '', 'messenger_db');

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

if (!isset($_SESSION['user'])) {
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(array('error' => 'Unauthorized'));
    exit();
}

$current_user = $_SESSION['user'];
session_write_close();

// Оптимизированный запрос: получаем всех пользователей и количество непрочитанных для текущего пользователя за один раз
$current_user_escaped = $conn->real_escape_string($current_user);

// Получаем ID один раз, а не в подзапросе
$stmt = $conn->prepare("SELECT id FROM users WHERE name = ?");
$stmt->bind_param("s", $current_user_escaped);
$stmt->execute();
$current_user_id = (int)$stmt->get_result()->fetch_assoc()['id'];
$stmt->close();

// Теперь запрос без вложенного SELECT
$query = "
    SELECT u.id, u.name, u.last_active, u.status, u.in_archive,
           COUNT(m.id) AS unread
    FROM users u
    LEFT JOIN messages m ON m.sender_id = u.id 
                         AND m.receiver_id = $current_user_id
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