<?php
session_start();
require_once 'includes/db.php';

// Проверка авторизации пользователя
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

$user_id = $_SESSION['user_id'];

// Получаем заказы пользователя
$sql = "SELECT o.*, 
        COUNT(oi.id) as items_count,
        GROUP_CONCAT(p.name SEPARATOR ', ') as product_names
        FROM orders o
        LEFT JOIN order_items oi ON o.id = oi.order_id
        LEFT JOIN products p ON oi.product_id = p.id
        WHERE o.user_id = ?
        GROUP BY o.id
        ORDER BY o.created_at DESC";

$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$orders = $result->fetch_all(MYSQLI_ASSOC);
?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Мои заказы</title>
    <link rel="stylesheet" href="assets/css/vendor/bootstrap.min.css">
    <link rel="stylesheet" href="assets/css/vendor/fontawesome.min.css">
    <link rel="stylesheet" href="assets/css/style.min.css">
    <style>
        .order-card {
            border: 1px solid #dee2e6;
            border-radius: 8px;
            margin-bottom: 20px;
            transition: all 0.3s ease;
        }
        .order-card:hover {
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
        }
        .order-header {
            background-color: #f8f9fa;
            padding: 15px;
            border-bottom: 1px solid #dee2e6;
            border-radius: 8px 8px 0 0;
        }
        .order-body {
            padding: 20px;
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
        <h1 class="mb-4">Мои заказы</h1>
        
        <?php if (empty($orders)): ?>
            <div class="alert alert-info">
                У вас пока нет заказов. <a href="shop.php">Перейти в магазин</a>
            </div>
        <?php else: ?>
            <?php foreach ($orders as $order): ?>
                <div class="order-card">
                    <div class="order-header d-flex justify-content-between align-items-center">
                        <div>
                            <h5 class="mb-0">Заказ #<?= $order['id'] ?></h5>
                            <small class="text-muted"><?= date('d.m.Y H:i', strtotime($order['created_at'])) ?></small>
                        </div>
                        <div>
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
                        </div>
                    </div>
                    <div class="order-body">
                        <div class="row">
                            <div class="col-md-8">
                                <h6>Товары в заказе:</h6>
                                <p><?= htmlspecialchars($order['product_names']) ?></p>
                                <p><strong>Количество товаров:</strong> <?= $order['items_count'] ?></p>
                            </div>
                            <div class="col-md-4 text-end">
                                <h5 class="mb-3">Итого: <?= number_format($order['total_amount'], 2, ',', ' ') ?> ₽</h5>
                                <a href="order-details.php?id=<?= $order['id'] ?>" class="btn btn-primary">
                                    Подробнее
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>

    <?php include 'includes/footer.php'; ?>

    <script src="assets/js/vendor/jquery-3.6.0.min.js"></script>
    <script src="assets/js/vendor/bootstrap.min.js"></script>
</body>
</html> 