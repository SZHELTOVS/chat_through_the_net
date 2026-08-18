<?php
session_start();
$conn = new mysqli('localhost', 'root', '', 'messenger_db');

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

if (!isset($_SESSION['user'])) {
    header("Location: index.php");
    exit();
}

$current_user = $_SESSION['user'];

// Обработка отправки группового сообщения
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['user_ids']) && isset($_POST['group_message'])) {
    $user_ids = $_POST['user_ids'];
    $message_text = trim($_POST['group_message']);

    if (!empty($user_ids) && $message_text !== '') {
        // Получение ID текущего пользователя
        $result_current = $conn->query("SELECT id FROM users WHERE name='" . $conn->real_escape_string($current_user) . "'");
        if ($result_current->num_rows === 0) {
            die("Текущий пользователь не найден");
        }
        $current_user_id = $result_current->fetch_assoc()['id'];

        // Массовая вставка
        $values = [];
        $params = [];
        $types = '';
        foreach ($user_ids as $uid) {
            $uid_int = (int)$uid;
            $values[] = "(?, ?, ?)";
            $types .= "iis";
            $params[] = $current_user_id;
            $params[] = $uid_int;
            $params[] = $message_text;
        }
        $sql = "INSERT INTO messages (sender_id, receiver_id, message) VALUES " . implode(', ', $values);
        $stmt = $conn->prepare($sql);
        $stmt->bind_param($types, ...$params);
        $stmt->execute();
        $stmt->close();

        $success_message = "Сообщение успешно отправлено.";
    } else {
        $error_message = "Пожалуйста, выберите пользователей и введите сообщение.";
    }
}

// Получение всех пользователей для отображения (без изменений)
$result_users = $conn->query("SELECT * FROM users WHERE in_archive !='1' ORDER BY name");
?>

<!-- HTML-часть остается без изменений (ваш существующий HTML) -->
<!-- ... -->

<!DOCTYPE html>
<html lang="ru">
<head>
<meta charset="UTF-8" />
<meta http-equiv="X-UA-Compatible" content="IE=edge" />
<title>Отправить групповое сообщение</title>
<style>
    body {
        font-family: Arial, sans-serif;
        margin: 10px;
		min-width: 350px;
        background-color: #f9f9f9;
    }
    h1 {
        text-align: center;
    }
    form {
        /*max-width: 600px;*/
        margin: 0 auto;
        background: #fff;
        padding: 10px;
        border-radius: 8px;
        box-shadow: 0 0 10px rgba(0,0,0,0.1);
    }
	
    /* Новая кнопка "Выделить всех" */
    #select-all-top {
        display: inline-block;
        margin-bottom: 7px;
        padding: 4px 10px;
        background-color: #f0f0f0;
        border: 1px solid black;
        border-radius: 4px;
        cursor: pointer;
        font-size: 14px;
    }
    #select-all-top:hover {
        background-color: green;
        color: white;
    }
	#select-go {
        display: inline-block;
        margin-bottom: 7px;
		margin-right: 5px;
        padding: 4px 10px;
        background-color: #f0f0f0;
        border: 1px solid black;
        border-radius: 4px;
        cursor: pointer;
        font-size: 14px;
		float: right;
    }
    #select-go:hover {
        background-color: green;
        color: white;
    }
	#select-do {
        display: inline-block;
        margin-bottom: 7px;
        padding: 4px 10px;
        background-color: #f0f0f0;
        border: 1px solid black;
        border-radius: 4px;
        cursor: pointer;
        font-size: 14px;
		float: right;
    }
    #select-do:hover {
        background-color: green;
        color: white;
    }

    .user-list {
        height: 330px;
        overflow-y: auto;
        margin-bottom: 7px;
        border: 1px solid #ccc;
        padding: 5px;
        position: relative;
    }
    .user-item {
        margin-bottom: 3px;
		padding: 1px;
		border: 1px solid lightgray;
		border-radius: 5px;
    }
    textarea {
        width: 100%;
        height: 100px;
        resize: vertical;
        padding: 8px;
        box-sizing: border-box;
        font-family: Arial, sans-serif;
        font-size: 16px;
    }
    button {
        background-color: #f0f0f0; /* светлый фон по умолчанию */
        border: 1px solid black;   /* черная обводка */
        border-radius: 4px;        /* небольшие закругления углов */
        padding: 5px 15px;
        font-size: 16px;
        cursor: pointer;
        margin-top: 5px;
    }
    /* Стиль при наведении */
    button:hover {
        background-color: green;
        color: white; /* чтобы текст был читаемым на зеленом фоне */
    }
    .messages {
        /*max-width: 600px;*/
        margin: 20px auto;
        padding: 10px;
        background-color: #e7f3fe;
        border: 1px solid #b3d4fc;
        border-radius: 8px;
        color: #31708f;
    }
    .error {
        color: red;
        margin-bottom: 10px;
        text-align: center;
    }
    .success {
        color: green;
        margin-bottom: 10px;
        text-align: center;
    }
    a {
        /*display: block;*/
        margin-top: 15px;
        text-align: center;
        text-decoration: none;
        color: black;
    }
    a:hover {
        color: green;
    }
	.back-link {
		text-align: left;
		font-weight: bold;
		font-size: 20px;
		
		display: block;
		margin-top: 10px;
	}
	label {
		text-decoration: none;
		color: black;
	}
	label:hover {
		color: green;
		cursor: pointer;
	}
	.backButtonTop {
		//font-weight: 100;
		font-size: 32px;
	}
