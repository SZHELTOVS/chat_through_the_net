<?php
session_start();

// Обработка выхода
if (isset($_GET['logout'])) {
    unset($_SESSION['authenticated']);
    header('Location: ' . $_SERVER['PHP_SELF']);
    exit;
}

// Установите ваш пароль для доступа к странице
$access_password = 'AdminPHP123'; // Замените на свой пароль

// Обработка формы входа
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['login'])) {
    $password = $_POST['password'] ?? '';
    if ($password === $access_password) {
        $_SESSION['authenticated'] = true;
    } else {
        $error = "Неверный пароль.";
    }
}

// Если не аутентифицирован, показываем форму входа
if (!isset($_SESSION['authenticated']) || $_SESSION['authenticated'] !== true):
?>
<!DOCTYPE html>
<html lang="ru">
<head>
<meta charset="UTF-8" />
<title>Вход для редактирования пользователей</title>
<style>
	body {
			font-family: Arial, sans-serif;
		}
		a {
			text-decoration: none;
			color: black;
		}
		a:hover{
			color: green;
		},
		a:focus,
		a:active {
			color: black;
		}
</style>
</head>
<body>
<h2>Введите пароль для доступа</h2>
<?php if (isset($error)) echo "<p style='color:red;'>$error</p>"; ?>
<form method="post">
    <input type="password" name="password" placeholder="Пароль" required />
    <button type="submit" name="login">Войти</button>
</form>
<br><a href="settings.php"> <strong>Назад</strong> </a>
</body>
</html>
<?php
exit; // прекращаем выполнение, пока не авторизуемся
endif;

// --- Основной код страницы редактирования ---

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
    if (isset($_POST['action']) && isset($_POST['user_id'])) {
        $action = $_POST['action'];
        $user_id = intval($_POST['user_id']);

        if ($action === 'delete') {
            // Удаление сообщений связанных с пользователем
            $stmt = $conn->prepare("DELETE FROM messages WHERE sender_id = ? OR receiver_id = ?");
            $stmt->bind_param("ii", $user_id, $user_id);
            $stmt->execute();
            $stmt->close();

            // Удаление пользователя
            $stmt = $conn->prepare("DELETE FROM users WHERE id = ?");
            $stmt->bind_param("i", $user_id);
            $stmt->execute();
            $stmt->close();

            echo "Пользователь удалён.";
        } elseif ($action === 'update_name') {
            if (isset($_POST['name'])) {
                $new_name = trim($_POST['name']);
                if ($new_name !== '') {
                    // Обновление имени
                    $stmt = $conn->prepare("UPDATE users SET name = ? WHERE id = ?");
                    $stmt->bind_param("si", $new_name, $user_id);
                    $stmt->execute();
                    $stmt->close();
                    echo "Имя пользователя обновлено.";
                } else {
                    echo "Имя не может быть пустым.";
                }
            }
        } elseif ($action === 'reset_password') {
            // Сброс пароля (например, на пустой или фиксированный)
            $default_password = password_hash('', PASSWORD_DEFAULT);
            $stmt = $conn->prepare("UPDATE users SET password = ? WHERE id = ?");
            $stmt->bind_param("si", $default_password, $user_id);
            $stmt->execute();
            $stmt->close();
            echo "Пароль сброшен.";
        } elseif ($action === 'update_status') {
            if (isset($_POST['status'])) {
                $new_status = $_POST['status'];
                $stmt = $conn->prepare("UPDATE users SET status = ? WHERE id = ?");
                $stmt->bind_param("si", $new_status, $user_id);
                $stmt->execute();
                $stmt->close();
                //echo "Статус обновлён.";
            }
        } elseif ($action === 'update_archive') {
            // Обновление в архив
            $in_archive = isset($_POST['in_archive']) && $_POST['in_archive'] == '1' ? 1 : 0;
            $stmt = $conn->prepare("UPDATE users SET in_archive = ? WHERE id = ?");
            $stmt->bind_param("ii", $in_archive, $user_id);
            $stmt->execute();
            $stmt->close();
        } elseif ($action === 'update_in_it') {
            // Обновление в архив
            $in_it = isset($_POST['in_it']) && $_POST['in_it'] == '1' ? 1 : 0;
            $stmt = $conn->prepare("UPDATE users SET in_it = ? WHERE id = ?");
            $stmt->bind_param("ii", $in_it, $user_id);
            $stmt->execute();
            $stmt->close();
        } elseif ($action === 'update_office') {
            if (isset($_POST['office'])) {
                $new_office = $_POST['office'];
                $stmt = $conn->prepare("UPDATE users SET office = ? WHERE id = ?");
                $stmt->bind_param("si", $new_office, $user_id);
                $stmt->execute();
                $stmt->close();
                //echo "Офис обновлён.";
            }
        }
    }
}

// Получение списка пользователей для отображения
$result = $conn->query("SELECT * FROM users");
?>

