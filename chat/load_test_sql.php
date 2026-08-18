<?php
// load_test_sql.php – изолированное тестирование SQL-запросов

$baseUrl = 'http://localhost/chat/';
$usersCount = 500;            // количество пользователей для авторизации
$requestsPerType = 500;       // сколько запросов каждого типа выполнить
$concurrent = 30;            // параллельных запросов в одной пачке

// ---- 1. Подключаемся к БД и получаем список пользователей ----
$conn = new mysqli('localhost', 'root', '', 'messenger_db');
if ($conn->connect_error) die("Ошибка подключения к БД: " . $conn->connect_error);
$users = [];
$res = $conn->query("SELECT id, name FROM users WHERE name NOT LIKE 'Большакова%' LIMIT $usersCount");
while ($row = $res->fetch_assoc()) {
    $users[] = $row;
}
$conn->close();

if (count($users) < 2) die("Нужно минимум 2 пользователя.");

// ---- 2. Авторизуем пользователей и получаем PHPSESSID ----
echo "Авторизация пользователей...\n";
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

// Оставляем только авторизованных
$users = array_filter($users, function($u) use ($userCookies) {
    return isset($userCookies[$u['id']]);
});
$users = array_values($users);
echo "Авторизовано: " . count($users) . " пользователей.\n";
if (count($users) < 2) die("Недостаточно авторизованных.");

// ---- 3. Функция выполнения параллельных запросов ----
function runParallel($requests) {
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
        // Для замеров времени
        curl_setopt($ch, CURLOPT_VERBOSE, false);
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

// ---- 4. Определяем типы запросов ----
$testTypes = [
    'update_users' => [
        'url' => $baseUrl . 'update_users.php',
        'method' => 'GET',
        'post' => null
    ],
    'update_unread' => [
        'url' => $baseUrl . 'update_unread.php',
        'method' => 'GET',
        'post' => null
    ],
    'load_messages' => [
        'url' => function($user, $users) use ($baseUrl) {
            $other = $users[array_rand($users)];
            if ($other['id'] == $user['id']) {
                $other = $users[array_rand($users)];
            }
            return $baseUrl . 'load_messages.php?user_id=' . $other['id'];
        },
        'method' => 'GET',
        'post' => null
    ],
    'send_message' => [
        'url' => function($user, $users) use ($baseUrl) {
            $other = $users[array_rand($users)];
            if ($other['id'] == $user['id']) {
                $other = $users[array_rand($users)];
            }
            return $baseUrl . 'chat.php?user_id=' . $other['id'];
        },
        'method' => 'POST',
        'post' => function() {
            return ['message' => 'Тест ' . rand(1, 1000)];
        }
    ],
    'group_message' => [
        'url' => $baseUrl . 'group_message.php',
        'method' => 'POST',
        'post' => function($user, $users) {
            $ids = [];
            $temp = $users;
            shuffle($temp);
            $count = 0;
            foreach ($temp as $u) {
                if ($u['id'] != $user['id'] && $count < 5) {
                    $ids[] = $u['id'];
                    $count++;
                }
            }
            if (count($ids) < 2) return null;
            return ['user_ids' => $ids, 'group_message' => 'Групповой тест'];
        }
    ],
    'read_all_messages' => [
        'url' => $baseUrl . 'read_all_messages.php',
        'method' => 'GET',
        'post' => null
    ],
    'update_status' => [
        'url' => $baseUrl . 'update_status.php',
        'method' => 'POST',
        'post' => function() {
            $statuses = ['Без статуса', 'Занят', 'Нет на месте', 'В отпуске', 'На больничном', 'В командировке'];
            return ['status' => $statuses[array_rand($statuses)]];
        }
    ],
    'get_favorite_users' => [
        'url' => $baseUrl . 'get_favorite_users.php',
        'method' => 'GET',
        'post' => null
    ],
];

// ---- 5. Запуск тестов для каждого типа ----
$allStats = [];

foreach ($testTypes as $type => $config) {
    echo "\n--- Тестирование: $type ---\n";
    $times = [];
    $success = 0;
    $failed = 0;
    $errors = [];

    for ($i = 0; $i < $requestsPerType; $i += $concurrent) {
        $batchSize = min($concurrent, $requestsPerType - $i);
        $batch = [];

        for ($j = 0; $j < $batchSize; $j++) {
            // Выбираем случайного пользователя
            $user = $users[array_rand($users)];
            $cookie = $userCookies[$user['id']];

            // Формируем URL
            if (is_callable($config['url'])) {
                $url = $config['url']($user, $users);
            } else {
                $url = $config['url'];
            }
            if (!$url) continue;

            // Формируем POST данные
            $post = null;
            if ($config['method'] == 'POST' && isset($config['post'])) {
                if (is_callable($config['post'])) {
                    $post = $config['post']($user, $users);
                    if (!$post) continue;
                } else {
                    $post = $config['post'];
                }
            }

            $batch[] = [
                'url' => $url,
                'cookie' => $cookie,
                'post' => ($config['method'] == 'POST' ? $post : null)
            ];
        }

        if (empty($batch)) continue;

        $results = runParallel($batch);
        foreach ($results as $r) {
            // Считаем успехом если код 200, 201, 204 или 302 (редирект после отправки)
            if (($r['http_code'] >= 200 && $r['http_code'] < 300) || $r['http_code'] == 302) {
                $success++;
                $times[] = $r['total_time'];
            } else {
                $failed++;
                $errors[] = $r['url'] . ' (код ' . $r['http_code'] . ') ' . $r['error'];
            }
        }
    }

    // Статистика
    $count = count($times);
    $avg = $count > 0 ? array_sum($times) / $count : 0;
    $max = $count > 0 ? max($times) : 0;
    $min = $count > 0 ? min($times) : 0;
    $total = $success + $failed;

    echo "Всего запросов: $total\n";
    echo "Успешно: $success\n";
    echo "Ошибок: $failed\n";
    echo "Среднее время: " . round($avg, 4) . " сек.\n";
    echo "Макс время: " . round($max, 4) . " сек.\n";
    echo "Мин время: " . round($min, 4) . " сек.\n";
    if (!empty($errors)) {
        echo "Примеры ошибок (первые 3):\n";
        for ($k=0; $k<min(3, count($errors)); $k++) {
            echo $errors[$k] . "\n";
        }
    }

    $allStats[$type] = [
        'total' => $total,
        'success' => $success,
        'failed' => $failed,
        'avg' => $avg,
        'max' => $max,
        'min' => $min
    ];
}

// ---- 6. Итоговый отчёт ----
echo "\n\n---\n";
echo str_pad("Тип", 25) . str_pad("Успех", 12) . str_pad("Ошибки", 12) . str_pad("Среднее(сек)", 15) . str_pad("Макс(сек)", 12) . "Мин(сек)\n";
foreach ($allStats as $type => $stat) {
    echo str_pad($type, 25) 
         . str_pad($stat['success'], 12) 
         . str_pad($stat['failed'], 12) 
         . str_pad(round($stat['avg'], 4), 15) 
         . str_pad(round($stat['max'], 4), 12) 
         . round($stat['min'], 4) . "\n";
}