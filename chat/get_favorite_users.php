<?php
session_start();
$conn = new mysqli('localhost', 'root', '', 'messenger_db');
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

if (!isset($_SESSION['user'])) {
    echo json_encode(['favorite_users' => '']);
    exit();
}

$current_user = $_SESSION['user'];

$stmt = $conn->prepare("SELECT favorite_users FROM users WHERE name = ?");
$stmt->bind_param("s", $current_user);
$stmt->execute();
$result = $stmt->get_result();
$row = $result->fetch_assoc();
$favorite_users = $row ? $row['favorite_users'] : '';
echo json_encode(['favorite_users' => $favorite_users]);
$stmt->close();
$conn->close();
?>