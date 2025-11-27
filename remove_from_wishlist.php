<?php
require_once 'includes/db.php';
session_start();

// Проверка авторизации
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Необходима авторизация']);
    exit();
}

// Получаем данные из запроса
$data = json_decode(file_get_contents('php://input'), true);
$productId = $data['product_id'] ?? null;
$userId = $_SESSION['user_id'];

if (!$productId) {
    echo json_encode(['success' => false, 'message' => 'ID товара не указан']);
    exit();
}

// Удаляем товар из избранного
$sql = "DELETE FROM wishlist WHERE user_id = ? AND product_id = ?";

if ($stmt = $conn->prepare($sql)) {
    $stmt->bind_param("ii", $userId, $productId);
    
    if ($stmt->execute()) {
        echo json_encode(['success' => true]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Ошибка при удалении из избранного']);
    }
    
    $stmt->close();
} else {
    echo json_encode(['success' => false, 'message' => 'Ошибка подготовки запроса']);
}

$conn->close();
?> 