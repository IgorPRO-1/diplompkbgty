<?php
session_start();
require_once 'includes/db.php';

echo "<pre>";
echo "Сессия:\n";
print_r($_SESSION);

if (isset($_SESSION['user_id'])) {
    $userId = (int)$_SESSION['user_id'];
    echo "\nПроверка пользователя в БД:\n";
    
    $stmt = $conn->prepare("SELECT * FROM users WHERE account_id = ?");
    if ($stmt) {
        $stmt->bind_param("i", $userId);
        $stmt->execute();
        $result = $stmt->get_result();
        $user = $result->fetch_assoc();
        
        if ($user) {
            echo "Пользователь найден:\n";
            print_r($user);
        } else {
            echo "Пользователь с account_id = {$userId} не найден в базе данных";
        }
        
        $stmt->close();
    } else {
        echo "Ошибка подготовки запроса: " . $conn->error;
    }
} else {
    echo "user_id не установлен в сессии";
}

echo "\n\nСтруктура таблицы users:\n";
$result = $conn->query("DESCRIBE users");
if ($result) {
    while ($row = $result->fetch_assoc()) {
        print_r($row);
    }
}

$conn->close();
?> 