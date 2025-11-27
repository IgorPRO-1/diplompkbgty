<?php
require_once 'includes/db.php';
require_once 'includes/user_activity.php';

// Проверяем авторизацию
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

// Логируем просмотр профиля
logUserActivity($_SESSION['user_id'], 'view_profile');

// Получаем данные пользователя
$stmt = $conn->prepare("SELECT * FROM users WHERE id = ?");
$stmt->bind_param("i", $_SESSION['user_id']);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();

// ... existing code ... 