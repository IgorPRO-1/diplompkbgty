<?php
require_once 'includes/db.php';

$sql = "CREATE TABLE IF NOT EXISTS payment_methods (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id VARCHAR(255) NOT NULL,
    type ENUM('card', 'qr') NOT NULL,
    card_number VARCHAR(255),
    expiry VARCHAR(7),
    cvv VARCHAR(4),
    cardholder_name VARCHAR(255),
    qr_comment TEXT,
    is_default TINYINT(1) DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";

if ($conn->query($sql) === TRUE) {
    echo "Таблица payment_methods успешно создана";
} else {
    echo "Ошибка при создании таблицы: " . $conn->error;
}

$conn->close(); 