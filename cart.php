<?php
session_start();

// Инициализируем корзину, если она еще не существует
if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

// Подключение к базе данных
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/payment_methods.php';

// Функция для форматирования цены
function formatPrice($price) {
    return number_format($price, 0, ',', ' ') . ' ₽';
}

// Функция для расчета скидки
function calculateDiscount($total, $discountCode = null) {
    $discount = 0;
    if ($discountCode) {
        // Здесь можно добавить логику проверки промокодов
        if ($discountCode === 'SALE10') {
            $discount = $total * 0.1;
        }
    }
    return $discount;
}

// Получаем товары из корзины
$cartItems = [];
$totalPrice = 0;
$discount = 0;

if (isset($_SESSION['cart']) && !empty($_SESSION['cart'])) {
    // Собираем ID товаров для запроса
    $productIds = array_map(function($item) {
        return $item['id'];
    }, $_SESSION['cart']);

    // Получаем информацию о товарах из базы данных
    $placeholders = str_repeat('?,', count($productIds) - 1) . '?';
    $stmt = $pdo->prepare("SELECT * FROM products WHERE id IN ($placeholders)");
    $stmt->execute($productIds);
    $products = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Формируем массив товаров корзины
    foreach ($products as $product) {
        // Находим соответствующий элемент корзины
        $cartItem = null;
        foreach ($_SESSION['cart'] as $item) {
            if ($item['id'] == $product['id']) {
                $cartItem = $item;
                break;
            }
        }

        if ($cartItem) {
            // Обработка изображения
            $imagePath = '';
            if (isset($product['img']) && !empty($product['img'])) {
                $imagePath = $product['img'];
            } else {
                $imagePath = 'assets/images/no-image.jpg';
            }

            $cartItems[] = [
                'id' => $product['id'],
                'name' => $product['name'],
                'price' => $product['price'],
                'quantity' => $cartItem['quantity'],
                'image' => $imagePath,
                'total' => $product['price'] * $cartItem['quantity']
            ];

            $totalPrice += $product['price'] * $cartItem['quantity'];
        }
    }
}

// Сохраняем тип доставки из формы
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['deliveryType'])) {
    $_SESSION['deliveryType'] = $_POST['deliveryType'];
}
// Получаем тип доставки из сессии (по умолчанию — доставка)
$deliveryType = $_SESSION['deliveryType'] ?? 'delivery';

// Применяем скидку, если есть промокод
if (isset($_POST['discount_code'])) {
    $discount = calculateDiscount($totalPrice, $_POST['discount_code']);
}

$finalPrice = $totalPrice - $discount;
// Прибавляем стоимость доставки, если выбрана доставка
if ($deliveryType === 'delivery') {
    $finalPrice += 1500;
}

// Сохраняем адрес доставки из формы
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delivery_address'])) {
    $_SESSION['delivery_address'] = trim($_POST['delivery_address']);
}

// Получаем адрес доставки из сессии
$userAddress = $_SESSION['delivery_address'] ?? '';

// Получаем основную карту пользователя
$mainCard = null;
$userId = $_SESSION['user_id'] ?? null;
if ($userId) {
    $stmt = $pdo->prepare('SELECT card_number, cardholder_name, expiry FROM payment_methods WHERE user_id = ? AND type = "card" ORDER BY is_default DESC, id DESC LIMIT 1');
    $stmt->execute([$userId]);
    $mainCard = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($mainCard && !empty($mainCard['card_number'])) {
        $mainCard['card_number'] = '**** ' . substr($mainCard['card_number'], -4);
    }
}

// Проверяем авторизацию пользователя
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

$userId = $_SESSION['user_id'];

// Обработка добавления новой карты
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add_card') {
    $cardNumber = str_replace(' ', '', $_POST['card_number']);
    $expiry = $_POST['expiry'];
    $cardholderName = $_POST['cardholder_name'];
    $isDefault = isset($_POST['is_default']) ? true : false;
    
    if (addPaymentMethod($userId, 'card', $cardNumber, $expiry, $cardholderName, $isDefault)) {
        $_SESSION['success_message'] = 'Карта успешно добавлена';
    } else {
        $_SESSION['error_message'] = 'Ошибка при добавлении карты';
    }
    header('Location: ' . $_SERVER['PHP_SELF']);
    exit();
}

// Обработка удаления карты
if (isset($_GET['delete_card'])) {
    $cardId = $_GET['delete_card'];
    if (deletePaymentMethod($userId, $cardId)) {
        $_SESSION['success_message'] = 'Карта успешно удалена';
    } else {
        $_SESSION['error_message'] = 'Ошибка при удалении карты';
    }
    header('Location: ' . $_SERVER['PHP_SELF']);
    exit();
}

// Обработка установки карты по умолчанию
if (isset($_GET['set_default'])) {
    $cardId = $_GET['set_default'];
    if (setDefaultPaymentMethod($userId, $cardId)) {
        $_SESSION['success_message'] = 'Основная карта успешно изменена';
    } else {
        $_SESSION['error_message'] = 'Ошибка при изменении основной карты';
    }
    header('Location: ' . $_SERVER['PHP_SELF']);
    exit();
}

// Получаем все карты пользователя
$paymentMethods = getUserPaymentMethods($userId);

// Получаем основную карту пользователя
$mainCard = null;
if (!empty($paymentMethods)) {
    foreach ($paymentMethods as $card) {
        if ($card['is_default']) {
            $mainCard = $card;
            break;
        }
    }
    if (!$mainCard) {
        $mainCard = $paymentMethods[0]; // Берем первую карту, если основная не установлена
    }
}
?>

<!DOCTYPE html>
<html lang="ru">

