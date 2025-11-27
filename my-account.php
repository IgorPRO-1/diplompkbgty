<?php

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

require_once 'includes/db.php'; // Старое подключение
session_start();

if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

// Проверка авторизации
if (!isset($_SESSION['user_id'])) {
    header('Location: login.html');
    exit();
}

// Проверка соединения с БД
if ($conn->connect_error) {
    die("Ошибка подключения: " . $conn->connect_error);
}

// Получаем идентификатор пользователя
$userId = $_SESSION['user_id'];

// Получаем данные пользователя
$userSql = "SELECT u.first_name, u.last_name, u.avatar_path, u.username, u.bio 
            FROM users u
                JOIN accounts a ON u.account_id = a.id
                WHERE a.id = ?";
    if ($userStmt = $conn->prepare($userSql)) {
        $userStmt->bind_param("i", $userId);
        $userStmt->execute();
        $userResult = $userStmt->get_result();
        if ($userRow = $userResult->fetch_assoc()) {
            $_SESSION['first_name'] = $userRow['first_name'];
            $_SESSION['last_name'] = $userRow['last_name'];
        $userData = [
            'avatar_path' => $userRow['avatar_path'] ?: 'assets/images/profile/default-avatar.svg',
            'username' => $userRow['username'],
            'bio' => $userRow['bio']
        ];
        }
        $userStmt->close();
    } else {
        echo "Ошибка получения данных пользователя: " . $conn->error;
        exit();
}

// Получаем товары из избранного
$wishlistSql = "
    SELECT p.*, w.added_at 
    FROM wishlist w 
    JOIN products p ON w.product_id = p.id 
    WHERE w.user_id = ? 
    ORDER BY w.added_at DESC";

$wishlistItems = [];
if ($wishlistStmt = $conn->prepare($wishlistSql)) {
    $wishlistStmt->bind_param("i", $userId);
    $wishlistStmt->execute();
    $wishlistResult = $wishlistStmt->get_result();
    
    while ($row = $wishlistResult->fetch_assoc()) {
        $wishlistItems[] = $row;
    }
}

// Запрос на получение всех заказов
$sql = "
    SELECT 
        o.id, 
        o.total_amount, 
        o.items_count,
        o.status,
        o.date,
        u.first_name, 
        u.last_name, 
        a.email
    FROM orders o
    JOIN accounts a ON o.user_id = a.id
    JOIN users u ON u.account_id = a.id
    WHERE o.user_id = ?
    ORDER BY o.id DESC
";

if ($stmt = $conn->prepare($sql)) {
    $stmt->bind_param("i", $userId);
    $stmt->execute();
    $result = $stmt->get_result();

    $orders = [];
    while ($row = $result->fetch_assoc()) {
            $orders[$row['id']] = [
                'order_id' => $row['id'],
            'total_amount' => $row['total_amount'],
            'items_count' => $row['items_count'],
            'status' => $row['status'],
            'date' => $row['date'],
                'user_name' => $row['last_name'] . ' ' . $row['first_name'],
            'email' => $row['email']
            ];
    }
    $stmt->close();
} else {
    echo "Ошибка выполнения запроса: " . $conn->error;
    exit();
}

$conn->close();
?>




