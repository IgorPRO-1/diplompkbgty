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
    header('Location: my-account.php');
    exit();
}

// Получаем данные из формы
$first_name = trim($_POST['first_name'] ?? '');
$last_name = trim($_POST['last_name'] ?? '');
$email = trim($_POST['email'] ?? '');
$phone = trim($_POST['phone'] ?? '');
$address = trim($_POST['address'] ?? '');

// Проверяем обязательные поля
if (empty($first_name) || empty($last_name) || empty($email)) {
    $_SESSION['error'] = 'Пожалуйста, заполните все обязательные поля';
    // Сохраняем введенные данные в сессии
    $_SESSION['form_data'] = [
        'first_name' => $first_name,
        'last_name' => $last_name,
        'email' => $email,
        'phone' => $phone,
        'address' => $address
    ];
    header('Location: my-account.php#account-info');
    exit();
}

// Проверяем формат email
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $_SESSION['error'] = 'Неверный формат email';
    // Сохраняем введенные данные в сессии
    $_SESSION['form_data'] = [
        'first_name' => $first_name,
        'last_name' => $last_name,
        'email' => $email,
        'phone' => $phone,
        'address' => $address
    ];
    header('Location: my-account.php#account-info');
    exit();
}

try {
    // Начинаем транзакцию
    $conn->begin_transaction();

    // Обновляем данные в таблице accounts
    $update_account = "UPDATE accounts SET email = ? WHERE id = ?";
    $stmt = $conn->prepare($update_account);
    if (!$stmt) {
        throw new Exception("Ошибка подготовки запроса accounts: " . $conn->error);
    }
    $stmt->bind_param("si", $email, $_SESSION['user_id']);
    $stmt->execute();

    // Проверяем, существует ли пользователь в таблице users
    $check_user = "SELECT id FROM users WHERE account_id = ?";
    $stmt = $conn->prepare($check_user);
    if (!$stmt) {
        throw new Exception("Ошибка подготовки запроса проверки пользователя: " . $conn->error);
    }
    $stmt->bind_param("i", $_SESSION['user_id']);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows === 0) {
        // Если пользователя нет в таблице users, создаем запись
        $insert_user = "INSERT INTO users (account_id, first_name, last_name, phone, address) VALUES (?, ?, ?, ?, ?)";
        $stmt = $conn->prepare($insert_user);
        if (!$stmt) {
            throw new Exception("Ошибка подготовки запроса вставки пользователя: " . $conn->error);
        }
        $stmt->bind_param("issss", $_SESSION['user_id'], $first_name, $last_name, $phone, $address);
        $stmt->execute();
    } else {
        // Обновляем данные в таблице users
        $update_user = "UPDATE users SET first_name = ?, last_name = ?, phone = ?, address = ? WHERE account_id = ?";
        $stmt = $conn->prepare($update_user);
        if (!$stmt) {
            throw new Exception("Ошибка подготовки запроса обновления пользователя: " . $conn->error);
        }
        $stmt->bind_param("ssssi", $first_name, $last_name, $phone, $address, $_SESSION['user_id']);
        $stmt->execute();
    }

    // Если все успешно, подтверждаем транзакцию
    $conn->commit();

    // Обновляем данные в сессии
    $_SESSION['first_name'] = $first_name;
    $_SESSION['last_name'] = $last_name;
    $_SESSION['email'] = $email;
    $_SESSION['phone'] = $phone;
    $_SESSION['address'] = $address;

    // Очищаем временные данные формы
    unset($_SESSION['form_data']);

    $_SESSION['success'] = 'Данные успешно обновлены';
    header('Location: my-account.php#account-info');
    exit();

} catch (Exception $e) {
    // В случае ошибки откатываем транзакцию
    $conn->rollback();
    $_SESSION['error'] = 'Произошла ошибка при обновлении данных: ' . $e->getMessage();
    // Сохраняем введенные данные в сессии
    $_SESSION['form_data'] = [
        'first_name' => $first_name,
        'last_name' => $last_name,
        'email' => $email,
        'phone' => $phone,
        'address' => $address
    ];
    header('Location: my-account.php#account-info');
    exit();
}

// Закрытие соединения с базой данных
$conn->close();
?>
