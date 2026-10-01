<?php
session_start();
if (isset($_SESSION['user'])) {
    session_write_close();
}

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

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($settings as $name => $label) {
        if (isset($_POST[$name]) && $_POST[$name] == '1') {
            setcookie($name, '1', time() + 3600 * 24 * 30, "/");
        } else {
            setcookie($name, '0', time() + 3600 * 24 * 30, "/");
        }
    }
    header("Location: " . $_SERVER['PHP_SELF']);
    exit();
}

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
	body { font-family: Arial, sans-serif; }
	a { text-decoration: none; color: black; }
	a:hover { color: green; }
	a:focus, a:active { color: black; }
	label { text-decoration: none; color: black; }
	label:hover { color: green; cursor: pointer; }
</style>

<script>
	function autoSave() {
		document.getElementById('settingsForm').submit();
	}
	function changeScale() {
		document.getElementById('settingsForm').submit();
	}
</script>
</head>
<body>

<?php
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
<br><br><a href="index.php"> <strong>&lArr; Назад</strong> </a>

</body>
</html>