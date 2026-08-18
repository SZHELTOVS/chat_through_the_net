<?php
// Подключение к базе данных
$host = 'localhost';
$db   = 'messenger_db';
$user = 'root';
$pass = '';

$conn = new mysqli($host, $user, $pass, $db);
if ($conn->connect_error) {
    die("Ошибка подключения: " . $conn->connect_error);
}

// Обработка действий: удалить, изменить имя, сбросить пароль
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action']) && $_POST['action'] === 'update_status_only' && isset($_POST['user_id'])) {
        $user_id = intval($_POST['user_id']);
        if (isset($_POST['status'])) {
            $new_status = $_POST['status'];
            $stmt = $conn->prepare("UPDATE users SET status = ? WHERE id = ?");
            $stmt->bind_param("si", $new_status, $user_id);
            $stmt->execute();
            $stmt->close();
        }
    }
    // Другие проверки и действия для других форм можно оставить или убрать
}

// Получение списка пользователей для отображения
$result = $conn->query("SELECT * FROM users");
?>

<?php
// Получение списка пользователей с подсчетом сообщений, отсортированного по алфавиту
$query = "
SELECT u.*, 
       (SELECT COUNT(*) FROM messages m WHERE m.receiver_id = u.id) AS incoming_count,
       (SELECT COUNT(*) FROM messages m WHERE m.sender_id = u.id) AS outgoing_count,
       (SELECT COUNT(*) FROM messages m WHERE m.receiver_id = u.id AND m.read_status = 0) AS unread_count
FROM users u
ORDER BY u.name ASC"; // добавляем сортировку по имени
$result = $conn->query($query);
?>

<!DOCTYPE html>
<html lang="ru">
<head>
<meta charset="UTF-8" />
<title>Редактирование пользователей</title>
<style>
    body {
        font-family: Arial, sans-serif;
        min-width: 400px;
        font-size: 16px;
    }
    a {
        text-decoration: none;
        color: black;
    }
    a:hover {
        color: green;
    }
    a:focus,
    a:active {
        color: black;
    }
    
    .backButton {
        border: 1px solid black;
        border-radius: 4px;
        padding: 5px 15px;
        font-size: 16px;
        cursor: pointer;
        display: block;
        width: 60px;
        margin-top: 10px;
    }
    .backButton:hover {
        background-color: green;
        color: white;
    }
    select {
        font-size: 16px;
    }

    /* Новые стили для окраски строк по статусу */
    .statusNone {
        /*background-color: #f0f0f0;*/
    }
    .statusBusy {
		background-color: #FFC0C0; /* светлый красный */
	}
	.statusNotInPlace {
		background-color: #D2B48C; /* светлый SaddleBrown */
	}
	.statusVacation {
		background-color: #F0E68C; /* светлый DarkKhaki */
	}
	.statusOnSickLeave {
		background-color: #9ACD32; /* светлый OliveDrab */
	}
	.statusOnABusinessTrip {
		background-color: PaleVioletRed;
	}
</style>

<script>
	// Совместимый с IE способ для обновления числа непрочитанных сообщений
    function updateUnreadCount() {
        var xhr = new XMLHttpRequest();
        xhr.open('GET', 'update_unread.php', true);
        xhr.onreadystatechange = function() {
            if (xhr.readyState === 4 && xhr.status === 200) {
                // Можно добавить логику обновления интерфейса, если нужно
            }
        };
        xhr.send(null);
    }
	// Сохраняем непрочитанные сообщения в localStorage
	function updateMessagesAndSave() {
		var xhr = new XMLHttpRequest();
		xhr.open('GET', 'update_unread.php', true);
		xhr.onreadystatechange = function() {
			if (xhr.readyState === 4 && xhr.status === 200) {
				try {
					var response = JSON.parse(xhr.responseText);
					// Сохраняем messages_text в localStorage
					if (window.localStorage) {
						localStorage.setItem('messages_text', response.messages_text);
					}
					// Можно обновить интерфейс, например, вызвать функцию отображения сообщений
					// refreshMessages(); // если есть такая функция
				} catch (e) {
					console.error('Ошибка обработки ответа:', e);
				}
			}
		};
		xhr.send();
	}

    // Обновляем каждые 3 секунды
    setInterval(updateUnreadCount, 3000);
	// Обновляем каждые 3 секунды
    setInterval(updateMessagesAndSave, 3000);
	
    // Также вызываем при загрузке
    window.onload = function() {
        //updateUserList();
        updateUnreadCount();
		updateMessagesAndSave();
    };
