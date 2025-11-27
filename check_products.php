<?php
require_once 'config/database.php';

$sql = "SELECT id, name, price, stock FROM products";
$result = $conn->query($sql);

if ($result->num_rows > 0) {
    echo "<h3>Содержимое таблицы products:</h3>";
    echo "<table border='1'>";
    echo "<tr><th>ID</th><th>Название</th><th>Цена</th><th>На складе</th></tr>";
    while($row = $result->fetch_assoc()) {
        echo "<tr>";
        echo "<td>" . $row['id'] . "</td>";
        echo "<td>" . $row['name'] . "</td>";
        echo "<td>" . $row['price'] . "</td>";
        echo "<td>" . $row['stock'] . "</td>";
        echo "</tr>";
    }
    echo "</table>";
} else {
    echo "В таблице products нет товаров";
}

$conn->close();
?> 