<?php
session_start();
header('Content-Type: application/json');

// Проверяем наличие ID товара
if (!isset($_POST['id'])) {
    echo json_encode([
        'success' => false,
        'message' => 'Не указан ID товара'
    ]);
    exit;
}

$productId = (int)$_POST['id'];

// Удаляем товар из корзины
if (isset($_SESSION['cart'][$productId])) {
    unset($_SESSION['cart'][$productId]);
    
    // Подсчитываем общее количество товаров
    $total_items = 0;
    foreach ($_SESSION['cart'] as $item) {
        $total_items += $item['quantity'];
    }
    
    // Возвращаем успешный результат и обновленное количество
    echo json_encode([
        'success' => true,
        'message' => 'Товар удален из корзины',
        'cartCount' => $total_items
    ]);
} else {
    // Товар не найден в корзине
    echo json_encode([
        'success' => false,
        'message' => 'Товар не найден в корзине',
        'cartCount' => 0
    ]);
}
?> 