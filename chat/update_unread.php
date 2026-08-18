<?php
session_start();
$conn = new mysqli('localhost', 'root', '', 'messenger_db');

if ($conn->connect_error || !isset($_SESSION['user'])) {
    exit();
}

$current_user = $_SESSION['user'];

// Обновляем время последней активности
$conn->query("UPDATE users SET last_active=NOW() WHERE name='$current_user'");

// Получаем ID текущего пользователя
$result_user = $conn->query("SELECT id FROM users WHERE name='$current_user'");
if ($result_user->num_rows === 0) {
    exit();
}
$current_user_id = $result_user->fetch_assoc()['id'];

// Получаем все непрочитанные сообщения, отправленные кем-то другим
$res_unread = $conn->query(
    "SELECT m.sender_id, m.message, m.timestamp, u.name AS sender_name
     FROM messages m
     JOIN users u ON m.sender_id = u.id
     WHERE m.receiver_id=$current_user_id AND m.read_status=0 AND m.sender_id != $current_user_id
     ORDER BY m.timestamp ASC"
);

$messages_text = '';
while ($row = $res_unread->fetch_assoc()) {
    $sender = htmlspecialchars($row['sender_name']);
    $sender_id = htmlspecialchars($row['sender_id']);
    $message_full = $row['message'];
    if (mb_strlen($message_full) > 100) {
        $message_short = mb_substr($message_full, 0, 100) . "...";
    } else {
        $message_short = $message_full;
    }
    $message = htmlspecialchars($message_short);
	
	// Проверяем cookie об уведомлении
	if (isset($_COOKIE['showReadNotification']) && $_COOKIE['showReadNotification'] === '1' && $message === "Сообщение прочитано") {
		// Проверка, чтобы пропускать сообщение, если оно равно "Сообщение прочитано"
		continue;
	}

    $timestamp = $row['timestamp'];
    $dateTime = new DateTime($timestamp);
    $formatted_date = $dateTime->format('d F H:i');

    $months = [
        'January' => 'янв', 'February' => 'фев', 'March' => 'мар', 'April' => 'апр',
        'May' => 'май', 'June' => 'июн', 'July' => 'июл', 'August' => 'авг',
        'September' => 'сен', 'October' => 'окт', 'November' => 'ноя', 'December' => 'дек'
    ];
    $formatted_date = strtr($formatted_date, $months);
    $timestamp_safe = htmlspecialchars($formatted_date);

    $messages_text .= "$sender_id$$sender $timestamp_safe: $message\n\n";
}

// Получаем количество непрочитанных сообщений
$res_unread_count = $conn->query(
	"SELECT 
		id as cnt 
	FROM 
		messages
	WHERE 
		receiver_id = $current_user_id
	ORDER BY 
		timestamp DESC
	LIMIT 1;
	"
);
$row = $res_unread_count->fetch_assoc();
$unread_count = (int)$row['cnt'];

$old_ver = '';

// Записываем в куки
setcookie(
    'text_unread',
    $old_ver,
    time() + 3600 * 24 * 30, // 30 дней
    '/' // путь
);
setcookie(
    'unread_messages',
    (string)$unread_count,
    time() + 3600 * 24 * 30, // 30 дней
    '/' // путь
);


// Возвращаем JSON
header('Content-Type: application/json');
echo json_encode([
    'messages_text' => $messages_text,
    'unread_count' => $unread_count
]);
?>