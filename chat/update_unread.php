<?php
session_start();
$conn = new mysqli('p:127.0.0.1', 'root', '', 'messenger_db');

if ($conn->connect_error || !isset($_SESSION['user'])) {
    exit();
}

$current_user = $_SESSION['user'];
session_write_close();

$stmt = $conn->prepare("SELECT id FROM users WHERE name = ?");
$stmt->bind_param("s", $current_user);
$stmt->execute();
$row = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$row) {
    exit();
}
$current_user_id = (int)$row['id'];

// Непрочитанные сообщения — для внешнего приложения (popup-уведомления)
$res_unread = $conn->query(
    "SELECT m.sender_id, m.message, m.timestamp, u.name AS sender_name
     FROM messages m
     JOIN users u ON m.sender_id = u.id
     WHERE m.receiver_id=$current_user_id AND m.read_status=0 AND m.sender_id != $current_user_id
     ORDER BY m.timestamp ASC"
);

$messages_text = '';
while ($row2 = $res_unread->fetch_assoc()) {
    $sender = htmlspecialchars($row2['sender_name']);
    $sender_id = htmlspecialchars($row2['sender_id']);
    $message_full = $row2['message'];
    if (mb_strlen($message_full) > 100) {
        $message_short = mb_substr($message_full, 0, 100) . "...";
    } else {
        $message_short = $message_full;
    }
    $message = htmlspecialchars($message_short);

    if (isset($_COOKIE['showReadNotification']) && $_COOKIE['showReadNotification'] === '1' && $message === "Сообщение прочитано") {
        continue;
    }

    $timestamp = $row2['timestamp'];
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

// Счётчик непрочитанных
$stmt = $conn->prepare("SELECT COUNT(*) AS cnt FROM messages WHERE receiver_id = ? AND read_status = 0");
$stmt->bind_param("i", $current_user_id);
$stmt->execute();
$unread_count = (int)$stmt->get_result()->fetch_assoc()['cnt'];
$stmt->close();

header('Content-Type: application/json');
echo json_encode([
    'messages_text' => $messages_text,
    'unread_count' => $unread_count
]);