</script>

</head>
<body>
<h2>Статусы пользователей</h2>
<a href="index.php" class="backButton"><strong>Выйти</strong></a><br>

<table border="1" cellpadding="10" cellspacing="0">
<tr>
    <th>№</th>
    <th>Пользователь</th>
    <th>Статус</th>
</tr>
<?php
    $number = 1;
    while ($row = $result->fetch_assoc()):
        // Определяем класс строки по статусу
        $status_class = '';
        switch ($row['status']) {
            case 'Без статуса':
                $status_class = 'statusNone';
                break;
            case 'Занят':
                $status_class = 'statusBusy';
                break;
            case 'Нет на месте':
                $status_class = 'statusNotInPlace';
                break;
            case 'В отпуске':
                $status_class = 'statusVacation';
                break;
            case 'На больничном':
                $status_class = 'statusOnSickLeave';
                break;
			case 'В командировке':
                $status_class = 'statusOnABusinessTrip';
                break;
            default:
                $status_class = '';
        }
?>
<!-- Внутри таблицы, для каждого пользователя: -->
<tr class="<?= $status_class ?>">
    <td><?= $number ?></td>
    <td><?= htmlspecialchars($row['name']) ?></td>
    <!-- Другие колонки остаются без изменений -->
    <td>
        <!-- Форма только для изменения статуса -->
        <form method="post" style="margin:0;">
            <input type="hidden" name="user_id" value="<?= $row['id'] ?>" />
            <input type="hidden" name="action" value="update_status_only" />
            <select name="status" onchange="this.form.submit()">
                <option value="Без статуса" <?= $row['status'] == 'Без статуса' ? 'selected' : '' ?>>Без статуса</option>
                <option value="Занят" <?= $row['status'] == 'Занят' ? 'selected' : '' ?>>Занят</option>
                <option value="Нет на месте" <?= $row['status'] == 'Нет на месте' ? 'selected' : '' ?>>Нет на месте</option>
                <option value="В отпуске" <?= $row['status'] == 'В отпуске' ? 'selected' : '' ?>>В отпуске</option>
                <option value="На больничном" <?= $row['status'] == 'На больничном' ? 'selected' : '' ?>>На больничном</option>
				<option value="В командировке" <?= $row['status'] == 'В командировке' ? 'selected' : '' ?>>В командировке</option>
            </select>
        </form>
    </td>
</tr>
<?php
	$number++;
	endwhile;
?>

<?php
	// Общее количество сообщений
	$result_total = $conn->query("SELECT COUNT(*) AS total_messages FROM messages");
	$row_total = $result_total->fetch_assoc();
	$total_messages = $row_total['total_messages'];

	// Количество сообщений за сегодня
	$result_today = $conn->query("SELECT COUNT(*) AS today_messages FROM messages WHERE DATE(timestamp) = CURDATE()");
	$row_today = $result_today->fetch_assoc();
	$today_messages = $row_today['today_messages'];
?>
</table>
<tr>
    <br><td colspan="6" style="text-align: right; font-weight: bold;">Всего сообщений: <?= $total_messages ?></td>
</tr>
<tr>
    <br><td colspan="6" style="text-align: right; font-weight: bold;">Сообщений за сегодня: <?= $today_messages ?></td>
</tr>

<?php
$conn->close();

// Обработка выхода
if (isset($_GET['logout'])) {
    unset($_SESSION['authenticated']);
    header('Location: ' . $_SERVER['PHP_SELF']);
    exit;
}
?>
</body>
</html>