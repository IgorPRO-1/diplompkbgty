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

require_once 'includes/db.php'; // Старое подключение - можно удалить или оставить

if (!isset($_GET['id'])) {
    header('Location: shop.php');
    exit();
}

$product_id = $_GET['id'];

// Получаем информацию о товаре
$sql = "SELECT * FROM products WHERE id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $product_id);
$stmt->execute();
$result = $stmt->get_result();
$product = $result->fetch_assoc();

if (!$product) {
    header('Location: shop.php');
    exit();
}

// Получаем отзывы для товара
$sql = "SELECT r.*, u.username FROM reviews r 
        LEFT JOIN users u ON r.user_id = u.id 
        WHERE r.product_id = ? 
        ORDER BY r.created_at DESC";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $product_id);
$stmt->execute();
$reviews = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// Получаем средний рейтинг
$sql = "SELECT AVG(rating) as avg_rating FROM reviews WHERE product_id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $product_id);
$stmt->execute();
$avg_rating = $stmt->get_result()->fetch_assoc()['avg_rating'] ?? 0;

if (isset($_GET['id'])) {
    $product_id = (int)$_GET['id'];
    
    // Получаем информацию о товаре
    $stmt = $conn->prepare("SELECT * FROM products WHERE id = ?");
    $stmt->bind_param("i", $product_id);
    $stmt->execute();
    $product = $stmt->get_result()->fetch_assoc();
    
    if ($product) {
        // Логируем просмотр товара, если пользователь авторизован
        if (isset($_SESSION['user_id'])) {
            logUserActivity($_SESSION['user_id'], 'view_product');
        }
        
        // ... existing code for displaying product ...
    } else {
        header("Location: 404.php");
        exit();
    }
}
?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($product['name']) ?> - Карточка товара</title>
    
    <!-- Подключение стилей -->
    <link rel="stylesheet" href="assets/css/vendor/bootstrap.min.css">
    <link rel="stylesheet" href="assets/css/vendor/fontawesome.min.css">
    <link rel="stylesheet" href="assets/css/style.min.css">
    
    <style>
        body {
            background-color: #f8f9fa;
        }
        .product-page-container {
            max-width: 1140px;
            margin: 40px auto;
            padding: 40px;
            padding-top: 60px;
            background-color: #fff;
            border-radius: 15px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            position: relative;
        }
        .product-image img {
            border-radius: 10px;
            /* object-fit: cover; */ /* Removed to prevent cropping */
            width: 100%; /* Ensure image fits container width */
            height: auto; /* Let height adjust based on width and aspect ratio */
            /* max-height: 500px; */ /* Removed to prevent cropping */
            display: block; /* Prevents extra space below image */
        }
        .product-details h2 {
            font-size: 2.5rem;
            font-weight: 600;
            color: #2c3e50;
            margin-bottom: 15px;
        }
        .rating-stars {
            color: #f1c40f;
            font-size: 1.2rem;
            margin-bottom: 10px;
        }
        .rating-stars .ml-2 {
            color: #7f8c8d;
            font-size: 0.9rem;
            margin-left: 8px;
        }
        .product-details .price {
            font-size: 2rem;
            font-weight: 700;
            color: #e74c3c;
            margin-bottom: 25px;
        }
        .product-details .description {
            color: #7f8c8d;
            line-height: 1.7;
            margin-bottom: 30px;
        }
        .product-actions .btn {
            padding: 10px 20px; /* Slightly smaller padding */
            font-size: 0.95rem; /* Slightly smaller font */
            font-weight: 600;
            border-radius: 8px; /* Less rounded corners for a modern look */
            margin-right: 10px;
            transition: all 0.3s ease;
            border: 2px solid transparent; /* Base border */
            line-height: 1.5;
            display: inline-flex; /* Align icon and text */
            align-items: center;
        }
        .product-actions .btn i {
            margin-right: 8px; /* Space between icon and text */
        }
         /* Cart Button Style */
        .product-actions .btn-primary {
            background-color: #2c3e50; /* Dark blue-grey */
            border-color: #2c3e50;
            color: #fff;
        }
        .product-actions .btn-primary:hover {
            background-color: #34495e; /* Slightly lighter on hover */
            border-color: #34495e;
            transform: translateY(-2px);
            box-shadow: 0 4px 10px rgba(0,0,0,0.1);
        }
        /* Wishlist Button Style */
        .product-actions .btn-outline-primary {
            background-color: #f8f9fa; /* Light background */
            color: #7f8c8d; /* Grey icon/text */
            border-color: #e9ecef; /* Light border */
            padding: 10px 12px; /* Adjust padding for icon-like button */
        }
        .product-actions .btn-outline-primary i {
            margin-right: 0; /* No margin if only icon is desired */
        }
        .product-actions .btn-outline-primary:hover,
        .product-actions .btn-outline-primary.active {
            background-color: #e74c3c; /* Red when active/hover */
            border-color: #e74c3c;
            color: #fff;
            transform: translateY(-2px);
            box-shadow: 0 4px 10px rgba(231, 76, 60, 0.2);
        }
        .product-actions .btn-outline-primary.active i,
        .product-actions .btn-outline-primary:hover i {
            color: #fff; /* Ensure icon color changes */
        }
        .reviews-section {
            margin-top: 50px;
            padding-top: 30px;
            border-top: 1px solid #eee;
        }
        .reviews-section h3, .review-form h4 {
            font-weight: 600;
            color: #2c3e50;
            margin-bottom: 25px;
        }
        .review-form {
            margin-top: 20px;
            padding: 25px;
            background-color: #fdfdfe;
            border: 1px solid #eee;
            border-radius: 10px;
        }
        .review-item {
            margin-bottom: 20px;
            padding: 20px;
            border: 1px solid #eee;
            border-radius: 10px;
            background-color: #fff;
        }
        .review-author {
             display: flex;
             justify-content: space-between;
             align-items: center;
             margin-bottom: 10px;
        }
        .review-author strong {
            color: #34495e;
        }
        .review-text {
            color: #7f8c8d;
            line-height: 1.6;
        }
        .star-rating {
            display: flex; /* Use flexbox */
            flex-direction: row-reverse; /* Reverse order */
            justify-content: flex-end; /* Align to the right */
            font-size: 0;
            margin-bottom: 10px; /* Add some spacing */
        }
        .star-rating input {
            display: none;
        }
        .star-rating label {
            /* float: right; Removed */
            padding: 0 3px; /* Adjust padding */
            font-size: 24px;
            color: #ddd;
            cursor: pointer;
            transition: color 0.2s ease; /* Add transition */
        }
        .star-rating label:before {
            content: '★';
        }
        .star-rating input:checked ~ label,
        .star-rating label:hover,
        .star-rating label:hover ~ label {
            color: #f1c40f; /* Single color for hover/checked */
        }
        /* Ensure form elements are styled well */
        .form-group {
            margin-bottom: 1.5rem;
        }
        .form-control {
            border-radius: 8px;
            border: 1px solid #ddd;
            padding: 10px 15px;
        }
        .form-control:focus {
            border-color: #3498db;
            box-shadow: 0 0 0 0.2rem rgba(52, 152, 219, 0.25);
        }

        .close-product-btn {
            padding: 8px 15px;
            background-color: #95a5a6;
            color: #fff;
            border-radius: 5px;
            text-decoration: none;
            transition: background-color 0.3s ease;
            position: absolute;
            top: 20px;
            right: 20px;
            z-index: 10;
        }
        .close-product-btn:hover {
            background-color: #7f8c8d;
            color: #fff;
        }

        /* Styles for new elements */
        .product-sku {
            font-size: 0.9rem;
            margin-bottom: 15px;
        }
        .discount-badge {
            background-color: #e74c3c; /* Red background */
            color: #fff;
            padding: 3px 8px;
            font-size: 0.8rem;
            font-weight: bold;
            border-radius: 4px;
            vertical-align: middle; /* Align with rating text */
        }
        .product-meta-actions .meta-action {
            color: #7f8c8d;
            font-size: 1.4rem; /* Larger icons */
            text-decoration: none;
            transition: color 0.3s ease;
        }
        .product-meta-actions .meta-action:hover,
        .product-meta-actions .meta-action.active {
            color: #e74c3c; /* Red hover/active for wishlist */
        }
        .product-meta-actions .meta-action.active .fa-heart-o {
             font-family: 'Font Awesome 5 Free'; /* Ensure correct font is used */
             font-weight: 900; /* Use solid style */
             content: "\f004"; /* Unicode for solid heart */
        }
        /* Tab Styles */
        .nav-tabs {
            border-bottom: 2px solid #dee2e6;
        }
        .nav-tabs .nav-link {
            color: #495057;
            border: none;
            border-bottom: 2px solid transparent;
            padding: 1rem 1.25rem;
            font-weight: 500;
            transition: all 0.2s ease;
        }
        .nav-tabs .nav-link:hover {
            border-bottom-color: #adb5bd;
            color: #000;
        }
        .nav-tabs .nav-link.active {
            color: #0d6efd; /* Bootstrap primary color */
            background-color: transparent;
            border-bottom-color: #0d6efd;
        }
        .tab-content {
            color: #495057; /* Base text color for tab content */
            line-height: 1.7;
        }
        .tab-content .description {
             margin-top: 0; /* Reset margin if needed */
        }

        /* Adjust review form/list inside tabs */
        #reviews .review-form {
             margin-top: 0;
             padding: 20px; /* Reset padding if needed */
             background-color: #f8f9fa; /* Keep light bg */
        }
         #reviews .reviews-list {
             margin-top: 30px;
        }

    </style>
