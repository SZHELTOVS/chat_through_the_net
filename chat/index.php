<?php
session_start();
$conn = new mysqli('localhost', 'root', '', 'messenger_db');

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Проверка cookie и сессии
if (isset($_COOKIE['username'])) {
    $username = $_COOKIE['username'];
    
    // Подготовленный запрос
    $stmt = $conn->prepare("SELECT * FROM users WHERE name = ?");
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        $_SESSION['user'] = $username;
        setcookie('username', $username, time() + 3600*24*365*10, "/");
    } else {
        // Удаляем невалидную cookie
        setcookie('username', '', time() - 3600, "/");
        unset($_COOKIE['username']);
    }
    $stmt->close();
}

// Если пользователь не авторизован, показываем форму
if (!isset($_SESSION['user'])) {
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($_POST['name']) && isset($_POST['password'])) {
        $name = trim($_POST['name']);
        $password = $_POST['password'];

        // Проверка, есть ли пользователь
        $stmt = $conn->prepare("SELECT * FROM users WHERE name=?");
        $stmt->bind_param("s", $name);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows > 0) {
            // Пользователь существует - проверяем пароль
            $user = $result->fetch_assoc();
            $hash_password = $user['password'];

            if ($hash_password === '') {
                // У пользователя был пустой пароль - можем установить новый
                $new_hash = password_hash($password, PASSWORD_DEFAULT);
                $update_stmt = $conn->prepare("UPDATE users SET password=? WHERE id=?");
                $update_stmt->bind_param("si", $new_hash, $user['id']);
                $update_stmt->execute();
                $update_stmt->close();

                // Входим
                $_SESSION['user'] = $name;
                setcookie('username', $name, time() + 3600*24*365*10);
                header("Location: index.php");
                exit();
            } else {
                // Проверка пароля
                if (password_verify($password, $hash_password)) {
                    $_SESSION['user'] = $name;
                    setcookie('username', $name, time() + 3600*24*365*10);
                    header("Location: index.php");
                    exit();
                } else {
                    $error = "Неверный пароль";
                }
            }
        } else {
            // Новый пользователь - создаем
            $hash_password = password_hash($password, PASSWORD_DEFAULT);
            $stmt_insert = $conn->prepare("INSERT INTO users (name, password) VALUES (?, ?)");
            $stmt_insert->bind_param("ss", $name, $hash_password);
            $stmt_insert->execute();
            $stmt_insert->close();

            $_SESSION['user'] = $name;
            setcookie('username', $name, time() + 3600*24*365*10);
            header("Location: index.php");
            exit();
        }
        $stmt->close();
    }
    ?>
    <!DOCTYPE html>
    <html>
    <head>
        <title>Вход в мессенджер</title>
        <style>
			.manual{
				font-size: 18px;
				text-align: center;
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
			.namebox {
				font-size: 16px;
				padding: 5px;
				/*border-radius: 4px;*/
			}
			
			body {
				font-family: Arial, sans-serif;
			}
			.container {
				width: 300px;
				margin: 50px auto;
			}
			h2 {
				text-align: center;
			}
			form {
				display: flex;
				flex-direction: column;
			}
			input[type=password] {
				padding: 8px;
				margin: 8px 0;
				border-radius: 4px;
				border: 1px solid #ccc;
			}
			input[type=text] {
				padding: 8px;
				margin: 8px 0;
				border-radius: 4px;
				border: 1px solid #ccc;
			}

			.message {
				margin-top: 15px;
				font-size: 14px;
				text-align: center;
			}
			.error {
				color: red;
			}
			.success {
				color: green;
			}
			a {
				display: block;
				margin-top: 15px;
				text-align: center;
				text-decoration: none;
				color: black;
			}
			a:hover {
				color: green;
			}
			
		</style>
    </head>
    <body>
        <h2>Введите ваше ФИО в формате<br>«Фамилия И.О.» и пароль</h2>
		<div class="container">
			<?php if (isset($error)): ?>
				<p style="	color:red;
							font-size: 20px;
							font-weight: bold;
							text-align: center;"><?php echo htmlspecialchars($error); ?></p>
			<?php endif; ?>
			<form method="post">
				<input type="text" name="name" required placeholder="Фамилия И.О." class="namebox">
				<input type="password" name="password" placeholder="Пароль" class="namebox">
				<button type="submit">Войти / Зарегистрироваться</button>
			</form>
		</div>
        <div class="manual">
            <p>Регистрация выполняется единожды, при первом входе в чат.
			После этого при каждом запуске будет происходить автоматическая авторизация.
			Вы можете использовать пароль или оставить поле пустым.
			В дальнейшем вы сможете сменить пароль.</p>
        </div>
		
	<script>
		//Проверка наличия пользователя в БД
		document.addEventListener('DOMContentLoaded', function() {
			var form = document.querySelector('form');
			form.addEventListener('submit', function(e) {
				e.preventDefault();

				var nameInput = form.querySelector('input[name="name"]');
				var name = nameInput.value.trim();

				if (!name) {
					// Если имя пустое, отправляем форму сразу
					form.submit();
					return;
				}

				// Создаем XMLHttpRequest для проверки
				var xhr = new XMLHttpRequest();
				xhr.open('POST', 'check_user.php', true);
				xhr.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded');

				xhr.onreadystatechange = function() {
					if (xhr.readyState === 4) {
						if (xhr.status >= 200 && xhr.status < 300) {
							try {
								var data = JSON.parse(xhr.responseText);
								if (data.exists) {
									// Пользователь есть — продолжаем вход
									form.submit();
								} else {
									// Пользователь не найден — спрашиваем
									var confirmRegister = confirm("Такой пользователь не найден. Зарегистрировать новый аккаунт?");
									if (confirmRegister) {
										// Запрос на ввод кода
										var code = prompt("Введите код для регистрации. Его можно узнать у отдела автоматизации.", "");
										if (code === "0000") {
											// Если код верный — регистрируем
											form.submit();
										} else {
											alert("Неверный код. Регистрация отменена.");
										}
									}
								}
							} catch (e) {
								//console.error('Ошибка парсинга JSON:', e);
								// В случае ошибки — отправляем форму
								form.submit();
							}
						} else {
							// Ошибка ответа сервера — отправляем форму
							form.submit();
						}
					}
				};

				// Отправляем POST-запрос с данными
				xhr.send('name=' + encodeURIComponent(name));
			});
		});
	</script>

	
    </body>
    </html>
    <?php
    exit();
}

