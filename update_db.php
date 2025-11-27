<?php
require_once 'includes/db.php';

$sql = "ALTER TABLE users 
ADD COLUMN avatar_path VARCHAR(255) DEFAULT NULL,
ADD COLUMN username VARCHAR(50) DEFAULT NULL,
ADD COLUMN bio TEXT DEFAULT NULL,
ADD COLUMN personal_data_consent TINYINT(1) DEFAULT 0;";

if ($conn->query($sql) === TRUE) {
    echo "Структура таблицы users успешно обновлена";
} else {
    echo "Ошибка при обновлении структуры таблицы: " . $conn->error;
}

$conn->close();
?> 