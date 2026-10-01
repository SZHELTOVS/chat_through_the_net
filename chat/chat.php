<?php
session_start();
$conn = new mysqli('p:127.0.0.1', 'root', '', 'messenger_db');

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

if (!isset($_SESSION['user'])) {
    header("Location: index.php");
    exit();
}

$current_user = $_SESSION['user'];
session_write_close();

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

// Обновляем активность (один раз при загрузке страницы)
$conn->query("UPDATE users SET last_active=NOW() WHERE id=$current_user_id");

// Обработка загрузки файла
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['file'])) {
    $upload_dir = 'uploads/';
    if (!is_dir($upload_dir)) {
        mkdir($upload_dir, 0777, true);
    }

    $file_name = basename($_FILES['file']['name']);
    $target_path = $upload_dir . time() . '_' . $file_name;

    $maxFileSize = 50 * 1024 * 1024;
    if ($_FILES['file']['size'] > $maxFileSize) {
        echo "<script>
                alert('Ошибка: размер файла превышает 50 МБ.');
                window.location.href = 'chat.php?user_id=" . urlencode($other_user_id) . "';
              </script>";
        exit;
    }

    if (move_uploaded_file($_FILES['file']['tmp_name'], $target_path)) {
        $stmt = $conn->prepare("INSERT INTO files (sender_id, receiver_id, filename, filepath) VALUES (?, ?, ?, ?)");
        $stmt->bind_param("iiss", $current_user_id, $other_user_id, $file_name, $target_path);
        $stmt->execute();
        $stmt->close();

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
			height: 100vh;
			margin: 0;
			font-family: Arial, sans-serif;
		}
		h2 {
			padding: 10px;
			margin: 0;
			background-color: #f2f2f2;
			min-width: 500px;
		}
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
			height: 50px;
			font-weight: bold;
		}
		#chat-container {
			height: calc(100vh - 50px - 100px);
			padding-top: 50px;
			box-sizing: border-box;
			display: flex;
			flex-direction: column;
		}
		.chat-box {
			flex: 1;
			border: 1px solid #ccc;
			padding: 10px;
			overflow-y: auto;
			margin-bottom: 14px;
		}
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
		.fixed-form textarea {
			font-family: Arial, sans-serif;
			width: 100%;
			height: 80px;
			resize: none;
			box-sizing: border-box;
			margin-bottom: 5px;
		}
		a { text-decoration: none; color: black; }
		a:hover { color: green; }
		a:focus, a:active { color: black; }
		.backButton { font-weight: bold; margin-top: 10px; }
		button {
			background-color: #f0f0f0;
			border: 1px solid black;
			border-radius: 4px;
			padding: 5px 15px;
			font-size: 16px;
			cursor: pointer;
		}
		button:hover { background-color: green; color: white; }
		.backButtonTop { font-size: 32px; }
		.sender_name { color: DarkGreen; font-weight: bold; }
		.message_time { color: #696969; font-size: 12px; }
		label { text-decoration: none; color: black; }
		label:hover { color: green; cursor: pointer; }
		.textareaMessage { font-size: 16px; }
		.toggle-view-btn { margin: 0px; padding: 3px 6px; vertical-align: 3px; }
	</style>

	<script>
		function ajaxRequest(method, url, callback) {
			var xhr = new XMLHttpRequest();
			xhr.open(method, url, true);
			xhr.onreadystatechange = function() {
				if (xhr.readyState === 4) {
					if (xhr.status === 200) {
						callback(xhr.responseText);
					}
				}
			};
			xhr.send();
		}

		var isTextSelected = false;
		var selectionTimeout = null;

		document.addEventListener('selectionchange', function() {
			var selection = window.getSelection();
			if (selection && selection.toString().length > 0) {
				isTextSelected = true;
				if (selectionTimeout !== null) {
					clearTimeout(selectionTimeout);
				}
				selectionTimeout = setTimeout(function() {
					isTextSelected = false;
				}, 10000);
			} else {
				if (selectionTimeout !== null) {
					clearTimeout(selectionTimeout);
				}
				isTextSelected = false;
			}
		});

		let hasScrolled = false;
		let previousMessageCount = 0;

		function loadMessages() {
			if (isTextSelected) {
				return;
			}
			ajaxRequest('GET', 'load_messages.php?user_id=<?php echo $other_user_id; ?>', function(data) {
				var chatBox = document.getElementById('chat-box');

				const parser = new DOMParser();
				const doc = parser.parseFromString(data, 'text/html');
				const newMessagesCount = doc.querySelectorAll('.message').length;

				const isNewMessages = newMessagesCount > previousMessageCount;

				chatBox.innerHTML = data;

				previousMessageCount = newMessagesCount;

				if (!hasScrolled) {
					scrollChatToBottom();
					hasScrolled = true;
				} else if (isNewMessages) {
					scrollChatToBottom();
				}
			});
		}

		function scrollChatToBottom() {
			var chatBox = document.getElementById('chat-box');
			chatBox.scrollTop = chatBox.scrollHeight;
		}

		// Обновляем сообщения каждые 5 секунд
		// Функция для popup-уведомлений (пишет messages_text в localStorage,
		// откуда его читает внешнее приложение-обёртка)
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

		setInterval(loadMessages, 5000);
		setInterval(updateMessagesAndSave, 3000);

		window.onload = function() {
			loadMessages();
			updateMessagesAndSave();
		};
	</script>

	<script>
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

		function setCookie(name, value, days) {
			days = days || 365;
			var date = new Date();
			date.setTime(date.getTime() + (days*24*60*60*1000));
			var expires = "expires=" + date.toUTCString();
			document.cookie = name + "=" + encodeURIComponent(value) + ";" + expires + ";path=/";
		}

		function increaseCount() {
			var count = getCookie('countMessageInChat');
			if (count === null || isNaN(count)) {
				count = 0;
			} else {
				count = parseInt(count, 10);
			}
			count += 200;
			setCookie('countMessageInChat', count);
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
		}
	</script>
	<script>
        function saveMessage() {
            const messageInput = document.getElementById('message');
            const userId = <?php echo $other_user_id; ?>;
            localStorage.setItem('message_' + userId, messageInput.value);
        }

        function loadMessage() {
            const userId = <?php echo $other_user_id; ?>;
            const savedMessage = localStorage.getItem('message_' + userId);
            if (savedMessage) {
                document.getElementById('message').value = savedMessage;
            }
        }

        function clearMessage() {
            const userId = <?php echo $other_user_id; ?>;
            localStorage.removeItem('message_' + userId);
        }

        document.addEventListener('DOMContentLoaded', function() {
            loadMessage();
            const messageInput = document.getElementById('message');
            messageInput.addEventListener('input', saveMessage);
        });
    </script>
	</head>

	<body>
	<h2 id="chat-header">
		<?php
			if (!isset($_COOKIE['alwNot']) || $_COOKIE['alwNot'] !== '1') {
				echo('<a href="index.php" onclick="defaultCount();" class="backButtonTop">&lArr;</a>');}
			else{
				echo('<a href="read_messages.php?user_id='.$other_user_id.'" onclick="defaultCount();" class="backButtonTop">&lArr;</a>');}
		?>

		<?php echo htmlspecialchars($other_user['name']); ?>
		<button id="toggle-view-btn" class="toggle-view-btn">Файлы</button>
	</h2>

	<div id="chat-container">
		<div class="chat-box" id="chat-box"></div>

		<div id="files-list" style="margin-top:20px; display: none;">
			<h3 style="font-weight: 500;">Срок хранения файлов 3 дня. Максимальный размер файла 50МБ.</h3>
			<ul>
				<?php
				$months = [
					1 => 'января', 2 => 'февраля', 3 => 'марта', 4 => 'апреля',
					5 => 'мая', 6 => 'июня', 7 => 'июля', 8 => 'августа',
					9 => 'сентября', 10 => 'октября', 11 => 'ноября', 12 => 'декабря'
				];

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

					$uploaded_at = htmlspecialchars($file['uploaded_at']);
					$timestamp = strtotime($uploaded_at);
					$day = date('d', $timestamp);
					$month_num = (int)date('n', $timestamp);
					$hour = date('H', $timestamp);
					$minute = date('i', $timestamp);
					$month_name = $months[$month_num];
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
  document.addEventListener('DOMContentLoaded', function() {
    var links = document.querySelectorAll('.file-link');
    for (var i = 0; i < links.length; i++) {
      (function() {
        var link = links[i];
        link.addEventListener('click', function(e) {
          e.preventDefault();
          var url = this.getAttribute('data-file-url');
          var fileId = this.getAttribute('data-file-id');
          if (!fileId) { alert('Не удалось определить файл для скачивания.'); return; }
          var xhr = new XMLHttpRequest();
          xhr.open('GET', 'check_file.php?file_id=' + encodeURIComponent(fileId), true);
          xhr.onreadystatechange = function() {
            if (xhr.readyState === 4) {
              if (xhr.status === 200) {
                try {
                  var response = JSON.parse(xhr.responseText);
                  if (response.status === 'exists') {
                    fetchFileAndDownload(url);
                  } else {
                    alert('Файл больше не доступен или был удален.');
                  }
                } catch (e) { alert('Ошибка при проверке файла.'); }
              } else { alert('Ошибка сервера при проверке файла.'); }
            }
          };
          xhr.send();

          function fetchFileAndDownload(fileUrl) {
            var xhrBlob = new XMLHttpRequest();
            xhrBlob.open('GET', fileUrl, true);
            xhrBlob.responseType = 'blob';
            xhrBlob.onload = function() {
              if (xhrBlob.status === 200) {
                var blob = xhrBlob.response;
                var filename = getFileNameFromURL(fileUrl) || 'download';
                if (window.navigator && window.navigator.msSaveOrOpenBlob) {
                  window.navigator.msSaveOrOpenBlob(blob, filename);
                } else {
                  var urlBlob = window.URL.createObjectURL(blob);
                  var a = document.createElement('a');
                  a.href = urlBlob;
                  a.download = filename;
                  document.body.appendChild(a);
                  a.click();
                  document.body.removeChild(a);
                  window.URL.revokeObjectURL(urlBlob);
                }
              } else { alert('Ошибка при скачивании файла.'); }
            };
            xhrBlob.onerror = function() { alert('Ошибка при скачивании файла.'); };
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

	<div class="fixed-form">
		<form method="post" id="messageForm" style="display: flex; flex-direction: column;" onsubmit="clearMessage();">
			<textarea class="textareaMessage" name="message" id="message" required placeholder="Отправка по кнопке «Отправить»&#10;Enter - перенос строки" spellcheck></textarea>
			<button type="submit">Отправить</button>
		</form>

		<form method="post" enctype="multipart/form-data" id="fileUploadForm" style="display: none;">
			<input type="file" name="file" accept="image/*,application/pdf" required />
			<button type="submit">Загрузить файл</button>
		</form>

		<?php
			if (!isset($_COOKIE['alwNot']) || $_COOKIE['alwNot'] !== '1') {
				echo('<a href="index.php" onclick="defaultCount();" class="backButton">&lArr; Вернуться к списку пользователей</a>');}
			else{
				echo('<a href="read_messages.php?user_id='.$other_user_id.'" onclick="defaultCount();" class="backButton">&lArr; Вернуться к списку пользователей</a>');}
		?>
	</div>

	<script>
		var toggleBtn = document.getElementById('toggle-view-btn');
		var chatBox = document.getElementById('chat-box');
		var filesList = document.getElementById('files-list');
		var messageForm = document.getElementById('messageForm');
		var fileUploadForm = document.getElementById('fileUploadForm');
		var chatContainer = document.getElementById('chat-container');

		var showingMessages = true;

		toggleBtn.addEventListener('click', function() {
			if (showingMessages) {
				chatBox.style.display = 'none';
				filesList.style.display = 'block';
				messageForm.style.display = 'none';
				fileUploadForm.style.display = 'block';
				chatContainer.style.paddingTop = '20px';
				toggleBtn.textContent = 'Сообщения';
				showingMessages = false;
			} else {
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