</head>
<body>
    <!-- Header Section Start -->
    <?php // include 'includes/header.php'; // Закомментировано, т.к. файл отсутствует ?>
    <!-- Header Section End -->

    <div class="section section-margin">
        <div class="container product-page-container">
            <!-- Кнопка закрытия/возврата -->
            <a href="shop.php" class="close-product-btn">
                <i class="fa fa-times"></i> Назад к магазину
            </a>

            <div class="row">
                <div class="col-lg-5">
                    <!-- Изображение товара -->
                    <div class="product-image">
                        <?php
                        $imgData = $product['img'];
                        $base64Img = base64_encode($imgData);
                        $finfo = finfo_open(FILEINFO_MIME_TYPE);
                        $mimeType = finfo_buffer($finfo, $imgData);
                        finfo_close($finfo);
                        $imgSrc = 'data:' . $mimeType . ';base64,' . $base64Img;
                        ?>
                        <img src="<?= $imgSrc ?>" alt="<?= htmlspecialchars($product['name']) ?>" class="w-100">
                    </div>
                </div>
                
                <div class="col-lg-7">
                    <!-- Информация о товаре -->
                    <div class="product-details">
                        <!-- Title -->
                        <h2><?= htmlspecialchars($product['name']) ?></h2>
                        <!-- SKU (if available) -->
                        <?php if (!empty($product['sku'])): ?>
                            <p class="product-sku text-muted">Артикул: <?= htmlspecialchars($product['sku']) ?></p>
                        <?php endif; ?>

                        <!-- Rating & Price Row -->
                        <div class="d-flex align-items-center mb-3">
                            <div class="rating-stars me-3">
                                <?php
                                $rating = round($avg_rating);
                                for ($i = 1; $i <= 5; $i++) {
                                    echo '<i class="fa fa-star' . ($i <= $rating ? '' : '-o') . '"></i>';
                                }
                                ?>
                                <span class="ms-2">(<?= number_format($avg_rating, 1) ?>)</span>
                            </div>
                            <!-- Discount Badge (if available) -->
                            <?php if (!empty($product['discount_percentage']) && $product['discount_percentage'] > 0): ?>
                                <span class="discount-badge ms-3">-<?= $product['discount_percentage'] ?>%</span>
                            <?php endif; ?>
                        </div>
                        
                        <!-- Price -->
                        <h3 class="price mb-4">₽<?= number_format($product['price'], 2, ',', ' ') ?></h3>
                        
                        <!-- Meta Actions (Share/Wishlist Icons) -->
                        <div class="product-meta-actions mb-4">
                             <a href="#" class="meta-action me-3" title="Поделиться"><i class="fa fa-share-alt"></i></a>
                             <a href="#" class="meta-action add-to-wishlist" title="В избранное" 
                                data-id="<?= $product['id'] ?>">
                                 <i class="fa fa-heart-o"></i> <!-- Start with outline heart -->
                             </a>
                        </div>

                        <!-- Add to Cart Button -->
                        <div class="product-actions mb-4">
                            <button class="btn btn-primary add-to-cart" data-id="<?= $product['id'] ?>" 
                                    data-name="<?= htmlspecialchars($product['name']) ?>" 
                                    data-price="<?= $product['price'] ?>">
                                <i class="fa fa-shopping-cart mr-2"></i> В корзину
                            </button>
                            <!-- Removed old wishlist button -->
                        </div>

                        <!-- Tabs Navigation -->
                        <ul class="nav nav-tabs mt-5" id="productTab" role="tablist">
                            <li class="nav-item" role="presentation">
                                <button class="nav-link active" id="description-tab" data-bs-toggle="tab" data-bs-target="#description" type="button" role="tab" aria-controls="description" aria-selected="true">Описание</button>
                            </li>
                            <li class="nav-item" role="presentation">
                                <button class="nav-link" id="specs-tab" data-bs-toggle="tab" data-bs-target="#specs" type="button" role="tab" aria-controls="specs" aria-selected="false">Характеристики</button>
                            </li>
                            <li class="nav-item" role="presentation">
                                <button class="nav-link" id="reviews-tab" data-bs-toggle="tab" data-bs-target="#reviews" type="button" role="tab" aria-controls="reviews" aria-selected="false">Отзывы (<?= count($reviews) ?>)</button>
                            </li>
                        </ul>

                        <!-- Tab Content -->
                        <div class="tab-content pt-4" id="productTabContent">
                            <!-- Description Tab Pane -->
                            <div class="tab-pane fade show active" id="description" role="tabpanel" aria-labelledby="description-tab">
                                <p class="description"><?= nl2br(htmlspecialchars($product['description'] ?? 'Описание отсутствует')) ?></p>
                            </div>
                            <!-- Specifications Tab Pane -->
                            <div class="tab-pane fade" id="specs" role="tabpanel" aria-labelledby="specs-tab">
                                <p>Здесь будут характеристики товара (например, материал, размеры, цвет и т.д.). Данные пока отсутствуют.</p>
                                <!-- Add table or list for specs if data becomes available -->
                            </div>
                            <!-- Reviews Tab Pane -->
                            <div class="tab-pane fade" id="reviews" role="tabpanel" aria-labelledby="reviews-tab">
                                 <?php if (isset($_SESSION['user_id'])): ?>
                                <!-- Форма добавления отзыва -->
                                <div class="review-form mb-4">
                                    <h4>Оставить отзыв</h4>
                                    <form id="reviewForm" method="POST" action="add_review.php">
                                        <input type="hidden" name="product_id" value="<?= $product_id ?>">
                                        <div class="form-group">
                                            <label>Ваша оценка:</label>
                                            <div class="star-rating">
                                                <?php for($i = 5; $i >= 1; $i--): ?>
                                                <input type="radio" id="star<?= $i ?>" name="rating" value="<?= $i ?>" required>
                                                <label for="star<?= $i ?>"></label>
                                                <?php endfor; ?>
                                            </div>
                                        </div>
                                        <div class="form-group mt-3">
                                            <label for="review">Ваш отзыв:</label>
                                            <textarea class="form-control" id="review" name="review" rows="3" required></textarea>
                                        </div>
                                        <button type="submit" class="btn btn-primary mt-3">Отправить отзыв</button>
                                    </form>
                                </div>
                                <?php endif; ?>

                                <!-- Список отзывов -->
                                <div class="reviews-list">
                                    <?php if (!empty($reviews)): ?>
                                        <?php foreach ($reviews as $review): ?>
                                            <div class="review-item">
                                                <div class="rating-stars">
                                                    <?php
                                                    for ($i = 1; $i <= 5; $i++) {
                                                        echo '<i class="fa fa-star' . ($i <= $review['rating'] ? '' : '-o') . '"></i>';
                                                    }
                                                    ?>
                                                </div>
                                                <p class="review-author">
                                                    <strong><?= htmlspecialchars($review['username'] ?? 'Анонимный пользователь') ?></strong>
                                                    <small class="text-muted">
                                                        <?= date('d.m.Y', strtotime($review['created_at'])) ?>
                                                    </small>
                                                </p>
                                                <p class="review-text"><?= htmlspecialchars($review['review_text']) ?></p>
                                            </div>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <p>Пока нет отзывов о товаре.</p>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div> <!-- End product-details -->
                </div>
            </div>

            <!-- Отзывы -->
            <!-- Removed the separate reviews row/section as it's now in tabs -->
           <!-- <div class="row reviews-section"> 
                <div class="col-12">
                    <h3>Отзывы о товаре</h3>
                 </div> 
            </div> -->
        </div>
    </div>

    <!-- Footer Section Start -->
    <?php // include 'includes/footer.php'; // Закомментировано, т.к. файл отсутствует ?>
    <!-- Footer Section End -->

    <!-- Скрипты -->
    <script src="assets/js/vendor/jquery-3.6.0.min.js"></script>
    <script src="assets/js/vendor/bootstrap.min.js"></script>
    <script>
        // Добавление в корзину
        $('.add-to-cart').click(function() {
            const productId = $(this).data('id');
            const productName = $(this).data('name');
            const productPrice = $(this).data('price');

            $.ajax({
                url: 'add_to_cart.php',
                method: 'POST',
                data: {
                    id: productId,
                    name: productName,
                    price: productPrice
                },
                success: function(response) {
                    const data = JSON.parse(response);
                    if (data.success) {
                        // Обновляем счетчик корзины
                        $('.header-action-num').text(data.cartCount);
                        // Показываем уведомление
                        alert(data.message);
                    } else {
                        alert('Ошибка при добавлении товара в корзину');
                    }
                },
                error: function() {
                    alert('Произошла ошибка при добавлении товара в корзину');
                }
            });
        });

        // Добавление в избранное
        $('.add-to-wishlist').click(function() {
            const productId = $(this).data('id');
            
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
                    // Update icon to filled heart and add active class
                    const heartIcon = $(this).find('i');
                    heartIcon.removeClass('fa-heart-o').addClass('fa-heart'); 
                    $(this).addClass('active'); 
                    alert('Товар добавлен в избранное');
                } else {
                     if (data.message === 'Товар уже в избранном') {
                        // Ensure icon is filled heart and class is active
                        const heartIcon = $(this).find('i');
                        heartIcon.removeClass('fa-heart-o').addClass('fa-heart');
                        $(this).addClass('active');
                    }
                    alert(data.message || 'Ошибка при добавлении в избранное');
                }
            });
        });

        // Отправка формы отзыва
        $('#reviewForm').submit(function(e) {
            e.preventDefault();
            
            $.post('add_review.php', $(this).serialize(), function(response) {
                if (response.success) {
                    alert('Спасибо за ваш отзыв!');
                    location.reload();
                } else {
                    alert(response.message || 'Произошла ошибка при отправке отзыва');
                }
            }, 'json');
        });
    </script>
</body>
</html> 