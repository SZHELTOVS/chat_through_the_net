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

// Получение ID другого пользователя
if (!isset($_GET['user_id'])) {
    die("Пользователь не выбран");
}

$other_user_id = (int) $_GET['user_id'];

// Получение имени другого пользователя
$result_user = $conn->query("SELECT * FROM users WHERE id=$other_user_id");
if ($result_user->num_rows === 0) {
    die("Пользователь не найден");
}
$other_user = $result_user->fetch_assoc();

// Получение ID текущего пользователя
$result_current = $conn->query("SELECT * FROM users WHERE name='$current_user'");
$current_user_id = $result_current->fetch_assoc()['id'];

// Обновляем активность
$conn->query("UPDATE users SET last_active=NOW() WHERE id=$current_user_id");

// Обработка загрузки файла
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['file'])) {
    $upload_dir = 'uploads/'; // папка для хранения файлов
    if (!is_dir($upload_dir)) {
        mkdir($upload_dir, 0777, true);
    }

    $file_name = basename($_FILES['file']['name']);
    $target_path = $upload_dir . time() . '_' . $file_name;

    // Проверка размера файла (50 МБ)
	$maxFileSize = 50 * 1024 * 1024; // 50 мегабайт в байтах
	if ($_FILES['file']['size'] > $maxFileSize) {
		echo "<script>
				alert('Ошибка: размер файла превышает 50 МБ.');
				window.location.href = 'chat.php?user_id=" . urlencode($other_user_id) . "';
			  </script>";
		exit;
	}

	if (move_uploaded_file($_FILES['file']['tmp_name'], $target_path)) {
		// Записываем файл в БД
		$stmt = $conn->prepare("INSERT INTO files (sender_id, receiver_id, filename, filepath) VALUES (?, ?, ?, ?)");
		$stmt->bind_param("iiss", $current_user_id, $other_user_id, $file_name, $target_path);
		$stmt->execute();
		$stmt->close();

		// Вставляем сообщение о файле
		$message_text = "Был отправлен файл «".$file_name."»";

		$stmt_msg = $conn->prepare("INSERT INTO messages (sender_id, receiver_id, message) VALUES (?, ?, ?)");
		$stmt_msg->bind_param("iis", $current_user_id, $other_user_id, $message_text);
		$stmt_msg->execute();
		$stmt_msg->close();
	} else {
		die("Ошибка при загрузке файла");
	}

    header("Location: chat.php?user_id=$other_user_id");
    exit();
}


