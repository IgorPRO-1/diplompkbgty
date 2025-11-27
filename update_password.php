<?php
require_once 'includes/db.php';
session_start();

// Проверка авторизации
if (!isset($_SESSION['user_id'])) {
    header('Location: login.html');
    exit();
}

// Проверка метода запроса
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: my-account.php#security');
    exit();
}

// Получаем данные из формы
$current_password = trim($_POST['current_password'] ?? '');
$new_password = trim($_POST['new_password'] ?? '');
$confirm_password = trim($_POST['confirm_password'] ?? '');

// Проверяем, что все поля заполнены
if (empty($current_password) || empty($new_password) || empty($confirm_password)) {
    $_SESSION['error'] = 'Пожалуйста, заполните все поля';
    header('Location: my-account.php#security');
    exit();
}

// Проверяем, что новый пароль и его подтверждение совпадают
if ($new_password !== $confirm_password) {
    $_SESSION['error'] = 'Новый пароль и его подтверждение не совпадают';
    header('Location: my-account.php#security');
    exit();
}

// Проверяем длину нового пароля
if (strlen($new_password) < 6) {
    $_SESSION['error'] = 'Новый пароль должен содержать минимум 6 символов';
    header('Location: my-account.php#security');
    exit();
}

try {
    // Проверяем текущий пароль
    $check_password = "SELECT password FROM accounts WHERE id = ?";
    $stmt = $conn->prepare($check_password);
    if (!$stmt) {
        throw new Exception("Ошибка подготовки запроса: " . $conn->error);
    }
    $stmt->bind_param("i", $_SESSION['user_id']);
    $stmt->execute();
    $result = $stmt->get_result();
    $user = $result->fetch_assoc();

    if (!password_verify($current_password, $user['password'])) {
        $_SESSION['error'] = 'Неверный текущий пароль';
        header('Location: my-account.php#security');
        exit();
    }

    // Хешируем новый пароль
    $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);

    // Обновляем пароль в базе данных
    $update_password = "UPDATE accounts SET password = ? WHERE id = ?";
    $stmt = $conn->prepare($update_password);
    if (!$stmt) {
        throw new Exception("Ошибка подготовки запроса: " . $conn->error);
    }
    $stmt->bind_param("si", $hashed_password, $_SESSION['user_id']);
    $stmt->execute();

    $_SESSION['success'] = 'Пароль успешно изменен';
    header('Location: my-account.php#security');
    exit();

} catch (Exception $e) {
    $_SESSION['error'] = 'Произошла ошибка при изменении пароля: ' . $e->getMessage();
    header('Location: my-account.php#security');
    exit();
}

// Закрытие соединения с базой данных
$conn->close();
?> 