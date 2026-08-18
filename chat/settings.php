<?php
// Названия настроек
$settings = [
    'showManual' => 'Не показывать руководство пользователя',
    'showBroadcast' => 'Не показывать отправить нескольким',
	'showReadNotification' => 'Не показывать уведомления о прочтении',
	'showSearch' => 'Не показывать поиск по имени',
    'showStatus' => 'Не показывать выбор статуса',
	'readWeek' => 'Не убирать статус "Не прочитано" у сообщений недельной давности',
	'alwNot' => 'Уведомлять, когда нахожусь в окне переписки с пользователем',
	'sti' => 'Не показывать кнопку "Написать в отдел автоматизации"',
];

// Обработка отправки формы
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($settings as $name => $label) {
        if (isset($_POST[$name]) && $_POST[$name] == '1') {
            setcookie($name, '1', time() + 3600 * 24 * 30, "/");
        } else {
            setcookie($name, '0', time() + 3600 * 24 * 30, "/");
        }
    }
	
    // Перенаправление для обновления cookies
    header("Location: " . $_SERVER['PHP_SELF']);
    exit();
}

// Текущие значения cookies
$current_values = [];
foreach ($settings as $name => $label) {
    $current_values[$name] = isset($_COOKIE[$name]) ? $_COOKIE[$name] : '0';
}

?>

<!DOCTYPE html>
<html lang="ru">
<head>
<meta charset="UTF-8" />
<title>Настройки</title>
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
	label {
		text-decoration: none;
		color: black;
	}
	label:hover {
		color: green;
		cursor: pointer;
	}
</style>

<script>
	
	
	// Функция для автоматической отправки формы при изменении чекбокса
	function autoSave() {
		document.getElementById('settingsForm').submit();
	}
	// Обработка изменения масштаба
    function changeScale() {
        document.getElementById('settingsForm').submit();
    }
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

<?php
// Выводим значение версии клиентской части
$cookie_name = "ver";
if (isset($_COOKIE[$cookie_name])) {
    echo "<h1>Настройки " . htmlspecialchars($_COOKIE[$cookie_name]) . "</h1>";
} else {
    echo "<h1>Настройки</h1>";
}
?>

<form id="settingsForm" method="post" action="">
    <?php foreach ($settings as $name => $label): ?>
        <label>
            <input type="checkbox" name="<?php echo htmlspecialchars($name); ?>" value="1"
                <?php echo ($current_values[$name] === '1') ? 'checked' : ''; ?>
                onchange="autoSave()" />
            <?php echo htmlspecialchars($label); ?>
        </label><br/>
    <?php endforeach; ?>
</form>

<br><a href="archive_users.php"> <strong>Архив пользователей</strong> </a>
<br><a href="clear_cookies.php"> <strong>Очистить cookie</strong> </a>
<br><a href="read_all_messages.php"> <strong>Прочитать все входящие</strong> </a>
<br><a href="change_password.php"> <strong>Сменить пароль</strong> </a>
<br><a href="logout.php"> <strong>Выйти из аккаунта</strong> </a>
<br><a href="admin.php"> <strong>Администрирование</strong> </a>
<!--<br><a href="\\nep23\Install_Folder\cool_install_chat_2.0.0.89.bat"> <strong>Обновленить мессенджер</strong> </a>-->
<br><br><a href="index.php"> <strong>&lArr; Назад</strong> </a>

</body>
</html>