<?php
require_once 'includes/db.php';
session_start();

// Проверка авторизации
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Необходима авторизация']);
    exit();
}

$userId = $_SESSION['user_id'];

// Удаляем все товары из избранного для данного пользователя
$sql = "DELETE FROM wishlist WHERE user_id = ?";

if ($stmt = $conn->prepare($sql)) {
    $stmt->bind_param("i", $userId);
    
    if ($stmt->execute()) {
        echo json_encode(['success' => true]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Ошибка при очистке избранного']);
    }
    
    $stmt->close();
} else {
    echo json_encode(['success' => false, 'message' => 'Ошибка подготовки запроса']);
}

$conn->close();
?> 