<?php
require_once 'includes/db.php';

// Проверяем наличие аккаунта менеджера
$stmt = $conn->prepare("
    SELECT a.id as account_id, a.email, a.role_id, u.id as user_id, u.first_name, u.last_name 
    FROM accounts a 
    LEFT JOIN users u ON a.id = u.account_id 
    WHERE a.email = 'manager@manager.ru' AND a.role_id = 3
");
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    echo "Аккаунт менеджера не найден в таблице accounts\n";
} else {
    $manager = $result->fetch_assoc();
    echo "Найден аккаунт менеджера:\n";
    echo "Account ID: " . $manager['account_id'] . "\n";
    echo "Email: " . $manager['email'] . "\n";
    echo "Role ID: " . $manager['role_id'] . "\n";
    echo "User ID: " . $manager['user_id'] . "\n";
    echo "First Name: " . $manager['first_name'] . "\n";
    echo "Last Name: " . $manager['last_name'] . "\n";
    
    if ($manager['user_id'] === null) {
        echo "\nВНИМАНИЕ: Запись в таблице users отсутствует!\n";
        
        // Создаем запись пользователя, если она отсутствует
        $stmt = $conn->prepare("
            INSERT INTO users (account_id, first_name, last_name) 
            VALUES (?, 'Manager', 'User')
        ");
        $stmt->bind_param("i", $manager['account_id']);
        if ($stmt->execute()) {
            echo "\nЗапись пользователя успешно создана!\n";
            echo "Новый User ID: " . $conn->insert_id . "\n";
        } else {
            echo "\nОшибка при создании записи пользователя: " . $conn->error . "\n";
        }
    }
}

$stmt->close();
$conn->close();
?> 