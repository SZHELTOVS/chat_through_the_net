<?php
// generate_messages.php – создаёт тестовые сообщения между пользователями

$conn = new mysqli('localhost', 'root', '', 'messenger_db');
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Получаем всех пользователей (включая тестовых)
$usersResult = $conn->query("SELECT id FROM users");
$userIds = [];
while ($row = $usersResult->fetch_assoc()) {
    $userIds[] = $row['id'];
}

if (count($userIds) < 2) {
    die("Нужно минимум 2 пользователя для создания сообщений.");
}

// Сколько сообщений сгенерировать (можно менять)
$messagesToGenerate = 10000; // например, 10 000

// Массив текстов сообщений
$texts = [
    'Привет, как дела?',
    'Доброе утро!',
    'Когда будет отчёт?',
    'Всё хорошо, спасибо!',
    'Перезвони мне позже.',
    'Отправь файл, пожалуйста.',
    'Я на обеде, вернусь через час.',
    'Сделай это срочно!',
    'Спасибо за помощь.',
    'Не забудь про встречу в 15:00.',
    'Тестовое сообщение для нагрузки.',
    'Проверка производительности.',
    'Как твой проект?',
    'Отлично, всё работает.',
    'Нужно обсудить новый план.'
];

$startTime = microtime(true);

// Вставляем пачками по 1000 для скорости
$batchSize = 1000;
$totalInserted = 0;

for ($i = 0; $i < $messagesToGenerate; $i += $batchSize) {
    $batchCount = min($batchSize, $messagesToGenerate - $i);
    $values = [];
    $params = [];
    $types = '';

    for ($j = 0; $j < $batchCount; $j++) {
        // Случайные отправитель и получатель (разные)
        do {
            $sender = $userIds[array_rand($userIds)];
            $receiver = $userIds[array_rand($userIds)];
        } while ($sender == $receiver);

        $text = $texts[array_rand($texts)];
        $timestamp = date('Y-m-d H:i:s', time() - rand(0, 30 * 24 * 3600));

        // 4 плейсхолдера, 4 параметра
        $values[] = "(?, ?, ?, ?)";
        $types .= "iiss"; // int, int, string, string
        $params[] = $sender;
        $params[] = $receiver;
        $params[] = $text;
        $params[] = $timestamp;
    }

    $sql = "INSERT INTO messages (sender_id, receiver_id, message, timestamp) VALUES " . implode(', ', $values);
    $stmt = $conn->prepare($sql);
    $stmt->bind_param($types, ...$params);
    $stmt->execute();
    $totalInserted += $stmt->affected_rows;
    $stmt->close();
}

$time = round(microtime(true) - $startTime, 2);
echo "Вставлено $totalInserted сообщений за $time секунд.\n";
$conn->close();
?>