</style>
</head>
<body>

<h2 style="margin: 0px;">
<a href="index.php" class="backButtonTop">&lArr;</a>
Групповое сообщение
</h2>

<button type="button" id="select-all-top">Выделить всех</button>
<button type="button" id="select-do">Доп. офис</button>
<button type="button" id="select-go">Глав. офис</button>

<form method="post" action="" onsubmit="clearMessage();">
    <div class="user-list">
        <?php
        // Сброс указателя результата, чтобы можно было снова пройтись по результату
        $result_users->data_seek(0);
        ?>
        <?php while ($user = $result_users->fetch_assoc()): ?>
            <?php
                // Исключаем текущего пользователя из списка, если нужно
                if ($user['name'] === $current_user) {
                    continue;
                }
            ?>
            <div class="user-item">
                <label>
                    <input type="checkbox" name="user_ids[]" value="<?php echo $user['id']; ?>" />
                    <?php echo htmlspecialchars($user['name']); ?>
					
					<span name="office" style="float: right; padding: 2px 8px; color: gray;"><?php echo htmlspecialchars($user['office']); ?></span>
                </label>
            </div>
        <?php endwhile; ?>
    </div>
    <div>
        <!-- <label for="group_message">Сообщение:</label><br> -->
        <textarea name="group_message" id="group_message" required placeholder="Отправка по кнопке «Отправить»&#10;Enter - перенос строки" spellcheck></textarea>
    </div>
    <div style="margin-top: 7px; text-align: center;">
        <button type="submit" style="width: 100%;">Отправить</button>
    </div>
</form>

<a href="index.php" class="back-link">&lArr; Вернуться к списку пользователей</a>

<script>
    // Изначально кнопку можно считать невыделенной
	document.getElementById('select-all-top').dataset.toggled = 'false';

	// Обработчик для "Выделить всех"
	document.getElementById('select-all-top').addEventListener('click', function() {
		var checkboxes = document.querySelectorAll('.user-list input[type="checkbox"]');
		var button = document.getElementById('select-all-top');
		if (button.dataset.toggled === 'false') {
			// Выделяем все
			for (var i = 0; i < checkboxes.length; i++) {
				checkboxes[i].checked = true;
			}
			button.textContent = 'Снять выделение со всех';
			button.dataset.toggled = 'true';
		} else {
			// Снимаем выделение
			for (var i = 0; i < checkboxes.length; i++) {
				checkboxes[i].checked = false;
			}
			button.textContent = 'Выделить всех';
			button.dataset.toggled = 'false';
		}
		saveCheckboxState();
	});

	// Функция для поиска ближайшего родителя с классом 'user-item'
	function getClosestUserItem(element) {
		while (element && element !== document) {
			if (element.classList && element.classList.contains('user-item')) {
				return element;
			}
			element = element.parentNode;
		}
		return null;
	}

	// Обработчик для "Выделить ГО"
	document.getElementById('select-go').addEventListener('click', function() {
		var checkboxes = document.querySelectorAll('.user-list input[type="checkbox"]');
		for (var i = 0; i < checkboxes.length; i++) {
			var checkbox = checkboxes[i];
			var parent = getClosestUserItem(checkbox);
			if (parent) {
				var officeSpan = parent.querySelector('span[name="office"]');
				if (officeSpan && officeSpan.textContent.trim() === 'ГО') {
					checkbox.checked = true;
				} else {
					checkbox.checked = false;
				}
			}
		}
		saveCheckboxState();
		document.getElementById('select-all-top').textContent = 'Снять выделение со всех';
		document.getElementById('select-all-top').dataset.toggled = 'true';
	});

	// Обработчик для "Выделить ДО"
	document.getElementById('select-do').addEventListener('click', function() {
		var checkboxes = document.querySelectorAll('.user-list input[type="checkbox"]');
		for (var i = 0; i < checkboxes.length; i++) {
			var checkbox = checkboxes[i];
			var parent = getClosestUserItem(checkbox);
			if (parent) {
				var officeSpan = parent.querySelector('span[name="office"]');
				if (officeSpan && officeSpan.textContent.trim() === 'ДО') {
					checkbox.checked = true;
				} else {
					checkbox.checked = false;
				}
			}
		}
		saveCheckboxState();
		document.getElementById('select-all-top').textContent = 'Снять выделение со всех';
		document.getElementById('select-all-top').dataset.toggled = 'true';
	});
