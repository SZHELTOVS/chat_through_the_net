<?php
session_start();
$conn = new mysqli('localhost', 'root', '', 'messenger_db');

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Проверка cookie и сессии
if (isset($_COOKIE['username'])) {
    $username = $_COOKIE['username'];
    $result = $conn->query("SELECT * FROM users WHERE name='$username'");
    if ($result->num_rows > 0) {
        $_SESSION['user'] = $username;
        setcookie('username', $username, time() + 3600*24*365*10);
    } else {
        unset($_COOKIE['username']);
        setcookie('username', '', time() - 3600);
    }
}

// Если авторизация прошла
$current_user = $_SESSION['user'];

// Остальной код остается без изменений
// ...
// Обновление активности
$conn->query("UPDATE users SET last_active=NOW() WHERE name='$current_user'");

// Обработка отправки сообщения "Отправить всем"
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['send_to_all']) && !empty($_POST['broadcast_message'])) {
    $broadcast_message = trim($_POST['broadcast_message']);
    if ($broadcast_message !== '') {
        $res_users = $conn->query("SELECT id FROM users WHERE name != '$current_user'");
        // Получаем id текущего пользователя
        $res_current = $conn->query("SELECT id FROM users WHERE name='$current_user'");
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

	</style>

    <script>
        // Совместимый с IE способ для показа формы
        function showBroadcastForm() {
            document.getElementById('broadcast-form').style.display = 'block';
            document.getElementById('send-to-all-btn').style.display = 'none';
        }

////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
        // Обновление списка пользователей через XMLHttpRequest
		function updateUserList() {
			var xhr = new XMLHttpRequest();
			xhr.open('GET', 'update_users.php', true);
			xhr.onreadystatechange = function() {
				if (xhr.readyState === 4 && xhr.status === 200) {
					try {
						var data = JSON.parse(xhr.responseText);
						if (data.error) {
							return;
						}

						// Получаем значение поиска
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

						// Цвета для статусов
						var colorBusy = 'Red';
						var colorNotInPlace = 'SaddleBrown';
						var colorVacation = 'DarkKhaki';

						// Разделяем на избранных и остальных
						var favoriteUsers = [];
						var otherUsers = [];

						for (var i = 0; i < data.length; i++) {
							var user = data[i];

							// Фильтрация по поисковому запросу
							if (searchTerm && user.name.toLowerCase().indexOf(searchTerm) === -1) {
								continue; // пропускаем, если имя не совпадает
							}

							if (user.in_archive == '1') {
								if (favoriteIds.indexOf(user.id.toString()) !== -1) {
									favoriteUsers.push(user);
								} else {
									otherUsers.push(user);
								}
							}
						}

						// Функция для создания элемента пользователя
						function createUserItem(user, isFavorite) {
							var li = document.createElement('li');

							// Создаем звездочку или точку
							var indicator = document.createElement('span');
							indicator.style.cursor = 'pointer';
							indicator.style.marginRight = '5px';

							if (isFavorite) {
								indicator.innerHTML = '&#9733;'; // звездочка
								// обработчик для добавления/удаления из избранных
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
								indicator.innerHTML = '&#9734;'; // точка
								indicator.style.color = 'gray';

								// Можно добавить обработчик для добавления в избранное
								indicator.onclick = (function(userId) {
									return function() {
										if (window.localStorage) {
											var favs = localStorage.getItem('favoriteUsersVer2');
											var favArray = favs ? favs.split(',') : [];
											var index = favArray.indexOf(userId.toString());
											if (index === -1) {
												favArray.push(userId.toString());
												localStorage.setItem('favoriteUsersVer2', favArray.join(','));
												updateFavoriteUsers(); // обновляем список избранных в БД
												updateUserList(); // обновляем список пользователей при изменении
											}
										}
									};
								})(user.id);
							}

							var a = document.createElement('a');
							a.href = 'chat.php?user_id=' + user.id;

							// Экранирование имени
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
							} else {
								nameSpan.innerHTML = displayName;
								a.appendChild(nameSpan);
							}

							// Кол-во непрочитанных
							if (user.unread > 0) {
								a.innerHTML += ' <strong>(' + user.unread + ')</strong>';
							}

							// Время последней активности
							if (user.last_active) {
								var lastActiveTime = formatLastActive(user.last_active);
								if (user.status === 'Занят') {
									a.innerHTML += '<span class="statusStyle"><strong style="color: '+colorBusy+';"> ' + user.status + '</strong></span><span class="lastActive">' + lastActiveTime + '</span>';
								} else if (user.status === 'Нет на месте') {
									a.innerHTML += '<span class="statusStyle"><strong style="color: '+colorNotInPlace+';"> ' + user.status + '</strong></span><span class="lastActive">' + lastActiveTime + '</span>';
								} else if (user.status === 'В отпуске') {
									a.innerHTML += '<span class="statusStyle"><strong style="color: '+colorVacation+';"> ' + user.status + '</strong></span><span class="lastActive">' + lastActiveTime + '</span>';
								} else {
									a.innerHTML += '<span class="lastActive"> ' + lastActiveTime + '</span>';
								}
							}

							li.appendChild(indicator);
							li.appendChild(a);
							return li;
						}

						// Добавляем избранных
						for (var j = 0; j < favoriteUsers.length; j++) {
							var liFav = createUserItem(favoriteUsers[j], true);
							userList.appendChild(liFav);
						}

						// Добавляем остальных
						for (var k = 0; k < otherUsers.length; k++) {
							var liOther = createUserItem(otherUsers[k], false);
							userList.appendChild(liOther);
						}

					} catch (e) {
						// обработка ошибок
					}
				}
			};
			xhr.send(null);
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
			//var oneMinuteMs = 1 * 20 * 1000; // 1 минута в миллисекундах
			//var twoMinutesMs = 2 * 20 * 1000; // 2 минуты в миллисекундах
			var threeMinutesMs = 3 * 20 * 1000; // 3 минуты в миллисекундах

			if (diffMs <= threeMinutesMs) {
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
        setInterval(updateUserList, 3000);
        window.onload = function() {
            updateUserList();
        }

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
			font-size: 26px;
">
Архив пользователей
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


<ul class="user-list">
	<!--Эта часть кода больше не нужна (ищите в старых версиях), так как ее функцию теперь выполняет JS updateUserList() -->
</ul>

<a href="settings.php" class="settingsButton">Назад</a><br><br>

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
        updateUserList();
        //updateUnreadCount();
		updateMessagesAndSave();
    };
</script>

<script>
	// Загружаем данные с сервера
	var xhr = new XMLHttpRequest();
	xhr.open('GET', 'get_favorite_users.php', true);
	xhr.onreadystatechange = function() {
		if (xhr.readyState === 4 && xhr.status === 200) {
			try {
				var data = JSON.parse(xhr.responseText);
				if (data.favorite_users) {
					localStorage.setItem('favoriteUsersVer2', data.favorite_users);
					
					//Вспомогательная функция для бесшовного обновления
					var favoriteUsers = localStorage.getItem("favoriteUsers");
					if (favoriteUsers !== null) {
						localStorage.setItem("favoriteUsersVer2", favoriteUsers);
						localStorage.removeItem("favoriteUsers");
						updateFavoriteUsers();
					}
					////////
				}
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
