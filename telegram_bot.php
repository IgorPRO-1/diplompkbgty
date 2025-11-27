<?php
require_once 'includes/db.php';

// Конфигурация бота
$botToken = '7589792179:AAEsV-dojnTkSuqFbx9DV1RWZOynJN4zhUk';
$botUsername = 'KrasivieDveri2fa_Bryansk_Bot';

// Получаем данные от Telegram
$update = json_decode(file_get_contents('php://input'), true);

// Логирование для отладки
file_put_contents('telegram_log.txt', date('Y-m-d H:i:s') . " - Получены данные: " . print_r($update, true) . "\n", FILE_APPEND);

// Функция отправки сообщения в Telegram
function sendTelegramMessage($chatId, $text, $keyboard = null) {
    global $botToken;
    
    $data = [
        'chat_id' => $chatId,
        'text' => $text,
        'parse_mode' => 'HTML'
    ];
    
    if ($keyboard !== null) {
        $data['reply_markup'] = json_encode([
            'inline_keyboard' => $keyboard
        ]);
    }
    
    $url = "https://api.telegram.org/bot{$botToken}/sendMessage";
    $options = [
        'http' => [
            'method' => 'POST',
            'header' => "Content-Type: application/x-www-form-urlencoded\r\n",
            'content' => http_build_query($data)
        ]
    ];
    
    $context = stream_context_create($options);
    $response = file_get_contents($url, false, $context);
    
    // Логирование ответа
    file_put_contents('telegram_log.txt', date('Y-m-d H:i:s') . " - Ответ от Telegram: " . $response . "\n", FILE_APPEND);
    
    return $response;
}

// Обработка команды /start
if (isset($update['message']['text']) && strpos($update['message']['text'], '/start') === 0) {
    $chatId = $update['message']['chat']['id'];
    $username = $update['message']['from']['username'] ?? null;
    
    // Логируем данные пользователя
    file_put_contents('telegram_log.txt', date('Y-m-d H:i:s') . " - Chat ID: {$chatId}, Username: {$username}\n", FILE_APPEND);
    
    // Проверяем, есть ли токен в команде
    $text = $update['message']['text'];
    $token = substr($text, strpos($text, ' ') + 1);
    
    // Логируем токен
    file_put_contents('telegram_log.txt', date('Y-m-d H:i:s') . " - Токен: {$token}\n", FILE_APPEND);
    
    if (!empty($token)) {
        // Ищем пользователя по токену
        $sql = "SELECT user_id FROM telegram_auth WHERE token = ? AND is_enabled = FALSE";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("s", $token);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows > 0) {
            $row = $result->fetch_assoc();
            $userId = $row['user_id'];
            
            // Обновляем информацию о Telegram аккаунте
            $updateSql = "UPDATE telegram_auth SET telegram_id = ?, is_enabled = TRUE WHERE user_id = ?";
            $updateStmt = $conn->prepare($updateSql);
            $updateStmt->bind_param("si", $username, $userId);
            
            if ($updateStmt->execute()) {
                sendTelegramMessage($chatId, "✅ Двухфакторная аутентификация успешно настроена!\n\nТеперь при входе на сайт вам нужно будет подтверждать его через Telegram.");
            } else {
                sendTelegramMessage($chatId, "❌ Произошла ошибка при настройке 2FA. Пожалуйста, попробуйте позже.");
            }
        } else {
            sendTelegramMessage($chatId, "❌ Неверный или устаревший токен. Пожалуйста, попробуйте настроить 2FA заново.");
        }
    } else {
        sendTelegramMessage($chatId, "👋 Привет! Для настройки двухфакторной аутентификации, пожалуйста, перейдите на сайт и следуйте инструкциям.");
    }
}