</script>


<script>
    // Скрипт для сортировки избранных пользователей
    var favoriteUsers = localStorage.getItem('favoriteUsersVer2');
    var favoriteIds = [];
    if (favoriteUsers) {
        favoriteIds = favoriteUsers.split(',').map(function(id) {
            return id.trim();
        });
    }

    document.addEventListener('DOMContentLoaded', function() {
        var userItemsContainer = document.querySelector('.user-list');
        if (!userItemsContainer) return;

        var userItems = Array.prototype.slice.call(userItemsContainer.children);

        // Разделим избранных и остальных
        var favoriteItems = [];
        var otherItems = [];

        for (var i = 0; i < userItems.length; i++) {
            var item = userItems[i];
            var checkbox = item.querySelector('input[type="checkbox"]');
            if (checkbox) {
                if (favoriteIds.indexOf(checkbox.value) !== -1) {
                    favoriteItems.push(item);
                } else {
                    otherItems.push(item);
                }
            }
        }

        // Очистим контейнер
        while (userItemsContainer.firstChild) {
            userItemsContainer.removeChild(userItemsContainer.firstChild);
        }

        // Добавим сначала избранных, потом остальных
        favoriteItems.forEach(function(item) {
            userItemsContainer.appendChild(item);
        });
        otherItems.forEach(function(item) {
            userItemsContainer.appendChild(item);
        });
    });
</script>

<script>
        // Функция для сохранения текста в localStorage
        function saveMessage() {
            const messageInput = document.getElementById('group_message');
            localStorage.setItem('group_message', messageInput.value);
        }

        // Функция для загрузки текста из localStorage
        function loadMessage() {
            const savedMessage = localStorage.getItem('group_message');
            if (savedMessage) {
                document.getElementById('group_message').value = savedMessage;
            }
        }

        // Функция для очистки текста и localStorage после отправки
        function clearMessage() {
            localStorage.removeItem('group_message');
        }

        // Обработчик события input для сохранения текста
        document.addEventListener('DOMContentLoaded', function() {
            loadMessage(); // Загружаем текст при загрузке страницы
            const messageInput = document.getElementById('group_message');
            messageInput.addEventListener('input', saveMessage); // Сохраняем текст при вводе
        });
    </script>
	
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
			updateUnreadCount();
			updateMessagesAndSave();
		};
	</script>
	

	
	<script>
		// Сохраняет выбранные чекбоксы в localStorage
		function saveCheckboxState() {
			var checkboxes = document.querySelectorAll('.user-list input[type="checkbox"]');
			var checkedIds = [];
			for (var i = 0; i < checkboxes.length; i++) {
				var cb = checkboxes[i];
				if (cb.checked) {
					checkedIds.push(cb.value);
				}
			}
			localStorage.setItem('checkedUserIds', checkedIds.join(','));
		}

		// Загружает состояние чекбоксов из localStorage
		function loadCheckboxState() {
			var savedIds = localStorage.getItem('checkedUserIds');
			if (savedIds) {
				var idsArray = savedIds.split(',').map(function(id) { return id.trim(); });
				var checkboxes = document.querySelectorAll('.user-list input[type="checkbox"]');
				for (var i = 0; i < checkboxes.length; i++) {
					var cb = checkboxes[i];
					if (idsArray.indexOf(cb.value) !== -1) {
						cb.checked = true;
					}
				}
			}
		}

		document.addEventListener('DOMContentLoaded', function() {
			loadCheckboxState();

			// Обработчик для чекбоксов
			var checkboxes = document.querySelectorAll('.user-list input[type="checkbox"]');
			for (var i = 0; i < checkboxes.length; i++) {
				checkboxes[i].addEventListener('change', saveCheckboxState);
			}

			// Обработчик для формы
			var form = document.querySelector('form');
			if (form) {
				form.addEventListener('submit', function(e) {
					var checkboxesChecked = document.querySelectorAll('.user-list input[type="checkbox"]:checked');
					if (checkboxesChecked.length === 0) {
						e.preventDefault();
						alert('Пожалуйста, выберите хотя бы одного пользователя.');
					} else {
						// Очищаем состояние чекбоксов при отправке
						localStorage.removeItem('checkedUserIds');
					}
				});
			}
		});
	</script>

</body>
</html>
