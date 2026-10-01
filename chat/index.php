<?php
session_start();
$conn = new mysqli('p:127.0.0.1', 'root', '', 'messenger_db');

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

// Если пользователь не авторизован, показываем форму
if (!isset($_SESSION['user'])) {
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($_POST['name']) && isset($_POST['password'])) {
        $name = trim($_POST['name']);
        $password = $_POST['password'];

        $stmt = $conn->prepare("SELECT * FROM users WHERE name=?");
        $stmt->bind_param("s", $name);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows > 0) {
            $user = $result->fetch_assoc();
            $hash_password = $user['password'];

            if ($hash_password === '') {
                $new_hash = password_hash($password, PASSWORD_DEFAULT);
                $update_stmt = $conn->prepare("UPDATE users SET password=? WHERE id=?");
                $update_stmt->bind_param("si", $new_hash, $user['id']);
                $update_stmt->execute();
                $update_stmt->close();

                $_SESSION['user'] = $name;
                setcookie('username', $name, time() + 3600*24*365*10);
                header("Location: index.php");
                exit();
            } else {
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
			.manual{ font-size: 18px; text-align: center; }
			button {
				background-color: #f0f0f0;
				border: 1px solid black;
				border-radius: 4px;
				padding: 5px 15px;
				font-size: 16px;
				cursor: pointer;
				margin-top: 5px;
			}
			button:hover { background-color: green; color: white; }
			.namebox { font-size: 16px; padding: 5px; }
			body { font-family: Arial, sans-serif; }
			.container { width: 300px; margin: 50px auto; }
			h2 { text-align: center; }
			form { display: flex; flex-direction: column; }
			input[type=password], input[type=text] {
				padding: 8px; margin: 8px 0; border-radius: 4px; border: 1px solid #ccc;
			}
			.message { margin-top: 15px; font-size: 14px; text-align: center; }
			.error { color: red; }
			.success { color: green; }
			a { display: block; margin-top: 15px; text-align: center; text-decoration: none; color: black; }
			a:hover { color: green; }
		</style>
    </head>
    <body>
        <h2>Введите ваше ФИО в формате<br>«Фамилия И.О.» и пароль</h2>
		<div class="container">
			<?php if (isset($error)): ?>
				<p style="color:red; font-size: 20px; font-weight: bold; text-align: center;"><?php echo htmlspecialchars($error); ?></p>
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
		document.addEventListener('DOMContentLoaded', function() {
			var form = document.querySelector('form');
			form.addEventListener('submit', function(e) {
				e.preventDefault();
				var nameInput = form.querySelector('input[name="name"]');
				var name = nameInput.value.trim();
				if (!name) { form.submit(); return; }

				var xhr = new XMLHttpRequest();
				xhr.open('POST', 'check_user.php', true);
				xhr.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded');
				xhr.onreadystatechange = function() {
					if (xhr.readyState === 4) {
						if (xhr.status >= 200 && xhr.status < 300) {
							try {
								var data = JSON.parse(xhr.responseText);
								if (data.exists) {
									form.submit();
								} else {
									var confirmRegister = confirm("Такой пользователь не найден. Зарегистрировать новый аккаунт?");
									if (confirmRegister) {
										var code = prompt("Введите код для регистрации. Его можно узнать у отдела автоматизации.", "");
										if (code === "0000") { form.submit(); }
										else { alert("Неверный код. Регистрация отменена."); }
									}
								}
							} catch (e) { form.submit(); }
						} else { form.submit(); }
					}
				};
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
session_write_close();

// Обновление активности
$conn->query("UPDATE users SET last_active=NOW() WHERE name='$current_user'");

// Обработка отправки сообщения "Отправить всем"
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['send_to_all']) && !empty($_POST['broadcast_message'])) {
    $broadcast_message = trim($_POST['broadcast_message']);
    if ($broadcast_message !== '') {
        $res_users = $conn->query("SELECT id FROM users WHERE name != '$current_user'");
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
		body { font-family: Arial, sans-serif; min-width: 350px; background-color: #f9f9f9; }
		.user-list { list-style: none; padding: 0; margin: 10px 0px 10px 0px; }
		.user-list li {
			font-size: 18px;
			margin: 2px 0px 0px 0px;
			background: #fff;
			padding: 3px 8px;
			border-radius: 8px;
			box-shadow: 0 0 10px rgba(0,0,0,0.1);
		}
		a { text-decoration: none; color: black; }
		a:hover { color: green; }
		a:focus, a:active { color: black; }
		.lastActive { float: right; font-size: small; color: #696969; }
		.statusStyle { font-size: small; color: #696969; }
		button {
			background-color: #f0f0f0;
			border: 1px solid black;
			border-radius: 4px;
			padding: 5px 15px;
			font-size: 16px;
			cursor: pointer;
		}
		button:hover { background-color: green; color: white; }
		.manualButton, .settingsButton, .groupMessageButton {
			background-color: #f0f0f0;
			border: 1px solid black;
			border-radius: 4px;
			padding: 5px 15px;
			font-size: 16px;
			cursor: pointer;
			display: block;
			width: 210px;
			margin: 0px;
		}
		.manualButton:hover, .settingsButton:hover, .groupMessageButton:hover { background-color: green; color: white; }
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
		.updateMesVerButton:hover { background-color: green; color: white; }
		.updateUsersStatus, .sendToITButton {
			border: 1px solid black;
			border-radius: 4px;
			padding: 5px 15px;
			font-size: 16px;
			cursor: pointer;
			display: block;
			margin-top: 10px;
		}
		.updateUsersStatus { width: 200px; }
		.sendToITButton { width: 260px; }
		.updateUsersStatus:hover, .sendToITButton:hover { background-color: green; color: white; }
		#statusSelect { font-size: 16px; cursor: pointer; padding: 1px; vertical-align: 3px; }
		.searchInput { margin: 0px; padding: 3px; width: 194px; }
		#scrollDownBtn {
			position: fixed;
			bottom: 20px;
			right: 20px;
			z-index: 9999;
			padding: 5px 10px 0px;
			border-radius: 20px;
			cursor: pointer;
			font-size: 24px;
			box-shadow: 0 2px 5px rgba(0,0,0,0.3);
		}
		.snowflake {
			position: fixed;
			top: -10px;
			z-index: 9999;
			user-select: none;
			cursor: default;
			font-size: 20px;
			color: blue;
			opacity: 0.8;
			font-family: Arial, sans-serif;
			pointer-events: none;
		}
	</style>

	<script>
		function getRandom(min, max) {
		  return Math.floor(Math.random() * (max - min + 1)) + min;
		}
		function createSnowflake() {
		  var snowflake = document.createElement('div');
		  snowflake.className = 'snowflake';
		  snowflake.innerHTML = '&#10052;';
		  var startLeft = getRandom(0, window.innerWidth);
		  snowflake.style.left = startLeft + 'px';
		  var size = getRandom(10, 30);
		  snowflake.style.fontSize = size + 'px';
		  snowflake.style.opacity = Math.random();
		  document.body.appendChild(snowflake);
		  var fallDuration = getRandom(6000, 15000);
		  var drift = getRandom(-50, 50);
		  var endTop = window.innerHeight + 10;
		  var startTime = Date.now();
		  var fallAnimation = setInterval(function() {
			var elapsed = Date.now() - startTime;
			var progress = elapsed / fallDuration;
			if (progress >= 1) {
			  document.body.removeChild(snowflake);
			  clearInterval(fallAnimation);
			  return;
			}
			var currentTop = progress * endTop;
			var currentLeft = startLeft + progress * drift;
			snowflake.style.top = currentTop + 'px';
			snowflake.style.left = currentLeft + 'px';
		  }, 50);
		}
		var date = new Date();
		if ((date.getMonth() == 11 && date.getDate() >= 20) || (date.getMonth() == 0 && date.getDate() <= 20)) {
			setInterval(function() { createSnowflake(); }, 500);
		}
	</script>

    <script>
        function showBroadcastForm() {
            document.getElementById('broadcast-form').style.display = 'block';
            document.getElementById('send-to-all-btn').style.display = 'none';
        }

		var localUserData = [];

		function updateUserList() {
			if (window.localStorage) {
				var stored = localStorage.getItem('users_data');
				if (stored) {
					try {
						localUserData = JSON.parse(stored);
						fillUserListFromLocalData(localUserData);
					} catch (e) {
						localStorage.removeItem('users_data');
					}
				}
			}
			var xhr = new XMLHttpRequest();
			xhr.open('GET', 'update_users.php', true);
			xhr.onreadystatechange = function() {
				if (xhr.readyState === 4 && xhr.status === 200) {
					try {
						var data = JSON.parse(xhr.responseText);
						if (data.error) { return; }
						if (window.localStorage) {
							localStorage.setItem('users_data', JSON.stringify(data));
						}
						fillUserListFromLocalData(data);
					} catch (e) {}
				}
			};
			xhr.send(null);
		}

		function firstUpdateUserList() {
			if (window.localStorage) {
				var stored = localStorage.getItem('users_data');
				if (stored) {
					try {
						localUserData = JSON.parse(stored);
						fillUserListFromLocalData(localUserData);
					} catch (e) {
						localStorage.removeItem('users_data');
					}
				}
			}
		}

		function fillUserListFromLocalData(data) {
			try {
				var searchTerm = document.getElementById('searchInput').value.trim().toLowerCase();
				var userList = document.querySelector('.user-list');
				userList.innerHTML = '';

				var favoriteIds = [];
				if (window.localStorage) {
					var favs = localStorage.getItem('favoriteUsersVer2');
					if (favs) { favoriteIds = favs.split(','); }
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
					if (searchTerm && user.name.toLowerCase().indexOf(searchTerm) === -1) { continue; }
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
									if (index === -1) { favArray.push(userId.toString()); }
									else { favArray.splice(index, 1); }
									localStorage.setItem('favoriteUsersVer2', favArray.join(','));
									updateFavoriteUsers();
									updateUserList();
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

					if (user.status === 'Занят') { nameSpan.style.color = colorBusy; nameSpan.innerHTML = displayName; a.innerHTML = ''; a.appendChild(nameSpan); }
					else if (user.status === 'Нет на месте') { nameSpan.style.color = colorNotInPlace; nameSpan.innerHTML = displayName; a.innerHTML = ''; a.appendChild(nameSpan); }
					else if (user.status === 'В отпуске') { nameSpan.style.color = colorVacation; nameSpan.innerHTML = displayName; a.innerHTML = ''; a.appendChild(nameSpan); }
					else if (user.status === 'На больничном') { nameSpan.style.color = colorOnSickLeave; nameSpan.innerHTML = displayName; a.innerHTML = ''; a.appendChild(nameSpan); }
					else if (user.status === 'В командировке') { nameSpan.style.color = colorOnABusinessTrip; nameSpan.innerHTML = displayName; a.innerHTML = ''; a.appendChild(nameSpan); }
					else if (user.status === 'Компьютер заблокирован') { nameSpan.style.color = colorComputerLock; nameSpan.innerHTML = displayName; a.innerHTML = ''; a.appendChild(nameSpan); }
					else { nameSpan.innerHTML = displayName; a.appendChild(nameSpan); }

					if (user.unread > 0) { a.innerHTML += ' <strong>(' + user.unread + ')</strong>'; }

					if (user.last_active) {
						var lastActiveTime = formatLastActive(user.last_active);
						if (user.status === 'Занят') { a.innerHTML += '<span class="statusStyle"><strong style="color: '+colorBusy+';"> ' + user.status + '</strong></span><span class="lastActive">' + lastActiveTime + '</span>'; }
						else if (user.status === 'Нет на месте') { a.innerHTML += '<span class="statusStyle"><strong style="color: '+colorNotInPlace+';"> ' + user.status + '</strong></span><span class="lastActive">' + lastActiveTime + '</span>'; }
						else if (user.status === 'В отпуске') { a.innerHTML += '<span class="statusStyle"><strong style="color: '+colorVacation+';"> ' + user.status + '</strong></span><span class="lastActive">' + lastActiveTime + '</span>'; }
						else if (user.status === 'На больничном') { a.innerHTML += '<span class="statusStyle"><strong style="color: '+colorOnSickLeave+';"> ' + user.status + '</strong></span><span class="lastActive">' + lastActiveTime + '</span>'; }
						else if (user.status === 'В командировке') { a.innerHTML += '<span class="statusStyle"><strong style="color: '+colorOnABusinessTrip+';"> ' + user.status + '</strong></span><span class="lastActive">' + lastActiveTime + '</span>'; }
						else if (user.status === 'Компьютер заблокирован') { a.innerHTML += '<span class="statusStyle"><strong style="color: '+colorComputerLock+';"> ' + user.status + '</strong></span><span class="lastActive">' + lastActiveTime + '</span>'; }
						else { a.innerHTML += '<span class="lastActive"> ' + lastActiveTime + '</span>'; }
					}

					li.appendChild(indicator);
					li.appendChild(a);
					return li;
				}

				for (var j = 0; j < favoriteUsers.length; j++) {
					userList.appendChild(createUserItem(favoriteUsers[j], true));
				}
				for (var k = 0; k < otherUsers.length; k++) {
					userList.appendChild(createUserItem(otherUsers[k], false));
				}
			} catch (e) {}
		}

		document.addEventListener('DOMContentLoaded', function() {
		  document.getElementById('searchInput').addEventListener('input', updateUserList);
		});

		function htmlspecialchars(str) {
			if (typeof str !== 'string') { return str; }
			return str.replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;').replace(/'/g, '&#39;');
		}

		function formatLastActive(datetimeStr) {
			var isoStr = datetimeStr.replace(' ', 'T');
			var date = new Date(isoStr);
			if (isNaN(date.getTime())) { return ''; }
			var now = new Date();
			var diffMs = now - date;
			var oneMinutesMs = 1 * 60 * 1000;
			if (diffMs <= oneMinutesMs) { return 'Онлайн'; }
			var today = new Date(now.getFullYear(), now.getMonth(), now.getDate());
			var yesterday = new Date(now.getFullYear(), now.getMonth(), now.getDate() - 1);
			var lastActiveDate = new Date(date.getFullYear(), date.getMonth(), date.getDate());
			if (lastActiveDate.getTime() === today.getTime()) { return formatTime(date); }
			else if (lastActiveDate.getTime() === yesterday.getTime()) { return 'Вчера ' + formatTime(date); }
			else {
				var day = date.getDate();
				var monthName = getMonthName(date.getMonth());
				return day + ' ' + monthName;
			}
		}

		function formatTime(date) {
			var hours = padZero(date.getHours().toString());
			var minutes = padZero(date.getMinutes().toString());
			return hours + ':' + minutes;
		}
		function padZero(str) { return (str.length < 2) ? '0' + str : str; }
		function getMonthName(monthIndex) {
			var months = ['января', 'февраля', 'марта', 'апреля', 'мая', 'июня', 'июля', 'августа', 'сентября', 'октября', 'ноября', 'декабря'];
			return months[monthIndex];
		}

        setInterval(updateUserList, 2000);
    </script>
</head>
<body>
<h2 style="margin: 10px 0px 7px 0px; font-size: 20px; min-width: 440px;">
	<?php echo htmlspecialchars($current_user); ?>
	<?php
	if (!isset($_COOKIE['showStatus']) || $_COOKIE['showStatus'] !== '1') { $statusHidden = ''; }
	else { $statusHidden = 'hidden'; }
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
	if (!isset($_COOKIE['showSearch']) || $_COOKIE['showSearch'] !== '1') {
		echo '<input type="text" id="searchInput" placeholder="Поиск по имени" class="searchInput">';
	} else {
		echo '<input type="hidden" id="searchInput" placeholder="Поиск по имени" class="searchInput">';
	}
	if (!isset($_COOKIE['ver']) || $_COOKIE['ver'] !== '2.0.1.2') {
		echo '<br><a href="file://nep23/Install_Folder/cool_install_chat_2.0.1.2.bat" class="updateMesVerButton"> <strong>Обновить мессенджер<br>(Далее нажать "Выполнить")</strong> </a>';
	}
	if (!isset($_COOKIE['sti']) || $_COOKIE['sti'] !== '1') {
		echo '<a href="send_to_it.php" class="sendToITButton">Написать в отдел автоматизации</a>';
	}
	if ($_SESSION['user'] == 'Большакова Ю.В.') {
		echo '<a href="admin_hr.php" class="updateUsersStatus">Статусы пользователей</a>';
	}
?>

<ul class="user-list"></ul>

<?php
	if (!isset($_COOKIE['showBroadcast']) || $_COOKIE['showBroadcast'] !== '1') {
		echo '<div style="margin: 0px;margin-bottom: 5px;"><a href="group_message.php" class="groupMessageButton">Отправить нескольким</a></div>';
	}
	if (!isset($_COOKIE['showManual']) || $_COOKIE['showManual'] !== '1') {
		echo '<h3 style="margin: 0px;margin-bottom: 5px;"><a href="manual.php" class="manualButton">Руководство пользователя</a></h3>';
	}
?>

<a href="settings.php" class="settingsButton">Настройки</a><br><br>
<button id="scrollDownBtn">&dArr;</button>

<script>
  var btn = document.getElementById('scrollDownBtn');
  function isAtBottom() {
    return (window.innerHeight + window.pageYOffset) >= document.body.offsetHeight - 1;
  }
  btn.onclick = function() {
    if (isAtBottom()) { window.scrollTo(0, 0); }
    else { window.scrollTo(0, document.body.scrollHeight); }
  };
  function updateButton() {
    if (isAtBottom()) { btn.innerHTML = '&uArr;'; }
    else { btn.innerHTML = '&dArr;'; }
  }
  window.onscroll = updateButton;
</script>

<script>
    function updateMessagesAndSave() {
		var xhr = new XMLHttpRequest();
		xhr.open('GET', 'update_unread.php', true);
		xhr.onreadystatechange = function() {
			if (xhr.readyState === 4 && xhr.status === 200) {
				try {
					var response = JSON.parse(xhr.responseText);
					if (window.localStorage && response.messages_text !== undefined) {
						localStorage.setItem('messages_text', response.messages_text);
					}
				} catch (e) {}
			}
		};
		xhr.send();
	}

	setInterval(updateMessagesAndSave, 3000);

	window.onload = function() {
		firstUpdateUserList();
		updateMessagesAndSave();
	};
</script>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        var statusSelect = document.getElementById('statusSelect');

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

        statusSelect.addEventListener('change', function() {
            var selectedStatus = this.value;
            var xhr = new XMLHttpRequest();
            xhr.open('POST', 'update_status.php', true);
            xhr.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded');
            xhr.onreadystatechange = function() {
                if (xhr.readyState === 4) {
                    if (xhr.status >= 200 && xhr.status < 300) {}
                    else { alert('Ошибка при обновлении статуса'); }
                }
            };
            xhr.send('status=' + encodeURIComponent(selectedStatus));
        });
    });
</script>

<script>
	var xhr = new XMLHttpRequest();
	xhr.open('GET', 'get_favorite_users.php', true);
	xhr.onreadystatechange = function() {
		if (xhr.readyState === 4 && xhr.status === 200) {
			try {
				var data = JSON.parse(xhr.responseText);
				localStorage.setItem('favoriteUsersVer2', data.favorite_users);
				var favoriteUsers = localStorage.getItem("favoriteUsers");
				if (favoriteUsers !== null) {
					localStorage.setItem("favoriteUsersVer2", favoriteUsers);
					localStorage.removeItem("favoriteUsers");
					updateFavoriteUsers();
				}
			} catch (e) {}
		}
	};
	xhr.send();

	function updateFavoriteUsers() {
		var favoriteUsersVer2 = localStorage.getItem('favoriteUsersVer2');
		if (favoriteUsersVer2 !== null) {
			var xhr = new XMLHttpRequest();
			xhr.open('POST', 'update_favorite_users.php', true);
			xhr.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded');
			xhr.onreadystatechange = function() {
				if (xhr.readyState === 4) {
					if (xhr.status === 200) {}
					else {}
				}
			};
			var params = 'favorite_users=' + encodeURIComponent(favoriteUsersVer2);
			xhr.send(params);
		}
	}
</script>
</body>
</html>