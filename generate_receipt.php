<?php
// Включаем отображение ошибок для отладки
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Инициализируем сессию в самом начале
session_start();

// Определяем только пути
define('K_PATH_MAIN', dirname(__FILE__).'/tcpdf/');
define('K_PATH_URL', dirname(__FILE__).'/tcpdf/');
define('K_PATH_FONTS', K_PATH_MAIN.'fonts/');
define('K_PATH_IMAGES', K_PATH_MAIN.'images/');
define('K_PATH_CACHE', K_PATH_MAIN.'cache/');

// Проверяем наличие необходимых директорий
$required_dirs = array(
    K_PATH_MAIN,
    K_PATH_FONTS,
    K_PATH_IMAGES,
    K_PATH_CACHE
);

foreach ($required_dirs as $dir) {
    if (!file_exists($dir)) {
        die("Директория не существует: " . $dir);
    }
    if (!is_writable($dir)) {
        die("Нет прав на запись в директорию: " . $dir);
    }
}

// Проверяем наличие основного файла TCPDF
if (!file_exists('tcpdf/tcpdf.php')) {
    die("Файл tcpdf.php не найден");
}

require_once('tcpdf/tcpdf.php');

// Проверка авторизации
if (!isset($_SESSION['user_id'])) {
    die('Не авторизован');
}

// Проверка наличия ID заказа
if (!isset($_GET['id'])) {
    die('ID заказа не указан');
}

$orderId = (int)$_GET['id'];
$userId = $_SESSION['user_id'];

// Подключаемся к базе данных
require_once('config.php');
$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
if ($conn->connect_error) {
    die('Ошибка подключения к базе данных: ' . $conn->connect_error);
}

// Получаем детали заказа
$sql = "
    SELECT 
        o.id,
        o.date,
        o.status,
        o.total_amount,
        o.email,
        o.phone as phone_number,
        o.shipping_address,
        o.billing_address,
        o.payment_method,
        o.shipping_method,
        o.tracking_number,
        o.estimated_delivery,
        o.actual_delivery,
        o.customer_notes,
        oi.product_id,
        oi.quantity,
        oi.price,
        oi.subtotal,
        p.name AS product_name
    FROM orders o
    LEFT JOIN order_items oi ON o.id = oi.order_id
    LEFT JOIN products p ON oi.product_id = p.id
    WHERE o.id = ? AND o.user_id = ?
    ORDER BY o.id DESC, oi.id ASC
";

