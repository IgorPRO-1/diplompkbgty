<?php
session_start();

// --- Начало блока записи статистики ---
require_once __DIR__ . '/includes/db.php'; // Путь к db.php от текущего файла
require_once 'includes/user_activity.php';

if ($conn) { 
    $pageUrl = $_SERVER['REQUEST_URI'] ?? '/unknown';
    $userId = $_SESSION['user_id'] ?? null;
    $sessionId = session_id();
    $ipAddress = $_SERVER['REMOTE_ADDR'] ?? null;
    $userAgent = $_SERVER['HTTP_USER_AGENT'] ?? null;

    // 1. Запись просмотра страницы
    $sql_view = "INSERT INTO page_views (page_url, user_id, session_id, ip_address, user_agent) VALUES (?, ?, ?, ?, ?)"; 
    $stmt_view = $conn->prepare($sql_view);
    if ($stmt_view) {
        $stmt_view->bind_param("sisss", $pageUrl, $userId, $sessionId, $ipAddress, $userAgent);
        try { $stmt_view->execute(); } catch (Exception $e) { /* Log error if needed */ }
        $stmt_view->close();
    } else { /* Log error if needed */ }

    // 2. Обновление last_activity для авторизованного пользователя
    if ($userId) {
        $sql_activity = "UPDATE users SET last_activity = NOW() WHERE id = ?"; 
        $stmt_activity = $conn->prepare($sql_activity);
        if ($stmt_activity) {
            $stmt_activity->bind_param("i", $userId);
             try { $stmt_activity->execute(); } catch (Exception $e) { /* Log error if needed */ }
            $stmt_activity->close();
        } else { /* Log error if needed */ }
    }
} else { /* Log error if needed */ }
// --- Конец блока записи статистики ---

require_once 'includes/db.php'; // Старое подключение

// Инициализируем корзину, если она еще не существует
if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Проверяем авторизацию
    if (!isset($_SESSION['user_id'])) {
        header("Location: login.php");
        exit();
    }
    
    // Создаем заказ
    $stmt = $conn->prepare("INSERT INTO orders (user_id, status, total_price, created_at) VALUES (?, 'pending', ?, NOW())");
    $stmt->bind_param("id", $_SESSION['user_id'], $totalPrice);
    $stmt->execute();
    $orderId = $conn->insert_id;
    
    // Добавляем товары в заказ
    foreach ($_SESSION['cart'] as $productId => $quantity) {
        $stmt = $conn->prepare("INSERT INTO order_items (order_id, product_id, quantity) VALUES (?, ?, ?)");
        $stmt->bind_param("iii", $orderId, $productId, $quantity);
        $stmt->execute();
    }
    
    // Логируем оформление заказа
    logUserActivity($_SESSION['user_id'], 'make_order');
    
    // Очищаем корзину
    unset($_SESSION['cart']);
    
    // Перенаправляем на страницу успешного оформления
    header("Location: order_success.php?id=" . $orderId);
    exit();
}

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Amber</title>

    <!-- Favicons -->
    <link rel="shortcut icon" href="assets/images/favicon.ico">

    <!-- Vendor CSS (Icon Font) -->

    <!-- 
<link rel="stylesheet" href="assets/css/vendor/fontawesome.min.css" />
<link rel="stylesheet" href="assets/css/vendor/bootstrap.min.css" />
<link rel="stylesheet" href="assets/css/vendor/simple-line-icons.min.css" />
<link rel="stylesheet" href="assets/css/vendor/themify-icons-min.css" /> 
 -->

    <!-- Plugins CSS (All Plugins Files) -->

    <!-- 
<link rel="stylesheet" href="assets/css/plugins/swiper-bundle.min.css" />
<link rel="stylesheet" href="assets/css/plugins/animate.min.css" />
<link rel="stylesheet" href="assets/css/plugins/lightgallery.min.css" />
<link rel="stylesheet" href="assets/css/plugins/aos.min.css" />
<link rel="stylesheet" href="assets/css/plugins/nice-select.min.css" /> 
-->

    <!-- Main Style CSS -->

    <!-- <link rel="stylesheet" href="assets/css/style.css" />  -->

    <!-- Use the minified version files listed below for better performance and remove the files listed above -->


    <link rel="stylesheet" href="assets/css/vendor/vendor.min.css">
    <link rel="stylesheet" href="assets/css/plugins/plugins.min.css">
    <link rel="stylesheet" href="assets/css/style.min.css">




</head>