// Если авторизация прошла
$current_user = $_SESSION['user'];

// Остальной код остается без изменений
// ...
// Обновление активности
$stmt = $conn->prepare("UPDATE users SET last_active=NOW() WHERE name=?");
$stmt->bind_param("s", $current_user);
$stmt->execute();
$stmt->close();

// Обработка отправки сообщения "Отправить всем"
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['send_to_all']) && !empty($_POST['broadcast_message'])) {
    $broadcast_message = trim($_POST['broadcast_message']);
    if ($broadcast_message !== '') {
        $stmt = $conn->prepare("SELECT id FROM users WHERE name != ?");
		$stmt->bind_param("s", $current_user);
		$stmt->execute();
		$res_users = $stmt->get_result();
		// затем можно использовать $res_users в цикле
		$stmt->close();
        // Получаем id текущего пользователя
        $stmt_current = $conn->prepare("SELECT id FROM users WHERE name=?");
		$stmt_current->bind_param("s", $current_user);
		$stmt_current->execute();
		$res_current = $stmt_current->get_result();
		$current_user_id = $res_current->fetch_assoc()['id'];
		$stmt_current->close();
        $current_user_id = $res_current->fetch_assoc()['id'];

        while ($user = $res_users->fetch_assoc()) {
            $receiver_id = $user['id'];
            $stmt = $conn->prepare("INSERT INTO messages (sender_id, receiver_id, message) VALUES (?, ?, ?)");
            $stmt->bind_param("iis", $current_user_id, $receiver_id, $broadcast_message);
            $stmt->execute();
            $stmt->close();
        }
        header("Location: index.php");
        exit();
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Список пользователей</title>
    <style>
		body {
			font-family: Arial, sans-serif;
			min-width: 350px;
			background-color: #f9f9f9;
		}
		.user-list {
			list-style: none; padding: 0;
			margin: 10px 0px 10px 0px;
		}
		.user-list li {
			font-size: 18px;
			
			margin: 2px 0px 0px 0px;
			background: #fff;
			padding: 3px 8px;
			border-radius: 8px;
			box-shadow: 0 0 10px rgba(0,0,0,0.1);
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
		#broadcast-section {
			margin-top: 20px;
		}
		#broadcast-form {
			display: none; margin-top: 10px;
		}
		#broadcast_message{
			font-family: Arial, sans-serif;
		}
		.lastActive {
			float: right;
			font-size: small;
			color: #696969;
		}
		.statusStyle {
			font-size: small;
			color: #696969;
		}
		
		button {
			background-color: #f0f0f0; /* светлый фон по умолчанию */
			border: 1px solid black;   /* черная обводка */
			border-radius: 4px;        /* небольшие закругления углов */
			padding: 5px 15px;
			font-size: 16px;
			cursor: pointer;
		}
		/* Стиль при наведении */
		button:hover {
			background-color: green;
			color: white; /* чтобы текст был читаемым на зеленом фоне */
		}
		
		.manualButton {
			background-color: #f0f0f0; /* светлый фон по умолчанию */
			border: 1px solid black;   /* черная обводка */
			border-radius: 4px;        /* небольшие закругления углов */
			padding: 5px 15px;
			font-size: 16px;
			cursor: pointer;
			font-weight: normal;
			
			display: block;
			width: 210px;
			margin: 0px;
		}
		.manualButton:hover {
			background-color: green;
			color: white; /* чтобы текст был читаемым на зеленом фоне */
		}
		
		.settingsButton {
			background-color: #f0f0f0; /* светлый фон по умолчанию */
			border: 1px solid black;   /* черная обводка */
			border-radius: 4px;        /* небольшие закругления углов */
			padding: 5px 15px;
			font-size: 16px;
			cursor: pointer;
			
			display: block;
			width: 210px;
			margin: 0px;
		}
		.settingsButton:hover {
			background-color: green;
			color: white; /* чтобы текст был читаемым на зеленом фоне */
		}
		
		.updateMesVerButton {
			background-color: #FFFF00;
			border: 1px solid black;
			border-radius: 4px;
			padding: 5px 15px;
			font-size: 16px;
			cursor: pointer;
			
			display: block;
			width: 240px;
			margin-top: 10px;
		}
		.updateMesVerButton:hover {
			background-color: green;
			color: white;
		}
		
		.updateUsersStatus {
			/*background-color: #FFFF00;*/
			border: 1px solid black;
			border-radius: 4px;
			padding: 5px 15px;
			font-size: 16px;
			cursor: pointer;
			
			display: block;
			width: 200px;
			margin-top: 10px;
		}
		.updateUsersStatus:hover {
			background-color: green;
			color: white;
		}
		
		.sendToITButton {
			/*background-color: #FFFF00;*/
			border: 1px solid black;
			border-radius: 4px;
			padding: 5px 15px;
			font-size: 16px;
			cursor: pointer;
			
			display: block;
			width: 260px;
			margin-top: 10px;
		}
		.sendToITButton:hover {
			background-color: green;
			color: white;
		}
		
		.groupMessageButton {
			background-color: #f0f0f0; /* светлый фон по умолчанию */
			border: 1px solid black;   /* черная обводка */
			border-radius: 4px;        /* небольшие закругления углов */
			padding: 5px 15px;
			font-size: 16px;
			cursor: pointer;
			
			display: block;
			width: 210px;
			margin: 0px;
		}
		.groupMessageButton:hover {
			background-color: green;
			color: white; /* чтобы текст был читаемым на зеленом фоне */
		}
		/*.groupMessageButtonDiv {
			margin-bottom: 5px;
		}*/
		
		#statusSelect {
			font-size: 16px;
			cursor: pointer;
			padding: 1px;
			
			vertical-align: 3px;
		}
		
		.searchInput {
			margin: 0px;
			padding: 3px;
			width: 194px;
		}
		
		/* Стили для кнопки */
		#scrollDownBtn {
			position: fixed; /* фиксированное позиционирование */
			bottom: 20px; /* отступ снизу */
			right: 20px; /* отступ справа */
			z-index: 9999; /* поверх всех элементов */
			padding: 5px 10px 0px;
			border-radius: 20px;
			cursor: pointer;
			font-size: 24px;
			box-shadow: 0 2px 5px rgba(0,0,0,0.3);
		}
		
		/* Общий стиль для снежинок */
		.snowflake {
			position: fixed;
			top: -10px; /* начинаем чуть выше экрана */
			z-index: 9999;
			user-select: none;
			cursor: default;
			font-size: 20px;
			color: blue;
			opacity: 0.8;
			font-family: Arial, sans-serif;
			pointer-events: none; /* чтобы не мешали кликам */
		}

	</style>
	
	<!--Новогодняя тема. Снежинки-->
	<script>
		// Функция для генерации случайных чисел
		function getRandom(min, max) {
		  return Math.floor(Math.random() * (max - min + 1)) + min;
		}

		// Функция для создания одной снежинки
		function createSnowflake() {
		  var snowflake = document.createElement('div');
		  snowflake.className = 'snowflake';
		  snowflake.innerHTML = '&#10052;'; // Unicode снежинки

		  // Случайная позиция по горизонтали
		  var startLeft = getRandom(0, window.innerWidth);
		  snowflake.style.left = startLeft + 'px';

		  // Размер снежинки
		  var size = getRandom(10, 30);
		  snowflake.style.fontSize = size + 'px';

		  // Начальная прозрачность
		  snowflake.style.opacity = Math.random();

		  document.body.appendChild(snowflake);

		  // Параметры анимации
		  var fallDuration = getRandom(6000, 15000); // 6-15 секунд
		  var drift = getRandom(-50, 50); // небольшое смещение по горизонтали

		  // Конечные координаты
		  var endTop = window.innerHeight + 10;
		  var endLeft = startLeft + drift;

		  // Анимация с помощью setInterval
		  var startTime = Date.now();

		  var fallAnimation = setInterval(function() {
			var elapsed = Date.now() - startTime;
			var progress = elapsed / fallDuration;

			if (progress >= 1) {
			  // Удаляем снежинку, когда она достигла дна
			  document.body.removeChild(snowflake);
			  clearInterval(fallAnimation);
			  return;
			}

			// Текущие координаты
			var currentTop = progress * endTop;
			var currentLeft = startLeft + progress * drift;

			snowflake.style.top = currentTop + 'px';
			snowflake.style.left = currentLeft + 'px';

			// Иногда можно добавить вращение или изменение прозрачности
		  }, 50);
		}

		// Создаем снежинки каждые 300 миллисекунд
		
		var date = new Date();
		if	( (date.getMonth() == 11 && date.getDate() >= 20) || (date.getMonth() == 0 && date.getDate() <= 20) )
		{
			setInterval(function() {
			  createSnowflake();
			}, 500);
		}

		// Или можно создать сразу много снежинок при загрузке
		// для этого раскомментировать следующий цикл:

		/*
		for (var i = 0; i < 50; i++) {
		  createSnowflake();
		}
		*/
	</script>
	
    <script>
        // Совместимый с IE способ для показа формы
        function showBroadcastForm() {
            document.getElementById('broadcast-form').style.display = 'block';
            document.getElementById('send-to-all-btn').style.display = 'none';
        }

