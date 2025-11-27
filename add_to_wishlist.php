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

// Проверяем, не добавлен ли уже товар в избранное
$checkSql = "SELECT id FROM wishlist WHERE user_id = ? AND product_id = ?";
if ($checkStmt = $conn->prepare($checkSql)) {
    $checkStmt->bind_param("ii", $userId, $productId);
    $checkStmt->execute();
    $result = $checkStmt->get_result();
    
    if ($result->num_rows > 0) {
        echo json_encode(['success' => false, 'message' => 'Товар уже в избранном']);
        $checkStmt->close();
        exit();
    }
    $checkStmt->close();
}

// Добавляем товар в избранное
$sql = "INSERT INTO wishlist (user_id, product_id) VALUES (?, ?)";

if ($stmt = $conn->prepare($sql)) {
    $stmt->bind_param("ii", $userId, $productId);
    
    if ($stmt->execute()) {
        echo json_encode(['success' => true]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Ошибка при добавлении в избранное']);
    }
    
    $stmt->close();
} else {
    echo json_encode(['success' => false, 'message' => 'Ошибка подготовки запроса']);
}

$conn->close();
?> 