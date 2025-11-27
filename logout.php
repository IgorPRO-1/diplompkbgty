<?php
// Начинаем сессию
session_start();

// Удаляем все данные сессии
session_unset();

// Закрываем сессию
session_destroy();

// Перенаправляем пользователя на страницу входа
header('Location: login.html');
exit;
?>