////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
        // Обновление списка пользователей через XMLHttpRequest
		// Перед объявлением функции updateUserList() добавьте глобальную переменную
		var localUserData = [];

		// Обновленная функция updateUserList()
		function updateUserList() {
			// 1. ЗАГРУЗКА ИЗ localStorage
			if (window.localStorage) {
				var stored = localStorage.getItem('users_data');
				if (stored) {
					try {
						localUserData = JSON.parse(stored);
						// заполнение списка из localstorage
						fillUserListFromLocalData(localUserData);
					} catch (e) {
						// если ошибка парсинга, очистить localStorage
						localStorage.removeItem('users_data');
					}
				}
			}

			// 2. Запрос к серверу
			var xhr = new XMLHttpRequest();
			xhr.open('GET', 'update_users.php', true);
			xhr.onreadystatechange = function() {
				if (xhr.readyState === 4 && xhr.status === 200) {
					try {
						var data = JSON.parse(xhr.responseText);
						if (data.error) {
							return;
						}

						// 3. Обновляем localStorage актуальными данными
						if (window.localStorage) {
							localStorage.setItem('users_data', JSON.stringify(data));
						}

						// 4. Обновляем список пользователей на странице
						fillUserListFromLocalData(data);

					} catch (e) {
						// обработка ошибок
					}
				}
			};
			xhr.send(null);
		}
		
		function firstUpdateUserList() {
			// 1. ЗАГРУЗКА ИЗ localStorage
			if (window.localStorage) {
				var stored = localStorage.getItem('users_data');
				if (stored) {
					try {
						localUserData = JSON.parse(stored);
						// заполнение списка из localstorage
						fillUserListFromLocalData(localUserData);
					} catch (e) {
						// если ошибка парсинга, очистить localStorage
						localStorage.removeItem('users_data');
					}
				}
			}
		}

		// Вспомогательная функция для заполнения списка из данных
		function fillUserListFromLocalData(data) {
			try {
				var searchTerm = document.getElementById('searchInput').value.trim().toLowerCase();
				var userList = document.querySelector('.user-list');
				userList.innerHTML = '';

				// Получаем список избранных из localStorage
				var favoriteIds = [];
				if (window.localStorage) {
					var favs = localStorage.getItem('favoriteUsersVer2');
					if (favs) {
						favoriteIds = favs.split(',');
					}
				}

				var colorBusy = 'Red';
				var colorNotInPlace = 'SaddleBrown';
				var colorVacation = 'DarkKhaki';
				var colorOnSickLeave = 'OliveDrab';
				var colorOnABusinessTrip = 'MediumVioletRed';
				var colorComputerLock = 'DimGrey';

				var favoriteUsers = [];
				var otherUsers = [];

				for (var i = 0; i < data.length; i++) {
					var user = data[i];

					// Фильтр поиска
					if (searchTerm && user.name.toLowerCase().indexOf(searchTerm) === -1) {
						continue;
					}

					// Исключение из архива
					if (user.in_archive != '1') {
						if (favoriteIds.indexOf(user.id.toString()) !== -1) {
							favoriteUsers.push(user);
						} else {
							otherUsers.push(user);
						}
					}
				}

				function createUserItem(user, isFavorite) {
					var li = document.createElement('li');

					var indicator = document.createElement('span');
					indicator.style.cursor = 'pointer';
					indicator.style.marginRight = '5px';

					if (isFavorite) {
						indicator.innerHTML = '&#9733;';
						indicator.onclick = (function(userId) {
							return function() {
								if (window.localStorage) {
									var favs = localStorage.getItem('favoriteUsersVer2');
									var favArray = favs ? favs.split(',') : [];
									var index = favArray.indexOf(userId.toString());
									if (index === -1) {
										favArray.push(userId.toString());
									} else {
										favArray.splice(index, 1);
									}
									localStorage.setItem('favoriteUsersVer2', favArray.join(','));
									updateFavoriteUsers(); // обновляем список избранных в БД
									updateUserList(); // обновляем список пользователей при изменении
								}
							};
						})(user.id);
					} else {
						indicator.innerHTML = '&#9734;';
						indicator.style.color = 'gray';
						indicator.onclick = (function(userId) {
							return function() {
								if (window.localStorage) {
									var favs = localStorage.getItem('favoriteUsersVer2');
									var favArray = favs ? favs.split(',') : [];
									var index = favArray.indexOf(userId.toString());
									if (index === -1) {
										favArray.push(userId.toString());
										localStorage.setItem('favoriteUsersVer2', favArray.join(','));
										updateFavoriteUsers();
										updateUserList();
									}
								}
							};
						})(user.id);
					}

					var a = document.createElement('a');
					a.href = 'chat.php?user_id=' + user.id;

					var displayName = htmlspecialchars(user.name);
					var nameSpan = document.createElement('span');

					if (user.status === 'Занят') {
						nameSpan.style.color = colorBusy;
						nameSpan.innerHTML = displayName;
						a.innerHTML = '';
						a.appendChild(nameSpan);
					} else if (user.status === 'Нет на месте') {
						nameSpan.style.color = colorNotInPlace;
						nameSpan.innerHTML = displayName;
						a.innerHTML = '';
						a.appendChild(nameSpan);
					} else if (user.status === 'В отпуске') {
						nameSpan.style.color = colorVacation;
						nameSpan.innerHTML = displayName;
						a.innerHTML = '';
						a.appendChild(nameSpan);
					} else if (user.status === 'На больничном') {
						nameSpan.style.color = colorOnSickLeave;
						nameSpan.innerHTML = displayName;
						a.innerHTML = '';
						a.appendChild(nameSpan);
					} else if (user.status === 'В командировке') {
						nameSpan.style.color = colorOnABusinessTrip;
						nameSpan.innerHTML = displayName;
						a.innerHTML = '';
						a.appendChild(nameSpan);
					} else if (user.status === 'Компьютер заблокирован') {
						nameSpan.style.color = colorComputerLock;
						nameSpan.innerHTML = displayName;
						a.innerHTML = '';
						a.appendChild(nameSpan);
					} else {
						nameSpan.innerHTML = displayName;
						a.appendChild(nameSpan);
					}

					if (user.unread > 0) {
						a.innerHTML += ' <strong>(' + user.unread + ')</strong>';
					}

					if (user.last_active) {
						var lastActiveTime = formatLastActive(user.last_active);
						if (user.status === 'Занят') {
							a.innerHTML += '<span class="statusStyle"><strong style="color: '+colorBusy+';"> ' + user.status + '</strong></span><span class="lastActive">' + lastActiveTime + '</span>';
						} else if (user.status === 'Нет на месте') {
							a.innerHTML += '<span class="statusStyle"><strong style="color: '+colorNotInPlace+';"> ' + user.status + '</strong></span><span class="lastActive">' + lastActiveTime + '</span>';
						} else if (user.status === 'В отпуске') {
							a.innerHTML += '<span class="statusStyle"><strong style="color: '+colorVacation+';"> ' + user.status + '</strong></span><span class="lastActive">' + lastActiveTime + '</span>';
						} else if (user.status === 'На больничном') {
							a.innerHTML += '<span class="statusStyle"><strong style="color: '+colorOnSickLeave+';"> ' + user.status + '</strong></span><span class="lastActive">' + lastActiveTime + '</span>';
						} else if (user.status === 'В командировке') {
							a.innerHTML += '<span class="statusStyle"><strong style="color: '+colorOnABusinessTrip+';"> ' + user.status + '</strong></span><span class="lastActive">' + lastActiveTime + '</span>';
						} else if (user.status === 'Компьютер заблокирован') {
							a.innerHTML += '<span class="statusStyle"><strong style="color: '+colorComputerLock+';"> ' + user.status + '</strong></span><span class="lastActive">' + lastActiveTime + '</span>';
						} else {
							a.innerHTML += '<span class="lastActive"> ' + lastActiveTime + '</span>';
						}
					}

					li.appendChild(indicator);
					li.appendChild(a);
					return li;
				}

				// добавляем избранных
				for (var j = 0; j < favoriteUsers.length; j++) {
					var liFav = createUserItem(favoriteUsers[j], true);
					userList.appendChild(liFav);
				}

				// остальные
				for (var k = 0; k < otherUsers.length; k++) {
					var liOther = createUserItem(otherUsers[k], false);
					userList.appendChild(liOther);
				}
			} catch (e) {
				// обработка ошибок
			}
		}
		
		document.addEventListener('DOMContentLoaded', function() {
		  // Обработчик поиска
		  document.getElementById('searchInput').addEventListener('input', updateUserList);
		});

		// Имитация htmlspecialchars для IE
		function htmlspecialchars(str) {
			if (typeof str !== 'string') {
				return str;
			}
			return str.replace(/&/g, '&amp;')
					  .replace(/</g, '&lt;')
					  .replace(/>/g, '&gt;')
					  .replace(/"/g, '&quot;')
					  .replace(/'/g, '&#39;');
		}
////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////

		// Функция для форматирования времени или даты в зависимости от последнего входа
		function formatLastActive(datetimeStr) {
			// Предполагается, что datetimeStr в формате 'YYYY-MM-DD HH:MM:SS'
			var isoStr = datetimeStr.replace(' ', 'T');

			var date = new Date(isoStr);
			if (isNaN(date.getTime())) {
				return '';
			}

			var now = new Date();

			// Проверка, если пользователь онлайн (последняя активность в последнюю 1 минуту)
			var diffMs = now - date; // разница в миллисекундах
			var oneMinutesMs = 1 * 60 * 1000; // 1 минута в миллисекундах
			//var threeMinutesMs = 3 * 60 * 1000; // 3 минуты в миллисекундах

			if (diffMs <= oneMinutesMs) {
				return 'Онлайн';
			}

			// Получаем даты для сравнения без времени
			var today = new Date(now.getFullYear(), now.getMonth(), now.getDate());
			var yesterday = new Date(now.getFullYear(), now.getMonth(), now.getDate() - 1);

			var lastActiveDate = new Date(date.getFullYear(), date.getMonth(), date.getDate());

			if (lastActiveDate.getTime() === today.getTime()) {
				// Сегодня — показываем время
				return formatTime(date);
			} else if (lastActiveDate.getTime() === yesterday.getTime()) {
				// Вчера — тоже показываем время
				return 'Вчера ' + formatTime(date);
			} else {
				// Ранее — показываем "число месяц"
				var day = date.getDate();
				var monthName = getMonthName(date.getMonth());
				return day + ' ' + monthName;
			}
		}


		// Вспомогательная функция для форматирования времени ЧЧ:ММ
		function formatTime(date) {
			var hours = date.getHours().toString();
			var minutes = date.getMinutes().toString();

			hours = padZero(hours);
			minutes = padZero(minutes);

			return hours + ':' + minutes;
		}

		// Вспомогательная функция для добавления ведущего нуля
		function padZero(str) {
			return (str.length < 2) ? '0' + str : str;
		}

		// Вспомогательная функция для получения названия месяца по номеру
		function getMonthName(monthIndex) {
			var months = [
				'января', 'февраля', 'марта', 'апреля', 'мая', 'июня',
				'июля', 'августа', 'сентября', 'октября', 'ноября', 'декабря'
			];
			return months[monthIndex];
		}

		// Экранирование специальных HTML символов (аналог htmlspecialchars)
		function htmlspecialchars(str) {
			if (typeof str !== 'string') {
				return '';
			}
			return str.replace(/&/g, '&amp;')
					  .replace(/</g, '&lt;')
					  .replace(/>/g, '&gt;')
					  .replace(/"/g, '&quot;')
					  .replace(/'/g, '&#39;');
		}


        // Обновлять каждые 3 секунды
        setInterval(updateUserList, 15000);
        /*window.onload = function() {
            updateUserList();
        }*/

        // Вспомогательная функция для безопасного вставки текста
        function htmlspecialchars(str) {
            var div = document.createElement('div');
            div.innerText = str;
            return div.innerHTML;
        }
    </script>
	
</head>
<body>
<h2 style="	margin: 10px 0px 7px 0px;
			font-size: 20px;
			min-width: 440px;
">
	<?php echo htmlspecialchars($current_user); ?>

	<?php
	// Показываем или скрываем выбор статуса
	if (!isset($_COOKIE['showStatus']) || $_COOKIE['showStatus'] !== '1') {
		$statusHidden = '';
	}
	else {
		$statusHidden = 'hidden';
	}
?>
	
	<select id="statusSelect" name="status" <?php echo $statusHidden; ?> >
		<option value="Без статуса">Без статуса</option>
		<option value="Занят">Занят</option>
		<option value="Нет на месте">Нет на месте</option>
		<option value="В отпуске">В отпуске</option>
		<option value="На больничном">На больничном</option>
		<option value="В командировке">В командировке</option>
	</select>
</h2>

<?php
	// Показываем или скрываем поиск по имени
	if (!isset($_COOKIE['showSearch']) || $_COOKIE['showSearch'] !== '1') {
		echo '
		<input type="text" id="searchInput" placeholder="Поиск по имени" class="searchInput">
		';
	}
	else {
		echo '
		<input type="hidden" id="searchInput" placeholder="Поиск по имени" class="searchInput">
		';
	}
?>

<?php
	// Показываем кнопку обновления мессенджера
	if (!isset($_COOKIE['ver']) || $_COOKIE['ver'] !== '2.0.1.2') {
		echo '
		<br><a href="file://nep23/Install_Folder/cool_install_chat_2.0.1.2.bat" class="updateMesVerButton"> <strong>Обновить мессенджер<br>(Далее нажать "Выполнить")</strong> </a>
		';
	}
?>

<?php
	// Показываем кнопку 
	if (!isset($_COOKIE['sti']) || $_COOKIE['sti'] !== '1') {
		echo '
		<a href="send_to_it.php" class="sendToITButton">Написать в отдел автоматизации</a>
		';
	}
?>

<?php
	// Показываем кнопку для кадровички
	if ($_SESSION['user'] == 'Большакова Ю.В.') {
		echo '
		<a href="admin_hr.php" class="updateUsersStatus">Статусы пользователей</a>
		';
	}
?>


<ul class="user-list">
	<!--Эта часть кода больше не нужна (ищите в старых версиях), так как ее функцию теперь выполняет JS updateUserList() -->
</ul>

<?php
	// Показываем или скрываем кнопку отправить всем
	if (!isset($_COOKIE['showBroadcast']) || $_COOKIE['showBroadcast'] !== '1') {
		echo '
		<div style="margin: 0px;margin-bottom: 5px;">
			<a href="group_message.php" class="groupMessageButton">Отправить нескольким</a>
		</div>
		';
	}
?>

<?php
	// Показываем или скрываем руководство
	if (!isset($_COOKIE['showManual']) || $_COOKIE['showManual'] !== '1') {
		echo '
		<h3 style="margin: 0px;margin-bottom: 5px;">
			<a href="manual.php" class="manualButton">Руководство пользователя</a>
		</h3>
		';
	}
?>

<a href="settings.php" class="settingsButton">Настройки</a><br><br>

<!-- Кнопка для прокрутки вниз -->
<button id="scrollDownBtn">&dArr;</button>

<script>
  var btn = document.getElementById('scrollDownBtn');

  // Функция для проверки, внизу ли пользователь
  function isAtBottom() {
    // В IE11 используем document.documentElement
    return (window.innerHeight + window.pageYOffset) >= document.body.offsetHeight - 1; // чуть запас
  }

  // Обработчик клика
  btn.onclick = function() {
    if (isAtBottom()) {
      // если внизу, прокрутить наверх
      window.scrollTo(0, 0);
    } else {
      // иначе — вниз
      window.scrollTo(0, document.body.scrollHeight);
    }
  };

  // Можно дополнительно обновлять состояние кнопки (например, менять текст или стрелку)
  function updateButton() {
    if (isAtBottom()) {
      btn.innerHTML = '&uArr;'; // стрелка вверх
    } else {
      btn.innerHTML = '&dArr;'; // стрелка вниз
    }
  }

  // Обновлять состояние при прокрутке
  window.onscroll = updateButton;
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
					// console.error('Ошибка обработки ответа:', e);
				}
			}
		};
		xhr.send();
	}

    // Обновляем каждые 3 секунды
    //setInterval(updateUnreadCount, 3000);
	// Обновляем каждые 3 секунды
    setInterval(updateMessagesAndSave, 3000);
	
    // Также вызываем при загрузке
    window.onload = function() {
        firstUpdateUserList();
        //updateUnreadCount();
		updateMessagesAndSave();
    };
