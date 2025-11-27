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




</head>

<body>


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
                                    <a class="action-search-open" href="javascript:void(0)"><i
                                            class="icon-magnifier icons"></i></a>
                                    <a class="action-search-close" href="javascript:void(0)"><i
                                            class="ti-close"></i></a>
                                </div>
                                <!-- Search Form and Button Start -->
                                <form class="header-search-form" action="#">
                                    <input type="text" class="header-search-input" placeholder="Поиск">
                                    <button class="header-search-button"><i
                                            class="icon-magnifier icons"></i></button>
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
                                    <span class="header-action-num">
                                        <?php
                                            $total_items = 0;
                                            if (isset($_SESSION['cart'])) {
                                                foreach ($_SESSION['cart'] as $item) {
                                                    $total_items += $item['quantity'];
                                                }
                                            }
                                            echo $total_items;
                                        ?>
                                    </span>
                                </a>
                                <div class="header-cart-content">
                                    <div class="cart-product-wrapper" id="cart-content">
                                        <!-- Контент корзины будет загружен через AJAX -->
                                    </div>
                                </div>
                            </div>




                            <!-- Header Action Button End -->

                            <!-- Mobile Menu Hambarger Action Button Start -->
                            <a href="javascript:void(0)"
                                class="header-action-btn header-action-btn-menu d-lg-none d-md-flex">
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
                        <h2 class="breadcrumb-title">О нас</h2>
                        <ul>
                            <li><a href="index.html">Магазин</a></li>
                            <li>О нас</li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <!-- Breadcrumb Area End -->

    <!-- About Section Start -->
    <div class="section section-margin">
        <div class="container">
            <div class="row m-b-n30">
                <div class="col-md-6 pe-lg-5 p-r-15 m-b-30" data-aos="fade-up" data-aos-duration="1000">
                    <!-- About Thumb Start -->
                    <div class="about-thumb">
                        <img class="fit-image" src="assets/images/блог 2.jpg" alt="About Image">
                    </div>
                    <!-- About Thumb End -->
                </div>
                <div class="col-md-6 align-self-center m-b-30" data-aos="fade-up" data-aos-duration="1500">
                    <!-- About Content Start -->
                    <div class="about-content">
                        <h2 class="title">О нас</h2>
                        <p>Мы знаем, что дверь — это больше, чем просто элемент интерьера.
                            Мы предлагаем широкий ассортимент деревянных межкомнатных дверей, которые дополнят стиль вашего дома и прослужат долгие годы. Наши двери созданы для того, чтобы приносить тепло, комфорт и уют в ваш дом.</p>
                        <ul class="about-content-list">
                            <li><span><i class="ti-angle-double-right"></i></span> Наша миссия — помогать создавать дома, наполненные теплом и красотой.</li>
                            <li><span><i class="ti-angle-double-right"></i></span> Более 10 на рынке деревянных дверей.</li>
                            <li><span><i class="ti-angle-double-right"></i></span> Доступные цены: Мы предлагаем отличное соотношение цены и качества, чтобы каждый мог позволить себе красивую и долговечную дверь.</li>
                        </ul>
                        <a href="contact.php" class="btn btn-primary btn-hover-dark">Наши Контакты</a>
                    </div>
                    <!-- About Content End -->
                </div>
            </div>
        </div>
    </div>
    <!-- About Section End -->

    <!-- Testimonial Section Start -->
    <div class="section bg-name-bright section-padding">
        <div class="container">
            <div class="row">
                <div class="col-12">

                    <!-- Testimonial Carousel Start -->
                    <div class="testimonial-carousel">

                        <!-- Testimonial Gallery Top Start -->
                        <div class="swiper-container testimonial-gallery-top" data-aos="fade-up" data-aos-duration="1000">
                            <div class="swiper-wrapper">

                                <!-- Single Swiper Slide Start -->
                                <div class="swiper-slide">

                                    <!-- Testimonial Content Start -->
                                    <div class="testimonial-content text-center">
                                        <p>Купили дверь в Красивые Двери и очень довольны качеством! Вписалась идеально, монтаж прошел быстро. Спасибо!</p>
                                    </div>
                                    <!-- Testimonial Content End -->

                                </div>
                                <!-- Single Swiper Slide End -->

                                <!-- Single Swiper Slide Start -->
                                <div class="swiper-slide">

                                    <!-- Testimonial Content Start -->
                                    <div class="testimonial-content text-center">
                                        <p>Спасибо за большой выбор! Нашли именно то, что давно искали, и по очень хорошей цене.</p>
                                    </div>
                                    <!-- Testimonial Content End -->

                                </div>
                                <!-- Single Swiper Slide End -->
                            </div>

                        </div>
                        <!-- Testimonial Gallery Top End -->

                        <!-- Testimonial Gallery Thumb Start -->
                        <div class="swiper-container testimonial-gallery-thumbs" data-aos="fade-up" data-aos-duration="1500">
                            <div class="swiper-wrapper">

                                <!-- Single Swiper Slide Start -->
                                <div class="swiper-slide">
                                    <!-- Testimonial Thumb Start -->
                                    <div class="testimonial-thumb text-center">
                                        <img src="assets/images/avatar_face_man_boy_male_profile_smiley_happy_people_icon_181657.png" alt="Testimonial Image">
                                        <h3 class="thumb-title">Алексей Смыслов</h3>
                                        <h6 class="thumb-subtitle">Покупатель</h6>
                                    </div>
                                    <!-- Testimonial Thumb End -->
                                </div>
                                <!-- Single Swiper Slide End -->

                                <!-- Single Swiper Slide Start -->
                                <div class="swiper-slide">
                                    <!-- Testimonial Thumb Start -->
                                    <div class="testimonial-thumb text-center">
                                        <img src="assets/images/ns.png" alt="Testimonial Image">
                                        <h3 class="thumb-title">Анастасия Крылова</h3>
                                        <h6 class="thumb-subtitle">Покупатель</h6>
                                    </div>
                                    <!-- Testimonial Thumb End -->
                                </div>
                                <!-- Single Swiper Slide End -->

                            </div>

                            <!-- Add Pagination -->
                            <div class="swiper-pagination"></div>
                        </div>
                        <!-- Testimonial Gallery Thumb End -->

                    </div>
                    <!-- Testimonial Carousel End -->

                </div>
            </div>
        </div>
    </div>
    <!-- Testimonial Section End -->

    <!-- Team section Start -->
    <div class="section section-margin">
        <div class="container">
            <div class="row row-cols-md-3 row-cols-sm-2 row-cols-1 m-b-n30">

                <div class="col m-b-30" data-aos="fade-up" data-aos-duration="1000">
                    <!-- Single Team Wrapper Start -->
                    <div class="single-team-wrapper">
                        <div class="thumb">
                            <a href="contact.php">
                                <img class="fit-image" src="assets/images/основа.jpg" alt="Team Image">
                            </a>
                            <!-- Social Shear Start -->
                            <div class="social-share">
                                <a title="Twitter" href="#/"><i class="ti-facebook"></i></a>
                                <a title="Instagram" href="#/"><i class="ti-pinterest"></i></a>
                                <a title="Linkedin" href="#/"><i class="ti-twitter-alt"></i></a>
                                <a title="Skype" href="#/"><i class="ti-instagram"></i></a>
                            </div>
                            <!-- Social Shear End -->
                        </div>
                        <div class="content">
                            <h4 class="title">Павел Кукатов</h4>
                            <h4 class="subtitle">Основатель компании</h4>
                        </div>
                    </div>
                    <!-- Single Team Wrapper End -->
                </div>

                <div class="col m-b-30" data-aos="fade-up" data-aos-duration="1500">
                    <!-- Single Team Wrapper Start -->
                    <div class="single-team-wrapper">
                        <div class="thumb">
                            <a href="contact.php">
                                <img class="fit-image" src="assets/images/сео.jpg" alt="Team Image">
                            </a>
                            <!-- Social Shear Start -->
                            <div class="social-share">
                                <a title="Twitter" href="#/"><i class="ti-facebook"></i></a>
                                <a title="Instagram" href="#/"><i class="ti-pinterest"></i></a>
                                <a title="Linkedin" href="#/"><i class="ti-twitter-alt"></i></a>
                                <a title="Skype" href="#/"><i class="ti-instagram"></i></a>
                            </div>
                            <!-- Social Shear End -->
                        </div>
                        <div class="content">
                            <h4 class="title">Петров Артём</h4>
                            <h4 class="subtitle">CEO</h4>
                        </div>
                    </div>
                    <!-- Single Team Wrapper End -->
                </div>

                <div class="col m-b-30" data-aos="fade-up" data-aos-duration="2000">
                    <!-- Single Team Wrapper Start -->
                    <div class="single-team-wrapper">
                        <div class="thumb">
                            <a href="contact.php">
                                <img class="fit-image" src="assets/images/столяр.jpg" alt="Team Image">
                            </a>
                            <!-- Social Shear Start -->
                            <div class="social-share">
                                <a title="Twitter" href="#/"><i class="ti-facebook"></i></a>
                                <a title="Instagram" href="#/"><i class="ti-pinterest"></i></a>
                                <a title="Linkedin" href="#/"><i class="ti-twitter-alt"></i></a>
                                <a title="Skype" href="#/"><i class="ti-instagram"></i></a>
                            </div>
                            <!-- Social Shear End -->
                        </div>
                        <div class="content">
                            <h4 class="title">Лаврентьев Кирилл</h4>
                            <h4 class="subtitle">Столяр</h4>
                        </div>
                    </div>
                    <!-- Single Team Wrapper End -->
                </div>

            </div>
        </div>
    </div>
    <!-- Team section End -->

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
                                <li><a href="wishlist.html">Помощь & Обратная связь </a></li>
                                <li><a href="contact.php">Возврат и Возмещение</a></li>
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
</body>

</html>