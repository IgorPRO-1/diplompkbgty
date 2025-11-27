<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ожидание оплаты</title>
    <style>
        body {
            margin: 0;
            padding: 0;
            background: #f7f7fa;
            font-family: 'Segoe UI', Arial, sans-serif;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .loader-container {
            background: #fff;
            border-radius: 18px;
            box-shadow: 0 8px 32px rgba(0,0,0,0.13);
            padding: 48px 32px 40px 32px;
            min-width: 320px;
            max-width: 95vw;
            text-align: center;
            position: relative;
        }
        .modern-loader {
            margin: 0 auto 28px auto;
            border: 6px solid #f3f3f3;
            border-top: 6px solid #f6ab49;
            border-radius: 50%;
            width: 70px;
            height: 70px;
            animation: spin 1s linear infinite;
        }
        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }
        .loader-title {
            font-size: 26px;
            font-weight: 700;
            color: #222;
            margin-bottom: 10px;
        }
        .loader-subtext {
            color: #888;
            font-size: 17px;
            margin-bottom: 18px;
        }
        .success-check {
            display: none;
            margin: 0 auto 18px auto;
            width: 70px;
            height: 70px;
        }
        .success-check svg {
            width: 100%;
            height: 100%;
        }
        .success-title {
            display: none;
            font-size: 24px;
            font-weight: 700;
            color: #4CAF50;
            margin-bottom: 10px;
        }
        .thanks-block {
            display: none;
            flex-direction: column;
            align-items: center;
            margin-top: 18px;
        }
        .thanks-img {
            width: 120px;
            margin-bottom: 12px;
        }
        .thanks-text {
            font-size: 22px;
            color: #222;
            font-weight: 600;
            margin-bottom: 18px;
        }
        .back-btn {
            background: #f6ab49;
            color: #fff;
            border: none;
            border-radius: 8px;
            font-size: 18px;
            font-weight: 600;
            padding: 12px 32px;
            cursor: pointer;
            transition: background 0.2s;
            margin-top: 10px;
        }
        .back-btn:hover {
            background: #e09a38;
        }
    </style>
</head>
<body>
    <div class="loader-container">
        <div class="modern-loader" id="loaderAnim"></div>
        <div class="loader-title" id="loaderTitle">Ожидание оплаты...</div>
        <div class="loader-subtext" id="loaderSub">Пожалуйста, не закрывайте страницу</div>
        <div class="success-check" id="successCheck">
            <svg viewBox="0 0 52 52">
                <circle cx="26" cy="26" r="25" fill="none" stroke="#4CAF50" stroke-width="3"/>
                <path fill="none" stroke="#4CAF50" stroke-width="4" d="M14 27l7 7 16-16"/>
            </svg>
        </div>
        <div class="success-title" id="successTitle">Оплата успешна!</div>
        <div class="thanks-block" id="thanksBlock">
            <img src="https://cdn-icons-png.flaticon.com/512/3159/3159066.png" alt="Спасибо" class="thanks-img">
            <div class="thanks-text">Спасибо за заказ!</div>
            <button class="back-btn" onclick="window.location.href='index.php'">Вернуться на главную</button>
        </div>
    </div>
    <script>
        // Показываем лоадер, отправляем заказ, потом показываем успех и спасибо
        let orderSent = false;
        let orderId = null;

        function showSuccess() {
            document.getElementById('loaderAnim').style.display = 'none';
            document.getElementById('loaderTitle').style.display = 'none';
            document.getElementById('loaderSub').style.display = 'none';
            document.getElementById('successCheck').style.display = 'block';
            document.getElementById('successTitle').style.display = 'block';
            setTimeout(function() {
                document.getElementById('successCheck').style.display = 'none';
                document.getElementById('successTitle').style.display = 'none';
                document.getElementById('thanksBlock').style.display = 'flex';
            }, 1500);
        }

        function showError(msg) {
            document.getElementById('loaderAnim').style.display = 'none';
            document.getElementById('loaderTitle').textContent = 'Ошибка!';
            document.getElementById('loaderSub').textContent = msg || 'Не удалось оформить заказ. Попробуйте позже.';
            document.getElementById('loaderSub').style.color = '#e53935';
        }

        window.onload = function() {
            // Получаем данные заказа из localStorage
            let orderData = localStorage.getItem('orderData');
            if (!orderData) {
                showError('Нет данных для оформления заказа.');
                return;
            }
            orderData = JSON.parse(orderData);

            // Отправляем заказ в БД
            fetch('create_order.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(orderData)
            })
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    orderSent = true;
                    orderId = data.order_id;
                    // Очищаем корзину (если нужно)
                    fetch('clear_cart.php', { method: 'POST' });
                    setTimeout(showSuccess, 1200); // небольшая задержка для анимации
                } else {
                    showError(data.message || 'Ошибка оформления заказа');
                }
            })
            .catch(() => {
                showError('Ошибка соединения с сервером');
            });
        };
    </script>
</body>
</html> 