<?php
session_start();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Пользователь подтвердил выход
    setcookie('username', '', time() - 3600);
    session_destroy();
    header("Location: index.php");
    exit();
}
?>

<!DOCTYPE html>
<html lang="ru">
<head>
<meta charset="UTF-8" />
<title>Выход из аккаунта</title>

<style>
		body { font-family: Arial, sans-serif; }
		.user-list { list-style: none; padding: 0; }
		.user-list li {
			margin: 5px 0;
			font-size: 18px;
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
		#broadcast-section { margin-top: 20px; }
		#broadcast-form { display: none; margin-top: 10px; }
		.lastActive {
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
		
		.backbutton {
			padding-top: 10px;
		}
	</style>

<script>
function confirmLogout() {
    if (confirm("Вы действительно хотите выйти из аккаунта?")) {
        document.getElementById('logoutForm').submit();
    } else {
        // Пользователь отменил, перенаправляем обратно
        window.location.href = 'index.php';
    }
}
</script>
</head>
<body>
<h2>Выход из аккаунта</h2>
<p>Вы собираетесь выйти из аккаунта. Для повторной авторизации вам придется <strong>ввести ФИО заново</strong>.</p>
<form id="logoutForm" method="post" action="">
    <button type="button" onclick="confirmLogout()">Выйти из аккаунта</button>
</form>

<div class="backbutton">
	<a href="index.php"><strong>Вернуться на главную</strong></a>
</div>

</body>
</html>