try {
    if ($stmt = $conn->prepare($sql)) {
        $stmt->bind_param("ii", $orderId, $userId);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows > 0) {
            $order = [
                'id' => null,
                'date' => null,
                'status' => null,
                'total_amount' => null,
                'email' => null,
                'phone_number' => null,
                'shipping_address' => null,
                'billing_address' => null,
                'payment_method' => null,
                'shipping_method' => null,
                'tracking_number' => null,
                'estimated_delivery' => null,
                'actual_delivery' => null,
                'customer_notes' => null,
                'items' => []
            ];

            while ($row = $result->fetch_assoc()) {
                if ($order['id'] === null) {
                    $order['id'] = $row['id'];
                    $order['date'] = $row['date'];
                    $order['status'] = $row['status'];
                    $order['total_amount'] = $row['total_amount'];
                    $order['email'] = $row['email'];
                    $order['phone_number'] = $row['phone_number'];
                    $order['shipping_address'] = $row['shipping_address'];
                    $order['billing_address'] = $row['billing_address'];
                    $order['payment_method'] = $row['payment_method'];
                    $order['shipping_method'] = $row['shipping_method'];
                    $order['tracking_number'] = $row['tracking_number'];
                    $order['estimated_delivery'] = $row['estimated_delivery'];
                    $order['actual_delivery'] = $row['actual_delivery'];
                    $order['customer_notes'] = $row['customer_notes'];
                }

                $order['items'][] = [
                    'product_id' => $row['product_id'],
                    'quantity' => $row['quantity'],
                    'price' => $row['price'],
                    'subtotal' => $row['subtotal'],
                    'product_name' => $row['product_name']
                ];
            }

            // Устанавливаем заголовки для PDF
            header('Content-Type: application/pdf');
            header('Content-Disposition: attachment; filename="receipt_' . $order['id'] . '.pdf"');

            // Создаем новый PDF документ
            $pdf = new TCPDF(PDF_PAGE_ORIENTATION, PDF_UNIT, PDF_PAGE_FORMAT, true, 'UTF-8', false);

            // Устанавливаем информацию о документе
            $pdf->SetCreator('KrasivieDveri');
            $pdf->SetAuthor('KrasivieDveri');
            $pdf->SetTitle('Чек заказа #' . $order['id']);

            // Устанавливаем отступы
            $pdf->SetMargins(15, 15, 15);
            $pdf->SetHeaderMargin(5);
            $pdf->SetFooterMargin(10);

            // Устанавливаем шрифт
            $pdf->SetFont('dejavusans', '', 10);

            // Добавляем страницу
            $pdf->AddPage();

            // Добавляем информацию о компании
            $pdf->Cell(0, 10, 'ИП Кукатов П.А.', 0, 1, 'C');
            $pdf->Cell(0, 10, 'ИНН: 1234567890', 0, 1, 'C');
            $pdf->Cell(0, 10, 'г. Брянск, ул. Примерная, д. 1', 0, 1, 'C');
            $pdf->Cell(0, 10, 'Тел.: +7 (4832) 123-456', 0, 1, 'C');
            $pdf->Cell(0, 10, 'Email: info@krasiviedveri.ru', 0, 1, 'C');
            $pdf->Ln(10);

            // Добавляем информацию о чеке
            $pdf->Cell(0, 10, 'Чек №' . $order['id'], 0, 1, 'C');
            $pdf->Cell(0, 10, 'Дата: ' . date('d.m.Y H:i', strtotime($order['date'])), 0, 1, 'C');
            $pdf->Ln(10);

            // Добавляем информацию о покупателе
            $pdf->SetFont('dejavusans', 'B', 12);
            $pdf->Cell(0, 10, 'Покупатель:', 0, 1);
            $pdf->SetFont('dejavusans', '', 12);
            $pdf->Cell(0, 10, 'Тел.: ' . $order['phone_number'], 0, 1);
            $pdf->Cell(0, 10, 'Email: ' . $order['email'], 0, 1);
            $pdf->Cell(0, 10, 'Адрес: ' . $order['shipping_address'], 0, 1);
            $pdf->Ln(10);

            // Добавляем таблицу товаров
            $pdf->SetFont('dejavusans', 'B', 12);
            $pdf->Cell(0, 10, 'Товары:', 0, 1);
            $pdf->SetFont('dejavusans', '', 12);

            // Заголовок таблицы
            $pdf->SetFillColor(240, 240, 240);
            $pdf->Cell(80, 10, 'Наименование', 1, 0, 'L', true);
            $pdf->Cell(30, 10, 'Количество', 1, 0, 'C', true);
            $pdf->Cell(40, 10, 'Цена', 1, 0, 'R', true);
            $pdf->Cell(40, 10, 'Сумма', 1, 1, 'R', true);

            // Данные товара
            $total = 0;
            foreach ($order['items'] as $item) {
                $pdf->Cell(80, 10, $item['product_name'], 1, 0);
                $pdf->Cell(30, 10, $item['quantity'], 1, 0, 'C');
                $pdf->Cell(40, 10, number_format($item['price'], 2, '.', ' ') . ' ₽', 1, 0, 'R');
                $pdf->Cell(40, 10, number_format($item['subtotal'], 2, '.', ' ') . ' ₽', 1, 1, 'R');
                $total += $item['subtotal'];
            }

            // Добавляем итоговую сумму
            $pdf->Ln(5);
            $pdf->SetFont('dejavusans', 'B', 12);
            $pdf->Cell(150, 10, 'ИТОГО:', 1, 0, 'L', true);
            $pdf->Cell(40, 10, number_format($total, 2, '.', ' ') . ' ₽', 1, 1, 'R', true);

            // Добавляем статус заказа
            $pdf->Ln(10);
            $pdf->SetFont('dejavusans', 'B', 12);
            $pdf->Cell(0, 10, 'Статус заказа:', 0, 1);
            $pdf->SetFont('dejavusans', '', 12);
            $pdf->Cell(0, 10, $order['status'] === 'completed' ? 'Выполнен' : 'В обработке', 0, 1);

            // Добавляем примечания, если есть
            if (!empty($order['customer_notes'])) {
                $pdf->Ln(5);
                $pdf->SetFont('dejavusans', 'B', 12);
                $pdf->Cell(0, 10, 'Примечания:', 0, 1);
                $pdf->SetFont('dejavusans', '', 12);
                $pdf->MultiCell(0, 10, $order['customer_notes']);
            }

            // Добавляем QR-код
            $pdf->Ln(10);
            $pdf->SetFont('dejavusans', '', 8);
            $pdf->Cell(0, 10, 'QR-код для проверки подлинности:', 0, 1);
            
            // Генерируем QR-код
            $qrData = 'order_' . $order['id'] . '_' . $order['date'];
            $style = array(
                'border' => false,
                'vpadding' => 0,
                'hpadding' => 0,
                'fgcolor' => array(0, 0, 0),
                'bgcolor' => false
            );
            $pdf->write2DBarcode($qrData, 'QRCODE,L', 15, $pdf->GetY(), 30, 30, $style);

            // Выводим PDF
            $pdf->Output('receipt_' . $order['id'] . '.pdf', 'D');
        } else {
            die('Заказ не найден');
        }
        $stmt->close();
    } else {
        die('Ошибка подготовки запроса: ' . $conn->error);
    }
} catch (Exception $e) {
    die('Ошибка выполнения запроса: ' . $e->getMessage());
}

$conn->close();
?> 