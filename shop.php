<?php
session_start();

// --- Начало блока записи статистики ---
require_once __DIR__ . '/includes/db.php'; // Путь к db.php от текущего файла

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


// Инициализируем корзину, если она еще не существует
if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Amber - Pet Care Bootstrap 5 Template</title>

    <!-- Favicons -->
    <link rel="shortcut icon" href="assets/images/favicon.ico">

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

    <link rel="stylesheet" href="assets/css/style.css" />

    <!-- Use the minified version files listed below for better performance and remove the files listed above -->


    <link rel="stylesheet" href="assets/css/vendor/vendor.min.css">
    <link rel="stylesheet" href="assets/css/plugins/plugins.min.css">
    <link rel="stylesheet" href="assets/css/style.min.css">


    <style>
        .product-container {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
            gap: 30px;
            padding: 30px;
        }

        .product-wrapper {
            background: #fff;
            border-radius: 15px;
            overflow: hidden;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            transition: transform 0.3s ease, box-shadow 0.3s ease;
        }

        .product-wrapper:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 25px rgba(0,0,0,0.15);
        }

        .product-wrapper .thumb {
            position: relative;
            overflow: hidden;
            /* Убираем фиксированную высоту */
            /* height: 250px; */ 
        }

        .product-wrapper .thumb img {
            width: 100%;
            height: auto; /* Позволяем высоте подстраиваться */
            object-fit: cover;
            transition: transform 0.5s ease;
            display: block; /* Убираем лишнее пространство под изображением */
        }

        .product-wrapper:hover .thumb img {
            transform: scale(1.05);
        }

        .product-wrapper .content {
            padding: 20px;
        }

        .product-wrapper .title {
            font-size: 18px;
            font-weight: 600;
            margin-bottom: 10px;
            color: #333;
        }

        .product-wrapper .price {
            font-size: 20px;
            font-weight: 700;
            color: #2c3e50;
            margin-bottom: 15px;
        }

        .product-wrapper .old {
            text-decoration: line-through;
            color: #95a5a6;
            font-size: 16px;
            margin-left: 10px;
        }

        .product-wrapper .rating {
            display: flex;
            align-items: center;
            margin-bottom: 15px;
        }

        .product-wrapper .rating i {
            color: #f1c40f;
            margin-right: 2px;
        }

        .action-wrapper {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-top: 15px;
            padding-top: 15px;
            border-top: 1px solid #eee;
        }

        /* Updated Action Button Styles */
        .action-wrapper .action {
            /* display: flex; */ /* Already flex from parent? Check rendering */
            align-items: center;
            justify-content: center;
           /* width: 40px; */ /* Remove fixed width */
           /* height: 40px; */ /* Remove fixed height */
            padding: 8px 15px; /* Add padding */
            /* border-radius: 50%; */ /* Remove circular border */
            border-radius: 8px; /* Add slight rounding */
            background: #f8f9fa;
            color: #7f8c8d; /* Default icon color */
            border: 1px solid #e9ecef; /* Add a light border */
            transition: all 0.3s ease;
            font-size: 1rem; /* Ensure icon size is reasonable */
            cursor: pointer;
        }

        .action-wrapper .action:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 10px rgba(0,0,0,0.1);
        }

        /* Specific Hover/Active States */
        .action-wrapper .action.cart:hover {
            background: #2c3e50; /* Dark blue-grey */
            border-color: #2c3e50;
            color: #fff;
        }

        .action-wrapper .action.wishlist:hover,
        .action-wrapper .action.wishlist.active /* Add active class if needed */
        {
            background: #e74c3c; /* Red */
            border-color: #e74c3c;
            color: #fff;
        }

        /* If wishlist active state needs to be persisted via a class */
        .action-wrapper .action.wishlist.active {
             background: #e74c3c;
             border-color: #e74c3c;
             color: #fff;
        }

        .review-count {
            font-size: 14px;
            color: #7f8c8d;
            margin-left: 5px;
        }

        /* Стили для модального окна */
        .modal-product-image {
            border-radius: 10px;
            overflow: hidden;
            margin-bottom: 20px;
        }

        .modal-product-image img {
            width: 100%;
            height: auto;
            object-fit: cover;
        }

        .product-summery {
            padding: 20px;
        }

        .product-title {
            font-size: 24px;
            font-weight: 700;
            color: #2c3e50;
            margin-bottom: 15px;
        }

        .rating-stars {
            display: flex;
            align-items: center;
            margin-bottom: 15px;
        }

        .rating-stars i {
            color: #f1c40f;
            margin-right: 2px;
        }

        .price-box {
            font-size: 24px;
            font-weight: 700;
            color: #2c3e50;
            margin-bottom: 20px;
        }

        .product-description {
            color: #7f8c8d;
            line-height: 1.6;
            margin-bottom: 25px;
        }

        .cart-btn {
            margin-bottom: 25px;
        }

        .btn-primary {
            background: #2c3e50;
            border: none;
            padding: 12px 25px;
            font-weight: 600;
            transition: all 0.3s ease;
        }

        .btn-primary:hover {
            background: #34495e;
            transform: translateY(-2px);
        }

        .review-form-wrapper {
            background: #f8f9fa;
            padding: 20px;
            border-radius: 10px;
            margin-bottom: 25px;
        }

        .star-rating {
            display: flex;
            flex-direction: row-reverse;
            justify-content: flex-end;
            margin-bottom: 15px;
        }

        .star-rating input {
            display: none;
        }

        .star-rating label {
            font-size: 24px;
            color: #ddd;
            cursor: pointer;
            transition: color 0.3s ease;
        }

        .star-rating label:hover,
        .star-rating label:hover ~ label,
        .star-rating input:checked ~ label {
            color: #f1c40f;
        }

        .review-item {
            background: #f8f9fa;
            padding: 15px;
            border-radius: 10px;
            margin-bottom: 15px;
        }

        .review-author {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 10px;
        }

        .review-author strong {
            color: #2c3e50;
        }

        .review-text {
            color: #7f8c8d;
            line-height: 1.6;
        }

        .reviews-list {
            max-height: 400px;
            overflow-y: auto;
            padding-right: 10px;
        }

        .reviews-list::-webkit-scrollbar {
            width: 6px;
        }

        .reviews-list::-webkit-scrollbar-track {
            background: #f1f1f1;
            border-radius: 3px;
        }

        .reviews-list::-webkit-scrollbar-thumb {
            background: #bdc3c7;
            border-radius: 3px;
        }

        .reviews-list::-webkit-scrollbar-thumb:hover {
            background: #95a5a6;
        }

        /* Collection Title Style */
        .collection-title {
            font-size: 1.8rem;
            font-weight: 600;
            color: #333;
            margin-top: 40px;
            margin-bottom: 20px;
            padding-bottom: 10px;
            border-bottom: 2px solid #eee;
            clear: both; /* Ensure it starts on a new line */
        }
    </style>

