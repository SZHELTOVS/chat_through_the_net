<?php
// Подключение к базе данных
$mysqli = new mysqli('localhost', 'root', '', 'messenger_db');

if ($mysqli->connect_error) {
    die('Ошибка подключения в set_ver.php (' . $mysqli->connect_errno . '): ' . $mysqli->connect_error);
}

// Проверяем, есть ли в URL параметр 'ver'
if (isset($_GET['ver'])) {
    $ver_value = $_GET['ver'];
    // Устанавливаем cookie на 30 дней
    setcookie("ver", $ver_value, time() + (30 * 24 * 60 * 60), "/");
    
    // Получаем имя пользователя из cookie
    if (isset($_COOKIE['username'])) {
        $username = $_COOKIE['username'];
        
        // Экранируем значение для безопасной вставки в запрос
        $safe_ver = $mysqli->real_escape_string($ver_value);
        $safe_username = $mysqli->real_escape_string($username);
        
        // Обновляем поле 'version' в таблице users
        $query = "UPDATE users SET version = '$safe_ver' WHERE name = '$safe_username'";
        $mysqli->query($query);
        
        // Можно проверить успешность обновления
        if ($mysqli->affected_rows > 0) {
            // Обновление успешно
        } else {
            // Пользователь не найден или обновление не произошло
        }
    } else {
        // Имя пользователя не установлено в cookie
    }
}

// Читаем сообщения старше 7 дней
if (!isset($_COOKIE['readWeek']) || $_COOKIE['readWeek'] !== '1') {
	$username = $_COOKIE['username'];
	$mysqli->query("UPDATE messages
					SET read_status = 1
					WHERE receiver_id = (
						SELECT id FROM users WHERE name = '$username'
					)
					AND read_status = 0
					AND timestamp < NOW() - INTERVAL 7 DAY;");

} else {}


// Обновление времени жизни cookie файлов
$cookie_expire_time = time() + (30 * 24 * 60 * 60); // 30 дней

// Получаем список всех cookie
if (isset($_COOKIE) && is_array($_COOKIE)) {
    foreach ($_COOKIE as $name => $value) {
        // Обновляем cookie, устанавливая срок истечения на 30 дней вперед
		if ($name != 'username') setcookie($name, $value, $cookie_expire_time, "/");
    }
	
	// Костыль для исправления косяка старой версии
	setcookie('username', '', time() - 3600, '/');
	setcookie("ver", $ver_value, time() + (30 * 24 * 60 * 60), "/");
}

// Время в секундах для 3 дней
//$life_time = 3 * 24 * 60 * 60;
$life_time = 3 * 24 * 60 * 60;
$days_ago = time() - $life_time;

// Получаем все файлы, у которых дата загрузки ранее 3 дней назад
$result = $mysqli->query("SELECT * FROM files WHERE uploaded_at < FROM_UNIXTIME($days_ago)");

if ($result === false) {
    die("Ошибка запроса: " . $mysqli->error);
}

// Обрабатываем каждый файл
while ($file = $result->fetch_assoc()) {
    $file_path = $file['filepath'];

    // Удаляем файл с диска, если существует
    if (file_exists($file_path)) {
        unlink($file_path);
    }

    // Удаляем запись из базы данных
    $file_id = (int)$file['id'];
    $mysqli->query("DELETE FROM files WHERE id=$file_id");
}

header('Location: index.php');
exit();
?>