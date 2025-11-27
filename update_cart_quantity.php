<?php
session_start();
header('Content-Type: application/json');

// Проверяем наличие необходимых параметров
if (!isset($_POST['id']) || !isset($_POST['quantity'])) {
    echo json_encode([
        'success' => false,
        'message' => 'Отсутствуют обязательные параметры',
        'cartCount' => count($_SESSION['cart'])
    ]);
    exit;
}

$productId = (int)$_POST['id'];
$quantity = (int)$_POST['quantity'];

// Убедимся, что количество положительное
if ($quantity <= 0) {
    $quantity = 1;
}

// Ищем товар по id и обновляем количество
$found = false;
foreach ($_SESSION['cart'] as &$item) {
    if ($item['id'] == $productId) {
        $item['quantity'] = $quantity;
        $found = true;
        break;
    }
}
unset($item);

if ($found) {
    // Подсчитываем общее количество товаров
    $total_items = 0;
    foreach ($_SESSION['cart'] as $item) {
        $total_items += $item['quantity'];
    }
    echo json_encode([
        'success' => true,
        'message' => 'Количество обновлено',
        'cartCount' => $total_items
    ]);
} else {
    echo json_encode([
        'success' => false,
        'message' => 'Товар не найден в корзине',
        'cartCount' => 0
    ]);
} 