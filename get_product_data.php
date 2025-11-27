<?php
require_once 'includes/db.php';

if (!isset($_GET['id'])) {
    echo json_encode(['error' => 'ID товара не указан']);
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
    echo json_encode(['error' => 'Товар не найден']);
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
$avg_rating = $stmt->get_result()->fetch_assoc()['avg_rating'];

// Подготавливаем изображение
$imgData = $product['img'];
$base64Img = base64_encode($imgData);
$finfo = finfo_open(FILEINFO_MIME_TYPE);
$mimeType = finfo_buffer($finfo, $imgData);
finfo_close($finfo);
$imgSrc = 'data:' . $mimeType . ';base64,' . $base64Img;

// Формируем ответ
$response = [
    'id' => $product['id'],
    'name' => $product['name'],
    'price' => $product['price'],
    'description' => $product['description'] ?? '',
    'image' => $imgSrc,
    'rating' => floatval($avg_rating),
    'reviews' => $reviews
];

echo json_encode($response);
?> 