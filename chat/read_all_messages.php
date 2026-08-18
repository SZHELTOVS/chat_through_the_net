<?php
session_start();
$conn = new mysqli('localhost', 'root', '', 'messenger_db');

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

if (!isset($_SESSION['user'])) {
    //die("Ошибка: невозможно прочитать сообщения без cookie!");
	echo "<script>
			alert('Ошибка: невозможно прочитать входящие сообщения с очищенными cookie! Выполняется генерация новых cookie.');
			window.location.href = 'index.php';
		</script>";
}

$current_user = $_SESSION['user'];

if (!isset($_SESSION['user'])) {
    header("Location: index.php");
    exit();
}

// Получение ID текущего пользователя
$result_current = $conn->query("SELECT * FROM users WHERE name='" . $conn->real_escape_string($current_user) . "'");
$current_user_row = $result_current->fetch_assoc();

if (!$current_user_row) {
    die("Пользователь не найден");
}

$current_user_id = (int) $current_user_row['id'];

// Обновляем статус 'read_status' для входящих сообщений, которые ещё не прочитаны
$conn->query("UPDATE messages SET read_status=1 WHERE receiver_id=$current_user_id AND read_status=0");

header('Location: index.php');
exit();
?>