<?php
// Запускаем сессию
session_start();
header('Content-Type: application/json');

// Очищаем корзину
$_SESSION['cart'] = [];

// Возвращаем результат
echo json_encode([
    'success' => true,
    'message' => 'Корзина очищена',
    'cartCount' => 0
]);
