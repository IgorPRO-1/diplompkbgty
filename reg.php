<?php
// Подключение к базе данных
require_once 'includes/db.php';
require_once 'generate_contracts.php';

// Проверка соединения
if ($conn->connect_error) {
    die("Ошибка подключения: " . $conn->connect_error);
}

// Добавляем колонку personal_data_consent, если её нет
$sql = "SHOW COLUMNS FROM users LIKE 'personal_data_consent'";
$result = $conn->query($sql);
if ($result->num_rows == 0) {
    $sql = "ALTER TABLE users ADD COLUMN personal_data_consent BOOLEAN DEFAULT FALSE";
    $conn->query($sql);
}

// Проверка, была ли отправлена форма
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Получение данных из формы
    $first_name = $conn->real_escape_string($_POST['first_name']);
    $last_name = $conn->real_escape_string($_POST['last_name']);
    $email = $conn->real_escape_string($_POST['email']);
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
    $consent = isset($_POST['consent']) ? 1 : 0;

    // Проверка на уникальность email в таблице accounts
    $sql_check = "SELECT * FROM accounts WHERE email = '$email'";
    $result = $conn->query($sql_check);

    if ($result->num_rows > 0) {
        echo "<script>alert('Пользователь с таким email уже существует!'); window.location.href='register.html';</script>";
    } else {
        // Начинаем транзакцию
        $conn->begin_transaction();

        try {
            // Вставка данных в таблицу accounts
            $sql_insert_account = "INSERT INTO accounts (email, password, role_id) VALUES ('$email', '$password', 2)";
            if (!$conn->query($sql_insert_account)) {
                throw new Exception("Ошибка при добавлении в accounts: " . $conn->error);
            }

            // Получение ID только что созданной записи в таблице accounts
            $account_id = $conn->insert_id;

            // Вставка данных в таблицу users
            $sql_insert_user = "INSERT INTO users (account_id, first_name, last_name, personal_data_consent) VALUES ('$account_id', '$first_name', '$last_name', '$consent')";
            if (!$conn->query($sql_insert_user)) {
                throw new Exception("Ошибка при добавлении в users: " . $conn->error);
            }

            // Получение ID пользователя
            $user_id = $conn->insert_id;

            // Генерация договоров
            $userData = array(
                'first_name' => $first_name,
                'last_name' => $last_name,
                'email' => $email
            );
            
            // Генерация договора на обработку персональных данных
            $personalDataFileName = generatePersonalDataContract($userData);
            
            // Генерация договора на оказание услуг
            $servicesFileName = generateServicesContract($userData);

            // Сохранение информации о договорах в базе данных
            $sql_insert_personal_contract = "INSERT INTO contracts (user_id, contract_type, file_name, file_path) VALUES ($user_id, 'personal_data', 'Договор на обработку персональных данных', '$personalDataFileName')";
            if (!$conn->query($sql_insert_personal_contract)) {
                throw new Exception("Ошибка при сохранении договора на обработку ПД: " . $conn->error);
            }

            $sql_insert_services_contract = "INSERT INTO contracts (user_id, contract_type, file_name, file_path) VALUES ($user_id, 'services', 'Договор на оказание услуг', '$servicesFileName')";
            if (!$conn->query($sql_insert_services_contract)) {
                throw new Exception("Ошибка при сохранении договора на оказание услуг: " . $conn->error);
            }

            // Фиксируем транзакцию
            $conn->commit();

            // Если регистрация прошла успешно
            echo "<script>alert('Регистрация прошла успешно!'); window.location.href='login.html';</script>";
        } catch (Exception $e) {
            // Откат транзакции в случае ошибки
            $conn->rollback();
            echo "Ошибка: " . $e->getMessage();
        }
    }
} else {
    echo "Метод запроса не поддерживается.";
}

// Закрытие соединения
$conn->close();
?>
