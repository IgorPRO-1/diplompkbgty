<?php
session_start();
require_once 'includes/db.php';

// Проверка авторизации пользователя
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

// Проверка наличия ID заказа
if (!isset($_GET['id'])) {
    header('Location: my-orders.php');
    exit();
}

$order_id = (int)$_GET['id'];
$user_id = $_SESSION['user_id'];

// Получаем информацию о заказе
$sql = "SELECT o.*, 
        u.username, u.email, u.phone
        FROM orders o
        JOIN users u ON o.user_id = u.id
        WHERE o.id = ? AND o.user_id = ?";

$stmt = $conn->prepare($sql);
$stmt->bind_param("ii", $order_id, $user_id);
$stmt->execute();
$order = $stmt->get_result()->fetch_assoc();

if (!$order) {
    header('Location: my-orders.php');
    exit();
}

// Получаем товары заказа
$sql = "SELECT oi.*, p.name, p.img
        FROM order_items oi
        JOIN products p ON oi.product_id = p.id
        WHERE oi.order_id = ?";

$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $order_id);
$stmt->execute();
$items = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Детали заказа #<?= $order['id'] ?></title>
    <link rel="stylesheet" href="assets/css/vendor/bootstrap.min.css">
    <link rel="stylesheet" href="assets/css/vendor/fontawesome.min.css">
    <link rel="stylesheet" href="assets/css/style.min.css">
    <style>
        .order-details-card {
            border: 1px solid #dee2e6;
            border-radius: 8px;
            margin-bottom: 20px;
        }
        .order-header {
            background-color: #f8f9fa;
            padding: 20px;
            border-bottom: 1px solid #dee2e6;
        }
        .order-body {
            padding: 20px;
        }
        .product-item {
            display: flex;
            align-items: center;
            padding: 15px;
            border-bottom: 1px solid #dee2e6;
        }
        .product-item:last-child {
            border-bottom: none;
        }
        .product-image {
            width: 80px;
            height: 80px;
            object-fit: cover;
            border-radius: 4px;
            margin-right: 15px;
        }
        .status-badge {
            padding: 5px 10px;
            border-radius: 15px;
            font-size: 0.9em;
        }
        .status-pending { background-color: #ffc107; color: #000; }
        .status-processing { background-color: #17a2b8; color: #fff; }
        .status-completed { background-color: #28a745; color: #fff; }
        .status-cancelled { background-color: #dc3545; color: #fff; }
    </style>
</head>
<body>
    <?php include 'includes/header.php'; ?>

    <div class="container mt-5 mb-5">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h1>Детали заказа #<?= $order['id'] ?></h1>
            <a href="my-orders.php" class="btn btn-outline-primary">
                <i class="fa fa-arrow-left"></i> Назад к заказам
            </a>
        </div>

        <div class="order-details-card">
            <div class="order-header">
                <div class="row">
                    <div class="col-md-6">
                        <h5>Информация о заказе</h5>
                        <p class="mb-1"><strong>Дата заказа:</strong> <?= date('d.m.Y H:i', strtotime($order['created_at'])) ?></p>
                        <p class="mb-1"><strong>Статус:</strong> 
                            <span class="status-badge status-<?= $order['status'] ?>">
                                <?php
                                $status_labels = [
                                    'pending' => 'Ожидает обработки',
                                    'processing' => 'В обработке',
                                    'completed' => 'Завершен',
                                    'cancelled' => 'Отменен'
                                ];
                                echo $status_labels[$order['status']];
                                ?>
                            </span>
                        </p>
                    </div>
                    <div class="col-md-6">
                        <h5>Информация о покупателе</h5>
                        <p class="mb-1"><strong>Имя:</strong> <?= htmlspecialchars($order['username']) ?></p>
                        <p class="mb-1"><strong>Email:</strong> <?= htmlspecialchars($order['email']) ?></p>
                        <?php if ($order['phone']): ?>
                            <p class="mb-1"><strong>Телефон:</strong> <?= htmlspecialchars($order['phone']) ?></p>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <div class="order-body">
                <h5 class="mb-3">Товары в заказе</h5>
                <?php foreach ($items as $item): ?>
                    <div class="product-item">
                        <?php
                        $imgData = $item['img'];
                        $base64Img = base64_encode($imgData);
                        $finfo = finfo_open(FILEINFO_MIME_TYPE);
                        $mimeType = finfo_buffer($finfo, $imgData);
                        finfo_close($finfo);
                        $imgSrc = 'data:' . $mimeType . ';base64,' . $base64Img;
                        ?>
                        <img src="<?= $imgSrc ?>" alt="<?= htmlspecialchars($item['name']) ?>" class="product-image">
                        <div class="flex-grow-1">
                            <h6 class="mb-1"><?= htmlspecialchars($item['name']) ?></h6>
                            <p class="mb-0 text-muted">Количество: <?= $item['quantity'] ?> шт.</p>
                        </div>
                        <div class="text-end">
                            <p class="mb-0"><strong><?= number_format($item['price'], 2, ',', ' ') ?> ₽</strong></p>
                            <p class="mb-0 text-muted"><?= number_format($item['price'] * $item['quantity'], 2, ',', ' ') ?> ₽</p>
                        </div>
                    </div>
                <?php endforeach; ?>

                <div class="mt-4 pt-3 border-top">
                    <div class="row">
                        <div class="col-md-6">
                            <h5>Итого к оплате:</h5>
                        </div>
                        <div class="col-md-6 text-end">
                            <h4 class="text-primary"><?= number_format($order['total_amount'], 2, ',', ' ') ?> ₽</h4>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <?php include 'includes/footer.php'; ?>

    <script src="assets/js/vendor/jquery-3.6.0.min.js"></script>
    <script src="assets/js/vendor/bootstrap.min.js"></script>
</body>
</html> 