<?php
// Получение списка пользователей с подсчетом сообщений
$query = "
SELECT u.*, 
       (SELECT COUNT(*) FROM messages m WHERE m.receiver_id = u.id) AS incoming_count,
       (SELECT COUNT(*) FROM messages m WHERE m.sender_id = u.id) AS outgoing_count,
	   (SELECT COUNT(*) FROM messages m WHERE m.receiver_id = u.id AND m.read_status = 0) AS unread_count
FROM users u
ORDER BY u.name ASC";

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
			min-width: 950px;
        }
        a {
            text-decoration: none;
            color: black;
        }
        a:hover{
            color: green;
        },
        a:focus,
        a:active {
            color: black;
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
</head>
<body>
<h1>Редактирование пользователей</h1>
<a href="?logout=1"><strong>Выйти</strong></a><br><br>

<table border="1" cellpadding="5" cellspacing="0">
<tr>
    <th>ID</th>
    <th>Пользователь</th>
    <th>Входящие</th>
    <th>Исходящие</th>
	<th>Непрочитанные</th>
	<th>Версия</th>
	<th>В архиве</th>
	<th>В IT</th>
	<th>Офис</th>
</tr>
<?php while ($row = $result->fetch_assoc()):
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
<tr class="<?= $status_class ?>">
    <td><?= htmlspecialchars($row['id']) ?></td>
    <td>
        <form method="post" style="display:inline-block;">
            <input type="hidden" name="user_id" value="<?= $row['id'] ?>" />
            <input type="hidden" name="action" value="update_name" />
            <input type="text" name="name" value="<?= htmlspecialchars($row['name']) ?>" />
            <button type="submit">Обновить имя</button>
        </form>
		
		<form method="post" style="display:inline-block;">
			<input type="hidden" name="user_id" value="<?= $row['id'] ?>" />
			<input type="hidden" name="action" value="update_status" />

			<select name="status" onchange="this.form.submit()">
				<option value="Без статуса" <?= $row['status'] == 'Без статуса' ? 'selected' : '' ?>>Без статуса</option>
				<option value="Занят" <?= $row['status'] == 'Занят' ? 'selected' : '' ?>>Занят</option>
				<option value="Нет на месте" <?= $row['status'] == 'Нет на месте' ? 'selected' : '' ?>>Нет на месте</option>
				<option value="В отпуске" <?= $row['status'] == 'В отпуске' ? 'selected' : '' ?>>В отпуске</option>
				<option value="На больничном" <?= $row['status'] == 'На больничном' ? 'selected' : '' ?>>На больничном</option>
				<option value="В командировке" <?= $row['status'] == 'В командировке' ? 'selected' : '' ?>>В командировке</option>
			</select>
		</form>
		
        <form method="post" style="display:inline-block;">
            <input type="hidden" name="user_id" value="<?= $row['id'] ?>" />
            <input type="hidden" name="action" value="reset_password" />
            <button type="submit">Сбросить пароль</button>
        </form>
        
        <form method="post" style="display:inline-block;" onsubmit="return confirm('Вы уверены, что хотите удалить этого пользователя?');">
            <input type="hidden" name="user_id" value="<?= $row['id'] ?>" />
            <input type="hidden" name="action" value="delete" />
            <button type="submit">Удалить</button>
        </form>
    </td>
	
    <td><?= $row['incoming_count'] ?? 0 ?></td>
    <td><?= $row['outgoing_count'] ?? 0 ?></td>
	<td><?= $row['unread_count'] ?? 0 ?></td>
	<td><?= htmlspecialchars($row['version']) ?></td>
	<td>
		<form method="post" style="margin:0;">
			<input type="hidden" name="user_id" value="<?= $row['id'] ?>" />
			<input type="hidden" name="action" value="update_archive" />
			<input type="checkbox" name="in_archive" value="1" onchange="this.form.submit()" <?= $row['in_archive'] ? 'checked' : '' ?> />
		</form>
	</td>
	<td>
		<form method="post" style="margin:0;">
			<input type="hidden" name="user_id" value="<?= $row['id'] ?>" />
			<input type="hidden" name="action" value="update_in_it" />
			<input type="checkbox" name="in_it" value="1" onchange="this.form.submit()" <?= $row['in_it'] ? 'checked' : '' ?> />
		</form>
	</td>
	<td>
		<form method="post" style="display:inline-block;">
			<input type="hidden" name="user_id" value="<?= $row['id'] ?>" />
			<input type="hidden" name="action" value="update_office" />

			<select name="office" onchange="this.form.submit()">
				<option value="" <?= $row['office'] == '' ? 'selected' : '' ?>></option>
				<option value="ГО" <?= $row['office'] == 'ГО' ? 'selected' : '' ?>>ГО</option>
				<option value="ДО" <?= $row['office'] == 'ДО' ? 'selected' : '' ?>>ДО</option>
			</select>
		</form>
	</td>
</tr>
<?php endwhile; ?>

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