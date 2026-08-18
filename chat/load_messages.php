<?php
session_start();
$conn = new mysqli('localhost', 'root', '', 'messenger_db');

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

if (!isset($_SESSION['user'])) {
    die("Не авторизован");
}

$current_user = $_SESSION['user'];

// Обновляем время последней активности
$conn->query("UPDATE users SET last_active=NOW() WHERE name='$current_user'");

if (!isset($_GET['user_id'])) {
    die("Пользователь не выбран");
}

$other_user_id = (int) $_GET['user_id'];


// Получение ID текущего пользователя
$result_current = $conn->query("SELECT * FROM users WHERE name='" . $conn->real_escape_string($current_user) . "'");
$current_user_row = $result_current->fetch_assoc();

if (!$current_user_row) {
    die("Пользователь не найден");
}

$current_user_id = (int) $current_user_row['id'];

$default_limit = 50;
// Проверка и установка cookie для countMessageInChat
if (isset($_COOKIE['countMessageInChat'])) {
    $limit = (int) $_COOKIE['countMessageInChat'];
} else {
    $limit = $default_limit;
    setcookie('countMessageInChat', $limit, time() + 3600 * 24 * 30, "/"); // cookie действует 30 дней
}

// Получение сообщений
$messages_result = $conn->query(
    "SELECT * FROM (
        SELECT * FROM messages
        WHERE (sender_id=$current_user_id AND receiver_id=$other_user_id) OR (sender_id=$other_user_id AND receiver_id=$current_user_id)
        ORDER BY timestamp DESC
        LIMIT $limit
    ) sub
    ORDER BY timestamp ASC"
);

// Обновляем статус 'read_status' для входящих сообщений, которые ещё не прочитаны
// Немедленное обновление статуса (при первом открытии чата)
if (!isset($_COOKIE['alwNot']) || $_COOKIE['alwNot'] !== '1') {
    $updateStmt = $conn->prepare("UPDATE messages SET read_status = 1 WHERE receiver_id = ? AND sender_id = ? AND read_status = 0");
    $updateStmt->bind_param("ii", $current_user_id, $other_user_id);
    $updateStmt->execute();
    $updatedRows = $updateStmt->affected_rows;
    $updateStmt->close();
    error_log("load_messages: IMMEDIATE update: $updatedRows rows for receiver $current_user_id, sender $other_user_id");
}

// Получение данных другого пользователя
$result_user = $conn->query("SELECT * FROM users WHERE id=$other_user_id");
$other_user = $result_user->fetch_assoc();
?>

<!DOCTYPE html>
<html lang="ru">
<head>
<meta charset="UTF-8" />
<meta http-equiv="X-UA-Compatible" content="IE=edge" /> <!-- Для IE -->
<meta name="viewport" content="width=device-width, initial-scale=1.0" />
<title>Чат</title>
<style>
/* Минимальная стилизация, совместимая с IE */
.message {
    padding: 8px;
    margin: 4px 0;
    border-radius: 4px;
}
.sent {
    background-color: #d0f0c0;
    text-align: right;
}
.received {
    background-color: #d0f0c0;
    text-align: left;
}
.read {
    background-color: #eaeaea;
}

</style>
</head>
<body>
<button onclick="increaseCount()">Загрузить больше</button>

<?php
$previous_date = null; // переменная для хранения даты предыдущего сообщения

// Массив месяцев на русском
$months = [
    1 => 'января',
    2 => 'февраля',
    3 => 'марта',
    4 => 'апреля',
    5 => 'мая',
    6 => 'июня',
    7 => 'июля',
    8 => 'августа',
    9 => 'сентября',
    10 => 'октября',
    11 => 'ноября',
    12 => 'декабря'
];

while ($msg = $messages_result->fetch_assoc()):
    $sender_name = ($msg['sender_id'] == $current_user_id) ? 'Вы' : htmlspecialchars($other_user['name']);
    $class = ($msg['sender_id'] == $current_user_id) ? 'sent' : 'received';
    if ($msg['read_status'] == 1) {
        $class .= ' read'; // добавляем класс для прочитанных сообщений
    }

    // Получаем дату сообщения в формате ГГГГ-ММ-ДД
    $message_date = date('Y-m-d', strtotime($msg['timestamp']));
    $message_time = date('H:i', strtotime($msg['timestamp'])); // Время в формате ЧЧ:ММ

    // Если дата изменилась, вставляем разделитель
    if ($previous_date !== $message_date) {
        // Получаем день, месяц и год
        $day = date('d', strtotime($msg['timestamp']));
        $month_num = intval(date('m', strtotime($msg['timestamp'])));
        $year = date('Y', strtotime($msg['timestamp']));
        $month_name = $months[$month_num];

        // Форматируем вывод даты: "ДД название месяца ГГГГ"
        $formatted_date = "$day $month_name $year";

        echo "<div style='text-align:center; margin:10px 0; font-weight:bold;'>$formatted_date</div>";
        $previous_date = $message_date;
    }
	
	$message_time = "$day $month_name $message_time";
?>
    <div class="message <?php echo $class; ?>">
        <span class="sender_name"><?php echo $sender_name; ?></span>
		<br>
		<?php echo nl2br(htmlspecialchars($msg['message'])); ?>
        <br>
        <small class="message_time"><?php echo $message_time; ?></small>
    </div>
<?php endwhile; ?>


</body>
</html>
