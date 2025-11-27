<?php
require_once 'includes/db.php';
require_once 'includes/user_activity.php';

// ... existing code ...

if (isset($_GET['id'])) {
    $postId = (int)$_GET['id'];
    
    // Получаем пост блога
    $stmt = $conn->prepare("SELECT * FROM blog_posts WHERE id = ?");
    $stmt->bind_param("i", $postId);
    $stmt->execute();
    $post = $stmt->get_result()->fetch_assoc();
    
    if ($post) {
        // Логируем просмотр блога, если пользователь авторизован
        if (isset($_SESSION['user_id'])) {
            logUserActivity($_SESSION['user_id'], 'view_blog');
        }
        
        // ... existing code for displaying blog post ...
    } else {
        header("Location: 404.php");
        exit();
    }
}

// ... existing code ... 