<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Amber - Pet Care Bootstrap 5 Template</title>

    <!-- Favicons -->
    <link rel="shortcut icon" href="assets/images/favicon.ico">
    <script src="https://cdn.jsdelivr.net/npm/qrcode/build/qrcode.min.js"></script>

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
    <!-- Header Section Start -->
    <div class="header section">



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
                                        <span class="header-action-num"><?= isset($_SESSION['cart']) ? count($_SESSION['cart']) : 0 ?></span>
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
                        <h2 class="breadcrumb-title">Мой акаунт</h2>
                        <ul>
                            <li><a href="index.php">Магазин</a></li>
                            <li>Мой Аккаунт</li>
                        </ul>
                        <!-- <p>Ваш ID пользователя: <?php echo $_SESSION['user_id']; ?></p> -->
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Breadcrumb Area End -->

    <!-- My Account Section Start -->
    <div class="section section-margin">
        <div class="container">
            <div class="row">
                <div class="col-lg-12">
                    <!-- My Account Page Start -->
                    <div class="myaccount-page-wrapper">
                        <div class="row">
                            <!-- My Account Tab Menu Start -->
                            <div class="col-lg-3 col-md-4">
                                <div class="profile-card mb-4">
                                    <div class="text-center p-4">
                                        <div class="profile-image mb-3">
                                            <img src="<?php echo htmlspecialchars($userData['avatar_path']); ?>" alt="Profile" class="rounded-circle" style="width: 120px; height: 120px; object-fit: cover; background-color: #fff;">
                                        </div>
                                        <h4 class="mb-1"><?php echo htmlspecialchars($_SESSION['last_name'] . ' ' . $_SESSION['first_name']); ?></h4>
                                        <p class="text-muted mb-3">ID: <?php echo $_SESSION['user_id']; ?></p>
                                        <button class="btn btn-outline-primary btn-sm" data-bs-toggle="modal" data-bs-target="#editProfileModal">
                                            <i class="fa fa-edit"></i> Редактировать профиль
                                        </button>
                                    </div>
                                </div>
                                <div class="myaccount-tab-menu nav flex-column nav-pills" role="tablist">
                                    <a class="nav-link active" href="#dashboard" data-bs-toggle="tab">
                                        <i class="fa fa-dashboard"></i> Панель управления
                                    </a>
                                    <a class="nav-link" href="#orders" data-bs-toggle="tab">
                                        <i class="fa fa-cart-arrow-down"></i> Мои заказы
                                        <span class="badge bg-primary rounded-pill float-end"><?php echo count($orders); ?></span>
                                    </a>
                                    <a class="nav-link" href="#wishlist" data-bs-toggle="tab">
                                        <i class="fa fa-heart"></i> Избранное
                                        <?php if (!empty($wishlistItems)): ?>
                                        <span class="badge bg-primary rounded-pill float-end"><?php echo count($wishlistItems); ?></span>
                                        <?php endif; ?>
                                    </a>
                                    <a class="nav-link" href="#notifications" data-bs-toggle="tab">
                                        <i class="fa fa-bell"></i> Уведомления
                                        <span class="badge bg-danger rounded-pill float-end">3</span>
                                    </a>
                                    <a class="nav-link" href="#account-info" data-bs-toggle="tab">
                                        <i class="fa fa-user"></i> Личные данные
                                    </a>
                                    <a class="nav-link" href="#security" data-bs-toggle="tab">
                                        <i class="fa fa-lock"></i> Безопасность
                                    </a>
                                    <a class="nav-link" href="#payment-methods" data-bs-toggle="tab">
                                        <i class="fa fa-credit-card"></i> Способы оплаты
                                    </a>
                                    <a class="nav-link" href="#help" data-bs-toggle="tab">
                                        <i class="fa fa-question-circle"></i> Справка
                                    </a>
                                    <a class="nav-link text-danger" href="logout.php">
                                        <i class="fa fa-sign-out"></i> Выход
                                    </a>
                                </div>
                            </div>
                            <!-- My Account Tab Menu End -->

                            <!-- My Account Tab Content Start -->
                            <div class="col-lg-9 col-md-8">
                                <div class="tab-content">
                                    <!-- Dashboard Tab Start -->
                                    <div class="tab-pane fade show active" id="dashboard" role="tabpanel">
                                        <div class="row">
                                            <div class="col-md-4">
                                                <div class="dashboard-card bg-primary text-white">
                                                    <div class="card-body">
                                                        <h3><?php echo count($orders); ?></h3>
                                                        <p>Всего заказов</p>
                                                        <i class="fa fa-shopping-cart card-icon"></i>
                                                    </div>
                                                </div>
                                            </div>
                                            <div class="col-md-4">
                                                <div class="dashboard-card bg-success text-white">
                                                    <div class="card-body">
                                                        <h3><?php 
                                                            $totalSpent = array_sum(array_column($orders, 'total_amount'));
                                                            echo number_format($totalSpent, 2, '.', ' '); 
                                                        ?> ₽</h3>
                                                        <p>Общая сумма покупок</p>
                                                        <i class="fa fa-money card-icon"></i>
                                                    </div>
                                                </div>
                                            </div>
                                            <div class="col-md-4">
                                                <div class="dashboard-card bg-info text-white">
                                                    <div class="card-body">
                                                        <h3><?php 
                                                            $totalItems = 0;
                                                            foreach ($orders as $order) {
                                                                $totalItems += $order['items_count'];
                                                            }
                                                            echo $totalItems; 
                                                        ?></h3>
                                                        <p>Купленных товаров</p>
                                                        <i class="fa fa-cube card-icon"></i>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>

                                        <div class="row mt-4">
                                            <div class="col-12">
                                                <div class="card">
                                                    <div class="card-header">
                                                        <h5 class="mb-0">Последние заказы</h5>
                                                    </div>
                                                    <div class="card-body">
                                                        <div class="table-responsive">
                                                            <table class="table table-hover">
                                                                <thead>
                                                                    <tr>
                                                                        <th>ID заказа</th>
                                                                        <th>Товар</th>
                                                                        <th>Количество</th>
                                                                        <th>Сумма</th>
                                                                        <th>Статус</th>
                                                        </tr>
                                                    </thead>
                                                    <tbody>
                                                        <?php
                                                                    $recentOrders = array_slice($orders, 0, 5);
                                                                    foreach ($recentOrders as $order): 
                                                        ?>
                                                            <tr>
                                                                        <td>#<?php echo $order['order_id']; ?></td>
                                                                        <td><?php echo $order['products'][0]; ?></td>
                                                                        <td><?php echo $order['quantity']; ?></td>
                                                                        <td><?php echo number_format($order['total_amount'], 2, '.', ' '); ?> ₽</td>
                                                                        <td>
                                                                            <span class="badge bg-success">Выполнен</span>
                                                                        </td>
                                                            </tr>
                                                                    <?php endforeach; ?>
                                                    </tbody>
                                                </table>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                                    </div>
                                    <!-- Dashboard Tab End -->

                                    <!-- Orders Tab Start -->
                                    <div class="tab-pane fade" id="orders" role="tabpanel">
                                        <div class="card">
                                            <div class="card-header">
                                                <h5 class="mb-0">История заказов</h5>
                                            </div>
                                            <div class="card-body">
                                                <div class="table-responsive">
                                                    <table class="table">
                                                        <thead>
                                                            <tr>
                                                                <th>№ Заказа</th>
                                                                <th>Кол-во товаров</th>
                                                                <th>Сумма</th>
                                                                <th>Статус</th>
                                                                <th>Дата</th>
                                                                <th>Действия</th>
                                                            </tr>
                                                        </thead>
                                                        <tbody>
                                                            <?php foreach ($orders as $order): ?>
                                                            <tr>
                                                                <td><?php echo $order['order_id']; ?></td>
                                                                <td><?php echo $order['items_count']; ?></td>
                                                                <td><?php echo number_format($order['total_amount'], 2, '.', ' '); ?> ₽</td>
                                                                <td>
                                                                    <?php
                                                                    $statusClass = '';
                                                                    switch($order['status']) {
                                                                        case 'pending':
                                                                            $statusClass = 'warning';
                                                                            $statusText = 'В ожидании';
                                                                            break;
                                                                        case 'processing':
                                                                            $statusClass = 'info';
                                                                            $statusText = 'В обработке';
                                                                            break;
                                                                        case 'shipped':
                                                                            $statusClass = 'primary';
                                                                            $statusText = 'Отправлен';
                                                                            break;
                                                                        case 'delivered':
                                                                            $statusClass = 'success';
                                                                            $statusText = 'Доставлен';
                                                                            break;
                                                                        default:
                                                                            $statusClass = 'secondary';
                                                                            $statusText = $order['status'];
                                                                    }
                                                                    ?>
                                                                    <span class="badge bg-<?php echo $statusClass; ?>"><?php echo $statusText; ?></span>
                                                                </td>
                                                                <td><?php echo date('d.m.Y', strtotime($order['date'])); ?></td>
                                                                <td>
                                                                    <button class="btn btn-sm btn-primary" onclick="viewOrder(<?php echo $order['order_id']; ?>)">
                                                                        <i class="fa fa-eye"></i>
                                                                    </button>
                                                                </td>
                                                            </tr>
                                                            <?php endforeach; ?>
                                                        </tbody>
                                                    </table>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    <!-- Orders Tab End -->

                                    <!-- Wishlist Tab Start -->
                                    <div class="tab-pane fade" id="wishlist" role="tabpanel">
                                        <div class="card">
                                            <div class="card-header d-flex justify-content-between align-items-center">
                                                <h5 class="mb-0">Избранные товары</h5>
                                                <?php if (!empty($wishlistItems)): ?>
                                                <button class="btn btn-sm btn-outline-danger clear-wishlist">
                                                    <i class="fa fa-trash"></i> Очистить всё
                                                </button>
                                                <?php endif; ?>
                        </div>
                                            <div class="card-body">
                                                <div class="wishlist-items">
                                                    <?php if (!empty($wishlistItems)): ?>
                                                        <?php foreach ($wishlistItems as $item): ?>
                                                            <div class="wishlist-item" data-product-id="<?php echo $item['id']; ?>">
                                                                <div class="row align-items-center">
                                                                    <div class="col-md-2">
                                                                        <img src="data:<?php echo $item['img_type']; ?>;base64,<?php echo base64_encode($item['img']); ?>" 
                                                                             alt="<?php echo htmlspecialchars($item['name']); ?>" 
                                                                             class="img-fluid rounded">
                                                                    </div>
                                                                    <div class="col-md-4">
                                                                        <h6 class="product-name"><?php echo htmlspecialchars($item['name']); ?></h6>
                                                                        <p class="text-muted mb-0">Артикул: <?php echo htmlspecialchars($item['id']); ?></p>
                                                                    </div>
                                                                    <div class="col-md-2 text-center">
                                                                        <span class="product-price"><?php echo number_format($item['price'], 0, ',', ' '); ?> ₽</span>
                                                                    </div>
                                                                    <div class="col-md-2 text-center">
                                                                        <span class="stock-status text-success">В наличии</span>
                                                                    </div>
                                                                    <div class="col-md-2 text-end">
                                                                        <button class="btn btn-sm btn-primary mb-2 add-to-cart" 
                                                                                data-product-id="<?php echo $item['id']; ?>"
                                                                                data-name="<?php echo htmlspecialchars($item['name']); ?>"
                                                                                data-price="<?php echo $item['price']; ?>">
                                                                            <i class="fa fa-shopping-cart"></i>
                                                                        </button>
                                                                        <button class="btn btn-sm btn-danger remove-from-wishlist" 
                                                                                data-product-id="<?php echo $item['id']; ?>">
                                                                            <i class="fa fa-trash"></i>
                                                                        </button>
                                                                    </div>
                                                                </div>
                                                            </div>
                                                            <hr>
                                                        <?php endforeach; ?>
                                                    <?php else: ?>
                                                        <div class="text-center py-4">
                                                            <p>В избранном пока нет товаров</p>
                                                            <a href="shop.php" class="btn btn-primary">Перейти в магазин</a>
                                                        </div>
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    <!-- Wishlist Tab End -->

                                    <!-- Account Info Tab Start -->
                                    <div class="tab-pane fade" id="account-info" role="tabpanel">
                                        <div class="card">
                                            <div class="card-header">
                                                <h5 class="mb-0">Личные данные</h5>
                                    </div>
                                            <div class="card-body">
                                                <form action="update_user.php" method="POST" class="account-details-form">
                                                    <div class="row">
                                                        <div class="col-md-6">
                                            <div class="mb-3">
                                                                <label class="form-label">Имя</label>
                                                                <input type="text" class="form-control" name="first_name" value="<?php echo htmlspecialchars($_SESSION['first_name']); ?>">
                                            </div>
                                                        </div>
                                                        <div class="col-md-6">
                                            <div class="mb-3">
                                                                <label class="form-label">Фамилия</label>
                                                                <input type="text" class="form-control" name="last_name" value="<?php echo htmlspecialchars($_SESSION['last_name']); ?>">
                                                            </div>
                                                        </div>
                                            </div>
                                            <div class="mb-3">
                                                        <label class="form-label">Email</label>
                                                        <input type="email" class="form-control" name="email" value="<?php echo htmlspecialchars($userData['email']); ?>">
                                            </div>
                                            <div class="mb-3">
                                                        <label class="form-label">Телефон</label>
                                                        <input type="tel" class="form-control" name="phone" value="<?php echo htmlspecialchars($userData['phone'] ?? ''); ?>">
                                            </div>
                                                    <div class="mb-3">
                                                        <label class="form-label">Адрес доставки</label>
                                                        <textarea class="form-control" name="address" rows="3"><?php echo htmlspecialchars($userData['address'] ?? ''); ?></textarea>
                                                    </div>
                                                    <button type="submit" class="btn btn-primary">Сохранить изменения</button>
                                        </form>
                                    </div>
                                </div>
                            </div>
                                    <!-- Account Info Tab End -->

                                    <!-- Security Tab Start -->
                                    <div class="tab-pane fade" id="security" role="tabpanel">
                                        <div class="card">
                                            <div class="card-header">
                                                <h5 class="mb-0">Безопасность</h5>
        </div>
                                            <div class="card-body">
                                                <form action="update_password.php" method="POST">
                                                    <div class="mb-3">
                                                        <label class="form-label">Текущий пароль</label>
                                                        <input type="password" class="form-control" name="current_password" required>
                                                    </div>
                                                    <div class="mb-3">
                                                        <label class="form-label">Новый пароль</label>
                                                        <input type="password" class="form-control" name="new_password" required>
                                                    </div>
                                                    <div class="mb-3">
                                                        <label class="form-label">Подтвердите новый пароль</label>
                                                        <input type="password" class="form-control" name="confirm_password" required>
                                                    </div>
                                                    <button type="submit" class="btn btn-primary">Изменить пароль</button>
                                                </form>

                                                <hr class="my-4">

                                                <h6 class="mb-3">Двухфакторная аутентификация</h6>
                                                <div class="form-check form-switch">
                                                    <input class="form-check-input" type="checkbox" id="two-factor-auth">
                                                    <label class="form-check-label" for="two-factor-auth">Включить двухфакторную аутентификацию</label>
                            </div>
                        </div>
                                                </div>
                                            </div>
                                    <!-- Security Tab End -->

                                    <!-- Payment Methods Tab Start -->
                                    <div class="tab-pane fade" id="payment-methods" role="tabpanel">
                                        <div class="card">
                                            <div class="card-header d-flex justify-content-between align-items-center">
                                                <h5 class="mb-0">Способы оплаты</h5>
                                                <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#paymentMethodModal">
                                                    <i class="fa fa-plus"></i> Добавить способ оплаты
                                                </button>
                                            </div>
                                            <div class="card-body">
                                                <div class="payment-methods-list">
                                                    <!-- Список способов оплаты будет загружен через JavaScript -->
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    <!-- Payment Methods Tab End -->

                                    <!-- Notifications Tab Start -->
                                    <div class="tab-pane fade" id="notifications" role="tabpanel">
                                        <div class="card">
                                            <div class="card-header">
                                                <h5 class="mb-0">Уведомления</h5>
                                                </div>
                                            <div class="card-body">
                                                <div class="notification-list">
                                                    <div class="notification-item unread" data-notification-id="1">
                                                        <div class="d-flex align-items-center justify-content-between">
                                                            <div class="d-flex align-items-center">
                                                                <div class="notification-icon bg-primary text-white">
                                                                    <i class="fa fa-shopping-cart"></i>
                                            </div>
                                                                <div class="notification-content ms-3">
                                                                    <h6 class="mb-1">Заказ #123 выполнен</h6>
                                                                    <p class="text-muted small mb-0">15 марта 2024, 14:30</p>
                                        </div>
                                        </div>
                                                            <button class="btn btn-sm btn-outline-primary mark-as-read">
                                                                <i class="fa fa-check"></i> Прочитано
                                                            </button>
                                        </div>
                                </div>
                                                    <div class="notification-item unread" data-notification-id="2">
                                                        <div class="d-flex align-items-center justify-content-between">
                                                            <div class="d-flex align-items-center">
                                                                <div class="notification-icon bg-success text-white">
                                                                    <i class="fa fa-percent"></i>
                            </div>
                                                                <div class="notification-content ms-3">
                                                                    <h6 class="mb-1">Новая акция: скидка 15% на все двери</h6>
                                                                    <p class="text-muted small mb-0">14 марта 2024, 10:00</p>
                        </div>
                    </div>
                                                            <button class="btn btn-sm btn-outline-primary mark-as-read">
                                                                <i class="fa fa-check"></i> Прочитано
                                                            </button>
                </div>
            </div>
        </div>
    </div>
    </div>
    </div>
                                    <!-- Notifications Tab End -->

                                    <!-- Help Tab Start -->
                                    <div class="tab-pane fade" id="help" role="tabpanel">
                                        <div class="card">
                                            <div class="card-header bg-info text-white">
                                                <h5 class="mb-0"><i class="fa fa-question-circle me-2"></i>Справка и поддержка</h5>
                                            </div>
                                            <div class="card-body p-5" style="background: linear-gradient(135deg, #e0f7fa 0%, #fff 100%); border-radius: 0 0 15px 15px;">
                                                <div class="row align-items-center">
                                                    <div class="col-md-4 text-center mb-4 mb-md-0">
                                                        <img src="assets/images/help/faq-illustration.svg" alt="Справка" style="max-width: 220px;">
                                                    </div>
                                                    <div class="col-md-8">
                                                        <h3 class="mb-3" style="color: #007bff; font-weight: 700;">Добро пожаловать в раздел справки!</h3>
                                                        <p class="lead mb-4">Здесь вы найдете ответы на часто задаваемые вопросы, инструкции по использованию личного кабинета и советы по оформлению заказов.</p>
                                                        <ul class="list-group list-group-flush mb-4">
                                                            <li class="list-group-item bg-transparent"><strong>Для кого:</strong> Для покупателей дверей и товаров для дома, а также для менеджеров магазина.</li>
                                                            <li class="list-group-item bg-transparent"><strong>Как пользоваться:</strong> 
                                                                <ul class="ps-3">
                                                                    <li>Просматривайте и редактируйте свои личные данные во вкладке <b>Личные данные</b>.</li>
                                                                    <li>Следите за статусом заказов и скачивайте чеки во вкладке <b>Мои заказы</b>.</li>
                                                                    <li>Добавляйте товары в <b>Избранное</b> для быстрого доступа.</li>
                                                                    <li>Управляйте способами оплаты и настройками безопасности.</li>
                                                                    <li>Оформляйте возвраты прямо из карточки заказа.</li>
                                                                </ul>
                                                            </li>
                                                            <li class="list-group-item bg-transparent"><strong>Поддержка:</strong> Если у вас возникли вопросы, напишите нам на <a href="mailto:support@example.com">support@example.com</a> или воспользуйтесь формой обратной связи на сайте.</li>
                                                        </ul>
                                                        <div class="alert alert-info mt-4" style="font-size: 1.1em;">
                                                            <i class="fa fa-lightbulb-o me-2"></i>Совет: используйте вкладку <b>Уведомления</b>, чтобы не пропустить важные новости и акции!
                                                        </div>
                                                    </div>
                                                </div>
                                                <div class="row mt-5">
                                                    <div class="col-md-6">
                                                        <div class="card mb-4">
                                                            <div class="card-header bg-primary text-white">
                                                                <h5 class="mb-0"><i class="fa fa-book me-2"></i>Инструкции</h5>
                                                            </div>
                                                            <div class="card-body">
                                                                <p>Здесь вы найдете подробные инструкции по использованию всех функций личного кабинета.</p>
                                                                <a href="#" class="btn btn-outline-primary" onclick="toggleInstructions()">Подробнее</a>
                                                                <div id="instructionsContent" style="display: none; margin-top: 15px;">
                                                                    <h6>Подробные инструкции:</h6>
                                                                    <ul>
                                                                        <li>Шаг 1: Войдите в личный кабинет, используя свои учетные данные.</li>
                                                                        <li>Шаг 2: Перейдите в раздел "Личные данные" для редактирования информации.</li>
                                                                        <li>Шаг 3: В разделе "Мои заказы" вы можете отслеживать статус заказов и скачивать чеки.</li>
                                                                        <li>Шаг 4: Добавляйте товары в "Избранное" для быстрого доступа.</li>
                                                                        <li>Шаг 5: Управляйте способами оплаты и настройками безопасности в соответствующих разделах.</li>
                                                                    </ul>
                                                                </div>
                                                            </div>
                                                        </div>
                                                    </div>
                                                    <div class="col-md-6">
                                                        <div class="card mb-4">
                                                            <div class="card-header bg-success text-white">
                                                                <h5 class="mb-0"><i class="fa fa-comments me-2"></i>Часто задаваемые вопросы</h5>
                                                            </div>
                                                            <div class="card-body">
                                                                <p>Ответы на самые популярные вопросы о работе с личным кабинетом и оформлении заказов.</p>
                                                                <a href="#" class="btn btn-outline-success" onclick="toggleFAQ()">Подробнее</a>
                                                                <div id="faqContent" style="display: none; margin-top: 15px;">
                                                                    <h6>Часто задаваемые вопросы:</h6>
                                                                    <ul>
                                                                        <li><strong>Вопрос:</strong> Как изменить пароль?<br><strong>Ответ:</strong> Перейдите в раздел "Безопасность" и следуйте инструкциям.</li>
                                                                        <li><strong>Вопрос:</strong> Как оформить возврат?<br><strong>Ответ:</strong> В карточке заказа нажмите на кнопку "Возврат" и заполните форму.</li>
                                                                        <li><strong>Вопрос:</strong> Как добавить способ оплаты?<br><strong>Ответ:</strong> В разделе "Способы оплаты" нажмите "Добавить способ оплаты" и следуйте инструкциям.</li>
                                                                    </ul>
                                                                </div>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    <!-- Help Tab End -->
    </div>
                            </div>
                            <!-- My Account Tab Content End -->
                        </div>
                    </div>
                    <!-- My Account Page End -->
                        </div>
                    </div>
                        </div>
                    </div>

    <!-- Edit Profile Modal -->
    <div class="modal fade" id="editProfileModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Редактировать профиль</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <form id="profileForm" method="POST" enctype="multipart/form-data">
                        <div class="text-center mb-4">
                            <div class="profile-image-container">
                                <img src="<?php echo htmlspecialchars($userData['avatar_path'] ?? 'assets/images/profile/default-avatar.svg'); ?>" 
                                     class="rounded-circle profile-image" 
                                     style="width: 100px; height: 100px; object-fit: cover;">
                            </div>
                            <div class="mt-2">
                                <label class="btn btn-outline-primary btn-sm">
                                    <i class="fa fa-upload"></i> Загрузить фото
                                    <input type="file" name="avatar" id="avatarInput" hidden accept="image/*">
                                </label>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Имя пользователя</label>
                            <input type="text" class="form-control" name="username" value="<?php echo htmlspecialchars($userData['username'] ?? ''); ?>" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">О себе</label>
                            <textarea class="form-control" name="bio" rows="3"><?php echo htmlspecialchars($userData['bio'] ?? ''); ?></textarea>
                        </div>
                        <button type="submit" class="btn btn-primary w-100">Сохранить изменения</button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- МОДАЛЬНОЕ ОКНО: ДОБАВИТЬ/РЕДАКТИРОВАТЬ СПОСОБ ОПЛАТЫ -->
    <div class="modal fade" id="paymentMethodModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="paymentModalTitle">Добавить способ оплаты</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <form id="paymentMethodForm">
                        <input type="hidden" id="paymentMethodId">
                        <div class="mb-3">
                            <label class="form-label">Тип оплаты</label>
                            <select class="form-select" id="paymentTypeSelect" required>
                                <option value="card">Банковская карта</option>
                                <option value="qr">QR-код</option>
                            </select>
                        </div>
                        <div id="cardFieldsBlock">
                            <div class="mb-3">
                                <label class="form-label">Номер карты</label>
                                <input type="text" class="form-control" id="modalCardNumber" maxlength="19" placeholder="1234 5678 9012 3456" required>
                            </div>
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Срок действия</label>
                                    <input type="text" class="form-control" id="modalExpiry" maxlength="5" placeholder="MM/YY" required>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">CVV</label>
                                    <input type="text" class="form-control" id="modalCVV" maxlength="4" placeholder="123" required>
                                </div>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Имя владельца</label>
                                <input type="text" class="form-control" id="modalCardholderName" placeholder="IVAN IVANOV" required>
                            </div>
                        </div>
                        <div id="qrFieldsBlock" style="display:none;">
                            <div class="mb-3">
                                <label class="form-label">Комментарий к QR-коду</label>
                                <input type="text" class="form-control" id="modalQRComment" placeholder="Например: Заказ #123">
                            </div>
                        </div>
                        <div class="form-check mb-3">
                            <input class="form-check-input" type="checkbox" id="modalIsDefault">
                            <label class="form-check-label" for="modalIsDefault">Сделать основным</label>
                        </div>
                        <button type="submit" class="btn btn-primary w-100">Сохранить</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
    <!-- КОНЕЦ НОВОЙ ВЕРСТКИ -->

    <!-- Order Details Modal -->
    <div class="modal fade" id="orderDetailsModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Детали заказа #<span id="orderNumber"></span></h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <!-- Вкладки -->
                    <ul class="nav nav-tabs mb-3" id="orderTabs" role="tablist">
                        <li class="nav-item" role="presentation">
                            <button class="nav-link active" id="details-tab" data-bs-toggle="tab" data-bs-target="#details" type="button" role="tab">
                                <i class="fa fa-info-circle"></i> Информация
                            </button>
                        </li>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link" id="tracking-tab" data-bs-toggle="tab" data-bs-target="#tracking" type="button" role="tab">
                                <i class="fa fa-truck"></i> Отслеживание
                            </button>
                        </li>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link" id="return-tab" data-bs-toggle="tab" data-bs-target="#return" type="button" role="tab">
                                <i class="fa fa-undo"></i> Возврат
                            </button>
                        </li>
                    </ul>

                    <!-- Содержимое вкладок -->
                    <div class="tab-content" id="orderTabsContent">
                        <!-- Вкладка с информацией -->
                        <div class="tab-pane fade show active" id="details" role="tabpanel">
                            <div class="row">
                                <div class="col-md-6">
                                    <h6 class="mb-3">Информация о заказе</h6>
                                    <table class="table table-sm">
                                        <tr>
                                            <th>Дата заказа:</th>
                                            <td id="orderDate"></td>
                                        </tr>
                                        <tr>
                                            <th>Статус:</th>
                                            <td id="orderStatus"></td>
                                        </tr>
                                        <tr>
                                            <th>Сумма:</th>
                                            <td id="orderTotal"></td>
                                        </tr>
                                    </table>
                                </div>
                                <div class="col-md-6">
                                    <h6 class="mb-3">Информация о доставке</h6>
                                    <table class="table table-sm">
                                        <tr>
                                            <th>Получатель:</th>
                                            <td id="orderRecipient"></td>
                                        </tr>
                                        <tr>
                                            <th>Email:</th>
                                            <td id="orderEmail"></td>
                                        </tr>
                                        <tr>
                                            <th>Телефон:</th>
                                            <td id="orderPhone"></td>
                                        </tr>
                                    </table>
                                </div>
                            </div>
                            <div class="row mt-4">
                                <div class="col-12">
                                    <h6 class="mb-3">Товары в заказе</h6>
                                    <div class="table-responsive">
                                        <table class="table table-sm">
                                            <thead>
                                                <tr>
                                                    <th>Товар</th>
                                                    <th>Количество</th>
                                                    <th>Цена</th>
                                                    <th>Сумма</th>
                                                </tr>
                                            </thead>
                                            <tbody id="orderItems">
                                            </tbody>
                                            <tfoot>
                                                <tr>
                                                    <th colspan="3" class="text-end">Итого:</th>
                                                    <th id="orderTotalAmount"></th>
                                                </tr>
                                            </tfoot>
                                        </table>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Вкладка отслеживания -->
                        <div class="tab-pane fade" id="tracking" role="tabpanel">
                            <div class="tracking-timeline">
                                <div class="tracking-step" id="orderCreated">
                                    <div class="tracking-icon">
                                        <i class="fa fa-shopping-cart"></i>
                                    </div>
                                    <div class="tracking-content">
                                        <h6>Заказ создан</h6>
                                        <p class="tracking-date" id="orderCreatedDate"></p>
                                    </div>
                                </div>
                                <div class="tracking-step" id="orderProcessing">
                                    <div class="tracking-icon">
                                        <i class="fa fa-cog"></i>
                                    </div>
                                    <div class="tracking-content">
                                        <h6>В обработке</h6>
                                        <p class="tracking-date" id="orderProcessingDate"></p>
                                    </div>
                                </div>
                                <div class="tracking-step" id="orderShipped">
                                    <div class="tracking-icon">
                                        <i class="fa fa-truck"></i>
                                    </div>
                                    <div class="tracking-content">
                                        <h6>Отправлен</h6>
                                        <p class="tracking-date" id="orderShippedDate"></p>
                                        <p class="tracking-info" id="trackingNumber"></p>
                                    </div>
                                </div>
                                <div class="tracking-step" id="orderDelivered">
                                    <div class="tracking-icon">
                                        <i class="fa fa-check-circle"></i>
                                    </div>
                                    <div class="tracking-content">
                                        <h6>Доставлен</h6>
                                        <p class="tracking-date" id="orderDeliveredDate"></p>
                                    </div>
                                </div>
                            </div>
                            <div class="tracking-map mt-4" id="trackingMap">
                                <!-- Здесь будет карта -->
                            </div>
                        </div>

                        <!-- Вкладка возврата -->
                        <div class="tab-pane fade" id="return" role="tabpanel">
                            <div class="return-status mb-4">
                                <h6>Статус возврата</h6>
                                <div id="returnStatus" class="alert alert-info">
                                    <!-- Статус возврата будет добавлен через JavaScript -->
                                </div>
                            </div>
                            <form id="returnForm" class="needs-validation" novalidate>
                                <div class="mb-3">
                                    <label class="form-label">Причина возврата</label>
                                    <select class="form-select" name="return_reason" required>
                                        <option value="">Выберите причину</option>
                                        <option value="wrong_size">Не подходит размер</option>
                                        <option value="wrong_color">Не подходит цвет</option>
                                        <option value="quality_issue">Проблемы с качеством</option>
                                        <option value="changed_mind">Передумал</option>
                                        <option value="other">Другая причина</option>
                                    </select>
                                    <div class="invalid-feedback">
                                        Пожалуйста, выберите причину возврата
                                    </div>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Комментарий</label>
                                    <textarea class="form-control" name="return_comment" rows="3"></textarea>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Фотографии (если есть)</label>
                                    <input type="file" class="form-control" name="return_photos[]" multiple accept="image/*">
                                </div>
                                <button type="submit" class="btn btn-primary" id="submitReturn">
                                    <i class="fa fa-paper-plane"></i> Отправить запрос на возврат
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Закрыть</button>
                    <button type="button" class="btn btn-primary" id="downloadReceipt">
                        <i class="fa fa-download"></i> Скачать чек
                    </button>
                </div>
            </div>
        </div>
    </div>

    <style>
    .profile-card {
        background: white;
        border-radius: 15px;
        box-shadow: 0 0 20px rgba(0,0,0,.08);
    }
    
    .myaccount-tab-menu {
        background: white;
        border-radius: 15px;
        padding: 15px;
        box-shadow: 0 0 20px rgba(0,0,0,.08);
    }
    
    .myaccount-tab-menu .nav-link:hover,
    .myaccount-tab-menu .nav-link.active {
        background: var(--first-color);
        box-shadow: 0 4px 8px rgba(0,0,0,0.1);
        transform: translateY(-1px);
        position: relative;
        color: #666;
    }

    .myaccount-tab-menu .nav-link.active::before {
        content: '';
        position: absolute;
        left: 0;
        top: 0;
        bottom: 0;
        width: 4px;
        background: #666;
        border-radius: 0 4px 4px 0;
    }

    .myaccount-tab-menu .nav-link.active i {
        transform: scale(1.1);
        transition: transform 0.3s ease;
    }

    .myaccount-tab-menu .nav-link {
        padding: 12px 15px;
        margin-bottom: 5px;
        border-radius: 8px;
        color: #666;
        transition: all 0.3s ease;
        border: 1px solid transparent;
    }

    .myaccount-tab-menu .nav-link:hover {
        border-color: var(--first-color);
    }

    .myaccount-tab-menu .nav-link.text-danger:hover,
    .myaccount-tab-menu .nav-link.text-danger.active {
        background: #dc3545;
        border-color: #dc3545;
        color: #fff !important;
    }
    
    .dashboard-card {
        border-radius: 15px;
        padding: 20px;
        position: relative;
        overflow: hidden;
    }
    
    .dashboard-card .card-icon {
        position: absolute;
        right: 20px;
        bottom: 20px;
        font-size: 48px;
        opacity: 0.2;
    }
    
    .notification-item {
        padding: 15px;
        border-bottom: 1px solid #eee;
        transition: all 0.3s ease;
    }
    
    .notification-item:hover {
        background: #f8f9fa;
    }
    
    .notification-item.unread {
        background: #f0f7ff;
    }
    
    .notification-icon {
        width: 40px;
        height: 40px;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
    }
    
    .card {
        border-radius: 15px;
        border: none;
        box-shadow: 0 0 20px rgba(0,0,0,.08);
    }
    
    .card-header {
        background: white;
        border-bottom: 1px solid #eee;
        padding: 20px;
        border-radius: 15px 15px 0 0 !important;
    }
    
    .table th {
        font-weight: 600;
        background: #f8f9fa;
        border-bottom: 2px solid #eee;
    }
    
    .badge {
        padding: 6px 12px;
        border-radius: 30px;
    }

    .wishlist-item {
        padding: 15px 0;
        transition: all 0.3s ease;
    }

    .wishlist-item:hover {
        background: #f8f9fa;
    }

    .wishlist-item img {
        max-width: 100px;
        height: auto;
        object-fit: cover;
    }

    .product-name {
        margin-bottom: 5px;
        font-weight: 600;
    }

    .product-price {
        font-weight: 600;
        color: var(--first-color);
    }

    .stock-status {
        font-size: 0.9em;
    }

    .wishlist-item .btn {
        width: 35px;
        height: 35px;
        padding: 0;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        margin: 0 2px;
    }

    .clear-wishlist {
        font-size: 0.9em;
    }

    /* Стили для способов оплаты */
    .payment-method-item {
        padding: 15px;
        border: 1px solid #eee;
        border-radius: 10px;
        margin-bottom: 15px;
        transition: all 0.3s ease;
    }

    .payment-method-item:hover {
        box-shadow: 0 0 15px rgba(0,0,0,0.1);
    }

    .payment-method-icon {
        width: 50px;
        height: 50px;
        background: #f8f9fa;
        border-radius: 10px;
        display: flex;
        align-items: center;
        justify-content: center;
    }

    .payment-method-details h6 {
        color: #333;
        font-weight: 600;
    }

    .payment-method-actions {
        display: flex;
        justify-content: flex-end;
    }

    .payment-method-actions .btn {
        padding: 5px 15px;
    }

    /* Стили для модального окна добавления карты */
    #addPaymentMethodModal .form-control {
        border-radius: 8px;
        padding: 10px 15px;
    }

    #addPaymentMethodModal .input-group-text {
        background: #f8f9fa;
        border-left: none;
        border-radius: 0 8px 8px 0;
    }

    #addPaymentMethodModal .form-control:focus {
        border-color: #80bdff;
        box-shadow: 0 0 0 0.2rem rgba(0,123,255,.25);
    }

    /* Стили для отслеживания заказа */
    .tracking-timeline {
        position: relative;
        padding: 20px 0;
    }

    .tracking-timeline::before {
        content: '';
        position: absolute;
        left: 30px;
        top: 0;
        bottom: 0;
        width: 2px;
        background: #e9ecef;
    }

    .tracking-step {
        position: relative;
        padding-left: 70px;
        margin-bottom: 30px;
    }

    .tracking-step:last-child {
        margin-bottom: 0;
    }

    .tracking-icon {
        position: absolute;
        left: 0;
        width: 60px;
        height: 60px;
        background: #fff;
        border: 2px solid #e9ecef;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 24px;
        color: #6c757d;
    }

    .tracking-step.active .tracking-icon {
        background: var(--first-color);
        border-color: var(--first-color);
        color: #fff;
    }

    .tracking-step.completed .tracking-icon {
        background: #28a745;
        border-color: #28a745;
        color: #fff;
    }

    .tracking-content {
        background: #f8f9fa;
        padding: 15px;
        border-radius: 5px;
    }

    .tracking-content h6 {
        margin: 0 0 5px;
        font-weight: 600;
    }

    .tracking-date {
        font-size: 0.875rem;
        color: #6c757d;
        margin: 0;
    }

    .tracking-info {
        font-size: 0.875rem;
        color: #495057;
        margin: 5px 0 0;
    }

    /* Стили для формы возврата */
    .return-status {
        background: #f8f9fa;
        padding: 15px;
        border-radius: 5px;
    }

    .return-status .alert {
        margin: 0;
    }

    #returnForm {
        background: #f8f9fa;
        padding: 20px;
        border-radius: 5px;
    }
    
    /* Добавляем стили для строк таблицы заказов */
    #orders table tbody tr {
        cursor: pointer;
        transition: background-color 0.2s;
    }
    
    #orders table tbody tr:hover {
        background-color: rgba(0,0,0,.02);
    }
    
    /* Исключаем кнопки действий из кликабельной области */
    #orders table tbody tr .btn {
        cursor: default;
    }
    </style>

    <script>
    // Функция для просмотра деталей заказа
    function showOrderDetails(orderId) {
        console.log('Открытие деталей заказа:', orderId); // Добавляем логирование
        
        fetch(`get_order_details.php?id=${orderId}`)
            .then(response => {
                if (!response.ok) {
                    // Улучшаем сообщение об ошибке сети
                    throw new Error('Ошибка сети: ' + response.status + ' ' + response.statusText);
                }
                return response.json(); // Может вызвать ошибку, если ответ не JSON
            })
            .then(data => {
                console.log('Полученные данные:', data); // Логирование

                if (data.success) {
                    const order = data.order;

                    // --- ДОБАВЛЕНО: Проверка существования заказа и товаров ---
                    if (!order) {
                        console.error('Ошибка: Объект заказа отсутствует в ответе.', data);
                        alert('Ошибка: Неполные данные о заказе получены с сервера (отсутствует объект order).');
                        return; // Прерываем выполнение
                    }
                    if (!order.products) {
                         console.error('Ошибка: Массив продуктов отсутствует в объекте заказа.', data);
                         // Можно показать окно без товаров или вывести сообщение
                         // alert('Внимание: Список товаров для этого заказа недоступен.');
                         // Инициализируем пустым массивом, чтобы избежать ошибки forEach
                         order.products = [];
                    }
                    // --- КОНЕЦ ДОБАВЛЕННОЙ ПРОВЕРКИ ---

                    // Заполняем информацию в модальном окне
                    document.getElementById('orderNumber').textContent = order.id;
                    document.getElementById('orderDate').textContent = order.date;
                    document.getElementById('orderStatus').textContent = order.status;
                    document.getElementById('orderTotal').textContent = `${order.total_amount} ₽`;
                    document.getElementById('orderRecipient').textContent = order.user_name;
                    document.getElementById('orderEmail').textContent = order.email;
                    document.getElementById('orderPhone').textContent = order.phone_number || 'Не указан';
                    
                    // Заполняем таблицу товаров
                    const orderItems = document.getElementById('orderItems');
                    orderItems.innerHTML = '';
                    let totalAmount = 0;
                    
                    order.products.forEach(product => {
                        const row = document.createElement('tr');
                        row.innerHTML = `
                            <td>${product.name}</td>
                            <td>${product.quantity}</td>
                            <td>${product.price} ₽</td>
                            <td>${product.price * product.quantity} ₽</td>
                        `;
                        orderItems.appendChild(row);
                        totalAmount += product.price * product.quantity;
                    });
                    
                    document.getElementById('orderTotalAmount').textContent = `${totalAmount} ₽`;
                    
                    // Сохраняем ID заказа для скачивания чека
                    document.getElementById('downloadReceipt').dataset.orderId = orderId;
                    
                    // Обновляем статус отслеживания
                    updateTrackingStatus(order);
                    
                    // Обновляем статус возврата
                    updateReturnStatus(order);
                    
                    // Показываем модальное окно
                    const modalElement = document.getElementById('orderDetailsModal');
                    if (modalElement) {
                        const modal = new bootstrap.Modal(modalElement);
                        modal.show();
                        console.log('Модальное окно открыто'); // Добавляем логирование
                    } else {
                        console.error('Элемент модального окна не найден'); // Добавляем логирование ошибки
                    }
                } else {
                    console.error('Ошибка в данных:', data.message); // Добавляем логирование ошибки
                    alert('Ошибка при загрузке деталей заказа: ' + data.message);
                }
            })
            .catch(error => {
                console.error('Ошибка:', error);
                 // Отображаем более детальное сообщение об ошибке
                alert('Произошла ошибка при загрузке деталей заказа: ' + error.message);
            });
    }

    // Функция обновления статуса отслеживания
    function updateTrackingStatus(order) {
        const steps = {
            'orderCreated': order.date,
            'orderProcessing': order.status === 'processing' ? order.date : null,
            'orderShipped': order.status === 'shipped' ? order.date : null,
            'orderDelivered': order.status === 'delivered' ? order.date : null
        };

        // Обновляем статусы и даты для каждого шага
        Object.entries(steps).forEach(([stepId, date]) => {
            const stepElement = document.getElementById(stepId);
            if (stepElement) {
                const dateElement = stepElement.querySelector('.tracking-date');
                if (dateElement) {
                    dateElement.textContent = date || 'Ожидается';
                }
                
                // Обновляем классы для визуального отображения статуса
                if (date) {
                    stepElement.classList.add('completed');
                } else if (order.status === 'processing' && stepId === 'orderProcessing') {
                    stepElement.classList.add('active');
                }
            }
        });

        // Обновляем отображение статуса заказа
        const statusElement = document.getElementById('orderStatus');
        if (statusElement) {
            const statusText = {
                'pending': 'Ожидает обработки',
                'processing': 'В обработке',
                'shipped': 'Отправлен',
                'delivered': 'Доставлен',
                'cancelled': 'Отменен',
                'refunded': 'Возвращен',
                'return_requested': 'Запрошен возврат'
            }[order.status] || order.status;

            statusElement.textContent = statusText;
        }
    }

    // Функция обновления статуса возврата
    function updateReturnStatus(order) {
        const returnStatusElement = document.getElementById('returnStatus');
        if (!returnStatusElement) return;

        if (order.refund) {
            let statusClass = 'alert-info';
            let statusText = '';

            switch (order.refund.status) {
                case 'pending':
                    statusClass = 'alert-warning';
                    statusText = 'Запрос на возврат ожидает рассмотрения';
                    break;
                case 'approved':
                    statusClass = 'alert-success';
                    statusText = 'Возврат одобрен';
                    break;
                case 'rejected':
                    statusClass = 'alert-danger';
                    statusText = 'Возврат отклонен';
                    break;
                case 'completed':
                    statusClass = 'alert-success';
                    statusText = 'Возврат завершен';
                    break;
                case 'processing':
                    statusClass = 'alert-info';
                    statusText = 'Возврат в обработке';
                    break;
                case 'shipped':
                    statusClass = 'alert-info';
                    statusText = 'Возврат отправлен';
                    break;
                case 'delivered':
                    statusClass = 'alert-success';
                    statusText = 'Возврат доставлен';
                    break;
                case 'cancelled':
                    statusClass = 'alert-danger';
                    statusText = 'Возврат отменен';
                    break;
                case 'refunded':
                    statusClass = 'alert-success';
                    statusText = 'Возврат оформлен';
                    break;
                case 'return_requested':
                    statusClass = 'alert-warning';
                    statusText = 'Запрошен возврат';
                    break;
                default:
                    statusText = 'Статус возврата: ' + order.refund.status;
            }

            returnStatusElement.className = `alert ${statusClass}`;
            returnStatusElement.innerHTML = `
                <strong>${statusText}</strong><br>
                ${order.refund.reason ? `Причина: ${order.refund.reason}<br>` : ''}
                ${order.refund.comment ? `Комментарий: ${order.refund.comment}` : ''}
            `;
        } else {
            returnStatusElement.className = 'alert alert-info';
            returnStatusElement.innerHTML = 'Возврат не запрошен';
        }
    }

    // Обработчик для скачивания чека
    document.getElementById('downloadReceipt').addEventListener('click', function() {
        const orderId = this.dataset.orderId;
        window.location.href = `generate_receipt.php?id=${orderId}`;
    });

    // Добавляем обработчики кликов на строки таблицы заказов
    document.addEventListener('DOMContentLoaded', function() {
        const orderRows = document.querySelectorAll('#orders table tbody tr');
        orderRows.forEach(row => {
            row.addEventListener('click', function(e) {
                // Игнорируем клики по кнопкам действий
                if (e.target.closest('.btn')) {
                    return;
                }
                const orderId = this.querySelector('td:first-child').textContent.replace('#', '');
                showOrderDetails(orderId);
            });
        });
    });

    // Функция для повторного заказа
    function reorderItems(orderId) {
        // Здесь будет логика добавления товаров в корзину
        console.log('Повторный заказ:', orderId);
    }

    // Обработчик загрузки изображения профиля
    document.querySelector('input[name="avatar"]').addEventListener('change', function(e) {
        if (e.target.files && e.target.files[0]) {
            const file = e.target.files[0];
            
            // Проверка размера файла (не более 5MB)
            if (file.size > 5 * 1024 * 1024) {
                alert('Размер файла не должен превышать 5MB');
                return;
            }
            
            // Проверка типа файла
            if (!file.type.match('image.*')) {
                alert('Пожалуйста, выберите изображение');
                return;
            }
            
            const reader = new FileReader();
            reader.onload = function(e) {
                // Обновляем изображение в модальном окне
                document.querySelector('#editProfileModal img').src = e.target.result;
            }
            reader.readAsDataURL(file);
        }
    });

    // Обработка отправки формы редактирования профиля
    document.querySelector('#editProfileModal form').addEventListener('submit', function(e) {
        e.preventDefault();
        
        const formData = new FormData(this);
        
        // Показываем индикатор загрузки
        const submitBtn = this.querySelector('button[type="submit"]');
        const originalText = submitBtn.innerHTML;
        submitBtn.disabled = true;
        submitBtn.innerHTML = '<span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span> Сохранение...';
        
        fetch('update_profile.php', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                // Обновляем все изображения профиля на странице
                const newAvatarUrl = data.avatar_path || document.querySelector('.profile-card img').src;
                document.querySelectorAll('.profile-image img').forEach(img => {
                    img.src = newAvatarUrl;
                });
                
                // Закрываем модальное окно
                const modal = bootstrap.Modal.getInstance(document.querySelector('#editProfileModal'));
                modal.hide();
                
                // Показываем сообщение об успехе
                alert('Профиль успешно обновлен');
            } else {
                alert(data.message || 'Произошла ошибка при обновлении профиля');
            }
        })
        .catch(error => {
            console.error('Ошибка:', error);
            alert('Произошла ошибка при обновлении профиля');
        })
        .finally(() => {
            // Возвращаем кнопку в исходное состояние
            submitBtn.disabled = false;
            submitBtn.innerHTML = originalText;
        });
    });

    // Обработчик для кнопок "Прочитано"
    document.querySelectorAll('.mark-as-read').forEach(button => {
        button.addEventListener('click', function() {
            const notificationItem = this.closest('.notification-item');
            const notificationId = notificationItem.dataset.notificationId;
            
            // Здесь будет AJAX запрос к серверу для обновления статуса уведомления
            // fetch('update_notification.php', {
            //     method: 'POST',
            //     body: JSON.stringify({ notification_id: notificationId }),
            //     headers: {
            //         'Content-Type': 'application/json'
            //     }
            // });

            // Убираем класс unread
            notificationItem.classList.remove('unread');
            
            // Скрываем кнопку
            this.style.display = 'none';
            
            // Обновляем счетчик непрочитанных уведомлений
            const unreadCount = document.querySelectorAll('.notification-item.unread').length;
            const badge = document.querySelector('.nav-link[href="#notifications"] .badge');
            if (badge) {
                badge.textContent = unreadCount;
                if (unreadCount === 0) {
                    badge.style.display = 'none';
                }
            }
        });
    });

    // Обработчики для избранного
        document.addEventListener('DOMContentLoaded', function() {
        // Удаление отдельного товара из избранного
        document.querySelectorAll('.remove-from-wishlist').forEach(button => {
            button.addEventListener('click', function() {
                const productId = this.dataset.productId;
                const wishlistItem = this.closest('.wishlist-item');
                
                // AJAX запрос на удаление из избранного
                fetch('remove_from_wishlist.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify({ product_id: productId })
                })
                .then(response => response.json())
                        .then(data => {
                    if (data.success) {
                        wishlistItem.remove();
                        // Обновляем счетчик избранного в меню
                        updateWishlistCounter();
                    } else {
                        alert('Ошибка при удалении товара из избранного');
                    }
                })
                .catch(error => {
                    console.error('Ошибка:', error);
                    alert('Произошла ошибка при удалении товара');
                        });
                });
            });

        // Очистка всего списка избранного
        document.querySelector('.clear-wishlist').addEventListener('click', function() {
            if (confirm('Вы уверены, что хотите очистить весь список избранного?')) {
                fetch('clear_wishlist.php', {
                    method: 'POST'
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        document.querySelector('.wishlist-items').innerHTML = '';
                        // Обновляем счетчик избранного в меню
                        updateWishlistCounter();
                    } else {
                        alert('Ошибка при очистке списка избранного');
                    }
                })
                .catch(error => {
                    console.error('Ошибка:', error);
                    alert('Произошла ошибка при очистке списка');
                });
            }
        });

        // Добавление в корзину из избранного
        document.querySelectorAll('.add-to-cart').forEach(button => {
            button.addEventListener('click', function() {
                const productId = this.dataset.productId;
                
                fetch('add_to_cart.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify({ product_id: productId })
                })
                .then(response => response.json())
                    .then(data => {
                    if (data.success) {
                        alert('Товар успешно добавлен в корзину');
                        // Обновляем счетчик корзины
                        updateCartCounter();
                    } else {
                        alert('Ошибка при добавлении товара в корзину');
                    }
                })
                .catch(error => {
                    console.error('Ошибка:', error);
                    alert('Произошла ошибка при добавлении товара в корзину');
                    });
            });
        });

        // Функция обновления счетчика избранного
        function updateWishlistCounter() {
            const wishlistItems = document.querySelectorAll('.wishlist-item').length;
            const badge = document.querySelector('.nav-link[href="#wishlist"] .badge');
            if (badge) {
                if (wishlistItems > 0) {
                    badge.textContent = wishlistItems;
                    badge.style.display = 'inline';
                } else {
                    badge.style.display = 'none';
                }
            }
        }

        // Функция обновления счетчика корзины
        function updateCartCounter() {
            // Здесь код обновления счетчика корзины
        }
    });

    // Обработка переключения типа оплаты
    document.querySelectorAll('input[name="payment_type"]').forEach(radio => {
        radio.addEventListener('change', function() {
            const cardFields = document.getElementById('cardFields');
            const qrFields = document.getElementById('qrFields');
            
            if (this.value === 'card') {
                cardFields.style.display = 'block';
                qrFields.style.display = 'none';
            } else {
                cardFields.style.display = 'none';
                qrFields.style.display = 'block';
            }
        });
    });

    // Генерация QR-кода
    document.getElementById('generateQR')?.addEventListener('click', function() {
        const qrCode = document.getElementById('qrCode');
        const userId = <?php echo $_SESSION['user_id']; ?>;
        const timestamp = new Date().getTime();
        
        // Генерируем уникальный код для QR
        const qrData = `user_${userId}_${timestamp}`;
        
        // Очищаем предыдущий QR-код
        qrCode.innerHTML = '';
        
        // Генерируем новый QR-код
        QRCode.toCanvas(qrCode, qrData, function (error) {
            if (error) console.error(error);
        });
    });

    // Функция для загрузки способов оплаты
    function loadPaymentMethods() {
        fetch('get_payment_methods.php')
            .then(response => response.json())
            .then(data => {
                const container = document.querySelector('.payment-methods-list');
                container.innerHTML = '';
                
                if (!data.methods || data.methods.length === 0) {
                    container.innerHTML = '<div class="text-center py-4"><p>У вас пока нет добавленных способов оплаты</p></div>';
                    return;
                }
                
                data.methods.forEach(method => {
                    const methodHtml = `
                        <div class="payment-method-item mb-3">
                            <div class="d-flex align-items-center justify-content-between">
                                <div class="d-flex align-items-center">
                                    <div class="payment-icon me-3">
                                        <i class="fa ${method.type === 'card' ? 'fa-credit-card' : 'fa-qrcode'} fa-2x"></i>
                                    </div>
                                    <div class="payment-details">
                                        ${method.type === 'card' ? `
                                            <h6 class="mb-1">${method.card_number}</h6>
                                            <p class="small text-muted mb-0">${method.cardholder_name} | ${method.expiry}</p>
                                        ` : `
                                            <h6 class="mb-1">QR-код для оплаты</h6>
                                            <p class="small text-muted mb-0">${method.qr_comment || 'Без комментария'}</p>
                                        `}
                                    </div>
                                </div>
                                <div class="payment-actions">
                                    ${method.is_default ? '<span class="badge bg-success me-2">Основной</span>' : ''}
                                    <button class="btn btn-sm btn-outline-primary me-2" onclick="editPaymentMethod(${method.id})">
                                        <i class="fa fa-edit"></i>
                                    </button>
                                    <button class="btn btn-sm btn-outline-danger" onclick="deletePaymentMethod(${method.id})">
                                        <i class="fa fa-trash"></i>
                                    </button>
                                </div>
                            </div>
                        </div>
                    `;
                    container.insertAdjacentHTML('beforeend', methodHtml);
                });
            })
            .catch(error => {
                console.error('Ошибка:', error);
                alert('Ошибка при загрузке способов оплаты');
            });
    }

    // Функция для удаления способа оплаты
    function deletePaymentMethod(id) {
        if (confirm('Вы уверены, что хотите удалить этот способ оплаты?')) {
            fetch('delete_payment_method.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify({ method_id: id })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    loadPaymentMethods();
                } else {
                    throw new Error(data.message || 'Ошибка при удалении');
                }
            })
            .catch(error => {
                console.error('Ошибка:', error);
                alert(error.message || 'Ошибка при удалении способа оплаты');
            });
        }
    }

    // Обработчик отправки формы добавления/редактирования способа оплаты
    document.getElementById('paymentMethodForm').addEventListener('submit', function(e) {
        e.preventDefault();
        
        const paymentType = document.getElementById('paymentTypeSelect').value;
        const isDefault = document.getElementById('modalIsDefault').checked;
        
        let paymentData = {
            type: paymentType,
            is_default: isDefault
        };
        
        if (paymentType === 'card') {
            paymentData = {
                ...paymentData,
                card_number: document.getElementById('modalCardNumber').value,
                expiry: document.getElementById('modalExpiry').value,
                cvv: document.getElementById('modalCVV').value,
                cardholder_name: document.getElementById('modalCardholderName').value
            };
        } else {
            paymentData = {
                ...paymentData,
                qr_comment: document.getElementById('modalQRComment').value
            };
        }
        
        // Если есть ID метода, добавляем его для редактирования
        const methodId = this.dataset.methodId;
        if (methodId) {
            paymentData.method_id = methodId;
        }
        
        fetch('add_payment_method.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json'
            },
            body: JSON.stringify(paymentData)
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                // Закрываем модальное окно
                const modal = bootstrap.Modal.getInstance(document.getElementById('paymentMethodModal'));
                modal.hide();
                
                // Очищаем форму
                this.reset();
                delete this.dataset.methodId;
                
                // Обновляем список способов оплаты
                loadPaymentMethods();
                
                // Показываем сообщение об успехе
                alert('Способ оплаты успешно сохранен');
            } else {
                throw new Error(data.message || 'Ошибка при сохранении');
            }
        })
        .catch(error => {
            console.error('Ошибка:', error);
            alert(error.message || 'Ошибка при сохранении способа оплаты');
        });
    });

    // Обработчик изменения типа оплаты
    document.getElementById('paymentTypeSelect').addEventListener('change', function() {
        const cardFields = document.getElementById('cardFieldsBlock');
        const qrFields = document.getElementById('qrFieldsBlock');
        
        if (this.value === 'card') {
            cardFields.style.display = 'block';
            qrFields.style.display = 'none';
        } else {
            cardFields.style.display = 'none';
            qrFields.style.display = 'block';
        }
    });

    // Загружаем способы оплаты при загрузке страницы
    document.addEventListener('DOMContentLoaded', function() {
        loadPaymentMethods();
    });

    // Обработчик для формы возврата
    document.getElementById('returnForm')?.addEventListener('submit', function(e) {
        e.preventDefault();
        
        // Проверяем валидность формы
        if (!this.checkValidity()) {
            e.stopPropagation();
            this.classList.add('was-validated');
            return;
        }

        const formData = new FormData(this);
        formData.append('order_id', document.getElementById('orderNumber').textContent);

        // Отправляем данные на сервер
        fetch('submit_return.php', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                // Показываем сообщение об успехе
                const returnStatus = document.getElementById('returnStatus');
                returnStatus.className = 'alert alert-success';
                returnStatus.innerHTML = `
                    <strong>Спасибо за ваш запрос на возврат!</strong><br>
                    Мы получили ваше заявление и свяжемся с вами в ближайшее время для уточнения деталей.<br>
                    Пожалуйста, сохраните товар в оригинальной упаковке до получения дальнейших инструкций.
                `;

                // Скрываем форму
                this.style.display = 'none';

                // Обновляем статус возврата
                updateReturnStatus({
                    refund: {
                        status: 'pending',
                        reason: formData.get('return_reason'),
                        comment: formData.get('return_comment')
                    }
                });
            } else {
                throw new Error(data.message || 'Произошла ошибка при отправке запроса на возврат');
            }
        })
        .catch(error => {
            console.error('Ошибка:', error);
            alert(error.message || 'Произошла ошибка при отправке запроса на возврат');
        });
    });

    document.addEventListener("DOMContentLoaded", function() {
        // Загружаем корзину при загрузке страницы
        updateCart();
        
        // Показываем корзину при клике на иконку
        document.querySelector('.cart-visible').addEventListener('click', function() {
            // Перед обновлением очищаем содержимое корзины
            document.getElementById('cart-content').innerHTML = '';
            // Обновляем содержимое
            updateCart();
        });
    });

    function updateCart() {
        fetch('get_cart.php')
            .then(response => response.text())
            .then(data => {
                // Очищаем и обновляем содержимое корзины
                document.getElementById('cart-content').innerHTML = data;

                // Обновляем счетчик товаров в корзине
                let cartCount = <?= isset($_SESSION['cart']) ? count($_SESSION['cart']) : 0 ?>;
                document.querySelector('.header-action-num').textContent = cartCount;
            });
    }

    // Обработчик предварительного просмотра изображения
    document.getElementById('avatarInput').addEventListener('change', function(e) {
        const file = e.target.files[0];
        if (file) {
            // Проверка размера файла (не более 5MB)
            if (file.size > 5 * 1024 * 1024) {
                alert('Размер файла не должен превышать 5MB');
                this.value = '';
                return;
            }
            
            // Проверка типа файла
            if (!file.type.match('image.*')) {
                alert('Пожалуйста, выберите изображение');
                this.value = '';
                return;
            }
            
            const reader = new FileReader();
            reader.onload = function(e) {
                document.querySelector('.profile-image').src = e.target.result;
            };
            reader.readAsDataURL(file);
        }
    });

    // Обработка отправки формы профиля
    document.getElementById('profileForm').addEventListener('submit', function(e) {
        e.preventDefault();
        
        const formData = new FormData(this);
        const submitBtn = this.querySelector('button[type="submit"]');
        const originalText = submitBtn.innerHTML;
        
        // Показываем индикатор загрузки
        submitBtn.disabled = true;
        submitBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-2" role="status" aria-hidden="true"></span>Сохранение...';
        
        fetch('update_profile.php', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                // Обновляем все изображения профиля на странице
                const newAvatarUrl = data.avatar_path;
                if (newAvatarUrl) {
                    document.querySelectorAll('.profile-image').forEach(img => {
                        img.src = newAvatarUrl;
                    });
                }
                
                // Закрываем модальное окно
                const modal = bootstrap.Modal.getInstance(document.getElementById('editProfileModal'));
                modal.hide();
                
                // Показываем уведомление об успехе
                alert('Профиль успешно обновлен');
                
                // Обновляем страницу для отображения новых данных
                location.reload();
            } else {
                throw new Error(data.message || 'Произошла ошибка при обновлении профиля');
            }
        })
        .catch(error => {
            console.error('Ошибка:', error);
            alert(error.message || 'Произошла ошибка при обновлении профиля');
        })
        .finally(() => {
            // Возвращаем кнопку в исходное состояние
            submitBtn.disabled = false;
            submitBtn.innerHTML = originalText;
        });
    });

    document.addEventListener('DOMContentLoaded', function() {
        const profileForm = document.getElementById('profileForm');
        const fileInput = document.getElementById('avatarInput');
        const previewImage = document.getElementById('previewImage');
        const profileImage = document.querySelector('.profile-image img');
        const submitButton = document.querySelector('button[type="submit"]');

        fileInput.addEventListener('change', function(e) {
            const file = e.target.files[0];
            if (!file) return;

            // Проверка размера файла (5MB)
            if (file.size > 5 * 1024 * 1024) {
                alert('Размер файла не должен превышать 5MB');
                fileInput.value = '';
                return;
            }

            // Проверка типа файла
            if (!file.type.startsWith('image/')) {
                alert('Пожалуйста, выберите изображение');
                fileInput.value = '';
                return;
            }

            // Предпросмотр изображения
            const reader = new FileReader();
            reader.onload = function(e) {
                previewImage.src = e.target.result;
            };
            reader.readAsDataURL(file);
        });

        profileForm.addEventListener('submit', async function(e) {
            e.preventDefault();
            submitButton.disabled = true;
            submitButton.innerHTML = 'Сохранение...';

            try {
                const formData = new FormData(this);
                const response = await fetch('update_profile.php', {
                    method: 'POST',
                    body: formData
                });

                const result = await response.json();
                
                if (result.success) {
                    // Обновляем изображения профиля
                    if (result.avatar_path) {
                        const newImageUrl = result.avatar_path + '?t=' + new Date().getTime();
                        profileImage.src = newImageUrl;
                        document.querySelectorAll('.profile-image img').forEach(img => {
                            img.src = newImageUrl;
                        });
                    }
                    alert('Профиль успешно обновлен');
                } else {
                    alert(result.message || 'Произошла ошибка при обновлении профиля');
                }
            } catch (error) {
                console.error('Error:', error);
                alert('Произошла ошибка при обновлении профиля');
            } finally {
                submitButton.disabled = false;
                submitButton.innerHTML = 'Сохранить изменения';
            }
        });
    });

    function toggleInstructions() {
        var content = document.getElementById('instructionsContent');
        if (content.style.display === 'none') {
            content.style.display = 'block';
        } else {
            content.style.display = 'none';
        }
    }

    function toggleFAQ() {
        var content = document.getElementById('faqContent');
        if (content.style.display === 'none') {
            content.style.display = 'block';
        } else {
            content.style.display = 'none';
        }
    }
    </script>

