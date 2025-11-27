<?php
require_once 'includes/db.php';

// Проверяем подключение к базе данных
if ($conn->connect_error) {
    die("Ошибка подключения к базе данных: " . $conn->connect_error);
}

echo "Подключение к базе данных успешно\n";

// Проверяем наличие таблиц
$tables = ['accounts', 'users'];
foreach ($tables as $table) {
    $result = $conn->query("SHOW TABLES LIKE '$table'");
    if ($result->num_rows == 0) {
        echo "Таблица $table не существует\n";
    } else {
        echo "Таблица $table существует\n";
    }
}

// Проверяем наличие пользователя менеджера
$email = 'manager@manager.ru';
$query = "SELECT a.id, a.email, a.role_id, u.first_name, u.last_name 
          FROM accounts a 
          JOIN users u ON a.id = u.account_id 
          WHERE a.email = ?";
$stmt = $conn->prepare($query);
$stmt->bind_param("s", $email);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows > 0) {
    $user = $result->fetch_assoc();
    echo "\nИнформация о менеджере:\n";
    echo "ID: " . $user['id'] . "\n";
    echo "Email: " . $user['email'] . "\n";
    echo "Role ID: " . $user['role_id'] . "\n";
    echo "Имя: " . $user['first_name'] . "\n";
    echo "Фамилия: " . $user['last_name'] . "\n";
} else {
    echo "\nПользователь менеджер не найден\n";
}

$conn->close();
?> 