</script>

<script>
    // Инициализация текущего статуса
    document.addEventListener('DOMContentLoaded', function() {
        var statusSelect = document.getElementById('statusSelect');

        // Можно установить текущий статус пользователя, получая его из PHP
        <?php
        $stmt_status = $conn->prepare('SELECT status FROM users WHERE name=?');
        $stmt_status->bind_param('s', $current_user);
        $stmt_status->execute();
        $result_status = $stmt_status->get_result();
        $row_status = $result_status->fetch_assoc();
        $current_status = $row_status ? $row_status['status'] : 'Без статуса';
        $stmt_status->close();
        ?>
        statusSelect.value = '<?php echo htmlspecialchars($current_status); ?>';

        // Обработчик изменения
        statusSelect.addEventListener('change', function() {
            var selectedStatus = this.value;

            // Создаем XMLHttpRequest для отправки статуса
            var xhr = new XMLHttpRequest();
            xhr.open('POST', 'update_status.php', true);
            xhr.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded');

            xhr.onreadystatechange = function() {
                if (xhr.readyState === 4) {
                    if (xhr.status >= 200 && xhr.status < 300) {
                        // Можно обработать успех, например, показать сообщение
                        // Или оставить пустым
                    } else {
                        alert('Ошибка при обновлении статуса');
                    }
                }
            };

            xhr.send('status=' + encodeURIComponent(selectedStatus));
        });
    });
