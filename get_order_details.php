<?php
// Устанавливаем заголовок ответа как JSON
header('Content-Type: application/json');

require_once 'includes/db.php';
session_start();

// Настройка логирования ошибок (лучше логировать в файл, а не выводить)
error_reporting(E_ALL);
ini_set('display_errors', 0); // Отключаем вывод ошибок в браузер
ini_set('log_errors', 1); // Включаем логирование ошибок (если настроен php.ini)
// ini_set('error_log', '/path/to/your/php-error.log'); // Укажите путь к лог-файлу

// Проверка авторизации
if (!isset($_SESSION['user_id'])) {
    die(json_encode(['success' => false, 'message' => 'Не авторизован']));
}

// Проверка наличия ID заказа
if (!isset($_GET['id'])) {
    die(json_encode(['success' => false, 'message' => 'ID заказа не указан']));
}

$orderId = (int)$_GET['id'];
$userId = $_SESSION['user_id'];

// Получаем основные детали заказа
$sql = "
    SELECT 
        o.id,
        o.date,
        o.status,
        o.total_amount,
        o.items_count,
        o.email,
        o.phone,
        o.address,
        o.shipping_address,
        o.billing_address,
        o.payment_method,
        o.shipping_method,
        o.tracking_number,
        o.estimated_delivery,
        o.actual_delivery,
        o.status_changed_at,
        o.created_at,
        o.updated_at
    FROM orders o
    WHERE o.id = ? AND o.user_id = ?
";

try {
    // Проверка соединения с БД
    if ($conn->connect_error) {
        throw new Exception('Ошибка подключения к БД: ' . $conn->connect_error);
    }

    if ($stmt = $conn->prepare($sql)) {
        $stmt->bind_param("ii", $orderId, $userId);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows > 0) {
            $order = $result->fetch_assoc();
            
            // Получаем товары заказа
            $itemsSql = "
                SELECT 
                    oi.product_id,
                    oi.quantity,
                    oi.price,
                    oi.subtotal,
                    p.name as product_name
                FROM order_items oi
                JOIN products p ON oi.product_id = p.id
                WHERE oi.order_id = ?
            ";
            
            if ($itemsStmt = $conn->prepare($itemsSql)) {
                $itemsStmt->bind_param("i", $orderId);
                $itemsStmt->execute();
                $itemsResult = $itemsStmt->get_result();
                
                $order['products'] = [];
                while ($item = $itemsResult->fetch_assoc()) {
                    $order['products'][] = [
                        'id' => $item['product_id'],
                        'name' => $item['product_name'],
                        'quantity' => $item['quantity'],
                        'price' => $item['price']
                    ];
                }
                
                $itemsStmt->close();
            }

            // Получаем информацию о возврате, если есть
            $refundSql = "
                SELECT 
                    status as refund_status,
                    reason as refund_reason,
                    comment as refund_comment,
                    photos as refund_photos,
                    created_at as refund_created_at
                FROM returns 
                WHERE order_id = ?
            ";
            
            if ($refundStmt = $conn->prepare($refundSql)) {
                $refundStmt->bind_param("i", $orderId);
                $refundStmt->execute();
                $refundResult = $refundStmt->get_result();
                
                if ($refundResult->num_rows > 0) {
                    $refund = $refundResult->fetch_assoc();
                    $refund['photos'] = json_decode($refund['refund_photos'], true);
                    $order['refund'] = $refund;
                }
                
                $refundStmt->close();
            }

            echo json_encode(['success' => true, 'order' => $order]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Заказ не найден']);
        }
        $stmt->close();
    } else {
        echo json_encode([
            'success' => false, 
            'message' => 'Ошибка подготовки запроса: ' . $conn->error
        ]);
    }
} catch (Exception $e) {
    echo json_encode([
        'success' => false, 
        'message' => 'Ошибка выполнения запроса: ' . $e->getMessage()
    ], JSON_UNESCAPED_UNICODE);
}

$conn->close();
?> 