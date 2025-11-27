/**
 * Проверяет, является ли текущий пользователь администратором
 * @return bool
 */
function isAdmin() {
    session_start();
    return isset($_SESSION['admin_id']) && !empty($_SESSION['admin_id']);
} 