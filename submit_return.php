<?php
session_start();
require_once 'includes/db.php';

// Включаем отображение ошибок для отладки
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Проверка авторизации
if (!isset($_SESSION['user_id'])) {
    die(json_encode(['success' => false, 'message' => 'Не авторизован']));
}

// Проверка наличия данных
if (!isset($_POST['order_id']) || !isset($_POST['return_reason'])) {
    die(json_encode(['success' => false, 'message' => 'Отсутствуют необходимые данные']));
}

$orderId = (int)$_POST['order_id'];
$userId = $_SESSION['user_id'];
$reason = $_POST['return_reason'];
$comment = $_POST['return_comment'] ?? '';

try {
    // Проверяем, принадлежит ли заказ пользователю
    $checkSql = "SELECT id, status FROM orders WHERE id = ? AND user_id = ?";
    $checkStmt = $conn->prepare($checkSql);
    if (!$checkStmt) {
        throw new Exception("Ошибка подготовки запроса: " . $conn->error);
    }
    
    $checkStmt->bind_param("ii", $orderId, $userId);
    $checkStmt->execute();
    $result = $checkStmt->get_result();

    if ($result->num_rows === 0) {
        die(json_encode(['success' => false, 'message' => 'Заказ не найден или не принадлежит вам']));
    }

    $order = $result->fetch_assoc();
    
    // Проверяем статус заказа
    if ($order['status'] !== 'delivered') {
        die(json_encode(['success' => false, 'message' => 'Возврат возможен только для доставленных заказов']));
    }

    // Обработка загруженных фотографий
    $photos = [];
    if (isset($_FILES['return_photos'])) {
        $uploadDir = 'uploads/returns/';
        if (!file_exists($uploadDir)) {
            if (!mkdir($uploadDir, 0777, true)) {
                throw new Exception("Не удалось создать директорию для загрузки фотографий");
            }
        }

        foreach ($_FILES['return_photos']['tmp_name'] as $key => $tmp_name) {
            if ($_FILES['return_photos']['error'][$key] !== UPLOAD_ERR_OK) {
                continue;
            }

            $fileName = $_FILES['return_photos']['name'][$key];
            $fileSize = $_FILES['return_photos']['size'][$key];
            $fileType = $_FILES['return_photos']['type'][$key];

            // Проверка типа файла
            if (!in_array($fileType, ['image/jpeg', 'image/png', 'image/gif'])) {
                continue;
            }

            // Проверка размера файла (не более 5MB)
            if ($fileSize > 5 * 1024 * 1024) {
                continue;
            }

            // Генерация уникального имени файла
            $newFileName = uniqid() . '_' . $fileName;
            $targetPath = $uploadDir . $newFileName;

            if (move_uploaded_file($tmp_name, $targetPath)) {
                $photos[] = $targetPath;
            }
        }
    }

    // Начинаем транзакцию
    $conn->begin_transaction();

    try {
        // Сохраняем запрос на возврат
        $sql = "INSERT INTO returns (order_id, user_id, reason, comment, photos, status, created_at) 
                VALUES (?, ?, ?, ?, ?, 'return_requested', NOW())";

        $stmt = $conn->prepare($sql);
        if (!$stmt) {
            throw new Exception("Ошибка подготовки запроса: " . $conn->error);
        }

        $photosJson = json_encode($photos);
        $stmt->bind_param("iisss", $orderId, $userId, $reason, $comment, $photosJson);

        if (!$stmt->execute()) {
            throw new Exception("Ошибка выполнения запроса: " . $stmt->error);
        }

        // Обновляем статус заказа
        $updateOrderSql = "UPDATE orders SET status = 'return_requested', updated_at = NOW() WHERE id = ?";
        $updateStmt = $conn->prepare($updateOrderSql);
        if (!$updateStmt) {
            throw new Exception("Ошибка подготовки запроса: " . $conn->error);
        }

        $updateStmt->bind_param("i", $orderId);
        if (!$updateStmt->execute()) {
            throw new Exception("Ошибка обновления статуса заказа: " . $updateStmt->error);
        }

        // Добавляем запись в историю статусов
        $historySql = "INSERT INTO order_status_history (order_id, status, created_at) VALUES (?, 'return_requested', NOW())";
        $historyStmt = $conn->prepare($historySql);
        if (!$historyStmt) {
            throw new Exception("Ошибка подготовки запроса: " . $conn->error);
        }

        $historyStmt->bind_param("i", $orderId);
        if (!$historyStmt->execute()) {
            throw new Exception("Ошибка добавления записи в историю: " . $historyStmt->error);
        }

        // Подтверждаем транзакцию
        $conn->commit();

        echo json_encode(['success' => true, 'message' => 'Запрос на возврат успешно создан']);

    } catch (Exception $e) {
        // Откатываем транзакцию в случае ошибки
        if ($conn->inTransaction()) {
            $conn->rollback();
        }
        
        error_log("Ошибка при создании запроса на возврат: " . $e->getMessage());
        echo json_encode(['success' => false, 'message' => 'Ошибка при создании запроса на возврат: ' . $e->getMessage()]);
    }

} catch (Exception $e) {
    // Откатываем транзакцию в случае ошибки
    if ($conn->inTransaction()) {
        $conn->rollback();
    }
    
    error_log("Ошибка при создании запроса на возврат: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Ошибка при создании запроса на возврат: ' . $e->getMessage()]);
}

if (isset($stmt)) $stmt->close();
if (isset($checkStmt)) $checkStmt->close();
if (isset($updateStmt)) $updateStmt->close();
if (isset($historyStmt)) $historyStmt->close();
$conn->close();
?> 