<?php
session_start();
require_once 'includes/db.php';

// Проверяем авторизацию
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Требуется авторизация']);
    exit;
}

$userId = $_SESSION['user_id'];

try {
    $sql = "SELECT * FROM payment_methods WHERE user_id = ? ORDER BY is_default DESC, id DESC";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("s", $userId);
    $stmt->execute();
    $result = $stmt->get_result();
    
    $methods = [];
    while ($row = $result->fetch_assoc()) {
        // Маскируем номер карты, оставляя только последние 4 цифры
        if ($row['type'] === 'card') {
            $row['card_number'] = '**** ' . substr($row['card_number'], -4);
            // Не отправляем CVV в ответе
            unset($row['cvv']);
        }
        $methods[] = $row;
    }
    
    echo json_encode(['success' => true, 'methods' => $methods]);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Ошибка при получении данных: ' . $e->getMessage()]);
} 