// Обработка отправки сообщения
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($_POST['message'])) {
    $message = trim($_POST['message']);
    if ($message !== '') {
        $stmt = $conn->prepare("INSERT INTO messages (sender_id, receiver_id, message) VALUES (?, ?, ?)");
        $stmt->bind_param("iis", $current_user_id, $other_user_id, $message);
        $stmt->execute();
        $stmt->close();
    }
    header("Location: chat.php?user_id=$other_user_id");
    exit();
}
?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8" />
    <meta http-equiv="X-UA-Compatible" content="IE=edge" />
    <title>Чат с <?php echo htmlspecialchars($other_user['name']); ?></title>
    <style>
		body {
			display: flex;
			flex-direction: column;
			height: 100vh; /* Полная высота экрана */
			margin: 0;
			font-family: Arial, sans-serif;
		}

		/* Обертка для содержимого чата */
		h2 {
			padding: 10px;
			margin: 0;
			background-color: #f2f2f2;
			min-width: 500px;
		}

		/* Основной блок чата */
		/* Обертка для содержимого чата */
		#chat-header {
			position: fixed;
			top: 0;
			left: 0;
			width: 100%;
			background-color: #f2f2f2;
			padding: 10px;
			margin: 0;
			z-index: 1001;
			box-shadow: 0 2px 5px rgba(0,0,0,0.1);
			box-sizing: border-box;
			height: 50px; /* добавляем фиксированную высоту */
			//line-height: 50px; /* чтобы текст был по центру вертикально */
			font-weight: bold;
		}

		/* Основной блок чата */
		#chat-container {
			/* высота вычисляется как 100vh минус высота шапки и формы */
			height: calc(100vh - 50px - 100px); /* 50px — высота шапки, 100px — высота формы */
			padding-top: 50px; /* чтобы содержимое не поднималось под шапку */
			box-sizing: border-box;
			display: flex;
			flex-direction: column;
		}

		.chat-box {
			flex: 1; /* растягивается, чтобы занять всё свободное место */
			border: 1px solid #ccc;
			padding: 10px;
			overflow-y: auto;
			margin-bottom: 14px; /* отступ перед фиксированным блоком */
		}

		/* Зафиксированный блок ввода */
		.fixed-form {
			position: fixed;
			bottom: 0;
			left: 0;
			width: 100%;
			background: #fff;
			padding: 10px;
			box-shadow: 0 -2px 5px rgba(0,0,0,0.1);
			box-sizing: border-box;
			z-index: 1000;
			display: flex;
			flex-direction: column;
		}

		/* Стиль для textarea внутри фиксированной формы */
		.fixed-form textarea {
			font-family: Arial, sans-serif;
			width: 100%;
			height: 80px;
			resize: none;
			box-sizing: border-box;
			margin-bottom: 5px;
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
		.backButton {
			font-weight: bold;
			margin-top: 10px;
			/*background-color: #C0C0C0;*/
			/*border: 1px solid black;
			border-radius: 4px;
			padding: 5px;*/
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
		
		.backButtonTop {
			//font-weight: 100;
			font-size: 32px;
		}
		
		.sender_name {
			color: DarkGreen;
			font-weight: bold;
			/*font-size: 16px;*/
		}
		
		.message_time {
			color: #696969;
			font-size: 12px;
		}
		
		label {
			text-decoration: none;
			color: black;
		}
		label:hover {
			color: green;
			cursor: pointer;
		}
		.textareaMessage {
			font-size: 16px;
		}
		.toggle-view-btn{
			margin: 0px;
			padding: 3px 6px;
			
			vertical-align: 3px;
		}
	</style>

	<script>
		// Поддержка IE: функция для AJAX-запроса
		function ajaxRequest(method, url, callback) {
			var xhr = new XMLHttpRequest();
			xhr.open(method, url, true);
			xhr.onreadystatechange = function() {
				if (xhr.readyState === 4) {
					if (xhr.status === 200) {
						callback(xhr.responseText);
					} else {
						//console.error('Ошибка запроса: ' + xhr.status);
					}
				}
			};
			xhr.send();
		}
		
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

		// Обновление счетчика непрочитанных сообщений
		function updateUnreadCount() {
			ajaxRequest('GET', 'update_unread.php', function(response) {
				// Можно оставить пустым или обновить отображение
			});
		}

		// Загрузка сообщений
		var isFirstLoad = true;

		// Переменная для блокировки обновлений при выделении
		var isTextSelected = false;
		var selectionTimeout = null;

		// Обработчик выделения текста
		document.addEventListener('selectionchange', function() {
			var selection = window.getSelection();

			if (selection && selection.toString().length > 0) {
				// Если есть выделение, блокируем обновление
				isTextSelected = true;

				// Очистить предыдущий таймер, если он есть
				if (selectionTimeout !== null) {
					clearTimeout(selectionTimeout);
				}

				// Запустить таймер на 10 секунд для разблокировки
				selectionTimeout = setTimeout(function() {
					isTextSelected = false;
				}, 10000);
			} else {
				// Если выделение исчезло, сбрасываем таймер
				if (selectionTimeout !== null) {
					clearTimeout(selectionTimeout);
				}
				isTextSelected = false;
			}
		});


		// Функция для загрузки сообщений
		// Переменная, чтобы отслеживать, был ли скролл выполнен после первой загрузки
		let hasScrolled = false;
		// Переменная для хранения текущего количества сообщений
		let previousMessageCount = 0;

		function loadMessages() {
			if (isTextSelected) {
				return;
			}
			ajaxRequest('GET', 'load_messages.php?user_id=<?php echo $other_user_id; ?>', function(data) {
				var chatBox = document.getElementById('chat-box');

				// Перед обновлением — подсчитаем текущее количество сообщений
				const parser = new DOMParser();
				const doc = parser.parseFromString(data, 'text/html');
				const newMessagesCount = doc.querySelectorAll('.message').length; // предполагается, что каждое сообщение — элемент с классом .message

				const isNewMessages = newMessagesCount > previousMessageCount;

				chatBox.innerHTML = data;

				// Обновляем предыдущий счетчик
				previousMessageCount = newMessagesCount;

				if (!hasScrolled) {
					scrollChatToBottom();
					hasScrolled = true;
				} else if (isNewMessages) {
					// Если есть новые сообщения, прокрутить
					scrollChatToBottom();
				}
			});
		}

		// Функция для прокрутки чата вниз
		function scrollChatToBottom() {
			var chatBox = document.getElementById('chat-box');
			chatBox.scrollTop = chatBox.scrollHeight;
		}

		// Обновлять сообщения каждые 3 секунды
		setInterval(loadMessages, 3000);
		// Обновлять счетчик каждые 3 секунды
		//setInterval(updateUnreadCount, 3000);
		// Обновлять счетчик каждые 3 секунды
		setInterval(updateMessagesAndSave, 3000);

		// При загрузке страницы
		window.onload = function() {
			loadMessages();
			//updateUnreadCount();
			updateMessagesAndSave();
		};
	</script>
	
	<script>
		// Функция для получения значения cookie по имени (поддержка IE)
		function getCookie(name) {
			var nameEQ = name + "=";
			var ca = document.cookie.split(';');
			for(var i=0; i < ca.length; i++) {
				var c = ca[i];
				while (c.charAt(0) === ' ') c = c.substring(1, c.length);
				if (c.indexOf(nameEQ) === 0) {
					return decodeURIComponent(c.substring(nameEQ.length, c.length));
				}
			}
			return null;
		}

		// Функция для установки/обновления cookie (поддержка IE)
		function setCookie(name, value, days) {
			days = days || 365;
			var date = new Date();
			date.setTime(date.getTime() + (days*24*60*60*1000));
			var expires = "expires=" + date.toUTCString();
			document.cookie = name + "=" + encodeURIComponent(value) + ";" + expires + ";path=/";
		}

		// Обработчик клика по кнопке
		function increaseCount() {
			var count = getCookie('countMessageInChat');
			if (count === null || isNaN(count)) {
				count = 0;
			} else {
				count = parseInt(count, 10);
			}
			count += 200;
			setCookie('countMessageInChat', count);
			//alert('Значение cookie countMessageInChat увеличено на 200. Текущее значение: ' + count);
		}
		
		function defaultCount() {
			var count = getCookie('countMessageInChat');
			if (count === null || isNaN(count)) {
				count = 0;
			} else {
				count = parseInt(count, 10);
			}
			count = 15;
			setCookie('countMessageInChat', count);
			//alert('Значение cookie countMessageInChat увеличено на 200. Текущее значение: ' + count);
		}
	</script>
	<script>
        // Функция для сохранения текста в localStorage
        function saveMessage() {
            const messageInput = document.getElementById('message');
            const userId = <?php echo $other_user_id; ?>; // Получаем ID пользователя
            localStorage.setItem('message_' + userId, messageInput.value);
        }

        // Функция для загрузки текста из localStorage
        function loadMessage() {
            const userId = <?php echo $other_user_id; ?>; // Получаем ID пользователя
            const savedMessage = localStorage.getItem('message_' + userId);
            if (savedMessage) {
                document.getElementById('message').value = savedMessage;
            }
        }

        // Функция для очистки текста и localStorage после отправки
        function clearMessage() {
            const userId = <?php echo $other_user_id; ?>; // Получаем ID пользователя
            localStorage.removeItem('message_' + userId);
        }

        // Обработчик события input для сохранения текста
        document.addEventListener('DOMContentLoaded', function() {
            loadMessage(); // Загружаем текст при загрузке страницы
            const messageInput = document.getElementById('message');
            messageInput.addEventListener('input', saveMessage); // Сохраняем текст при вводе
        });
    </script>
	</head>
	
	<body>
	<h2 id="chat-header">
		<!-- <a href="index.php" onclick="defaultCount();" class="backButtonTop">&lArr;</a> -->
		<?php
			if (!isset($_COOKIE['alwNot']) || $_COOKIE['alwNot'] !== '1') {
				echo('<a href="index.php" onclick="defaultCount();" class="backButtonTop">&lArr;</a>');}
			else{
				echo('<a href="read_messages.php?user_id='.$other_user_id.'" onclick="defaultCount();" class="backButtonTop">&lArr;</a>');}
		?>
		
		<?php echo htmlspecialchars($other_user['name']); ?>
		<!-- Кнопка переключения -->
		<button id="toggle-view-btn" class="toggle-view-btn">Файлы</button>
	</h2>

	<div id="chat-container">
	
		<!-- Блок сообщений -->
		<div class="chat-box" id="chat-box">
			<!-- Сообщения будут загружаться сюда через AJAX -->
		</div>

		<!-- Блок файлов -->
		<div id="files-list" style="margin-top:20px; display: none;">
			<h3 style="font-weight: 500;">Срок хранения файлов 3 дня. Максимальный размер файла 50МБ.</h3>
			<ul>
				<?php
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

				// Получить файлы между текущими пользователями
				$files_result = $conn->query("
					SELECT * FROM files
					WHERE (sender_id = $current_user_id AND receiver_id = $other_user_id)
					   OR (sender_id = $other_user_id AND receiver_id = $current_user_id)
					ORDER BY uploaded_at DESC
				");

				while ($file = $files_result->fetch_assoc()) {
					$file_url = htmlspecialchars($file['filepath']);
					$file_name = htmlspecialchars($file['filename']);
					$file_id = (int)$file['id'];

					// Разбор даты
					$uploaded_at = htmlspecialchars($file['uploaded_at']);
					$timestamp = strtotime($uploaded_at);
					$day = date('d', $timestamp);
					$month_num = (int)date('n', $timestamp); // номер месяца без ведущего нуля
					$hour = date('H', $timestamp);
					$minute = date('i', $timestamp);

					// Получение русского названия месяца
					$month_name = $months[$month_num];

					// Формат даты: день месяц часы:минуты
					$formatted_date = "$day $month_name $hour:$minute";

					echo "<li>";
					echo "<a href='$file_url' target='_blank' class='file-link' data-file-url='$file_url' data-file-id='$file_id'><strong>$file_name</strong></a> <br>$formatted_date";

					if ($file['sender_id'] == $current_user_id) {
						echo " <a href='delete_file.php?file_id=" . $file['id'] . "' onclick='return confirm(\"Вы уверены, что хотите удалить этот файл?\")' style='color:red; font-weight:bold;'>Удалить</a>";
					}
					echo "<br><br></li>";
				}
				?>
			</ul>
			
			<script>
  // Обработка для IE и современных браузеров
  document.addEventListener('DOMContentLoaded', function() {
    // Получаем все ссылки с классом 'file-link'
    var links = document.querySelectorAll('.file-link');

    // Перебираем ссылки с помощью обычного цикла
    for (var i = 0; i < links.length; i++) {
      (function() {
        var link = links[i];

        link.addEventListener('click', function(e) {
          e.preventDefault(); // отменяем стандартное поведение

          var url = this.getAttribute('data-file-url');

          // Получить ID файла из data-атрибута
          var fileId = this.getAttribute('data-file-id');

          // Проверяем наличие ID файла
          if (!fileId) {
            alert('Не удалось определить файл для скачивания.');
            return;
          }

          // AJAX-запрос к check_file.php
          var xhr = new XMLHttpRequest();
          xhr.open('GET', 'check_file.php?file_id=' + encodeURIComponent(fileId), true);
          xhr.onreadystatechange = function() {
            if (xhr.readyState === 4) {
              if (xhr.status === 200) {
                try {
                  var response = JSON.parse(xhr.responseText);
                  if (response.status === 'exists') {
                    // Файл существует, получаем его содержимое для blob-загрузки
                    fetchFileAndDownload(url);
                  } else {
                    alert('Файл больше не доступен или был удален.');
                  }
                } catch (e) {
                  alert('Ошибка при проверке файла.');
                }
              } else {
                alert('Ошибка сервера при проверке файла.');
              }
            }
          };
          xhr.send();

          function fetchFileAndDownload(fileUrl) {
            // Получаем файл как Blob
            var xhrBlob = new XMLHttpRequest();
            xhrBlob.open('GET', fileUrl, true);
            xhrBlob.responseType = 'blob';

            xhrBlob.onload = function() {
              if (xhrBlob.status === 200) {
                var blob = xhrBlob.response;
                var filename = getFileNameFromURL(fileUrl) || 'download';

                // Поддержка IE
                if (window.navigator && window.navigator.msSaveOrOpenBlob) {
                  window.navigator.msSaveOrOpenBlob(blob, filename);
                } else {
                  // Современные браузеры
                  var urlBlob = window.URL.createObjectURL(blob);
                  var a = document.createElement('a');
                  a.href = urlBlob;
                  a.download = filename;
                  document.body.appendChild(a);
                  a.click();
                  document.body.removeChild(a);
                  window.URL.revokeObjectURL(urlBlob);
                }
              } else {
                alert('Ошибка при скачивании файла.');
              }
            };

            xhrBlob.onerror = function() {
              alert('Ошибка при скачивании файла.');
            };

            xhrBlob.send();
          }

          function getFileNameFromURL(url) {
            var parts = url.split('/');
            return parts.length > 0 ? parts.pop().split('?')[0] : null;
          }
        });
      })();
    }
  });
</script>

			
		</div>
	</div>

	<!-- Зафиксированная форма для ввода сообщений -->
	<div class="fixed-form">
		<form method="post" id="messageForm" style="display: flex; flex-direction: column;" onsubmit="clearMessage();">
			<textarea class="textareaMessage" name="message" id="message" required placeholder="Отправка по кнопке «Отправить»&#10;Enter - перенос строки" spellcheck></textarea>
			<button type="submit">Отправить</button>
		</form>
		
		<form method="post" enctype="multipart/form-data" id="fileUploadForm" style="display: none;">
			<input type="file" name="file" accept="image/*,application/pdf" required />
			<button type="submit">Загрузить файл</button>
		</form>
		
		<!-- <a href="index.php" onclick="defaultCount();" class="backButton">&lArr; Вернуться к списку пользователей</a>-->
		
		<?php
			if (!isset($_COOKIE['alwNot']) || $_COOKIE['alwNot'] !== '1') {
				echo('<a href="index.php" onclick="defaultCount();" class="backButton">&lArr; Вернуться к списку пользователей</a>');}
			else{
				echo('<a href="read_messages.php?user_id='.$other_user_id.'" onclick="defaultCount();" class="backButton">&lArr; Вернуться к списку пользователей</a>');}
		?>
		
	</div>

	<script>
		// Получаем элементы
		var toggleBtn = document.getElementById('toggle-view-btn');
		var chatBox = document.getElementById('chat-box');
		var filesList = document.getElementById('files-list');
		var messageForm = document.getElementById('messageForm');
		var fileUploadForm = document.getElementById('fileUploadForm');
		var chatContainer = document.getElementById('chat-container');

		// Изначально показываем сообщения
		var showingMessages = true;

		toggleBtn.addEventListener('click', function() {
			if (showingMessages) {
				// Переключить на файлы
				chatBox.style.display = 'none';
				filesList.style.display = 'block';
				messageForm.style.display = 'none';
				fileUploadForm.style.display = 'block';
				chatContainer.style.paddingTop = '20px';
				
				toggleBtn.textContent = 'Сообщения';
				showingMessages = false;
			} else {
				// Переключить на сообщения
				chatBox.style.display = 'block';
				filesList.style.display = 'none';
				messageForm.style.display = 'flex';
				fileUploadForm.style.display = 'none';
				chatContainer.style.paddingTop = '50px';
				
				toggleBtn.textContent = 'Файлы';
				showingMessages = true;
			}
		});
	</script>


</body>

</html>
