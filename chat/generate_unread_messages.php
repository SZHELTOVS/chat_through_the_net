<?php
// generate_unread_messages.php – создаёт непрочитанные сообщения (read_status=0)

$conn = new mysqli('localhost', 'root', '', 'messenger_db');
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Получаем всех пользователей (кроме, возможно, администратора)
$usersResult = $conn->query("SELECT id FROM users WHERE name != 'Большакова Ю.В.'");
$userIds = [];
while ($row = $usersResult->fetch_assoc()) {
    $userIds[] = $row['id'];
}

if (count($userIds) < 2) {
    die("Нужно минимум 2 пользователя.");
}

$messagesCount = 5000; // сколько непрочитанных создать
$texts = ['Срочно!', 'Проверь отчёт', 'Когда будешь?', 'Привет', 'Добрый день'];

$start = microtime(true);

// Вставляем пачками
$batchSize = 500;
$totalInserted = 0;
for ($i = 0; $i < $messagesCount; $i += $batchSize) {
    $batchCount = min($batchSize, $messagesCount - $i);
    $values = [];
    $params = [];
    $types = '';
    for ($j = 0; $j < $batchCount; $j++) {
        do {
            $sender = $userIds[array_rand($userIds)];
            $receiver = $userIds[array_rand($userIds)];
        } while ($sender == $receiver);
        $text = $texts[array_rand($texts)];
        $timestamp = date('Y-m-d H:i:s', time() - rand(0, 3600 * 24));
        $values[] = "(?, ?, ?, ?, 0)"; // read_status = 0
        $types .= "iiss"; // sender, receiver, message, timestamp
        $params[] = $sender;
        $params[] = $receiver;
        $params[] = $text;
        $params[] = $timestamp;
    }
    $sql = "INSERT INTO messages (sender_id, receiver_id, message, timestamp, read_status) VALUES " . implode(', ', $values);
    $stmt = $conn->prepare($sql);
    $stmt->bind_param($types, ...$params);
    $stmt->execute();
    $totalInserted += $stmt->affected_rows;
    $stmt->close();
}

$time = round(microtime(true) - $start, 2);
echo "Создано $totalInserted непрочитанных сообщений за $time сек.\n";
$conn->close();
?>