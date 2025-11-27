<?php
session_start();

// Подключаем файл с базой данных
require_once 'includes/db.php';

// Проверка соединения
if ($conn->connect_error) {
    die(json_encode(['success' => false, 'message' => "Ошибка подключения: " . $conn->error]));
}

// Поддержка JSON-запросов (AJAX)
if (isset($_SERVER['CONTENT_TYPE']) && strpos($_SERVER['CONTENT_TYPE'], 'application/json') !== false) {
    $input = json_decode(file_get_contents('php://input'), true);
    if (is_array($input)) {
        $_POST = $input;
    }
}

// Получаем данные из формы
$address = trim($_POST['delivery_address'] ?? $_POST['address'] ?? '');
$email = trim($_POST['email'] ?? '');
$phone = trim($_POST['phone'] ?? '');

// Проверяем, что адрес не пустой
if (empty($address)) {
    die(json_encode(['success' => false, 'message' => 'Адрес не может быть пустым']));
}

// Проверка, если корзина не пуста и есть товары в форме
if (isset($_POST['cart_items']) && !empty($_POST['cart_items'])) {
    // Начинаем транзакцию
    $conn->begin_transaction();

    try {
        // Создаем заказ
        $totalAmount = 0;
        $itemsCount = 0;
        
        // Подсчитываем общую сумму и количество товаров
        foreach ($_POST['cart_items'] as $item) {
            $totalAmount += $item['price'] * $item['quantity'];
            $itemsCount += $item['quantity'];
        }

        // Получаем текущую дату
        $currentDate = date('Y-m-d');

        // Создаем заказ
        $stmt = $conn->prepare("INSERT INTO orders (user_id, total_amount, items_count, address, shipping_address, billing_address, email, phone, date, status) 
                               VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'pending')");

        if ($stmt === false) {
            throw new Exception('Ошибка подготовки запроса: ' . $conn->error);
        }

        $stmt->bind_param("iidssssss", 
            $_SESSION['user_id'], 
            $totalAmount, 
            $itemsCount, 
            $address, 
            $address, // shipping_address
            $address, // billing_address
            $email, 
            $phone, 
            $currentDate
        );

        if (!$stmt->execute()) {
            throw new Exception('Ошибка создания заказа: ' . $stmt->error);
        }

        $orderId = $conn->insert_id;

        // Добавляем товары в заказ
        $stmt = $conn->prepare("INSERT INTO order_items (order_id, product_id, quantity, price, subtotal) VALUES (?, ?, ?, ?, ?)");

        foreach ($_POST['cart_items'] as $item) {
            $productId = $item['product_id'];
            $quantity = $item['quantity'];
            $price = $item['price'];
            $subtotal = $price * $quantity;

            $stmt->bind_param("iiidd", $orderId, $productId, $quantity, $price, $subtotal);

            if (!$stmt->execute()) {
                throw new Exception('Ошибка добавления товара в заказ: ' . $stmt->error);
            }
        }

        // Проверка наличия товаров на складе
        foreach ($_POST['cart_items'] as $item) {
            $productId = $item['product_id'];
            $quantity = $item['quantity'];
            $checkStock = $conn->prepare("SELECT amount, name FROM products WHERE id = ?");
            $checkStock->bind_param("i", $productId);
            $checkStock->execute();
            $checkStock->bind_result($amount, $productName);
            $checkStock->fetch();
            $checkStock->close();
            if ($amount < $quantity) {
                $conn->rollback();
                header('Content-Type: application/json');
                echo json_encode(['success' => false, 'message' => 'Недостаточно товара на складе: ' . $productName . ' (доступно: ' . $amount . ', требуется: ' . $quantity . ')']);
                exit;
            }
        }

        // Уменьшаем остатки товаров на складе
        foreach ($_POST['cart_items'] as $item) {
            $productId = $item['product_id'];
            $quantity = $item['quantity'];
            $updateStock = $conn->prepare("UPDATE products SET amount = GREATEST(amount - ?, 0) WHERE id = ?");
            $updateStock->bind_param("ii", $quantity, $productId);
            if (!$updateStock->execute()) {
                throw new Exception('Ошибка обновления остатков: ' . $updateStock->error);
            }
            $updateStock->close();
        }

        // Подтверждаем транзакцию
        $conn->commit();

        // Очистка корзины
        unset($_SESSION['cart']);

        // Возвращаем JSON-ответ
        header('Content-Type: application/json');
        echo json_encode(['success' => true, 'order_id' => $orderId]);
        exit;

    } catch (Exception $e) {
        $conn->rollback();
        header('Content-Type: application/json');
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
        exit;
    }
} else {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Корзина пуста или нет товаров в форме']);
    exit;
}
?>
