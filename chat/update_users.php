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

// Получаем список пользователей, исключая текущего
$result_users = $conn->query("SELECT * FROM users ORDER BY name ASC");

$users_data = array();

if ($result_users) {
    while ($user = $result_users->fetch_assoc()) {
        $user_id = (int)$user['id'];
        $current_user_escaped = $conn->real_escape_string($current_user);
        // Количество непрочитанных сообщений
        $res_unread = $conn->query(
            "SELECT COUNT(*) as cnt FROM messages WHERE sender_id=$user_id AND receiver_id=(SELECT id FROM users WHERE name='$current_user_escaped') AND read_status=0"
        );
        $count_row = $res_unread ? $res_unread->fetch_assoc() : array('cnt' => 0);
        $last_active = $user['last_active']; // время последней активности
        $status = $user['status']; // получаем статус пользователя
		$in_archive = $user['in_archive'];

        $users_data[] = array(
            'id' => $user_id,
            'name' => $user['name'],
            'unread' => (int)$count_row['cnt'],
            'last_active' => $last_active,
            'status' => $status,
			'in_archive' => $in_archive,
        );

        if ($res_unread) {
            $res_unread->free();
        }
    }
    $result_users->free();
}

header('Content-Type: application/json; charset=utf-8');
echo json_encode($users_data);
?>
