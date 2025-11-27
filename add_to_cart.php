<?php
session_start();

// Проверка, был ли передан запрос на добавление товара в корзину
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $productId = (int)$_POST['id'];
    $productName = $_POST['name'];
    $productPrice = (float)$_POST['price'];

    // Инициализация корзины, если она еще не создана
    if (!isset($_SESSION['cart'])) {
        $_SESSION['cart'] = [];
    }

    // Проверяем существование товара в корзине
    $found = false;
    foreach ($_SESSION['cart'] as &$item) {
        if ($item['id'] == $productId) {
            $item['quantity'] += 1;
            $found = true;
            break;
        }
    }

    if (!$found) {
        // Добавляем новый товар в корзину
        $_SESSION['cart'][] = [
            'id' => $productId,
            'name' => $productName,
            'price' => $productPrice,
            'quantity' => 1
        ];
    }

    // Подсчитываем общее количество товаров
    $total_items = 0;
    foreach ($_SESSION['cart'] as $item) {
        $total_items += $item['quantity'];
    }

    echo json_encode([
        'success' => true,
        'message' => 'Товар добавлен в корзину',
        'cartCount' => $total_items
    ]);
}
