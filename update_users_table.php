<?php
require_once 'includes/db.php';

// Добавляем новые колонки в таблицу users
$alterQueries = [
    "ALTER TABLE users ADD COLUMN IF NOT EXISTS username VARCHAR(50)",
    "ALTER TABLE users ADD COLUMN IF NOT EXISTS bio TEXT",
    "ALTER TABLE users ADD COLUMN IF NOT EXISTS avatar_path VARCHAR(255) DEFAULT 'assets/images/profile/default-avatar.svg'"
];

foreach ($alterQueries as $query) {
    if (!$conn->query($query)) {
        die("Ошибка при выполнении запроса: " . $conn->error);
    }
}

echo "Структура таблицы users успешно обновлена";
?> 