<?php
session_start();
require_once 'includes/db.php';
require_once 'includes/user_activity.php';

// Проверяем авторизацию
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $productId = (int)$_POST['product_id'];
    $rating = (int)$_POST['rating'];
    $comment = $_POST['comment'];
    
    // Добавляем отзыв
    $stmt = $conn->prepare("INSERT INTO reviews (user_id, product_id, rating, comment, created_at) VALUES (?, ?, ?, ?, NOW())");
    $stmt->bind_param("iiis", $_SESSION['user_id'], $productId, $rating, $comment);
    
    if ($stmt->execute()) {
        // Логируем написание отзыва
        logUserActivity($_SESSION['user_id'], 'write_review');
        
        $_SESSION['success_message'] = "Отзыв успешно добавлен";
    } else {
        $_SESSION['error_message'] = "Ошибка при добавлении отзыва";
    }
    
    header("Location: product.php?id=" . $productId);
    exit();
}

// Проверяем наличие всех необходимых данных
if (!isset($_POST['product_id'], $_POST['rating'], $_POST['review'])) {
    echo json_encode(['success' => false, 'message' => 'Не все данные предоставлены']);
    exit();
}

$user_id = $_SESSION['user_id'];
$product_id = $_POST['product_id'];
$rating = intval($_POST['rating']);
$review_text = trim($_POST['review']);

// Проверяем валидность рейтинга
if ($rating < 1 || $rating > 5) {
    echo json_encode(['success' => false, 'message' => 'Некорректный рейтинг']);
    exit();
}

// Проверяем, не оставлял ли пользователь уже отзыв на этот товар
$check_sql = "SELECT id FROM reviews WHERE user_id = ? AND product_id = ?";
$check_stmt = $conn->prepare($check_sql);
$check_stmt->bind_param("ii", $user_id, $product_id);
$check_stmt->execute();
$existing_review = $check_stmt->get_result()->fetch_assoc();

if ($existing_review) {
    // Обновляем существующий отзыв
    $sql = "UPDATE reviews SET rating = ?, review_text = ?, updated_at = NOW() WHERE user_id = ? AND product_id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("isii", $rating, $review_text, $user_id, $product_id);
} else {
    // Добавляем новый отзыв
    $sql = "INSERT INTO reviews (user_id, product_id, rating, review_text, created_at) VALUES (?, ?, ?, ?, NOW())";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("iiis", $user_id, $product_id, $rating, $review_text);
}

if ($stmt->execute()) {
    // Логируем написание отзыва
    logUserActivity($user_id, 'write_review');
    
    echo json_encode(['success' => true]);
} else {
    echo json_encode(['success' => false, 'message' => 'Ошибка при сохранении отзыва']);
}

$stmt->close();
$conn->close();
?> 