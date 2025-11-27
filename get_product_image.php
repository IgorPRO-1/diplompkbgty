<?php
require_once __DIR__ . '/includes/db.php';

if (!isset($_GET['id'])) {
    http_response_code(404);
    exit;
}

$id = (int)$_GET['id'];
$stmt = $pdo->prepare("SELECT img FROM products WHERE id = ?");
$stmt->execute([$id]);
$row = $stmt->fetch(PDO::FETCH_ASSOC);

if ($row && !empty($row['img'])) {
    $imgData = $row['img'];
    // Определяем MIME-тип изображения
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->buffer($imgData);
    header("Content-Type: $mime");
    echo $imgData;
} else {
    // Если нет картинки — отдаём заглушку
    header("Content-Type: image/png");
    readfile('assets/images/no-image.png');
} 