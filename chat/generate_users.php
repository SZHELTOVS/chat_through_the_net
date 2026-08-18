<?php
// generate_users.php – создаёт тестовых пользователей

$conn = new mysqli('localhost', 'root', '', 'messenger_db');
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Сколько пользователей создать
$count = 50; // можно поставить 100, 500 или 1000

// Базовое имя
$baseName = 'Тестовый';

// Пустой пароль (можно оставить пустым, тогда при входе пароль не требуется)
$emptyPassword = '';

for ($i = 1; $i <= $count; $i++) {
    $name = $baseName . ' ' . $i; // например, "Тестовый 1", "Тестовый 2" ...
    // Проверяем, есть ли уже такой пользователь, чтобы избежать дубликатов
    $check = $conn->query("SELECT id FROM users WHERE name = '$name'");
    if ($check->num_rows == 0) {
        $stmt = $conn->prepare("INSERT INTO users (name, password) VALUES (?, ?)");
        $stmt->bind_param("ss", $name, $emptyPassword);
        $stmt->execute();
        $stmt->close();
    }
}

echo "Создано $count пользователей (или они уже существовали).\n";
$conn->close();
?>