</head>

<body>
    <!-- Header Section Start -->
    <div class="header section">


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
                                        <a href="index.php">Главная</a>
                                    </li>

                                    <li class="has-children position-static">
                                        <a href="#">Магазин</a>
                                        <ul class="mega-menu">
                                            <li class="mega-menu-col">
                                                <h4 class="mega-menu-title">Магазин</h4>
                                                <ul class="m-b-n10">
                                                    <li><a href="shop.php">Все продукты</a></li>
                                                    <li><a href="shop.php">Двери</a></li>
                                                </ul>
                                            </li>
                                            <li class="mega-menu-col">
                                                <h4 class="mega-menu-title">Другие страницы</h4>
                                                <ul class="m-b-n10">
                                                    <li><a href="my-account.php">Аккаунт</a></li>
                                                    <li><a href="login.html">Вход | Регистрация</a></li>
                                                    <!-- <li><a href="wishlist.html">Избранное</a></li> -->
                                                    <!-- <li><a href="cart.html">Корзина</a></li> -->
                                                </ul>
                                            </li>

                                        </ul>
                                    </li>

                                    <li><a href="about.php">О нас</a></li>
                                    <li><a href="contact.php">Контакты</a></li>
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
                                        <input type="text" class="header-search-input" placeholder="Поиск">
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
                                            <!-- Контент корзины будет загружен через AJAX -->
                                        </div>
                                    </div>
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
                        <h2 class="breadcrumb-title">Магазин</h2>
                        <ul>
                            <li><a href="index.html">Главная</a></li>
                            <li>Магазин</li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <!-- Breadcrumb Area End -->

    <!-- Shop Section Start -->
    <div class="section section-margin">
        <div class="container">
            <div class="row">
                <div class="col-12">

                    <!--shop toolbar start-->
                    <div class="shop_toolbar_wrapper flex-column flex-md-row p-2 m-b-40 border">
                        <!-- Shop Top Bar Left start -->
                        <div class="shop-top-bar-left">
                            <div class="shop_toolbar_btn">
                                <button data-role="grid_4" type="button" class="active btn-grid-4" title="Grid"><i class="ti-layout-grid4-alt"></i></button>
                                <!-- <button data-role="grid_list" type="button" class="btn-list" title="List"><i class="ti-align-justify"></i></button> -->
                            </div>
                        </div>
                        <!-- Shop Top Bar Left end -->

                        <!-- Shopt Top Bar Right Start -->
                        <div class="shop-top-bar-right">
                            <h4 class="title m-r-10">Сортировка: </h4>
                            <div class="shop-short-by">
                                <select class="nice-select" aria-label=".form-select-sm example" onchange="window.location.href=this.value;">
                                    <option value="shop.php?sort=default" selected>Сортировка</option>
                                    <option value="shop.php?sort=default">Сортировка по умолчанию</option>
                                    <option value="shop.php?sort=price_asc">Сортировка по цене (возрастание)</option>
                                    <option value="shop.php?sort=price_desc">Сортировка по цене (убывание)</option>
                                </select>
                            </div>
                        </div>
                        <!-- Shopt Top Bar Right End -->
                    </div>
                    <!--shop toolbar end-->

                    <!-- Shop Wrapper Start -->
                    <?php
                    // Подключаем файл с базой данных
                    require_once 'includes/db.php';

                    // Получаем параметр сортировки из URL
                    $sortOrder = isset($_GET['sort']) ? $_GET['sort'] : 'default';  // По умолчанию сортировка не задана

                    // SQL-запрос для получения всех продуктов с сортировкой
                    $sql = "SELECT p.*, COALESCE(AVG(r.rating), 0) as avg_rating, COUNT(r.id) as review_count 
                           FROM products p 
                           LEFT JOIN reviews r ON p.id = r.product_id 
                           GROUP BY p.id"; // Начальный запрос

                    // Проверяем, если выбрана сортировка по цене
                    if ($sortOrder == 'price_asc') {
                        $sql .= " ORDER BY price ASC";  // Сортировка по цене по возрастанию
                    } elseif ($sortOrder == 'price_desc') {
                        $sql .= " ORDER BY price DESC";  // Сортировка по цене по убыванию
                    } else {
                         $sql .= " ORDER BY name ASC"; // Default sort by name if not price
                    }

                    // Выполнение запроса
                    $result = $conn->query($sql);
                    $products = $result ? $result->fetch_all(MYSQLI_ASSOC) : [];

                    // Проверяем, есть ли результаты вообще
                    if (!empty($products)) {

                        // *** Начало группировки по коллекциям (логика из managerPage/products.php) ***
                        $collections = [
                            'Классика' => [],
                            'Модерн' => [],
                            'Лофт' => [],
                            'Эко-стиль' => []
                        ];
                        $collectionNames = array_keys($collections);
                        $numCollections = count($collectionNames);

                        foreach ($products as $index => $product) {
                            // Простое распределение по коллекциям 
                            $collectionIndex = $index % $numCollections;
                            $collectionName = $collectionNames[$collectionIndex];
                            $collections[$collectionName][] = $product; // Используем $product вместо $row
                        }
                         // *** Конец группировки по коллекциям ***

                         // *** Начало вывода по коллекциям ***
                         foreach ($collections as $collectionName => $collectionProducts) {
                             if (!empty($collectionProducts)) {
                                 // Выводим заголовок коллекции
                                 echo '<h3 class="collection-title">Коллекция "' . htmlspecialchars($collectionName) . '"</h3>';
                                 // Контейнер для товаров этой коллекции
                                 echo '<div class="product-container">';

                                 // Выводим продукты из текущей коллекции
                                 foreach ($collectionProducts as $row) { // Теперь $row это элемент из $collectionProducts
                                     // Получаем бинарные данные изображения
                                     $imgData = $row['img'];
                                     $base64Img = base64_encode($imgData);
                                     $finfo = finfo_open(FILEINFO_MIME_TYPE);
                                     $mimeType = finfo_buffer($finfo, $imgData);
                                     finfo_close($finfo);
                                     $imgSrc = 'data:' . $mimeType . ';base64,' . $base64Img;

                                     // Выводим карточку товара (код остается прежним, но внутри цикла по $collectionProducts)
                                     echo '<div class="product-wrapper">';
                                     echo '<a href="product.php?id=' . $row['id'] . '" class="product-link">';
                                     echo '<div class="product">';
                                     echo '<div class="thumb">';
                                     echo '<img class="fit-image" src="' . $imgSrc . '" alt="Product" />';
                                     echo '</div>';
                                     echo '<div class="content">';
                                     echo '<h5 class="title">' . htmlspecialchars($row['name']) . '</h5>';
                                     echo '<span class="rating">';
                                     $rating = round($row['avg_rating']);
                                     for ($i = 1; $i <= 5; $i++) {
                                         echo '<i class="fa fa-star' . ($i <= $rating ? '' : '-o') . '"></i>';
                                     }
                                     echo ' <span class="review-count">(' . $row['review_count'] . ')</span>';
                                     echo '</span>';
                                     echo '<span class="price">';
                                     echo '<span class="new">' . htmlspecialchars($row['price']) . '₽</span>';
                                     echo '</span>';
                                     echo '<div class="action-wrapper">';
                                     echo '<button type="button" class="action cart" title="В корзину" data-id="' . htmlspecialchars($row["id"]) . '" data-name="' . htmlspecialchars($row["name"]) . '" data-price="' . htmlspecialchars($row["price"]) . '"><i class="ti-shopping-cart"></i> В корзину</button>';
                                     echo '<button type="button" class="action wishlist" title="В избранное" data-id="' . htmlspecialchars($row["id"]) . '"><i class="ti-heart"></i> В избранное</button>';
                                     echo '</div>';
                                     echo '</div>';
                                     echo '</div>';
                                     echo '</a>';
                                     echo '</div>';
                                 }
                                 echo '</div>'; // Закрываем product-container для коллекции
                             }
                         }
                         // *** Конец вывода по коллекциям ***
                    } else {
                        echo "<div class='alert alert-info text-center'>Нет доступных продуктов</div>";
                    }

                    // Закрытие соединения
                    $conn->close();
                    ?>

                </div>

                <!-- Shop Wrapper End -->

                <!--shop toolbar start-->
                <!-- <div class="shop_toolbar_wrapper justify-content-center m-t-50">
                        <div class="shop-top-bar-right">
                            <nav>
                                <ul class="pagination">
                                    <li class="page-item"><a class="page-link active" href="#/">1</a></li>
                                    <li class="page-item"><a class="page-link" href="#/">2</a></li>
                                    <li class="page-item"><a class="page-link" href="#/">3</a></li>
                                    <li class="page-item">
                                        <a class="page-link rounded-0" href="#/" aria-label="Next">
                                            <span aria-hidden="true">&raquo;</span>
                                        </a>
                                    </li>
                                </ul>
                            </nav>
                        </div>
                    </div> -->
                <!--shop toolbar end-->

            </div>
        </div>
    </div>
    </div>



    <!-- Shop Section End -->

    <!-- Footer Section Start -->
    <footer class="section footer-section">
        <!-- Footer Top Start -->
        <div class="footer-top bg-name-bright section-padding">
            <div class="container">
                <div class="row m-b-n40">
                    <div class="col-12 col-sm-6 col-lg-3 m-b-40" data-aos="fade-up" data-aos-duration="1000">
                        <div class="single-footer-widget">
                            <h1 class="widget-title">О нас</h1>
                            <p class="desc-content">Мы — команда профессионалов, создающая качественные и стильные деревянные двери для вашего дома. Наши двери сочетают в себе надежность, элегантность и современные технологии. Узнайте больше о нашей миссии, ценностях и подходе к производству.</p>
                            <!-- Soclial Link Start -->
                            <div class="widget-social justify-content-start m-b-n10">
                                <a title="Instagram" href="#/"><i class="icon-social-instagram"></i></a>
                                <a title="Skype" href="#/"><i class="icon-social-skype"></i></a>
                                <a title="Dribble" href="#/"><i class="icon-social-dribbble"></i></a>
                            </div>
                            <!-- Social Link End -->
                        </div>
                    </div>
                    <div class="col-12 col-sm-6 col-lg-3 m-b-40" data-aos="fade-up" data-aos-duration="1200">
                        <div class="single-footer-widget">
                            <h2 class="widget-title">Полезные ссылки</h2>
                            <ul class="widget-list">
                                <li><a href="feedback.html">Помощь & Обратная связь </a></li>
                                <li><a href="back.html">Возврат и Возмещение</a></li>
                                <li><a href="contact.php">Правила и Условия</a></li>
                            </ul>
                        </div>
                    </div>
                    <div class="col-12 col-sm-6 col-lg-3 m-b-40" data-aos="fade-up" data-aos-duration="1400">
                        <div class="single-footer-widget">
                            <h2 class="widget-title">Помощь</h2>
                            <ul class="widget-list">
                                <li><a href="wishlist.html">Избранное</a></li>
                                <li><a href="contact.php">Отслеживание заказа</a></li>
                                <li><a href="contact.php">Возврат</a></li>
                            </ul>
                        </div>
                    </div>
                    <div class="col-12 col-sm-6 col-lg-3 m-b-40" data-aos="fade-up" data-aos-duration="1600">
                        <div class="single-footer-widget">
                            <h2 class="widget-title">Новостная рассылка</h2>
                            <div class="widget-body">
                                <p class="desc-content m-b-20">Подпишитесь на нашу рассылку и получите скидку 10% на первый заказ ..</p>
                                <!-- Newsletter Form Start -->
                                <div class="newsletter-form-wrap p-t-5">
                                    <form id="mc-form" class="mc-form">
                                        <input type="email" id="mc-email" class="form-control email-box" placeholder="demo@example.com" name="EMAIL">
                                        <button id="mc-submit" class="newsletter-btn" type="submit">Отправить</button>
                                    </form>
                                    <!-- mailchimp-alerts Start -->
                                    <div class="mailchimp-alerts text-centre">
                                        <div class="mailchimp-submitting"></div><!-- mailchimp-submitting end -->
                                        <div class="mailchimp-success text-success"></div><!-- mailchimp-success end -->
                                        <div class="mailchimp-error text-danger"></div><!-- mailchimp-error end -->
                                    </div>
                                    <!-- mailchimp-alerts end -->
                                </div>
                                <!-- Newsletter Form End -->
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <!-- Footer Top End -->


    </footer>
    <!-- Footer Section End -->

    <!-- Modal Start  -->
    <div class="modalquickview modal fade" id="quick-view" tabindex="-1" aria-labelledby="quick-view" role="dialog" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <div class="modal-content">
                <button class="btn close" data-bs-dismiss="modal">×</button>
                <div class="row">
                    <div class="col-md-6 col-12">
                        <!-- Product Details Image Start -->
                        <div class="modal-product-image">
                            <img id="modal-product-image" class="w-100" src="" alt="Product">
                        </div>
                        <!-- Product Details Image End -->
                    </div>
                    <div class="col-md-6 col-12 overflow-hidden position-relative">
                        <!-- Product Summery Start -->
                        <div class="product-summery position-relative">
                            <div class="product-head m-b-15">
                                <h2 class="product-title" id="modal-product-title"></h2>
                            </div>
                            
                            <div class="rating-stars m-b-10">
                                <div id="modal-product-rating"></div>
                                <span id="modal-product-rating-count" class="ml-2"></span>
                            </div>

                            <div class="price-box m-b-10">
                                <span class="regular-price" id="modal-product-price"></span>
                            </div>

                            <div class="product-description m-b-25">
                                <p id="modal-product-description"></p>
                            </div>

                            <!-- Кнопки действий -->
                            <div class="cart-btn action-btn m-b-30">
                                <div class="action-cart-btn-wrapper d-flex">
                                    <div class="add-to_cart">
                                        <button class="btn btn-primary btn-hover-dark rounded-0" id="modal-add-to-cart">
                                            В корзину
                                        </button>
                                    </div>
                                    <button class="action wishlist ml-2" id="modal-add-to-wishlist">
                                        <i class="ti-heart"></i>
                                    </button>
                                </div>
                            </div>

                            <!-- Отзывы -->
                            <div class="product-reviews">
                                <h4>Отзывы</h4>
                                <?php if (isset($_SESSION['user_id'])): ?>
                                <div class="review-form-wrapper m-b-20">
                                    <form id="modalReviewForm">
                                        <input type="hidden" id="modal-product-id" name="product_id">
                                        <div class="form-group">
                                            <label>Ваша оценка:</label>
                                            <div class="star-rating">
                                                <?php for($i = 5; $i >= 1; $i--): ?>
                                                <input type="radio" id="modalStar<?= $i ?>" name="rating" value="<?= $i ?>" required>
                                                <label for="modalStar<?= $i ?>"></label>
                                                <?php endfor; ?>
                                            </div>
                                        </div>
                                        <div class="form-group mt-3">
                                            <textarea class="form-control" name="review" rows="2" placeholder="Ваш отзыв" required></textarea>
                                        </div>
                                        <button type="submit" class="btn btn-sm btn-primary mt-2">Отправить</button>
                                    </form>
                                </div>
                                <?php endif; ?>
                                <div id="modal-reviews-list" class="reviews-list"></div>
                            </div>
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
                                    <li><a href="about.php">About Us</a></li>
                                    <li><a href="contact.php">Contact</a></li>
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
                            <li><a href="about.php">About</a></li>
                            <li><a href="contact.php">Contact</a></li>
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


    <script>
        document.addEventListener("DOMContentLoaded", function() {
            // Загружаем корзину при загрузке страницы
            updateCart();
            
            // Показываем корзину при клике на иконку
            document.querySelector('.cart-visible').addEventListener('click', function(e) {
                e.preventDefault();
                window.location.href = 'cart.php';
            });
        });

        function updateCart() {
            fetch('get_cart.php')
                .then(response => response.text())
                .then(data => {
                    // Очищаем и обновляем содержимое корзины
                    document.getElementById('cart-content').innerHTML = data;

                    // Подсчитываем общее количество товаров
                    let total_items = 0;
                    const quantities = document.querySelectorAll('.cart-quantity strong');
                    quantities.forEach(q => {
                        total_items += parseInt(q.textContent);
                    });

                    // Обновляем счетчик товаров в корзине
                    document.querySelector('.header-action-num').textContent = total_items;
                });
        }
    </script>

    <!-- <script>
        window.onload = function() {
            updateCart();
        };

        function updateCart() {
            fetch('get_cart.php')
                .then(response => response.text())
                .then(data => {
                    document.querySelector('.cart-product-wrapper').innerHTML = data;
                });
        }
    </script> -->



    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Удаление товара из корзины
            document.querySelectorAll('.remove-item').forEach(button => {
                button.addEventListener('click', function(event) {
                    event.preventDefault();
                    let productId = this.getAttribute('data-id');

                    fetch('remove_item.php?id=' + productId)
                        .then(response => response.text())
                        .then(data => {
                            // Обновляем корзину
                            document.getElementById('cart-content').innerHTML = data;
                            updateCartCount(); // Обновляем счетчик после удаления товара
                        });
                });
            });

            // Очистить корзину
            document.querySelector('.clear-cart').addEventListener('click', function(event) {
                event.preventDefault();

                fetch('clear_cart.php')
                    .then(response => response.text())
                    .then(data => {
                        // Обновляем корзину
                        document.getElementById('cart-content').innerHTML = data;
                        updateCartCount(); // Обновляем счетчик после очистки корзины
                    });
            });
        });

        // Функция для обновления счетчика товаров в корзине
        function updateCartCount() {
            let cartCount = document.querySelectorAll('.cart-product-wrapper .cart-product-inner').length;
            document.querySelector('.header-action-num').textContent = cartCount;
        }
    </script>

    <script>
    // Обработчик для добавления в избранное
    document.querySelectorAll('.action.wishlist').forEach(button => {
        button.addEventListener('click', function(event) {
            event.preventDefault();
            
            // Получаем ID товара
            const productId = this.getAttribute('data-id');
            const heartIcon = this.querySelector('i.ti-heart');
            
            // Отправляем запрос на добавление в избранное
            fetch('add_to_wishlist.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({ product_id: productId })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    // Визуально показываем, что товар добавлен в избранное
                    heartIcon.style.color = '#ff0000';
                    alert('Товар добавлен в избранное');
                } else {
                    if (data.message === 'Товар уже в избранном') {
                        heartIcon.style.color = '#ff0000';
                    }
                    alert(data.message || 'Ошибка при добавлении в избранное');
                }
            })
            .catch(error => {
                console.error('Ошибка:', error);
                alert('Произошла ошибка при добавлении в избранное');
            });
        });
    });
    </script>

    <!-- Добавляем JavaScript для работы с модальным окном -->
    <script>
    function showProductModal(productId) {
        // Загружаем данные о товаре
        fetch('get_product_data.php?id=' + productId)
            .then(response => response.json())
            .then(data => {
                // Заполняем модальное окно данными
                document.getElementById('modal-product-image').src = data.image;
                document.getElementById('modal-product-title').textContent = data.name;
                document.getElementById('modal-product-price').textContent = '₽' + data.price;
                document.getElementById('modal-product-description').textContent = data.description || 'Описание отсутствует';
                document.getElementById('modal-product-id').value = productId;

                // Отображаем рейтинг
                const ratingHtml = Array(5).fill().map((_, i) => 
                    `<i class="fa fa-star${i < Math.round(data.rating) ? '' : '-o'}"></i>`
                ).join('');
                document.getElementById('modal-product-rating').innerHTML = ratingHtml;
                document.getElementById('modal-product-rating-count').textContent = 
                    `(${data.rating ? data.rating.toFixed(1) : '0'})`;

                // Отображаем отзывы
                const reviewsHtml = data.reviews.map(review => `
                    <div class="review-item">
                        <div class="rating-stars">
                            ${Array(5).fill().map((_, i) => 
                                `<i class="fa fa-star${i < review.rating ? '' : '-o'}"></i>`
                            ).join('')}
                        </div>
                        <p class="review-author">
                            <strong>${review.username || 'Анонимный пользователь'}</strong>
                            <small class="text-muted">${new Date(review.created_at).toLocaleDateString()}</small>
                        </p>
                        <p class="review-text">${review.review_text}</p>
                    </div>
                `).join('') || '<p>Пока нет отзывов о товаре.</p>';
                document.getElementById('modal-reviews-list').innerHTML = reviewsHtml;

                // Настраиваем кнопки действий
                const addToCartBtn = document.getElementById('modal-add-to-cart');
                addToCartBtn.onclick = () => {
                    $.post('add_to_cart.php', {
                        id: productId,
                        name: data.name,
                        price: data.price
                    }, function(response) {
                        alert('Товар добавлен в корзину');
                        updateCart();
                    });
                };

                const wishlistBtn = document.getElementById('modal-add-to-wishlist');
                wishlistBtn.onclick = () => {
                    fetch('add_to_wishlist.php', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json' },
                        body: JSON.stringify({ product_id: productId })
                    })
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            wishlistBtn.querySelector('i').style.color = '#ff0000';
                            alert('Товар добавлен в избранное');
                        } else {
                            alert(data.message || 'Ошибка при добавлении в избранное');
                        }
                    });
                };

                // Показываем модальное окно
                new bootstrap.Modal(document.getElementById('quick-view')).show();
            });
    }

    // Обработка отправки формы отзыва
    document.getElementById('modalReviewForm')?.addEventListener('submit', function(e) {
        e.preventDefault();
        
        $.post('add_review.php', $(this).serialize(), function(response) {
            if (response.success) {
                alert('Спасибо за ваш отзыв!');
                // Перезагружаем данные в модальном окне
                showProductModal(document.getElementById('modal-product-id').value);
            } else {
                alert(response.message || 'Произошла ошибка при отправке отзыва');
            }
        }, 'json');
    });
    </script>

    <script>
    // Предотвращение перехода по ссылке при клике на кнопки внутри карточки
    document.querySelectorAll('.product-link .action').forEach(button => {
        button.addEventListener('click', function(event) {
            event.preventDefault(); // Отменяем стандартное действие ссылки (переход)
            event.stopPropagation(); // Останавливаем всплытие события до родительской ссылки

            // Определяем, какая кнопка была нажата (корзина или избранное) 
            // и вызываем соответствующий обработчик (которые уже существуют выше)
            if (this.classList.contains('cart')) {
                // Логика добавления в корзину (скопирована из существующего обработчика)
                let productId = this.getAttribute('data-id');
                let productName = this.getAttribute('data-name');
                let productPrice = this.getAttribute('data-price');

                fetch('add_to_cart.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded'
                    },
                    body: 'id=' + productId + '&name=' + encodeURIComponent(productName) + '&price=' + productPrice
                })
                .then(response => response.text())
                .then(data => {
                    updateCart(); // Обновляем корзину
                    // Можно добавить уведомление для пользователя
                    alert('Товар добавлен в корзину!'); 
                })
                .catch(error => console.error('Ошибка добавления в корзину:', error));

            } else if (this.classList.contains('wishlist')) {
                // Логика добавления в избранное (скопирована из существующего обработчика)
                const productId = this.getAttribute('data-id');
                const heartIcon = this.querySelector('i.ti-heart');
                
                fetch('add_to_wishlist.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify({ product_id: productId })
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        heartIcon.style.color = '#ff0000';
                        alert('Товар добавлен в избранное');
                    } else {
                        if (data.message === 'Товар уже в избранном') {
                             heartIcon.style.color = '#ff0000'; // Убедимся что иконка красная
                        }
                        alert(data.message || 'Ошибка при добавлении в избранное');
                    }
                })
                .catch(error => {
                    console.error('Ошибка добавления в избранное:', error);
                    alert('Произошла ошибка при добавлении в избранное');
                });
            }
        });
    });
    </script>
</body>

</html>