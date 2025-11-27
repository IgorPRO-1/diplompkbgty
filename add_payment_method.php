<?php
session_start();
header('Content-Type: application/json');
require_once __DIR__ . '/includes/db.php';

try {
    $userId = $_SESSION['user_id'] ?? null;
    if (!$userId) {
        echo json_encode(['success' => false, 'message' => 'Пользователь не авторизован']);
        exit;
    }

    $data = json_decode(file_get_contents('php://input'), true);
    if (!$data) {
        echo json_encode(['success' => false, 'message' => 'Некорректные данные']);
        exit;
    }

    $type = $data['type'] ?? 'card';
    $isDefault = !empty($data['is_default']) ? 1 : 0;

    if ($type === 'card') {
        if (
            empty($data['card_number']) ||
            empty($data['expiry']) ||
            empty($data['cardholder_name'])
        ) {
            echo json_encode(['success' => false, 'message' => 'Заполните все поля']);
            exit;
        }

        $stmt = $pdo->prepare('INSERT INTO payment_methods (user_id, type, card_number, expiry, cardholder_name, is_default) VALUES (?, "card", ?, ?, ?, ?)');
        if ($stmt->execute([$userId, $data['card_number'], $data['expiry'], $data['cardholder_name'], $isDefault])) {
            if ($isDefault) {
                $pdo->prepare('UPDATE payment_methods SET is_default = 0 WHERE user_id = ? AND id != ?')
                    ->execute([$userId, $pdo->lastInsertId()]);
            }
            echo json_encode(['success' => true]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Ошибка при сохранении карты']);
        }
        exit;
    } elseif ($type === 'qr') {
        $qrComment = $data['qr_comment'] ?? '';
        $stmt = $pdo->prepare('INSERT INTO payment_methods (user_id, type, qr_comment, is_default) VALUES (?, "qr", ?, ?)');
        if ($stmt->execute([$userId, $qrComment, $isDefault])) {
            if ($isDefault) {
                $pdo->prepare('UPDATE payment_methods SET is_default = 0 WHERE user_id = ? AND id != ?')
                    ->execute([$userId, $pdo->lastInsertId()]);
            }
            echo json_encode(['success' => true]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Ошибка при сохранении QR-кода']);
        }
        exit;
    } else {
        echo json_encode(['success' => false, 'message' => 'Неизвестный тип оплаты']);
        exit;
    }
} catch (Throwable $e) {
    echo json_encode(['success' => false, 'message' => 'Внутренняя ошибка: ' . $e->getMessage()]);
    exit;
} 