// Обработка callback-запросов (нажатия на кнопки)
if (isset($update['callback_query'])) {
    $callback = $update['callback_query'];
    $chatId = $callback['message']['chat']['id'];
    $messageId = $callback['message']['message_id'];
    $data = $callback['data'];
    
    // Разбираем данные callback
    $parts = explode(':', $data);
    $action = $parts[0];
    $userId = $parts[1] ?? null;
    
    switch ($action) {
        case 'approve':
            // Подтверждение входа
            $sql = "UPDATE telegram_auth SET last_login = NOW() WHERE user_id = ? AND telegram_id = ?";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("is", $userId, $username);
            
            if ($stmt->execute()) {
                sendTelegramMessage($chatId, "✅ Вход подтвержден!");
                // Отправляем ответ на сайт
                $responseUrl = "https://your-domain.com/verify_2fa.php?user_id=" . $userId;
                file_get_contents($responseUrl);
            } else {
                sendTelegramMessage($chatId, "❌ Ошибка при подтверждении входа.");
            }
            break;
            
        case 'reject':
            // Отклонение входа
            sendTelegramMessage($chatId, "❌ Вход отклонен.");
            break;
            
        case 'disable':
            // Отключение 2FA
            $sql = "UPDATE telegram_auth SET is_enabled = FALSE, telegram_id = NULL, token = NULL WHERE user_id = ?";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("i", $userId);
            
            if ($stmt->execute()) {
                sendTelegramMessage($chatId, "✅ Двухфакторная аутентификация отключена.");
            } else {
                sendTelegramMessage($chatId, "❌ Ошибка при отключении 2FA.");
            }
            break;
    }
    
    // Отвечаем на callback query
    $answerUrl = "https://api.telegram.org/bot{$botToken}/answerCallbackQuery";
    $answerData = [
        'callback_query_id' => $callback['id']
    ];
    
    $options = [
        'http' => [
            'method' => 'POST',
            'header' => "Content-Type: application/x-www-form-urlencoded\r\n",
            'content' => http_build_query($answerData)
        ]
    ];
    
    $context = stream_context_create($options);
    file_get_contents($answerUrl, false, $context);
}

// Обработка входящих сообщений для 2FA
if (isset($update['message']['text']) && !empty($update['message']['text'])) {
    $chatId = $update['message']['chat']['id'];
    $text = $update['message']['text'];
    
    // Проверяем, есть ли ожидающий подтверждения вход
    $sql = "SELECT user_id FROM telegram_auth WHERE telegram_id = ? AND is_enabled = TRUE AND last_login IS NULL";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        $row = $result->fetch_assoc();
        $userId = $row['user_id'];
        
        // Создаем клавиатуру с кнопками подтверждения/отклонения
        $keyboard = [
            [
                ['text' => '✅ Подтвердить', 'callback_data' => "approve:{$userId}"],
                ['text' => '❌ Отклонить', 'callback_data' => "reject:{$userId}"]
            ]
        ];
        
        sendTelegramMessage($chatId, "🔐 Получен запрос на вход в аккаунт.\n\nПодтвердите или отклоните вход:", $keyboard);
    }
}

// Обработка команды /help
if (isset($update['message']['text']) && $update['message']['text'] === '/help') {
    $chatId = $update['message']['chat']['id'];
    $helpText = "🤖 <b>Команды бота:</b>\n\n" .
                "/start - Начать настройку 2FA\n" .
                "/help - Показать это сообщение\n" .
                "/disable - Отключить 2FA\n\n" .
                "<b>Как это работает:</b>\n" .
                "1. На сайте включите двухфакторную аутентификацию\n" .
                "2. Перейдите по ссылке или отсканируйте QR-код\n" .
                "3. Отправьте команду /start с токеном\n" .
                "4. При входе на сайт вы будете получать уведомления\n" .
                "5. Подтвердите или отклоните вход";
    
    sendTelegramMessage($chatId, $helpText);
}

// Обработка команды /disable
if (isset($update['message']['text']) && $update['message']['text'] === '/disable') {
    $chatId = $update['message']['chat']['id'];
    $username = $update['message']['from']['username'];
    
    // Проверяем, включена ли 2FA для этого пользователя
    $sql = "SELECT user_id FROM telegram_auth WHERE telegram_id = ? AND is_enabled = TRUE";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        $row = $result->fetch_assoc();
        $userId = $row['user_id'];
        
        // Создаем клавиатуру с кнопкой подтверждения отключения
        $keyboard = [
            [
                ['text' => '✅ Подтвердить отключение', 'callback_data' => "disable:{$userId}"]
            ]
        ];
        
        sendTelegramMessage($chatId, "⚠️ Вы уверены, что хотите отключить двухфакторную аутентификацию?", $keyboard);
    } else {
        sendTelegramMessage($chatId, "❌ Двухфакторная аутентификация не включена для вашего аккаунта.");
    }
} 