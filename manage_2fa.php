<?php
require_once 'includes/db.php';
session_start();

// Проверка авторизации
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Не авторизован']);
    exit();
}

$userId = $_SESSION['user_id'];
$action = $_POST['action'] ?? '';

// Логирование
file_put_contents('2fa_log.txt', date('Y-m-d H:i:s') . " - Действие: {$action}, User ID: {$userId}\n", FILE_APPEND);

switch ($action) {
    case 'enable':
        // Генерируем уникальный токен
        $token = bin2hex(random_bytes(32));
        
        // Логируем токен
        file_put_contents('2fa_log.txt', date('Y-m-d H:i:s') . " - Сгенерирован токен: {$token}\n", FILE_APPEND);
        
        // Проверяем, существует ли уже запись для пользователя
        $checkSql = "SELECT id FROM telegram_auth WHERE user_id = ?";
        $checkStmt = $conn->prepare($checkSql);
        $checkStmt->bind_param("i", $userId);
        $checkStmt->execute();
        $result = $checkStmt->get_result();
        
        if ($result->num_rows > 0) {
            // Обновляем существующую запись
            $sql = "UPDATE telegram_auth SET token = ?, is_enabled = TRUE WHERE user_id = ?";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("si", $token, $userId);
        } else {
            // Создаем новую запись
            $sql = "INSERT INTO telegram_auth (user_id, token, is_enabled) VALUES (?, ?, TRUE)";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("is", $userId, $token);
        }
        
        if ($stmt->execute()) {
            file_put_contents('2fa_log.txt', date('Y-m-d H:i:s') . " - 2FA успешно включена\n", FILE_APPEND);
            echo json_encode(['success' => true, 'token' => $token]);
        } else {
            file_put_contents('2fa_log.txt', date('Y-m-d H:i:s') . " - Ошибка при включении 2FA: " . $stmt->error . "\n", FILE_APPEND);
            echo json_encode(['success' => false, 'message' => 'Ошибка при включении 2FA']);
        }
        break;
        
    case 'disable':
        $sql = "UPDATE telegram_auth SET is_enabled = FALSE, telegram_id = NULL, token = NULL WHERE user_id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("i", $userId);
        
        if ($stmt->execute()) {
            file_put_contents('2fa_log.txt', date('Y-m-d H:i:s') . " - 2FA успешно отключена\n", FILE_APPEND);
            echo json_encode(['success' => true]);
        } else {
            file_put_contents('2fa_log.txt', date('Y-m-d H:i:s') . " - Ошибка при отключении 2FA: " . $stmt->error . "\n", FILE_APPEND);
            echo json_encode(['success' => false, 'message' => 'Ошибка при отключении 2FA']);
        }
        break;
        
    case 'status':
        $sql = "SELECT is_enabled FROM telegram_auth WHERE user_id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("i", $userId);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows > 0) {
            $row = $result->fetch_assoc();
            echo json_encode(['success' => true, 'enabled' => (bool)$row['is_enabled']]);
        } else {
            echo json_encode(['success' => true, 'enabled' => false]);
        }
        break;
        
    default:
        echo json_encode(['success' => false, 'message' => 'Неизвестное действие']);
} 