<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Корзина покупок</title>

    <!-- Favicons -->
    <link rel="shortcut icon" href="assets/images/favicon.ico">

    <!-- Font Awesome CDN для иконок -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">

    <!-- Vendor CSS (Icon Font) -->
    <link rel="stylesheet" href="assets/css/vendor/fontawesome.min.css" />
    <link rel="stylesheet" href="assets/css/vendor/bootstrap.min.css" />
    <link rel="stylesheet" href="assets/css/vendor/simple-line-icons.min.css" />
    <link rel="stylesheet" href="assets/css/vendor/themify-icons-min.css" /> 

    <!-- Plugins CSS (All Plugins Files) -->
    <link rel="stylesheet" href="assets/css/plugins/swiper-bundle.min.css" />
    <link rel="stylesheet" href="assets/css/plugins/animate.min.css" />
    <link rel="stylesheet" href="assets/css/plugins/lightgallery.min.css" />
    <link rel="stylesheet" href="assets/css/plugins/aos.min.css" />
    <link rel="stylesheet" href="assets/css/plugins/nice-select.min.css" /> 

    <!-- Main Style CSS -->
    <link rel="stylesheet" href="assets/css/style.min.css">

    <style>
        :root {
            --primary-color: #f6ab49;
            --secondary-color: #555;
            --border-color: #e9e9e9;
            --light-bg: #f9f9f9;
            --card-shadow: 0 4px 15px rgba(0, 0, 0, 0.08);
            --hover-color: #e09a38;
        }
        
        .cart-container {
            padding: 40px 0;
            background-color: #f8f9fa;
            min-height: calc(100vh - 200px);
        }
        
        .cart-header {
            margin-bottom: 30px;
            text-align: center;
        }
        
        .cart-header h2 {
            font-size: 32px;
            font-weight: 600;
            margin-bottom: 10px;
            color: var(--secondary-color);
        }
        
        .cart-card {
            background: white;
            border-radius: 16px;
            box-shadow: 0 4px 16px rgba(0,0,0,0.08);
            margin-bottom: 32px;
            padding: 0;
            overflow: hidden;
            transition: box-shadow 0.2s;
        }
        
        .cart-card:hover {
            box-shadow: 0 8px 32px rgba(0,0,0,0.13);
        }
        
        .cart-item-vertical {
            display: flex;
            flex-direction: column;
            align-items: center;
            padding: 24px 24px 18px 24px;
        }
        
        .cart-item-image-container {
            width: 220px;
            height: 220px;
            margin-bottom: 18px;
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 2px 10px rgba(0,0,0,0.07);
            background: #f9f9f9;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        
        .cart-item-image {
            width: 100%;
            height: 100%;
            object-fit: contain;
            background: #f9f9f9;
        }
        
        .cart-item-details {
            width: 100%;
            text-align: center;
        }
        
        .cart-item-title {
            font-size: 18px;
            font-weight: 600;
            margin-bottom: 8px;
            color: #333;
        }
        
        .cart-item-price {
            color: var(--primary-color);
            font-weight: 600;
            margin-bottom: 10px;
        }
        
        .quantity-control {
            display: flex;
            justify-content: center;
            align-items: center;
            margin-bottom: 10px;
        }
        
        .quantity-btn {
            width: 30px;
            height: 30px;
            border: 1px solid var(--border-color);
            background: white;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: all 0.3s ease;
        }
        
        .quantity-btn:hover {
            background: var(--light-bg);
        }
        
        .quantity-input {
            width: 50px;
            height: 30px;
            text-align: center;
            border: 1px solid var(--border-color);
            margin: 0 5px;
        }
        
        .cart-item-total {
            font-weight: 600;
            margin-bottom: 10px;
        }
        
        .remove-btn {
            color: #dc3545;
            background: none;
            border: none;
            cursor: pointer;
            font-size: 15px;
            margin-top: 5px;
            transition: color 0.2s;
        }
        
        .remove-btn:hover {
            color: #a71d2a;
        }
        
        .cart-summary {
            background: white;
            border-radius: 15px;
            padding: 25px;
            box-shadow: var(--card-shadow);
            position: sticky;
            top: 20px;
        }
        
        .summary-title {
            font-size: 20px;
            font-weight: 600;
            margin-bottom: 20px;
            color: var(--secondary-color);
        }
        
        .summary-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 10px;
            padding-bottom: 10px;
            border-bottom: 1px solid var(--border-color);
        }
        
        .summary-label {
            color: var(--secondary-color);
        }
        
        .summary-value {
            font-weight: 600;
        }
        
        .discount-input {
            margin: 15px 0;
        }
        
        .apply-discount-btn {
            background: var(--primary-color);
            color: white;
            border: none;
            padding: 8px 15px;
            border-radius: 5px;
            cursor: pointer;
            transition: background 0.3s ease;
        }
        
        .apply-discount-btn:hover {
            background: var(--hover-color);
        }
        
        .checkout-btn {
            width: 100%;
            padding: 12px;
            background: var(--primary-color);
            color: white;
            border: none;
            border-radius: 5px;
            font-weight: 600;
            margin-top: 20px;
            transition: background 0.3s ease;
        }
        
        .checkout-btn:hover {
            background: var(--hover-color);
        }
        
        .empty-cart {
            text-align: center;
            padding: 50px 0;
        }
        
        .empty-cart i {
            font-size: 60px;
            color: var(--border-color);
            margin-bottom: 20px;
        }
        
        .empty-cart h3 {
            font-size: 24px;
            color: var(--secondary-color);
            margin-bottom: 15px;
        }
        
        .empty-cart p {
            color: var(--secondary-color);
            margin-bottom: 20px;
        }
        
        .continue-shopping {
            display: inline-block;
            padding: 10px 20px;
            background: var(--primary-color);
            color: white;
            text-decoration: none;
            border-radius: 5px;
            transition: background 0.3s ease;
        }
        
        .continue-shopping:hover {
            background: var(--hover-color);
            color: white;
        }
        
        @media (max-width: 600px) {
            .cart-item-image-container {
                width: 140px;
                height: 140px;
            }
            .cart-item-vertical {
                padding: 14px 6px 10px 6px;
            }
        }
        
        .cart-list {
            background: #fff;
            border-radius: 18px;
            box-shadow: 0 4px 24px rgba(0,0,0,0.07);
            padding: 32px 24px 8px 24px;
            margin-bottom: 32px;
        }
        .cart-row {
            display: flex;
            align-items: center;
            border-bottom: 1px solid #f0f0f0;
            padding: 18px 0 18px 0;
            position: relative;
            }
        .cart-row:last-child {
            border-bottom: none;
        }
            .cart-item-image-container {
                width: 100px;
            height: 100px;
            border-radius: 12px;
            overflow: hidden;
            background: #f9f9f9;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-right: 24px;
            flex-shrink: 0;
        }
        .cart-item-image {
                width: 100%;
            height: 100%;
            object-fit: contain;
            background: #f9f9f9;
        }
        .cart-item-info {
            flex: 1;
            min-width: 0;
        }
            .cart-item-title {
            font-size: 17px;
            font-weight: 600;
            color: #222;
            margin-bottom: 4px;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        .cart-item-desc {
            font-size: 14px;
            color: #888;
            margin-bottom: 8px;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        .cart-item-actions {
            display: flex;
            align-items: center;
            gap: 18px;
        }
        .quantity-control {
            display: flex;
            align-items: center;
            background: #f6f6f6;
            border-radius: 8px;
            padding: 2px 8px;
        }
        .quantity-btn {
            width: 32px;
            height: 32px;
            border: none;
            background: #f0f0f0;
            color: #222;
            font-size: 22px;
            border-radius: 8px;
            cursor: pointer;
            transition: background 0.2s;
        }
        .quantity-btn:hover {
            background: #e0e0e0;
        }
        .quantity-input {
            width: 36px;
            height: 32px;
            border: none;
            background: transparent;
            text-align: center;
            font-size: 17px;
            font-weight: 600;
            color: #222;
            pointer-events: none;
        }
        .cart-item-price-block {
            min-width: 120px;
            text-align: right;
        }
        .cart-item-price {
            color: #e53935;
            font-size: 20px;
            font-weight: 700;
            margin-bottom: 2px;
        }
        .cart-item-oldprice {
            color: #bbb;
            font-size: 15px;
            text-decoration: line-through;
            margin-left: 8px;
            }
        .remove-btn {
            background: none;
            border: none;
            color: #bbb;
            font-size: 22px;
            cursor: pointer;
            margin-left: 10px;
            transition: color 0.2s;
        }
        .remove-btn:hover {
            color: #e53935;
        }
        @media (max-width: 700px) {
            .cart-row { flex-direction: column; align-items: flex-start; }
            .cart-item-image-container { margin-bottom: 10px; margin-right: 0; }
            .cart-item-actions { margin-top: 10px; }
            .cart-item-price-block { text-align: left; margin-top: 10px; }
            }
            
        .cart-summary-wb {
            background: #fff;
            border-radius: 18px;
            box-shadow: 0 4px 24px rgba(0,0,0,0.07);
            padding: 28px 24px 18px 24px;
            margin-bottom: 32px;
            min-width: 320px;
            max-width: 400px;
        }
        .cart-summary-wb .summary-block {
            margin-bottom: 18px;
        }
        .cart-summary-wb .summary-title {
            font-size: 17px;
            font-weight: 700;
            margin-bottom: 2px;
            color: #222;
        }
        .cart-summary-wb .summary-address {
            font-size: 15px;
            color: #666;
            margin-bottom: 2px;
            white-space: pre-line;
            }
        .cart-summary-wb .summary-card {
            font-size: 15px;
            color: #222;
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 8px;
            margin-bottom: 2px;
        }
        .cart-summary-wb .summary-card .fa-credit-card {
            color: #f6ab49;
            font-size: 20px;
            margin-right: 6px;
            }
        .cart-summary-wb .summary-card-details {
            font-size: 15px;
            color: #444;
        }
        .cart-summary-wb .summary-total-block {
            margin: 18px 0 10px 0;
        }
        .cart-summary-wb .summary-total-label {
            color: #888;
            font-size: 15px;
            margin-bottom: 2px;
        }
        .cart-summary-wb .summary-total-row {
            display: flex;
            justify-content: space-between;
            align-items: flex-end;
            font-size: 22px;
            font-weight: 700;
            color: #222;
            margin-bottom: 8px;
        }
        .cart-summary-wb .summary-order-btn {
            width: 100% !important;
            background: #f6ab49 !important;
            color: #fff !important;
            border: none !important;
            border-radius: 10px !important;
            font-size: 18px !important;
            font-weight: 700 !important;
            padding: 14px 0 !important;
            margin: 10px 0 12px 0 !important;
            cursor: pointer !important;
            transition: background 0.2s !important;
            box-shadow: 0 2px 8px rgba(246,171,73,0.08) !important;
            outline: none !important;
            display: block !important;
        }
        .cart-summary-wb .summary-order-btn:hover {
            background: #e09a38 !important;
        }
        .cart-summary-wb .summary-agree {
            display: flex;
            align-items: flex-start;
            gap: 8px;
            font-size: 14px;
            color: #888;
            margin-top: 8px;
        }
        .cart-summary-wb .summary-agree input[type=checkbox] {
            accent-color: #f6ab49;
            width: 18px;
            height: 18px;
            margin-top: 2px;
        }
        .cart-summary-wb .summary-agree a {
            color: #f6ab49;
            text-decoration: underline;
        }
        @media (max-width: 700px) {
            .cart-summary-wb { min-width: 0; max-width: 100%; padding: 18px 8px 10px 8px; }
        }
        
        .summary-address-form textarea.form-control {
            border-radius: 10px;
            border: 1.5px solid #e0e0e0;
            box-shadow: 0 2px 8px rgba(165,140,255,0.06);
            font-size: 16px;
            padding: 12px 14px;
            min-height: 56px;
            resize: vertical;
            transition: border-color 0.2s, box-shadow 0.2s;
            background: #fafaff;
        }
        .summary-address-form textarea.form-control:focus {
            border-color: #a58cff;
            box-shadow: 0 0 0 2px #e6e0ff;
            background: #fff;
        }
        .summary-address-form .btn {
            background: #a58cff;
            color: #fff;
            border-radius: 8px;
            border: none;
            font-weight: 600;
            padding: 8px 22px;
            margin-top: 8px;
            transition: background 0.2s;
        }
        .summary-address-form .btn:hover {
            background: #7c5fe6;
        }
        .summary-block .btn {
            border-radius: 8px;
            font-weight: 600;
            padding: 8px 22px;
            margin-top: 8px;
            transition: background 0.2s, color 0.2s;
            display: inline-block;
        }
        .summary-block .btn-primary {
            background: #f6ab49;
            color: #fff;
            border: none;
        }
        .summary-block .btn-primary:hover {
            background: #e09a38;
        }
        .summary-block .btn-outline-primary {
            background: #fff;
            color: #f6ab49;
            border: 1.5px solid #f6ab49;
            }
        .summary-block .btn-outline-primary:hover {
            background: #f6ab49;
            color: #fff;
        }

        /* Стили для модального окна */
        #addCardModal {
            display: none;
            position: fixed;
            z-index: 9999;
            left: 0; top: 0; width: 100vw; height: 100vh;
            background: rgba(0,0,0,0.35);
            align-items: center;
            justify-content: center;
        }
        #addCardModal.active { display: flex; }
        #addCardModal .modal-content {
            background: #fff;
            border-radius: 16px;
            padding: 32px 24px 24px 24px;
            min-width: 320px;
            max-width: 95vw;
            box-shadow: 0 8px 32px rgba(0,0,0,0.13);
            position: relative;
        }
        #addCardModal .close-modal {
            position: absolute;
            top: 12px; right: 18px;
            font-size: 22px;
            color: #bbb;
            background: none;
            border: none;
            cursor: pointer;
            transition: color 0.2s;
        }
        #addCardModal .close-modal:hover { color: #a58cff; }
        #addCardModal label { font-weight: 600; margin-bottom: 4px; }
        #addCardModal input {
            width: 100%;
            border-radius: 8px;
            border: 1.5px solid #e0e0e0;
            padding: 10px 14px;
            margin-bottom: 14px;
            font-size: 16px;
            background: #fafaff;
            transition: border-color 0.2s;
        }
        #addCardModal input:focus { border-color: #a58cff; background: #fff; }
        #addCardModal .btn {
            width: 100%;
            margin-top: 8px;
        }

        .payment-methods {
            margin: 20px 0;
            padding: 20px;
            background: #fff;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }

        .cards-list {
            margin: 20px 0;
        }

        .card-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 15px;
            margin-bottom: 10px;
            background: #f8f9fa;
            border-radius: 6px;
        }

        .card-info {
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .card-actions {
            display: flex;
            gap: 10px;
        }

        .badge {
            padding: 5px 10px;
            border-radius: 4px;
        }

        .summary-card {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 10px;
            background: #f8f9fa;
            border-radius: 8px;
            margin-bottom: 10px;
        }

        .summary-card i {
            color: #a58cff;
            font-size: 20px;
        }

        .summary-card-details {
            display: flex;
            flex-direction: column;
            gap: 2px;
        }

        .summary-order-btn:disabled {
            background: #ccc !important;
            color: #fff !important;
            cursor: not-allowed !important;
        }

        .delivery-toggle-card {
            border: 2px solid #eee;
            border-radius: 16px;
            background: #fff;
            padding: 18px 12px;
            text-align: center;
            cursor: pointer;
            transition: border-color 0.2s, box-shadow 0.2s, background 0.2s;
            min-height: 110px;
            min-width: 160px;
            height: 100%;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            box-sizing: border-box;
        }
        .delivery-toggle-card.active {
            border-color: #f6ab49;
            background: #fffbe6;
            box-shadow: 0 2px 12px rgba(246,171,73,0.08);
        }
        .delivery-toggle-card .fa-truck,
        .delivery-toggle-card .fa-store {
            font-size: 28px;
            margin-bottom: 6px;
        }
        .row.g-2.mb-2 {
            display: flex;
            gap: 16px;
        }
        .row.g-2.mb-2 > .col-12.col-md-6 {
            flex: 1 1 0;
            max-width: 50%;
            padding: 0;
            display: flex;
        }
        @media (max-width: 700px) {
            .delivery-toggle-card { min-width: 0; max-width: 100%; }
            .row.g-2.mb-2 { flex-direction: column; gap: 10px; }
            .row.g-2.mb-2 > .col-12.col-md-6 { max-width: 100%; }
        }

        .cart-summary-modern .summary-order-btn, .summary-order-btn {
            width: 100% !important;
            background: #FFD600 !important;
            color: #222 !important;
            border: none !important;
            border-radius: 12px !important;
            font-size: 20px !important;
            font-weight: 700 !important;
            padding: 20px 0 !important;
            margin: 16px 0 16px 0 !important;
            cursor: pointer !important;
            transition: background 0.18s, color 0.18s !important;
            outline: none !important;
            display: block !important;
            letter-spacing: 0.2px;
            text-shadow: none !important;
            box-shadow: none !important;
        }
        .cart-summary-modern .summary-order-btn:hover, .summary-order-btn:hover {
            background: #FFB300 !important;
            color: #222 !important;
        }
        .cart-summary-modern .summary-order-btn:active, .summary-order-btn:active {
            background: #FFC107 !important;
            color: #222 !important;
        }

        .summary-total-block {
            background: none !important;
            border: none !important;
            box-shadow: none !important;
            padding: 0 !important;
            margin: 18px 0 18px 0;
            display: flex;
            flex-direction: column;
            align-items: stretch;
        }
        .summary-total-label {
            font-size: 15px;
            color: #222;
            font-weight: 500;
            margin-bottom: 4px;
            letter-spacing: 0.01em;
            text-transform: none;
        }
        .summary-total-row {
            display: flex;
            justify-content: space-between;
            align-items: flex-end;
            font-size: 19px;
            font-weight: 600;
            color: #222;
            margin-bottom: 0;
            letter-spacing: 0.01em;
            line-height: 1.1;
        }
        #finalPriceSpan {
            font-size: 19px;
            font-weight: 600;
            color: #222;
            letter-spacing: 0.01em;
            background: none;
            padding: 0 0 0 8px;
        }

        /* Стили для экрана загрузки */
        .loading-overlay {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(255, 255, 255, 0.95);
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            z-index: 9999;
            opacity: 0;
            visibility: hidden;
            transition: opacity 0.3s ease, visibility 0.3s ease;
        }

        .loading-overlay.active {
            opacity: 1;
            visibility: visible;
        }

        .loading-spinner {
            width: 80px;
            height: 80px;
            border: 8px solid #f3f3f3;
            border-top: 8px solid #f6ab49;
            border-radius: 50%;
            animation: spin 1s linear infinite;
            margin-bottom: 20px;
        }

        .loading-text {
            font-size: 24px;
            color: #333;
            text-align: center;
            margin-bottom: 10px;
            font-weight: 600;
        }

        .loading-subtext {
            font-size: 16px;
            color: #666;
            text-align: center;
        }

        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }

        .success-icon {
            width: 80px;
            height: 80px;
            color: #4CAF50;
            margin-bottom: 20px;
            animation: scaleIn 0.5s ease;
        }

        @keyframes scaleIn {
            0% { transform: scale(0); }
            100% { transform: scale(1); }
        }
    </style>