<!-- Footer Section Start -->
<?php include 'includes/footer.php'; ?>
<!-- Footer Section End -->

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
    
    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="adminPage/js/payment_methods.js"></script>

    <!-- Payment Method Modal -->
    <div class="modal fade" id="paymentMethodModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Добавить способ оплаты</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <form id="paymentMethodForm">
                        <div class="mb-3">
                            <label class="form-label">Тип оплаты</label>
                            <select class="form-select" id="paymentTypeSelect" required>
                                <option value="card">Банковская карта</option>
                                <option value="qr">QR-код</option>
                            </select>
                        </div>

                        <!-- Поля для банковской карты -->
                        <div id="cardFieldsBlock">
                            <div class="mb-3">
                                <label class="form-label">Номер карты</label>
                                <input type="text" class="form-control" id="modalCardNumber" required pattern="[0-9]{16}" maxlength="16" placeholder="1234567890123456">
                            </div>
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label class="form-label">Срок действия</label>
                                        <input type="text" class="form-control" id="modalExpiry" required pattern="(0[1-9]|1[0-2])\/([0-9]{2})" maxlength="5" placeholder="MM/YY">
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label class="form-label">CVV</label>
                                        <input type="password" class="form-control" id="modalCVV" required pattern="[0-9]{3,4}" maxlength="4" placeholder="123">
                                    </div>
                                </div>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Имя владельца</label>
                                <input type="text" class="form-control" id="modalCardholderName" required placeholder="IVAN IVANOV">
                            </div>
                        </div>

                        <!-- Поля для QR-кода -->
                        <div id="qrFieldsBlock" style="display:none;">
                            <div class="mb-3">
                                <label class="form-label">Комментарий к QR-коду</label>
                                <input type="text" class="form-control" id="modalQRComment" placeholder="Например: Оплата заказа">
                            </div>
                        </div>

                        <div class="mb-3">
                            <div class="form-check">
                                <input type="checkbox" class="form-check-input" id="modalIsDefault">
                                <label class="form-check-label" for="modalIsDefault">Использовать как основной способ оплаты</label>
                            </div>
                        </div>

                        <button type="submit" class="btn btn-primary w-100">Сохранить</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</body>

</html>