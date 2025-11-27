<?php
require_once 'includes/db.php';

// Получаем всех пользователей
$query = "SELECT id, password FROM accounts";
$result = $conn->query($query);

if ($result) {
    while ($row = $result->fetch_assoc()) {
        // Проверяем, является ли текущий хеш MD5
        if (strlen($row['password']) === 32 && ctype_xdigit($row['password'])) {
            // Это MD5 хеш, обновляем его
            $new_hash = password_hash($row['password'], PASSWORD_DEFAULT);
            $update_query = "UPDATE accounts SET password = ? WHERE id = ?";
            $stmt = $conn->prepare($update_query);
            $stmt->bind_param("si", $new_hash, $row['id']);
            $stmt->execute();
            echo "Обновлен пароль для пользователя ID: " . $row['id'] . "<br>";
        }
    }
    echo "Обновление паролей завершено.";
} else {
    echo "Ошибка при получении пользователей: " . $conn->error;
}

// Пароль администратора
$admin_password = 'AdmiN050505!';
$admin_email = 'admin@admin.ru';

// Хешируем пароль
$hashed_password = password_hash($admin_password, PASSWORD_DEFAULT);

// Обновляем пароль администратора
$query = "UPDATE accounts SET password = ? WHERE email = ?";
$stmt = $conn->prepare($query);
$stmt->bind_param("ss", $hashed_password, $admin_email);

if ($stmt->execute()) {
    echo "<br>Пароль администратора успешно обновлен!";
} else {
    echo "<br>Ошибка при обновлении пароля: " . $conn->error;
}

$stmt->close();
$conn->close();
?> 