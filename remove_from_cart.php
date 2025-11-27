<?php
session_start();
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $productId = $_POST['id'];
    
    // Убедитесь, что корзина существует
    if (isset($_SESSION['cart']) && is_array($_SESSION['cart'])) {
        foreach ($_SESSION['cart'] as $key => $item) {
            if ($item['id'] == $productId) {
                unset($_SESSION['cart'][$key]);  // Удаляем товар
                session_write_close();  // Сохраняем изменения в сессии
                echo 'Товар удален из корзины';
                break;
            }
        }
    }
}