<body>
    <!-- Header Section Start -->
    <div class="header section">

        <!-- Header Top Start -->
        <div class="header-top bg-name-primary">
            <div class="container">
                <div class="row align-items-center">

                    <!-- Header Top Message Start -->
                    <div class="col-12 col-lg-6">
                        <!-- <div class="header-top-msg-wrapper">
                            <p class="header-top-message">Welcome To our shop !</p>
                        </div> -->
                    </div>
                    

                </div>
            </div>
        </div>
        <!-- Header Top End -->

        <!-- Header Bottom Start -->
        <div class="header-bottom">
            <div class="header-sticky">
                <div class="container">
                    <div class="row align-items-center position-relative">

                        <!-- Header Logo Start -->
                        <div class="col-lg-3 col-md-4 col-6">
                            <div class="header-logo">
                                <a href="index.php"><img src="assets/images/logo/logo.jpg" alt="Site Logo" /></a>
                            </div>
                        </div>
                        <!-- Header Logo End -->

                        <!-- Header Menu Start -->
                        <div class="col-lg-6 d-none d-lg-block">
                            <div class="main-menu">
                                <ul>
                                    <li class="has-children">
                                        <a href="index.php">ГЛАВНАЯ</a>
                                        <!-- <ul class="sub-menu">
                                            <li><a href="index.html">Home 1</a></li>
                                            <li><a href="index-2.html">Home 2</a></li>
                                            <li><a href="index-3.html">Home 3</a></li>
                                            <li><a href="index-4.html">Home 4</a></li>
                                        </ul> -->
                                    </li>
                                    <li class="has-children position-static">
                                        <a href="shop.php">МАГАЗИН</a>
                                        <!-- <ul class="mega-menu">
                                            <li class="mega-menu-col">
                                                <h4 class="mega-menu-title">Shop Layout</h4>
                                                <ul class="m-b-n10">
                                                    <li><a href="shop.html">Shop Grid</a></li>
                                                    <li><a href="shop-left-sidebar.html">Left Sidebar</a></li>
                                                    <li><a href="shop-right-sidebar.html">Right Sidebar</a></li>
                                                    <li><a href="shop-list-fullwidth.html">List Fullwidth</a></li>
                                                    <li><a href="shop-list-left-sidebar.html">List Left Sidebar</a></li>
                                                    <li><a href="shop-list-right-sidebar.html">List Right Sidebar</a></li>
                                                </ul>
                                            </li>
                                            <li class="mega-menu-col">
                                                <h4 class="mega-menu-title">Product Layout</h4>
                                                <ul class="m-b-n10">
                                                    <li><a href="single-product.html">Single Product</a></li>
                                                    <li><a href="single-product-sale.html">Single Product Sale</a></li>
                                                    <li><a href="single-product-variable.html">Single Product Variable</a></li>
                                                    <li><a href="single-product-countdown.html">Single Product Countdown</a></li>
                                                    <li><a href="single-product-affiliate.html">Single Product Affiliate</a></li>
                                                    <li><a href="single-product-slider.html">Single Product Slider</a></li>
                                                </ul>
                                            </li>
                                            <li class="mega-menu-col">
                                                <h4 class="mega-menu-title">Other Pages</h4>
                                                <ul class="m-b-n10">
                                                    <li><a href="my-account.php">My Account</a></li>
                                                    <li><a href="login.html">Login | Register</a></li>
                                                    <li><a href="wishlist.html">Wishlist</a></li>
                                                    <li><a href="cart.html">Cart</a></li>
                                                    <li><a href="checkout.html">Checkout</a></li>
                                                    <li><a href="compare.html">Compare</a></li>
                                                </ul>
                                            </li>
                                            <li class="mega-menu-col">
                                                <div class="megamenu-image">
                                                    <a href="shop.html">
                                                        <img class="fit-image" src="assets/images/header/mega-menu.png" alt="Megamenu Image">
                                                    </a>
                                                </div>
                                            </li>
                                        </ul> -->
                                    </li>
                                    <!-- <li class="has-children">
                                        <a href="#">Pages</a>
                                        <ul class="sub-menu">
                                            <li><a href="about.html">About Us</a></li>
                                            <li><a href="contact.html">Contact Us</a></li>
                                            <li><a href="error-404.html">Error 404</a></li>
                                            <li><a href="faq.html">FAQ</a></li>
                                            <li><a href="login.html">Login</a></li>
                                            <li><a href="register.html">Register</a></li>
                                        </ul>
                                    </li> -->
                                    <li class="has-children">
                                        <a href="index.php#blogIndex">Блог</a>
                                        <!-- <ul class="sub-menu">
                                            <li><a href="blog.html">Blog</a></li>
                                            <li><a href="blog-left-sidebar.html">Blog Left Sidebar</a></li>
                                            <li><a href="blog-right-sidebar.html">Blog Right Sidebar</a></li>
                                            <li><a href="blog-details.html">Blog Details</a></li>
                                            <li><a href="blog-details-sidebar.html">Blog Details Sidebar</a></li>
                                        </ul> -->
                                    </li>
                                    <li><a href="about.php">О нас</a></li>
                                    <li><a href="contact.php">контакты</a></li>
                                </ul>
                            </div>
                        </div>
                        <!-- Header Menu End -->

                        <!-- Header Action Start -->
                        <div class="col-lg-3 col-md-8 col-6">
                            <div class="header-actions">

                                <!-- Header Action Search Button Start -->
                                <div class="header-action-btn header-action-btn-search d-none d-md-flex">
                                    <div class="action-execute">
                                        <a class="action-search-open" href="javascript:void(0)"><i class="icon-magnifier icons"></i></a>
                                        <a class="action-search-close" href="javascript:void(0)"><i class="ti-close"></i></a>
                                    </div>
                                    <!-- Search Form and Button Start -->
                                    <form class="header-search-form" action="#">
                                        <input type="text" class="header-search-input" placeholder="Search Our Store">
                                        <button class="header-search-button"><i class="icon-magnifier icons"></i></button>
                                    </form>
                                    <!-- Search Form and Button End -->
                                </div>
                                <!-- Header Action Search Button End -->

                                <!-- Header My Account Button Start -->
                                <a href="my-account.php" class="header-action-btn header-action-btn-wishlist">
                                    <i class="icon-user icons"></i>
                                </a>
                                <!-- Header My Account Button End -->

                                <!-- Header Action Button Start -->
                                <div class="header-action-btn header-action-btn-cart d-none d-sm-flex">
                                    <a class="cart-visible" href="javascript:void(0)">
                                        <i class="icon-handbag icons"></i>
                                        <span class="header-action-num"><?php
                                            $total_items = 0;
                                            if (isset($_SESSION['cart'])) {
                                                foreach ($_SESSION['cart'] as $item) {
                                                    $total_items += $item['quantity'];
                                                }
                                            }
                                            echo $total_items;
                                        ?></span>
                                    </a>
                                    <div class="header-cart-content">
                                        <div class="cart-product-wrapper" id="cart-content">
                                            <?php
                                            $totalPrice = 0;
                                            $initialTotalPrice = 0; // Исходная цена товаров
                                            if (isset($_SESSION['cart']) && !empty($_SESSION['cart'])) {
                                                foreach ($_SESSION['cart'] as $index => $item) {
                                                    $itemTotal = $item['price'] * $item['quantity'];
                                                    $initialTotalPrice += $itemTotal; // Суммируем только цену товаров
                                                    echo '<div class="cart-product-inner p-b-20 m-b-20 border-bottom" data-id="' . htmlspecialchars($item['id']) . '" data-name="' . htmlspecialchars($item['name']) . '">';
                                                    echo '<div class="single-cart-product">';
                                                    echo '<div class="cart-product-thumb">';
                                                    echo '<a href="single-product.html"><img src="assets/images/header/header-cart/1.png" alt="Cart Product"></a>';
                                                    echo '</div>';
                                                    echo '<div class="cart-product-content">';
                                                    echo '<h3 class="title"><a href="single-product.html">' . htmlspecialchars($item['name']) . '</a></h3>';
                                                    echo '<div class="product-quty-price">';
                                                    echo '<span class="cart-quantity">Qty: <strong>' . htmlspecialchars($item['quantity']) . '</strong></span>';
                                                    echo '<span class="price"><span class="new">₽' . htmlspecialchars($item['price']) . '</span></span>';
                                                    echo '</div>';
                                                    echo '</div>';
                                                    echo '</div>';
                                                    echo '<div class="cart-product-remove">';
                                                    echo '<a href="javascript:void(0)" class="remove-item" data-id="' . htmlspecialchars($item['id']) . '"><i class="icon-close"></i></a>';
                                                    echo '</div>';
                                                    echo '</div>';
                                                }
                                                $totalPrice = $initialTotalPrice; // Устанавливаем общую цену равной исходной
                                            } else {
                                                echo 'Корзина пуста';
                                            }
                                            ?>

                                        </div>

                                        <div class="cart-product-btn m-t-20">
                                            <a href="javascript:void(0)" class="btn btn-outline-light btn-hover-primary w-100 clear-cart">Очистить</a>
                                            <a href="checkout.php" class="btn btn-outline-light btn-hover-primary w-100 m-t-20">Оформить</a>
                                        </div>
                                    </div>
                                </div>
                                <div class="header-action-btn header-action-btn-cart d-flex d-sm-none">
                                    <a href="cart.html">
                                        <i class="icon-handbag icons"></i>
                                        <span class="header-action-num">3</span>
                                    </a>
                                </div>
                                <!-- Header Action Button End -->

                                <!-- Mobile Menu Hambarger Action Button Start -->
                                <a href="javascript:void(0)" class="header-action-btn header-action-btn-menu d-lg-none d-md-flex">
                                    <i class="icon-menu"></i>
                                </a>
                                <!-- Mobile Menu Hambarger Action Button End -->

                            </div>
                        </div>
                        <!-- Header Action End -->

                    </div>
                </div>
            </div>
        </div>
        <!-- Header Bottom End -->

    </div>
    <!-- Header Section End -->

    <!-- Breadcrumb Area Start -->
    <div class="section breadcrumb-area bg-name-bright">
        <div class="container">
            <div class="row">
                <div class="col-12 text-center">
                    <div class="breadcrumb-wrapper">
                        <h2 class="breadcrumb-title">оплата</h2>
                        <ul>
                            <li><a href="index.php">Главная</a></li>
                            <li>Оплата</li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <!-- Breadcrumb Area End -->

    <!-- Checkout Section Start -->
    <div class="section section-margin">
        <form id="orderForm" method="POST" action="create_order.php">
            <div class="container">
                <div class="row">
                    <div class="col-12">
                        <!-- Coupon Accordion Start -->
                        <div class="coupon-accordion">
                            <div id="checkout-login" class="coupon-content">
                                <div class="coupon-info">
                                    <p class="coupon-text m-b-10">Quisque gravida turpis sit amet nulla posuere lacinia. Cras sed est sit amet ipsum luctus.</p>
                                </div>
                            </div>

                            <div id="checkout_coupon" class="coupon-checkout-content">
                                <div class="coupon-info">
                                    <form action="#">
                                        <p class="checkout-coupon d-flex">
                                            <input placeholder="Coupon code" type="text" name="coupon_code">
                                            <input class="btn btn-primary btn-hover-dark rounded-0" value="Apply Coupon" type="submit">
                                        </p>
                                    </form>
                                </div>
                            </div>
                        </div>
                        <!-- Coupon Accordion End -->
                    </div>
                </div>
                <div class="row m-b-n20">
                    <div class="col-lg-6 col-12 m-b-20">
                        <!-- Delivery Info Start -->
                        <div class="checkbox-form">
                            <h3 class="title">Данные доставки</h3>
                            <div class="row">
                                <div class="col-md-12 m-b-30">
                                    <div class="country-select">
                                        <label>Страна <span class="required">*</span></label>
                                        <select class="myniceselect nice-select wide rounded-0" name="country" required>
                                            <option data-display="Russia" value="Russia">Россия</option>
                                        </select>
                                    </div>
                                </div>
                                <div class="col-md-12">
                                    <div class="checkout-form-list">
                                        <label>Адрес <span class="required">*</span></label>
                                        <input placeholder="Street address" type="text" name="address" required>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="checkout-form-list">
                                        <label>Электронная почта <span class="required">*</span></label>
                                        <input placeholder="Email" type="email" name="email" required>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="checkout-form-list">
                                        <label>Номер телефона <span class="required">*</span></label>
                                        <input type="text" name="phone" id="phone" maxlength="17" required>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <!-- Delivery Info End -->
                    </div>

                    <div class="col-lg-6 col-12 m-b-20">
                        <!-- Order Details Start -->
                        <div class="your-order-area border">
                            <h3 class="title">Ваш заказ</h3>
                            <div class="your-order-table table-responsive">
                                <table class="table">
                                    <thead>
                                        <tr class="cart-product-head">
                                            <th class="cart-product-name text-start">Продукт</th>
                                            <th class="cart-product-total text-end">Цена</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php
                                        $totalPrice = 0;
                                        $initialTotalPrice = 0; // Исходная цена товаров
                                        if (isset($_SESSION['cart']) && !empty($_SESSION['cart'])) {
                                            foreach ($_SESSION['cart'] as $index => $item) {
                                                $itemTotal = $item['price'] * $item['quantity'];
                                                $initialTotalPrice += $itemTotal; // Суммируем только цену товаров
                                                echo '<tr class="cart_item">';
                                                echo '<td class="cart-product-name text-start ps-0">' . htmlspecialchars($item['name']) .
                                                    '<strong class="product-quantity"> × ' . htmlspecialchars($item['quantity']) . '</strong>';
                                                echo '<input type="hidden" name="cart_items[' . $index . '][product_id]" value="' . htmlspecialchars($item['id']) . '">';
                                                echo '<input type="hidden" name="cart_items[' . $index . '][quantity]" value="' . htmlspecialchars($item['quantity']) . '">';
                                                echo '<input type="hidden" name="cart_items[' . $index . '][price]" value="' . htmlspecialchars($item['price']) . '">';
                                                echo '</td>';
                                                echo '<td class="cart-product-total text-end pe-0"><span class="amount">₽' . number_format($itemTotal, 2, ',', ' ') . '</span></td>';
                                                echo '</tr>';
                                            }
                                            $totalPrice = $initialTotalPrice; // Устанавливаем общую цену равной исходной
                                        } else {
                                            echo '<tr><td colspan="2" class="text-center">Корзина пуста</td></tr>';
                                        }
                                        ?>
                                    </tbody>
                                    <tfoot>
                                        <tr class="cart-subtotal">
                                            <th class="text-start ps-0">Промежуточный итог</th>
                                            <td class="text-end pe-0"><span class="amount" id="cart-subtotal-amount">₽<?php echo number_format($initialTotalPrice, 2, ',', ' '); ?></span></td>
                                        </tr>
                                        <tr class="cart-delivery" style="display: none;">
                                            <th class="text-start ps-0">Доставка</th>
                                            <td class="text-end pe-0"><span class="amount" id="delivery-cost-amount">₽1500,00</span></td>
                                        </tr>
                                        <tr class="cart-installation" style="display: none;">
                                            <th class="text-start ps-0">Установка</th>
                                            <td class="text-end pe-0"><span class="amount" id="installation-cost-amount">₽2000,00</span></td>
                                        </tr>
                                        <tr class="order-total">
                                            <th class="text-start ps-0">Итого к оплате</th>
                                            <td class="text-end pe-0">
                                                <strong>
                                                    <span class="amount" id="grand-total-amount">₽<?php echo number_format($totalPrice, 2, ',', ' '); ?></span>
                                                    <input type="hidden" name="total_price" id="total_price_input" value="<?php echo $totalPrice; ?>">
                                                    <input type="hidden" name="delivery_cost" id="delivery_cost_input" value="0">
                                                    <input type="hidden" name="installation_cost" id="installation_cost_input" value="0">
                                                </strong>
                                            </td>
                                        </tr>
                                    </tfoot>
                                </table>
                            </div>
                            <!-- Дополнительные опции -->
                            <div class="checkout-options m-t-20 m-b-20">
                                <div class="checkout-form-list">
                                    <input type="checkbox" id="delivery_checkbox" name="include_delivery" value="1">
                                    <label for="delivery_checkbox">С доставкой (+1500 ₽)</label>
                                </div>
                                <div class="checkout-form-list">
                                    <input type="checkbox" id="installation_checkbox" name="include_installation" value="1">
                                    <label for="installation_checkbox">С установкой (+2000 ₽)</label>
                                </div>
                            </div>
                            <!-- Конец дополнительных опций -->
                            <div class="payment-accordion-order-button">
                                <div class="order-button-payment">
                                    <button id="submitOrderBtn" class="btn btn-primary btn-hover-dark rounded-0 w-100" type="button">Заказать</button>
                                </div>
                            </div>
                        </div>
                        <!-- Order Details End -->
                    </div>
                </div>
            </div>
        </form>

    </div>


    <script>
        document.getElementById('submitOrderBtn').addEventListener('click', function() {
            // Получаем форму и все её обязательные поля
            let orderForm = document.getElementById('orderForm');
            let requiredFields = orderForm.querySelectorAll('input[required], select[required]'); // Все обязательные поля
            let missingFields = []; // Массив для хранения сообщений об ошибках

            // Проверяем каждое обязательное поле
            requiredFields.forEach(function(field) {
                // Дополнительная проверка для поля телефона, если оно пустое или содержит только маску
                if (field.name === 'phone') {
                    const phoneValue = field.value.replace(/\D/g, ''); // Удаляем все нецифровые символы
                    if (!phoneValue || phoneValue.length < 11) { // Проверяем, что номер введен (11 цифр для РФ)
                         missingFields.push(field.previousElementSibling.textContent || field.name);
                    }
                } else if (!field.value.trim()) { // Если поле не заполнено (стандартная проверка)
                    missingFields.push(field.previousElementSibling.textContent || field.name); // Добавляем название поля в массив ошибок
                }
            });


            // Если есть ошибки (не заполнены обязательные поля)
            if (missingFields.length > 0) {
                // Выводим список полей, которые не заполнены
                alert('Пожалуйста, заполните следующие обязательные поля:\n\n' + missingFields.join('\n'));
            } else {
                // Если все поля заполнены, отправляем форму
                orderForm.submit();
            }
        });

        // --- Скрипт для пересчета стоимости ---
        document.addEventListener('DOMContentLoaded', function() {
            const deliveryCheckbox = document.getElementById('delivery_checkbox');
            const installationCheckbox = document.getElementById('installation_checkbox');

            const deliveryCostRow = document.querySelector('.cart-delivery');
            const installationCostRow = document.querySelector('.cart-installation');

            const deliveryCostInput = document.getElementById('delivery_cost_input');
            const installationCostInput = document.getElementById('installation_cost_input');

            const grandTotalAmountElement = document.getElementById('grand-total-amount');
            const totalPriceInput = document.getElementById('total_price_input');

            const initialTotalPrice = parseFloat(<?php echo $initialTotalPrice; ?>) || 0; // Исходная цена товаров из PHP

            function formatPrice(price) {
                return '₽' + price.toLocaleString('ru-RU', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
            }

            function updateTotals() {
                let currentTotal = initialTotalPrice;
                let deliveryCost = 0;
                let installationCost = 0;

                if (deliveryCheckbox.checked) {
                    deliveryCost = 1500;
                    currentTotal += deliveryCost;
                    deliveryCostRow.style.display = ''; // Показываем строку
                    deliveryCostInput.value = deliveryCost;
                } else {
                    deliveryCostRow.style.display = 'none'; // Скрываем строку
                    deliveryCostInput.value = 0;
                }

                if (installationCheckbox.checked) {
                    installationCost = 2000;
                    currentTotal += installationCost;
                    installationCostRow.style.display = ''; // Показываем строку
                    installationCostInput.value = installationCost;
                } else {
                    installationCostRow.style.display = 'none'; // Скрываем строку
                    installationCostInput.value = 0;
                }

                grandTotalAmountElement.textContent = formatPrice(currentTotal);
                totalPriceInput.value = currentTotal.toFixed(2); // Обновляем скрытое поле с итоговой суммой
            }

            deliveryCheckbox.addEventListener('change', updateTotals);
            installationCheckbox.addEventListener('change', updateTotals);

            // Инициализация при загрузке страницы
            updateTotals();
        });
         // --- Конец скрипта для пересчета стоимости ---
    </script>




    <!-- Checkout Section End -->

    <!-- Footer Section Start -->
    <footer class="section footer-section">
        <div class="footer-top bg-name-bright section-padding">
            <div class="container">
                <div class="row m-b-n40">
                    <div class="col-12 col-sm-6 col-lg-3 m-b-40" data-aos="fade-up" data-aos-duration="1000">
                        <div class="single-footer-widget">
                            <h1 class="widget-title">О нас</h1>
                            <p class="desc-content">Мы — команда профессионалов, создающая качественные и стильные деревянные двери для вашего дома. Наши двери сочетают в себе надежность, элегантность и современные технологии. Узнайте больше о нашей миссии, ценностях и подходе к производству.</p>
                            <div class="widget-social justify-content-start m-b-n10">
                                <a title="Instagram" href="#/"><i class="icon-social-instagram"></i></a>
                                <a title="Skype" href="#/"><i class="icon-social-skype"></i></a>
                                <a title="Dribble" href="#/"><i class="icon-social-dribbble"></i></a>
                            </div>
                        </div>
                    </div>
                    <div class="col-12 col-sm-6 col-lg-3 m-b-40" data-aos="fade-up" data-aos-duration="1200">
                        <div class="single-footer-widget">
                            <h2 class="widget-title">Полезные ссылки</h2>
                            <ul class="widget-list">
                                <li><a href="#">Помощь & Обратная связь </a></li>
                                <li><a href="#">Возврат и Возмещение</a></li>
                                <li><a href="#">Правила и Условия</a></li>
                            </ul>
                        </div>
                    </div>
                    <div class="col-12 col-sm-6 col-lg-3 m-b-40" data-aos="fade-up" data-aos-duration="1400">
                        <div class="single-footer-widget">
                            <h2 class="widget-title">Помощь</h2>
                            <ul class="widget-list">
                                <!-- <li><a href="wishlist.html">Избранное</a></li> -->
                                <!-- <li><a href="contact.html">Отслеживание заказа</a></li> -->
                                <!-- <li><a href="contact.html">Возврат</a></li> -->
                            </ul>
                        </div>
                    </div>
                    <div class="col-12 col-sm-6 col-lg-3 m-b-40" data-aos="fade-up" data-aos-duration="1600">
                        <div class="single-footer-widget">
                            <h2 class="widget-title">Новостная рассылка</h2>
                            <div class="widget-body">
                                <p class="desc-content m-b-20">Подпишитесь на нашу рассылку и получите скидку 10% на первый заказ ..</p>
                                <div class="newsletter-form-wrap p-t-5">
                                    <form id="mc-form" class="mc-form">
                                        <input type="email" id="mc-email" class="form-control email-box" placeholder="demo@example.com" name="EMAIL">
                                        <button id="mc-submit" class="newsletter-btn" type="submit">Отправить</button>
                                    </form>
                                    <div class="mailchimp-alerts text-centre">
                                        <div class="mailchimp-submitting"></div>
                                        <div class="mailchimp-success text-success"></div>
                                        <div class="mailchimp-error text-danger"></div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <!-- Footer Top End -->

        <!-- Footer Bottom Start -->
        <div class="footer-bottom bg-name-light p-t-20 p-b-20">
            <div class="container">
                <div class="row align-items-center m-b-n20">
                    <div class="col-md-6 text-center text-md-start order-2 order-md-1 m-b-20">
                        <div class="copyright-content">
                            <p class="mb-0">© 2021 <strong>Amber </strong> Made with <i class="fa fa-heart text-danger"></i> by <a href="https://hasthemes.com/">HasThemes.</a></p>
                        </div>
                    </div>
                    <div class="col-md-6 text-center text-md-end order-1 order-md-2 m-b-20">
                        <div class="payment">
                            <a href="#/">
                                <img class="fit-image" src="assets/images/payment/payment_large.png" alt="Payment">
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <!-- Footer Bottom End -->
    </footer>
    <!-- Footer Section End -->

    <!-- Modal Start  -->
    <div class="modalquickview modal fade" id="quick-view" tabindex="-1" aria-labelledby="quick-view" role="dialog" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <button class="btn close" data-bs-dismiss="modal">×</button>
                <div class="row">
                    <div class="col-md-6 col-12">

                        <!-- Product Details Image Start -->
                        <div class="modal-product-carousel">

                            <!-- Single Product Image Start -->
                            <div class="swiper-container">
                                <div class="swiper-wrapper">
                                    <a class="swiper-slide" href="#">
                                        <img class="w-100" src="assets/images/products/large-product/1.png" alt="Product">
                                    </a>
                                    <a class="swiper-slide" href="#">
                                        <img class="w-100" src="assets/images/products/large-product/2.png" alt="Product">
                                    </a>
                                    <a class="swiper-slide" href="#">
                                        <img class="w-100" src="assets/images/products/large-product/3.png" alt="Product">
                                    </a>
                                    <a class="swiper-slide" href="#">
                                        <img class="w-100" src="assets/images/products/large-product/4.png" alt="Product">
                                    </a>
                                    <a class="swiper-slide" href="#">
                                        <img class="w-100" src="assets/images/products/large-product/5.png" alt="Product">
                                    </a>
                                </div>

                                <!-- Swiper Pagination Start -->
                                <!-- <div class="swiper-pagination d-md-none"></div> -->
                                <!-- Swiper Pagination End -->

                                <!-- Next Previous Button Start -->
                                <div class="swiper-product-button-next swiper-button-next"><i class="ti-arrow-right"></i></div>
                                <div class="swiper-product-button-prev swiper-button-prev"><i class="ti-arrow-left"></i></div>
                                <!-- Next Previous Button End -->
                            </div>
                            <!-- Single Product Image End -->

                        </div>
                        <!-- Product Details Image End -->

                    </div>
                    <div class="col-md-6 col-12 overflow-hidden position-relative">

                        <!-- Product Summery Start -->
                        <div class="product-summery position-relative">

                            <!-- Product Head Start -->
                            <div class="product-head m-b-15">
                                <h2 class="product-title">Single Product Slider</h2>
                            </div>
                            <!-- Product Head End -->

                            <!-- Rating Start -->
                            <span class="rating justify-content-start m-b-10">
                                <i class="fa fa-star"></i>
                                <i class="fa fa-star"></i>
                                <i class="fa fa-star"></i>
                                <i class="fa fa-star-half-o"></i>
                                <i class="fa fa-star-o"></i>
                            </span>
                            <!-- Rating End -->

                            <!-- Price Box Start -->
                            <div class="price-box m-b-10">
                                <span class="regular-price">$70.00</span>
                                <span class="old-price"><del>$85.00</del></span>
                            </div>
                            <!-- Price Box End -->

                            <!-- SKU Start -->
                            <div class="sku m-b-15">
                                <span>SKU: 12345</span>
                            </div>
                            <!-- SKU End -->

                            <!-- Product Inventory Start -->
                            <div class="product-inventroy m-b-15">
                                <span class="inventroy-title"> <strong>Availability:</strong></span>
                                <span class="inventory-varient">12 Left in Stock</span>
                            </div>
                            <!-- Product Inventory End -->

                            <!-- Description Start -->
                            <p class="desc-content m-b-25">There are many variations of passages of Lorem Ipsum available, but the majority have suffered alteration in some form, by injected humour, or randomised words which don't look even slightly believable.</p>
                            <!-- Description End -->

                            <!-- Quantity Start -->
                            <div class="quantity d-flex align-items-center justify-content-start m-b-25">
                                <span class="m-r-10"><strong>Qty: </strong></span>
                                <div class="cart-plus-minus">
                                    <input class="cart-plus-minus-box" value="1" type="text">
                                    <div class="dec qtybutton"></div>
                                    <div class="inc qtybutton"></div>
                                </div>
                            </div>
                            <!-- Quantity End -->

                            <!-- Cart Button Start -->
                            <div class="cart-btn action-btn m-b-30">
                                <div class="action-cart-btn-wrapper d-flex justify-content-start">
                                    <div class="add-to_cart">
                                        <a class="btn btn-primary btn-hover-dark rounded-0" href="cart.html">Add to cart</a>
                                    </div>
                                    <a href="wishlist.html" title="Wishlist" class="action"><i class="ti-heart"></i></a>
                                </div>
                            </div>
                            <!-- Cart Button End -->

                            <!-- Social Shear Start -->
                            <div class="social-share">
                                <div class="widget-social justify-content-center m-b-30">
                                    <a title="Twitter" href="#/"><i class="icon-social-twitter"></i></a>
                                    <a title="Instagram" href="#/"><i class="icon-social-instagram"></i></a>
                                    <a title="Linkedin" href="#/"><i class="icon-social-linkedin"></i></a>
                                    <a title="Skype" href="#/"><i class="icon-social-skype"></i></a>
                                    <a title="Dribble" href="#/"><i class="icon-social-dribbble"></i></a>
                                </div>
                            </div>
                            <!-- Social Shear End -->

                            <!-- Payment Option Start -->
                            <div class="payment-option m-t-20 d-flex justify-content-start">
                                <span><strong>Payment: </strong></span>
                                <a href="#">
                                    <img class="fit-image m-l-5" src="assets/images/payment/payment_large.png" alt="Payment Option Image">
                                </a>
                            </div>
                            <!-- Payment Option End -->

                        </div>
                        <!-- Product Summery End -->

                    </div>
                </div>
            </div>
        </div>
    </div>
    <!-- Modal End  -->

    <!-- Scroll Top Start -->
    <a href="#" class="scroll-top show" id="scroll-top">
        <i class="arrow-top ti-angle-double-up"></i>
        <i class="arrow-bottom ti-angle-double-up"></i>
    </a>
    <!-- Scroll Top End -->

    <!-- Mobile Menu Start -->
    <div class="mobile-menu-wrapper">
        <div class="offcanvas-overlay"></div>

        <!-- Mobile Menu Inner Start -->
        <div class="mobile-menu-inner">

            <!-- Button Close Start -->
            <div class="offcanvas-btn-close">
                <i class="fa fa-times"></i>
            </div>
            <!-- Button Close End -->

            <!-- Mobile Menu Inner Wrapper Start -->
            <div class="mobile-menu-inner-wrapper">
                <!-- Mobile Menu Search Box Start -->
                <div class="search-box-offcanvas">
                    <form>
                        <input class="search-input-offcanvas" type="text" placeholder="Search product...">
                        <button class="search-btn"><i class="icon-magnifier"></i></button>
                    </form>
                </div>
                <!-- Mobile Menu Search Box End -->

                <!-- Mobile Menu Start -->
                <div class="mobile-navigation">
                    <nav>
                        <ul class="mobile-menu">
                            <li class="has-children">
                                <a href="#">Home <i class="fa fa-angle-down"></i></a>
                                <ul class="dropdown">
                                    <li><a href="index.html">Home One</a></li>
                                    <li><a href="index-2.html">Home Two</a></li>
                                    <li><a href="index-3.html">Home Three</a></li>
                                    <li><a href="index-4.html">Home Four</a></li>
                                </ul>
                            </li>
                            <li class="has-children">
                                <a href="#">Shop <i class="fa fa-angle-down" aria-hidden="true"></i></a>
                                <ul class="dropdown">
                                    <li><a href="shop.html">Shop Grid</a></li>
                                    <li><a href="shop-left-sidebar.html">Shop Left Sidebar</a></li>
                                    <li><a href="shop-right-sidebar.html">Shop Right Sidebar</a></li>
                                    <li><a href="shop-list-fullwidth.html">Shop List Fullwidth</a></li>
                                    <li><a href="shop-list-left-sidebar.html">Shop List Left Sidebar</a></li>
                                    <li><a href="shop-list-right-sidebar.html">Shop List Right Sidebar</a></li>
                                    <li><a href="wishlist.html">Wishlist</a></li>
                                    <li><a href="cart.html">Shopping Cart</a></li>
                                    <li><a href="checkout.html">Checkout</a></li>
                                    <li><a href="compare.html">Compare</a></li>
                                </ul>
                            </li>
                            <li class="has-children">
                                <a href="#">Product <i class="fa fa-angle-down" aria-hidden="true"></i></a>
                                <ul class="dropdown">
                                    <li><a href="single-product.html">Single Product</a></li>
                                    <li><a href="single-product-sale.html">Single Product Sale</a></li>
                                    <li><a href="single-product-group.html">Single Product Group</a></li>
                                    <li><a href="single-product-normal.html">Single Product Normal</a></li>
                                    <li><a href="single-product-affiliate.html">Single Product Affiliate</a></li>
                                    <li><a href="single-product-slider.html">Single Product Slider</a></li>
                                </ul>
                            </li>
                            <li class="has-children">
                                <a href="#">Pages <i class="fa fa-angle-down" aria-hidden="true"></i></a>
                                <ul class="dropdown">
                                    <li><a href="about.html">About Us</a></li>
                                    <li><a href="contact.html">Contact</a></li>
                                    <li><a href="faq.html">Faq</a></li>
                                    <li><a href="error-404.html">Error 404</a></li>
                                    <li><a href="my-account.php">My Account</a></li>
                                    <li><a href="login.html">Login | Register</a></li>
                                </ul>
                            </li>
                            <li class="has-children">
                                <a href="#">Blog <i class="fa fa-angle-down" aria-hidden="true"></i></a>
                                <ul class="dropdown">
                                    <li><a href="blog.html">Blog</a></li>
                                    <li><a href="blog-left-sidebar.html">Blog Left Sidebar</a></li>
                                    <li><a href="blog-right-sidebar.html">Blog Right Sidebar</a></li>
                                    <li><a href="blog-details.html">Blog Details</a></li>
                                    <li><a href="blog-details-sidebar.html">Blog Details Sidebar</a></li>
                                </ul>
                            </li>
                            <li><a href="about.html">About</a></li>
                            <li><a href="contact.html">Contact</a></li>
                        </ul>
                    </nav>
                </div>
                <!-- Mobile Menu End -->

                <!-- Language, Currency & Link Start -->
                <div class="offcanvas-lag-curr m-b-30">
                    <div class="header-top-lan-curr-link">
                        <div class="header-top-lan dropdown">
                            <h4 class="title">Language:</h4>
                            <button class="dropdown-toggle" data-bs-toggle="dropdown">English <i class="fa fa-angle-down"></i></button>
                            <ul class="dropdown-menu dropdown-menu-right">
                                <li><a class="dropdown-item" href="#">English</a></li>
                                <li><a class="dropdown-item" href="#">Japanese</a></li>
                                <li><a class="dropdown-item" href="#">Arabic</a></li>
                                <li><a class="dropdown-item" href="#">Romanian</a></li>
                            </ul>
                        </div>
                        <div class="header-top-curr dropdown">
                            <h4 class="title">Currency:</h4>
                            <button class="dropdown-toggle" data-bs-toggle="dropdown">USD <i class="fa fa-angle-down"></i></button>
                            <ul class="dropdown-menu dropdown-menu-right">
                                <li><a class="dropdown-item" href="#">USD</a></li>
                                <li><a class="dropdown-item" href="#">Pound</a></li>
                            </ul>
                        </div>
                    </div>
                </div>
                <!-- Language, Currency & Link End -->

                <!-- Contact Links/Social Links Start -->
                <div class="mt-auto bottom-0">

                    <!-- Contact Links Start -->
                    <ul class="contact-links">
                        <li><i class="fa fa-phone"></i><a href="#"> +012 3456 789</a></li>
                        <li><i class="fa fa-envelope-o"></i><a href="#"> info@example.com</a></li>
                        <li><i class="fa fa-clock-o"></i> <span>Monday - Sunday 9.00 - 18.00</span> </li>
                    </ul>
                    <!-- Contact Links End -->

                    <!-- Social Widget Start -->
                    <div class="widget-social">
                        <a title="Facebook" href="#"><i class="fa fa-facebook-f"></i></a>
                        <a title="Twitter" href="#"><i class="fa fa-twitter"></i></a>
                        <a title="Linkedin" href="#"><i class="fa fa-linkedin"></i></a>
                        <a title="Youtube" href="#"><i class="fa fa-youtube"></i></a>
                        <a title="Vimeo" href="#"><i class="fa fa-vimeo"></i></a>
                    </div>
                    <!-- Social Widget Ende -->
                </div>
                <!-- Contact Links/Social Links End -->
            </div>
            <!-- Mobile Menu Inner Wrapper End -->

        </div>
        <!-- Mobile Menu Inner End -->
    </div>
    <!-- Mobile Menu End -->

    <!-- Global Vendor, plugins JS -->

    <!-- Vendor JS -->


    <!-- 
    <script src="assets/js/vendor/popper.min.js"></script>
    <script src="assets/js/vendor/bootstrap.min.js"></script>
    <script src="assets/js/vendor/jquery-3.6.0.min.js"></script>
    <script src="assets/js/vendor/jquery-migrate-3.3.2.min.js"></script>
    <script src="assets/js/vendor/modernizr-3.11.2.min.js"></script>   
    -->


    <!-- Plugins JS -->


    <!-- 
    <script src="assets/js/plugins/aos.min.js"></script>
    <script src="assets/js/plugins/jquery.ajaxchimp.min.js"></script>
    <script src="assets/js/plugins/jquery-ui.min.js"></script>
    <script src="assets/js/plugins/nice-select.min.js"></script>
    <script src="assets/js/plugins/swiper-bundle.min.js"></script>
    <script src="assets/js/plugins/countdown.min.js"></script>
    <script src="assets/js/plugins/lightgallery-all.min.js"></script>  
    -->


    <!-- Use the minified version files listed below for better performance and remove the files listed above -->

    <script src="assets/js/vendor.min.js"></script>
    <script src="assets/js/plugins.min.js"></script>

    <!--Main JS-->
    <script src="assets/js/main.js"></script>


    <script src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.6.0/jquery.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jquery.inputmask/5.0.7/jquery.inputmask.min.js"></script>
    <script>
        $(document).ready(function() {
            $("#phone").inputmask({
                mask: "+7(999) 999-99-99",
                showMaskOnHover: false, // Маска не появляется при наведении
                placeholder: "_", // Символы-заполнители
                clearIncomplete: true // Очистка поля при неполном вводе
            });
        });
    </script>
</body>

</html>