<?php
session_start();

// Инициализируем корзину, если она еще не существует
if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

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
        // Ошибки выполнения игнорируем, чтобы не ломать сайт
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

ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
if (!isset($conn) || !$conn) {
    die('Нет соединения с БД');
}
$sql = "SELECT id, name, description, price, img FROM products WHERE is_special = 1 ORDER BY id DESC";
$result = $conn->query($sql);
if (!$result) {
    die('Ошибка SQL: ' . $conn->error);
}
echo '<!-- Найдено товаров: ' . $result->num_rows . ' -->';
?>

<!DOCTYPE html>
<html class="no-js" lang="ru">

<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="meta description">
    <title>Safira - Multipurpose eCommerce Bootstrap 5 Template</title>

    <!--=== Favicon ===-->
    <link rel="shortcut icon" href="assets/img/favicon.ico" type="image/x-icon" />

    <!-- Google fonts include -->
    <link href="https://fonts.googleapis.com/css?family=Rubik:300,300i,400,400i,500,500i,700,900" rel="stylesheet">

    <!-- All Vendor & plugins CSS includes -->
    <link href="assets/css/vendor.css" rel="stylesheet">
    <!-- Main Style CSS -->
    <link href="assets/css/style.css" rel="stylesheet">
    <!-- Custom Style CSS -->
    <link href="assets/css/custom.css" rel="stylesheet">

    <!--[if lt IE 9]>
    <script src="//oss.maxcdn.com/html5shiv/3.7.2/html5shiv.min.js"></script>
    <script src="//oss.maxcdn.com/respond/1.4.2/respond.min.js"></script>
    <![endif]-->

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

    <!-- Use the minified version files listed below for better performance and remove the files listed above -->
    <link rel="stylesheet" href="assets/css/vendor/vendor.min.css">
    <link rel="stylesheet" href="assets/css/plugins/plugins.min.css">
    <link rel="stylesheet" href="assets/css/style.min.css">

    <style>
        .product-card {
            border: 1px solid #ccc;
            padding: 15px;
            margin: 10px;
            width: 200px;
            display: inline-block;
            vertical-align: top;
            text-align: center;
        }

        /* Сразу скрываем корзину стилями */
        .header-cart-content {
            display: none !important;
            visibility: hidden !important;
            opacity: 0 !important;
        }

        .product-card img {
            width: 100%;
            height: auto;
        }

        .product-container {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 32px;
            justify-items: center;
            padding: 20px;
        }

        .product-wrapper {
            width: 100%;
            max-width: 320px;
            margin-bottom: 0;
            display: flex;
            flex-direction: column;
            height: 100%;
        }

        .product-wrapper .product {
            background-color: #fff;
            display: flex;
            flex-direction: column;
            height: 100%;
            justify-content: space-between;
            /* Контент внутри карточки будет выравниваться по высоте */
        }

        .product-wrapper .thumb {
            height: 700px;
            /* Устанавливаем высоту для картинок */
            overflow: hidden;
            /* Обрезаем лишнюю часть изображения, если оно не помещается */
        }

        .product-wrapper .thumb img {
            width: 100%;
            height: 700px;
            object-fit: cover;
        }

        .product-wrapper .content {
            padding: 15px;
            background: #fff;
            border-top: 1px solid #eee;
        }

        .product-wrapper .content .title {
            font-size: 16px;
            margin-bottom: 10px;
            font-weight: 600;
        }

        .product-wrapper .content .title a {
            color: #333;
            text-decoration: none;
        }

        .product-wrapper .content .title a:hover {
            color: #1976D2;
        }

        .product-wrapper .content .description {
            font-size: 14px;
            color: #666;
            margin-bottom: 10px;
            line-height: 1.4;
        }

        .product-wrapper .content .price {
            font-size: 18px;
            font-weight: 700;
            color: #1976D2;
            display: block;
        }

        .product-wrapper .old {
            text-decoration: line-through;
            color: #888;
        }

        /* Рейтинг звезды */
        .product-wrapper .rating {
            margin-bottom: 10px;
        }

        .product-wrapper .rating i {
            color: #f39c12;
            /* Цвет звезды */
        }

        .special-offer-wrapper {
            background: #fff;
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.05);
            overflow: hidden;
            margin: 30px 0;
        }

        .special-offer-content {
            display: flex;
            flex-direction: column;
            align-items: center;
            padding: 30px;
        }

        .special-offer-image {
            width: 100%;
            max-width: 500px;
            margin-bottom: 30px;
        }

        .special-offer-image img {
            width: 100%;
            height: auto;
            border-radius: 10px;
            object-fit: cover;
        }

        .special-offer-details {
            text-align: center;
            max-width: 600px;
        }

        .product-name {
            font-size: 24px;
            font-weight: 600;
            margin-bottom: 15px;
            color: #333;
        }

        .price-wrapper {
            margin-bottom: 20px;
        }

        .current-price {
            font-size: 28px;
            font-weight: 700;
            color: #2196F3;
            margin-right: 10px;
        }

        .old-price {
            font-size: 20px;
            color: #999;
            text-decoration: line-through;
        }

        .product-description {
            color: #666;
            line-height: 1.6;
            margin-bottom: 25px;
        }

        .btn-primary {
            background: #2196F3;
            border: none;
            padding: 12px 30px;
            border-radius: 8px;
            font-weight: 500;
            transition: all 0.3s ease;
        }

        .btn-primary:hover {
            background: #1976D2;
            transform: translateY(-2px);
        }

        @media (min-width: 768px) {
            .special-offer-content {
                flex-direction: row;
                justify-content: space-between;
                align-items: center;
            }

            .special-offer-image {
                width: 45%;
                margin-bottom: 0;
            }

            .special-offer-details {
                width: 50%;
                text-align: left;
            }
        }

        .special-offer-grid {
            display: flex;
            flex-wrap: wrap;
            gap: 32px;
            justify-content: center;
        }
        .special-offer-card {
            background: #fff;
            border-radius: 12px;
            box-shadow: 0 2px 12px rgba(0,0,0,0.03);
            padding: 32px 24px 24px 24px;
            position: relative;
            overflow: hidden;
            width: 320px;
            min-height: 420px;
            display: flex;
            flex-direction: column;
            align-items: center;
            margin-bottom: 24px;
            transition: box-shadow 0.2s;
        }
        .special-offer-card:hover {
            box-shadow: 0 6px 24px rgba(33,150,243,0.08);
        }
        .special-offer-image {
            width: 100%;
            height: 200px;
            background: #fafbfc;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 18px;
            border-radius: 8px;
        }
        .special-offer-image img {
            max-height: 180px;
            max-width: 100%;
            object-fit: contain;
            border-radius: 0;
            box-shadow: none;
            background: transparent;
        }
        .product-name {
            font-size: 1.15rem;
            font-weight: 600;
            margin-bottom: 6px;
            color: #222;
            letter-spacing: 0.01em;
        }
        .current-price {
            font-size: 1.3rem;
            font-weight: 700;
            color: #1976D2;
            margin-bottom: 8px;
            display: block;
        }
        .product-description {
            color: #444;
            min-height: 38px;
            margin-bottom: 18px;
            font-size: 1rem;
            font-weight: 400;
        }
        .offer-reason {
            font-size: 1.01rem;
            color: #1976D2;
            font-weight: 500;
            margin-bottom: 18px;
            letter-spacing: 0.01em;
        }
        .offer-benefits {
            list-style: none;
            padding: 0;
            margin: 0 0 18px 0;
            color: #757575;
            font-size: 0.98rem;
        }
        .offer-benefits li {
            margin-bottom: 5px;
            display: flex;
            align-items: center;
            gap: 6px;
        }
        .btn-offer {
            margin-top: auto;
            padding: 0;
            font-size: 1rem;
            font-weight: 500;
            border: none;
            background: none;
            color: #1976D2;
            transition: color 0.2s;
            width: 100%;
            box-shadow: none;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            text-align: center;
        }
        .btn-offer:hover {
            color: #0d47a1;
            text-decoration: underline;
        }
        @media (max-width: 1100px) {
            .product-container {
                grid-template-columns: repeat(2, 1fr);
            }
        }
        @media (max-width: 700px) {
            .product-container {
                grid-template-columns: 1fr;
            }
        }
    </style>

