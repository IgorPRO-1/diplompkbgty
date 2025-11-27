<?php
session_start();

// Подключение к базе данных
require_once 'includes/db.php'; // Подключаем файл с настройками подключения

// Проверка отправки формы
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Получаем данные из формы
    $email = trim($_POST['email'] ?? '');
    $password = trim($_POST['password'] ?? '');

    // Проверяем, что поля не пустые
    if (!empty($email) && !empty($password)) {
        // Проверяем пользователя в базе данных
        $query = "SELECT * FROM accounts WHERE email = ?";
        $stmt = $conn->prepare($query);
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();

        // Если пользователь найден
        if ($result->num_rows > 0) {
            $user = $result->fetch_assoc();

            // Проверяем пароль
            if (password_verify($password, $user['password'])) {
                // Сохраняем информацию о пользователе в сессии
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['email'] = $user['email'];
                $_SESSION['role_id'] = $user['role_id'];

                // Проверяем роль пользователя и выполняем редирект
                switch ($user['role_id']) {
                    case 1:
                        header('Location: adminPage/index.php');
                        exit();
                    case 2:
                        header('Location: my-account.php');
                        exit();
                    case 3:
                        header('Location: managerPage/index.php');
                        exit();
                    default:
                        header('Location: login.html?error=invalid_role');
                        exit();
                }
            } else {
                // Неверный пароль
                header('Location: login.html?error=invalid_password');
                exit();
            }
        } else {
            // Пользователь не найден
            header('Location: login.html?error=user_not_found');
            exit();
        }
    } else {
        // Если поля пустые
        header('Location: login.html?error=empty_fields');
        exit();
    }
}
?>
