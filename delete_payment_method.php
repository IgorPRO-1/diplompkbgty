<?php
session_start();
require_once 'includes/db.php';

// Проверяем авторизацию
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Требуется авторизация']);
    exit;
}

// Получаем данные из POST-запроса
$data = json_decode(file_get_contents('php://input'), true);

if (!isset($data['method_id'])) {
    echo json_encode(['success' => false, 'message' => 'Не указан ID способа оплаты']);
    exit;
}

$userId = $_SESSION['user_id'];
$methodId = $data['method_id'];

try {
    // Проверяем, принадлежит ли способ оплаты пользователю
    $checkSql = "SELECT id FROM payment_methods WHERE id = ? AND user_id = ?";
    $checkStmt = $conn->prepare($checkSql);
    $checkStmt->bind_param("is", $methodId, $userId);
    $checkStmt->execute();
    $result = $checkStmt->get_result();
    
    if ($result->num_rows === 0) {
        echo json_encode(['success' => false, 'message' => 'Способ оплаты не найден']);
        exit;
    }
    
    // Удаляем способ оплаты
    $deleteSql = "DELETE FROM payment_methods WHERE id = ? AND user_id = ?";
    $deleteStmt = $conn->prepare($deleteSql);
    $deleteStmt->bind_param("is", $methodId, $userId);
    
    if ($deleteStmt->execute()) {
        echo json_encode(['success' => true]);
    } else {
        throw new Exception($deleteStmt->error);
    }
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Ошибка при удалении: ' . $e->getMessage()]);
} 