</head>

<body>
    <!-- Скрипт для принудительного скрытия корзины -->
    <script>
        document.addEventListener("DOMContentLoaded", function() {
            // Скрываем корзину при загрузке страницы
            var cartContent = document.querySelector('.header-cart-content');
            if (cartContent) {
                cartContent.style.display = 'none';
                cartContent.style.visibility = 'hidden';
                cartContent.style.opacity = '0';
            }
        });
    </script>
    <!-- Header Section Start -->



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
                                <a href="cart.php" class="cart-btn">
                                    <i class="icon-handbag icons"></i>
                                    <span class="header-action-num"><?= isset($_SESSION['cart']) ? count($_SESSION['cart']) : 0 ?></span>
                                </a>
                            </div>

                            <style>
                            /* Убираем ненужные стили всплывающей корзины */
                            </style>
                            
                            <script>
                            // Удаляем скрипты для управления всплывающей корзиной
                            </script>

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

    <!-- Hero/Intro Slider Start -->
    <div class="section">
        <div class="hero-slider swiper-container">
            <div class="swiper-wrapper">

                <div class="hero-slide-item swiper-slide">
                    <div class="hero-slide-bg">
                        <img src="assets/images/DW-white-on-door.jpg" alt="Slider Image" />
                    </div>
                    <div class="container">
                        <div class="hero-slide-content text-start">
                            <h5 class="sub-title">Наши двери</h5>
                            <h2 class="title m-0">Всегда открыты для Вас!</h2>

                            <a href="shop.php" class="btn btn-dark btn-hover-primary">Подробнее</a>
                        </div>
                    </div>
                </div>

                <div class="hero-slide-item swiper-slide">
                    <div class="hero-slide-bg">
                        <img src="assets/images/1703842833_elles-top-p-belaya-dver-na-zelenom-fone-vkontakte-17.jpg" alt="Slider Image" />
                    </div>
                    <div class="container">
                        <div class="hero-slide-content text-center text-md-end">
                            <h5 class="sub-title">Откройте дверь к вашему идеальному пространству</h5>
                            <h2 class="title m-0">Деревянные двери, сочетающие в себе красоту и функциональность</h2>
                            <p>Качество, элегантность и надежность - в каждой детали наших дверей.</p>
                            <a href="shop.php" class="btn btn-dark btn-hover-primary">Подробнее</a>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Swiper Pagination Start -->
            <div class="swiper-pagination d-lg-none"></div>
            <!-- Swiper Pagination End -->

            <!-- Swiper Navigation Start -->
            <div class="home-slider-prev swiper-button-prev main-slider-nav d-lg-flex d-none"><i class="icon-arrow-left"></i></div>
            <div class="home-slider-next swiper-button-next main-slider-nav d-lg-flex d-none"><i class="icon-arrow-right"></i></div>
            <!-- Swiper Navigation End -->
        </div>
    </div>
    <!-- Hero/Intro Slider End -->

    <div class="section section-padding">
        <div class="container">
            <div class="row row-cols-1 row-cols-sm-2 row-cols-md-3 m-b-n30">

                <div class="col m-b-30" data-aos="fade-up" data-aos-duration="1000">
                    <!-- Single CTA Wrapper Start -->
                    <div class="single-cta-wrapper">

                        <!-- CTA Icon Start -->
                        <div class="cta-icon">
                            <i class="ti-truck"></i>
                        </div>
                        <!-- CTA Icon End -->

                        <!-- CTA Content Start -->
                        <div class="cta-content">
                            <h4 class="title">Дешевая доставка</h4>
                            <p>Доставка дешевле, чем у 90% компаний</p>
                        </div>
                        <!-- CTA Content End -->

                    </div>
                    <!-- Single CTA Wrapper End -->
                </div>

                <div class="col m-b-30" data-aos="fade-up" data-aos-duration="1100">
                    <!-- Single CTA Wrapper Start -->
                    <div class="single-cta-wrapper">

                        <!-- CTA Icon Start -->
                        <div class="cta-icon">
                            <i class="ti-headphone-alt"></i>
                        </div>
                        <!-- CTA Icon End -->

                        <!-- CTA Content Start -->
                        <div class="cta-content">
                            <h4 class="title">Online поддержка</h4>
                            <p>Online поддержка 24/7</p>
                        </div>
                        <!-- CTA Content End -->

                    </div>
                    <!-- Single CTA Wrapper End -->
                </div>

                <div class="col m-b-30" data-aos="fade-up" data-aos-duration="1200">
                    <!-- Single CTA Wrapper Start -->
                    <div class="single-cta-wrapper">

                        <!-- CTA Icon Start -->
                        <div class="cta-icon">
                            <i class="ti-bar-chart"></i>
                        </div>
                        <!-- CTA Icon End -->

                        <!-- CTA Content Start -->
                        <div class="cta-content">
                            <h4 class="title">Возврат средств</h4>
                            <p>Гарантия возврата до 5 дней</p>
                        </div>
                        <!-- CTA Content End -->

                    </div>
                    <!-- Single CTA Wrapper End -->
                </div>

            </div>
        </div>
    </div>

    <!-- Product Section Start -->
    <div class="section position-relative">
        <div class="container">

            <!-- Section Title & Tab Start -->
            <div class="row" data-aos="fade-up" data-aos-duration="1000">
                <!-- Tab Start -->
                <div class="col-12">
                    <ul class="product-tab-nav nav justify-content-center m-b-n15 p-b-40 title-border-bottom">
                        <li class="nav-item m-b-15"><a class="nav-link active" data-bs-toggle="tab" href="#tab-product-all">Популярные предложения</a></li>
                        <!-- <li class="nav-item m-b-15"><a class="nav-link" data-bs-toggle="tab" href="#tab-product-featured">Межкомнатные двери</a></li> -->
                        <!-- <li class="nav-item m-b-15"><a class="nav-link" data-bs-toggle="tab" href="#tab-product-all">Арочные двери</a></li>
                        <li class="nav-item m-b-15"><a class="nav-link" data-bs-toggle="tab" href="#tab-product-all">Арки</a></li> -->
                    </ul>
                </div>
                <!-- Tab End -->
            </div>
            <!-- Section Title & Tab End -->

            <!-- Products Tab Start -->



            <?php
            // Подключаем файл с базой данных
            require_once 'includes/db.php';

            // SQL-запрос для получения всех продуктов
            $sql = "SELECT * FROM products LIMIT 5;"; // Замените на вашу таблицу
            $result = $conn->query($sql);

            // Проверяем, есть ли результаты
            if ($result->num_rows > 0) {
                // Контейнер для всех карточек
                echo '<div class="product-container">';

                // Выводим продукты в виде карточек
                while ($row = $result->fetch_assoc()) {
                    // Получаем бинарные данные изображения
                    $imgData = $row['img'];

                    // Конвертируем бинарные данные в формат base64
                    $base64Img = base64_encode($imgData);

                    // Используем finfo для определения типа MIME
                    $finfo = finfo_open(FILEINFO_MIME_TYPE); // Открываем объект для определения MIME типа
                    $mimeType = finfo_buffer($finfo, $imgData); // Определяем MIME тип изображения
                    finfo_close($finfo); // Закрываем объект

                    // Создаем строку для изображения в формате Base64 с правильным типом MIME
                    $imgSrc = 'data:' . $mimeType . ';base64,' . $base64Img;

                    // Выводим карточку товара
                    echo '<div class="product-wrapper">';
                    echo '<div class="product">';
                    echo '<div class="thumb">';
                    echo '<a href="shop.php?id=' . $row['id'] . '" class="image">';  // Динамическая ссылка на страницу продукта
                    echo '<img class="fit-image" src="' . $imgSrc . '" alt="' . htmlspecialchars($row['name']) . '" />';  // Изображение товара
                    echo '</a>';
                    echo '<div class="action-wrapper">';
                    echo '<a href="javascript:void(0)" class="action cart" title="Cart" data-id="' . $row["id"] . '" data-name="' . htmlspecialchars($row["name"]) . '" data-price="' . htmlspecialchars($row["price"]) . '"><i class="ti-shopping-cart"></i></a>';
                    echo '</div>';
                    echo '</div>';
                    echo '<div class="content">';
                    echo '<h3 class="title"><a href="shop.php?id=' . $row['id'] . '">' . htmlspecialchars($row['name']) . '</a></h3>';
                    echo '<p class="description">' . htmlspecialchars(mb_strimwidth($row['description'], 0, 100, "...")) . '</p>';
                    echo '<span class="price">' . number_format($row['price'], 0, ',', ' ') . ' ₽</span>';
                    echo '</div>';
                    echo '</div>';
                    echo '</div>';
                }

                echo '</div>'; // Закрываем контейнер
            } else {
                echo "Нет доступных продуктов";
            }

            // Закрытие соединения
            // $conn->close(); 
            ?>


            <!-- Products Tab End -->
        </div>
    </div>

    <div class="section">
        <div class="container">
            <div class="row">
                <div class="col-12">
                    <div class="section-title text-center">
                        <h2 class="title" data-aos="fade-up" data-aos-duration="1000" style="font-weight:700;letter-spacing:0.01em;">Предложение недели</h2>
                        <p class="subtitle" style="color:#888; font-size:17px; margin-top:10px; font-weight:400;">Лучшие двери по специальной цене только на этой неделе</p>
                    </div>
                    <?php
                    $reasons = [
                        'Лидер продаж',
                        'Суперцена',
                        'Новинка недели',
                        'Только сейчас',
                        'Рекомендуем!',
                        'Товар месяца'
                    ];
                    $sql = "SELECT id, name, description, price, img FROM products WHERE is_special = 1 ORDER BY id DESC";
                    $result = $conn->query($sql);
                    if ($result && $result->num_rows > 0) {
                        echo '<div class="special-offer-grid">';
                        $i = 0;
                        while ($product = $result->fetch_assoc()) {
                            $reason = $reasons[$i % count($reasons)];
                            echo '<div class="special-offer-card">';
                            echo '<div class="special-offer-image">';
                            if (!empty($product['img'])) {
                                $imgData = $product['img'];
                                $base64Img = base64_encode($imgData);
                                $finfo = finfo_open(FILEINFO_MIME_TYPE);
                                $mimeType = finfo_buffer($finfo, $imgData);
                                finfo_close($finfo);
                                $imgSrc = 'data:' . $mimeType . ';base64,' . $base64Img;
                                echo '<img src="' . $imgSrc . '" alt="' . htmlspecialchars($product['name']) . '" class="img-fluid">';
                            } else {
                                echo '<img src="assets/images/placeholder.png" alt="Нет фото" class="img-fluid">';
                            }
                            echo '</div>';
                            echo '<div class="special-offer-details text-center w-100">';
                            echo '<h3 class="product-name">' . htmlspecialchars($product['name']) . '</h3>';
                            echo '<span class="current-price">' . number_format($product['price'], 0, ',', ' ') . ' ₽</span>';
                            echo '<p class="product-description">' . htmlspecialchars(mb_strimwidth($product['description'], 0, 200, "...")) . '</p>';
                            echo '<div class="offer-reason">' . $reason . '</div>';
                            echo '<ul class="offer-benefits">';
                            echo '<li>Ограниченное предложение</li>';
                            echo '<li>Скидка только на этой неделе</li>';
                            echo '<li>Быстрая доставка</li>';
                            echo '</ul>';
                            echo '<a href="shop.php?id=' . $product['id'] . '" class="btn-offer">Подробнее</a>';
                            echo '</div>';
                            echo '</div>';
                            $i++;
                        }
                        echo '</div>';
                    } else {
                        echo '<div class="text-center"><p>Специальное предложение отсутствует</p></div>';
                    }
                    ?>
                </div>
            </div>
        </div>
    </div>

    <div class="section section-margin-bottom" id="blogIndex">
        <div class="container">

            <div class="row" data-aos="fade-up" data-aos-duration="1000">
                <div class="col-12">
                    <div class="section-title text-center">
                        <h2 class="title">Наш блог</h2>
                    </div>
                </div>
            </div>

            <?php
            // Включаем соединение с БД, если оно было закрыто после вывода продуктов
            if (!$conn) {
                require_once 'includes/db.php';
            }

            // Получаем 3 последних опубликованных поста
            $latestBlogPosts = [];
            if ($conn) {
                $sql_blog = "SELECT bp.id, bp.title, bp.slug, bp.content, bp.created_at, bp.image_path, u.username as author_name
                             FROM blog_posts bp
                             LEFT JOIN users u ON bp.author_id = u.id
                             WHERE bp.status = 'published'
                             ORDER BY bp.created_at DESC
                             LIMIT 3";
                $result_blog = $conn->query($sql_blog);
                if ($result_blog && $result_blog->num_rows > 0) {
                    $latestBlogPosts = $result_blog->fetch_all(MYSQLI_ASSOC);
                }
            } else {
                // Можно вывести сообщение об ошибке соединения с БД
                echo "<p class='text-center text-danger'>Не удалось подключиться к базе данных для загрузки блога.</p>";
            }
            ?>

            <div class="row row-cols-lg-3 row-cols-sm-2 row-cols-1 m-b-n40">

                <?php if (!empty($latestBlogPosts)): ?>
                    <?php foreach ($latestBlogPosts as $index => $blogPost): 
                        // Определяем длительность анимации для AOS
                        $aos_duration = 1000 + ($index * 300);
                        // Обрезаем контент для превью
                        $excerpt = mb_substr(strip_tags($blogPost['content']), 0, 150) . '...';
                    ?>
                        <div class="col m-b-40" data-aos="fade-up" data-aos-duration="<?= $aos_duration ?>">
                            <!-- Single Blog Start -->
                            <div class="single-blog-wrapper">

                                <!-- Blog Thumb Start -->
                                <div class="blog-thumb thumb-effect">
                                    <a class="image" href="blog_post.php?slug=<?= urlencode($blogPost['slug']) ?>">
                                    <?php if (!empty($blogPost['image_path']) && file_exists($blogPost['image_path'])): ?>
                                        <img class="fit-image" src="<?= htmlspecialchars($blogPost['image_path']) ?>" alt="<?= htmlspecialchars($blogPost['title']) ?>">
                                    <?php else: ?>
                                        <img class="fit-image" src="assets/images/placeholder.png" alt="Placeholder" style="background-color: #eee;"> <!-- Placeholder -->
                                    <?php endif; ?>
                                    </a>
                                </div>
                                <!-- Blog Thumb End -->

                                <!-- Blog Content Start -->
                                <div class="blog-content">
                                    <div class="blog-meta">
                                        <ul>
                                            <li><span>От</span><a href="#/"><?= htmlspecialchars($blogPost['author_name'] ?? 'Admin') ?></a></li>
                                            <li><span><?= date('d, M, Y', strtotime($blogPost['created_at'])) ?></span></li>
                                        </ul>
                                    </div>
                                    <h2 class="blog-title"><a href="blog_post.php?slug=<?= urlencode($blogPost['slug']) ?>"><?= htmlspecialchars($blogPost['title']) ?></a></h2>
                                    <p><?= htmlspecialchars($excerpt) ?></p>
                                    <a class="more-link" href="blog_post.php?slug=<?= urlencode($blogPost['slug']) ?>">Читать</a>
                                </div>
                                <!-- Blog Content End -->

                            </div>
                            <!-- Single Blog End -->
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="col-12 m-b-40">
                        <p class="text-center text-muted">Пока нет опубликованных записей в блоге.</p>
                    </div>
                <?php endif; ?>

            </div>

        </div>
    </div>

    <!-- Product Section End -->

    <!-- Banner Section Start -->
    <!-- <div class="section section-margin">

        <div class="container">
            <div class="row m-b-n30">


            </div>
        </div>

    </div> -->
    <!-- Banner Section End -->

    <!-- <div class="section">
        <div class="container">
            <div class="row">
                <div class="col-12">
                    <div class="section-title text-center">
                        <h2 class="title" data-aos="fade-up" data-aos-duration="1000">Предолжение недели</h2>
                    </div>
                    <div class="product-deal-carousel arrow-outside-container">
                        <div class="swiper-container">
                            <div class="swiper-wrapper">
                                <div class="swiper-slide">
                                    <div class="single-deal-product row m-b-n30">
                                        <div class="deal-thumb col-md-6 m-b-30" data-aos="fade-up" data-aos-duration="1200">
                                            <a href="single-product.html">
                                                <img class="fit-image" src="assets/images/ДГО Арабик-1 (1).png" alt="Product Image">
                                            </a>
                                        </div>
                                        <div class="product-deal-content col-md-6 m-b-30" data-aos="fade-up" data-aos-duration="1400">
                                            <h5 class="title m-b-15"><a href="single-product.html">Дверь Арабик</a></h5>
                                            <span class="rating m-b-15">
                                                <i class="fa fa-star"></i>
                                                <i class="fa fa-star"></i>
                                                <i class="fa fa-star"></i>
                                                <i class="fa fa-star"></i>
                                                <i class="fa fa-star-o"></i>
                                            </span>
                                            <span class="price">
                                                <span class="new">14300₽</span>
                                                <span class="old">15500₽</span>
                                            </span>
                                            <p>Элегантная межкомнатная дверь с восточными мотивами, которая сочетает изысканный дизайн с надежностью и долговечностью. Оригинальные узоры, выполненные на прочном массиве дерева, добавят интерьеру утонченности и роскоши. Доступна в нескольких вариантах отделки и цветовых решениях, чтобы гармонично вписаться в любую обстановку.</p>
                                            <div class="countdown-area">
                                                <div class="countdown-wrapper" data-countdown="2024/11/28"></div>
                                            </div>
                                            <a href="shop.html" class="btn btn-primary btn-hover-dark">К предложенеию</a>
                                        </div>
                                    </div>
                                </div>

                                <div class="swiper-slide">
                                    <div class="single-deal-product row m-b-n30">
                                        <div class="deal-thumb col-md-6 m-b-30">
                                            <a href="single-product.html">
                                                <img class="fit-image" src="assets/images/ДГО ПРЕМ.jpg" alt="Product Image">
                                            </a>
                                        </div>
                                        <div class="product-deal-content col-md-6 m-b-30">
                                            <h5 class="title m-b-15"><a href="single-product.html">Дверь Премиум</a></h5>
                                            <span class="rating m-b-15">
                                                <i class="fa fa-star"></i>
                                                <i class="fa fa-star"></i>
                                                <i class="fa fa-star"></i>
                                                <i class="fa fa-star"></i>
                                                <i class="fa fa-star-o"></i>
                                            </span>
                                            <span class="price">
                                                <span class="new">19000₽</span>
                                                <span class="old">23400₽</span>
                                            </span>
                                            <p>Стильная и современная межкомнатная дверь, выполненная из высококачественных материалов для тех, кто ценит роскошь и качество. Лаконичный дизайн, гладкие линии и разнообразие оттенков делают эту дверь идеальным выбором для интерьеров в стиле модерн и минимализм. "Премиум" отличается высокой износостойкостью и звукоизоляцией, подчеркивая статус и создавая комфорт в вашем доме.</p>
                                            <div class="countdown-area">
                                                <div class="countdown-wrapper" data-countdown="2024/11/29"></div>
                                            </div>
                                            <a href="shop.html" class="btn btn-primary btn-hover-dark">К предложенеию</a>
                                        </div>
                                    </div>
                                </div>

                            </div>

                            <div class="swiper-pagination d-none"></div>
                            <div class="swiper-deal-button-next swiper-button-next swiper-nav-button"><i class="ti-angle-right"></i></div>
                            <div class="swiper-deal-button-prev swiper-button-prev swiper-nav-button"><i class="ti-angle-left"></i></div>
                        </div>
                    </div>

                </div>
            </div>
        </div>
    </div> -->
    <!-- Product Deal Section End -->

    <!-- Testimonial Section Start -->


    <!-- Blog Section Start -->
    <!-- <div class="section section-margin-bottom">
        <div class="container">

            <div class="row" data-aos="fade-up" data-aos-duration="1000">
                <div class="col-12">
                    <div class="section-title text-center">
                        <h2 class="title">Наш блог</h2>
                    </div>
                </div>
            </div>

            <div class="row row-cols-lg-3 row-cols-sm-2 row-cols-1 m-b-n40">

                <div class="col m-b-40" data-aos="fade-up" data-aos-duration="1000">
                    <div class="single-blog-wrapper">

                        <div class="blog-thumb thumb-effect">
                            <a class="image" href="blog-details.html">
                                <img class="fit-image" src="assets/images/блог 3.jpg" alt="Blog Image">
                            </a>
                        </div>
                        <div class="blog-content">
                            <div class="blog-meta">
                                <ul>
                                    <li><span>От</span><a href="#/">Admin</a></li>
                                    <li><span>27, Янв, 2023</span></li>
                                </ul>
                            </div>
                            <h2 class="blog-title"><a href="blog-details.html">"Как выбрать идеальную дверь для вашего интерьера"</a></h2>
                            <p>Выбор двери — важный этап в создании стильного и функционального интерьера. Мы собрали главные рекомендации по подбору дверей в зависимости от стиля помещения, цвета, материалов и функций. Узнайте, какие двери подойдут для классического, скандинавского и минималистичного стиля, а также что учесть при выборе....</p>
                            <a class="more-link" href="blog-details.html">Читать</a>
                        </div>

                    </div>
                </div>

                <div class="col m-b-40" data-aos="fade-up" data-aos-duration="1300">
                    <div class="single-blog-wrapper">

                        <div class="blog-thumb thumb-effect">
                            <a class="image" href="blog-details.html">
                                <img class="fit-image" src="assets/images/блог 2.jpg" alt="Blog Image">
                            </a>
                        </div>
                        <div class="blog-content">
                            <div class="blog-meta">
                                <ul>
                                    <li><span>От</span><a href="#/">Admin</a></li>
                                    <li><span>12, Март, 2024</span></li>
                                </ul>
                            </div>
                            <h2 class="blog-title"><a href="blog-details.html">"Модные тенденции в дизайне дверей: что актуально в этом году"</a></h2>
                            <p>В интерьерах все большую популярность приобретают натуральные материалы и теплые оттенки. Узнайте, какие двери сейчас в тренде, что такое "невидимые двери", и как выбрать модель, которая подчеркнет современный стиль вашего дома...</p>
                            <a class="more-link" href="blog-details.html">Читать</a>
                        </div>

                    </div>
                </div>

                <div class="col m-b-40" data-aos="fade-up" data-aos-duration="1600">
                    <div class="single-blog-wrapper">

                        <div class="blog-thumb thumb-effect">
                            <a class="image" href="blog-details.html">
                                <img class="fit-image" src="assets/images/блог 1.jpg" alt="Blog Image">
                            </a>
                        </div>
                        <div class="blog-content">
                            <div class="blog-meta">
                                <ul>
                                    <li><span>От</span><a href="#/">Admin</a></li>
                                    <li><span>20, Июн, 2024</span></li>
                                </ul>
                            </div>
                            <h2 class="blog-title"><a href="blog-details.html">"Уход за деревянными дверями: как сохранить их идеальный вид на долгие годы"</a></h2>
                            <p>Деревянные двери придают помещению особую атмосферу уюта и тепла, но требуют бережного ухода. В этом материале мы расскажем, как правильно чистить и защищать деревянные двери от внешних факторов, чтобы сохранить их привлекательный внешний вид и продлить срок службы....</p>
                            <a class="more-link" href="blog-details.html">Читать</a>
                        </div>

                    </div>
                </div>

            </div>

        </div>
    </div> -->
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
                                    <!-- <div class="add-to_cart">
                                        <a class="btn btn-primary btn-hover-dark rounded-0" href="#">Add to cart</a>
                                    </div> -->
                                    <!-- <a href="#" title="Wishlist" class="action"><i class="ti-heart"></i></a> -->
                                </div>
                            </div>
                            <!-- Cart Button End -->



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


    <script>
        document.addEventListener("DOMContentLoaded", function() {
            // Обновляем счетчик товаров в корзине
            const cartCounter = document.querySelector('.header-action-num');
            if (cartCounter) {
                cartCounter.textContent = <?= isset($_SESSION['cart']) ? count($_SESSION['cart']) : 0 ?>;
            }
        });
    </script>

    <!-- Удаляем все скрипты, относящиеся к всплывающей корзине -->

    <script src="assets/js/vendor/popper.min.js"></script>
    <script src="assets/js/vendor/bootstrap.min.js"></script>

    <!-- Plugins JS -->



    <script src="assets/js/plugins/aos.min.js"></script>
    <script src="assets/js/plugins/jquery.ajaxchimp.min.js"></script>
    <script src="assets/js/plugins/jquery-ui.min.js"></script>
    <script src="assets/js/plugins/nice-select.min.js"></script>
    <script src="assets/js/plugins/swiper-bundle.min.js"></script>
    <script src="assets/js/plugins/countdown.min.js"></script>
    <script src="assets/js/plugins/lightgallery-all.min.js"></script>





    <!-- Use the minified version files listed below for better performance and remove the files listed above -->

    <script src="assets/js/vendor.min.js"></script>
    <script src="assets/js/plugins.min.js"></script>

    <!--Main JS-->
    <script src="assets/js/main.js"></script>
</body>

</html>
</html>