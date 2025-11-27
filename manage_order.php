<?php
session_start();
require_once 'config/database.php';

// Проверяем авторизацию
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Необходима авторизация']);
    exit;
}

$userId = $_SESSION['user_id'];
$action = $_POST['action'] ?? '';
$orderId = $_POST['order_id'] ?? 0;

// Проверяем, принадлежит ли заказ пользователю
$checkSql = "SELECT id FROM orders WHERE id = ? AND user_id = ?";
$checkStmt = $conn->prepare($checkSql);
$checkStmt->bind_param("ii", $orderId, $userId);
$checkStmt->execute();
$result = $checkStmt->get_result();

if ($result->num_rows === 0) {
    echo json_encode(['success' => false, 'message' => 'Заказ не найден']);
    exit;
}

switch ($action) {
    case 'cancel':
        // Проверяем статус заказа
        $statusSql = "SELECT status FROM orders WHERE id = ?";
        $statusStmt = $conn->prepare($statusSql);
        $statusStmt->bind_param("i", $orderId);
        $statusStmt->execute();
        $statusResult = $statusStmt->get_result();
        $orderStatus = $statusResult->fetch_assoc()['status'];

        if ($orderStatus !== 'pending') {
            echo json_encode(['success' => false, 'message' => 'Невозможно отменить заказ в текущем статусе']);
            exit;
        }

        // Отменяем заказ
        $cancelSql = "UPDATE orders SET status = 'cancelled', updated_at = NOW() WHERE id = ?";
        $cancelStmt = $conn->prepare($cancelSql);
        $cancelStmt->bind_param("i", $orderId);

        if ($cancelStmt->execute()) {
            // Добавляем запись в историю статусов
            $historySql = "INSERT INTO order_status_history (order_id, status, created_at) VALUES (?, 'cancelled', NOW())";
            $historyStmt = $conn->prepare($historySql);
            $historyStmt->bind_param("i", $orderId);
            $historyStmt->execute();

            echo json_encode(['success' => true, 'message' => 'Заказ успешно отменен']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Ошибка при отмене заказа']);
        }
        break;

    case 'refund':
        $reason = $_POST['reason'] ?? '';
        
        // Проверяем статус заказа
        $statusSql = "SELECT status FROM orders WHERE id = ?";
        $statusStmt = $conn->prepare($statusSql);
        $statusStmt->bind_param("i", $orderId);
        $statusStmt->execute();
        $statusResult = $statusStmt->get_result();
        $orderStatus = $statusResult->fetch_assoc()['status'];

        if ($orderStatus !== 'delivered') {
            echo json_encode(['success' => false, 'message' => 'Невозможно запросить возврат для заказа в текущем статусе']);
            exit;
        }

        // Создаем запрос на возврат
        $refundSql = "UPDATE orders SET 
            refund_status = 'pending',
            refund_reason = ?,
            updated_at = NOW()
            WHERE id = ?";
        $refundStmt = $conn->prepare($refundSql);
        $refundStmt->bind_param("si", $reason, $orderId);

        if ($refundStmt->execute()) {
            echo json_encode(['success' => true, 'message' => 'Запрос на возврат успешно создан']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Ошибка при создании запроса на возврат']);
        }
        break;

    default:
        echo json_encode(['success' => false, 'message' => 'Неизвестное действие']);
        break;
}

$conn->close();
?> 