</head>

<body>
    <!-- Header Section Start -->
    <?php include_once 'includes/header.php'; ?>
    <!-- Header Section End -->

    <!-- Breadcrumb Section Start -->
    <div class="section breadcrumb-section">
            <div class="container">
            <div class="row">
                <div class="col-12">
                    <div class="page-title text-center">
                        <h2 class="title">Корзина</h2>
                        <ul class="breadcrumb-nav">
                            <li><a href="index.php">Главная</a></li>
                            <li><a href="cart.php">Корзина</a></li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <!-- Breadcrumb Section End -->

    <!-- Cart Section Start -->
    <div class="cart-container">
            <div class="container">
            <div class="cart-header">
                <h2>Ваша корзина</h2>
            </div>
            
            <?php if (empty($cartItems)): ?>
                <div class="empty-cart">
                    <i class="fas fa-shopping-cart"></i>
                    <h3>Ваша корзина пуста</h3>
                    <p>Добавьте товары в корзину, чтобы продолжить покупки</p>
                    <a href="shop.php" class="continue-shopping">Продолжить покупки</a>
                </div>
            <?php else: ?>
                <div class="row">
                    <div class="col-lg-8">
                        <div class="cart-list">
                            <?php foreach ($cartItems as $item): ?>
                                <div class="cart-row">
                                    <div class="cart-item-image-container">
                                        <img src="get_product_image.php?id=<?= $item['id'] ?>" alt="<?= htmlspecialchars($item['name']) ?>" class="cart-item-image">
                                    </div>
                                    <div class="cart-item-info">
                                        <div class="cart-item-title"><?= htmlspecialchars($item['name']) ?></div>
                                        <div class="cart-item-desc">Артикул: KD-<?= $item['id'] ?></div>
                                        <div class="cart-item-actions">
                                        <div class="quantity-control">
                                                <button class="quantity-btn minus" onclick="updateQuantity(<?= $item['id'] ?>, -1)">–</button>
                                                <input id="quantity-input-<?= $item['id'] ?>" type="number" class="quantity-input" value="<?= $item['quantity'] ?>" min="1" max="99" onchange="updateQuantityInput(<?= $item['id'] ?>, this.value)">
                                                <button class="quantity-btn plus" onclick="updateQuantity(<?= $item['id'] ?>, 1)">+</button>
                                        </div>
                                            <button class="remove-btn" onclick="removeItem(<?= $item['id'] ?>)" title="Удалить"><i class="fas fa-trash-alt"></i></button>
                                    </div>
                                    </div>
                                    <div class="cart-item-price-block">
                                        <div class="cart-item-price"><?= formatPrice($item['total']) ?></div>
                                        <!-- <span class="cart-item-oldprice">4 250 ₽</span> -->
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    
                    <div class="col-lg-4">
                        <form id="orderForm" method="post" action="create_order.php">
                            <input type="hidden" name="deliveryType" value="<?= htmlspecialchars($deliveryType) ?>">
                            <input type="hidden" name="delivery_address" value="<?= htmlspecialchars($userAddress) ?>">
                            <?php foreach ($cartItems as $item): ?>
                                <input type="hidden" name="cart_items[<?= (int)$item['id'] ?>][product_id]" value="<?= (int)$item['id'] ?>">
                                <input type="hidden" name="cart_items[<?= (int)$item['id'] ?>][name]" value="<?= htmlspecialchars($item['name']) ?>">
                                <input type="hidden" name="cart_items[<?= (int)$item['id'] ?>][price]" value="<?= (float)$item['price'] ?>">
                                <input type="hidden" name="cart_items[<?= (int)$item['id'] ?>][quantity]" value="<?= (int)$item['quantity'] ?>">
                            <?php endforeach; ?>
                            <div class="cart-summary-modern shadow-sm rounded-4 p-4 bg-white">
                                <!-- Вариант получения заказа -->
                                <div class="mb-4">
                                    <div class="d-flex align-items-center mb-2">
                                        <i class="fas fa-map-marker-alt text-warning me-2"></i>
                                        <span class="fw-semibold fs-5">Способ получения</span>
                                    </div>
                                    <div class="row g-2 mb-2">
                                        <div class="col-12 col-md-6">
                                            <div id="deliveryCard" class="delivery-toggle-card<?= ($deliveryType === 'delivery') ? ' active' : '' ?>" onclick="selectDeliveryType('delivery')">
                                                <i class="fas fa-truck text-warning mb-1"></i>
                                                <span class="fw-semibold">Доставка</span>
                                                <div class="small text-muted">+1500 ₽</div>
                                            </div>
                                        </div>
                                        <div class="col-12 col-md-6">
                                            <div id="pickupCard" class="delivery-toggle-card<?= ($deliveryType === 'pickup') ? ' active' : '' ?>" onclick="selectDeliveryType('pickup')">
                                                <i class="fas fa-store text-warning mb-1"></i>
                                                <span class="fw-semibold">Самовывоз</span>
                                                <div class="small text-muted">ул. Клязьменская, 13</div>
                                            </div>
                                        </div>
                                    </div>
                                    <input type="hidden" id="deliveryTypeInput" name="deliveryType" value="<?= htmlspecialchars($deliveryType) ?>">
                                </div>
                                <!-- Адрес для доставки -->
                                <div id="deliveryAddressBlock" class="mb-4">
                                    <label class="form-label fw-semibold">Адрес доставки</label>
                                    <textarea name="delivery_address" class="form-control" rows="2" placeholder="Введите адрес доставки" required><?= htmlspecialchars($userAddress) ?></textarea>
                                </div>
                                <!-- Адрес для самовывоза -->
                                <div id="pickupAddressBlock" class="mb-4" style="display:none;">
                                    <label class="form-label fw-semibold">Адрес самовывоза</label>
                                    <div class="alert alert-light border mb-0 py-2 px-3">
                                        <i class="fas fa-map-marker-alt text-warning me-2"></i>
                                        <b>ул. Клязьменская, 13</b>
                                    </div>
                                </div>
                                <div class="summary-block">
                                    <span class="summary-title">Оплата</span>
                                    <?php if ($mainCard): ?>
                                        <div class="summary-card">
                                            <i class="fa fa-credit-card"></i>
                                            <span class="summary-card-details">
                                                **** **** **** <?= substr($mainCard['card_number'], -4) ?>
                                                <?= htmlspecialchars($mainCard['cardholder_name']) ?>
                                                <?= htmlspecialchars($mainCard['expiry']) ?>
                                            </span>
                                        </div>
                                        <button type="button" class="btn btn-sm btn-outline-primary mt-2" onclick="openAddCardModal()">Изменить карту</button>
                                    <?php else: ?>
                                        <div class="text-center py-3">
                                            <p class="text-muted mb-2">Карта не привязана</p>
                                            <button type="button" class="btn btn-primary" onclick="openAddCardModal()">
                                                <i class="fa fa-credit-card me-2"></i>Привязать карту
                                            </button>
                                        </div>
                                    <?php endif; ?>
                                </div>
                                <div class="summary-total-block">
                                    <div class="summary-total-label">Товары, <?= array_sum(array_column($cartItems, 'quantity')) ?> шт.</div>
                                    <div class="summary-total-row">
                                        <span>Итого</span>
                                        <span id="finalPriceSpan"><?= formatPrice($finalPrice) ?></span>
                                    </div>
                                </div>
                                <button type="button" class="summary-order-btn" id="orderBtn" onclick="submitOrder()">Заказать</button>
                                <div class="summary-agree">
                                    <input type="checkbox" id="agree" checked>
                                    <label for="agree">Соглашаюсь с <a href="#" target="_blank">правилами пользования торговой площадкой и возврата</a></label>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            <?php endif; ?>
    </div>
    </div>
    <!-- Cart Section End -->

    <!-- Footer Section Start -->
    <?php include_once 'includes/footer.php'; ?>
    <!-- Footer Section End -->

    <!-- Scroll Top Start -->
    <a href="#" class="scroll-top show">
        <i class="arrow-top ti-angle-double-up"></i>
        <i class="arrow-bottom ti-angle-double-up"></i>
    </a>
    <!-- Scroll Top End -->

    <!-- Scripts -->
    <script src="assets/js/vendor/jquery-3.6.0.min.js"></script>
    <script src="assets/js/vendor/bootstrap.min.js"></script>
    <script src="assets/js/main.js"></script>
    
    <script>
        function updateQuantity(productId, change) {
            const input = document.getElementById(`quantity-input-${productId}`);
            let newQuantity = parseInt(input.value) + change;
            if (newQuantity < 1) newQuantity = 1;
            if (newQuantity > 99) newQuantity = 99;
            updateQuantityInput(productId, newQuantity);
        }
            
        function updateQuantityInput(productId, quantity) {
            fetch('update_cart_quantity.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: `id=${productId}&quantity=${quantity}`
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    location.reload();
                } else {
                    alert('Ошибка при обновлении количества');
                }
            })
            .catch(error => console.error('Error:', error));
        }
        
        function removeItem(productId) {
            if (confirm('Вы уверены, что хотите удалить этот товар из корзины?')) {
                fetch('remove_item.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded',
                    },
                    body: `id=${productId}`
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        location.reload();
                    } else {
                        alert('Ошибка при удалении товара');
                    }
                })
                .catch(error => console.error('Error:', error));
            }
        }

        // Функции для работы с модальным окном
        function openAddCardModal() {
            const modal = new bootstrap.Modal(document.getElementById('addCardModal'));
            modal.show();
            
            // Восстанавливаем сохраненные данные
            const savedCardData = JSON.parse(localStorage.getItem('savedCardData') || '{}');
            if (savedCardData) {
                const form = document.getElementById('addCardForm');
                if (savedCardData.card_number) {
                    form.card_number.value = savedCardData.card_number;
                }
                if (savedCardData.expiry) {
                    form.expiry.value = savedCardData.expiry;
                }
                if (savedCardData.cardholder_name) {
                    form.cardholder_name.value = savedCardData.cardholder_name;
                }
            }
        }

        function closeAddCardModal() {
            const modal = bootstrap.Modal.getInstance(document.getElementById('addCardModal'));
            modal.hide();
            document.getElementById('addCardForm').reset();
            document.getElementById('addCardMsg').textContent = '';
        }

        // Функция для сохранения данных формы
        function saveFormData() {
            const form = document.getElementById('addCardForm');
            const formData = {
                card_number: form.card_number.value,
                expiry: form.expiry.value,
                cardholder_name: form.cardholder_name.value
            };
            localStorage.setItem('cardFormData', JSON.stringify(formData));
        }

        // Функция для сохранения успешно привязанной карты
        function saveCardData(cardData) {
            const savedData = {
                card_number: cardData.card_number,
                expiry: cardData.expiry,
                cardholder_name: cardData.cardholder_name
            };
            localStorage.setItem('savedCardData', JSON.stringify(savedData));
        }

        // Функция для получения информации о карте
        async function getCardInfo() {
            try {
                const response = await fetch('get_payment_methods.php');
                const data = await response.json();
                if (data.success && data.methods && data.methods.length > 0) {
                    return data.methods[0]; // Возвращаем первую (основную) карту
                }
                return null;
            } catch (error) {
                console.error('Ошибка при получении информации о карте:', error);
                return null;
            }
        }

        // Функция обновления информации о карте на странице
        async function updateCardInfo() {
            const card = await getCardInfo();
            if (card) {
                const cardInfo = `
                    <div class="summary-card">
                        <i class="fa fa-credit-card"></i>
                        <span class="summary-card-details">
                            ${card.card_number}
                            ${card.cardholder_name}
                            ${card.expiry}
                        </span>
                    </div>
                    <button type="button" class="btn btn-sm btn-outline-primary mt-2" onclick="openAddCardModal()">Изменить карту</button>
                `;
                
                const paymentBlock = document.querySelector('.summary-block:has(.summary-title:contains("Оплата"))');
                const paymentContent = paymentBlock.querySelector('.summary-card, .text-center');
                if (paymentContent) {
                    paymentContent.outerHTML = cardInfo;
                }
            } else {
                const noCardInfo = `
                    <div class="text-center py-3">
                        <p class="text-muted mb-2">Карта не привязана</p>
                        <button type="button" class="btn btn-primary" onclick="openAddCardModal()">
                            <i class="fa fa-credit-card me-2"></i>Привязать карту
                        </button>
                    </div>
                `;
                
                const paymentBlock = document.querySelector('.summary-block:has(.summary-title:contains("Оплата"))');
                const paymentContent = paymentBlock.querySelector('.summary-card, .text-center');
                if (paymentContent) {
                    paymentContent.outerHTML = noCardInfo;
                }
            }
        }

        // Обработка отправки формы
        document.getElementById('addCardForm').addEventListener('submit', async function(e) {
            e.preventDefault();
            
            const formData = {
                type: 'card',
                card_number: this.card_number.value.replace(/\s+/g, ''),
                expiry: this.expiry.value,
                cvv: this.cvv.value,
                cardholder_name: this.cardholder_name.value,
                is_default: true
            };

            // Показываем индикатор загрузки
            const submitBtn = this.querySelector('button[type="submit"]');
            const originalBtnText = submitBtn.innerHTML;
            submitBtn.disabled = true;
            submitBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Сохранение...';

            try {
                const response = await fetch('add_payment_method.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json'
                    },
                    body: JSON.stringify(formData)
                });
                
                const data = await response.json();
                
                if (data.success) {
                    // Сохраняем данные карты
                    saveCardData(formData);
                    
                    // Показываем сообщение об успехе
                    const successMsg = document.createElement('div');
                    successMsg.className = 'alert alert-success mt-3';
                    successMsg.innerHTML = '<i class="fa fa-check-circle me-2"></i>Карта успешно привязана';
                    document.getElementById('addCardMsg').replaceWith(successMsg);

                    // Закрываем модальное окно через 1.5 секунды
                    setTimeout(async () => {
                        closeAddCardModal();
                        await updateCardInfo();
                        // Проверяем, появилась ли карта
                        const card = await getCardInfo();
                        if (!card) {
                            location.reload(); // если не появилась — перезагружаем страницу
                        }
                    }, 1500);
                } else {
                    throw new Error(data.message || 'Ошибка при привязке карты');
                }
            } catch (error) {
                document.getElementById('addCardMsg').textContent = error.message;
                submitBtn.disabled = false;
                submitBtn.innerHTML = originalBtnText;
            }
        });

        // Маска для номера карты
        const cardInput = document.querySelector('#addCardForm input[name="card_number"]');
        if (cardInput) {
            cardInput.addEventListener('input', function() {
                let value = this.value.replace(/\D/g, '').slice(0, 16);
                this.value = value.replace(/(\d{4})(?=\d)/g, '$1 ');
                saveFormData(); // Сохраняем данные при вводе
            });
        }

        // Маска для срока действия
        const expiryInput = document.querySelector('#addCardForm input[name="expiry"]');
        if (expiryInput) {
            expiryInput.addEventListener('input', function() {
                let value = this.value.replace(/\D/g, '').slice(0, 4);
                if (value.length > 2) {
                    value = value.slice(0, 2) + '/' + value.slice(2);
                }
                this.value = value;
                saveFormData(); // Сохраняем данные при вводе
            });

            // Валидация срока действия карты
            expiryInput.addEventListener('blur', function() {
                const [month, year] = this.value.split('/');
                const currentDate = new Date();
                const currentYear = currentDate.getFullYear() % 100;
                const currentMonth = currentDate.getMonth() + 1;
                
                if (month && year) {
                    if (parseInt(month) < 1 || parseInt(month) > 12) {
                        this.setCustomValidity('Неверный месяц');
                    } else if (parseInt(year) < currentYear || 
                              (parseInt(year) === currentYear && parseInt(month) < currentMonth)) {
                        this.setCustomValidity('Карта просрочена');
                    } else {
                        this.setCustomValidity('');
                    }
                }
            });
        }

        // Сохраняем данные при вводе имени владельца
        const cardholderInput = document.querySelector('#addCardForm input[name="cardholder_name"]');
        if (cardholderInput) {
            cardholderInput.addEventListener('input', saveFormData);
        }

        // Загружаем информацию о карте при загрузке страницы
        document.addEventListener('DOMContentLoaded', updateCardInfo);

        // Скрипт для динамического пересчёта итоговой суммы и отображения адреса
        function updateTotalAndAddress() {
            const deliveryCard = document.getElementById('deliveryCard');
            const pickupCard = document.getElementById('pickupCard');
            const deliveryAddressBlock = document.getElementById('deliveryAddressBlock');
            const pickupAddressBlock = document.getElementById('pickupAddressBlock');
            const finalPriceSpan = document.getElementById('finalPriceSpan');
            const deliveryTypeInput = document.getElementById('deliveryTypeInput');
            let basePrice = <?= $finalPrice ?>;

            if (deliveryCard.classList.contains('active')) {
                deliveryAddressBlock.style.display = '';
                pickupAddressBlock.style.display = 'none';
                finalPriceSpan.textContent = (basePrice + 1500).toLocaleString('ru-RU') + ' ₽';
                deliveryTypeInput.value = 'delivery';
            } else {
                deliveryAddressBlock.style.display = 'none';
                pickupAddressBlock.style.display = '';
                finalPriceSpan.textContent = basePrice.toLocaleString('ru-RU') + ' ₽';
                deliveryTypeInput.value = 'pickup';
            }
        }
        document.addEventListener('DOMContentLoaded', updateTotalAndAddress);

        function selectDeliveryType(type) {
            const deliveryCard = document.getElementById('deliveryCard');
            const pickupCard = document.getElementById('pickupCard');
            const deliveryAddressBlock = document.getElementById('deliveryAddressBlock');
            const pickupAddressBlock = document.getElementById('pickupAddressBlock');
            const finalPriceSpan = document.getElementById('finalPriceSpan');
            const deliveryTypeInput = document.getElementById('deliveryTypeInput');
            let basePrice = <?= $finalPrice ?>;

            if (type === 'delivery') {
                deliveryCard.classList.add('active');
                pickupCard.classList.remove('active');
                deliveryAddressBlock.style.display = '';
                pickupAddressBlock.style.display = 'none';
                finalPriceSpan.textContent = (basePrice + 1500).toLocaleString('ru-RU') + ' ₽';
                deliveryTypeInput.value = 'delivery';
            } else {
                deliveryCard.classList.remove('active');
                pickupCard.classList.add('active');
                deliveryAddressBlock.style.display = 'none';
                pickupAddressBlock.style.display = '';
                finalPriceSpan.textContent = basePrice.toLocaleString('ru-RU') + ' ₽';
                deliveryTypeInput.value = 'pickup';
            }
        }

        // После загрузки страницы добавим обработчик на кнопку 'Заказать'
        document.addEventListener('DOMContentLoaded', function() {
            var orderBtn = document.getElementById('orderBtn');
            if (orderBtn) {
                orderBtn.onclick = function() {
                    submitOrder();
                }
            }
        });

        function submitOrder() {
            // Проверяем согласие с правилами
            if (!document.getElementById('agree').checked) {
                alert('Пожалуйста, согласитесь с правилами пользования торговой площадкой');
                return;
            }

            // Собираем данные заказа
            const form = document.getElementById('orderForm');
            const formData = new FormData(form);
            const cartItems = [];
            
            // Собираем данные о товарах
            form.querySelectorAll('input[name^="cart_items"]').forEach(input => {
                const match = input.name.match(/cart_items\[(\d+)\]\[(\w+)\]/);
                if (match) {
                    const id = match[1];
                    const key = match[2];
                    if (!cartItems[id]) cartItems[id] = {};
                    cartItems[id][key] = input.value;
                }
            });

            // Формируем объект заказа
            const orderData = {
                deliveryType: formData.get('deliveryType'),
                delivery_address: form.querySelector('textarea[name="delivery_address"]').value,
                cart_items: Object.values(cartItems),
                email: '<?= $_SESSION['email'] ?? '' ?>',
                phone: '<?= $_SESSION['phone'] ?? '' ?>'
            };

            // Сохраняем данные в localStorage
            localStorage.setItem('orderData', JSON.stringify(orderData));

            // Переходим на страницу загрузки
            window.location.href = 'loading.php';
        }
    </script>

    <!-- Модальное окно для добавления карты -->
    <div id="addCardModal" class="modal fade" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Привязать карту</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <form id="addCardForm">
                        <div class="mb-3">
                            <label class="form-label">Номер карты</label>
                            <input type="text" class="form-control" name="card_number" placeholder="1234 5678 9012 3456" maxlength="19" required>
                        </div>
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Срок действия</label>
                                    <input type="text" class="form-control" name="expiry" placeholder="MM/YY" maxlength="5" required>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">CVV</label>
                                    <input type="password" class="form-control" name="cvv" placeholder="123" maxlength="4" required>
                                </div>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Имя владельца</label>
                            <input type="text" class="form-control" name="cardholder_name" placeholder="IVAN IVANOV" required>
                        </div>
                        <div class="text-danger mb-3" id="addCardMsg"></div>
                        <button type="submit" class="btn btn-primary w-100">Привязать карту</button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- Overlay для загрузки -->
    <div id="orderLoadingOverlay" class="loading-overlay">
        <div class="loading-content">
            <div class="loading-spinner"></div>
            <div class="loading-text">Обработка заказа</div>
            <div class="loading-subtext">Пожалуйста, подождите...</div>
        </div>
    </div>
</body>

</html>