<?php
session_start();

// Очищаем буфер вывода
ob_clean();

// Добавляем базовые стили для корзины
echo '<style>
* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

.cart-wrapper {
    font-family: Arial, sans-serif;
    color: #333;
    padding: 0;
    margin: 0;
    width: 100%;
}

.cart-item {
    display: flex;
    align-items: center;
    padding: 15px;
    border-bottom: 1px solid #eee;
    position: relative;
}

.cart-item-image {
    width: 60px;
    height: 60px;
    object-fit: cover;
    border-radius: 4px;
    margin-right: 15px;
    border: 1px solid #eee;
}

.cart-item-info {
    flex: 1;
}

.cart-item-title {
    font-size: 14px;
    font-weight: 500;
    margin-bottom: 5px;
    color: #333;
}

.cart-item-price {
    color: #f6ab49;
    font-weight: 600;
    font-size: 14px;
    margin-bottom: 8px;
}

.cart-item-controls {
    display: flex;
    align-items: center;
    justify-content: space-between;
}

.quantity-control {
    display: flex;
    align-items: center;
    border: 1px solid #ddd;
    border-radius: 3px;
}

.quantity-btn {
    width: 30px;
    height: 30px;
    background: #f5f5f5;
    border: none;
    font-size: 16px;
    display: flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
}

.quantity-btn:hover {
    background: #e9e9e9;
}

.quantity-input {
    width: 40px;
    height: 30px;
    border: none;
    border-left: 1px solid #ddd;
    border-right: 1px solid #ddd;
    text-align: center;
    font-size: 14px;
}

.cart-item-remove {
    background: none;
    border: none;
    color: #999;
    cursor: pointer;
    font-size: 20px;
    padding: 5px;
    margin-left: 10px;
}

.cart-item-remove:hover {
    color: #f44336;
}

.cart-footer {
    padding: 15px;
    background: #f9f9f9;
}

.cart-total {
    display: flex;
    justify-content: space-between;
    font-size: 16px;
    font-weight: 600;
    margin-bottom: 15px;
}

.cart-empty {
    padding: 30px 15px;
    text-align: center;
    color: #999;
    font-size: 14px;
}

input::-webkit-outer-spin-button,
input::-webkit-inner-spin-button {
  -webkit-appearance: none;
  margin: 0;
}

input[type=number] {
  -moz-appearance: textfield;
}
</style>';

require_once __DIR__ . '/includes/db.php';

// Проверяем, есть ли товары в корзине
if (empty($_SESSION['cart'])) {
    echo '<div class="cart-empty">Ваша корзина пуста</div>';
    exit;
}

// Получаем товары из корзины
$cartItems = [];
$totalPrice = 0;

// SQL для получения информации о товарах в корзине
$productIds = array_keys($_SESSION['cart']);
$productIdsString = implode(',', array_map('intval', $productIds));

if ($conn && !empty($productIdsString)) {
    $sql = "SELECT id, name, price, img FROM products WHERE id IN ($productIdsString)";
    $result = $conn->query($sql);
    
    if ($result && $result->num_rows > 0) {
        while ($row = $result->fetch_assoc()) {
            $productId = (int)$row['id'];
            $quantity = (int)$_SESSION['cart'][$productId];
            
            // Обработка изображения
            $imgData = $row['img'];
            $base64Img = base64_encode($imgData);
            $finfo = finfo_open(FILEINFO_MIME_TYPE);
            $mimeType = finfo_buffer($finfo, $imgData);
            finfo_close($finfo);
            $imgSrc = 'data:' . $mimeType . ';base64,' . $base64Img;
            
            $cartItems[] = [
                'id' => $productId,
                'name' => $row['name'],
                'price' => (float)$row['price'],
                'quantity' => $quantity,
                'image' => $imgSrc
            ];
            
            // Рассчитываем итоговую сумму
            $totalPrice += (float)$row['price'] * $quantity;
        }
    }
}

// Выводим корзину
echo '<div class="cart-wrapper">';

if (!empty($cartItems)) {
    foreach ($cartItems as $item) {
        echo '<div class="cart-item" data-id="' . $item['id'] . '">';
        echo '    <img src="' . $item['image'] . '" class="cart-item-image" alt="' . htmlspecialchars($item['name']) . '">';
        echo '    <div class="cart-item-info">';
        echo '        <h3 class="cart-item-title">' . htmlspecialchars($item['name']) . '</h3>';
        echo '        <div class="cart-item-price">' . number_format($item['price'], 0, ',', ' ') . ' ₽</div>';
        echo '        <div class="cart-item-controls">';
        echo '            <div class="quantity-control">';
        echo '                <button type="button" class="quantity-btn minus" onclick="changeQuantity(' . $item['id'] . ', -1)">-</button>';
        echo '                <input type="number" class="quantity-input" value="' . $item['quantity'] . '" min="1" max="99" readonly data-id="' . $item['id'] . '">';
        echo '                <button type="button" class="quantity-btn plus" onclick="changeQuantity(' . $item['id'] . ', 1)">+</button>';
        echo '            </div>';
        echo '            <button class="cart-item-remove" onclick="removeItem(' . $item['id'] . ')">&times;</button>';
        echo '        </div>';
        echo '    </div>';
        echo '</div>';
    }
    
    // Итоговая сумма
    echo '<div class="cart-footer">';
    echo '    <div class="cart-total">';
    echo '        <span>Итого:</span>';
    echo '        <span id="cart-total-amount">' . number_format($totalPrice, 0, ',', ' ') . ' ₽</span>';
    echo '    </div>';
    echo '</div>';
} else {
    echo '<div class="cart-empty">Ваша корзина пуста</div>';
}

echo '</div>';

// JavaScript для управления корзиной
echo '<script>
// Функция изменения количества
function changeQuantity(productId, delta) {
    const input = document.querySelector(\'.quantity-input[data-id="\' + productId + \'"]\');
    let newQuantity = parseInt(input.value) + delta;
    
    // Проверяем минимальное и максимальное значение
    if (newQuantity < 1) newQuantity = 1;
    if (newQuantity > 99) newQuantity = 99;
    
    // Обновляем значение в поле
    input.value = newQuantity;
    
    // Отправляем запрос на обновление
    updateCartItem(productId, newQuantity);
}

// Функция удаления товара
function removeItem(productId) {
    // Отправляем запрос на удаление
    fetch("remove_item.php", {
        method: "POST",
        headers: {
            "Content-Type": "application/x-www-form-urlencoded",
        },
        body: "id=" + productId
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            // Обновляем корзину
            if (window.parent && window.parent.loadCartContent) {
                window.parent.loadCartContent();
            }
            
            // Обновляем счетчик в шапке
            if (window.parent && window.parent.updateCartCount) {
                window.parent.updateCartCount(data.cartCount);
            }
        }
    })
    .catch(error => console.error("Ошибка при удалении товара:", error));
}

// Функция обновления количества товара
function updateCartItem(productId, quantity) {
    fetch("update_cart_quantity.php", {
        method: "POST",
        headers: {
            "Content-Type": "application/x-www-form-urlencoded",
        },
        body: "id=" + productId + "&quantity=" + quantity
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            // Обновляем корзину целиком для получения актуальной суммы
            if (window.parent && window.parent.loadCartContent) {
                window.parent.loadCartContent();
            }
            
            // Обновляем счетчик в шапке
            if (window.parent && window.parent.updateCartCount) {
                window.parent.updateCartCount(data.cartCount);
            }
        }
    })
    .catch(error => console.error("Ошибка при обновлении товара:", error));
}
</script>';
?>
