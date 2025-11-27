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

// Получаем ID заказа из GET-параметра
$order_id = isset($_GET['order_id']) ? (int)$_GET['order_id'] : 0;
if (!$order_id) {
    die('ID заказа не указан');
}

// Подключаемся к базе данных
require_once('config.php');
$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
if ($conn->connect_error) {
    die('Ошибка подключения к базе данных: ' . $conn->connect_error);
}

// Получаем информацию о заказе
$sql = "SELECT o.*, u.first_name, u.last_name, u.patronymic, a.email, a.phone, p.name AS product_name, p.price AS product_price 
        FROM orders o 
        JOIN users u ON u.account_id = o.user_id
        JOIN accounts a ON a.id = o.user_id
        JOIN products p ON p.id = o.product_id
        WHERE o.id = ? AND o.user_id = ?";
$stmt = $conn->prepare($sql);
if ($stmt === false) {
    die('Ошибка подготовки запроса: ' . $conn->error);
}
$stmt->bind_param("ii", $order_id, $_SESSION['user_id']);
$stmt->execute();
$result = $stmt->get_result();
$order = $result->fetch_assoc();

if (!$order) {
    die('Заказ не найден');
}

    // Создаем новый PDF документ
class ContractPDF extends TCPDF {
    public function Header() {
        $this->SetFont('dejavusans', 'B', 16);
        $this->Cell(0, 15, 'ДОГОВОР КУПЛИ-ПРОДАЖИ', 0, false, 'C', 0, '', 0, false, 'M', 'M');
    }

    public function Footer() {
        $this->SetY(-15);
        $this->SetFont('dejavusans', 'I', 8);
        $this->Cell(0, 10, 'Страница '.$this->getAliasNumPage().'/'.$this->getAliasNbPages(), 0, false, 'C', 0, '', 0, false, 'T', 'M');
    }
}

$pdf = new ContractPDF(PDF_PAGE_ORIENTATION, PDF_UNIT, PDF_PAGE_FORMAT, true, 'UTF-8', false);

    // Устанавливаем информацию о документе
$pdf->SetCreator('KrasivieDveri');
$pdf->SetAuthor('KrasivieDveri');
    $pdf->SetTitle('Договор купли-продажи #' . $order_id);

    // Устанавливаем отступы
    $pdf->SetMargins(15, 15, 15);
$pdf->SetHeaderMargin(5);
$pdf->SetFooterMargin(10);

    // Добавляем страницу
    $pdf->AddPage();

// Устанавливаем шрифт
$pdf->SetFont('dejavusans', '', 12);

// Добавляем текст договора
$contractText = "
г. Брянск                                                                                " . date('d.m.Y') . "

ДОГОВОР КУПЛИ-ПРОДАЖИ №" . $order_id . "

1. ПРЕДМЕТ ДОГОВОРА

1.1. Продавец обязуется передать в собственность Покупателя, а Покупатель обязуется принять и оплатить следующий товар:
- Наименование: " . $order['product_name'] . "
- Количество: " . $order['quantity'] . " шт.
- Цена за единицу: " . number_format($order['product_price'], 2, '.', ' ') . " ₽
- Общая стоимость: " . number_format($order['total_price'], 2, '.', ' ') . " ₽

2. СТОРОНЫ ДОГОВОРА

2.1. Продавец:
ООО «Красивые Двери»
ИНН: 1234567890
КПП: 123456789
Юридический адрес: г. Брянск, ул. Примерная, д. 1
Тел.: +7 (4832) 123-456
Email: info@krasiviedveri.ru

2.2. Покупатель:
ФИО: " . $order['last_name'] . " " . $order['first_name'] . " " . $order['patronymic'] . "
Email: " . $order['email'] . "
Тел.: " . $order['phone'] . "

3. УСЛОВИЯ ОПЛАТЫ И ДОСТАВКИ

3.1. Стоимость товара составляет " . number_format($order['total_price'], 2, '.', ' ') . " ₽, включая стоимость доставки.
3.2. Оплата производится в момент заключения договора.
3.3. Способ доставки: " . $order['shipping_method'] . "
3.4. Срок доставки: " . date('d.m.Y', strtotime($order['estimated_delivery'])) . "

4. ГАРАНТИЙНЫЕ ОБЯЗАТЕЛЬСТВА

4.1. Продавец гарантирует качество товара в течение 12 месяцев с момента передачи.
4.2. В случае обнаружения недостатков товара в течение гарантийного срока, Покупатель вправе предъявить требования в соответствии с законодательством РФ.

5. ПРОЧИЕ УСЛОВИЯ

5.1. Настоящий договор составлен в двух экземплярах, имеющих равную юридическую силу.
5.2. Все споры и разногласия решаются путем переговоров между сторонами.
5.3. В случае невозможности разрешения споров путем переговоров, они подлежат рассмотрению в Арбитражном суде по месту нахождения ответчика.

6. РЕКВИЗИТЫ И ПОДПИСИ СТОРОН

Продавец:                                                                     Покупатель:
ООО «Красивые Двери»                                                          " . $order['last_name'] . " " . $order['first_name'] . " " . $order['patronymic'] . "
ИНН: 1234567890                                                              Паспорт: _________________
КПП: 123456789                                                               Адрес: _________________
Юр. адрес: г. Брянск, ул. Примерная, д. 1                                    Тел.: " . $order['phone'] . "
Тел.: +7 (4832) 123-456                                                      Email: " . $order['email'] . "
Email: info@krasiviedveri.ru

_________________ /Иванов И.И./                                              _________________ /" . $order['last_name'] . " " . $order['first_name'] . " " . $order['patronymic'] . "/
";

$pdf->MultiCell(0, 10, $contractText, 0, 'L');

    // Выводим PDF
$pdf->Output('contract_' . $order_id . '.pdf', 'D');
?> 