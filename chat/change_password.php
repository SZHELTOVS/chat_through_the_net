<?php
session_start();
$conn = new mysqli('localhost', 'root', '', 'messenger_db');

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Проверка авторизации
if (!isset($_SESSION['user'])) {
    header('Location: index.php');
    exit();
}

$current_user = $_SESSION['user'];
$error = '';
$success_message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Получение входных данных
    $current_password = $_POST['current_password'] ?? '';
    $new_password = $_POST['new_password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';

    // Валидация
    //if (empty($current_password) || empty($new_password) || empty($confirm_password)) {
	if (empty($new_password) || empty($confirm_password)) {
        $error = "Пожалуйста, заполните все поля.";
    } elseif ($new_password !== $confirm_password) {
        $error = "Новые пароли не совпадают.";
    } else {
        // Проверяем текущий пароль
        $stmt = $conn->prepare("SELECT password FROM users WHERE name=?");
        $stmt->bind_param("s", $current_user);
        $stmt->execute();
        $result = $stmt->get_result();
        if ($result->num_rows === 0) {
            $error = "Пользователь не найден.";
        } else {
            $user = $result->fetch_assoc();
            $hash_password = $user['password'];

            if (password_verify($current_password, $hash_password)) {
                // Устанавливаем новый пароль
                $new_hash = password_hash($new_password, PASSWORD_DEFAULT);
                $update_stmt = $conn->prepare("UPDATE users SET password=? WHERE name=?");
                $update_stmt->bind_param("ss", $new_hash, $current_user);
                $update_stmt->execute();
                $update_stmt->close();

                $success_message = "Пароль успешно изменен.";
            } else {
                $error = "Текущий пароль неверен.";
            }
        }
        $stmt->close();
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Смена пароля</title>
    <style>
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
			font-size: 16px;
            padding: 8px;
            margin: 8px 0;
            border-radius: 4px;
            border: 1px solid #ccc;
        }
        button {
            padding: 8px;
            margin-top: 10px;
            background-color: #f0f0f0;
            border: 1px solid black;
            border-radius: 4px;
            cursor: pointer;
            font-size: 16px;
        }
        button:hover {
            background-color: green;
            color: white;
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
<div class="container">
    <h2>Смена пароля</h2>
    <?php if ($error): ?>
        <div class="message error"><?php echo htmlspecialchars($error); ?></div>
    <?php endif; ?>
    <?php if ($success_message): ?>
        <div class="message success"><?php echo htmlspecialchars($success_message); ?></div>
    <?php endif; ?>
    <form method="post">
        <input type="password" name="current_password" placeholder="Текущий пароль">
        <input type="password" name="new_password" placeholder="Новый пароль" required>
        <input type="password" name="confirm_password" placeholder="Подтвердите новый пароль" required>
        <button type="submit">Обновить пароль</button>
    </form>
    <a href="index.php">Вернуться на главную</a>
</div>
</body>
</html>
