<?php
// Отключаем вывод ошибок
error_reporting(0);
ini_set('display_errors', 0);

// Включаем логирование всех ошибок
ini_set('log_errors', 1);
ini_set('error_log', __DIR__ . '/error.log');

// Устанавливаем заголовки
header('Content-Type: application/json');
header('Cache-Control: no-cache, must-revalidate');

session_start();
require_once 'includes/db.php';
require_once 'includes/user_activity.php';

// Логируем начало запроса
error_log("=== Starting profile update request ===");
error_log("POST data: " . print_r($_POST, true));
error_log("FILES data: " . print_r($_FILES, true));

// Проверяем подключение к базе данных
if (!$conn) {
    error_log("Database connection failed: " . mysqli_connect_error());
    echo json_encode(['success' => false, 'message' => 'Ошибка подключения к базе данных']);
    exit;
}

if (!isset($_SESSION['user_id'])) {
    error_log("No user_id in session");
    echo json_encode(['success' => false, 'message' => 'Требуется авторизация']);
    exit;
}

$response = ['success' => false, 'message' => ''];
$userId = (int)$_SESSION['user_id'];

error_log("Processing update for user ID: " . $userId);

try {
    // Проверяем существование пользователя
    error_log("Checking user existence for ID: " . $userId);
    $checkStmt = $conn->prepare("SELECT account_id FROM users WHERE account_id = ?");
    if (!$checkStmt) {
        error_log("Error preparing check statement: " . $conn->error);
        throw new Exception("Ошибка подготовки запроса проверки: " . $conn->error);
    }
    
    error_log("Binding parameter for user check: " . $userId);
    $checkStmt->bind_param("i", $userId);
    if (!$checkStmt->execute()) {
        error_log("Error executing check statement: " . $checkStmt->error);
        throw new Exception("Ошибка выполнения запроса проверки: " . $checkStmt->error);
    }
    
    $checkResult = $checkStmt->get_result();
    error_log("Check query result rows: " . $checkResult->num_rows);
    if ($checkResult->num_rows === 0) {
        error_log("User not found in database");
        throw new Exception("Пользователь не найден в базе данных");
    }
    
    $checkStmt->close();
    
    // Начинаем транзакцию
    $conn->begin_transaction();
    error_log("Started transaction");

    // Обработка загрузки фото
    if (isset($_FILES['avatar']) && $_FILES['avatar']['error'] === UPLOAD_ERR_OK) {
        error_log("Processing avatar upload");
        $file = $_FILES['avatar'];
        
        // Проверяем тип файла
        $allowed_types = ['image/jpeg', 'image/png', 'image/gif'];
        if (!in_array($file['type'], $allowed_types)) {
            throw new Exception('Разрешены только изображения форматов JPG, PNG и GIF');
        }
        
        // Проверяем размер файла (максимум 5MB)
        if ($file['size'] > 5 * 1024 * 1024) {
            throw new Exception('Размер файла не должен превышать 5MB');
        }
        
        // Создаем директорию для аватаров, если её нет
        $upload_dir = 'assets/images/profile/';
        if (!file_exists($upload_dir)) {
            error_log("Creating upload directory: " . $upload_dir);
            if (!mkdir($upload_dir, 0777, true)) {
                throw new Exception('Не удалось создать директорию для загрузки');
            }
        }
        
        // Генерируем уникальное имя файла
        $extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        $filename = uniqid('avatar_') . '.' . $extension;
        $filepath = $upload_dir . $filename;
        
        error_log("Attempting to move uploaded file to: " . $filepath);
        
        // Перемещаем загруженный файл
        if (!move_uploaded_file($file['tmp_name'], $filepath)) {
            throw new Exception('Ошибка при загрузке файла');
        }
        
        error_log("File successfully uploaded to: " . $filepath);
        
        // Получаем текущий аватар пользователя
        $stmt = $conn->prepare("SELECT avatar_path FROM users WHERE account_id = ?");
        if (!$stmt) {
            throw new Exception("Ошибка подготовки запроса: " . $conn->error);
        }
        
        $stmt->bind_param("i", $userId);
        if (!$stmt->execute()) {
            throw new Exception("Ошибка выполнения запроса: " . $stmt->error);
        }
        
        $result = $stmt->get_result();
        $user = $result->fetch_assoc();
        $stmt->close();
        
        // Удаляем старый аватар, если он существует и не является дефолтным
        if ($user && $user['avatar_path'] && 
            $user['avatar_path'] !== 'assets/images/profile/default-avatar.svg' && 
            file_exists($user['avatar_path'])) {
            error_log("Deleting old avatar: " . $user['avatar_path']);
            @unlink($user['avatar_path']);
        }
        
        // Обновляем путь к аватару в базе данных
        $stmt = $conn->prepare("UPDATE users SET avatar_path = ? WHERE account_id = ?");
        if (!$stmt) {
            throw new Exception("Ошибка подготовки запроса обновления: " . $conn->error);
        }
        
        $stmt->bind_param("si", $filepath, $userId);
        if (!$stmt->execute()) {
            throw new Exception("Ошибка обновления аватара: " . $stmt->error);
        }
        
        $stmt->close();
        error_log("Avatar path updated in database");
        $response['avatar_path'] = $filepath;
    }
    
    // Обработка других данных профиля
    if (isset($_POST['username'])) {
        error_log("Processing username update");
        $username = trim($_POST['username']);
        $bio = isset($_POST['bio']) ? trim($_POST['bio']) : '';
        
        $stmt = $conn->prepare("UPDATE users SET username = ?, bio = ? WHERE account_id = ?");
        if (!$stmt) {
            throw new Exception("Ошибка подготовки запроса обновления профиля: " . $conn->error);
        }
        
        $stmt->bind_param("ssi", $username, $bio, $userId);
        if (!$stmt->execute()) {
            throw new Exception("Ошибка обновления профиля: " . $stmt->error);
        }
        
        $stmt->close();
        error_log("Username and bio updated successfully");
        $_SESSION['username'] = $username;
    }
    
    // Завершаем транзакцию
    $conn->commit();
    error_log("Transaction committed");
    
    $response['success'] = true;
    $response['message'] = 'Профиль успешно обновлен';
    
    // Логируем успешное обновление
    logUserActivity($userId, 'update_profile');
    error_log("Profile update completed successfully");
    
} catch (Exception $e) {
    // Откатываем транзакцию
    try {
        $conn->rollback();
    } catch (Exception $rollbackError) {
        error_log("Error during rollback: " . $rollbackError->getMessage());
    }
    
    error_log("Error in profile update: " . $e->getMessage());
    error_log("Stack trace: " . $e->getTraceAsString());
    
    if (ob_get_length()) ob_clean();
    
    $response['success'] = false;
    $response['message'] = 'Произошла ошибка при обновлении профиля: ' . $e->getMessage();
} catch (Error $e) {
    // Откатываем транзакцию
    try {
        $conn->rollback();
    } catch (Exception $rollbackError) {
        error_log("Error during rollback: " . $rollbackError->getMessage());
    }
    
    error_log("Fatal error in profile update: " . $e->getMessage());
    error_log("Stack trace: " . $e->getTraceAsString());
    
    if (ob_get_length()) ob_clean();
    
    $response['success'] = false;
    $response['message'] = 'Критическая ошибка при обновлении профиля';
}

// Убеждаемся, что перед выводом JSON нет никакого вывода
if (ob_get_length()) ob_clean();

error_log("Final response: " . print_r($response, true));
echo json_encode($response);
exit; 