</script>

<script>
	// Загружаем данные с сервера
	var xhr = new XMLHttpRequest();
	xhr.open('GET', 'get_favorite_users.php', true);
	xhr.onreadystatechange = function() {
		if (xhr.readyState === 4 && xhr.status === 200) {
			try {
				var data = JSON.parse(xhr.responseText);
				localStorage.setItem('favoriteUsersVer2', data.favorite_users);
				
				//Вспомогательная функция для бесшовного обновления
				var favoriteUsers = localStorage.getItem("favoriteUsers");
				if (favoriteUsers !== null) {
					localStorage.setItem("favoriteUsersVer2", favoriteUsers);
					localStorage.removeItem("favoriteUsers");
					updateFavoriteUsers();
				}
				////////
			} catch (e) {}
		}
	};
	xhr.send();
	
	//Функция для обновления избранных пользователей в базе данных
	function updateFavoriteUsers() {
		var favoriteUsersVer2 = localStorage.getItem('favoriteUsersVer2');

		if (favoriteUsersVer2 !== null) {
			var xhr = new XMLHttpRequest();
			xhr.open('POST', 'update_favorite_users.php', true);
			xhr.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded');

			xhr.onreadystatechange = function() {
				if (xhr.readyState === 4) {
					if (xhr.status === 200) {
						console.log('Favorite users успешно обновлены: ' + xhr.responseText);
					} else {
						console.error('Ошибка при обновлении: ' + xhr.status + ' ' + xhr.responseText);
					}
				}
			};

			// Передача данных: favorite_users
			var params = 'favorite_users=' + encodeURIComponent(favoriteUsersVer2);

			xhr.send(params);
		}
	}
</script>

</body>
</html>
