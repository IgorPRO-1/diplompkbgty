<?php
require_once 'includes/db.php';
require_once 'includes/user_activity.php';

// Проверяем авторизацию
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $postId = (int)$_POST['post_id'];
    $comment = $_POST['comment'];
    
    // Добавляем комментарий
    $stmt = $conn->prepare("INSERT INTO blog_comments (user_id, post_id, comment, created_at) VALUES (?, ?, ?, NOW())");
    $stmt->bind_param("iis", $_SESSION['user_id'], $postId, $comment);
    
    if ($stmt->execute()) {
        // Логируем комментарий в блоге
        logUserActivity($_SESSION['user_id'], 'comment_blog');
        
        $_SESSION['success_message'] = "Комментарий успешно добавлен";
    } else {
        $_SESSION['error_message'] = "Ошибка при добавлении комментария";
    }
    
    header("Location: blog.php?id=" . $postId);
    exit();
}

// ... existing code ... 