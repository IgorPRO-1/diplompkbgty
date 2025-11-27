<?php
require_once 'includes/db.php';
session_start();

if (!isset($_GET['user_id'])) {
    die('Не указан ID пользователя');
}

$userId = $_GET['user_id'];

// Проверяем, есть ли подтверждение входа
$sql = "SELECT last_login FROM telegram_auth WHERE user_id = ? AND is_enabled = TRUE";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $userId);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows > 0) {
    $row = $result->fetch_assoc();
    $lastLogin = strtotime($row['last_login']);
    $currentTime = time();
    
    // Проверяем, не прошло ли более 5 минут с момента подтверждения
    if ($currentTime - $lastLogin <= 300) {
        // Устанавливаем флаг подтверждения в сессии
        $_SESSION['2fa_verified'] = true;
        $_SESSION['2fa_verified_time'] = $currentTime;
        
        // Очищаем время последнего входа
        $updateSql = "UPDATE telegram_auth SET last_login = NULL WHERE user_id = ?";
        $updateStmt = $conn->prepare($updateSql);
        $updateStmt->bind_param("i", $userId);
        $updateStmt->execute();
        
        echo 'success';
    } else {
        echo 'expired';
    }
} else {
    echo 'error';
} 