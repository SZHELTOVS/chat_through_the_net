<?php
// load_test_advanced.php – полноценный нагрузочный тест с сессиями

$baseUrl = 'http://localhost/chat/';
$testDuration = 60;          // секунд
$maxConcurrent = 50;         // максимальное число запросов в одной пачке

// Подключаемся к БД и получаем список пользователей (кроме администратора)
$conn = new mysqli('localhost', 'root', '', 'messenger_db');
if ($conn->connect_error) die("Ошибка подключения к БД: " . $conn->connect_error);
$users = [];
$res = $conn->query("SELECT id, name FROM users WHERE name NOT LIKE 'Большакова%' LIMIT 100");
while ($row = $res->fetch_assoc()) {
    $users[] = $row;
}
$conn->close();

if (count($users) < 2) die("Нужно минимум 2 пользователя. Создайте их через generate_users.php");

// Авторизуем всех пользователей и получаем PHPSESSID
$userCookies = [];
foreach ($users as $user) {
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $baseUrl . 'index.php');
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query(['name' => $user['name'], 'password' => '']));
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HEADER, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 5);
    $response = curl_exec($ch);
    $headerSize = curl_getinfo($ch, CURLINFO_HEADER_SIZE);
    $header = substr($response, 0, $headerSize);
    preg_match('/PHPSESSID=([^;]+)/', $header, $matches);
    if (isset($matches[1])) {
        $userCookies[$user['id']] = 'PHPSESSID=' . $matches[1];
    }
    curl_close($ch);
}

// Оставляем только тех, у кого есть сессия
$users = array_filter($users, function($u) use ($userCookies) {
    return isset($userCookies[$u['id']]);
});
$users = array_values($users);
echo "Успешно авторизовано " . count($users) . " пользователей.\n";
if (count($users) < 2) die("Недостаточно авторизованных.");

// Функция для выполнения пачки параллельных запросов
function runBatch($requests) {
    $mh = curl_multi_init();
    $handles = [];
    foreach ($requests as $i => $req) {
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $req['url']);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_HEADER, false);
        curl_setopt($ch, CURLOPT_TIMEOUT, 10);
        if (isset($req['cookie'])) {
            curl_setopt($ch, CURLOPT_COOKIE, $req['cookie']);
        }
        if (isset($req['post'])) {
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($req['post']));
        }
        curl_multi_add_handle($mh, $ch);
        $handles[$i] = ['ch' => $ch, 'info' => $req];
    }
    $running = null;
    do {
        curl_multi_exec($mh, $running);
        curl_multi_select($mh);
    } while ($running > 0);
    $results = [];
    foreach ($handles as $h) {
        $content = curl_multi_getcontent($h['ch']);
        $info = curl_getinfo($h['ch']);
        $results[] = [
            'url' => $info['url'],
            'http_code' => $info['http_code'],
            'total_time' => $info['total_time'],
            'size' => $info['size_download'],
            'error' => curl_error($h['ch'])
        ];
        curl_multi_remove_handle($mh, $h['ch']);
        curl_close($h['ch']);
    }
    curl_multi_close($mh);
    return $results;
}

// Действия, которые будем выполнять
$actions = ['update_users', 'update_unread', 'load_messages', 'send_message'];

$startTime = time();
$totalRequests = 0;
$successRequests = 0;
$failedRequests = 0;
$responseTimes = [];
$errorDetails = [];

// Основной цикл теста
while (time() - $startTime < $testDuration) {
    $batch = [];
    $batchSize = min($maxConcurrent, count($users) * 2);
    for ($i = 0; $i < $batchSize; $i++) {
        $user = $users[array_rand($users)];
        $cookie = $userCookies[$user['id']];
        $action = $actions[array_rand($actions)];
        switch ($action) {
            case 'update_users':
                $url = $baseUrl . 'update_users.php';
                $post = null;
                break;
            case 'update_unread':
                $url = $baseUrl . 'update_unread.php';
                $post = null;
                break;
            case 'load_messages':
                $other = $users[array_rand($users)];
                if ($other['id'] == $user['id']) {
                    $other = $users[array_rand($users)];
                }
                $url = $baseUrl . 'load_messages.php?user_id=' . $other['id'];
                $post = null;
                break;
            case 'send_message':
                $other = $users[array_rand($users)];
                if ($other['id'] == $user['id']) {
                    $other = $users[array_rand($users)];
                }
                $url = $baseUrl . 'chat.php?user_id=' . $other['id'];
                $post = ['message' => 'Тест ' . rand(1, 1000)];
                break;
        }
        $batch[] = [
            'url' => $url,
            'cookie' => $cookie,
            'post' => $post
        ];
    }
    // Выполняем пачку
    $results = runBatch($batch);
    $totalRequests += count($results);
    foreach ($results as $r) {
        if ($r['http_code'] >= 200 && $r['http_code'] < 300 && empty($r['error'])) {
            $successRequests++;
        } else {
            $failedRequests++;
            $errorDetails[] = $r['url'] . ' (код ' . $r['http_code'] . ') ' . $r['error'];
        }
        if ($r['total_time'] > 0) {
            $responseTimes[] = $r['total_time'];
        }
    }
    // Небольшая пауза, чтобы не перегружать сервер
    usleep(100000); // 0.1 сек
}

// Статистика
$avgTime = count($responseTimes) > 0 ? array_sum($responseTimes) / count($responseTimes) : 0;
$maxTime = max($responseTimes) ?: 0;
$minTime = min($responseTimes) ?: 0;

echo "\n--- ИТОГОВЫЙ ОТЧЁТ ---\n";
echo "Всего запросов: $totalRequests\n";
echo "Успешных: $successRequests\n";
echo "Ошибок: $failedRequests\n";
echo "Общее время теста: " . (time() - $startTime) . " сек.\n";
echo "Среднее время ответа: " . round($avgTime, 4) . " сек.\n";
echo "Максимальное время: " . round($maxTime, 4) . " сек.\n";
echo "Минимальное время: " . round($minTime, 4) . " сек.\n";

if (!empty($errorDetails)) {
    echo "\nПримеры ошибок (первые 10):\n";
    for ($i=0; $i<min(10, count($errorDetails)); $i++) {
        echo $errorDetails[$i] . "\n";
    }
}