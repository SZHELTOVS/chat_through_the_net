<?php
// Удаляем все cookies
if (isset($_SERVER['HTTP_COOKIE'])) {
    $cookies = explode('; ', $_SERVER['HTTP_COOKIE']);
    foreach ($cookies as $cookie) {
        // Получаем имя cookie
        $parts = explode('=', $cookie, 2);
        $name = $parts[0];
        // Устанавливаем cookie с истекшим сроком
        setcookie($name, '', time() - 3600, '/');
        setcookie($name, '', time() - 3600, '/', $_SERVER['HTTP_HOST'], false, true);
    }
}

header('Location: settings.php');
exit();
?>