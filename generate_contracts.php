<?php

function generatePersonalDataContract($userData) {
    $html = '<!DOCTYPE html>
    <html>
    <head>
        <meta http-equiv="Content-Type" content="text/html; charset=windows-1251">
        <style>
            body { font-family: helvetica; font-size: 12pt; }
            h1 { font-size: 16pt; text-align: center; margin-bottom: 20pt; }
            p { margin-bottom: 10pt; }
            ul { margin-bottom: 10pt; }
            .signature { margin-top: 30pt; }
            .date { margin-top: 20pt; }
        </style>
    </head>
    <body>
        <h1>СОГЛАШЕНИЕ НА ОБРАБОТКУ ПЕРСОНАЛЬНЫХ ДАННЫХ</h1>
        
        <p>Я, ' . htmlspecialchars($userData['last_name']) . ' ' . htmlspecialchars($userData['first_name']) . ', 
        даю свое согласие на обработку моих персональных данных в соответствии с Федеральным законом от 27.07.2006 № 152-ФЗ "О персональных данных".</p>
        
        <p>Настоящее согласие предоставляется на обработку следующих персональных данных:</p>
        <ul>
            <li>Фамилия, имя, отчество</li>
            <li>Адрес электронной почты</li>
            <li>Контактный телефон</li>
            <li>Адрес доставки</li>
        </ul>
        
        <p>Цель обработки персональных данных: предоставление услуг, информирование о статусе заказов, 
        отправка уведомлений и рекламных материалов.</p>
        
        <p>Согласие дается на срок действия договора на оказание услуг и может быть отозвано путем 
        направления письменного уведомления.</p>
        
        <div class="signature">
            <p>_________________ / ' . htmlspecialchars($userData['last_name']) . ' ' . htmlspecialchars($userData['first_name']) . ' /</p>
            <p>Подпись</p>
        </div>
        
        <div class="date">
            <p>Дата: ' . date('d.m.Y') . '</p>
        </div>
    </body>
    </html>';

    // Создаем директорию contracts, если её нет
    if (!file_exists('contracts')) {
        mkdir('contracts', 0777, true);
    }

    // Конвертируем в windows-1251
    $html = iconv('UTF-8', 'windows-1251', $html);

    // Сохраняем HTML в файл
    $filename = "contracts/personal_data_" . time() . ".html";
    file_put_contents($filename, $html);
    
    return $filename;
}

function generateServicesContract($userData) {
    $html = '<!DOCTYPE html>
    <html>
    <head>
        <meta http-equiv="Content-Type" content="text/html; charset=windows-1251">
        <style>
            body { font-family: helvetica; font-size: 12pt; }
            h1 { font-size: 16pt; text-align: center; margin-bottom: 20pt; }
            p { margin-bottom: 10pt; }
            ul { margin-bottom: 10pt; }
            .signature { margin-top: 30pt; }
            .date { margin-top: 20pt; }
        </style>
    </head>
    <body>
        <h1>ДОГОВОР НА ОКАЗАНИЕ УСЛУГ</h1>
        
        <p>Настоящий договор заключен между:</p>
        <p>Исполнитель: ООО "Название компании"</p>
        <p>Заказчик: ' . htmlspecialchars($userData['last_name']) . ' ' . htmlspecialchars($userData['first_name']) . '</p>
        
        <p><strong>1. Предмет договора</strong></p>
        <p>1.1. Исполнитель обязуется оказать Заказчику услуги по доставке товаров, 
        а Заказчик обязуется оплатить эти услуги.</p>
        
        <p><strong>2. Права и обязанности сторон</strong></p>
        <p>2.1. Исполнитель обязуется:</p>
        <ul>
            <li>Обеспечить качественное оказание услуг</li>
            <li>Соблюдать сроки оказания услуг</li>
            <li>Предоставлять информацию о статусе заказа</li>
        </ul>
        
        <p>2.2. Заказчик обязуется:</p>
        <ul>
            <li>Своевременно оплачивать услуги</li>
            <li>Предоставлять достоверную информацию</li>
            <li>Соблюдать условия договора</li>
        </ul>
        
        <p><strong>3. Срок действия договора</strong></p>
        <p>3.1. Договор вступает в силу с момента его подписания и действует до полного исполнения 
        сторонами своих обязательств.</p>
        
        <div class="signature">
            <p>Исполнитель: _________________ / Подпись /</p>
            <p>Заказчик: _________________ / ' . htmlspecialchars($userData['last_name']) . ' ' . htmlspecialchars($userData['first_name']) . ' /</p>
        </div>
        
        <div class="date">
            <p>Дата: ' . date('d.m.Y') . '</p>
        </div>
    </body>
    </html>';

    // Создаем директорию contracts, если её нет
    if (!file_exists('contracts')) {
        mkdir('contracts', 0777, true);
    }

    // Конвертируем в windows-1251
    $html = iconv('UTF-8', 'windows-1251', $html);

    // Сохраняем HTML в файл
    $filename = "contracts/services_" . time() . ".html";
    file_put_contents($filename, $html);
    
    return $filename;
}
?> 